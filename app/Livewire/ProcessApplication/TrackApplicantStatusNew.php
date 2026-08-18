<?php

namespace App\Livewire\ProcessApplication;

use Livewire\Component;
use App\Models\District;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Facades\ZoneDB;

class TrackApplicantStatusNew extends Component
{
    private static ?array $blocksCache = null;
    private static ?array $gpsCache = null;
    private static ?array $ulbsCache = null;
    private static ?array $wardsCache = null;

    public string $search_type = 'aadhaar_no';
    public string $search_value = '';
    public $selected_district = '';
    public bool $is_district_disabled = false;
    public $districts = [];

    public ?array $trackResult = null;
    public string $connRead = 'psql_conRead';

    public bool $showPaymentModal = false;
    public ?array $paymentDetails = null;
    public string $selectedMemberName = '';

    protected $validationAttributes = [
        'selected_district' => 'district',
        'search_value' => 'search value',
        'search_type' => 'search type',
    ];

    public function mount()
    {
        $rawDistricts = $this->getMasterDataArray('districts.js', 'districts');
        $this->districts = array_map(function ($d) {
            return [
                'lgd_code' => $d['id'],
                'name' => $d['text'],
            ];
        }, $rawDistricts);

        $select_lgd = session('lgd_session');
        if (! empty($select_lgd['district_id'])) {
            $this->selected_district = (int) Crypt::decryptString($select_lgd['district_id']);
            $this->is_district_disabled = true;
        } else {
            $this->selected_district = '';
            $this->is_district_disabled = false;
        }
    }

    public function updatedSearchType(): void
    {
        $this->search_value = '';
        $this->trackResult = null;
        $this->resetErrorBag('search_value');
    }

    public function track(): void
    {
        $this->resetErrorBag();
        $this->trackResult = null;

        $type = $this->search_type;
        $value = trim($this->search_value);
        $district = $this->selected_district;

        if (empty($district)) {
            $this->addError('selected_district', 'Please select a district.');
            return;
        }
        if (empty($value)) {
            $this->addError('search_value', 'Please enter a search value.');
            return;
        }
        if (! $this->validateInput($type, $value)) {
            return;
        }
        if ($type === 'application_id') {
            if (strlen($value) === 12) {
                $value = substr($value, 3);
            }
            if (!is_numeric($value) || (float)$value > 2147483647) {
                $this->addError('search_value', 'Invalid Application ID.');
                return;
            }
        }
        try {
            $elresults = $this->queryElasticsearch($type, $value);
            if (!empty($elresults)) {
                $results = $elresults;
            } else {
                $results = $this->queryDatabaseFallback($type, $value);
            }
        } catch (\Exception $dbException) {
            $this->addError('search_value', 'An error occurred while tracking.');
            $this->trackResult = [];
            return;
        }

        $this->trackResult = $results;
        if (empty($results)) {
            $this->addError('search_value', 'No records found matching the search criteria.');
        }
    }

    protected function validateInput(string $type, string $value): bool
    {
        if (empty($value)) {
            $this->addError('search_value', 'Please enter a search value.');
            return false;
        }

        if ($type === 'aadhaar_no') {
            if (! is_numeric($value) || strlen($value) !== 12) {
                $this->addError('search_value', 'Aadhaar Number must be a 12-digit number.');
                return false;
            }
        } elseif ($type === 'mobile_no') {
            if (! is_numeric($value) || strlen($value) !== 10) {
                $this->addError('search_value', 'Mobile Number must be a 10-digit number.');
                return false;
            }
        } elseif ($type === 'epic_no') {
            $val = strtoupper(trim($value));
            if (empty($val)) {
                $this->addError('search_value', 'Please enter EPIC Number.');
                return false;
            }
            if (! preg_match('/[A-Z]/i', $val)) {
                $this->addError('search_value', 'EPIC Number must contain letter prefix (e.g. WBG0145612).');
                return false;
            }
            if (! preg_match('/[0-9]/', $val)) {
                $this->addError('search_value', 'EPIC Number must contain numbers (e.g. WBG0145612).');
                return false;
            }
            if (! preg_match('/^[A-Z0-9]+$/i', $val)) {
                $this->addError('search_value', 'EPIC Number must be alphanumeric without special characters.');
                return false;
            }
            if (strlen($val) < 8 || strlen($val) > 20) {
                $this->addError('search_value', 'EPIC Number must be between 8 and 20 characters.');
                return false;
            }
        }

        return true;
    }

    protected function queryElasticsearch(string $type, string $value): array
    {
        $elkHost = 'http://172.25.145.141:9200';
        $index = 'apy_aug_v2';
        $url = "{$elkHost}/{$index}/_search";

        $field = $type === 'application_id' ? 'app_serial' : $type;

        $mustConditions = [];

        if ($type === 'application_id') {
            if (is_numeric($value)) {
                $mustConditions[] = [
                    'match' => [
                        'app_serial' => (int) $value
                    ]
                ];
            } else {
                $mustConditions[] = [
                    'match' => [
                        'app_serial' => $value
                    ]
                ];
            }
        } else {
            $mustConditions[] = [
                'match' => [
                    $field => $value
                ]
            ];
        }

        if (!empty($this->selected_district)) {
            $mustConditions[] = [
                'match' => [
                    'lgd_district_code' => (int) $this->selected_district
                ]
            ];
        }

        $payload = [
            'size' => 100,
            'query' => [
                'bool' => [
                    'must' => $mustConditions
                ]
            ]
        ];

        try {
            $response = Http::timeout(5)
                ->withHeaders(['Content-Type' => 'application/json'])
                ->post($url, $payload);
            if ($response->successful()) {
                $data = $response->json();
                $hits = $data['hits']['hits'] ?? [];
                $results = [];
                foreach ($hits as $hit) {
                    $source = $hit['_source'] ?? [];
                    $isDeleted = $source['is_deleted'] ?? false;
                    if ($isDeleted === true || $isDeleted === 'true' || $isDeleted == 1 || $isDeleted === 't') {
                        continue;
                    }
                    $results[] = $this->formatResultRow($source);
                }
                return $results;
            }
        } catch (\Exception $e) {
            Log::warning('Elasticsearch query error in TrackApplicantStatusNew: ' . $e->getMessage());
        }

        return [];
    }

    protected function queryDatabaseFallback(string $type, string $value): array
    {
        $connection = ZoneDB::getReadConnection((int) $this->selected_district);

        if ($type === 'application_id') {
            // Join tables when searching by application_id
            $query = DB::connection($connection)
                ->table('dbt_apy.family_members as fm')
                ->join('dbt_apy.families as f', 'fm.family_id', '=', 'f.id')
                ->select([
                    'fm.id',
                    'fm.member_name',
                    'fm.mobile_no',
                    'fm.aadhaar_no',
                    'fm.created_by_dist_code',
                    'fm.lgd_district_code',
                    'f.app_serial',
                    'f.area_type',
                    'fm.detail_status',
                    'fm.next_level_role_id',
                    'fm.under_enquiry',
                    'fm.july_payment',
                    'fm.applying_for_annapurna_bhandar',
                    'fm.create_mode',
                    'fm.lgd_block_mc_code',
                    'fm.lgd_gp_ward_code',
                    'fm.is_excluded'
                ])
                ->where('fm.is_deleted', false)
                ->where('f.is_deleted', false)
                ->where('fm.next_level_role_id', '<>', '0');

            if ($this->selected_district) {
                $query->where('fm.lgd_district_code', (int) $this->selected_district)
                    ->where('f.lgd_district_code', (int) $this->selected_district);
            }

            if (is_numeric($value)) {
                $query->where('f.app_serial', (int) $value);
            } else {
                $query->whereRaw('f.app_serial::text = ?', [$value]);
            }

            $results = $query->get();
            $formatted = [];
            foreach ($results as $row) {
                $formatted[] = $this->formatResultRow((array) $row, true);
            }
            return $formatted;
        } else {
            // Search directly in family_members when searching by aadhaar_no, mobile_no, or epic_no
            $query = DB::connection($connection)
                ->table('dbt_apy.family_members as fm')
                ->select([
                    'fm.id',
                    'fm.member_name',
                    'fm.mobile_no',
                    'fm.aadhaar_no',
                    'fm.epic_no',
                    'fm.created_by_dist_code',
                    'fm.lgd_district_code',
                    'fm.detail_status',
                    'fm.next_level_role_id',
                    'fm.under_enquiry',
                    'fm.july_payment',
                    'fm.applying_for_annapurna_bhandar',
                    'fm.family_id',
                    'fm.create_mode',
                    'fm.lgd_block_mc_code',
                    'fm.lgd_gp_ward_code',
                    'fm.is_excluded'
                ])
                ->where('fm.is_deleted', false)
                ->where('fm.next_level_role_id', '<>', '0');

            if ($this->selected_district) {
                $query->where('fm.lgd_district_code', (int) $this->selected_district);
            }

            if ($type === 'aadhaar_no') {
                $query->where('fm.aadhaar_no', $value);
            } elseif ($type === 'mobile_no') {
                $query->where('fm.mobile_no', $value);
            } elseif ($type === 'epic_no') {
                $cleanInput = strtoupper(trim($value));
                $rawSearch = preg_replace('/[^A-Z0-9]/', '', $cleanInput);

                $query->whereRaw(
                    "(UPPER(TRIM(fm.epic_no)) = ? OR REGEXP_REPLACE(UPPER(TRIM(fm.epic_no)), '[^A-Z0-9]', '', 'g') = ?)",
                    [$cleanInput, $rawSearch]
                );
            }

            $results = $query->get();

            // Fetch app_serial separately to avoid slow joins
            $familyIds = collect($results)->pluck('family_id')->filter()->unique()->values()->toArray();
            $familiesMap = [];
            if (!empty($familyIds)) {
                $familiesMap = DB::connection($connection)
                    ->table('dbt_apy.families')
                    ->where('lgd_district_code', (int) $this->selected_district)
                    ->where(function ($q) use ($familyIds) {
                        foreach ($familyIds as $id) {
                            $q->orWhere('id', $id);
                        }
                    })
                    ->where('is_deleted', false)
                    ->get(['id', 'app_serial', 'area_type'])
                    ->keyBy('id')
                    ->all();
            }

            $formatted = [];
            foreach ($results as $row) {
                $rowArray = (array) $row;
                $family = $familiesMap[$rowArray['family_id'] ?? ''] ?? null;
                $rowArray['app_serial'] = $family ? $family->app_serial : null;
                $rowArray['area_type'] = $family ? $family->area_type : null;
                $formatted[] = $this->formatResultRow($rowArray, true);
            }
            return $formatted;
        }
    }

    protected function formatResultRow(array $row, bool $isDb = false): array
    {
        $appSerial = $row['app_serial'] ?? $row['appaserial'] ?? 'N/A';
        $distCode = $row['lgd_district_code'] ?? $row['created_by_dist_code'] ?? '';
        $blockMcNo = $row['lgd_block_mc_code'] ?? null;
        $gpWardNo = $row['lgd_gp_ward_code'] ?? null;
        $areaType = $row['area_type'] ?? null;
        $blockMcName = '';
        $gpWardName = '';
        if ($areaType == 'RURAL') {
            if (self::$blocksCache === null) {
                self::$blocksCache = [];
                foreach ($this->getMasterDataArray('blocks.js', 'blocks') as $item) {
                    if (isset($item['id'])) {
                        self::$blocksCache[(int)$item['id']] = $item['text'] ?? '';
                    }
                }
            }
            if (self::$gpsCache === null) {
                self::$gpsCache = [];
                foreach ($this->getMasterDataArray('gps.js', 'gps') as $item) {
                    if (isset($item['id'])) {
                        self::$gpsCache[(int)$item['id']] = $item['text'] ?? '';
                    }
                }
            }
            $blockName = self::$blocksCache[(int)$blockMcNo] ?? 'N/A';
            $gpName = self::$gpsCache[(int)$gpWardNo] ?? 'N/A';
            $blockMcName = 'Block - ' . $blockName;
            $gpWardName = 'Panchayat - ' . $gpName;
        } else {
            if (self::$ulbsCache === null) {
                self::$ulbsCache = [];
                foreach ($this->getMasterDataArray('ulbs.js', 'ulbs') as $item) {
                    if (isset($item['id'])) {
                        self::$ulbsCache[(int)$item['id']] = $item['text'] ?? '';
                    }
                }
            }
            if (self::$wardsCache === null) {
                self::$wardsCache = [];
                foreach ($this->getMasterDataArray('ulb_wards.js', 'ulb_wards') as $item) {
                    if (isset($item['id'])) {
                        self::$wardsCache[(int)$item['id']] = $item['text'] ?? '';
                    }
                }
            }
            $ulbName = self::$ulbsCache[(int)$blockMcNo] ?? 'N/A';
            $wardName = self::$wardsCache[(int)$gpWardNo] ?? 'N/A';
            $blockMcName = 'Municipality - ' . $ulbName;
            $gpWardName = 'Ward - ' . $wardName;
        }
        $detailStatus = $row['detail_status'] ?? null;
        $isEligible = ($detailStatus !== null && (int)$detailStatus === -1) ? false : true;
        $showPayDetails = 0;

        $entryModeVal = $row['create_mode'] ?? $row['createmode'] ?? null;
        $entryModeLabel = 'N/A';
        if (strtolower((string)$entryModeVal) === 'o') {
            $entryModeLabel = 'Office';
        } elseif (strtolower((string)$entryModeVal) === 'c') {
            $entryModeLabel = 'Citizen';
        } elseif (!empty($entryModeVal)) {
            $entryModeLabel = $entryModeVal;
        }

        $statusLabel = 'In Process';
        $applyingForAyVal = $row['applying_for_annapurna_bhandar'] ?? $row['applyingforannapurnabhandar'] ?? null;
        $applyingForAy = ($applyingForAyVal === true || $applyingForAyVal === 'true' || $applyingForAyVal == 1 || $applyingForAyVal === 't');

        if (!$applyingForAy) {
            $statusLabel = 'Not applied for AY';
        } else {
            $nextLevelRoleId = null;
            if (isset($row['next_level_role_id']) && $row['next_level_role_id'] !== null) {
                $nextLevelRoleId = (int) $row['next_level_role_id'];
            } elseif (isset($row['nextlevelroleid']) && $row['nextlevelroleid'] !== null) {
                $nextLevelRoleId = (int) $row['nextlevelroleid'];
            }

            $isExcludedVal = $row['is_excluded'] ?? $row['isexcluded'] ?? false;
            $isExcluded = ($isExcludedVal === true || $isExcludedVal === 'true' || $isExcludedVal == 1 || $isExcludedVal === 't');

            if ($isExcluded) {
                $statusLabel = 'Further Verification Required';
            } else {
                $julyPaymentVal = $row['july_payment'] ?? $row['julypayment'] ?? null;
                $julyPayment = ($julyPaymentVal === true || $julyPaymentVal === 'true' || $julyPaymentVal == 1 || $julyPaymentVal === 't');

                if ($nextLevelRoleId !== null && $nextLevelRoleId < 0) {
                    $statusLabel = 'Rejected';
                } elseif ($nextLevelRoleId == 30 && !$julyPayment) {
                    $statusLabel = 'Approved';
                } elseif ($julyPayment) {
                    if (in_array($nextLevelRoleId, [25, 26, 17])) {
                        $statusLabel = 'Approved In Lot - Further Verification Pending (Under Process - Not in Worklist)';
                        $showPayDetails = 1;
                    } elseif ($nextLevelRoleId == 10) {
                        $statusLabel = 'Approved In Lot - Enquiry Pending';
                        $showPayDetails = 1;
                    } elseif ($nextLevelRoleId > 10 && $nextLevelRoleId < 20) {
                        $statusLabel = 'Approved In Lot - Verification Pending';
                        $showPayDetails = 1;
                    } elseif ($nextLevelRoleId == 20) {
                        $statusLabel = 'Approved In Lot - Final Approval Pending';
                        $showPayDetails = 1;
                    } elseif ($nextLevelRoleId > 0 && $nextLevelRoleId < 10) {
                        $statusLabel = 'Approved In Lot - Reverted for Enquiry';
                        $showPayDetails = 1;
                    } elseif ($nextLevelRoleId == 30) {
                        $statusLabel = 'Approved In Lot - Approved';
                        $showPayDetails = 1;
                    } elseif ($nextLevelRoleId === 0) {
                        $statusLabel = 'Draft';
                    } else {
                        $statusLabel = 'In Process';
                    }
                } else {
                    if (in_array($nextLevelRoleId, [25, 26, 17])) {
                        $statusLabel = 'Further Verification Pending (Under Process - Not in Worklist)';
                    } elseif ($nextLevelRoleId == 10) {
                        $statusLabel = 'Enquiry Pending';
                    } elseif ($nextLevelRoleId > 10 && $nextLevelRoleId < 20) {
                        $statusLabel = 'Verification Pending';
                    } elseif ($nextLevelRoleId == 20) {
                        $statusLabel = 'Final Approval Pending';
                    } elseif ($nextLevelRoleId > 0 && $nextLevelRoleId < 10) {
                        $statusLabel = 'Reverted for Enquiry';
                    } elseif ($nextLevelRoleId == 30) {
                        $statusLabel = 'Approved';
                    } elseif ($nextLevelRoleId === 0) {
                        $statusLabel = 'Draft';
                    } else {
                        $appStatus = $row['application_status'] ?? $row['applicationstatus'] ?? null;
                        if (!empty($appStatus)) {
                            $statusLabel = ucfirst(strtolower($appStatus));
                        } else {
                            $statusLabel = 'In Process';
                        }
                    }
                }
            }
        }

        return [
            'member_id' => $row['id'] ?? null,
            'application_id' => $distCode . $appSerial,
            'member_name' => $row['member_name'] ?? $row['membername'] ?? 'N/A',
            'mobile_no' => $row['mobile_no'] ?? $row['mobileno'] ?? 'N/A',
            'aadhaar_no' => $row['aadhaar_no'] ?? $row['aadhaarno'] ?? 'N/A',
            'entry_mode' => $entryModeLabel,
            'payment_status' => null,
            'status_label' => $statusLabel,
            'is_eligible' => $isEligible,
            'eligibility_label' => ($isEligible === true) ? 'Eligible' : 'Not Eligible',
            'ekyc_issue' => null,
            'raw_data' => $row,
            'show_pay_details' => $showPayDetails,
            'blockMcName' => $blockMcName,
            'gpWardName' => $gpWardName,
        ];
    }

    public function getPaymentStatusLabel($status, $isEligible = null, $ekycIssue = null, $detailStatus = null): string
    {
        $statusStr = ($status !== null && $status !== '') ? (string) $status : null;
        $isEligibleBool = ($isEligible === true || $isEligible == 1 || $isEligible === 'true' || $isEligible === 't');

        // 1. Approved
        if ($isEligibleBool && ($statusStr === '0' || $statusStr === '00')) {
            return 'Approved';
        }
        // 2. Payment Failure
        if ($isEligibleBool && $statusStr !== null && $statusStr !== '0' && $statusStr !== '00') {
            return 'Payment Failed';
        }
        // 3. In Process
        if (
            (!empty($ekycIssue) && !$isEligibleBool) || ($isEligibleBool && $statusStr === null)
        ) {
            return 'In Process';
        }
        // 4. Rejected
        if (
            !$isEligibleBool || ($detailStatus !== null && (int) $detailStatus === -1)
        ) {
            return 'Rejected';
        }

        return 'Response Pending';
    }

    public function showPaymentDetails($memberId, $memberName)
    {
        $this->selectedMemberName = $memberName;
        $this->paymentDetails = null;

        try {
            $connection = ZoneDB::getReadConnection((int) $this->selected_district);
            $details = DB::connection($connection)
                ->table('cross_check.family_members_apy_july_final')
                ->select(['aadhaar_seeding_status', 'aadhaar_seeding_remarks', 'payment_status'])
                ->where('lgd_district_code', $this->selected_district)
                ->where('id', $memberId)
                ->first();

            if ($details) {
                $payStatus = isset($details->payment_status) ? trim($details->payment_status) : '';
                $hasPaymentStatus = ($payStatus !== '' && $payStatus !== 'N/A' && $payStatus !== 'Error');

                if ($hasPaymentStatus) {
                    $payDesc = config("constants.payment_status_descriptions.{$payStatus}") ?? 'Unknown Status';
                    $this->paymentDetails = [
                        'has_payment_status' => true,
                        'payment_status_text' => "{$payStatus} - {$payDesc}",
                    ];
                } else {
                    $seedStatus = isset($details->aadhaar_seeding_status) ? trim($details->aadhaar_seeding_status) : '';
                    $seedDesc = config("constants.aadhaar_seeding_status_descriptions.{$seedStatus}") ?? null;
                    $seedingStatusText = $seedDesc ? "{$seedStatus} - {$seedDesc}" : ($details->aadhaar_seeding_status ?? 'N/A');

                    $this->paymentDetails = [
                        'has_payment_status' => false,
                        'aadhaar_seeding_status_text' => $seedingStatusText,
                        'aadhaar_seeding_remarks' => $details->aadhaar_seeding_remarks ?? 'N/A',
                    ];
                }
            } else {
                $this->paymentDetails = [
                    'has_payment_status' => false,
                    'aadhaar_seeding_status_text' => 'N/A',
                    'aadhaar_seeding_remarks' => 'Record not found in cross check table',
                ];
            }
        } catch (\Exception $e) {
            Log::error('Failed to fetch payment details: ' . $e->getMessage());
            $this->paymentDetails = [
                'has_payment_status' => false,
                'aadhaar_seeding_status_text' => 'Error',
                'aadhaar_seeding_remarks' => 'Failed to load details from database',
            ];
        }

        $this->showPaymentModal = true;
    }

    public function closePaymentModal()
    {
        $this->showPaymentModal = false;
        $this->paymentDetails = null;
        $this->selectedMemberName = '';
    }

    public function resetSearch(): void
    {
        $this->search_type = 'aadhaar_no';
        $this->search_value = '';
        $this->trackResult = null;
        $this->resetErrorBag();
    }

    public function render()
    {
        return view('livewire.process-application.track-applicant-status-new');
    }

    private function getMasterDataArray($filename, $varName)
    {
        $filePath = public_path('js/master-data/' . $filename);
        if (! file_exists($filePath)) {
            $filePath = base_path('public/js/master-data/' . $filename);
            if (! file_exists($filePath)) {
                return [];
            }
        }

        $content = file_get_contents($filePath);
        $startPos = strpos($content, '[');
        $endPos = strrpos($content, ']');
        if ($startPos === false || $endPos === false) {
            return [];
        }
        $jsArrayStr = substr($content, $startPos, $endPos - $startPos + 1);
        $jsonStr = preg_replace('/([{,]\s*)([a-zA-Z_][a-zA-Z0-9_]*)\s*:/', '$1"$2":', $jsArrayStr);
        $jsonStr = preg_replace('/,\s*([}\]])/', '$1', $jsonStr);
        $jsonStr = preg_replace('!/\*.*?\*/!s', '', $jsonStr);
        $jsonStr = preg_replace('!//.*?[\r\n]!', '', $jsonStr);

        $decoded = json_decode($jsonStr, true);

        return is_array($decoded) ? $decoded : [];
    }
}

<?php

namespace App\Livewire\ProcessApplication;

use App\Facades\ZoneDB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Livewire\Component;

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

    public bool $showConfirmModal = false;

    public ?int $confirmingIndex = null;

    public bool $showPaymentModal = false;

    public ?array $selectedPaymentData = null;

    protected $validationAttributes = [
        'selected_district' => 'district',
        'search_value' => 'search value',
        'search_type' => 'search type',
    ];

    public function mount()
    {
        $rawDistricts = $this->getMasterDataArray('districts.js');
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
            if (! is_numeric($value) || (float) $value > 2147483647) {
                $this->addError('search_value', 'Invalid Application ID.');

                return;
            }
        }
        try {
            $elresults = $this->queryElasticsearch($type, $value);
            if (! empty($elresults)) {
                $results = $elresults;
            } else {
                $crossResults = $this->queryCrossCheck($type, $value);
                if (! empty($crossResults)) {
                    $results = $crossResults;
                } else {
                    $results = $this->queryDatabaseFallback($type, $value);
                }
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
        $index = 'apy_aug_v4';
        $url = "{$elkHost}/{$index}/_search";

        $mustConditions = [];

        if ($type === 'application_id') {
            if (is_numeric($value)) {
                $mustConditions[] = [
                    'match' => [
                        'app_serial' => (int) $value,
                    ],
                ];
            } else {
                $mustConditions[] = [
                    'match' => [
                        'app_serial' => $value,
                    ],
                ];
            }
        } else {
            $mustConditions[] = [
                'match' => [
                    $type => $value,
                ],
            ];
        }

        if (! empty($this->selected_district)) {
            $mustConditions[] = [
                'match' => [
                    'lgd_district_code' => (int) $this->selected_district,
                ],
            ];
        }

        $payload = [
            'size' => 100,
            'query' => [
                'bool' => [
                    'must' => $mustConditions,
                ],
            ],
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
                    $results[] = $this->formatResultRow($source, true);
                }

                return $results;
            }
        } catch (\Exception $e) {
            // Silently fallback to database query
        }

        return [];
    }

    protected function queryCrossCheck(string $type, string $value): array
    {
        // dd($type, $value);
        try {
            $query = DB::connection('pgsql')
                ->table('cross_check.apy_data_prep_07082026_1526 as cc')
                ->select([
                    'cc.id',
                    'cc.app_serial',
                    'cc.member_name',
                    'cc.mobile_no',
                    'cc.aadhaar_no',
                    'cc.epic_no',
                    'cc.lgd_district_code',
                    'cc.created_by_dist_code',
                    'cc.next_level_role_id',
                    'cc.create_mode',
                    'cc.lgd_block_mc_code',
                    'cc.lgd_gp_ward_code',
                    'cc.area_type',
                    'cc.aadhaar_seeding_status',
                    'cc.is_excluded',
                    'cc.exclusion_remarks',
                    'cc.is_sent',
                    'cc.applying_for_annapurna_bhandar',
                    'cc.status_remarks',
                    'cc.payment_response',
                ]);

            if (! empty($this->selected_district)) {
                $query->where('cc.lgd_district_code', (int) $this->selected_district);
            }

            if ($type === 'application_id') {
                if (is_numeric($value)) {
                    $query->where('cc.app_serial', (int) $value);
                } else {
                    $query->whereRaw('cc.app_serial::text = ?', [$value]);
                }
            } elseif ($type === 'aadhaar_no') {
                $query->where('cc.aadhaar_no', $value);
            } elseif ($type === 'mobile_no') {
                $query->where('cc.mobile_no', $value);
            } elseif ($type === 'epic_no') {
                $cleanInput = strtoupper(trim($value));
                $rawSearch = preg_replace('/[^A-Z0-9]/', '', $cleanInput);
                $query->whereRaw(
                    "(UPPER(TRIM(cc.epic_no)) = ? OR REGEXP_REPLACE(UPPER(TRIM(cc.epic_no)), '[^A-Z0-9]', '', 'g') = ?)",
                    [$cleanInput, $rawSearch]
                );
            }

            $rows = $query->get();
            $formatted = [];
            foreach ($rows as $row) {
                $formatted[] = $this->formatResultRow((array) $row, true);
            }

            return $formatted;
        } catch (\Exception $e) {
            // Silently skip cross-check on failure
        }

        return [];
    }

    protected function queryDatabaseFallback(string $type, string $value): array
    {
        $connection = ZoneDB::getReadConnection((int) $this->selected_district);

        if ($type === 'application_id') {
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
                    'fm.next_level_role_id',
                    'fm.applying_for_annapurna_bhandar',
                    'fm.create_mode',
                    'fm.lgd_block_mc_code',
                    'fm.lgd_gp_ward_code',
                    'fm.aadhaar_seeding_status',
                    'fm.created_at',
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
            $aadhaars = collect($results)->pluck('aadhaar_no')->filter()->toArray();
            $sentAadhaars = [];
            if (! empty($aadhaars)) {
                try {
                    $sentAadhaars = DB::connection('pgsql')
                        ->table('cross_check.apy_data_prep_07082026_1526')
                        ->whereIn('aadhaar_no', $aadhaars)
                        ->where('is_sent', true)
                        ->pluck('aadhaar_no')
                        ->toArray();
                } catch (\Exception $e) {
                }
            }

            foreach ($results as $row) {
                $rowArray = (array) $row;
                $rowArray['is_sent'] = in_array($rowArray['aadhaar_no'] ?? '', $sentAadhaars);
                $formatted[] = $this->formatResultRow($rowArray, false);
            }

            return $formatted;
        } else {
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
                    'fm.next_level_role_id',
                    'fm.applying_for_annapurna_bhandar',
                    'fm.family_id',
                    'fm.create_mode',
                    'fm.lgd_block_mc_code',
                    'fm.lgd_gp_ward_code',
                    'fm.aadhaar_seeding_status',
                    'fm.created_at',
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

            $familyIds = collect($results)->pluck('family_id')->filter()->unique()->values()->toArray();
            $familiesMap = [];
            if (! empty($familyIds)) {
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

            $aadhaars = collect($results)->pluck('aadhaar_no')->filter()->toArray();
            $sentAadhaars = [];
            if (! empty($aadhaars)) {
                try {
                    $sentAadhaars = DB::connection('pgsql')
                        ->table('cross_check.apy_data_prep_07082026_1526')
                        ->whereIn('aadhaar_no', $aadhaars)
                        ->where('is_sent', true)
                        ->pluck('aadhaar_no')
                        ->toArray();
                } catch (\Exception $e) {
                }
            }

            $formatted = [];
            foreach ($results as $row) {
                $rowArray = (array) $row;
                $family = $familiesMap[$rowArray['family_id'] ?? ''] ?? null;
                $rowArray['app_serial'] = $family ? $family->app_serial : null;
                $rowArray['area_type'] = $family ? $family->area_type : null;
                $rowArray['is_sent'] = in_array($rowArray['aadhaar_no'] ?? '', $sentAadhaars);
                $formatted[] = $this->formatResultRow($rowArray, false);
            }

            return $formatted;
        }
    }

    protected function formatResultRow(array $row, bool $isElastic = true): array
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
                foreach ($this->getMasterDataArray('blocks.js') as $item) {
                    if (isset($item['id'])) {
                        self::$blocksCache[(int) $item['id']] = $item['text'] ?? '';
                    }
                }
            }
            if (self::$gpsCache === null) {
                self::$gpsCache = [];
                foreach ($this->getMasterDataArray('gps.js') as $item) {
                    if (isset($item['id'])) {
                        self::$gpsCache[(int) $item['id']] = $item['text'] ?? '';
                    }
                }
            }
            $blockName = self::$blocksCache[(int) $blockMcNo] ?? 'N/A';
            $gpName = self::$gpsCache[(int) $gpWardNo] ?? 'N/A';
            $blockMcName = 'Block - ' . $blockName;
            $gpWardName = 'Panchayat - ' . $gpName;
        } else {
            if (self::$ulbsCache === null) {
                self::$ulbsCache = [];
                foreach ($this->getMasterDataArray('ulbs.js') as $item) {
                    if (isset($item['id'])) {
                        self::$ulbsCache[(int) $item['id']] = $item['text'] ?? '';
                    }
                }
            }
            if (self::$wardsCache === null) {
                self::$wardsCache = [];
                foreach ($this->getMasterDataArray('ulb_wards.js') as $item) {
                    if (isset($item['id'])) {
                        self::$wardsCache[(int) $item['id']] = $item['text'] ?? '';
                    }
                }
            }
            $ulbName = self::$ulbsCache[(int) $blockMcNo] ?? 'N/A';
            $wardName = self::$wardsCache[(int) $gpWardNo] ?? 'N/A';
            $blockMcName = 'Municipality - ' . $ulbName;
            $gpWardName = 'Ward - ' . $wardName;
        }
        $entryModeVal = $row['create_mode'] ?? null;
        $entryModeLabel = 'N/A';
        if (strtolower((string) $entryModeVal) === 'o') {
            $entryModeLabel = 'Office';
        } elseif (strtolower((string) $entryModeVal) === 'c') {
            $entryModeLabel = 'Citizen';
        } elseif (! empty($entryModeVal)) {
            $entryModeLabel = $entryModeVal;
        }

        $statusRemarks = $row['status_remarks'] ?? $row['statusremarks'] ?? null;
        $statusLabel = '';
        $isSentVal = $row['is_sent'] ?? $row['issent'] ?? false;
        $isSent = ($isSentVal === true || $isSentVal === 'true' || $isSentVal == 1 || $isSentVal === 't');

        if ($isElastic) {
            $exclusionRemarks = $row['exclusion_remarks'] ?? $row['exclusionremarks'] ?? null;

            if (! empty($statusRemarks) || ! empty($exclusionRemarks)) {
                $remarks = ! empty($exclusionRemarks) ? ' - ' . $exclusionRemarks : '';
                $statusLabel = trim(($statusRemarks ?? '') . $remarks, ' -');
            } else {
                if ($isSent) {
                    $statusLabel = 'Approved For Payment';
                } else {
                    $nextLevelRoleId = null;
                    if (isset($row['next_level_role_id']) && $row['next_level_role_id'] !== null) {
                        $nextLevelRoleId = (int) $row['next_level_role_id'];
                    } elseif (isset($row['nextlevelroleid']) && $row['nextlevelroleid'] !== null) {
                        $nextLevelRoleId = (int) $row['nextlevelroleid'];
                    }

                    if ($nextLevelRoleId !== null && $nextLevelRoleId < 0) {
                        $statusLabel = 'Rejected & Maybe Further verified';
                    } else {
                        $statusLabel = 'Under Process';
                    }
                }
            }
        } else {
            $applyingForAyVal = $row['applying_for_annapurna_bhandar'] ?? $row['applyingforannapurnabhandar'] ?? null;
            $applyingForAy = ($applyingForAyVal === true || $applyingForAyVal === 'true' || $applyingForAyVal == 1 || $applyingForAyVal === 't');

            if (! $applyingForAy) {
                $statusLabel = 'Not applying for AY';
            } else {
                $nextLevelRoleId = null;
                if (isset($row['next_level_role_id']) && $row['next_level_role_id'] !== null) {
                    $nextLevelRoleId = (int) $row['next_level_role_id'];
                } elseif (isset($row['nextlevelroleid']) && $row['nextlevelroleid'] !== null) {
                    $nextLevelRoleId = (int) $row['nextlevelroleid'];
                }

                if ($nextLevelRoleId !== null && $nextLevelRoleId < 0) {
                    $statusLabel = 'Rejected & Maybe Further verified';
                } else {
                    $statusLabel = 'Under Process';
                }
            }
        }

        $createdAt = $row['created_at'] ?? $row['createdat'] ?? null;
        if ($statusLabel === 'Under Process' && !empty($createdAt)) {
            try {
                $createdDate = date('Y-m-d', strtotime($createdAt));
                if ($createdDate > '2026-07-10') {
                    $statusLabel = 'Under Process (Applied after 10th July)';
                }
            } catch (\Exception $e) {
                // Ignore parsing errors
            }
        }

        $lowerLabel = strtolower((string) $statusLabel);
        $lowerRemarks = strtolower((string) $statusRemarks);
        $showCorrectionBtn = str_contains($lowerLabel, 'bank validation faliure') ||
            str_contains($lowerLabel, 'bank validation failure') ||
            str_contains($lowerRemarks, 'bank validation faliure') ||
            str_contains($lowerRemarks, 'bank validation failure');

        $statusRemarksDesc = null;
        if (!empty($statusRemarks)) {
            $statusRemarksDesc = $this->getErrorCodeDescription($statusRemarks);
        }

        $rawPaymentResponse = $row['payment_response'] ?? $row['paymentresponse'] ?? null;
        if (empty($rawPaymentResponse) && !empty($statusRemarks)) {
            if (preg_match('/(?:error[-_ ]*code[-_ ]*|^)([A-Za-z0-9]+)/i', $statusRemarks, $matches)) {
                $rawPaymentResponse = trim($matches[1]);
            }
        }

        $paymentCode = $rawPaymentResponse !== null ? trim((string)$rawPaymentResponse) : null;
        $paymentDesc = null;

        if ($paymentCode !== null && $paymentCode !== '') {
            $paymentDesc = config("constants.payment_status_descriptions.{$paymentCode}");
            if (!$paymentDesc) {
                $ltrimmed = ltrim($paymentCode, '0');
                if ($ltrimmed === '') {
                    $paymentDesc = 'Success';
                } else {
                    $paymentDesc = config("constants.payment_status_descriptions.{$ltrimmed}") ?? $paymentCode;
                }
            }
        } elseif ($isSent) {
            $paymentCode = '00';
            $paymentDesc = 'Success';
        } else {
            $paymentCode = null;
            $paymentDesc = 'Pending';
        }

        return [
            'id' => $row['id'] ?? $row['member_id'] ?? null,
            'application_id' => $distCode . $appSerial,
            'member_name' => $row['member_name'] ?? $row['membername'] ?? 'N/A',
            'mobile_no' => $row['mobile_no'] ?? $row['mobileno'] ?? 'N/A',
            'aadhaar_no' => $row['aadhaar_no'] ?? $row['aadhaarno'] ?? 'N/A',
            'entry_mode' => $entryModeLabel,
            'status_label' => $statusLabel,
            'blockMcName' => $blockMcName,
            'gpWardName' => $gpWardName,
            'lgd_district_code' => $distCode,
            'status_remarks' => $statusRemarks,
            'status_remarks_desc' => $statusRemarksDesc,
            'show_correction_btn' => $showCorrectionBtn,
            'is_sent' => $isSent,
            'payment_code' => $paymentCode,
            'payment_desc' => $paymentDesc,
        ];
    }

    public function resetSearch(): void
    {
        $this->search_type = 'aadhaar_no';
        $this->search_value = '';
        $this->trackResult = null;
        $this->resetErrorBag();
    }

    public function correctBank(int $index): void
    {
        $this->confirmingIndex = $index;
        $this->showConfirmModal = true;
    }

    public function closeConfirmModal(): void
    {
        $this->showConfirmModal = false;
        $this->confirmingIndex = null;
    }

    public function openPaymentModal(int $index): void
    {
        if (isset($this->trackResult[$index])) {
            $this->selectedPaymentData = $this->trackResult[$index];
            $this->showPaymentModal = true;
        }
    }

    public function closePaymentModal(): void
    {
        $this->showPaymentModal = false;
        $this->selectedPaymentData = null;
    }

    public function submitBankCorrection(): void
    {
        if ($this->confirmingIndex === null || !isset($this->trackResult[$this->confirmingIndex])) {
            $this->closeConfirmModal();
            return;
        }

        $data = $this->trackResult[$this->confirmingIndex];

        try {
            if (empty($data['aadhaar_no']) || $data['aadhaar_no'] === 'N/A') {
                $this->dispatch('toastr', [
                    'type' => 'error',
                    'message' => 'Aadhaar number is required for bank details correction.',
                ]);
                $this->closeConfirmModal();
                return;
            }

            $exists = DB::connection('pgsql')
                ->table('cross_check.bank_details_correction')
                ->where('app_serial', $data['application_id'])
                ->where('lgd_district_code', $data['lgd_district_code'])
                ->where('aadhaar_no', $data['aadhaar_no'])
                ->exists();

            if ($exists) {
                $this->dispatch('toastr', [
                    'type' => 'warning',
                    'message' => 'Bank details correction already requested for this application.',
                ]);
                $this->closeConfirmModal();
                return;
            }

            DB::connection('pgsql')
                ->table('cross_check.bank_details_correction')
                ->insert([
                    'app_serial' => $data['application_id'],
                    'member_name' => $data['member_name'] === 'N/A' ? null : $data['member_name'],
                    'member_id' => $data['id'] ?? '',
                    'mobile_no' => $data['mobile_no'] === 'N/A' ? null : $data['mobile_no'],
                    'aadhaar_no' => $data['aadhaar_no'],
                    'lgd_district_code' => $data['lgd_district_code'],
                    'current_status' => $data['status_remarks'] ?? $data['status_label'],
                    'created_by' => Auth::id(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

            $this->dispatch('toastr', [
                'type' => 'success',
                'message' => 'Bank details correction request submitted successfully.',
            ]);
        } catch (\Exception $e) {
            // Log::error('Failed to insert bank details correction: ' . $e->getMessage());
            $this->dispatch('toastr', [
                'type' => 'error',
                'message' => 'An error occurred while submitting correction request. ' . $e->getMessage(),
            ]);
        } finally {
            $this->closeConfirmModal();
        }
    }

    public function render()
    {
        return view('livewire.process-application.track-applicant-status-new');
    }

    private function getMasterDataArray(string $filename): array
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

    private function getErrorCodeDescription(string $remarks): ?string
    {
        if (preg_match('/error[-_ ]code[-_ ]+([A-Za-z0-9]+)/i', $remarks, $matches)) {
            $code = trim($matches[1]);

            $desc = config("constants.payment_status_descriptions.{$code}");
            if ($desc) {
                return $desc;
            }

            $desc = config("constants.aadhaar_seeding_status_descriptions.{$code}");
            if ($desc) {
                return $desc;
            }
        }

        return null;
    }
}

<?php

namespace App\Livewire\ProcessApplication;

use Livewire\Component;
use App\Models\District;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Facades\ZoneDB;

class TrackApplicantStatus1 extends Component
{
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
    public $selectedMemberId = null;
    public bool $isPaymentFailedModal = false;
    public bool $isNotAvailableInDbModal = false;
    public bool $showCorrectionBtn = false;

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
            $results = $this->queryDatabaseFallback($type, $value);
        } catch (\Exception $dbException) {
            Log::error('Database tracking failed in TrackApplicantStatus: ' . $dbException->getMessage());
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
        }

        return true;
    }

    protected function queryElasticsearch(string $type, string $value): array
    {
        $elkHost = 'http://172.25.145.141:9200';
        $index = 'apy_july';
        $url = "{$elkHost}/{$index}/_search";

        $field = $type === 'application_id' ? 'app_serial' : $type;

        $payload = [
            'size' => 100,
            'query' => [
                'bool' => [
                    'must' => [
                        [
                            'match' => [
                                $field => $value,
                            ]
                        ]
                    ]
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
                    $results[] = $this->formatResultRow($hit['_source'] ?? []);
                }
                return $results;
            }
        } catch (\Exception $e) {
            Log::warning('Elasticsearch query error in TrackApplicantStatus: ' . $e->getMessage());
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
                    'fm.detail_status',
                    'fm.next_level_role_id',
                    'fm.under_enquiry',
                    'fm.july_payment',
                    'fm.applying_for_annapurna_bhandar',
                ])
                ->where('fm.is_deleted', false)
                ->where('f.is_deleted', false);

            if ($this->selected_district) {
                $query->where('fm.lgd_district_code', (int) $this->selected_district);
            }

            if (is_numeric($value)) {
                $query->where('f.app_serial', (int) $value);
            } else {
                $query->whereRaw('f.app_serial::text = ?', [$value]);
            }

            $results = $query->get();

            // Fetch cross check data
            $memberIds = collect($results)->pluck('id')->filter()->unique()->values()->toArray();
            $crossCheckData = [];
            if (!empty($memberIds)) {
                $crossCheckData = DB::connection($connection)
                    ->table('cross_check.family_members_apy_july_final')
                    ->select('id', 'payment_status', 'aadhaar_seeding_status')
                    ->where('lgd_district_code', (int) $this->selected_district)
                    ->where(function ($q) use ($memberIds) {
                        foreach ($memberIds as $id) {
                            $q->orWhere('id', $id);
                        }
                    })
                    ->get()
                    ->keyBy('id')
                    ->map(function($item) {
                        return (array) $item;
                    })
                    ->toArray();
            }

            $formatted = [];
            foreach ($results as $row) {
                $rowArray = (array) $row;
                $rowId = $rowArray['id'] ?? '';
                $rowArray['payment_status'] = $crossCheckData[$rowId]['payment_status'] ?? null;
                $rowArray['aadhaar_seeding_status'] = $crossCheckData[$rowId]['aadhaar_seeding_status'] ?? null;
                $formatted[] = $this->formatResultRow($rowArray, true);
            }
            return $formatted;
        } else {
            // Search directly in family_members when searching by aadhaar_no or mobile_no
            $query = DB::connection($connection)
                ->table('dbt_apy.family_members as fm')
                ->select([
                    'fm.id',
                    'fm.member_name',
                    'fm.mobile_no',
                    'fm.aadhaar_no',
                    'fm.created_by_dist_code',
                    'fm.lgd_district_code',
                    'fm.detail_status',
                    'fm.next_level_role_id',
                    'fm.under_enquiry',
                    'fm.july_payment',
                    'fm.applying_for_annapurna_bhandar',
                    'fm.family_id',
                ])
                ->where('fm.is_deleted', false);

            if ($this->selected_district) {
                $query->where('fm.lgd_district_code', (int) $this->selected_district);
            }

            if ($type === 'aadhaar_no') {
                $query->where('fm.aadhaar_no', $value);
            } elseif ($type === 'mobile_no') {
                $query->where('fm.mobile_no', $value);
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
                    ->pluck('app_serial', 'id')
                    ->toArray();
            }

            // Fetch cross check data
            $memberIds = collect($results)->pluck('id')->filter()->unique()->values()->toArray();
            $crossCheckData = [];
            if (!empty($memberIds)) {
                $crossCheckData = DB::connection($connection)
                    ->table('cross_check.family_members_apy_july_final')
                    ->select('id', 'payment_status', 'aadhaar_seeding_status')
                    ->where('lgd_district_code', (int) $this->selected_district)
                    ->where(function ($q) use ($memberIds) {
                        foreach ($memberIds as $id) {
                            $q->orWhere('id', $id);
                        }
                    })
                    ->get()
                    ->keyBy('id')
                    ->map(function($item) {
                        return (array) $item;
                    })
                    ->toArray();
            }

            $formatted = [];
            foreach ($results as $row) {
                $rowArray = (array) $row;
                $rowArray['app_serial'] = $familiesMap[$rowArray['family_id'] ?? ''] ?? null;
                $rowId = $rowArray['id'] ?? '';
                $rowArray['payment_status'] = $crossCheckData[$rowId]['payment_status'] ?? null;
                $rowArray['aadhaar_seeding_status'] = $crossCheckData[$rowId]['aadhaar_seeding_status'] ?? null;
                $formatted[] = $this->formatResultRow($rowArray, true);
            }
            return $formatted;
        }
    }

    protected function formatResultRow(array $row, bool $isDb = false): array
    {
        $appSerial = $row['app_serial'] ?? $row['appaserial'] ?? 'N/A';
        $distCode = $row['lgd_district_code'] ?? $row['created_by_dist_code'] ?? '';
        $detailStatus = $row['detail_status'] ?? null;
        $isEligible = ($detailStatus !== null && (int)$detailStatus === -1) ? false : true;
        $showPayDetails = 0;

        $applyingForAyVal = $row['applying_for_annapurna_bhandar'] ?? $row['applyingforannapurnabhandar'] ?? null;
        $applyingForAy = ($applyingForAyVal === true || $applyingForAyVal === 'true' || $applyingForAyVal == 1 || $applyingForAyVal === 't');

        $isPaymentFailed = false;
        $isNotAvailableInDb = false;

        if (!$applyingForAy) {
            $statusLabel = 'Not applied for AY';
        } else {
            $nextLevelRoleId = null;
            if (isset($row['next_level_role_id'])) {
                $nextLevelRoleId = (int) $row['next_level_role_id'];
            } elseif (isset($row['nextlevelroleid'])) {
                $nextLevelRoleId = (int) $row['nextlevelroleid'];
            }
            // $underEnquiryVal = $row['under_enquiry'] ?? $row['underenquiry'] ?? null;
            // $underEnquiry = ($underEnquiryVal === true || $underEnquiryVal === 'true' || $underEnquiryVal == 1 || $underEnquiryVal === 't');
            // $detailStatusInt = ($detailStatus !== null) ? (int) $detailStatus : null;
            $julyPaymentVal = $row['july_payment'] ?? $row['julypayment'] ?? null;
            $julyPayment = ($julyPaymentVal === true || $julyPaymentVal === 'true' || $julyPaymentVal == 1 || $julyPaymentVal === 't');
            if (($nextLevelRoleId !== null && $nextLevelRoleId < 0)) {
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
                } else {
                    $statusLabel = 'In Process';
                }
            }

            // Payment Failed Check
            $paymentStatus = $row['payment_status'] ?? $row['paymentstatus'] ?? null;
            $aadhaarSeedingStatus = $row['aadhaar_seeding_status'] ?? $row['aadhaarseedingstatus'] ?? null;
            $statusStr = ($paymentStatus !== null && trim($paymentStatus) !== '') ? (string) trim($paymentStatus) : null;
            $seedingStatusStr = ($aadhaarSeedingStatus !== null && trim($aadhaarSeedingStatus) !== '') ? (string) trim($aadhaarSeedingStatus) : null;

            if ($isEligible && $statusStr !== null && $statusStr !== '0' && $statusStr !== '00' && $statusStr !== 'N/A') {
                $isPaymentFailed = true;
            }

            if ($seedingStatusStr !== null && $seedingStatusStr !== '00' && $seedingStatusStr !== 'N/A') {
                $isNotAvailableInDb = true;
            }

            if ($statusStr === '2') {
                $isNotAvailableInDb = true;
                $isPaymentFailed = false; // ensure we don't mix them up
            }
        }

        return [
            'member_id' => $row['id'] ?? null,
            'application_id' => $distCode . $appSerial,
            'member_name' => $row['member_name'] ?? $row['membername'] ?? 'N/A',
            'mobile_no' => $row['mobile_no'] ?? $row['mobileno'] ?? 'N/A',
            'aadhaar_no' => $row['aadhaar_no'] ?? $row['aadhaarno'] ?? 'N/A',
            'payment_status' => null,
            'status_label' => $statusLabel,
            'is_eligible' => $isEligible,
            'eligibility_label' => ($isEligible === true) ? 'Eligible' : 'Not Eligible',
            'ekyc_issue' => null,
            'is_payment_failed' => $isPaymentFailed, // Updated based on payment status
            'is_not_available_in_db' => $isNotAvailableInDb,
            'raw_data' => $row,
            'show_pay_details' => $showPayDetails,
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

    public function showPaymentDetails($memberId, $memberName, $isPaymentFailed = false, $isNotAvailableInDb = false)
    {
        $this->selectedMemberId = $memberId;
        $this->selectedMemberName = $memberName;
        $this->isPaymentFailedModal = (bool) $isPaymentFailed;
        $this->isNotAvailableInDbModal = (bool) $isNotAvailableInDb;
        $this->paymentDetails = null;
        $this->showCorrectionBtn = false;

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
                        'payment_status_code' => $payStatus,
                        'payment_status_text' => "{$payStatus} - {$payDesc}",
                    ];
                    if ($payStatus !== '0' && $payStatus !== '00' && $payStatus !== 'N/A') {
                        $this->showCorrectionBtn = true;
                    }
                } else {
                    $seedStatus = isset($details->aadhaar_seeding_status) ? trim($details->aadhaar_seeding_status) : '';
                    $seedDesc = config("constants.aadhaar_seeding_status_descriptions.{$seedStatus}") ?? null;
                    $seedingStatusText = $seedDesc ? "{$seedStatus} - {$seedDesc}" : ($details->aadhaar_seeding_status ?? 'N/A');

                    $this->paymentDetails = [
                        'has_payment_status' => false,
                        'aadhaar_seeding_status_code' => $seedStatus,
                        'aadhaar_seeding_status_text' => $seedingStatusText,
                        'aadhaar_seeding_remarks' => $details->aadhaar_seeding_remarks ?? 'N/A',
                    ];
                    if ($seedStatus !== '00' && $seedStatus !== 'N/A' && $seedStatus !== '') {
                        $this->showCorrectionBtn = true;
                    }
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
        $this->selectedMemberId = null;
        $this->isPaymentFailedModal = false;
        $this->isNotAvailableInDbModal = false;
        $this->showCorrectionBtn = false;
    }

    public function handleInformationCorrected()
    {
        $memberId = $this->selectedMemberId;
        dd($memberId);
        if ($this->selected_district == (int) Crypt::decryptString($select_lgd['district_id'])) {
            // try {
            //     $memberId = $this->selectedMemberId;
            //     $connection = ZoneDB::getWriteConnection((int) $this->selected_district);

            //     $update = DB::connection($connection)
            //         ->table('cross_check.family_members_apy_july_final')
            //         ->where('lgd_district_code', $this->selected_district)
            //         ->where('id', $memberId)
            //         ->update([
            //             'payment_status' => '0',
            //         ]);

            //     if ($update) {
            //         $this->dispatch('toastr', [
            //             'type' => 'success',
            //             'message' => 'Information corrected successfully'
            //         ]);
            //     } else {
            //         $this->dispatch('toastr', [
            //             'type' => 'error',
            //             'message' => 'Failed to correct information'
            //         ]);
            //     }
            // } catch (\Exception $e) {
            //     Log::error('Error correcting information: ' . $e->getMessage());
            //     $this->dispatch('toastr', [
            //         'type' => 'error',
            //         'message' => 'An error occurred while updating information'
            //     ]);
            // } finally {
            //     $this->closePaymentModal();
            // }
        } else {
            $this->dispatch('toastr', [
                'type' => 'error',
                'message' => 'You are not authorized to correct this information'
            ]);
            return;
        }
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
        return view('livewire.process-application.track-applicant-status1');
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

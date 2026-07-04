<?php

namespace App\Livewire\MisReport;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Component;
use App\Helpers\WorkFlowPermissionHelper;

class LotWiseApproveTrackPayment extends Component
{
    public string $search_type = 'aadhaar_no';
    public string $search_value = '';
    public ?array $trackResult = null;
    public array $errorCauses = [];
    public ?string $selectedEkycIssue = null;
    public string $connRead = 'psql_conRead';

    // Claim Feature Properties
    public ?int $claimIndex = null;
    public string $remarks = '';
    public string $claim_referance_number = '';
    public bool $isClaimModalOpen = false;
    public bool $isAlreadyClaimed = false;
    public function track(): void
    {
        $this->resetErrorBag();
        $this->trackResult = null;
        $this->errorCauses = [];
        $type = $this->search_type;
        $value = trim($this->search_value);
        if (! $this->validateInput($type, $value)) {
            return;
        }
        if ($type === 'application_id' && strlen($value) === 12) {
            $value = substr($value, 3);
        }

        // 1. Attempt query via Elasticsearch
        $results = $this->queryElasticsearch($type, $value);

        // 2. Database Fallback if Elasticsearch failed or returned no matches
        if (empty($results)) {
            try {
                $results = $this->queryDatabaseFallback($type, $value);
            } catch (\Exception $dbException) {
                Log::error('Database fallback failed in LotWiseApproveTrackPayment: ' . $dbException->getMessage());

                $this->addError('search_value', 'An error occurred while tracking: ' . $dbException->getMessage());
                $this->trackResult = [];

                return;
            }
        }

        $this->trackResult = $results;

        if (empty($results)) {
            $this->addError('search_value', 'No records found matching the search criteria.');
        }
    }

    /**
     * Validates the search input based on the search type.
     */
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

    /**
     * Queries the Elasticsearch service.
     */
    protected function queryElasticsearch(string $type, string $value): array
    {
        $elkHost = 'http://172.25.145.141:9200';
        $index = 'apy_july';
        $url = "{$elkHost}/{$index}/_search";

        $field = $type === 'application_id' ? 'app_serial' : $type;

        $payload = [
            'size' => 100,
            'query' => [
                'match' => [
                    $field => $value,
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
                    $results[] = $this->formatResultRow($hit['_source'] ?? []);
                }

                return $results;
            }
        } catch (\Exception $e) {
            $this->dispatch('error', 'Something Went Wrong! Please Try Again.');
            Log::warning('Elasticsearch query error in LotWiseApproveTrackPayment: ' . $e->getMessage());
        }

        return [];
    }

    protected function queryDatabaseFallback(string $type, string $value): array
    {
        $connection = $this->connRead;
        // Check if ekyc_issue column exists
        $hasEkycIssue = false;
        try {
            DB::connection($connection)->select('SELECT ekyc_issue FROM cross_check.family_members_apy_july LIMIT 1');
            $hasEkycIssue = true;
        } catch (\Exception $e) {
            // ekyc_issue column does not exist or table is inaccessible
        }

        // Check if aadhaar_seeding_status column exists
        $hasAadhaarSeedingStatus = false;
        try {
            DB::connection($connection)->select('SELECT aadhaar_seeding_status FROM cross_check.family_members_apy_july LIMIT 1');
            $hasAadhaarSeedingStatus = true;
        } catch (\Exception $e) {
        }

        $selectColumns = [
            'id',
            'member_name',
            'mobile_no',
            'aadhaar_no',
            'created_by_dist_code',
            'app_serial',
            'is_eligible',
            'detail_status',
        ];

        if ($hasAadhaarSeedingStatus) {
            $selectColumns[] = 'aadhaar_seeding_status';
        } else {
            $selectColumns[] = 'payment_status';
        }

        if ($hasEkycIssue) {
            $selectColumns[] = 'ekyc_issue';
        } else {
            $selectColumns[] = DB::raw('NULL as ekyc_issue');
        }

        $query = DB::connection($connection)
            ->table('cross_check.family_members_apy_july')
            ->select($selectColumns);

        if ($type === 'aadhaar_no') {
            $query->where('aadhaar_no', $value);
        } elseif ($type === 'mobile_no') {
            $query->where('mobile_no', $value);
        } elseif ($type === 'application_id') {
            if (is_numeric($value)) {
                $query->where('app_serial', (int) $value);
            } else {
                $query->whereRaw('app_serial::text = ?', [$value]);
            }
        }

        $results = $query->limit(100)->get();

        $formatted = [];
        foreach ($results as $row) {
            $formatted[] = $this->formatResultRow((array) $row);
        }

        return $formatted;
    }

    /**
     * Standardizes raw result records into the required format.
     */
    protected function formatResultRow(array $row): array
    {
        $appSerial = $row['app_serial'] ?? $row['appaserial'] ?? 'N/A';
        $paymentStatus = $row['aadhaar_seeding_status'] ?? $row['payment_status'] ?? '';
        $isEligible = $row['is_eligible'] ?? null;
        $ekycIssue = $row['ekyc_issue'] ?? null;

        if ($ekycIssue !== null) {
            $ekycIssue = str_ireplace(['EKYC Available -', 'EKYC'], '', $ekycIssue);
            $ekycIssue = trim($ekycIssue, " -");
        }

        $detailStatus = $row['detail_status'] ?? null;

        return [
            'application_id' => $appSerial,
            'member_name' => $row['member_name'] ?? $row['membername'] ?? 'N/A',
            'mobile_no' => $row['mobile_no'] ?? $row['mobileno'] ?? 'N/A',
            'aadhaar_no' => $row['aadhaar_no'] ?? $row['aadhaarno'] ?? 'N/A',
            'payment_status' => $paymentStatus,
            'status_label' => $this->getPaymentStatusLabel($paymentStatus, $isEligible, $ekycIssue, $detailStatus),
            'is_eligible' => $isEligible,
            'eligibility_label' => ($isEligible == 1 || $isEligible === true || $isEligible === 'true' || $isEligible === 't') ? 'Eligible' : 'Not Eligible',
            'ekyc_issue' => $ekycIssue,
            'raw_data' => $row,
        ];
    }

    public function getPaymentStatusLabel($status, $isEligible = null, $ekycIssue = null, $detailStatus = null): string
    {
        $statusStr = ($status !== null && $status !== '') ? (string) $status : null;
        $isEligibleBool = ($isEligible === true || $isEligible == 1 || $isEligible === 'true' || $isEligible === 't');
        // 1. Approved: fmj.aadhaar_seeding_status IN ('0','00') AND fmj.is_eligible =true
        if ($isEligibleBool && ($statusStr === '0' || $statusStr === '00')) {
            return 'Approved';
        }
        // 2. Payment Failure: fmj.aadhaar_seeding_status NOT IN ('0','00') AND fmj.aadhaar_seeding_status IS NOT NULL AND fmj.is_eligible =TRUE
        if ($isEligibleBool && $statusStr !== null && $statusStr !== '0' && $statusStr !== '00') {
            return 'Payment Failed';
        }
        // 3. In Process: (fmj.ekyc_issue IS not NULL AND fmj.is_eligible =FALSE) OR (fmj.is_eligible =TRUE AND fmj.aadhaar_seeding_status IS NULL)
        if (
            (!empty($ekycIssue) && !$isEligibleBool) ||
            ($isEligibleBool && $statusStr === null)
        ) {
            return 'In Process';
        }
        // 4. Rejected: ( fmj.is_eligible =FALSE AND fmj.ekyc_issue IS NULL ) OR fmj.detail_status=-1
        if (
            (!$isEligibleBool && empty($ekycIssue)) ||
            ($detailStatus !== null && (int) $detailStatus === -1)
        ) {
            return 'Rejected';
        }

        return 'Response Pending';
    }
    public function showEkycIssue(?string $text): void
    {
        $this->selectedEkycIssue = $text;
    }
    public function closeEkycModal(): void
    {
        $this->selectedEkycIssue = null;
    }
    public function resetSearch(): void
    {
        $this->search_type = 'aadhaar_no';
        $this->search_value = '';
        $this->trackResult = null;
        $this->errorCauses = [];
        $this->selectedEkycIssue = null;
        $this->claimIndex = null;
        $this->remarks = '';
        $this->claim_referance_number = '';
        $this->isClaimModalOpen = false;
        $this->isAlreadyClaimed = false;
        $this->resetErrorBag();
    }

    public function openClaimModal(int $index): void
    {
        $this->resetErrorBag();
        $this->claimIndex = $index;
        $this->remarks = '';
        $this->claim_referance_number = '';

        $this->isAlreadyClaimed = false;
        if (isset($this->trackResult[$index])) {
            $rawData = $this->trackResult[$index]['raw_data'] ?? [];
            $recordId = $rawData['id'] ?? null;
            if ($recordId) {
                try {
                    $lgdDistrictCode = $rawData['lgd_district_code'] ?? $rawData['created_by_dist_code'] ?? null;
                    $query = DB::connection($this->connRead)
                        ->table('cross_check.enquery_queue')
                        ->where('id', $recordId);

                    if ($lgdDistrictCode !== null) {
                        $query->where('lgd_district_code', (int) $lgdDistrictCode);
                    }

                    $this->isAlreadyClaimed = $query->exists();
                } catch (\Exception $e) {
                    Log::error('Error checking if already claimed: ' . $e->getMessage());
                }
            }
        }

        $this->isClaimModalOpen = true;
    }

    public function closeClaimModal(): void
    {
        $this->isClaimModalOpen = false;
        $this->claimIndex = null;
        $this->remarks = '';
        $this->claim_referance_number = '';
        $this->isAlreadyClaimed = false;
    }

    public function submitClaim(): void
    {
        if (!WorkFlowPermissionHelper::canClaimRejectedApplication()) {
            $this->addError('remarks', 'You do not have permission to claim rejected applications.');
            return;
        }

        $this->resetErrorBag();
        if ($this->isAlreadyClaimed) {
            $this->addError('remarks', 'This application has already been claimed.');
            return;
        }
        if (empty(trim($this->remarks))) {
            $this->addError('remarks', 'Please enter remarks.');
            return;
        }
        if ($this->claimIndex === null || !isset($this->trackResult[$this->claimIndex])) {
            $this->addError('remarks', 'Invalid claim index.');
            return;
        }
        $row = $this->trackResult[$this->claimIndex];
        $rawData = $row['raw_data'] ?? [];

        if (empty($rawData)) {
            $this->addError('remarks', 'No raw data found for this application to claim.');
            return;
        }
        try {

            $recordId = $rawData['id'] ?? null;
            $fullData = $rawData;

            dump($rawData);
            dd($recordId && !array_key_exists('family_id', $rawData) && !array_key_exists('lgd_district_code', $rawData));
            if ($recordId && !array_key_exists('family_id', $rawData) && !array_key_exists('lgd_district_code', $rawData)) {
                $dbRow = DB::connection($this->connRead)
                    ->table('cross_check.family_members_apy_july')
                    ->select([
                        'id',
                        'family_id',
                        'head_of_family_id',
                        'lgd_district_code',
                        'lgd_block_mc_code',
                        'lgd_gp_ward_code',
                        'member_name',
                        'aadhaar_no',
                        'mobile_no',
                        'create_mode',
                        'app_serial',
                        'aadhaar_seeding_status',
                        'family_serial',
                        'ekyc_issue',
                        'social_category',
                        'is_eligible',
                        'is_hof',
                        'ekyc_status',
                        'not_in_asdd',
                        'detail_status',
                        'date_of_birth',
                        'religion',
                        'payment_status',
                        'created_at',
                    ])
                    ->where('id', $recordId)
                    ->first();
                if ($dbRow) {
                    $fullData = (array) $dbRow;
                }
            }
            $insertData = [];
            $fields = [
                'id',
                'family_id',
                'head_of_family_id',
                'lgd_district_code',
                'lgd_block_mc_code',
                'lgd_gp_ward_code',
                'member_name',
                'aadhaar_no',
                'mobile_no',
                'create_mode',
                'app_serial',
                'aadhaar_seeding_status',
                'family_serial',
                'ekyc_issue',
                'social_category',
                'is_eligible',
                'is_hof',
                'ekyc_status',
                'not_in_asdd',
                'detail_status',
                'date_of_birth',
                'religion',
                'payment_status',
            ];

            foreach ($fields as $field) {
                $val = $fullData[$field] ?? null;
                // standard boolean conversions
                if (in_array($field, ['is_eligible', 'is_hof', 'not_in_asdd'])) {
                    if ($val === 'true' || $val === 't' || $val === 1 || $val === '1' || $val === true) {
                        $val = true;
                    } elseif ($val === 'false' || $val === 'f' || $val === 0 || $val === '0' || $val === false) {
                        $val = false;
                    } else {
                        $val = null;
                    }
                }
                $insertData[$field] = $val;
            }
            // Map created_at column
            $createdAtVal = $fullData['created_at'] ?? null;
            if (!empty($createdAtVal)) {
                try {
                    $insertData['created_at'] = \Illuminate\Support\Carbon::parse($createdAtVal);
                } catch (\Exception $ex) {
                    $insertData['created_at'] = null;
                }
            } else {
                $insertData['created_at'] = null;
            }

            // Claim metadata fields
            $insertData['claim_referance_number'] = $this->claim_referance_number;
            $insertData['remarks'] = !empty(trim($this->remarks)) ? trim($this->remarks) : null;
            $insertData['claim_date'] = now();
            $insertData['claim_by'] = Auth::user()->id ?? null;

            // Insert on connection connRead since the table is created in cross_check schema there with transaction
            DB::connection($this->connRead)->beginTransaction();

            DB::connection($this->connRead)
                ->table('cross_check.enquery_queue')
                ->insert($insertData);

            DB::connection($this->connRead)->commit();

            $this->closeClaimModal();

            $this->dispatch('toastr', [
                'type' => 'success',
                'message' => 'Application claimed successfully!',
            ]);
        } catch (\Exception $e) {
            try {
                DB::connection($this->connRead)->rollBack();
            } catch (\Exception $rollbackEx) {
                // Ignore rollback exceptions if transaction wasn't started
            }
            // Log::error('Claim submission failed: ' . $e->getMessage(), ['exception' => $e]);
            $this->dispatch('toastr', [
                'type' => 'error',
                'message' => 'Failed to submit claim: ' . $e->getMessage(),
            ]);
        }
    }
    public function render(): View
    {
        return view('livewire.mis-report.lot-wise-approve-track-payment');
    }
}

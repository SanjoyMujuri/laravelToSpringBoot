<?php

namespace App\Livewire\MisReport;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Livewire\Component;

class LotWiseApproveTrackPayment extends Component
{
    /**
     * The type of search being performed.
     * Supported values: 'aadhaar_no', 'mobile_no', 'application_id'.
     */
    public string $search_type = 'aadhaar_no';

    /**
     * The search input value entered by the user.
     */
    public string $search_value = '';

    /**
     * The list of search results retrieved.
     */
    public ?array $trackResult = null;

    /**
     * List of error causes (retained for compatibility).
     */
    public array $errorCauses = [];

    /**
     * The currently selected eKYC issue content for modal display.
     */
    public ?string $selectedEkycIssue = null;

    /**
     * The database connection name for read operations.
     */
    public string $connRead = 'psql_conRead';

    /**
     * Performs tracking search via Elasticsearch with database fallback.
     */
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

        // If searching by application_id with a 12-digit value, use only the last 9 digits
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
                Log::error('Database fallback failed in LotWiseApproveTrackPayment: '.$dbException->getMessage());

                $this->addError('search_value', 'An error occurred while tracking: '.$dbException->getMessage());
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

            Log::warning('Elasticsearch search failed with status: '.$response->status());
        } catch (\Exception $e) {
            Log::warning('Elasticsearch query error in LotWiseApproveTrackPayment: '.$e->getMessage());
        }

        return [];
    }

    /**
     * Queries the database read connection as fallback.
     */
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
        ];
    }

    /**
     * Returns the human-readable payment status label.
     */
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

    /**
     * Sets the selected eKYC issue text for modal display.
     */
    public function showEkycIssue(?string $text): void
    {
        $this->selectedEkycIssue = $text;
    }

    /**
     * Closes the eKYC modal.
     */
    public function closeEkycModal(): void
    {
        $this->selectedEkycIssue = null;
    }

    /**
     * Resets the search inputs and state.
     */
    public function resetSearch(): void
    {
        $this->search_type = 'aadhaar_no';
        $this->search_value = '';
        $this->trackResult = null;
        $this->errorCauses = [];
        $this->selectedEkycIssue = null;
        $this->resetErrorBag();
    }

    /**
     * Renders the component view.
     */
    public function render(): View
    {
        return view('livewire.mis-report.lot-wise-approve-track-payment');
    }
}

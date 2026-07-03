<?php

namespace App\Livewire\MisReport;

use Illuminate\Support\Facades\DB;
use Livewire\Component;
use DateTime;

class LotWiseApproveTrackPayment extends Component
{
    public $search_type = 'aadhaar_no';
    public $search_value = '';
    public $trackResult = null;
    public $errorCauses = [];
    public $selectedEkycIssue = null;

    // ── DB connection ────────────────────────────────────────────────────
    public string $connRead = 'psql_conRead';

    public function track()
    {
        $this->resetErrorBag();
        $this->trackResult = null;
        $this->errorCauses = [];

        $type = $this->search_type;
        $value = trim($this->search_value);

        if (empty($value)) {
            $this->addError('search_value', 'Please enter a search value.');
            return;
        }

        if ($type === 'aadhaar_no') {
            if (!is_numeric($value) || strlen($value) !== 12) {
                $this->addError('search_value', 'Aadhaar Number must be a 12-digit number.');
                return;
            }
        } elseif ($type === 'mobile_no') {
            if (!is_numeric($value) || strlen($value) !== 10) {
                $this->addError('search_value', 'Mobile Number must be a 10-digit number.');
                return;
            }
        }
        // Elasticsearch query configuration
        $elkHost = 'http://172.25.145.141:9200';
        $index = 'apy_july';
        $url = "{$elkHost}/{$index}/_search";

        $field = $type === 'application_id' ? 'app_serial' : $type;

        $payload = [
            'size' => 100,
            'query' => [
                'match' => [
                    $field => $value
                ]
            ]
        ];

        $formattedResults = [];
        $searchSuccess = false;

        try {
            $response = \Illuminate\Support\Facades\Http::timeout(5)
                ->withHeaders([
                'Content-Type' => 'application/json'
            ])->post($url, $payload);

            if ($response->successful()) {
                $data = $response->json();
                $hits = $data['hits']['hits'] ?? [];

                foreach ($hits as $hit) {
                    $row = $hit['_source'] ?? [];

                    $appSerial = $row['app_serial'] ?? $row['appaserial'] ?? 'N/A';
                    $paymentStatus = $row['payment_status'] ?? '';
                    $isEligible = $row['is_eligible'] ?? null;

                    $formattedResults[] = [
                        'application_id' => $appSerial,
                        'member_name' => $row['member_name'] ?? $row['membername'] ?? 'N/A',
                        'mobile_no' => $row['mobile_no'] ?? $row['mobileno'] ?? 'N/A',
                        'aadhaar_no' => $row['aadhaar_no'] ?? $row['aadhaarno'] ?? 'N/A',
                        'payment_status' => $paymentStatus,
                        'status_label' => $this->getPaymentStatusLabel($paymentStatus),
                        'is_eligible' => $isEligible,
                        'eligibility_label' => ($isEligible == 1) ? 'Eligible' : 'Not Eligible',
                        'ekyc_issue' => $row['ekyc_issue'] ?? null
                    ];
                }
                if (!empty($formattedResults)) {
                    $searchSuccess = true;
                }
            } else {
                \Illuminate\Support\Facades\Log::warning("Elasticsearch search failed with status: " . $response->status());
            }
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::warning("Elasticsearch query error: " . $e->getMessage());
        }

        // Database Fallback if Elasticsearch failed or returned no hits
        if (!$searchSuccess) {
            try {
                $connection = $this->connRead;

                // Check if ekyc_issue column exists
                $hasEkycIssue = false;
                try {
                    DB::connection($connection)->select("SELECT ekyc_issue FROM cross_check.family_members_apy_july LIMIT 1");
                    $hasEkycIssue = true;
                } catch (\Exception $e) {
                    // Ignore
                }

                $selectColumns = [
                    'id',
                    'member_name',
                    'mobile_no',
                    'aadhaar_no',
                    'payment_status',
                    'created_by_dist_code',
                    'app_serial',
                    'is_eligible'
                ];

                if ($hasEkycIssue) {
                    $selectColumns[] = 'ekyc_issue';
                } else {
                    $selectColumns[] = DB::raw('NULL as ekyc_issue');
                }

                $query = DB::connection($connection)->table('cross_check.family_members_apy_july')
                    ->select($selectColumns);

                if ($type === 'aadhaar_no') {
                    $query->where('aadhaar_no', $value);
                } elseif ($type === 'mobile_no') {
                    $query->where('mobile_no', $value);
                } elseif ($type === 'application_id') {
                    if (is_numeric($value)) {
                        $query->where('app_serial', (int)$value);
                    } else {
                        $query->whereRaw("app_serial::text = ?", [$value]);
                    }
                }

                $results = $query->limit(100)->get();

                foreach ($results as $row) {
                    $appSerial = $row->app_serial ?? 'N/A';
                    $paymentStatus = $row->payment_status ?? '';
                    $isEligible = $row->is_eligible ?? null;

                    $formattedResults[] = [
                        'application_id' => $appSerial,
                        'member_name' => $row->member_name ?? 'N/A',
                        'mobile_no' => $row->mobile_no ?? 'N/A',
                        'aadhaar_no' => $row->aadhaar_no ?? 'N/A',
                        'payment_status' => $paymentStatus,
                        'status_label' => $this->getPaymentStatusLabel($paymentStatus),
                        'is_eligible' => $isEligible,
                        'eligibility_label' => ($isEligible == 1) ? 'Eligible' : 'Not Eligible',
                        'ekyc_issue' => $row->ekyc_issue ?? null
                    ];
                }
            } catch (\Exception $dbException) {
                \Illuminate\Support\Facades\Log::error("Database fallback failed: " . $dbException->getMessage());
                if (empty($formattedResults)) {
                    $this->addError('search_value', 'An error occurred while tracking: ' . $dbException->getMessage());
                    $this->trackResult = [];
                    return;
                }
            }
        }

        $this->trackResult = $formattedResults;

        if (empty($formattedResults)) {
            $this->addError('search_value', 'No records found matching the search criteria.');
        }
    }

    public function getPaymentStatusLabel($status)
    {
        if ($status == '00') {
            return 'Approved for Payment';
        } elseif ($status == '0') {
            return 'Active for DBT issue';
        } elseif ($status == '1') {
            return 'Inactive';
        } else {
            return 'Response Pending';
        }
    }

    public function showEkycIssue($text)
    {
        $this->selectedEkycIssue = $text;
    }

    public function closeEkycModal()
    {
        $this->selectedEkycIssue = null;
    }

    public function resetSearch()
    {
        $this->search_type = 'aadhaar_no';
        $this->search_value = '';
        $this->trackResult = null;
        $this->errorCauses = [];
        $this->selectedEkycIssue = null;
        $this->resetErrorBag();
    }

    public function render()
    {
        return view('livewire.mis-report.lot-wise-approve-track-payment');
    }
}

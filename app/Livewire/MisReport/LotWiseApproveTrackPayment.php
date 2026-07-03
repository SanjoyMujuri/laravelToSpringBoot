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

        try {
            $response = \Illuminate\Support\Facades\Http::timeout(3)
                ->withHeaders([
                'Content-Type' => 'application/json'
            ])->post($url, $payload);

            if (!$response->successful()) {
                throw new \Exception("Elasticsearch search request failed with status: " . $response->status());
            }

            $data = $response->json();
            $hits = $data['hits']['hits'] ?? [];

            $formattedResults = [];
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

            $this->trackResult = $formattedResults;

            if (empty($formattedResults)) {
                $this->addError('search_value', 'No records found matching the search criteria.');
            }
        } catch (\Exception $e) {
            $this->addError('search_value', 'An error occurred while tracking: ' . $e->getMessage());
            $this->trackResult = [];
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

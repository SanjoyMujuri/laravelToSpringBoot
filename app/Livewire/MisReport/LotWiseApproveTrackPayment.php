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

        $connection = $this->connRead;

        // Check if ekyc_issue column exists
        $hasEkycIssue = false;
        try {
            $columns = DB::connection($connection)->select("
                SELECT 1 FROM information_schema.columns 
                WHERE table_schema = 'cross_check' 
                  AND table_name = 'family_members_apy_july' 
                  AND column_name = 'ekyc_issue'
            ");
            $hasEkycIssue = !empty($columns);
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

        try {
            $results = $query->limit(100)->get();

            $formattedResults = [];
            foreach ($results as $row) {
                $appSerial = $row->app_serial ?? 'N/A';
                $formattedAppId = $appSerial;

                $formattedResults[] = [
                    'application_id' => $formattedAppId,
                    'member_name' => $row->member_name ?? 'N/A',
                    'mobile_no' => $row->mobile_no ?? 'N/A',
                    'aadhaar_no' => $row->aadhaar_no ?? 'N/A',
                    'payment_status' => $row->payment_status,
                    'status_label' => $this->getPaymentStatusLabel($row->payment_status),
                    'is_eligible' => $row->is_eligible,
                    'eligibility_label' => ($row->is_eligible == 1) ? 'Eligible' : 'Not Eligible',
                    'ekyc_issue' => $row->ekyc_issue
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
        if ($status === '00') {
            return 'Approved for Payment';
        } elseif ($status === '0') {
            return 'Active for DBT issue';
        } elseif ($status === '1') {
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

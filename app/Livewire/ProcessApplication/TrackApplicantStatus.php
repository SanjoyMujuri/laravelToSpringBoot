<?php

namespace App\Livewire\ProcessApplication;

use Livewire\Component;
use App\Models\District;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Facades\ZoneDB;

class TrackApplicantStatus extends Component
{
    public string $search_type = 'aadhaar_no';
    public string $search_value = '';
    public $selected_district = '';
    public bool $is_district_disabled = false;
    public $districts = [];

    public ?array $trackResult = null;
    public string $connRead = 'psql_conRead';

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
                Log::error('Database fallback failed in TrackApplicantStatus: ' . $dbException->getMessage());
                $this->addError('search_value', 'An error occurred while tracking.');
                $this->trackResult = [];
                return;
            }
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
                DB::raw('CASE WHEN fm.detail_status = -1 THEN false ELSE true END as is_eligible'),
                DB::raw('NULL as ekyc_issue'),
                DB::raw('NULL as aadhaar_seeding_status'),
                DB::raw('NULL as payment_status'),
            ])
            ->where('fm.is_deleted', false)
            ->where('f.is_deleted', false);

        if ($this->selected_district) {
            $query->where('fm.lgd_district_code', (int) $this->selected_district);
        }

        if ($type === 'aadhaar_no') {
            $query->where('fm.aadhaar_no', $value);
        } elseif ($type === 'mobile_no') {
            $query->where('fm.mobile_no', $value);
        } elseif ($type === 'application_id') {
            if (is_numeric($value)) {
                $query->where('f.app_serial', (int) $value);
            } else {
                $query->whereRaw('f.app_serial::text = ?', [$value]);
            }
        }

        $results = $query->limit(100)->get();

        $formatted = [];
        foreach ($results as $row) {
            $formatted[] = $this->formatResultRow((array) $row, true);
        }

        return $formatted;
    }

    protected function formatResultRow(array $row, bool $isDb = false): array
    {
        $appSerial = $row['app_serial'] ?? $row['appaserial'] ?? 'N/A';
        $distCode = $row['lgd_district_code'] ?? $row['created_by_dist_code'] ?? '';
        $paymentStatus = $row['aadhaar_seeding_status'] ?? $row['payment_status'] ?? '';
        $isEligible = $row['is_eligible'] ?? null;
        $ekycIssue = $row['ekyc_issue'] ?? null;

        if ($ekycIssue !== null) {
            $ekycIssue = str_ireplace(['EKYC Available -', 'EKYC'], '', $ekycIssue);
            $ekycIssue = trim($ekycIssue, " -");
        }

        $detailStatus = $row['detail_status'] ?? null;

        if ($isDb) {
            $nextLevelRoleId = isset($row['next_level_role_id']) ? (int) $row['next_level_role_id'] : null;
            $underEnquiry = (isset($row['under_enquiry']) && ($row['under_enquiry'] === true || $row['under_enquiry'] === 'true' || $row['under_enquiry'] == 1 || $row['under_enquiry'] === 't'));

            if ($detailStatus !== null && (int) $detailStatus === -1) {
                $statusLabel = 'Rejected';
            } elseif ($nextLevelRoleId === 10) {
                if ($underEnquiry) {
                    $statusLabel = 'Under Enquiry';
                } else {
                    $statusLabel = 'Submitted';
                }
            } else {
                $statusLabel = 'In Process';
            }
        } else {
            $statusLabel = $this->getPaymentStatusLabel($paymentStatus, $isEligible, $ekycIssue, $detailStatus);
        }

        return [
            'application_id' => $distCode . $appSerial,
            'member_name' => $row['member_name'] ?? $row['membername'] ?? 'N/A',
            'mobile_no' => $row['mobile_no'] ?? $row['mobileno'] ?? 'N/A',
            'aadhaar_no' => $row['aadhaar_no'] ?? $row['aadhaarno'] ?? 'N/A',
            'payment_status' => $paymentStatus,
            'status_label' => $statusLabel,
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

    public function resetSearch(): void
    {
        $this->search_type = 'aadhaar_no';
        $this->search_value = '';
        $this->trackResult = null;
        $this->resetErrorBag();
    }

    public function render()
    {
        return view('livewire.process-application.track-applicant-status');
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

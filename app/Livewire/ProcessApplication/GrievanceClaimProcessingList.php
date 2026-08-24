<?php

namespace App\Livewire\ProcessApplication;

use App\Models\Municipality;
use App\Models\Subdivision;
use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use App\Helpers\PdfReceiptHelper;
use Livewire\Attributes\On;

class GrievanceClaimProcessingList extends Component
{
    use WithPagination;

    public $selected_district = '';
    public $filterDistrict = null;
    public $filterRuralUrban = null;
    public $filterSubdivision = null;
    public $filterBlockUrban = null;
    public $filterGpWard = null;

    // Login session locked locations
    public ?int $session_district_id = null;
    public ?int $session_subdivision_id = null;
    public ?int $session_block_mc_code = null;
    public ?int $session_gp_ward_code = null;

    public int $perPage = 10;
    public string $activeTab = 'grievance'; // 'grievance' or 'claim'
    public string $statusFilter = 'all'; // 'all', '0', '1', '2', '-1'
    public string $searchQuery = '';

    // Status fetched on demand per row
    public array $fetchedStatuses = [];

    // Details Modal State
    public bool $is_modal_open = false;
    public ?array $selected_record = null;
    public string $modal_category = 'grievance'; // 'grievance' or 'claim'

    // Properties for Application Preview Modal
    public bool $previewModalOpen = false;
    public $previewFamilyId = null;
    public array $previewFormData = [];
    public array $previewMembers = [];
    public string $previewAppSerialDisplay = '';
    public string $previewHofName = '';
    public string $previewDate = '';
    public array $uploadedDocuments = [];

    public function boot()
    {
        $this->enforceDistrictLock();
    }

    public function mount()
    {
        $this->enforceDistrictLock();
    }

    protected function enforceDistrictLock()
    {
        $select_lgd = session('lgd_session');
        if (!empty($select_lgd)) {
            if (!empty($select_lgd['district_id'])) {
                try {
                    $this->selected_district = (int) Crypt::decryptString($select_lgd['district_id']);
                    $this->filterDistrict = $this->selected_district;
                    $this->session_district_id = $this->selected_district;
                } catch (\Throwable $e) {
                    $this->selected_district = '';
                }
            }
            if (!empty($select_lgd['subdivision_id'])) {
                try {
                    $this->filterSubdivision = (int) Crypt::decryptString($select_lgd['subdivision_id']);
                    $this->session_subdivision_id = $this->filterSubdivision;
                } catch (\Throwable $e) {
                }
            }
            if (!empty($select_lgd['block_id'])) {
                try {
                    $this->session_block_mc_code = (int) Crypt::decryptString($select_lgd['block_id']);
                    $this->filterBlockUrban = $this->session_block_mc_code;
                } catch (\Throwable $e) {
                }
            }
            if (!empty($select_lgd['municipalitiy_id'])) {
                try {
                    $this->session_block_mc_code = (int) Crypt::decryptString($select_lgd['municipalitiy_id']);
                    $this->filterBlockUrban = $this->session_block_mc_code;
                } catch (\Throwable $e) {
                }
            }
            if (!empty($select_lgd['ward_id'])) {
                try {
                    $this->session_gp_ward_code = (int) Crypt::decryptString($select_lgd['ward_id']);
                    $this->filterGpWard = $this->session_gp_ward_code;
                } catch (\Throwable $e) {
                }
            }
            if (!empty($select_lgd['panchayat_id'])) {
                try {
                    $this->session_gp_ward_code = (int) Crypt::decryptString($select_lgd['panchayat_id']);
                    $this->filterGpWard = $this->session_gp_ward_code;
                } catch (\Throwable $e) {
                }
            }
        }
    }

    public function updatingPerPage()
    {
        $this->resetPage();
    }
    public function updatingSearchQuery()
    {
        $this->resetPage();
    }
    public function updatingStatusFilter()
    {
        $this->resetPage();
    }

    #[On('filtersApplied')]
    public function handleFiltersApplied($filters)
    {
        if (!empty($this->session_district_id)) {
            $this->selected_district = $this->session_district_id;
            $this->filterDistrict = $this->session_district_id;
        } elseif (!empty($filters['district_id'])) {
            $this->selected_district = $filters['district_id'];
            $this->filterDistrict = $filters['district_id'];
        }

        $this->filterRuralUrban = $filters['rural_urban'] ?? null;
        $this->filterSubdivision = !empty($this->session_subdivision_id)
            ? $this->session_subdivision_id
            : ($filters['subdivision_id'] ?? null);

        $this->filterBlockUrban = !empty($this->session_block_mc_code)
            ? $this->session_block_mc_code
            : ($filters['blockurban'] ?? null);

        $this->filterGpWard = !empty($this->session_gp_ward_code)
            ? $this->session_gp_ward_code
            : ($filters['gp_ward'] ?? null);

        $this->resetPage();
    }



    public function setStatusFilter(string $filter)
    {
        $this->statusFilter = $filter;
        $this->resetPage();
    }

    public function openModal($id, string $category)
    {
        $this->modal_category = $category;
        $this->loadSelectedRecord($id, $category);
    }

    public function getReasonName(string $category, $reasonId): string
    {
        if (empty($reasonId)) {
            return 'N/A';
        }

        $id = (int)$reasonId;
        $districtId = (int) ($this->selected_district ?: $this->filterDistrict);

        if ($districtId) {
            try {
                $connRead = \App\Facades\ZoneDB::getReadConnection($districtId);
                $table = $category === 'grievance' ? 'public.grievance_reason_master' : 'public.claim_reason_master';

                $row = DB::connection($connRead)->table($table)
                    ->select('reason_id', 'reason_name')
                    ->where('reason_id', $id)
                    ->first();
                if ($row && !empty($row->reason_name)) {
                    return $row->reason_name;
                }
            } catch (\Throwable $e) {
                // fall back to static map
            }
        }

        if ($category === 'grievance') {
            return match ($id) {
                1 => 'Applicant does not reside within West Bengal',
                2 => 'Application is not aged between 25 to 60 years',
                3 => 'Applicant is in any permanent government employment getting regular salary/ pension under the union or this state government, any statutory body, government undertaking, panchayat, municipal body, local body; teaching or non-teaching employment under this state government\'s aided educational institution, etc.',
                4 => 'Applicant pays income tax',
                5 => 'Having 3 or more rooms in urban area',
                6 => 'Having more than 50 decimals land at Municipal corporation area',
                7 => 'Herself earning more than Rs. 10,000',
                default => "Reason Code: {$id}"
            };
        } else {
            return match ($id) {
                1 => 'Application details incorrect',
                2 => 'Wrongly marked as ineligible/application rejected',
                default => "Reason Code: {$id}"
            };
        }
    }

    protected function loadSelectedRecord($id, string $category)
    {
        $districtId = (int) ($this->selected_district ?: $this->filterDistrict);
        if (empty($districtId)) return;

        try {
            $connRead = \App\Facades\ZoneDB::getReadConnection($districtId);
            $table = $category === 'grievance' ? 'dbt_apy.grievance' : 'dbt_apy.claim';
            $refCol = $category === 'grievance' ? 'grievance_reference_no' : 'claim_reference_number';

            $cols = $category === 'grievance'
                ? ['grievance_reference_no', 'app_serial', 'objector_name', 'father_name', 'mobile_no', 'applicant_name', 'aadhaar_no', 'lgd_district_code', 'lgd_block_mc_code', 'lgd_gp_ward_code', 'grievance_reason', 'remarks', 'document_path', 'grievance_status', 'created_at']
                : ['claim_reference_number', 'app_serial', 'member_name', 'mobile_no', 'aadhaar_no', 'lgd_district_code', 'lgd_block_mc_code', 'lgd_gp_ward_code', 'claim_reason', 'remarks', 'document_path', 'claim_status', 'created_at'];

            $row = DB::connection($connRead)->table($table)
                ->select($cols)
                ->where('lgd_district_code', $districtId)
                ->where($refCol, (string)$id)
                ->first();

            if ($row) {
                $recArr = (array) $row;
                $reasonCode = $category === 'grievance'
                    ? ($recArr['grievance_reason'] ?? $recArr['reason'] ?? null)
                    : ($recArr['claim_reason'] ?? $recArr['reason'] ?? null);

                $recArr['resolved_reason_name'] = $this->getReasonName($category, $reasonCode);
                $this->selected_record = $recArr;
                $this->is_modal_open = true;
            } else {
                $this->dispatch('toastr', ['type' => 'error', 'message' => 'Record not found for Reference: ' . $id]);
            }
        } catch (\Throwable $e) {
            Log::error("Failed loading selected record details: " . $e->getMessage());
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Could not load record details: ' . $e->getMessage()]);
        }
    }

    public function closeModal()
    {
        $this->is_modal_open = false;
        $this->selected_record = null;
    }

    protected function getMasterDataArray(string $filename): array
    {
        $filePath = public_path('js/master-data/' . $filename);
        if (!file_exists($filePath)) {
            $filePath = base_path('public/js/master-data/' . $filename);
            if (!file_exists($filePath)) {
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

    protected function applySubdivisionFilter($query, ?string $connRead = null)
    {
        if (empty($this->filterSubdivision)) {
            return;
        }

        $subdivId = (int) $this->filterSubdivision;

        if (empty($connRead)) {
            $districtId = (int) ($this->selected_district ?: $this->filterDistrict);
            if ($districtId) {
                try {
                    $connRead = \App\Facades\ZoneDB::getReadConnection($districtId);
                } catch (\Throwable $e) {
                }
            }
        }

        $subQuery = !empty($connRead) ? Subdivision::on($connRead) : Subdivision::query();
        $subdivisionObj = $subQuery->where('id', $subdivId)
            ->orWhere('lgd_code', $subdivId)
            ->first();

        $subId = $subdivisionObj ? $subdivisionObj->id : $subdivId;
        $subLgdCode = $subdivisionObj ? $subdivisionObj->lgd_code : $subdivId;

        $muniQuery = !empty($connRead) ? Municipality::on($connRead) : Municipality::query();
        $muniCodes = $muniQuery->where('subdivision_id', $subId)
            ->pluck('id')
            ->filter()
            ->unique()
            ->toArray();

        try {
            $ulbsMaster = $this->getMasterDataArray('ulbs.js');
            foreach ($ulbsMaster as $ulb) {
                $sdCode = (int)($ulb['sub_district_code'] ?? 0);
                if ($sdCode === (int)$subdivId || $sdCode === (int)$subId || $sdCode === (int)$subLgdCode) {
                    if (!empty($ulb['id'])) {
                        $muniCodes[] = (int)$ulb['id'];
                    }
                }
            }
        } catch (\Throwable $e) {
        }

        $validMcCodes = array_unique(array_filter(array_merge(
            [$subdivId, $subId, $subLgdCode],
            $muniCodes
        )));

        if (!empty($validMcCodes)) {
            $pgArray = '{' . implode(',', array_map('intval', $validMcCodes)) . '}';
            $query->whereRaw('lgd_block_mc_code = ANY(?::int[])', [$pgArray]);
        }
    }

    protected function formatApplicationId($item, int $districtId): string
    {
        $itemArr = (array) $item;
        $distCode = !empty($itemArr['lgd_district_code']) ? $itemArr['lgd_district_code'] : $districtId;
        $distPadded = str_pad((string)$distCode, 3, '0', STR_PAD_LEFT);

        $appSerial = !empty($itemArr['app_serial']) ? (string)$itemArr['app_serial'] : (!empty($itemArr['family_serial']) ? (string)$itemArr['family_serial'] : null);

        if (!empty($appSerial) && $appSerial !== 'N/A') {
            if (strlen($appSerial) === 12) {
                return (string)$appSerial;
            }
            return $distPadded . $appSerial;
        }

        if (!empty($itemArr['family_id'])) {
            try {
                $connRead = \App\Facades\ZoneDB::getReadConnection((int)$distCode);
                $fam = DB::connection($connRead)->table('dbt_apy.families')
                    ->select('app_serial', 'created_by_dist_code', 'lgd_district_code')
                    ->where('id', $itemArr['family_id'])
                    ->first();

                if ($fam && !empty($fam->app_serial)) {
                    $fDist = $fam->created_by_dist_code ?? $fam->lgd_district_code ?? $distCode;
                    $fDistPadded = str_pad((string)$fDist, 3, '0', STR_PAD_LEFT);
                    if (strlen((string)$fam->app_serial) === 12) {
                        return (string)$fam->app_serial;
                    }
                    return $fDistPadded . $fam->app_serial;
                }
            } catch (\Throwable $e) {
            }
        }

        return 'N/A';
    }

    public function exportExcel()
    {
        $districtId = (int) ($this->selected_district ?: $this->filterDistrict);
        if (empty($districtId)) {
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'District not selected.']);
            return;
        }

        try {
            $connRead = \App\Facades\ZoneDB::getReadConnection($districtId);

            if ($this->activeTab === 'grievance') {
                $gQuery = DB::connection($connRead)
                    ->table('dbt_apy.grievance')
                    ->select('grievance_reference_no', 'objector_name', 'father_name', 'mobile_no', 'applicant_name', 'app_serial', 'family_id', 'family_serial', 'lgd_district_code', 'lgd_block_mc_code', 'lgd_gp_ward_code', 'grievance_reason', 'remarks', 'disposal_remarks', 'created_at')
                    ->where('lgd_district_code', $districtId);

                $this->applySubdivisionFilter($gQuery, $connRead);

                if (!empty($this->filterBlockUrban)) {
                    $gQuery->where('lgd_block_mc_code', (int)$this->filterBlockUrban);
                }
                if (!empty($this->filterGpWard)) {
                    $gQuery->where('lgd_gp_ward_code', (int)$this->filterGpWard);
                }

                $items = $gQuery->orderBy('created_at', 'desc')->get();

                $exportData = [];
                foreach ($items as $idx => $item) {
                    $appId = $this->formatApplicationId($item, $districtId);

                    $reasonCode = $item->grievance_reason ?? $item->reason ?? null;
                    $reasonName = $this->getReasonName('grievance', $reasonCode);
                    $appStatus = $this->fetchSingleAppStatus($item->app_serial ?? null, $districtId, $item->family_id ?? null);

                    $exportData[] = [
                        'Sl. No.' => $idx + 1,
                        'Grievance Ref No' => $item->grievance_reference_no ?? 'N/A',
                        'Objector Name' => $item->objector_name ?? 'N/A',
                        'Objector Father Name' => $item->father_name ?? 'N/A',
                        'Objector Mobile' => $item->mobile_no ?? 'N/A',
                        'Target Beneficiary' => $item->applicant_name ?? 'N/A',
                        'Application ID' => $appId,
                        'Submitted On' => isset($item->created_at) ? date('d-m-Y h:i A', strtotime($item->created_at)) : 'N/A',
                        'Status' => $appStatus,
                        'Grievance Reason' => $reasonName,
                        'Remarks' => $item->remarks ?? $item->disposal_remarks ?? 'N/A',
                    ];
                }

                $headings = [
                    ['ANNAPURNA YOJANA - GRIEVANCE LIST'],
                    [
                        'Sl. No.',
                        'Grievance Ref No',
                        'Objector Name',
                        'Objector Father Name',
                        'Objector Mobile',
                        'Target Beneficiary',
                        'Application ID',
                        'Submitted On',
                        'Status',
                        'Grievance Reason',
                        'Remarks',
                    ]
                ];

                return \Maatwebsite\Excel\Facades\Excel::download(
                    new \App\Exports\DynamicTableExport(collect($exportData), $headings),
                    'Grievances_List_' . date('Y_m_d_H_i_s') . '.xlsx'
                );
            } else {
                $cQuery = DB::connection($connRead)
                    ->table('dbt_apy.claim')
                    ->select('claim_reference_number', 'member_name', 'mobile_no', 'aadhaar_no', 'app_serial', 'family_id', 'family_serial', 'lgd_district_code', 'lgd_block_mc_code', 'lgd_gp_ward_code', 'claim_reason', 'remarks', 'disposal_remarks', 'created_at')
                    ->where('lgd_district_code', $districtId);

                $this->applySubdivisionFilter($cQuery, $connRead);

                if (!empty($this->filterBlockUrban)) {
                    $cQuery->where('lgd_block_mc_code', (int)$this->filterBlockUrban);
                }
                if (!empty($this->filterGpWard)) {
                    $cQuery->where('lgd_gp_ward_code', (int)$this->filterGpWard);
                }

                $items = $cQuery->orderBy('created_at', 'desc')->get();

                $exportData = [];
                foreach ($items as $idx => $item) {
                    $appId = $this->formatApplicationId($item, $districtId);

                    $reasonCode = $item->claim_reason ?? $item->reason ?? null;
                    $reasonName = $this->getReasonName('claim', $reasonCode);
                    $appStatus = $this->fetchSingleAppStatus($item->app_serial ?? null, $districtId, $item->family_id ?? null);

                    $exportData[] = [
                        'Sl. No.' => $idx + 1,
                        'Claim Ref No' => $item->claim_reference_number ?? 'N/A',
                        'Member / Applicant Name' => $item->member_name ?? 'N/A',
                        'Mobile No' => $item->mobile_no ?? 'N/A',
                        'Aadhaar No' => $item->aadhaar_no ?? 'N/A',
                        'Application ID' => $appId,
                        'Submitted On' => isset($item->created_at) ? date('d-m-Y h:i A', strtotime($item->created_at)) : 'N/A',
                        'Status' => $appStatus,
                        'Claim Reason' => $reasonName,
                        'Remarks' => $item->remarks ?? $item->disposal_remarks ?? 'N/A',
                    ];
                }

                $headings = [
                    ['ANNAPURNA YOJANA - CLAIM LIST'],
                    [
                        'Sl. No.',
                        'Claim Ref No',
                        'Member / Applicant Name',
                        'Mobile No',
                        'Aadhaar No',
                        'Application ID',
                        'Submitted On',
                        'Status',
                        'Claim Reason',
                        'Remarks',
                    ]
                ];

                return \Maatwebsite\Excel\Facades\Excel::download(
                    new \App\Exports\DynamicTableExport(collect($exportData), $headings),
                    'Claims_List_' . date('Y_m_d_H_i_s') . '.xlsx'
                );
            }
        } catch (\Throwable $e) {
            Log::error("Failed exporting excel: " . $e->getMessage());
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Failed to export Excel: ' . $e->getMessage()]);
        }
    }

    public function setTab(string $tab)
    {
        $this->activeTab = $tab;
        $this->resetPage();
    }

    public function render()
    {
        $grievances = new \Illuminate\Pagination\LengthAwarePaginator([], 0, $this->perPage, 1);
        $claims = new \Illuminate\Pagination\LengthAwarePaginator([], 0, $this->perPage, 1);
        $districtId = (int) ($this->selected_district ?: $this->filterDistrict);

        if (!empty($districtId)) {
            try {
                $connRead = \App\Facades\ZoneDB::getReadConnection($districtId);
                $page = (int) (method_exists($this, 'getPage') ? $this->getPage() : 1);
                $limit = (int) $this->perPage;
                $offset = (int) max(0, ($page - 1) * $limit);

                // Grievances Query
                $gQuery = DB::connection($connRead)
                    ->table('dbt_apy.grievance')
                    ->select('grievance_reference_no', 'objector_name', 'father_name', 'applicant_name', 'mobile_no', 'app_serial', 'family_id', 'lgd_district_code', 'lgd_block_mc_code', 'lgd_gp_ward_code', 'grievance_reason', 'remarks', 'document_path', 'grievance_status', 'created_at')
                    ->where('lgd_district_code', $districtId);

                $this->applySubdivisionFilter($gQuery, $connRead);

                if (!empty($this->filterBlockUrban)) {
                    $gQuery->where('lgd_block_mc_code', (int)$this->filterBlockUrban);
                }
                if (!empty($this->filterGpWard)) {
                    $gQuery->where('lgd_gp_ward_code', (int)$this->filterGpWard);
                }

                if ($this->statusFilter !== 'all') {
                    $gQuery->where('grievance_status', (int)$this->statusFilter);
                }

                if (!empty(trim($this->searchQuery))) {
                    $q = trim($this->searchQuery);
                    $searchTerms = [$q];
                    if (is_numeric($q) && strlen($q) >= 4) {
                        $withoutDist = substr($q, 3);
                        if (!empty($withoutDist)) {
                            $searchTerms[] = $withoutDist;
                            $unpadded = ltrim($withoutDist, '0');
                            if (!empty($unpadded)) {
                                $searchTerms[] = $unpadded;
                            }
                        }
                    }
                    $searchTerms = array_unique(array_filter($searchTerms));

                    $gQuery->where(function ($query) use ($q, $searchTerms) {
                        $query->where('grievance_reference_no', 'ILIKE', "%{$q}%")
                            ->orWhere('objector_name', 'ILIKE', "%{$q}%")
                            ->orWhere('father_name', 'ILIKE', "%{$q}%")
                            ->orWhere('applicant_name', 'ILIKE', "%{$q}%")
                            ->orWhere('mobile_no', 'ILIKE', "%{$q}%");

                        foreach ($searchTerms as $term) {
                            $query->orWhereRaw('app_serial::text ILIKE ?', ["%{$term}%"]);
                            if (is_numeric($term)) {
                                $query->orWhere('app_serial', (int)$term);
                            }
                        }
                    });
                }

                $gCount = (clone $gQuery)->count();
                $gItems = $gQuery->orderBy('created_at', 'desc')
                    ->offset($offset)
                    ->limit($limit)
                    ->get()
                    ->toArray();

                $gFormatted = array_map(fn($item) => (array)$item, $gItems);
                $grievances = new \Illuminate\Pagination\LengthAwarePaginator(
                    $gFormatted,
                    $gCount,
                    $limit,
                    $page,
                    ['path' => request()->url(), 'query' => request()->query()]
                );

                // Claims Query
                $cQuery = DB::connection($connRead)
                    ->table('dbt_apy.claim')
                    ->select('claim_reference_number', 'member_name', 'mobile_no', 'aadhaar_no', 'app_serial', 'family_id', 'lgd_district_code', 'lgd_block_mc_code', 'lgd_gp_ward_code', 'claim_reason', 'remarks', 'document_path', 'claim_status', 'created_at')
                    ->where('lgd_district_code', $districtId);

                $this->applySubdivisionFilter($cQuery, $connRead);

                if (!empty($this->filterBlockUrban)) {
                    $cQuery->where('lgd_block_mc_code', (int)$this->filterBlockUrban);
                }
                if (!empty($this->filterGpWard)) {
                    $cQuery->where('lgd_gp_ward_code', (int)$this->filterGpWard);
                }

                if ($this->statusFilter !== 'all') {
                    $cQuery->where('claim_status', (int)$this->statusFilter);
                }

                if (!empty(trim($this->searchQuery))) {
                    $q = trim($this->searchQuery);
                    $searchTerms = [$q];
                    if (is_numeric($q) && strlen($q) >= 4) {
                        $withoutDist = substr($q, 3);
                        if (!empty($withoutDist)) {
                            $searchTerms[] = $withoutDist;
                            $unpadded = ltrim($withoutDist, '0');
                            if (!empty($unpadded)) {
                                $searchTerms[] = $unpadded;
                            }
                        }
                    }
                    $searchTerms = array_unique(array_filter($searchTerms));

                    $cQuery->where(function ($query) use ($q, $searchTerms) {
                        $query->where('claim_reference_number', 'ILIKE', "%{$q}%")
                            ->orWhere('member_name', 'ILIKE', "%{$q}%")
                            ->orWhere('mobile_no', 'ILIKE', "%{$q}%")
                            ->orWhere('aadhaar_no', 'ILIKE', "%{$q}%");

                        foreach ($searchTerms as $term) {
                            $query->orWhereRaw('app_serial::text ILIKE ?', ["%{$term}%"]);
                            if (is_numeric($term)) {
                                $query->orWhere('app_serial', (int)$term);
                            }
                        }
                    });
                }

                $cCount = (clone $cQuery)->count();
                $cItems = $cQuery->orderBy('created_at', 'desc')
                    ->offset($offset)
                    ->limit($limit)
                    ->get()
                    ->toArray();

                $cFormatted = array_map(fn($item) => (array)$item, $cItems);
                $claims = new \Illuminate\Pagination\LengthAwarePaginator(
                    $cFormatted,
                    $cCount,
                    $limit,
                    $page,
                    ['path' => request()->url(), 'query' => request()->query()]
                );
            } catch (\Throwable $e) {
                Log::warning("Could not fetch grievance/claim list: " . $e->getMessage());
            }
        }

        return view('livewire.claim-grievance-process.grievance-claim-processing-list', [
            'grievances' => $grievances,
            'claims' => $claims,
        ]);
    }

    public function loadRowStatus($appSerial = null, $districtCode = null, $familyId = null)
    {
        $key = (string)($appSerial ?: $familyId);
        if (empty($key)) {
            return;
        }

        $districtId = (int)($districtCode ?: ($this->selected_district ?: $this->filterDistrict));
        if (!$districtId) {
            return;
        }

        $status = $this->fetchSingleAppStatus($appSerial, $districtId, $familyId);
        $this->fetchedStatuses[$key] = $status;
    }

    protected function fetchSingleAppStatus($appSerial, int $districtId, $familyId = null): string
    {
        $ser = !empty($appSerial) ? (int)$appSerial : null;

        // 1. ElasticSearch Query
        if ($ser) {
            try {
                $elkHost = 'http://172.25.145.141:9200';
                $index = 'apy_aug_v4';
                $url = "{$elkHost}/{$index}/_search";

                $payload = [
                    'size' => 1,
                    'query' => [
                        'bool' => [
                            'must' => [
                                ['match' => ['app_serial' => $ser]],
                                ['match' => ['lgd_district_code' => $districtId]],
                            ],
                        ],
                    ],
                ];

                $response = Http::timeout(3)
                    ->withHeaders(['Content-Type' => 'application/json'])
                    ->post($url, $payload);

                if ($response->successful()) {
                    $hits = $response->json()['hits']['hits'] ?? [];
                    if (!empty($hits)) {
                        $source = $hits[0]['_source'] ?? [];
                        return $this->resolveStatusFromRow($source, true);
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        // 2. Cross Check Query
        if ($ser) {
            try {
                $cRow = DB::connection('pgsql')->table('cross_check.apy_data_prep_07082026_1526')
                    ->where('lgd_district_code', $districtId)
                    ->where('app_serial', $ser)
                    ->first();

                if ($cRow) {
                    return $this->resolveStatusFromRow((array)$cRow, true);
                }
            } catch (\Throwable $e) {
            }
        }

        // 3. Zone DB Fallback
        try {
            $connRead = \App\Facades\ZoneDB::getReadConnection($districtId);
            $query = DB::connection($connRead)->table('dbt_apy.family_members as fm')
                ->join('dbt_apy.families as f', 'fm.family_id', '=', 'f.id')
                ->where('fm.lgd_district_code', $districtId)
                ->where('fm.is_deleted', false)
                ->where('f.is_deleted', false);

            if ($ser) {
                $query->where('f.app_serial', $ser);
            } elseif ($familyId) {
                $query->where('f.id', $familyId);
            } else {
                return 'N/A';
            }

            $row = $query->select([
                'f.id as family_id',
                'f.app_serial',
                'fm.next_level_role_id',
                'fm.applying_for_annapurna_bhandar',
            ])->first();

            if ($row) {
                return $this->resolveStatusFromRow((array)$row, false);
            }
        } catch (\Throwable $e) {
        }

        return 'N/A';
    }

    protected function resolveStatusFromRow(array $row, bool $isElastic = true): string
    {
        if ($isElastic) {
            $statusRemarks = $row['status_remarks'] ?? $row['statusremarks'] ?? null;
            $exclusionRemarks = $row['exclusion_remarks'] ?? $row['exclusionremarks'] ?? null;

            if (!empty($statusRemarks) || !empty($exclusionRemarks)) {
                $remarks = !empty($exclusionRemarks) ? ' - ' . $exclusionRemarks : '';
                return trim(($statusRemarks ?? '') . $remarks, ' -');
            } else {
                $isSentVal = $row['is_sent'] ?? $row['issent'] ?? false;
                $isSent = ($isSentVal === true || $isSentVal === 'true' || $isSentVal == 1 || $isSentVal === 't');

                if ($isSent) {
                    return 'Approved For Payment';
                } else {
                    $nextLevelRoleId = null;
                    if (isset($row['next_level_role_id']) && $row['next_level_role_id'] !== null) {
                        $nextLevelRoleId = (int)$row['next_level_role_id'];
                    } elseif (isset($row['nextlevelroleid']) && $row['nextlevelroleid'] !== null) {
                        $nextLevelRoleId = (int)$row['nextlevelroleid'];
                    }

                    if ($nextLevelRoleId !== null && $nextLevelRoleId < 0) {
                        return 'Rejected & Maybe Further verified';
                    } else {
                        return 'Under Process';
                    }
                }
            }
        } else {
            $applyingForAyVal = $row['applying_for_annapurna_bhandar'] ?? $row['applyingforannapurnabhandar'] ?? null;
            $applyingForAy = ($applyingForAyVal === true || $applyingForAyVal === 'true' || $applyingForAyVal == 1 || $applyingForAyVal === 't');

            if (!$applyingForAy) {
                return 'Not applying for AY';
            } else {
                $nextLevelRoleId = null;
                if (isset($row['next_level_role_id']) && $row['next_level_role_id'] !== null) {
                    $nextLevelRoleId = (int)$row['next_level_role_id'];
                } elseif (isset($row['nextlevelroleid']) && $row['nextlevelroleid'] !== null) {
                    $nextLevelRoleId = (int)$row['nextlevelroleid'];
                }

                if ($nextLevelRoleId !== null && $nextLevelRoleId < 0) {
                    return 'Rejected & Maybe Further verified';
                } else {
                    return 'Under Process';
                }
            }
        }
    }

    public function openPreviewModal($familyId, $districtCode = null)
    {
        if (!\App\Helpers\WorkFlowPermissionHelper::canDownloadApplication()) {
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'You do not have permission to view application details.']);
            return;
        }

        try {
            $districtCode = $districtCode ?: (int)($this->selected_district ?: $this->filterDistrict);

            if (empty($familyId)) {
                $this->dispatch('toastr', ['type' => 'error', 'message' => 'Family ID not available for this record.']);
                return;
            }

            $data = PdfReceiptHelper::getApplicationDataForPdf($familyId, $districtCode);
            if (!$data) {
                $this->dispatch('toastr', ['type' => 'error', 'message' => 'Application not found.']);
                return;
            }

            $this->previewFormData = $data['formData'];
            $this->previewMembers = $data['mappedMembers'];
            $this->previewFamilyId = $familyId;
            $this->previewAppSerialDisplay = $data['appSerialDisplay'];
            $this->previewHofName = $data['hof']->member_name ?? 'N/A';
            $this->previewDate = \Carbon\Carbon::parse($data['family']->created_at)->format('d-M-Y h:i A');

            $this->uploadedDocuments = [];
            if (!empty($data['formData']['aadhaar_doc'])) {
                $this->uploadedDocuments['1050_hof'] = $data['formData']['aadhaar_doc'];
            }
            if (!empty($data['formData']['epic_doc'])) {
                $this->uploadedDocuments['102_hof'] = $data['formData']['epic_doc'];
            }
            if (!empty($data['formData']['disability_doc'])) {
                $this->uploadedDocuments['123_hof'] = $data['formData']['disability_doc'];
            }
            foreach ($data['mappedMembers'] as $idx => $member) {
                if (!empty($member['aadhaar_doc'])) {
                    $this->uploadedDocuments['1050_member_' . $idx] = $member['aadhaar_doc'];
                }
                if (!empty($member['epic_doc'])) {
                    $this->uploadedDocuments['102_member_' . $idx] = $member['epic_doc'];
                }
                if (!empty($member['disability_doc'])) {
                    $this->uploadedDocuments['123_member_' . $idx] = $member['disability_doc'];
                }
            }

            $this->previewModalOpen = true;
        } catch (\Throwable $e) {
            Log::error("Error opening preview modal: " . $e->getMessage());
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Failed to load preview data: ' . $e->getMessage()]);
        }
    }

    public function downloadApplication($familyId, $districtCode = null)
    {
        if (!\App\Helpers\WorkFlowPermissionHelper::canDownloadApplication()) {
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'You do not have permission to download applications.']);
            return;
        }

        try {
            $districtCode = $districtCode ?: (int)($this->selected_district ?: $this->filterDistrict);
            return PdfReceiptHelper::downloadApplicationPdf(
                $familyId,
                $districtCode,
                $this->previewFamilyId == $familyId ? $this->previewFormData : null,
                $this->previewFamilyId == $familyId ? $this->previewMembers : null,
                $this->previewFamilyId == $familyId ? $this->previewAppSerialDisplay : null,
                $this->previewFamilyId == $familyId ? $this->previewHofName : null,
                $this->previewFamilyId == $familyId ? $this->previewDate : null
            );
        } catch (\Throwable $e) {
            Log::error('Download application error: ' . $e->getMessage(), ['exception' => $e]);
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Failed to download application: ' . $e->getMessage()]);
        }
    }

    public function getSecureDocumentUrl($docId)
    {
        $actualDocId = $this->uploadedDocuments[$docId] ?? $docId;
        if (empty($actualDocId) || $actualDocId === 'pending' || $actualDocId === true) {
            return ['success' => false, 'message' => 'Document is not available.'];
        }

        try {
            $documentService = app(\App\Services\DocumentService::class);
            $response = $documentService->downloadDocument($actualDocId);
            if ($response->successful()) {
                $fileData = $response->body();
                $contentType = $response->header('Content-Type');
                $base64 = base64_encode($fileData);
                $typeString = is_array($contentType) ? ($contentType[0] ?? 'application/pdf') : ($contentType ?? 'application/pdf');
                return [
                    'success' => true,
                    'data' => "data:{$typeString};base64,{$base64}",
                    'type' => $typeString,
                ];
            }
        } catch (\Throwable $e) {
            Log::error('Secure doc url error: ' . $e->getMessage());
        }

        return ['success' => false, 'message' => 'Failed to retrieve document.'];
    }

    public function downloadDocument($docId)
    {
        $actualDocId = $this->uploadedDocuments[$docId] ?? $docId;
        if (empty($actualDocId) || $actualDocId === 'pending' || $actualDocId === true) {
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Document is not available.']);
            return;
        }

        try {
            $documentService = app(\App\Services\DocumentService::class);
            $response = $documentService->downloadDocument($actualDocId);
            if ($response->successful()) {
                $contentType = $response->header('Content-Type');
                $contentDisposition = $response->header('Content-Disposition');
                $filename = 'downloaded_file';

                if ($contentDisposition && preg_match('/filename="?([^"; ]+)"?/', $contentDisposition, $matches)) {
                    $filename = trim($matches[1]);
                } else {
                    $extensions = [
                        'application/msword' => '.doc',
                        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => '.docx',
                        'application/pdf' => '.pdf',
                        'image/jpeg' => '.jpg',
                        'image/png' => '.png',
                        'application/vnd.ms-excel' => '.xls',
                        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => '.xlsx',
                        'text/plain' => '.txt',
                        'application/zip' => '.zip',
                    ];

                    $typeString = is_array($contentType) ? ($contentType[0] ?? '') : ($contentType ?? '');
                    $ext = $extensions[$typeString] ?? '';
                    $filename .= $ext;
                }

                return response()->streamDownload(function () use ($response) {
                    echo $response->body();
                }, $filename, [
                    'Content-Type' => is_array($contentType) ? ($contentType[0] ?? 'application/octet-stream') : ($contentType ?? 'application/octet-stream'),
                ]);
            }
        } catch (\Throwable $e) {
            Log::error('Download document error: ' . $e->getMessage());
        }

        $this->dispatch('toastr', ['type' => 'error', 'message' => 'Failed to download document.']);
    }
}

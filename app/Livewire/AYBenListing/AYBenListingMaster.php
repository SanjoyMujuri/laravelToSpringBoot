<?php

namespace App\Livewire\AYBenListing;

use App\Exports\DynamicTableExport;
use App\Facades\ZoneDB;
use App\Helpers\WorkFlowPermissionHelper;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\On;
use Maatwebsite\Excel\Facades\Excel;

class AYBenListingMaster extends Component
{
    use WithPagination;

    public string $type = 'SELECT'; // 'SELECT', 'S', 'E', 'V', 'A', 'RE', 'RJ'
    public $selectedFamilyId = null;
    public $selectedDistCode = null;
    public $search = '';
    public $perPage = 10;

    // Filter properties (LGD scope)
    public $filterDistrict = null;
    public $filterRuralUrban = null;
    public $filterSubdivision = null;
    public $filterBlockUrban = null;
    public $filterGpWard = null;

    // Maps for address display
    public $districtsMap = [];
    public $blocksMap = [];
    public $gpsMap = [];

    protected $conn;

    public function boot()
    {
        try {
            $districtId = $this->filterDistrict;
            if (empty($districtId)) {
                $selectLgd = session('lgd_session');
                if (!empty($selectLgd['district_id'])) {
                    try {
                        $districtId = (int) Crypt::decryptString($selectLgd['district_id']);
                        $this->filterDistrict = $districtId;
                    } catch (\Exception $e) {
                        // ignore
                    }
                }
            }

            if ($districtId) {
                $this->conn = ZoneDB::getReadConnection($districtId);
            } else {
                $this->conn = ZoneDB::getReadConnection();
            }
        } catch (\Exception $e) {
            $this->conn = config('zone_database.zones.' . config('zone_database.default_zone', 'zone1') . '.zone_read', 'pgsql');
        }
    }

    public function mount($type = 'SELECT')
    {
        $this->type = strtoupper($type);
        if ($this->type === 'SELECT' && session()->has('ay_ben_listing_report_type')) {
            $this->type = session('ay_ben_listing_report_type');
        }

        $this->loadLocationMaps();

        if (session()->has('ay_ben_listing_filters')) {
            $selectLgd = session('ay_ben_listing_filters');
            $this->filterDistrict = $selectLgd['district_id'] ?? null;
            $this->filterRuralUrban = $selectLgd['rural_urban'] ?? null;
            $this->filterSubdivision = $selectLgd['subdivision_id'] ?? null;
            $this->filterBlockUrban = $selectLgd['blockurban'] ?? null;
            $this->filterGpWard = $selectLgd['gp_ward'] ?? null;
        } else {
            $selectLgd = session('lgd_session');
            if (!empty($selectLgd)) {
                if (!empty($selectLgd['district_id'])) {
                    $this->filterDistrict = (int) Crypt::decryptString($selectLgd['district_id']);
                }
                if (!empty($selectLgd['block_id'])) {
                    $this->filterBlockUrban = (int) Crypt::decryptString($selectLgd['block_id']);
                }
                if (!empty($selectLgd['subdivision_id'])) {
                    $this->filterSubdivision = (int) Crypt::decryptString($selectLgd['subdivision_id']);
                }
                if (!empty($selectLgd['municipalitiy_id'])) {
                    $this->filterBlockUrban = (int) Crypt::decryptString($selectLgd['municipalitiy_id']);
                }
                if (!empty($selectLgd['ward_id'])) {
                    $this->filterGpWard = (int) Crypt::decryptString($selectLgd['ward_id']);
                }
                if (!empty($selectLgd['panchayat_id'])) {
                    $this->filterGpWard = (int) Crypt::decryptString($selectLgd['panchayat_id']);
                }
            }
        }
    }

    public function setReportType($newType)
    {
        $newType = strtoupper($newType);

        if ($newType === 'SELECT') {
            session()->forget('ay_ben_listing_report_type');
        } else {
            session()->put('ay_ben_listing_report_type', $newType);
        }

        if ($newType === 'S' && !\App\Helpers\WorkFlowPermissionHelper::canAyBenListingSubmitted()) {
            abort(403);
        }
        if ($newType === 'E' && !\App\Helpers\WorkFlowPermissionHelper::canAyBenListingEnquiry()) {
            abort(403);
        }
        if ($newType === 'V' && !\App\Helpers\WorkFlowPermissionHelper::canAyBenListingVerified()) {
            abort(403);
        }
        if ($newType === 'A' && !\App\Helpers\WorkFlowPermissionHelper::canAyBenListingApproved()) {
            abort(403);
        }
        if ($newType === 'RE' && !\App\Helpers\WorkFlowPermissionHelper::canAyBenListingReverted()) {
            abort(403);
        }
        if ($newType === 'RJ' && !\App\Helpers\WorkFlowPermissionHelper::canAyBenListingRejected()) {
            abort(403);
        }

        $this->type = $newType;
        $this->selectedFamilyId = null; // Reset selection on tab change
        $this->resetPage();
        $this->dispatch('hideLoader');
    }

    public function viewDetails($familyId, $distCode = null)
    {
        $this->selectedFamilyId = $familyId;
        $this->selectedDistCode = $distCode ?? $this->filterDistrict;
        $this->dispatch('hideLoader');
    }

    public function closeDetails()
    {
        $this->selectedFamilyId = null;
        $this->selectedDistCode = null;
        $this->dispatch('hideLoader');
    }

    public function doSearch($value = '')
    {
        $value = trim($value);

        // Allow clearing search
        if ($value === '') {
            $this->search = '';
            $this->resetPage();
            $this->dispatch('hideLoader');
            return;
        }

        if (is_numeric($value)) {
            $len = strlen($value);
            // 10 digits = mobile, 9 digits = serial, 12 digits = district(3)+serial(9)
            if ($len === 10 || $len === 9 || $len === 12) {
                $this->search = $value;
                $this->resetPage();
            }
        } else {
            // Name search: require at least 3 characters
            if (strlen($value) >= 3) {
                $this->search = $value;
                $this->resetPage();
            }
        }

        $this->dispatch('hideLoader');
    }

    public function updatingPerPage()
    {
        $this->resetPage();
    }

    public function exportExcel()
    {
        $effectiveDistrictId = $this->filterDistrict;

        if (empty($effectiveDistrictId) || $this->type === 'SELECT') {
            $this->dispatch('hideLoader');
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Please select valid filters before exporting.']);
            return;
        }

        $query = $this->buildQuery($effectiveDistrictId);
        $results = $query->orderBy('f.app_serial')->orderBy('fm.family_serial')->orderBy('f.lgd_district_code')->orderBy('f.lgd_block_mc_code')->orderBy('f.lgd_gp_ward_code')->orderBy('fm.member_name')->get();

        $data = $results->map(function ($row) {
            $appId = ' ' . $row->lgd_district_code . $row->app_serial;
            $memberId = ' ' . $row->lgd_district_code . $row->family_serial;
            $dob = $row->date_of_birth ? Carbon::parse($row->date_of_birth)->format('d-M-Y') : '—';

            return [
                $appId,
                $memberId,
                $row->member_name ?? '—',
                $row->hof_name ?? '—',
                $row->relation_with_head_of_family ?? '—',
                $dob,
                $row->aadhaar_no ? 'XXXX-XXXX-' . substr(trim($row->aadhaar_no), -4) : '—',
                $row->epic_no ?? '—',
                $row->mobile_no ?? '—',
                $row->address ?? '—'
            ];
        });

        $headings = [
            'Application ID',
            'Member ID',
            'Member Name',
            'HOF Name',
            'Relation with HOF',
            'Date of Birth',
            'Aadhaar No',
            'EPIC No',
            'Mobile No',
            'Address'
        ];

        $reportDetails = $this->getReportDetails();
        $reportTitle = str_replace(' ', '_', $reportDetails['excelFileName']);

        $this->dispatch('hideLoader');

        return Excel::download(
            new DynamicTableExport($data, $headings),
            'AY_' . $reportTitle . '_' . date('Ymd_His') . '.xlsx'
        );
    }

    #[On('filtersApplied')]
    public function handleFiltersApplied($filters)
    {
        // If district_id is missing (e.g. block-level users whose district is
        // fixed in the session and not shown in the filter UI), fall back to
        // the value already stored in lgd_session so we never lose the district.
        if (empty($filters['district_id'])) {
            $selectLgd = session('lgd_session');
            if (!empty($selectLgd['district_id'])) {
                try {
                    $filters['district_id'] = (int) \Illuminate\Support\Facades\Crypt::decryptString($selectLgd['district_id']);
                } catch (\Exception $e) {
                    // keep null
                }
            }
        }

        if (!empty($filters['is_reset'])) {
            session()->forget('ay_ben_listing_filters');
        } else {
            session()->put('ay_ben_listing_filters', $filters);
            session()->put('ay_ben_listing_report_type', $this->type);
        }

        $this->filterDistrict = $filters['district_id'] ?? null;
        $this->filterRuralUrban = $filters['rural_urban'] ?? null;
        $this->filterSubdivision = $filters['subdivision_id'] ?? null;
        $this->filterBlockUrban = $filters['blockurban'] ?? null;
        $this->filterGpWard = $filters['gp_ward'] ?? null;

        $this->resetPage();
        $this->dispatch('hideLoader');
    }

    private function getMasterDataArray($filename, $varName)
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

    protected function loadLocationMaps()
    {
        try {
            $rawDistricts = $this->getMasterDataArray('districts.js', 'districts');
            foreach ($rawDistricts as $d) {
                $this->districtsMap[$d['id']] = strtoupper($d['text']);
            }

            $rawBlocks = $this->getMasterDataArray('blocks.js', 'blocks');
            foreach ($rawBlocks as $b) {
                $this->blocksMap[$b['id']] = strtoupper($b['text']);
            }

            $rawUlbs = $this->getMasterDataArray('ulbs.js', 'ulbs');
            foreach ($rawUlbs as $u) {
                $this->blocksMap[$u['id']] = strtoupper($u['text']);
            }

            $rawGps = $this->getMasterDataArray('gps.js', 'gps');
            foreach ($rawGps as $g) {
                $this->gpsMap[$g['id']] = strtoupper($g['text']);
            }

            $rawWards = $this->getMasterDataArray('ulb_wards.js', 'ulb_wards');
            foreach ($rawWards as $w) {
                $this->gpsMap[$w['id']] = strtoupper($w['text']);
            }
        } catch (\Exception $e) {
            Log::error('Error loading locations map: ' . $e->getMessage());
        }
    }

    public function getReportDetails()
    {
        $titles = [
            'S' => 'Submitted Beneficiaries',
            'E' => 'Enquiry Processed Beneficiaries',
            'V' => 'Verified Beneficiaries',
            'A' => 'Approved Beneficiaries',
            'RE' => 'Reverted Beneficiaries',
            'RJ' => 'Rejected Beneficiaries',
        ];

        $subtitles = [
            'S' => 'Applications submitted and pending processing.',
            'E' => 'Applications with enquiry processed status.',
            'V' => 'Applications verified by the Verifier role.',
            'A' => 'Applications approved by the Approver role.',
            'RE' => 'Applications that have been reverted back for correction.',
            'RJ' => 'Applications that have been permanently rejected.',
        ];

        $excelFileName = [
            'S' => 'Submitted_Beneficiaries',
            'E' => 'Enquiry_Processed_Beneficiaries',
            'V' => 'Verified_Beneficiaries',
            'A' => 'Approved_Beneficiaries',
            'RE' => 'Reverted_Beneficiaries',
            'RJ' => 'Rejected_Beneficiaries',
        ];

        return [
            'title' => $titles[$this->type] ?? 'Beneficiary List Report',
            'subtitle' => $subtitles[$this->type] ?? 'Beneficiary listing applied in Annapurna Yojana.',
            'excelFileName' => $excelFileName[$this->type] ?? 'Beneficiary_List_Report',
        ];
    }

    private function buildQuery($effectiveDistrictId)
    {
        // Re-evaluate connection based on effective district because boot() runs before filter updates
        try {
            $this->conn = ZoneDB::getReadConnection($effectiveDistrictId);
        } catch (\Exception $e) {
            $this->conn = config('zone_database.zones.' . config('zone_database.default_zone', 'zone1') . '.zone_read', 'pgsql');
        }

        // Base Query Builder
        $query = DB::connection($this->conn)
            ->table('dbt_apy.families as f')
            ->join('dbt_apy.family_members as fm', function ($join) {
                $join->on('f.id', '=', 'fm.family_id')
                    ->on('f.lgd_district_code', '=', 'fm.lgd_district_code');
            })
            ->where('f.lgd_district_code', (int) $effectiveDistrictId)
            ->where('fm.lgd_district_code', (int) $effectiveDistrictId)
            ->where('fm.applying_for_annapurna_bhandar', true)
            ->where('f.is_deleted', false)
            ->where('fm.is_deleted', false)
            ->orderBy('f.app_serial')->orderBy('fm.family_serial')->orderBy('f.lgd_district_code')->orderBy('f.lgd_block_mc_code')->orderBy('f.lgd_gp_ward_code')->orderBy('fm.member_name');

        // Apply Report Type filters
        switch ($this->type) {
            case 'S':
                // Submitted: next_level_role_id = 10
                $query->where('fm.next_level_role_id', 10);
                break;
            case 'E':
                // Enquiry Processed: next_level_role_id IN (13, 14, 15)
                $query->where(function ($q) {
                    $q->where('fm.next_level_role_id', 13)
                        ->orWhere('fm.next_level_role_id', 14)
                        ->orWhere('fm.next_level_role_id', 15);
                });
                break;
            case 'V':
                // Verified: next_level_role_id = 20
                $query->where('fm.next_level_role_id', 20);
                break;
            case 'A':
                // Approved: next_level_role_id = 30
                $query->where('fm.next_level_role_id', 30);
                break;
            case 'RE':
                // Reverted: next_level_role_id between 4 and 9 (inclusive)
                $query->whereBetween('fm.next_level_role_id', [4, 9]);
                break;
            case 'RJ':
                // Rejected: next_level_role_id < 0
                $query->where('fm.next_level_role_id', '<', 0);
                break;
        }

        // Apply other LGD filters if selected
        if (!empty($this->filterBlockUrban)) {
            $query->where('f.lgd_block_mc_code', (int) $this->filterBlockUrban);
        } elseif (!empty($this->filterSubdivision)) {
            $query->where('f.lgd_block_mc_code', (int) $this->filterSubdivision);
        }

        if (!empty($this->filterGpWard)) {
            $query->where('f.lgd_gp_ward_code', (int) $this->filterGpWard);
        }

        // Apply Search filters
        if (!empty(trim($this->search))) {
            $searchVal = trim($this->search);
            $query->where(function ($q) use ($searchVal) {
                if (is_numeric($searchVal)) {
                    $len = strlen($searchVal);
                    if ($len === 10) {
                        $q->where('fm.mobile_no', $searchVal);
                    } elseif ($len === 12) {
                        $q->where('fm.aadhaar_no', $searchVal)
                            ->orWhere(function ($q) use ($searchVal) {
                                $serial = substr($searchVal, 3);
                                $q->where('f.app_serial', (int) $serial)
                                    ->orWhere('fm.family_serial', (int) $serial);
                            });
                    } elseif ($len === 9) {
                        $q->where('f.app_serial', (int) $searchVal)
                            ->orWhere('fm.family_serial', (int) $searchVal);
                    } else {
                        $q->where('epic_no', $searchVal);
                    }
                } else {
                    $q->whereRaw("LOWER(fm.member_name) LIKE ?", ['%' . strtolower($searchVal) . '%']);
                }
            });
        }

        $query->select([
            'f.id as family_id',
            'f.lgd_district_code',
            'f.lgd_block_mc_code',
            'f.lgd_gp_ward_code',
            'f.address',
            'f.area_type',
            'f.app_serial',
            'f.next_level_role_id',
            'fm.family_serial',
            'fm.member_name',
            'fm.relation_with_head_of_family',
            'fm.date_of_birth',
            'fm.aadhaar_no',
            'fm.mobile_no',
            'fm.create_mode',
            'fm.epic_no',
            DB::raw("(SELECT hof.member_name FROM dbt_apy.family_members hof WHERE hof.family_id = f.id AND hof.is_hof = TRUE AND hof.is_deleted = FALSE LIMIT 1) as hof_name")
        ]);

        return $query;
    }

    private function getGridCols()
    {
        $canS = WorkFlowPermissionHelper::canAyBenListingSubmitted() ? 1 : 0;
        $canE = WorkFlowPermissionHelper::canAyBenListingEnquiry() ? 1 : 0;
        $canV = WorkFlowPermissionHelper::canAyBenListingVerified() ? 1 : 0;
        $canA = WorkFlowPermissionHelper::canAyBenListingApproved() ? 1 : 0;
        $canRe = WorkFlowPermissionHelper::canAyBenListingReverted() ? 1 : 0;
        $canRj = WorkFlowPermissionHelper::canAyBenListingRejected() ? 1 : 0;
        $totalCards = $canS + $canE + $canV + $canA + $canRe + $canRj;

        if ($totalCards == 2) {
            return 'lg:grid-cols-2 lg:max-w-3xl lg:mx-auto';
        } elseif ($totalCards == 1) {
            return 'lg:grid-cols-1 lg:max-w-sm lg:mx-auto';
        }

        return 'lg:grid-cols-3';
    }

    public function render()
    {
        $effectiveDistrictId = $this->filterDistrict;

        // If no district is specified or type is SELECT, return empty list
        if (empty($effectiveDistrictId) || $this->type === 'SELECT') {
            $beneficiaries = new \Illuminate\Pagination\LengthAwarePaginator([], 0, $this->perPage);
            return view('livewire.a-y-ben-listing.a-y-ben-listing-master', [
                'beneficiaries' => $beneficiaries,
                'reportDetails' => $this->getReportDetails(),
                'gridCols' => $this->getGridCols(),
            ]);
        }

        $query = $this->buildQuery($effectiveDistrictId);

        $paginated = $query->orderBy('f.id', 'desc')->paginate($this->perPage);

        return view('livewire.a-y-ben-listing.a-y-ben-listing-master', [
            'beneficiaries' => $paginated,
            'reportDetails' => $this->getReportDetails(),
            'gridCols' => $this->getGridCols(),
        ]);
    }
}

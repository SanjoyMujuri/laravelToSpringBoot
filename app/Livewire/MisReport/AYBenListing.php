<?php

namespace App\Livewire\MisReport;

use App\Facades\ZoneDB;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Livewire\Component;
use Livewire\WithPagination;

class AYBenListing extends Component
{
    use WithPagination;

    public $search = '';
    public $perPage = 10;

    // LGD Filter values received from FilterLgdMaster
    public $filterDistrictId    = null;
    public $filterRuralUrban    = null;
    public $filterSubdivisionId = null;
    public $filterBlockurban    = null;
    public $filterGpWard        = null;

    public $district_id;
    public $subdivision_id;
    public $blockurban;
    public $rural_urban;

    // Maps for address display
    public $districtsMap = [];
    public $blocksMap    = [];
    public $gpsMap       = [];
    public $select_lgd   = [];

    public $expandedFamilyId = null;
    public $familyMembers    = [];

    public $unmaskedFamilyAadhaars = [];

    protected $conn;

    protected $listeners = [
        'filtersApplied' => 'applyLgdFilters',
    ];

    public function applyLgdFilters($filters)
    {
        $this->filterDistrictId    = $filters['district_id']    ?? null;
        $this->filterRuralUrban    = $filters['rural_urban']    ?? null;
        $this->filterSubdivisionId = $filters['subdivision_id'] ?? null;
        $this->filterBlockurban    = $filters['blockurban']     ?? null;
        $this->filterGpWard        = $filters['gp_ward']        ?? null;
        $this->resetPage();
        $this->dispatch('hideLoader');
    }

    public function toggleFamilyMembers($familyId)
    {
        if ($this->expandedFamilyId === $familyId) {
            $this->expandedFamilyId = null;
            $this->familyMembers = [];
        } else {
            $this->expandedFamilyId = $familyId;
            $this->familyMembers = json_decode(json_encode(DB::connection($this->conn)
                ->table('dbt_apy.family_members as fm')->join('dbt_apy.families as fd', function ($join) {
                    $join->on('fm.family_id', '=', 'fd.id');
                })
                ->where('fm.family_id', $familyId)
                ->where('fm.is_deleted', false)
                ->select('fm.id', 'fm.member_name', 'fm.relation_with_head_of_family', 'fm.aadhaar_no', 'fm.mobile_no', 'fd.created_by_dist_code', 'fm.family_serial', 'fd.app_serial')
                ->get()), true);
        }
        $this->dispatch('hideLoader');
    }

    public function toggleFamilyAadhaar($id)
    {
        if (in_array($id, $this->unmaskedFamilyAadhaars)) {
            $this->unmaskedFamilyAadhaars = array_values(array_diff($this->unmaskedFamilyAadhaars, [$id]));
        } else {
            $this->unmaskedFamilyAadhaars[] = $id;
        }
    }

    public function boot()
    {
        $this->conn = ZoneDB::getReadConnection();
    }

    public function mount()
    {
        $this->loadLocationMaps();
        $select_lgd = session('lgd_session');
        if (!empty($select_lgd['district_id'])) {
            $this->district_id = (int) Crypt::decryptString($select_lgd['district_id']);
        }

        if (!empty($select_lgd['block_id'])) {
            $this->blockurban  = (int) Crypt::decryptString($select_lgd['block_id']);
            $this->rural_urban = 2;
        }

        if (!empty($select_lgd['subdivision_id'])) {
            $this->subdivision_id = (int) Crypt::decryptString($select_lgd['subdivision_id']);
            $this->rural_urban    = 1;
        }
    }

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function updatedPerPage()
    {
        $this->resetPage();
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

    public function render()
    {
        // Prefer the filter panel value; fall back to mount()-provided value
        $effectiveDistrictId = $this->filterDistrictId ?? $this->district_id;

        if (!empty($effectiveDistrictId)) {
            $whereCon = 't.lgd_district_code = ' . (int)$effectiveDistrictId;
        } else {
            $whereCon = '1=0';
        }

        // Block / Municipality
        $effectiveBlockurban = $this->filterBlockurban ?? $this->blockurban;
        if (!empty($effectiveBlockurban)) {
            $whereCon .= ' and t.lgd_block_mc_code = ' . (int)$effectiveBlockurban;
        }

        // Subdivision
        $effectiveSubdivision = $this->filterSubdivisionId ?? $this->subdivision_id;
        if (empty($effectiveBlockurban) && !empty($effectiveSubdivision)) {
            $whereCon .= ' and t.lgd_block_mc_code = ' . (int)$effectiveSubdivision;
        }

        // Optional GP / Ward filter
        if (!empty($this->filterGpWard)) {
            $whereCon .= ' and t.lgd_gp_ward_code = ' . (int)$this->filterGpWard;
        }

        if (! empty(trim($this->search))) {
            $searchValue = trim($this->search);
            $searchTerm = strtolower($searchValue);
            $numWhere = [];

            $numWhere[] = "LOWER(t.ben_name) LIKE '%" . addslashes($searchTerm) . "%'";
            $numWhere[] = "t.aadhaar_no LIKE '%" . addslashes($searchTerm) . "%'";

            $whereCon .= " and (" . implode(' OR ', $numWhere) . ")";
        }

        $baseSql = "SELECT t.id, t.family_id, t.member_id, t.ben_name, t.ben_aadhaar,
            t.payment_status, t.lgd_block_mc_code, t.lgd_gp_ward_code,
            t.is_hof, t.member_name, t.gender, t.applying_for_annapurna_bhandar,
            t.date_of_birth, t.mobile_no, t.aadhaar_no, t.create_mode,
            t.lgd_district_code, t.ben_district_code
            FROM cross_check.lb_data_paid_apy AS t
            WHERE t.aadhaar_no IS NOT NULL AND " . $whereCon;

        $countSql = "SELECT COUNT(1) as total FROM cross_check.lb_data_paid_apy AS t WHERE t.aadhaar_no IS NOT NULL AND " . $whereCon;
        $totalResult = DB::connection($this->conn)->select($countSql);
        $total = $totalResult[0]->total ?? 0;

        $page = method_exists($this, 'getPage') ? $this->getPage() : ($this->page ?? 1);
        $perPage = $this->perPage;
        $offset = ($page - 1) * $perPage;

        $sql = $baseSql . " ORDER BY t.id DESC LIMIT $perPage OFFSET $offset";
        $items = DB::connection($this->conn)->select($sql);

        $beneficiaries = new LengthAwarePaginator(
            $items,
            $total,
            $perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );

        return view('livewire.mis-report.a-y-ben-listing', [
            'beneficiaries' => $beneficiaries,
        ]);
    }
}

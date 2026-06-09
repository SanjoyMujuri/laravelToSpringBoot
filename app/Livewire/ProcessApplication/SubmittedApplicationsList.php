<?php

namespace App\Livewire\ProcessApplication;

use App\Facades\ZoneDB;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Livewire\Component;
use Livewire\WithPagination;

class SubmittedApplicationsList extends Component
{
    use WithPagination;

    public $search = '';

    public $createMode = '';

    public $perPage = 10;

    // Location names mapping
    public $districtsMap = [];

    public $blocksMap = [];

    public $gpsMap = [];

    public $expandedFamilyId = null;

    public $familyMembers = [];

    protected $conn;

    public function toggleFamilyMembers($familyId)
    {
        if ($this->expandedFamilyId === $familyId) {
            $this->expandedFamilyId = null;
            $this->familyMembers = [];
        } else {
            $this->expandedFamilyId = $familyId;
            $this->familyMembers = json_decode(json_encode(DB::connection($this->conn)
                ->table('dbt_apy.family_members')
                ->where('family_id', $familyId)
                ->where('is_deleted', false)
                ->where('is_hof', false)
                ->select('member_name', 'relation_with_head_of_family', 'aadhaar_no', 'mobile_no')
                ->get()), true);
        }
    }

    public function boot()
    {
        $this->conn = ZoneDB::getReadConnection();
    }

    public function mount()
    {
        $this->loadLocationMaps();
        // Initialization that only runs once
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingCreateMode()
    {
        $this->resetPage();
    }

    private function getMasterDataArray($filename, $varName)
    {
        $filePath = public_path('js/master-data/'.$filename);
        if (! file_exists($filePath)) {
            $filePath = base_path('public/js/master-data/'.$filename);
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
            // Districts
            $rawDistricts = $this->getMasterDataArray('districts.js', 'districts');
            foreach ($rawDistricts as $d) {
                $this->districtsMap[$d['id']] = strtoupper($d['text']);
            }

            // Blocks and ULBs
            $rawBlocks = $this->getMasterDataArray('blocks.js', 'blocks');
            foreach ($rawBlocks as $b) {
                $this->blocksMap[$b['id']] = strtoupper($b['text']);
            }
            $rawUlbs = $this->getMasterDataArray('ulbs.js', 'ulbs');
            foreach ($rawUlbs as $u) {
                $this->blocksMap[$u['id']] = strtoupper($u['text']);
            }

            // GPs and Wards
            $rawGps = $this->getMasterDataArray('gps.js', 'gps');
            foreach ($rawGps as $g) {
                $this->gpsMap[$g['id']] = strtoupper($g['text']);
            }
            $rawWards = $this->getMasterDataArray('ulb_wards.js', 'ulb_wards');
            foreach ($rawWards as $w) {
                $this->gpsMap[$w['id']] = strtoupper($w['text']);
            }
        } catch (\Exception $e) {
            Log::error('Error loading locations map: '.$e->getMessage());
        }
    }

    public function render()
    {
        $whereCon = '1=1 ';
        // Apply LGD Location session filter
        $selectLgd = session('lgd_session');
        if (! empty($selectLgd['district_id'])) {
            $districtId = (int) Crypt::decryptString($selectLgd['district_id']);
            $whereCon = 'and f.created_by_dist_code = '.$districtId;
            // $query->where('f.created_by_dist_code', $districtId);
        }

        if (! empty($selectLgd['block_id'])) {
            $blockId = (int) Crypt::decryptString($selectLgd['block_id']);
            $whereCon = 'and f.created_by_local_body_code = '.$blockId;
            // $query->where('f.created_by_local_body_code', $blockId);
        }

        if (! empty($selectLgd['subdivision_id'])) {
            $subdivId = (int) Crypt::decryptString($selectLgd['subdivision_id']);
            $whereCon = 'and f.created_by_local_body_code = '.$subdivId;
            // $query->where('f.created_by_local_body_code', $subdivId);
        }

        // Apply search term
        if (! empty(trim($this->search))) {
            $searchValue = trim($this->search);
            $length = strlen($searchValue);

            if ($length === 10 && is_numeric($searchValue)) {
                $whereCon .= " and fm.mobile_no = '".addslashes($searchValue)."'";
            } elseif ($length === 12 && is_numeric($searchValue)) {
                $whereCon .= " and fm.aadhaar_no = '".addslashes($searchValue)."'";
            } else {
                $searchTerm = strtolower($searchValue);
                $whereCon .= " and LOWER(fm.member_name) LIKE '%".addslashes($searchTerm)."%'";
            }
        }

        if (! empty($this->createMode)) {
            $mode = strtolower(trim($this->createMode));
            if ($mode === 'o') {
                $whereCon .= " and (f.create_mode = 'O' or f.create_mode = 'o')";
            } 
            // elseif ($mode === 'c') {
            //     $whereCon .= " and (f.create_mode = 'C' or f.create_mode = 'c')";
            // }
        }

        $baseSql = 'SELECT f.id as family_id, f.tmp_application_id as application_id, f.created_at, f.updated_at, f.lgd_district_code, f.lgd_block_mc_code, f.lgd_gp_ward_code, fm.member_name as hof_name, fm.mobile_no as contact_no, fm.aadhaar_no as hof_aadhaar from dbt_apy.families as f inner join dbt_apy.family_members as fm on fm.family_id = f.id where fm.is_hof = true and fm.is_deleted = false  and f.next_level_role_id = 10 '.$whereCon.'';

        // Count for pagination
        $countSql = 'SELECT COUNT(1) as total FROM dbt_apy.families as f inner join dbt_apy.family_members as fm on fm.family_id = f.id where fm.is_hof = true and fm.is_deleted = false  and f.next_level_role_id = 10 '.$whereCon.'';
        $totalResult = DB::connection($this->conn)->select($countSql);
        $total = $totalResult[0]->total ?? 0;

        // Paginated results
        $page = method_exists($this, 'getPage') ? $this->getPage() : ($this->page ?? 1);
        $perPage = $this->perPage;
        $offset = ($page - 1) * $perPage;

        $sql = $baseSql." ORDER BY f.created_at ASC LIMIT $perPage OFFSET $offset";
        $items = DB::connection($this->conn)->select($sql);

        $submissions = new LengthAwarePaginator(
            $items,
            $total,
            $perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );

        return view('livewire.process-application.submitted-applications-list', [
            'submissions' => $submissions,
            // 'conn' => $this->conn,
        ]);
    }
}

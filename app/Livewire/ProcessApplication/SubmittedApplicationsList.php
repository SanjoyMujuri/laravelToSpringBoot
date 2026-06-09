<?php

namespace App\Livewire\ProcessApplication;

use App\Facades\ZoneDB;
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
        $this->conn = \App\Facades\ZoneDB::getReadConnection();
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
            Log::error('Error loading locations map: ' . $e->getMessage());
        }
    }

    public function render()
    {
        $query = DB::connection($this->conn)->table('dbt_apy.families as f')
            ->join('dbt_apy.family_members as fm', 'fm.family_id', '=', 'f.id')
            ->where('fm.is_hof', true)
            ->where('fm.is_deleted', false)
            ->where('f.application_status', 'SUBMITTED')
            ->where('f.next_level_role_id', 10)
            // ->where('f.create_mode', '!=', 'C')
            ->selectRaw(
                "f.id as family_id,
                    f.tmp_application_id as application_id,
                    f.created_at,
                    f.updated_at,
                    f.lgd_district_code,
                    f.lgd_block_mc_code,
                    f.lgd_gp_ward_code,
                    fm.member_name as hof_name,
                    fm.mobile_no as contact_no,
                    fm.aadhaar_no as hof_aadhaar"
            )
            ->orderBy('f.created_at', 'asc');

        // Apply LGD Location session filter
        $selectLgd = session('lgd_session');
        if (! empty($selectLgd['district_id'])) {
            $districtId = (int) Crypt::decryptString($selectLgd['district_id']);
            $query->where('f.created_by_dist_code', $districtId);
        }

        if (! empty($selectLgd['block_id'])) {
            $blockId = (int) Crypt::decryptString($selectLgd['block_id']);
            $query->where('f.created_by_local_body_code', $blockId);
        }

        if (! empty($selectLgd['subdivision_id'])) {
            $subdivId = (int) Crypt::decryptString($selectLgd['subdivision_id']);
            $query->where('f.created_by_local_body_code', $subdivId);
        }

        // Apply search term
        // if (! empty(trim($this->search))) {
        //     $searchTerm = '%' . strtolower(trim($this->search)) . '%';
        //     $query->where(function ($q) use ($searchTerm) {
        //         $q->where(DB::raw('LOWER(CAST(f.tmp_application_id AS VARCHAR))'), 'like', $searchTerm)
        //             ->orWhere(DB::raw('LOWER(fm.member_name)'), 'like', $searchTerm)
        //             ->orWhere('fm.mobile_no', 'like', $searchTerm)
        //             ->orWhere('fm.aadhaar_no', 'like', $searchTerm);
        //     });
        // }
        if (! empty(trim($this->search))) {
            $searchValue = trim($this->search);
            $length = strlen($searchValue);

            $query->where(function ($q) use ($searchValue, $length) {
                if ($length === 10 && is_numeric($searchValue)) {
                    $q->where('fm.mobile_no', $searchValue);
                } elseif ($length === 12 && is_numeric($searchValue)) {
                    $q->where('fm.aadhaar_no', $searchValue);
                } else {
                    $searchTerm = '%' . strtolower($searchValue) . '%';
                    $q->where(DB::raw('LOWER(fm.member_name)'), 'like', $searchTerm);
                }
            });
        }

        if (! empty($this->createMode)) {
            $mode = strtolower(trim($this->createMode));
            if ($mode === 'o') {
                $query->where(function ($q) {
                    $q->where('f.create_mode', 'O')
                      ->orWhere('f.create_mode', 'o');
                });
            } elseif ($mode === 'c') {
                $query->where(function ($q) {
                    $q->where('f.create_mode', 'C')
                      ->orWhere('f.create_mode', 'c');
                });
            }
        }

        // dd($this->conn);
        $page = $this->getPage() ?: 1;
        $totalQuery = clone $query;
        $totalCount = $totalQuery->count(\Illuminate\Support\Facades\DB::raw('1'));

        $offset = ($page - 1) * $this->perPage;
        $items = $query->offset($offset)->limit($this->perPage)->get();

        $submissions = new \Illuminate\Pagination\LengthAwarePaginator(
            $items,
            $totalCount,
            $this->perPage,
            $page,
            ['path' => \Illuminate\Pagination\Paginator::resolveCurrentPath()]
        );


        return view('livewire.process-application.submitted-applications-list', [
            'submissions' => $submissions,
            // 'conn' => $this->conn,
        ]);
    }
}

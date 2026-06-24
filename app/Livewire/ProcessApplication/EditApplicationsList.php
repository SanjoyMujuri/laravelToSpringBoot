<?php

namespace App\Livewire\ProcessApplication;

use App\Facades\ZoneDB;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\On;

class EditApplicationsList extends Component
{
    use WithPagination;

    public $search = '';
    public $createModeFilter = '';
    public $perPage = 10;

    public $districtsMap = [];
    public $blocksMap = [];
    public $gpsMap = [];

    // Filter properties
    public $filterDistrict = null;
    public $filterRuralUrban = null;
    public $filterSubdivision = null;
    public $filterBlockUrban = null;
    public $filterGpWard = null;
    public $filterEntryBy = 'All';

    protected $conn;

    #[On('filtersApplied')]
    public function filtersApplied(array $filters): void
    {
        $this->filterDistrict = $filters['district_id'] ?? null;
        $this->filterRuralUrban = $filters['rural_urban'] ?? null;
        $this->filterSubdivision = $filters['subdivision_id'] ?? null;
        $this->filterBlockUrban = $filters['blockurban'] ?? null;
        $this->filterGpWard = $filters['gp_ward'] ?? null;
        $this->filterEntryBy = $filters['entry_by'] ?? 'All';

        try {
            if ($this->filterDistrict) {
                $this->conn = ZoneDB::getReadConnection($this->filterDistrict);
            } else {
                $this->conn = ZoneDB::getReadConnection();
            }
        } catch (\Exception $e) {
            $this->conn = config('zone_database.zones.' . config('zone_database.default_zone', 'zone1') . '.zone_read', 'pgsql');
        }

        $this->resetPage();
    }

    public function boot()
    {
        try {
            if ($this->filterDistrict) {
                $this->conn = ZoneDB::getReadConnection($this->filterDistrict);
            } else {
                $this->conn = ZoneDB::getReadConnection();
            }
        } catch (\Exception $e) {
            $this->conn = config('zone_database.zones.' . config('zone_database.default_zone', 'zone1') . '.zone_read', 'pgsql');
        }
    }

    public function mount()
    {
        $this->loadLocationMaps();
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

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingCreateModeFilter()
    {
        $this->resetPage();
    }

    public function edit($familyId)
    {
        try {
            $family = DB::connection($this->conn)->table('dbt_apy.families')
                ->select('tmp_application_id', 'lgd_district_code', 'next_level_role_id', 'application_status')
                ->where('id', $familyId)
                ->first();

            if (! $family || $family->next_level_role_id != 10 || $family->application_status != 'SUBMITTED') {
                $this->dispatch('toastr', ['type' => 'error', 'message' => 'Application not found.']);

                return;
            }

            // Explicitly clear editing flags to force AnnapurnaYojanaFormEdit to load fresh from the DB
            session()->forget('annapurna_is_draft_editing');
            session()->forget('annapurna_is_enquiry_editing');

            $appId = $family->tmp_application_id ? $family->tmp_application_id : $familyId;
            $dId = $family->lgd_district_code ?? '';

            return redirect()->to(route('form-edit').'?app_id='.urlencode(Crypt::encryptString($appId)).'&d_id='.urlencode(Crypt::encryptString($dId)));
        } catch (\Exception $e) {
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Failed to initiate edit.']);
        }
    }

    public function render()
    {
        $query = DB::connection($this->conn)->table('dbt_apy.families as f')
            ->join('dbt_apy.family_members as fm', function ($join) {
                $join->on('fm.family_id', '=', 'f.id')
                     ->where('fm.is_hof', true)
                     ->where('fm.is_deleted', false);
            })
            ->where('f.next_level_role_id', 10)
            ->where('f.application_status', 'SUBMITTED');

        $hasComponentFilters = $this->filterDistrict || $this->filterSubdivision || $this->filterBlockUrban || $this->filterGpWard;

        if ($hasComponentFilters) {
            if ($this->filterDistrict) {
                $query->where('f.created_by_dist_code', (int)$this->filterDistrict);
            }
            if ($this->filterSubdivision) {
                $query->where('f.created_by_local_body_code', (int)$this->filterSubdivision);
            }
            if ($this->filterBlockUrban) {
                $query->where('f.lgd_block_mc_code', (int)$this->filterBlockUrban);
            }
            if ($this->filterGpWard) {
                $query->where('f.lgd_gp_ward_code', (int)$this->filterGpWard);
            }
        } else {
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
        }

        // Apply search term   
        if (! empty(trim($this->search))) {
            $searchValue = trim($this->search);
            $length = strlen($searchValue);

            if (is_numeric($searchValue)) {
                $numWhere = [];
                if ($length === 10) {
                    $numWhere[] = "fm.mobile_no = '".addslashes($searchValue)."'";
                }
                if ($length === 12) {
                    // $numWhere[] = "fm.aadhaar_no = '".addslashes($searchValue)."'";
                    $numWhere[] = "trim(fm.aadhaar_no) = '" . addslashes(trim($searchValue)) . "'";
                }
                $numWhere[] = "CONCAT(LPAD(f.created_by_dist_code::text, 3, '0'), f.app_serial::text) = '".addslashes($searchValue)."'";
                $numWhere[] = "f.app_serial::text = '".addslashes($searchValue)."'";
                
                $query->whereRaw("(" . implode(' OR ', $numWhere) . ")");
            } else {
                $searchTerm = strtolower($searchValue);
                $query->whereRaw("LOWER(fm.member_name) LIKE '%".addslashes($searchTerm)."%'");
            }
        }

        // Apply creation mode filter (O/o or C/c)
        if (!empty($this->createModeFilter)) {
            if (strtoupper($this->createModeFilter) === 'O') {
                $query->where(function ($q) {
                    $q->where('f.create_mode', 'O')->orWhere('f.create_mode', 'o');
                });
            } elseif (strtoupper($this->createModeFilter) === 'C') {
                $query->where(function ($q) {
                    $q->where('f.create_mode', 'C')->orWhere('f.create_mode', 'c');
                });
            }
        }

        $total = $query->count();

        $page = method_exists($this, 'getPage') ? $this->getPage() : ($this->page ?? 1);
        $perPage = $this->perPage;
        $offset = ($page - 1) * $perPage;

        $items = $query->select([
            'f.id as family_id',
            'f.created_at',
            'f.create_mode',
            'fm.id as member_id',
            'fm.member_name as hof_name',
            'fm.mobile_no as contact_no',
            'fm.aadhaar_no as hof_aadhaar',
            'f.application_status',
            'f.lgd_district_code',
            'f.lgd_block_mc_code',
            'f.lgd_gp_ward_code'
        ])
        ->selectRaw("CASE WHEN f.app_serial IS NOT NULL THEN CONCAT(LPAD(f.created_by_dist_code::text, 3, '0'), f.app_serial::text) ELSE f.tmp_application_id::text END as application_id")
        ->orderBy('f.created_at', 'asc')
        ->offset($offset)
        ->limit($perPage)
        ->get();

        $applications = new LengthAwarePaginator(
            $items,
            $total,
            $perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );

        return view('livewire.process-application.edit-applications-list', [
            'applications' => $applications,
        ]);
    }
}


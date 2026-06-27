<?php

namespace App\Livewire\ProcessApplication;

use App\Facades\ZoneDB;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\On;

class ApproverApplicationsList extends Component
{
    use WithPagination;

    public $search = '';

    public $isSearchClicked = false;

    public $createMode = 'o';

    public $perPage = 10;

    // Filter properties
    public $filterDistrict = null;

    public $filterRuralUrban = null;

    public $filterSubdivision = null;

    public $filterBlockUrban = null;

    public $filterGpWard = null;

    public $filterEntryBy = 'All';

    protected $conn;

    public function boot()
    {
        try {
            $districtId = $this->filterDistrict;
            if (empty($districtId)) {
                $selectLgd = session('lgd_session');
                if (! empty($selectLgd['district_id'])) {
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

    public function mount()
    {
        $selectLgd = session('lgd_session');
        if (! empty($selectLgd)) {
            if (! empty($selectLgd['district_id'])) {
                $this->filterDistrict = (int) Crypt::decryptString($selectLgd['district_id']);
                try {
                    $this->conn = ZoneDB::getReadConnection($this->filterDistrict);
                } catch (\Exception $e) {
                    // fall back
                }
            }
            if (! empty($selectLgd['block_id'])) {
                $this->filterBlockUrban = (int) Crypt::decryptString($selectLgd['block_id']);
            }
            if (! empty($selectLgd['subdivision_id'])) {
                $this->filterSubdivision = (int) Crypt::decryptString($selectLgd['subdivision_id']);
            }
            if (! empty($selectLgd['municipalitiy_id'])) {
                $this->filterBlockUrban = (int) Crypt::decryptString($selectLgd['municipalitiy_id']);
            }
            if (! empty($selectLgd['ward_id'])) {
                $this->filterGpWard = (int) Crypt::decryptString($selectLgd['ward_id']);
            }
            if (! empty($selectLgd['panchayat_id'])) {
                $this->filterGpWard = (int) Crypt::decryptString($selectLgd['panchayat_id']);
            }
        }
    }

    public function updatingSearch()
    {
        $this->isSearchClicked = true;
        $this->resetPage();
    }

    public function setSearchClicked()
    {
        $this->isSearchClicked = true;
        $this->resetPage();
    }

    public function setResetClicked()
    {
        $this->isSearchClicked = false;
        $this->search = '';
    }

    public function updatingCreateMode()
    {
        $this->resetPage();
    }

    private function getMasterDataArray($filename, $varName)
    {
        return Cache::rememberForever('master_data_json_' . $filename, function () use ($filename) {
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
        });
    }

    protected function getLocationMaps()
    {
        return Cache::remember('location_maps_data', 60 * 24, function () {
            try {
                $districts = array_column($this->getMasterDataArray('districts.js', 'districts'), 'text', 'id');
                $blocks = array_column($this->getMasterDataArray('blocks.js', 'blocks'), 'text', 'id');
                $ulbs = array_column($this->getMasterDataArray('ulbs.js', 'ulbs'), 'text', 'id');
                $gps = array_column($this->getMasterDataArray('gps.js', 'gps'), 'text', 'id');
                $wards = array_column($this->getMasterDataArray('ulb_wards.js', 'ulb_wards'), 'text', 'id');

                return [
                    'districtsMap' => array_map('strtoupper', $districts),
                    'blocksMap' => array_map('strtoupper', $blocks + $ulbs),
                    'gpsMap' => array_map('strtoupper', $gps + $wards),
                ];
            } catch (\Exception $e) {
                Log::error('Error loading locations map: ' . $e->getMessage());
                return ['districtsMap' => [], 'blocksMap' => [], 'gpsMap' => []];
            }
        });
    }

    public function render()
    {
        if (!$this->isSearchClicked) {
            $submissions = new LengthAwarePaginator([], 0, $this->perPage);
            return view('livewire.process-application.approver-applications-list', [
                'submissions' => $submissions,
                'districtsMap' => [],
                'blocksMap' => [],
                'gpsMap' => [],
            ]);
        }

        $query = DB::connection($this->conn)
            ->table('dbt_apy.family_members as fm')
            ->where('fm.is_deleted', false)
            ->where('fm.applying_for_annapurna_bhandar', true)
            ->select([
                'fm.family_id as family_id',
                'fm.create_mode',
                'fm.created_at',
                'fm.updated_at',
                'fm.lgd_district_code',
                'fm.lgd_block_mc_code',
                'fm.lgd_gp_ward_code',
                'fm.member_name as hof_name',
                'fm.mobile_no as contact_no',
                'fm.aadhaar_no as hof_aadhaar',
                DB::raw("CONCAT(LPAD(fm.created_by_dist_code::text, 3, '0'), (SELECT f.app_serial FROM dbt_apy.families f WHERE f.id = fm.family_id AND f.lgd_district_code = fm.lgd_district_code LIMIT 1)::text) as application_id")
            ]);

        if ($this->filterDistrict) {
            $query->where('fm.created_by_dist_code', $this->filterDistrict)
                ->where('fm.lgd_district_code', $this->filterDistrict);
        }
        if ($this->filterSubdivision) {
            $query->whereExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('dbt_apy.families as f')
                    ->whereColumn('f.id', 'fm.family_id')
                    ->whereColumn('f.lgd_district_code', 'fm.lgd_district_code')
                    ->where('f.created_by_local_body_code', $this->filterSubdivision);
            });
        }
        if ($this->filterBlockUrban) {
            $query->where('fm.lgd_block_mc_code', $this->filterBlockUrban);
        }
        if ($this->filterGpWard) {
            $query->where('fm.lgd_gp_ward_code', $this->filterGpWard);
        }

        $mode = strtolower($this->createMode);
        if ($mode === 'o' || $mode === 'c') {
            $query->whereRaw("LOWER(fm.create_mode) = ?", [$mode]);
        } elseif ($mode === 'ay') {
            $query->whereExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('cross_check.lb_data_paid_apy as cc')
                    ->whereColumn('cc.family_id', 'fm.family_id')
                    ->whereColumn('cc.lgd_district_code', 'fm.lgd_district_code');
                if ($this->filterDistrict) {
                    $q->where('cc.lgd_district_code', $this->filterDistrict);
                }
            });
        }

        $query->where('fm.next_level_role_id', 30);

        if (!empty(trim($this->search))) {
            $search = trim($this->search);
            if (is_numeric($search)) {
                $query->where(function ($q) use ($search) {
                    if (strlen($search) === 10) {
                        $q->where('fm.mobile_no', $search);
                    } elseif (strlen($search) === 12) {
                        $q->where('fm.aadhaar_no', $search);
                    }
                });
            } else {
                $query->whereRaw("LOWER(fm.member_name) LIKE ?", ['%' . strtolower($search) . '%']);
            }
        }

        $submissions = $query->orderBy('fm.created_at', 'asc')->paginate($this->perPage);

        $maps = $this->getLocationMaps();

        return view('livewire.process-application.approver-applications-list', [
            'submissions' => $submissions,
            'districtsMap' => $maps['districtsMap'],
            'blocksMap' => $maps['blocksMap'],
            'gpsMap' => $maps['gpsMap'],
        ]);
    }

    public function exportExcel()
    {
        if (!$this->isSearchClicked) {
            session()->flash('error', 'Please search first before exporting.');
            return;
        }

        [$where, $bindings] = $this->buildWhere();

        try {
            return app(\App\Services\ApplicationExportService::class)->exportData(
                $where,
                $bindings,
                $this->filterDistrict,
                '_AY_Approver_Data'
            );
        } catch (\Exception $e) {
            session()->flash('error', $e->getMessage());
            return;
        }
    }

    private function buildWhere(): array
    {
        $conditions = [];
        $bindings   = [];

        $conditions[] = 'fm.applying_for_annapurna_bhandar = true';
        $conditions[] = 'fm.next_level_role_id = 30';

        if ($this->filterDistrict) {
            $conditions[] = 'fm.created_by_dist_code = ?';
            $bindings[]   = $this->filterDistrict;
            $conditions[] = 'fm.lgd_district_code = ?';
            $bindings[]   = $this->filterDistrict;
        }

        if ($this->filterSubdivision) {
            $conditions[] = 'f.created_by_local_body_code = ?';
            $bindings[]   = $this->filterSubdivision;
        }

        if ($this->filterBlockUrban) {
            $conditions[] = 'fm.lgd_block_mc_code = ?';
            $bindings[]   = $this->filterBlockUrban;
        }

        if ($this->filterGpWard) {
            $conditions[] = 'fm.lgd_gp_ward_code = ?';
            $bindings[]   = $this->filterGpWard;
        }

        $mode = strtolower($this->createMode);
        if ($mode === 'o' || $mode === 'c') {
            $conditions[] = 'LOWER(fm.create_mode) = ?';
            $bindings[]   = $mode;
        } elseif ($mode === 'ay') {
            $conditions[] = 'EXISTS (
                SELECT 1 
                FROM cross_check.lb_data_paid_apy as cc 
                WHERE cc.family_id = fm.family_id 
                  AND cc.lgd_district_code = fm.lgd_district_code' . 
                  ($this->filterDistrict ? ' AND cc.lgd_district_code = ?' : '') . '
            )';
            if ($this->filterDistrict) {
                $bindings[] = $this->filterDistrict;
            }
        }

        if (!empty(trim($this->search))) {
            $search = trim($this->search);
            if (is_numeric($search)) {
                if (strlen($search) === 10) {
                    $conditions[] = 'fm.mobile_no = ?';
                    $bindings[]   = $search;
                } elseif (strlen($search) === 12) {
                    $conditions[] = 'fm.aadhaar_no = ?';
                    $bindings[]   = $search;
                }
            } else {
                $conditions[] = 'LOWER(fm.member_name) LIKE ?';
                $bindings[]   = '%' . strtolower($search) . '%';
            }
        }

        return [implode(' AND ', $conditions), $bindings];
    }

    #[On('filtersApplied')]
    public function handleFiltersApplied($filters)
    {
        $this->filterDistrict = $filters['district_id'] ?? null;
        $this->filterRuralUrban = $filters['rural_urban'] ?? null;
        $this->filterSubdivision = $filters['subdivision_id'] ?? null;
        $this->filterBlockUrban = $filters['blockurban'] ?? null;
        $this->filterGpWard = $filters['gp_ward'] ?? null;
        $this->filterEntryBy = $filters['entry_by'] ?? 'All';

        $this->resetPage();
    }
}

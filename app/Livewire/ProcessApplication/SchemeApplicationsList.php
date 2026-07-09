<?php

namespace App\Livewire\ProcessApplication;

use App\Facades\ZoneDB;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\On;
use App\Models\District;
use App\Models\Block;
use App\Models\Ward;
use App\Models\Municipality;
use App\Models\Panchayat;

class SchemeApplicationsList extends Component
{
    use WithPagination;

    public $search = '';
    public $perPage = 10;

    // Location names mapping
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

    // Modal properties
    public $showSchemeModal = false;
    public $selectedMemberName = '';
    public $selectedSchemeNames = [];
    public $selectedSrsSchemes = [];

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

        $this->setConnection();
        $this->resetPage();
    }

    public function boot()
    {
        $this->setConnection();
    }

    protected function setConnection()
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

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function viewSchemes($id)
    {
        try {
            $member = DB::connection($this->conn)->table('srs_fdw.apy_family_member_scheme')
                ->where('id', $id)
                ->first();

            if ($member) {
                $this->selectedMemberName = $member->member_name;

                $this->selectedSchemeNames = $this->parsePgArray($member->scheme_names);
                $this->selectedSrsSchemes = $this->parsePgArray($member->srs_schemes);

                $this->showSchemeModal = true;
            } else {
                $this->dispatch('toastr', [
                    'type' => 'error',
                    'message' => 'Member details not found.',
                ]);
            }
        } catch (\Exception $e) {
            dd($e);
            $this->dispatch('toastr', [
                'type' => 'error',
                'message' => 'An error occurred while fetching scheme details.',
            ]);
        }
    }

    public function closeSchemeModal()
    {
        $this->showSchemeModal = false;
        $this->selectedMemberName = '';
        $this->selectedSchemeNames = [];
        $this->selectedSrsSchemes = [];
    }

    private function parsePgArray($pgArrayString)
    {
        if (empty($pgArrayString) || $pgArrayString === '{}') {
            return [];
        }

        $trimmed = trim($pgArrayString, '{}');
        if (empty($trimmed)) {
            return [];
        }

        return str_getcsv($trimmed, ',', '"');
    }

    public function loadLocationMaps()
    {
        $this->districtsMap = District::pluck('name', 'lgd_code')->toArray();
        $blocks = Block::pluck('name', 'lgd_code')->toArray();
        $munis = Municipality::pluck('name', 'lgd_code')->toArray();
        $this->blocksMap = $blocks + $munis;

        $gps = Panchayat::pluck('name', 'lgd_code')->toArray();
        $wards = Ward::pluck('name', 'lgd_code')->toArray();
        $this->gpsMap = $gps + $wards;
    }

    public function render()
    {
        try {
            $query = DB::connection($this->conn)->table('srs_fdw.apy_family_member_scheme');

            if ($this->filterDistrict) {
                $query->where('lgd_district_code', $this->filterDistrict);
            }
            if ($this->filterBlockUrban) {
                $query->where('lgd_block_mc_code', $this->filterBlockUrban);
            }
            if ($this->filterGpWard) {
                $query->where('lgd_gp_ward_code', $this->filterGpWard);
            }

            if (!empty($this->search)) {
                $search = trim($this->search);
                if (is_numeric($search) && strlen($search) === 12) {
                    $query->where('aadhaar_no', $search);
                } else {
                    $query->whereNull('id'); // Force empty results for invalid Aadhaar lengths
                }
            }

            $members = $query->paginate($this->perPage);
        } catch (\Exception $e) {
            dd($e);
            $this->dispatch('toastr', [
                'type' => 'error',
                'message' => 'An error occurred while fetching the data.',
            ]);
            $members = new \Illuminate\Pagination\LengthAwarePaginator([], 0, $this->perPage);
        }

        return view('livewire.process-application.scheme-applications-list', [
            'members' => $members
        ]);
    }
}

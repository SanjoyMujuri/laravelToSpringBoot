<?php

namespace App\Livewire;

use App\Models\Block;
use App\Models\District;
use App\Models\Municipality;
use App\Models\Panchayat;
use App\Models\Subdivision;
use App\Models\Ward;
use Illuminate\Support\Facades\Crypt;
use Livewire\Component;

class FilterLgdMasterAC extends Component
{
    public $districts = [];
    public $subdivisions = [];
    public $blocks = [];
    public $urbanbodys = [];
    public $gps = [];
    public $wards = [];

    public $selectedDistrict = null;
    public $selectedRuralurban = null;

    // Multi-selection arrays
    public array $selectedSubdivisions = [];
    public array $selectedBlocks = [];
    public array $selectedMunicipalities = [];
    public array $selectedGps = [];
    public array $selectedWards = [];

    public array $filter_condition = [];
    public $button_show;
    public $session_key = null;

    public $visible = [
        'district_dropdown' => 0,
        'rural_urban_dropdown' => 0,
        'subdivision_dropdown' => 0,
        'block_dropdown' => 0,
        'gp_ward_dropdown' => 0,
    ];

    protected $listeners = [
        'resetChildFilters' => 'resetFilters',
    ];

    public function mount($button_show = null, $session_key = null)
    {
        $select_lgd = session('lgd_session');
        $this->button_show = $button_show;
        $this->session_key = $session_key;

        $login_type = null;
        if (!empty($select_lgd['office_type_id'])) {
            try {
                $login_type = Crypt::decryptString($select_lgd['office_type_id']);
            } catch (\Exception $e) {}
        }

        if (!empty($select_lgd['district_id'])) {
            try {
                $this->filter_condition['district_id'] = Crypt::decryptString($select_lgd['district_id']);
            } catch (\Exception $e) {}
        }

        if (!empty($select_lgd['block_id'])) {
            try {
                $this->filter_condition['block_id'] = Crypt::decryptString($select_lgd['block_id']);
            } catch (\Exception $e) {}
        }

        if (!empty($select_lgd['subdivision_id'])) {
            try {
                $this->filter_condition['subdivision_id'] = Crypt::decryptString($select_lgd['subdivision_id']);
            } catch (\Exception $e) {}
        }

        if ($login_type === '151' || !in_array($login_type, ['152', '153', '154'])) {
            $this->visible['district_dropdown'] = 1;
            $this->visible['rural_urban_dropdown'] = 1;
            $this->visible['subdivision_dropdown'] = 0;
            $this->visible['block_dropdown'] = 1;
            $this->visible['gp_ward_dropdown'] = 1;
            $this->districts = District::all();
        }
        if ($login_type === '152') {
            $this->visible['rural_urban_dropdown'] = 1;
            $this->visible['subdivision_dropdown'] = 0;
            $this->visible['block_dropdown'] = 1;
            $this->visible['gp_ward_dropdown'] = 1;
            $this->selectedDistrict = $this->filter_condition['district_id'] ?? null;
        }
        if ($login_type === '153') {
            $this->visible['gp_ward_dropdown'] = 1;
            $this->selectedRuralurban = 2;
            if (!empty($this->filter_condition['district_id'])) {
                $this->selectedDistrict = $this->filter_condition['district_id'];
            }
            if (!empty($this->filter_condition['block_id'])) {
                $this->selectedBlocks = [$this->filter_condition['block_id']];
            }
            $this->loadGps();
        }
        if ($login_type === '154') {
            $this->visible['subdivision_dropdown'] = 0;
            $this->visible['block_dropdown'] = 1;
            $this->visible['gp_ward_dropdown'] = 1;
            $this->selectedDistrict = $this->filter_condition['district_id'] ?? null;
            $this->selectedRuralurban = 1;
            if (!empty($this->filter_condition['subdivision_id'])) {
                $this->selectedSubdivisions = [$this->filter_condition['subdivision_id']];
            }
            $this->loadSubdivisions();
            $this->loadMunicipalities();
        }
    }

    public function loadSubdivisions()
    {
        if ($this->selectedDistrict && $this->selectedRuralurban == 1) {
            $district = District::find($this->selectedDistrict);
            $this->subdivisions = $district ? $district->subdivisions : [];
        } else {
            $this->subdivisions = [];
        }
    }

    public function loadBlocks()
    {
        if ($this->selectedDistrict && $this->selectedRuralurban == 2) {
            $district = District::find($this->selectedDistrict);
            $this->blocks = $district ? $district->blocks : [];
        } else {
            $this->blocks = [];
        }
    }

    public function loadMunicipalities()
    {
        if (!empty($this->selectedSubdivisions) && $this->selectedRuralurban == 1) {
            $this->urbanbodys = Municipality::whereIn('subdivision_id', $this->selectedSubdivisions)->get();
        } else {
            $this->urbanbodys = [];
        }
    }

    public function loadGps()
    {
        if (!empty($this->selectedBlocks) && $this->selectedRuralurban == 2) {
            $this->gps = Panchayat::whereIn('block_id', $this->selectedBlocks)->get();
        } else {
            $this->gps = [];
        }
    }

    public function loadWards()
    {
        if (!empty($this->selectedMunicipalities) && $this->selectedRuralurban == 1) {
            $this->wards = Ward::whereIn('municipality_id', $this->selectedMunicipalities)->get();
        } else {
            $this->wards = [];
        }
    }

    public function updatedSelectedDistrict()
    {
        $this->selectedRuralurban = null;
        $this->selectedSubdivisions = [];
        $this->selectedBlocks = [];
        $this->selectedMunicipalities = [];
        $this->selectedGps = [];
        $this->selectedWards = [];

        $this->blocks = [];
        $this->urbanbodys = [];
        $this->subdivisions = [];
        $this->gps = [];
        $this->wards = [];
    }

    public function updatedSelectedRuralurban()
    {
        $this->selectedSubdivisions = [];
        $this->selectedBlocks = [];
        $this->selectedMunicipalities = [];
        $this->selectedGps = [];
        $this->selectedWards = [];

        $this->blocks = [];
        $this->urbanbodys = [];
        $this->subdivisions = [];
        $this->gps = [];
        $this->wards = [];

        if ($this->selectedRuralurban == 1) {
            $this->visible['subdivision_dropdown'] = 1;
            $this->loadSubdivisions();
        } elseif ($this->selectedRuralurban == 2) {
            $this->visible['subdivision_dropdown'] = 0;
            $this->loadBlocks();
        } else {
            $this->visible['subdivision_dropdown'] = 0;
        }
    }

    public function updatedSelectedSubdivisions()
    {
        $this->selectedMunicipalities = [];
        $this->selectedWards = [];
        $this->urbanbodys = [];
        $this->wards = [];
        $this->loadMunicipalities();
    }

    public function updatedSelectedBlocks()
    {
        $this->selectedGps = [];
        $this->gps = [];
        $this->loadGps();
    }

    public function updatedSelectedMunicipalities()
    {
        $this->selectedWards = [];
        $this->wards = [];
        $this->loadWards();
    }

    // Bulk actions
    public function selectAllSubdivisions()
    {
        $this->selectedSubdivisions = collect($this->subdivisions)->pluck('id')->map(fn($id) => (string)$id)->toArray();
        $this->updatedSelectedSubdivisions();
    }

    public function clearSubdivisions()
    {
        $this->selectedSubdivisions = [];
        $this->updatedSelectedSubdivisions();
    }

    public function selectAllBlocks()
    {
        $this->selectedBlocks = collect($this->blocks)->pluck('id')->map(fn($id) => (string)$id)->toArray();
        $this->updatedSelectedBlocks();
    }

    public function clearBlocks()
    {
        $this->selectedBlocks = [];
        $this->updatedSelectedBlocks();
    }

    public function selectAllMunicipalities()
    {
        $this->selectedMunicipalities = collect($this->urbanbodys)->pluck('id')->map(fn($id) => (string)$id)->toArray();
        $this->updatedSelectedMunicipalities();
    }

    public function clearMunicipalities()
    {
        $this->selectedMunicipalities = [];
        $this->updatedSelectedMunicipalities();
    }

    public function selectAllGps()
    {
        $this->selectedGps = collect($this->gps)->pluck('lgd_code')->map(fn($code) => (string)$code)->toArray();
    }

    public function clearGps()
    {
        $this->selectedGps = [];
    }

    public function selectAllWards()
    {
        $this->selectedWards = collect($this->wards)->pluck('id')->map(fn($id) => (string)$id)->toArray();
    }

    public function clearWards()
    {
        $this->selectedWards = [];
    }

    public function applyFilters()
    {
        $this->dispatch('filtersApplied', [
            'district_id'            => $this->selectedDistrict,
            'rural_urban'            => $this->selectedRuralurban,
            'selectedSubdivisions'   => $this->selectedSubdivisions,
            'selectedBlocks'         => $this->selectedBlocks,
            'selectedMunicipalities' => $this->selectedMunicipalities,
            'selectedGps'            => $this->selectedGps,
            'selectedWards'          => $this->selectedWards,
            // Fallbacks for single item selection
            'subdivision_id'         => count($this->selectedSubdivisions) > 0 ? $this->selectedSubdivisions[0] : null,
            'blockurban'             => $this->selectedRuralurban == 2
                ? (count($this->selectedBlocks) > 0 ? $this->selectedBlocks[0] : null)
                : (count($this->selectedMunicipalities) > 0 ? $this->selectedMunicipalities[0] : null),
            'gp_ward'                => $this->selectedRuralurban == 2
                ? (count($this->selectedGps) > 0 ? $this->selectedGps[0] : null)
                : (count($this->selectedWards) > 0 ? $this->selectedWards[0] : null),
        ]);

        $this->dispatch('hideLoader');
    }

    public function resetFilters()
    {
        $this->selectedDistrict = null;
        $this->selectedRuralurban = null;
        $this->selectedSubdivisions = [];
        $this->selectedBlocks = [];
        $this->selectedMunicipalities = [];
        $this->selectedGps = [];
        $this->selectedWards = [];

        $this->blocks = [];
        $this->urbanbodys = [];
        $this->subdivisions = [];
        $this->gps = [];
        $this->wards = [];

        $select_lgd = session('lgd_session');
        $login_type = null;
        if (!empty($select_lgd['office_type_id'])) {
            try {
                $login_type = Crypt::decryptString($select_lgd['office_type_id']);
            } catch (\Exception $e) {}
        }

        if ($login_type === '151' || !in_array($login_type, ['152', '153', '154'])) {
            $this->districts = District::all();
        }
        if ($login_type === '152') {
            if (!empty($this->filter_condition['district_id'])) {
                $this->selectedDistrict = $this->filter_condition['district_id'];
            }
        }
        if ($login_type === '153') {
            $this->selectedRuralurban = 2;
            if (!empty($this->filter_condition['district_id'])) {
                $this->selectedDistrict = $this->filter_condition['district_id'];
            }
            if (!empty($this->filter_condition['block_id'])) {
                $this->selectedBlocks = [(string)$this->filter_condition['block_id']];
            }
            $this->loadBlocks();
            $this->loadGps();
        }
        if ($login_type === '154') {
            $this->selectedRuralurban = 1;
            if (!empty($this->filter_condition['district_id'])) {
                $this->selectedDistrict = $this->filter_condition['district_id'];
            }
            if (!empty($this->filter_condition['subdivision_id'])) {
                $this->selectedSubdivisions = [(string)$this->filter_condition['subdivision_id']];
            }
            $this->loadSubdivisions();
            $this->loadMunicipalities();
        }

        $this->dispatch('filtersApplied', [
            'district_id'            => $this->selectedDistrict,
            'rural_urban'            => $this->selectedRuralurban,
            'selectedSubdivisions'   => $this->selectedSubdivisions,
            'selectedBlocks'         => $this->selectedBlocks,
            'selectedMunicipalities' => $this->selectedMunicipalities,
            'selectedGps'            => [],
            'selectedWards'          => [],
            'subdivision_id'         => count($this->selectedSubdivisions) > 0 ? $this->selectedSubdivisions[0] : null,
            'blockurban'             => $this->selectedRuralurban == 2
                ? (count($this->selectedBlocks) > 0 ? $this->selectedBlocks[0] : null)
                : (count($this->selectedMunicipalities) > 0 ? $this->selectedMunicipalities[0] : null),
            'gp_ward'                => null,
            'is_reset'               => true,
        ]);

        $this->dispatch('hideLoader');
    }

    public function render()
    {
        return view('livewire.filter-lgd-master-ac');
    }
}

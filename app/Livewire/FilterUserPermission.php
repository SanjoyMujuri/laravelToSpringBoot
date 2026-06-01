<?php

namespace App\Livewire\UserPermissionFilter;

use App\Models\District;
use App\Models\OfficeMaster;
use App\Models\Role;
use App\Models\RoleOfficeTypeMapping;
use App\Models\Scheme;
use App\Models\State;
use Livewire\Component;

class FilterUserPermission extends Component
{
    public $role;

    public $mapping_level;

    public $selectscheme;

    public $office;

    public $selectedMappingLevel;

    public $selectedState;

    public $scheme;

    public $selectedDistrict;

    public $Role;

    public $role_id;

    public $ml;

    public $roles = [];

    public $schemes = [];

    public $offices = [];

    public $states = [];

    public $mapping_levels = [];

    public $districts = [];

    public function mount()
    {
        $lgd = session('lgd_session');
        $currentRoleId = !empty($lgd['role_id']) ? \Illuminate\Support\Facades\Crypt::decryptString($lgd['role_id']) : null;

        if ($currentRoleId) {
            $currentRoleRank = Role::where('id', $currentRoleId)->value('rank');
            $this->roles = Role::where('rank', '<', $currentRoleRank)->get();
        } else {
            $this->roles = Role::all();
        }

        $scheme_ids = [];
        if (!empty($lgd['scheme_id']) && count($lgd['scheme_id']) > 0) {
            for ($i = 0; $i < count($lgd['scheme_id']); $i++) {
                $scheme_ids[] = \Illuminate\Support\Facades\Crypt::decryptString($lgd['scheme_id'][$i]);
            }
            $this->schemes = Scheme::whereIn('id', $scheme_ids)->get();
        } else {
            $this->schemes = Scheme::all();
        }

        $this->states =
            State::where('is_active', 1)
                ->where('lgd_code', 19)
                ->get();

        if (count($this->states) == 1) {
            $this->selectedState = $this->states[0]->id;
            $this->updatedSelectedState($this->selectedState);
        }
    }

    public function updatedRole($value)
    {
        $this->mapping_level = null;
        $this->mapping_levels = [];
        $this->office = null;
        $this->offices = [];
        $this->selectedMappingLevel = null;
        if (count($this->districts) != 1) {
            $this->selectedDistrict = null;
        }
        if (count($this->states) != 1) {
            $this->selectedState = null;
        }

        if ($value) {

            $this->mapping_levels =
                RoleOfficeTypeMapping::with('officeType')
                    ->where('role_id', $value)
                    ->whereHas('officeType', function ($q) {

                        $q->whereIn('code', [
                            151,
                            152,
                            153,
                            154,
                        ]);
                    })
                    ->get()
                    ->unique('office_type_id');
        }

        $lgd = session('lgd_session');
        $fixedDistrict = !empty($lgd['district_id']) ? \Illuminate\Support\Facades\Crypt::decryptString($lgd['district_id']) : null;
        if ($fixedDistrict) {
            $this->selectedDistrict = $fixedDistrict;
        } else {
            $this->selectedDistrict = null;
        }
    }

    public function updatedSelectedMappingLevel($value)
    {
        $this->office = null;
        $this->offices = [];

        $this->ml = $value;

        if ($value) {
            if ($this->selectedDistrict) {
                $this->updatedSelectedDistrict($this->selectedDistrict);
            } else {
                $this->fetchOffices($value);
            }
        }

        if (!in_array($value, [153, 154])) {
            $lgd = session('lgd_session');
            $fixedDistrict = !empty($lgd['district_id']) ? \Illuminate\Support\Facades\Crypt::decryptString($lgd['district_id']) : null;
            if ($fixedDistrict) {
                $this->selectedDistrict = $fixedDistrict;
            } else {
                $this->selectedDistrict = null;
            }
        }
    }

    public function updatedSelectedState($value)
    {
        if (count($this->districts) != 1) {
            $this->selectedDistrict = null;
        }
        $this->districts = [];

        if ($value) {
            $lgd = session('lgd_session');
            $district_id = !empty($lgd['district_id']) ? \Illuminate\Support\Facades\Crypt::decryptString($lgd['district_id']) : null;

            $query = District::where('state_id', $value)->orderBy('name', 'asc');
            if ($district_id) {
                $query->where('id', $district_id);
            }
            $this->districts = $query->get();

            if (count($this->districts) == 1) {
                $this->selectedDistrict = $this->districts[0]->id;
                $this->updatedSelectedDistrict($this->selectedDistrict);
            }
        }
    }

    public function updatedSelectedDistrict($value)
    {
        if ($value) {
            $this->fetchOffices($this->ml, $value);
        }
    }

    private function fetchOffices($officeTypeId, $districtId = null)
    {
        $lgd = session('lgd_session');
        $blockId = !empty($lgd['block_id']) ? \Illuminate\Support\Facades\Crypt::decryptString($lgd['block_id']) : null;
        $subdivisionId = !empty($lgd['subdivision_id']) ? \Illuminate\Support\Facades\Crypt::decryptString($lgd['subdivision_id']) : null;
        $officeId = !empty($lgd['office_id']) ? \Illuminate\Support\Facades\Crypt::decryptString($lgd['office_id']) : null;

        $query = OfficeMaster::where('office_type_id', $officeTypeId);
        
        if ($districtId) {
            $query->where('district_id', $districtId);
        }
        if ($officeTypeId == 153 && $blockId) {
            $query->where('block_id', $blockId);
        }
        if ($officeTypeId == 154 && $subdivisionId) {
            $query->where('subdivision_id', $subdivisionId);
        }
        if ($officeId) {
            $query->where('id', $officeId);
        }

        $this->offices = $query->get();

        if (count($this->offices) == 1) {
            $this->office = $this->offices[0]->id;
        }
    }

    public function applyFilters()
    {
        // 🚀 MOST IMPORTANT PART
        if (!$this->selectscheme) {

            session()->flash(
                'error',
                'Please select scheme first.'
            );

            return;
        }

        // STORE scheme_id in session
        session([
            'scheme_id' => $this->selectscheme,
        ]);

        // Dispatch filter event
        $this->dispatch('userFilter', [

            'scheme' => $this->selectscheme,

            'role' => $this->role,

            'mapping_level' => $this->selectedMappingLevel,

            'state' => $this->selectedState,

            'district' => $this->selectedDistrict,

            'office' => $this->office,
        ]);
    }

    public function resetFilters()
    {
        $this->selectscheme = null;

        $this->role = null;

        $this->selectedMappingLevel = null;

        if (count($this->states) == 1) {
            $this->selectedState = $this->states[0]->id;
            $this->updatedSelectedState($this->selectedState);
        } else {
            $this->selectedState = null;
            $this->districts = [];
        }

        $lgd = session('lgd_session');
        $fixedDistrict = !empty($lgd['district_id']) ? \Illuminate\Support\Facades\Crypt::decryptString($lgd['district_id']) : null;
        if ($fixedDistrict) {
            $this->selectedDistrict = $fixedDistrict;
        } else {
            $this->selectedDistrict = null;
        }

        $this->office = null;

        $this->offices = [];

        // Remove session scheme
        session()->forget('scheme_id');

        $this->dispatch('userFilter', []);
    }

    public function render()
    {
        $this->dispatch('hideLoader');

        return view(
            'livewire.user-permission-filter.filter-user-permission'
        );
    }
}
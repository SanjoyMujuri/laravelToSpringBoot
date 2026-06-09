<?php

namespace App\Livewire\UserPermissionFilter;

use App\Models\District;
use App\Models\OfficeMaster;
use App\Models\Role;
use App\Models\RoleOfficeTypeMapping;
use App\Models\Scheme;
use App\Models\State;
use Livewire\Component;
use Illuminate\Support\Facades\Crypt;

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

    public $blockId;

    public $subdivisionId;

    public function mount()
    {
        $lgd = session('lgd_session');
        $currentRoleId = !empty($lgd['role_id']) ? Crypt::decryptString($lgd['role_id']) : null;
        $this->selectedDistrict = !empty($lgd['district_id']) ? Crypt::decryptString($lgd['district_id']) : null;
        $this->blockId = !empty($lgd['block_id']) ? Crypt::decryptString($lgd['block_id']) : null;
        $this->subdivisionId = !empty($lgd['subdivision_id']) ? Crypt::decryptString($lgd['subdivision_id']) : null;

        $scheme_ids = [];
        if (!empty($lgd['scheme_id']) && count($lgd['scheme_id']) > 0) {
            for ($i = 0; $i < count($lgd['scheme_id']); $i++) {
                $scheme_ids[] = Crypt::decryptString($lgd['scheme_id'][$i]);
            }
            $this->schemes = Scheme::whereIn('id', $scheme_ids)->get();
        } else {
            $this->schemes = Scheme::all();
        }

        if ($currentRoleId) {
            $currentRoleRank = Role::where('id', $currentRoleId)->value('rank');
            $this->roles = Role::where('rank', '<=', $currentRoleRank)->get();
        } else {
            $this->roles = Role::all();
        }

        if ($this->selectedDistrict) {
            $this->districts = District::where('id', $this->selectedDistrict)->get();
            $allowedOfficeTypes = [151, 152, 153, 154, 156, 159];
            if ($this->blockId) {
                $allowedOfficeTypes = [153, 156];
            } elseif ($this->subdivisionId) {
                $allowedOfficeTypes = [154, 159];
            } elseif ($this->selectedDistrict) {
                $allowedOfficeTypes = [152, 153, 154, 156, 159];
            }

            $this->mapping_levels = RoleOfficeTypeMapping::with('officeType')
                ->where('role_id', $this->role)
                ->whereHas('officeType', function ($q) use ($allowedOfficeTypes) {
                    $q->whereIn('code', $allowedOfficeTypes);
                })
                ->get()
                ->unique('office_type_id');
            $this->selectedMappingLevel = !empty($lgd['office_type_id']) ? Crypt::decryptString($lgd['office_type_id']) : null;
        } else {
            $this->districts = District::orderBy('name', 'asc')->get();
        }

        $this->states = State::where('is_active', 1)->where('lgd_code', 19)->get();
        
        if (count($this->states) === 1) {
            $state = collect($this->states)->first();
            $this->selectedState = is_array($state) ? $state['id'] : $state->id;
        }
    }

    public function updatedRole($value)
    {
        $this->mapping_level = null;
        $this->mapping_levels = [];
        $this->office = null;
        $this->offices = [];
        $this->selectedMappingLevel = null;

        $lgd = session('lgd_session');
        $fixedDistrict = !empty($lgd['district_id']) ? Crypt::decryptString($lgd['district_id']) : null;
        $fixedBlock = !empty($lgd['block_id']) ? Crypt::decryptString($lgd['block_id']) : null;
        $fixedSubdivision = !empty($lgd['subdivision_id']) ? Crypt::decryptString($lgd['subdivision_id']) : null;

        if ($value) {
            $allowedOfficeTypes = [151, 152, 153, 154, 156, 159];
            if ($fixedBlock) {
                $allowedOfficeTypes = [153, 156];
            } elseif ($fixedSubdivision) {
                $allowedOfficeTypes = [154, 159];
            } elseif ($fixedDistrict) {
                $allowedOfficeTypes = [152, 153, 154, 156, 159];
            }

            $this->mapping_levels = RoleOfficeTypeMapping::with('officeType')
                ->where('role_id', $value)
                ->whereHas('officeType', function ($q) use ($allowedOfficeTypes) {
                    $q->whereIn('code', $allowedOfficeTypes);
                })
                ->get()
                ->unique('office_type_id');
        }

        if ($fixedDistrict) {
            $this->selectedDistrict = $fixedDistrict;
        } else {
            if (!in_array($value, [153, 154, 156, 159])) {
                $this->selectedDistrict = null;
            }
        }
    }

    public function updatedSelectedMappingLevel($value)
    {
        $this->office = null;
        $this->offices = [];

        $this->ml = $value;

        if ($value) {
            $query = OfficeMaster::where('office_type_id', $value);

            if ($this->selectedDistrict) {
                $query->where('district_id', $this->selectedDistrict);
            }
            if (in_array($value, [153, 156]) && $this->blockId) {
                $query->where('block_id', $this->blockId);
            }
            if (in_array($value, [154, 159]) && $this->subdivisionId) {
                $query->where('subdivision_id', $this->subdivisionId);
            }

            $this->offices = $query->get();
        }

        if (!in_array($value, [153, 154, 156, 159])) {
            $lgd = session('lgd_session');
            $fixedDistrict = !empty($lgd['district_id']) ? Crypt::decryptString($lgd['district_id']) : null;
            if ($fixedDistrict) {
                $this->selectedDistrict = $fixedDistrict;
            } else {
                $this->selectedDistrict = null;
            }
        }
    }

    public function updatedSelectedState($value)
    {
        $this->selectedDistrict = null;
        $this->districts = [];

        if ($value) {

            $this->districts =
                District::where(
                    'state_id',
                    $value
                )
                    ->orderBy('name', 'asc')
                    ->get();
        }
    }

    public function updatedSelectedDistrict($value)
    {
        $this->office = null;
        $this->offices = [];

        if ($value) {
            $query = OfficeMaster::where('office_type_id', $this->ml)->where('district_id', $value);

            if (in_array($this->ml, [153, 156]) && $this->blockId) {
                $query->where('block_id', $this->blockId);
            }
            if (in_array($this->ml, [154, 159]) && $this->subdivisionId) {
                $query->where('subdivision_id', $this->subdivisionId);
            }

            $this->offices = $query->get();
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
        $this->office = null;
        $this->offices = [];

        $lgd = session('lgd_session');
        $fixedDistrict = !empty($lgd['district_id']) ? Crypt::decryptString($lgd['district_id']) : null;

        if ($fixedDistrict) {
            $this->selectedDistrict = $fixedDistrict;
        } else {
            $this->selectedDistrict = null;
            $this->districts = [];
        }

        if (count($this->states) === 1) {
            $state = collect($this->states)->first();
            $this->selectedState = is_array($state) ? $state['id'] : $state->id;
        } else {
            $this->selectedState = null;
        }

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
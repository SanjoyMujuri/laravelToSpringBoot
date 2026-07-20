<?php

namespace App\Livewire\Users;

use Carbon\Carbon;
use App\Models\Role;
use App\Models\User;
use App\Models\State;
use App\Models\Scheme;
use Livewire\Component;
use App\Models\District;
use App\Models\Codemaster;
use App\Models\ModelHasPermission;
use App\Models\OfficeMaster;
use App\Models\Permission;
use App\Models\UserPersonal;
use Illuminate\Support\Facades\Hash;
use App\Models\RoleOfficeTypeMapping;
use Illuminate\Support\Facades\Config;
use App\Models\UserRoleSchemeOfficeMapping;
use Illuminate\Support\Facades\DB;
use App\Attributes\Loggable;
use Spatie\Permission\PermissionRegistrar;
use Illuminate\Support\Facades\Crypt;

class Create extends Component
{
    /** @var mixed */
    public $name, $email, $password, $mobile, $designation;
    public $isEnquiryOfficer = false;
    /** @var mixed */
    public $role, $mapping_level, $selectscheme, $office, $selectedMappingLevel, $selectedState, $selectedDistrict, $Role, $role_id;
    /** @var mixed */
    public $blockId, $subdivisionId;

    /** @var mixed */
    public $roles = [], $offices = [], $states = [], $mapping_levels = [], $districts = [];
    /** @var mixed */
    public $scheme = [], $schemes = [];

    protected $rules = [
        'name' => 'required|string|max:255',
        'mobile' => 'required|digits:10|unique:users,mobile_no,NULL,id,is_active,1',
        'email' => 'required|email|unique:users,email,NULL,id,is_active,1',
        'password' => 'required|min:6',
        'role' => 'required|exists:roles,id',
        'scheme' => 'required|array|min:1',
        'scheme.*' => 'exists:schemes,id',
        'selectedMappingLevel' => 'required|exists:codemasters,code',
        'selectedState' => 'required|exists:states,id',
        'office' => 'required|exists:office_masters,id',
    ];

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
            $this->schemes = Scheme::whereIn('id', $scheme_ids)->pluck('name', 'id')->toArray();
        } else {
            $this->schemes = Scheme::pluck('name', 'id')->toArray();
        }
        if ($currentRoleId) {
            $currentRoleRank = Role::where('id', $currentRoleId)->value('rank');
            $this->roles = Role::where('rank', '<', $currentRoleRank)->get();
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
        $this->states = State::where('is_active', 1)
            ->where('lgd_code', 19)
            ->get();

        if ($this->states->count() === 1) {
            $this->selectedState = $this->states->first()->id;
        }
    }
    public function updatedRole(mixed $value)
    {
        $this->mapping_level = null;
        $this->mapping_levels = [];
        $this->office = null;
        $this->offices = [];
        $this->selectedMappingLevel = null;
        $this->isEnquiryOfficer = false;
        $this->designation = null;

        $lgd = session('lgd_session');
        $fixedDistrict = !empty($lgd['district_id']) ? Crypt::decryptString($lgd['district_id']) : null;
        $fixedBlock = !empty($lgd['block_id']) ? Crypt::decryptString($lgd['block_id']) : null;
        $fixedSubdivision = !empty($lgd['subdivision_id']) ? Crypt::decryptString($lgd['subdivision_id']) : null;

        if ($value) {
            $roleObj = Role::find($value);
            if ($roleObj && str_contains(strtolower(trim($roleObj->name)), 'enquiry officer')) {
                $this->isEnquiryOfficer = true;
            }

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
            $this->selectedDistrict = null;
        }
    }

    public function updatedSelectedMappingLevel($value)
    {
        $this->office = null;
        $this->offices = [];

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

    public function updatedSelectedDistrict($districtId)
    {
        $this->office = null;
        $this->offices = [];

        if ($districtId && in_array($this->selectedMappingLevel, [153, 154, 156, 159])) {
            $query = OfficeMaster::where('office_type_id', $this->selectedMappingLevel)
                ->where('district_id', $districtId);

            if (in_array($this->selectedMappingLevel, [153, 156]) && $this->blockId) {
                $query->where('block_id', $this->blockId);
            }
            if (in_array($this->selectedMappingLevel, [154, 159]) && $this->subdivisionId) {
                $query->where('subdivision_id', $this->subdivisionId);
            }

            $this->offices = $query->get();
        }
    }
    #[Loggable(level: 'C', nickname: 'Create User')]
    public function submit()
    {
        $rules = $this->rules;

        // Conditionally require district
        if (in_array($this->selectedMappingLevel, [153, 154, 156, 159])) {
            $rules['selectedDistrict'] = 'required|exists:districts,id';
        }

        if ($this->isEnquiryOfficer) {
            $rules['designation'] = 'required|string|max:255';
        }

        $this->validate($rules);

        //user create limit
        $roleObj = Role::find($this->role);
        $officeObj = OfficeMaster::with('district')->find($this->office);
        $masterData = json_decode(file_get_contents(public_path('js/masterData.json')), true);
        $defaultMax = $masterData['maxUserPerRoleOffice'];
        $maxUsers = $defaultMax;
        if ($roleObj && $officeObj) {
            $roleName = strtolower(trim($roleObj->name));
            if (str_contains($roleName, 'delegated verifier')) {
                $maxUsers = $officeObj->max_delegated_verifier ?? $defaultMax;
            } elseif (!str_contains($roleName, 'delegated') && str_contains($roleName, 'operator')) {
                $maxUsers = $officeObj->max_operator ?? $defaultMax;
            } elseif (!str_contains($roleName, 'delegated') && str_contains($roleName, 'verifier')) {
                $maxUsers = $officeObj->max_verifier ?? $defaultMax;
            } elseif (!str_contains($roleName, 'delegated') && str_contains($roleName, 'enquiry officer')) {
                $maxUsers = $officeObj->max_enquiry_officer ?? $defaultMax;
            } elseif (str_contains($roleName, 'delegated approver')) {
                $maxUsers = $masterData['maxDelegatedApprover'] ?? $defaultMax;
            }
        }
        //end user create limit
        // Check if there are already $maxUsers users for this role and office
        $userCount = UserRoleSchemeOfficeMapping::where('role_id', $this->role)
            ->where('office_id', $this->office)
            ->where('is_active', 1)
            ->whereHas('User', function ($query) {
                $query->where('is_active', 1);
            })
            ->distinct('user_id')
            ->count('user_id');

        if ($userCount >= $maxUsers) {
            $this->dispatch('toastr', [
                'type' => 'error',
                'message' => 'Maximum ' . $maxUsers . ' users are allowed for this Role in the selected Office.',
            ]);
            return;
        }

        $c_time = Carbon::now()->format('Y/m/d H:i:s');

        $password_expires_at = Carbon::now()
            ->addDays((int) Config::get('app.password_expire_day'))
            ->format('Y/m/d H:i:s');

        try {
            DB::beginTransaction();

            $user = User::create([
                'name' => $this->name,
                'mobile_no' => $this->mobile,
                'email' => $this->email,
                'password' => Hash::make($this->password),
                'password_set_time' => $c_time,
                'password_expires_at' => $password_expires_at,
                'designation' => $this->isEnquiryOfficer ? $this->designation : null,
            ]);

            UserPersonal::create([
                'user_id' => $user->id,
                'name' => $user->name,
            ]);

            $role = Role::find($this->role);

            foreach ($this->scheme as $schemeId) {

                // 🚀 MOST IMPORTANT
                app(PermissionRegistrar::class)
                    ->setPermissionsTeamId($schemeId);

                if ($role) {

                    // assign role per scheme
                    $user->assignRole($role);

                    // assign permissions per scheme
                    $permissions = $role->permissions;

                    if ($permissions->isNotEmpty()) {

                        $user->givePermissionTo(
                            $permissions
                        );
                    }
                }

                // Save mapping
                UserRoleSchemeOfficeMapping::create([
                    'user_id' => $user->id,
                    'scheme_id' => $schemeId,
                    'role_id' => $this->role,
                    'office_id' => $this->office,
                ]);
            }


            DB::commit();

            session()->flash('success', 'User created successfully!');
            return redirect()->route('user-managements');
        } catch (\Exception $e) {
            DB::rollBack();

            return redirect()->back()->with('error', 'Something went wrong: ' . $e->getMessage())->withInput();
        }
    }


    public function updateReset()
    {
        $this->reset([
            'name',
            'mobile',
            'email',
            'password',
            'role',
            'mapping_level',
            'office',
            'selectedMappingLevel',
            'selectedState',
            'scheme',
            'designation',
            'isEnquiryOfficer',
        ]);

        $lgd = session('lgd_session');
        $fixedDistrict = !empty($lgd['district_id']) ? Crypt::decryptString($lgd['district_id']) : null;
        if ($fixedDistrict) {
            $this->selectedDistrict = $fixedDistrict;
        } else {
            $this->selectedDistrict = null;
        }

        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.users.create');
    }
}

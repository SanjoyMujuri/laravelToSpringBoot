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

class Edit extends Component
{
    /** @var mixed */
    public $userId;

    /** @var mixed */
    public $name, $email, $password, $mobile, $designation;
    public $isEnquiryOfficer = false;

    /** @var mixed */
    public $role, $mapping_level, $office, $selectedMappingLevel, $selectedState, $selectedDistrict;

    /** @var mixed */
    public $blockId, $subdivisionId;

    /** @var mixed */
    public $roles = [], $offices = [], $states = [], $mapping_levels = [], $districts = [];

    /** @var mixed */
    public $scheme = [], $schemes = [];

    /** @var bool */
    public $canUpdateRoleScheme = false;

    protected function rules()
    {
        $rules = [
            'name' => 'required|string|max:255',
            'mobile' => 'required|digits:10|unique:users,mobile_no,' . $this->userId . ',id,is_active,1',
            'email' => 'required|email|unique:users,email,' . $this->userId . ',id,is_active,1',
            'role' => 'required|exists:roles,id',
            'scheme' => 'required|array|min:1',
            'scheme.*' => 'exists:schemes,id',
            'selectedMappingLevel' => 'required|exists:codemasters,code',
            'selectedState' => 'required|exists:states,id',
            'office' => 'required|exists:office_masters,id',
        ];

        if ($this->isEnquiryOfficer) {
            $rules['designation'] = 'required|string|max:255';
        }

        if (!empty($this->password)) {
            $rules['password'] = 'min:6';
        }

        if (in_array($this->selectedMappingLevel, [153, 154, 156, 159])) {
            $rules['selectedDistrict'] = 'required|exists:districts,id';
        }

        return $rules;
    }

    public function mount(\Illuminate\Http\Request $request)
    {
        $id = $request->input('id') ?? $this->userId;
        if (!$id) {
            return redirect()->route('user-managements');
        }
        $user = User::with(['RoleSchemeOfficeMappings' => function ($query) {
            $query->where('is_active', 1);
        }])->findOrFail($id);

        $this->userId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->mobile = $user->mobile_no;
        $this->designation = $user->designation;

        $lgd = session('lgd_session');
        $currentRoleId = !empty($lgd['role_id']) ? Crypt::decryptString($lgd['role_id']) : null;
        $sessionDistrict = !empty($lgd['district_id']) ? Crypt::decryptString($lgd['district_id']) : null;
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
            $this->roles = Role::where('rank', '<=', $currentRoleRank)->get();
        } else {
            $this->roles = Role::all();
        }

        $this->states = State::where('is_active', 1)
            ->where('lgd_code', 19)
            ->get();

        if (count($this->states) === 1) {
            $this->selectedState = $this->states[0]->id;
        }

        // Initialize user specific data
        $firstMapping = $user->RoleSchemeOfficeMappings->first();
        if ($firstMapping) {
            $this->role = $firstMapping->role_id;
            $this->office = $firstMapping->office_id;
            $this->scheme = $user->RoleSchemeOfficeMappings->pluck('scheme_id')->toArray();

            $officeModel = OfficeMaster::find($this->office);
            if ($officeModel) {
                $this->selectedMappingLevel = $officeModel->office_type_id;
                $this->selectedDistrict = $officeModel->district_id;
            }

            // Load mapping levels based on role
            $this->updatedRole($this->role, true);

            // Load districts and offices based on mapping level and selected district
            if ($this->selectedMappingLevel) {
                $this->updatedSelectedMappingLevel($this->selectedMappingLevel, true);
            }
            if ($this->selectedDistrict) {
                $this->updatedSelectedDistrict($this->selectedDistrict, true);
            }
            // re-assign the office ID because updated events reset it
            $this->office = $firstMapping->office_id;
        }

        $this->canUpdateRoleScheme = \App\Helpers\WorkFlowPermissionHelper::canUpdateUserRole();
    }

    public function updatedRole(mixed $value, $isMount = false)
    {
        if (!$isMount) {
            $this->mapping_level = null;
            $this->mapping_levels = [];
            $this->office = null;
            $this->offices = [];
            $this->selectedMappingLevel = null;
            $this->designation = null;
        }
        $this->isEnquiryOfficer = false;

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

        if (!$isMount) {
            if ($fixedDistrict) {
                $this->selectedDistrict = $fixedDistrict;
            } else {
                $this->selectedDistrict = null;
            }
        }
    }

    public function updatedSelectedMappingLevel(mixed $value, $isMount = false)
    {
        if (!$isMount) {
            $this->office = null;
            $this->offices = [];
        }

        $lgd = session('lgd_session');
        $fixedDistrict = !empty($lgd['district_id']) ? Crypt::decryptString($lgd['district_id']) : null;

        if ($value) {
            $query = OfficeMaster::where('office_type_id', $value);

            if ($this->selectedDistrict) {
                $query->where('district_id', $this->selectedDistrict);
            } elseif ($fixedDistrict) {
                $query->where('district_id', $fixedDistrict);
            }

            if (in_array($value, [153, 156]) && $this->blockId) {
                $query->where('block_id', $this->blockId);
            }
            if (in_array($value, [154, 159]) && $this->subdivisionId) {
                $query->where('subdivision_id', $this->subdivisionId);
            }

            $this->offices = $query->get();

            // Populate districts
            if ($this->selectedDistrict) {
                $this->districts = District::where('id', $this->selectedDistrict)->get();
            } else {
                $this->districts = District::orderBy('name', 'asc')->get();
            }
        }

        if (!$isMount) {
            if (!in_array($value, [153, 154, 156, 159])) {
                if ($fixedDistrict) {
                    $this->selectedDistrict = $fixedDistrict;
                } else {
                    $this->selectedDistrict = null;
                }
            }
        }
    }

    public function updatedSelectedDistrict(mixed $districtId, $isMount = false)
    {
        if (!$isMount) {
            $this->office = null;
            $this->offices = [];
        }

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

    #[Loggable(level: 'U', nickname: 'Update User')]
    public function submit()
    {
        $this->validate();

        if ($this->canUpdateRoleScheme) {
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

            $userCount = UserRoleSchemeOfficeMapping::where('role_id', $this->role)
                ->where('office_id', $this->office)
                ->where('user_id', '!=', $this->userId)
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
        }

        try {
            DB::beginTransaction();

            $user = User::findOrFail($this->userId);
            $user->name = $this->name;
            $user->mobile_no = $this->mobile;
            $user->email = $this->email;
            $user->designation = $this->isEnquiryOfficer ? $this->designation : null;

            if (!empty($this->password)) {
                $user->password = Hash::make($this->password);
                $user->password_set_time = Carbon::now()->format('Y/m/d H:i:s');
                $user->password_expires_at = Carbon::now()
                    ->addDays((int) Config::get('app.password_expire_day'))
                    ->format('Y/m/d H:i:s');
            }
            $user->save();

            UserPersonal::where('user_id', $user->id)->update([
                'name' => $user->name,
            ]);

            if ($this->canUpdateRoleScheme) {
                // Revoke old permissions and roles across active schemes
                $oldMappings = UserRoleSchemeOfficeMapping::where('user_id', $user->id)->where('is_active', 1)->get();
                foreach ($oldMappings as $mapping) {
                    app(PermissionRegistrar::class)->setPermissionsTeamId($mapping->scheme_id);
                    $oldRole = Role::find($mapping->role_id);
                    if ($oldRole) {
                        $user->removeRole($oldRole);
                    }
                }

                // Deactivate old mappings
                UserRoleSchemeOfficeMapping::where('user_id', $user->id)->update(['is_active' => 0]);

                $role = Role::find($this->role);

                foreach ($this->scheme as $schemeId) {
                    app(PermissionRegistrar::class)->setPermissionsTeamId($schemeId);

                    if ($role) {
                        $user->assignRole($role);
                        $permissions = $role->permissions;
                        if ($permissions->isNotEmpty()) {
                            $user->givePermissionTo($permissions);
                        }
                    }

                    UserRoleSchemeOfficeMapping::create([
                        'user_id' => $user->id,
                        'scheme_id' => $schemeId,
                        'role_id' => $this->role,
                        'office_id' => $this->office,
                        'is_active' => 1
                    ]);
                }
            }

            DB::commit();

            session()->flash('success', 'User updated successfully!');
            return redirect()->route('user-managements');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Something went wrong: ' . $e->getMessage())->withInput();
        }
    }

    public function render()
    {
        return view('livewire.users.edit');
    }
}

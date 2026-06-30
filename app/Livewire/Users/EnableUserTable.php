<?php

namespace App\Livewire\Users;

use App\Models\User;
use App\Models\UserPersonal;
use App\Models\UserRoleSchemeOfficeMapping;
use Illuminate\Database\Eloquent\Builder;
use Rappasoft\LaravelLivewireTables\Views\Column;
use Rappasoft\LaravelLivewireTables\DataTableComponent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use App\Attributes\Loggable;

class EnableUserTable extends DataTableComponent
{
    public ?int $perPage = 5;
    public string $search = '';
    protected $listeners = ['userFilter' => 'userFilter'];
    /** @var mixed */
    public $role, $selectedMappingLevel, $selectedState, $selectedDistrict, $office, $scheme;

    public function configure(): void
    {
        $this->setPrimaryKey('id')
            ->setPaginationEnabled()
            ->setPerPageAccepted([5, 10, 25, 50])
            ->setPerPage($this->perPage)
            ->setPerPageVisibilityEnabled()
            ->setSearchEnabled()
            ->setSearchLive()
            ->setBulkActionsEnabled();

        $this->setHideBulkActionsWhenEmptyEnabled();

        $this->setTableWrapperAttributes([
            'class' => 'overflow-x-auto overflow-y-auto max-h-[500px] border rounded-lg shadow-sm',
        ]);

        $this->setTableAttributes([
            'class' => 'min-w-full text-sm text-gray-700 text-center overflow-x-auto',
        ]);

        $this->setTheadAttributes([
            'class' => 'bg-violet-800 text-xs uppercase py-3 px-4 text-white',
        ]);
        $this->setThAttributes(function ($column) {
            return [
                'class' => 'px-4 py-3 text-white bg-violet-800 text-xs',
            ];
        });

        $this->setTdAttributes(function ($row) {
            return [
                'class' => 'px-4 py-3 text-gray-700 text-center',
            ];
        });

        $this->setTbodyAttributes([
            'class' => 'px-4 py-3 divide-y divide-gray-200 bg-white overflow-y-auto',
        ]);
    }

    public function userFilter(array $filters)
    {
        $this->scheme = $filters['scheme'] ?? null;
        $this->role = $filters['role'] ?? null;
        $this->selectedMappingLevel = $filters['mapping_level'] ?? null;
        $this->selectedState = $filters['state'] ?? null;
        $this->selectedDistrict = $filters['district'] ?? null;
        $this->office = $filters['office'] ?? null;
    }

    /**
     * @param string $value
     */
    public function updatedSearch($value): void
    {
        $this->setSearch($value);
        $this->resetPage();
    }
    /**
     * @param mixed $value
     */
    public function updatedPerPage($value): void
    {
        $this->perPage = (int) $value;
        $this->setPerPage((int) $value);
        $this->resetPage();
    }

    public function columns(): array
    {
        return [
            Column::make("Designation")
                ->label(function ($row) {
                    $roles = $row->mappedRoles->pluck('name')->unique()->implode(', ');
                    return $roles ?: 'N/A';
                }),
            Column::make("ID", "id")
                ->searchable(),
            Column::make("Name", "name")
                ->searchable(),
            Column::make("Mobile No", "mobile_no")
                ->searchable(),
            Column::make("Email", "email")
                ->searchable(),
            Column::make("Scheme Name", "id")
                ->format(function ($value, $row, Column $column) {
                    $schemes = $row->RoleSchemeOfficeMappings->pluck('scheme.name')->unique()->implode(', ');
                    return $schemes ?: 'N/A';
                }),
            Column::make('Actions')
                ->label(function ($row) {
                    $canCreate = \App\Helpers\WorkFlowPermissionHelper::canCreateUsers();

                    if (!$canCreate) {
                        return 'N/A';
                    }

                    $html = '<div class="flex items-center justify-center gap-2">';

                    $html .= view('coulmn_button.ConfirmEnableButton', [
                        'itemId' => $row->id,
                        'action' => 'enable',
                        'title' => 'Enable User',
                        'message' => "This is {$row->name}, do you want to enable this User?",
                        'tooltip' => 'Enable User',
                        'confirmLabel' => 'Enable',
                        'cancelLabel' => 'Cancel',
                    ])->render();

                    $html .= '</div>';
                    return $html;
                })
                ->html(),

        ];
    }

    public function builder(): Builder
    {
        $lgd = session('lgd_session');
        $fixedDistrict = !empty($lgd['district_id']) ? \Illuminate\Support\Facades\Crypt::decryptString($lgd['district_id']) : null;
        $fixedBlock = !empty($lgd['block_id']) ? \Illuminate\Support\Facades\Crypt::decryptString($lgd['block_id']) : null;
        $fixedSubdivision = !empty($lgd['subdivision_id']) ? \Illuminate\Support\Facades\Crypt::decryptString($lgd['subdivision_id']) : null;

        $scheme_ids = [];
        if (!empty($lgd['scheme_id']) && count($lgd['scheme_id']) > 0) {
            for ($i = 0; $i < count($lgd['scheme_id']); $i++) {
                $scheme_ids[] = \Illuminate\Support\Facades\Crypt::decryptString($lgd['scheme_id'][$i]);
            }
        }

        $query = User::query()
            ->where('users.is_active', 0)
            ->whereHas('RoleSchemeOfficeMappings', function ($q) use ($scheme_ids, $fixedDistrict, $fixedBlock, $fixedSubdivision) {
                $q->where('is_active', 0);
                if (!empty($this->role)) {
                    $q->where('role_id', $this->role);
                }
                if (!empty($this->office)) {
                    $q->where('office_id', $this->office);
                }
                if (!empty($this->scheme)) {
                    $q->where('scheme_id', $this->scheme);
                } elseif (count($scheme_ids) > 0) {
                    $q->whereIn('scheme_id', $scheme_ids);
                }

                $q->whereHas('office', function ($q2) use ($fixedDistrict, $fixedBlock, $fixedSubdivision) {
                    $q2->where('is_active', 1);

                    if (!empty($this->selectedDistrict)) {
                        $q2->where('district_id', $this->selectedDistrict);
                    } elseif ($fixedDistrict) {
                        $q2->where('district_id', $fixedDistrict);
                    }

                    if (!empty($this->selectedMappingLevel)) {
                        $q2->where('office_type_id', $this->selectedMappingLevel);
                    }

                    if ($fixedBlock) {
                        $q2->where('block_id', $fixedBlock);
                    }

                    if ($fixedSubdivision) {
                        $q2->where('subdivision_id', $fixedSubdivision);
                    }
                });
            })
            ->with(['mappedRoles', 'mappedPermissions', 'RoleSchemeOfficeMappings.scheme'])
            ->orderBy('id', 'asc');

        /** @var \Illuminate\Database\Eloquent\Builder $query */
        return $query;
    }

    #[Loggable(level: 'C', nickname: 'Enable User')]
    public function enable(int $id)
    {
        $user = User::find($id);

        if ($user) {
            DB::beginTransaction();
            try {
                // Update is_active in users, user_personals, and user_role_scheme_office_mappings
                $user->update(['is_active' => 1]);
                UserPersonal::where('user_id', $id)->update(['is_active' => 1]);
                UserRoleSchemeOfficeMapping::where('user_id', $id)->update(['is_active' => 1]);

                // Re-assign Spatie roles and permissions
                $mappings = UserRoleSchemeOfficeMapping::where('user_id', $id)->get();
                foreach ($mappings as $mapping) {
                    $scheme_id = (int) $mapping->scheme_id;
                    app(\Spatie\Permission\PermissionRegistrar::class)->setPermissionsTeamId($scheme_id);
                    $role = \App\Models\Role::find($mapping->role_id);
                    if ($role) {
                        $user->assignRole($role);

                        $permissions = $role->permissions;
                        if ($permissions->isNotEmpty()) {
                            $user->givePermissionTo($permissions);
                        }
                    }
                }

                DB::commit();

                $this->dispatch('toastr', [
                    'type' => 'success',
                    'message' => 'User enabled successfully!',
                ]);
            } catch (\Exception $e) {
                DB::rollBack();
                $this->dispatch('toastr', [
                    'type' => 'error',
                    'message' => 'Failed to enable user: ' . $e->getMessage()
                ]);
            }
        }
    }
}

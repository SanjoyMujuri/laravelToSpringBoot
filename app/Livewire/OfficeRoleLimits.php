<?php

namespace App\Livewire;

use App\Models\OfficeMaster;
use Livewire\Component;
use Livewire\WithPagination;
use App\Models\District;
use App\Models\Codemaster;
use App\Models\UserRoleSchemeOfficeMapping;
use App\Models\Role;
use Illuminate\Support\Facades\DB;

class OfficeRoleLimits extends Component
{
    use WithPagination;

    public $search = '';
    public $selectedDistrict = '';
    public $selectedOfficeType = '';
    public $limits = [];
    public $districts = [];
    public $officeTypes = [];
    public $perPage = 10;

    protected $paginationTheme = 'tailwind';

    public function updatingSearch()
    {
        $this->resetPage();
        $this->limits = [];
    }

    public function updatingSelectedDistrict()
    {
        $this->resetPage();
        $this->limits = [];
    }

    public function updatingSelectedOfficeType()
    {
        $this->resetPage();
        $this->limits = [];
    }

    public function updatingPerPage()
    {
        $this->resetPage();
    }

    public function resetFilters()
    {
        $this->search = '';
        $this->selectedDistrict = '';
        $this->selectedOfficeType = '';
        $this->perPage = 10;
        $this->resetPage();
    }

    public function mount()
    {
        $this->districts = District::orderBy('name', 'asc')->get();
        // Only fetch office types that have Operator or Verifier roles (Block & Subdivision)
        $this->officeTypes = Codemaster::whereIn('code', [153, 154])->get();
    }

    public function save()
    {
        $this->validate([
            'limits.*.max_operator' => 'nullable|integer|min:0',
            'limits.*.max_verifier' => 'nullable|integer|min:0',
        ], [
            'limits.*.max_operator.min' => 'Must be at least 0.',
            'limits.*.max_operator.integer' => 'Must be a valid number.',
            'limits.*.max_verifier.min' => 'Must be at least 0.',
            'limits.*.max_verifier.integer' => 'Must be a valid number.',
        ]);

        $officeIds = array_keys($this->limits);

        // Re-fetch current active user counts for validation
        $counts = UserRoleSchemeOfficeMapping::select('office_id', 'role_id', DB::raw('count(distinct user_id) as user_count'))
            ->whereIn('office_id', $officeIds)
            ->where('is_active', 1)
            ->whereHas('User', function ($query) {
                $query->where('is_active', 1);
            })
            ->groupBy('office_id', 'role_id')
            ->get();

        $roles = Role::all();
        $operatorRoles = $roles->filter(fn($r) => str_contains(strtolower(trim($r->name)), 'operator'))->pluck('id')->toArray();
        $verifierRoles = $roles->filter(fn($r) => str_contains(strtolower(trim($r->name)), 'verifier'))->pluck('id')->toArray();

        $userCounts = [];
        foreach ($officeIds as $id) {
            $userCounts[$id] = ['operator' => 0, 'verifier' => 0];
        }

        foreach ($counts as $count) {
            $oId = $count->office_id;
            $rId = $count->role_id;
            $c = $count->user_count;

            if (in_array($rId, $operatorRoles)) $userCounts[$oId]['operator'] += $c;
            if (in_array($rId, $verifierRoles)) $userCounts[$oId]['verifier'] += $c;
        }

        $hasErrors = false;
        foreach ($this->limits as $id => $limit) {
            if (isset($limit['max_operator']) && $limit['max_operator'] < $userCounts[$id]['operator']) {
                $this->addError("limits.{$id}.max_operator", "Cannot be less than present ({$userCounts[$id]['operator']})");
                $hasErrors = true;
            }
            if (isset($limit['max_verifier']) && $limit['max_verifier'] < $userCounts[$id]['verifier']) {
                $this->addError("limits.{$id}.max_verifier", "Cannot be less than present ({$userCounts[$id]['verifier']})");
                $hasErrors = true;
            }
        }

        if ($hasErrors) {
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Limit cannot be less than present users.']);
            return;
        }

        $defaultMax = $this->getDefaultLimit();

        foreach ($this->limits as $id => $limit) {
            $updateData = [];

            // If the input is left blank (null, '', or 0), fall back to present user count or default max
            if (array_key_exists('max_operator', $limit)) {
                $val = $limit['max_operator'];
                if (empty($val)) {
                    $updateData['max_operator'] = max($userCounts[$id]['operator'], $defaultMax);
                } else {
                    $updateData['max_operator'] = $val;
                }
            }
            if (array_key_exists('max_verifier', $limit)) {
                $val = $limit['max_verifier'];
                if (empty($val)) {
                    $updateData['max_verifier'] = max($userCounts[$id]['verifier'], $defaultMax);
                } else {
                    $updateData['max_verifier'] = $val;
                }
            }

            if (!empty($updateData)) {
                OfficeMaster::where('id', $id)->update($updateData);
            }
        }

        $this->dispatch('toastr', ['type' => 'success', 'message' => 'Office role limits updated successfully.']);
    }

    public function render()
    {
        $query = OfficeMaster::with([
            'district:id,name',
            'officeType:code,name'
        ])
        ->select('id', 'name', 'district_id', 'office_type_id', 'max_operator', 'max_verifier')
        ->whereIn('office_type_id', [153, 154]);

        if (!empty($this->selectedDistrict)) {
            $query->where('district_id', $this->selectedDistrict);
        }

        if (!empty($this->selectedOfficeType)) {
            $query->where('office_type_id', $this->selectedOfficeType);
        }

        if (!empty($this->search)) {
            $query->where(function ($q) {
                $q->where('name', 'like', '%' . $this->search . '%')
                    ->orWhereHas('district', function ($q2) {
                        $q2->where('name', 'like', '%' . $this->search . '%');
                    });
            });
        }

        $offices = $query->orderBy('id', 'asc')->paginate($this->perPage);

        $officeIds = $offices->pluck('id')->toArray();

        // Get counts
        $counts = UserRoleSchemeOfficeMapping::select('office_id', 'role_id', DB::raw('count(distinct user_id) as user_count'))
            ->whereIn('office_id', $officeIds)
            ->where('is_active', 1)
            ->whereHas('User', function ($query) {
                $query->where('is_active', 1);
            })
            ->groupBy('office_id', 'role_id')
            ->get();

        $roles = Role::select('id', 'name')->get();
        $operatorRoles = $roles->filter(fn($r) => str_contains(strtolower(trim($r->name)), 'operator'))->pluck('id')->toArray();
        $verifierRoles = $roles->filter(fn($r) => str_contains(strtolower(trim($r->name)), 'verifier'))->pluck('id')->toArray();

        $userCounts = [];
        foreach ($officeIds as $id) {
            $userCounts[$id] = ['operator' => 0, 'verifier' => 0];
        }

        foreach ($counts as $count) {
            $oId = $count->office_id;
            $rId = $count->role_id;
            $c = $count->user_count;

            if (in_array($rId, $operatorRoles)) $userCounts[$oId]['operator'] += $c;
            if (in_array($rId, $verifierRoles)) $userCounts[$oId]['verifier'] += $c;
        }

        $defaultMax = $this->getDefaultLimit();

        foreach ($offices as $office) {
            if (!isset($this->limits[$office->id])) {
                $maxOp = empty($office->max_operator) ? max($userCounts[$office->id]['operator'], $defaultMax) : $office->max_operator;
                $maxVer = empty($office->max_verifier) ? max($userCounts[$office->id]['verifier'], $defaultMax) : $office->max_verifier;

                $this->limits[$office->id] = [
                    'max_operator' => $maxOp,
                    'max_verifier' => $maxVer,
                ];
            }
        }

        return view('livewire.office-role-limits', [
            'offices' => $offices,
            'userCounts' => $userCounts,
        ]);
    }

    private function getDefaultLimit()
    {
        $masterDataPath = public_path('js/masterData.json');
        if (file_exists($masterDataPath)) {
            $masterData = json_decode(file_get_contents($masterDataPath), true);
            return $masterData['maxUserPerRoleOffice'];
        }
    }
}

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
use Illuminate\Support\Facades\Crypt;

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
        if (count($this->districts) > 1) {
            $this->selectedDistrict = '';
        }
        $this->selectedOfficeType = '';
        $this->perPage = 10;
        $this->resetPage();
    }

    public function mount()
    {
        $lgd = session('lgd_session');
        $this->selectedDistrict = !empty($lgd['district_id']) ? Crypt::decryptString($lgd['district_id']) : null;
        if ($this->selectedDistrict) {
            $this->districts = District::where('id', $this->selectedDistrict)->get();
        } else {
            $this->districts = District::orderBy('name', 'asc')->get();
        }
        // Only fetch office types that have Operator, Verifier, or Enquiry roles (Block, Subdivision, Panchayat, Ward)
        $this->officeTypes = Codemaster::whereIn('code', [153, 154, 156, 159])->get();
    }

    public function save()
    {
        $this->validate([
            'limits.*.max_operator' => 'nullable|integer|min:0',
            'limits.*.max_verifier' => 'nullable|integer|min:0',
            'limits.*.max_delegated_verifier' => 'nullable|integer|min:0',
            'limits.*.max_enquiry_officer' => 'nullable|integer|min:0',
        ], [
            'limits.*.max_operator.min' => 'Must be at least 0.',
            'limits.*.max_operator.integer' => 'Must be a valid number.',
            'limits.*.max_verifier.min' => 'Must be at least 0.',
            'limits.*.max_verifier.integer' => 'Must be a valid number.',
            'limits.*.max_delegated_verifier.min' => 'Must be at least 0.',
            'limits.*.max_delegated_verifier.integer' => 'Must be a valid number.',
            'limits.*.max_enquiry_officer.min' => 'Must be at least 0.',
            'limits.*.max_enquiry_officer.integer' => 'Must be a valid number.',
        ]);

        $officeIds = array_keys($this->limits);
        $offices = OfficeMaster::whereIn('id', $officeIds)->get()->keyBy('id');

        $userCounts = $this->getUserCountsForOffices($officeIds);

        $hasErrors = false;
        foreach ($this->limits as $id => $limit) {
            $office = $offices[$id] ?? null;
            if (!$office) continue;

            if (in_array($office->office_type_id, [153, 154])) {
                if (isset($limit['max_operator']) && $limit['max_operator'] < $userCounts[$id]['operator']) {
                    $this->addError("limits.{$id}.max_operator", "Cannot be less than present ({$userCounts[$id]['operator']})");
                    $hasErrors = true;
                }
                if (isset($limit['max_verifier']) && $limit['max_verifier'] < $userCounts[$id]['verifier']) {
                    $this->addError("limits.{$id}.max_verifier", "Cannot be less than present ({$userCounts[$id]['verifier']})");
                    $hasErrors = true;
                }
                if (isset($limit['max_delegated_verifier']) && $limit['max_delegated_verifier'] < $userCounts[$id]['delegated_verifier']) {
                    $this->addError("limits.{$id}.max_delegated_verifier", "Cannot be less than present ({$userCounts[$id]['delegated_verifier']})");
                    $hasErrors = true;
                }
            }

            if (in_array($office->office_type_id, [156, 159])) {
                if (isset($limit['max_enquiry_officer']) && $limit['max_enquiry_officer'] < $userCounts[$id]['enquiry']) {
                    $this->addError("limits.{$id}.max_enquiry_officer", "Cannot be less than present ({$userCounts[$id]['enquiry']})");
                    $hasErrors = true;
                }
            }
        }

        if ($hasErrors) {
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Limit cannot be less than present users.']);
            return;
        }

        $defaultMax = $this->getDefaultLimit();

        foreach ($this->limits as $id => $limit) {
            $office = $offices[$id] ?? null;
            if (!$office) continue;

            $updateData = [];

            if (in_array($office->office_type_id, [153, 154])) {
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
                if (array_key_exists('max_delegated_verifier', $limit)) {
                    $val = $limit['max_delegated_verifier'];
                    if (empty($val)) {
                        $updateData['max_delegated_verifier'] = max($userCounts[$id]['delegated_verifier'], $defaultMax);
                    } else {
                        $updateData['max_delegated_verifier'] = $val;
                    }
                }
            }

            if (in_array($office->office_type_id, [156, 159])) {
                if (array_key_exists('max_enquiry_officer', $limit)) {
                    $val = $limit['max_enquiry_officer'];
                    if (empty($val)) {
                        $updateData['max_enquiry_officer'] = max($userCounts[$id]['enquiry'], $defaultMax);
                    } else {
                        $updateData['max_enquiry_officer'] = $val;
                    }
                }
            }

            if (!empty($updateData)) {
                OfficeMaster::where('id', $id)->update($updateData);
            }
        }

        $this->dispatch('toastr', ['type' => 'success', 'message' => 'Office role limits updated successfully.']);
    }

    public function syncLimits()
    {
        $offices = OfficeMaster::whereIn('office_type_id', [153, 154, 156, 159])->get();
        $officeIds = $offices->pluck('id')->toArray();

        $userCounts = $this->getUserCountsForOffices($officeIds);
        $defaultMax = 10;

        foreach ($offices as $office) {
            $updateData = [];

            if (in_array($office->office_type_id, [153, 154])) {
                $operatorCount = $userCounts[$office->id]['operator'] ?? 0;
                $updateData['max_operator'] = max($operatorCount, $defaultMax);

                $verifierCount = $userCounts[$office->id]['verifier'] ?? 0;
                $updateData['max_verifier'] = max($verifierCount, $defaultMax);

                $delegatedVerifierCount = $userCounts[$office->id]['delegated_verifier'] ?? 0;
                $updateData['max_delegated_verifier'] = max($delegatedVerifierCount, $defaultMax);
            }

            if (in_array($office->office_type_id, [156, 159])) {
                $enquiryCount = $userCounts[$office->id]['enquiry'] ?? 0;
                $updateData['max_enquiry_officer'] = max($enquiryCount, $defaultMax);
            }

            if (!empty($updateData)) {
                OfficeMaster::where('id', $office->id)->update($updateData);
            }
        }

        // Reset limits cache so table reloads fresh values
        $this->limits = [];

        $this->dispatch('toastr', ['type' => 'success', 'message' => 'All office role limits synced successfully.']);
    }

    public function render()
    {
        $query = OfficeMaster::with([
            'district:id,name',
            'officeType:code,name'
        ])
            ->select('id', 'name', 'district_id', 'office_type_id', 'max_operator', 'max_verifier', 'max_delegated_verifier', 'max_enquiry_officer')
            ->whereIn('office_type_id', [153, 154, 156, 159]);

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

        $userCounts = $this->getUserCountsForOffices($officeIds);

        $defaultMax = $this->getDefaultLimit();

        foreach ($offices as $office) {
            if (!isset($this->limits[$office->id])) {
                $limitData = [];

                if (in_array($office->office_type_id, [153, 154])) {
                    $limitData['max_operator'] = empty($office->max_operator) ? max($userCounts[$office->id]['operator'], $defaultMax) : $office->max_operator;
                    $limitData['max_verifier'] = empty($office->max_verifier) ? max($userCounts[$office->id]['verifier'], $defaultMax) : $office->max_verifier;
                    $limitData['max_delegated_verifier'] = empty($office->max_delegated_verifier) ? max($userCounts[$office->id]['delegated_verifier'], $defaultMax) : $office->max_delegated_verifier;
                }

                if (in_array($office->office_type_id, [156, 159])) {
                    $limitData['max_enquiry_officer'] = empty($office->max_enquiry_officer) ? max($userCounts[$office->id]['enquiry'], $defaultMax) : $office->max_enquiry_officer;
                }

                $this->limits[$office->id] = $limitData;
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

    private function getUserCountsForOffices($officeIds)
    {
        if (empty($officeIds)) {
            return [];
        }

        $counts = UserRoleSchemeOfficeMapping::select('office_id', 'role_id', DB::raw('count(distinct user_id) as user_count'))
            ->whereIn('office_id', $officeIds)
            ->where('is_active', 1)
            ->whereHas('User', function ($query) {
                $query->where('is_active', 1);
            })
            ->groupBy('office_id', 'role_id')
            ->get();

        $roles = Role::select('id', 'name')->get();

        // 'delegated' role গুলো বাদ দেওয়া হচ্ছে যাতে Delegated Verifier/Operator ভুল bucket-এ না পড়ে
        $operatorRoles = $roles->filter(
            fn($r) =>
            str_contains(strtolower(trim($r->name)), 'operator') &&
                !str_contains(strtolower(trim($r->name)), 'delegated')
        )->pluck('id')->toArray();

        $verifierRoles = $roles->filter(
            fn($r) =>
            str_contains(strtolower(trim($r->name)), 'verifier') &&
                !str_contains(strtolower(trim($r->name)), 'delegated')
        )->pluck('id')->toArray();

        $delegatedVerifierRoles = $roles->filter(
            fn($r) =>
            str_contains(strtolower(trim($r->name)), 'delegated verifier')
        )->pluck('id')->toArray();

        $enquiryRoles = $roles->filter(
            fn($r) =>
            str_contains(strtolower(trim($r->name)), 'enquiry officer') &&
                !str_contains(strtolower(trim($r->name)), 'delegated')
        )->pluck('id')->toArray();

        $userCounts = [];
        foreach ($officeIds as $id) {
            $userCounts[$id] = ['operator' => 0, 'verifier' => 0, 'delegated_verifier' => 0, 'enquiry' => 0];
        }

        foreach ($counts as $count) {
            $oId = $count->office_id;
            $rId = $count->role_id;
            $c = $count->user_count;

            if (in_array($rId, $operatorRoles)) $userCounts[$oId]['operator'] += $c;
            if (in_array($rId, $verifierRoles)) $userCounts[$oId]['verifier'] += $c;
            if (in_array($rId, $delegatedVerifierRoles)) $userCounts[$oId]['delegated_verifier'] += $c;
            if (in_array($rId, $enquiryRoles)) $userCounts[$oId]['enquiry'] += $c;
        }

        return $userCounts;
    }
}

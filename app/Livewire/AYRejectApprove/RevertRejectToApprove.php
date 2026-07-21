<?php

namespace App\Livewire\AYRejectApprove;

use Livewire\Component;
use Livewire\WithPagination;
use App\Facades\ZoneDB;
use App\Models\District;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Livewire\Attributes\On;
use App\Helpers\WorkFlowPermissionHelper;

class RevertRejectToApprove extends Component
{
    use WithPagination;

    public $district_id = null;
    public $search_type = '';
    public $search_value = '';
    public $isDistrictLocked = false;

    public $hasSearched = false;
    public $familyMembers = [];
    public $applicantData = null;

    public string $connRead = '';
    public string $connWrite = '';

    public $selectedMemberId = null;
    public $showActionModal = false;
    public $modalActionType = 'approve';
    public $remarks = '';

    public $rejectStatuses = [
        '-100' => 'Reject Application / Family',
        '-101' => 'Reject Accepted Member (Annapurna)',
        '-102' => 'Reject Member (Annapurna)',
        '-103' => 'Reject Approved Beneficiary/ Member (Annapurna)',
    ];

    public function mount()
    {
        $select_lgd = session('lgd_session', []);

        if (!empty($select_lgd['district_id'])) {
            $this->district_id = (int) Crypt::decryptString($select_lgd['district_id']);
            $this->isDistrictLocked = true;
        }

        if ($this->district_id) {
            $this->setConnections();
        }
    }

    public function updatingDistrictId($value)
    {
        if ($this->isDistrictLocked) {
            $select_lgd = session('lgd_session', []);
            if (!empty($select_lgd['district_id'])) {
                $session_district_id = (int) Crypt::decryptString($select_lgd['district_id']);
                if ($value != $session_district_id) {
                    abort(403, 'Unauthorized district modification detected.');
                }
            }
        }
    }

    public function updatedDistrictId()
    {
        if ($this->district_id) {
            $this->setConnections();
        }
        $this->resetSearch();
    }

    public function updatedSearchType()
    {
        $this->search_value = '';
        $this->hasSearched = false;
        $this->familyMembers = [];
        $this->applicantData = null;
    }

    private function setConnections()
    {
        $this->connRead = ZoneDB::getReadConnection((int) $this->district_id);
        $this->connWrite = ZoneDB::getWriteConnection((int) $this->district_id);
    }

    public function resetSearch($resetAll = false)
    {
        $this->hasSearched = false;
        $this->familyMembers = [];
        $this->applicantData = null;
        $this->search_value = '';

        if ($resetAll) {
            $this->search_type = '';

            $select_lgd = session('lgd_session', []);
            if (!empty($select_lgd['district_id'])) {
                $this->district_id = (int) Crypt::decryptString($select_lgd['district_id']);
                $this->setConnections();
            } else {
                $this->district_id = '';
            }
        }
    }

    public function searchFamily()
    {
        if ($this->isDistrictLocked) {
            $select_lgd = session('lgd_session', []);
            if (!empty($select_lgd['district_id'])) {
                $session_district_id = (int) Crypt::decryptString($select_lgd['district_id']);
                if ($this->district_id != $session_district_id) {
                    abort(403, 'Unauthorized district modification detected.');
                }
            }
        }

        $this->validate([
            'district_id' => 'required',
            'search_type' => 'required',
            'search_value' => 'required|string',
        ]);

        $this->setConnections();
        $this->hasSearched = true;
        $this->familyMembers = [];
        $this->applicantData = null;

        try {
            $query = DB::connection($this->connRead)
                ->table('dbt_apy.family_members as fm')
                ->join('dbt_apy.families as f', 'f.id', '=', 'fm.family_id')
                ->where('f.lgd_district_code', $this->district_id);

            if ($this->search_type === 'aadhaar') {
                $query->where('fm.aadhaar_no', $this->search_value);
            } elseif ($this->search_type === 'mobile') {
                $query->where('fm.mobile_no', $this->search_value);
            } elseif ($this->search_type === 'app_id') {
                // If it's application ID, app_serial might be what we need to search, or the full app ID
                $dist_prefix = str_pad($this->district_id, 3, '0', STR_PAD_LEFT);
                if (str_starts_with($this->search_value, $dist_prefix)) {
                    $app_serial = (int) substr($this->search_value, 3);
                    $query->where('f.app_serial', $app_serial);
                } else {
                    $query->where('f.app_serial', $this->search_value);
                }
            }

            $memberMatch = $query->select('fm.family_id')->first();

            if ($memberMatch) {
                $this->fetchFamilyData($memberMatch->family_id);
            } else {
                $this->dispatch('toastr', [
                    'type' => 'error',
                    'message' => 'No records found for the given search criteria.'
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Search error: ' . $e->getMessage());
            $this->dispatch('toastr', [
                'type' => 'error',
                'message' => 'An error occurred while searching.'
            ]);
        }
    }

    private function fetchFamilyData($familyId)
    {
        $this->applicantData = DB::connection($this->connRead)
            ->table('dbt_apy.families')
            ->where('id', $familyId)
            ->where('lgd_district_code', $this->district_id)
            ->select(['id', 'app_serial', 'created_by_dist_code', 'created_by_local_body_code', 'tmp_application_id'])
            ->first();

        $this->familyMembers = DB::connection($this->connRead)
            ->table('dbt_apy.family_members')
            ->where('family_id', $familyId)
            ->where('lgd_district_code', $this->district_id)
            ->where('is_deleted', false)
            ->select(['id', 'member_name', 'mobile_no', 'aadhaar_no', 'application_status', 'next_level_role_id'])
            ->get();
    }

    public function openModal($memberId)
    {
        $this->selectedMemberId = $memberId;
        $this->modalActionType = 'approve';
        $this->remarks = '';
        $this->showActionModal = true;
    }

    public function processAction()
    {
        if (!$this->selectedMemberId) {
            return;
        }

        $this->validate([
            'modalActionType' => 'required|in:approve,enquiry',
            'remarks' => 'required|string|min:5|max:1000'
        ]);

        if ($this->modalActionType === 'enquiry') {
            $this->sendToEnquiry($this->selectedMemberId);
        } else {
            $this->approveMember($this->selectedMemberId);
        }

        $this->showActionModal = false;
        $this->selectedMemberId = null;

        // Refresh family data if needed
        if ($this->applicantData) {
            $this->fetchFamilyData($this->applicantData->id);
        }
    }

    private function approveMember($memberId)
    {
        if (!WorkFlowPermissionHelper::canAyRevertRejectToApprove()) {
            $this->dispatch('toastr', [
                'type' => 'error',
                'message' => 'You do not have permission to perform this action.'
            ]);
            return;
        }

        try {
            DB::connection($this->connWrite)->beginTransaction();

            $member = DB::connection($this->connRead)
                ->table('dbt_apy.family_members')
                ->where('id', $memberId)
                ->select(['id', 'family_id', 'is_hof', 'relation_with_head_of_family', 'family_serial'])
                ->first();

            if (!$member) {
                throw new \Exception('Member not found');
            }

            $familyId = $member->family_id;

            $isHof = $member->is_hof || strcasecmp(trim($member->relation_with_head_of_family ?? ''), 'self') === 0;

            // Update family member(s)
            $memberQuery = DB::connection($this->connWrite)
                ->table('dbt_apy.family_members');

            if ($isHof) {
                $memberQuery->where('family_id', $familyId)->where('is_deleted', false);
            } else {
                $memberQuery->where('id', $memberId);
            }

            $memberQuery->update([
                'next_level_role_id' => 30,
                'application_status' => 'APPROVE',
                'updated_at' => now(),
            ]);

            // Update family only if HOF
            if ($isHof) {
                DB::connection($this->connWrite)
                    ->table('dbt_apy.families')
                    ->where('id', $familyId)
                    ->update([
                        'next_level_role_id' => 18,
                        'application_status' => 'ACCEPTED',
                        'updated_at' => now(),
                    ]);
            }

            // Fetch previous IP
            $previousLog = DB::connection($this->connRead)
                ->table('dbt_apy.accept_reject_info')
                ->where('member_id', $memberId)
                ->orderBy('id', 'desc')
                ->first();

            $ipAddress = $previousLog ? $previousLog->ip_address : request()->ip();

            // Insert new log
            DB::connection($this->connWrite)
                ->table('dbt_apy.accept_reject_info')
                ->insert([
                    'family_id' => $familyId,
                    'member_id' => $memberId,
                    'op_type' => 'APPROVE_FROM_REJECT',
                    'user_id' => Auth::id(),
                    'app_serial' => $this->applicantData->app_serial ?? null,
                    'family_serial' => $member->family_serial ?? null,
                    'lgd_district_code' => $this->district_id,
                    'created_by_dist_code' => $this->applicantData->created_by_dist_code ?? null,
                    'created_by_local_body_code' => $this->applicantData->created_by_local_body_code ?? null,
                    'tmp_application_id' => $this->applicantData->tmp_application_id ?? null,
                    'remarks' => $this->remarks,
                    'ip_address' => $ipAddress,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

            DB::connection($this->connWrite)->commit();
            $this->dispatch('toastr', [
                'type' => 'success',
                'message' => 'Member successfully approved.'
            ]);
        } catch (\Exception $e) {
            DB::connection($this->connWrite)->rollBack();
            Log::error('Approval failed: ' . $e->getMessage());
            $this->dispatch('toastr', [
                'type' => 'error',
                'message' => 'Approval failed: ' . $e->getMessage()
            ]);
        }
    }

    private function sendToEnquiry($memberId)
    {
        if (!WorkFlowPermissionHelper::canAyRevertRejectToApprove()) {
            $this->dispatch('toastr', [
                'type' => 'error',
                'message' => 'You do not have permission to perform this action.'
            ]);
            return;
        }

        try {
            DB::connection($this->connWrite)->beginTransaction();

            $member = DB::connection($this->connRead)
                ->table('dbt_apy.family_members')
                ->where('id', $memberId)
                ->select(['id', 'family_id', 'is_hof', 'relation_with_head_of_family', 'family_serial'])
                ->first();

            if (!$member) {
                throw new \Exception('Member not found');
            }

            $familyId = $member->family_id;

            $isHof = $member->is_hof || strcasecmp(trim($member->relation_with_head_of_family ?? ''), 'self') === 0;

            // Update family member(s)
            $memberQuery = DB::connection($this->connWrite)
                ->table('dbt_apy.family_members');

            if ($isHof) {
                $memberQuery->where('family_id', $familyId)->where('is_deleted', false);
            } else {
                $memberQuery->where('id', $memberId);
            }

            $memberQuery->update([
                'next_level_role_id' => 10,
                'application_status' => 'REJECT TO ENQUIRY',
                'updated_at' => now(),
            ]);

            // Update family only if HOF
            if ($isHof) {
                DB::connection($this->connWrite)
                    ->table('dbt_apy.families')
                    ->where('id', $familyId)
                    ->update([
                        'next_level_role_id' => 10,
                        'application_status' => 'REJECT TO ENQUIRY',
                        'updated_at' => now(),
                    ]);
            }

            // Fetch previous IP
            $previousLog = DB::connection($this->connRead)
                ->table('dbt_apy.accept_reject_info')
                ->where('member_id', $memberId)
                ->orderBy('id', 'desc')
                ->first();

            $ipAddress = $previousLog ? $previousLog->ip_address : request()->ip();

            // Insert new log
            DB::connection($this->connWrite)
                ->table('dbt_apy.accept_reject_info')
                ->insert([
                    'family_id' => $familyId,
                    'member_id' => $memberId,
                    'op_type' => 'REJECT_TO_ENQUIRY',
                    'user_id' => Auth::id(),
                    'app_serial' => $this->applicantData->app_serial ?? null,
                    'family_serial' => $member->family_serial ?? null,
                    'lgd_district_code' => $this->district_id,
                    'created_by_dist_code' => $this->applicantData->created_by_dist_code ?? null,
                    'created_by_local_body_code' => $this->applicantData->created_by_local_body_code ?? null,
                    'tmp_application_id' => $this->applicantData->tmp_application_id ?? null,
                    'remarks' => $this->remarks,
                    'ip_address' => $ipAddress,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

            DB::connection($this->connWrite)->commit();
            $this->dispatch('toastr', [
                'type' => 'success',
                'message' => 'Member successfully sent to enquiry.'
            ]);
        } catch (\Exception $e) {
            DB::connection($this->connWrite)->rollBack();
            Log::error('Send to enquiry failed: ' . $e->getMessage());
            $this->dispatch('toastr', [
                'type' => 'error',
                'message' => 'Send to enquiry failed: ' . $e->getMessage()
            ]);
        }
    }

    public function render()
    {
        $districts = District::orderBy('name')->get();

        return view('livewire.a-y-reject-approve.revert-reject-to-approve', [
            'districts' => $districts,
        ]);
    }
}

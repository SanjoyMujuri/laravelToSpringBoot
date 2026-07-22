<?php

namespace App\Livewire\AYRejectApprove;

use App\Facades\ZoneDB;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Livewire\Component;
use Livewire\WithPagination;

class RecRejAppBeneficiary extends Component
{
    use WithPagination;

    public string $search_type = 'aadhaar_no';
    public string $search_value = '';
    public bool $hasSearched = false;
    public int $perPage = 10;
    public $district_id = null;

    // Preview properties
    public ?string $viewingFamilyId = null;
    public $localBodyCode = null;

    public string $connRead = '';
    public string $connWrite = '';

    protected $queryString = [
        'page' => ['except' => 1],
    ];

    public function mount()
    {
        $select_lgd = session('lgd_session');
        if (!empty($select_lgd['district_id'])) {
            $this->district_id = (int) Crypt::decryptString($select_lgd['district_id']);
        }
        if (!empty($select_lgd['block_id'])) {
            $this->localBodyCode = (int) Crypt::decryptString($select_lgd['block_id']);
        } elseif (!empty($select_lgd['subdivision_id'])) {
            $this->localBodyCode = (int) Crypt::decryptString($select_lgd['subdivision_id']);
        }

        if (empty($select_lgd['district_id'])) {
            return redirect()->back()->with('error', 'You are not authorized to access this page.');
        }

        $this->connRead = ZoneDB::getReadConnection($this->district_id);
        $this->connWrite = ZoneDB::getWriteConnection($this->district_id);
    }



    public function track(): void
    {
        $this->resetErrorBag();
        $type = $this->search_type;
        $value = trim($this->search_value);

        if (empty($value)) {
            $this->addError('search_value', 'Please enter a search value.');
            $this->hasSearched = false;
            return;
        }

        if ($type === 'aadhaar_no') {
            if (!is_numeric($value) || strlen($value) !== 12) {
                $this->addError('search_value', 'Aadhaar Number must be a 12-digit number.');
                $this->hasSearched = false;
                return;
            }
        } elseif ($type === 'mobile_no') {
            if (!is_numeric($value) || strlen($value) !== 10) {
                $this->addError('search_value', 'Mobile Number must be a 10-digit number.');
                $this->hasSearched = false;
                return;
            }
        }

        $this->hasSearched = true;
        $this->resetPage();
    }

    public function resetSearch(): void
    {
        $this->search_type = 'aadhaar_no';
        $this->search_value = '';
        $this->hasSearched = false;
        $this->resetPage();
        $this->resetErrorBag();
    }

    public function previewFamily(string $familyId): void
    {
        $this->viewingFamilyId = $familyId;
    }

    public function closePreview(): void
    {
        $this->viewingFamilyId = null;
    }

    public function rejectMember(string $memberId, string $familyId, $lgdDistCode = null, string $remarks = '')
    {
        if ($this->district_id == $lgdDistCode) {
            $this->resetErrorBag('remarks');
            $remarks = trim($remarks);
            if (empty($remarks)) {
                $this->addError('remarks', 'Remarks are mandatory for recommending rejection.');
                return false;
            }

            if (!$this->district_id) {
                session()->flash('error', 'Session District ID is missing.');
                return false;
            }

            DB::connection($this->connWrite)->beginTransaction();

            try {
                // Update only this specific member to status -103
                DB::connection($this->connWrite)
                    ->table('dbt_apy.family_members')
                    ->where('id', $memberId)
                    ->where('family_id', $familyId)
                    ->where('lgd_district_code', $lgdDistCode)
                    ->update([
                        'next_level_role_id' => -103,
                        'application_status' => 'REJECTED_A',
                    ]);

                // Get family metadata for log table
                $family = DB::connection($this->connRead)
                    ->table('dbt_apy.families')
                    ->where('id', $familyId)
                    ->where('lgd_district_code', $lgdDistCode)
                    ->select('app_serial', 'lgd_district_code', 'created_by_dist_code', 'created_by_local_body_code', 'tmp_application_id')
                    ->first();

                $member = DB::connection($this->connRead)
                    ->table('dbt_apy.family_members')
                    ->where('id', $memberId)
                    ->where('lgd_district_code', $lgdDistCode)
                    ->select('family_serial', 'lgd_district_code')
                    ->first();

                // Insert log row (safe logging)
                try {
                    DB::connection($this->connWrite)
                        ->table('dbt_apy.accept_reject_info')
                        ->insert([
                            'family_id' => $familyId,
                            'member_id' => $memberId,
                            'tmp_application_id' => $family->tmp_application_id ?? null,
                            'op_type' => 'REJECTED_A',
                            'user_id' => Auth::id(),
                            'remarks' => $remarks,
                            'app_serial' => $family->app_serial ?? null,
                            'family_serial' => $member->family_serial ?? null,
                            'lgd_district_code' => $member->lgd_district_code ?? $family->lgd_district_code ?? null,
                            'created_by_dist_code' => $family->created_by_dist_code ?? null,
                            'created_by_local_body_code' => $family->created_by_local_body_code ?? null,
                            'ip_address' => request()->ip(),
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                } catch (\Exception $logEx) {
                    Log::warning('Log insert failed during member rejection: ' . $logEx->getMessage());
                }

                DB::connection($this->connWrite)->commit();
                //session()->flash('success', 'Member has been successfully rejected.');
                $this->dispatch('toastr', [
                    'type'    => 'success',
                    'message' => 'Member has been successfully rejected.',
                ]);
                $this->resetPage();
                return true;
            } catch (\Exception $e) {
                DB::connection($this->connWrite)->rollBack();
                Log::error('Rejection failed for member ' . $memberId . ': ' . $e->getMessage());
                //session()->flash('error', 'Rejection failed: ' . $e->getMessage());
                $this->dispatch('toastr', [
                    'type'    => 'error',
                    'message' => 'Member has been rejected failed.',
                ]);
                return false;
            }
        } else {
            $this->dispatch('toastr', [
                'type'    => 'error',
                'message' => 'You are not authorized to reject this member.',
            ]);
        }
    }

    public function revertToEnquiryOfficer(string $familyId, $lgdDistCode = null, string $remarks = '')
    {
        if ($this->district_id == $lgdDistCode) {
            $this->resetErrorBag('revert_remarks');
            $remarks = trim($remarks);
            if (empty($remarks)) {
                $this->addError('revert_remarks', 'Remarks are mandatory for reverting to Enquiry Officer.');
                return false;
            }

            if (!$this->district_id) {
                session()->flash('error', 'Session District ID is missing.');
                return false;
            }

            DB::connection($this->connWrite)->beginTransaction();

            try {
                // Get family metadata for log table
                $family = DB::connection($this->connRead)
                    ->table('dbt_apy.families')
                    ->where('id', $familyId)
                    ->where('lgd_district_code', $lgdDistCode)
                    ->select('app_serial', 'lgd_district_code', 'created_by_dist_code', 'created_by_local_body_code', 'tmp_application_id', 'create_mode')
                    ->first();
                $revertRoleId = (strtolower($family->create_mode) === 'c') ? 4 : 9;

                // Revert ALL members of this family back to Enquiry Officer
                DB::connection($this->connWrite)
                    ->table('dbt_apy.family_members')
                    ->where('family_id', $familyId)
                    ->where('lgd_district_code', $lgdDistCode)
                    ->where('is_deleted', false)
                    ->update([
                        'next_level_role_id' => $revertRoleId,
                        'application_status' => 'REVERTED_A',
                    ]);

                // Also update the families table status
                DB::connection($this->connWrite)
                    ->table('dbt_apy.families')
                    ->where('id', $familyId)
                    ->where('lgd_district_code', $lgdDistCode)
                    ->update([
                        'next_level_role_id' => $revertRoleId,
                        'application_status' => 'REVERTED_A',
                    ]);

                // Get all member IDs for logging
                $memberIds = DB::connection($this->connRead)
                    ->table('dbt_apy.family_members')
                    ->where('family_id', $familyId)
                    ->where('lgd_district_code', $lgdDistCode)
                    ->where('is_deleted', false)
                    ->pluck('id', 'family_serial');

                // Insert log rows (safe logging — bulk insert)
                try {
                    $logRows = [];
                    $now     = now();
                    $ip      = request()->ip();
                    $userId  = Auth::id();

                    foreach ($memberIds as $familySerial => $memberId) {
                        $logRows[] = [
                            'family_id'                  => $familyId,
                            'member_id'                  => $memberId,
                            'tmp_application_id'         => $family->tmp_application_id ?? null,
                            'op_type'                    => 'REVERTED_A',
                            'user_id'                    => $userId,
                            'remarks'                    => $remarks,
                            'app_serial'                 => $family->app_serial ?? null,
                            'family_serial'              => $familySerial,
                            'lgd_district_code'          => $lgdDistCode ?? ($family->lgd_district_code ?? null),
                            'created_by_dist_code'       => $family->created_by_dist_code ?? null,
                            'created_by_local_body_code' => $family->created_by_local_body_code ?? null,
                            'ip_address'                 => $ip,
                            'created_at'                 => $now,
                            'updated_at'                 => $now,
                        ];
                    }

                    if (!empty($logRows)) {
                        DB::connection($this->connWrite)
                            ->table('dbt_apy.accept_reject_info')
                            ->insert($logRows);
                    }
                } catch (\Exception $logEx) {
                    Log::warning('Log insert failed during EO revert: ' . $logEx->getMessage());
                }

                DB::connection($this->connWrite)->commit();
                $this->dispatch('toastr', [
                    'type'    => 'success',
                    'message' => 'Application has been successfully reverted to Enquiry Officer.',
                ]);
                $this->resetPage();
                return true;
            } catch (\Exception $e) {
                DB::connection($this->connWrite)->rollBack();
                Log::error('EO Revert failed for family ' . $familyId . ': ' . $e->getMessage());
                $this->dispatch('toastr', [
                    'type'    => 'error',
                    'message' => 'Revert failed: ' . $e->getMessage(),
                ]);
                return false;
            }
        } else {
            $this->dispatch('toastr', [
                'type'    => 'error',
                'message' => 'You are not authorized to revert this member.',
            ]);
        }
    }

    public function resetRemarksError(): void
    {
        $this->resetErrorBag('remarks');
        $this->resetErrorBag('revert_remarks');
    }

    public function render()
    {
        $members = new LengthAwarePaginator([], 0, $this->perPage);

        if ($this->hasSearched) {
            try {
                $connection = $this->connRead;

                $query = DB::connection($connection)
                    ->table('dbt_apy.family_members as fm')
                    ->join('dbt_apy.families as f', 'f.id', '=', 'fm.family_id')
                    ->where('f.lgd_district_code', $this->district_id)
                    ->where('fm.lgd_district_code', $this->district_id)
                    ->where('fm.next_level_role_id', 30)
                    ->where('fm.is_deleted', false)
                    ->where('f.is_deleted', false);

                $type = $this->search_type;
                $value = trim($this->search_value);

                if ($type === 'aadhaar_no') {
                    $query->where('fm.aadhaar_no', $value);
                } elseif ($type === 'mobile_no') {
                    $query->where('fm.mobile_no', $value);
                } elseif ($type === 'application_id') {
                    if (strlen($value) === 12) {
                        $distPart = (int) substr($value, 0, 3);
                        $appSerial = substr($value, 3);
                    } else {
                        $appSerial = $value;
                    }

                    if (is_numeric($appSerial)) {
                        $query->where('f.app_serial', (int) $appSerial);
                    } else {
                        $query->whereRaw('f.app_serial::text = ?', [$appSerial]);
                    }
                } elseif ($type === 'epic_no') {
                    $query->where('fm.epic_no', $value);
                }

                $rawResults = $query->select([
                    'fm.id as member_id',
                    'fm.member_name',
                    'fm.aadhaar_no',
                    'fm.mobile_no',
                    'fm.date_of_birth',
                    'fm.family_id',
                    'f.app_serial',
                    'f.created_by_dist_code',
                    'f.lgd_district_code',
                    'f.address',
                    'fm.epic_no',
                ])->orderBy('fm.member_name', 'asc')
                    ->paginate($this->perPage);

                // Decorate with computed display fields
                $rawResults->getCollection()->transform(function ($member) {
                    $member->full_app_id = str_pad($member->created_by_dist_code, 3, '0', STR_PAD_LEFT) . $member->app_serial;
                    $member->masked_aadhaar = $member->aadhaar_no
                        ? 'XXXX - XXXX - ' . substr(trim($member->aadhaar_no), -4)
                        : '—';
                    return $member;
                });

                $members = $rawResults;
            } catch (\Exception $e) {
                Log::error('RecRejAppBeneficiary render error: ' . $e->getMessage());
            }
        }

        return view('livewire.a-y-reject-approve.rec-rej-app-beneficiary', [
            'members' => $members,
        ]);
    }
}

<?php

namespace App\Livewire\AYRejectApprove;

use App\Facades\ZoneDB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\On;

class RejectRecomendedBeneficiary extends Component
{
    use WithPagination;

    public int $perPage = 10;

    // LGD filter state
    public $filters = [];
    public bool $hasSearched = false;

    public ?string $viewingFamilyId = null;

    public string $connRead = '';
    public string $connWrite = '';

    public $district_id    = null;
    public $subdivision_id = null; // Urban local body (login_type 154)
    public $blockurban     = null; // block_id (Rural) or municipality_id (Urban)
    public $gp_ward        = null; // panchayat_id (Rural) or ward_id (Urban)

    public string $remarks = '';
    protected $queryString = [
        'page' => ['except' => 1],
    ];

    public function mount()
    {
        // $distCode = session()->get('distCode') ?? session()->get('lgd_session')['district_id'] ?? null;
        $select_lgd = session('lgd_session', []);

        if (!empty($select_lgd['district_id'])) {
            $this->district_id = (int) Crypt::decryptString($select_lgd['district_id']);
        }

        if ($this->district_id) {
            $this->connRead = ZoneDB::getReadConnection((int) $this->district_id);
            $this->connWrite = ZoneDB::getWriteConnection((int) $this->district_id);
        }
    }

    // FilterLgdMaster dispatches 'filtersApplied' (not 'filter-applied')
    #[On('filtersApplied')]
    public function filtersApplied(array $filters): void
    {
        $this->dispatch('hideLoader');
        $this->filters = $filters;

        if (!empty($filters['district_id'])) {
            $this->district_id = (int) $filters['district_id'];
            $this->connRead    = ZoneDB::getReadConnection($this->district_id);
            $this->connWrite   = ZoneDB::getWriteConnection($this->district_id);
        }

        $this->subdivision_id = !empty($filters['subdivision_id']) ? (int) $filters['subdivision_id'] : null;
        $this->blockurban     = !empty($filters['blockurban'])     ? (int) $filters['blockurban']     : null;
        $this->gp_ward        = !empty($filters['gp_ward'])        ? (int) $filters['gp_ward']        : null;

        $this->hasSearched = true;
        $this->resetPage();
    }

    public function viewForm($familyId)
    {
        $this->viewingFamilyId = $familyId;
    }

    public function closeForm()
    {
        $this->viewingFamilyId = null;
    }



    public function rejectMember($memberId, $familyId, $lgdDistCode = null, $remarks = '')
    {
        $lgdDistCode = $lgdDistCode ?? $this->district_id;

        try {
            DB::connection($this->connWrite)->beginTransaction();

            DB::connection($this->connWrite)
                ->table('dbt_apy.family_members')
                ->where('id', $memberId)
                ->where('lgd_district_code', $lgdDistCode)
                ->where('next_level_role_id', 27)
                ->update([
                    'next_level_role_id' => -103,
                    'application_status' => 'REJECT_RECOMENDED',
                    'updated_at'         => now(),
                ]);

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

            try {
                DB::connection($this->connWrite)
                    ->table('dbt_apy.accept_reject_info')
                    ->insert([
                        'family_id'                  => $familyId,
                        'member_id'                  => $memberId,
                        'op_type'                    => 'REJECT_RECOMENDED',
                        'user_id'                    => Auth::id(),
                        'app_serial'                 => $family->app_serial ?? null,
                        'family_serial'              => $member->family_serial ?? null,
                        'lgd_district_code'          => $lgdDistCode,
                        'created_by_dist_code'       => $family->created_by_dist_code ?? null,
                        'created_by_local_body_code' => $family->created_by_local_body_code ?? null,
                        'tmp_application_id'         => $family->tmp_application_id ?? null,
                        'remarks'                    => trim($remarks) ?: null,
                        'ip_address'                 => request()->ip(),
                        'created_at'                 => now(),
                        'updated_at'                 => now(),
                    ]);
            } catch (\Exception $logEx) {
                Log::warning('Log insert failed during member rejection: ' . $logEx->getMessage());
            }

            DB::connection($this->connWrite)->commit();
            session()->flash('success', 'Member has been successfully rejected.');
        } catch (\Exception $e) {
            DB::connection($this->connWrite)->rollBack();
            Log::error('Rejection failed for member ' . $memberId . ': ' . $e->getMessage());
            session()->flash('error', 'Rejection failed: ' . $e->getMessage());
        }

        $this->resetPage();
    }

    public function render()
    {
        $members = new LengthAwarePaginator([], 0, $this->perPage);

        if ($this->hasSearched) {
            try {
                $query = DB::connection($this->connRead)
                    ->table('dbt_apy.families as f')
                    ->join('dbt_apy.family_members as fm', 'f.id', '=', 'fm.family_id')
                    ->where('f.lgd_district_code', $this->district_id)
                    ->where('f.created_by_dist_code', $this->district_id)
                    ->where('fm.next_level_role_id', 27)
                    ->where('fm.is_deleted', false)
                    ->where('f.is_deleted', false);

                // Subdivision (Urban) → local body code filter
                if ($this->subdivision_id) {
                    $query->where('f.created_by_local_body_code', (int) $this->subdivision_id);
                }

                // Block (Rural) or Municipality (Urban)
                if ($this->blockurban) {
                    $query->where('f.lgd_block_mc_code', (int) $this->blockurban);
                }

                // GP (Rural) or Ward (Urban)
                if ($this->gp_ward) {
                    $query->where('f.lgd_gp_ward_code', (int) $this->gp_ward);
                }
                $rawResults = $query->select(
                    'fm.id as member_id',
                    'fm.member_name',
                    'fm.aadhaar_no',
                    'fm.mobile_no',
                    'fm.date_of_birth',
                    'fm.family_id',
                    'fm.applying_for_annapurna_bhandar',
                    'f.app_serial',
                    'f.created_by_dist_code',
                    'f.address',
                    'f.lgd_district_code',
                    'f.created_by_local_body_code'
                )->orderBy('fm.member_name', 'asc')
                    ->paginate($this->perPage);

                $rawResults->getCollection()->transform(function ($member) {
                    $member->full_app_id = str_pad($member->created_by_dist_code, 3, '0', STR_PAD_LEFT) . $member->app_serial;
                    $member->masked_aadhaar = $member->aadhaar_no
                        ? 'XXXX - XXXX - ' . substr(trim($member->aadhaar_no), -4)
                        : '—';
                    return $member;
                });

                $members = $rawResults;
            } catch (\Exception $e) {
                Log::error('RejectRecomendedBeneficiary render error: ' . $e->getMessage());
            }
        }

        return view('livewire.a-y-reject-approve.reject-recomended-beneficiary', [
            'members'       => $members,
            'district_id'   => $this->district_id,
            'localBodyCode' => $this->blockurban ?? $this->subdivision_id,
        ]);
    }
}

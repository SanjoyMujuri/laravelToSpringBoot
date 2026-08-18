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
use App\Models\District;
use App\Models\Block;
use App\Models\Municipality;
use App\Models\Panchayat;
use App\Models\Ward;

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

    public $district_id = null;
    public $subdivision_id = null; // Urban local body (login_type 154)
    public $blockurban = null; // block_id (Rural) or municipality_id (Urban)
    public $gp_ward = null; // panchayat_id (Rural) or ward_id (Urban)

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

        if (!empty($select_lgd['block_id'])) {
            $this->blockurban = (int) Crypt::decryptString($select_lgd['block_id']);
        }

        if (!empty($select_lgd['subdivision_id'])) {
            $this->subdivision_id = (int) Crypt::decryptString($select_lgd['subdivision_id']);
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
            $this->connRead = ZoneDB::getReadConnection($this->district_id);
            $this->connWrite = ZoneDB::getWriteConnection($this->district_id);
        }

        $this->subdivision_id = !empty($filters['subdivision_id']) ? (int) $filters['subdivision_id'] : null;
        $this->blockurban = !empty($filters['blockurban']) ? (int) $filters['blockurban'] : null;
        $this->gp_ward = !empty($filters['gp_ward']) ? (int) $filters['gp_ward'] : null;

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
                    'updated_at' => now(),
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
                        'family_id' => $familyId,
                        'member_id' => $memberId,
                        'op_type' => 'REJECT_RECOMENDED',
                        'user_id' => Auth::id(),
                        'app_serial' => $family->app_serial ?? null,
                        'family_serial' => $member->family_serial ?? null,
                        'lgd_district_code' => $lgdDistCode,
                        'created_by_dist_code' => $family->created_by_dist_code ?? null,
                        'created_by_local_body_code' => $family->created_by_local_body_code ?? null,
                        'tmp_application_id' => $family->tmp_application_id ?? null,
                        'remarks' => trim($remarks) ?: null,
                        'ip_address' => request()->ip(),
                        'created_at' => now(),
                        'updated_at' => now(),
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

        if ($this->district_id) {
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
                    'fm.family_serial',
                    'fm.applying_for_annapurna_bhandar',
                    'f.app_serial',
                    'f.created_by_dist_code',
                    'f.address',
                    'f.lgd_district_code',
                    'f.lgd_district_code as family_lgd_district_code',
                    'f.created_by_local_body_code',
                    'f.lgd_block_mc_code',
                    'f.lgd_gp_ward_code',
                    'f.area_type'
                )->orderBy('fm.member_name', 'asc')
                    ->paginate($this->perPage);

                $this->resolveLocationNames($rawResults->items());

                $rawResults->getCollection()->transform(function ($member) {
                    $member->full_app_id = str_pad($member->created_by_dist_code, 3, '0', STR_PAD_LEFT) . $member->app_serial;
                    $member->masked_aadhaar = $member->aadhaar_no
                        ? 'XXXX - XXXX - ' . substr(trim($member->aadhaar_no), -4)
                        : '—';
                    
                    $appendedAddress = [];
                    if (!empty($member->gp)) $appendedAddress[] = $member->gp;
                    if (!empty($member->ward)) $appendedAddress[] = $member->ward;
                    if (!empty($member->block)) $appendedAddress[] = $member->block;
                    if (!empty($member->ulb)) $appendedAddress[] = $member->ulb;
                    if (!empty($member->district)) $appendedAddress[] = $member->district;

                    $fullLocation = implode(', ', $appendedAddress);
                    $member->address = $member->address ? $member->address . ', ' . $fullLocation : $fullLocation;
                    
                    return $member;
                });

                $members = $rawResults;
            } catch (\Exception $e) {
                Log::error('RejectRecomendedBeneficiary render error: ' . $e->getMessage());
            }
        }

        return view('livewire.a-y-reject-approve.reject-recomended-beneficiary', [
            'members' => $members,
            'district_id' => $this->district_id,
            'localBodyCode' => $this->blockurban ?? $this->subdivision_id,
        ]);
    }

    /**
     * On-demand fetch of rejection remarks and actor info for a single member when clicked.
     */
    public function openRejectionInfoModal($memberId, $memberSerial = ''): void
    {
        try {
            $districtBind = [];
            $districtCond = '';
            if (!empty($this->district_id)) {
                $districtCond = 'lgd_district_code = ? AND ';
                $districtBind[] = (int) $this->district_id;
            }

            $rmSql = "
                SELECT
                    CAST(member_id AS TEXT) AS member_id,
                    remarks,
                    user_id,
                    created_at
                FROM dbt_apy.accept_reject_info
                WHERE {$districtCond}
                      op_type = 'RECOMEND_FOR_REJECT'
                      AND CAST(member_id AS TEXT) = ?
                ORDER BY created_at DESC
                LIMIT 1
            ";

            $connName = $this->connWrite ?: ($this->connRead ?: ZoneDB::getWriteConnection((int) $this->district_id));
            $rmRow = DB::connection($connName)
                ->selectOne($rmSql, array_merge($districtBind, [(string) $memberId]));

            $userName   = '—';
            $officeName = '—';
            $remarks    = null;
            $actionAt   = null;

            if ($rmRow) {
                $remarks  = $rmRow->remarks;
                $actionAt = $rmRow->created_at ? \Carbon\Carbon::parse($rmRow->created_at)->format('d M Y, h:i A') : null;

                if (!empty($rmRow->user_id)) {
                    $user = DB::table('users')->where('id', $rmRow->user_id)->select('name')->first();
                    $userName = $user->name ?? '—';

                    $office = DB::table('user_role_scheme_office_mappings as m')
                        ->join('office_masters as o', 'o.id', '=', 'm.office_id')
                        ->where('m.user_id', $rmRow->user_id)
                        ->where('m.is_active', 1)
                        ->select('o.name as office_name')
                        ->first();
                    $officeName = $office->office_name ?? '—';
                }
            }

            $this->dispatch('open-rejection-info', [
                'memberId' => $memberSerial ?: $memberId,
                'remarks'  => $remarks,
                'userName' => $userName,
                'office'   => $officeName,
                'actionAt' => $actionAt,
            ]);
        } catch (\Throwable $e) {
            Log::warning('RejectRecomendedBeneficiary::openRejectionInfoModal error: ' . $e->getMessage());
            $this->dispatch('open-rejection-info', [
                'memberId' => $memberSerial ?: $memberId,
                'remarks'  => null,
                'userName' => '—',
                'office'   => '—',
                'actionAt' => null,
            ]);
        }
    }

    protected function resolveLocationNames(array $rows): void
    {
        if (empty($rows))
            return;

        $districtIds = [];
        $blockIds = [];
        $gpIds = [];
        $ulbIds = [];
        $wardIds = [];

        foreach ($rows as $row) {
            $distCode = $row->family_lgd_district_code ?? null;
            $blockCode = $row->lgd_block_mc_code ?? null;
            $gpCode = $row->lgd_gp_ward_code ?? null;
            $areaType = strtoupper($row->area_type ?? '');

            if ($distCode)
                $districtIds[] = $distCode;
            if ($areaType === 'RURAL') {
                if ($blockCode)
                    $blockIds[] = $blockCode;
                if ($gpCode)
                    $gpIds[] = $gpCode;
            } else {
                if ($blockCode)
                    $ulbIds[] = $blockCode;
                if ($gpCode)
                    $wardIds[] = $gpCode;
            }
        }

        $districts = !empty($districtIds) ? District::whereIn('lgd_code', array_unique($districtIds))->pluck('name', 'lgd_code') : collect();
        $blocks = !empty($blockIds) ? Block::whereIn('lgd_code', array_unique($blockIds))->pluck('name', 'lgd_code') : collect();
        $gps = !empty($gpIds) ? Panchayat::whereIn('lgd_code', array_unique($gpIds))->pluck('name', 'lgd_code') : collect();
        $ulbs = !empty($ulbIds) ? Municipality::whereIn('lgd_code', array_unique($ulbIds))->pluck('name', 'lgd_code') : collect();
        $wards = !empty($wardIds) ? Ward::whereIn('lgd_code', array_unique($wardIds))->pluck('name', 'lgd_code') : collect();

        foreach ($rows as $row) {
            $distCode = $row->family_lgd_district_code ?? null;
            $blockCode = $row->lgd_block_mc_code ?? null;
            $gpCode = $row->lgd_gp_ward_code ?? null;
            $areaType = strtoupper($row->area_type ?? '');

            $row->district = $districts[$distCode] ?? null;
            if ($areaType === 'RURAL') {
                $row->block = $blocks[$blockCode] ?? null;
                $row->gp = $gps[$gpCode] ?? null;
                $row->ward = null;
                $row->ulb = null;
            } else {
                $row->block = null;
                $row->gp = null;
                $row->ulb = $ulbs[$blockCode] ?? null;
                $row->ward = $wards[$gpCode] ?? null;
            }
        }
    }
}

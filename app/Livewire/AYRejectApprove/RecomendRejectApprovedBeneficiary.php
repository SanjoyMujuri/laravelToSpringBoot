<?php

namespace App\Livewire\AYRejectApprove;

use App\Facades\ZoneDB;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Livewire\Component;
use Livewire\WithPagination;

class RecomendRejectApprovedBeneficiary extends Component
{
    use WithPagination;

    public string $searchType = 'aadhaar';
    public string $searchValue = '';
    public bool $hasSearched = false;
    public int $perPage = 10;

    public $district_id = null;
    public $subdivision_id = null;
    public $block_id = null;
    public $rural_urban = null;
    public $localBodyCode = null;

    public ?string $viewingFamilyId = null;

    public $remarks = '';

    public string $connRead = '';
    public string $connWrite = '';

    protected $queryString = [
        'page' => ['except' => 1],
    ];

    public function mount()
    {
        $select_lgd = session('lgd_session', []);

        if (!empty($select_lgd['district_id'])) {
            $this->district_id = (int) Crypt::decryptString($select_lgd['district_id']);
        }

        if (!empty($select_lgd['block_id'])) {
            $this->block_id = (int) Crypt::decryptString($select_lgd['block_id']);

            $this->rural_urban = 2;
            $this->localBodyCode = $this->block_id;
        } elseif (!empty($select_lgd['subdivision_id'])) {

            $this->subdivision_id = (int) Crypt::decryptString($select_lgd['subdivision_id']);

            $this->rural_urban = 1;
            $this->localBodyCode = $this->subdivision_id;
        }


        if (empty($select_lgd['district_id'])) {
            return redirect()->back()->with('error', 'You are not authorized to access this page.');
        }

        $this->connRead = ZoneDB::getReadConnection($this->district_id);
        $this->connWrite = ZoneDB::getWriteConnection($this->district_id);
    }



    public function search(): void
    {
        $this->resetErrorBag();
        $value = trim($this->searchValue);

        if (empty($value)) {
            $this->addError('search_value', 'Please enter a search value.');
            $this->hasSearched = false;
            return;
        }

        if ($this->searchType === 'aadhaar') {
            if (!is_numeric($value) || strlen($value) !== 12) {
                $this->addError('search_value', 'Aadhaar Number must be a 12-digit number.');
                $this->hasSearched = false;
                return;
            }
        } elseif ($this->searchType === 'mobile') {
            if (!is_numeric($value) || strlen($value) !== 10) {
                $this->addError('search_value', 'Mobile Number must be a 10-digit number.');
                $this->hasSearched = false;
                return;
            }
        } elseif ($this->searchType === 'app_id') {
            if (strlen($value) !== 12) {
                $this->addError('search_value', 'Application ID must be exactly 12 characters.');
                $this->hasSearched = false;
                return;
            }
        }

        $this->hasSearched = true;
        $this->viewingFamilyId = null;
        $this->resetPage();
    }

    public function resetSearch(): void
    {
        $this->searchType = 'aadhaar';
        $this->searchValue = '';
        $this->hasSearched = false;
        $this->viewingFamilyId = null;
        $this->resetPage();
        $this->resetErrorBag();
    }

    public function viewForm(string $familyId): void
    {
        $this->viewingFamilyId = $familyId;
    }

    public function closeForm(): void
    {
        $this->viewingFamilyId = null;
    }

    public function recommendForReject(string $memberId, string $familyId, string $remarks = ''): void
    {
        $remarks = trim($remarks);
        if (empty($remarks)) {
            session()->flash('error', 'Remarks are mandatory for recommending rejection.');
            return;
        }

        if (!$this->district_id) {
            session()->flash('error', 'Session District ID is missing.');
            return;
        }

        DB::connection($this->connWrite)->beginTransaction();

        try {
            DB::connection($this->connWrite)->table('dbt_apy.family_members')
                ->where('id', $memberId)
                ->where('family_id', $familyId)
                ->where('lgd_district_code', $this->district_id)
                ->where('next_level_role_id', 30)
                ->update([
                    'next_level_role_id' => 27,
                    'application_status' => 'RECOMEND_FOR_REJECT',
                    'updated_at' => Carbon::now(),
                ]);

            $family = DB::connection($this->connRead)->table('dbt_apy.families')
                ->where('id', $familyId)
                ->where('lgd_district_code', $this->district_id)
                ->select('app_serial', 'created_by_dist_code', 'created_by_local_body_code', 'tmp_application_id')
                ->first();

            $member = DB::connection($this->connRead)->table('dbt_apy.family_members')
                ->where('id', $memberId)
                ->where('family_id', $familyId)
                ->where('lgd_district_code', $this->district_id)
                ->select('family_serial')
                ->first();

            try {
                DB::connection($this->connWrite)->table('dbt_apy.accept_reject_info')->insert([
                    'family_id' => $familyId,
                    'member_id' => $memberId,
                    'op_type' => 'RECOMEND_FOR_REJECT',
                    'user_id' =>  Auth::id(),
                    'remarks' => $remarks,
                    'app_serial' => $family->app_serial,
                    'family_serial' => $member->family_serial,
                    'lgd_district_code' => $this->district_id,
                    'created_by_dist_code' => $family->created_by_dist_code,
                    'created_by_local_body_code' => $family->created_by_local_body_code,
                    'tmp_application_id' => $family->tmp_application_id ?? null,
                    'ip_address' => request()->ip(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } catch (\Exception $logEx) {
                Log::warning('Log insert failed during recommend for reject: ' . $logEx->getMessage());
            }

            DB::connection($this->connWrite)->commit();

            session()->flash('success', 'Member successfully recommended for rejection.');

            // Re-run search to refresh paginated results
            $this->resetPage();
        } catch (\Exception $e) {
            Log::error('Recommend-for-reject failed for member ' . $memberId . ': ' . $e->getMessage());
            session()->flash('error', 'Error recommending rejection: ' . $e->getMessage());
        }
    }

    public function render()
    {
        $members = new LengthAwarePaginator([], 0, $this->perPage);

        if ($this->hasSearched) {
            try {
                $val = trim($this->searchValue);

                $query = DB::connection($this->connRead)
                    ->table('dbt_apy.families as f')
                    ->join('dbt_apy.family_members as fm', 'f.id', '=', 'fm.family_id')
                    ->select(
                        'f.id as family_id',
                        'f.created_by_dist_code',
                        'f.app_serial',
                        'f.address',
                        'fm.id as member_id',
                        'fm.member_name',
                        'fm.mobile_no',
                        'fm.aadhaar_no',
                        'fm.date_of_birth',
                        'fm.applying_for_annapurna_bhandar',
                        'fm.next_level_role_id',
                        'f.lgd_block_mc_code',
                        'f.lgd_gp_ward_code',
                        'fm.epic_no',
                    )
                    ->where('fm.next_level_role_id', 30)
                    ->where('f.is_deleted', false)
                    ->where('fm.is_deleted', false);

                // Apply district / local-body filters when available from session
                if ($this->district_id) {
                    $query->where('f.lgd_district_code', $this->district_id)
                        ->where('f.created_by_dist_code', $this->district_id)
                        ->where('fm.lgd_district_code', $this->district_id);
                }

                if ($this->localBodyCode) {
                    $query->where('f.created_by_local_body_code', $this->localBodyCode);
                }

                if ($this->searchType === 'aadhaar') {
                    $query->where('fm.aadhaar_no', $val);
                } elseif ($this->searchType === 'mobile') {
                    $query->where('fm.mobile_no', $val);
                } elseif ($this->searchType === 'member_id') {
                    $query->where('fm.family_serial', $val);
                } elseif ($this->searchType === 'app_id') {
                    if (strlen($val) > 3) {
                        $distPart = (int) substr($val, 0, 3);
                        $serialPart = substr($val, 3);
                        if (is_numeric($serialPart)) {
                            $query->where('f.app_serial', (int) $serialPart);
                        } else {
                            $query->whereRaw('f.app_serial::text = ?', [$serialPart]);
                        }
                    } else {
                        $query->where('f.app_serial', $val);
                    }
                } elseif ($this->searchType === 'epic_no') {
                    $query->where('fm.epic_no', $val);
                }

                // Use count(1) manually to avoid PostgreSQL integer overflow
                // that occurs when Laravel's built-in paginate() runs count(*)
                // and the database infers an integer type for large app_serial values.
                $total = (clone $query)->selectRaw('count(1) as agg')->value('agg');

                $currentPage = $this->getPage();
                $offset      = ($currentPage - 1) * $this->perPage;

                $items = (clone $query)
                    ->orderBy('fm.member_name', 'asc')
                    ->offset($offset)
                    ->limit($this->perPage)
                    ->get()
                    ->transform(function ($res) {
                        $res->full_app_id = str_pad($res->created_by_dist_code, 3, '0', STR_PAD_LEFT) . $res->app_serial;
                        $res->masked_aadhaar = $res->aadhaar_no
                            ? 'XXXX - XXXX - ' . substr(trim($res->aadhaar_no), -4)
                            : '—';
                        return $res;
                    });

                $members = new LengthAwarePaginator(
                    $items,
                    (int) $total,
                    $this->perPage,
                    $currentPage,
                    ['path' => request()->url(), 'query' => request()->query()]
                );
            } catch (\Exception $e) {
                Log::error('RecomendRejectApprovedBeneficiary render error: ' . $e->getMessage());
            }
        }

        return view('livewire.a-y-reject-approve.recomend-reject-approved-beneficiary', [
            'members' => $members,
        ]);
    }
}

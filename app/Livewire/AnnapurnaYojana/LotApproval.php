<?php

namespace App\Livewire\AnnapurnaYojana;

use App\Facades\ZoneDB;
use App\Models\District;
use App\Models\Panchayat;
use App\Models\Ward;
use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Auth;

use Livewire\Attributes\On;

class LotApproval extends Component
{
    use WithPagination;

    public $district_id = null;
    public $district_lgd_code = null;

    public $selected_lot_no = null;
    public $selected_lot_master = null;

    // Filter fields from cascading dropdown
    public $local_body_code = null;
    public $selected_gp_ward = null;
    public $is_searched = false;

    public $search_local_body_code = null;
    public $search_selected_gp_ward = null;

    public $processing_lot_no = null;



    public $connRead = null;
    public $connWrite = null;
    public $conn = null;

    public function mount()
    {
        // Resolve approver session
        $select_lgd = session('lgd_session');
        if (empty($select_lgd)) {
            session()->flash('error', 'Session expired or invalid.');
            return redirect()->route('login');
        }

        if (!empty($select_lgd['district_id'])) {
            $this->district_id = (int) Crypt::decryptString($select_lgd['district_id']);
            $this->district_lgd_code = $this->district_id;
        }

        // $this->conn = ZoneDB::getReadConnection($this->district_id);
        // $this->connWrite = ZoneDB::getWriteConnection($this->district_id);
        $this->connRead = 'psql_conRead';
        $this->connWrite = 'psql_conWrite';
    }

    public function selectLot($lotNo)
    {
        $this->selected_lot_no = $lotNo;
        // $this->conn = ZoneDB::getReadConnection($this->district_id);

        $this->selected_lot_master = DB::connection($this->connRead)->table('cross_check.ay_lot_master')
            ->where('lgd_district_code', $this->district_id)
            ->where('lot_no', $lotNo)
            ->first();
    }

    public function closeLotDetails()
    {
        $this->selected_lot_no = null;
        $this->selected_lot_master = null;
    }

    public function approveLot($lotNo = null)
    {
        $targetLot = $lotNo ?: $this->selected_lot_no;
        if (empty($targetLot)) {
            return;
        }

        // $this->connWrite = ZoneDB::getWriteConnection($this->district_id);

        DB::connection($this->connWrite)->beginTransaction();
        try {
            // Update lot master to status 2 (Approved by Approver)
            DB::connection($this->connWrite)->table('cross_check.ay_lot_master')
                ->where('lgd_district_code', $this->district_id)
                ->where('lot_no', $targetLot)
                ->update([
                    'lot_status' => 2,
                    'updated_by' => Auth::id(),
                    'updated_at' => now(),
                    'approved_by' => Auth::id(),
                    'approved_at' => now(),

                ]);
            DB::connection($this->connWrite)->table('cross_check.ay_lot_details')
                ->where('lgd_district_code', $this->district_id)
                ->where('lot_no', $targetLot)
                ->update([
                    'approved_by' => Auth::id(),
                    'approved_at' => now(),
                ]);

            // Retrieve member ids in the lot
            /* 
            $memberIds = DB::connection('pgsql')->table('temp_payment.ay_lot_details')
                ->where('lot_no', $targetLot)
                ->where('rejected_for_payment', false)
                ->pluck('id')->toArray();

            if (!empty($memberIds)) {
                // Update original family members
                DB::connection($this->connWrite)->table('dbt_apy.family_members')
                    ->whereIn('id', $memberIds)
                    ->where('lgd_district_code', $this->district_lgd_code) // Partition pruning
                    ->update([
                        'next_level_role_id' => 30, // Approved
                        'application_status' => 'APPROVED',
                        'approval_datetime' => now(),
                        'approved_by' => Auth::id()
                    ]);
            }
            */
            DB::connection($this->connWrite)->commit();
            $this->dispatch('toastr', ['type' => 'success', 'message' => 'Lot ' . $targetLot . ' approved successfully.']);
            if ($lotNo == null) {
                $this->closeLotDetails();
            }
            $this->processing_lot_no = null;
        } catch (\Exception $e) {
            dd($e);
            DB::connection($this->connWrite)->rollBack();
            Log::error('Lot approval error: ' . $e->getMessage());
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Error approving lot: ' . $e->getMessage()]);
        }
    }
    public function rejectLot($lotNo = null)
    {
        $targetLot = $lotNo ?: $this->selected_lot_no;
        if (empty($targetLot)) {
            return;
        }
        // $this->connWrite = ZoneDB::getWriteConnection($this->district_id);
        DB::connection($this->connWrite)->beginTransaction();
        try {
            // Update lot master to status 3 (Rejected by Approver)
            DB::connection($this->connWrite)->table('cross_check.ay_lot_master')
                ->where('lgd_district_code', $this->district_id)
                ->where('lot_no', $targetLot)
                ->update([
                    'lot_status' => -3,
                    'approved_by' => Auth::id(),
                    'approved_at' => now(),
                ]);

            // $memberIds = DB::connection($this->connWrite)->table('temp_payment.ay_lot_details')
            //     ->where('lgd_district_code', $this->district_id)
            //     ->where('lot_no', $targetLot)
            //     ->pluck('member_id')
            //     ->toArray();

            // if (!empty($memberIds)) {
            //     DB::connection($this->connWrite)->table('dbt_apy.family_members')
            //         ->whereIn('id', $memberIds)
            //         ->where('lgd_district_code', $this->district_lgd_code)
            //         ->update([
            //             'is_migrate_ay' => 0,
            //         ]);
            // }


            // Retrieve member ids in the lot
            /*
            $memberIds = DB::connection('pgsql')->table('temp_payment.ay_lot_details')
                ->where('lot_no', $targetLot)
                ->pluck('id')->toArray();

            if (!empty($memberIds)) {
                // Revert original family members back to pending (role 10)
                DB::connection($this->connWrite)->table('dbt_apy.family_members')
                    ->whereIn('id', $memberIds)
                    ->where('lgd_district_code', $this->district_lgd_code) // Partition pruning
                    ->update([
                        'next_level_role_id' => 10, // Back to pending
                        'application_status' => 'REJECTED_APPROVER',
                        'approval_datetime' => now(),
                    ]);
            }

            // Delete lot details records for this lot so they can be re-lot-generated later
            DB::connection('pgsql')->table('temp_payment.ay_lot_details')
                ->where('lot_no', $targetLot)
                ->delete();
            */
            DB::connection($this->connWrite)->commit();
            $this->dispatch('toastr', ['type' => 'success', 'message' => 'Lot ' . $targetLot . ' has been rejected.']);
            if ($lotNo == null) {
                $this->closeLotDetails();
            }
            $this->processing_lot_no = null;
        } catch (\Exception $e) {
            dd($e);
            DB::connection($this->connWrite)->rollBack();
            Log::error('Lot rejection error: ' . $e->getMessage());
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Error rejecting lot: ' . $e->getMessage()]);
        }
    }
    #[On('filtersApplied')]
    public function filtersApplied(array $filters): void
    {
        $this->district_id = !empty($filters['district_id']) ? $filters['district_id'] : $this->district_lgd_code;
        $this->local_body_code = !empty($filters['blockurban']) ? $filters['blockurban'] : null;
        $this->selected_gp_ward = !empty($filters['gp_ward']) ? $filters['gp_ward'] : null;

        // When child filters are reset, this will be called with nulls.
    }
    public function searchLots()
    {
        $this->validate([
            'district_id'      => 'required',
            'local_body_code'  => 'required',
            'selected_gp_ward' => 'required',
        ], [
            'district_id.required'      => 'Please select a District.',
            'local_body_code.required'  => 'Please select a Block/Municipality.',
            'selected_gp_ward.required' => 'Please select GP/Ward.',
        ]);

        $this->search_local_body_code = $this->local_body_code;
        $this->search_selected_gp_ward = $this->selected_gp_ward;
        $this->resetPage();
        $this->is_searched = true;
    }

    public function clearFilters()
    {
        $this->dispatch('resetChildFilters');
        $this->search_local_body_code = null;
        $this->search_selected_gp_ward = null;
        $this->resetPage();
        $this->is_searched = false;
    }
    public function render()
    {
        // $this->conn = ZoneDB::getReadConnection($this->district_id);


        $lots = [];
        $selected_lot_members = null;

        if (empty($this->selected_lot_no) && $this->is_searched) {
            $query = DB::connection($this->connRead)->table('cross_check.ay_lot_master')
                ->where('lot_status', 1); // Only finalized by verifier
            if ($this->district_lgd_code) {
                $query->where('lgd_district_code', $this->district_lgd_code);
            }
            if ($this->search_local_body_code) {
                $query->where('lgd_block_mc_code', $this->search_local_body_code);
            }
            if ($this->search_selected_gp_ward) {
                $query->where('lgd_gp_ward_code', $this->search_selected_gp_ward);
            }
            $lots = $query->orderBy('created_at', 'desc')->paginate(15);
            // Resolve GP/Ward names for lots
            $gpCodes = collect($lots)->pluck('lgd_gp_ward_code')->filter()->unique()->toArray();
            if (!empty($gpCodes)) {
                $gps = Panchayat::whereIn('lgd_code', $gpCodes)->pluck('name', 'lgd_code')->toArray();
                $wards = Ward::whereIn('lgd_code', $gpCodes)->pluck('name', 'lgd_code')->toArray();
                foreach ($lots->items() as $lot) {
                    $code = $lot->lgd_gp_ward_code;
                    $lot->lgd_gp_ward_name = $gps[$code] ?? ($wards[$code] ?? null);
                }
            }
        } else {

            $selected_lot_members = DB::connection($this->connRead)->table('cross_check.ay_lot_details')
                ->where('lgd_district_code', $this->district_id)
                ->where('lot_no', $this->selected_lot_no)
                ->orderBy('created_at', 'asc')
                ->paginate(15);
            // Resolve GP/Ward names
            $gpCodes = collect($selected_lot_members->items())->pluck('lgd_gp_ward_code')->filter()->unique()->toArray();
            if (!empty($gpCodes)) {
                $gps = Panchayat::whereIn('lgd_code', $gpCodes)->pluck('name', 'lgd_code')->toArray();
                $wards = Ward::whereIn('lgd_code', $gpCodes)->pluck('name', 'lgd_code')->toArray();

                foreach ($selected_lot_members->items() as $m) {
                    $code = $m->lgd_gp_ward_code;
                    $m->lgd_gp_ward_name = $gps[$code] ?? ($wards[$code] ?? null);
                }
            }
        }

        // dd($this->conn, $this->connWrite, $lots, $selected_lot_members);
        return view('livewire.annapurna-yojana.lot-approval', [
            'lots' => $lots,
            'selected_lot_members' => $selected_lot_members
        ]);
    }
}

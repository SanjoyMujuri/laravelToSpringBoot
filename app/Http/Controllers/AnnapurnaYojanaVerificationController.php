<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Auth;
use App\Models\DbtApy\AcceptRejectInfoAY;

class AnnapurnaYojanaVerificationController extends Controller
{
    public function __construct() {}

    public function verifierIndex(Request $request)
    {
        return view('livewire.annapurna-yojana.verifier-index');
    }

    public function verifierDetails(Request $request, $family_id)
    {
        return view('livewire.annapurna-yojana.verifier-details-page', ['family_id' => $family_id]);
    }

    public function approverIndex(Request $request)
    {
        return view('livewire.annapurna-yojana.approver-index');
    }

    public function approverDetails(Request $request, $family_id)
    {
        return view('livewire.annapurna-yojana.approver-details-page', ['family_id' => $family_id]);
    }

    /**
     * Verify family application (sets next_level_role_id = 50, is_reverted = 0).
     */
    public function verify(Request $request)
    {
        $request->validate([
            'family_id' => 'required|integer',
            'member_id' => 'nullable|integer',
            'remarks'   => 'nullable|string|max:1000',
            'document'  => 'nullable|file|mimes:pdf,png,jpg,jpeg|max:2048',
        ]);

        $familyId = $request->input('family_id');
        $memberId = $request->input('member_id');
        $remarks  = $request->input('remarks');

        DB::connection('pgsql_annapurna')->beginTransaction();

        try {
            $oldFamily = DB::connection('pgsql_annapurna')->selectOne("SELECT * FROM dbt_apy.families WHERE id = ?", [$familyId]);
            if (!$oldFamily) {
                return back()->with('error', 'Application not found.');
            }
            $oldMembers = DB::connection('pgsql_annapurna')->select("SELECT * FROM dbt_apy.family_members WHERE family_id = ?", [$familyId]);
            $old_data = [
                'family'  => (array) $oldFamily,
                'members' => array_map(fn($m) => (array)$m, $oldMembers)
            ];

            // Handle file upload
            $docPath = null;
            if ($request->hasFile('document')) {
                $docPath = $request->file('document')->store('verification_docs', 'public');
            }

            // Update family
            DB::connection('pgsql_annapurna')->update("
                UPDATE dbt_apy.families 
                SET    next_level_role_id = 50, 
                       is_reverted = 0,
                       verification_datetime = NOW(), 
                       verification_remarks = ?,
                       verification_doc_path = ?,
                       updated_at = NOW() 
                WHERE  id = ?
            ", [$remarks, $docPath, $familyId]);

            // Update members
            if ($memberId) {
                DB::connection('pgsql_annapurna')->update("
                    UPDATE dbt_apy.family_members 
                    SET    next_level_role_id = 50, 
                           is_reverted = 0,
                           verification_datetime = NOW() 
                    WHERE  id = ?
                ", [$memberId]);
            } else {
                DB::connection('pgsql_annapurna')->update("
                    UPDATE dbt_apy.family_members 
                    SET    next_level_role_id = 50, 
                           is_reverted = 0,
                           verification_datetime = NOW() 
                    WHERE  family_id = ? AND COALESCE(applying_for_annapurna_bhandar, false) = true AND gender ILIKE 'Female'
                ", [$familyId]);
            }

            // Retrieve new data snapshots
            $newFamily = DB::connection('pgsql_annapurna')->selectOne("SELECT * FROM dbt_apy.families WHERE id = ?", [$familyId]);
            $newMembers = DB::connection('pgsql_annapurna')->select("SELECT * FROM dbt_apy.family_members WHERE family_id = ?", [$familyId]);
            $new_data = [
                'family'  => (array) $newFamily,
                'members' => array_map(fn($m) => (array)$m, $newMembers)
            ];

            // Resolve LGD Session codes
            $select_lgd = session('lgd_session');
            $distCode = !empty($select_lgd['district_id']) ? (int) Crypt::decryptString($select_lgd['district_id']) : null;
            $localBodyCode = null;
            if (!empty($select_lgd['block_id'])) {
                $localBodyCode = (int) Crypt::decryptString($select_lgd['block_id']);
            } elseif (!empty($select_lgd['subdivision_id'])) {
                $localBodyCode = (int) Crypt::decryptString($select_lgd['subdivision_id']);
            }

            // Log audit trail
            AcceptRejectInfoAY::create([
                'application_id'             => $newFamily->application_id ?? null,
                'family_id'                  => $familyId,
                'created_by_dist_code'       => $distCode,
                'created_by_local_body_code' => $localBodyCode,
                'op_type'                    => 'VERIFY',
                'user_id'                    => Auth::id(),
                'new_data'                   => $new_data,
                'old_data'                   => $old_data,
                'remarks'                    => $remarks,
                'ip_address'                 => $request->ip(),
            ]);

            DB::connection('pgsql_annapurna')->commit();

            return redirect()->route('annapurna-yojana-verification')->with('success', 'Family application verified successfully.');
        } catch (\Exception $e) {
            DB::connection('pgsql_annapurna')->rollBack();
            return back()->with('error', 'Failed to verify application: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Approve and finalize family application (sets next_level_role_id = 100, is_reverted = 0).
     */
    public function approve(Request $request)
    {
        $request->validate([
            'family_id' => 'required|integer',
            'member_id' => 'nullable|integer',
            'remarks'   => 'nullable|string|max:1000',
            'document'  => 'nullable|file|mimes:pdf,png,jpg,jpeg|max:2048',
        ]);

        $familyId = $request->input('family_id');
        $memberId = $request->input('member_id');
        $remarks  = $request->input('remarks');

        DB::connection('pgsql_annapurna')->beginTransaction();

        try {
            $oldFamily = DB::connection('pgsql_annapurna')->selectOne("SELECT * FROM dbt_apy.families WHERE id = ?", [$familyId]);
            if (!$oldFamily) {
                return back()->with('error', 'Application not found.');
            }
            $oldMembers = DB::connection('pgsql_annapurna')->select("SELECT * FROM dbt_apy.family_members WHERE family_id = ?", [$familyId]);
            $old_data = [
                'family'  => (array) $oldFamily,
                'members' => array_map(fn($m) => (array)$m, $oldMembers)
            ];

            // Handle file upload
            $docPath = null;
            if ($request->hasFile('document')) {
                $docPath = $request->file('document')->store('verification_docs', 'public');
            }

            // Update family
            DB::connection('pgsql_annapurna')->update("
                UPDATE dbt_apy.families 
                SET    next_level_role_id = 100, 
                       is_reverted = 0,
                       approval_datetime = NOW(), 
                       application_status = 'Approved',
                       approval_remarks = ?,
                       approval_doc_path = ?,
                       updated_at = NOW() 
                WHERE  id = ?
            ", [$remarks, $docPath, $familyId]);

            // Update all members of the family to Approved (next_level_role_id = 100)
            DB::connection('pgsql_annapurna')->update("
                UPDATE dbt_apy.family_members 
                SET    next_level_role_id = 100, 
                       is_reverted = 0,
                       approval_datetime = NOW() 
                WHERE  family_id = ?
            ", [$familyId]);

            // Retrieve new data snapshots
            $newFamily = DB::connection('pgsql_annapurna')->selectOne("SELECT * FROM dbt_apy.families WHERE id = ?", [$familyId]);
            $newMembers = DB::connection('pgsql_annapurna')->select("SELECT * FROM dbt_apy.family_members WHERE family_id = ?", [$familyId]);
            $new_data = [
                'family'  => (array) $newFamily,
                'members' => array_map(fn($m) => (array)$m, $newMembers)
            ];

            // Resolve LGD Session codes
            $select_lgd = session('lgd_session');
            $distCode = !empty($select_lgd['district_id']) ? (int) Crypt::decryptString($select_lgd['district_id']) : null;
            $localBodyCode = null;
            if (!empty($select_lgd['block_id'])) {
                $localBodyCode = (int) Crypt::decryptString($select_lgd['block_id']);
            } elseif (!empty($select_lgd['subdivision_id'])) {
                $localBodyCode = (int) Crypt::decryptString($select_lgd['subdivision_id']);
            }

            // Log audit trail
            AcceptRejectInfoAY::create([
                'application_id'             => $newFamily->application_id ?? null,
                'family_id'                  => $familyId,
                'created_by_dist_code'       => $distCode,
                'created_by_local_body_code' => $localBodyCode,
                'op_type'                    => 'APPROVE',
                'user_id'                    => Auth::id(),
                'new_data'                   => $new_data,
                'old_data'                   => $old_data,
                'remarks'                    => $remarks,
                'ip_address'                 => $request->ip(),
            ]);

            DB::connection('pgsql_annapurna')->commit();

            return redirect()->route('annapurna-yojana-approval')->with('success', 'Family application approved and finalized successfully.');
        } catch (\Exception $e) {
            DB::connection('pgsql_annapurna')->rollBack();
            return back()->with('error', 'Failed to approve application: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Revert family application back for corrections.
     *   - Revert by Approver: next_level_role_id = 50, is_reverted = 1
     *   - Revert by Verifier: next_level_role_id = 0, is_reverted = 1
     */
    public function revert(Request $request)
    {
        $request->validate([
            'family_id' => 'required|integer',
            'member_id' => 'nullable|integer',
            'remarks'   => 'required|string|min:5|max:1000',
            'document'  => 'nullable|file|mimes:pdf,png,jpg,jpeg|max:2048',
        ]);

        $familyId = $request->input('family_id');
        $memberId = $request->input('member_id');
        $remarks  = $request->input('remarks');

        DB::connection('pgsql_annapurna')->beginTransaction();

        try {
            $oldFamily = DB::connection('pgsql_annapurna')->selectOne("SELECT * FROM dbt_apy.families WHERE id = ?", [$familyId]);
            if (!$oldFamily) {
                return back()->with('error', 'Application not found.');
            }
            $oldMembers = DB::connection('pgsql_annapurna')->select("SELECT * FROM dbt_apy.family_members WHERE family_id = ?", [$familyId]);
            $old_data = [
                'family'  => (array) $oldFamily,
                'members' => array_map(fn($m) => (array)$m, $oldMembers)
            ];

            // Determine reversion destination role
            $currentRoleId = (int) ($oldFamily->next_level_role_id ?? 0);
            if ($currentRoleId === 50) {
                // Reverted by Approver back to Verifier
                $nextRoleId = 50;
            } else {
                // Reverted by Verifier back to Operator
                $nextRoleId = 0;
            }

            // Handle file upload
            $docPath = null;
            if ($request->hasFile('document')) {
                $docPath = $request->file('document')->store('verification_docs', 'public');
            }

            // Update family
            DB::connection('pgsql_annapurna')->update("
                UPDATE dbt_apy.families 
                SET    next_level_role_id = ?, 
                       is_reverted = 1,
                       application_status = 'Reverted',
                       verification_remarks = ?,
                       verification_doc_path = ?,
                       updated_at = NOW() 
                WHERE  id = ?
            ", [$nextRoleId, $remarks, $docPath, $familyId]);

            // Update members
            if ($memberId) {
                DB::connection('pgsql_annapurna')->update("
                    UPDATE dbt_apy.family_members 
                    SET    next_level_role_id = ?, 
                           is_reverted = 1 
                    WHERE  id = ?
                ", [$nextRoleId, $memberId]);
            } else {
                DB::connection('pgsql_annapurna')->update("
                    UPDATE dbt_apy.family_members 
                    SET    next_level_role_id = ?, 
                           is_reverted = 1 
                    WHERE  family_id = ? AND COALESCE(applying_for_annapurna_bhandar, false) = true AND gender ILIKE 'Female'
                ", [$nextRoleId, $familyId]);
            }

            // Retrieve new data snapshots
            $newFamily = DB::connection('pgsql_annapurna')->selectOne("SELECT * FROM dbt_apy.families WHERE id = ?", [$familyId]);
            $newMembers = DB::connection('pgsql_annapurna')->select("SELECT * FROM dbt_apy.family_members WHERE family_id = ?", [$familyId]);
            $new_data = [
                'family'  => (array) $newFamily,
                'members' => array_map(fn($m) => (array)$m, $newMembers)
            ];

            // Resolve LGD Session codes
            $select_lgd = session('lgd_session');
            $distCode = !empty($select_lgd['district_id']) ? (int) Crypt::decryptString($select_lgd['district_id']) : null;
            $localBodyCode = null;
            if (!empty($select_lgd['block_id'])) {
                $localBodyCode = (int) Crypt::decryptString($select_lgd['block_id']);
            } elseif (!empty($select_lgd['subdivision_id'])) {
                $localBodyCode = (int) Crypt::decryptString($select_lgd['subdivision_id']);
            }

            // Log audit trail
            AcceptRejectInfoAY::create([
                'application_id'             => $newFamily->application_id ?? null,
                'family_id'                  => $familyId,
                'created_by_dist_code'       => $distCode,
                'created_by_local_body_code' => $localBodyCode,
                'op_type'                    => 'REVERT',
                'user_id'                    => Auth::id(),
                'new_data'                   => $new_data,
                'old_data'                   => $old_data,
                'remarks'                    => $remarks,
                'ip_address'                 => $request->ip(),
            ]);

            DB::connection('pgsql_annapurna')->commit();

            if ($currentRoleId === 50) {
                return redirect()->route('annapurna-yojana-approval')->with('success', 'Family application reverted to Verifier successfully.');
            } else {
                return redirect()->route('annapurna-yojana-verification')->with('success', 'Family application reverted to Operator successfully.');
            }
        } catch (\Exception $e) {
            DB::connection('pgsql_annapurna')->rollBack();
            return back()->with('error', 'Failed to revert application: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Reject family application (sets next_level_role_id = -100, is_reverted = 0).
     */
    public function reject(Request $request)
    {
        $request->validate([
            'family_id' => 'required|integer',
            'member_id' => 'nullable|integer',
            'remarks'   => 'required|string|min:5|max:1000',
            'document'  => 'nullable|file|mimes:pdf,png,jpg,jpeg|max:2048',
        ]);

        $familyId = $request->input('family_id');
        $memberId = $request->input('member_id');
        $remarks  = $request->input('remarks');

        DB::connection('pgsql_annapurna')->beginTransaction();

        try {
            $oldFamily = DB::connection('pgsql_annapurna')->selectOne("SELECT * FROM dbt_apy.families WHERE id = ?", [$familyId]);
            if (!$oldFamily) {
                return back()->with('error', 'Application not found.');
            }
            $oldMembers = DB::connection('pgsql_annapurna')->select("SELECT * FROM dbt_apy.family_members WHERE family_id = ?", [$familyId]);
            $old_data = [
                'family'  => (array) $oldFamily,
                'members' => array_map(fn($m) => (array)$m, $oldMembers)
            ];

            $currentRoleId = (int) ($oldFamily->next_level_role_id ?? 0);

            // Handle file upload
            $docPath = null;
            if ($request->hasFile('document')) {
                $docPath = $request->file('document')->store('verification_docs', 'public');
            }

            // Update family
            DB::connection('pgsql_annapurna')->update("
                UPDATE dbt_apy.families 
                SET    next_level_role_id = -100, 
                       is_reverted = 0,
                       application_status = 'Rejected',
                       verification_remarks = ?,
                       verification_doc_path = ?,
                       updated_at = NOW() 
                WHERE  id = ?
            ", [$remarks, $docPath, $familyId]);

            // Update members
            if ($memberId) {
                DB::connection('pgsql_annapurna')->update("
                    UPDATE dbt_apy.family_members 
                    SET    next_level_role_id = -100, 
                           is_reverted = 0 
                    WHERE  id = ?
                ", [$memberId]);
            } else {
                DB::connection('pgsql_annapurna')->update("
                    UPDATE dbt_apy.family_members 
                    SET    next_level_role_id = -100, 
                           is_reverted = 0 
                    WHERE  family_id = ? AND COALESCE(applying_for_annapurna_bhandar, false) = true AND gender ILIKE 'Female'
                ", [$familyId]);
            }

            // Retrieve new data snapshots
            $newFamily = DB::connection('pgsql_annapurna')->selectOne("SELECT * FROM dbt_apy.families WHERE id = ?", [$familyId]);
            $newMembers = DB::connection('pgsql_annapurna')->select("SELECT * FROM dbt_apy.family_members WHERE family_id = ?", [$familyId]);
            $new_data = [
                'family'  => (array) $newFamily,
                'members' => array_map(fn($m) => (array)$m, $newMembers)
            ];

            // Resolve LGD Session codes
            $select_lgd = session('lgd_session');
            $distCode = !empty($select_lgd['district_id']) ? (int) Crypt::decryptString($select_lgd['district_id']) : null;
            $localBodyCode = null;
            if (!empty($select_lgd['block_id'])) {
                $localBodyCode = (int) Crypt::decryptString($select_lgd['block_id']);
            } elseif (!empty($select_lgd['subdivision_id'])) {
                $localBodyCode = (int) Crypt::decryptString($select_lgd['subdivision_id']);
            }

            // Log audit trail
            AcceptRejectInfoAY::create([
                'application_id'             => $newFamily->application_id ?? null,
                'family_id'                  => $familyId,
                'created_by_dist_code'       => $distCode,
                'created_by_local_body_code' => $localBodyCode,
                'op_type'                    => 'REJECT',
                'user_id'                    => Auth::id(),
                'new_data'                   => $new_data,
                'old_data'                   => $old_data,
                'remarks'                    => $remarks,
                'ip_address'                 => $request->ip(),
            ]);

            DB::connection('pgsql_annapurna')->commit();

            if ($currentRoleId === 50) {
                return redirect()->route('annapurna-yojana-approval')->with('success', 'Family application rejected successfully.');
            } else {
                return redirect()->route('annapurna-yojana-verification')->with('success', 'Family application rejected successfully.');
            }
        } catch (\Exception $e) {
            DB::connection('pgsql_annapurna')->rollBack();
            return back()->with('error', 'Failed to reject application: ' . $e->getMessage())->withInput();
        }
    }
}

<?php

namespace App\Http\Controllers;

use App\Facades\ZoneDB;
use App\Helpers\GlobalUpdateCheckHelper;
use App\Helpers\WorkFlowPermissionHelper;
use App\Models\Block;
use App\Models\DbtApy\AcceptRejectInfoAY;
use App\Models\District;
use App\Models\Municipality;
use App\Models\Panchayat;
use App\Models\User;
use App\Models\Ward;
use App\Services\DocumentService;
use App\Services\DraftDataComparisonService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class AnnapurnaYojanaApproverController extends Controller
{
    public $connRead = null;
    public $connWrite = null;

    public $distCode;
    public $localBodyCode;

    public function __construct()
    {
        $this->connRead = ZoneDB::getWriteConnection();
        $this->connWrite = ZoneDB::getWriteConnection();

        $userLgd = $this->resolveLgdCodes();
        $this->distCode = $userLgd[0];
        $this->localBodyCode = $userLgd[1];
    }

    private function resolveLgdCodes(): array
    {
        $lgd = session('lgd_session', []);
        $userdistCode = !empty($lgd['district_id'])
            ? (int) Crypt::decryptString($lgd['district_id'])
            : null;

        if (empty($userdistCode)) {
            abort(403, 'Unauthorized access: Invalid session or missing district context.');
        }

        $userLocalBodyCode = null;
        if (!empty($lgd['block_id'])) {
            $userLocalBodyCode = (int) Crypt::decryptString($lgd['block_id']);
        } elseif (!empty($lgd['subdivision_id'])) {
            $userLocalBodyCode = (int) Crypt::decryptString($lgd['subdivision_id']);
        }

        return [$userdistCode, $userLocalBodyCode];
    }

    public function approverIndex(Request $request)
    {
        return view('livewire.annapurna-yojana.temp-approver-index');
    }


    public function AYTempHoldApprover(Request $request)
    {
        $validated = $request->validate([
            'lgd_district_code' => 'required|integer',
            'family_id' => 'required|uuid',
            'member_ids_json' => 'required|string',
            'operation' => 'required|in:temporary_hold_up',
        ]);

        // Decode and validate member IDs array
        $memberIds = json_decode($validated['member_ids_json'], true);
        if (!is_array($memberIds) || empty($memberIds)) {
            return redirect()->back()->with('error', 'No members selected. Please select at least one member.');
        }

        // Validate each ID is a valid UUID
        foreach ($memberIds as $mid) {
            if (!Str::isUuid($mid)) {
                return redirect()->back()->with('error', 'Invalid member ID format detected.');
            }
        }

        try {
            $conn = $this->connWrite;
            $distCode = (int) $validated['lgd_district_code'];
            $familyId = $validated['family_id'];
            $operation = $validated['operation'];
            $processed = 0;
            $skipped = 0;
            $snapshots = [];

            // ── Snapshot family-level data once (pre-operation) ──────────────
            $familySnapshot = $this->snapshotFamilyData($familyId);

            foreach ($memberIds as $memberId) {
                // ── Snapshot per-member pre-operation data ───────────────────
                $preSnapshot = $this->snapshotFamilyData($familyId, $memberId);
                $snapshots[$memberId] = $preSnapshot;

                if ($operation === 'temporary_hold_up') {
                    // ── Update via Query Builder ──────────────────────────────
                    DB::connection($conn)
                        ->table('dbt_apy.family_members')
                        ->whereRaw('id = ?::uuid', [$memberId])
                        ->whereRaw('family_id = ?::uuid', [$familyId])
                        ->where('lgd_district_code', $distCode)
                        ->update([
                            'next_level_role_id' => 25,
                            'updated_at' => now(),
                        ]);

                    $processed++;
                }
            }

            Log::info('AYTempHoldApprover: Operation applied', [
                'operation' => $operation,
                'family_id' => $familyId,
                'member_ids' => $memberIds,
                'processed' => $processed,
                'skipped' => $skipped,
                'district' => $distCode,
                'by_user' => Auth::id(),
                'family_snapshot' => $familySnapshot,
                'member_snapshots' => $snapshots,
            ]);

            $msg = "Operation applied to {$processed} member(s) successfully.";
            if ($skipped > 0) {
                $msg .= " {$skipped} member(s) were skipped (not eligible).";
            }

            return redirect()->back()->with('success', $msg);
        } catch (\Exception $e) {
            Log::error('AYTempHoldApprover Error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'An error occurred: ' . $e->getMessage());
        }
    }

    public function AYTempHoldApproverBulk(Request $request)
    {

    }

    // ── Private Helpers ───────────────────────────────────────────────────────

    /**
     * Capture a point-in-time snapshot of a family (and optionally a specific
     * member) BEFORE any operation is applied.  Used for audit/logging purposes.
     */
    private function snapshotFamilyData(string $familyId, ?string $memberId = null): array
    {
        if (!Str::isUuid($familyId)) {
            abort(400, 'Invalid Family ID');
        }
        if ($memberId && !Str::isUuid($memberId)) {
            abort(400, 'Invalid Member ID');
        }

        $familyQuery = 'SELECT id, tmp_application_id, app_serial, created_by_dist_code,
                               created_by_local_body_code, next_level_role_id, application_status,
                               lgd_district_code, create_mode
                          FROM dbt_apy.families
                         WHERE lgd_district_code = ?
                           AND id = ?::uuid
                           AND is_deleted = false';
        $family = DB::connection($this->connRead)->selectOne($familyQuery, [$this->distCode, $familyId]);

        $member = null;
        if ($memberId) {
            $memberQuery = 'SELECT id, family_id, family_serial, next_level_role_id, application_status,
                                   created_by_dist_code, lgd_district_code, lgd_block_mc_code,
                                   lgd_gp_ward_code, create_mode
                              FROM dbt_apy.family_members
                             WHERE lgd_district_code = ?
                               AND id = ?::uuid
                               AND is_deleted = false';
            $member = DB::connection($this->connRead)->selectOne($memberQuery, [$this->distCode, $memberId]);
        }

        return [
            'family' => (array) $family,
            'member' => (array) ($member ?? []),
        ];
    }

}
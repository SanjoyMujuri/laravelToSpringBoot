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
use PHPUnit\Framework\Constraint\Count;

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

        $distCode = (int) $validated['lgd_district_code'];
        $familyId = $validated['family_id'];
        $operation = $validated['operation'];
        $remarks = $request->input('remarks', 'Temporary Hold Up Processed');
        $processed = 0;
        $skipped = 0;

        foreach ($memberIds as $memberId) {
            $family_data = $this->snapshotFamilyData($familyId, $memberId);

            if (empty($family_data['family']) || empty($family_data['member'])) {
                $skipped++;
                continue;
            }

            $isStateValid = GlobalUpdateCheckHelper::checkingExistingStateMembers(
                $this->connRead,
                $familyId,
                $memberId,
                [30],
                $this->distCode,
                null
            );

            if (!$isStateValid) {
                $skipped++;
                continue;
            }

            if ($operation === 'temporary_hold_up') {
                $memberUpdate = [
                    'next_level_role_id' => 25,
                ];

                DB::connection($this->connWrite)->beginTransaction();

                try {
                    // Update member
                    $is_saved = DB::connection($this->connWrite)
                        ->table('dbt_apy.family_members')
                        ->where('lgd_district_code', $this->distCode)
                        ->where('created_by_dist_code', $this->distCode)
                        ->where('is_deleted', false)
                        ->where('id', $memberId)
                        ->where('family_id', $familyId)
                        ->update($memberUpdate);

                    $isLogSaved = DB::connection($this->connWrite)
                        ->table('dbt_apy.accept_reject_info')
                        ->insert([
                            [
                                'tmp_application_id' => $family_data['family']['tmp_application_id'] ?? null,
                                'lgd_district_code' => $family_data['member']['lgd_district_code'] ?? $this->distCode,
                                'created_by_dist_code' => $this->distCode,
                                'created_by_local_body_code' => $this->localBodyCode,
                                'op_type' => 'HELDUP_A',
                                'user_id' => Auth::id(),
                                'remarks' => $remarks,
                                'ip_address' => $request->ip(),
                                'app_serial' => $family_data['family']['app_serial'] ?? null,
                                'family_serial' => $family_data['member']['family_serial'] ?? null,
                                'family_id' => $familyId,
                                'member_id' => $memberId,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]
                        ]);

                    if ($isLogSaved && $is_saved) {
                        $processed++;
                    } else {
                        $skipped++;
                    }


                    if ($processed == count($memberIds)) {
                        DB::connection($this->connWrite)->commit();
                        $msg = "Operation applied to {$processed} member(s) successfully.";
                        if ($skipped > 0) {
                            $msg .= " {$skipped} member(s) were skipped (not eligible or failed).";
                        }
                        return redirect()->back()->with('success', $msg);
                    } else {
                        DB::connection($this->connWrite)->rollBack();
                        return redirect()->back()->with('error', "Operation failed for some members. Please try again.");
                    }
                } catch (\Exception $e) {
                    DB::connection($this->connWrite)->rollBack();
                    Log::error('AYTempHoldApprover Member Error: ' . $e->getMessage());
                    return redirect()->back()->with('error', "Operation failed. Please try again.");
                }
            }
        }
    }

    public function AYTempHoldApproverBulk(Request $request)
    {
        if (!WorkFlowPermissionHelper::canAYBulkApprove()) {
            return back()->with('error', 'You do not have permission to bulk approve applications.');
        }

        $validator = Validator::make($request->all(), [
            'family_id' => 'required|array',
            'family_id.*' => 'string|uuid',
            'member_id' => 'required|array',
            'member_id.*' => 'string|uuid',
            'app_serial' => 'required|array',
            'app_serial.*' => 'nullable|string',
            'family_serial' => 'required|array',
            'family_serial.*' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return back()->with('error', 'Invalid selection: ' . $validator->errors()->first());
        }

        $familyIds = $request->input('family_id');
        $memberIds = $request->input('member_id');
        $appSerials = $request->input('app_serial', []);
        $familySerials = $request->input('family_serial', []);

        if (count($familyIds) !== count($memberIds)) {
            return back()->with('error', 'Mismatched family and member selections.');
        }

        // [$distCode, $localBodyCode] = $this->resolveLgdCodes();

        $pairs = array_map(null, $familyIds, $memberIds, $appSerials, $familySerials);
        $successCount = 0;
        $failCount = 0;
        $errors = [];

        DB::connection($this->connWrite)->beginTransaction();

        foreach ($pairs as [$familyId, $memberId, $appSerial, $familySerial]) {
            try {
                $remarks = $request->input('remarks') ?: 'Bulk Hold Temporary - SG';

                $result = DB::connection($this->connWrite)
                    ->selectOne("SELECT dbt_apy.ay_approve_member(?,?,?,?,?,?,?,?,?,?,?,?) AS result", [
                        $memberId,
                        $familyId,
                        $remarks,
                        $this->distCode,
                        Auth::id(),
                        $this->distCode,
                        NULL,
                        $request->ip(),
                        NULL,
                        $this->distCode,
                        $appSerial,
                        $familySerial,
                    ]);

                $is_saved = (bool) ($result->result ?? false);

                if ($is_saved) {
                    $successCount++;
                } else {
                    $failCount++;
                    $errors[] = "Member {$memberId}: approve_member returned 0.";
                }
            } catch (\Exception $e) {
                $failCount++;
                $errors[] = "Member {$memberId}: " . $e->getMessage();
            }
        }

        if ($successCount === count($pairs)) {
            DB::connection($this->connWrite)->commit();
            return back()->with('success', "Bulk Approved {$successCount} member(s) successfully.");
        }

        DB::connection($this->connWrite)->rollBack();
        $msg = "Bulk update failed and was rolled back. Approved {$successCount}/" . count($pairs) . ".";
        if (!empty($errors)) {
            $msg .= ' Errors: ' . implode('; ', array_slice($errors, 0, 3));
        }

        return back()->with('error', $msg);
    }

    // ── Private Helpers ───────────────────────────────────────────────────────

    /**
     * Capture a point-in-time snapshot of a family (and optionally a specific
     * member) BEFORE any operation is applied. Used for audit/logging purposes.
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
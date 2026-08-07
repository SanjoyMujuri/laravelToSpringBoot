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


    public function AYTempHoldApprover(Request $request)
    {
        // dd($request->all());
        $validated = $request->validate([
            'lgd_district_code' => 'required|integer',
            'family_id' => 'required|uuid',
            'member_ids_json' => 'nullable|string',
            'member_operations_json' => 'nullable|string',
            'member_remarks_json' => 'nullable|string',
            'operation' => 'nullable|string',
            'approver_filter' => 'nullable|integer',
            'tab_value' => 'nullable|integer',
        ]);

        $approverFilter = $request->input('approver_filter', $request->input('tab_value', 1));
        $distCode = (int) $validated['lgd_district_code'];
        $familyId = $validated['family_id'];

        $types = $this->getType($approverFilter);

        if ($types['type_filter'] == 0) {
            return redirect()->back()->with('error', 'No data found based on the selected filter.');
        }

        $memberOps = [];

        if (!empty($request->input('member_operations_json'))) {
            $decodedOps = json_decode($request->input('member_operations_json'), true);
            if (is_array($decodedOps)) {
                $memberOps = $decodedOps;
            }
        }

        // Fallback: single operation applied to array of member_ids
        if (empty($memberOps) && !empty($request->input('member_ids_json')) && !empty($request->input('operation'))) {
            $decodedIds = json_decode($request->input('member_ids_json'), true);
            $op = $request->input('operation');
            if (is_array($decodedIds)) {
                foreach ($decodedIds as $id) {
                    $memberOps[$id] = $op;
                }
            }
        }

        if (empty($memberOps)) {
            return redirect()->back()->with('error', 'No member operations specified. Please select an operation for at least one member.');
        }

        // Parse per-member remarks map { member_id => remarks }
        $memberRemarksMap = [];
        if (!empty($request->input('member_remarks_json'))) {
            $decodedRemarks = json_decode($request->input('member_remarks_json'), true);
            if (is_array($decodedRemarks)) {
                $memberRemarksMap = $decodedRemarks;
            }
        }

        // Validate member IDs, operations, and remarks rules
        foreach ($memberOps as $mid => $op) {
            if (!Str::isUuid($mid)) {
                return redirect()->back()->with('error', 'Invalid member ID format detected.');
            }
            if (!in_array($op, ['temporary_hold_up', 'reject_member'])) {
                return redirect()->back()->with('error', 'Invalid operation specified for member.');
            }
            if ($op === 'reject_member') {
                $rem = trim($memberRemarksMap[$mid] ?? $request->input('remarks', ''));
                if (empty($rem) || mb_strlen($rem) < 15) {
                    return redirect()->back()->with('error', 'Remarks of minimum 15 characters is required for rejecting a member.');
                }
            }
        }

        $processed = 0;
        $processedDetails = [];

        DB::connection($this->connWrite)->beginTransaction();

        try {
            foreach ($memberOps as $memberId => $operation) {
                $family_data = $this->snapshotFamilyData($familyId, $memberId);

                if (empty($family_data['family']) || empty($family_data['member'])) {
                    throw new \Exception("Data not found for member ID {$memberId}.");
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
                    throw new \Exception("Member ID {$memberId} is not in a valid state for processing.");
                }

                $memberRemarks = trim($memberRemarksMap[$memberId] ?? $request->input('remarks', ''));

                if ($operation === 'temporary_hold_up') {
                    $memberUpdate = [
                        'next_level_role_id' => 25,
                        'application_status' => 'HOLD_' . $types['type_name'],
                    ];
                    $opType = 'HOLD_' . $types['type_name'];
                    $opLabel = 'HOLD-UP';
                    $remarks = !empty($memberRemarks) ? $memberRemarks : 'Temporary Hold Up Processed';
                } elseif ($operation === 'reject_member') {
                    $memberUpdate = [
                        'next_level_role_id' => -104,
                        'application_status' => 'REJECTED_HOLD_A',
                        'updated_at' => Carbon::now(),
                        'updated_by' => Auth::id(),
                    ];
                    $opType = 'REJECTED_HOLD_A';
                    $opLabel = 'Rejected';
                    $remarks = $memberRemarks;
                } else {
                    throw new \Exception("Invalid operation type specified for member ID {$memberId}.");
                }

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
                            'op_type' => $opType,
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
                    $distPad = str_pad($this->distCode, 3, '0', STR_PAD_LEFT);
                    $mSerial = !empty($family_data['member']['family_serial'])
                        ? $distPad . $family_data['member']['family_serial']
                        : $memberId;
                    $aSerial = !empty($family_data['family']['app_serial'])
                        ? $distPad . $family_data['family']['app_serial']
                        : null;

                    $detail = "{$opLabel} Member ID: {$mSerial}";
                    if ($aSerial) {
                        $detail .= " (App ID: {$aSerial})";
                    }
                    $processedDetails[] = $detail;
                } else {
                    throw new \Exception("Database update failed for member ID {$memberId}.");
                }
            }

            if ($processed > 0 && $processed === count($memberOps)) {
                DB::connection($this->connWrite)->commit();
                $detailsStr = implode(', ', $processedDetails);
                return redirect()->back()->with('success', "Operation(s) applied to {$processed} member(s) successfully. {$detailsStr}");
            } else {
                DB::connection($this->connWrite)->rollBack();
                return redirect()->back()->with('error', "Operation failed for selected member(s). Please try again.");
            }
        } catch (\Exception $e) {
            DB::connection($this->connWrite)->rollBack();
            Log::error('AYTempHoldApprover Member Error: ' . $e->getMessage());
            return redirect()->back()->with('error', "Operation failed: " . $e->getMessage());
        }
    }

    public function AYTempHoldApproverBulk(Request $request)
    {
        if (!WorkFlowPermissionHelper::canAnnapurnaYojanaTemporaryHoldUpBulkAction()) {
            return back()->with('error', 'You do not have permission to perform bulk actions.');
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
            'approver_filter' => 'nullable|integer',
            'tab_value' => 'nullable|integer',
        ]);

        if ($validator->fails()) {
            return back()->with('error', 'Invalid selection: ' . $validator->errors()->first());
        }

        $approverFilter = (int) $request->input('approver_filter', $request->input('tab_value', 1));
        $types = self::getType($approverFilter);
        $operation = $request->input('operation', 'temporary_hold_up');

        if ($operation === 'reject_member') {
            $nextLevelRoleId = -104;
            $opType = 'REJECTED_HOLD_A';
            $opLabel = 'Rejected';
            $defaultRemarks = 'SG - Bulk Reject Member Processed';
            $remarksInput = trim($request->input('remarks', ''));
            if (empty($remarksInput) || mb_strlen($remarksInput) < 15) {
                return back()->with('error', 'Remarks of minimum 15 characters is required for bulk rejecting members.');
            }
        } else if ($operation === 'temporary_hold_up') {
            $nextLevelRoleId = 25;
            $opType = 'HOLD_' . ($types['type_name']);
            $opLabel = 'HOLD-UP';
            $defaultRemarks = 'SG - Bulk ' . $opLabel . ' Processed';
        } else {
            return back()->with('error', 'Something Went Wrong...');
        }

        $familyIds = $request->input('family_id');
        $memberIds = $request->input('member_id');
        $appSerials = $request->input('app_serial', []);
        $familySerials = $request->input('family_serial', []);

        if (count($familyIds) !== count($memberIds)) {
            return back()->with('error', 'Mismatched family and member selections.');
        }

        $pairs = array_map(null, $familyIds, $memberIds, $appSerials, $familySerials);
        $successCount = 0;
        $failCount = 0;
        $errors = [];
        $processedDetails = [];


        try {
            DB::connection($this->connWrite)->beginTransaction();
            foreach ($pairs as [$familyId, $memberId, $appSerial, $familySerial]) {
                try {
                    $remarks = $request->input('remarks') ?: $defaultRemarks;
                    $result = DB::connection($this->connWrite)
                        ->selectOne("SELECT dbt_apy.ay_app_holdup_member(
                            ?::uuid,
                            ?::uuid,
                            ?::text,
                            ?::integer,
                            ?::integer,
                            ?::smallint,
                            ?::integer,
                            ?::text,
                            ?::uuid,
                            ?::integer,
                            ?::integer,
                            ?::integer,
                            ?::text,
                            ?::integer
                        ) AS result", [
                            $memberId,
                            $familyId,
                            $remarks,
                            (int) $this->distCode,
                            (int) Auth::id(),
                            (int) $this->distCode,
                            NULL,
                            $request->ip(),
                            NULL,
                            (int) $this->distCode,
                            !empty($appSerial) ? (int) $appSerial : NULL,
                            !empty($familySerial) ? (int) $familySerial : NULL,
                            $opType,
                            (int) $nextLevelRoleId,
                        ]);

                    $is_saved = (bool) ($result->result ?? false);

                    if ($is_saved) {
                        $successCount++;
                        $distPad = str_pad($this->distCode, 3, '0', STR_PAD_LEFT);
                        $mSerial = !empty($familySerial) ? $distPad . $familySerial : $memberId;
                        $aSerial = !empty($appSerial) ? $distPad . $appSerial : null;

                        $detail = "{$opLabel} Member ID: {$mSerial}";
                        if ($aSerial) {
                            $detail .= " (App ID: {$aSerial})";
                        }
                        $processedDetails[] = $detail;
                    } else {
                        $failCount++;
                        $errors[] = "Member {$memberId}: ay_app_holdup_member returned 0.";
                    }
                } catch (\Exception $e) {
                    $failCount++;
                    $errors[] = "Member {$memberId}: " . $e->getMessage();
                }
            }

            if ($successCount === count($pairs)) {
                DB::connection($this->connWrite)->commit();
                $detailsStr = implode(', ', $processedDetails);
                return back()->with('success', "Operation(s) applied to {$successCount} member(s) successfully. {$detailsStr}");
            }

            DB::connection($this->connWrite)->rollBack();
            $msg = "Bulk action failed and was rolled back. Processed {$successCount}/" . count($pairs) . ".";
            if (!empty($errors)) {
                $msg .= ' Errors: ' . implode('; ', array_slice($errors, 0, 3));
            }

            return back()->with('error', $msg);

        } catch (\Exception $e) {
            DB::connection($this->connWrite)->rollBack();
            Log::error('AYTempHoldApproverBulk Error: ' . $e->getMessage());
            return back()->with('error', 'Bulk action failed: ' . $e->getMessage());
        }
    }





    public static function getType(int $filterType = 0)
    {
        $holdMaster = config('hold_master.filter_types', []);

        if (isset($holdMaster[$filterType])) {
            return $holdMaster[$filterType];
        }

        return [
            'type_name' => '',
            'type_filter' => 0,
        ];
    }
}
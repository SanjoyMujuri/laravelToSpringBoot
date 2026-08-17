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
use App\Services\PriorityApp\PriorityAppService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class AYPriorityProcessController extends Controller
{
    public $connRead = null;
    public $connWrite = null;

    public $distCode;
    public $localBodyCode;
    protected ?PriorityAppService $priorityAppService = null;

    public function __construct(?PriorityAppService $priorityAppService = null)
    {
        $this->priorityAppService = $priorityAppService ?? app(PriorityAppService::class);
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

    // ── Index Pages ──────────────────────────────────────────────────────────

    public function index(Request $request)
    {
        return view('livewire.ay-priority-process.priority_index');
    }

    public function approverIndex(Request $request)
    {
        return view('livewire.ay-priority-process.approver-index');
    }

    public function verifierIndex(Request $request)
    {
        return view('livewire.ay-priority-process.priority_index');
    }

    // ── Detail & Preview Methods ──────────────────────────────────────────────

    /**
     * Get application preview details for modal view.
     */
    public function getDetails(Request $request, $family_id)
    {
        $lgdDistrictCode = $request->query('lgd_district_code') ? (int) $request->query('lgd_district_code') : null;
        $service = $this->priorityAppService ?? app(PriorityAppService::class);
        $data = $service->getApplicationPreviewData($family_id, $lgdDistrictCode);

        if (empty($data)) {
            return response()->json(['status' => 'error', 'message' => 'Application details not found.'], 404);
        }

        return response()->json(['status' => 'success', 'data' => $data]);
    }

    // ── Workflow Action Helpers ───────────────────────────────────────────────

    private function snapshotFamilyData(string $familyId, ?string $memberId = null): array
    {
        if (!Str::isUuid($familyId)) {
            abort(400, 'Invalid Family ID');
        }
        if ($memberId && !Str::isUuid($memberId)) {
            abort(400, 'Invalid Member ID');
        }

        $familyQuery = 'SELECT id, tmp_application_id, app_serial, created_by_dist_code, created_by_local_body_code, next_level_role_id, application_status, lgd_district_code, create_mode FROM dbt_apy.families WHERE lgd_district_code = ? AND id = ?::uuid AND is_deleted = false';
        $familyParams = [$this->distCode, $familyId];
        $family = DB::connection($this->connRead)->selectOne($familyQuery, $familyParams);

        $member = null;
        if ($memberId) {
            $memberQuery = 'SELECT id, family_id, family_serial, next_level_role_id, application_status, created_by_dist_code, lgd_district_code, lgd_block_mc_code, lgd_gp_ward_code, create_mode FROM dbt_apy.family_members WHERE lgd_district_code = ? AND id = ?::uuid AND is_deleted = false';
            $memberParams = [$this->distCode, $memberId];
            $member = DB::connection($this->connRead)->selectOne($memberQuery, $memberParams);
        }

        return [
            'family' => (array) $family,
            'member' => (array) ($member ?? []),
        ];
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Approver — Family-Level Actions
    // ─────────────────────────────────────────────────────────────────────────

    public function ayPriorityApprove(Request $request)
    {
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
            $msg = 'No member operations specified. Please select an operation for at least one member.';
            return redirect()->back()
                ->with('toastr', ['type' => 'error', 'message' => $msg])
                ->with('error', $msg);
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
                $msg = 'Invalid member ID format detected.';
                return redirect()->back()
                    ->with('toastr', ['type' => 'error', 'message' => $msg])
                    ->with('error', $msg);
            }
            if (!in_array($op, ['approve_member', 'reject_member', 'temporary_hold_up'])) {
                $msg = 'Invalid operation specified for member.';
                return redirect()->back()
                    ->with('toastr', ['type' => 'error', 'message' => $msg])
                    ->with('error', $msg);
            }
            if ($op === 'reject_member') {
                $rem = trim($memberRemarksMap[$mid] ?? $request->input('remarks', ''));
                if (empty($rem) || mb_strlen($rem) < 15) {
                    $msg = 'Remarks of minimum 15 characters is required for rejecting a member.';
                    return redirect()->back()
                        ->with('toastr', ['type' => 'error', 'message' => $msg])
                        ->with('error', $msg);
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
                    [20, 25, 26, 27],
                    $this->distCode,
                    null
                );

                if (!$isStateValid) {
                    throw new \Exception("Member ID {$memberId} is not in a valid state for processing.");
                }

                $memberRemarks = trim($memberRemarksMap[$memberId] ?? $request->input('remarks', ''));

                if ($operation === 'approve_member') {
                    $memberUpdate = [
                        'next_level_role_id' => 30,
                        'application_status' => 'P_APPROVED',
                        'approval_datetime' => Carbon::now(),
                        'approved_by' => Auth::id(),
                        'updated_at' => Carbon::now(),
                        'updated_by' => Auth::id(),
                    ];
                    $opType = 'P_APPROVED';
                    $opLabel = 'APPROVED';
                    $remarks = !empty($memberRemarks) ? $memberRemarks : 'P_APPROVED';
                } elseif ($operation === 'reject_member') {
                    $memberUpdate = [
                        'next_level_role_id' => -105,
                        'application_status' => 'P_REJECTED_A',
                        'updated_at' => Carbon::now(),
                        'updated_by' => Auth::id(),
                    ];
                    $opType = 'P_REJECTED_A';
                    $opLabel = 'P_REJECTED_A';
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
                $msg = "Operation(s) applied to {$processed} member(s) successfully. {$detailsStr}";
                return redirect()->back()
                    ->with('toastr', ['type' => 'success', 'message' => $msg])
                    ->with('success', $msg);
            } else {
                DB::connection($this->connWrite)->rollBack();
                $msg = "Operation failed for selected member(s). Please try again.";
                return redirect()->back()
                    ->with('toastr', ['type' => 'error', 'message' => $msg])
                    ->with('error', $msg);
            }
        } catch (\Exception $e) {
            DB::connection($this->connWrite)->rollBack();
            Log::error('AYPriorityApprover Member Error: ' . $e->getMessage());
            $msg = "Operation failed: " . $e->getMessage();
            return redirect()->back()
                ->with('toastr', ['type' => 'error', 'message' => $msg])
                ->with('error', $msg);
        }
    }

    public function bulkApproveList(Request $request)
    {
        if (!WorkFlowPermissionHelper::canAyPriorityBulkApprove()) {
            $msg = 'You do not have permission to bulk approve applications.';
            return back()
                ->with('toastr', ['type' => 'error', 'message' => $msg])
                ->with('error', $msg);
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
            $msg = 'Invalid selection: ' . $validator->errors()->first();
            return back()
                ->with('toastr', ['type' => 'error', 'message' => $msg])
                ->with('error', $msg);
        }

        $familyIds = $request->input('family_id');
        $memberIds = $request->input('member_id');
        $appSerials = $request->input('app_serial', []);
        $familySerials = $request->input('family_serial', []);

        if (count($familyIds) !== count($memberIds)) {
            $msg = 'Mismatched family and member selections.';
            return back()
                ->with('toastr', ['type' => 'error', 'message' => $msg])
                ->with('error', $msg);
        }

        $pairs = array_map(null, $familyIds, $memberIds, $appSerials, $familySerials);
        $successCount = 0;
        $failCount = 0;
        $errors = [];

        DB::connection($this->connWrite)->beginTransaction();

        foreach ($pairs as [$familyId, $memberId, $appSerial, $familySerial]) {
            try {
                $remarks = $request->input('remarks') ?: 'Bulk Approved - SG';

                $result = DB::connection($this->connWrite)
                    ->selectOne("SELECT dbt_apy.ay_approve_member_piority(?,?,?,?,?,?,?,?,?,?,?,?) AS result", [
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
            $msg = "Bulk Approved {$successCount} member(s) successfully.";
            return back()
                ->with('toastr', ['type' => 'success', 'message' => $msg])
                ->with('success', $msg);
        }

        DB::connection($this->connWrite)->rollBack();
        $msg = "Bulk update failed and was rolled back. Approved {$successCount}/" . count($pairs) . ".";
        if (!empty($errors)) {
            $msg .= ' Errors: ' . implode('; ', array_slice($errors, 0, 3));
        }

        return back()
            ->with('toastr', ['type' => 'error', 'message' => $msg])
            ->with('error', $msg);
    }
}

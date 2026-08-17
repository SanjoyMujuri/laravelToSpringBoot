<?php

namespace App\Services\PriorityApp;

use App\Facades\ZoneDB;
use App\Models\Block;
use App\Models\District;
use App\Models\Municipality;
use App\Models\Panchayat;
use App\Models\Ward;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PriorityAppService
{
    /**
     * Get tab next_level_role_id definitions.
     */
    public static function getTabRoleMap(): array
    {
        return [
            'under_rejected' => [
                'name' => 'Under rejected',
                'role_condition' => 'role_id_lt_zero',
                'roles' => [],
            ],
            'under_reverted' => [
                'name' => 'Under reverted',
                'role_condition' => 'in_array',
                'roles' => [4, 5, 6, 7, 8, 9],
            ],
            'under_submitted' => [
                'name' => 'Under Submitted',
                'role_condition' => 'in_array',
                'roles' => [10],
            ],
            'enquiry_done' => [
                'name' => 'Enquiry Done',
                'role_condition' => 'in_array',
                'roles' => [13, 15],
            ],
            'under_further_verification' => [
                'name' => 'Under further verification',
                'role_condition' => 'in_array',
                'roles' => [11, 17],
            ],
            'accepted_applications' => [
                'name' => 'Accepted Application',
                'role_condition' => 'in_array',
                'roles' => [18],
            ],
        ];
    }

    /**
     * Resolve session LGD codes for current user.
     */
    public function getSessionLgdInfo(): array
    {
        $lgd = session('lgd_session', []);
        $distCode = !empty($lgd['district_id']) ? (int) Crypt::decryptString($lgd['district_id']) : null;
        $blockCode = !empty($lgd['block_id']) ? (int) Crypt::decryptString($lgd['block_id']) : null;
        $subdivCode = !empty($lgd['subdivision_id']) ? (int) Crypt::decryptString($lgd['subdivision_id']) : null;

        return [
            'district_id' => $distCode,
            'block_id' => $blockCode,
            'subdivision_id' => $subdivCode,
        ];
    }

    /**
     * Build base query for Priority Applications list.
     */
    public function getApplicationsQuery(string $activeTab, array $filters = [], ?array $sessionLgd = null)
    {
        $sessionLgd = $sessionLgd ?? $this->getSessionLgdInfo();
        $distCode = $filters['district_id'] ?? $sessionLgd['district_id'];

        $connRead = $distCode ? ZoneDB::getReadConnection((int) $distCode) : ZoneDB::getReadConnection();

        $query = DB::connection($connRead)
            ->table('dbt_apy.families as f')
            ->join('dbt_apy.family_members as fm', function ($join) {
                $join->on('fm.family_id', '=', 'f.id')
                    ->on('fm.lgd_district_code', '=', 'f.lgd_district_code');
            })
            ->leftJoin('dbt_apy.family_members as hof', function ($join) {
                $join->on('hof.family_id', '=', 'f.id')
                    ->on('hof.lgd_district_code', '=', 'f.lgd_district_code')
                    ->where('hof.is_hof', true)
                    ->where('hof.is_deleted', false);
            })
            ->where('f.is_deleted', false)
            ->where('fm.is_deleted', false)
            ->where('fm.applying_for_annapurna_bhandar', true)
            ->where('fm.priority_add', true);


        // Apply session LGD conditions as required
        if (!empty($sessionLgd['district_id'])) {
            $query->where('f.lgd_district_code', $sessionLgd['district_id']);
            $query->where('fm.lgd_district_code', $sessionLgd['district_id']);
        }
        if (!empty($sessionLgd['block_id'])) {
            $query->where('f.lgd_block_mc_code', $sessionLgd['block_id']);
            $query->where('fm.lgd_block_mc_code', $sessionLgd['block_id']);
        }
        if (!empty($sessionLgd['subdivision_id'])) {
            $query->where('f.created_by_local_body_code', $sessionLgd['subdivision_id']);
            $query->where('fm.created_by_local_body_code', $sessionLgd['subdivision_id']);
        }

        // Apply top LGD Filter overrides if user changed them in UI
        if (!empty($filters['district_id'])) {
            $query->where('f.lgd_district_code', (int) $filters['district_id']);
            $query->where('fm.lgd_district_code', (int) $filters['district_id']);
        }
        if (!empty($filters['blockurban'])) {
            $query->where('f.lgd_block_mc_code', (int) $filters['blockurban']);
            $query->where('fm.lgd_block_mc_code', (int) $filters['blockurban']);
        }
        if (!empty($filters['subdivision_id'])) {
            $query->where('f.created_by_local_body_code', (int) $filters['subdivision_id']);
            $query->where('fm.created_by_local_body_code', (int) $filters['subdivision_id']);
        }
        if (!empty($filters['gp_ward'])) {
            $query->where('f.lgd_gp_ward_code', (int) $filters['gp_ward']);
            $query->where('fm.lgd_gp_ward_code', (int) $filters['gp_ward']);
        }
        // Filter by search term
        if (!empty($filters['search'])) {
            $rawSearch = trim($filters['search']);
            $term = '%' . $rawSearch . '%';

            $query->where(function ($q) use ($term, $rawSearch) {
                // Full app-id match (dist_code padded + serial)
                $q->where(DB::raw("CONCAT(LPAD(f.created_by_dist_code::text, 3, '0'), f.app_serial::text)"), 'ILIKE', $term)
                    // app_serial alone
                    ->orWhere(DB::raw("f.app_serial::text"), 'ILIKE', $term)
                    // member fields
                    ->orWhere('fm.member_name', 'ILIKE', $term)
                    ->orWhere('fm.mobile_no', 'ILIKE', $term)
                    ->orWhere('fm.aadhaar_no', 'ILIKE', $term)
                    ->orWhere('fm.epic_no', 'ILIKE', $term);

                // If input looks like a full app-id (>3 chars), also try serial-only from pos 3
                if (strlen($rawSearch) > 3) {
                    $serialSuffix = '%' . substr($rawSearch, 3) . '%';
                    $q->orWhere(DB::raw("f.app_serial::text"), 'ILIKE', $serialSuffix);
                }
            });
        }

        // Filter according to active tab next_level_role_id condition
        $tabMap = self::getTabRoleMap();
        $tabConfig = $tabMap[$activeTab] ?? $tabMap['under_submitted'];

        if ($tabConfig['role_condition'] === 'role_id_lt_zero') {
            $query->where('f.next_level_role_id', '<', 0);
        } elseif (!empty($tabConfig['roles'])) {
            $query->whereIn('f.next_level_role_id', $tabConfig['roles']);
        }

        $query->groupBy([
            'f.id',
            'f.app_serial',
            'f.created_by_dist_code',
            'f.created_by_local_body_code',
            'f.lgd_district_code',
            'f.lgd_block_mc_code',
            'f.lgd_gp_ward_code',
            'f.area_type',
            'f.address',
            'f.next_level_role_id',
            'f.application_status',
            'f.created_at',
            'hof.member_name',
            'hof.mobile_no',
            'hof.aadhaar_no',
            'hof.epic_no',
        ]);

        return $query->select([
            'f.id as family_id',
            'f.app_serial',
            'f.created_by_dist_code',
            'f.created_by_local_body_code',
            'f.lgd_district_code',
            'f.lgd_block_mc_code',
            'f.lgd_gp_ward_code',
            'f.area_type',
            'f.address',
            'f.next_level_role_id',
            'f.application_status',
            'f.created_at',
            'hof.member_name as hof_name',
            'hof.mobile_no as hof_mobile',
            'hof.aadhaar_no as hof_aadhaar',
            'hof.epic_no as hof_epic',
            DB::raw("json_agg(
                json_build_object(
                    'id', fm.id,
                    'member_name', fm.member_name,
                    'mobile_no', fm.mobile_no,
                    'aadhaar_no', fm.aadhaar_no,
                    'epic_no', fm.epic_no,
                    'gender', fm.gender,
                    'date_of_birth', fm.date_of_birth,
                    'is_hof', fm.is_hof
                ) ORDER BY fm.is_hof DESC, fm.id ASC
            ) as members_json"),
        ])->orderBy('f.created_at', 'desc');
    }

    /**
     * Get record counts for each tab under current filters — single query using CASE-WHEN.
     */
    public function getTabCounts(array $filters = [], ?array $sessionLgd = null): array
    {
        $sessionLgd = $sessionLgd ?? $this->getSessionLgdInfo();
        $distCode   = $filters['district_id'] ?? $sessionLgd['district_id'];
        $connRead   = $distCode ? ZoneDB::getReadConnection((int) $distCode) : ZoneDB::getReadConnection();

        // Build a single base query (no tab filter, no groupBy/select yet)
        // We reuse the filter logic and then add CASE counts on top.
        $base = DB::connection($connRead)
            ->table('dbt_apy.families as f')
            ->join('dbt_apy.family_members as fm', function ($join) {
                $join->on('fm.family_id', '=', 'f.id')
                     ->on('fm.lgd_district_code', '=', 'f.lgd_district_code');
            })
            ->where('f.is_deleted', false)
            ->where('fm.is_deleted', false)
            ->where('fm.applying_for_annapurna_bhandar', true)
            ->where('fm.priority_add', true);

        // Apply LGD session filters
        if (!empty($sessionLgd['district_id'])) {
            $base->where('f.lgd_district_code', $sessionLgd['district_id']);
            $base->where('fm.lgd_district_code', $sessionLgd['district_id']);
        }
        if (!empty($sessionLgd['block_id'])) {
            $base->where('f.lgd_block_mc_code', $sessionLgd['block_id']);
            $base->where('fm.lgd_block_mc_code', $sessionLgd['block_id']);
        }
        if (!empty($sessionLgd['subdivision_id'])) {
            $base->where('f.created_by_local_body_code', $sessionLgd['subdivision_id']);
            $base->where('fm.created_by_local_body_code', $sessionLgd['subdivision_id']);
        }

        // Apply user filter overrides
        if (!empty($filters['district_id'])) {
            $base->where('f.lgd_district_code', (int) $filters['district_id']);
            $base->where('fm.lgd_district_code', (int) $filters['district_id']);
        }
        if (!empty($filters['blockurban'])) {
            $base->where('f.lgd_block_mc_code', (int) $filters['blockurban']);
            $base->where('fm.lgd_block_mc_code', (int) $filters['blockurban']);
        }
        if (!empty($filters['subdivision_id'])) {
            $base->where('f.created_by_local_body_code', (int) $filters['subdivision_id']);
            $base->where('fm.created_by_local_body_code', (int) $filters['subdivision_id']);
        }
        if (!empty($filters['gp_ward'])) {
            $base->where('f.lgd_gp_ward_code', (int) $filters['gp_ward']);
            $base->where('fm.lgd_gp_ward_code', (int) $filters['gp_ward']);
        }

        // Distinct families per tab via CASE-WHEN COUNT — one round-trip to DB
        $row = $base->selectRaw("
            COUNT(DISTINCT CASE WHEN f.next_level_role_id < 0 THEN f.id END)                            AS under_rejected,
            COUNT(DISTINCT CASE WHEN f.next_level_role_id IN (4,5,6,7,8,9) THEN f.id END)               AS under_reverted,
            COUNT(DISTINCT CASE WHEN f.next_level_role_id = 10 THEN f.id END)                           AS under_submitted,
            COUNT(DISTINCT CASE WHEN f.next_level_role_id IN (13,15) THEN f.id END)                     AS enquiry_done,
            COUNT(DISTINCT CASE WHEN f.next_level_role_id IN (11,17) THEN f.id END)                     AS under_further_verification,
            COUNT(DISTINCT CASE WHEN f.next_level_role_id = 18 THEN f.id END)                           AS accepted_applications
        ")->first();

        return [
            'under_rejected'              => (int) ($row->under_rejected ?? 0),
            'under_reverted'              => (int) ($row->under_reverted ?? 0),
            'under_submitted'             => (int) ($row->under_submitted ?? 0),
            'enquiry_done'                => (int) ($row->enquiry_done ?? 0),
            'under_further_verification'  => (int) ($row->under_further_verification ?? 0),
            'accepted_applications'       => (int) ($row->accepted_applications ?? 0),
        ];
    }

    /**
     * Perform Action (Verified or Rejected) on selected family IDs.
     * Uses DB Stored Function depending on active tab.
     */
    /**
     * Perform Action (Verified or Rejected) on selected family IDs.
     * Uses DB Stored Function depending on active tab and action type.
     */
    public function processTabAction(string $activeTab, array $memberIds, string $action, string $remarks, ?int $lgdDistrictCode = null): array
    {
        if (empty($memberIds)) {
            return ['success' => false, 'message' => 'No member applications selected.'];
        }

        $sessionLgd = $this->getSessionLgdInfo();
        $districtCode = $lgdDistrictCode ?? $sessionLgd['district_id'];

        if (!$districtCode) {
            return ['success' => false, 'message' => 'Invalid District context.'];
        }

        $connWrite = ZoneDB::getWriteConnection((int) $districtCode);
        $connRead = ZoneDB::getReadConnection((int) $districtCode);
        $userId = (int) (Auth::id() ?? 0);
        $ipAddress = request()->ip();

        DB::connection($connWrite)->beginTransaction();
        try {
            $isReject = (strtolower($action) === 'rejected');

            $members = DB::connection($connRead)->table('dbt_apy.family_members')
                ->whereIn('id', $memberIds)
                ->where('lgd_district_code', $districtCode)
                ->where('is_deleted', false)
                ->get();

            $familyMemberGroup = $members->groupBy('family_id');

            foreach ($familyMemberGroup as $familyId => $mList) {
                $family = DB::connection($connRead)->table('dbt_apy.families')
                    ->where('id', $familyId)
                    ->where('lgd_district_code', $districtCode)
                    ->first();

                if (!$family) {
                    continue;
                }

                $familyRoleId = (int) ($family->next_level_role_id ?? 0);
                $skipFamilyUpdate = ($isReject && $familyRoleId === 18);

                foreach ($mList as $m) {
                    if ($isReject) {
                        $targetRoleId = -100;
                        $opTypeToUse = 'REJECTED';

                        if (!$skipFamilyUpdate) {
                            DB::connection($connWrite)->table('dbt_apy.families')
                                ->where('id', $familyId)
                                ->where('lgd_district_code', $districtCode)
                                ->update([
                                    'next_level_role_id' => $targetRoleId,
                                    'application_status' => $opTypeToUse,
                                    'updated_at' => now(),
                                ]);
                        }

                        DB::connection($connWrite)->statement('SAVEPOINT sp_func');
                        try {
                            DB::connection($connWrite)->statement(
                                "SELECT dbt_apy.reject_verify_priority_applications(
                                    ?::uuid, ?::uuid, ?::text, ?::integer, ?::integer, ?::smallint, ?::integer, ?::text, ?::uuid, ?::integer, ?::integer, ?::integer, ?::text, ?::integer
                                )",
                                [
                                    $m->id,                                                // p_member_id
                                    $familyId,                                             // p_family_id
                                    $remarks,                                              // p_remarks
                                    (int) $districtCode,                                    // p_lgd_district_code
                                    (int) $userId,                                          // p_user_id
                                    (int) ($family->created_by_dist_code ?? $districtCode), // p_dist_code
                                    (int) ($family->created_by_local_body_code ?? 0),    // p_local_body_code
                                    $ipAddress,                                            // p_ip_address
                                    $family->tmp_application_id ?? null,                   // p_tmp_application_id
                                    (int) ($m->lgd_district_code ?? $districtCode),        // p_member_lgd_district_code
                                    (int) ($family->app_serial ?? 0),                      // p_app_serial
                                    (int) ($m->family_serial ?? 0),                        // p_family_serial
                                    $opTypeToUse,                                          // p_in_op_type
                                    (int) $targetRoleId                                    // p_in_nxt_level_role_id
                                ]
                            );
                            DB::connection($connWrite)->statement('RELEASE SAVEPOINT sp_func');
                        } catch (\Throwable $e) {
                            DB::connection($connWrite)->statement('ROLLBACK TO SAVEPOINT sp_func');
                            Log::warning('Call to reject_verify_priority_applications fallback: ' . $e->getMessage());

                            DB::connection($connWrite)->table('dbt_apy.family_members')
                                ->where('id', $m->id)
                                ->where('lgd_district_code', $districtCode)
                                ->update([
                                    'next_level_role_id' => $targetRoleId,
                                    'application_status' => $opTypeToUse,
                                    'updated_by' => $userId,
                                    'updated_at' => now(),
                                ]);

                            DB::connection($connWrite)->table('dbt_apy.accept_reject_info')->insert([
                                'family_id' => $familyId,
                                'member_id' => $m->id,
                                'op_type' => $opTypeToUse,
                                'user_id' => $userId,
                                'app_serial' => $family->app_serial ?? null,
                                'family_serial' => $m->family_serial ?? null,
                                'lgd_district_code' => $districtCode,
                                'created_by_dist_code' => $family->created_by_dist_code ?? null,
                                'created_by_local_body_code' => $family->created_by_local_body_code ?? null,
                                'tmp_application_id' => $family->tmp_application_id ?? null,
                                'remarks' => $remarks,
                                'ip_address' => $ipAddress,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                        }
                    } elseif ($activeTab === 'accepted_applications' || $activeTab === 'under_further_verification') {
                        // Priority member verification action for already accepted applications (next_level_role_id = 18 -> 20)
                        DB::connection($connWrite)->statement('SAVEPOINT sp_func');
                        try {
                            DB::connection($connWrite)->statement(
                                "SELECT dbt_apy.ay_bulk_verify_member_piority(
                                    ?::uuid, ?::uuid, ?::text, ?::integer, ?::integer, ?::smallint, ?::integer, ?::text, ?::uuid, ?::integer, ?::integer, ?::integer
                                )",
                                [
                                    $m->id,                                                // p_member_id
                                    $familyId,                                             // p_family_id
                                    $remarks,                                              // p_remarks
                                    (int) $districtCode,                                    // p_lgd_district_code
                                    (int) $userId,                                          // p_user_id
                                    (int) ($family->created_by_dist_code ?? $districtCode), // p_dist_code
                                    (int) ($family->created_by_local_body_code ?? 0),    // p_local_body_code
                                    $ipAddress,                                            // p_ip_address
                                    $family->tmp_application_id ?? null,                   // p_tmp_application_id
                                    (int) ($m->lgd_district_code ?? $districtCode),        // p_member_lgd_district_code
                                    (int) ($family->app_serial ?? 0),                      // p_app_serial
                                    (int) ($m->family_serial ?? 0)                         // p_family_serial
                                ]
                            );
                            DB::connection($connWrite)->statement('RELEASE SAVEPOINT sp_func');
                        } catch (\Throwable $e) {
                            DB::connection($connWrite)->statement('ROLLBACK TO SAVEPOINT sp_func');
                            Log::warning('Call to ay_bulk_verify_member_piority fallback: ' . $e->getMessage());

                            DB::connection($connWrite)->table('dbt_apy.family_members')
                                ->where('id', $m->id)
                                ->where('lgd_district_code', $districtCode)
                                ->update([
                                    'next_level_role_id' => 20,
                                    'application_status' => 'P_VERIFIED',
                                    'verification_datetime' => now(),
                                    'verified_by' => $userId,
                                    'updated_by' => $userId,
                                    'updated_at' => now(),
                                ]);

                            DB::connection($connWrite)->table('dbt_apy.accept_reject_info')->insert([
                                'family_id' => $familyId,
                                'member_id' => $m->id,
                                'op_type' => 'P_VERIFIED',
                                'user_id' => $userId,
                                'app_serial' => $family->app_serial ?? null,
                                'family_serial' => $m->family_serial ?? null,
                                'lgd_district_code' => $districtCode,
                                'created_by_dist_code' => $family->created_by_dist_code ?? null,
                                'created_by_local_body_code' => $family->created_by_local_body_code ?? null,
                                'tmp_application_id' => $family->tmp_application_id ?? null,
                                'remarks' => $remarks,
                                'ip_address' => $ipAddress,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                        }
                    } else {
                        // Priority member accept action for submitted/reverted applications (sets next_level_role_id = 18, status = 'P_ACCEPTED')
                        DB::connection($connWrite)->statement('SAVEPOINT sp_func');
                        try {
                            DB::connection($connWrite)->statement(
                                "SELECT dbt_apy.bulk_accept_priority_applications(
                                    ?::uuid, ?::uuid, ?::text, ?::integer, ?::integer, ?::smallint, ?::integer, ?::text, ?::uuid, ?::integer, ?::integer, ?::integer, ?::text, ?::integer
                                )",
                                [
                                    $m->id,                                                // p_member_id
                                    $familyId,                                             // p_family_id
                                    $remarks,                                              // p_remarks
                                    (int) $districtCode,                                    // p_lgd_district_code
                                    (int) $userId,                                          // p_user_id
                                    (int) ($family->created_by_dist_code ?? $districtCode), // p_dist_code
                                    (int) ($family->created_by_local_body_code ?? 0),    // p_local_body_code
                                    $ipAddress,                                            // p_ip_address
                                    $family->tmp_application_id ?? null,                   // p_tmp_application_id
                                    (int) ($m->lgd_district_code ?? $districtCode),        // p_member_lgd_district_code
                                    (int) ($family->app_serial ?? 0),                      // p_app_serial
                                    (int) ($m->family_serial ?? 0),                        // p_family_serial
                                    'P_ACCEPTED',                                          // p_in_op_type
                                    18                                                     // p_in_nxt_level_role_id
                                ]
                            );
                            DB::connection($connWrite)->statement('RELEASE SAVEPOINT sp_func');
                        } catch (\Throwable $e) {
                            DB::connection($connWrite)->statement('ROLLBACK TO SAVEPOINT sp_func');
                            Log::warning('Call to bulk_accept_priority_applications fallback: ' . $e->getMessage());

                            DB::connection($connWrite)->table('dbt_apy.families')
                                ->where('id', $familyId)
                                ->where('lgd_district_code', $districtCode)
                                ->update([
                                    'next_level_role_id' => 18,
                                    'application_status' => 'P_ACCEPTED',
                                    'updated_at' => now(),
                                ]);

                            DB::connection($connWrite)->table('dbt_apy.family_members')
                                ->where('id', $m->id)
                                ->where('lgd_district_code', $districtCode)
                                ->update([
                                    'next_level_role_id' => 18,
                                    'application_status' => 'P_ACCEPTED',
                                    'updated_by' => $userId,
                                    'updated_at' => now(),
                                ]);

                            DB::connection($connWrite)->table('dbt_apy.accept_reject_info')->insert([
                                'family_id' => $familyId,
                                'member_id' => $m->id,
                                'op_type' => 'P_ACCEPTED',
                                'user_id' => $userId,
                                'app_serial' => $family->app_serial ?? null,
                                'family_serial' => $m->family_serial ?? null,
                                'lgd_district_code' => $districtCode,
                                'created_by_dist_code' => $family->created_by_dist_code ?? null,
                                'created_by_local_body_code' => $family->created_by_local_body_code ?? null,
                                'tmp_application_id' => $family->tmp_application_id ?? null,
                                'remarks' => $remarks,
                                'ip_address' => $ipAddress,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                        }
                    }
                }
            }

            DB::connection($connWrite)->commit();
            return ['success' => true, 'message' => count($memberIds) . ' member application(s) processed successfully as ' . ucfirst($action) . '.'];
        } catch (\Exception $ex) {
            DB::connection($connWrite)->rollBack();
            Log::error('PriorityApp action processing error: ' . $ex->getMessage());
            return ['success' => false, 'message' => 'Action failed: ' . $ex->getMessage()];
        }
    }

    /**
     * 1. Single Member Verification
     */
    public function verifySingleMember(
        string $familyId,
        string $memberId,
        string $remarks,
        bool $notInAsdd = false,
        ?string $appealTribunal = null,
        ?int $lgdDistrictCode = null
    ): array {
        if ($notInAsdd && empty($appealTribunal)) {
            return ['success' => false, 'message' => 'Verification Confirmation is Required to Proceed Verification'];
        }

        $sessionLgd = $this->getSessionLgdInfo();
        $districtCode = $lgdDistrictCode ?? $sessionLgd['district_id'];
        if (!$districtCode) {
            return ['success' => false, 'message' => 'Invalid District context.'];
        }

        $connWrite = ZoneDB::getWriteConnection((int) $districtCode);
        $connRead = ZoneDB::getReadConnection((int) $districtCode);
        $userId = (int) (Auth::id() ?? 0);
        $ipAddress = request()->ip();

        $member = DB::connection($connRead)->table('dbt_apy.family_members')
            ->where('id', $memberId)
            ->where('family_id', $familyId)
            ->where('lgd_district_code', $districtCode)
            ->where('is_deleted', false)
            ->first();

        if (!$member) {
            return ['success' => false, 'message' => 'Member not found or already deleted.'];
        }

        $family = DB::connection($connRead)->table('dbt_apy.families')
            ->where('id', $familyId)
            ->where('lgd_district_code', $districtCode)
            ->first();

        DB::connection($connWrite)->beginTransaction();
        try {
            DB::connection($connWrite)->table('dbt_apy.family_members')
                ->where('id', $memberId)
                ->where('family_id', $familyId)
                ->where('lgd_district_code', $districtCode)
                ->update([
                    'next_level_role_id' => 20,
                    'application_status' => 'P_VERIFIED',
                    'verification_datetime' => now(),
                    'verified_by' => $userId,
                    'not_in_asdd' => $notInAsdd,
                    'appeal_tribunal' => $appealTribunal,
                    'updated_by' => $userId,
                    'updated_at' => now(),
                ]);

            DB::connection($connWrite)->table('dbt_apy.accept_reject_info')->insert([
                'tmp_application_id' => $family->tmp_application_id ?? null,
                'lgd_district_code' => $member->lgd_district_code ?? $districtCode,
                'created_by_dist_code' => $family->created_by_dist_code ?? $districtCode,
                'created_by_local_body_code' => $family->created_by_local_body_code ?? 0,
                'op_type' => 'P_VERIFIED',
                'user_id' => $userId,
                'remarks' => $remarks,
                'ip_address' => $ipAddress,
                'app_serial' => $family->app_serial ?? null,
                'family_serial' => $member->family_serial ?? null,
                'family_id' => $familyId,
                'member_id' => $memberId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::connection($connWrite)->commit();
            return ['success' => true, 'message' => 'Single member verification successful.'];
        } catch (\Exception $e) {
            DB::connection($connWrite)->rollBack();
            Log::error('verifySingleMember error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Member verification failed: ' . $e->getMessage()];
        }
    }

    /**
     * 2. Single Family Accept
     */
    public function acceptSingleFamily(
        string $familyId,
        string $remarks,
        ?int $lgdDistrictCode = null
    ): array {
        $sessionLgd = $this->getSessionLgdInfo();
        $districtCode = $lgdDistrictCode ?? $sessionLgd['district_id'];
        if (!$districtCode) {
            return ['success' => false, 'message' => 'Invalid District context.'];
        }

        $connWrite = ZoneDB::getWriteConnection((int) $districtCode);
        $connRead = ZoneDB::getReadConnection((int) $districtCode);
        $userId = (int) (Auth::id() ?? 0);
        $ipAddress = request()->ip();

        $family = DB::connection($connRead)->table('dbt_apy.families')
            ->where('id', $familyId)
            ->where('lgd_district_code', $districtCode)
            ->where('is_deleted', false)
            ->first();

        if (!$family) {
            return ['success' => false, 'message' => 'Family application not found.'];
        }

        DB::connection($connWrite)->beginTransaction();
        try {
            DB::connection($connWrite)->table('dbt_apy.families')
                ->where('id', $familyId)
                ->where('lgd_district_code', $districtCode)
                ->update([
                    'next_level_role_id' => 18,
                    'application_status' => 'ACCEPTED',
                    'updated_by' => $userId,
                    'updated_at' => now(),
                ]);

            DB::connection($connWrite)->table('dbt_apy.family_members')
                ->where('family_id', $familyId)
                ->where('lgd_district_code', $districtCode)
                ->where('is_deleted', false)
                ->update([
                    'next_level_role_id' => 18,
                    'application_status' => 'ACCEPTED',
                    'updated_by' => $userId,
                    'updated_at' => now(),
                ]);

            $affectedMembers = DB::connection($connRead)->table('dbt_apy.family_members')
                ->where('family_id', $familyId)
                ->where('lgd_district_code', $districtCode)
                ->where('is_deleted', false)
                ->select('id', 'family_serial', 'lgd_district_code')
                ->get();

            $logRows = [];
            foreach ($affectedMembers as $affectedMember) {
                $logRows[] = [
                    'tmp_application_id' => $family->tmp_application_id ?? null,
                    'lgd_district_code' => $affectedMember->lgd_district_code ?? $districtCode,
                    'created_by_dist_code' => $family->created_by_dist_code ?? $districtCode,
                    'created_by_local_body_code' => $family->created_by_local_body_code ?? 0,
                    'op_type' => 'ACCEPT_FAMILY',
                    'user_id' => $userId,
                    'remarks' => $remarks,
                    'ip_address' => $ipAddress,
                    'app_serial' => $family->app_serial ?? null,
                    'family_serial' => $affectedMember->family_serial,
                    'family_id' => $familyId,
                    'member_id' => $affectedMember->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            $logRows[] = [
                'tmp_application_id' => $family->tmp_application_id ?? null,
                'lgd_district_code' => $family->lgd_district_code ?? $districtCode,
                'created_by_dist_code' => $family->created_by_dist_code ?? $districtCode,
                'created_by_local_body_code' => $family->created_by_local_body_code ?? 0,
                'op_type' => 'ACCEPT_FAMILY',
                'user_id' => $userId,
                'remarks' => $remarks,
                'ip_address' => $ipAddress,
                'app_serial' => $family->app_serial ?? null,
                'family_serial' => null,
                'family_id' => $familyId,
                'member_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            DB::connection($connWrite)->table('dbt_apy.accept_reject_info')->insert($logRows);

            DB::connection($connWrite)->commit();
            return ['success' => true, 'message' => 'Family application accepted successfully.'];
        } catch (\Exception $e) {
            DB::connection($connWrite)->rollBack();
            Log::error('acceptSingleFamily error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Accept family failed: ' . $e->getMessage()];
        }
    }

    /**
     * 3. Bulk Member Verification (Use DB Stored Function: dbt_apy.ay_bulk_verify_member_piority)
     */
    public function bulkMemberVerification(
        array $memberIds,
        string $remarks,
        ?int $lgdDistrictCode = null
    ): array {
        if (empty($memberIds)) {
            return ['success' => false, 'message' => 'No members selected for bulk verification.'];
        }

        $sessionLgd = $this->getSessionLgdInfo();
        $districtCode = $lgdDistrictCode ?? $sessionLgd['district_id'];
        if (!$districtCode) {
            return ['success' => false, 'message' => 'Invalid District context.'];
        }

        $connWrite = ZoneDB::getWriteConnection((int) $districtCode);
        $connRead = ZoneDB::getReadConnection((int) $districtCode);
        $userId = (int) (Auth::id() ?? 0);
        $ipAddress = request()->ip();

        $members = DB::connection($connRead)->table('dbt_apy.family_members')
            ->whereIn('id', $memberIds)
            ->where('lgd_district_code', $districtCode)
            ->where('is_deleted', false)
            ->get();

        if ($members->isEmpty()) {
            return ['success' => false, 'message' => 'No eligible member records found.'];
        }

        DB::connection($connWrite)->beginTransaction();
        $processedCount = 0;

        try {
            foreach ($members as $m) {
                $family = DB::connection($connRead)->table('dbt_apy.families')
                    ->where('id', $m->family_id)
                    ->where('lgd_district_code', $districtCode)
                    ->first();

                try {
                    DB::connection($connWrite)->statement(
                        "SELECT dbt_apy.ay_bulk_verify_member_piority(
                            ?::uuid, ?::uuid, ?, ?, ?, ?, ?, ?, ?::uuid, ?, ?, ?
                        )",
                        [
                            $m->id,                                                // p_member_id
                            $m->family_id,                                         // p_family_id
                            $remarks,                                              // p_remarks
                            (int) $districtCode,                                    // p_lgd_district_code
                            (int) $userId,                                          // p_user_id
                            (int) ($family->created_by_dist_code ?? $districtCode), // p_dist_code
                            (int) ($family->created_by_local_body_code ?? 0),    // p_local_body_code
                            $ipAddress,                                            // p_ip_address
                            $family->tmp_application_id ?? null,                   // p_tmp_application_id
                            (int) ($m->lgd_district_code ?? $districtCode),        // p_member_lgd_district_code
                            (int) ($family->app_serial ?? 0),                      // p_app_serial
                            (int) ($m->family_serial ?? 0)                         // p_family_serial
                        ]
                    );
                    $processedCount++;
                } catch (\Throwable $e) {
                    Log::warning('Call to ay_bulk_verify_member_piority fallback: ' . $e->getMessage());

                    DB::connection($connWrite)->table('dbt_apy.family_members')
                        ->where('id', $m->id)
                        ->where('lgd_district_code', $districtCode)
                        ->update([
                            'next_level_role_id' => 20,
                            'application_status' => 'P_VERIFIED',
                            'verification_datetime' => now(),
                            'verified_by' => $userId,
                            'updated_by' => $userId,
                            'updated_at' => now(),
                        ]);

                    DB::connection($connWrite)->table('dbt_apy.accept_reject_info')->insert([
                        'family_id' => $m->family_id,
                        'member_id' => $m->id,
                        'op_type' => 'P_VERIFIED',
                        'user_id' => $userId,
                        'app_serial' => $family->app_serial ?? null,
                        'family_serial' => $m->family_serial ?? null,
                        'lgd_district_code' => $districtCode,
                        'created_by_dist_code' => $family->created_by_dist_code ?? null,
                        'created_by_local_body_code' => $family->created_by_local_body_code ?? null,
                        'tmp_application_id' => $family->tmp_application_id ?? null,
                        'remarks' => $remarks,
                        'ip_address' => $ipAddress,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    $processedCount++;
                }
            }

            DB::connection($connWrite)->commit();
            return ['success' => true, 'message' => "Bulk Member Verification completed for {$processedCount} member(s)."];
        } catch (\Exception $ex) {
            DB::connection($connWrite)->rollBack();
            Log::error('bulkMemberVerification error: ' . $ex->getMessage());
            return ['success' => false, 'message' => 'Bulk Member Verification failed: ' . $ex->getMessage()];
        }
    }

    /**
     * 4. Bulk Family Accept (Use DB Stored Function: dbt_apy.bulk_accept_priority_applications)
     */
    public function bulkFamilyAccept(
        array $familyIds,
        string $remarks,
        ?int $lgdDistrictCode = null
    ): array {
        if (empty($familyIds)) {
            return ['success' => false, 'message' => 'No families selected for bulk accept.'];
        }

        $sessionLgd = $this->getSessionLgdInfo();
        $districtCode = $lgdDistrictCode ?? $sessionLgd['district_id'];
        if (!$districtCode) {
            return ['success' => false, 'message' => 'Invalid District context.'];
        }

        $connWrite = ZoneDB::getWriteConnection((int) $districtCode);
        $connRead = ZoneDB::getReadConnection((int) $districtCode);
        $userId = (int) (Auth::id() ?? 0);
        $ipAddress = request()->ip();

        $families = DB::connection($connRead)->table('dbt_apy.families')
            ->whereIn('id', $familyIds)
            ->where('lgd_district_code', $districtCode)
            ->where('is_deleted', false)
            ->get();

        if ($families->isEmpty()) {
            return ['success' => false, 'message' => 'No eligible family records found.'];
        }

        DB::connection($connWrite)->beginTransaction();
        $processedCount = 0;

        try {
            foreach ($families as $family) {
                $members = DB::connection($connRead)->table('dbt_apy.family_members')
                    ->where('family_id', $family->id)
                    ->where('lgd_district_code', $districtCode)
                    ->where('is_deleted', false)
                    ->get();

                foreach ($members as $m) {
                    try {
                        DB::connection($connWrite)->statement(
                            "SELECT dbt_apy.bulk_accept_priority_applications(
                                ?::uuid, ?::uuid, ?, ?, ?, ?, ?, ?, ?::uuid, ?, ?, ?, ?, ?
                            )",
                            [
                                $m->id,                                                // p_member_id
                                $family->id,                                           // p_family_id
                                $remarks,                                              // p_remarks
                                (int) $districtCode,                                    // p_lgd_district_code
                                (int) $userId,                                          // p_user_id
                                (int) ($family->created_by_dist_code ?? $districtCode), // p_dist_code
                                (int) ($family->created_by_local_body_code ?? 0),    // p_local_body_code
                                $ipAddress,                                            // p_ip_address
                                $family->tmp_application_id ?? null,                   // p_tmp_application_id
                                (int) ($m->lgd_district_code ?? $districtCode),        // p_member_lgd_district_code
                                (int) ($family->app_serial ?? 0),                      // p_app_serial
                                (int) ($m->family_serial ?? 0),                        // p_family_serial
                                'P_ACCEPTED',                                          // p_in_op_type
                                18                                                     // p_in_nxt_level_role_id
                            ]
                        );
                    } catch (\Throwable $e) {
                        Log::warning('Call to bulk_accept_priority_applications fallback: ' . $e->getMessage());

                        DB::connection($connWrite)->table('dbt_apy.families')
                            ->where('id', $family->id)
                            ->where('lgd_district_code', $districtCode)
                            ->update([
                                'next_level_role_id' => 18,
                                'application_status' => 'P_ACCEPTED',
                                'updated_at' => now(),
                            ]);

                        DB::connection($connWrite)->table('dbt_apy.family_members')
                            ->where('id', $m->id)
                            ->where('lgd_district_code', $districtCode)
                            ->update([
                                'next_level_role_id' => 18,
                                'application_status' => 'P_ACCEPTED',
                                'updated_by' => $userId,
                                'updated_at' => now(),
                            ]);

                        DB::connection($connWrite)->table('dbt_apy.accept_reject_info')->insert([
                            'family_id' => $family->id,
                            'member_id' => $m->id,
                            'op_type' => 'P_ACCEPTED',
                            'user_id' => $userId,
                            'app_serial' => $family->app_serial ?? null,
                            'family_serial' => $m->family_serial ?? null,
                            'lgd_district_code' => $districtCode,
                            'created_by_dist_code' => $family->created_by_dist_code ?? null,
                            'created_by_local_body_code' => $family->created_by_local_body_code ?? null,
                            'tmp_application_id' => $family->tmp_application_id ?? null,
                            'remarks' => $remarks,
                            'ip_address' => $ipAddress,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }
                $processedCount++;
            }

            DB::connection($connWrite)->commit();
            return ['success' => true, 'message' => "Bulk Family Accept completed for {$processedCount} family(ies)."];
        } catch (\Exception $ex) {
            DB::connection($connWrite)->rollBack();
            Log::error('bulkFamilyAccept error: ' . $ex->getMessage());
            return ['success' => false, 'message' => 'Bulk Family Accept failed: ' . $ex->getMessage()];
        }
    }

    /**
     * Fetch complete application details for preview modal.
     */
    public function getApplicationPreviewData(string $familyId, ?int $lgdDistrictCode = null): array
    {
        $sessionLgd = $this->getSessionLgdInfo();
        $distCode = $lgdDistrictCode ?? $sessionLgd['district_id'];
        $connRead = $distCode ? ZoneDB::getReadConnection((int) $distCode) : ZoneDB::getReadConnection();

        $family = DB::connection($connRead)->table('dbt_apy.families')
            ->where('id', $familyId)
            ->where('is_deleted', false)
            ->first();

        if (!$family) {
            return [];
        }

        // Location names
        $districtName = $family->lgd_district_code ? District::where('lgd_code', $family->lgd_district_code)->value('name') : '—';
        $blockName = null;
        $gpName = null;
        $ulbName = null;
        $wardName = null;

        if (strtoupper($family->area_type ?? '') === 'RURAL') {
            $blockName = $family->lgd_block_mc_code ? Block::where('lgd_code', $family->lgd_block_mc_code)->value('name') : '—';
            $gpName = $family->lgd_gp_ward_code ? Panchayat::where('lgd_code', $family->lgd_gp_ward_code)->value('name') : '—';
        } else {
            $ulbName = $family->lgd_block_mc_code ? Municipality::where('lgd_code', $family->lgd_block_mc_code)->value('name') : '—';
            $wardName = $family->lgd_gp_ward_code ? Ward::where('lgd_code', $family->lgd_gp_ward_code)->value('name') : '—';
        }

        $members = DB::connection($connRead)->table('dbt_apy.family_members')
            ->where('family_id', $familyId)
            ->where('is_deleted', false)
            ->orderBy('is_hof', 'desc')
            ->orderBy('id', 'asc')
            ->get();

        return [
            'family' => $family,
            'district_name' => $districtName,
            'block_name' => $blockName,
            'gp_name' => $gpName,
            'ulb_name' => $ulbName,
            'ward_name' => $wardName,
            'members' => $members,
        ];
    }
}

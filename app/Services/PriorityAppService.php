<?php

namespace App\Services;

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

        // Map filter/session LGD fields for families (f) and family_members (fm)
        $fLgdFields = [
            'lgd_district_code'          => $filters['district_id'] ?? $sessionLgd['district_id'] ?? null,
            'lgd_block_mc_code'          => $filters['blockurban'] ?? $sessionLgd['block_id'] ?? null,
            'created_by_local_body_code' => $filters['subdivision_id'] ?? $sessionLgd['subdivision_id'] ?? null,
            'lgd_gp_ward_code'           => $filters['gp_ward'] ?? null,
        ];

        $fmLgdFields = [
            'lgd_district_code' => $filters['district_id'] ?? $sessionLgd['district_id'] ?? null,
            'lgd_block_mc_code' => $filters['blockurban'] ?? $sessionLgd['block_id'] ?? null,
            'lgd_gp_ward_code'  => $filters['gp_ward'] ?? null,
        ];

        $query = DB::connection($connRead)
            ->table('dbt_apy.families as f')
            ->where('f.is_deleted', false)
            ->whereExists(function ($q) use ($fmLgdFields) {
                $q->select(DB::raw(1))
                    ->from('dbt_apy.family_members as fm')
                    ->whereColumn('fm.family_id', 'f.id')
                    ->whereColumn('fm.lgd_district_code', 'f.lgd_district_code')
                    ->where('fm.is_deleted', false)
                    ->where('fm.applying_for_annapurna_bhandar', true)
                    ->where('fm.priority_add', true);

                foreach ($fmLgdFields as $column => $val) {
                    if (!empty($val)) {
                        $q->where("fm.{$column}", (int) $val);
                    }
                }
            });

        foreach ($fLgdFields as $column => $val) {
            if (!empty($val)) {
                $query->where("f.{$column}", (int) $val);
            }
        }

        // Search filter
        if (!empty($filters['search'])) {
            $rawSearch = trim($filters['search']);
            $term = '%' . $rawSearch . '%';

            $query->where(function ($q) use ($term, $rawSearch, $fmLgdFields) {
                $q->where(DB::raw("CONCAT(LPAD(f.created_by_dist_code::text, 3, '0'), f.app_serial::text)"), 'ILIKE', $term)
                    ->orWhere(DB::raw("f.app_serial::text"), 'ILIKE', $term);

                if (strlen($rawSearch) > 3) {
                    $serialSuffix = '%' . substr($rawSearch, 3) . '%';
                    $q->orWhere(DB::raw("f.app_serial::text"), 'ILIKE', $serialSuffix);
                }

                $q->orWhereExists(function ($mq) use ($term, $fmLgdFields) {
                    $mq->select(DB::raw(1))
                        ->from('dbt_apy.family_members as sm')
                        ->whereColumn('sm.family_id', 'f.id')
                        ->whereColumn('sm.lgd_district_code', 'f.lgd_district_code')
                        ->where('sm.is_deleted', false)
                        ->where('sm.applying_for_annapurna_bhandar', true)
                        ->where('sm.priority_add', true);

                    foreach ($fmLgdFields as $column => $val) {
                        if (!empty($val)) {
                            $mq->where("sm.{$column}", (int) $val);
                        }
                    }

                    $mq->where(function ($sq) use ($term) {
                        $sq->where('sm.member_name', 'ILIKE', $term)
                            ->orWhere('sm.mobile_no', 'ILIKE', $term)
                            ->orWhere('sm.aadhaar_no', 'ILIKE', $term)
                            ->orWhere('sm.epic_no', 'ILIKE', $term);
                    });
                });
            });
        }

        // Apply tab role filter
        $tabMap = self::getTabRoleMap();
        $tabConfig = $tabMap[$activeTab] ?? $tabMap['under_submitted'];

        if (($tabConfig['role_condition'] ?? '') === 'role_id_lt_zero') {
            $query->where('f.next_level_role_id', '<', 0);
        } elseif (!empty($tabConfig['roles'])) {
            if (count($tabConfig['roles']) === 1) {
                $query->where('f.next_level_role_id', $tabConfig['roles'][0]);
            } else {
                $query->where(function ($q) use ($tabConfig) {
                    foreach ($tabConfig['roles'] as $role) {
                        $q->orWhere('f.next_level_role_id', $role);
                    }
                });
            }
        }

        // LEFT JOIN LATERAL for HOF details (single index lookup per row)
        $query->leftJoin(DB::raw("LATERAL (
            SELECT
                fm.member_name AS hof_name,
                fm.mobile_no AS hof_mobile,
                fm.aadhaar_no AS hof_aadhaar,
                fm.epic_no AS hof_epic
            FROM dbt_apy.family_members fm
            WHERE fm.family_id = f.id
              AND fm.lgd_district_code = f.lgd_district_code
              AND fm.is_hof = true
              AND fm.is_deleted = false
            ORDER BY fm.id
            LIMIT 1
        ) hof"), DB::raw('true'), '=', DB::raw('true'));

        // LEFT JOIN LATERAL for applying members JSON
        $query->leftJoin(DB::raw("LATERAL (
            SELECT
                json_agg(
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
                ) AS members_json
            FROM dbt_apy.family_members fm
            WHERE fm.family_id = f.id
              AND fm.lgd_district_code = f.lgd_district_code
              AND fm.is_deleted = false
              AND fm.applying_for_annapurna_bhandar = true
              AND fm.priority_add = true
        ) members"), DB::raw('true'), '=', DB::raw('true'));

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
            'hof.hof_name',
            'hof.hof_mobile',
            'hof.hof_aadhaar',
            'hof.hof_epic',
            'members.members_json',
        ])->orderBy('f.created_at', 'desc');
    }

    public function getApplicationsPaginated(string $activeTab, array $filters = [], ?array $sessionLgd = null, int $perPage = 10, string $pageName = 'page')
    {
        $sessionLgd = $sessionLgd ?? $this->getSessionLgdInfo();
        $distCode   = $filters['district_id'] ?? $sessionLgd['district_id'];
        $connRead   = $distCode ? ZoneDB::getReadConnection((int) $distCode) : ZoneDB::getReadConnection();

        $query = $this->getApplicationsQuery($activeTab, $filters, $sessionLgd);
        $page  = \Illuminate\Pagination\Paginator::resolveCurrentPage($pageName);

        // Fetch pagination aggregate count directly from family_members table with zero JOINs
        if (empty($filters['search'])) {
            $fmLgdFields = [
                'lgd_district_code'          => $filters['district_id'] ?? $sessionLgd['district_id'] ?? null,
                'lgd_block_mc_code'          => $filters['blockurban'] ?? $sessionLgd['block_id'] ?? null,
                'created_by_local_body_code' => $filters['subdivision_id'] ?? $sessionLgd['subdivision_id'] ?? null,
                'lgd_gp_ward_code'           => $filters['gp_ward'] ?? null,
            ];

            $tabMap    = self::getTabRoleMap();
            $tabConfig = $tabMap[$activeTab] ?? $tabMap['under_submitted'];

            $countQ = DB::connection($connRead)
                ->table('dbt_apy.family_members as fm')
                ->where('fm.is_deleted', false)
                ->where('fm.applying_for_annapurna_bhandar', true)
                ->where('fm.priority_add', true);

            foreach ($fmLgdFields as $column => $val) {
                if (!empty($val)) {
                    $countQ->where("fm.{$column}", (int) $val);
                }
            }

            if (($tabConfig['role_condition'] ?? '') === 'role_id_lt_zero') {
                $countQ->where('fm.next_level_role_id', '<', 0);
            } elseif (!empty($tabConfig['roles'])) {
                if (count($tabConfig['roles']) === 1) {
                    $countQ->where('fm.next_level_role_id', $tabConfig['roles'][0]);
                } else {
                    $countQ->where(function ($q) use ($tabConfig) {
                        foreach ($tabConfig['roles'] as $role) {
                            $q->orWhere('fm.next_level_role_id', $role);
                        }
                    });
                }
            }
            $total = (int) $countQ->count(DB::raw('1'));
        } else {
            $countQuery = (clone $query);
            $countQuery->joins = [];
            $countQuery->columns = null;
            $total = (int) $countQuery->count(DB::raw(1));
        }

        $items = $query->forPage($page, $perPage)->get();

        return new \Illuminate\Pagination\LengthAwarePaginator(
            $items,
            $total,
            $perPage,
            $page,
            [
                'path'     => \Illuminate\Pagination\Paginator::resolveCurrentPath(),
                'pageName' => $pageName,
            ]
        );
    }
    public function getTabCounts(array $filters = [], ?array $sessionLgd = null): array
    {
        $sessionLgd = $sessionLgd ?? $this->getSessionLgdInfo();
        $distCode   = $filters['district_id'] ?? $sessionLgd['district_id'];
        $connRead   = $distCode ? ZoneDB::getReadConnection((int) $distCode) : ZoneDB::getReadConnection();

        $fmLgdFields = [
            'lgd_district_code'          => $filters['district_id'] ?? $sessionLgd['district_id'] ?? null,
            'lgd_block_mc_code'          => $filters['blockurban'] ?? $sessionLgd['block_id'] ?? null,
            'created_by_local_body_code' => $filters['subdivision_id'] ?? $sessionLgd['subdivision_id'] ?? null,
            'lgd_gp_ward_code'           => $filters['gp_ward'] ?? null,
        ];

        $query = DB::connection($connRead)
            ->table('dbt_apy.family_members as fm')
            ->where('fm.is_deleted', false)
            ->where('fm.applying_for_annapurna_bhandar', true)
            ->where('fm.priority_add', true);

        foreach ($fmLgdFields as $column => $val) {
            if (!empty($val)) {
                $query->where("fm.{$column}", (int) $val);
            }
        }

        $row = $query->selectRaw("
            COUNT(CASE WHEN fm.next_level_role_id < 0 THEN 1 END) AS under_rejected,
            COUNT(CASE WHEN fm.next_level_role_id = 4 OR fm.next_level_role_id = 5 OR fm.next_level_role_id = 6 OR fm.next_level_role_id = 7 OR fm.next_level_role_id = 8 OR fm.next_level_role_id = 9 THEN 1 END) AS under_reverted,
            COUNT(CASE WHEN fm.next_level_role_id = 10 THEN 1 END) AS under_submitted,
            COUNT(CASE WHEN fm.next_level_role_id = 13 OR fm.next_level_role_id = 15 THEN 1 END) AS enquiry_done,
            COUNT(CASE WHEN fm.next_level_role_id = 11 OR fm.next_level_role_id = 17 THEN 1 END) AS under_further_verification,
            COUNT(CASE WHEN fm.next_level_role_id = 18 THEN 1 END) AS accepted_applications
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
     * Perform Action (Verified or Rejected) on selected member IDs.
     *
     * Verify flow:
     *   1. Update families table → next_level_role_id = 18, P_ACCEPTED
     *   2. Update ALL family_members of that family → next_level_role_id = 18, P_ACCEPTED
     *   3. Update SELECTED members → next_level_role_id = 20, P_VERIFIED
     *   4. Bulk insert into accept_reject_info
     */
    public function processTabAction(string $activeTab, array $memberIds, string $action, string $remarks, ?int $lgdDistrictCode = null): array
    {
        if (empty($memberIds)) {
            return ['success' => false, 'message' => 'No member applications selected.'];
        }

        $sessionLgd   = $this->getSessionLgdInfo();
        $districtCode = $lgdDistrictCode ?? $sessionLgd['district_id'];

        if (!$districtCode) {
            return ['success' => false, 'message' => 'Invalid District context.'];
        }

        $connWrite = ZoneDB::getWriteConnection((int) $districtCode);
        $connRead  = ZoneDB::getReadConnection((int) $districtCode);
        $userId    = (int) (Auth::id() ?? 0);
        $ipAddress = request()->ip();
        $now       = now()->toDateTimeString();

        $isReject = (strtolower($action) === 'rejected');

        DB::connection($connWrite)->beginTransaction();
        try {
            // Load selected members
            $members = DB::connection($connRead)
                ->table('dbt_apy.family_members')
                ->whereIn('id', $memberIds)
                ->where('lgd_district_code', $districtCode)
                ->where('is_deleted', false)
                ->get();

            if ($isReject) {
                // ─── REJECT FLOW ────────────────────────────────────────────
                foreach ($members as $m) {
                    $family = DB::connection($connRead)->table('dbt_apy.families')
                        ->where('id', $m->family_id)
                        ->where('lgd_district_code', $districtCode)
                        ->select([
                            'id',
                            'lgd_district_code',
                            'app_serial',
                            'created_by_dist_code',
                            'created_by_local_body_code',
                            'tmp_application_id',
                        ])
                        ->first();

                    if (!$family) {
                        continue;
                    }

                    $this->executeMemberRejectAction(
                        $connWrite,
                        $m,
                        $family,
                        $remarks,
                        (int) $districtCode,
                        $userId,
                        $ipAddress
                    );
                }
            } else {
                // ─── VERIFY / ACCEPT FLOW ───────────────────────────────────
                // Group selected members by family_id
                $familyMemberGroup = $members->groupBy('family_id');

                foreach ($familyMemberGroup as $familyId => $mList) {
                    // Fetch only required family columns
                    $family = DB::connection($connRead)->table('dbt_apy.families')
                        ->where('id', $familyId)
                        ->where('lgd_district_code', $districtCode)
                        ->select([
                            'id',
                            'lgd_district_code',
                            'app_serial',
                            'created_by_dist_code',
                            'created_by_local_body_code',
                            'tmp_application_id',
                        ])
                        ->first();

                    if (!$family) {
                        continue;
                    }

                    // STEP 1: Update families row → 18 / P_ACCEPTED
                    DB::connection($connWrite)->table('dbt_apy.families')
                        ->where('id', $familyId)
                        ->where('lgd_district_code', $districtCode)
                        ->update([
                            'next_level_role_id' => 18,
                            'application_status' => 'P_ACCEPTED',
                            'updated_at'         => $now,
                        ]);

                    // STEP 2: Update ALL family_members of this family → 18 / P_ACCEPTED
                    DB::connection($connWrite)->table('dbt_apy.family_members')
                        ->where('family_id', $familyId)
                        ->where('lgd_district_code', $districtCode)
                        ->where('is_deleted', false)
                        ->update([
                            'next_level_role_id' => 18,
                            'application_status' => 'P_ACCEPTED',
                            'updated_at'         => $now,
                        ]);
                    // Fetch all family members for P_ACCEPTED log (only required columns)
                    $allFamilyMembers = DB::connection($connRead)->table('dbt_apy.family_members')
                        ->where('family_id', $familyId)
                        ->where('lgd_district_code', $districtCode)
                        ->where('is_deleted', false)
                        ->select(['id', 'family_serial'])
                        ->get();

                    // Collect selected member IDs for this family
                    $selectedMemberIds = $mList->pluck('id')->all();

                    // STEP 3: Update SELECTED members → 20 / P_VERIFIED
                    DB::connection($connWrite)->table('dbt_apy.family_members')
                        ->whereIn('id', $selectedMemberIds)
                        ->where('lgd_district_code', $districtCode)
                        ->update([
                            'next_level_role_id'    => 20,
                            'application_status'    => 'P_VERIFIED',
                            'verification_datetime' => $now,
                            'verified_by'           => $userId,
                            'updated_by'            => $userId,
                            'updated_at'            => $now,
                        ]);

                    // STEP 4: Bulk insert into accept_reject_info
                    // Row 1          : family-level P_ACCEPTED log (member_id = null)
                    // Rows 2..N      : all family members P_ACCEPTED log
                    // Rows N+1..N+M  : selected members P_VERIFIED log
                    $familyAcceptLog = [
                        'family_id'                  => $familyId,
                        'member_id'                  => null,
                        'op_type'                    => 'P_ACCEPTED',
                        'user_id'                    => $userId,
                        'app_serial'                 => $family->app_serial ?? null,
                        'family_serial'              => null,
                        'lgd_district_code'          => $districtCode,
                        'created_by_dist_code'       => $family->created_by_dist_code ?? null,
                        'created_by_local_body_code' => $family->created_by_local_body_code ?? null,
                        'tmp_application_id'         => $family->tmp_application_id ?? null,
                        'remarks'                    => $remarks,
                        'ip_address'                 => $ipAddress,
                        'created_at'                 => $now,
                        'updated_at'                 => $now,
                    ];

                    $allMemberAcceptedLogs = $allFamilyMembers->map(fn($fm) => [
                        'family_id'                  => $familyId,
                        'member_id'                  => $fm->id,
                        'op_type'                    => 'P_ACCEPTED',
                        'user_id'                    => $userId,
                        'app_serial'                 => $family->app_serial ?? null,
                        'family_serial'              => $fm->family_serial ?? null,
                        'lgd_district_code'          => $districtCode,
                        'created_by_dist_code'       => $family->created_by_dist_code ?? null,
                        'created_by_local_body_code' => $family->created_by_local_body_code ?? null,
                        'tmp_application_id'         => $family->tmp_application_id ?? null,
                        'remarks'                    => $remarks,
                        'ip_address'                 => $ipAddress,
                        'created_at'                 => $now,
                        'updated_at'                 => $now,
                    ])->values()->all();

                    $memberVerifiedLogs = $mList->map(fn($m) => [
                        'family_id'                  => $familyId,
                        'member_id'                  => $m->id,
                        'op_type'                    => 'P_VERIFIED',
                        'user_id'                    => $userId,
                        'app_serial'                 => $family->app_serial ?? null,
                        'family_serial'              => $m->family_serial ?? null,
                        'lgd_district_code'          => $districtCode,
                        'created_by_dist_code'       => $family->created_by_dist_code ?? null,
                        'created_by_local_body_code' => $family->created_by_local_body_code ?? null,
                        'tmp_application_id'         => $family->tmp_application_id ?? null,
                        'remarks'                    => $remarks,
                        'ip_address'                 => $ipAddress,
                        'created_at'                 => $now,
                        'updated_at'                 => $now,
                    ])->values()->all();

                    DB::connection($connWrite)->table('dbt_apy.accept_reject_info')
                        ->insert(array_merge([$familyAcceptLog], $allMemberAcceptedLogs, $memberVerifiedLogs));
                }
            }

            DB::connection($connWrite)->commit();
            $actionLabel = $isReject ? 'rejected' : 'verified';
            return ['success' => true, 'message' => count($memberIds) . " member application(s) {$actionLabel} successfully."];
        } catch (\Exception $ex) {
            DB::connection($connWrite)->rollBack();
            Log::error('PriorityApp action processing error: ' . $ex->getMessage());
            return ['success' => false, 'message' => 'Action failed: ' . $ex->getMessage()];
        }
    }

    /**
     * Helper to execute stored function / fallback update for a single member verification.
     */
    private function executeMemberAction($connWrite, $m, $family, string $remarks, int $districtCode, int $userId, string $ipAddress): void
    {
        $familyId       = $family->id;
        $distCode       = (int) ($family->created_by_dist_code ?? $districtCode);
        $localBodyCode  = (int) ($family->created_by_local_body_code ?? 0);
        $tmpAppId       = $family->tmp_application_id ?? null;
        $memberDistCode = (int) ($m->lgd_district_code ?? $districtCode);
        $appSerial      = (int) ($family->app_serial ?? 0);
        $familySerial   = (int) ($m->family_serial ?? 0);

        DB::connection($connWrite)->statement('SAVEPOINT sp_func');
        try {
            DB::connection($connWrite)->statement(
                "SELECT dbt_apy.ay_bulk_verify_member_piority(
                    ?::uuid, ?::uuid, ?::text, ?::integer, ?::integer, ?::smallint, ?::integer, ?::text, ?::uuid, ?::integer, ?::integer, ?::integer
                )",
                [
                    $m->id,
                    $familyId,
                    $remarks,
                    $districtCode,
                    $userId,
                    $distCode,
                    $localBodyCode,
                    $ipAddress,
                    $tmpAppId,
                    $memberDistCode,
                    $appSerial,
                    $familySerial
                ]
            );
            DB::connection($connWrite)->statement('RELEASE SAVEPOINT sp_func');
        } catch (\Throwable $e) {
            DB::connection($connWrite)->statement('ROLLBACK TO SAVEPOINT sp_func');
            Log::warning("Call to ay_bulk_verify_member_piority fallback: " . $e->getMessage());

            DB::connection($connWrite)->table('dbt_apy.family_members')
                ->where('id', $m->id)
                ->where('lgd_district_code', $districtCode)
                ->update([
                    'next_level_role_id'    => 20,
                    'application_status'    => 'P_VERIFIED',
                    'verification_datetime' => now(),
                    'verified_by'           => $userId,
                    'updated_by'            => $userId,
                    'updated_at'            => now(),
                ]);

            DB::connection($connWrite)->table('dbt_apy.accept_reject_info')->insert([
                'family_id'                  => $familyId,
                'member_id'                  => $m->id,
                'op_type'                    => 'P_VERIFIED',
                'user_id'                    => $userId,
                'app_serial'                 => $family->app_serial ?? null,
                'family_serial'              => $m->family_serial ?? null,
                'lgd_district_code'          => $districtCode,
                'created_by_dist_code'       => $family->created_by_dist_code ?? null,
                'created_by_local_body_code' => $family->created_by_local_body_code ?? null,
                'tmp_application_id'         => $family->tmp_application_id ?? null,
                'remarks'                    => $remarks,
                'ip_address'                 => $ipAddress,
                'created_at'                 => now(),
                'updated_at'                 => now(),
            ]);
        }
    }

    /**
     * Helper to execute stored function / fallback update for a single member rejection.
     */
    private function executeMemberRejectAction($connWrite, $m, $family, string $remarks, int $districtCode, int $userId, string $ipAddress): void
    {
        $familyId       = $family->id;
        $distCode       = (int) ($family->created_by_dist_code ?? $districtCode);
        $localBodyCode  = (int) ($family->created_by_local_body_code ?? 0);
        $tmpAppId       = $family->tmp_application_id ?? null;
        $memberDistCode = (int) ($m->lgd_district_code ?? $districtCode);
        $appSerial      = (int) ($family->app_serial ?? 0);
        $familySerial   = (int) ($m->family_serial ?? 0);

        DB::connection($connWrite)->statement('SAVEPOINT sp_func');
        try {
            DB::connection($connWrite)->statement(
                "SELECT dbt_apy.reject_verify_priority_applications(
                    ?::uuid, ?::uuid, ?::text, ?::integer, ?::integer, ?::smallint, ?::integer, ?::text, ?::uuid, ?::integer, ?::integer, ?::integer, ?::text, ?::integer
                )",
                [
                    $m->id,
                    $familyId,
                    $remarks,
                    $districtCode,
                    $userId,
                    $distCode,
                    $localBodyCode,
                    $ipAddress,
                    $tmpAppId,
                    $memberDistCode,
                    $appSerial,
                    $familySerial,
                    'REJECTED',
                    -100
                ]
            );
            DB::connection($connWrite)->statement('RELEASE SAVEPOINT sp_func');
        } catch (\Throwable $e) {
            DB::connection($connWrite)->statement('ROLLBACK TO SAVEPOINT sp_func');
            Log::warning("Call to reject_verify_priority_applications fallback: " . $e->getMessage());

            DB::connection($connWrite)->table('dbt_apy.family_members')
                ->where('id', $m->id)
                ->where('lgd_district_code', $districtCode)
                ->update([
                    'next_level_role_id'    => -100,
                    'application_status'    => 'REJECTED',
                    'updated_by'            => $userId,
                    'updated_at'            => now(),
                ]);

            DB::connection($connWrite)->table('dbt_apy.accept_reject_info')->insert([
                'family_id'                  => $familyId,
                'member_id'                  => $m->id,
                'op_type'                    => 'REJECTED',
                'user_id'                    => $userId,
                'app_serial'                 => $family->app_serial ?? null,
                'family_serial'              => $m->family_serial ?? null,
                'lgd_district_code'          => $districtCode,
                'created_by_dist_code'       => $family->created_by_dist_code ?? null,
                'created_by_local_body_code' => $family->created_by_local_body_code ?? null,
                'tmp_application_id'         => $family->tmp_application_id ?? null,
                'remarks'                    => $remarks,
                'ip_address'                 => $ipAddress,
                'created_at'                 => now(),
                'updated_at'                 => now(),
            ]);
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

<?php

namespace App\Services\PriorityApp;

use App\Facades\ZoneDB;
use App\Models\Block;
use App\Models\District;
use App\Models\Municipality;
use App\Models\Panchayat;
use App\Models\Ward;
use Carbon\Carbon;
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
        // Filter according to active tab next_level_role_id condition
        $tabMap = self::getTabRoleMap();
        $tabConfig = $tabMap[$activeTab] ?? $tabMap['under_submitted'];

        if ($tabConfig['role_condition'] === 'role_id_lt_zero') {
            $query->where('f.next_level_role_id', '<', 0);
        } elseif (!empty($tabConfig['roles'])) {
            $query->whereIn('f.next_level_role_id', $tabConfig['roles']);
        }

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
            'fm.id as member_id',
            'fm.member_name',
            'fm.mobile_no',
            'fm.aadhaar_no',
            'fm.epic_no',
            'fm.gender',
            'fm.date_of_birth',
            'fm.is_hof',
            'fm.applying_for_annapurna_bhandar',
            'f.created_at',
        ])->orderBy('f.created_at', 'desc');
    }

    /**
     * Get record counts for each tab under current filters.
     */
    public function getTabCounts(array $filters = [], ?array $sessionLgd = null): array
    {
        $counts = [];
        $tabs = array_keys(self::getTabRoleMap());

        foreach ($tabs as $tabKey) {
            $counts[$tabKey] = $this->getApplicationsQuery($tabKey, $filters, $sessionLgd)->count('f.id');
        }

        return $counts;
    }

    /**
     * Perform Action (Verified or Rejected) on selected family IDs.
     * Uses DB Stored Function depending on active tab.
     */
    public function processTabAction(string $activeTab, array $familyIds, string $action, string $remarks, ?int $lgdDistrictCode = null): array
    {
        if (empty($familyIds)) {
            return ['success' => false, 'message' => 'No applications selected.'];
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
            $targetRoleId = $isReject ? -100 : 18;

            foreach ($familyIds as $familyId) {
                $family = DB::connection($connRead)->table('dbt_apy.families')
                    ->where('id', $familyId)
                    ->where('lgd_district_code', $districtCode)
                    ->first();

                if (!$family) {
                    continue;
                }

                $familyRoleId = (int) ($family->next_level_role_id ?? 0);

                // Rule: For reject action, if family's next_level_role_id == 18,
                // do NOT update families table! Update ONLY member in family_members and insert log with op_type = 'priority_act_v'
                $skipFamilyUpdate = ($isReject && $familyRoleId === 18);

                if (!$skipFamilyUpdate) {
                    DB::connection($connWrite)->table('dbt_apy.families')
                        ->where('id', $familyId)
                        ->where('lgd_district_code', $districtCode)
                        ->update([
                            'next_level_role_id' => $targetRoleId,
                            'application_status' => strtoupper($action),
                            'updated_at' => now(),
                        ]);
                }

                $members = DB::connection($connRead)->table('dbt_apy.family_members')
                    ->where('family_id', $familyId)
                    ->where('lgd_district_code', $districtCode)
                    ->where('is_deleted', false)
                    ->where('applying_for_annapurna_bhandar', true)
                    ->get();

                foreach ($members as $m) {
                    $opTypeToUse = 'priority_act_v';

                    try {
                        DB::connection($connWrite)->statement(
                            "SELECT dbt_apy.reject_verify_priority_applications(
                                ?::uuid, ?::uuid, ?, ?, ?, ?, ?, ?, ?::uuid, ?, ?, ?, ?, ?
                            )",
                            [
                                $m->id,                                                // p_member_id
                                $familyId,                                             // p_family_id
                                $remarks,                                              // p_remarks
                                (int) $districtCode,                                    // p_lgd_district_code
                                (int) $userId,                                          // p_user_id
                                (int) ($family->created_by_dist_code ?? $districtCode),// p_dist_code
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
                    } catch (\Throwable $e) {
                        Log::warning('Call to reject_verify_priority_applications fallback: ' . $e->getMessage());

                        // Direct update fallback if DB function condition/signature fails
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
                }
            }

            DB::connection($connWrite)->commit();
            return ['success' => true, 'message' => count($familyIds) . ' application(s) processed successfully as ' . ucfirst($action) . '.'];
        } catch (\Exception $ex) {
            DB::connection($connWrite)->rollBack();
            Log::error('PriorityApp action processing error: ' . $ex->getMessage());
            return ['success' => false, 'message' => 'Action failed: ' . $ex->getMessage()];
        }
    }

    /**
     * Fallback database update logic if stored PostgreSQL function fails or is missing.
     */
    private function executeFallbackAction($connWrite, $connRead, array $familyIds, string $action, string $remarks, int $userId, int $districtCode, string $ipAddress, string $tabType): void
    {
        DB::connection($connWrite)->beginTransaction();
        try {
            $targetRoleId = strtolower($action) === 'verified' ? 18 : -100;
            $targetStatus = strtolower($action) === 'verified' ? 'VERIFIED' : 'REJECTED';

            foreach ($familyIds as $familyId) {
                $family = DB::connection($connRead)->table('dbt_apy.families')
                    ->where('id', $familyId)
                    ->where('lgd_district_code', $districtCode)
                    ->first();

                if (!$family) {
                    continue;
                }

                DB::connection($connWrite)->table('dbt_apy.families')
                    ->where('id', $familyId)
                    ->where('lgd_district_code', $districtCode)
                    ->update([
                        'next_level_role_id' => $targetRoleId,
                        'application_status' => $targetStatus,
                        'updated_at' => now(),
                    ]);

                DB::connection($connWrite)->table('dbt_apy.family_members')
                    ->where('family_id', $familyId)
                    ->where('lgd_district_code', $districtCode)
                    ->where('is_deleted', false)
                    ->where('applying_for_annapurna_bhandar', true)
                    ->update([
                        'next_level_role_id' => $targetRoleId,
                        'application_status' => $targetStatus,
                        'updated_at' => now(),
                    ]);

                $members = DB::connection($connRead)->table('dbt_apy.family_members')
                    ->where('family_id', $familyId)
                    ->where('lgd_district_code', $districtCode)
                    ->where('is_deleted', false)
                    ->where('applying_for_annapurna_bhandar', true)
                    ->get();

                $logRows = [];
                $now = now();
                foreach ($members as $m) {
                    $logRows[] = [
                        'family_id' => $familyId,
                        'member_id' => $m->id,
                        'op_type' => 'PRIORITY_APP_' . $tabType . '_' . strtoupper($action),
                        'user_id' => $userId,
                        'app_serial' => $family->app_serial ?? null,
                        'family_serial' => $m->family_serial ?? null,
                        'lgd_district_code' => $districtCode,
                        'created_by_dist_code' => $family->created_by_dist_code ?? null,
                        'created_by_local_body_code' => $family->created_by_local_body_code ?? null,
                        'tmp_application_id' => $family->tmp_application_id ?? null,
                        'remarks' => $remarks,
                        'ip_address' => $ipAddress,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                if (!empty($logRows)) {
                    DB::connection($connWrite)->table('dbt_apy.accept_reject_info')->insert($logRows);
                }
            }

            DB::connection($connWrite)->commit();
        } catch (\Exception $e) {
            DB::connection($connWrite)->rollBack();
            throw $e;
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

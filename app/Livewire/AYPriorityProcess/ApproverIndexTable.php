<?php

namespace App\Livewire\AYPriorityProcess;

use App\Facades\ZoneDB;
use App\Models\Block;
use App\Models\District;
use App\Models\Municipality;
use App\Models\Panchayat;
use App\Models\Ward;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\On;
use Illuminate\Support\Facades\DB;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Crypt;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\VerifierDataExport;
use App\Helpers\WorkFlowPermissionHelper;

class ApproverIndexTable extends Component
{
    use WithPagination;

    // ── LGD Filter values (populated by filtersApplied event) ──────────────
    public $district_id = null;
    public $rural_urban = null; // 1 = Urban · 2 = Rural
    public $subdivision_id = null;
    public $blockurban = null; // block_id (Rural) or municipality_id (Urban)
    public $gp_ward = null; // panchayat_id (Rural) or ward_id (Urban)

    // ── Other filters ───────────────────────────────────────────────────────
    public string $search = '';
    public int $perPage = 10;
    public $conn = null;
    public bool $canBulkApprove = false;
    public $verified_conn = true;
    public $holdup_conn = true;
    public $further_verification_conn = true;
    public $recommended_rejection_conn = true;
    public int $approver_filter = 1; // 1 => Verified, 2 => Hold-Up, 3 => Pending For Further Verification, 4 => Recomended for Rejection

    public $viewingFamilyId = null;
    public $viewingDistCode = null;
    public $processModalFamilyId = null;
    public $processModalDistCode = null;

    public function openPreview($familyId, $distCode = null): void
    {
        $this->viewingFamilyId = $familyId;
        $this->viewingDistCode = $distCode ?? $this->district_id;
    }

    public function closePreview(): void
    {
        $this->viewingFamilyId = null;
        $this->viewingDistCode = null;
    }

    public function openProcessModal($familyId, $distCode = null): void
    {
        $this->processModalFamilyId = $familyId;
        $this->processModalDistCode = $distCode ?? $this->district_id;
        $this->dispatch('open-process-modal');
    }

    public function closeProcessModal(): void
    {
        $this->processModalFamilyId = null;
        $this->processModalDistCode = null;
    }

    protected $queryString = [
        'search' => ['except' => ''],
    ];

    // ── Listen to FilterLgdMaster dispatch ──────────────────────────────────
    #[On('filtersApplied')]
    public function filtersApplied(array $filters): void
    {
        $this->dispatch('hideLoader');
        if (!empty($filters['district_id'])) {
            $this->district_id = $filters['district_id'];
        }
        if (!empty($filters['rural_urban'])) {
            $this->rural_urban = $filters['rural_urban'];
        }
        if (!empty($filters['subdivision_id'])) {
            $this->subdivision_id = $filters['subdivision_id'];
        }
        $this->blockurban = !empty($filters['blockurban']) ? $filters['blockurban'] : null;
        $this->gp_ward = !empty($filters['gp_ward']) ? $filters['gp_ward'] : null;

        // Persist the chosen LGD filter so it survives navigation away and back.
        session([
            'apy_approver_lgd_filter' => [
                'district_id' => $this->district_id,
                'rural_urban' => $this->rural_urban,
                'subdivision_id' => $this->subdivision_id,
                'blockurban' => $this->blockurban,
                'gp_ward' => $this->gp_ward,
            ]
        ]);

        $this->resetPage();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatedApproverFilter(): void
    {
        $this->resetPage();
    }

    public function boot(): void
    {
        if (empty($this->conn)) {
            $this->conn = ZoneDB::getWriteConnection();
        }
    }

    public function mount()
    {
        try {
            $this->canBulkApprove = WorkFlowPermissionHelper::canAyPriorityBulkApprove();
        } catch (\Throwable $e) {
            $this->canBulkApprove = false;
        }

        // $this->conn = ZoneDB::getReadConnection();
        $this->conn = ZoneDB::getWriteConnection();

        // ── Restore persisted LGD filter (set when user changed the filter) ──
        $saved = session('apy_approver_lgd_filter');
        if (!empty($saved)) {
            $this->district_id = $saved['district_id'] ?? null;
            $this->rural_urban = $saved['rural_urban'] ?? null;
            $this->subdivision_id = $saved['subdivision_id'] ?? null;
            $this->blockurban = $saved['blockurban'] ?? null;
            $this->gp_ward = $saved['gp_ward'] ?? null;
            return;
        }

        // ── Fall back: populate from the user's login lgd_session ─────────────
        $select_lgd = session('lgd_session');

        try {
            if (!empty($select_lgd['district_id'])) {
                $this->district_id = (int) Crypt::decryptString($select_lgd['district_id']);
            }

            if (!empty($select_lgd['block_id'])) {
                $this->blockurban = (int) Crypt::decryptString($select_lgd['block_id']);
                $this->rural_urban = 2;
            }

            if (!empty($select_lgd['subdivision_id'])) {
                $this->subdivision_id = (int) Crypt::decryptString($select_lgd['subdivision_id']);
                $this->rural_urban = 1;
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('ApproverIndexTable decrypt error in mount: ' . $e->getMessage());
        }
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->approver_filter = 1;

        // ── Clear persisted LGD filter and restore login defaults ─────────────
        session()->forget('apy_approver_lgd_filter');

        $this->district_id = null;
        $this->rural_urban = null;
        $this->subdivision_id = null;
        $this->blockurban = null;
        $this->gp_ward = null;

        $select_lgd = session('lgd_session');
        try {
            if (!empty($select_lgd['district_id'])) {
                $this->district_id = (int) Crypt::decryptString($select_lgd['district_id']);
            }
            if (!empty($select_lgd['block_id'])) {
                $this->blockurban = (int) Crypt::decryptString($select_lgd['block_id']);
                $this->rural_urban = 2;
            }
            if (!empty($select_lgd['subdivision_id'])) {
                $this->subdivision_id = (int) Crypt::decryptString($select_lgd['subdivision_id']);
                $this->rural_urban = 1;
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('ApproverIndexTable decrypt error in resetFilters: ' . $e->getMessage());
        }

        $this->resetPage();
        $this->dispatch('resetChildFilters');
    }

    public function exportExcel()
    {
        [$where, $bindings] = $this->buildWhere();

        $tabName = match ((int) $this->approver_filter) {
            2 => 'Hold_Up',
            3 => 'Pending_Further_Verification',
            4 => 'Recommended_For_Rejection',
            default => 'Verified',
        };

        try {
            return app(\App\Services\ApplicationExportService::class)->exportData(
                $where,
                $bindings,
                $this->district_id,
                '_AY_Priority_Approver_' . $tabName . '_Data',
                [],       // use default headings
                $tabName, // tab name
                false     // exclude Tab/Criteria column
            );
        } catch (\Exception $e) {
            session()->flash('error', $e->getMessage());
            return;
        }
    }

    /**
     * Build shared WHERE clause and bindings for Approver Queue.
     * Tab 1: Verified (fm.next_level_role_id = 20 AND f.next_level_role_id = 18)
     * Tab 2: Hold-Up (fm.next_level_role_id = 25 AND f.next_level_role_id = 18)
     * Tab 3: Pending For Further Verification (fm.next_level_role_id = 26 AND f.next_level_role_id = 18)
     * Tab 4: Recomended for Rejection (fm.next_level_role_id = 27 AND f.next_level_role_id = 18)
     */
    private function buildWhere(): array
    {
        $conditions = [];
        $bindings = [];

        if ($this->district_id) {
            $conditions[] = 'f.lgd_district_code = ?';
            $bindings[] = $this->district_id;
            $conditions[] = 'f.created_by_dist_code = ?';
            $bindings[] = $this->district_id;
        }

        if ($this->rural_urban == 1) {
            // Urban
            if ($this->subdivision_id) {
                $conditions[] = 'f.created_by_local_body_code = ' . (int) $this->subdivision_id;
            }
            if ($this->blockurban) {
                $conditions[] = 'f.lgd_block_mc_code = ?';
                $bindings[] = $this->blockurban;
            }
            if ($this->gp_ward) {
                $conditions[] = 'f.lgd_gp_ward_code = ?';
                $bindings[] = $this->gp_ward;
            }
        } elseif ($this->rural_urban == 2) {
            // Rural
            if ($this->blockurban) {
                $conditions[] = 'f.lgd_block_mc_code = ?';
                $bindings[] = $this->blockurban;
            }
            if ($this->gp_ward) {
                $conditions[] = 'f.lgd_gp_ward_code = ?';
                $bindings[] = $this->gp_ward;
            }
        } else {
            if ($this->subdivision_id) {
                $conditions[] = 'f.created_by_local_body_code = ' . (int) $this->subdivision_id;
            } elseif ($this->blockurban) {
                $conditions[] = 'f.created_by_local_body_code = ' . (int) $this->blockurban;
            }
        }

        if ($this->district_id) {
            $this->verified_conn = true;
            $this->holdup_conn = true;
            $this->further_verification_conn = true;
            $this->recommended_rejection_conn = true;
        }

        if ($this->approver_filter == 2) {
            // Tab 2: Hold-Up
            $conditions[] = 'f.next_level_role_id = 18';
            $conditions[] = 'fm.next_level_role_id = 25';
            $conditions[] = 'fm.applying_for_annapurna_bhandar = true';
            $conditions[] = 'fm.priority_add = TRUE';

        } elseif ($this->approver_filter == 3) {
            // Tab 3: Pending For Further Verification
            $conditions[] = 'f.next_level_role_id = 18';
            $conditions[] = 'fm.next_level_role_id = 26';
            $conditions[] = 'fm.applying_for_annapurna_bhandar = true';
            $conditions[] = 'fm.priority_add = TRUE';
        } elseif ($this->approver_filter == 4) {
            // Tab 4: Recomended for Rejection
            $conditions[] = 'f.next_level_role_id = 18';
            $conditions[] = 'fm.next_level_role_id = 27';
            $conditions[] = 'fm.applying_for_annapurna_bhandar = true';
            $conditions[] = 'fm.priority_add = TRUE';
        } else {
            // Tab 1: Verified (Default)
            $conditions[] = 'f.next_level_role_id = 18';
            $conditions[] = 'fm.next_level_role_id = 20';
            $conditions[] = 'fm.applying_for_annapurna_bhandar = true';
            $conditions[] = 'fm.priority_add = TRUE';
        }



        if ($this->search !== '') {
            $searchTerm = trim($this->search);

            if (preg_match('/^\d{12}$/', $searchTerm)) {
                // If length is 12, trim first 3 digits and search on app_serial
                $conditions[] = 'f.app_serial = ?';
                $bindings[] = substr($searchTerm, 3);
            } elseif (preg_match('/^\d{9}$/', $searchTerm)) {
                // If length is 9, search directly on app_serial
                $conditions[] = 'f.app_serial = ?';
                $bindings[] = $searchTerm;
            } else {
                $conditions[] = '(CAST(f.tmp_application_id AS TEXT) ILIKE ?
                                  OR CAST(f.app_serial AS TEXT) ILIKE ?
                                  OR hof.member_name ILIKE ?
                                  OR hof.mobile_no   ILIKE ?)';

                $term = '%' . $searchTerm . '%';
                $bindings[] = $term;
                $bindings[] = $term;
                $bindings[] = $term;
                $bindings[] = $term;
            }
        }

        return [implode(' AND ', $conditions), $bindings];
    }

    public function render()
    {
        try {
            [$where, $bindings] = $this->buildWhere();

            $joinHof = "";
            if ($this->search !== '') {
                $joinHof = "LEFT JOIN dbt_apy.family_members hof 
                            ON hof.family_id = f.id 
                           AND hof.lgd_district_code = f.lgd_district_code 
                           AND COALESCE(hof.is_hof, false) = true";
            }

            // ── 1. Count distinct families ───────────────────────────────────────
            $countSql = "
                SELECT COUNT(DISTINCT f.id) AS total
                FROM   dbt_apy.families f
                JOIN   dbt_apy.family_members fm 
                       ON fm.family_id = f.id AND fm.lgd_district_code = f.lgd_district_code
                {$joinHof}
                WHERE  {$where} AND fm.is_deleted = false AND f.is_deleted = false
            ";

            $totalResult = DB::connection($this->conn)->selectOne($countSql, $bindings);
            $total = (int) ($totalResult->total ?? 0);

            // ── 2. Get paginated family IDs ──────────────────────────────────────
            $page = $this->getPage();
            $offset = ($page - 1) * $this->perPage;

            $familyIdsSql = "
                SELECT DISTINCT f.id AS family_id, f.verification_datetime
                FROM   dbt_apy.families f
                JOIN   dbt_apy.family_members fm 
                       ON fm.family_id = f.id AND fm.lgd_district_code = f.lgd_district_code
                {$joinHof}
                WHERE  {$where} AND fm.is_deleted = false AND f.is_deleted = false AND fm.next_level_role_id >=20 and fm.next_level_role_id <30
                ORDER  BY f.verification_datetime DESC, f.id ASC
                LIMIT  ? OFFSET ?
            ";

            $familyIdRows = DB::connection($this->conn)
                ->select($familyIdsSql, array_merge($bindings, [$this->perPage, $offset]));

            $familyIds = array_map(fn($r) => $r->family_id, $familyIdRows);

            if (empty($familyIds)) {
                $paginator = new LengthAwarePaginator(
                    collect(),
                    $total,
                    $this->perPage,
                    $page,
                    ['path' => request()->url(), 'query' => request()->query()]
                );
                return view('livewire.ay-priority-process.approver-index-table', [
                    'families' => collect(),
                    'paginator' => $paginator,
                ]);
            }

            // ── 3. Fetch family + all members for those families ─────────────────
            $placeholders = implode(',', array_fill(0, count($familyIds), '?::uuid'));

            $districtFilter = "";
            $memberBindings = [];
            if ($this->district_id) {
                $districtFilter = "f.lgd_district_code = ? AND fm.lgd_district_code = ? AND ";
                $memberBindings[] = $this->district_id;
                $memberBindings[] = $this->district_id;
            }
            $memberBindings = array_merge($memberBindings, $familyIds);

            $memberRoleId = match ((int) $this->approver_filter) {
                2 => 25,
                3 => 26,
                4 => 27,
                default => 20,
            };

            $membersSql = "
                SELECT
                    f.id                               AS family_id,
                    f.app_serial,
                    f.created_by_dist_code,
                    f.next_level_role_id               AS family_role_id,
                    f.total_family_members,
                    f.area_type,
                    f.lgd_district_code                AS family_lgd_district_code,
                    f.lgd_block_mc_code,
                    f.lgd_gp_ward_code,
                    f.created_at,
                    f.verification_datetime,
                    f.create_mode,
                    CAST(f.tmp_application_id AS TEXT) AS application_id,
                    hof.member_name                    AS hof_name,
                    hof.mobile_no                      AS hof_mobile,
                    fm.id                              AS member_id,
                    fm.member_name,
                    fm.is_hof,
                    fm.gender,
                    fm.date_of_birth,
                    fm.aadhaar_no,
                    fm.epic_no,
                    fm.mobile_no,
                    fm.applying_for_annapurna_bhandar,
                    fm.next_level_role_id              AS member_role_id,
                    fm.family_serial,
                    fm.lgd_district_code               AS member_lgd_district_code
                FROM   dbt_apy.families f
                JOIN   dbt_apy.family_members fm 
                       ON fm.family_id = f.id 
                      AND fm.lgd_district_code = f.lgd_district_code 
                      AND fm.applying_for_annapurna_bhandar = true 
                      AND fm.next_level_role_id = {$memberRoleId}
                LEFT JOIN dbt_apy.family_members hof 
                       ON hof.family_id = f.id 
                      AND hof.lgd_district_code = f.lgd_district_code 
                      AND COALESCE(hof.is_hof, false) = true 
                      AND hof.is_deleted = false
                WHERE  {$districtFilter}
                       f.id IN ({$placeholders}) 
                       AND fm.is_deleted = false 
                       AND f.is_deleted = false
                       AND fm.next_level_role_id >=20 and fm.next_level_role_id <30
                ORDER  BY f.verification_datetime DESC, f.id ASC, fm.is_hof DESC, fm.id ASC
            ";

            $rows = DB::connection($this->conn)->select($membersSql, $memberBindings);

            // ── 4. Resolve location names ────────────────────────────────────────
            $this->resolveLocationNames($rows);

            // ── 5. Group by family_id ────────────────────────────────────────────
            $families = collect($rows)->groupBy('family_id');

            // ── 6. Fetch Recommend-for-Reject remarks + actor info (Tab 4 only) ──
            $remarksMap = ((int) $this->approver_filter === 4 && !empty($rows))
                ? $this->fetchRejectionRemarksMap($rows)
                : [];

            // ── 7. Paginator ─────────────────────────────────────────────────────
            $paginator = new LengthAwarePaginator(
                $families,
                $total,
                $this->perPage,
                $page,
                ['path' => request()->url(), 'query' => request()->query()]
            );

            return view('livewire.ay-priority-process.approver-index-table', [
                'families'   => $families,
                'paginator'  => $paginator,
                'remarksMap' => $remarksMap,
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('ApproverIndexTable render error: ' . $e->getMessage());
            $paginator = new LengthAwarePaginator(
                collect(),
                0,
                $this->perPage,
                1,
                ['path' => request()->url(), 'query' => request()->query()]
            );
            return view('livewire.ay-priority-process.approver-index-table', [
                'families'   => collect(),
                'paginator'  => $paginator,
                'remarksMap' => [],
            ]);
        }
    }



    /**
     * Bulk resolve LGD names — works with aliased family_lgd_district_code column.
     */
    protected function resolveLocationNames(array $rows): void
    {
        if (empty($rows))
            return;

        try {
            $districtIds = [];
            $blockIds = [];
            $gpIds = [];
            $ulbIds = [];
            $wardIds = [];

            foreach ($rows as $row) {
                $distCode = $row->family_lgd_district_code ?? null;
                $blockCode = $row->lgd_block_mc_code ?? null;
                $gpCode = $row->lgd_gp_ward_code ?? null;
                $areaType = strtoupper($row->area_type ?? '');

                if ($distCode)
                    $districtIds[] = $distCode;
                if ($areaType === 'RURAL') {
                    if ($blockCode)
                        $blockIds[] = $blockCode;
                    if ($gpCode)
                        $gpIds[] = $gpCode;
                } else {
                    if ($blockCode)
                        $ulbIds[] = $blockCode;
                    if ($gpCode)
                        $wardIds[] = $gpCode;
                }
            }

            $districts = !empty($districtIds) ? DB::table('districts')->whereIn('lgd_code', array_unique($districtIds))->pluck('name', 'lgd_code') : collect();
            $blocks = !empty($blockIds) ? DB::table('blocks')->whereIn('lgd_code', array_unique($blockIds))->pluck('name', 'lgd_code') : collect();
            $gps = !empty($gpIds) ? DB::table('panchayats')->whereIn('lgd_code', array_unique($gpIds))->pluck('name', 'lgd_code') : collect();
            $ulbs = !empty($ulbIds) ? DB::table('municipalities')->whereIn('lgd_code', array_unique($ulbIds))->pluck('name', 'lgd_code') : collect();
            $wards = !empty($wardIds) ? DB::table('wards')->whereIn('lgd_code', array_unique($wardIds))->pluck('name', 'lgd_code') : collect();

            foreach ($rows as $row) {
                $distCode = $row->family_lgd_district_code ?? null;
                $blockCode = $row->lgd_block_mc_code ?? null;
                $gpCode = $row->lgd_gp_ward_code ?? null;
                $areaType = strtoupper($row->area_type ?? '');

                $row->district = $districts[$distCode] ?? null;
                if ($areaType === 'RURAL') {
                    $row->block = $blocks[$blockCode] ?? null;
                    $row->gp = $gps[$gpCode] ?? null;
                    $row->ward = null;
                    $row->ulb = null;
                } else {
                    $row->block = null;
                    $row->gp = null;
                    $row->ulb = $ulbs[$blockCode] ?? null;
                    $row->ward = $wards[$gpCode] ?? null;
                }
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Error resolving location names in ApproverIndexTable: ' . $e->getMessage());
        }
    }

    /**
     * Fetch the latest RECOMEND_FOR_REJECT remark + actor info for every
     * member in the current page, keyed by member_id (UUID string).
     *
     * Queries:
     *   1. Zone DB  → dbt_apy.accept_reject_info  (remarks, user_id, ip, created_at)
     *   2. Public DB → users                       (name, designation)
     *   3. Public DB → user_role_scheme_office_mappings + office_masters (office name)
     *
     * @param  object[]  $rows  Raw DB rows from the members query.
     * @return array<string, array>  Map of member_id => info array.
     */
    protected function fetchRejectionRemarksMap(array $rows): array
    {
        $map = [];

        try {
            // ── 1. Collect unique member UUID strings from this page ─────────────
            $memberIds = array_values(array_unique(array_filter(array_map(fn($r) => (string) ($r->member_id ?? ''), $rows))));
            if (empty($memberIds)) {
                return $map;
            }

            $rmPlaceholders = implode(',', array_fill(0, count($memberIds), '?'));
            $districtBind   = [];
            $districtCond   = '';

            if (!empty($this->district_id)) {
                $districtCond = 'lgd_district_code = ? AND ';
                $districtBind[] = (int) $this->district_id;
            }

            // ── 2. Latest RECOMEND_FOR_REJECT row per member (zone DB) ──────────
            //    DISTINCT ON (member_id) ... ORDER BY member_id, created_at DESC
            //    Using CAST(member_id AS TEXT) avoids type mismatch if member_id is VARCHAR or UUID.
            $rmSql = "
                SELECT DISTINCT ON (member_id)
                    CAST(member_id AS TEXT) AS member_id,
                    remarks,
                    user_id,
                    created_at
                FROM dbt_apy.accept_reject_info
                WHERE {$districtCond}
                      op_type = 'RECOMEND_FOR_REJECT'
                      AND CAST(member_id AS TEXT) IN ({$rmPlaceholders})
                ORDER BY member_id, created_at DESC
            ";

            $connName = $this->conn ?: ZoneDB::getWriteConnection();
            $rmRows = DB::connection($connName)
                ->select($rmSql, array_merge($districtBind, $memberIds));

            if (empty($rmRows)) {
                return $map;
            }

            // ── 3. Look up acting user details (public DB) ────────────────────
            $userIds = array_values(array_unique(
                array_filter(array_map(fn($r) => $r->user_id, $rmRows))
            ));
            $userInfoMap = [];

            if (!empty($userIds)) {
                $userRows = DB::table('users')
                    ->whereIn('id', $userIds)
                    ->select('id', 'name')
                    ->get()
                    ->keyBy('id');

                // ── 4. Office name via mapping table ─────────────────────────
                $officeRows = DB::table('user_role_scheme_office_mappings as m')
                    ->join('office_masters as o', 'o.id', '=', 'm.office_id')
                    ->whereIn('m.user_id', $userIds)
                    ->where('m.is_active', 1)
                    ->select('m.user_id', 'o.name as office_name')
                    ->get()
                    ->keyBy('user_id');

                foreach ($userRows as $u) {
                    $userInfoMap[$u->id] = [
                        'name'   => $u->name ?? '—',
                        'office' => $officeRows[$u->id]->office_name ?? '—',
                    ];
                }
            }

            // ── 5. Build final map keyed by member_id ─────────────────────────
            foreach ($rmRows as $rm) {
                $info = $userInfoMap[$rm->user_id] ?? [];
                $key  = trim((string) $rm->member_id);
                $map[$key] = [
                    'remarks'    => $rm->remarks,
                    'user_name'  => $info['name']   ?? '—',
                    'office'     => $info['office'] ?? '—',
                    'created_at' => $rm->created_at ?? null, // raw timestamp; format in blade
                ];
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning(
                'ApproverIndexTable::fetchRejectionRemarksMap failed – ' . $e->getMessage()
            );
        }

        return $map;
    }
}

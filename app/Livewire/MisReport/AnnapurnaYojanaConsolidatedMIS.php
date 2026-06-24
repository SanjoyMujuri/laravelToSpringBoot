<?php

namespace App\Livewire\MisReport;

use App\Exports\DynamicTableExport;
use App\Facades\ZoneDB;
use App\Models\Block;
use App\Models\District;
use App\Models\Subdivision;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\On;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Consolidated MIS Report — Annapurna Yojana
 *
 * Columns (matching the report template):
 * ─ Application Submitted
 *     citizen_apps        → Applications submitted via Citizen portal  (create_mode = 'C', f.next_level_role_id >= 10)
 *     citizen_members     → Members in those applications
 *     citizen_apy         → Members applying for Annapurna Yojana (Citizen)
 *     office_apps         → Applications submitted via Office portal   (create_mode IN ('O','o'), f.next_level_role_id >= 10)
 *     office_members      → Members in those applications
 *     office_apy          → Members applying for Annapurna Yojana (Office)
 * ─ Enquiry Processed
 *     enq_citizen_apps    → Citizen applications currently at/past Enquiry Officer stage  (status = 'ENQUIRY_PROCESSED' OR next_level_role_id IN (15,18,20,30) for citizen mode)
 *     enq_office_apps     → Same for Office mode
 * ─ Verified
 *     app_accepted        → Applications accepted by Verifier (f.next_level_role_id = 18 OR f.application_status = 'ACCEPTED')
 *     member_verified     → Members verified (fm.next_level_role_id = 20 OR fm.application_status = 'VERIFIED')
 * ─ Approved
 *     approved            → Members approved (fm.next_level_role_id = 30 OR fm.application_status = 'APPROVED')
 * ─ Rejected
 *     rejected_apps       → Applications rejected (f.next_level_role_id < 0 OR f.application_status = 'REJECTED')
 *     rejected_members    → Members rejected  (fm.next_level_role_id < 0 OR fm.application_status = 'REJECTED')
 *
 * Zone layout (West Bengal):
 *   zone1_read  → districts 1–12  (approx)
 *   zone2_read  → districts 13–23 (approx)
 * The ZoneDB facade resolves the correct connection for a specific district code.
 */
class AnnapurnaYojanaConsolidatedMIS extends Component
{
    // ── LGD Filter values ────────────────────────────────────────────────
    public $district_id    = null;
    public $rural_urban    = null;   // 1 = Urban · 2 = Rural
    public $subdivision_id = null;
    public $blockurban     = null;
    public $gp_ward        = null;

    // ── Report state ─────────────────────────────────────────────────────
    public string  $reportLevel      = 'state';
    public array   $reportData       = [];
    public array   $totals           = [];
    public bool    $showReport       = false;
    public ?string $reportHeading    = null;
    public ?string $reportGeneratedAt = null;

    // ─────────────────────────────────────────────────────────────────────
    // Lifecycle
    // ─────────────────────────────────────────────────────────────────────

    public function mount(): void
    {
        ini_set('max_execution_time', 600);
        ini_set('memory_limit', '512M');

        $this->applySessionLgd();
        $this->determineLevel();
        $this->loadReport();
    }

    #[On('filtersApplied')]
    public function filtersApplied(array $filters): void
    {
        try {
            $this->district_id    = $filters['district_id']    ?? null;
            $this->rural_urban    = $filters['rural_urban']    ?? null;
            $this->subdivision_id = $filters['subdivision_id'] ?? null;
            $this->blockurban     = $filters['blockurban']     ?? null;
            $this->gp_ward        = $filters['gp_ward']        ?? null;

            // Session-based LGD locks override filter nulls on Reset
            $this->applySessionLgd();
            $this->determineLevel();
            $this->loadReport();
        } finally {
            $this->dispatch('hideLoader');
        }
    }

    // ─────────────────────────────────────────────────────────────────────
    // Helpers — session, level, connections
    // ─────────────────────────────────────────────────────────────────────

    private function applySessionLgd(): void
    {
        $select_lgd = session('lgd_session');

        if (! empty($select_lgd['district_id'])) {
            $this->district_id = (int) Crypt::decryptString($select_lgd['district_id']);
        }
        if (! empty($select_lgd['block_id'])) {
            $this->blockurban  = (int) Crypt::decryptString($select_lgd['block_id']);
            $this->rural_urban = 2;
        }
        if (! empty($select_lgd['subdivision_id'])) {
            $this->subdivision_id = (int) Crypt::decryptString($select_lgd['subdivision_id']);
            $this->rural_urban    = 1;
        }
    }

    private function determineLevel(): void
    {
        if ($this->gp_ward) {
            $this->reportLevel = 'gp_ward_selected';
        } elseif ($this->blockurban && $this->rural_urban == 1) {
            $this->reportLevel = 'ward';
        } elseif ($this->blockurban && $this->rural_urban == 2) {
            $this->reportLevel = 'gp';
        } elseif ($this->subdivision_id && $this->rural_urban == 1) {
            $this->reportLevel = 'municipality';
        } elseif ($this->district_id && $this->rural_urban == 2) {
            $this->reportLevel = 'block';
        } elseif ($this->district_id && $this->rural_urban == 1) {
            $this->reportLevel = 'subdivision';
        } elseif ($this->district_id) {
            $this->reportLevel = 'block-subdivision';
        } else {
            $this->reportLevel = 'state';
        }
    }

    /**
     * Returns one connection for district-scoped queries, two for state-level.
     */
    private function resolveConnections(): array
    {
        if ($this->reportLevel === 'state') {
            return ['zone1_read', 'zone2_read'];
        }

        if ($this->district_id) {
            try {
                return [ZoneDB::getReadConnection((int) $this->district_id)];
            } catch (\Exception $e) {
                Log::error('ConsolidatedMIS ZoneDB: ' . $e->getMessage());
            }
        }

        return ['zone1_read', 'zone2_read'];
    }

    // ─────────────────────────────────────────────────────────────────────
    // Report orchestrator
    // ─────────────────────────────────────────────────────────────────────

    public function loadReport(): void
    {
        $this->reportData       = [];
        $this->totals           = [];
        $this->showReport       = true;
        $this->reportGeneratedAt = now()->format('l jS F Y h:i:s A');

        $prefix = config('jblbConf.headLine') . ' Consolidated MIS';

        switch ($this->reportLevel) {
            case 'state':
                $this->reportHeading = "{$prefix} — District Wise Report";
                $this->reportData    = $this->getDistrictReport();
                break;

            case 'block-subdivision':
                $this->reportHeading = "{$prefix} — Block & Sub-Division Wise Report";
                $this->reportData    = $this->getBlockSubdivisionReport($this->district_id);
                break;

            case 'block':
                $this->reportHeading = "{$prefix} — Block Wise Report";
                $this->reportData    = $this->getBlockReport($this->district_id);
                break;

            case 'subdivision':
                $this->reportHeading = "{$prefix} — Sub-Division Wise Report";
                $this->reportData    = $this->getSubdivisionReport($this->district_id);
                break;

            case 'municipality':
                $this->reportHeading = "{$prefix} — Municipality Wise Report";
                $this->reportData    = $this->getMunicipalityReport($this->subdivision_id, $this->district_id);
                break;

            case 'gp':
                $this->reportHeading = "{$prefix} — Gram Panchayat Wise Report";
                $this->reportData    = $this->getGPReport($this->blockurban, $this->district_id);
                break;

            case 'ward':
                $this->reportHeading = "{$prefix} — Ward Wise Report";
                $this->reportData    = $this->getWardReport($this->blockurban, $this->district_id);
                break;

            case 'gp_ward_selected':
                $this->reportHeading = "{$prefix} — Location Summary";
                if ($this->rural_urban == 2) {
                    $this->reportData = $this->getGPReport($this->blockurban, $this->district_id);
                } else {
                    $this->reportData = $this->getWardReport($this->blockurban, $this->district_id);
                }
                break;
        }

        $this->totals = $this->calculateTotals($this->reportData);
    }

    // ─────────────────────────────────────────────────────────────────────
    // Core SQL builder — returns all consolidated columns in ONE join query
    // per zone connection.
    //
    // Strategy:
    //   We do ONE query per connection that joins families + family_members
    //   and uses conditional aggregation (FILTER) to fill every column in
    //   a single pass — avoids N separate queries per level.
    //
    //   group_col  → the column to GROUP BY (passed in by caller)
    //   where_sql  → additional WHERE clauses (e.g. district filter)
    //   bindings   → positional bindings for where_sql
    // ─────────────────────────────────────────────────────────────────────

    /**
     * Build the consolidated aggregation SQL.
     * Optimized to use CTEs for correct SUM calculation and better performance.
     *
     * @param  string  $groupCol     Column to group by (e.g. 'f.created_by_dist_code')
     * @param  string  $extraWhere   Additional WHERE fragment (no leading AND)
     * @return string
     */
    private function buildConsolidatedSql(string $groupCol, string $extraWhere = ''): string
    {
        $where = $extraWhere ? "AND {$extraWhere}" : '';

        return "
            WITH filtered_families AS (
                SELECT id, total_family_members, create_mode, next_level_role_id, application_status, {$groupCol} AS group_code
                FROM dbt_apy.families f
                WHERE f.is_deleted = false {$where}
            ),
            f_agg AS (
                SELECT
                    group_code,
                    COUNT(id) FILTER (WHERE create_mode = 'C' AND next_level_role_id = 10) AS citizen_apps,
                    COALESCE(SUM(total_family_members) FILTER (WHERE create_mode = 'C' AND next_level_role_id = 10), 0) AS citizen_members,
                    COUNT(id) FILTER (WHERE UPPER(create_mode) = 'O' AND next_level_role_id = 10) AS office_apps,
                    COALESCE(SUM(total_family_members) FILTER (WHERE UPPER(create_mode) = 'O' AND next_level_role_id = 10), 0) AS office_members,
                    COUNT(id) FILTER (WHERE create_mode = 'C' AND next_level_role_id = 15) AS enq_citizen_apps,
                    COUNT(id) FILTER (WHERE UPPER(create_mode) = 'O' AND next_level_role_id = 15) AS enq_office_apps,
                    COUNT(id) FILTER (WHERE next_level_role_id = 18) AS app_accepted,
                    COUNT(id) FILTER (WHERE next_level_role_id IN (-100, -102)) AS rejected_apps
                FROM filtered_families
                GROUP BY group_code
            ),
            fm_agg AS (
                SELECT
                    f.group_code,
                    COUNT(fm.id) FILTER (WHERE f.create_mode = 'C' AND fm.applying_for_annapurna_bhandar = true AND f.next_level_role_id = 10 AND fm.is_deleted = false) AS citizen_apy,
                    COUNT(fm.id) FILTER (WHERE UPPER(f.create_mode) = 'O' AND fm.applying_for_annapurna_bhandar = true AND f.next_level_role_id = 10 AND fm.is_deleted = false) AS office_apy,
                    COUNT(fm.id) FILTER (WHERE fm.next_level_role_id = 20 AND fm.is_deleted = false) AS member_verified,
                    COUNT(fm.id) FILTER (WHERE fm.next_level_role_id = 30 AND fm.is_deleted = false) AS approved,
                    COUNT(fm.id) FILTER (WHERE fm.next_level_role_id IN (-101, -102) AND fm.is_deleted = false) AS rejected_members
                FROM filtered_families f
                INNER JOIN dbt_apy.family_members fm ON fm.family_id = f.id
                GROUP BY f.group_code
            )
            SELECT
                COALESCE(f.group_code, fm.group_code) AS group_code,
                COALESCE(f.citizen_apps, 0) AS citizen_apps,
                COALESCE(f.citizen_members, 0) AS citizen_members,
                COALESCE(fm.citizen_apy, 0) AS citizen_apy,
                COALESCE(f.office_apps, 0) AS office_apps,
                COALESCE(f.office_members, 0) AS office_members,
                COALESCE(fm.office_apy, 0) AS office_apy,
                COALESCE(f.enq_citizen_apps, 0) AS enq_citizen_apps,
                COALESCE(f.enq_office_apps, 0) AS enq_office_apps,
                COALESCE(f.app_accepted, 0) AS app_accepted,
                COALESCE(fm.member_verified, 0) AS member_verified,
                COALESCE(fm.approved, 0) AS approved,
                COALESCE(f.rejected_apps, 0) AS rejected_apps,
                COALESCE(fm.rejected_members, 0) AS rejected_members
            FROM f_agg f
            FULL OUTER JOIN fm_agg fm ON f.group_code = fm.group_code
        ";
    }

    // ─────────────────────────────────────────────────────────────────────
    // Raw query runners
    // ─────────────────────────────────────────────────────────────────────

    private function runAcrossConnections(string $sql, array $bindings, array $connections): array
    {
        $results = [];
        foreach ($connections as $conn) {
            try {
                $rows = DB::connection($conn)->select($sql, $bindings);
                if (is_array($rows)) {
                    $results = array_merge($results, $rows);
                }
            } catch (\Exception $e) {
                Log::error("ConsolidatedMIS [{$conn}]: " . $e->getMessage());
            }
        }
        return $results;
    }

    private function runOnConnection(string $conn, string $sql, array $bindings): array
    {
        try {
            return DB::connection($conn)->select($sql, $bindings) ?: [];
        } catch (\Exception $e) {
            Log::error("ConsolidatedMIS [{$conn}]: " . $e->getMessage());
            return [];
        }
    }

    // ─────────────────────────────────────────────────────────────────────
    // Stats builder — collapses raw zone rows into keyed array
    // ─────────────────────────────────────────────────────────────────────

    private function buildConsolidatedStats(array $rows): array
    {
        $stats = [];
        foreach ($rows as $row) {
            $code = (int) $row->group_code;

            if (! isset($stats[$code])) {
                $stats[$code] = $this->emptyStats();
            }

            // Submitted
            $stats[$code]['citizen_apps']     += (int) ($row->citizen_apps     ?? 0);
            $stats[$code]['citizen_members']  += (int) ($row->citizen_members  ?? 0);
            $stats[$code]['citizen_apy']      += (int) ($row->citizen_apy      ?? 0);
            $stats[$code]['office_apps']      += (int) ($row->office_apps      ?? 0);
            $stats[$code]['office_members']   += (int) ($row->office_members   ?? 0);
            $stats[$code]['office_apy']       += (int) ($row->office_apy       ?? 0);
            // Enquiry Processed
            $stats[$code]['enq_citizen_apps'] += (int) ($row->enq_citizen_apps ?? 0);
            $stats[$code]['enq_office_apps']  += (int) ($row->enq_office_apps  ?? 0);
            // Verified
            $stats[$code]['app_accepted']     += (int) ($row->app_accepted     ?? 0);
            $stats[$code]['member_verified']  += (int) ($row->member_verified  ?? 0);
            // Approved
            $stats[$code]['approved']         += (int) ($row->approved         ?? 0);
            // Rejected
            $stats[$code]['rejected_apps']    += (int) ($row->rejected_apps    ?? 0);
            $stats[$code]['rejected_members'] += (int) ($row->rejected_members ?? 0);
        }
        return $stats;
    }

    private function emptyStats(): array
    {
        return [
            'citizen_apps'     => 0,
            'citizen_members'  => 0,
            'citizen_apy'      => 0,
            'office_apps'      => 0,
            'office_members'   => 0,
            'office_apy'       => 0,
            'enq_citizen_apps' => 0,
            'enq_office_apps'  => 0,
            'app_accepted'     => 0,
            'member_verified'  => 0,
            'approved'         => 0,
            'rejected_apps'    => 0,
            'rejected_members' => 0,
        ];
    }

    private function mergeStats(array $locations, array $stats): array
    {
        $report = [];
        foreach ($locations as $loc) {
            $code = (int) $loc->location_id;
            $s    = $stats[$code] ?? $this->emptyStats();
            $report[] = array_merge(
                ['location_id' => $code, 'location_name' => $loc->location_name],
                $s
            );
        }
        return $report;
    }

    // ─────────────────────────────────────────────────────────────────────
    // Report Data Fetchers — one per level
    // ─────────────────────────────────────────────────────────────────────

    /** State → District Wise (both zone connections) */
    private function getDistrictReport(): array
    {
        $sql  = $this->buildConsolidatedSql('f.created_by_dist_code');
        $rows = $this->runAcrossConnections($sql, [], ['zone1_read', 'zone2_read']);

        $stats     = $this->buildConsolidatedStats($rows);
        $districts = District::where('is_active', 1)->orderBy('name', 'asc')->get();

        $report = [];
        foreach ($districts as $d) {
            $code = (int) $d->lgd_code;
            $s    = $stats[$code] ?? $this->emptyStats();
            $report[] = array_merge(
                ['location_id' => $code, 'location_name' => strtoupper($d->name)],
                $s
            );
        }
        return $report;
    }

    /** District selected (no rural_urban) → Block + Subdivision combined */
    private function getBlockSubdivisionReport(int $districtId): array
    {
        $conn = $this->resolveConnections()[0];
        $sql  = $this->buildConsolidatedSql(
            'f.created_by_local_body_code',
            'f.created_by_dist_code = ? AND f.created_by_local_body_code IS NOT NULL'
        );
        $rows  = $this->runOnConnection($conn, $sql, [$districtId]);
        $stats = $this->buildConsolidatedStats($rows);

        // Merge blocks and subdivisions into one list
        $blocks = Block::where('district_id', $districtId)->orderBy('name', 'asc')->get()
            ->map(fn($b) => (object)['location_id' => $b->lgd_code, 'location_name' => strtoupper($b->name) . ' (Block)']);

        $subdivisions = Subdivision::where('district_id', $districtId)->orderBy('name', 'asc')->get()
            ->map(fn($s) => (object)['location_id' => $s->ref_code, 'location_name' => strtoupper($s->name) . ' (Sub-Div)']);

        $locations = $blocks->concat($subdivisions)->sortBy('location_name')->values()->all();

        return $this->mergeStats($locations, $stats);
    }

    /** District + Rural → Block Wise */
    private function getBlockReport(int $districtId): array
    {
        $conn = $this->resolveConnections()[0];
        $sql  = $this->buildConsolidatedSql(
            'f.created_by_local_body_code',
            "f.created_by_dist_code = ?
             AND f.created_by_local_body_code IS NOT NULL
             AND f.is_deleted = false"
        );
        $rows  = $this->runOnConnection($conn, $sql, [$districtId]);
        $stats = $this->buildConsolidatedStats($rows);

        $locations = Block::where('district_id', $districtId)->orderBy('name', 'asc')->get()
            ->map(fn($b) => (object)['location_id' => $b->lgd_code, 'location_name' => strtoupper($b->name)])
            ->all();

        return $this->mergeStats($locations, $stats);
    }

    /** District + Urban → Subdivision Wise */
    private function getSubdivisionReport(int $districtId): array
    {
        $conn = $this->resolveConnections()[0];
        $sql  = $this->buildConsolidatedSql(
            'f.created_by_local_body_code',
            "f.created_by_dist_code = ?
             AND f.created_by_local_body_code IS NOT NULL
             AND f.is_deleted = false"
        );
        $rows  = $this->runOnConnection($conn, $sql, [$districtId]);
        $stats = $this->buildConsolidatedStats($rows);

        $locations = Subdivision::where('district_id', $districtId)->orderBy('name', 'asc')->get()
            ->map(fn($s) => (object)['location_id' => $s->ref_code, 'location_name' => strtoupper($s->name)])
            ->all();

        return $this->mergeStats($locations, $stats);
    }

    /** Subdivision selected → Municipality Wise */
    private function getMunicipalityReport(int $subdivisionId, int $districtId): array
    {
        $conn = $this->resolveConnections()[0];
        $sql  = $this->buildConsolidatedSql(
            'f.lgd_block_mc_code',
            "f.lgd_district_code = ?
             AND f.lgd_block_mc_code IS NOT NULL
             AND f.is_deleted = false"
        );
        $rows  = $this->runOnConnection($conn, $sql, [$districtId]);
        $stats = $this->buildConsolidatedStats($rows);

        $locations = [];
        try {
            $locations = DB::connection('psql_mis')->select(
                "SELECT lgd_code AS location_id, name AS location_name
                 FROM public.municipalities WHERE subdivision_id = ? ORDER BY name",
                [$subdivisionId]
            );
        } catch (\Exception $e) {
            Log::error("ConsolidatedMIS Municipality locations: " . $e->getMessage());
        }

        return $this->mergeStats($locations, $stats);
    }

    /** Block selected → GP Wise */
    private function getGPReport(int $blockId, int $districtId): array
    {
        $conn = $this->resolveConnections()[0];
        $sql  = $this->buildConsolidatedSql(
            'f.lgd_gp_ward_code',
            "f.lgd_district_code = ?
             AND f.lgd_gp_ward_code IS NOT NULL
             AND f.is_deleted = false"
        );
        $rows  = $this->runOnConnection($conn, $sql, [$districtId]);
        $stats = $this->buildConsolidatedStats($rows);

        $locations = [];
        try {
            $locations = DB::connection('psql_mis')->select(
                "SELECT lgd_code AS location_id, name AS location_name
                 FROM public.panchayats WHERE block_id = ? ORDER BY name",
                [$blockId]
            );
        } catch (\Exception $e) {
            Log::error("ConsolidatedMIS GP locations: " . $e->getMessage());
        }

        return $this->mergeStats($locations, $stats);
    }

    /** Municipality selected → Ward Wise */
    private function getWardReport(int $municipalityId, int $districtId): array
    {
        $conn = $this->resolveConnections()[0];
        $sql  = $this->buildConsolidatedSql(
            'f.lgd_gp_ward_code',
            "f.lgd_district_code = ?
             AND f.lgd_gp_ward_code IS NOT NULL
             AND f.is_deleted = false"
        );
        $rows  = $this->runOnConnection($conn, $sql, [$districtId]);
        $stats = $this->buildConsolidatedStats($rows);

        $locations = [];
        try {
            $locations = DB::connection('psql_mis')->select(
                "SELECT lgd_code AS location_id, name AS location_name
                 FROM public.wards WHERE municipality_id = ? ORDER BY name",
                [$municipalityId]
            );
        } catch (\Exception $e) {
            Log::error("ConsolidatedMIS Ward locations: " . $e->getMessage());
        }

        return $this->mergeStats($locations, $stats);
    }

    // ─────────────────────────────────────────────────────────────────────
    // Totals
    // ─────────────────────────────────────────────────────────────────────

    private function calculateTotals(array $data): array
    {
        $keys = [
            'citizen_apps',
            'citizen_members',
            'citizen_apy',
            'office_apps',
            'office_members',
            'office_apy',
            'enq_citizen_apps',
            'enq_office_apps',
            'app_accepted',
            'member_verified',
            'approved',
            'rejected_apps',
            'rejected_members',
        ];

        $totals = array_fill_keys($keys, 0);

        foreach ($data as $row) {
            foreach ($keys as $k) {
                $totals[$k] += (int) ($row[$k] ?? 0);
            }
        }

        return $totals;
    }

    // ─────────────────────────────────────────────────────────────────────
    // Location label helper
    // ─────────────────────────────────────────────────────────────────────

    public function getLocationLabel(): string
    {
        return match ($this->reportLevel) {
            'state'             => 'District',
            'block-subdivision' => 'Block / Sub-Division',
            'block'             => 'Block',
            'subdivision'       => 'Sub-Division',
            'municipality'      => 'Municipality',
            'gp'                => 'Gram Panchayat',
            'ward'              => 'Ward',
            'gp_ward_selected'  => $this->rural_urban == 2 ? 'Gram Panchayat' : 'Ward',
            default             => 'Location',
        };
    }

    // ─────────────────────────────────────────────────────────────────────
    // Excel Export
    // ─────────────────────────────────────────────────────────────────────

    public function exportExcel()
    {
        if (empty($this->reportData)) {
            return;
        }

        $loc = $this->getLocationLabel();

        $headings = [
            'Sl. No.',
            $loc,
            // Submitted — Citizen
            'Applications Submitted (Citizen)',
            'Members (Citizen)',
            'Members Applying for Annapurna Yojana (Citizen)',
            // Submitted — Office
            'Applications Submitted (Office)',
            'Members (Office)',
            'Members Applying for Annapurna Yojana (Office)',
            // Enquiry Processed
            'Enquiry Processed - Citizen Applications',
            'Enquiry Processed - Office Applications',
            // Verified
            'Application Accepted',
            'Member Verified',
            // Approved
            'Approved',
            // Rejected
            'Application Rejected',
            'Member Rejected',
        ];

        $exportData = collect($this->reportData)->map(function ($row, $i) use ($loc) {
            return [
                'Sl. No.'                                       => $i + 1,
                $loc                                            => $row['location_name'],
                'Applications Submitted (Citizen)'              => (int) $row['citizen_apps'],
                'Members (Citizen)'                             => (int) $row['citizen_members'],
                'Members Applying for Annapurna Yojana (Citizen)' => (int) $row['citizen_apy'],
                'Applications Submitted (Office)'               => (int) $row['office_apps'],
                'Members (Office)'                              => (int) $row['office_members'],
                'Members Applying for Annapurna Yojana (Office)' => (int) $row['office_apy'],
                'Enquiry Processed - Citizen Applications'      => (int) $row['enq_citizen_apps'],
                'Enquiry Processed - Office Applications'       => (int) $row['enq_office_apps'],
                'Application Accepted'                          => (int) $row['app_accepted'],
                'Member Verified'                               => (int) $row['member_verified'],
                'Approved'                                      => (int) $row['approved'],
                'Application Rejected'                          => (int) $row['rejected_apps'],
                'Member Rejected'                               => (int) $row['rejected_members'],
            ];
        });

        if (! empty($this->totals)) {
            $t = $this->totals;
            $exportData->push([
                'Sl. No.'                                       => '',
                $loc                                            => 'Grand Total',
                'Applications Submitted (Citizen)'              => (int) $t['citizen_apps'],
                'Members (Citizen)'                             => (int) $t['citizen_members'],
                'Members Applying for Annapurna Yojana (Citizen)' => (int) $t['citizen_apy'],
                'Applications Submitted (Office)'               => (int) $t['office_apps'],
                'Members (Office)'                              => (int) $t['office_members'],
                'Members Applying for Annapurna Yojana (Office)' => (int) $t['office_apy'],
                'Enquiry Processed - Citizen Applications'      => (int) $t['enq_citizen_apps'],
                'Enquiry Processed - Office Applications'       => (int) $t['enq_office_apps'],
                'Application Accepted'                          => (int) $t['app_accepted'],
                'Member Verified'                               => (int) $t['member_verified'],
                'Approved'                                      => (int) $t['approved'],
                'Application Rejected'                          => (int) $t['rejected_apps'],
                'Member Rejected'                               => (int) $t['rejected_members'],
            ]);
        }

        $filename = 'fldc_consolidated_mis_'
            . strtolower(str_replace([' ', '/'], '_', $loc))
            . '_' . now()->format('Ymd_His') . '.xlsx';

        return Excel::download(new DynamicTableExport($exportData, $headings), $filename);
    }

    // ─────────────────────────────────────────────────────────────────────
    // Render
    // ─────────────────────────────────────────────────────────────────────

    public function render()
    {
        return view('livewire.mis-report.annapurna-yojana-consolidated-m-i-s', [
            'locationLabel' => $this->getLocationLabel(),
        ]);
    }
}

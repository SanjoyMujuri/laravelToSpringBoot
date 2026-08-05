<?php

namespace App\Livewire;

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
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

class AnnapurnaYojanaMIS extends Component
{
    use WithPagination;

    // ── LGD Filter values (populated by filtersApplied event) ────────────
    public $district_id = null;

    public $rural_urban = null; // 1 = Urban · 2 = Rural

    public $subdivision_id = null;

    public $blockurban = null;

    public $gp_ward = null;

    // ── Computed level for query selection ────────────────────────────────
    // Levels: 'state' → 'district' → 'block'/'subdivision' → 'gp'/'municipality' → 'ward'
    public string $reportLevel = 'state';

    // ── Report data ──────────────────────────────────────────────────────
    public $reportData = [];

    public $totals = [];

    public bool $showReport = false;

    public ?string $reportHeading = null;

    public ?string $reportGeneratedAt = null;

    // ── Listen to FilterLgdMaster dispatch ────────────────────────────────
    #[On('filtersApplied')]
    public function filtersApplied(array $filters): void
    {
        try {
            $this->district_id   = $filters['district_id'] ?? null;
            $this->rural_urban   = $filters['rural_urban'] ?? null;
            $this->subdivision_id = $filters['subdivision_id'] ?? null;
            $this->blockurban    = $filters['blockurban'] ?? null;
            $this->gp_ward       = $filters['gp_ward'] ?? null;

            // Re-apply session-based LGD locks (overrides filter nulls on Reset)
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

            $this->determineLevel();
            $this->loadReport();
        } finally {
            $this->dispatch('hideLoader');
        }
    }

    public function mount()
    {
        ini_set('max_execution_time', 600);
        ini_set('memory_limit', '512M');

        // Populate session-based default LGD filters (safe: skip if keys are absent)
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

        $this->determineLevel();
        $this->loadReport();
    }

    /**
     * Determine the report drill-down level based on selected filters.
     */
    private function determineLevel(): void
    {
        if ($this->gp_ward) {
            $this->reportLevel = 'gp_ward_selected';
        } elseif ($this->blockurban && $this->rural_urban == 1) {
            // Municipality selected → show Wards (urban)
            $this->reportLevel = 'ward';
        } elseif ($this->blockurban && $this->rural_urban == 2) {
            // Block selected → show GPs (rural)
            $this->reportLevel = 'gp';
        } elseif ($this->subdivision_id && $this->rural_urban == 1) {
            // Subdivision selected → show Municipalities
            $this->reportLevel = 'municipality';
        } elseif ($this->district_id && $this->rural_urban == 2) {
            // District + Rural → show Blocks
            $this->reportLevel = 'block';
        } elseif ($this->district_id && $this->rural_urban == 1) {
            // District + Urban → show Subdivisions
            $this->reportLevel = 'subdivision';
        } elseif ($this->district_id) {
            // Only District selected → show Blocks & Subdivisions combined
            $this->reportLevel = 'block-subdivision';
        } else {
            // Nothing selected → show Districts (State level)
            $this->reportLevel = 'state';
        }
    }

    /**
     * Resolve the correct DB read connection.
     * - State-level: uses zone1_read + zone2_read (merged)
     * - District-scoped: uses ZoneDB::getReadConnection(districtCode)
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
                 $this->dispatch('toastr', ['type' => 'error', 'message' => $e->getMessage()]);
                // Log::error('AnnapurnaYojanaMIS: ZoneDB connection failed: ' . $e->getMessage());
            }
        }

        return ['zone1_read', 'zone2_read'];
    }

    /**
     * Load the MIS report data based on current level.
     */
    public function loadReport(): void
    {
        $this->reportData      = [];
        $this->totals          = [];
        $this->showReport      = true;
        $this->reportGeneratedAt = now()->format('l jS F Y h:i:s A');

        switch ($this->reportLevel) {
            case 'state':
                $this->reportHeading = config('jblbConf.headLine') . ' MIS — District Wise Report';
                $this->reportData    = $this->getDistrictReport();
                break;

            case 'block-subdivision':
                $this->reportHeading = config('jblbConf.headLine') . ' MIS — Block & Subdivision Wise Report';
                $this->reportData    = $this->getBlockSubdivisionReport($this->district_id);
                break;

            case 'block':
                $this->reportHeading = config('jblbConf.headLine') . ' MIS — Block Wise Report';
                $this->reportData    = $this->getBlockReport($this->district_id);
                break;

            case 'subdivision':
                $this->reportHeading = config('jblbConf.headLine') . ' MIS — Sub-Division Wise Report';
                $this->reportData    = $this->getSubdivisionReport($this->district_id);
                break;

            case 'municipality':
                $this->reportHeading = config('jblbConf.headLine') . ' MIS — Municipality Wise Report';
                $this->reportData    = $this->getMunicipalityReport($this->subdivision_id, $this->district_id);
                break;

            case 'gp':
                $this->reportHeading = config('jblbConf.headLine') . ' MIS — Gram Panchayat Wise Report';
                $this->reportData    = $this->getGPReport($this->blockurban, $this->district_id);
                break;

            case 'ward':
                $this->reportHeading = config('jblbConf.headLine') . ' MIS — Ward Wise Report';
                $this->reportData    = $this->getWardReport($this->blockurban, $this->district_id);
                break;

            case 'gp_ward_selected':
                $this->reportHeading = config('jblbConf.headLine') . ' MIS — Location Summary';
                if ($this->rural_urban == 2) {
                    $this->reportData = $this->getGPReport($this->blockurban, $this->district_id);
                } else {
                    $this->reportData = $this->getWardReport($this->blockurban, $this->district_id);
                }
                break;
        }

        // Calculate totals
        $this->totals = $this->calculateTotals($this->reportData);
    }

    /**
     * Run the same SQL across multiple zone connections and merge results.
     * @param  string  $sql
     * @param  array   $bindings
     * @param  array   $connections
     * @return array
     */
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
                 $this->dispatch('toastr', ['type' => 'error', 'message' => $e->getMessage()]);
                // Log::error("AnnapurnaYojanaMIS [{$conn}]: " . $e->getMessage());
            }
        }
        return $results;
    }

    /**
     * Build a stats lookup [local_body_code => [citizen_apps, citizen_members, office_apps, office_members]]
     * from raw zone query results, keyed by the given column name.
     */
    private function buildStats(array $rows, string $groupKey): array
    {
        $stats = [];
        foreach ($rows as $row) {
            $code = (int) $row->$groupKey;
            $mode = strtoupper(trim($row->create_mode ?? ''));

            if (! isset($stats[$code])) {
                $stats[$code] = [
                    'citizen_apps'          => 0,
                    'citizen_members'       => 0,
                    'citizen_applied_apy'   => 0,
                    'office_apps'           => 0,
                    'office_members'        => 0,
                    'office_applied_apy'    => 0,
                ];
            }

            if ($mode === 'C') {
                $stats[$code]['citizen_apps']    += (int) $row->count;
                $stats[$code]['citizen_members'] += (int) $row->total_members;
            } elseif ($mode === 'O' || $mode === '0' || $mode === 'o') {
                $stats[$code]['office_apps']    += (int) $row->count;
                $stats[$code]['office_members'] += (int) $row->total_members;
            }
        }
        return $stats;
    }

    /**
     * Merge APY applicant counts (from the separate apySql query) into an existing stats array.
     */
    private function mergeApyStats(array &$stats, array $apyRows, string $groupKey): void
    {
        foreach ($apyRows as $row) {
            $code = (int) $row->$groupKey;
            $mode = strtoupper(trim($row->create_mode ?? ''));

            if (! isset($stats[$code])) {
                $stats[$code] = [
                    'citizen_apps'        => 0,
                    'citizen_members'     => 0,
                    'citizen_applied_apy' => 0,
                    'office_apps'         => 0,
                    'office_members'      => 0,
                    'office_applied_apy'  => 0,
                ];
            }

            if ($mode === 'C') {
                $stats[$code]['citizen_applied_apy'] += (int) $row->applied_apy_count;
            } elseif ($mode === 'O' || $mode === '0' || $mode === 'o') {
                $stats[$code]['office_applied_apy'] += (int) $row->applied_apy_count;
            }
        }
    }

    /**
     * Merge a stats dictionary onto a list of location rows.
     */
    private function mergeStats(array $locations, array $stats): array
    {
        $report = [];
        foreach ($locations as $location) {
            $code  = (int) $location->location_id;
            $s     = $stats[$code] ?? [
                'citizen_apps'        => 0,
                'citizen_members'     => 0,
                'citizen_applied_apy' => 0,
                'office_apps'         => 0,
                'office_members'      => 0,
                'office_applied_apy'  => 0,
            ];
            $report[] = (object) [
                'location_id'         => $code,
                'location_name'       => $location->location_name,
                'citizen_apps'        => $s['citizen_apps'],
                'citizen_members'     => $s['citizen_members'],
                'citizen_applied_apy' => $s['citizen_applied_apy'],
                'office_apps'         => $s['office_apps'],
                'office_members'      => $s['office_members'],
                'office_applied_apy'  => $s['office_applied_apy'],
                'total_apps'          => $s['citizen_apps'] + $s['office_apps'],
                'total_members'       => $s['citizen_members'] + $s['office_members'],
                'total_applied_apy'   => ($s['citizen_applied_apy'] ?? 0) + ($s['office_applied_apy'] ?? 0),
            ];
        }
        return $report;
    }

    // ─────────────────────────────────────────────────────────────────────
    // Report Data Fetchers
    // ─────────────────────────────────────────────────────────────────────

    /**
     * District-level report (State view) — queries all zone connections.
     */
    private function getDistrictReport(): array
    {
        $connections = ['zone1_read', 'zone2_read'];

        // Query 1: Family counts from dbt_apy.families
        $sql = "
            SELECT create_mode, created_by_dist_code AS group_code, COUNT(1) AS count, 
            SUM(total_family_members) AS total_members
            FROM dbt_apy.families
            WHERE next_level_role_id > 0 AND is_deleted = false
            GROUP BY create_mode, created_by_dist_code
        ";

        // Query 2: APY applicant counts from dbt_apy.family_members
        $apySql = " SELECT create_mode, created_by_dist_code AS group_code, 
                COUNT(1) AS applied_apy_count FROM dbt_apy.family_members
            WHERE applying_for_annapurna_bhandar = true AND next_level_role_id > 0 AND is_deleted = false
            GROUP BY create_mode, created_by_dist_code
        ";

        $rawRows  = $this->runAcrossConnections($sql,    [], $connections);
        $apyRows  = $this->runAcrossConnections($apySql, [], $connections);

        $stats = $this->buildStats($rawRows, 'group_code');
        $this->mergeApyStats($stats, $apyRows, 'group_code');

        // Fetch districts list from default connection
        $districts = District::where('is_active', 1)->orderBy('name', 'asc')->get();

        $report = [];
        foreach ($districts as $d) {
            $code = (int) $d->lgd_code;
            $s    = $stats[$code] ?? [
                'citizen_apps'        => 0,
                'citizen_members'     => 0,
                'citizen_applied_apy' => 0,
                'office_apps'         => 0,
                'office_members'      => 0,
                'office_applied_apy'  => 0,
            ];
            $report[] = (object) [
                'location_id'         => $code,
                'location_name'       => strtoupper($d->name),
                'citizen_apps'        => $s['citizen_apps'],
                'citizen_members'     => $s['citizen_members'],
                'citizen_applied_apy' => $s['citizen_applied_apy'],
                'office_apps'         => $s['office_apps'],
                'office_members'      => $s['office_members'],
                'office_applied_apy'  => $s['office_applied_apy'],
                'total_apps'          => $s['citizen_apps'] + $s['office_apps'],
                'total_members'       => $s['citizen_members'] + $s['office_members'],
                'total_applied_apy'   => ($s['citizen_applied_apy'] ?? 0) + ($s['office_applied_apy'] ?? 0),
            ];
        }
        return $report;
    }

    /**
     * Block + Subdivision combined report for a district.
     */
    private function getBlockSubdivisionReport(int $districtId): array
    {
        $conn = $this->resolveConnections()[0];

        // Query 1: Family counts from dbt_apy.families
        $sql = "
            SELECT create_mode, created_by_local_body_code AS group_code, 
                COUNT(1) AS count, SUM(total_family_members) AS total_members
            FROM dbt_apy.families
            WHERE next_level_role_id > 0
              AND created_by_dist_code = ?
              AND created_by_local_body_code IS NOT NULL 
              AND is_deleted = false
            GROUP BY create_mode, created_by_local_body_code
        ";

        // Query 2: APY applicant counts from dbt_apy.family_members
        $apySql = " SELECT create_mode, created_by_local_body_code AS group_code, 
                COUNT(1) AS applied_apy_count FROM dbt_apy.family_members
            WHERE applying_for_annapurna_bhandar = true AND next_level_role_id > 0 AND is_deleted = false
              AND created_by_dist_code = ?
            GROUP BY create_mode, created_by_local_body_code
        ";

        $rawRows = [];
        $apyRows = [];
        try {
            $rawRows = DB::connection($conn)->select($sql, [$districtId]);
            $apyRows = DB::connection($conn)->select($apySql, [$districtId]);
        } catch (\Exception $e) {
             $this->dispatch('toastr', ['type' => 'error', 'message' => $e->getMessage()]);
            // Log::error("AnnapurnaYojanaMIS BlockSubdivision: " . $e->getMessage());
        }

        $stats = $this->buildStats($rawRows, 'group_code');
        $this->mergeApyStats($stats, $apyRows, 'group_code');

        // Fetch blocks + subdivisions as locations
        // Use collect() (base collection) to avoid Eloquent Collection::merge() calling getKey() on stdClass
        $blocks = collect(
            Block::where('district_id', $districtId)->orderBy('name', 'asc')->get()
                ->map(fn($b) => (object)['location_id' => $b->lgd_code, 'location_name' => strtoupper($b->name) . ' (Block)'])
                ->toArray()
        );

        $subdivisions = collect(
            Subdivision::where('district_id', $districtId)->orderBy('name', 'asc')->get()
                ->map(fn($s) => (object)['location_id' => $s->ref_code, 'location_name' => strtoupper($s->name) . ' (Sub-Division)'])
                ->toArray()
        );

        $locations = $blocks->merge($subdivisions)->sortBy('location_name')->values()->all();

        return $this->mergeStats($locations, $stats);
    }

    /**
     * Block-level report for a district.
     */
    private function getBlockReport(int $districtId): array
    {
        $conn = $this->resolveConnections()[0];

        // Query 1: Family counts from dbt_apy.families
        $sql = "
            SELECT 
                create_mode,
                created_by_local_body_code AS group_code,
                COUNT(1) AS count,
                SUM(total_family_members) AS total_members
            FROM dbt_apy.families
            WHERE next_level_role_id > 0
              AND created_by_dist_code = ?
              AND created_by_local_body_code IS NOT NULL
              AND is_deleted = false
            GROUP BY create_mode, created_by_local_body_code
        ";

        // Query 2: APY applicant counts from dbt_apy.family_members
        $apySql = "
            SELECT 
                create_mode,
                created_by_local_body_code AS group_code,
                COUNT(1) AS applied_apy_count
            FROM dbt_apy.family_members
            WHERE applying_for_annapurna_bhandar = true
              AND next_level_role_id > 0
              AND created_by_dist_code = ?
              AND is_deleted = false
            GROUP BY create_mode, created_by_local_body_code
        ";

        $rawRows = [];
        $apyRows = [];
        try {
            $rawRows = DB::connection($conn)->select($sql, [$districtId]);
            $apyRows = DB::connection($conn)->select($apySql, [$districtId]);
        } catch (\Exception $e) {
             $this->dispatch('toastr', ['type' => 'error', 'message' => $e->getMessage()]);
            // Log::error("AnnapurnaYojanaMIS Block: " . $e->getMessage());
        }

        $stats = $this->buildStats($rawRows, 'group_code');
        $this->mergeApyStats($stats, $apyRows, 'group_code');

        $locations = Block::where('district_id', $districtId)->orderBy('name', 'asc')->get()
            ->map(fn($b) => (object)['location_id' => $b->lgd_code, 'location_name' => strtoupper($b->name)])
            ->all();

        return $this->mergeStats($locations, $stats);
    }

    /**
     * Subdivision-level report for a district.
     */
    private function getSubdivisionReport(int $districtId): array
    {
        $conn = $this->resolveConnections()[0];

        // Query 1: Family counts from dbt_apy.families
        $sql = "
            SELECT 
                create_mode,
                created_by_local_body_code AS group_code,
                COUNT(1) AS count,
                SUM(total_family_members) AS total_members
            FROM dbt_apy.families
            WHERE next_level_role_id > 0
              AND created_by_dist_code = ?
              AND created_by_local_body_code IS NOT NULL
              AND is_deleted = false
            GROUP BY create_mode, created_by_local_body_code
        ";

        // Query 2: APY applicant counts from dbt_apy.family_members
        $apySql = "
            SELECT 
                create_mode,
                created_by_local_body_code AS group_code,
                COUNT(1) AS applied_apy_count
            FROM dbt_apy.family_members
            WHERE applying_for_annapurna_bhandar = true
              AND next_level_role_id > 0
              AND created_by_dist_code = ?
              AND is_deleted = false
            GROUP BY create_mode, created_by_local_body_code
        ";

        $rawRows = [];
        $apyRows = [];
        try {
            $rawRows = DB::connection($conn)->select($sql, [$districtId]);
            $apyRows = DB::connection($conn)->select($apySql, [$districtId]);
        } catch (\Exception $e) {
             $this->dispatch('toastr', ['type' => 'error', 'message' => $e->getMessage()]);
            // Log::error("AnnapurnaYojanaMIS Subdivision: " . $e->getMessage());
        }

        $stats = $this->buildStats($rawRows, 'group_code');
        $this->mergeApyStats($stats, $apyRows, 'group_code');

        $locations = Subdivision::where('district_id', $districtId)->orderBy('name', 'asc')->get()
            ->map(fn($s) => (object)['location_id' => $s->ref_code, 'location_name' => strtoupper($s->name)])
            ->all();

        return $this->mergeStats($locations, $stats);
    }

    /**
     * Municipality-level report (Urban → Subdivision selected).
     * Falls back to psql_mis / consolidation schema for municipality/ward data.
     */
    private function getMunicipalityReport(int $subdivisionId, int $districtId): array
    {
        $conn = $this->resolveConnections()[0];

        // Query 1: Family counts from dbt_apy.families
        $sql = "
            SELECT 
                create_mode,
                lgd_block_mc_code AS group_code,
                COUNT(1) AS count,
                SUM(total_family_members) AS total_members
            FROM dbt_apy.families
            WHERE next_level_role_id > 0
              AND lgd_district_code = ?
              AND lgd_block_mc_code IS NOT NULL 
              AND is_deleted = false
            GROUP BY create_mode, lgd_block_mc_code
        ";

        // Query 2: APY applicant counts from dbt_apy.family_members
        $apySql = "
            SELECT 
                create_mode,
                lgd_block_mc_code AS group_code,
                COUNT(1) AS applied_apy_count
            FROM dbt_apy.family_members
            WHERE applying_for_annapurna_bhandar = true
              AND next_level_role_id > 0
              AND lgd_district_code = ? 
              AND is_deleted = false
            GROUP BY create_mode, lgd_block_mc_code
        ";

        $rawRows = [];
        $apyRows = [];
        try {
            $rawRows = DB::connection($conn)->select($sql, [$districtId]);
            $apyRows = DB::connection($conn)->select($apySql, [$districtId]);
        } catch (\Exception $e) {
             $this->dispatch('toastr', ['type' => 'error', 'message' => $e->getMessage()]);
            // Log::error("AnnapurnaYojanaMIS Municipality: " . $e->getMessage());
        }

        $stats = $this->buildStats($rawRows, 'group_code');
        $this->mergeApyStats($stats, $apyRows, 'group_code');

        // Get municipality list from psql_mis
        $locations = [];
        try {
            $locations = DB::connection('psql_mis')->select(
                "SELECT lgd_code AS location_id, name AS location_name FROM public.municipalities WHERE subdivision_id = ? ORDER BY name",
                [$subdivisionId]
            );
        } catch (\Exception $e) {
             $this->dispatch('toastr', ['type' => 'error', 'message' => $e->getMessage()]);
            // Log::error("AnnapurnaYojanaMIS Municipality locations: " . $e->getMessage());
        }

        return $this->mergeStats($locations, $stats);
    }

    /**
     * GP-level report (Rural → Block selected).
     */
    private function getGPReport(int $blockId, int $districtId): array
    {
        $conn = $this->resolveConnections()[0];

        // Query 1: Family counts from dbt_apy.families
        $sql = "
            SELECT 
                create_mode,
                lgd_gp_ward_code AS group_code,
                COUNT(1) AS count,
                SUM(total_family_members) AS total_members
            FROM dbt_apy.families
            WHERE next_level_role_id > 0
              AND lgd_district_code = ?
              AND lgd_gp_ward_code IS NOT NULL 
              AND is_deleted = false
            GROUP BY create_mode, lgd_gp_ward_code
        ";

        // Query 2: APY applicant counts from dbt_apy.family_members
        $apySql = "
            SELECT 
                create_mode,
                lgd_gp_ward_code AS group_code,
                COUNT(1) AS applied_apy_count
            FROM dbt_apy.family_members
            WHERE applying_for_annapurna_bhandar = true
              AND next_level_role_id > 0
              AND lgd_district_code = ? 
              AND is_deleted = false
            GROUP BY create_mode, lgd_gp_ward_code
        ";

        $rawRows = [];
        $apyRows = [];
        try {
            $rawRows = DB::connection($conn)->select($sql, [$districtId]);
            $apyRows = DB::connection($conn)->select($apySql, [$districtId]);
        } catch (\Exception $e) {
             $this->dispatch('toastr', ['type' => 'error', 'message' => $e->getMessage()]);
            // Log::error("AnnapurnaYojanaMIS GP: " . $e->getMessage());
        }

        $stats = $this->buildStats($rawRows, 'group_code');
        $this->mergeApyStats($stats, $apyRows, 'group_code');

        // Get panchayat list from psql_mis
        $locations = [];
        try {
            $locations = DB::connection('psql_mis')->select(
                "SELECT lgd_code AS location_id, name AS location_name FROM public.panchayats WHERE block_id = ? ORDER BY name",
                [$blockId]
            );
        } catch (\Exception $e) {
             $this->dispatch('toastr', ['type' => 'error', 'message' => $e->getMessage()]);
            // Log::error("AnnapurnaYojanaMIS GP locations: " . $e->getMessage());
        }

        return $this->mergeStats($locations, $stats);
    }

    /**
     * Ward-level report (Urban → Municipality selected).
     */
    private function getWardReport(int $municipalityId, int $districtId): array
    {
        $conn = $this->resolveConnections()[0];

        // Query 1: Family counts from dbt_apy.families
        $sql = "
            SELECT 
                create_mode,
                lgd_gp_ward_code AS group_code,
                COUNT(1) AS count,
                SUM(total_family_members) AS total_members
            FROM dbt_apy.families
            WHERE next_level_role_id > 0
              AND lgd_district_code = ?
              AND lgd_gp_ward_code IS NOT NULL 
              AND is_deleted = false
            GROUP BY create_mode, lgd_gp_ward_code
        ";

        // Query 2: APY applicant counts from dbt_apy.family_members
        $apySql = "
            SELECT 
                create_mode,
                lgd_gp_ward_code AS group_code,
                COUNT(1) AS applied_apy_count
            FROM dbt_apy.family_members
            WHERE applying_for_annapurna_bhandar = true
              AND next_level_role_id > 0
              AND lgd_district_code = ?
              AND is_deleted = false
            GROUP BY create_mode, lgd_gp_ward_code
        ";

        $rawRows = [];
        $apyRows = [];
        try {
            $rawRows = DB::connection($conn)->select($sql, [$districtId]);
            $apyRows = DB::connection($conn)->select($apySql, [$districtId]);
        } catch (\Exception $e) {
             $this->dispatch('toastr', ['type' => 'error', 'message' => $e->getMessage()]);
            // Log::error("AnnapurnaYojanaMIS Ward: " . $e->getMessage());
        }

        $stats = $this->buildStats($rawRows, 'group_code');
        $this->mergeApyStats($stats, $apyRows, 'group_code');

        // Get ward list from psql_mis
        $locations = [];
        try {
            $locations = DB::connection('psql_mis')->select(
                "SELECT lgd_code AS location_id, name AS location_name FROM public.wards WHERE municipality_id = ? ORDER BY name",
                [$municipalityId]
            );
        } catch (\Exception $e) {
             $this->dispatch('toastr', ['type' => 'error', 'message' => $e->getMessage()]);
            // Log::error("AnnapurnaYojanaMIS Ward locations: " . $e->getMessage());
        }

        return $this->mergeStats($locations, $stats);
    }

    /**
     * Calculate column totals from report data.
     */
    private function calculateTotals(array $data): array
    {
        $totals = [
            'citizen_apps'        => 0,
            'citizen_members'     => 0,
            'citizen_applied_apy' => 0,
            'office_apps'         => 0,
            'office_members'      => 0,
            'office_applied_apy'  => 0,
            'total_apps'          => 0,
            'total_members'       => 0,
            'total_applied_apy'   => 0,
        ];

        foreach ($data as $row) {
            $totals['citizen_apps']        += (int) $row->citizen_apps;
            $totals['citizen_members']     += (int) $row->citizen_members;
            $totals['citizen_applied_apy'] += (int) ($row->citizen_applied_apy ?? 0);
            $totals['office_apps']         += (int) $row->office_apps;
            $totals['office_members']      += (int) $row->office_members;
            $totals['office_applied_apy']  += (int) ($row->office_applied_apy ?? 0);
            $totals['total_apps']          += (int) $row->total_apps;
            $totals['total_members']       += (int) $row->total_members;
            $totals['total_applied_apy']   += (int) ($row->total_applied_apy ?? 0);
        }

        return $totals;
    }

    /**
     * Get the location level label for the table header.
     */
    public function getLocationLabel(): string
    {
        return match ($this->reportLevel) {
            'state'            => 'District',
            'block-subdivision' => 'Block / Sub-Division',
            'block'            => 'Block',
            'subdivision'      => 'Sub-Division',
            'municipality'     => 'Municipality',
            'gp'               => 'Gram Panchayat',
            'ward'             => 'Ward',
            'gp_ward_selected' => $this->rural_urban == 2 ? 'Gram Panchayat' : 'Ward',
            default            => 'Location',
        };
    }

    /**
     * Export the MIS report data to Excel.
     */
    public function exportExcel()
    {
        if (empty($this->reportData)) {
            return;
        }

        $locationLabel = $this->getLocationLabel();

        $headings = [
            'Sl. No.',
            $locationLabel,
            'Applications (Citizen Portal)',
            'Members (Citizen Portal)',
            'Applied APY (Citizen Portal)',
            'Applications (Office Portal)',
            'Members (Office Portal)',
            'Applied APY (Office Portal)',
            'Total Applications',
            'Total Members',
            'Total Applied APY',
        ];

        $exportData = collect($this->reportData)->map(function ($row, $index) use ($locationLabel) {
            return [
                'Sl. No.'                          => $index + 1,
                $locationLabel                     => $row->location_name,
                'Applications (Citizen Portal)'    => (int) $row->citizen_apps,
                'Members (Citizen Portal)'         => (int) $row->citizen_members,
                'Applied APY (Citizen Portal)'     => (int) ($row->citizen_applied_apy ?? 0),
                'Applications (Office Portal)'     => (int) $row->office_apps,
                'Members (Office Portal)'          => (int) $row->office_members,
                'Applied APY (Office Portal)'      => (int) ($row->office_applied_apy ?? 0),
                'Total Applications'               => (int) $row->total_apps,
                'Total Members'                    => (int) $row->total_members,
                'Total Applied APY'                => (int) ($row->total_applied_apy ?? 0),
            ];
        });

        // Totals row
        if (! empty($this->totals)) {
            $exportData->push([
                'Sl. No.'                          => '',
                $locationLabel                     => 'Grand Total:',
                'Applications (Citizen Portal)'    => (int) $this->totals['citizen_apps'],
                'Members (Citizen Portal)'         => (int) $this->totals['citizen_members'],
                'Applied APY (Citizen Portal)'     => (int) $this->totals['citizen_applied_apy'],
                'Applications (Office Portal)'     => (int) $this->totals['office_apps'],
                'Members (Office Portal)'          => (int) $this->totals['office_members'],
                'Applied APY (Office Portal)'      => (int) $this->totals['office_applied_apy'],
                'Total Applications'               => (int) $this->totals['total_apps'],
                'Total Members'                    => (int) $this->totals['total_members'],
                'Total Applied APY'                => (int) $this->totals['total_applied_apy'],
            ]);
        }

        $filename = 'family_level_data_collection_mis_'
            . strtolower(str_replace([' ', '/'], '_', $locationLabel))
            . '_' . now()->format('Ymd_His') . '.xlsx';

        return Excel::download(
            new DynamicTableExport($exportData, $headings),
            $filename
        );
    }

    public function render()
    {
        return view('livewire.annapurna-yojana-m-i-s', [
            'locationLabel' => $this->getLocationLabel(),
        ]);
    }
}

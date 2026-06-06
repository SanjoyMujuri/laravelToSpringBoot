<?php

namespace App\Livewire;

use App\Exports\DynamicTableExport;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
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

    public $conn = null;

    public string $entry_by = 'All';

    // ── Computed level for query selection ────────────────────────────────
    // Levels: 'state' → 'district' → 'block'/'subdivision' → 'gp'/'municipality' → 'ward'
    public string $reportLevel = 'state';

    public ?int $selectedLocationId = null;

    public ?string $selectedLocationName = null;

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
            $this->district_id = $filters['district_id'] ?? null;
            $this->rural_urban = $filters['rural_urban'] ?? null;
            $this->subdivision_id = $filters['subdivision_id'] ?? null;
            $this->blockurban = $filters['blockurban'] ?? null;
            $this->gp_ward = $filters['gp_ward'] ?? null;

            if (isset($filters['entry_by'])) {
                $this->entry_by = $filters['entry_by'];
            }

            $this->determineLevel();
            $this->loadReport();
        } finally {
            $this->dispatch('hideLoader');
        }
    }

    public function mount()
    {
        // MIS report always uses the dedicated 'psql_mis' connection
        $this->conn = 'psql_mis';

        // Populate session-based default LGD filters (safe: skip if keys are absent)
        $select_lgd = session('lgd_session');

        if (! empty($select_lgd['district_id'])) {
            $this->district_id = (int) Crypt::decryptString($select_lgd['district_id']);
        }

        if (! empty($select_lgd['block_id'])) {
            $this->blockurban = (int) Crypt::decryptString($select_lgd['block_id']);
            $this->rural_urban = 2;
        }

        if (! empty($select_lgd['subdivision_id'])) {
            $this->subdivision_id = (int) Crypt::decryptString($select_lgd['subdivision_id']);
            $this->rural_urban = 1;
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
            // GP/Ward selected → no further drill down, show at gp/ward level itself
            $this->reportLevel = 'gp_ward_selected';
        } elseif ($this->blockurban && $this->rural_urban == 1) {
            // Municipality selected → show Wards
            $this->reportLevel = 'ward';
        } elseif ($this->blockurban && $this->rural_urban == 2) {
            // Block selected → show GPs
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
            // Only District selected → show Blocks (default to block level)
            $this->reportLevel = 'block-subdivision';
        } else {
            // Nothing selected → show Districts (State level)
            $this->reportLevel = 'state';
        }
    }

    /**
     * Load the MIS report data based on current level.
     */
    public function loadReport(): void
    {
        $this->reportData = [];
        $this->totals = [];
        $this->showReport = true;
        $this->reportGeneratedAt = now()->format('l jS F Y h:i:s A');

        $conn = $this->conn;

        if ($this->entry_by == 'Citizen') {
            $reportOn = 'Citizen';
        } elseif ($this->entry_by == 'Office') {
            $reportOn = 'Office';
        } else {
            $reportOn = 'All-(Office+Citizen)';
        }

        switch ($this->reportLevel) {
            case 'state':
                $this->reportHeading = config('jblbConf.headLine') . ' MIS — District Wise Report-' . $reportOn;
                $this->reportData = $this->getDistrictReport($conn);
                break;

            case 'block-subdivision':
                $this->reportHeading = config('jblbConf.headLine') . ' MIS — Block & Subdivision Wise Report-' . $reportOn;
                $this->reportData = $this->getBlockSubdivisionReport($conn, $this->district_id);
                break;

            case 'block':
                $this->reportHeading = config('jblbConf.headLine') . ' MIS — Block Wise Report-' . $reportOn;
                $this->reportData = $this->getBlockReport($conn, $this->district_id);
                break;

            case 'subdivision':
                $this->reportHeading = config('jblbConf.headLine') . ' MIS — Sub-Division Wise Report-' . $reportOn;
                $this->reportData = $this->getSubdivisionReport($conn, $this->district_id);
                break;

            case 'municipality':
                $this->reportHeading = config('jblbConf.headLine') . ' MIS — Municipality Wise Report — Based on Applicant Contact Details-' . $reportOn;
                $this->reportData = $this->getMunicipalityReport($conn, $this->subdivision_id, $this->district_id);
                break;

            case 'gp':
                $this->reportHeading = config('jblbConf.headLine') . ' MIS — Gram Panchayat Wise Report — Based on Applicant Contact Details-' . $reportOn;
                $this->reportData = $this->getGPReport($conn, $this->blockurban, $this->district_id);
                break;

            case 'ward':
                $this->reportHeading = config('jblbConf.headLine') . ' MIS — Ward Wise Report — Based on Applicant Contact Details-' . $reportOn;
                $this->reportData = $this->getWardReport($conn, $this->blockurban, $this->district_id);
                break;

            case 'gp_ward_selected':
                $this->reportHeading = config('jblbConf.headLine') . ' MIS — Location Summary — Based on Applicant Contact Details-' . $reportOn;
                // Show the same level data based on rural/urban
                if ($this->rural_urban == 2) {
                    $this->reportData = $this->getGPReport($conn, $this->blockurban, $this->district_id);
                } else {
                    $this->reportData = $this->getWardReport($conn, $this->blockurban, $this->district_id);
                }
                break;
        }

        // Calculate totals
        $this->totals = $this->calculateTotals($this->reportData);
    }



    private function getEntryByCondition(): string
    {
        if ($this->entry_by === 'Citizen') {
            return " AND f.create_mode = 'C'";
        } elseif ($this->entry_by === 'Office') {
            return " AND (f.create_mode in ('O','o'))";
        }
        return "";
    }

    private function getLgdSessionCondition(): string
    {
        $condition = "";
        $selectLgd = session('lgd_session');
        
        if (! empty($selectLgd['district_id'])) {
            $districtId = (int) Crypt::decryptString($selectLgd['district_id']);
            $condition .= " AND f.created_by_dist_code = " . $districtId;
        }

        if (! empty($selectLgd['block_id'])) {
            $blockId = (int) Crypt::decryptString($selectLgd['block_id']);
            $condition .= " AND f.created_by_local_body_code = " . $blockId;
        }

        if (! empty($selectLgd['subdivision_id'])) {
            $subdivId = (int) Crypt::decryptString($selectLgd['subdivision_id']);
            $condition .= " AND f.created_by_local_body_code = " . $subdivId;
        }
        
        return $condition;
    }

    /**
     * District-level report (State view)
     */
    private function getDistrictReport($conn): array
    {
        $sql = "
            SELECT
                A.location_id,
                A.location_name,
                COALESCE(app.f_total,0)    AS f_total,
                COALESCE(app.fm_total,0)   AS fm_total,
                COALESCE(app.f_d_total,0)  AS f_d_total,
                COALESCE(app.fm_d_total,0) AS fm_d_total,
                COALESCE(app.fm_e_total,0) AS fm_e_total,
                COALESCE(app.fm_v_total,0) AS fm_v_total,
                COALESCE(app.fm_a_total,0) AS fm_a_total,
                COALESCE(app.fm_r_total,0) AS fm_r_total
            FROM
            (
                SELECT lgd_code AS location_id, name AS location_name
                FROM public.districts
            ) AS A
            LEFT JOIN
            (
                SELECT
                    fm.created_by_dist_code,
                    COUNT(DISTINCT f.id) FILTER (WHERE f.next_level_role_id = 10 AND fm.next_level_role_id = 10) AS f_total,
                    COUNT(fm.id) FILTER (WHERE f.next_level_role_id = 10 AND fm.next_level_role_id = 10) AS fm_total,

                    COUNT(DISTINCT f.id) FILTER (WHERE f.next_level_role_id = 0 AND fm.next_level_role_id = 0) AS f_d_total,
                    COUNT(fm.id) FILTER (WHERE f.next_level_role_id = 0 AND fm.next_level_role_id = 0) AS fm_d_total,

                    COUNT(fm.id) FILTER (WHERE f.next_level_role_id = 10 AND fm.applying_for_annapurna_bhandar = TRUE AND fm.gender = 'F'
                        AND fm.next_level_role_id = 10) AS fm_e_total,
                    COUNT(fm.id) FILTER (WHERE f.next_level_role_id = 20 AND fm.applying_for_annapurna_bhandar = TRUE AND fm.next_level_role_id = 20) AS fm_v_total,
                    COUNT(fm.id) FILTER (WHERE f.next_level_role_id = 20 AND fm.next_level_role_id = 30) AS fm_a_total,
                    COUNT(fm.id) FILTER (WHERE (f.next_level_role_id < 0 ) OR (f.next_level_role_id in (10,20) and fm.next_level_role_id < 0 )) AS fm_r_total
                FROM dbt_apy.families f INNER JOIN dbt_apy.family_members fm ON fm.family_id = f.id
                WHERE 1=1 " . $this->getEntryByCondition() . $this->getLgdSessionCondition() . "
                GROUP BY fm.created_by_dist_code
            ) app ON app.created_by_dist_code = A.location_id::integer
            ORDER BY A.location_name
        ";

        return DB::connection($conn)->select($sql);
    }

    /**
     * Block-level report
     */
    private function getBlockReport($conn, $districtId): array
    {
        $sql = "
            SELECT
                A.location_id,
                A.location_name,
                COALESCE(app.f_total,0)    AS f_total,
                COALESCE(app.fm_total,0)   AS fm_total,
                COALESCE(app.f_d_total,0)  AS f_d_total,
                COALESCE(app.fm_d_total,0) AS fm_d_total,
                COALESCE(app.fm_e_total,0) AS fm_e_total,
                COALESCE(app.fm_v_total,0) AS fm_v_total,
                COALESCE(app.fm_a_total,0) AS fm_a_total,
                COALESCE(app.fm_r_total,0) AS fm_r_total
            FROM
            (
                SELECT lgd_code AS location_id, name AS location_name
                FROM public.blocks WHERE district_id = ?
            ) AS A
            LEFT JOIN
            (
                SELECT
                    fm.created_by_local_body_code,
                    COUNT(DISTINCT f.id) FILTER (WHERE f.next_level_role_id = 10 AND fm.next_level_role_id = 10) AS f_total,
                    COUNT(fm.id) FILTER (WHERE f.next_level_role_id = 10 AND fm.next_level_role_id = 10) AS fm_total,

                    COUNT(DISTINCT f.id) FILTER (WHERE f.next_level_role_id = 0 AND fm.next_level_role_id = 0) AS f_d_total,
                    COUNT(fm.id) FILTER (WHERE f.next_level_role_id = 0 AND fm.next_level_role_id = 0) AS fm_d_total,

                    COUNT(fm.id) FILTER (WHERE f.next_level_role_id = 10 AND fm.applying_for_annapurna_bhandar = TRUE AND fm.gender = 'F'
                        AND fm.next_level_role_id = 10) AS fm_e_total,
                    COUNT(fm.id) FILTER (WHERE f.next_level_role_id = 20 AND fm.applying_for_annapurna_bhandar = TRUE AND fm.next_level_role_id = 20) AS fm_v_total,
                    COUNT(fm.id) FILTER (WHERE f.next_level_role_id = 20 AND fm.next_level_role_id = 30) AS fm_a_total,
                    COUNT(fm.id) FILTER (WHERE (f.next_level_role_id < 0 ) OR (f.next_level_role_id in (10,20) and fm.next_level_role_id < 0 )) AS fm_r_total
                FROM dbt_apy.families f INNER JOIN dbt_apy.family_members fm ON fm.family_id = f.id
                WHERE fm.created_by_dist_code = ?
                " . $this->getEntryByCondition() . $this->getLgdSessionCondition() . "
                GROUP BY fm.created_by_local_body_code
            ) app ON app.created_by_local_body_code = A.location_id::integer
            ORDER BY A.location_name
        ";

        return DB::connection($conn)->select($sql, [$districtId, $districtId]);
    }

    /**
     * Block & Sub-Division-level report merged (when only District is selected)
     */
    private function getBlockSubdivisionReport($conn, $districtId): array
    {
        $sql = "
            SELECT
                A.location_id,
                A.location_name,
                COALESCE(app.f_total,0)    AS f_total,
                COALESCE(app.fm_total,0)   AS fm_total,
                COALESCE(app.f_d_total,0)  AS f_d_total,
                COALESCE(app.fm_d_total,0) AS fm_d_total,
                COALESCE(app.fm_e_total,0) AS fm_e_total,
                COALESCE(app.fm_v_total,0) AS fm_v_total,
                COALESCE(app.fm_a_total,0) AS fm_a_total,
                COALESCE(app.fm_r_total,0) AS fm_r_total
            FROM
            (
                SELECT lgd_code AS location_id, name || ' (Block)' AS location_name
                FROM public.blocks WHERE district_id = ?
                UNION ALL
                SELECT lgd_code AS location_id, name || ' (Sub-Division)' AS location_name
                FROM public.subdivisions WHERE district_id = ?
            ) AS A
            LEFT JOIN
            (
                SELECT
                    fm.created_by_local_body_code,
                    COUNT(DISTINCT f.id) FILTER (WHERE f.next_level_role_id = 10 AND fm.next_level_role_id = 10) AS f_total,
                    COUNT(fm.id) FILTER (WHERE f.next_level_role_id = 10 AND fm.next_level_role_id = 10) AS fm_total,

                    COUNT(DISTINCT f.id) FILTER (WHERE f.next_level_role_id = 0 AND fm.next_level_role_id = 0) AS f_d_total,
                    COUNT(fm.id) FILTER (WHERE f.next_level_role_id = 0 AND fm.next_level_role_id = 0) AS fm_d_total,

                    COUNT(fm.id) FILTER (WHERE f.next_level_role_id = 10 AND fm.applying_for_annapurna_bhandar = TRUE AND fm.gender = 'F'
                        AND fm.next_level_role_id = 10) AS fm_e_total,
                    COUNT(fm.id) FILTER (WHERE f.next_level_role_id = 20 AND fm.applying_for_annapurna_bhandar = TRUE AND fm.next_level_role_id = 20) AS fm_v_total,
                    COUNT(fm.id) FILTER (WHERE f.next_level_role_id = 20 AND fm.next_level_role_id = 30) AS fm_a_total,
                    COUNT(fm.id) FILTER (WHERE (f.next_level_role_id < 0 ) OR (f.next_level_role_id in (10,20) and fm.next_level_role_id < 0 )) AS fm_r_total
                FROM dbt_apy.families f INNER JOIN dbt_apy.family_members fm ON fm.family_id = f.id
                WHERE fm.created_by_dist_code = ?
                " . $this->getEntryByCondition() . $this->getLgdSessionCondition() . "
                GROUP BY fm.created_by_local_body_code
            ) app ON app.created_by_local_body_code = A.location_id::integer
            ORDER BY A.location_name
        ";
        // dd($sql);

        return DB::connection($conn)->select($sql, [$districtId, $districtId, $districtId]);
    }

    /**
     * Sub-Division-level report
     */
    private function getSubdivisionReport($conn, $districtId): array
    {
        $sql = "
            SELECT
                A.location_id,
                A.location_name,
                COALESCE(app.f_total,0)    AS f_total,
                COALESCE(app.fm_total,0)   AS fm_total,
                COALESCE(app.f_d_total,0)  AS f_d_total,
                COALESCE(app.fm_d_total,0) AS fm_d_total,
                COALESCE(app.fm_e_total,0) AS fm_e_total,
                COALESCE(app.fm_v_total,0) AS fm_v_total,
                COALESCE(app.fm_a_total,0) AS fm_a_total,
                COALESCE(app.fm_r_total,0) AS fm_r_total
            FROM
            (
                SELECT lgd_code AS location_id, name AS location_name
                FROM public.subdivisions WHERE district_id = ?
            ) AS A
            LEFT JOIN
            (
                SELECT
                    fm.created_by_local_body_code,
                    COUNT(DISTINCT f.id) FILTER (WHERE f.next_level_role_id = 10 AND fm.next_level_role_id = 10) AS f_total,
                    COUNT(fm.id) FILTER (WHERE f.next_level_role_id = 10 AND fm.next_level_role_id = 10) AS fm_total,

                    COUNT(DISTINCT f.id) FILTER (WHERE f.next_level_role_id = 0 AND fm.next_level_role_id = 0) AS f_d_total,
                    COUNT(fm.id) FILTER (WHERE f.next_level_role_id = 0 AND fm.next_level_role_id = 0) AS fm_d_total,

                    COUNT(fm.id) FILTER (WHERE f.next_level_role_id = 10 AND fm.applying_for_annapurna_bhandar = TRUE AND fm.gender = 'F'
                        AND fm.next_level_role_id = 10) AS fm_e_total,
                    COUNT(fm.id) FILTER (WHERE f.next_level_role_id = 20 AND fm.applying_for_annapurna_bhandar = TRUE AND fm.next_level_role_id = 20) AS fm_v_total,
                    COUNT(fm.id) FILTER (WHERE f.next_level_role_id = 20 AND fm.next_level_role_id = 30) AS fm_a_total,
                    COUNT(fm.id) FILTER (WHERE (f.next_level_role_id < 0 ) OR (f.next_level_role_id in (10,20) and fm.next_level_role_id < 0 )) AS fm_r_total
                FROM dbt_apy.families f INNER JOIN dbt_apy.family_members fm ON fm.family_id = f.id
                WHERE fm.created_by_dist_code = ?
                " . $this->getEntryByCondition() . $this->getLgdSessionCondition() . "
                GROUP BY fm.created_by_local_body_code
            ) app ON app.created_by_local_body_code = A.location_id::integer
            ORDER BY A.location_name
        ";

        return DB::connection($conn)->select($sql, [$districtId, $districtId]);
    }

    /**
     * Municipality-level report
     */
    private function getMunicipalityReport($conn, $subdivisionId, $districtId): array
    {
        $sql = "
            SELECT
                A.location_id,
                A.location_name,
                COALESCE(app.f_total,0)    AS f_total,
                COALESCE(app.fm_total,0)   AS fm_total,
                COALESCE(app.f_d_total,0)  AS f_d_total,
                COALESCE(app.fm_d_total,0) AS fm_d_total,
                COALESCE(app.fm_e_total,0) AS fm_e_total,
                COALESCE(app.fm_v_total,0) AS fm_v_total,
                COALESCE(app.fm_a_total,0) AS fm_a_total,
                COALESCE(app.fm_r_total,0) AS fm_r_total
            FROM
            (
                SELECT lgd_code AS location_id, name AS location_name
                FROM public.municipalities WHERE subdivision_id = ?
            ) AS A
            LEFT JOIN
            (
                SELECT
                    fm.lgd_block_mc_code,
                    COUNT(DISTINCT f.id) FILTER (WHERE f.next_level_role_id = 10 AND fm.next_level_role_id = 10) AS f_total,
                    COUNT(fm.id) FILTER (WHERE f.next_level_role_id = 10 AND fm.next_level_role_id = 10) AS fm_total,

                    COUNT(DISTINCT f.id) FILTER (WHERE f.next_level_role_id = 0 AND fm.next_level_role_id = 0) AS f_d_total,
                    COUNT(fm.id) FILTER (WHERE f.next_level_role_id = 0 AND fm.next_level_role_id = 0) AS fm_d_total,

                    COUNT(fm.id) FILTER (WHERE f.next_level_role_id = 10 AND fm.applying_for_annapurna_bhandar = TRUE AND fm.gender = 'F'
                        AND fm.next_level_role_id = 10) AS fm_e_total,
                    COUNT(fm.id) FILTER (WHERE f.next_level_role_id = 20 AND fm.applying_for_annapurna_bhandar = TRUE AND fm.next_level_role_id = 20) AS fm_v_total,
                    COUNT(fm.id) FILTER (WHERE f.next_level_role_id = 20 AND fm.next_level_role_id = 30) AS fm_a_total,
                    COUNT(fm.id) FILTER (WHERE (f.next_level_role_id < 0 ) OR (f.next_level_role_id in (10,20) and fm.next_level_role_id < 0 )) AS fm_r_total
                FROM dbt_apy.families f INNER JOIN dbt_apy.family_members fm ON fm.family_id = f.id
                WHERE fm.lgd_district_code = ?
                " . $this->getEntryByCondition() . $this->getLgdSessionCondition() . "
                GROUP BY fm.lgd_block_mc_code
            ) app ON app.lgd_block_mc_code = A.location_id::integer
            ORDER BY A.location_name
        ";

        return DB::connection($conn)->select($sql, [$subdivisionId, $districtId]);
    }

    /**
     * GP-level report (Rural)
     */
    private function getGPReport($conn, $blockId, $districtId): array
    {
        $sql = "
            SELECT
                A.location_id,
                A.location_name,
                COALESCE(app.f_total,0)    AS f_total,
                COALESCE(app.fm_total,0)   AS fm_total,
                COALESCE(app.f_d_total,0)  AS f_d_total,
                COALESCE(app.fm_d_total,0) AS fm_d_total,
                COALESCE(app.fm_e_total,0) AS fm_e_total,
                COALESCE(app.fm_v_total,0) AS fm_v_total,
                COALESCE(app.fm_a_total,0) AS fm_a_total,
                COALESCE(app.fm_r_total,0) AS fm_r_total
            FROM
            (
                SELECT lgd_code AS location_id, name AS location_name
                FROM public.panchayats WHERE block_id = ?
            ) AS A
            LEFT JOIN
            (
                SELECT
                    fm.lgd_gp_ward_code,
                    COUNT(DISTINCT f.id) FILTER (WHERE f.next_level_role_id = 10 AND fm.next_level_role_id = 10) AS f_total,
                    COUNT(fm.id) FILTER (WHERE f.next_level_role_id = 10 AND fm.next_level_role_id = 10) AS fm_total,

                    COUNT(DISTINCT f.id) FILTER (WHERE f.next_level_role_id = 0 AND fm.next_level_role_id = 0) AS f_d_total,
                    COUNT(fm.id) FILTER (WHERE f.next_level_role_id = 0 AND fm.next_level_role_id = 0) AS fm_d_total,

                    COUNT(fm.id) FILTER (WHERE f.next_level_role_id = 10 AND fm.applying_for_annapurna_bhandar = TRUE AND fm.gender = 'F'
                        AND fm.next_level_role_id = 10) AS fm_e_total,
                    COUNT(fm.id) FILTER (WHERE f.next_level_role_id = 20 AND fm.applying_for_annapurna_bhandar = TRUE AND fm.next_level_role_id = 20) AS fm_v_total,
                    COUNT(fm.id) FILTER (WHERE f.next_level_role_id = 20 AND fm.next_level_role_id = 30) AS fm_a_total,
                    COUNT(fm.id) FILTER (WHERE (f.next_level_role_id < 0 ) OR (f.next_level_role_id in (10,20) and fm.next_level_role_id < 0 )) AS fm_r_total
                FROM dbt_apy.families f INNER JOIN dbt_apy.family_members fm ON fm.family_id = f.id
                WHERE fm.lgd_district_code = ? AND fm.lgd_block_mc_code = ?
                " . $this->getEntryByCondition() . $this->getLgdSessionCondition() . "
                GROUP BY fm.lgd_gp_ward_code
            ) app ON app.lgd_gp_ward_code = A.location_id::integer
            ORDER BY A.location_name
        ";

        return DB::connection($conn)->select($sql, [$blockId, $districtId, $blockId]);
    }

    /**
     * Ward-level report (Urban)
     */
    private function getWardReport($conn, $municipalityId, $districtId): array
    {
        $sql = "
            SELECT
                A.location_id,
                A.location_name,
                COALESCE(app.f_total,0)    AS f_total,
                COALESCE(app.fm_total,0)   AS fm_total,
                COALESCE(app.f_d_total,0)  AS f_d_total,
                COALESCE(app.fm_d_total,0) AS fm_d_total,
                COALESCE(app.fm_e_total,0) AS fm_e_total,
                COALESCE(app.fm_v_total,0) AS fm_v_total,
                COALESCE(app.fm_a_total,0) AS fm_a_total,
                COALESCE(app.fm_r_total,0) AS fm_r_total
            FROM
            (
                SELECT lgd_code AS location_id, name AS location_name
                FROM public.wards WHERE municipality_id = ?
            ) AS A
            LEFT JOIN
            (
                SELECT
                    fm.created_by_dist_code,
                    COUNT(DISTINCT f.id) FILTER (WHERE f.next_level_role_id = 10 AND fm.next_level_role_id = 10) AS f_total,
                    COUNT(fm.id) FILTER (WHERE f.next_level_role_id = 10 AND fm.next_level_role_id = 10) AS fm_total,

                    COUNT(DISTINCT f.id) FILTER (WHERE f.next_level_role_id = 0 AND fm.next_level_role_id = 0) AS f_d_total,
                    COUNT(fm.id) FILTER (WHERE f.next_level_role_id = 0 AND fm.next_level_role_id = 0) AS fm_d_total,

                    COUNT(fm.id) FILTER (WHERE f.next_level_role_id = 10 AND fm.applying_for_annapurna_bhandar = TRUE AND fm.gender = 'F' AND fm.next_level_role_id = 10) AS fm_e_total,
                    COUNT(fm.id) FILTER (WHERE f.next_level_role_id = 20 AND fm.applying_for_annapurna_bhandar = TRUE AND fm.next_level_role_id = 20) AS fm_v_total,
                    COUNT(fm.id) FILTER (WHERE f.next_level_role_id = 20 AND fm.next_level_role_id = 30) AS fm_a_total,
                    COUNT(fm.id) FILTER (WHERE (f.next_level_role_id < 0 ) OR (f.next_level_role_id in (10,20) and fm.next_level_role_id < 0 )) AS fm_r_total
                FROM dbt_apy.families f INNER JOIN dbt_apy.family_members fm ON fm.family_id = f.id
                WHERE fm.lgd_district_code = ? AND fm.lgd_block_mc_code = ?
                " . $this->getEntryByCondition() . $this->getLgdSessionCondition() . "
                GROUP BY fm.created_by_dist_code
            ) app ON app.created_by_dist_code = A.location_id::integer
            ORDER BY A.location_name
        ";

        return DB::connection($conn)->select($sql, [$municipalityId, $districtId, $municipalityId]);
    }

    /**
     * Calculate column totals from report data.
     */
    private function calculateTotals(array $data): array
    {
        $totals = [
            'f_total' => 0,
            'fm_total' => 0,
            'f_d_total' => 0,
            'fm_d_total' => 0,
            'fm_e_total' => 0,
            'fm_v_total' => 0,
            'fm_a_total' => 0,
            'fm_r_total' => 0,
        ];

        foreach ($data as $row) {
            $totals['f_total'] += (int) $row->f_total;
            $totals['fm_total'] += (int) $row->fm_total;

            $totals['f_d_total'] += (int) $row->f_d_total;
            $totals['fm_d_total'] += (int) $row->fm_d_total;

            $totals['fm_e_total'] += (int) $row->fm_e_total;
            $totals['fm_v_total'] += (int) $row->fm_v_total;
            $totals['fm_a_total'] += (int) $row->fm_a_total;
            $totals['fm_r_total'] += (int) $row->fm_r_total;
        }

        return $totals;
    }

    /**
     * Get the location level label for the table header.
     */
    public function getLocationLabel(): string
    {
        return match ($this->reportLevel) {
            'state' => 'District',
            'block-subdivision' => 'Block / Sub-Division',
            'block' => 'Block',
            'subdivision' => 'Sub-Division',
            'municipality' => 'Municipality',
            'gp' => 'Gram Panchayat',
            'ward' => 'Ward',
            'gp_ward_selected' => $this->rural_urban == 2 ? 'Gram Panchayat' : 'Ward',
            default => 'Location',
        };
    }

    /**
     * Export the MIS report data to Excel.
     */
    public function exportExcel()
    {
        if (empty($this->conn)) {
            $this->conn = 'psql_mis';
        }
        $this->determineLevel();
        $this->loadReport();

        if (empty($this->reportData)) {
            return;
        }

        $locationLabel = $this->getLocationLabel();

        // Map data for export
        $exportData = collect($this->reportData)->map(function ($row, $index) use ($locationLabel) {
            return [
                'Sl. No.' => $index + 1,
                $locationLabel => $row->location_name,
                'Draft: Total Family' => (int) $row->f_d_total,
                'Draft: Total Family Members' => (int) $row->fm_d_total,
                'Submitted: Total Family' => (int) $row->f_total,
                'Submitted: Total Family Members' => (int) $row->fm_total,
                'Verified' => (int) $row->fm_v_total,
                'Approved' => (int) $row->fm_a_total,
                'Rejected' => (int) $row->fm_r_total,
            ];
        });

        // Add Totals row
        if (! empty($this->totals)) {
            $exportData->push([
                'Sl. No.' => '',
                $locationLabel => 'Total =>',
                'Draft: Total Family' => (int) $this->totals['f_d_total'],
                'Draft: Total Family Members' => (int) $this->totals['fm_d_total'],
                'Submitted: Total Family' => (int) $this->totals['f_total'],
                'Submitted: Total Family Members' => (int) $this->totals['fm_total'],
                'Verified' => (int) $this->totals['fm_v_total'],
                'Approved' => (int) $this->totals['fm_a_total'],
                'Rejected' => (int) $this->totals['fm_r_total'],
            ]);
        }

        $headings = [
            'Sl. No.',
            $locationLabel,
            'Draft: Total Family',
            'Draft: Total Family Members',
            'Submitted: Total Family',
            'Submitted: Total Family Members',
            'Verified',
            'Approved',
            'Rejected',
        ];

        $filename = 'family_level_data_collection_mis_' . strtolower(str_replace([' ', '/'], '_', $locationLabel)) . '_' . now()->format('Ymd_His') . '.xlsx';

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

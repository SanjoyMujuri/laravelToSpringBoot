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

class AppStatusMIS extends Component
{
    public $district_id    = null;
    public $rural_urban    = null;   // 1 = Urban · 2 = Rural
    public $subdivision_id = null;
    public $blockurban     = null;
    public $gp_ward        = null;

    public string  $reportLevel       = 'state';
    public array   $reportData        = [];
    public array   $totals            = [];
    public bool    $showReport        = false;
    public ?string $reportHeading     = null;
    public ?string $reportGeneratedAt = null;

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
        $this->dispatch('showLoader');
        try {
            $this->district_id    = $filters['district_id']    ?? null;
            $this->rural_urban    = $filters['rural_urban']    ?? null;
            $this->subdivision_id = $filters['subdivision_id'] ?? null;
            $this->blockurban     = $filters['blockurban']     ?? null;
            $this->gp_ward        = $filters['gp_ward']        ?? null;

            $this->applySessionLgd();
            $this->determineLevel();
            $this->loadReport();
        } finally {
            $this->dispatch('hideLoader');
        }
    }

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

    private function resolveConnections(): array
    {
        if ($this->reportLevel === 'state') {
            return ['zone1_read', 'zone2_read'];
        }

        if ($this->district_id) {
            try {
                return [ZoneDB::getReadConnection((int) $this->district_id)];
            } catch (\Exception $e) {
                Log::error('AppStatusMIS ZoneDB: ' . $e->getMessage());
            }
        }

        return ['zone1_read', 'zone2_read'];
    }

    public function loadReport(): void
    {
        $this->reportData        = [];
        $this->totals            = [];
        $this->showReport        = true;
        $this->reportGeneratedAt = now()->format('l jS F Y h:i:s A');

        $prefix = config('jblbConf.headLine') . ' Application Status MIS';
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

    private function buildFamiliesSql(string $groupCol, string $extraWhere = ''): string
    {
        $where = $extraWhere ? "AND {$extraWhere}" : '';

        return "
            SELECT
                {$groupCol} AS group_code,
                COUNT(1) FILTER (WHERE next_level_role_id = 10) AS enq_pending,
                COUNT(1) FILTER (WHERE next_level_role_id = 15) AS enq_done_ver_pending
            FROM dbt_apy.families
            WHERE is_deleted = false {$where}
            GROUP BY {$groupCol}
        ";
    }
    private function buildMembersSql(string $groupCol, string $extraWhere = ''): string
    {
        $where = $extraWhere ? "AND {$extraWhere}" : '';

        return "
            SELECT
                {$groupCol} AS group_code,
                COUNT(1) FILTER (WHERE next_level_role_id = 15 AND applying_for_annapurna_bhandar = true) AS enq_done_for_ay,
                COUNT(1) FILTER (WHERE next_level_role_id = 20) AS ver_done_app_pending,
                COUNT(1) FILTER (WHERE next_level_role_id = 30) AS approved
            FROM dbt_apy.family_members
            WHERE is_deleted = false {$where}
            GROUP BY {$groupCol}
        ";
    }

    private function runAcrossConnections(string $sql, array $bindings, array $connections): array
    {
        $results = [];
        foreach ($connections as $conn) {
            try {
                // dump([
                //     'connection' => $conn,
                //     'sql' => $sql,
                //     'bindings' => $bindings
                // ]);
                // Log::info("AppStatusMIS Query Run [{$conn}]: " . $sql . " with bindings: " . json_encode($bindings));
                $rows = DB::connection($conn)->select($sql, $bindings);
                if (is_array($rows)) {
                    $results = array_merge($results, $rows);
                }
            } catch (\Exception $e) {
                Log::error("AppStatusMIS [{$conn}]: " . $e->getMessage());
            }
        }
        return $results;
    }

    private function runOnConnection(string $conn, string $sql, array $bindings): array
    {
        try {
            // dump([
            //     'connection' => $conn,
            //     'sql' => $sql,
            //     'bindings' => $bindings
            // ]);
            // Log::info("AppStatusMIS Query Run [{$conn}]: " . $sql . " with bindings: " . json_encode($bindings));
            return DB::connection($conn)->select($sql, $bindings) ?: [];
        } catch (\Exception $e) {
            Log::error("AppStatusMIS [{$conn}]: " . $e->getMessage());
            return [];
        }
    }

    private function fetchAndMerge(
        array  $connections,
        string $groupCol,
        string $extraWhere = '',
        array  $bindings   = []
    ): array {
        $fSql  = $this->buildFamiliesSql($groupCol, $extraWhere);
        $fmSql = $this->buildMembersSql($groupCol, $extraWhere);

        // Run both queries (across connections for state, single for district-scoped)
        if (count($connections) > 1) {
            $fRows  = $this->runAcrossConnections($fSql,  $bindings, $connections);
            $fmRows = $this->runAcrossConnections($fmSql, $bindings, $connections);
        } else {
            $fRows  = $this->runOnConnection($connections[0], $fSql,  $bindings);
            $fmRows = $this->runOnConnection($connections[0], $fmSql, $bindings);
        }

        // Build stats from families rows first
        $stats = [];
        foreach ($fRows as $row) {
            $code = (int) $row->group_code;
            if (! isset($stats[$code])) {
                $stats[$code] = $this->emptyStats();
            }
            $stats[$code]['enq_pending']         += (int) ($row->enq_pending         ?? 0);
            $stats[$code]['enq_done_ver_pending'] += (int) ($row->enq_done_ver_pending ?? 0);
        }

        // Merge family_members rows on top
        foreach ($fmRows as $row) {
            $code = (int) $row->group_code;
            if (! isset($stats[$code])) {
                $stats[$code] = $this->emptyStats();
            }
            $stats[$code]['enq_done_for_ay']      += (int) ($row->enq_done_for_ay      ?? 0);
            $stats[$code]['ver_done_app_pending'] += (int) ($row->ver_done_app_pending ?? 0);
            $stats[$code]['approved']             += (int) ($row->approved             ?? 0);
        }

        return $stats;
    }

    private function emptyStats(): array
    {
        return [
            'enq_pending'          => 0,
            'enq_done_ver_pending' => 0,
            'enq_done_for_ay'      => 0,
            'ver_done_app_pending' => 0,
            'approved'             => 0,
        ];
    }

    private function mergeStats(array $locations, array $stats): array
    {
        $report = [];
        foreach ($locations as $loc) {
            $code     = (int) $loc->location_id;
            $s        = $stats[$code] ?? $this->emptyStats();
            $report[] = array_merge(
                ['location_id' => $code, 'location_name' => $loc->location_name],
                $s
            );
        }
        return $report;
    }

    private function getDistrictReport(): array
    {
        $stats     = $this->fetchAndMerge(
            ['zone1_read', 'zone2_read'],
            'created_by_dist_code'
        );
        $districts = District::where('is_active', 1)->orderBy('name', 'asc')->get();

        $report = [];
        foreach ($districts as $d) {
            $code     = (int) $d->lgd_code;
            $s        = $stats[$code] ?? $this->emptyStats();
            $report[] = array_merge(
                ['location_id' => $code, 'location_name' => strtoupper($d->name)],
                $s
            );
        }
        return $report;
    }

    private function getBlockSubdivisionReport(int $districtId): array
    {
        $stats = $this->fetchAndMerge(
            $this->resolveConnections(),
            'created_by_local_body_code',
            'created_by_dist_code = ? AND created_by_local_body_code IS NOT NULL',
            [$districtId]
        );

        $blocks = Block::where('district_id', $districtId)->orderBy('name', 'asc')->get()
            ->map(fn($b) => (object) ['location_id' => $b->lgd_code, 'location_name' => strtoupper($b->name) . ' (Block)']);

        $subdivisions = Subdivision::where('district_id', $districtId)->orderBy('name', 'asc')->get()
            ->map(fn($s) => (object) ['location_id' => $s->ref_code, 'location_name' => strtoupper($s->name) . ' (Sub-Div)']);

        $locations = $blocks->concat($subdivisions)->sortBy('location_name')->values()->all();

        return $this->mergeStats($locations, $stats);
    }

    /** District + Rural → Block Wise */
    private function getBlockReport(int $districtId): array
    {
        $stats = $this->fetchAndMerge(
            $this->resolveConnections(),
            'created_by_local_body_code',
            'created_by_dist_code = ? AND created_by_local_body_code IS NOT NULL',
            [$districtId]
        );

        $locations = Block::where('district_id', $districtId)->orderBy('name', 'asc')->get()
            ->map(fn($b) => (object) ['location_id' => $b->lgd_code, 'location_name' => strtoupper($b->name)])
            ->all();

        return $this->mergeStats($locations, $stats);
    }

    /** District + Urban → Subdivision Wise */
    private function getSubdivisionReport(int $districtId): array
    {
        $stats = $this->fetchAndMerge(
            $this->resolveConnections(),
            'created_by_local_body_code',
            'created_by_dist_code = ? AND created_by_local_body_code IS NOT NULL',
            [$districtId]
        );

        $locations = Subdivision::where('district_id', $districtId)->orderBy('name', 'asc')->get()
            ->map(fn($s) => (object) ['location_id' => $s->ref_code, 'location_name' => strtoupper($s->name)])
            ->all();

        return $this->mergeStats($locations, $stats);
    }

    /** Subdivision selected → Municipality Wise */
    private function getMunicipalityReport(int $subdivisionId, int $districtId): array
    {
        $stats = $this->fetchAndMerge(
            $this->resolveConnections(),
            'lgd_block_mc_code',
            'lgd_district_code = ? AND lgd_block_mc_code IS NOT NULL',
            [$districtId]
        );

        $locations = [];
        try {
            $locations = DB::connection('psql_mis')->select(
                'SELECT lgd_code AS location_id, name AS location_name
                 FROM public.municipalities WHERE subdivision_id = ? ORDER BY name',
                [$subdivisionId]
            );
        } catch (\Exception $e) {
            Log::error('AppStatusMIS Municipality locations: ' . $e->getMessage());
        }

        return $this->mergeStats($locations, $stats);
    }

    /** Block selected → GP Wise */
    private function getGPReport(int $blockId, int $districtId): array
    {
        $stats = $this->fetchAndMerge(
            $this->resolveConnections(),
            'lgd_gp_ward_code',
            'lgd_district_code = ? AND created_by_local_body_code = ? AND lgd_gp_ward_code IS NOT NULL',
            [$districtId, $blockId]
        );

        $locations = [];
        try {
            $locations = DB::connection('psql_mis')->select(
                'SELECT lgd_code AS location_id, name AS location_name
                 FROM public.panchayats WHERE block_id = ? ORDER BY name',
                [$blockId]
            );
        } catch (\Exception $e) {
            Log::error('AppStatusMIS GP locations: ' . $e->getMessage());
        }

        return $this->mergeStats($locations, $stats);
    }

    /** Municipality selected → Ward Wise */
    private function getWardReport(int $municipalityId, int $districtId): array
    {
        $stats = $this->fetchAndMerge(
            $this->resolveConnections(),
            'lgd_gp_ward_code',
            'lgd_district_code = ? AND lgd_block_mc_code = ? AND lgd_gp_ward_code IS NOT NULL',
            [$districtId, $municipalityId]
        );

        $locations = [];
        try {
            $locations = DB::connection('psql_mis')->select(
                'SELECT lgd_code AS location_id, name AS location_name
                 FROM public.wards WHERE municipality_id = ? ORDER BY name',
                [$municipalityId]
            );
        } catch (\Exception $e) {
            Log::error('AppStatusMIS Ward locations: ' . $e->getMessage());
        }

        return $this->mergeStats($locations, $stats);
    }

    private function calculateTotals(array $data): array
    {
        $keys   = ['enq_pending', 'enq_done_ver_pending', 'enq_done_for_ay', 'ver_done_app_pending', 'approved'];
        $totals = array_fill_keys($keys, 0);

        foreach ($data as $row) {
            foreach ($keys as $k) {
                $totals[$k] += (int) ($row[$k] ?? 0);
            }
        }

        return $totals;
    }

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

    public function exportExcel()
    {
        if (empty($this->reportData)) {
            return;
        }

        $loc = $this->getLocationLabel();

        $headings = [
            'Sl. No.',
            $loc,
            'Enquiry Pending',
            'Enquiry Done but Verification Pending',
            'Enquiry Done for AY',
            'Verification Done but Approval Pending',
            'Approved',
        ];

        $exportData = collect($this->reportData)->map(function ($row, $i) use ($loc) {
            return [
                'Sl. No.'                                => $i + 1,
                $loc                                     => $row['location_name'],
                'Enquiry Pending'                        => (int) $row['enq_pending'],
                'Enquiry Done but Verification Pending'  => (int) $row['enq_done_ver_pending'],
                'Enquiry Done for AY'                    => (int) $row['enq_done_for_ay'],
                'Verification Done but Approval Pending' => (int) $row['ver_done_app_pending'],
                'Approved'                               => (int) $row['approved'],
            ];
        });

        if (! empty($this->totals)) {
            $t = $this->totals;
            $exportData->push([
                'Sl. No.'                                => '',
                $loc                                     => 'Grand Total',
                'Enquiry Pending'                        => (int) $t['enq_pending'],
                'Enquiry Done but Verification Pending'  => (int) $t['enq_done_ver_pending'],
                'Enquiry Done for AY'                    => (int) $t['enq_done_for_ay'],
                'Verification Done but Approval Pending' => (int) $t['ver_done_app_pending'],
                'Approved'                               => (int) $t['approved'],
            ]);
        }

        $filename = 'app_status_mis_'
            . strtolower(str_replace([' ', '/'], '_', $loc))
            . '_' . now()->format('Ymd_His') . '.xlsx';

        return Excel::download(new DynamicTableExport($exportData, $headings), $filename);
    }

    public function render()
    {
        return view('livewire.mis-report.app-status-m-i-s', [
            'locationLabel' => $this->getLocationLabel(),
        ]);
    }
}

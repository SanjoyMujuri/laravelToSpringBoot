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

class AyEnquiryReportMIS extends Component
{
    public $district_id    = null;
    public $rural_urban    = null;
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
                Log::error('AyEnquiryReportMIS ZoneDB: ' . $e->getMessage());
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

        $prefix = config('jblbConf.headLine') . ' Annapurna Enquiry Report';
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

    private function buildConsolidatedSql(string $groupCol, string $extraWhere = ''): string
    {
        $where = $extraWhere ? "AND {$extraWhere}" : '';

        return "
            SELECT
                f.{$groupCol} AS group_code,

                COUNT(1) FILTER (
                    WHERE f.is_hof = true AND f.create_mode = 'C' AND f.next_level_role_id >= 10
                ) AS online_apps,

                COUNT(1) FILTER (
                    WHERE f.applying_for_annapurna_bhandar = true AND f.create_mode = 'C' AND f.next_level_role_id >= 10
                ) AS online_ay_apps,

                COUNT(1) FILTER (
                    WHERE f.is_hof = true AND f.create_mode IN ('O','o') AND f.next_level_role_id >= 10
                ) AS offline_apps,

                COUNT(1) FILTER (
                    WHERE f.applying_for_annapurna_bhandar = true AND f.create_mode IN ('O','o') AND f.next_level_role_id >= 10
                ) AS offline_ay_apps,

                COUNT(1) FILTER (
                    WHERE f.applying_for_annapurna_bhandar = true AND f.create_mode = 'C' AND f.next_level_role_id = 15
                ) AS online_enq_completed,

                COUNT(1) FILTER (
                    WHERE f.applying_for_annapurna_bhandar = true AND f.create_mode = 'C' AND f.next_level_role_id = 20
                ) AS online_ver_completed,

                COUNT(1) FILTER (
                    WHERE f.applying_for_annapurna_bhandar = true AND f.create_mode = 'C' AND f.next_level_role_id = 30
                ) AS online_approved,

                COUNT(1) FILTER (
                    WHERE f.applying_for_annapurna_bhandar = true AND f.create_mode = 'C' AND f.next_level_role_id > 0 AND f.next_level_role_id < 10
                ) AS online_revert,

                COUNT(1) FILTER (
                    WHERE f.applying_for_annapurna_bhandar = true AND f.create_mode = 'C' AND f.next_level_role_id < 0
                ) AS online_reject,

                COUNT(1) FILTER (
                    WHERE f.applying_for_annapurna_bhandar = true AND f.create_mode IN ('O','o') AND f.next_level_role_id = 15
                ) AS offline_enq_completed,

                COUNT(1) FILTER (
                    WHERE f.applying_for_annapurna_bhandar = true AND f.create_mode IN ('O','o') AND f.next_level_role_id = 20
                ) AS offline_ver_completed,

                COUNT(1) FILTER (
                    WHERE f.applying_for_annapurna_bhandar = true AND f.create_mode IN ('O','o') AND f.next_level_role_id = 30
                ) AS offline_approved,

                COUNT(1) FILTER (
                    WHERE f.applying_for_annapurna_bhandar = true AND f.create_mode IN ('O','o') AND f.next_level_role_id > 0 AND f.next_level_role_id < 10
                ) AS offline_revert,

                COUNT(1) FILTER (
                    WHERE f.applying_for_annapurna_bhandar = true AND f.create_mode IN ('O','o') AND f.next_level_role_id < 0
                ) AS offline_reject

            FROM dbt_apy.family_members f
            WHERE f.is_deleted = false {$where}
            GROUP BY f.{$groupCol}
        ";
    }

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
                Log::error("AyEnquiryReportMIS [{$conn}]: " . $e->getMessage());
            }
        }
        return $results;
    }

    private function runOnConnection(string $conn, string $sql, array $bindings): array
    {
        try {
            return DB::connection($conn)->select($sql, $bindings) ?: [];
        } catch (\Exception $e) {
            Log::error("AyEnquiryReportMIS [{$conn}]: " . $e->getMessage());
            return [];
        }
    }

    private function fetchAndMerge(
        array  $connections,
        string $groupCol,
        string $extraWhere = '',
        array  $bindings   = []
    ): array {
        $fmSql = $this->buildConsolidatedSql($groupCol, $extraWhere);

        if (count($connections) > 1) {
            $fmRows = $this->runAcrossConnections($fmSql, $bindings, $connections);
        } else {
            $fmRows = $this->runOnConnection($connections[0], $fmSql, $bindings);
        }

        $stats = [];
        foreach ($fmRows as $row) {
            $code = (int) $row->group_code;
            if (! isset($stats[$code])) {
                $stats[$code] = $this->emptyStats();
            }
            $stats[$code]['online_apps']           += (int) ($row->online_apps           ?? 0);
            $stats[$code]['online_ay_apps']        += (int) ($row->online_ay_apps        ?? 0);
            $stats[$code]['offline_apps']          += (int) ($row->offline_apps          ?? 0);
            $stats[$code]['offline_ay_apps']       += (int) ($row->offline_ay_apps       ?? 0);
            $stats[$code]['online_enq_completed']  += (int) ($row->online_enq_completed  ?? 0);
            $stats[$code]['online_ver_completed']  += (int) ($row->online_ver_completed  ?? 0);
            $stats[$code]['online_approved']       += (int) ($row->online_approved       ?? 0);
            $stats[$code]['online_revert']         += (int) ($row->online_revert         ?? 0);
            $stats[$code]['online_reject']         += (int) ($row->online_reject         ?? 0);
            $stats[$code]['offline_enq_completed'] += (int) ($row->offline_enq_completed ?? 0);
            $stats[$code]['offline_ver_completed'] += (int) ($row->offline_ver_completed ?? 0);
            $stats[$code]['offline_approved']      += (int) ($row->offline_approved      ?? 0);
            $stats[$code]['offline_revert']        += (int) ($row->offline_revert        ?? 0);
            $stats[$code]['offline_reject']        += (int) ($row->offline_reject        ?? 0);
        }

        return $stats;
    }

    private function emptyStats(): array
    {
        return [
            'online_apps'           => 0,
            'online_ay_apps'        => 0,
            'offline_apps'          => 0,
            'offline_ay_apps'       => 0,
            'online_enq_completed'  => 0,
            'online_ver_completed'  => 0,
            'online_approved'       => 0,
            'online_revert'         => 0,
            'online_reject'         => 0,
            'offline_enq_completed' => 0,
            'offline_ver_completed' => 0,
            'offline_approved'      => 0,
            'offline_revert'        => 0,
            'offline_reject'        => 0,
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
        $districts = District::where('is_active', 1)->orderBy('name', 'asc')->get(['lgd_code', 'name']);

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
            'f.created_by_dist_code = ? AND f.created_by_local_body_code IS NOT NULL',
            [$districtId]
        );

        $blocks = Block::where('district_id', $districtId)->orderBy('name', 'asc')->get(['lgd_code', 'name'])
            ->map(fn($b) => (object) ['location_id' => $b->lgd_code, 'location_name' => strtoupper($b->name) . ' (Block)']);

        $subdivisions = Subdivision::where('district_id', $districtId)->orderBy('name', 'asc')->get(['ref_code', 'name'])
            ->map(fn($s) => (object) ['location_id' => $s->ref_code, 'location_name' => strtoupper($s->name) . ' (Sub-Div)']);

        $locations = $blocks->concat($subdivisions)->sortBy('location_name')->values()->all();

        return $this->mergeStats($locations, $stats);
    }

    private function getBlockReport(int $districtId): array
    {
        $stats = $this->fetchAndMerge(
            $this->resolveConnections(),
            'created_by_local_body_code',
            'f.created_by_dist_code = ? AND f.created_by_local_body_code IS NOT NULL',
            [$districtId]
        );

        $locations = Block::where('district_id', $districtId)->orderBy('name', 'asc')->get(['lgd_code', 'name'])
            ->map(fn($b) => (object) ['location_id' => $b->lgd_code, 'location_name' => strtoupper($b->name)])
            ->all();

        return $this->mergeStats($locations, $stats);
    }

    private function getSubdivisionReport(int $districtId): array
    {
        $stats = $this->fetchAndMerge(
            $this->resolveConnections(),
            'created_by_local_body_code',
            'f.created_by_dist_code = ? AND f.created_by_local_body_code IS NOT NULL',
            [$districtId]
        );

        $locations = Subdivision::where('district_id', $districtId)->orderBy('name', 'asc')->get(['ref_code', 'name'])
            ->map(fn($s) => (object) ['location_id' => $s->ref_code, 'location_name' => strtoupper($s->name)])
            ->all();

        return $this->mergeStats($locations, $stats);
    }

    private function getMunicipalityReport(int $subdivisionId, int $districtId): array
    {
        $stats = $this->fetchAndMerge(
            $this->resolveConnections(),
            'lgd_block_mc_code',
            'f.lgd_district_code = ? AND f.lgd_block_mc_code IS NOT NULL',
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
            Log::error('AyEnquiryReportMIS Municipality locations: ' . $e->getMessage());
        }

        return $this->mergeStats($locations, $stats);
    }

    private function getGPReport(int $blockId, int $districtId): array
    {
        $stats = $this->fetchAndMerge(
            $this->resolveConnections(),
            'lgd_gp_ward_code',
            'f.lgd_district_code = ? AND f.created_by_local_body_code = ? AND f.lgd_gp_ward_code IS NOT NULL',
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
            Log::error('AyEnquiryReportMIS GP locations: ' . $e->getMessage());
        }

        return $this->mergeStats($locations, $stats);
    }

    private function getWardReport(int $municipalityId, int $districtId): array
    {
        $stats = $this->fetchAndMerge(
            $this->resolveConnections(),
            'lgd_gp_ward_code',
            'f.lgd_district_code = ? AND f.lgd_block_mc_code = ? AND f.lgd_gp_ward_code IS NOT NULL',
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
            Log::error('AyEnquiryReportMIS Ward locations: ' . $e->getMessage());
        }

        return $this->mergeStats($locations, $stats);
    }

    private function calculateTotals(array $data): array
    {
        $keys   = [
            'online_apps',
            'online_ay_apps',
            'offline_apps',
            'offline_ay_apps',
            'online_enq_completed',
            'online_ver_completed',
            'online_approved',
            'online_revert',
            'online_reject',
            'offline_enq_completed',
            'offline_ver_completed',
            'offline_approved',
            'offline_revert',
            'offline_reject',
        ];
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
            'Number of online applications',
            'Number of Annapurna Yojana Applications (Online)',
            'Number of applications enquired by enquiry officer (Online)',
            'Number of applications verified by verified (Online)',
            'Number of applications finally approved (Online)',
            'Number of applications reverted (Online)',
            'Number of applications rejected (Online)',
            'Number of offline applications digitised',
            'Number of Annapurna Yojana applications (Offline)',
            'Number of applications enquired by enquiry officer (Offline)',
            'Number of applications verified by verified (Offline)',
            'Number of applications finally approved (Offline)',
            'Number of applications reverted (Offline)',
            'Number of applications rejected (Offline)',
        ];

        $exportData = collect($this->reportData)->map(function ($row, $i) use ($loc) {
            return [
                'Sl. No.'                                                       => $i + 1,
                $loc                                                            => $row['location_name'],
                'Number of online applications'                                 => (int) $row['online_apps'],
                'Number of Annapurna Yojana Applications (Online)'              => (int) $row['online_ay_apps'],
                'Number of applications enquired by enquiry officer (Online)'   => (int) $row['online_enq_completed'],
                'Number of applications verified by verified (Online)'          => (int) $row['online_ver_completed'],
                'Number of applications finally approved (Online)'              => (int) $row['online_approved'],
                'Number of applications reverted (Online)'                      => (int) $row['online_revert'],
                'Number of applications rejected (Online)'                      => (int) $row['online_reject'],
                'Number of offline applications digitised'                      => (int) $row['offline_apps'],
                'Number of Annapurna Yojana applications (Offline)'             => (int) $row['offline_ay_apps'],
                'Number of applications enquired by enquiry officer (Offline)'  => (int) $row['offline_enq_completed'],
                'Number of applications verified by verified (Offline)'         => (int) $row['offline_ver_completed'],
                'Number of applications finally approved (Offline)'             => (int) $row['offline_approved'],
                'Number of applications reverted (Offline)'                     => (int) $row['offline_revert'],
                'Number of applications rejected (Offline)'                     => (int) $row['offline_reject'],
            ];
        });

        if (! empty($this->totals)) {
            $t = $this->totals;
            $exportData->push([
                'Sl. No.'                                                       => '',
                $loc                                                            => 'Grand Total',
                'Number of online applications'                                 => (int) $t['online_apps'],
                'Number of Annapurna Yojana Applications (Online)'              => (int) $t['online_ay_apps'],
                'Number of applications enquired by enquiry officer (Online)'   => (int) $t['online_enq_completed'],
                'Number of applications verified by verified (Online)'          => (int) $t['online_ver_completed'],
                'Number of applications finally approved (Online)'              => (int) $t['online_approved'],
                'Number of applications reverted (Online)'                      => (int) $t['online_revert'],
                'Number of applications rejected (Online)'                      => (int) $t['online_reject'],
                'Number of offline applications digitised'                      => (int) $t['offline_apps'],
                'Number of Annapurna Yojana applications (Offline)'             => (int) $t['offline_ay_apps'],
                'Number of applications enquired by enquiry officer (Offline)'  => (int) $t['offline_enq_completed'],
                'Number of applications verified by verified (Offline)'         => (int) $t['offline_ver_completed'],
                'Number of applications finally approved (Offline)'             => (int) $t['offline_approved'],
                'Number of applications reverted (Offline)'                     => (int) $t['offline_revert'],
                'Number of applications rejected (Offline)'                     => (int) $t['offline_reject'],
            ]);
        }

        $filename = 'annapurna_enquiry_report_'
            . strtolower(str_replace([' ', '/'], '_', $loc))
            . '_' . now()->format('Ymd_His') . '.xlsx';

        return Excel::download(new DynamicTableExport($exportData, $headings), $filename);
    }

    public function render()
    {
        return view('livewire.mis-report.ay-enquiry-report-m-i-s', [
            'locationLabel' => $this->getLocationLabel(),
        ]);
    }
}

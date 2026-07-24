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

class AyConsolidatedMisJuly extends Component
{
    public $district_id = null;
    public $rural_urban = null;   // 1 = Urban · 2 = Rural
    public $subdivision_id = null;
    public $blockurban = null;
    public $gp_ward = null;

    public string $reportLevel = 'state';
    public array $reportData = [];
    public array $totals = [];
    public bool $showReport = false;
    public ?string $reportHeading = null;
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
            $this->district_id = $filters['district_id'] ?? null;
            $this->rural_urban = $filters['rural_urban'] ?? null;
            $this->subdivision_id = $filters['subdivision_id'] ?? null;
            $this->blockurban = $filters['blockurban'] ?? null;
            $this->gp_ward = $filters['gp_ward'] ?? null;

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
                Log::error('AyConsolidatedMisJuly ZoneDB: ' . $e->getMessage());
            }
        }

        return ['zone1_read', 'zone2_read'];
    }

    public function loadReport(): void
    {
        $this->reportData = [];
        $this->totals = [];
        $this->showReport = true;
        $this->reportGeneratedAt = now()->format('l jS F Y h:i:s A');

        $prefix = config('jblbConf.headLine') . ' July Consolidated MIS';
        switch ($this->reportLevel) {
            case 'state':
                $this->reportHeading = "{$prefix} — District Wise Report";
                $this->reportData = $this->getDistrictReport();
                break;

            case 'block-subdivision':
                $this->reportHeading = "{$prefix} — Block & Sub-Division Wise Report";
                $this->reportData = $this->getBlockSubdivisionReport($this->district_id);
                break;

            case 'block':
                $this->reportHeading = "{$prefix} — Block Wise Report";
                $this->reportData = $this->getBlockReport($this->district_id);
                break;

            case 'subdivision':
                $this->reportHeading = "{$prefix} — Sub-Division Wise Report";
                $this->reportData = $this->getSubdivisionReport($this->district_id);
                break;

            case 'municipality':
                $this->reportHeading = "{$prefix} — Municipality Wise Report";
                $this->reportData = $this->getMunicipalityReport($this->subdivision_id, $this->district_id);
                break;

            case 'gp':
                $this->reportHeading = "{$prefix} — Gram Panchayat Wise Report";
                $this->reportData = $this->getGPReport($this->blockurban, $this->district_id);
                break;

            case 'ward':
                $this->reportHeading = "{$prefix} — Ward Wise Report";
                $this->reportData = $this->getWardReport($this->blockurban, $this->district_id);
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

    private function buildMembersSql(string $groupCol, string $extraWhere = ''): string
    {
        $where = $extraWhere ? "AND {$extraWhere}" : '';

        return "
            SELECT
                fm.{$groupCol} AS group_code,
                COUNT(1) AS total_annapurna_applied_july,
                COUNT(1) FILTER (WHERE fm.next_level_role_id BETWEEN 4 AND 9 ) AS revert,
                COUNT(1) FILTER (WHERE fm.next_level_role_id = 10 ) AS enquiry_pending,
                COUNT(1) FILTER (WHERE fm.next_level_role_id > 10 ) AS enquiry_done,
                COUNT(1) FILTER (WHERE fm.next_level_role_id > 10 AND fm.next_level_role_id < 20 ) AS verification_pending,
                COUNT(1) FILTER (WHERE (fm.next_level_role_id = 17 OR fm.next_level_role_id = 26) ) AS further_verification_req,
                COUNT(1) FILTER (WHERE fm.next_level_role_id >= 20 ) AS verification_complete,
                COUNT(1) FILTER (WHERE fm.next_level_role_id = 20 ) AS approval_pending,
                COUNT(1) FILTER (WHERE fm.next_level_role_id = 30 ) AS approval_done,
                COUNT(1) FILTER (WHERE fm.next_level_role_id < 0 ) AS reject
            FROM dbt_apy.family_members fm
            WHERE fm.is_deleted = false AND fm.applying_for_annapurna_bhandar = true AND fm.july_payment = true {$where}
            GROUP BY fm.{$groupCol}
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
                Log::error("AyConsolidatedMisJuly [{$conn}]: " . $e->getMessage());
            }
        }
        return $results;
    }

    private function runOnConnection(string $conn, string $sql, array $bindings): array
    {
        try {
            return DB::connection($conn)->select($sql, $bindings) ?: [];
        } catch (\Exception $e) {
            Log::error("AyConsolidatedMisJuly [{$conn}]: " . $e->getMessage());
            return [];
        }
    }

    private function fetchAndMerge(
        array $connections,
        string $groupCol,
        string $extraWhere = '',
        array $bindings = []
    ): array {
        $fmSql = $this->buildMembersSql($groupCol, $extraWhere);

        // Run query (across connections for state, single for district-scoped)
        if (count($connections) > 1) {
            $fmRows = $this->runAcrossConnections($fmSql, $bindings, $connections);
        } else {
            $fmRows = $this->runOnConnection($connections[0], $fmSql, $bindings);
        }

        $stats = [];
        foreach ($fmRows as $row) {
            $code = (int) $row->group_code;
            if (!isset($stats[$code])) {
                $stats[$code] = $this->emptyStats();
            }
            $stats[$code]['total_annapurna_applied_july'] += (int) ($row->total_annapurna_applied_july ?? 0);
            $stats[$code]['revert'] += (int) ($row->revert ?? 0);
            $stats[$code]['enquiry_pending'] += (int) ($row->enquiry_pending ?? 0);
            $stats[$code]['enquiry_done'] += (int) ($row->enquiry_done ?? 0);
            $stats[$code]['verification_pending'] += (int) ($row->verification_pending ?? 0);
            $stats[$code]['further_verification_req'] += (int) ($row->further_verification_req ?? 0);
            $stats[$code]['verification_complete'] += (int) ($row->verification_complete ?? 0);
            $stats[$code]['approval_pending'] += (int) ($row->approval_pending ?? 0);
            $stats[$code]['approval_done'] += (int) ($row->approval_done ?? 0);
            $stats[$code]['reject'] += (int) ($row->reject ?? 0);
        }

        return $stats;
    }

    private function emptyStats(): array
    {
        return [
            'total_annapurna_applied_july' => 0,
            'revert' => 0,
            'enquiry_pending' => 0,
            'enquiry_done' => 0,
            'verification_pending' => 0,
            'further_verification_req' => 0,
            'verification_complete' => 0,
            'approval_pending' => 0,
            'approval_done' => 0,
            'reject' => 0,
        ];
    }

    private function mergeStats(array $locations, array $stats): array
    {
        $report = [];
        foreach ($locations as $loc) {
            $code = (int) $loc->location_id;
            $s = $stats[$code] ?? $this->emptyStats();
            $report[] = array_merge(
                ['location_id' => $code, 'location_name' => $loc->location_name],
                $s
            );
        }
        return $report;
    }

    private function getDistrictReport(): array
    {
        $stats = $this->fetchAndMerge(
            ['zone1_read', 'zone2_read'],
            'lgd_district_code'
        );
        $districts = District::on('psql_mis')->where('is_active', 1)->orderBy('name', 'asc')->get(['id', 'name']);

        $report = [];
        foreach ($districts as $d) {
            $code = (int) $d->id;
            $s = $stats[$code] ?? $this->emptyStats();
            $report[] = array_merge(
                ['location_id' => $code, 'location_name' => strtoupper($d->name)],
                $s
            );
        }
        return $report;
    }

    private function getBlockSubdivisionReport(int $districtId): array
    {
        $blockStats = $this->fetchAndMerge(
            $this->resolveConnections(),
            'lgd_block_mc_code',
            'fm.lgd_district_code = ? AND fm.lgd_block_mc_code IS NOT NULL',
            [$districtId]
        );

        $subdivisionStats = $this->fetchAndMerge(
            $this->resolveConnections(),
            'created_by_local_body_code',
            'fm.lgd_district_code = ? AND fm.created_by_local_body_code IS NOT NULL',
            [$districtId]
        );

        $stats = [];
        foreach ($blockStats as $code => $data) {
            $stats[$code] = $data;
        }
        foreach ($subdivisionStats as $code => $data) {
            $stats[$code] = $data;
        }

        $blocks = Block::on('psql_mis')->where('district_id', $districtId)->orderBy('name', 'asc')->get(['id', 'name'])
            ->map(fn($b) => (object) ['location_id' => $b->id, 'location_name' => strtoupper($b->name) . ' (Block)']);

        $subdivisions = Subdivision::on('psql_mis')->where('district_id', $districtId)->orderBy('name', 'asc')->get(['ref_code', 'name'])
            ->map(fn($s) => (object) ['location_id' => $s->ref_code, 'location_name' => strtoupper($s->name) . ' (Sub-Div)']);

        $locations = $blocks->concat($subdivisions)->sortBy('location_name')->values()->all();

        return $this->mergeStats($locations, $stats);
    }

    /** District + Rural → Block Wise */
    private function getBlockReport(int $districtId): array
    {
        $stats = $this->fetchAndMerge(
            $this->resolveConnections(),
            'lgd_block_mc_code',
            'fm.lgd_district_code = ? AND fm.lgd_block_mc_code IS NOT NULL',
            [$districtId]
        );

        $locations = Block::on('psql_mis')->where('district_id', $districtId)->orderBy('name', 'asc')->get(['id', 'name'])
            ->map(fn($b) => (object) ['location_id' => $b->id, 'location_name' => strtoupper($b->name)])
            ->all();

        return $this->mergeStats($locations, $stats);
    }

    /** District + Urban → Subdivision Wise */
    private function getSubdivisionReport(int $districtId): array
    {
        $stats = $this->fetchAndMerge(
            $this->resolveConnections(),
            'created_by_local_body_code',
            'fm.created_by_dist_code = ? AND fm.created_by_local_body_code IS NOT NULL',
            [$districtId]
        );

        $locations = Subdivision::on('psql_mis')->where('district_id', $districtId)->orderBy('name', 'asc')->get(['ref_code', 'name'])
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
            'fm.lgd_district_code = ? AND fm.lgd_block_mc_code IS NOT NULL',
            [$districtId]
        );

        $locations = [];
        try {
            $locations = DB::connection('psql_mis')->select(
                'SELECT id AS location_id, name AS location_name
                 FROM public.municipalities WHERE subdivision_id = ? ORDER BY name',
                [$subdivisionId]
            );
        } catch (\Exception $e) {
            Log::error('AyConsolidatedMisJuly Municipality locations: ' . $e->getMessage());
        }

        return $this->mergeStats($locations, $stats);
    }

    /** Block selected → GP Wise */
    private function getGPReport(int $blockId, int $districtId): array
    {
        $stats = $this->fetchAndMerge(
            $this->resolveConnections(),
            'lgd_gp_ward_code',
            'fm.lgd_district_code = ? AND fm.lgd_block_mc_code = ? AND fm.lgd_gp_ward_code IS NOT NULL',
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
            Log::error('AyConsolidatedMisJuly GP locations: ' . $e->getMessage());
        }

        return $this->mergeStats($locations, $stats);
    }

    /** Municipality selected → Ward Wise */
    private function getWardReport(int $municipalityId, int $districtId): array
    {
        $stats = $this->fetchAndMerge(
            $this->resolveConnections(),
            'lgd_gp_ward_code',
            'fm.lgd_district_code = ? AND fm.lgd_block_mc_code = ? AND fm.lgd_gp_ward_code IS NOT NULL',
            [$districtId, $municipalityId]
        );

        $locations = [];
        try {
            $locations = DB::connection('psql_mis')->select(
                'SELECT id AS location_id, name AS location_name
                 FROM public.wards WHERE municipality_id = ? ORDER BY name',
                [$municipalityId]
            );
        } catch (\Exception $e) {
            Log::error('AyConsolidatedMisJuly Ward locations: ' . $e->getMessage());
        }

        return $this->mergeStats($locations, $stats);
    }

    private function calculateTotals(array $data): array
    {
        $keys = [
            'total_annapurna_applied_july',
            'revert',
            'enquiry_pending',
            'enquiry_done',
            'verification_pending',
            'further_verification_req',
            'verification_complete',
            'approval_pending',
            'approval_done',
            'reject',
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

    public function exportExcel()
    {
        if (empty($this->reportData)) {
            return;
        }

        $loc = $this->getLocationLabel();

        $headings = [
            ['Family Level Data Collection Form — July Lot Consolidated MIS Report'],
            [''],
            [
                'Sl. No.',
                $loc,
                'Total Annapurna Applications - July',
                'Revert',
                'Enquiry Pending',
                'Enquiry Done',
                'Verification Pending (Enquiry Done)',
                'Further Verification Required',
                'Verification Done',
                'Approval Pending (Approval Pending)',
                'Approval Done',
                'Reject',
            ]
        ];

        $exportData = collect($this->reportData)->map(function ($row, $i) use ($loc) {
            return [
                'Sl. No.' => $i + 1,
                $loc => $row['location_name'],
                'Total Annapurna Applications - July' => (int) $row['total_annapurna_applied_july'],
                'Revert' => (int) $row['revert'],
                'Enquiry Pending' => (int) $row['enquiry_pending'],
                'Enquiry Done' => (int) $row['enquiry_done'],
                'Verification Pending (Enquiry Done)' => (int) $row['verification_pending'],
                'Further Verification Required' => (int) $row['further_verification_req'],
                'Verification Done' => (int) $row['verification_complete'],
                'Approval Pending (Approval Pending)' => (int) $row['approval_pending'],
                'Approval Done' => (int) $row['approval_done'],
                'Reject' => (int) $row['reject'],
            ];
        });

        if (!empty($this->totals)) {
            $t = $this->totals;
            $exportData->push([
                'Sl. No.' => '',
                $loc => 'Grand Total',
                'Total Annapurna Applications - July' => (int) $t['total_annapurna_applied_july'],
                'Revert' => (int) $t['revert'],
                'Enquiry Pending' => (int) $t['enquiry_pending'],
                'Enquiry Done' => (int) $t['enquiry_done'],
                'Verification Pending (Enquiry Done)' => (int) $t['verification_pending'],
                'Further Verification Required' => (int) $t['further_verification_req'],
                'Verification Done' => (int) $t['verification_complete'],
                'Approval Pending (Approval Pending)' => (int) $t['approval_pending'],
                'Approval Done' => (int) $t['approval_done'],
                'Reject' => (int) $t['reject'],
            ]);
        }

        $filename = 'ay_consolidated_mis_july_'
            . strtolower(str_replace([' ', '/'], '_', $loc))
            . '_' . now()->format('Ymd_His') . '.xlsx';

        return Excel::download(new DynamicTableExport($exportData, $headings), $filename);
    }

    public function render()
    {
        return view('livewire.mis-report.ay-consolidated-mis-july', [
            'locationLabel' => $this->getLocationLabel(),
        ]);
    }
}

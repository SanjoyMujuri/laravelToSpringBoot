<?php

namespace App\Livewire\AYStatusMISReport;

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

class AYConsolidatedStatusReport extends Component
{
    public $district_id = null;
    public $rural_urban = null;
    public $subdivision_id = null;
    public $blockurban = null;
    public $gp_ward = null;
    public $date_type = null;
    public $filter_date = null;
    public $approval_date_type = null;
    public $approval_filter_date = null;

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
            $this->date_type = $filters['date_type'] ?? null;
            $this->filter_date = $filters['filter_date'] ?? null;
            $this->approval_date_type = $filters['approval_date_type'] ?? null;
            $this->approval_filter_date = $filters['approval_filter_date'] ?? null;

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

        if (empty($this->district_id) && !empty($select_lgd['district_id'])) {
            try {
                $this->district_id = (int) Crypt::decryptString($select_lgd['district_id']);
            } catch (\Exception $e) {
            }
        }
        if (empty($this->blockurban) && !empty($select_lgd['block_id'])) {
            try {
                $this->blockurban = (int) Crypt::decryptString($select_lgd['block_id']);
                $this->rural_urban = 2;
            } catch (\Exception $e) {
            }
        }
        if (empty($this->subdivision_id) && !empty($select_lgd['subdivision_id'])) {
            try {
                $this->subdivision_id = (int) Crypt::decryptString($select_lgd['subdivision_id']);
                $this->rural_urban = 1;
            } catch (\Exception $e) {
            }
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
                Log::error('AYConsolidatedStatusReport ZoneDB: ' . $e->getMessage());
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

        $prefix = config('jblbConf.headLine') . ' Consolidated Status MIS';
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
                    $this->reportData = $this->getGPReport($this->blockurban ? (int) $this->blockurban : null, $this->district_id ? (int) $this->district_id : null, (int) $this->gp_ward);
                } else {
                    $this->reportData = $this->getWardReport($this->blockurban ? (int) $this->blockurban : null, $this->district_id ? (int) $this->district_id : null, (int) $this->gp_ward);
                }
                break;
        }

        $this->totals = $this->calculateTotals($this->reportData);
    }

    private function buildMembersSql(string $groupCol, string $extraWhere = ''): string
    {
        $where = $extraWhere ? "AND {$extraWhere}" : '';

        $dateWhere = '';
        if (!empty($this->filter_date) && !empty($this->date_type)) {
            if ($this->date_type === 'before') {
                $dateWhere .= " AND fm.created_at::date <= '" . addslashes($this->filter_date) . "'";
            } elseif ($this->date_type === 'after') {
                $dateWhere .= " AND fm.created_at::date >= '" . addslashes($this->filter_date) . "'";
            }
        }
        if (!empty($this->approval_filter_date) && !empty($this->approval_date_type)) {
            if ($this->approval_date_type === 'before') {
                $dateWhere .= " AND fm.approval_datetime::date <= '" . addslashes($this->approval_filter_date) . "' AND fm.next_level_role_id = 30";
            } elseif ($this->approval_date_type === 'after') {
                $dateWhere .= " AND fm.approval_datetime::date >= '" . addslashes($this->approval_filter_date) . "' AND fm.next_level_role_id = 30";
            }
        }

        return "
            SELECT
                fm.{$groupCol} AS group_code,
                COUNT(1) FILTER (WHERE fm.next_level_role_id != 0) AS total_annapurna_applied,
                COUNT(1) FILTER (WHERE fm.next_level_role_id between 4 and 9) AS total_reverted,
                COUNT(1) FILTER (WHERE fm.next_level_role_id = 10) AS total_enquiry_pending,
                COUNT(1) FILTER (WHERE fm.next_level_role_id > 10) AS total_enquiry_done,
                COUNT(1) FILTER (WHERE fm.next_level_role_id > 10 and fm.next_level_role_id < 20) AS total_verification_pending,
                COUNT(1) FILTER (WHERE fm.next_level_role_id >= 20) AS total_verification_done,
                COUNT(1) FILTER (WHERE fm.next_level_role_id =  17 or fm.next_level_role_id = 26 ) AS total_verification_required,
                COUNT(1) FILTER (WHERE fm.next_level_role_id = 20) AS total_approval_pending,
                COUNT(1) FILTER (WHERE fm.next_level_role_id = 30) AS total_approved,
                COUNT(1) FILTER (WHERE fm.next_level_role_id <0) AS total_rejected
            FROM dbt_apy.family_members fm
            WHERE fm.is_deleted = false AND fm.applying_for_annapurna_bhandar = true {$where} {$dateWhere}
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
                Log::error("AYConsolidatedStatusReport [{$conn}]: " . $e->getMessage());
            }
        }
        return $results;
    }

    private function runOnConnection(string $conn, string $sql, array $bindings): array
    {
        try {
            return DB::connection($conn)->select($sql, $bindings) ?: [];
        } catch (\Exception $e) {
            Log::error("AYConsolidatedStatusReport [{$conn}]: " . $e->getMessage());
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
            $stats[$code]['total_annapurna_applied'] += (int) ($row->total_annapurna_applied ?? 0);
            $stats[$code]['total_reverted'] += (int) ($row->total_reverted ?? 0);
            $stats[$code]['total_enquiry_pending'] += (int) ($row->total_enquiry_pending ?? 0);
            $stats[$code]['total_enquiry_done'] += (int) ($row->total_enquiry_done ?? 0);
            $stats[$code]['total_verification_pending'] += (int) ($row->total_verification_pending ?? 0);
            $stats[$code]['total_verification_done'] += (int) ($row->total_verification_done ?? 0);
            $stats[$code]['total_verification_required'] += (int) ($row->total_verification_required ?? 0);
            $stats[$code]['total_approval_pending'] += (int) ($row->total_approval_pending ?? 0);
            $stats[$code]['total_approved'] += (int) ($row->total_approved ?? 0);
            $stats[$code]['total_rejected'] += (int) ($row->total_rejected ?? 0);
        }

        return $stats;
    }

    private function emptyStats(): array
    {
        return [
            'total_annapurna_applied' => 0,
            'total_reverted' => 0,
            'total_enquiry_pending' => 0,
            'total_enquiry_done' => 0,
            'total_verification_pending' => 0,
            'total_verification_done' => 0,
            'total_verification_required' => 0,
            'total_approval_pending' => 0,
            'total_approved' => 0,
            'total_rejected' => 0,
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
        $districts = District::where('is_active', 1)->orderBy('name', 'asc')->get();

        $report = [];
        foreach ($districts as $d) {
            $code = (int) $d->lgd_code;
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
            'lgd_block_mc_code',
            'fm.lgd_district_code = ? AND fm.lgd_block_mc_code IS NOT NULL',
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
            'fm.created_by_dist_code = ? AND fm.created_by_local_body_code IS NOT NULL',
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
            'fm.lgd_district_code = ? AND fm.lgd_block_mc_code IS NOT NULL',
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
            Log::error('AYConsolidatedStatusReport Municipality locations: ' . $e->getMessage());
        }

        return $this->mergeStats($locations, $stats);
    }

    /** Block / GP selected → GP Wise or single GP */
    private function getGPReport(?int $blockId, ?int $districtId, ?int $gpWardId = null): array
    {
        $whereClause = ['fm.lgd_gp_ward_code IS NOT NULL'];
        $bindings = [];

        if ($districtId) {
            $whereClause[] = 'fm.lgd_district_code = ?';
            $bindings[] = $districtId;
        }
        if ($blockId) {
            $whereClause[] = 'fm.lgd_block_mc_code = ?';
            $bindings[] = $blockId;
        }
        if ($gpWardId) {
            $whereClause[] = 'fm.lgd_gp_ward_code = ?';
            $bindings[] = $gpWardId;
        }

        $extraWhere = implode(' AND ', $whereClause);

        $stats = $this->fetchAndMerge(
            $this->resolveConnections(),
            'lgd_gp_ward_code',
            $extraWhere,
            $bindings
        );

        $locations = [];
        try {
            if ($gpWardId) {
                $locations = DB::connection('psql_mis')->select(
                    'SELECT lgd_code AS location_id, name AS location_name
                     FROM public.panchayats WHERE lgd_code = ? ORDER BY name',
                    [$gpWardId]
                );
            } elseif ($blockId) {
                $locations = DB::connection('psql_mis')->select(
                    'SELECT lgd_code AS location_id, name AS location_name
                     FROM public.panchayats WHERE block_id = ? ORDER BY name',
                    [$blockId]
                );
            }
        } catch (\Exception $e) {
            Log::error('AYConsolidatedStatusReport GP locations: ' . $e->getMessage());
        }

        return $this->mergeStats($locations, $stats);
    }

    /** Municipality / Ward selected → Ward Wise or single Ward */
    private function getWardReport(?int $municipalityId, ?int $districtId, ?int $gpWardId = null): array
    {
        $whereClause = ['fm.lgd_gp_ward_code IS NOT NULL'];
        $bindings = [];

        if ($districtId) {
            $whereClause[] = 'fm.lgd_district_code = ?';
            $bindings[] = $districtId;
        }
        if ($municipalityId) {
            $whereClause[] = 'fm.lgd_block_mc_code = ?';
            $bindings[] = $municipalityId;
        }
        if ($gpWardId) {
            $whereClause[] = 'fm.lgd_gp_ward_code = ?';
            $bindings[] = $gpWardId;
        }

        $extraWhere = implode(' AND ', $whereClause);

        $stats = $this->fetchAndMerge(
            $this->resolveConnections(),
            'lgd_gp_ward_code',
            $extraWhere,
            $bindings
        );

        $locations = [];
        try {
            if ($gpWardId) {
                $locations = DB::connection('psql_mis')->select(
                    'SELECT lgd_code AS location_id, name AS location_name
                     FROM public.wards WHERE lgd_code = ? ORDER BY name',
                    [$gpWardId]
                );
            } elseif ($municipalityId) {
                $locations = DB::connection('psql_mis')->select(
                    'SELECT lgd_code AS location_id, name AS location_name
                     FROM public.wards WHERE municipality_id = ? ORDER BY name',
                    [$municipalityId]
                );
            }
        } catch (\Exception $e) {
            Log::error('AYConsolidatedStatusReport Ward locations: ' . $e->getMessage());
        }

        return $this->mergeStats($locations, $stats);
    }

    private function calculateTotals(array $data): array
    {
        $keys = [
            'total_annapurna_applied',
            'total_reverted',
            'total_enquiry_pending',
            'total_enquiry_done',
            'total_verification_pending',
            'total_verification_done',
            'total_verification_required',
            'total_approval_pending',
            'total_approved',
            'total_rejected',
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

        $criteria = [];
        if (!empty($this->filter_date) && !empty($this->date_type)) {
            $criteria[] = "Application Date: " . ucfirst($this->date_type) . " " . $this->filter_date;
        }
        if (!empty($this->approval_filter_date) && !empty($this->approval_date_type)) {
            $criteria[] = "Approval Date: " . ucfirst($this->approval_date_type) . " " . $this->approval_filter_date;
        }
        $criteriaText = !empty($criteria) ? implode(' | ', $criteria) : '';

        $headings = [
            ['Family Level Data Collection Form — Consolidated Status MIS Report'],
            [$criteriaText ? "Filter Criteria: {$criteriaText}" : ''],
            [
                'Sl. No.',
                $loc,
                'Total Annapurna Applied',
                'Total Reverted',
                'Total Enquiry Pending',
                'Total Enquiry Done',
                'Total Verification Pending',
                'Total Verification Done',
                'Total Further Verification Required',
                'Total Approval Pending',
                'Total Approved',
                'Total Rejected',
            ]
        ];

        $exportData = collect($this->reportData)->map(function ($row, $i) use ($loc) {
            return [
                'Sl. No.' => $i + 1,
                $loc => $row['location_name'],
                'Total Annapurna Applied' => (int) $row['total_annapurna_applied'],
                'Total Reverted' => (int) $row['total_reverted'],
                'Total Enquiry Pending' => (int) $row['total_enquiry_pending'],
                'Total Enquiry Done' => (int) $row['total_enquiry_done'],
                'Total Verification Pending' => (int) ($row['total_verification_pending'] ?? 0),
                'Total Verification Done' => (int) $row['total_verification_done'],
                'Total Further Verification Required' => (int) $row['total_verification_required'],
                'Total Approval Pending' => (int) ($row['total_approval_pending'] ?? 0),
                'Total Approved' => (int) $row['total_approved'],
                'Total Rejected' => (int) $row['total_rejected'],
            ];
        });

        if (!empty($this->totals)) {
            $t = $this->totals;
            $exportData->push([
                'Sl. No.' => '',
                $loc => 'Grand Total',
                'Total Annapurna Applied' => (int) $t['total_annapurna_applied'],
                'Total Reverted' => (int) $t['total_reverted'],
                'Total Enquiry Pending' => (int) $t['total_enquiry_pending'],
                'Total Enquiry Done' => (int) $t['total_enquiry_done'],
                'Total Verification Pending' => (int) ($t['total_verification_pending'] ?? 0),
                'Total Verification Done' => (int) $t['total_verification_done'],
                'Total Further Verification Required' => (int) $t['total_verification_required'],
                'Total Approval Pending' => (int) ($t['total_approval_pending'] ?? 0),
                'Total Approved' => (int) $t['total_approved'],
                'Total Rejected' => (int) $t['total_rejected'],
            ]);
        }

        $filename = 'ay_consolidated_status_mis_'
            . strtolower(str_replace([' ', '/'], '_', $loc))
            . '_' . now()->format('Ymd_His') . '.xlsx';

        return Excel::download(new DynamicTableExport($exportData, $headings), $filename);
    }

    public function render()
    {
        return view('livewire.a-y-status-m-i-s-report.a-y-consolidated-status-report', [
            'locationLabel' => $this->getLocationLabel(),
        ]);
    }
}

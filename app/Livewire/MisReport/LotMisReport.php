<?php

namespace App\Livewire\MisReport;

use App\Exports\DynamicTableExport;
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
 * Lot MIS Report — Annapurna Yojana
 *
 * Aggregates data from cross_check.ay_lot_master grouped by location.
 *
 * Columns:
 *   total_lots         → Total number of lots created
 *   total_ben          → Total beneficiary count (sum of ben_count)
 *   pending_lots       → Lots with lot_status = 0  (Draft / Pending Verification)
 *   pending_ben        → Beneficiaries in pending lots
 *   verified_lots      → Lots with lot_status = 1  (Verified / Submitted to Approver)
 *   verified_ben       → Beneficiaries in verified lots
 *   approved_lots      → Lots with lot_status = 2  (Approved by Approver)
 *   approved_ben       → Beneficiaries in approved lots
 *   rejected_lots      → Lots with lot_status = -3 (Rejected by Approver)
 *   rejected_ben       → Beneficiaries in rejected lots
 *   cancelled_lots     → Lots with lot_status = -4 (Cancelled)
 *   cancelled_ben      → Beneficiaries in cancelled lots
 */
class LotMisReport extends Component
{
    // ── LGD Filter values ────────────────────────────────────────────────
    public $district_id    = null;
    public $rural_urban    = null;   // 1 = Urban · 2 = Rural
    public $subdivision_id = null;
    public $blockurban     = null;
    public $gp_ward        = null;

    // ── Report state ─────────────────────────────────────────────────────
    public string  $reportLevel       = 'state';
    public array   $reportData        = [];
    public array   $totals            = [];
    public bool    $showReport        = false;
    public ?string $reportHeading     = null;
    public ?string $reportGeneratedAt = null;

    // ── DB connection ────────────────────────────────────────────────────
    public string $connRead = 'psql_conRead';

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
    // Helpers — session, level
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

    // ─────────────────────────────────────────────────────────────────────
    // Report orchestrator
    // ─────────────────────────────────────────────────────────────────────

    public function loadReport(): void
    {
        $this->reportData       = [];
        $this->totals           = [];
        $this->showReport       = true;
        $this->reportGeneratedAt = now()->format('l jS F Y h:i:s A');

        $prefix = config('jblbConf.headLine') . ' Lot MIS';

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
    // Core SQL builder — aggregates lot_master data using FILTER
    // ─────────────────────────────────────────────────────────────────────

    private function buildLotMisSql(string $groupCol, string $extraWhere = ''): string
    {
        $where = $extraWhere ? "AND {$extraWhere}" : '';

        return "
            SELECT
                {$groupCol} AS group_code,
                d.lot_no,
                d.verified_by,
                d.approved_by,
                d.detail_status
            FROM cross_check.ay_lot_details d
            WHERE 1=1 {$where}
        ";
    }

    private function buildRemainingSql(string $groupCol, string $extraWhere = ''): string
    {
        $where = $extraWhere ? "AND {$extraWhere}" : '';

        return "
            SELECT
                {$groupCol} AS group_code,
                COUNT(1) AS remaining_ben
            FROM cross_check.family_members_apy_july_eligible
            WHERE is_eligible = TRUE AND lot_no = 0 {$where}
            GROUP BY {$groupCol}
        ";
    }

    private function getRemainingCountsMap(string $groupCol, string $extraWhere = '', array $bindings = []): array
    {
        $sql = $this->buildRemainingSql($groupCol, $extraWhere);
        $rows = $this->runQuery($sql, $bindings);
        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row->group_code] = (int) $row->remaining_ben;
        }
        return $map;
    }

    // ─────────────────────────────────────────────────────────────────────
    // Raw query runner
    // ─────────────────────────────────────────────────────────────────────

    private function runQuery(string $sql, array $bindings = []): iterable
    {
        try {
            return DB::connection($this->connRead)->cursor($sql, $bindings);
        } catch (\Exception $e) {
            Log::error("LotMisReport query error: " . $e->getMessage());
            return collect();
        }
    }

    // ─────────────────────────────────────────────────────────────────────
    // Stats builder
    // ─────────────────────────────────────────────────────────────────────

    private function buildStats(iterable $rows, array $remainingMap = []): array
    {
        $stats = [];
        $lotsTracker = [];

        foreach ($rows as $row) {
            $code = (int) $row->group_code;
            $lotNo = $row->lot_no;
            $verified = $row->verified_by !== null;
            $approved = $row->approved_by !== null;
            $status = (int) $row->detail_status;

            if (! isset($stats[$code])) {
                $stats[$code] = $this->emptyStats();
                $lotsTracker[$code] = [
                    'total'    => [],
                    'pending'  => [],
                    'verified' => [],
                    'approved' => [],
                ];
            }

            $stats[$code]['total_ben']++;

            $isRejected = ($status === -1 || $status === -3);

            if ($isRejected) {
                $stats[$code]['rejected_ben']++;
            } else {
                if (! $verified) {
                    $stats[$code]['pending_ben']++;
                } elseif (! $approved) {
                    $stats[$code]['verified_ben']++;
                } else {
                    $stats[$code]['approved_ben']++;
                }
            }

            $lotsTracker[$code]['total'][$lotNo] = true;

            if (! $verified) {
                $lotsTracker[$code]['pending'][$lotNo] = true;
            } elseif (! $approved) {
                $lotsTracker[$code]['verified'][$lotNo] = true;
            } else {
                $lotsTracker[$code]['approved'][$lotNo] = true;
            }
        }

        foreach ($lotsTracker as $code => $tracker) {
            $stats[$code]['total_lots']    = count($tracker['total']);
            $stats[$code]['pending_lots']  = count($tracker['pending']);
            $stats[$code]['verified_lots'] = count($tracker['verified']);
            $stats[$code]['approved_lots'] = count($tracker['approved']);
            $stats[$code]['rejected_lots'] = 0;
        }

        foreach ($remainingMap as $code => $remBen) {
            if (! isset($stats[$code])) {
                $stats[$code] = $this->emptyStats();
            }
            $stats[$code]['remaining_ben']  = $remBen;
        }

        return $stats;
    }

    private function emptyStats(): array
    {
        return [
            'total_lots'     => 0,
            'total_ben'      => 0,
            'remaining_ben'  => 0,
            'pending_lots'   => 0,
            'pending_ben'    => 0,
            'verified_lots'  => 0,
            'verified_ben'   => 0,
            'approved_lots'  => 0,
            'approved_ben'   => 0,
            'rejected_lots'  => 0,
            'rejected_ben'   => 0,
            'cancelled_lots' => 0,
            'cancelled_ben'  => 0,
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
    // Report Data Fetchers
    // ─────────────────────────────────────────────────────────────────────

    /** State → District Wise */
    private function getDistrictReport(): array
    {
        $sql  = $this->buildLotMisSql('d.lgd_district_code');
        $rows = $this->runQuery($sql);
        $remainingMap = $this->getRemainingCountsMap('lgd_district_code');
        $stats = $this->buildStats($rows, $remainingMap);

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
        $sql  = $this->buildLotMisSql(
            'd.local_body_code',
            'd.lgd_district_code = ? AND d.local_body_code IS NOT NULL'
        );
        $rows  = $this->runQuery($sql, [$districtId]);
        $remainingMap = $this->getRemainingCountsMap(
            'created_by_local_body_code',
            'lgd_district_code = ? AND created_by_local_body_code IS NOT NULL',
            [$districtId]
        );
        $stats = $this->buildStats($rows, $remainingMap);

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
        $sql  = $this->buildLotMisSql(
            'd.local_body_code',
            'd.lgd_district_code = ? AND d.local_body_code IS NOT NULL'
        );
        $rows  = $this->runQuery($sql, [$districtId]);
        $remainingMap = $this->getRemainingCountsMap(
            'created_by_local_body_code',
            'lgd_district_code = ? AND created_by_local_body_code IS NOT NULL',
            [$districtId]
        );
        $stats = $this->buildStats($rows, $remainingMap);

        $locations = Block::where('district_id', $districtId)->orderBy('name', 'asc')->get()
            ->map(fn($b) => (object)['location_id' => $b->lgd_code, 'location_name' => strtoupper($b->name)])
            ->all();

        return $this->mergeStats($locations, $stats);
    }

    /** District + Urban → Subdivision Wise */
    private function getSubdivisionReport(int $districtId): array
    {
        $sql  = $this->buildLotMisSql(
            'd.local_body_code',
            'd.lgd_district_code = ? AND d.local_body_code IS NOT NULL'
        );
        $rows  = $this->runQuery($sql, [$districtId]);
        $remainingMap = $this->getRemainingCountsMap(
            'created_by_local_body_code',
            'lgd_district_code = ? AND created_by_local_body_code IS NOT NULL',
            [$districtId]
        );
        $stats = $this->buildStats($rows, $remainingMap);

        $locations = Subdivision::where('district_id', $districtId)->orderBy('name', 'asc')->get()
            ->map(fn($s) => (object)['location_id' => $s->ref_code, 'location_name' => strtoupper($s->name)])
            ->all();

        return $this->mergeStats($locations, $stats);
    }

    /** Subdivision selected → Municipality Wise */
    private function getMunicipalityReport(int $subdivisionId, int $districtId): array
    {
        $sql  = $this->buildLotMisSql(
            'd.lgd_block_mc_code',
            'd.lgd_district_code = ? AND d.lgd_block_mc_code IS NOT NULL'
        );
        $rows  = $this->runQuery($sql, [$districtId]);
        $remainingMap = $this->getRemainingCountsMap(
            'lgd_block_mc_code',
            'lgd_district_code = ? AND created_by_local_body_code = ? AND lgd_block_mc_code IS NOT NULL',
            [$districtId, $subdivisionId]
        );
        $stats = $this->buildStats($rows, $remainingMap);

        $locations = [];
        try {
            $locations = DB::connection('psql_mis')->select(
                "SELECT lgd_code AS location_id, name AS location_name
                 FROM public.municipalities WHERE subdivision_id = ? ORDER BY name",
                [$subdivisionId]
            );
        } catch (\Exception $e) {
            Log::error("LotMisReport Municipality locations: " . $e->getMessage());
        }

        return $this->mergeStats($locations, $stats);
    }

    /** Block selected → GP Wise */
    private function getGPReport(int $blockId, int $districtId): array
    {
        $extraWhere = 'd.lgd_district_code = ? AND d.lgd_gp_ward_code IS NOT NULL';
        $bindings = [$districtId];

        if ($this->gp_ward) {
            $extraWhere .= ' AND d.lgd_gp_ward_code = ?';
            $bindings[] = (int) $this->gp_ward;
        }

        $sql  = $this->buildLotMisSql('d.lgd_gp_ward_code', $extraWhere);
        $rows  = $this->runQuery($sql, $bindings);

        $remWhere = 'lgd_district_code = ? AND lgd_block_mc_code = ? AND lgd_gp_ward_code IS NOT NULL';
        $remBindings = [$districtId, $blockId];
        if ($this->gp_ward) {
            $remWhere .= ' AND lgd_gp_ward_code = ?';
            $remBindings[] = (int) $this->gp_ward;
        }
        $remainingMap = $this->getRemainingCountsMap('lgd_gp_ward_code', $remWhere, $remBindings);
        $stats = $this->buildStats($rows, $remainingMap);

        $locations = [];
        try {
            $query = "SELECT lgd_code AS location_id, name AS location_name FROM public.panchayats WHERE block_id = ?";
            $params = [$blockId];
            if ($this->gp_ward) {
                $query .= " AND lgd_code = ?";
                $params[] = $this->gp_ward;
            }
            $query .= " ORDER BY name";
            $locations = DB::connection('psql_mis')->select($query, $params);
        } catch (\Exception $e) {
            Log::error("LotMisReport GP locations: " . $e->getMessage());
        }

        return $this->mergeStats($locations, $stats);
    }

    /** Municipality selected → Ward Wise */
    private function getWardReport(int $municipalityId, int $districtId): array
    {
        $extraWhere = 'd.lgd_district_code = ? AND d.lgd_gp_ward_code IS NOT NULL';
        $bindings = [$districtId];

        if ($this->gp_ward) {
            $extraWhere .= ' AND d.lgd_gp_ward_code = ?';
            $bindings[] = (int) $this->gp_ward;
        }

        $sql  = $this->buildLotMisSql('d.lgd_gp_ward_code', $extraWhere);
        $rows  = $this->runQuery($sql, $bindings);

        $remWhere = 'lgd_district_code = ? AND lgd_block_mc_code = ? AND lgd_gp_ward_code IS NOT NULL';
        $remBindings = [$districtId, $municipalityId];
        if ($this->gp_ward) {
            $remWhere .= ' AND lgd_gp_ward_code = ?';
            $remBindings[] = (int) $this->gp_ward;
        }
        $remainingMap = $this->getRemainingCountsMap('lgd_gp_ward_code', $remWhere, $remBindings);
        $stats = $this->buildStats($rows, $remainingMap);

        $locations = [];
        try {
            $query = "SELECT lgd_code AS location_id, name AS location_name FROM public.wards WHERE municipality_id = ?";
            $params = [$municipalityId];
            if ($this->gp_ward) {
                $query .= " AND id = ?";
                $params[] = (int) $this->gp_ward;
            }
            $query .= " ORDER BY name";
            $locations = DB::connection('psql_mis')->select($query, $params);
        } catch (\Exception $e) {
            Log::error("LotMisReport Ward locations: " . $e->getMessage());
        }

        return $this->mergeStats($locations, $stats);
    }

    // ─────────────────────────────────────────────────────────────────────
    // Totals
    // ─────────────────────────────────────────────────────────────────────

    private function calculateTotals(array $data): array
    {
        $keys = array_keys($this->emptyStats());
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
            'Remaining Beneficiaries',
            'Total Lots',
            'Total Beneficiaries',
            'Pending Lots',
            'Pending Beneficiaries',
            'Verified Lots',
            'Verified Beneficiaries',
            'Approved Lots',
            'Approved Beneficiaries',
            'Rejected Beneficiaries',
        ];

        $exportData = collect($this->reportData)->map(function ($row, $i) use ($loc) {
            return [
                'Sl. No.'                  => $i + 1,
                $loc                       => $row['location_name'],
                'Remaining Beneficiaries'  => (int) $row['remaining_ben'],
                'Total Lots'               => (int) $row['total_lots'],
                'Total Beneficiaries'      => (int) $row['total_ben'],
                'Pending Lots'             => (int) $row['pending_lots'],
                'Pending Beneficiaries'    => (int) $row['pending_ben'],
                'Verified Lots'            => (int) $row['verified_lots'],
                'Verified Beneficiaries'   => (int) $row['verified_ben'],
                'Approved Lots'            => (int) $row['approved_lots'],
                'Approved Beneficiaries'   => (int) $row['approved_ben'],
                'Rejected Beneficiaries'   => (int) $row['rejected_ben'],
            ];
        });

        if (! empty($this->totals)) {
            $t = $this->totals;
            $exportData->push([
                'Sl. No.'                  => '',
                $loc                       => 'Grand Total',
                'Remaining Beneficiaries'  => (int) $t['remaining_ben'],
                'Total Lots'               => (int) $t['total_lots'],
                'Total Beneficiaries'      => (int) $t['total_ben'],
                'Pending Lots'             => (int) $t['pending_lots'],
                'Pending Beneficiaries'    => (int) $t['pending_ben'],
                'Verified Lots'            => (int) $t['verified_lots'],
                'Verified Beneficiaries'   => (int) $t['verified_ben'],
                'Approved Lots'            => (int) $t['approved_lots'],
                'Approved Beneficiaries'   => (int) $t['approved_ben'],
                'Rejected Beneficiaries'   => (int) $t['rejected_ben'],
            ]);
        }

        $filename = 'lot_mis_report_'
            . strtolower(preg_replace('/[ \/]+/', '_', $loc))
            . '_' . now()->format('Ymd_His') . '.xlsx';

        return Excel::download(new DynamicTableExport($exportData, $headings), $filename);
    }

    // ─────────────────────────────────────────────────────────────────────
    // Render
    // ─────────────────────────────────────────────────────────────────────

    public function render()
    {
        return view('livewire.mis-report.lot-mis-report', [
            'locationLabel' => $this->getLocationLabel(),
        ]);
    }
}

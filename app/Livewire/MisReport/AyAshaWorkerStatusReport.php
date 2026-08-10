<?php

namespace App\Livewire\MisReport;

use App\Exports\DynamicTableExport;
use App\Facades\ZoneDB;
use App\Models\Block;
use App\Models\District;
use App\Models\Municipality;
use App\Models\Panchayat;
use App\Models\Subdivision;
use App\Models\Ward;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\On;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;

class AyAshaWorkerStatusReport extends Component
{
    // ── LGD Filter parameters ────────────────────────────────────────────────
    public $district_id = null;
    public $rural_urban = null; // 1 = Urban · 2 = Rural
    public $subdivision_id = null;
    public $blockurban = null;
    public $gp_ward = null;
    public $date_type = null;
    public $filter_date = null;
    public $approval_date_type = null;
    public $approval_filter_date = null;

    // ── Active Category Tab State ──────────────────────────────────────────
    public string $activeCategoryTab = 'asha';
    public array $selectedCategoryTabs = ['asha'];
    public bool $isMultiSelectMode = false;
    public string $matchOperator = 'AND';

    /**
     * Fully Dynamic & Extensible Report Tabs Definition.
     * New tabs can be added here seamlessly in the future.
     */
    public array $reportTabs = [
        'asha' => [
            'name' => 'Asha Worker',
            'icon' => 'user-group',
            'base_where' => 'fm.govt_asha = TRUE',
            'columns' => [
                [
                    'key' => 'total_approved_asha',
                    'label' => 'Action Pending for ASHA Worker',
                    'sub_label' => '',
                    'sql' => 'COUNT(1) FILTER (WHERE fm.next_level_role_id = 30 AND fm.govt_asha = TRUE)',
                    'header_bg' => 'bg-emerald-900/60 text-emerald-100',
                    'cell_class' => 'text-emerald-700 dark:text-emerald-300 bg-emerald-50/20',
                    'total_bg' => 'text-emerald-900 bg-emerald-100/80',
                ],
                [
                    'key' => 'total_holdup_asha',
                    'label' => 'Total Hold Up Asha',
                    'sub_label' => '',
                    'sql' => 'COUNT(1) FILTER (WHERE fm.next_level_role_id = 25 AND fm.govt_asha = TRUE)',
                    'header_bg' => 'bg-amber-900/60 text-amber-100',
                    'cell_class' => 'text-amber-700 dark:text-amber-300 bg-amber-50/20',
                    'total_bg' => 'text-amber-900 bg-amber-200/80',
                ],
                [
                    'key' => 'total_rejected_asha',
                    'label' => 'Rejected Asha Worker',
                    'sub_label' => '',
                    'sql' => 'COUNT(1) FILTER (WHERE fm.next_level_role_id = -104 AND fm.govt_asha = TRUE)',
                    'header_bg' => 'bg-rose-900/60 text-rose-100',
                    'cell_class' => 'text-rose-700 dark:text-rose-300 bg-rose-50/20',
                    'total_bg' => 'text-rose-900 bg-rose-100/80',
                ],
            ]
        ],
        'three_room_urb' => [
            'name' => '>3 pucca rooms in ULB',
            'icon' => 'home',
            'base_where' => 'fm.three_room_urb = true',
            'columns' => [
                [
                    'key' => 'total_approved_three_room_urb',
                    'label' => 'Action Pending for >3 Rooms in ULB',
                    'sub_label' => '',
                    'sql' => 'COUNT(1) FILTER (WHERE fm.next_level_role_id = 30 AND fm.three_room_urb = true)',
                    'header_bg' => 'bg-emerald-900/60 text-emerald-100',
                    'cell_class' => 'text-emerald-700 dark:text-emerald-300 bg-emerald-50/20',
                    'total_bg' => 'text-emerald-900 bg-emerald-100/80',
                ],
                [
                    'key' => 'total_holdup_three_room_urb',
                    'label' => 'Total Hold Up >3 Rooms',
                    'sub_label' => '',
                    'sql' => 'COUNT(1) FILTER (WHERE fm.next_level_role_id = 25 AND fm.three_room_urb = true)',
                    'header_bg' => 'bg-amber-900/60 text-amber-100',
                    'cell_class' => 'text-amber-700 dark:text-amber-300 bg-amber-50/20',
                    'total_bg' => 'text-amber-900 bg-amber-200/80',
                ],
                [
                    'key' => 'total_rejected_three_room_urb',
                    'label' => 'Rejected >3 Rooms',
                    'sub_label' => '',
                    'sql' => 'COUNT(1) FILTER (WHERE fm.next_level_role_id = -104 AND fm.three_room_urb = true)',
                    'header_bg' => 'bg-rose-900/60 text-rose-100',
                    'cell_class' => 'text-rose-700 dark:text-rose-300 bg-rose-50/20',
                    'total_bg' => 'text-rose-900 bg-rose-100/80',
                ],
            ]
        ],
        'oth_madrassah' => [
            'name' => 'Child Studying in Unrecognised Inst.',
            'icon' => 'academic-cap',
            'base_where' => 'fm.oth_madrassah = true',
            'columns' => [
                [
                    'key' => 'total_approved_oth_madrassah',
                    'label' => 'Action Pending for Unrecognised Inst.',
                    'sub_label' => '',
                    'sql' => 'COUNT(1) FILTER (WHERE fm.next_level_role_id = 30 AND fm.oth_madrassah = true)',
                    'header_bg' => 'bg-emerald-900/60 text-emerald-100',
                    'cell_class' => 'text-emerald-700 dark:text-emerald-300 bg-emerald-50/20',
                    'total_bg' => 'text-emerald-900 bg-emerald-100/80',
                ],
                [
                    'key' => 'total_holdup_oth_madrassah',
                    'label' => 'Total Hold Up Unrecognised Inst.',
                    'sub_label' => '',
                    'sql' => 'COUNT(1) FILTER (WHERE fm.next_level_role_id = 25 AND fm.oth_madrassah = true)',
                    'header_bg' => 'bg-amber-900/60 text-amber-100',
                    'cell_class' => 'text-amber-700 dark:text-amber-300 bg-amber-50/20',
                    'total_bg' => 'text-amber-900 bg-amber-200/80',
                ],
                [
                    'key' => 'total_rejected_oth_madrassah',
                    'label' => 'Rejected Unrecognised Inst.',
                    'sub_label' => '',
                    'sql' => 'COUNT(1) FILTER (WHERE fm.next_level_role_id = -104 AND fm.oth_madrassah = true)',
                    'header_bg' => 'bg-rose-900/60 text-rose-100',
                    'cell_class' => 'text-rose-700 dark:text-rose-300 bg-rose-50/20',
                    'total_bg' => 'text-rose-900 bg-rose-100/80',
                ],
            ]
        ],
        'land_mu_corp' => [
            'name' => 'Holding >50 Dec. Land (Corp.)',
            'icon' => 'scale',
            'base_where' => 'fm.land_mu_corp = true',
            'columns' => [
                [
                    'key' => 'total_approved_land_mu_corp',
                    'label' => 'Action Pending for >50 Dec. Land',
                    'sub_label' => '',
                    'sql' => 'COUNT(1) FILTER (WHERE fm.next_level_role_id = 30 AND fm.land_mu_corp = true)',
                    'header_bg' => 'bg-emerald-900/60 text-emerald-100',
                    'cell_class' => 'text-emerald-700 dark:text-emerald-300 bg-emerald-50/20',
                    'total_bg' => 'text-emerald-900 bg-emerald-100/80',
                ],
                [
                    'key' => 'total_holdup_land_mu_corp',
                    'label' => 'Total Hold Up >50 Dec. Land',
                    'sub_label' => '',
                    'sql' => 'COUNT(1) FILTER (WHERE fm.next_level_role_id = 25 AND fm.land_mu_corp = true)',
                    'header_bg' => 'bg-amber-900/60 text-amber-100',
                    'cell_class' => 'text-amber-700 dark:text-amber-300 bg-amber-50/20',
                    'total_bg' => 'text-amber-900 bg-amber-200/80',
                ],
                [
                    'key' => 'total_rejected_land_mu_corp',
                    'label' => 'Rejected >50 Dec. Land',
                    'sub_label' => '',
                    'sql' => 'COUNT(1) FILTER (WHERE fm.next_level_role_id = -104 AND fm.land_mu_corp = true)',
                    'header_bg' => 'bg-rose-900/60 text-rose-100',
                    'cell_class' => 'text-rose-700 dark:text-rose-300 bg-rose-50/20',
                    'total_bg' => 'text-rose-900 bg-rose-100/80',
                ],
            ]
        ],
    ];

    // ── Data & UI state ────────────────────────────────────────────────────
    public string $reportLevel = 'state';
    public array $reportData = [];
    public array $totals = [];
    public array $tabCounts = [];
    public bool $showReport = true;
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

    public function setCategoryTab(string $tab): void
    {
        if (array_key_exists($tab, $this->reportTabs)) {
            $this->dispatch('showLoader');
            try {
                if ($this->isMultiSelectMode) {
                    if (in_array($tab, $this->selectedCategoryTabs)) {
                        if (count($this->selectedCategoryTabs) > 1) {
                            $this->selectedCategoryTabs = array_values(array_diff($this->selectedCategoryTabs, [$tab]));
                        }
                    } else {
                        $this->selectedCategoryTabs[] = $tab;
                    }
                    $this->activeCategoryTab = end($this->selectedCategoryTabs);
                } else {
                    $this->selectedCategoryTabs = [$tab];
                    $this->activeCategoryTab = $tab;
                }
                $this->loadReport();
            } finally {
                $this->dispatch('hideLoader');
            }
        }
    }

    public function toggleMultiSelectMode(): void
    {
        $this->dispatch('showLoader');
        try {
            $this->isMultiSelectMode = !$this->isMultiSelectMode;
            if (!$this->isMultiSelectMode) {
                $this->selectedCategoryTabs = [$this->activeCategoryTab ?? 'asha'];
            }
            $this->loadReport();
        } finally {
            $this->dispatch('hideLoader');
        }
    }

    public function selectAllCategories(): void
    {
        $this->dispatch('showLoader');
        try {
            $this->isMultiSelectMode = true;
            $this->selectedCategoryTabs = array_keys($this->reportTabs);
            $this->loadReport();
        } finally {
            $this->dispatch('hideLoader');
        }
    }

    public function setMatchOperator(string $op): void
    {
        if (in_array(strtoupper($op), ['AND', 'OR'])) {
            $this->dispatch('showLoader');
            try {
                $this->matchOperator = strtoupper($op);
                $this->loadReport();
            } finally {
                $this->dispatch('hideLoader');
            }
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
                Log::error('AyAshaWorkerStatusReport Connection error: ' . $e->getMessage());
            }
        }

        return ['zone1_read', 'zone2_read'];
    }

    public function getCurrentTabConfigProperty(): array
    {
        $selectedKeys = array_values(array_intersect(array_keys($this->reportTabs), $this->selectedCategoryTabs));
        if (empty($selectedKeys)) {
            $selectedKeys = ['asha'];
        }

        // Single tab selected
        if (count($selectedKeys) === 1) {
            $key = $selectedKeys[0];
            return $this->reportTabs[$key] ?? $this->reportTabs['asha'];
        }

        // Multiple tabs selected
        $names = [];
        $orWhereClauses = [];
        $matchWhereClauses = [];
        $columns = [];

        foreach ($selectedKeys as $key) {
            $tab = $this->reportTabs[$key];
            $names[] = $tab['name'];
            $orWhereClauses[] = "(" . $tab['base_where'] . ")";
            $matchWhereClauses[] = "(" . $tab['base_where'] . ")";

            foreach ($tab['columns'] as $col) {
                $columns[] = $col;
            }
        }

        $baseWhere = "(" . implode(" OR ", $orWhereClauses) . ")";
        $joinOp = $this->matchOperator === 'OR' ? ' OR ' : ' AND ';
        $combinedWhere = implode($joinOp, $matchWhereClauses);
        $combinedLabelSuffix = $this->matchOperator === 'OR' ? 'ANY' : 'ALL';

        $isAllSelected = count($selectedKeys) === count($this->reportTabs);
        $displayName = $isAllSelected ? "All Categories Combined" : "Combined Categories (" . count($selectedKeys) . " Selected)";
        $categoryListText = implode(' | ', $names);

        // Add Combined Summary Columns
        $columns[] = [
            'key' => 'total_approved_combined',
            'label' => "Combined Action Pending ({$combinedLabelSuffix})",
            'sub_label' => "Matching {$this->matchOperator} condition",
            'sql' => "COUNT(1) FILTER (WHERE fm.next_level_role_id = 30 AND ({$combinedWhere}))",
            'header_bg' => 'bg-emerald-950 text-emerald-100 ring-1 ring-emerald-400/30',
            'cell_class' => 'text-emerald-800 dark:text-emerald-200 bg-emerald-100/50 font-extrabold',
            'total_bg' => 'text-emerald-950 bg-emerald-300/80 font-black',
        ];
        $columns[] = [
            'key' => 'total_holdup_combined',
            'label' => "Combined Total Hold Up ({$combinedLabelSuffix})",
            'sub_label' => "Matching {$this->matchOperator} condition",
            'sql' => "COUNT(1) FILTER (WHERE fm.next_level_role_id = 25 AND ({$combinedWhere}))",
            'header_bg' => 'bg-amber-950 text-amber-100 ring-1 ring-amber-400/30',
            'cell_class' => 'text-amber-800 dark:text-amber-200 bg-amber-100/50 font-extrabold',
            'total_bg' => 'text-amber-950 bg-amber-300/80 font-black',
        ];
        $columns[] = [
            'key' => 'total_rejected_combined',
            'label' => "Combined Rejected ({$combinedLabelSuffix})",
            'sub_label' => "Matching {$this->matchOperator} condition",
            'sql' => "COUNT(1) FILTER (WHERE fm.next_level_role_id = -104 AND ({$combinedWhere}))",
            'header_bg' => 'bg-rose-950 text-rose-100 ring-1 ring-rose-400/30',
            'cell_class' => 'text-rose-800 dark:text-rose-200 bg-rose-100/50 font-extrabold',
            'total_bg' => 'text-rose-950 bg-rose-300/80 font-black',
        ];

        return [
            'name' => $displayName,
            'category_list_text' => $categoryListText,
            'icon' => 'squares-plus',
            'base_where' => $baseWhere,
            'columns' => $columns,
        ];
    }

    public function loadReport(): void
    {
        $this->reportData = [];
        $this->totals = [];
        $this->showReport = true;
        $this->reportGeneratedAt = now()->format('l jS F Y h:i:s A');

        $tabName = $this->currentTabConfig['name'] ?? 'Report';
        $prefix = "{$tabName} Status MIS Report";

        switch ($this->reportLevel) {
            case 'state':
                $this->reportHeading = "{$prefix} — District Wise Summary";
                $this->reportData = $this->getDistrictReport();
                break;

            case 'block-subdivision':
                $this->reportHeading = "{$prefix} — Block & Sub-Division Wise Summary";
                $this->reportData = $this->getBlockSubdivisionReport($this->district_id);
                break;

            case 'block':
                $this->reportHeading = "{$prefix} — Block Wise Summary";
                $this->reportData = $this->getBlockReport($this->district_id);
                break;

            case 'subdivision':
                $this->reportHeading = "{$prefix} — Sub-Division Wise Summary";
                $this->reportData = $this->getSubdivisionReport($this->district_id);
                break;

            case 'municipality':
                $this->reportHeading = "{$prefix} — Municipality Wise Summary";
                $this->reportData = $this->getMunicipalityReport($this->subdivision_id, $this->district_id);
                break;

            case 'gp':
                $this->reportHeading = "{$prefix} — Gram Panchayat Wise Summary";
                $this->reportData = $this->getGPReport($this->blockurban, $this->district_id);
                break;

            case 'ward':
                $this->reportHeading = "{$prefix} — Ward Wise Summary";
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
        $tab = $this->currentTabConfig;
        $baseWhere = $tab['base_where'] ?? '1=1';
        $where = "AND {$baseWhere}";
        if ($extraWhere) {
            $where .= " AND {$extraWhere}";
        }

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
                $dateWhere .= " AND fm.approval_datetime::date <= '" . addslashes($this->approval_filter_date) . "'";
            } elseif ($this->approval_date_type === 'after') {
                $dateWhere .= " AND fm.approval_datetime::date >= '" . addslashes($this->approval_filter_date) . "'";
            }
        }

        $columnSqls = [];
        foreach ($tab['columns'] as $col) {
            $columnSqls[] = "{$col['sql']} AS {$col['key']}";
        }
        $selectCols = implode(",\n", $columnSqls);

        return "
            SELECT
                fm.{$groupCol} AS group_code,
                {$selectCols}
            FROM dbt_apy.family_members fm
            WHERE fm.is_deleted = false AND fm.applying_for_annapurna_bhandar = true {$where} {$dateWhere}
            GROUP BY fm.{$groupCol}
        ";
    }

    private function fetchAndMergeStats(
        array $connections,
        string $groupCol,
        string $extraWhere = '',
        array $bindings = []
    ): array {
        $sql = $this->buildMembersSql($groupCol, $extraWhere);
        $results = [];

        foreach ($connections as $conn) {
            try {
                $rows = DB::connection($conn)->select($sql, $bindings);
                if (is_array($rows)) {
                    $results = array_merge($results, $rows);
                }
            } catch (\Exception $e) {
                Log::error("AyAshaWorkerStatusReport fetchAndMergeStats [{$conn}]: " . $e->getMessage());
            }
        }

        $tab = $this->currentTabConfig;
        $stats = [];

        foreach ($results as $row) {
            $code = (int) $row->group_code;
            if (!isset($stats[$code])) {
                $stats[$code] = $this->emptyStats();
            }
            foreach ($tab['columns'] as $col) {
                $k = $col['key'];
                $stats[$code][$k] += (int) ($row->{$k} ?? 0);
            }
        }

        return $stats;
    }

    private function emptyStats(): array
    {
        $tab = $this->currentTabConfig;
        $empty = [];
        foreach ($tab['columns'] as $col) {
            $empty[$col['key']] = 0;
        }
        return $empty;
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
        $stats = $this->fetchAndMergeStats($this->resolveConnections(), 'lgd_district_code');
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
        $blockStats = $this->fetchAndMergeStats(
            $this->resolveConnections(),
            'lgd_block_mc_code',
            'fm.lgd_district_code = ? AND fm.lgd_block_mc_code IS NOT NULL',
            [$districtId]
        );

        $subdivisionStats = $this->fetchAndMergeStats(
            $this->resolveConnections(),
            'created_by_local_body_code',
            'fm.lgd_district_code = ? AND fm.created_by_local_body_code IS NOT NULL',
            [$districtId]
        );

        $stats = $blockStats + $subdivisionStats;

        $blocks = Block::where('district_id', $districtId)->orderBy('name', 'asc')->get()
            ->map(fn($b) => (object) ['location_id' => $b->lgd_code, 'location_name' => strtoupper($b->name) . ' (Block)']);

        $subdivisions = Subdivision::where('district_id', $districtId)->orderBy('name', 'asc')->get()
            ->map(fn($s) => (object) ['location_id' => $s->ref_code, 'location_name' => strtoupper($s->name) . ' (Sub-Div)']);

        $locations = $blocks->concat($subdivisions)->sortBy('location_name')->values()->all();

        return $this->mergeStats($locations, $stats);
    }

    private function getBlockReport(int $districtId): array
    {
        $stats = $this->fetchAndMergeStats(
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

    private function getSubdivisionReport(int $districtId): array
    {
        $stats = $this->fetchAndMergeStats(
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

    private function getMunicipalityReport(int $subdivisionId, int $districtId): array
    {
        $stats = $this->fetchAndMergeStats(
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
            Log::error('AyAshaWorkerStatusReport Municipality locations error: ' . $e->getMessage());
        }

        return $this->mergeStats($locations, $stats);
    }

    private function getGPReport(int $blockId, int $districtId): array
    {
        $stats = $this->fetchAndMergeStats(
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
            Log::error('AyAshaWorkerStatusReport GP locations error: ' . $e->getMessage());
        }

        return $this->mergeStats($locations, $stats);
    }

    private function getWardReport(int $municipalityId, int $districtId): array
    {
        $stats = $this->fetchAndMergeStats(
            $this->resolveConnections(),
            'lgd_gp_ward_code',
            'fm.lgd_district_code = ? AND fm.lgd_block_mc_code = ? AND fm.lgd_gp_ward_code IS NOT NULL',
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
            Log::error('AyAshaWorkerStatusReport Ward locations error: ' . $e->getMessage());
        }

        return $this->mergeStats($locations, $stats);
    }

    private function calculateTotals(array $data): array
    {
        $tab = $this->currentTabConfig;
        $totals = [];
        foreach ($tab['columns'] as $col) {
            $totals[$col['key']] = 0;
        }

        foreach ($data as $row) {
            foreach ($tab['columns'] as $col) {
                $k = $col['key'];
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
        $tab = $this->currentTabConfig;

        $colHeaders = [$loc];
        foreach ($tab['columns'] as $col) {
            $colHeaders[] = $col['label'] . ' ' . $col['sub_label'];
        }

        $criteria = [];
        if (!empty($this->filter_date) && !empty($this->date_type)) {
            $criteria[] = "Application Date: " . ucfirst($this->date_type) . " " . $this->filter_date;
        }
        if (!empty($this->approval_filter_date) && !empty($this->approval_date_type)) {
            $criteria[] = "Approval Date: " . ucfirst($this->approval_date_type) . " " . $this->approval_filter_date;
        }
        $criteriaText = !empty($criteria) ? implode(' | ', $criteria) : '';

        $selectedKeys = array_values(array_intersect(array_keys($this->reportTabs), $this->selectedCategoryTabs));
        if (count($selectedKeys) > 1) {
            $names = [];
            foreach ($selectedKeys as $k) {
                $names[] = $this->reportTabs[$k]['name'] ?? $k;
            }
            $isAll = count($selectedKeys) === count($this->reportTabs);
            $reportTitle = ($isAll ? 'All Categories Combined' : 'Combined Categories') . ' Status MIS Report';
            $categoryHeader = 'Categories Included: ' . implode(' | ', $names) . " [Match Logic: {$this->matchOperator}]";
        } else {
            $reportTitle = $tab['name'] . ' Status MIS Report';
            $categoryHeader = 'Category: ' . $tab['name'];
        }

        $headings = [
            [$reportTitle],
            [$categoryHeader . ($criteriaText ? " | Filter Criteria: {$criteriaText}" : '')],
            [''],
            array_merge(['Sl. No.'], $colHeaders)
        ];

        $exportData = collect($this->reportData)->map(function ($row, $i) use ($loc, $tab) {
            $item = [
                'Sl. No.' => $i + 1,
                $loc => $row['location_name'],
            ];
            foreach ($tab['columns'] as $col) {
                $headerName = $col['label'] . ' ' . $col['sub_label'];
                $item[$headerName] = (int) ($row[$col['key']] ?? 0);
            }
            return $item;
        });

        if (!empty($this->totals)) {
            $t = $this->totals;
            $grandItem = [
                'Sl. No.' => '',
                $loc => 'Grand Total',
            ];
            foreach ($tab['columns'] as $col) {
                $headerName = $col['label'] . ' ' . $col['sub_label'];
                $grandItem[$headerName] = (int) ($t[$col['key']] ?? 0);
            }
            $exportData->push($grandItem);
        }

        $sanitizedTabName = preg_replace('/[^a-zA-Z0-9_]+/', '_', str_replace(['+', '>', '(', ')', '.'], '', $tab['name']));
        $filename = 'ay_' . strtolower(trim($sanitizedTabName, '_')) . '_report_'
            . strtolower(str_replace([' ', '/'], '_', $loc))
            . '_' . now()->format('Ymd_His') . '.xlsx';

        return Excel::download(new DynamicTableExport($exportData, $headings), $filename);
    }

    public function render()
    {
        return view('livewire.mis-report.ay-asha-worker-status-report', [
            'locationLabel' => $this->getLocationLabel(),
            'currentTab' => $this->currentTabConfig,
        ]);
    }
}

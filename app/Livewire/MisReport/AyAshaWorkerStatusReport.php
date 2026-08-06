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

    // ── Active Category Tab State ──────────────────────────────────────────
    public string $activeCategoryTab = 'asha';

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
                    'key' => 'total_asha_applications',
                    'label' => 'Total Applications',
                    'sub_label' => '',
                    'sql' => 'COUNT(1) FILTER (WHERE fm.next_level_role_id > 10 AND fm.govt_asha = TRUE)',
                    'header_bg' => 'bg-blue-900/60 text-blue-100',
                    'cell_class' => 'text-blue-700 dark:text-blue-300 bg-blue-50/20',
                    'total_bg' => 'text-blue-900 bg-blue-100/80',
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
                    'key' => 'total_approved_asha',
                    'label' => 'Approved Asha Worker',
                    'sub_label' => '',
                    'sql' => 'COUNT(1) FILTER (WHERE fm.next_level_role_id = 30 AND fm.govt_asha = TRUE)',
                    'header_bg' => 'bg-emerald-900/60 text-emerald-100',
                    'cell_class' => 'text-emerald-700 dark:text-emerald-300 bg-emerald-50/20',
                    'total_bg' => 'text-emerald-900 bg-emerald-100/80',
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
                [
                    'key' => 'total_all_asha',
                    'label' => 'Total Asha Records',
                    'sub_label' => '',
                    'sql' => 'COUNT(1) FILTER (WHERE fm.next_level_role_id <> 0 AND fm.govt_asha = TRUE)',
                    'header_bg' => 'bg-gray-900 text-gray-200',
                    'cell_class' => 'text-gray-800 dark:text-gray-100 bg-gray-50/40 font-black',
                    'total_bg' => 'text-gray-950 bg-amber-200',
                ]
            ]
        ],
        'three_room_urb' => [
            'name' => '>3 pucca rooms in ULB',
            'icon' => 'home',
            'base_where' => 'fm.three_room_urb = true',
            'columns' => [
                [
                    'key' => 'total_three_room_urb_applications',
                    'label' => 'Total >3 Rooms Applications',
                    'sub_label' => '',
                    'sql' => 'COUNT(1) FILTER (WHERE fm.next_level_role_id > 10 AND fm.three_room_urb = true)',
                    'header_bg' => 'bg-blue-900/60 text-blue-100',
                    'cell_class' => 'text-blue-700 dark:text-blue-300 bg-blue-50/20',
                    'total_bg' => 'text-blue-900 bg-blue-100/80',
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
                    'key' => 'total_approved_three_room_urb',
                    'label' => 'Approved >3 Rooms',
                    'sub_label' => '',
                    'sql' => 'COUNT(1) FILTER (WHERE fm.next_level_role_id = 30 AND fm.three_room_urb = true)',
                    'header_bg' => 'bg-emerald-900/60 text-emerald-100',
                    'cell_class' => 'text-emerald-700 dark:text-emerald-300 bg-emerald-50/20',
                    'total_bg' => 'text-emerald-900 bg-emerald-100/80',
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
                [
                    'key' => 'total_all_three_room_urb',
                    'label' => 'Total >3 Rooms Records',
                    'sub_label' => '',
                    'sql' => 'COUNT(1) FILTER (WHERE fm.next_level_role_id <> 0 AND fm.three_room_urb = true)',
                    'header_bg' => 'bg-gray-900 text-gray-200',
                    'cell_class' => 'text-gray-800 dark:text-gray-100 bg-gray-50/40 font-black',
                    'total_bg' => 'text-gray-950 bg-amber-200',
                ]
            ]
        ],
        'oth_madrassah' => [
            'name' => 'Child Studying in Unrecognised Inst.',
            'icon' => 'academic-cap',
            'base_where' => 'fm.oth_madrassah = true',
            'columns' => [
                [
                    'key' => 'total_oth_madrassah_applications',
                    'label' => 'Total Child Studying in Unrecognised Inst. Applications',
                    'sub_label' => '',
                    'sql' => 'COUNT(1) FILTER (WHERE fm.next_level_role_id > 10 AND fm.oth_madrassah = true)',
                    'header_bg' => 'bg-blue-900/60 text-blue-100',
                    'cell_class' => 'text-blue-700 dark:text-blue-300 bg-blue-50/20',
                    'total_bg' => 'text-blue-900 bg-blue-100/80',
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
                    'key' => 'total_approved_oth_madrassah',
                    'label' => 'Approved Unrecognised Inst.',
                    'sub_label' => '',
                    'sql' => 'COUNT(1) FILTER (WHERE fm.next_level_role_id = 30 AND fm.oth_madrassah = true)',
                    'header_bg' => 'bg-emerald-900/60 text-emerald-100',
                    'cell_class' => 'text-emerald-700 dark:text-emerald-300 bg-emerald-50/20',
                    'total_bg' => 'text-emerald-900 bg-emerald-100/80',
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
                [
                    'key' => 'total_all_oth_madrassah',
                    'label' => 'Total Unrecognised Inst. Records',
                    'sub_label' => '',
                    'sql' => 'COUNT(1) FILTER (WHERE fm.next_level_role_id <> 0 AND fm.oth_madrassah = true)',
                    'header_bg' => 'bg-gray-900 text-gray-200',
                    'cell_class' => 'text-gray-800 dark:text-gray-100 bg-gray-50/40 font-black',
                    'total_bg' => 'text-gray-950 bg-amber-200',
                ]
            ]
        ],
        'land_mu_corp' => [
            'name' => 'Holding >50 Dec. Land (Corp.)',
            'icon' => 'scale',
            'base_where' => 'fm.land_mu_corp = true',
            'columns' => [
                [
                    'key' => 'total_land_mu_corp_applications',
                    'label' => 'Total Holding >50 Dec. Land Applications',
                    'sub_label' => '',
                    'sql' => 'COUNT(1) FILTER (WHERE fm.next_level_role_id > 10 AND fm.land_mu_corp = true)',
                    'header_bg' => 'bg-blue-900/60 text-blue-100',
                    'cell_class' => 'text-blue-700 dark:text-blue-300 bg-blue-50/20',
                    'total_bg' => 'text-blue-900 bg-blue-100/80',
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
                    'key' => 'total_approved_land_mu_corp',
                    'label' => 'Approved >50 Dec. Land',
                    'sub_label' => '',
                    'sql' => 'COUNT(1) FILTER (WHERE fm.next_level_role_id = 30 AND fm.land_mu_corp = true)',
                    'header_bg' => 'bg-emerald-900/60 text-emerald-100',
                    'cell_class' => 'text-emerald-700 dark:text-emerald-300 bg-emerald-50/20',
                    'total_bg' => 'text-emerald-900 bg-emerald-100/80',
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
                [
                    'key' => 'total_all_land_mu_corp',
                    'label' => 'Total >50 Dec. Land Records',
                    'sub_label' => '',
                    'sql' => 'COUNT(1) FILTER (WHERE fm.next_level_role_id <> 0 AND fm.land_mu_corp = true)',
                    'header_bg' => 'bg-gray-900 text-gray-200',
                    'cell_class' => 'text-gray-800 dark:text-gray-100 bg-gray-50/40 font-black',
                    'total_bg' => 'text-gray-950 bg-amber-200',
                ]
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

    protected $queryString = [
        'activeCategoryTab' => ['except' => 'asha'],
    ];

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

    public function setCategoryTab(string $tab): void
    {
        if (array_key_exists($tab, $this->reportTabs)) {
            $this->activeCategoryTab = $tab;
            $this->loadReport();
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
        return $this->reportTabs[$this->activeCategoryTab] ?? $this->reportTabs['asha'];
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
            WHERE fm.is_deleted = false AND fm.applying_for_annapurna_bhandar = true {$where}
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

        $headings = [
            [$tab['name'] . ' Status MIS Report'],
            ['Category: ' . $tab['name']],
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

        $filename = 'ay_' . strtolower(str_replace(' ', '_', $tab['name'])) . '_report_'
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

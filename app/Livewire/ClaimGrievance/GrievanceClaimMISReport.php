<?php

namespace App\Livewire\ClaimGrievance;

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

class GrievanceClaimMISReport extends Component
{
    public string $activeTab = 'claim'; // 'claim' or 'grievance'

    public $district_id = null;
    public $rural_urban = null;
    public $subdivision_id = null;
    public $blockurban = null;
    public $gp_ward = null;
    public $date_type = null;
    public $filter_date = null;

    public string $reportLevel = 'state';
    public array $reportData = [];
    public int $grandTotal = 0;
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

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['claim', 'grievance'])) {
            $this->activeTab = $tab;
            $this->loadReport();
        }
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
            try {
                $this->district_id = (int) Crypt::decryptString($select_lgd['district_id']);
            } catch (\Throwable $e) {
            }
        }
        if (!empty($select_lgd['block_id'])) {
            try {
                $this->blockurban = (int) Crypt::decryptString($select_lgd['block_id']);
                $this->rural_urban = 2;
            } catch (\Throwable $e) {
            }
        }
        if (!empty($select_lgd['subdivision_id'])) {
            try {
                $this->subdivision_id = (int) Crypt::decryptString($select_lgd['subdivision_id']);
                $this->rural_urban = 1;
            } catch (\Throwable $e) {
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

    private function resolveDistrictInfo(?int $districtId): array
    {
        if (empty($districtId))
            return [null, null];

        $dist = District::where('id', $districtId)->orWhere('lgd_code', $districtId)->first();
        $lgd = $dist ? (int) $dist->lgd_code : (int) $districtId;
        $id = $dist ? (int) $dist->id : (int) $districtId;

        return [$lgd, $id];
    }

    private function resolveConnections(): array
    {
        if ($this->reportLevel === 'state') {
            return ['zone1_read', 'zone2_read'];
        }

        if ($this->district_id) {
            [$distLgd, $distId] = $this->resolveDistrictInfo((int) $this->district_id);
            try {
                return [ZoneDB::getReadConnection((int) $distLgd)];
            } catch (\Throwable $e) {
                Log::error('GrievanceClaimMISReport ZoneDB: ' . $e->getMessage());
            }
        }

        return ['zone1_read', 'zone2_read'];
    }

    public function loadReport(): void
    {
        $this->reportData = [];
        $this->grandTotal = 0;
        $this->showReport = true;
        $this->reportGeneratedAt = now()->format('l jS F Y h:i:s A');

        $tabTitle = $this->activeTab === 'grievance' ? 'Grievance' : 'Claim';
        $prefix = config('jblbConf.headLine', 'Annapurna') . " — {$tabTitle} MIS Report";

        switch ($this->reportLevel) {
            case 'state':
                $this->reportHeading = "{$prefix} (District Wise)";
                $this->reportData = $this->getDistrictReport();
                break;

            case 'block-subdivision':
                $this->reportHeading = "{$prefix} (Block & Sub-Division Wise)";
                $this->reportData = $this->getBlockSubdivisionReport((int) $this->district_id);
                break;

            case 'block':
                $this->reportHeading = "{$prefix} (Block Wise)";
                $this->reportData = $this->getBlockReport((int) $this->district_id);
                break;

            case 'subdivision':
                $this->reportHeading = "{$prefix} (Sub-Division Wise)";
                $this->reportData = $this->getSubdivisionReport((int) $this->district_id);
                break;

            case 'municipality':
                $this->reportHeading = "{$prefix} (Municipality Wise)";
                $this->reportData = $this->getMunicipalityReport((int) $this->subdivision_id, (int) $this->district_id);
                break;

            case 'gp':
                $this->reportHeading = "{$prefix} (Gram Panchayat Wise)";
                $this->reportData = $this->getGPReport((int) $this->blockurban, (int) $this->district_id);
                break;

            case 'ward':
                $this->reportHeading = "{$prefix} (Ward Wise)";
                $this->reportData = $this->getWardReport((int) $this->blockurban, (int) $this->district_id);
                break;

            case 'gp_ward_selected':
                $this->reportHeading = "{$prefix} (Location Summary)";
                if ($this->rural_urban == 2) {
                    $this->reportData = $this->getGPReport(
                        $this->blockurban ? (int) $this->blockurban : null,
                        $this->district_id ? (int) $this->district_id : null,
                        (int) $this->gp_ward
                    );
                } else {
                    $this->reportData = $this->getWardReport(
                        $this->blockurban ? (int) $this->blockurban : null,
                        $this->district_id ? (int) $this->district_id : null,
                        (int) $this->gp_ward
                    );
                }
                break;
        }

        $this->grandTotal = array_sum(array_column($this->reportData, 'total_count'));
    }

    private function buildCountSql(string $groupCol, string $extraWhere = ''): string
    {
        $table = $this->activeTab === 'grievance' ? 'dbt_apy.grievance' : 'dbt_apy.claim';
        $where = $extraWhere ? "AND {$extraWhere}" : '';

        $dateWhere = '';
        if (!empty($this->filter_date) && !empty($this->date_type)) {
            if ($this->date_type === 'before') {
                $dateWhere .= " AND t.created_at::date <= '" . addslashes($this->filter_date) . "'";
            } elseif ($this->date_type === 'after') {
                $dateWhere .= " AND t.created_at::date >= '" . addslashes($this->filter_date) . "'";
            }
        }

        return "
            SELECT
                t.{$groupCol} AS group_code,
                COUNT(1) AS total_count
            FROM {$table} t
            WHERE t.{$groupCol} IS NOT NULL {$where} {$dateWhere}
            GROUP BY t.{$groupCol}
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
            } catch (\Throwable $e) {
                Log::error("GrievanceClaimMISReport [{$conn}]: " . $e->getMessage());
            }
        }
        return $results;
    }

    private function runOnConnection(string $conn, string $sql, array $bindings): array
    {
        try {
            return DB::connection($conn)->select($sql, $bindings) ?: [];
        } catch (\Throwable $e) {
            Log::error("GrievanceClaimMISReport [{$conn}]: " . $e->getMessage());
            return [];
        }
    }

    private function fetchAndMerge(
        array $connections,
        string $groupCol,
        string $extraWhere = '',
        array $bindings = []
    ): array {
        $sql = $this->buildCountSql($groupCol, $extraWhere);

        if (count($connections) > 1) {
            $rows = $this->runAcrossConnections($sql, $bindings, $connections);
        } else {
            $rows = $this->runOnConnection($connections[0], $sql, $bindings);
        }

        $stats = [];
        foreach ($rows as $row) {
            $code = (int) $row->group_code;
            if (!isset($stats[$code])) {
                $stats[$code] = 0;
            }
            $stats[$code] += (int) ($row->total_count ?? 0);
        }

        return $stats;
    }

    private function mergeStats(array $locations, array $stats): array
    {
        $report = [];
        foreach ($locations as $loc) {
            $lObj = (object) $loc;
            $code = (int) $lObj->location_id;
            $report[] = [
                'location_id' => $code,
                'location_name' => $lObj->location_name,
                'total_count' => (int) ($stats[$code] ?? 0),
            ];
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
            $lgd = (int) $d->lgd_code;
            $id = (int) $d->id;
            $count = (int) ($stats[$lgd] ?? $stats[$id] ?? 0);
            $report[] = [
                'location_id' => $lgd,
                'location_name' => strtoupper($d->name),
                'total_count' => $count,
            ];
        }

        return $report;
    }

    private function getBlockSubdivisionReport(int $districtParam): array
    {
        [$districtLgd, $districtId] = $this->resolveDistrictInfo($districtParam);

        $stats = $this->fetchAndMerge(
            $this->resolveConnections(),
            'lgd_block_mc_code',
            '(t.lgd_district_code = ? OR t.lgd_district_code = ?) AND t.lgd_block_mc_code IS NOT NULL',
            [$districtLgd, $districtId]
        );

        $blocks = Block::where('district_id', $districtId)->orWhere('district_id', $districtLgd)->orderBy('name', 'asc')->get();
        $subdivisions = Subdivision::where('district_id', $districtId)->orWhere('district_id', $districtLgd)->orderBy('name', 'asc')->get();

        $subdivisionIds = $subdivisions->pluck('id')->filter()->toArray();
        $subdivisionRefs = $subdivisions->pluck('ref_code')->filter()->toArray();
        $allSubIds = array_values(array_unique(array_merge($subdivisionIds, $subdivisionRefs)));

        $municipalities = [];
        try {
            $municipalities = DB::connection('psql_mis')->select(
                "SELECT lgd_code AS location_id, subdivision_id FROM public.municipalities WHERE subdivision_id IN (SELECT id FROM public.subdivisions WHERE district_id = ? OR district_id = ?)",
                [$districtId, $districtLgd]
            );
        } catch (\Throwable $e) {
            try {
                if (!empty($allSubIds)) {
                    $municipalities = Municipality::whereIn('subdivision_id', $allSubIds)
                        ->get(['lgd_code as location_id', 'subdivision_id'])
                        ->toArray();
                }
            } catch (\Throwable $e2) {
            }
        }

        $subdivisionStats = [];
        foreach ($municipalities as $m) {
            $mObj = (object) $m;
            $mcCode = (int) $mObj->location_id;
            $subId = (int) $mObj->subdivision_id;
            if (!isset($subdivisionStats[$subId])) {
                $subdivisionStats[$subId] = 0;
            }
            $subdivisionStats[$subId] += (int) ($stats[$mcCode] ?? 0);
        }

        $blockLocations = $blocks->map(fn($b) => [
            'location_id' => (int) $b->lgd_code,
            'location_name' => strtoupper($b->name) . ' (Block)',
            'total_count' => (int) ($stats[(int) $b->lgd_code] ?? $stats[(int) $b->id] ?? 0),
        ]);

        $subLocations = $subdivisions->map(fn($s) => [
            'location_id' => (int) ($s->ref_code ?? $s->id),
            'location_name' => strtoupper($s->name) . ' (Sub-Div)',
            'total_count' => (int) ($subdivisionStats[(int) $s->id] ?? $subdivisionStats[(int) $s->ref_code] ?? 0),
        ]);

        return $blockLocations->concat($subLocations)->sortBy('location_name')->values()->all();
    }

    private function getBlockReport(int $districtParam): array
    {
        [$districtLgd, $districtId] = $this->resolveDistrictInfo($districtParam);

        $stats = $this->fetchAndMerge(
            $this->resolveConnections(),
            'lgd_block_mc_code',
            '(t.lgd_district_code = ? OR t.lgd_district_code = ?) AND t.lgd_block_mc_code IS NOT NULL',
            [$districtLgd, $districtId]
        );

        $locations = Block::where('district_id', $districtId)->orWhere('district_id', $districtLgd)->orderBy('name', 'asc')->get()
            ->map(fn($b) => (object) ['location_id' => $b->lgd_code, 'location_name' => strtoupper($b->name)])
            ->all();

        return $this->mergeStats($locations, $stats);
    }

    private function getSubdivisionReport(int $districtParam): array
    {
        [$districtLgd, $districtId] = $this->resolveDistrictInfo($districtParam);

        $stats = $this->fetchAndMerge(
            $this->resolveConnections(),
            'lgd_block_mc_code',
            '(t.lgd_district_code = ? OR t.lgd_district_code = ?) AND t.lgd_block_mc_code IS NOT NULL',
            [$districtLgd, $districtId]
        );

        $subdivisions = Subdivision::where('district_id', $districtId)->orWhere('district_id', $districtLgd)->orderBy('name', 'asc')->get();

        $subdivisionIds = $subdivisions->pluck('id')->filter()->toArray();
        $subdivisionRefs = $subdivisions->pluck('ref_code')->filter()->toArray();
        $allSubIds = array_values(array_unique(array_merge($subdivisionIds, $subdivisionRefs)));

        $municipalities = [];
        try {
            $municipalities = DB::connection('psql_mis')->select(
                "SELECT lgd_code AS location_id, subdivision_id FROM public.municipalities WHERE subdivision_id IN (SELECT id FROM public.subdivisions WHERE district_id = ? OR district_id = ?)",
                [$districtId, $districtLgd]
            );
        } catch (\Throwable $e) {
            try {
                if (!empty($allSubIds)) {
                    $municipalities = Municipality::whereIn('subdivision_id', $allSubIds)
                        ->get(['lgd_code as location_id', 'subdivision_id'])
                        ->toArray();
                }
            } catch (\Throwable $e2) {
            }
        }

        $subStats = [];
        foreach ($municipalities as $m) {
            $mObj = (object) $m;
            $mcCode = (int) $mObj->location_id;
            $subId = (int) $mObj->subdivision_id;
            if (!isset($subStats[$subId])) {
                $subStats[$subId] = 0;
            }
            $subStats[$subId] += (int) ($stats[$mcCode] ?? 0);
        }

        $report = [];
        foreach ($subdivisions as $s) {
            $id = (int) $s->id;
            $ref = (int) ($s->ref_code ?? $s->id);
            $report[] = [
                'location_id' => $ref,
                'location_name' => strtoupper($s->name),
                'total_count' => (int) ($subStats[$id] ?? $subStats[$ref] ?? 0),
            ];
        }

        return $report;
    }

    private function getMunicipalityReport(int $subdivisionParam, int $districtParam): array
    {
        [$districtLgd, $districtId] = $this->resolveDistrictInfo($districtParam);

        $sub = Subdivision::where('id', $subdivisionParam)->orWhere('ref_code', $subdivisionParam)->first();
        $subId = $sub ? (int) $sub->id : (int) $subdivisionParam;
        $subRef = $sub ? (int) $sub->ref_code : (int) $subdivisionParam;

        $stats = $this->fetchAndMerge(
            $this->resolveConnections(),
            'lgd_block_mc_code',
            '(t.lgd_district_code = ? OR t.lgd_district_code = ?) AND t.lgd_block_mc_code IS NOT NULL',
            [$districtLgd, $districtId]
        );

        $locations = [];
        try {
            $locations = DB::connection('psql_mis')->select(
                "SELECT lgd_code AS location_id, name AS location_name FROM public.municipalities WHERE subdivision_id = ? OR subdivision_id = ? ORDER BY name",
                [$subId, $subRef]
            );
        } catch (\Throwable $e) {
            Log::error('GrievanceClaimMISReport Municipality locations: ' . $e->getMessage());
        }

        if (empty($locations)) {
            try {
                $locations = Municipality::where('subdivision_id', $subId)
                    ->orWhere('subdivision_id', $subRef)
                    ->orderBy('name', 'asc')
                    ->get()
                    ->map(fn($m) => (object) ['location_id' => $m->lgd_code, 'location_name' => $m->name])
                    ->all();
            } catch (\Throwable $e2) {
            }
        }

        return $this->mergeStats($locations, $stats);
    }

    private function getGPReport(?int $blockParam, ?int $districtParam, ?int $gpWardParam = null): array
    {
        [$districtLgd, $districtId] = $this->resolveDistrictInfo($districtParam);

        $block = $blockParam ? Block::where('id', $blockParam)->orWhere('lgd_code', $blockParam)->first() : null;
        $blockLgd = $block ? (int) $block->lgd_code : ($blockParam ? (int) $blockParam : null);
        $blockId = $block ? (int) $block->id : ($blockParam ? (int) $blockParam : null);

        $whereClause = ['t.lgd_gp_ward_code IS NOT NULL'];
        $bindings = [];

        if ($districtLgd) {
            $whereClause[] = '(t.lgd_district_code = ? OR t.lgd_district_code = ?)';
            $bindings[] = $districtLgd;
            $bindings[] = $districtId;
        }
        if ($blockLgd) {
            $whereClause[] = '(t.lgd_block_mc_code = ? OR t.lgd_block_mc_code = ?)';
            $bindings[] = $blockLgd;
            $bindings[] = $blockId;
        }
        if ($gpWardParam) {
            $whereClause[] = 't.lgd_gp_ward_code = ?';
            $bindings[] = (int) $gpWardParam;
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
            if ($gpWardParam) {
                $locations = DB::connection('psql_mis')->select(
                    'SELECT lgd_code AS location_id, name AS location_name
                     FROM public.panchayats WHERE lgd_code = ? ORDER BY name',
                    [$gpWardParam]
                );
            } elseif ($blockId || $blockLgd) {
                $locations = DB::connection('psql_mis')->select(
                    'SELECT lgd_code AS location_id, name AS location_name
                     FROM public.panchayats WHERE block_id = ? OR block_id = ? ORDER BY name',
                    [$blockId, $blockLgd]
                );
            }
        } catch (\Throwable $e) {
            Log::error('GrievanceClaimMISReport GP locations: ' . $e->getMessage());
        }

        if (empty($locations)) {
            try {
                if ($gpWardParam) {
                    $locations = Panchayat::where('lgd_code', $gpWardParam)
                        ->get()
                        ->map(fn($p) => (object) ['location_id' => $p->lgd_code, 'location_name' => $p->name])
                        ->all();
                } elseif ($blockId || $blockLgd) {
                    $locations = Panchayat::where('block_id', $blockId)
                        ->orWhere('block_id', $blockLgd)
                        ->orderBy('name', 'asc')
                        ->get()
                        ->map(fn($p) => (object) ['location_id' => $p->lgd_code, 'location_name' => $p->name])
                        ->all();
                }
            } catch (\Throwable $e2) {
            }
        }

        return $this->mergeStats($locations, $stats);
    }

    private function getWardReport(?int $muniParam, ?int $districtParam, ?int $gpWardParam = null): array
    {
        [$districtLgd, $districtId] = $this->resolveDistrictInfo($districtParam);

        $muni = $muniParam ? Municipality::where('id', $muniParam)->orWhere('lgd_code', $muniParam)->first() : null;
        $muniLgd = $muni ? (int) $muni->lgd_code : ($muniParam ? (int) $muniParam : null);
        $muniId = $muni ? (int) $muni->id : ($muniParam ? (int) $muniParam : null);

        $whereClause = ['t.lgd_gp_ward_code IS NOT NULL'];
        $bindings = [];

        if ($districtLgd) {
            $whereClause[] = '(t.lgd_district_code = ? OR t.lgd_district_code = ?)';
            $bindings[] = $districtLgd;
            $bindings[] = $districtId;
        }
        if ($muniLgd) {
            $whereClause[] = '(t.lgd_block_mc_code = ? OR t.lgd_block_mc_code = ?)';
            $bindings[] = $muniLgd;
            $bindings[] = $muniId;
        }
        if ($gpWardParam) {
            $whereClause[] = 't.lgd_gp_ward_code = ?';
            $bindings[] = (int) $gpWardParam;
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
            if ($gpWardParam) {
                $locations = DB::connection('psql_mis')->select(
                    'SELECT lgd_code AS location_id, name AS location_name
                     FROM public.wards WHERE lgd_code = ? ORDER BY name',
                    [$gpWardParam]
                );
            } elseif ($muniId || $muniLgd) {
                $locations = DB::connection('psql_mis')->select(
                    'SELECT lgd_code AS location_id, name AS location_name
                     FROM public.wards WHERE municipality_id = ? OR municipality_id = ? ORDER BY name',
                    [$muniId, $muniLgd]
                );
            }
        } catch (\Throwable $e) {
            Log::error('GrievanceClaimMISReport Ward locations: ' . $e->getMessage());
        }

        if (empty($locations)) {
            try {
                if ($gpWardParam) {
                    $locations = Ward::where('lgd_code', $gpWardParam)
                        ->get()
                        ->map(fn($w) => (object) ['location_id' => $w->lgd_code, 'location_name' => $w->name])
                        ->all();
                } elseif ($muniId || $muniLgd) {
                    $locations = Ward::where('municipality_id', $muniId)
                        ->orWhere('municipality_id', $muniLgd)
                        ->orderBy('name', 'asc')
                        ->get()
                        ->map(fn($w) => (object) ['location_id' => $w->lgd_code, 'location_name' => $w->name])
                        ->all();
                }
            } catch (\Throwable $e2) {
            }
        }

        return $this->mergeStats($locations, $stats);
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
        $tabTitle = $this->activeTab === 'grievance' ? 'Grievance' : 'Claim';
        $columnHeader = $this->activeTab === 'grievance' ? 'Total Grievances' : 'Total Claims';

        $criteria = [];
        if (!empty($this->filter_date) && !empty($this->date_type)) {
            $criteria[] = "Date: " . ucfirst($this->date_type) . " " . $this->filter_date;
        }
        $criteriaText = !empty($criteria) ? implode(' | ', $criteria) : '';

        $headings = [
            ["{$tabTitle} MIS Report — {$loc} Wise"],
            [$criteriaText ? "Filter Criteria: {$criteriaText}" : ''],
            [
                'Sl. No.',
                $loc,
                $columnHeader,
            ]
        ];

        $exportData = collect($this->reportData)->map(function ($row, $i) use ($loc) {
            return [
                'Sl. No.' => $i + 1,
                $loc => $row['location_name'],
                'Total Count' => (int) $row['total_count'],
            ];
        });

        if (!empty($this->grandTotal)) {
            $exportData->push([
                'Sl. No.' => '',
                $loc => 'Grand Total',
                'Total Count' => (int) $this->grandTotal,
            ]);
        }

        $filename = strtolower($tabTitle) . '_mis_'
            . strtolower(str_replace([' ', '/'], '_', $loc))
            . '_' . now()->format('Ymd_His') . '.xlsx';

        return Excel::download(new DynamicTableExport($exportData, $headings), $filename);
    }

    public function render()
    {
        return view('livewire.claim-grievance.grievance-claim-mis-report', [
            'locationLabel' => $this->getLocationLabel(),
            'totalColumnHeader' => $this->activeTab === 'grievance' ? 'Total Grievances' : 'Total Claims',
        ]);
    }
}

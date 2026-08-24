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

class AyConsolidatedMisAugustPayment extends Component
{
    public string $connRead = 'psql_conRead';
    public string $tableName = 'cross_check.apy_data_prep_07082026_1526';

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
        if (function_exists('set_time_limit')) {
            @set_time_limit(600);
        }
        @ini_set('memory_limit', '512M');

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
            try {
                $this->district_id = (int) Crypt::decryptString($select_lgd['district_id']);
            } catch (\Throwable $e) {
                // Ignore invalid crypt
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

    public function loadReport(): void
    {
        $this->reportData = [];
        $this->totals = [];
        $this->showReport = true;
        $this->reportGeneratedAt = now()->format('l jS F Y h:i:s A');

        $prefix = config('jblbConf.headLine', 'Annapurna Bhandar') . ' August Payment Consolidated MIS';
        $districtModel = $this->resolveDistrictModel();
        $lgdDistrictCode = $districtModel ? (int) $districtModel->lgd_code : null;
        $districtIdNum = $districtModel ? (int) $districtModel->id : null;

        switch ($this->reportLevel) {
            case 'state':
                $this->reportHeading = "{$prefix} — District Wise Report";
                $this->reportData = $this->getDistrictReport();
                break;

            case 'block-subdivision':
                $this->reportHeading = "{$prefix} — Block & Sub-Division Wise Report";
                $this->reportData = $this->getBlockSubdivisionReport($districtIdNum, $lgdDistrictCode);
                break;

            case 'block':
                $this->reportHeading = "{$prefix} — Block Wise Report";
                $this->reportData = $this->getBlockReport($districtIdNum, $lgdDistrictCode);
                break;

            case 'subdivision':
                $this->reportHeading = "{$prefix} — Sub-Division Wise Report";
                $this->reportData = $this->getSubdivisionReport($districtIdNum, $lgdDistrictCode);
                break;

            case 'municipality':
                $this->reportHeading = "{$prefix} — Municipality Wise Report";
                $this->reportData = $this->getMunicipalityReport($this->subdivision_id, $lgdDistrictCode);
                break;

            case 'gp':
                $this->reportHeading = "{$prefix} — Gram Panchayat Wise Report";
                $this->reportData = $this->getGPReport($this->blockurban, $lgdDistrictCode);
                break;

            case 'ward':
                $this->reportHeading = "{$prefix} — Ward Wise Report";
                $this->reportData = $this->getWardReport($this->blockurban, $lgdDistrictCode);
                break;

            case 'gp_ward_selected':
                $this->reportHeading = "{$prefix} — Location Summary";
                if ($this->rural_urban == 2) {
                    $this->reportData = $this->getGPReport($this->blockurban, $lgdDistrictCode);
                } else {
                    $this->reportData = $this->getWardReport($this->blockurban, $lgdDistrictCode);
                }
                break;
        }

        $this->totals = $this->calculateTotals($this->reportData);
    }

    private function resolveDistrictModel(): ?District
    {
        if (empty($this->district_id)) {
            return null;
        }

        try {
            $dist = District::find($this->district_id);
            if (!$dist) {
                $dist = District::where('lgd_code', $this->district_id)->first();
            }
            return $dist;
        } catch (\Throwable $e) {
            Log::error('AyConsolidatedMisAugustPayment resolveDistrictModel: ' . $e->getMessage());
            return null;
        }
    }

    private function buildAggregatedSql(string $groupCol, string $extraWhere = ''): string
    {
        $whereClause = "is_sent IS TRUE AND {$groupCol} IS NOT NULL";
        if ($extraWhere) {
            $whereClause = "is_sent IS TRUE AND {$extraWhere}";
        }

        return "
            SELECT
                {$groupCol} AS group_code,
                COUNT(1) AS total_sent,
                COUNT(1) FILTER (WHERE TRIM(payment_response) = '00') AS payment_success,
                COUNT(1) FILTER (WHERE payment_response IS NULL OR TRIM(payment_response) != '00') AS payment_not_success
            FROM {$this->tableName}
            WHERE {$whereClause}
            GROUP BY {$groupCol}
        ";
    }

    private function fetchStats(string $groupCol, string $extraWhere = '', array $bindings = []): array
    {
        $sql = $this->buildAggregatedSql($groupCol, $extraWhere);
        $stats = [];

        try {
            $rows = DB::connection($this->connRead)->select($sql, $bindings);
            foreach ($rows as $row) {
                $code = (int) $row->group_code;
                $stats[$code] = [
                    'total_sent'          => (int) ($row->total_sent ?? 0),
                    'payment_success'     => (int) ($row->payment_success ?? 0),
                    'payment_not_success' => (int) ($row->payment_not_success ?? 0),
                ];
            }
        } catch (\Throwable $e) {
            Log::error("AyConsolidatedMisAugustPayment fetchStats [{$groupCol}]: " . $e->getMessage());
        }

        return $stats;
    }

    private function emptyStats(): array
    {
        return [
            'total_sent'          => 0,
            'payment_success'     => 0,
            'payment_not_success' => 0,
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

    /** State → District Wise */
    private function getDistrictReport(): array
    {
        $stats = $this->fetchStats('lgd_district_code');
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

    /** District selected → Block & Sub-Division Wise */
    private function getBlockSubdivisionReport(?int $districtIdNum, ?int $lgdDistrictCode): array
    {
        if (!$lgdDistrictCode) {
            return [];
        }

        $stats = $this->fetchStats('lgd_block_mc_code', 'lgd_district_code = ? AND lgd_block_mc_code IS NOT NULL', [$lgdDistrictCode]);

        $blocks = collect();
        $subdivisions = collect();

        if ($districtIdNum) {
            $blocks = Block::where('district_id', $districtIdNum)->orderBy('name', 'asc')->get()
                ->map(fn($b) => (object) ['location_id' => $b->lgd_code ?? $b->id, 'location_name' => strtoupper($b->name) . ' (Block)']);

            $subdivisions = Subdivision::where('district_id', $districtIdNum)->orderBy('name', 'asc')->get()
                ->map(fn($s) => (object) ['location_id' => $s->ref_code ?? $s->id, 'location_name' => strtoupper($s->name) . ' (Sub-Div)']);
        }

        $locations = $blocks->concat($subdivisions)->sortBy('location_name')->values()->all();

        return $this->mergeStats($locations, $stats);
    }

    /** District + Rural → Block Wise */
    private function getBlockReport(?int $districtIdNum, ?int $lgdDistrictCode): array
    {
        if (!$lgdDistrictCode) {
            return [];
        }

        $stats = $this->fetchStats('lgd_block_mc_code', 'lgd_district_code = ? AND lgd_block_mc_code IS NOT NULL', [$lgdDistrictCode]);

        $locations = [];
        if ($districtIdNum) {
            $locations = Block::where('district_id', $districtIdNum)->orderBy('name', 'asc')->get()
                ->map(fn($b) => (object) ['location_id' => $b->lgd_code ?? $b->id, 'location_name' => strtoupper($b->name)])
                ->all();
        }

        return $this->mergeStats($locations, $stats);
    }

    /** District + Urban → Subdivision Wise */
    private function getSubdivisionReport(?int $districtIdNum, ?int $lgdDistrictCode): array
    {
        if (!$lgdDistrictCode) {
            return [];
        }

        $stats = $this->fetchStats('lgd_block_mc_code', 'lgd_district_code = ? AND lgd_block_mc_code IS NOT NULL', [$lgdDistrictCode]);

        $locations = [];
        if ($districtIdNum) {
            $locations = Subdivision::where('district_id', $districtIdNum)->orderBy('name', 'asc')->get()
                ->map(fn($s) => (object) ['location_id' => $s->ref_code ?? $s->id, 'location_name' => strtoupper($s->name)])
                ->all();
        }

        return $this->mergeStats($locations, $stats);
    }

    /** Subdivision selected → Municipality Wise */
    private function getMunicipalityReport($subdivisionId, ?int $lgdDistrictCode): array
    {
        if (!$lgdDistrictCode) {
            return [];
        }

        $stats = $this->fetchStats('lgd_block_mc_code', 'lgd_district_code = ? AND lgd_block_mc_code IS NOT NULL', [$lgdDistrictCode]);

        $locations = [];
        try {
            $locations = DB::connection('psql_mis')->select(
                'SELECT id AS location_id, name AS location_name FROM public.municipalities WHERE subdivision_id = ? ORDER BY name',
                [(int) $subdivisionId]
            );
        } catch (\Throwable $e) {
            Log::error('AyConsolidatedMisAugustPayment Municipality locations: ' . $e->getMessage());
        }

        return $this->mergeStats($locations, $stats);
    }

    /** Block selected → GP Wise */
    private function getGPReport($blockId, ?int $lgdDistrictCode): array
    {
        if (!$lgdDistrictCode) {
            return [];
        }

        $stats = $this->fetchStats('lgd_gp_ward_code', 'lgd_district_code = ? AND lgd_gp_ward_code IS NOT NULL', [$lgdDistrictCode]);

        $locations = [];
        try {
            $locations = DB::connection('psql_mis')->select(
                'SELECT lgd_code AS location_id, name AS location_name FROM public.panchayats WHERE block_id = ? ORDER BY name',
                [(int) $blockId]
            );
        } catch (\Throwable $e) {
            Log::error('AyConsolidatedMisAugustPayment GP locations: ' . $e->getMessage());
        }

        return $this->mergeStats($locations, $stats);
    }

    /** Municipality selected → Ward Wise */
    private function getWardReport($municipalityId, ?int $lgdDistrictCode): array
    {
        if (!$lgdDistrictCode) {
            return [];
        }

        $stats = $this->fetchStats('lgd_gp_ward_code', 'lgd_district_code = ? AND lgd_gp_ward_code IS NOT NULL', [$lgdDistrictCode]);

        $locations = [];
        try {
            $locations = DB::connection('psql_mis')->select(
                'SELECT id AS location_id, name AS location_name FROM public.wards WHERE municipality_id = ? ORDER BY name',
                [(int) $municipalityId]
            );
        } catch (\Throwable $e) {
            Log::error('AyConsolidatedMisAugustPayment Ward locations: ' . $e->getMessage());
        }

        return $this->mergeStats($locations, $stats);
    }

    private function calculateTotals(array $data): array
    {
        $keys = [
            'total_sent',
            'payment_success',
            'payment_not_success',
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
            ['AY August Payment Consolidated MIS Report — ' . $loc . ' Wise'],
            ['Generated At: ' . now()->format('d-m-Y H:i:s')],
            [
                'Sl. No.',
                $loc,
                'Total Sent',
                'Payment Success',
                'Payment Not Success',
            ]
        ];

        $exportData = collect($this->reportData)->map(function ($row, $i) use ($loc) {
            return [
                'Sl. No.' => $i + 1,
                $loc => $row['location_name'],
                'Total Sent' => (int) $row['total_sent'],
                'Payment Success' => (int) $row['payment_success'],
                'Payment Not Success' => (int) $row['payment_not_success'],
            ];
        });

        if (!empty($this->totals)) {
            $t = $this->totals;
            $exportData->push([
                'Sl. No.' => '',
                $loc => 'Grand Total',
                'Total Sent' => (int) $t['total_sent'],
                'Payment Success' => (int) $t['payment_success'],
                'Payment Not Success' => (int) $t['payment_not_success'],
            ]);
        }

        $filename = 'ay_consolidated_mis_august_payment_'
            . strtolower(str_replace([' ', '/'], '_', $loc))
            . '_' . now()->format('Ymd_His') . '.xlsx';

        return Excel::download(new DynamicTableExport($exportData, $headings), $filename);
    }

    public function render()
    {
        return view('livewire.mis-report.ay-consolidated-mis-august-payment', [
            'locationLabel' => $this->getLocationLabel(),
        ]);
    }
}

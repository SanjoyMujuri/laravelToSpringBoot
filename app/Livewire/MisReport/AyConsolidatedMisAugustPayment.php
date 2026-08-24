<?php

namespace App\Livewire\MisReport;

use App\Exports\DynamicTableExport;
use Illuminate\Support\Facades\Cache;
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

    private static array $jsMasterCache = [];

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

    /**
     * Parse JS master data files directly from public/js/master-data/
     */
    private function getJsMasterData(string $filename): array
    {
        if (isset(self::$jsMasterCache[$filename])) {
            return self::$jsMasterCache[$filename];
        }

        $filePath = public_path("js/master-data/{$filename}");
        if (!file_exists($filePath)) {
            return [];
        }

        $content = file_get_contents($filePath);

        $startPos = strpos($content, '[');
        $endPos   = strrpos($content, ']');
        if ($startPos === false || $endPos === false || $endPos <= $startPos) {
            return [];
        }

        $jsonChunk = substr($content, $startPos, $endPos - $startPos + 1);
        $jsonChunk = preg_replace('/,\s*([\]}])/', '$1', $jsonChunk);
        $jsonChunk = preg_replace('/([{,]\s*)([a-zA-Z0-9_]+)\s*:/', '$1"$2":', $jsonChunk);

        $decoded = json_decode($jsonChunk, true);
        $result  = is_array($decoded) ? $decoded : [];

        self::$jsMasterCache[$filename] = $result;
        return $result;
    }

    public function loadReport(): void
    {
        $this->reportData = [];
        $this->totals = [];
        $this->showReport = true;
        $this->reportGeneratedAt = now()->format('l jS F Y h:i:s A');

        $prefix = config('jblbConf.headLine', 'Annapurna Bhandar') . ' August Payment Consolidated MIS';
        $lgdDistrictCode = $this->district_id ? (int) $this->district_id : null;

        switch ($this->reportLevel) {
            case 'state':
                $this->reportHeading = "{$prefix} — District Wise Report";
                $this->reportData = $this->getDistrictReport();
                break;

            case 'block-subdivision':
                $this->reportHeading = "{$prefix} — Block & Sub-Division Wise Report";
                $this->reportData = $this->getBlockSubdivisionReport($lgdDistrictCode);
                break;

            case 'block':
                $this->reportHeading = "{$prefix} — Block Wise Report";
                $this->reportData = $this->getBlockReport($lgdDistrictCode);
                break;

            case 'subdivision':
                $this->reportHeading = "{$prefix} — Sub-Division Wise Report";
                $this->reportData = $this->getSubdivisionReport($lgdDistrictCode);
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
                if (!empty($this->gp_ward)) {
                    $gId = (int) $this->gp_ward;
                    $filtered = array_values(array_filter($this->reportData, fn($r) => (int)($r['location_id'] ?? 0) === $gId));
                    if (!empty($filtered)) {
                        $this->reportData = $filtered;
                    }
                }
                break;
        }

        $this->totals = $this->calculateTotals($this->reportData);
    }

    private function fetchStats(string $groupCol, string $extraWhere = '', array $bindings = []): array
    {
        $cacheKey = 'ay_aug_pay_stats_' . md5($groupCol . '_' . $extraWhere . '_' . serialize($bindings));

        return Cache::remember($cacheKey, 600, function () use ($groupCol, $extraWhere, $bindings) {
            $groupField = $groupCol;
            if ($groupCol === 'lgd_block_mc_code') {
                $groupField = "COALESCE(lgd_block_mc_code, created_by_local_body_code)";
            } elseif ($groupCol === 'lgd_district_code') {
                $groupField = "COALESCE(lgd_district_code, created_by_dist_code)";
            }

            $whereClause = "is_sent = true AND {$groupField} IS NOT NULL";
            if ($extraWhere) {
                $whereClause = "is_sent = true AND {$extraWhere}";
            }

            $sql = "
                SELECT
                    {$groupField} AS group_code,
                    COUNT(1) AS total_sent,
                    COUNT(1) FILTER (WHERE payment_response = '00' OR payment_response = '0' OR TRIM(payment_response) = '00') AS payment_success,
                    COUNT(1) FILTER (WHERE payment_response IS NULL OR (payment_response != '00' AND payment_response != '0' AND TRIM(payment_response) != '00')) AS payment_not_success
                FROM {$this->tableName}
                WHERE {$whereClause}
                GROUP BY {$groupField}
            ";

            $stats = [];

            try {
                $rows = DB::connection($this->connRead)->select($sql, $bindings);
                foreach ($rows as $row) {
                    $code = (int) $row->group_code;
                    if (!isset($stats[$code])) {
                        $stats[$code] = $this->emptyStats();
                    }
                    $stats[$code]['total_sent']          += (int) ($row->total_sent ?? 0);
                    $stats[$code]['payment_success']     += (int) ($row->payment_success ?? 0);
                    $stats[$code]['payment_not_success'] += (int) ($row->payment_not_success ?? 0);
                }
            } catch (\Throwable $e) {
                Log::error('Error fetching AY Payment MIS stats: ' . $e->getMessage());
            }

            return $stats;
        });
    }

    private function emptyStats(): array
    {
        return [
            'total_sent'          => 0,
            'payment_success'     => 0,
            'payment_not_success' => 0,
        ];
    }

    private function addStats(array &$target, array $source): void
    {
        $target['total_sent']          += (int) ($source['total_sent'] ?? 0);
        $target['payment_success']     += (int) ($source['payment_success'] ?? 0);
        $target['payment_not_success'] += (int) ($source['payment_not_success'] ?? 0);
    }

    /** State → District Wise (loaded from JS master data: districts.js) */
    private function getDistrictReport(): array
    {
        $stats     = $this->fetchStats('lgd_district_code');
        $districts = $this->getJsMasterData('districts.js');

        usort($districts, fn($a, $b) => strcmp($a['text'] ?? '', $b['text'] ?? ''));

        $report = [];
        foreach ($districts as $d) {
            $code = (int) ($d['id'] ?? 0);
            if (!$code) continue;
            $s = $stats[$code] ?? $this->emptyStats();
            $report[] = array_merge(
                ['location_id' => $code, 'location_name' => strtoupper($d['text'])],
                $s
            );
        }
        return $report;
    }

    /** District selected → Block & Sub-Division Wise (loaded from JS master data: blocks.js, subdistricts.js, ulbs.js) */
    private function getBlockSubdivisionReport(?int $lgdDistrictCode): array
    {
        if (!$lgdDistrictCode) {
            return [];
        }

        $whereCond = "(lgd_district_code = ? OR created_by_dist_code = ?) AND COALESCE(lgd_block_mc_code, created_by_local_body_code) IS NOT NULL";
        $bindings  = [$lgdDistrictCode, $lgdDistrictCode];

        $stats = $this->fetchStats('lgd_block_mc_code', $whereCond, $bindings);

        $allBlocks       = $this->getJsMasterData('blocks.js');
        $allSubdistricts = $this->getJsMasterData('subdistricts.js');
        $allUlbs         = $this->getJsMasterData('ulbs.js');

        $blocks       = array_filter($allBlocks, fn($b) => (int)($b['district_code'] ?? 0) === $lgdDistrictCode);
        $subdistricts = array_filter($allSubdistricts, fn($s) => (int)($s['district_code'] ?? 0) === $lgdDistrictCode);
        $ulbs         = array_filter($allUlbs, fn($u) => (int)($u['district_code'] ?? 0) === $lgdDistrictCode);

        // Group ULBs by sub_district_code
        $ulbGrouped = [];
        foreach ($ulbs as $u) {
            $sCode = (int) ($u['sub_district_code'] ?? 0);
            if ($sCode) {
                $ulbGrouped[$sCode][] = $u;
            }
        }

        $blocksReport = [];
        foreach ($blocks as $b) {
            $bId = (int) ($b['id'] ?? 0);
            $bStats = $stats[$bId] ?? $this->emptyStats();
            $blocksReport[] = array_merge(
                ['location_id' => $bId, 'location_name' => strtoupper($b['text']) . ' (Block)'],
                $bStats
            );
        }

        $subdivisionsReport = [];
        foreach ($subdistricts as $sub) {
            $sId = (int) ($sub['id'] ?? 0);
            $subStats = $this->emptyStats();

            // Aggregate stats of municipalities under this subdivision
            $subUlbs = $ulbGrouped[$sId] ?? [];
            foreach ($subUlbs as $u) {
                $uId = (int) ($u['id'] ?? 0);
                if ($uId && isset($stats[$uId])) {
                    $this->addStats($subStats, $stats[$uId]);
                }
            }

            // Direct stats for subdivision ID if any
            if ($sId && isset($stats[$sId])) {
                $this->addStats($subStats, $stats[$sId]);
            }

            $subdivisionsReport[] = array_merge(
                ['location_id' => $sId, 'location_name' => strtoupper($sub['text']) . ' (Sub-Div)'],
                $subStats
            );
        }

        return collect($blocksReport)
            ->concat($subdivisionsReport)
            ->sortBy('location_name')
            ->values()
            ->all();
    }

    /** District + Rural → Block Wise (loaded from JS master data: blocks.js) */
    private function getBlockReport(?int $lgdDistrictCode): array
    {
        if (!$lgdDistrictCode) {
            return [];
        }

        $whereCond = "(lgd_district_code = ? OR created_by_dist_code = ?) AND COALESCE(lgd_block_mc_code, created_by_local_body_code) IS NOT NULL";
        $bindings  = [$lgdDistrictCode, $lgdDistrictCode];

        $stats = $this->fetchStats('lgd_block_mc_code', $whereCond, $bindings);

        $allBlocks = $this->getJsMasterData('blocks.js');
        $blocks    = array_filter($allBlocks, fn($b) => (int)($b['district_code'] ?? 0) === $lgdDistrictCode);

        usort($blocks, fn($a, $b) => strcmp($a['text'] ?? '', $b['text'] ?? ''));

        $report = [];
        foreach ($blocks as $b) {
            $bId = (int) ($b['id'] ?? 0);
            $bStats = $stats[$bId] ?? $this->emptyStats();
            $report[] = array_merge(
                ['location_id' => $bId, 'location_name' => strtoupper($b['text'])],
                $bStats
            );
        }

        return $report;
    }

    /** District + Urban → Subdivision Wise (loaded from JS master data: subdistricts.js, ulbs.js) */
    private function getSubdivisionReport(?int $lgdDistrictCode): array
    {
        if (!$lgdDistrictCode) {
            return [];
        }

        $whereCond = "(lgd_district_code = ? OR created_by_dist_code = ?) AND COALESCE(lgd_block_mc_code, created_by_local_body_code) IS NOT NULL";
        $bindings  = [$lgdDistrictCode, $lgdDistrictCode];

        $stats = $this->fetchStats('lgd_block_mc_code', $whereCond, $bindings);

        $allSubdistricts = $this->getJsMasterData('subdistricts.js');
        $allUlbs         = $this->getJsMasterData('ulbs.js');

        $subdistricts = array_filter($allSubdistricts, fn($s) => (int)($s['district_code'] ?? 0) === $lgdDistrictCode);
        $ulbs         = array_filter($allUlbs, fn($u) => (int)($u['district_code'] ?? 0) === $lgdDistrictCode);

        $ulbGrouped = [];
        foreach ($ulbs as $u) {
            $sCode = (int) ($u['sub_district_code'] ?? 0);
            if ($sCode) {
                $ulbGrouped[$sCode][] = $u;
            }
        }

        usort($subdistricts, fn($a, $b) => strcmp($a['text'] ?? '', $b['text'] ?? ''));

        $report = [];
        foreach ($subdistricts as $sub) {
            $sId = (int) ($sub['id'] ?? 0);
            $subStats = $this->emptyStats();

            $subUlbs = $ulbGrouped[$sId] ?? [];
            foreach ($subUlbs as $u) {
                $uId = (int) ($u['id'] ?? 0);
                if ($uId && isset($stats[$uId])) {
                    $this->addStats($subStats, $stats[$uId]);
                }
            }

            if ($sId && isset($stats[$sId])) {
                $this->addStats($subStats, $stats[$sId]);
            }

            $report[] = array_merge(
                ['location_id' => $sId, 'location_name' => strtoupper($sub['text'])],
                $subStats
            );
        }

        return $report;
    }

    /** Subdivision selected → Municipality Wise (loaded from JS master data: ulbs.js) */
    private function getMunicipalityReport($subdistrictId, ?int $lgdDistrictCode): array
    {
        if (!$subdistrictId && !$lgdDistrictCode) {
            return [];
        }

        $subIdInt = (int) $subdistrictId;
        if ($subIdInt) {
            $whereCond = "(lgd_district_code = ? OR created_by_dist_code = ?) AND created_by_local_body_code = ? AND lgd_block_mc_code IS NOT NULL";
            $bindings  = [$lgdDistrictCode, $lgdDistrictCode, $subIdInt];
        } else {
            $whereCond = "(lgd_district_code = ? OR created_by_dist_code = ?) AND lgd_block_mc_code IS NOT NULL";
            $bindings  = [$lgdDistrictCode, $lgdDistrictCode];
        }

        $stats   = $this->fetchStats('lgd_block_mc_code', $whereCond, $bindings);
        $allUlbs = $this->getJsMasterData('ulbs.js');

        $ulbs = array_filter($allUlbs, function ($u) use ($subIdInt, $lgdDistrictCode) {
            $sCode = (int) ($u['sub_district_code'] ?? 0);
            $dCode = (int) ($u['district_code'] ?? 0);
            if ($subIdInt && $sCode === $subIdInt) {
                return true;
            }
            if ($lgdDistrictCode && $dCode === $lgdDistrictCode) {
                if ($sCode === 99999 || $sCode === 99998 || $sCode === 0 || !$subIdInt) {
                    return true;
                }
            }
            return false;
        });
        usort($ulbs, fn($a, $b) => strcmp($a['text'] ?? '', $b['text'] ?? ''));

        $report = [];
        foreach ($ulbs as $u) {
            $uId    = (int) ($u['id'] ?? 0);
            $mStats = $stats[$uId] ?? $this->emptyStats();
            $report[] = array_merge(
                ['location_id' => $uId, 'location_name' => strtoupper($u['text'])],
                $mStats
            );
        }

        return $report;
    }

    /** Block selected → GP Wise (loaded from JS master data: gps.js) */
    private function getGPReport($blockId, ?int $lgdDistrictCode): array
    {
        if (!$blockId && !$lgdDistrictCode) {
            return [];
        }

        $blockIdInt = (int) $blockId;

        if ($lgdDistrictCode) {
            $whereCond = "(lgd_district_code = ? OR created_by_dist_code = ?) AND lgd_gp_ward_code IS NOT NULL";
            $bindings  = [$lgdDistrictCode, $lgdDistrictCode];
        } else {
            $whereCond = "(lgd_block_mc_code = ? OR created_by_local_body_code = ?) AND lgd_gp_ward_code IS NOT NULL";
            $bindings  = [$blockIdInt, $blockIdInt];
        }

        $stats  = $this->fetchStats('lgd_gp_ward_code', $whereCond, $bindings);
        $allGps = $this->getJsMasterData('gps.js');

        $gps = array_filter($allGps, fn($g) => (int)($g['block_code'] ?? 0) === $blockIdInt);
        usort($gps, fn($a, $b) => strcmp($a['text'] ?? '', $b['text'] ?? ''));

        $report = [];
        foreach ($gps as $g) {
            $gId = (int) ($g['id'] ?? 0);
            $s   = $stats[$gId] ?? $this->emptyStats();
            $report[] = array_merge(
                ['location_id' => $gId, 'location_name' => strtoupper($g['text'])],
                $s
            );
        }

        return $report;
    }

    /** Municipality selected → Ward Wise (loaded from JS master data: ulb_wards.js) */
    private function getWardReport($municipalityId, ?int $lgdDistrictCode): array
    {
        if (!$municipalityId && !$lgdDistrictCode) {
            return [];
        }

        $muniIdInt = (int) $municipalityId;

        if ($lgdDistrictCode) {
            $whereCond = "(lgd_district_code = ? OR created_by_dist_code = ?) AND lgd_gp_ward_code IS NOT NULL";
            $bindings  = [$lgdDistrictCode, $lgdDistrictCode];
        } else {
            $whereCond = "(lgd_block_mc_code = ? OR created_by_local_body_code = ?) AND lgd_gp_ward_code IS NOT NULL";
            $bindings  = [$muniIdInt, $muniIdInt];
        }

        $stats    = $this->fetchStats('lgd_gp_ward_code', $whereCond, $bindings);
        $allWards = $this->getJsMasterData('ulb_wards.js');

        $wards = array_filter($allWards, function ($w) use ($muniIdInt) {
            $uCode = (int) ($w['urban_body_code'] ?? 0);
            if ($muniIdInt && $uCode === $muniIdInt) {
                return true;
            }
            if ($muniIdInt === 999993 && $uCode === 250299) {
                return true;
            }
            if ($muniIdInt === 250299 && $uCode === 999993) {
                return true;
            }
            return false;
        });
        usort($wards, fn($a, $b) => strcmp($a['text'] ?? '', $b['text'] ?? ''));

        $report = [];
        foreach ($wards as $w) {
            $wId = (int) ($w['id'] ?? 0);
            $s   = $stats[$wId] ?? null;

            // Fallback 1: Extract Ward Number from text e.g. "Ward No.1" -> 1
            if (!$s && preg_match('/Ward\s*No\.?\s*(\d+)/i', $w['text'] ?? '', $matches)) {
                $wardNum = (int) $matches[1];
                if (isset($stats[$wardNum])) {
                    $s = $stats[$wardNum];
                }
            }

            if (!$s) {
                $s = $this->emptyStats();
            }

            $report[] = array_merge(
                ['location_id' => $wId, 'location_name' => strtoupper($w['text'])],
                $s
            );
        }

        return $report;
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

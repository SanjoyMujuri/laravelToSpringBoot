<?php

namespace App\Services;

use App\Models\District;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class VisualDashboardService
{
    /** Cache duration in seconds (30 minutes) */
    public const CACHE_TTL = 1800;

    /** Cache key name */
    public const CACHE_KEY = 'visual_dashboard.district_app_counts';

    /**
     * Get aggregated district application metrics across all zone databases.
     * Caches the result to prevent high DB load on 5.5 cr partitioned records.
     *
     * @param  bool  $forceRefresh  Bypass cache and re-query database
     * @return array<string, array{district_name:string, total:int, verified:int, approved:int, rejected:int}>
     */
    public function getDistrictMetrics(bool $forceRefresh = false): array
    {
        if ($forceRefresh) {
            Cache::forget(self::CACHE_KEY);
        }

        return Cache::remember(self::CACHE_KEY, self::CACHE_TTL, function () {
            return $this->queryDistrictMetricsFromZones();
        });
    }

    /**
     * Clear cached metrics.
     */
    public function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Calculate state-wide grand totals from district data.
     *
     * @param  array  $districtData
     * @return array{total:int, verified:int, approved:int, rejected:int}
     */
    public function calculateGrandTotals(array $districtData): array
    {
        $total = $verified = $approved = $rejected = 0;

        foreach ($districtData as $d) {
            $total    += (int) ($d['total']    ?? 0);
            $verified += (int) ($d['verified'] ?? 0);
            $approved += (int) ($d['approved'] ?? 0);
            $rejected += (int) ($d['rejected'] ?? 0);
        }

        return compact('total', 'verified', 'approved', 'rejected');
    }

    /**
     * Query dbt_apy.family_members partitioned table across zone read databases.
     * Table contains ~5.5 cr rows partitioned on lgd_district_code.
     */
    private function queryDistrictMetricsFromZones(): array
    {
        $connections = ['zone1_read', 'zone2_read', 'pgsql'];
        $districtData = [];

        // 1. Pre-initialize active districts with LGD code lookup
        try {
            $districts = District::where('is_active', 1)->get();
            foreach ($districts as $d) {
                $code = (string) $d->lgd_code;
                $districtData[$code] = [
                    'district_name' => strtoupper($d->name),
                    'total'         => 0,
                    'verified'      => 0,
                    'approved'      => 0,
                    'rejected'      => 0,
                ];
            }
        } catch (\Exception $e) {
            Log::warning('VisualDashboardService: Failed loading District models: ' . $e->getMessage());
        }

        // 2. High-performance aggregation SQL on partitioned dbt_apy.family_members table
        //    lgd_district_code is the partition key
        $sql = "
            SELECT
                fm.lgd_district_code AS dist_code,
                COUNT(1) FILTER (WHERE fm.next_level_role_id != 0)  AS total,
                COUNT(1) FILTER (WHERE fm.next_level_role_id = 20)  AS verified,
                COUNT(1) FILTER (WHERE fm.next_level_role_id = 30)  AS approved,
                COUNT(1) FILTER (WHERE fm.next_level_role_id < 0)   AS rejected
            FROM dbt_apy.family_members fm
            WHERE fm.is_deleted                   = false
              AND fm.applying_for_annapurna_bhandar = true
              AND fm.lgd_district_code IS NOT NULL
            GROUP BY fm.lgd_district_code
        ";

        $rowsMerged = [];

        // 3. Aggregate across active zone connections + fallback
        foreach ($connections as $conn) {
            try {
                $rows = DB::connection($conn)->select($sql);
                if (! empty($rows) && is_array($rows)) {
                    $rowsMerged = array_merge($rowsMerged, $rows);
                }
            } catch (\Exception $e) {
                Log::warning("VisualDashboardService DB connection [{$conn}] query error: " . $e->getMessage());
            }
        }

        // 4. Merge query counts into master districtData dictionary
        foreach ($rowsMerged as $row) {
            $code = (string) $row->dist_code;
            if (! isset($districtData[$code])) {
                $districtData[$code] = [
                    'district_name' => 'DISTRICT ' . $code,
                    'total'         => 0,
                    'verified'      => 0,
                    'approved'      => 0,
                    'rejected'      => 0,
                ];
            }
            $districtData[$code]['total']    += (int) ($row->total    ?? 0);
            $districtData[$code]['verified'] += (int) ($row->verified ?? 0);
            $districtData[$code]['approved'] += (int) ($row->approved ?? 0);
            $districtData[$code]['rejected'] += (int) ($row->rejected ?? 0);
        }

        return $districtData;
    }
}

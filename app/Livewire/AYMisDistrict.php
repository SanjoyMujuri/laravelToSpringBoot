<?php

namespace App\Livewire;

use Livewire\Component;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use App\Models\District;
use App\Exports\DynamicTableExport;
use Maatwebsite\Excel\Facades\Excel;

class AYMisDistrict extends Component
{
    public array $reportData = [];
    public array $totals = [];

    public function mount()
    {
        $this->loadData();
    }

    public function reload()
    {
        Cache::forget('ay_mis_district_data_cache');
        $this->loadData();
    }

    public function loadData()
    {
        // PHP-র ম্যাক্স এক্সিকিউশন টাইম লিমিট তুলে দেওয়া হলো যাতে প্রথমবার লোড হতে সময় পেলেও 500 error না আসে।
        set_time_limit(0);

        // ডাটা ১ ঘণ্টার (3600 সেকেন্ড) জন্য ক্যাশ করে রাখা হলো।
        $cachedData = Cache::remember('ay_mis_district_data_cache', 3600, function () {

            $totals = [
                'citizen_apps' => 0,
                'citizen_members' => 0,
                'citizen_applied_apy' => 0,
                'office_apps' => 0,
                'office_members' => 0,
                'office_applied_apy' => 0,
                'total_apps' => 0,
                'total_members' => 0,
                'total_applied_apy' => 0,
            ];

            // 1. Fetch active districts from default connection
            $districts = District::where('is_active', 1)
                ->orderBy('name', 'asc')
                ->get();

            // 2. Query zone1_read and zone2_read connections using optimized SQL
            $sql = "
                SELECT 
                    create_mode, 
                    created_by_dist_code, 
                    COUNT(1) AS count, 
                    SUM(total_family_members) AS total_members
                FROM dbt_apy.families
                WHERE next_level_role_id = 10 AND created_by_dist_code IS NOT NULL
                GROUP BY create_mode, created_by_dist_code
            ";

            $zoneData = [];

            // Fetch from zone1_read
            try {
                $zone1Results = DB::connection('zone1_read')->select($sql);
                if (is_array($zone1Results)) {
                    $zoneData = array_merge($zoneData, $zone1Results);
                }
            } catch (\Exception $e) {
                Log::error("Family_Level_Data_Collection_MIS_District: Failed to fetch from zone1_read: " . $e->getMessage());
            }

            // Fetch from zone2_read
            try {
                $zone2Results = DB::connection('zone2_read')->select($sql);
                if (is_array($zone2Results)) {
                    $zoneData = array_merge($zoneData, $zone2Results);
                }
            } catch (\Exception $e) {
                Log::error("Family_Level_Data_Collection_MIS_District: Failed to fetch from zone2_read: " . $e->getMessage());
            }

            // 2b. Fetch applied APY counts using zone1_read and zone2_read
            $apySql = "
                SELECT 
                    create_mode, 
                    created_by_dist_code, 
                    COUNT(1) AS applied_apy_count
                FROM dbt_apy.family_members
                WHERE applying_for_annapurna_bhandar = 'true' 
                  AND next_level_role_id = 10 
                GROUP BY create_mode, created_by_dist_code
            ";

            $apyZoneData = [];
            try {
                $zone1Apy = DB::connection('zone1_read')->select($apySql);
                if (is_array($zone1Apy)) $apyZoneData = array_merge($apyZoneData, $zone1Apy);
            } catch (\Exception $e) {
            }

            try {
                $zone2Apy = DB::connection('zone2_read')->select($apySql);
                if (is_array($zone2Apy)) $apyZoneData = array_merge($apyZoneData, $zone2Apy);
            } catch (\Exception $e) {
            }

            // 3. Process zone query data into a lookup dictionary
            $stats = [];
            foreach ($zoneData as $row) {
                $distCode = (int) $row->created_by_dist_code;
                $mode = strtoupper(trim($row->create_mode ?? ''));

                if (!isset($stats[$distCode])) {
                    $stats[$distCode] = [
                        'citizen_apps' => 0,
                        'citizen_members' => 0,
                        'citizen_applied_apy' => 0,
                        'office_apps' => 0,
                        'office_members' => 0,
                        'office_applied_apy' => 0,
                    ];
                }

                if ($mode === 'C') {
                    $stats[$distCode]['citizen_apps'] += (int) $row->count;
                    $stats[$distCode]['citizen_members'] += (int) $row->total_members;
                } elseif ($mode === 'O' || $mode === '0') {
                    $stats[$distCode]['office_apps'] += (int) $row->count;
                    $stats[$distCode]['office_members'] += (int) $row->total_members;
                }
            }

            // Process apy query data into the same dictionary
            foreach ($apyZoneData as $row) {
                $distCode = (int) $row->created_by_dist_code;
                $mode = strtoupper(trim($row->create_mode ?? ''));

                if (!isset($stats[$distCode])) {
                    $stats[$distCode] = [
                        'citizen_apps' => 0,
                        'citizen_members' => 0,
                        'citizen_applied_apy' => 0,
                        'office_apps' => 0,
                        'office_members' => 0,
                        'office_applied_apy' => 0,
                    ];
                }

                if (!isset($stats[$distCode]['citizen_applied_apy'])) {
                    $stats[$distCode]['citizen_applied_apy'] = 0;
                    $stats[$distCode]['office_applied_apy'] = 0;
                }

                if ($mode === 'C') {
                    $stats[$distCode]['citizen_applied_apy'] += (int) $row->applied_apy_count;
                } elseif ($mode === 'O' || $mode === '0') {
                    $stats[$distCode]['office_applied_apy'] += (int) $row->applied_apy_count;
                }
            }

            // 4. Map dictionary to district list and compute totals
            $mergedReport = [];
            foreach ($districts as $district) {
                $lgdCode = (int) $district->lgd_code;
                $distStats = $stats[$lgdCode] ?? [
                    'citizen_apps' => 0,
                    'citizen_members' => 0,
                    'citizen_applied_apy' => 0,
                    'office_apps' => 0,
                    'office_members' => 0,
                    'office_applied_apy' => 0,
                ];

                $totalApps = $distStats['citizen_apps'] + $distStats['office_apps'];
                $totalMembers = $distStats['citizen_members'] + $distStats['office_members'];
                $totalAppliedApy = ($distStats['citizen_applied_apy'] ?? 0) + ($distStats['office_applied_apy'] ?? 0);

                $mergedReport[] = [
                    'district_name' => strtoupper($district->name),
                    'citizen_apps' => $distStats['citizen_apps'],
                    'citizen_members' => $distStats['citizen_members'],
                    'citizen_applied_apy' => $distStats['citizen_applied_apy'] ?? 0,
                    'office_apps' => $distStats['office_apps'],
                    'office_members' => $distStats['office_members'],
                    'office_applied_apy' => $distStats['office_applied_apy'] ?? 0,
                    'total_apps' => $totalApps,
                    'total_members' => $totalMembers,
                    'total_applied_apy' => $totalAppliedApy,
                ];

                // Accumulate grand totals
                $totals['citizen_apps'] += $distStats['citizen_apps'];
                $totals['citizen_members'] += $distStats['citizen_members'];
                $totals['citizen_applied_apy'] += $distStats['citizen_applied_apy'] ?? 0;
                $totals['office_apps'] += $distStats['office_apps'];
                $totals['office_members'] += $distStats['office_members'];
                $totals['office_applied_apy'] += $distStats['office_applied_apy'] ?? 0;
                $totals['total_apps'] += $totalApps;
                $totals['total_members'] += $totalMembers;
                $totals['total_applied_apy'] += $totalAppliedApy;
            }

            return [
                'reportData' => $mergedReport,
                'totals' => $totals,
            ];
        });

        // Set the component properties from cache
        $this->reportData = $cachedData['reportData'];
        $this->totals = $cachedData['totals'];
    }

    public function exportExcel()
    {
        if (empty($this->reportData)) {
            return;
        }

        $exportData = collect($this->reportData)->map(function ($row, $index) {
            return [
                'Sl. No.' => $index + 1,
                'Districts' => $row['district_name'],
                'Citizen Applications' => $row['citizen_apps'],
                'Citizen Members' => $row['citizen_members'],
                'Applied APY (Citizen)' => $row['citizen_applied_apy'],
                'Office Applications' => $row['office_apps'],
                'Office Members' => $row['office_members'],
                'Applied APY (Office)' => $row['office_applied_apy'],
                'Total Applications' => $row['total_apps'],
                'Total Members' => $row['total_members'],
                'Total Applied APY' => $row['total_applied_apy'],
            ];
        });

        // Push totals row at the bottom
        $exportData->push([
            'Sl. No.' => '',
            'Districts' => 'Grand Total:',
            'Citizen Applications' => $this->totals['citizen_apps'],
            'Citizen Members' => $this->totals['citizen_members'],
            'Applied APY (Citizen)' => $this->totals['citizen_applied_apy'],
            'Office Applications' => $this->totals['office_apps'],
            'Office Members' => $this->totals['office_members'],
            'Applied APY (Office)' => $this->totals['office_applied_apy'],
            'Total Applications' => $this->totals['total_apps'],
            'Total Members' => $this->totals['total_members'],
            'Total Applied APY' => $this->totals['total_applied_apy'],
        ]);

        $headings = [
            'Sl. No.',
            'Districts',
            'Applications (Citizen Portal)',
            'Members (Citizen Portal)',
            'Applied APY (Citizen Portal)',
            'Applications (Office Portal)',
            'Members (Office Portal)',
            'Applied APY (Office Portal)',
            'Total Applications',
            'Total Members',
            'Total Applied APY',
        ];

        $filename = 'Family_Level_Data_Collection_MIS_District_Report_' . now()->format('Ymd_His') . '.xlsx';

        return Excel::download(
            new DynamicTableExport($exportData, $headings),
            $filename
        );
    }

    public function render()
    {
        return view('livewire.ay-mis-district');
    }
}

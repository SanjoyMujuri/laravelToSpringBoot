<?php

namespace App\Livewire;

use Livewire\Component;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use App\Models\District;
use App\Exports\DynamicTableExport;
use Maatwebsite\Excel\Facades\Excel;

class AYMisDistrictCount extends Component
{
    public array $reportData = [];
    public array $totals = [];

    public function mount()
    {
        $this->loadData();
    }

    public function reload()
    {
        Cache::forget('ay_mis_district_count_data_cache');
        $this->loadData();
    }

    public function loadData()
    {
        set_time_limit(0);
        $cachedData = Cache::remember('ay_mis_district_count_data_cache', 3600, function () {

            $totals = [
                'citizen_done' => 0,
                'citizen_pending' => 0,
                'office_done' => 0,
                'office_pending' => 0,
                'total_done' => 0,
                'total_pending' => 0,
                'total_apps' => 0,
            ];

            // 1. Fetch active districts from default connection
            $districts = District::where('is_active', 1)
                ->orderBy('name', 'asc')
                ->get();

            // 2. Query zone1_read and zone2_read connections using optimized SQL
            $sql = "
                SELECT 
                    create_mode, 
                    ben_district_code as created_by_dist_code, 
                    SUM(CASE WHEN family_id IS NOT NULL THEN 1 ELSE 0 END) AS done_count,
                    SUM(CASE WHEN family_id IS NULL THEN 1 ELSE 0 END) AS pending_count
                FROM cross_check.lb_data_paid_apy
                WHERE ben_district_code IS NOT NULL
                GROUP BY create_mode, ben_district_code
            ";

            $zoneData = [];

            // Fetch from zone1_read (cross_check table contains full snapshot)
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

            // 3. Process zone query data into a lookup dictionary
            $stats = [];
            foreach ($zoneData as $row) {
                $distCode = (int) $row->created_by_dist_code;
                $mode = strtoupper(trim($row->create_mode ?? ''));

                if (!isset($stats[$distCode])) {
                    $stats[$distCode] = [
                        'citizen_done' => 0,
                        'citizen_pending' => 0,
                        'office_done' => 0,
                        'office_pending' => 0,
                        'real_total_done' => 0,
                        'real_total_pending' => 0,
                    ];
                }

                $stats[$distCode]['real_total_done'] += (int) $row->done_count;
                $stats[$distCode]['real_total_pending'] += (int) $row->pending_count;

                if ($mode === 'C') {
                    $stats[$distCode]['citizen_done'] += (int) $row->done_count;
                    $stats[$distCode]['citizen_pending'] += (int) $row->pending_count;
                } elseif ($mode === 'O' || $mode === '0' || $mode === 'o') {
                    $stats[$distCode]['office_done'] += (int) $row->done_count;
                    $stats[$distCode]['office_pending'] += (int) $row->pending_count;
                }
            }

            // 4. Map dictionary to district list and compute totals
            $mergedReport = [];
            foreach ($districts as $district) {
                $lgdCode = (int) $district->lgd_code;
                $distStats = $stats[$lgdCode] ?? [
                    'citizen_done' => 0,
                    'citizen_pending' => 0,
                    'office_done' => 0,
                    'office_pending' => 0,
                ];

                $totalDone = $distStats['citizen_done'] + $distStats['office_done'];
                $realTotalApps = ($distStats['real_total_done'] ?? 0) + ($distStats['real_total_pending'] ?? 0);
                $totalPending = $realTotalApps - $totalDone;
                $totalApps = $realTotalApps;

                $mergedReport[] = [
                    'district_name' => strtoupper($district->name),
                    'citizen_done' => $distStats['citizen_done'],
                    'citizen_pending' => $distStats['citizen_pending'],
                    'office_done' => $distStats['office_done'],
                    'office_pending' => $distStats['office_pending'],
                    'total_done' => $totalDone,
                    'total_pending' => $totalPending,
                    'total_apps' => $totalApps,
                ];

                // Accumulate grand totals
                $totals['citizen_done'] += $distStats['citizen_done'];
                $totals['citizen_pending'] += $distStats['citizen_pending'];
                $totals['office_done'] += $distStats['office_done'];
                $totals['office_pending'] += $distStats['office_pending'];
                $totals['total_done'] += $totalDone;
                $totals['total_pending'] += $totalPending;
                $totals['total_apps'] += $totalApps;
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
                'Citizen (Done)' => $row['citizen_done'],
                'Office (Done)' => $row['office_done'],
                'Total Done' => $row['total_done'],
                // 'Total Pending' => $row['total_pending'],
                // 'Total Applications' => $row['total_apps'],
            ];
        });

        // Push totals row at the bottom
        $exportData->push([
            'Sl. No.' => '',
            'Districts' => 'Grand Total:',
            'Citizen (Done)' => $this->totals['citizen_done'],
            'Office (Done)' => $this->totals['office_done'],
            'Total Done' => $this->totals['total_done'],
            // 'Total Pending' => $this->totals['total_pending'],
            // 'Total Applications' => $this->totals['total_apps'],
        ]);

        $headings = [
            'Sl. No.',
            'Districts',
            'Citizen Portal (Done)',
            'Office Portal (Done)',
            'Total Done',
            // 'Total Pending',
            // 'Total Applications',
        ];

        $filename = 'District_Wise_Done_Pending_Report_' . now()->format('Ymd_His') . '.xlsx';

        return Excel::download(
            new DynamicTableExport($exportData, $headings),
            $filename
        );
    }

    public function render()
    {
        return view('livewire.ay-mis-district-count');
    }
}

<?php

namespace App\Livewire;

use Livewire\Component;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use App\Models\District;
use App\Exports\DynamicTableExport;
use Maatwebsite\Excel\Facades\Excel;

class DigitalizationStatusMisDistrict extends Component
{
    public array $reportData = [];
    public array $totals = [];

    public function mount()
    {
        $this->loadData();
    }

    public function reload()
    {
        Cache::forget('ay_digitalization_status_mis_district_data_cache');
        $this->loadData();
    }

    public function loadData()
    {
        set_time_limit(0);
        $cachedData = Cache::remember('ay_digitalization_status_mis_district_data_cache', 3600, function () {

            $totals = [
                'not_digitalized' => 0,
                'is_digitalized' => 0,
                'total' => 0,
            ];

            // 1. Fetch active districts from default connection
            $districts = District::where('is_active', 1)
                ->orderBy('name', 'asc')
                ->get();

            // 2. Query zone1_read and zone2_read connections using optimized SQL
            $sql = "
                SELECT 
                    ben_district_code, 
                    count(1) FILTER (WHERE member_id is null) as not_digitalized, 
                    count(1) FILTER (WHERE member_id is not null) as is_digitalized
                FROM cross_check.lb_data_paid_apy 
                WHERE ben_district_code IS NOT NULL
                GROUP BY ben_district_code
            ";

            $zoneData = [];

            // Fetch from psql_conRead connection
            try {
                $results = DB::connection('psql_conRead')->select($sql);
                if (is_array($results)) {
                    $zoneData = array_merge($zoneData, $results);
                }
            } catch (\Exception $e) {
                Log::error("Digitalization_Status_MIS_District: Failed to fetch from psql_conRead: " . $e->getMessage());
            }

            // 3. Process query data into a lookup dictionary
            $stats = [];
            foreach ($zoneData as $row) {
                $distCode = (int) $row->ben_district_code;

                if (!isset($stats[$distCode])) {
                    $stats[$distCode] = [
                        'not_digitalized' => 0,
                        'is_digitalized' => 0,
                    ];
                }

                $stats[$distCode]['not_digitalized'] += (int) $row->not_digitalized;
                $stats[$distCode]['is_digitalized'] += (int) $row->is_digitalized;
            }

            // 4. Map dictionary to district list and compute totals
            $mergedReport = [];
            foreach ($districts as $district) {
                $lgdCode = (int) $district->lgd_code;
                $distStats = $stats[$lgdCode] ?? [
                    'not_digitalized' => 0,
                    'is_digitalized' => 0,
                ];

                $notDigitalized = $distStats['not_digitalized'];
                $isDigitalized = $distStats['is_digitalized'];
                $total = $notDigitalized + $isDigitalized;

                $mergedReport[] = [
                    'district_name' => strtoupper($district->name),
                    'not_digitalized' => $notDigitalized,
                    'is_digitalized' => $isDigitalized,
                    'total' => $total,
                ];

                // Accumulate grand totals
                $totals['not_digitalized'] += $notDigitalized;
                $totals['is_digitalized'] += $isDigitalized;
                $totals['total'] += $total;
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
                'Not Digitalized' => $row['not_digitalized'],
                'Is Digitalized' => $row['is_digitalized'],
                'Total' => $row['total'],
            ];
        });

        // Push totals row at the bottom
        $exportData->push([
            'Sl. No.' => '',
            'Districts' => 'Grand Total:',
            'Not Digitalized' => $this->totals['not_digitalized'],
            'Is Digitalized' => $this->totals['is_digitalized'],
            'Total' => $this->totals['total'],
        ]);

        $headings = [
            'Sl. No.',
            'Districts',
            'Not Digitalized',
            'Is Digitalized',
            'Total',
        ];

        $filename = 'Digitalization_Status_Report_' . now()->format('Ymd_His') . '.xlsx';

        return Excel::download(
            new DynamicTableExport($exportData, $headings),
            $filename
        );
    }

    public function render()
    {
        return view('livewire.digitalization-status-mis-district');
    }
}

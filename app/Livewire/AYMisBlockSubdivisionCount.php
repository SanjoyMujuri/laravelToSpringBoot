<?php

namespace App\Livewire;

use Livewire\Component;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Crypt;
use App\Models\District;
use App\Models\Block;
use App\Models\Subdivision;
use App\Facades\ZoneDB;
use App\Exports\DynamicTableExport;
use Maatwebsite\Excel\Facades\Excel;

class AYMisBlockSubdivisionCount extends Component
{
    public $selectedDistrictCode = null;
    public $ruralUrban = 'both'; // 'both', 'rural', 'urban'
    public $distCode = null; // Session-locked district code if applicable

    public array $districts = [];
    public array $blocksReport = [];
    public array $blocksTotals = [];
    public array $subdivisionsReport = [];
    public array $subdivisionsTotals = [];

    public function mount()
    {
        $selectLgd = session('lgd_session');
        if (!empty($selectLgd['district_id'])) {
            $this->distCode = (int) Crypt::decryptString($selectLgd['district_id']);
            $this->selectedDistrictCode = $this->distCode;
        }

        $activeDistricts = District::orderBy('name', 'asc')->get();
        $this->districts = $activeDistricts->toArray();

        if (empty($this->selectedDistrictCode) && !empty($this->districts)) {
            $this->selectedDistrictCode = $this->districts[0]['lgd_code'];
        }

        $this->loadData();
    }

    public function reload()
    {
        $this->loadData();
    }

    public function updatedSelectedDistrictCode()
    {
        $this->loadData();
    }

    public function updatedRuralUrban()
    {
        $this->loadData();
    }

    public function loadData()
    {
        $this->blocksReport = [];
        $this->blocksTotals = [
            'citizen_done' => 0,
            'citizen_pending' => 0,
            'office_done' => 0,
            'office_pending' => 0,
            'total_done' => 0,
            'total_pending' => 0,
            'total_apps' => 0,
        ];

        $this->subdivisionsReport = [];
        $this->subdivisionsTotals = [
            'citizen_done' => 0,
            'citizen_pending' => 0,
            'office_done' => 0,
            'office_pending' => 0,
            'total_done' => 0,
            'total_pending' => 0,
            'total_apps' => 0,
        ];

        if (empty($this->selectedDistrictCode)) {
            return;
        }

        $zoneData = [];
        try {
            $sql = "
                SELECT 
                    create_mode, 
                    lgd_block_mc_code as created_by_local_body_code, 
                    SUM(CASE WHEN family_id IS NOT NULL THEN 1 ELSE 0 END) AS done_count,
                    SUM(CASE WHEN family_id IS NULL THEN 1 ELSE 0 END) AS pending_count
                FROM cross_check.lb_data_paid_apy
                WHERE ben_district_code = ? 
                  AND lgd_block_mc_code IS NOT NULL
                GROUP BY create_mode, lgd_block_mc_code
            ";

            try {
                $zone1Results = DB::connection('zone1_read')->select($sql, [(int) $this->selectedDistrictCode]);
                if (is_array($zone1Results)) {
                    $zoneData = array_merge($zoneData, $zone1Results);
                }
            } catch (\Exception $e) {
                Log::error("AYMisBlockSubdivisionCount: Failed to fetch from zone1_read: " . $e->getMessage());
            }

            try {
                $zone2Results = DB::connection('zone2_read')->select($sql, [(int) $this->selectedDistrictCode]);
                if (is_array($zone2Results)) {
                    $zoneData = array_merge($zoneData, $zone2Results);
                }
            } catch (\Exception $e) {
                Log::error("AYMisBlockSubdivisionCount: Failed to fetch from zone2_read: " . $e->getMessage());
            }
        } catch (\Exception $e) {
            Log::error("AYMisBlockSubdivisionCount: Exception occurred: " . $e->getMessage());
        }

        $stats = [];
        foreach ($zoneData as $row) {
            $localBodyCode = (int) $row->created_by_local_body_code;
            $mode = strtoupper(trim($row->create_mode ?? ''));

            if (!isset($stats[$localBodyCode])) {
                $stats[$localBodyCode] = [
                    'citizen_done' => 0,
                    'citizen_pending' => 0,
                    'office_done' => 0,
                    'office_pending' => 0,
                    'real_total_done' => 0,
                    'real_total_pending' => 0,
                ];
            }

            $stats[$localBodyCode]['real_total_done'] += (int) $row->done_count;
            $stats[$localBodyCode]['real_total_pending'] += (int) $row->pending_count;

            if ($mode === 'C') {
                $stats[$localBodyCode]['citizen_done'] += (int) $row->done_count;
                $stats[$localBodyCode]['citizen_pending'] += (int) $row->pending_count;
            } elseif ($mode === 'O' || $mode === '0' || $mode === 'o') {
                $stats[$localBodyCode]['office_done'] += (int) $row->done_count;
                $stats[$localBodyCode]['office_pending'] += (int) $row->pending_count;
            }
        }

        // 3. Populate Block Report (Rural Sector)
        if ($this->ruralUrban === 'rural' || $this->ruralUrban === 'both') {
            $blocks = Block::where('district_id', (int) $this->selectedDistrictCode)
                ->orderBy('name', 'asc')
                ->get();

            foreach ($blocks as $block) {
                $lgdCode = (int) $block->lgd_code;
                $blockStats = $stats[$lgdCode] ?? [
                    'citizen_done' => 0,
                    'citizen_pending' => 0,
                    'office_done' => 0,
                    'office_pending' => 0,
                ];

                $totalDone = $blockStats['citizen_done'] + $blockStats['office_done'];
                $realTotalApps = ($blockStats['real_total_done'] ?? 0) + ($blockStats['real_total_pending'] ?? 0);
                $totalPending = $realTotalApps - $totalDone;
                $totalApps = $realTotalApps;

                $this->blocksReport[] = [
                    'local_body_code' => $lgdCode,
                    'local_body_name' => strtoupper($block->name),
                    'citizen_done' => $blockStats['citizen_done'],
                    'citizen_pending' => $blockStats['citizen_pending'],
                    'office_done' => $blockStats['office_done'],
                    'office_pending' => $blockStats['office_pending'],
                    'total_done' => $totalDone,
                    'total_pending' => $totalPending,
                    'total_apps' => $totalApps,
                ];

                $this->blocksTotals['citizen_done'] += $blockStats['citizen_done'];
                $this->blocksTotals['citizen_pending'] += $blockStats['citizen_pending'];
                $this->blocksTotals['office_done'] += $blockStats['office_done'];
                $this->blocksTotals['office_pending'] += $blockStats['office_pending'];
                $this->blocksTotals['total_done'] += $totalDone;
                $this->blocksTotals['total_pending'] += $totalPending;
                $this->blocksTotals['total_apps'] += $totalApps;
            }
        }

        // 4. Populate Subdivision Report (Urban Sector)
        if ($this->ruralUrban === 'urban' || $this->ruralUrban === 'both') {
            $subdivisions = Subdivision::where('district_id', (int) $this->selectedDistrictCode)
                ->orderBy('name', 'asc')
                ->get();

            foreach ($subdivisions as $sub) {
                $refCode = (int) $sub->ref_code;
                $subStats = $stats[$refCode] ?? [
                    'citizen_done' => 0,
                    'citizen_pending' => 0,
                    'office_done' => 0,
                    'office_pending' => 0,
                ];

                $totalDone = $subStats['citizen_done'] + $subStats['office_done'];
                $realTotalApps = ($subStats['real_total_done'] ?? 0) + ($subStats['real_total_pending'] ?? 0);
                $totalPending = $realTotalApps - $totalDone;
                $totalApps = $realTotalApps;

                $this->subdivisionsReport[] = [
                    'local_body_code' => $refCode,
                    'local_body_name' => strtoupper($sub->name),
                    'citizen_done' => $subStats['citizen_done'],
                    'citizen_pending' => $subStats['citizen_pending'],
                    'office_done' => $subStats['office_done'],
                    'office_pending' => $subStats['office_pending'],
                    'total_done' => $totalDone,
                    'total_pending' => $totalPending,
                    'total_apps' => $totalApps,
                ];

                $this->subdivisionsTotals['citizen_done'] += $subStats['citizen_done'];
                $this->subdivisionsTotals['citizen_pending'] += $subStats['citizen_pending'];
                $this->subdivisionsTotals['office_done'] += $subStats['office_done'];
                $this->subdivisionsTotals['office_pending'] += $subStats['office_pending'];
                $this->subdivisionsTotals['total_done'] += $totalDone;
                $this->subdivisionsTotals['total_pending'] += $totalPending;
                $this->subdivisionsTotals['total_apps'] += $totalApps;
            }
        }
    }

    public function exportExcel()
    {
        $this->loadData();

        if (empty($this->blocksReport) && empty($this->subdivisionsReport)) {
            return;
        }

        $exportData = collect();
        $headings = [
            'Sl. No.',
            'Local Body Name',
            'Sector Type',
            'Citizen Portal (Done)',
            'Office Portal (Done)',
            'Total Done',
            // 'Total Pending',
            // 'Total Applications',
        ];

        $slNo = 1;

        if ($this->ruralUrban === 'rural' || $this->ruralUrban === 'both') {
            foreach ($this->blocksReport as $row) {
                $exportData->push([
                    'Sl. No.' => $slNo++,
                    'Local Body Name' => $row['local_body_name'],
                    'Sector Type' => 'RURAL (BLOCK)',
                    'Citizen Portal (Done)' => $row['citizen_done'],
                    'Office Portal (Done)' => $row['office_done'],
                    'Total Done' => $row['total_done'],
                    // 'Total Pending' => $row['total_pending'],
                    // 'Total Applications' => $row['total_apps'],
                ]);
            }

            $exportData->push([
                'Sl. No.' => '',
                'Local Body Name' => 'BLOCKS TOTAL:',
                'Sector Type' => '',
                'Citizen Portal (Done)' => $this->blocksTotals['citizen_done'],
                'Office Portal (Done)' => $this->blocksTotals['office_done'],
                'Total Done' => $this->blocksTotals['total_done'],
                // 'Total Pending' => $this->blocksTotals['total_pending'],
                // 'Total Applications' => $this->blocksTotals['total_apps'],
            ]);
        }

        if ($this->ruralUrban === 'urban' || $this->ruralUrban === 'both') {
            if ($this->ruralUrban === 'both') {
                $exportData->push(array_fill_keys($headings, ''));
            }

            foreach ($this->subdivisionsReport as $row) {
                $exportData->push([
                    'Sl. No.' => $slNo++,
                    'Local Body Name' => $row['local_body_name'],
                    'Sector Type' => 'URBAN (SUBDIVISION)',
                    'Citizen Portal (Done)' => $row['citizen_done'],
                    'Office Portal (Done)' => $row['office_done'],
                    'Total Done' => $row['total_done'],
                    // 'Total Pending' => $row['total_pending'],
                    // 'Total Applications' => $row['total_apps'],
                ]);
            }

            $exportData->push([
                'Sl. No.' => '',
                'Local Body Name' => 'SUBDIVISIONS TOTAL:',
                'Sector Type' => '',
                'Citizen Portal (Done)' => $this->subdivisionsTotals['citizen_done'],
                'Office Portal (Done)' => $this->subdivisionsTotals['office_done'],
                'Total Done' => $this->subdivisionsTotals['total_done'],
                // 'Total Pending' => $this->subdivisionsTotals['total_pending'],
                // 'Total Applications' => $this->subdivisionsTotals['total_apps'],
            ]);
        }

        if ($this->ruralUrban === 'both') {
            $exportData->push(array_fill_keys($headings, ''));
            $exportData->push([
                'Sl. No.' => '',
                'Local Body Name' => 'GRAND TOTAL:',
                'Sector Type' => '',
                'Citizen Portal (Done)' => $this->blocksTotals['citizen_done'] + $this->subdivisionsTotals['citizen_done'],
                'Office Portal (Done)' => $this->blocksTotals['office_done'] + $this->subdivisionsTotals['office_done'],
                'Total Done' => $this->blocksTotals['total_done'] + $this->subdivisionsTotals['total_done'],
                // 'Total Pending' => $this->blocksTotals['total_pending'] + $this->subdivisionsTotals['total_pending'],
                // 'Total Applications' => $this->blocksTotals['total_apps'] + $this->subdivisionsTotals['total_apps'],
            ]);
        }

        $filename = 'Block_Subdivision_Done_Pending_Report_' . now()->format('Ymd_His') . '.xlsx';

        return Excel::download(
            new DynamicTableExport($exportData, $headings),
            $filename
        );
    }

    public function render()
    {
        return view('livewire.ay-mis-block-subdivision-count');
    }
}
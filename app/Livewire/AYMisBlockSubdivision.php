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

class AYMisBlockSubdivision extends Component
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
        // 1. Check lgd_session for locked district code
        $selectLgd = session('lgd_session');
        if (!empty($selectLgd['district_id'])) {
            $this->distCode = (int) Crypt::decryptString($selectLgd['district_id']);
            $this->selectedDistrictCode = $this->distCode;
        }

        // 2. Load list of active districts
        $activeDistricts = District::orderBy('name', 'asc')->get();
        $this->districts = $activeDistricts->toArray();

        // 3. If district is not locked and not yet selected, default to the first district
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

        $this->subdivisionsReport = [];
        $this->subdivisionsTotals = [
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

        if (empty($this->selectedDistrictCode)) {
            return;
        }

        // 1. Fetch zone read connection name for selected district code
        $zoneData = [];
        try {
            $connName = ZoneDB::getReadConnection((int) $this->selectedDistrictCode);

            $sql = "
                SELECT 
                    create_mode, 
                    created_by_local_body_code, 
                    COUNT(1) AS count, 
                    SUM(total_family_members) AS total_members
                FROM dbt_apy.families
                WHERE next_level_role_id > 0 
                  AND created_by_dist_code = ? 
                  AND created_by_local_body_code IS NOT NULL
                  AND is_deleted = false
                GROUP BY create_mode, created_by_local_body_code
            ";

            $zoneData = DB::connection($connName)->select($sql, [(int) $this->selectedDistrictCode]);
        } catch (\Exception $e) {
            $this->dispatch('toastr', [
                'type'    => 'error',
                'message' => "AYMisBlockSubdivision: Failed to fetch families from zone connection: " . $e->getMessage(),
            ]);
        }

        $apyZoneData = [];
        try {
            if (isset($connName)) {
                $apySql = "
                    SELECT 
                        create_mode, 
                        created_by_local_body_code, 
                        COUNT(1) AS applied_apy_count
                    FROM dbt_apy.family_members
                    WHERE applying_for_annapurna_bhandar = true
                      AND next_level_role_id > 0 
                      AND created_by_dist_code = ? 
                      AND created_by_local_body_code IS NOT NULL AND is_deleted = false
                    GROUP BY create_mode, created_by_local_body_code
                ";
                $apyZoneData = DB::connection($connName)->select($apySql, [(int) $this->selectedDistrictCode]);
            }
        } catch (\Exception $e) {
            $this->dispatch('toastr', [
                'type'    => 'error',
                'message' => "AYMisBlockSubdivision: Failed to fetch applied apy from zone connection: " . $e->getMessage(),
            ]);
        }

        // 2. Process zone query data into a lookup dictionary
        $stats = [];
        foreach ($zoneData as $row) {
            $localBodyCode = (int) $row->created_by_local_body_code;
            $mode = strtoupper(trim($row->create_mode ?? ''));

            if (!isset($stats[$localBodyCode])) {
                $stats[$localBodyCode] = [
                    'citizen_apps' => 0,
                    'citizen_members' => 0,
                    'citizen_applied_apy' => 0,
                    'office_apps' => 0,
                    'office_members' => 0,
                    'office_applied_apy' => 0,
                ];
            }

            if ($mode === 'C') {
                $stats[$localBodyCode]['citizen_apps'] += (int) $row->count;
                $stats[$localBodyCode]['citizen_members'] += (int) $row->total_members;
            } elseif ($mode === 'O' || $mode === '0' || $mode === 'o') {
                $stats[$localBodyCode]['office_apps'] += (int) $row->count;
                $stats[$localBodyCode]['office_members'] += (int) $row->total_members;
            }
        }

        // Process apy query data into the same dictionary
        foreach ($apyZoneData as $row) {
            $localBodyCode = (int) $row->created_by_local_body_code;
            $mode = strtoupper(trim($row->create_mode ?? ''));

            if (!isset($stats[$localBodyCode])) {
                $stats[$localBodyCode] = [
                    'citizen_apps' => 0,
                    'citizen_members' => 0,
                    'citizen_applied_apy' => 0,
                    'office_apps' => 0,
                    'office_members' => 0,
                    'office_applied_apy' => 0,
                ];
            }

            if (!isset($stats[$localBodyCode]['citizen_applied_apy'])) {
                $stats[$localBodyCode]['citizen_applied_apy'] = 0;
                $stats[$localBodyCode]['office_applied_apy'] = 0;
            }

            if ($mode === 'C') {
                $stats[$localBodyCode]['citizen_applied_apy'] += (int) $row->applied_apy_count;
            } elseif ($mode === 'O' || $mode === '0' || $mode === 'o') {
                $stats[$localBodyCode]['office_applied_apy'] += (int) $row->applied_apy_count;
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
                    'citizen_apps' => 0,
                    'citizen_members' => 0,
                    'citizen_applied_apy' => 0,
                    'office_apps' => 0,
                    'office_members' => 0,
                    'office_applied_apy' => 0,
                ];

                $totalApps = $blockStats['citizen_apps'] + $blockStats['office_apps'];
                $totalMembers = $blockStats['citizen_members'] + $blockStats['office_members'];
                $totalAppliedApy = ($blockStats['citizen_applied_apy'] ?? 0) + ($blockStats['office_applied_apy'] ?? 0);

                $this->blocksReport[] = [
                    'local_body_code' => $lgdCode,
                    'local_body_name' => strtoupper($block->name),
                    'citizen_apps' => $blockStats['citizen_apps'],
                    'citizen_members' => $blockStats['citizen_members'],
                    'citizen_applied_apy' => $blockStats['citizen_applied_apy'] ?? 0,
                    'office_apps' => $blockStats['office_apps'],
                    'office_members' => $blockStats['office_members'],
                    'office_applied_apy' => $blockStats['office_applied_apy'] ?? 0,
                    'total_apps' => $totalApps,
                    'total_members' => $totalMembers,
                    'total_applied_apy' => $totalAppliedApy,
                ];

                // Accumulate grand totals
                $this->blocksTotals['citizen_apps'] += $blockStats['citizen_apps'];
                $this->blocksTotals['citizen_members'] += $blockStats['citizen_members'];
                $this->blocksTotals['citizen_applied_apy'] += $blockStats['citizen_applied_apy'] ?? 0;
                $this->blocksTotals['office_apps'] += $blockStats['office_apps'];
                $this->blocksTotals['office_members'] += $blockStats['office_members'];
                $this->blocksTotals['office_applied_apy'] += $blockStats['office_applied_apy'] ?? 0;
                $this->blocksTotals['total_apps'] += $totalApps;
                $this->blocksTotals['total_members'] += $totalMembers;
                $this->blocksTotals['total_applied_apy'] += $totalAppliedApy;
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
                    'citizen_apps' => 0,
                    'citizen_members' => 0,
                    'citizen_applied_apy' => 0,
                    'office_apps' => 0,
                    'office_members' => 0,
                    'office_applied_apy' => 0,
                ];

                $totalApps = $subStats['citizen_apps'] + $subStats['office_apps'];
                $totalMembers = $subStats['citizen_members'] + $subStats['office_members'];
                $totalAppliedApy = ($subStats['citizen_applied_apy'] ?? 0) + ($subStats['office_applied_apy'] ?? 0);

                $this->subdivisionsReport[] = [
                    'local_body_code' => $refCode,
                    'local_body_name' => strtoupper($sub->name),
                    'citizen_apps' => $subStats['citizen_apps'],
                    'citizen_members' => $subStats['citizen_members'],
                    'citizen_applied_apy' => $subStats['citizen_applied_apy'] ?? 0,
                    'office_apps' => $subStats['office_apps'],
                    'office_members' => $subStats['office_members'],
                    'office_applied_apy' => $subStats['office_applied_apy'] ?? 0,
                    'total_apps' => $totalApps,
                    'total_members' => $totalMembers,
                    'total_applied_apy' => $totalAppliedApy,
                ];

                // Accumulate grand totals
                $this->subdivisionsTotals['citizen_apps'] += $subStats['citizen_apps'];
                $this->subdivisionsTotals['citizen_members'] += $subStats['citizen_members'];
                $this->subdivisionsTotals['citizen_applied_apy'] += $subStats['citizen_applied_apy'] ?? 0;
                $this->subdivisionsTotals['office_apps'] += $subStats['office_apps'];
                $this->subdivisionsTotals['office_members'] += $subStats['office_members'];
                $this->subdivisionsTotals['office_applied_apy'] += $subStats['office_applied_apy'] ?? 0;
                $this->subdivisionsTotals['total_apps'] += $totalApps;
                $this->subdivisionsTotals['total_members'] += $totalMembers;
                $this->subdivisionsTotals['total_applied_apy'] += $totalAppliedApy;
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

        $slNo = 1;

        if ($this->ruralUrban === 'rural' || $this->ruralUrban === 'both') {
            foreach ($this->blocksReport as $row) {
                $exportData->push([
                    'Sl. No.' => $slNo++,
                    'Local Body Name' => $row['local_body_name'],
                    'Sector Type' => 'RURAL (BLOCK)',
                    'Applications (Citizen Portal)' => $row['citizen_apps'],
                    'Members (Citizen Portal)' => $row['citizen_members'],
                    'Applied APY (Citizen Portal)' => $row['citizen_applied_apy'],
                    'Applications (Office Portal)' => $row['office_apps'],
                    'Members (Office Portal)' => $row['office_members'],
                    'Applied APY (Office Portal)' => $row['office_applied_apy'],
                    'Total Applications' => $row['total_apps'],
                    'Total Members' => $row['total_members'],
                    'Total Applied APY' => $row['total_applied_apy'],
                ]);
            }

            // Block Totals
            $exportData->push([
                'Sl. No.' => '',
                'Local Body Name' => 'BLOCKS TOTAL:',
                'Sector Type' => '',
                'Applications (Citizen Portal)' => $this->blocksTotals['citizen_apps'],
                'Members (Citizen Portal)' => $this->blocksTotals['citizen_members'],
                'Applied APY (Citizen Portal)' => $this->blocksTotals['citizen_applied_apy'],
                'Applications (Office Portal)' => $this->blocksTotals['office_apps'],
                'Members (Office Portal)' => $this->blocksTotals['office_members'],
                'Applied APY (Office Portal)' => $this->blocksTotals['office_applied_apy'],
                'Total Applications' => $this->blocksTotals['total_apps'],
                'Total Members' => $this->blocksTotals['total_members'],
                'Total Applied APY' => $this->blocksTotals['total_applied_apy'],
            ]);
        }

        if ($this->ruralUrban === 'urban' || $this->ruralUrban === 'both') {
            if ($this->ruralUrban === 'both') {
                // Add empty spacer row
                $exportData->push(array_fill_keys($headings, ''));
            }

            foreach ($this->subdivisionsReport as $row) {
                $exportData->push([
                    'Sl. No.' => $slNo++,
                    'Local Body Name' => $row['local_body_name'],
                    'Sector Type' => 'URBAN (SUBDIVISION)',
                    'Applications (Citizen Portal)' => $row['citizen_apps'],
                    'Members (Citizen Portal)' => $row['citizen_members'],
                    'Applied APY (Citizen Portal)' => $row['citizen_applied_apy'],
                    'Applications (Office Portal)' => $row['office_apps'],
                    'Members (Office Portal)' => $row['office_members'],
                    'Applied APY (Office Portal)' => $row['office_applied_apy'],
                    'Total Applications' => $row['total_apps'],
                    'Total Members' => $row['total_members'],
                    'Total Applied APY' => $row['total_applied_apy'],
                ]);
            }

            // Subdivision Totals
            $exportData->push([
                'Sl. No.' => '',
                'Local Body Name' => 'SUBDIVISIONS TOTAL:',
                'Sector Type' => '',
                'Applications (Citizen Portal)' => $this->subdivisionsTotals['citizen_apps'],
                'Members (Citizen Portal)' => $this->subdivisionsTotals['citizen_members'],
                'Applied APY (Citizen Portal)' => $this->subdivisionsTotals['citizen_applied_apy'],
                'Applications (Office Portal)' => $this->subdivisionsTotals['office_apps'],
                'Members (Office Portal)' => $this->subdivisionsTotals['office_members'],
                'Applied APY (Office Portal)' => $this->subdivisionsTotals['office_applied_apy'],
                'Total Applications' => $this->subdivisionsTotals['total_apps'],
                'Total Members' => $this->subdivisionsTotals['total_members'],
                'Total Applied APY' => $this->subdivisionsTotals['total_applied_apy'],
            ]);
        }

        // Grand Total row if 'both'
        if ($this->ruralUrban === 'both') {
            $exportData->push(array_fill_keys($headings, ''));
            $exportData->push([
                'Sl. No.' => '',
                'Local Body Name' => 'GRAND TOTAL:',
                'Sector Type' => '',
                'Applications (Citizen Portal)' => $this->blocksTotals['citizen_apps'] + $this->subdivisionsTotals['citizen_apps'],
                'Members (Citizen Portal)' => $this->blocksTotals['citizen_members'] + $this->subdivisionsTotals['citizen_members'],
                'Applied APY (Citizen Portal)' => $this->blocksTotals['citizen_applied_apy'] + $this->subdivisionsTotals['citizen_applied_apy'],
                'Applications (Office Portal)' => $this->blocksTotals['office_apps'] + $this->subdivisionsTotals['office_apps'],
                'Members (Office Portal)' => $this->blocksTotals['office_members'] + $this->subdivisionsTotals['office_members'],
                'Applied APY (Office Portal)' => $this->blocksTotals['office_applied_apy'] + $this->subdivisionsTotals['office_applied_apy'],
                'Total Applications' => $this->blocksTotals['total_apps'] + $this->subdivisionsTotals['total_apps'],
                'Total Members' => $this->blocksTotals['total_members'] + $this->subdivisionsTotals['total_members'],
                'Total Applied APY' => $this->blocksTotals['total_applied_apy'] + $this->subdivisionsTotals['total_applied_apy'],
            ]);
        }

        $filename = 'Family_Level_Data_Collection_MIS_Block_Subdivision_Report_' . now()->format('Ymd_His') . '.xlsx';

        return Excel::download(
            new DynamicTableExport($exportData, $headings),
            $filename
        );
    }

    public function render()
    {
        return view('livewire.ay-mis-block-subdivision');
    }
}

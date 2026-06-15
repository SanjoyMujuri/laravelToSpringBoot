<?php

namespace App\Livewire;

use Livewire\Component;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Crypt;
use App\Models\District;
use App\Models\Block;
use App\Models\Subdivision;
use App\Models\Panchayat;
use App\Models\Municipality;
use App\Models\Ward;
use App\Facades\ZoneDB;
use App\Exports\DynamicTableExport;
use Maatwebsite\Excel\Facades\Excel;

class AYMisGpWard extends Component
{
    public $selectedDistrictCode = null;
    public $ruralUrban = 'both'; // 'both', 'rural', 'urban'
    public $distCode = null; // Session-locked district code if applicable
    public $sessionBlockId = null;
    public $sessionSubdivisionId = null;

    public array $districts = [];
    public array $gpsReport = [];
    public array $gpsTotals = [];
    public array $wardsReport = [];
    public array $wardsTotals = [];

    public function mount()
    {
        // 1. Check lgd_session for locked district code
        $selectLgd = session('lgd_session');
        if (!empty($selectLgd['district_id'])) {
            $this->distCode = (int) Crypt::decryptString($selectLgd['district_id']);
            $this->selectedDistrictCode = $this->distCode;
        }

        if (!empty($selectLgd['block_id'])) {
            $this->sessionBlockId = (int) Crypt::decryptString($selectLgd['block_id']);
            $this->ruralUrban = 'rural';
        } elseif (!empty($selectLgd['subdivision_id'])) {
            $this->sessionSubdivisionId = (int) Crypt::decryptString($selectLgd['subdivision_id']);
            $this->ruralUrban = 'urban';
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
        $this->gpsReport = [];
        $this->gpsTotals = [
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

        $this->wardsReport = [];
        $this->wardsTotals = [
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
                    lgd_gp_ward_code, 
                    COUNT(1) AS count, 
                    SUM(total_family_members) AS total_members
                FROM dbt_apy.families
                WHERE next_level_role_id = 10 
                  AND created_by_dist_code = ? 
                  AND lgd_gp_ward_code IS NOT NULL
                GROUP BY create_mode, lgd_gp_ward_code
            ";

            $zoneData = DB::connection($connName)->select($sql, [(int) $this->selectedDistrictCode]);
        } catch (\Exception $e) {
            Log::error("AYMisGpWard: Failed to fetch families from zone connection: " . $e->getMessage());
        }

        $apyZoneData = [];
        try {
            if (isset($connName)) {
                $apySql = "
                    SELECT 
                        f.create_mode, 
                        f.lgd_gp_ward_code, 
                        COUNT(1) AS applied_apy_count
                    FROM dbt_apy.family_members fm
                    JOIN dbt_apy.families f ON fm.family_id = f.id
                    WHERE fm.applying_for_annapurna_bhandar = true
                      AND f.next_level_role_id = 10 
                      AND f.created_by_dist_code = ? 
                      AND f.lgd_gp_ward_code IS NOT NULL
                    GROUP BY f.create_mode, f.lgd_gp_ward_code
                ";
                $apyZoneData = DB::connection($connName)->select($apySql, [(int) $this->selectedDistrictCode]);
            }
        } catch (\Exception $e) {
            Log::error("AYMisGpWard: Failed to fetch applied apy from zone connection: " . $e->getMessage());
        }

        // 2. Process zone query data into a lookup dictionary
        $stats = [];
        foreach ($zoneData as $row) {
            $gpWardCode = (int) $row->lgd_gp_ward_code;
            $mode = strtoupper(trim($row->create_mode ?? ''));

            if (!isset($stats[$gpWardCode])) {
                $stats[$gpWardCode] = [
                    'citizen_apps' => 0,
                    'citizen_members' => 0,
                    'citizen_applied_apy' => 0,
                    'office_apps' => 0,
                    'office_members' => 0,
                    'office_applied_apy' => 0,
                ];
            }

            if ($mode === 'C') {
                $stats[$gpWardCode]['citizen_apps'] += (int) $row->count;
                $stats[$gpWardCode]['citizen_members'] += (int) $row->total_members;
            } elseif ($mode === 'O' || $mode === '0' || $mode === 'o') {
                $stats[$gpWardCode]['office_apps'] += (int) $row->count;
                $stats[$gpWardCode]['office_members'] += (int) $row->total_members;
            }
        }

        // Process apy query data into the same dictionary
        foreach ($apyZoneData as $row) {
            $gpWardCode = (int) $row->lgd_gp_ward_code;
            $mode = strtoupper(trim($row->create_mode ?? ''));

            if (!isset($stats[$gpWardCode])) {
                $stats[$gpWardCode] = [
                    'citizen_apps' => 0,
                    'citizen_members' => 0,
                    'citizen_applied_apy' => 0,
                    'office_apps' => 0,
                    'office_members' => 0,
                    'office_applied_apy' => 0,
                ];
            }

            if (!isset($stats[$gpWardCode]['citizen_applied_apy'])) {
                $stats[$gpWardCode]['citizen_applied_apy'] = 0;
                $stats[$gpWardCode]['office_applied_apy'] = 0;
            }

            if ($mode === 'C') {
                $stats[$gpWardCode]['citizen_applied_apy'] += (int) $row->applied_apy_count;
            } elseif ($mode === 'O' || $mode === '0' || $mode === 'o') {
                $stats[$gpWardCode]['office_applied_apy'] += (int) $row->applied_apy_count;
            }
        }

        // 3. Populate GP Report (Rural Sector)
        if ($this->ruralUrban === 'rural' || $this->ruralUrban === 'both') {
            $blockQuery = Block::where('district_id', (int) $this->selectedDistrictCode);
            if ($this->sessionBlockId) {
                $blockQuery->where('id', $this->sessionBlockId);
            }
            $blocks = $blockQuery->get();
            $blockIds = $blocks->pluck('id')->toArray();
            $blockMap = $blocks->keyBy('id');

            $panchayats = Panchayat::whereIn('block_id', $blockIds)
                ->orderBy('name', 'asc')
                ->get();

            foreach ($panchayats as $gp) {
                $lgdCode = (int) $gp->lgd_code;
                $gpStats = $stats[$lgdCode] ?? [
                    'citizen_apps' => 0,
                    'citizen_members' => 0,
                    'citizen_applied_apy' => 0,
                    'office_apps' => 0,
                    'office_members' => 0,
                    'office_applied_apy' => 0,
                ];

                $totalApps = $gpStats['citizen_apps'] + $gpStats['office_apps'];
                $totalMembers = $gpStats['citizen_members'] + $gpStats['office_members'];
                $totalAppliedApy = ($gpStats['citizen_applied_apy'] ?? 0) + ($gpStats['office_applied_apy'] ?? 0);

                $blockName = isset($blockMap[$gp->block_id]) ? strtoupper($blockMap[$gp->block_id]->name) : 'UNKNOWN BLOCK';

                $this->gpsReport[] = [
                    'local_body_code' => $lgdCode,
                    'local_body_name' => strtoupper($gp->name),
                    'parent_name' => $blockName,
                    'citizen_apps' => $gpStats['citizen_apps'],
                    'citizen_members' => $gpStats['citizen_members'],
                    'citizen_applied_apy' => $gpStats['citizen_applied_apy'] ?? 0,
                    'office_apps' => $gpStats['office_apps'],
                    'office_members' => $gpStats['office_members'],
                    'office_applied_apy' => $gpStats['office_applied_apy'] ?? 0,
                    'total_apps' => $totalApps,
                    'total_members' => $totalMembers,
                    'total_applied_apy' => $totalAppliedApy,
                ];

                // Accumulate grand totals
                $this->gpsTotals['citizen_apps'] += $gpStats['citizen_apps'];
                $this->gpsTotals['citizen_members'] += $gpStats['citizen_members'];
                $this->gpsTotals['citizen_applied_apy'] += $gpStats['citizen_applied_apy'] ?? 0;
                $this->gpsTotals['office_apps'] += $gpStats['office_apps'];
                $this->gpsTotals['office_members'] += $gpStats['office_members'];
                $this->gpsTotals['office_applied_apy'] += $gpStats['office_applied_apy'] ?? 0;
                $this->gpsTotals['total_apps'] += $totalApps;
                $this->gpsTotals['total_members'] += $totalMembers;
                $this->gpsTotals['total_applied_apy'] += $totalAppliedApy;
            }
            
            // Sort by Block Name then GP Name
            usort($this->gpsReport, function ($a, $b) {
                $blockCmp = strcmp($a['parent_name'], $b['parent_name']);
                if ($blockCmp === 0) {
                    return strcmp($a['local_body_name'], $b['local_body_name']);
                }
                return $blockCmp;
            });
        }

        // 4. Populate Ward Report (Urban Sector)
        if ($this->ruralUrban === 'urban' || $this->ruralUrban === 'both') {
            $subQuery = Subdivision::where('district_id', (int) $this->selectedDistrictCode);
            if ($this->sessionSubdivisionId) {
                $subQuery->where('id', $this->sessionSubdivisionId);
            }
            $subdivisions = $subQuery->get();
            $subdivisionIds = $subdivisions->pluck('id')->toArray();
            
            $municipalities = Municipality::whereIn('subdivision_id', $subdivisionIds)->get();
            $muniIds = $municipalities->pluck('id')->toArray();
            $muniMap = $municipalities->keyBy('id');

            $wards = Ward::whereIn('municipality_id', $muniIds)
                ->orderBy('name', 'asc')
                ->get();

            foreach ($wards as $ward) {
                $lgdCode = (int) $ward->lgd_code;
                $wardStats = $stats[$lgdCode] ?? [
                    'citizen_apps' => 0,
                    'citizen_members' => 0,
                    'citizen_applied_apy' => 0,
                    'office_apps' => 0,
                    'office_members' => 0,
                    'office_applied_apy' => 0,
                ];

                $totalApps = $wardStats['citizen_apps'] + $wardStats['office_apps'];
                $totalMembers = $wardStats['citizen_members'] + $wardStats['office_members'];
                $totalAppliedApy = ($wardStats['citizen_applied_apy'] ?? 0) + ($wardStats['office_applied_apy'] ?? 0);

                $muniName = isset($muniMap[$ward->municipality_id]) ? strtoupper($muniMap[$ward->municipality_id]->name) : 'UNKNOWN MUNICIPALITY';

                $this->wardsReport[] = [
                    'local_body_code' => $lgdCode,
                    'local_body_name' => strtoupper($ward->name),
                    'parent_name' => $muniName,
                    'citizen_apps' => $wardStats['citizen_apps'],
                    'citizen_members' => $wardStats['citizen_members'],
                    'citizen_applied_apy' => $wardStats['citizen_applied_apy'] ?? 0,
                    'office_apps' => $wardStats['office_apps'],
                    'office_members' => $wardStats['office_members'],
                    'office_applied_apy' => $wardStats['office_applied_apy'] ?? 0,
                    'total_apps' => $totalApps,
                    'total_members' => $totalMembers,
                    'total_applied_apy' => $totalAppliedApy,
                ];

                // Accumulate grand totals
                $this->wardsTotals['citizen_apps'] += $wardStats['citizen_apps'];
                $this->wardsTotals['citizen_members'] += $wardStats['citizen_members'];
                $this->wardsTotals['citizen_applied_apy'] += $wardStats['citizen_applied_apy'] ?? 0;
                $this->wardsTotals['office_apps'] += $wardStats['office_apps'];
                $this->wardsTotals['office_members'] += $wardStats['office_members'];
                $this->wardsTotals['office_applied_apy'] += $wardStats['office_applied_apy'] ?? 0;
                $this->wardsTotals['total_apps'] += $totalApps;
                $this->wardsTotals['total_members'] += $totalMembers;
                $this->wardsTotals['total_applied_apy'] += $totalAppliedApy;
            }
            
            // Sort by Municipality Name then Ward Name
            usort($this->wardsReport, function ($a, $b) {
                $muniCmp = strcmp($a['parent_name'], $b['parent_name']);
                if ($muniCmp === 0) {
                    // Try numeric sort for wards if possible, else string sort
                    $numA = (int) filter_var($a['local_body_name'], FILTER_SANITIZE_NUMBER_INT);
                    $numB = (int) filter_var($b['local_body_name'], FILTER_SANITIZE_NUMBER_INT);
                    if ($numA && $numB) {
                        return $numA <=> $numB;
                    }
                    return strcmp($a['local_body_name'], $b['local_body_name']);
                }
                return $muniCmp;
            });
        }
    }

    public function exportExcel()
    {
        $this->loadData();

        if (empty($this->gpsReport) && empty($this->wardsReport)) {
            return;
        }

        $exportData = collect();
        $headings = [
            'Sl. No.',
            'Block / Municipality Name',
            'GP / Ward Name',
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
            foreach ($this->gpsReport as $row) {
                $exportData->push([
                    'Sl. No.' => $slNo++,
                    'Block / Municipality Name' => $row['parent_name'],
                    'GP / Ward Name' => $row['local_body_name'],
                    'Sector Type' => 'RURAL (GP)',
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

            // GP Totals
            $exportData->push([
                'Sl. No.' => '',
                'Block / Municipality Name' => '',
                'GP / Ward Name' => 'GP TOTAL:',
                'Sector Type' => '',
                'Applications (Citizen Portal)' => $this->gpsTotals['citizen_apps'],
                'Members (Citizen Portal)' => $this->gpsTotals['citizen_members'],
                'Applied APY (Citizen Portal)' => $this->gpsTotals['citizen_applied_apy'],
                'Applications (Office Portal)' => $this->gpsTotals['office_apps'],
                'Members (Office Portal)' => $this->gpsTotals['office_members'],
                'Applied APY (Office Portal)' => $this->gpsTotals['office_applied_apy'],
                'Total Applications' => $this->gpsTotals['total_apps'],
                'Total Members' => $this->gpsTotals['total_members'],
                'Total Applied APY' => $this->gpsTotals['total_applied_apy'],
            ]);
        }

        if ($this->ruralUrban === 'urban' || $this->ruralUrban === 'both') {
            if ($this->ruralUrban === 'both') {
                // Add empty spacer row
                $exportData->push(array_fill_keys($headings, ''));
            }

            foreach ($this->wardsReport as $row) {
                $exportData->push([
                    'Sl. No.' => $slNo++,
                    'Block / Municipality Name' => $row['parent_name'],
                    'GP / Ward Name' => $row['local_body_name'],
                    'Sector Type' => 'URBAN (WARD)',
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

            // Ward Totals
            $exportData->push([
                'Sl. No.' => '',
                'Block / Municipality Name' => '',
                'GP / Ward Name' => 'WARDS TOTAL:',
                'Sector Type' => '',
                'Applications (Citizen Portal)' => $this->wardsTotals['citizen_apps'],
                'Members (Citizen Portal)' => $this->wardsTotals['citizen_members'],
                'Applied APY (Citizen Portal)' => $this->wardsTotals['citizen_applied_apy'],
                'Applications (Office Portal)' => $this->wardsTotals['office_apps'],
                'Members (Office Portal)' => $this->wardsTotals['office_members'],
                'Applied APY (Office Portal)' => $this->wardsTotals['office_applied_apy'],
                'Total Applications' => $this->wardsTotals['total_apps'],
                'Total Members' => $this->wardsTotals['total_members'],
                'Total Applied APY' => $this->wardsTotals['total_applied_apy'],
            ]);
        }

        // Grand Total row if 'both'
        if ($this->ruralUrban === 'both') {
            $exportData->push(array_fill_keys($headings, ''));
            $exportData->push([
                'Sl. No.' => '',
                'Block / Municipality Name' => '',
                'GP / Ward Name' => 'GRAND TOTAL:',
                'Sector Type' => '',
                'Applications (Citizen Portal)' => $this->gpsTotals['citizen_apps'] + $this->wardsTotals['citizen_apps'],
                'Members (Citizen Portal)' => $this->gpsTotals['citizen_members'] + $this->wardsTotals['citizen_members'],
                'Applied APY (Citizen Portal)' => $this->gpsTotals['citizen_applied_apy'] + $this->wardsTotals['citizen_applied_apy'],
                'Applications (Office Portal)' => $this->gpsTotals['office_apps'] + $this->wardsTotals['office_apps'],
                'Members (Office Portal)' => $this->gpsTotals['office_members'] + $this->wardsTotals['office_members'],
                'Applied APY (Office Portal)' => $this->gpsTotals['office_applied_apy'] + $this->wardsTotals['office_applied_apy'],
                'Total Applications' => $this->gpsTotals['total_apps'] + $this->wardsTotals['total_apps'],
                'Total Members' => $this->gpsTotals['total_members'] + $this->wardsTotals['total_members'],
                'Total Applied APY' => $this->gpsTotals['total_applied_apy'] + $this->wardsTotals['total_applied_apy'],
            ]);
        }

        $filename = 'Family_Level_Data_Collection_MIS_GP_Ward_Report_' . now()->format('Ymd_His') . '.xlsx';

        return Excel::download(
            new DynamicTableExport($exportData, $headings),
            $filename
        );
    }

    public function render()
    {
        return view('livewire.ay-mis-gp-ward');
    }
}

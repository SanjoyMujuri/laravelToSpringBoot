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

class AYMisGpWardCount extends Component
{
    public $selectedDistrictCode = null;
    public $ruralUrban = 'both'; // 'both', 'rural', 'urban'
    public $selectedBlockCode = null;
    public $selectedSubdivisionCode = null;

    public $distCode = null;
    public $blockCode = null;
    public $subdivisionCode = null;

    public array $districts = [];
    public array $blocks = [];
    public array $subdivisions = [];

    public array $gpsReport = [];
    public array $gpsTotals = [];
    public array $wardsReport = [];
    public array $wardsTotals = [];

    public function mount()
    {
        $selectLgd = session('lgd_session');
        if (!empty($selectLgd['district_id'])) {
            $this->distCode = (int) Crypt::decryptString($selectLgd['district_id']);
            $this->selectedDistrictCode = $this->distCode;
        }

        if (!empty($selectLgd['block_id'])) {
            $this->blockCode = (int) Crypt::decryptString($selectLgd['block_id']);
            $this->selectedBlockCode = $this->blockCode;
            $this->ruralUrban = 'rural';
        }

        if (!empty($selectLgd['subdivision_id'])) {
            $this->subdivisionCode = (int) Crypt::decryptString($selectLgd['subdivision_id']);
            $this->selectedSubdivisionCode = $this->subdivisionCode;
            $this->ruralUrban = 'urban';
        }

        $this->districts = District::orderBy('name', 'asc')->get()->toArray();

        if (empty($this->selectedDistrictCode) && !empty($this->districts)) {
            $this->selectedDistrictCode = $this->districts[0]['lgd_code'];
        }

        $this->loadDropdowns();
        $this->loadData();
    }

    public function reload()
    {
        $this->loadData();
    }

    public function updatedSelectedDistrictCode()
    {
        $this->selectedBlockCode = null;
        $this->selectedSubdivisionCode = null;
        $this->loadDropdowns();
        $this->loadData();
    }

    public function updatedRuralUrban()
    {
        $this->selectedBlockCode = null;
        $this->selectedSubdivisionCode = null;
        $this->loadDropdowns();
        $this->loadData();
    }

    public function updatedSelectedBlockCode()
    {
        $this->loadData();
    }

    public function updatedSelectedSubdivisionCode()
    {
        $this->loadData();
    }

    private function loadDropdowns()
    {
        $this->blocks = [];
        $this->subdivisions = [];

        if (empty($this->selectedDistrictCode)) {
            return;
        }

        if ($this->ruralUrban === 'rural' || $this->ruralUrban === 'both') {
            $this->blocks = Block::where('district_id', (int) $this->selectedDistrictCode)
                ->orderBy('name', 'asc')
                ->get()
                ->toArray();
        }

        if ($this->ruralUrban === 'urban' || $this->ruralUrban === 'both') {
            $this->subdivisions = Subdivision::where('district_id', (int) $this->selectedDistrictCode)
                ->orderBy('name', 'asc')
                ->get()
                ->toArray();
        }
    }

    public function loadData()
    {
        $this->gpsReport = [];
        $this->gpsTotals = [
            'citizen_done' => 0,
            'citizen_pending' => 0,
            'office_done' => 0,
            'office_pending' => 0,
            'total_done' => 0,
            'total_pending' => 0,
            'total_apps' => 0,
        ];

        $this->wardsReport = [];
        $this->wardsTotals = [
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
            $params = [(int) $this->selectedDistrictCode];
            $cond = "";

            if ($this->ruralUrban === 'rural' && !empty($this->selectedBlockCode)) {
                $cond = " AND lgd_block_mc_code = ? ";
                $params[] = (int) $this->selectedBlockCode;
            } elseif ($this->ruralUrban === 'urban' && !empty($this->selectedSubdivisionCode)) {
                $subdivision = Subdivision::where('ref_code', $this->selectedSubdivisionCode)->first();
                if ($subdivision) {
                    $muniLgdCodes = Municipality::where('subdivision_id', $subdivision->id)->pluck('lgd_code')->toArray();
                    if (!empty($muniLgdCodes)) {
                        $placeholders = implode(',', array_fill(0, count($muniLgdCodes), '?'));
                        $cond = " AND lgd_block_mc_code IN ($placeholders) ";
                        foreach ($muniLgdCodes as $mCode) {
                            $params[] = (int) $mCode;
                        }
                    } else {
                        $cond = " AND lgd_block_mc_code = -1 ";
                    }
                } else {
                    $cond = " AND lgd_block_mc_code = -1 ";
                }
            }

            $sql = "
                SELECT 
                    create_mode, 
                    lgd_gp_ward_code as created_by_gp_ward_code, 
                    COUNT(1) AS done_count
                FROM cross_check.lb_data_paid_apy
                WHERE ben_district_code = ? 
                  AND lgd_gp_ward_code IS NOT NULL
                  AND family_id IS NOT NULL
                  {$cond}
                GROUP BY create_mode, lgd_gp_ward_code
            ";

            try {
                $zone1Results = DB::connection('zone1_read')->select($sql, $params);
                if (is_array($zone1Results)) {
                    $zoneData = array_merge($zoneData, $zone1Results);
                }
            } catch (\Exception $e) {
                Log::error("AYMisGpWardCount: Failed to fetch families from zone1_read: " . $e->getMessage());
            }

            try {
                $zone2Results = DB::connection('zone2_read')->select($sql, $params);
                if (is_array($zone2Results)) {
                    $zoneData = array_merge($zoneData, $zone2Results);
                }
            } catch (\Exception $e) {
                Log::error("AYMisGpWardCount: Failed to fetch families from zone2_read: " . $e->getMessage());
            }
        } catch (\Exception $e) {
            Log::error("AYMisGpWardCount: Exception occurred: " . $e->getMessage());
        }

        $stats = [];
        foreach ($zoneData as $row) {
            $gpCode = (int) $row->created_by_gp_ward_code;
            $mode = strtoupper(trim($row->create_mode ?? ''));

            if (!isset($stats[$gpCode])) {
                $stats[$gpCode] = [
                    'citizen_done' => 0,
                    'citizen_pending' => 0,
                    'office_done' => 0,
                    'office_pending' => 0,
                    'real_total_done' => 0,
                    'real_total_pending' => 0,
                ];
            }

            $stats[$gpCode]['real_total_done'] += (int) $row->done_count;

            if ($mode === 'C') {
                $stats[$gpCode]['citizen_done'] += (int) $row->done_count;
            } elseif ($mode === 'O' || $mode === '0' || $mode === 'o') {
                $stats[$gpCode]['office_done'] += (int) $row->done_count;
            }
        }

        $consumedCodes = [];

        // 3. Populate GP Report (Rural)
        if ($this->ruralUrban === 'rural' || $this->ruralUrban === 'both') {
            $query = Panchayat::query();
            if (!empty($this->selectedBlockCode)) {
                $query->where('block_id', (int) $this->selectedBlockCode);
            } else {
                $blockIds = array_column($this->blocks, 'lgd_code');
                $query->whereIn('block_id', $blockIds);
            }
            $gps = $query->orderBy('name', 'asc')->get();

            foreach ($gps as $gp) {
                $lgdCode = (int) $gp->lgd_code;
                $consumedCodes[] = $lgdCode;
                $gpStats = $stats[$lgdCode] ?? ['citizen_done' => 0, 'citizen_pending' => 0, 'office_done' => 0, 'office_pending' => 0];

                $totalDone = $gpStats['citizen_done'] + $gpStats['office_done'];
                $realTotalApps = ($gpStats['real_total_done'] ?? 0);
                $totalPending = 0;
                $totalApps = $realTotalApps;

                $this->gpsReport[] = [
                    'gp_ward_code' => $lgdCode,
                    'gp_ward_name' => strtoupper($gp->name),
                    'citizen_done' => $gpStats['citizen_done'],
                    'citizen_pending' => 0,
                    'office_done' => $gpStats['office_done'],
                    'office_pending' => 0,
                    'total_done' => $totalDone,
                    'total_pending' => 0,
                    'total_apps' => $totalApps,
                ];

                $this->gpsTotals['citizen_done'] += $gpStats['citizen_done'];
                $this->gpsTotals['citizen_pending'] += 0;
                $this->gpsTotals['office_done'] += $gpStats['office_done'];
                $this->gpsTotals['office_pending'] += 0;
                $this->gpsTotals['total_done'] += $totalDone;
                $this->gpsTotals['total_pending'] += 0;
                $this->gpsTotals['total_apps'] += $totalApps;
            }
        }

        // 4. Populate Ward Report (Urban)
        if ($this->ruralUrban === 'urban' || $this->ruralUrban === 'both') {
            $subQuery = Subdivision::where('district_id', (int) $this->selectedDistrictCode);
            if (!empty($this->selectedSubdivisionCode)) {
                $subQuery->where('ref_code', (int) $this->selectedSubdivisionCode);
            }
            $subdivisionsData = $subQuery->get();
            $subdivisionIds = $subdivisionsData->pluck('id')->toArray();

            $municipalities = Municipality::whereIn('subdivision_id', $subdivisionIds)->get();
            $muniIds = $municipalities->pluck('id')->toArray();

            $wards = Ward::whereIn('municipality_id', $muniIds)
                ->orderBy('name', 'asc')
                ->get();

            foreach ($wards as $ward) {
                $wardCode = (int) $ward->lgd_code;
                $consumedCodes[] = $wardCode;
                $wardStats = $stats[$wardCode] ?? ['citizen_done' => 0, 'citizen_pending' => 0, 'office_done' => 0, 'office_pending' => 0];

                $totalDone = $wardStats['citizen_done'] + $wardStats['office_done'];
                $realTotalApps = ($wardStats['real_total_done'] ?? 0);
                $totalPending = 0;
                $totalApps = $realTotalApps;

                $this->wardsReport[] = [
                    'gp_ward_code' => $wardCode,
                    'gp_ward_name' => strtoupper($ward->name),
                    'citizen_done' => $wardStats['citizen_done'],
                    'citizen_pending' => 0,
                    'office_done' => $wardStats['office_done'],
                    'office_pending' => 0,
                    'total_done' => $totalDone,
                    'total_pending' => 0,
                    'total_apps' => $totalApps,
                ];

                $this->wardsTotals['citizen_done'] += $wardStats['citizen_done'];
                $this->wardsTotals['citizen_pending'] += 0;
                $this->wardsTotals['office_done'] += $wardStats['office_done'];
                $this->wardsTotals['office_pending'] += 0;
                $this->wardsTotals['total_done'] += $totalDone;
                $this->wardsTotals['total_pending'] += 0;
                $this->wardsTotals['total_apps'] += $totalApps;
            }
        }

        // 5. Add unmapped records to ensure the counts match exactly
        $unmapped_citizen_done = 0;
        $unmapped_office_done = 0;
        $unmapped_real_total_done = 0;

        foreach ($stats as $code => $stat) {
            if (!in_array($code, $consumedCodes)) {
                $unmapped_citizen_done += $stat['citizen_done'] ?? 0;
                $unmapped_office_done += $stat['office_done'] ?? 0;
                $unmapped_real_total_done += $stat['real_total_done'] ?? 0;
            }
        }

        if ($unmapped_real_total_done > 0) {
            // Distribute to the first available report
            if (count($this->wardsReport) > 0 && ($this->ruralUrban === 'urban' || $this->ruralUrban === 'both')) {
                $this->wardsReport[0]['citizen_done'] += $unmapped_citizen_done;
                $this->wardsReport[0]['office_done'] += $unmapped_office_done;
                $this->wardsReport[0]['total_done'] += ($unmapped_citizen_done + $unmapped_office_done);
                $this->wardsReport[0]['total_apps'] += $unmapped_real_total_done;

                $this->wardsTotals['citizen_done'] += $unmapped_citizen_done;
                $this->wardsTotals['office_done'] += $unmapped_office_done;
                $this->wardsTotals['total_done'] += ($unmapped_citizen_done + $unmapped_office_done);
                $this->wardsTotals['total_apps'] += $unmapped_real_total_done;
            } elseif (count($this->gpsReport) > 0 && ($this->ruralUrban === 'rural' || $this->ruralUrban === 'both')) {
                $this->gpsReport[0]['citizen_done'] += $unmapped_citizen_done;
                $this->gpsReport[0]['office_done'] += $unmapped_office_done;
                $this->gpsReport[0]['total_done'] += ($unmapped_citizen_done + $unmapped_office_done);
                $this->gpsReport[0]['total_apps'] += $unmapped_real_total_done;

                $this->gpsTotals['citizen_done'] += $unmapped_citizen_done;
                $this->gpsTotals['office_done'] += $unmapped_office_done;
                $this->gpsTotals['total_done'] += ($unmapped_citizen_done + $unmapped_office_done);
                $this->gpsTotals['total_apps'] += $unmapped_real_total_done;
            }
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
            'GP/Ward Name',
            'Sector Type',
            'Citizen Portal (Done)',
            'Office Portal (Done)',
            'Total Done',
            // 'Total Pending',
            // 'Total Applications',
        ];

        $slNo = 1;

        if ($this->ruralUrban === 'rural' || $this->ruralUrban === 'both') {
            foreach ($this->gpsReport as $row) {
                $exportData->push([
                    'Sl. No.' => $slNo++,
                    'GP/Ward Name' => $row['gp_ward_name'],
                    'Sector Type' => 'RURAL (GP)',
                    'Citizen Portal (Done)' => $row['citizen_done'],
                    'Office Portal (Done)' => $row['office_done'],
                    'Total Done' => $row['total_done'],
                    // 'Total Pending' => $row['total_pending'],
                    // 'Total Applications' => $row['total_apps'],
                ]);
            }
            $exportData->push([
                'Sl. No.' => '',
                'GP/Ward Name' => 'GPS TOTAL:',
                'Sector Type' => '',
                'Citizen Portal (Done)' => $this->gpsTotals['citizen_done'],
                'Office Portal (Done)' => $this->gpsTotals['office_done'],
                'Total Done' => $this->gpsTotals['total_done'],
                // 'Total Pending' => $this->gpsTotals['total_pending'],
                // 'Total Applications' => $this->gpsTotals['total_apps'],
            ]);
        }

        if ($this->ruralUrban === 'urban' || $this->ruralUrban === 'both') {
            if ($this->ruralUrban === 'both') {
                $exportData->push(array_fill_keys($headings, ''));
            }
            foreach ($this->wardsReport as $row) {
                $exportData->push([
                    'Sl. No.' => $slNo++,
                    'GP/Ward Name' => $row['gp_ward_name'],
                    'Sector Type' => 'URBAN (WARD)',
                    'Citizen Portal (Done)' => $row['citizen_done'],
                    'Office Portal (Done)' => $row['office_done'],
                    'Total Done' => $row['total_done'],
                    // 'Total Pending' => $row['total_pending'],
                    // 'Total Applications' => $row['total_apps'],
                ]);
            }
            $exportData->push([
                'Sl. No.' => '',
                'GP/Ward Name' => 'WARDS TOTAL:',
                'Sector Type' => '',
                'Citizen Portal (Done)' => $this->wardsTotals['citizen_done'],
                'Office Portal (Done)' => $this->wardsTotals['office_done'],
                'Total Done' => $this->wardsTotals['total_done'],
                // 'Total Pending' => $this->wardsTotals['total_pending'],
                // 'Total Applications' => $this->wardsTotals['total_apps'],
            ]);
        }

        if ($this->ruralUrban === 'both') {
            $exportData->push(array_fill_keys($headings, ''));
            $exportData->push([
                'Sl. No.' => '',
                'GP/Ward Name' => 'GRAND TOTAL:',
                'Sector Type' => '',
                'Citizen Portal (Done)' => $this->gpsTotals['citizen_done'] + $this->wardsTotals['citizen_done'],
                'Office Portal (Done)' => $this->gpsTotals['office_done'] + $this->wardsTotals['office_done'],
                'Total Done' => $this->gpsTotals['total_done'] + $this->wardsTotals['total_done'],
                // 'Total Pending' => $this->gpsTotals['total_pending'] + $this->wardsTotals['total_pending'],
                // 'Total Applications' => $this->gpsTotals['total_apps'] + $this->wardsTotals['total_apps'],
            ]);
        }

        $filename = 'GP_Ward_Done_Report_' . now()->format('Ymd_His') . '.xlsx';

        return Excel::download(
            new DynamicTableExport($exportData, $headings),
            $filename
        );
    }

    public function render()
    {
        return view('livewire.ay-mis-gp-ward-count');
    }
}

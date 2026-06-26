<?php

namespace App\Livewire\MisReport;

use App\Exports\DynamicTableExport;
use App\Facades\ZoneDB;
use App\Models\Block;
use App\Models\District;
use App\Models\Municipality;
use App\Models\Subdivision;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;

class AYMisBlockMunicipality extends Component
{
    public $district_id = null; // Session-locked district LGD code
    public $selectedDistrictCode = null; // Chosen district LGD code
    public string $sectorType = 'all'; // 'all', 'rural', 'urban'
    public bool $searchTriggered = false;

    public array $districts = [];
    public array $reportData = [];
    public array $totals = [];
    public bool $showReport = false;
    public ?string $reportHeading = null;
    public ?string $reportGeneratedAt = null;

    public function mount(): void
    {
        ini_set('max_execution_time', 600);
        ini_set('memory_limit', '512M');

        $this->applySessionLgd();

        $activeDistricts = District::orderBy('name', 'asc')->get();
        $this->districts = $activeDistricts->toArray();

        // Default to the first district if no district is locked in session
        if (empty($this->selectedDistrictCode) && !empty($this->districts)) {
            $this->selectedDistrictCode = $this->districts[0]['lgd_code'];
        }
    }

    private function applySessionLgd(): void
    {
        $selectLgd = session('lgd_session');
        if (!empty($selectLgd['district_id'])) {
            try {
                $this->district_id = (int) Crypt::decryptString($selectLgd['district_id']);
                $this->selectedDistrictCode = $this->district_id;
            } catch (\Exception $e) {
                Log::error('AYMisBlockMunicipality Decrypt Session: ' . $e->getMessage());
            }
        }
    }

    public function updatedSelectedDistrictCode(): void
    {
        $this->searchTriggered = false;
        $this->reportData = [];
        $this->totals = [];
        $this->showReport = false;
    }

    public function updatedSectorType(): void
    {
        $this->searchTriggered = false;
        $this->reportData = [];
        $this->totals = [];
        $this->showReport = false;
    }

    public function search(): void
    {
        $this->searchTriggered = true;
        $this->loadReport();
    }

    public function loadReport(): void
    {
        $this->reportData = [];
        $this->totals = [];
        $this->showReport = false;
        $this->reportGeneratedAt = now()->format('l jS F Y h:i:s A');

        if (empty($this->selectedDistrictCode)) {
            return;
        }

        if (!$this->searchTriggered) {
            return;
        }

        $districtId = (int) $this->selectedDistrictCode;
        $district = District::where('lgd_code', $districtId)->first();
        $districtName = $district ? strtoupper($district->name) : 'UNKNOWN';

        $this->reportHeading = config('jblbConf.headLine') . " AY Block & Municipality Wise Report - {$districtName}";

        // 1. Resolve read connection name for selected district
        $conn = null;
        try {
            $conn = ZoneDB::getReadConnection($districtId);
        } catch (\Exception $e) {
            Log::error('AYMisBlockMunicipality Connection: ' . $e->getMessage());
        }

        if (!$conn) {
            session()->flash('error', 'Database connection not available for selected district.');
            return;
        }

        $dbResults = [];
        try {
            $sql = "
                SELECT
                    lgd_block_mc_code AS local_body_code,
                    COUNT(1) FILTER (WHERE next_level_role_id = 10) AS total_submitted,
                    COUNT(1) FILTER (WHERE next_level_role_id = 15) AS enq_processed,
                    COUNT(1) FILTER (WHERE next_level_role_id = 20) AS ver_processed,
                    COUNT(1) FILTER (WHERE next_level_role_id = 30) AS approved,
                    COUNT(1) FILTER (WHERE next_level_role_id > 0 AND next_level_role_id < 10) AS revert,
                    COUNT(1) FILTER (WHERE next_level_role_id < 0) AS reject
                FROM dbt_apy.family_members
                WHERE lgd_district_code = ?
                  AND created_by_dist_code = ?
                  AND is_deleted = false
                  AND applying_for_annapurna_bhandar = true
                  AND lgd_block_mc_code IS NOT NULL
                GROUP BY lgd_block_mc_code
            ";

            $dbResults = DB::connection($conn)->select($sql, [$districtId, $districtId]);
        } catch (\Exception $e) {
            Log::error('AYMisBlockMunicipality Query: ' . $e->getMessage());
            session()->flash('error', 'Error occurred while loading data from database.');
        }

        $stats = [];
        foreach ($dbResults as $row) {
            $code = (int) $row->local_body_code;
            $stats[$code] = [
                'total_submitted' => (int) $row->total_submitted,
                'enq_processed'   => (int) $row->enq_processed,
                'ver_processed'   => (int) $row->ver_processed,
                'approved'        => (int) $row->approved,
                'revert'          => (int) $row->revert,
                'reject'          => (int) $row->reject,
            ];
        }

        $mergedReport = [];
        if ($this->sectorType === 'all' || $this->sectorType === 'rural') {
            $blocks = Cache::remember('ay_blocks_dist_' . $districtId, 86400, function () use ($districtId) {
                return Block::where('district_id', $districtId)->orderBy('name', 'asc')->get();
            });
            foreach ($blocks as $block) {
                $code = (int) $block->lgd_code;
                $s = $stats[$code] ?? [
                    'total_submitted' => 0,
                    'enq_processed'   => 0,
                    'ver_processed'   => 0,
                    'approved'        => 0,
                    'revert'          => 0,
                    'reject'          => 0,
                ];
                $mergedReport[] = array_merge([
                    'local_body_code' => $code,
                    'local_body_name' => strtoupper($block->name),
                    'sector_type'     => 'RURAL (BLOCK)',
                ], $s);
            }
        }

        if ($this->sectorType === 'all' || $this->sectorType === 'urban') {
            $municipalities = Cache::remember('ay_municipalities_dist_' . $districtId, 86400, function () use ($districtId) {
                $subdivisionIds = Subdivision::where('district_id', $districtId)->pluck('id')->toArray();
                return Municipality::whereIn('subdivision_id', $subdivisionIds)->orderBy('name', 'asc')->get();
            });
            foreach ($municipalities as $muni) {
                $code = (int) $muni->lgd_code;
                $s = $stats[$code] ?? [
                    'total_submitted' => 0,
                    'enq_processed'   => 0,
                    'ver_processed'   => 0,
                    'approved'        => 0,
                    'revert'          => 0,
                    'reject'          => 0,
                ];
                $mergedReport[] = array_merge([
                    'local_body_code' => $code,
                    'local_body_name' => strtoupper($muni->name),
                    'sector_type'     => 'URBAN (MUNICIPALITY)',
                ], $s);
            }
        }

        // Sort report by Local Body Name
        usort($mergedReport, function ($a, $b) {
            return strcmp($a['local_body_name'], $b['local_body_name']);
        });

        $this->reportData = $mergedReport;

        // 4. Calculate grand totals
        $keys = ['total_submitted', 'enq_processed', 'ver_processed', 'approved', 'revert', 'reject'];
        $this->totals = array_fill_keys($keys, 0);

        foreach ($this->reportData as $row) {
            foreach ($keys as $k) {
                $this->totals[$k] += $row[$k];
            }
        }

        $this->showReport = true;
    }

    public function exportExcel()
    {
        if (empty($this->reportData)) {
            return;
        }

        $exportData = collect();
        foreach ($this->reportData as $index => $row) {
            $exportData->push([
                'Sl. No.'                => $index + 1,
                'Local Body Name'        => $row['local_body_name'],
                'Sector Type'            => $row['sector_type'],
                'Total Submitted'        => $row['total_submitted'],
                'Enquiry Processed'      => $row['enq_processed'],
                'Verification Processed' => $row['ver_processed'],
                'Approved'               => $row['approved'],
                'Revert'                 => $row['revert'],
                'Reject'                 => $row['reject'],
            ]);
        }

        // Add Grand Total row
        $exportData->push([
            'Sl. No.'                => '',
            'Local Body Name'        => 'GRAND TOTAL',
            'Sector Type'            => '',
            'Total Submitted'        => $this->totals['total_submitted'],
            'Enquiry Processed'      => $this->totals['enq_processed'],
            'Verification Processed' => $this->totals['ver_processed'],
            'Approved'               => $this->totals['approved'],
            'Revert'                 => $this->totals['revert'],
            'Reject'                 => $this->totals['reject'],
        ]);

        $headings = [
            'Sl. No.',
            'Local Body Name',
            'Sector Type',
            'Total Submitted',
            'Enquiry Processed',
            'Verification Processed',
            'Approved',
            'Revert',
            'Reject',
        ];

        $districtId = (int) $this->selectedDistrictCode;
        $district = District::where('lgd_code', $districtId)->first();
        $districtName = $district ? str_replace(' ', '_', $district->name) : 'District';

        $filename = 'AY_Block_Municipality_Status_' . $districtName . '_' . date('Ymd_His') . '.xlsx';
        return Excel::download(new DynamicTableExport($exportData, $headings), $filename);
    }

    public function render()
    {
        return view('livewire.mis-report.ay-mis-block-municipality');
    }
}

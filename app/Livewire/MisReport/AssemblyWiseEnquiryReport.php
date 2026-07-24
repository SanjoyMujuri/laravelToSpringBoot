<?php

namespace App\Livewire\MisReport;

use App\Facades\ZoneDB;
use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\DynamicTableExport;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Helpers\PdfReceiptHelper;

class AssemblyWiseEnquiryReport extends Component
{
    use WithPagination;

    public $selectedAssemblyId = '';
    public $district_id = null;
    public $assembly_constituency_no = null;

    public $assembliesList = [];
    public $districtsMap = [];
    public $blocksMap = [];
    public $gpsMap = [];
    public $assembliesMap = [];

    public $showReport = false;
    public $reportGeneratedAt = null;
    public $totalRecords = 0;
    public $perPage = 10;
    public $exportLimit = 5000;
    public $search = '';

    public function mount()
    {
        $this->loadLocationMaps();
        $this->loadAssembliesList();
    }

    protected function loadAssembliesList(): void
    {
        $rawAssemblies = $this->getMasterDataArray('assemblies.js', 'assemblies');
        usort($rawAssemblies, function ($a, $b) {
            return strcmp($a['text'] ?? '', $b['text'] ?? '');
        });
        $this->assembliesList = $rawAssemblies;
    }

    public function updatedSelectedAssemblyId($val): void
    {
        $this->resetPage();

        if (empty($val)) {
            $this->district_id = null;
            $this->assembly_constituency_no = null;
            $this->showReport = false;
            $this->totalRecords = 0;
            return;
        }

        $selectedAssembly = collect($this->assembliesList)->firstWhere('id', (int) $val);
        if (!$selectedAssembly) {
            $selectedAssembly = collect($this->assembliesList)->firstWhere('id', (string) $val);
        }

        if ($selectedAssembly) {
            $this->district_id = (int) $selectedAssembly['district_code'];
            $this->assembly_constituency_no = (string) $selectedAssembly['id'];
            $this->fetchReportData();
        }
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingPerPage(): void
    {
        $this->resetPage();
    }

    public function fetchReportData(): void
    {
        if (empty($this->district_id) || empty($this->assembly_constituency_no)) {
            return;
        }

        try {
            $connection = ZoneDB::getReadConnection($this->district_id);

            $query = DB::connection($connection)
                ->table('dbt_apy.family_members as a')
                ->join('dbt_apy.families as b', function ($join) {
                    $join->on('a.lgd_district_code', '=', 'b.lgd_district_code')
                        ->on('a.family_id', '=', 'b.id');
                })
                ->where('a.lgd_district_code', $this->district_id)
                ->where('b.lgd_district_code', $this->district_id)
                ->where('a.assembly_constituency_no', (string) $this->assembly_constituency_no)
                ->where('a.applying_for_annapurna_bhandar', true)
                ->where('a.is_deleted', false);

            $this->totalRecords = $query->count();
            $this->showReport = true;
            $this->reportGeneratedAt = now()->format('l jS F Y h:i:s A');
        } catch (\Exception $e) {
            Log::error('Error counting assembly wise enquiry report: ' . $e->getMessage());
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Failed to query database. ' . $e->getMessage()]);
            $this->showReport = false;
        }
    }

    private function getMasterDataArray($filename, $varName)
    {
        $filePath = public_path('js/master-data/' . $filename);
        if (!file_exists($filePath)) {
            $filePath = base_path('public/js/master-data/' . $filename);
            if (!file_exists($filePath)) {
                return [];
            }
        }
        $content = file_get_contents($filePath);
        $startPos = strpos($content, '[');
        $endPos = strrpos($content, ']');
        if ($startPos === false || $endPos === false) {
            return [];
        }
        $jsArrayStr = substr($content, $startPos, $endPos - $startPos + 1);
        $jsonStr = preg_replace('/([{,]\s*)([a-zA-Z_][a-zA-Z0-9_]*)\s*:/', '$1"$2":', $jsArrayStr);
        $jsonStr = preg_replace('/,\s*([}\]])/', '$1', $jsonStr);
        $jsonStr = preg_replace('!/\*.*?\*/!s', '', $jsonStr);
        $jsonStr = preg_replace('!//.*?[\r\n]!', '', $jsonStr);

        $decoded = json_decode($jsonStr, true);
        return is_array($decoded) ? $decoded : [];
    }

    protected function loadLocationMaps()
    {
        try {
            $rawDistricts = $this->getMasterDataArray('districts.js', 'districts');
            foreach ($rawDistricts as $d) {
                $this->districtsMap[$d['id']] = strtoupper($d['text']);
            }
            $rawBlocks = $this->getMasterDataArray('blocks.js', 'blocks');
            foreach ($rawBlocks as $b) {
                $this->blocksMap[$b['id']] = strtoupper($b['text']);
            }
            $rawUlbs = $this->getMasterDataArray('ulbs.js', 'ulbs');
            foreach ($rawUlbs as $u) {
                $this->blocksMap[$u['id']] = strtoupper($u['text']);
            }
            $rawGps = $this->getMasterDataArray('gps.js', 'gps');
            foreach ($rawGps as $g) {
                $this->gpsMap[$g['id']] = strtoupper($g['text']);
            }
            $rawWards = $this->getMasterDataArray('ulb_wards.js', 'ulb_wards');
            foreach ($rawWards as $w) {
                $this->gpsMap[$w['id']] = strtoupper($w['text']);
            }
            $rawAssemblies = $this->getMasterDataArray('assemblies.js', 'assemblies');
            foreach ($rawAssemblies as $a) {
                $this->assembliesMap[$a['id']] = strtoupper($a['text']);
            }
        } catch (\Exception $e) {
            Log::error('Error loading locations map: ' . $e->getMessage());
        }
    }

    public function exportExcel()
    {
        if (empty($this->selectedAssemblyId)) {
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Please select an Assembly first.']);
            return;
        }

        if (empty($this->district_id) || empty($this->assembly_constituency_no)) {
            $selectedAssembly = collect($this->assembliesList)->firstWhere('id', (int) $this->selectedAssemblyId);
            if (!$selectedAssembly) {
                $selectedAssembly = collect($this->assembliesList)->firstWhere('id', (string) $this->selectedAssemblyId);
            }
            if ($selectedAssembly) {
                $this->district_id = (int) $selectedAssembly['district_code'];
                $this->assembly_constituency_no = (string) $selectedAssembly['id'];
            }
        }

        if (empty($this->district_id) || empty($this->assembly_constituency_no)) {
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Unable to determine district or assembly code.']);
            return;
        }

        try {
            ini_set('memory_limit', '2048M');
            set_time_limit(600);

            $connection = ZoneDB::getReadConnection($this->district_id);

            $query = DB::connection($connection)
                ->table('dbt_apy.family_members as a')
                ->join('dbt_apy.families as b', function ($join) {
                    $join->on('a.lgd_district_code', '=', 'b.lgd_district_code')
                        ->on('a.family_id', '=', 'b.id');
                })
                ->where('a.lgd_district_code', $this->district_id)
                ->where('b.lgd_district_code', $this->district_id)
                ->where('a.assembly_constituency_no', (string) $this->assembly_constituency_no)
                ->where('a.applying_for_annapurna_bhandar', true)
                ->where('a.is_deleted', false);

            if (!empty($this->exportLimit) && (int) $this->exportLimit > 0) {
                $query->limit((int) $this->exportLimit);
            }

            $exportData = collect();
            $index = 0;

            foreach (
                $query->select([
                    'a.member_name',
                    'a.mobile_no',
                    'a.lgd_district_code',
                    'a.lgd_block_mc_code',
                    'a.lgd_gp_ward_code',
                    'b.address',
                    'b.app_serial',
                    'a.assembly_constituency_no',
                    'a.july_payment',
                    'a.lb_data_paid_apy',
                    'a.under_enquiry',
                    'a.jks_id',
                    'a.detail_status',
                    'a.next_level_role_id',
                    'a.family_id',
                    'a.application_status'
                ])->orderBy('a.member_name', 'asc')->cursor() as $row
            ) {
                $index++;
                $asmNo = $row->assembly_constituency_no;
                $assemblyName = $this->assembliesMap[$asmNo] ?? $this->assembliesMap[(int)$asmNo] ?? $asmNo ?? 'N/A';
                $blockName = $this->blocksMap[$row->lgd_block_mc_code] ?? $row->lgd_block_mc_code ?? 'N/A';
                $gpName = $this->gpsMap[$row->lgd_gp_ward_code] ?? $row->lgd_gp_ward_code ?? 'N/A';
                $appSerialDisplay = !empty($row->app_serial) ? ($row->lgd_district_code . '.' . $row->app_serial) : 'N/A';

                $exportData->push([
                    'sl_no'                    => (string) $index,
                    'app_serial'               => (string) $appSerialDisplay,
                    'member_name'              => (string) ($row->member_name ?? 'N/A'),
                    'mobile_no'                => (string) ($row->mobile_no ?? 'N/A'),
                    'district'                 => (string) ($this->districtsMap[$row->lgd_district_code] ?? $row->lgd_district_code),
                    'block_mc'                 => (string) $blockName,
                    'gp_ward'                  => (string) $gpName,
                    'address'                  => (string) ($row->address ?? 'N/A'),
                    'assembly_constituency_no' => (string) $assemblyName,
                    'july_payment'             => $row->july_payment ? 'Yes' : 'No',
                    'lb_data_paid_apy'         => $row->lb_data_paid_apy ? 'Yes' : 'No',
                    'under_enquiry'            => $row->under_enquiry ? 'Yes' : 'No',
                    'jks_id'                   => (string) ($row->jks_id ?? 'N/A'),
                    'detail_status'            => (string) ($row->detail_status ?? 'N/A'),
                    'next_level_role_id'       => (string) ($row->next_level_role_id ?? 'N/A'),
                    'family_id'                => (string) ($row->family_id ?? 'N/A'),
                    'application_status'       => (string) ($row->application_status ?? 'N/A'),
                ]);
            }

            if ($exportData->isEmpty()) {
                $this->dispatch('toastr', ['type' => 'info', 'message' => 'No records found to download.']);
                return;
            }

            $asmId = $this->assembly_constituency_no;
            $selectedAsmName = $this->assembliesMap[$asmId] ?? $this->assembliesMap[(int)$asmId] ?? $asmId;
            $headings = [
                ['Assembly Wise Annapurna Bhandar Report'],
                ['District: ' . ($this->districtsMap[$this->district_id] ?? $this->district_id) . ' | Assembly: ' . $selectedAsmName],
                [],
                [
                    'Sl. No.',
                    'Application No',
                    'Member Name',
                    'Mobile No',
                    'District',
                    'Block/MC',
                    'GP/Ward',
                    'Address',
                    'Assembly Constituency',
                    'July Payment',
                    'LB Data Paid APY',
                    'Under Enquiry',
                    'JKS ID',
                    'Detail Status',
                    'Next Level Role ID',
                    'Family ID',
                    'Application Status'
                ]
            ];

            $fileName = 'Assembly_' . $this->assembly_constituency_no . '_Annapurna_Members_' . date('Ymd_His') . '.xlsx';
            return Excel::download(new DynamicTableExport($exportData, $headings), $fileName);
        } catch (\Exception $e) {
            Log::error('Assembly wise export error: ' . $e->getMessage() . "\n" . $e->getTraceAsString());
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Failed to export Excel. ' . $e->getMessage()]);
        }
    }

    public function exportCsv()
    {
        if (empty($this->selectedAssemblyId)) {
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Please select an Assembly first.']);
            return;
        }

        if (empty($this->district_id) || empty($this->assembly_constituency_no)) {
            $selectedAssembly = collect($this->assembliesList)->firstWhere('id', (int) $this->selectedAssemblyId);
            if (!$selectedAssembly) {
                $selectedAssembly = collect($this->assembliesList)->firstWhere('id', (string) $this->selectedAssemblyId);
            }
            if ($selectedAssembly) {
                $this->district_id = (int) $selectedAssembly['district_code'];
                $this->assembly_constituency_no = (string) $selectedAssembly['id'];
            }
        }

        try {
            ini_set('memory_limit', '512M');
            set_time_limit(300);

            $connection = ZoneDB::getReadConnection($this->district_id);

            $query = DB::connection($connection)
                ->table('dbt_apy.family_members as a')
                ->join('dbt_apy.families as b', function ($join) {
                    $join->on('a.lgd_district_code', '=', 'b.lgd_district_code')
                        ->on('a.family_id', '=', 'b.id');
                })
                ->where('a.lgd_district_code', $this->district_id)
                ->where('b.lgd_district_code', $this->district_id)
                ->where('a.assembly_constituency_no', (string) $this->assembly_constituency_no)
                ->where('a.applying_for_annapurna_bhandar', true)
                ->where('a.is_deleted', false);

            if (!empty($this->exportLimit) && (int) $this->exportLimit > 0) {
                $query->limit((int) $this->exportLimit);
            }

            $fileName = 'Assembly_' . $this->assembly_constituency_no . '_Annapurna_Members_' . date('Ymd_His') . '.csv';

            return response()->streamDownload(function () use ($query) {
                $file = fopen('php://output', 'w');
                fputs($file, "\xEF\xBB\xBF");

                fputcsv($file, [
                    'Sl. No.',
                    'Application No',
                    'Member Name',
                    'Mobile No',
                    'District',
                    'Block/MC',
                    'GP/Ward',
                    'Address',
                    'Assembly Constituency',
                    'July Payment',
                    'LB Data Paid APY',
                    'Under Enquiry',
                    'JKS Status',
                    'Next Level Role ID',
                    'Application Status'
                ]);

                $index = 0;
                foreach (
                    $query->select([
                        'a.member_name',
                        'a.mobile_no',
                        'a.lgd_district_code',
                        'a.lgd_block_mc_code',
                        'a.lgd_gp_ward_code',
                        'b.address',
                        'b.app_serial',
                        'a.assembly_constituency_no',
                        'a.july_payment',
                        'a.lb_data_paid_apy',
                        'a.under_enquiry',
                        'a.jks_id',
                        'a.detail_status',
                        'a.next_level_role_id',
                        'a.family_id',
                        'a.application_status'
                    ])->orderBy('a.member_name', 'asc')->cursor() as $row
                ) {
                    $index++;
                    $asmNo = $row->assembly_constituency_no;
                    $assemblyName = $this->assembliesMap[$asmNo] ?? $this->assembliesMap[(int)$asmNo] ?? $asmNo ?? 'N/A';
                    $blockName = $this->blocksMap[$row->lgd_block_mc_code] ?? $row->lgd_block_mc_code ?? 'N/A';
                    $gpName = $this->gpsMap[$row->lgd_gp_ward_code] ?? $row->lgd_gp_ward_code ?? 'N/A';
                    $appSerialDisplay = !empty($row->app_serial) ? ($row->lgd_district_code  . $row->app_serial) : 'N/A';

                    $rawJksId = trim((string) ($row->jks_id ?? ''));
                    if (empty($rawJksId) || strtolower($rawJksId) === 'null') {
                        $jksStatus = 'No';
                    } elseif ($rawJksId === '0000000000000') {
                        $jksStatus = 'PAE Marking';
                    } else {
                        $jksStatus = 'Yes';
                    }

                    fputcsv($file, [
                        $index,
                        $appSerialDisplay,
                        $row->member_name ?? 'N/A',
                        $row->mobile_no ?? 'N/A',
                        $this->districtsMap[$row->lgd_district_code] ?? $row->lgd_district_code,
                        $blockName,
                        $gpName,
                        $row->address ?? 'N/A',
                        $assemblyName,
                        $row->july_payment ? 'Yes' : 'No',
                        $row->lb_data_paid_apy ? 'Yes' : 'No',
                        $row->under_enquiry ? 'Yes' : 'No',
                        $jksStatus,
                        $row->next_level_role_id ?? 'N/A',
                        $row->application_status ?? 'N/A',
                    ]);
                }
                fclose($file);
            }, $fileName, [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
            ]);
        } catch (\Exception $e) {
            Log::error('CSV export error: ' . $e->getMessage());
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Failed to export CSV. ' . $e->getMessage()]);
        }
    }

    public function exportPdf()
    {
        if (empty($this->selectedAssemblyId)) {
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Please select an Assembly first.']);
            return;
        }

        if (empty($this->district_id) || empty($this->assembly_constituency_no)) {
            $selectedAssembly = collect($this->assembliesList)->firstWhere('id', (int) $this->selectedAssemblyId);
            if (!$selectedAssembly) {
                $selectedAssembly = collect($this->assembliesList)->firstWhere('id', (string) $this->selectedAssemblyId);
            }
            if ($selectedAssembly) {
                $this->district_id = (int) $selectedAssembly['district_code'];
                $this->assembly_constituency_no = (string) $selectedAssembly['id'];
            }
        }

        try {
            ini_set('memory_limit', '1024M');
            set_time_limit(300);

            $connection = ZoneDB::getReadConnection($this->district_id);

            $query = DB::connection($connection)
                ->table('dbt_apy.family_members as a')
                ->join('dbt_apy.families as b', function ($join) {
                    $join->on('a.lgd_district_code', '=', 'b.lgd_district_code')
                        ->on('a.family_id', '=', 'b.id');
                })
                ->where('a.lgd_district_code', $this->district_id)
                ->where('b.lgd_district_code', $this->district_id)
                ->where('a.assembly_constituency_no', (string) $this->assembly_constituency_no)
                ->where('a.applying_for_annapurna_bhandar', true)
                ->where('a.is_deleted', false);

            $pdfLimit = (!empty($this->exportLimit) && (int) $this->exportLimit > 0) ? min((int) $this->exportLimit, 3000) : 3000;
            $query->limit($pdfLimit);

            $records = $query->select([
                'a.member_name',
                'a.mobile_no',
                'a.lgd_district_code',
                'a.lgd_block_mc_code',
                'a.lgd_gp_ward_code',
                'b.address',
                'b.app_serial',
                'a.assembly_constituency_no',
                'a.july_payment',
                'a.lb_data_paid_apy',
                'a.under_enquiry',
                'a.jks_id',
                'a.detail_status',
                'a.next_level_role_id',
                'a.family_id',
                'a.application_status'
            ])->orderBy('a.member_name', 'asc')->limit(3000)->get();

            if ($records->isEmpty()) {
                $this->dispatch('toastr', ['type' => 'info', 'message' => 'No records found to download PDF.']);
                return;
            }

            $asmId = $this->assembly_constituency_no;
            $selectedAsmName = $this->assembliesMap[$asmId] ?? $this->assembliesMap[(int)$asmId] ?? $asmId;
            $districtName = $this->districtsMap[$this->district_id] ?? $this->district_id;

            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.assembly-wise-enquiry-report-pdf', [
                'records'           => $records,
                'blocksMap'         => $this->blocksMap,
                'gpsMap'            => $this->gpsMap,
                'assemblyName'      => $selectedAsmName,
                'districtName'      => $districtName,
                'districtId'        => $this->district_id,
                'assemblyNo'        => $this->assembly_constituency_no,
                'reportGeneratedAt' => $this->reportGeneratedAt ?: now()->format('d-m-Y h:i A'),
                'totalRecords'      => $records->count()
            ])->setPaper('a4', 'landscape');

            $fileName = 'Assembly_' . $this->assembly_constituency_no . '_Report_' . date('Ymd_His') . '.pdf';

            return response()->streamDownload(function () use ($pdf) {
                echo $pdf->output();
            }, $fileName, [
                'Content-Type' => 'application/pdf',
            ]);
        } catch (\Exception $e) {
            Log::error('PDF export error: ' . $e->getMessage());
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Failed to download PDF: ' . $e->getMessage()]);
        }
    }

    public function render()
    {
        $records = collect();

        if ($this->showReport && !empty($this->district_id) && !empty($this->assembly_constituency_no)) {
            try {
                $connection = ZoneDB::getReadConnection($this->district_id);

                $query = DB::connection($connection)
                    ->table('dbt_apy.family_members as a')
                    ->join('dbt_apy.families as b', function ($join) {
                        $join->on('a.lgd_district_code', '=', 'b.lgd_district_code')
                            ->on('a.family_id', '=', 'b.id');
                    })
                    ->where('a.lgd_district_code', $this->district_id)
                    ->where('b.lgd_district_code', $this->district_id)
                    ->where('a.assembly_constituency_no', (string) $this->assembly_constituency_no)
                    ->where('a.applying_for_annapurna_bhandar', true)
                    ->where('a.is_deleted', false);

                if (!empty($this->search)) {
                    $searchTerm = '%' . trim($this->search) . '%';
                    $query->where(function ($q) use ($searchTerm) {
                        $q->where('a.member_name', 'ilike', $searchTerm)
                            ->orWhere('a.mobile_no', 'ilike', $searchTerm)
                            ->orWhere('a.family_id', 'ilike', $searchTerm)
                            ->orWhere('a.jks_id', 'ilike', $searchTerm);
                    });
                }

                $query->select([
                    'a.member_name',
                    'a.mobile_no',
                    'a.lgd_district_code',
                    'a.lgd_block_mc_code',
                    'a.lgd_gp_ward_code',
                    'b.address',
                    'b.app_serial',
                    'a.assembly_constituency_no',
                    'a.july_payment',
                    'a.lb_data_paid_apy',
                    'a.under_enquiry',
                    'a.jks_id',
                    'a.detail_status',
                    'a.next_level_role_id',
                    'a.family_id',
                    'a.application_status'
                ])->orderBy('a.member_name', 'asc');

                $records = $query->paginate($this->perPage);
            } catch (\Exception $e) {
                Log::error('Assembly wise render error: ' . $e->getMessage());
            }
        }

        return view('livewire.mis-report.assembly-wise-enquiry-report', [
            'records' => $records,
            'selectedAssemblyName' => $this->assembliesMap[$this->assembly_constituency_no] ?? $this->assembliesMap[(int)$this->assembly_constituency_no] ?? $this->assembly_constituency_no
        ]);
    }
}

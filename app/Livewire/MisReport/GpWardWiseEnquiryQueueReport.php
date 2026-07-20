<?php

namespace App\Livewire\MisReport;

use App\Facades\ZoneDB;
use Livewire\Component;
use Livewire\Attributes\On;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\DynamicTableExport;

class GpWardWiseEnquiryQueueReport extends Component
{
    public $district_id;
    public $block_mc_code;
    public $filterGpWard = null;

    public $districtsMap = [];
    public $blocksMap = [];
    public $gpsMap = [];
    public $ulbsMap = [];
    public $assembliesMap = [];

    public $showReport = false;
    public $reportGeneratedAt = null;
    public $totalRecords = 0;

    public function mount()
    {
        $this->loadLocationMaps();
        $this->applySessionLgd();
    }

    private function applySessionLgd(): void
    {
        $select_lgd = session('lgd_session');
        if (!empty($select_lgd['district_id'])) {
            $this->district_id = (int) Crypt::decryptString($select_lgd['district_id']);
        }
        if (!empty($select_lgd['block_id'])) {
            $this->block_mc_code = (int) Crypt::decryptString($select_lgd['block_id']);
        } elseif (!empty($select_lgd['subdivision_id'])) {
            $this->block_mc_code = (int) Crypt::decryptString($select_lgd['subdivision_id']);
        }
    }

    #[On('filtersApplied')]
    public function handleFiltersApplied(array $filters): void
    {
        $this->applySessionLgd();
        $districtId = !empty($filters['district_id']) ? $filters['district_id'] : $this->district_id;
        $blockMcCode = !empty($filters['blockurban']) ? $filters['blockurban'] : $this->block_mc_code;
        $gpWard = !empty($filters['gp_ward']) ? $filters['gp_ward'] : null;

        $isReset = !empty($filters['is_reset']);
        if ($isReset) {
            $this->showReport = false;
            $this->totalRecords = 0;
            $this->filterGpWard = null;
            $this->dispatch('hideLoader');
            return;
        }

        if (empty($districtId)) {
            $this->dispatch('toastr', ['type' => 'warning', 'message' => 'Please select District.']);
            $this->dispatch('hideLoader');
            return;
        }
        if (empty($blockMcCode)) {
            $this->dispatch('toastr', ['type' => 'warning', 'message' => 'Please select Block/Municipality.']);
            $this->dispatch('hideLoader');
            return;
        }
        if (empty($gpWard)) {
            $this->dispatch('toastr', ['type' => 'warning', 'message' => 'Please select Gram Panchayat/Ward.']);
            $this->dispatch('hideLoader');
            return;
        }

        $this->filterGpWard = (int) $gpWard;
        $this->district_id = (int) $districtId;
        $this->block_mc_code = (int) $blockMcCode;

        try {
            $connection = ZoneDB::getReadConnection($this->district_id);
            $this->totalRecords = DB::connection($connection)
                ->table('dbt_apy.enquiry_queue')
                ->where('lgd_district_code', $this->district_id)
                ->where('lgd_block_mc_code', $this->block_mc_code)
                ->where('lgd_gp_ward_code', $this->filterGpWard)
                ->where('enquiry_done', 'N')
                ->where('next_level_role_id', 10)
                ->where('july_payment', true)
                ->count();

            $this->showReport = true;
            $this->reportGeneratedAt = now()->format('l jS F Y h:i:s A');
        } catch (\Exception $e) {
            Log::error('Error counting enquiry queue: ' . $e->getMessage());
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Failed to query database. ' . $e->getMessage()]);
            $this->showReport = false;
        }

        $this->dispatch('hideLoader');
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
                $this->ulbsMap[$u['id']] = strtoupper($u['text']);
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
        if (empty($this->district_id) || empty($this->block_mc_code) || empty($this->filterGpWard)) {
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'LGD scope is not fully defined.']);
            return;
        }

        try {
            $connection = ZoneDB::getReadConnection($this->district_id);
            $results = DB::connection($connection)
                ->table('dbt_apy.enquiry_queue')
                ->select([
                    'app_serial',
                    'lgd_district_code',
                    'area_type',
                    'hof_name',
                    'hof_mobile',
                    'address',
                    'hof_assembly_constituency_no',
                    'hof_part_no',
                    DB::raw("(
                        SELECT string_agg('• ' || m.member_name || ' (Mob: ' || COALESCE(NULLIF(m.mobile_no, ''), '—') || ', EPIC: ' || COALESCE(NULLIF(NULLIF(m.epic_no, 'NNNNN'), ''), '—') || ')', chr(10))
                        FROM jsonb_to_recordset(
                            CASE 
                                WHEN members IS NULL THEN '[]'::jsonb 
                                WHEN members::text = '' THEN '[]'::jsonb 
                                ELSE members::jsonb 
                            END
                        ) AS m(member_name text, mobile_no text, epic_no text, applying_for_annapurna_bhandar boolean)
                        WHERE m.applying_for_annapurna_bhandar = true
                    ) AS annapurna_bhandar_members")
                ])
                ->where('lgd_district_code', $this->district_id)
                ->where('lgd_block_mc_code', $this->block_mc_code)
                ->where('lgd_gp_ward_code', $this->filterGpWard)
                ->where('enquiry_done', 'N')
                ->where('next_level_role_id', 10)
                ->where('july_payment', true)
                ->orderBy('hof_name', 'asc')
                ->get();

            if ($results->isEmpty()) {
                $this->dispatch('toastr', ['type' => 'info', 'message' => 'No records found in enquiry queue to Download.']);
                return;
            }

            $exportData = collect();
            foreach ($results as $index => $row) {
                $assemblyName = $this->assembliesMap[$row->hof_assembly_constituency_no] ?? $row->hof_assembly_constituency_no ?? 'N/A';

                $exportData->push([
                    'sl_no'                        => $index + 1,
                    'app_serial'                   => ' ' . $row->lgd_district_code . $row->app_serial,
                    'area_type'                    => $row->area_type,
                    'hof_name'                     => $row->hof_name,
                    'hof_mobile'                   => $row->hof_mobile,
                    'annapurna_members'            => $row->annapurna_bhandar_members ?? 'N/A',
                    'address'                      => $row->address,
                    'hof_assembly_constituency_no' => $assemblyName,
                    'hof_part_no'                  => $row->hof_part_no
                ]);
            }

            $gpWardName = $this->gpsMap[$this->filterGpWard] ?? $this->filterGpWard;
            $headings = [
                ['Enquiry Queue Report For Annapurna Yojana'],
                ['District: ' . ($this->districtsMap[$this->district_id] ?? $this->district_id)],
                [
                    'Block/Municipality: ' . ($this->blocksMap[$this->block_mc_code] ?? $this->block_mc_code) . ' | GP/Ward: ' . $gpWardName
                ],
                [],
                [
                    'Sl. No.',
                    'Application ID',
                    'Area Type',
                    'HOF Name',
                    'HOF Mobile No',
                    'Annapurna Applied Members',
                    'Address',
                    'HOF Assembly Constituency Name',
                    'HOF Part No'
                ]
            ];

            $gpNameClean = str_replace([' ', '/', '\\', ':', '*', '?', '"', '<', '>', '|'], '_', strtolower($gpWardName));
            $fileName = 'Enquiry_Queue_List_' . $gpNameClean . '_' . date('Ymd_His') . '.xlsx';
            return Excel::download(new DynamicTableExport($exportData, $headings, ['F']), $fileName);
        } catch (\Exception $e) {
            Log::error('Enquiry Queue wise export error: ' . $e->getMessage());
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Failed to export Excel. ' . $e->getMessage()]);
        }
    }

    public function render()
    {
        return view('livewire.mis-report.gp-ward-wise-enquiry-queue-report', [
            'locationLabel' => $this->district_id ? ($this->districtsMap[$this->district_id] ?? 'Location') : 'Location'
        ]);
    }
}

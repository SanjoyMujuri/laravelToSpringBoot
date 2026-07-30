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
            $countSql = "
                SELECT COUNT(*) as total FROM (
                    SELECT f.id
                    FROM dbt_apy.families f
                    JOIN LATERAL (
                        SELECT
                            MAX(member_name) FILTER (WHERE is_hof) AS hof_name,
                            MAX(NULLIF(TRIM(mobile_no), '')) FILTER (WHERE is_hof) AS hof_mobile,
                            MAX(NULLIF(TRIM(assembly_constituency_no), '')) FILTER (WHERE is_hof) AS hof_assembly_constituency_no,
                            MAX(NULLIF(TRIM(part_no), '')) FILTER (WHERE is_hof) AS hof_part_no,
                            BOOL_OR(COALESCE(july_payment, FALSE)) AS july_payment,
                            BOOL_OR(COALESCE(lb_data_paid_apy, FALSE)) AS lb_data_paid_apy,
                            jsonb_agg(
                                jsonb_build_object(
                                    'member_id', fm.id,
                                    'member_name', fm.member_name,
                                    'aadhaar_no', fm.aadhaar_no,
                                    'applying_for_annapurna_bhandar', fm.applying_for_annapurna_bhandar,
                                    'mobile_no', fm.mobile_no,
                                    'is_hof', fm.is_hof,
                                    'epic_no', fm.epic_no
                                )
                                ORDER BY fm.is_hof DESC, fm.id
                            ) AS members
                        FROM dbt_apy.family_members fm
                        WHERE fm.family_id = f.id
                          AND fm.lgd_district_code = f.lgd_district_code
                          AND fm.next_level_role_id = 10
                          AND fm.is_deleted = false
                        GROUP BY fm.family_id
                    ) m ON TRUE
                    WHERE f.lgd_district_code = ? AND f.lgd_block_mc_code = ? AND f.lgd_gp_ward_code = ?
                ) sub
            ";
            $countRes = DB::connection($connection)->selectOne($countSql, [
                $this->district_id,
                $this->block_mc_code,
                $this->filterGpWard
            ]);
            $this->totalRecords = (int) ($countRes->total ?? 0);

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
            $querySql = "
                SELECT
                    f.id,
                    f.app_serial,
                    f.lgd_district_code,
                    f.lgd_block_mc_code,
                    f.lgd_gp_ward_code,
                    f.area_type,
                    f.ulb,
                    f.next_level_role_id,
                    f.tmp_application_id,
                    m.hof_name,
                    m.hof_mobile,
                    m.hof_assembly_constituency_no,
                    m.hof_part_no,
                    f.total_family_members,
                    f.address,
                    f.create_mode,
                    f.created_at,
                    f.created_by,
                    f.updated_at,
                    f.created_by_dist_code,
                    f.created_by_local_body_code,
                    m.lb_data_paid_apy,
                    m.july_payment,
                    f.under_enquiry,
                    f.jks_id,
                    f.jks_date,
                    m.members
                FROM dbt_apy.families f
                JOIN LATERAL (
                    SELECT
                        MAX(member_name) FILTER (WHERE is_hof) AS hof_name,
                        MAX(NULLIF(TRIM(mobile_no), '')) FILTER (WHERE is_hof) AS hof_mobile,
                        MAX(NULLIF(TRIM(assembly_constituency_no), '')) FILTER (WHERE is_hof) AS hof_assembly_constituency_no,
                        MAX(NULLIF(TRIM(part_no), '')) FILTER (WHERE is_hof) AS hof_part_no,
                        BOOL_OR(COALESCE(july_payment, FALSE)) AS july_payment,
                        BOOL_OR(COALESCE(lb_data_paid_apy, FALSE)) AS lb_data_paid_apy,
                        jsonb_agg(
                            jsonb_build_object(
                                'member_id', fm.id,
                                'member_name', fm.member_name,
                                'aadhaar_no', fm.aadhaar_no,
                                'applying_for_annapurna_bhandar', fm.applying_for_annapurna_bhandar,
                                'mobile_no', fm.mobile_no,
                                'is_hof', fm.is_hof,
                                'epic_no', fm.epic_no
                            )
                            ORDER BY fm.is_hof DESC, fm.id
                        ) AS members
                    FROM dbt_apy.family_members fm
                    WHERE fm.family_id = f.id
                      AND fm.lgd_district_code = f.lgd_district_code
                      AND fm.next_level_role_id = 10
                      AND fm.is_deleted = false
                    GROUP BY fm.family_id
                ) m ON TRUE
                WHERE f.lgd_district_code = ? AND f.lgd_block_mc_code = ? AND f.lgd_gp_ward_code = ?
                ORDER BY m.hof_name ASC
            ";

            $results = DB::connection($connection)->select($querySql, [
                $this->district_id,
                $this->block_mc_code,
                $this->filterGpWard
            ]);

            if (empty($results)) {
                $this->dispatch('toastr', ['type' => 'info', 'message' => 'No records found in enquiry queue to Download.']);
                return;
            }

            $exportData = collect();
            foreach ($results as $index => $row) {
                $assemblyName = $this->assembliesMap[$row->hof_assembly_constituency_no] ?? $row->hof_assembly_constituency_no ?? 'N/A';

                $annapurnaMembersList = [];
                $members = [];
                if (!empty($row->members)) {
                    $members = is_string($row->members) ? json_decode($row->members, true) : (array) $row->members;
                }
                if (is_array($members)) {
                    foreach ($members as $m) {
                        $m = (array) $m;
                        if (!empty($m['applying_for_annapurna_bhandar'])) {
                            $mob = !empty($m['mobile_no']) ? trim($m['mobile_no']) : '—';
                            $epicVal = !empty($m['epic_no']) ? trim($m['epic_no']) : '';
                            $epic = ($epicVal !== '' && $epicVal !== 'NNNNN') ? $epicVal : '—';
                            $annapurnaMembersList[] = '• ' . ($m['member_name'] ?? '') . ' (Mob: ' . $mob . ', EPIC: ' . $epic . ')';
                        }
                    }
                }
                $annapurnaMembersStr = !empty($annapurnaMembersList) ? implode("\n", $annapurnaMembersList) : 'N/A';

                $exportData->push([
                    'sl_no'                        => $index + 1,
                    'app_serial'                   => ' ' . $row->lgd_district_code . $row->app_serial,
                    'area_type'                    => $row->area_type,
                    'hof_name'                     => $row->hof_name,
                    'hof_mobile'                   => $row->hof_mobile,
                    'annapurna_members'            => $annapurnaMembersStr,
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

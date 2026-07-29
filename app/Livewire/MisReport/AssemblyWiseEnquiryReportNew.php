<?php

namespace App\Livewire\MisReport;

use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\On;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Crypt;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\DynamicTableExport;
use App\Exports\AssemblyWiseEnquiryExport;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Helpers\PdfReceiptHelper;

class AssemblyWiseEnquiryReportNew extends Component
{
    use WithPagination;

    public $selectedAssemblyId = '';
    public $district_id = null;
    public $assembly_constituency_no = null;

    // ── LGD Filter values received from FilterLgdMaster ──
    public $rural_urban    = null;
    public $subdivision_id = null;
    public $blockurban     = null;
    public $gp_ward        = null;

    // ── Session-locked LGD district & Selected Filter District ──
    public $sessionDistrictId = null;
    public $filterDistrictId = null;

    // ── Only small, serialisable data as public properties ──
    public $assembliesList = [];

    // ── Large maps as PROTECTED so Livewire never serialises them ──
    protected $districtsMap  = [];
    protected $blocksMap     = [];
    protected $gpsMap        = [];
    protected $assembliesMap = [];

    public $showReport = false;
    public $reportGeneratedAt = null;
    public $totalRecords = 0;
    public $perPage = 10;
    public $exportLimit = 5000;
    public $search = '';

    public function mount()
    {
        // Apply session LGD lock (district) before loading assembly list.
        $this->applySessionLgd();
        $this->loadAssembliesList();

        if ($this->district_id || $this->blockurban) {
            $this->fetchReportData();
        }
    }

    /**
     * Read session lgd_session to lock district (same pattern as other MIS reports).
     */
    protected function applySessionLgd(): void
    {
        $lgd = session('lgd_session', []);
        if (!empty($lgd['district_id'])) {
            try {
                $this->sessionDistrictId = (int) Crypt::decryptString($lgd['district_id']);
                // Pre-set district_id so report query also respects session lock
                if (empty($this->district_id)) {
                    $this->district_id = $this->sessionDistrictId;
                }
            } catch (\Exception $e) {
                Log::warning('AssemblyWiseEnquiryReportNew: could not decrypt session district_id — ' . $e->getMessage());
            }
        }
    }

    #[On('filtersApplied')]
    public function handleFiltersApplied(array $filters): void
    {
        $this->resetPage();

        // 1. Determine LGD dropdown visibility based on login office type
        $select_lgd = session('lgd_session');
        $login_type = null;
        if (!empty($select_lgd['office_type_id'])) {
            try {
                $login_type = Crypt::decryptString($select_lgd['office_type_id']);
            } catch (\Exception $e) {
            }
        }

        $visibleDistrict = ($login_type === '151' || !in_array($login_type, ['152', '153', '154']));
        $visibleRuralUrban = ($login_type === '151' || $login_type === '152' || !in_array($login_type, ['152', '153', '154']));
        $visibleBlock = ($login_type === '151' || $login_type === '152' || $login_type === '154' || !in_array($login_type, ['152', '153', '154']));

        $ruralUrbanVal = !empty($filters['rural_urban']) ? (int)$filters['rural_urban'] : null;
        $visibleSubdivision = ($ruralUrbanVal == 1 && $visibleRuralUrban);

        // 2. Perform validation on the received filters
        $rules = [];
        $messages = [];

        if ($visibleDistrict) {
            $rules['district_id'] = 'required';
            $messages['district_id.required'] = 'The District field is required.';
        }
        if ($visibleRuralUrban) {
            $rules['rural_urban'] = 'required';
            $messages['rural_urban.required'] = 'The Rural / Urban field is required.';
        }
        if ($visibleSubdivision) {
            $rules['subdivision_id'] = 'required';
            $messages['subdivision_id.required'] = 'The Subdivision field is required.';
        }
        if ($visibleBlock) {
            $rules['blockurban'] = 'required';
            if ($ruralUrbanVal == 1) {
                $messages['blockurban.required'] = 'The Municipality field is required.';
            } elseif ($ruralUrbanVal == 2) {
                $messages['blockurban.required'] = 'The Block field is required.';
            } else {
                $messages['blockurban.required'] = 'The Block / Municipality field is required.';
            }
        }

        if (!empty($rules)) {
            $validator = \Illuminate\Support\Facades\Validator::make($filters, $rules, $messages);
            if ($validator->fails()) {
                $this->dispatch('toastr', ['type' => 'error', 'message' => $validator->errors()->first()]);
                $this->showReport = false;
                $this->totalRecords = 0;
                return;
            }
        }

        $this->district_id    = !empty($filters['district_id'])    ? (int)$filters['district_id']    : null;
        $this->rural_urban    = $filters['rural_urban'] !== null && $filters['rural_urban'] !== '' ? (int)$filters['rural_urban'] : null;
        $this->subdivision_id = !empty($filters['subdivision_id']) ? (int)$filters['subdivision_id'] : null;
        $this->blockurban     = !empty($filters['blockurban'])     ? (int)$filters['blockurban']     : null;
        $this->gp_ward        = !empty($filters['gp_ward'])        ? (int)$filters['gp_ward']        : null;

        $this->filterDistrictId = $this->district_id;
        $this->loadAssembliesList();

        if ($this->district_id || $this->blockurban || $this->gp_ward || $this->assembly_constituency_no) {
            $this->fetchReportData();
        } else {
            $this->showReport = false;
            $this->totalRecords = 0;
        }
    }

    #[On('filter-cleared')]
    public function handleFilterCleared(): void
    {
        $this->resetPage();
        $this->district_id = null;
        $this->rural_urban = null;
        $this->subdivision_id = null;
        $this->blockurban = null;
        $this->gp_ward = null;
        $this->assembly_constituency_no = null;
        $this->selectedAssemblyId = '';
        $this->showReport = false;
        $this->totalRecords = 0;
    }

    protected function loadAssembliesList(): void
    {
        $rawAssemblies = $this->getMasterDataArray('assemblies.js', 'assemblies');

        $targetDistrict = $this->filterDistrictId ?? $this->sessionDistrictId;

        // If district filter or session district is present, filter assemblies by that district code
        if (!empty($targetDistrict)) {
            $rawAssemblies = array_values(array_filter($rawAssemblies, function ($asm) use ($targetDistrict) {
                return (int)($asm['district_code'] ?? 0) === (int)$targetDistrict;
            }));
        }

        usort($rawAssemblies, function ($a, $b) {
            return strcmp($a['text'] ?? '', $b['text'] ?? '');
        });
        $this->assembliesList = $rawAssemblies;
    }

    /**
     * Lazy-load location maps only when actually needed (render, export, etc.).
     * These are NOT stored between requests since they are protected.
     */
    protected function ensureMapsLoaded(): void
    {
        if (!empty($this->districtsMap)) {
            return; // Already loaded in this request lifecycle
        }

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

        if (str_contains($val, '|')) {
            [$distCode, $asmNo] = explode('|', $val);
            $this->district_id = (int) $distCode;
            $this->assembly_constituency_no = (string) $asmNo;
        } else {
            $selectedAssembly = collect($this->assembliesList)->firstWhere('id', (int) $val);
            if (!$selectedAssembly) {
                $selectedAssembly = collect($this->assembliesList)->firstWhere('id', (string) $val);
            }
            if ($selectedAssembly) {
                $this->district_id = (int) $selectedAssembly['district_code'];
                $this->assembly_constituency_no = (string) $selectedAssembly['id'];
            }
        }

        if ($this->district_id && $this->assembly_constituency_no) {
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
        if (empty($this->assembly_constituency_no) && empty($this->district_id) && empty($this->blockurban) && empty($this->gp_ward)) {
            return;
        }

        try {
            $query = DB::connection('psql_conRead')
                ->table('cross_check.ac_wise_beneficiary_details_consolidate_new');

            if (!empty($this->assembly_constituency_no)) {
                $query->where('assembly_constituency_no', (string) $this->assembly_constituency_no);
            }
            if (!empty($this->gp_ward)) {
                $query->where('lgd_gp_ward_code', (int) $this->gp_ward);
            }
            if (!empty($this->blockurban)) {
                $query->where('lgd_block_mc_code', (int) $this->blockurban);
            }
            if (!empty($this->district_id)) {
                $query->where('lgd_district_code', (int) $this->district_id);
            }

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

    public function exportExcel()
    {
        if (empty($this->assembly_constituency_no) && !empty($this->selectedAssemblyId)) {
            $selectedAssembly = collect($this->assembliesList)->firstWhere('id', (int) $this->selectedAssemblyId);
            if (!$selectedAssembly) {
                $selectedAssembly = collect($this->assembliesList)->firstWhere('id', (string) $this->selectedAssemblyId);
            }
            if ($selectedAssembly) {
                $this->district_id = (int) $selectedAssembly['district_code'];
                $this->assembly_constituency_no = (string) $selectedAssembly['id'];
            }
        }

        if (empty($this->assembly_constituency_no) && empty($this->district_id) && empty($this->blockurban) && empty($this->gp_ward)) {
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Please select location filter parameters first.']);
            return;
        }

        try {
            ini_set('memory_limit', '4096M');
            set_time_limit(0);

            $this->ensureMapsLoaded();

            $selectedAsmName = 'ALL';
            if (!empty($this->assembly_constituency_no)) {
                $selectedAsmName = $this->assembliesMap[$this->assembly_constituency_no]
                    ?? $this->assembliesMap[(int) $this->assembly_constituency_no]
                    ?? $this->assembly_constituency_no;
            }

            $districtName = !empty($this->district_id) ? ($this->districtsMap[$this->district_id] ?? (string) $this->district_id) : 'ALL';
            $blockName    = !empty($this->blockurban) ? ($this->blocksMap[$this->blockurban] ?? (string) $this->blockurban) : 'ALL';
            $gpWardName   = !empty($this->gp_ward) ? ($this->gpsMap[$this->gp_ward] ?? (string) $this->gp_ward) : 'ALL';

            // Convert names to uppercase
            $selectedAsmName = strtoupper($selectedAsmName);
            $districtName    = strtoupper($districtName);
            $blockName       = strtoupper($blockName);
            $gpWardName      = strtoupper($gpWardName);

            // ── Summary totals ──
            $summaryTotalsQuery = DB::connection('psql_conRead')
                ->table('cross_check.ac_wise_beneficiary_details_consolidate_new')
                ->select([
                    DB::raw('COUNT(*) as total_records'),
                    DB::raw("COUNT(CASE WHEN july_payment = true OR july_payment::text = '1' OR july_payment::text = 'true' THEN 1 END) as total_july_payment"),
                    DB::raw("COUNT(CASE WHEN lb_data_paid_apy = true OR lb_data_paid_apy::text = '1' OR lb_data_paid_apy::text = 'true' THEN 1 END) as total_lb_paid_apy"),
                    DB::raw("COUNT(CASE WHEN under_enquiry = true OR under_enquiry::text = '1' OR under_enquiry::text = 'true' THEN 1 END) as total_under_enquiry"),
                    DB::raw("COUNT(CASE WHEN trim(coalesce(jks_id, '')) = '0000000000000' THEN 1 END) as total_pae_marking"),
                    DB::raw("COUNT(CASE WHEN jks_id IS NOT NULL AND trim(jks_id) <> '' AND trim(jks_id) <> '0000000000000' THEN 1 END) as total_jks"),
                    DB::raw("COUNT(CASE WHEN next_level_role_id < 0 THEN 1 END) as total_rejected"),
                ]);

            if (!empty($this->assembly_constituency_no)) {
                $summaryTotalsQuery->where('assembly_constituency_no', (string) $this->assembly_constituency_no);
            }
            if (!empty($this->district_id)) {
                $summaryTotalsQuery->where('lgd_district_code', (int) $this->district_id);
            }
            if (!empty($this->blockurban)) {
                $summaryTotalsQuery->where('lgd_block_mc_code', (int) $this->blockurban);
            }
            if (!empty($this->gp_ward)) {
                $summaryTotalsQuery->where('lgd_gp_ward_code', (int) $this->gp_ward);
            }

            $summaryTotals = $summaryTotalsQuery->first();

            if (!$summaryTotals || $summaryTotals->total_records == 0) {
                $this->dispatch('toastr', ['type' => 'error', 'message' => 'No records found for the selected filters.']);
                return;
            }

            // ── Full data with JOIN query ──
            $params = [];
            $whereClauses = [];

            if (!empty($this->assembly_constituency_no)) {
                $whereClauses[] = "fm.assembly_constituency_no = ?";
                $params[] = (string) $this->assembly_constituency_no;
            } else {
                $whereClauses[] = "fm.assembly_constituency_no <> '' AND fm.assembly_constituency_no IS NOT NULL";
            }

            if (!empty($this->district_id)) {
                $whereClauses[] = "fm.lgd_district_code = ?";
                $params[] = (int) $this->district_id;
            }

            if (!empty($this->blockurban)) {
                $whereClauses[] = "fm.lgd_block_mc_code = ?";
                $params[] = (int) $this->blockurban;
            }

            if (!empty($this->gp_ward)) {
                $whereClauses[] = "fm.lgd_gp_ward_code = ?";
                $params[] = (int) $this->gp_ward;
            }

            $whereSql = implode(' AND ', $whereClauses);

            $sql = <<<SQL
SELECT
    (fm.lgd_district_code::text || fm.app_serial::text)    AS app_serial,
    fm.member_name,
    fm.mobile_no,
    fm.epic_no,
    d.name                                                  AS district_name,
    b.name                                                  AS block_name,
    p.name                                                  AS panchayat_name,
    fm.address,
    ma.text                                                 AS assembly_text,
    fm.july_payment,
    fm.lb_data_paid_apy,
    fm.assembly_constituency_no,
    CASE
        WHEN fm.next_level_role_id < 0                                   THEN 'District Rejected'
        WHEN fm.jks_id IS NOT NULL AND fm.jks_id = '0000000000000'       THEN 'Offline Now Digitized'
        WHEN fm.jks_id IS NOT NULL AND fm.jks_id <> '0000000000000'      THEN 'JKS'
        WHEN fm.under_enquiry = TRUE                                     THEN 'Under Enquiry'
    END AS beneficiary_status,
    CASE
        WHEN fm.next_level_role_id < 0                                                THEN 'District Rejected'
        WHEN fm.next_level_role_id > 0  AND fm.next_level_role_id < 10               THEN 'Reverted for Correction'
        WHEN fm.next_level_role_id = 10                                               THEN 'Submitted'
        WHEN fm.next_level_role_id > 10 AND fm.next_level_role_id < 20               THEN 'Verification Pending'
        WHEN fm.next_level_role_id >= 20 AND fm.next_level_role_id < 30              THEN 'Verified - Approval Pending'
        WHEN fm.next_level_role_id = 30                                               THEN 'Approved'
    END AS applicatation_status
FROM cross_check.ac_wise_beneficiary_details_consolidate_new fm
JOIN public.districts d
    ON fm.lgd_district_code = d.lgd_code::numeric
JOIN (
    SELECT lgd_code::int, name FROM public.blocks
    UNION ALL
    SELECT lgd_code::int, name FROM public.municipalities
) AS b
    ON fm.lgd_block_mc_code = b.lgd_code::int
JOIN (
    SELECT lgd_code::int, name FROM public.panchayats
    UNION ALL
    SELECT lgd_code::int, name FROM public.wards
) p
    ON fm.lgd_gp_ward_code = p.lgd_code::int
LEFT JOIN cross_check.mas_assemblies ma
    ON fm.assembly_constituency_no = ma.id::text
WHERE {$whereSql}
ORDER BY d.name, b.name, p.name, fm.app_serial
SQL;

            $records = DB::connection('psql_conRead')->cursor($sql, $params);

            $fileName = 'AC_Report_' . ($this->assembly_constituency_no ?: ($this->blockurban ?: ($this->gp_ward ?: $this->district_id))) . '.xlsx';

            return Excel::download(
                new AssemblyWiseEnquiryExport(
                    $summaryTotals,
                    $records,
                    $selectedAsmName,
                    $districtName,
                    (string) $this->assembly_constituency_no,
                    date('d-M-Y h:i:s A'),
                    $blockName,
                    $gpWardName
                ),
                $fileName
            );
        } catch (\Exception $e) {
            Log::error('Assembly wise Excel export error: ' . $e->getMessage() . "\n" . $e->getTraceAsString());
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Failed to export Excel. ' . $e->getMessage()]);
        }
    }

    public function exportCsv()
    {
        if (empty($this->assembly_constituency_no) && empty($this->district_id) && empty($this->blockurban) && empty($this->gp_ward)) {
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Please select location filter parameters first.']);
            return;
        }

        try {
            ini_set('memory_limit', '512M');
            set_time_limit(300);

            $this->ensureMapsLoaded();

            $query = DB::connection('psql_conRead')
                ->table('cross_check.ac_wise_beneficiary_details_consolidate_new');

            if (!empty($this->assembly_constituency_no)) {
                $query->where('assembly_constituency_no', (string) $this->assembly_constituency_no);
            }
            if (!empty($this->gp_ward)) {
                $query->where('lgd_gp_ward_code', (int) $this->gp_ward);
            }
            if (!empty($this->blockurban)) {
                $query->where('lgd_block_mc_code', (int) $this->blockurban);
            }
            if (!empty($this->district_id)) {
                $query->where('lgd_district_code', (int) $this->district_id);
            }

            $districtName = $this->districtsMap[$this->district_id] ?? $this->district_id ?? 'All';
            $blockNameFilter = $this->blocksMap[$this->blockurban] ?? $this->blockurban ?? 'All';
            $gpNameFilter = $this->gpsMap[$this->gp_ward] ?? $this->gp_ward ?? 'All';
            $assemblyName = $this->assembliesMap[$this->assembly_constituency_no] ?? $this->assembly_constituency_no ?? 'All';

            $fileName = 'AC_Report_' . ($this->assembly_constituency_no ?? $this->district_id ?? 'LGD') . '.csv';

            return response()->streamDownload(function () use ($query, $districtName, $blockNameFilter, $gpNameFilter, $assemblyName) {
                $file = fopen('php://output', 'w');
                fputs($file, "\xEF\xBB\xBF");

                // Write all metadata headers in a single row at the top of the CSV
                fputcsv($file, [
                    "District: {$districtName}",
                    "Block/Municipality: {$blockNameFilter}",
                    "GP/Ward: {$gpNameFilter}",

                ]);
                fputcsv($file, []); // Empty spacer line

                fputcsv($file, [
                    'Sl. No.',
                    'ApplicationNo.',
                    'Applicant Name',
                    'Mobile',
                    'EPIC No.',
                    'June Paid',
                    'July Paid',
                    'Beneficiary Status',
                    'Applicatation Status',
                    'Address',
                ]);

                $index = 0;
                foreach (
                    $query->select([
                        'member_name',
                        'mobile_no',
                        'epic_no',
                        'lgd_district_code',
                        'lgd_block_mc_code',
                        'lgd_gp_ward_code',
                        'address',
                        'app_serial',
                        'assembly_constituency_no',
                        'july_payment',
                        'lb_data_paid_apy',
                        'under_enquiry',
                        'jks_id',
                        'next_level_role_id',
                    ])->orderBy('lgd_district_code', 'asc')
                        ->orderBy('lgd_block_mc_code', 'asc')
                        ->orderBy('lgd_gp_ward_code', 'asc')
                        ->orderBy('app_serial', 'asc')
                        ->cursor() as $row
                ) {
                    $index++;

                    if (!empty($row->app_serial)) {
                        $appSerialStr = (string) $row->app_serial;
                        $distStr = (string) $row->lgd_district_code;
                        $fullSerial = str_starts_with($appSerialStr, $distStr) ? $appSerialStr : ($distStr . $appSerialStr);
                        $appSerialDisplay = '="' . $fullSerial . '"';
                    } else {
                        $appSerialDisplay = 'N/A';
                    }

                    $nextRole = isset($row->next_level_role_id) && $row->next_level_role_id !== '' && $row->next_level_role_id !== null ? (int)$row->next_level_role_id : null;
                    $jksId = isset($row->jks_id) ? trim((string)$row->jks_id) : null;
                    $underEnquiry = !empty($row->under_enquiry) && in_array($row->under_enquiry, [true, 't', 'true', 1, '1'], true);

                    // Beneficiary Status
                    $beneficiaryStatus = '';
                    if ($nextRole !== null && $nextRole < 0) {
                        $beneficiaryStatus = 'District Rejected';
                    } elseif ($jksId !== null && $jksId !== '' && strtolower($jksId) !== 'null' && $jksId === '0000000000000') {
                        $beneficiaryStatus = 'Offline Now Digitized';
                    } elseif ($jksId !== null && $jksId !== '' && strtolower($jksId) !== 'null' && $jksId !== '0000000000000') {
                        $beneficiaryStatus = 'JKS';
                    } elseif ($underEnquiry) {
                        $beneficiaryStatus = 'Under Enquiry';
                    }

                    // Application Status
                    $applicationStatus = '';
                    if ($nextRole !== null) {
                        if ($nextRole < 0) {
                            $applicationStatus = 'District Rejected';
                        } elseif ($nextRole > 0 && $nextRole < 10) {
                            $applicationStatus = 'Reverted for Correction';
                        } elseif ($nextRole == 10) {
                            $applicationStatus = 'Submitted';
                        } elseif ($nextRole > 10 && $nextRole < 20) {
                            $applicationStatus = 'Verification Pending';
                        } elseif ($nextRole >= 20 && $nextRole < 30) {
                            $applicationStatus = 'Verified - Approval Pending';
                        } elseif ($nextRole == 30) {
                            $applicationStatus = 'Approved';
                        }
                    }

                    $junePaid = (!empty($row->lb_data_paid_apy) && in_array($row->lb_data_paid_apy, [true, 't', 'true', 1, '1'], true)) ? 'Yes' : 'No';
                    $julyPaid = (!empty($row->july_payment) && in_array($row->july_payment, [true, 't', 'true', 1, '1'], true)) ? 'Yes' : 'No';

                    $cleanAddress = 'N/A';
                    if (!empty($row->address)) {
                        $cleanAddress = str_replace(["\r\n", "\r", "\n", "\t"], ', ', (string) $row->address);
                        $cleanAddress = preg_replace('/\s+/', ' ', $cleanAddress);
                        $cleanAddress = preg_replace('/\s*,\s*/', ', ', $cleanAddress);
                        $cleanAddress = trim($cleanAddress, " \t\n\r\0\x0B,");
                        if (empty($cleanAddress)) {
                            $cleanAddress = 'N/A';
                        }
                    }

                    fputcsv($file, [
                        $index,
                        $appSerialDisplay,
                        $row->member_name ?? 'N/A',
                        $row->mobile_no ?? 'N/A',
                        $row->epic_no ?? 'N/A',
                        $junePaid,
                        $julyPaid,
                        $beneficiaryStatus,
                        $applicationStatus,
                        $cleanAddress,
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

        if (empty($this->assembly_constituency_no)) {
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

            $this->ensureMapsLoaded();

            $query = DB::connection('psql_conRead')
                ->table('cross_check.ac_wise_beneficiary_details_consolidate_new')
                ->where('assembly_constituency_no', (string) $this->assembly_constituency_no);

            $records = $query->select([
                'member_name',
                'mobile_no',
                'lgd_district_code',
                'lgd_block_mc_code',
                'lgd_gp_ward_code',
                'address',
                'app_serial',
                'assembly_constituency_no',
                'july_payment',
                'lb_data_paid_apy',
                'under_enquiry',
                'jks_id',
                'detail_status',
                'next_level_role_id',
                'family_id',
                'application_status'
            ])->orderBy('lgd_district_code', 'asc')
                ->orderBy('lgd_block_mc_code', 'asc')
                ->orderBy('lgd_gp_ward_code', 'asc')
                ->orderBy('app_serial', 'asc')
                ->get();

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

            $fileName = 'Assembly_' . $this->assembly_constituency_no . '_New_Report_' . date('Ymd_His') . '.pdf';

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
        $selectedAssemblyName = $this->assembly_constituency_no;

        if ($this->showReport && (!empty($this->assembly_constituency_no) || !empty($this->district_id) || !empty($this->blockurban) || !empty($this->gp_ward))) {
            $this->ensureMapsLoaded();
            if (!empty($this->assembly_constituency_no)) {
                $selectedAssemblyName = $this->assembliesMap[$this->assembly_constituency_no]
                    ?? $this->assembliesMap[(int) $this->assembly_constituency_no]
                    ?? $this->assembly_constituency_no;
            } else {
                $selectedAssemblyName = 'All Assemblies (District LGD: ' . $this->district_id . ')';
            }

            try {
                $query = DB::connection('psql_conRead')
                    ->table('cross_check.ac_wise_beneficiary_details_consolidate_new');

                if (!empty($this->assembly_constituency_no)) {
                    $query->where('assembly_constituency_no', (string) $this->assembly_constituency_no);
                }
                if (!empty($this->gp_ward)) {
                    $query->where('lgd_gp_ward_code', (int) $this->gp_ward);
                }
                if (!empty($this->blockurban)) {
                    $query->where('lgd_block_mc_code', (int) $this->blockurban);
                }
                if (!empty($this->district_id)) {
                    $query->where('lgd_district_code', (int) $this->district_id);
                }

                $query->select([
                    'member_name',
                    'mobile_no',
                    'epic_no',
                    'lgd_district_code',
                    'lgd_block_mc_code',
                    'lgd_gp_ward_code',
                    'address',
                    'app_serial',
                    'assembly_constituency_no',
                    'july_payment',
                    'lb_data_paid_apy',
                    'under_enquiry',
                    'jks_id',
                    'detail_status',
                    'next_level_role_id',
                    'family_id',
                    'application_status'
                ])->orderBy('lgd_district_code', 'asc')
                    ->orderBy('lgd_block_mc_code', 'asc')
                    ->orderBy('lgd_gp_ward_code', 'asc')
                    ->orderBy('app_serial', 'asc');

                $records = $query->paginate($this->perPage);
            } catch (\Exception $e) {
                Log::error('Assembly wise render error: ' . $e->getMessage());
            }
        }

        return view('livewire.mis-report.assembly-wise-enquiry-report-new', [
            'records'              => $records,
            'blocksMap'            => $this->blocksMap,
            'gpsMap'               => $this->gpsMap,
            'districtsMap'         => $this->districtsMap,
            'selectedAssemblyName' => $selectedAssemblyName,
        ]);
    }
}

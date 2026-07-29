<?php

namespace App\Livewire\MisReport;

use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\On;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Crypt;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\AssemblyWiseEnquiryExport;

class AssemblyWiseEnquiryReportNew extends Component
{
    use WithPagination;

    // -- Assembly filter --
    public $selectedAssemblyId = '';
    public $assembly_constituency_no = null;

    // -- LGD filter values received from FilterLgdMaster --
    public $district_id = null;
    public $rural_urban = null;
    public $subdivision_id = null;
    public $blockurban = null;
    public $gp_ward = null;

    // -- Session-locked district & selected filter district --
    public $sessionDistrictId = null;
    public $filterDistrictId = null;

    // -- Serialisable public state --
    public $assembliesList = [];
    public $showReport = false;
    public $reportGeneratedAt = null;
    public $totalRecords = 0;
    public $perPage = 10;
    public $search = '';

    // -- Large maps as PROTECTED so Livewire never serialises them --
    protected $districtsMap = [];
    protected $blocksMap = [];
    protected $gpsMap = [];
    protected $assembliesMap = [];

    // -------------------------------------------------------------------------
    // Lifecycle
    // -------------------------------------------------------------------------

    public function mount(): void
    {
        $this->applySessionLgd();
        $this->filterDistrictId = $this->district_id;
        $this->loadAssembliesList();

        if ($this->district_id || $this->blockurban || $this->subdivision_id || $this->gp_ward || $this->assembly_constituency_no) {
            $this->fetchReportData();
        }
    }

    // -------------------------------------------------------------------------
    // Session & LGD helpers
    // -------------------------------------------------------------------------

    /**
     * Read the lgd_session to populate login defaults for district, block, and subdivision
     * (matching VerifierIndexTable.php pattern).
     */
    protected function applySessionLgd(): void
    {
        $select_lgd = session('lgd_session', []);
        if (empty($select_lgd)) {
            return;
        }

        try {
            if (!empty($select_lgd['district_id'])) {
                $this->sessionDistrictId = (int) Crypt::decryptString($select_lgd['district_id']);
                if (empty($this->district_id)) {
                    $this->district_id = $this->sessionDistrictId;
                }
            }

            if (!empty($select_lgd['block_id'])) {
                $this->blockurban = (int) Crypt::decryptString($select_lgd['block_id']);
                $this->rural_urban = 2;
            }

            if (!empty($select_lgd['subdivision_id'])) {
                $this->subdivision_id = (int) Crypt::decryptString($select_lgd['subdivision_id']);
                $this->rural_urban = 1;
            }
        } catch (\Exception $e) {
            Log::warning('AssemblyWiseEnquiryReportNew: could not decrypt session LGD - ' . $e->getMessage());
        }
    }

    /**
     * Lazy-load location name maps only when actually needed (render / export).
     * These are NOT stored between requests because they are protected properties.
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
                $this->blocksMap[$u['id']] = strtoupper($u['text']); // ULBs share blocksMap
            }

            $rawGps = $this->getMasterDataArray('gps.js', 'gps');
            foreach ($rawGps as $g) {
                $this->gpsMap[$g['id']] = strtoupper($g['text']);
            }

            $rawWards = $this->getMasterDataArray('ulb_wards.js', 'ulb_wards');
            foreach ($rawWards as $w) {
                $this->gpsMap[$w['id']] = strtoupper($w['text']); // Wards share gpsMap
            }

            $rawAssemblies = $this->getMasterDataArray('assemblies.js', 'assemblies');
            foreach ($rawAssemblies as $a) {
                $this->assembliesMap[$a['id']] = strtoupper($a['text']);
            }
        } catch (\Exception $e) {
            Log::error('AssemblyWiseEnquiryReportNew: error loading location maps - ' . $e->getMessage());
        }
    }

    /**
     * Parse a JavaScript master-data file and return its array contents.
     */
    private function getMasterDataArray(string $filename, string $varName): array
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

    protected function loadAssembliesList(): void
    {
        $rawAssemblies = $this->getMasterDataArray('assemblies.js', 'assemblies');
        $targetDistrict = $this->filterDistrictId ?? $this->sessionDistrictId;

        if (!empty($targetDistrict)) {
            $rawAssemblies = array_values(array_filter($rawAssemblies, function ($asm) use ($targetDistrict) {
                return (int) ($asm['district_code'] ?? 0) === (int) $targetDistrict;
            }));
        }

        usort($rawAssemblies, fn($a, $b) => strcmp($a['text'] ?? '', $b['text'] ?? ''));
        $this->assembliesList = $rawAssemblies;
    }

    // -------------------------------------------------------------------------
    // Event handlers
    // -------------------------------------------------------------------------

    #[On('filtersApplied')]
    public function handleFiltersApplied(array $filters): void
    {
        $this->resetPage();

        // Determine which dropdowns are visible based on login office type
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
        $ruralUrbanVal = !empty($filters['rural_urban']) ? (int) $filters['rural_urban'] : null;
        $visibleSubdivision = ($ruralUrbanVal == 1 && $visibleRuralUrban);

        // Validate required filters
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
            $messages['blockurban.required'] = match (true) {
                $ruralUrbanVal == 1 => 'The Municipality field is required.',
                $ruralUrbanVal == 2 => 'The Block field is required.',
                default => 'The Block / Municipality field is required.',
            };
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

        $this->district_id = !empty($filters['district_id']) ? (int) $filters['district_id'] : null;
        $this->rural_urban = $filters['rural_urban'] !== null && $filters['rural_urban'] !== '' ? (int) $filters['rural_urban'] : null;
        $this->subdivision_id = !empty($filters['subdivision_id']) ? (int) $filters['subdivision_id'] : null;
        $this->blockurban = !empty($filters['blockurban']) ? (int) $filters['blockurban'] : null;
        $this->gp_ward = !empty($filters['gp_ward']) ? (int) $filters['gp_ward'] : null;

        $this->filterDistrictId = $this->district_id;
        $this->loadAssembliesList();

        if ($this->district_id || $this->blockurban || $this->subdivision_id || $this->gp_ward || $this->assembly_constituency_no) {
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
        $this->search = '';
        $this->district_id = null;
        $this->rural_urban = null;
        $this->subdivision_id = null;
        $this->blockurban = null;
        $this->gp_ward = null;
        $this->assembly_constituency_no = null;
        $this->selectedAssemblyId = '';

        // Restore login session LGD defaults (matching VerifierIndexTable.php)
        $this->applySessionLgd();

        $this->filterDistrictId = $this->district_id;
        $this->loadAssembliesList();

        if ($this->district_id || $this->blockurban || $this->subdivision_id || $this->gp_ward || $this->assembly_constituency_no) {
            $this->fetchReportData();
        } else {
            $this->showReport = false;
            $this->totalRecords = 0;
        }
    }

    // -------------------------------------------------------------------------
    // Property watchers
    // -------------------------------------------------------------------------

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
            $selectedAssembly = collect($this->assembliesList)->firstWhere('id', (int) $val)
                ?? collect($this->assembliesList)->firstWhere('id', (string) $val);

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

    // -------------------------------------------------------------------------
    // Query & Naming Helpers
    // -------------------------------------------------------------------------

    /**
     * Centralized base query builder ensuring 100% consistent record counts & criteria across UI table and Exports.
     * Supports filtering by district_id, blockurban (block/municipality), subdivision_id, gp_ward, and assembly_constituency_no.
     */
    private function getBaseQuery()
    {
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
        } elseif (!empty($this->subdivision_id)) {
            // Filter by municipalities belonging to the subdivision when blockurban is not explicitly selected
            try {
                $subMuniCodes = DB::table('public.municipalities')
                    ->where('subdivision_id', (int) $this->subdivision_id)
                    ->pluck('lgd_code')
                    ->map(fn($code) => (int) $code)
                    ->filter()
                    ->toArray();

                if (!empty($subMuniCodes)) {
                    $query->whereIn('lgd_block_mc_code', $subMuniCodes);
                }
            } catch (\Exception $e) {
                Log::error('AssemblyWiseEnquiryReportNew: Error querying subdivision municipalities - ' . $e->getMessage());
            }
        }
        if (!empty($this->district_id)) {
            $query->where('lgd_district_code', (int) $this->district_id);
        }

        return $query;
    }

    /**
     * Generate standard filename: AY_Applicant_list_{District}_{Block/Municipalities}_{GP/Ward}_{$time}.{xlsx/csv}
     * If GP/Ward is selected, it appends to the file name.
     */
    private function generateFileName(string $extension): string
    {
        [$districtName, $blockName, $gpWardName] = $this->resolveFilterNames();

        $clean = function ($str) {
            $str = preg_replace('/[^A-Za-z0-9]/', '_', trim((string) $str));
            return preg_replace('/_+/', '_', trim($str, '_'));
        };

        $parts = ['AY_Applicant_list'];

        if (!empty($this->district_id) && $districtName !== 'ALL') {
            $parts[] = $clean($districtName);
        }
        if (!empty($this->blockurban) && $blockName !== 'ALL') {
            $parts[] = $clean($blockName);
        }
        if (!empty($this->gp_ward) && $gpWardName !== 'ALL') {
            $parts[] = $clean($gpWardName);
        }

        $parts[] = date('Ymd_His');

        return implode('_', $parts) . '.' . ltrim($extension, '.');
    }

    /**
     * Resolve human-readable names for the current filter values.
     * Returns [districtName, blockName, gpWardName, assemblyName].
     */
    private function resolveFilterNames(): array
    {
        $this->ensureMapsLoaded();

        $districtName = !empty($this->district_id)
            ? strtoupper($this->districtsMap[$this->district_id] ?? (string) $this->district_id)
            : 'ALL';

        $blockName = !empty($this->blockurban)
            ? strtoupper($this->blocksMap[$this->blockurban] ?? (string) $this->blockurban)
            : 'ALL';

        $gpWardName = !empty($this->gp_ward)
            ? strtoupper($this->gpsMap[$this->gp_ward] ?? (string) $this->gp_ward)
            : 'ALL';

        $assemblyName = 'ALL';
        if (!empty($this->assembly_constituency_no)) {
            $assemblyName = strtoupper(
                $this->assembliesMap[$this->assembly_constituency_no]
                ?? $this->assembliesMap[(int) $this->assembly_constituency_no]
                ?? $this->assembly_constituency_no
            );
        }

        return [$districtName, $blockName, $gpWardName, $assemblyName];
    }

    // -------------------------------------------------------------------------
    // Report Data
    // -------------------------------------------------------------------------

    public function fetchReportData(): void
    {
        if (empty($this->assembly_constituency_no) && empty($this->district_id) && empty($this->blockurban) && empty($this->subdivision_id) && empty($this->gp_ward)) {
            return;
        }

        try {
            $this->totalRecords = $this->getBaseQuery()->count();
            $this->showReport = true;
            $this->reportGeneratedAt = '27/07/2026 14:38';
        } catch (\Exception $e) {
            Log::error('AssemblyWiseEnquiryReportNew: count query failed - ' . $e->getMessage());
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Failed to query database. ' . $e->getMessage()]);
            $this->showReport = false;
        }
    }

    // -------------------------------------------------------------------------
    // Export: Excel (only available when a GP/Ward is selected)
    // -------------------------------------------------------------------------

    public function exportExcel()
    {
        // Resolve assembly from selectedAssemblyId if not yet set
        if (empty($this->assembly_constituency_no) && !empty($this->selectedAssemblyId)) {
            $selectedAssembly = collect($this->assembliesList)->firstWhere('id', (int) $this->selectedAssemblyId)
                ?? collect($this->assembliesList)->firstWhere('id', (string) $this->selectedAssemblyId);

            if ($selectedAssembly) {
                $this->district_id = (int) $selectedAssembly['district_code'];
                $this->assembly_constituency_no = (string) $selectedAssembly['id'];
            }
        }

        if (empty($this->gp_ward)) {
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Excel export is only available when a GP/Ward is selected.']);
            return;
        }

        if (empty($this->district_id) && empty($this->blockurban) && empty($this->subdivision_id) && empty($this->gp_ward) && empty($this->assembly_constituency_no)) {
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Please select location filter parameters first.']);
            return;
        }

        try {
            ini_set('memory_limit', '4096M');
            set_time_limit(0);

            [$districtName, $blockName, $gpWardName, $assemblyName] = $this->resolveFilterNames();

            $query = $this->getBaseQuery()
                ->select([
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
                ])
                ->orderBy('lgd_district_code')
                ->orderBy('lgd_block_mc_code')
                ->orderBy('lgd_gp_ward_code')
                ->orderBy('app_serial');

            $records = $query->cursor();

            if (!$records) {
                $this->dispatch('toastr', ['type' => 'error', 'message' => 'No records found for the selected filters.']);
                return;
            }

            $fileName = $this->generateFileName('xlsx');

            return Excel::download(
                new AssemblyWiseEnquiryExport($records, $districtName, $blockName, $gpWardName, $assemblyName),
                $fileName
            );
        } catch (\Exception $e) {
            Log::error('AssemblyWiseEnquiryReportNew: Excel export failed - ' . $e->getMessage() . "\n" . $e->getTraceAsString());
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Failed to export Excel. ' . $e->getMessage()]);
        }
    }

    // -------------------------------------------------------------------------
    // Export: CSV (always available)
    // -------------------------------------------------------------------------

    public function exportCsv()
    {
        if (empty($this->assembly_constituency_no) && empty($this->district_id) && empty($this->blockurban) && empty($this->subdivision_id) && empty($this->gp_ward)) {
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Please select location filter parameters first.']);
            return;
        }

        try {
            ini_set('memory_limit', '512M');
            set_time_limit(300);

            [$districtName, $blockName, $gpWardName, $assemblyName] = $this->resolveFilterNames();

            $query = $this->getBaseQuery()
                ->select([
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
                ])
                ->orderBy('lgd_district_code')
                ->orderBy('lgd_block_mc_code')
                ->orderBy('lgd_gp_ward_code')
                ->orderBy('app_serial');

            $fileName = $this->generateFileName('csv');

            return response()->streamDownload(
                function () use ($query, $districtName, $blockName, $gpWardName) {
                    $file = fopen('php://output', 'w');

                    // UTF-8 BOM for Excel compatibility
                    fputs($file, "\xEF\xBB\xBF");

                    // Column headers
                    fputcsv($file, [
                        'Sl. No.',
                        'ApplicationNo.',
                        'Applicant Name',
                        'Mobile',
                        'EPIC No.',
                        'District',
                        'Block/Municipality',
                        'GP/Ward',
                        'Assembly Constituency No.',
                        'June Paid',
                        'July Paid',
                        'Beneficiary Status',
                        'Applicatation Status',
                        'Address',
                    ]);

                    $index = 0;
                    foreach ($query->cursor() as $row) {
                        $index++;

                        // Application serial with district prefix
                        $appSerialDisplay = 'N/A';
                        if (!empty($row->app_serial)) {
                            $appSerialStr = (string) $row->app_serial;
                            $distStr = (string) $row->lgd_district_code;
                            $fullSerial = str_starts_with($appSerialStr, $distStr) ? $appSerialStr : ($distStr . $appSerialStr);
                            $appSerialDisplay = '="' . $fullSerial . '"';
                        }

                        // Status fields
                        $nextRole = isset($row->next_level_role_id) && $row->next_level_role_id !== '' ? (int) $row->next_level_role_id : null;
                        $jksId = isset($row->jks_id) ? trim((string) $row->jks_id) : null;
                        $underEnq = in_array($row->under_enquiry, [true, 't', 'true', 1, '1'], true);

                        $beneficiaryStatus = '';
                        if ($nextRole !== null && $nextRole < 0) {
                            $beneficiaryStatus = 'District Rejected';
                        } elseif ($jksId && strtolower($jksId) !== 'null' && $jksId === '0000000000000') {
                            $beneficiaryStatus = 'Offline Now Digitized';
                        } elseif ($jksId && strtolower($jksId) !== 'null' && $jksId !== '0000000000000') {
                            $beneficiaryStatus = 'JKS';
                        } elseif ($underEnq) {
                            $beneficiaryStatus = 'Under Enquiry';
                        }

                        $applicationStatus = '';
                        if ($nextRole !== null) {
                            $applicationStatus = match (true) {
                                $nextRole < 0 => 'District Rejected',
                                $nextRole > 0 && $nextRole < 10 => 'Reverted for Correction',
                                $nextRole === 10 => 'Submitted',
                                $nextRole > 10 && $nextRole < 20 => 'Verification Pending',
                                $nextRole >= 20 && $nextRole < 30 => 'Verified - Approval Pending',
                                $nextRole === 30 => 'Approved',
                                default => '',
                            };
                        }

                        $junePaid = in_array($row->lb_data_paid_apy, [true, 't', 'true', 1, '1'], true) ? 'Yes' : 'No';
                        $julyPaid = in_array($row->july_payment, [true, 't', 'true', 1, '1'], true) ? 'Yes' : 'No';

                        // Clean address
                        $cleanAddress = 'N/A';
                        if (!empty($row->address)) {
                            $cleaned = str_replace(["\r\n", "\r", "\n", "\t"], ', ', (string) $row->address);
                            $cleaned = preg_replace('/\s+/', ' ', $cleaned);
                            $cleaned = preg_replace('/\s*,\s*/', ', ', $cleaned);
                            $cleaned = trim($cleaned, " \t\n\r\0\x0B,");
                            $cleanAddress = $cleaned ?: 'N/A';
                        }

                        fputcsv($file, [
                            $index,
                            '' . $appSerialDisplay,
                            $row->member_name ?? 'N/A',
                            $row->mobile_no ?? 'N/A',
                            $row->epic_no ?? 'N/A',
                            // Location columns (CSV only)
                            $this->districtsMap[$row->lgd_district_code] ?? $row->lgd_district_code ?? 'N/A',
                            $this->blocksMap[$row->lgd_block_mc_code] ?? $row->lgd_block_mc_code ?? 'N/A',
                            $this->gpsMap[$row->lgd_gp_ward_code] ?? $row->lgd_gp_ward_code ?? 'N/A',
                            $row->assembly_constituency_no ?? 'N/A',
                            $junePaid,
                            $julyPaid,
                            $beneficiaryStatus,
                            $applicationStatus,
                            $cleanAddress,
                        ]);
                    }

                    fclose($file);
                },
                $fileName,
                [
                    'Content-Type' => 'text/csv',
                    'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
                ]
            );
        } catch (\Exception $e) {
            Log::error('AssemblyWiseEnquiryReportNew: CSV export failed - ' . $e->getMessage());
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Failed to export CSV. ' . $e->getMessage()]);
        }
    }

    // -------------------------------------------------------------------------
    // Render
    // -------------------------------------------------------------------------

    public function render()
    {
        $records = collect();
        $selectedAssemblyName = $this->assembly_constituency_no;

        if ($this->showReport && (!empty($this->assembly_constituency_no) || !empty($this->district_id) || !empty($this->blockurban) || !empty($this->subdivision_id) || !empty($this->gp_ward))) {
            $this->ensureMapsLoaded();

            $selectedAssemblyName = !empty($this->assembly_constituency_no)
                ? ($this->assembliesMap[$this->assembly_constituency_no]
                    ?? $this->assembliesMap[(int) $this->assembly_constituency_no]
                    ?? $this->assembly_constituency_no)
                : 'All Assemblies (District LGD: ' . $this->district_id . ')';

            try {
                $query = $this->getBaseQuery()
                    ->select([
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
                        'application_status',
                    ])
                    ->orderBy('lgd_district_code')
                    ->orderBy('lgd_block_mc_code')
                    ->orderBy('lgd_gp_ward_code')
                    ->orderBy('app_serial');

                $records = $query->paginate($this->perPage);
            } catch (\Exception $e) {
                Log::error('AssemblyWiseEnquiryReportNew: render query failed - ' . $e->getMessage());
            }
        }

        return view('livewire.mis-report.assembly-wise-enquiry-report-new', [
            'records' => $records,
            'blocksMap' => $this->blocksMap,
            'gpsMap' => $this->gpsMap,
            'districtsMap' => $this->districtsMap,
            'selectedAssemblyName' => $selectedAssemblyName,
            'showExcelButton' => !empty($this->gp_ward), // Excel only when GP/Ward selected
        ]);
    }
}

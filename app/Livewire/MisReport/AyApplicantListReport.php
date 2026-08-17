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
use App\Facades\ZoneDB;

class AyApplicantListReport extends Component
{
    use WithPagination;

    // -- LGD filter values received from FilterLgdMaster --
    public $district_id = null;
    public $rural_urban = null;
    public $subdivision_id = null;
    public $blockurban = null;
    public $gp_ward = null;
    public $date_type = null;
    public $filter_date = null;

    // -- Session-locked district & selected filter district --
    public $sessionDistrictId = null;
    public $filterDistrictId = null;

    // -- Serialisable public state --
    public $showReport = false;
    public $reportGeneratedAt = null;
    public $totalRecords = 0;
    public $perPage = 10;
    public $search = '';

    // -- Large maps as PROTECTED so Livewire never serialises them --
    protected $districtsMap = [];
    protected $blocksMap = [];
    protected $gpsMap = [];

    // -------------------------------------------------------------------------
    // Lifecycle
    // -------------------------------------------------------------------------

    public function mount(): void
    {
        $this->applySessionLgd();
        $this->filterDistrictId = $this->district_id;

        // Only auto-load if Block/Municipality is already set (e.g. Verifier with session-locked block).
        // Approver must explicitly select a Block/Municipality before data appears.
        if (!empty($this->blockurban)) {
            $this->fetchReportData();
        }
    }

    // -------------------------------------------------------------------------
    // Session & LGD helpers
    // -------------------------------------------------------------------------

    /**
     * Read the lgd_session to populate login defaults for district, block, and subdivision.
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
            Log::warning('AyApplicantListReport: could not decrypt session LGD - ' . $e->getMessage());
        }
    }

    /**
     * Lazy-load location name maps only when actually needed (render / export).
     */
    protected function ensureMapsLoaded(): void
    {
        if (!empty($this->districtsMap)) {
            return;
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
        } catch (\Exception $e) {
            Log::error('AyApplicantListReport: error loading location maps - ' . $e->getMessage());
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

    // -------------------------------------------------------------------------
    // Event handlers
    // -------------------------------------------------------------------------

    #[On('filtersApplied')]
    public function handleFiltersApplied(array $filters): void
    {
        $this->resetPage();

        // If the user hit Reset, silently clear report state and return
        if (!empty($filters['is_reset'])) {
            $this->showReport = false;
            $this->totalRecords = 0;
            $this->search = '';
            $this->district_id = !empty($filters['district_id']) ? (int) $filters['district_id'] : null;
            $this->rural_urban = !empty($filters['rural_urban']) ? (int) $filters['rural_urban'] : null;
            $this->subdivision_id = !empty($filters['subdivision_id']) ? (int) $filters['subdivision_id'] : null;
            $this->blockurban = !empty($filters['blockurban']) ? (int) $filters['blockurban'] : null;
            $this->gp_ward = null;
            $this->date_type = null;
            $this->filter_date = null;

            if (empty($this->district_id)) {
                $this->applySessionLgd();
            }

            if (!empty($this->blockurban)) {
                $this->fetchReportData();
            }
            return;
        }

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

        // Fallback district_id from session if missing in $filters (e.g. for Verifier/Approver/District users)
        if (empty($filters['district_id'])) {
            if (!empty($this->sessionDistrictId)) {
                $filters['district_id'] = $this->sessionDistrictId;
            } elseif (!empty($this->district_id)) {
                $filters['district_id'] = $this->district_id;
            }
        }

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

        // Block/Municipality is always required for all roles (including Verifier and Approver)
        $rules['blockurban'] = 'required';
        $messages['blockurban.required'] = match (true) {
            $ruralUrbanVal == 1 => 'The Municipality field is required.',
            $ruralUrbanVal == 2 => 'The Block field is required.',
            default => 'The Block / Municipality field is required.',
        };

        // If all meaningful filter fields are empty, the user hit Reset — silently clear and return.
        $hasAnyFilter = !empty($filters['district_id'])
            || !empty($filters['rural_urban'])
            || !empty($filters['subdivision_id'])
            || !empty($filters['blockurban'])
            || !empty($filters['gp_ward'])
            || !empty($filters['filter_date']);

        if (!$hasAnyFilter) {
            $this->showReport = false;
            $this->totalRecords = 0;
            return;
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
        $this->date_type = !empty($filters['date_type']) ? $filters['date_type'] : null;
        $this->filter_date = !empty($filters['filter_date']) ? $filters['filter_date'] : null;

        $this->filterDistrictId = $this->district_id;

        // Block/Municipality is mandatory before showing any data.
        if (!empty($this->blockurban)) {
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
        $this->date_type = null;
        $this->filter_date = null;

        $this->applySessionLgd();

        $this->filterDistrictId = $this->district_id;

        // Block/Municipality is mandatory before showing any data.
        if (!empty($this->blockurban)) {
            $this->fetchReportData();
        } else {
            $this->showReport = false;
            $this->totalRecords = 0;
        }
    }

    // -------------------------------------------------------------------------
    // Property watchers
    // -------------------------------------------------------------------------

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
     * Resolve the district-wise zone read database connection.
     */
    protected function getReadConnectionName(): string
    {
        try {
            if (!empty($this->district_id)) {
                return ZoneDB::getReadConnection((int) $this->district_id);
            }
            if (!empty($this->sessionDistrictId)) {
                return ZoneDB::getReadConnection((int) $this->sessionDistrictId);
            }
            return ZoneDB::getReadConnection();
        } catch (\Exception $e) {
            Log::warning('AyApplicantListReport: Fallback to psql_conRead due to ZoneDB error - ' . $e->getMessage());
            return 'psql_conRead';
        }
    }

    /**
     * Centralized base query joining dbt_apy.families and dbt_apy.family_members.
     * Filtered by is_deleted = false and applying_for_annapurna_bhandar = true.
     * Uses district-wise zone database connection.
     */
    private function getBaseQuery()
    {
        $connName = $this->getReadConnectionName();

        $query = DB::connection($connName)
            ->table('dbt_apy.families as f')
            ->join('dbt_apy.family_members as fm', function ($join) {
                $join->on('f.id', '=', 'fm.family_id')
                    ->on('f.lgd_district_code', '=', 'fm.lgd_district_code');
            })
            ->where('fm.next_level_role_id', '<>', '0')
            ->where('fm.is_deleted', false)
            ->where('fm.applying_for_annapurna_bhandar', true);

        if (!empty($this->filter_date) && !empty($this->date_type)) {
            if ($this->date_type === 'before') {
                $query->whereDate('f.created_at', '<=', $this->filter_date);
            } elseif ($this->date_type === 'after') {
                $query->whereDate('f.created_at', '>=', $this->filter_date);
            }
        }

        if (!empty($this->gp_ward)) {
            $query->where('f.lgd_gp_ward_code', (int) $this->gp_ward);
        }
        if (!empty($this->blockurban)) {
            $query->where('f.lgd_block_mc_code', (int) $this->blockurban);
        } elseif (!empty($this->subdivision_id)) {
            try {
                $subMuniCodes = DB::connection($connName)
                    ->table('public.municipalities')
                    ->where('subdivision_id', (int) $this->subdivision_id)
                    ->pluck('lgd_code')
                    ->map(fn($code) => (int) $code)
                    ->filter()
                    ->toArray();

                if (!empty($subMuniCodes)) {
                    $query->whereIn('f.lgd_block_mc_code', $subMuniCodes);
                }
            } catch (\Exception $e) {
                Log::error('AyApplicantListReport: Error querying subdivision municipalities - ' . $e->getMessage());
            }
        }
        if (!empty($this->district_id)) {
            $query->where('f.lgd_district_code', (int) $this->district_id);
        }

        return $query;
    }

    /**
     * Returns the array of select expressions as specified.
     */
    private function getSelectColumns(): array
    {
        return [
            DB::raw("(f.lgd_district_code::text || f.app_serial::text) AS app_serial"),
            'fm.member_name',
            'fm.mobile_no',
            'fm.epic_no',
            'f.lgd_district_code',
            'f.lgd_block_mc_code',
            'f.lgd_gp_ward_code',
            'f.address',
            'fm.assembly_constituency_no',
            'fm.july_payment',
            'fm.lb_data_paid_apy',
            'fm.jks_id',
            'fm.under_enquiry',
            'fm.under_enquiry as member_under_enquiry',
            'f.under_enquiry as family_under_enquiry',
            'fm.next_level_role_id',
            DB::raw("CASE
                WHEN fm.next_level_role_id < 0 THEN 'District Rejected'
                WHEN fm.jks_id IS NOT NULL AND fm.jks_id = '0000000000000' THEN 'Offline Now Digitized'
                WHEN fm.jks_id IS NOT NULL AND fm.jks_id <> '0000000000000' THEN 'JKS'
                WHEN (fm.under_enquiry = TRUE OR f.under_enquiry = TRUE) THEN 'Under Enquiry'
            END AS beneficiary_status"),
            DB::raw("CASE
                WHEN fm.next_level_role_id < 0 THEN 'District Rejected'
                WHEN fm.next_level_role_id > 0 AND fm.next_level_role_id < 10 THEN 'Reverted for Correction'
                WHEN fm.next_level_role_id = 10 THEN 'Submitted'
                WHEN fm.next_level_role_id > 10 AND fm.next_level_role_id < 20 THEN 'Verification Pending'
                WHEN fm.next_level_role_id >= 20 AND fm.next_level_role_id < 30 THEN 'Verified - Approval Pending'
                WHEN fm.next_level_role_id = 30 THEN 'Approved'
            END AS applicatation_status"),
        ];
    }

    /**
     * Generate standard filename.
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

        return [$districtName, $blockName, $gpWardName, 'ALL'];
    }

    // -------------------------------------------------------------------------
    // Report Data
    // -------------------------------------------------------------------------

    public function fetchReportData(): void
    {
        if (empty($this->district_id) && empty($this->blockurban) && empty($this->subdivision_id) && empty($this->gp_ward)) {
            return;
        }

        try {
            $this->totalRecords = $this->getBaseQuery()->count();
            $this->showReport = true;
            $this->reportGeneratedAt = date('d/m/Y h:i A');
        } catch (\Exception $e) {
            Log::error('AyApplicantListReport: count query failed - ' . $e->getMessage());
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Failed to query database. ' . $e->getMessage()]);
            $this->showReport = false;
        }
    }

    // -------------------------------------------------------------------------
    // Export: Excel (only available when a GP/Ward is selected)
    // -------------------------------------------------------------------------

    public function exportExcel()
    {
        if (empty($this->gp_ward)) {
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Excel export is only available when a GP/Ward is selected.']);
            return;
        }

        if (empty($this->district_id) && empty($this->blockurban) && empty($this->subdivision_id) && empty($this->gp_ward)) {
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Please select location filter parameters first.']);
            return;
        }

        try {
            ini_set('memory_limit', '4096M');
            set_time_limit(0);

            [$districtName, $blockName, $gpWardName, $assemblyName] = $this->resolveFilterNames();

            $query = $this->getBaseQuery()
                ->select($this->getSelectColumns())
                ->orderBy('f.lgd_district_code')
                ->orderBy('f.lgd_block_mc_code')
                ->orderBy('f.lgd_gp_ward_code')
                ->orderBy('f.app_serial');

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
            Log::error('AyApplicantListReport: Excel export failed - ' . $e->getMessage() . "\n" . $e->getTraceAsString());
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Failed to export Excel. ' . $e->getMessage()]);
        }
    }

    // -------------------------------------------------------------------------
    // Export: CSV (always available)
    // -------------------------------------------------------------------------

    public function exportCsv()
    {
        if (empty($this->district_id) && empty($this->blockurban) && empty($this->subdivision_id) && empty($this->gp_ward)) {
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Please select location filter parameters first.']);
            return;
        }

        try {
            ini_set('memory_limit', '512M');
            set_time_limit(300);

            [$districtName, $blockName, $gpWardName] = $this->resolveFilterNames();

            $query = $this->getBaseQuery()
                ->select($this->getSelectColumns())
                ->orderBy('f.lgd_district_code')
                ->orderBy('f.lgd_block_mc_code')
                ->orderBy('f.lgd_gp_ward_code')
                ->orderBy('f.app_serial');

            $fileName = $this->generateFileName('csv');

            return response()->streamDownload(
                function () use ($query) {
                    $file = fopen('php://output', 'w');

                    // UTF-8 BOM for Excel compatibility
                    fputs($file, "\xEF\xBB\xBF");

                    // Column headers
                    fputcsv($file, [
                        'Sl. No.',
                        'Application No.',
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
                        'Application Status',
                        'Address',
                    ], ',', '"', '\\');

                    $index = 0;
                    foreach ($query->cursor() as $row) {
                        $index++;

                        $appSerialDisplay = 'N/A';
                        if (!empty($row->app_serial)) {
                            $appSerialStr = (string) $row->app_serial;
                            $distStr = (string) $row->lgd_district_code;
                            $fullSerial = str_starts_with($appSerialStr, $distStr) ? $appSerialStr : ($distStr . $appSerialStr);
                            $appSerialDisplay = '="' . $fullSerial . '"';
                        }

                        $nextRole = isset($row->next_level_role_id) && $row->next_level_role_id !== '' && $row->next_level_role_id !== null
                            ? (int) $row->next_level_role_id
                            : null;
                        $jksId = isset($row->jks_id) ? trim((string) $row->jks_id) : null;
                        $memberEnq = in_array($row->member_under_enquiry ?? false, [true, 't', 'true', 1, '1'], true);
                        $familyEnq = in_array($row->family_under_enquiry ?? false, [true, 't', 'true', 1, '1'], true);
                        $underEnq = $memberEnq || $familyEnq;

                        $beneficiaryStatus = $row->beneficiary_status ?? '';
                        if (empty($beneficiaryStatus)) {
                            if ($nextRole !== null && $nextRole < 0) {
                                $beneficiaryStatus = 'District Rejected';
                            } elseif ($jksId !== null && $jksId !== '' && strtolower($jksId) !== 'null' && $jksId === '0000000000000') {
                                $beneficiaryStatus = 'Offline Now Digitized';
                            } elseif ($jksId !== null && $jksId !== '' && strtolower($jksId) !== 'null' && $jksId !== '0000000000000') {
                                $beneficiaryStatus = 'JKS';
                            } elseif ($underEnq) {
                                $beneficiaryStatus = 'Under Enquiry';
                            }
                        }

                        $applicationStatus = $row->applicatation_status ?? ($row->application_status ?? '');
                        if (empty($applicationStatus) && $nextRole !== null) {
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
                            $this->districtsMap[$row->lgd_district_code] ?? $row->lgd_district_code ?? 'N/A',
                            $this->blocksMap[$row->lgd_block_mc_code] ?? $row->lgd_block_mc_code ?? 'N/A',
                            $this->gpsMap[$row->lgd_gp_ward_code] ?? $row->lgd_gp_ward_code ?? 'N/A',
                            $row->assembly_constituency_no ?? 'N/A',
                            $junePaid,
                            $julyPaid,
                            $beneficiaryStatus,
                            $applicationStatus,
                            $cleanAddress,
                        ], ',', '"', '\\');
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
            Log::error('AyApplicantListReport: CSV export failed - ' . $e->getMessage());
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Failed to export CSV. ' . $e->getMessage()]);
        }
    }

    // -------------------------------------------------------------------------
    // Render
    // -------------------------------------------------------------------------

    public function render()
    {
        $records = collect();

        if ($this->showReport && !empty($this->blockurban)) {
            $this->ensureMapsLoaded();

            try {
                $query = $this->getBaseQuery()
                    ->select($this->getSelectColumns())
                    ->orderBy('f.lgd_district_code')
                    ->orderBy('f.lgd_block_mc_code')
                    ->orderBy('f.lgd_gp_ward_code')
                    ->orderBy('f.app_serial');

                $records = $query->paginate($this->perPage);
            } catch (\Exception $e) {
                Log::error('AyApplicantListReport: render query failed - ' . $e->getMessage());
            }
        }

        return view('livewire.mis-report.ay-applicant-list-report', [
            'records' => $records,
            'blocksMap' => $this->blocksMap,
            'gpsMap' => $this->gpsMap,
            'districtsMap' => $this->districtsMap,
            'showExcelButton' => !empty($this->gp_ward),
        ]);
    }
}

<?php

namespace App\Livewire\ProcessApplication;

use App\Facades\ZoneDB;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\On;

class SubmittedApplicationsList extends Component
{
    use WithPagination;

    public $search = '';

    public $createMode = 'o';

    public $perPage = 10;

    // Location names mapping
    public $districtsMap = [];

    public $blocksMap = [];

    public $gpsMap = [];

    public $expandedFamilyId = null;

    public $familyMembers = [];

    // Filter properties
    public $filterDistrict = null;
    public $filterRuralUrban = null;
    public $filterSubdivision = null;
    public $filterBlockUrban = null;
    public $filterGpWard = null;
    public $filterEntryBy = 'All';

    protected $conn;

    protected function getReadConnections(): array
    {
        if ($this->filterDistrict) {
            try {
                return [ZoneDB::getReadConnection((int) $this->filterDistrict)];
            } catch (\Exception $e) {
                return [config('zone_database.zones.' . config('zone_database.default_zone', 'zone1') . '.zone_read', 'pgsql')];
            }
        }

        $connections = [];
        try {
            $activeZones = ZoneDB::activeZones();
            foreach ($activeZones as $zone) {
                $connName = config("zone_database.zones.{$zone}.zone_read");
                if ($connName && !in_array($connName, $connections)) {
                    $connections[] = $connName;
                }
            }
        } catch (\Exception $e) {
            Log::error('Error resolving active zone connections: ' . $e->getMessage());
        }

        if (empty($connections)) {
            $connections[] = ZoneDB::getReadConnection();
        }

        return $connections;
    }

    #[On('filtersApplied')]
    public function filtersApplied(array $filters): void
    {
        $this->filterDistrict = $filters['district_id'] ?? null;
        $this->filterRuralUrban = $filters['rural_urban'] ?? null;
        $this->filterSubdivision = $filters['subdivision_id'] ?? null;
        $this->filterBlockUrban = $filters['blockurban'] ?? null;
        $this->filterGpWard = $filters['gp_ward'] ?? null;
        $this->filterEntryBy = $filters['entry_by'] ?? 'All';

        try {
            if ($this->filterDistrict) {
                $this->conn = ZoneDB::getReadConnection((int) $this->filterDistrict);
            } else {
                $this->conn = ZoneDB::getReadConnection();
            }
        } catch (\Exception $e) {
            $this->conn = config('zone_database.zones.' . config('zone_database.default_zone', 'zone1') . '.zone_read', 'pgsql');
        }

        $this->resetPage();
    }

    public function toggleFamilyMembers($familyId, $lgdDistrictCode = null)
    {
        if ($this->expandedFamilyId === $familyId) {
            $this->expandedFamilyId = null;
            $this->familyMembers = [];
        } else {
            $this->expandedFamilyId = $familyId;

            $conn = null;
            if (!empty($lgdDistrictCode)) {
                try {
                    $conn = ZoneDB::getReadConnection((int) $lgdDistrictCode);
                } catch (\Exception $e) {
                }
            }

            if (!$conn) {
                $connections = $this->getReadConnections();
                foreach ($connections as $c) {
                    if (DB::connection($c)->table('dbt_apy.family_members')->where('family_id', $familyId)->exists()) {
                        $conn = $c;
                        break;
                    }
                }
            }

            if (!$conn) {
                $conn = $this->conn;
            }

            $query = DB::connection($conn)
                ->table('dbt_apy.family_members')
                ->where('family_id', $familyId)
                ->where('is_deleted', false)
                ->where('is_hof', false);

            if (!empty($lgdDistrictCode)) {
                $query->where('lgd_district_code', $lgdDistrictCode);
            }

            $this->familyMembers = json_decode(json_encode($query
                ->select('member_name', 'relation_with_head_of_family', 'aadhaar_no', 'mobile_no')
                ->get()), true);
        }
    }

    public function boot()
    {
        try {
            if ($this->filterDistrict) {
                $this->conn = ZoneDB::getReadConnection((int) $this->filterDistrict);
            } else {
                $this->conn = ZoneDB::getReadConnection();
            }
        } catch (\Exception $e) {
            $this->conn = config('zone_database.zones.' . config('zone_database.default_zone', 'zone1') . '.zone_read', 'pgsql');
        }
    }

    public function mount()
    {
        $this->loadLocationMaps();
        // Initialization that only runs once
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingCreateMode()
    {
        $this->resetPage();
    }

    private function getMasterDataArray($filename, $varName)
    {
        $filePath = public_path('js/master-data/' . $filename);
        if (! file_exists($filePath)) {
            $filePath = base_path('public/js/master-data/' . $filename);
            if (! file_exists($filePath)) {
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
            // Districts
            $rawDistricts = $this->getMasterDataArray('districts.js', 'districts');
            foreach ($rawDistricts as $d) {
                $this->districtsMap[$d['id']] = strtoupper($d['text']);
            }

            // Blocks and ULBs
            $rawBlocks = $this->getMasterDataArray('blocks.js', 'blocks');
            foreach ($rawBlocks as $b) {
                $this->blocksMap[$b['id']] = strtoupper($b['text']);
            }
            $rawUlbs = $this->getMasterDataArray('ulbs.js', 'ulbs');
            foreach ($rawUlbs as $u) {
                $this->blocksMap[$u['id']] = strtoupper($u['text']);
            }

            // GPs and Wards
            $rawGps = $this->getMasterDataArray('gps.js', 'gps');
            foreach ($rawGps as $g) {
                $this->gpsMap[$g['id']] = strtoupper($g['text']);
            }
            $rawWards = $this->getMasterDataArray('ulb_wards.js', 'ulb_wards');
            foreach ($rawWards as $w) {
                $this->gpsMap[$w['id']] = strtoupper($w['text']);
            }
        } catch (\Exception $e) {
            dd($e);
            Log::error('Error loading locations map: ' . $e->getMessage());
        }
    }

    public function render()
    {
        $whereCon = '';

        $hasComponentFilters = $this->filterDistrict || $this->filterSubdivision || $this->filterBlockUrban || $this->filterGpWard;

        if ($hasComponentFilters) {
            if ($this->filterDistrict) {
                $whereCon .= ' and f.created_by_dist_code = ' . (int)$this->filterDistrict;
            }
            if ($this->filterSubdivision) {
                $whereCon .= ' and f.created_by_local_body_code = ' . (int)$this->filterSubdivision;
            }
            if ($this->filterBlockUrban) {
                $whereCon .= ' and f.lgd_block_mc_code = ' . (int)$this->filterBlockUrban;
            }
            if ($this->filterGpWard) {
                $whereCon .= ' and f.lgd_gp_ward_code = ' . (int)$this->filterGpWard;
            }
        } else {
            // Apply LGD Location session filter
            $selectLgd = session('lgd_session');
            if (! empty($selectLgd['district_id'])) {
                $districtId = (int) Crypt::decryptString($selectLgd['district_id']);
                $whereCon .= ' and f.created_by_dist_code = ' . $districtId;
            }

            if (! empty($selectLgd['block_id'])) {
                $blockId = (int) Crypt::decryptString($selectLgd['block_id']);
                $whereCon .= ' and f.created_by_local_body_code = ' . $blockId;
            }

            if (! empty($selectLgd['subdivision_id'])) {
                $subdivId = (int) Crypt::decryptString($selectLgd['subdivision_id']);
                $whereCon .= ' and f.created_by_local_body_code = ' . $subdivId;
            }
        }

        // Apply search term
        if (! empty(trim($this->search))) {
            $whereCon .= \App\Helpers\Helper::getFamilySearchCondition($this->search, 'f');
        }

        if (strtolower($this->createMode) === 'c') {
            $whereCon .= " and (f.create_mode = 'C' or f.create_mode = 'c')";
        } elseif (strtolower($this->createMode) === 'ay') {
            $districtId = $this->filterDistrict;
            if (empty($districtId)) {
                $selectLgd = session('lgd_session');
                if (! empty($selectLgd['district_id'])) {
                    try {
                        $districtId = (int) Crypt::decryptString($selectLgd['district_id']);
                    } catch (\Exception $e) {
                    }
                }
            }
            if ($districtId) {
                $whereCon .= " AND EXISTS (SELECT 1 FROM cross_check.lb_data_paid_apy as cc WHERE cc.family_id = f.id AND cc.lgd_district_code = " . (int)$districtId . ")";
            } else {
                $whereCon .= " AND EXISTS (SELECT 1 FROM cross_check.lb_data_paid_apy as cc WHERE cc.family_id = f.id)";
            }
        } else {
            $whereCon .= " and (f.create_mode = 'O' or f.create_mode = 'o')";
        }

        $baseSql = "SELECT f.id as family_id, 
            CASE WHEN f.app_serial IS NOT NULL THEN CONCAT(LPAD(f.created_by_dist_code::text, 3, '0'), f.app_serial::text) ELSE f.tmp_application_id::text END as application_id, 
            f.created_at, f.updated_at, f.lgd_district_code, f.lgd_block_mc_code, f.lgd_gp_ward_code, 
            (SELECT fm.member_name FROM dbt_apy.family_members fm WHERE fm.family_id = f.id AND fm.is_hof = true AND fm.is_deleted = false LIMIT 1) as hof_name,
            (SELECT fm.mobile_no FROM dbt_apy.family_members fm WHERE fm.family_id = f.id AND fm.is_hof = true AND fm.is_deleted = false LIMIT 1) as contact_no,
            (SELECT fm.aadhaar_no FROM dbt_apy.family_members fm WHERE fm.family_id = f.id AND fm.is_hof = true AND fm.is_deleted = false LIMIT 1) as hof_aadhaar,
            f.create_mode 
            from dbt_apy.families as f where f.is_deleted = false and f.next_level_role_id <> 0 " . $whereCon;

        $connections = $this->getReadConnections();

        // Count for pagination across active connection(s)
        $countSql = 'SELECT COUNT(1) as total FROM dbt_apy.families as f WHERE f.is_deleted = false AND f.next_level_role_id <> 0 ' . $whereCon;

        $total = 0;
        foreach ($connections as $connection) {
            try {
                $totalResult = DB::connection($connection)->select($countSql);
                $total += ($totalResult[0]->total ?? 0);
            } catch (\Exception $e) {
                Log::error("Error getting count from connection {$connection}: " . $e->getMessage());
            }
        }

        // Paginated results
        $page = method_exists($this, 'getPage') ? $this->getPage() : ($this->page ?? 1);
        $perPage = (int) $this->perPage;
        $offset = ($page - 1) * $perPage;

        if (count($connections) === 1) {
            $sql = $baseSql . " ORDER BY f.created_at ASC LIMIT $perPage OFFSET $offset";
            $items = DB::connection($connections[0])->select($sql);
        } else {
            $fetchLimit = $offset + $perPage;
            $sql = $baseSql . " ORDER BY f.created_at ASC LIMIT $fetchLimit";
            $allItems = collect();
            foreach ($connections as $connection) {
                try {
                    $results = DB::connection($connection)->select($sql);
                    $allItems = $allItems->concat($results);
                } catch (\Exception $e) {
                    Log::error("Error fetching items from connection {$connection}: " . $e->getMessage());
                }
            }
            $items = $allItems->sortBy(function ($item) {
                return $item->created_at ?? '';
            })->slice($offset, $perPage)->values()->all();
        }

        $submissions = new LengthAwarePaginator(
            $items,
            $total,
            $perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );

        return view('livewire.process-application.submitted-applications-list', [
            'submissions' => $submissions,
        ]);
    }

    public function downloadApplication($familyId)
    {
        try {
            $conn = null;
            $family = null;
            $connections = $this->getReadConnections();
            foreach ($connections as $c) {
                $f = DB::connection($c)->table('dbt_apy.families')->where('id', $familyId)->where('is_deleted', false)->first();
                if ($f) {
                    $conn = $c;
                    $family = $f;
                    break;
                }
            }

            if (!$family) {
                $this->dispatch('toastr', ['type' => 'error', 'message' => 'Application not found.']);
                return;
            }

            $members = DB::connection($conn)->table('dbt_apy.family_members')
                ->where('lgd_district_code', $family->lgd_district_code)
                ->where('family_id', $familyId)
                ->where('is_deleted', false)
                ->select(
                    'id',
                    'is_hof',
                    'member_name',
                    'aadhaar_no',
                    'mobile_no',
                    'date_of_birth',
                    'gender',
                    'lgd_district_code',
                    'digital_ration_card_no',
                    'digital_ration_card_type',
                    'has_digital_ration_card',
                    'social_category',
                    'religion',
                    'is_disabled',
                    'disability_percentage',
                    'disability_cert_no',
                    'bank_name',
                    'bank_account_no',
                    'ifsc_code',
                    'epic_no',
                    'assembly_constituency_no',
                    'part_no',
                    'caa_application_status',
                    'caa_application_no',
                    'caa_certificate_no',
                    'sir2026tribunal_status',
                    'sir2026case_details',
                    'has_four_wheeler',
                    'vehicle_count',
                    'vehicle_registration_no',
                    'vehicle_model',
                    'has_health_insurance',
                    'health_insurance_type',
                    'health_insurance_sum_assured',
                    'health_insurance_annual_premium',
                    'insurance_no',
                    'literacy_status',
                    'highest_educational_qualifications',
                    'pays_income_or_professional_tax',
                    'has_pan_card',
                    'relation_with_head_of_family',
                    'applying_for_annapurna_bhandar',
                )
                ->get();
            $hof = collect($members)->firstWhere('is_hof', true);
            $otherMembers = collect($members)->where('is_hof', false)->values()->all();

            $formData = (array) $family;

            $addressData = $this->parseAddress($family->address ?? '');
            $formData = array_merge($formData, $addressData);

            $formData['district_id'] = $family->lgd_district_code ?? null;
            $formData['blockurban'] = (($family->area_type ?? '') === 'URBAN') ? ($family->ulb ?? null) : ($family->lgd_block_mc_code ?? null);
            $formData['gpward'] = $family->lgd_gp_ward_code ?? null;

            if ($hof) {
                $hofData = $this->mapHofData($hof, $family, $conn);
                $formData = array_merge($formData, $hofData);
            }

            $mappedMembers = $this->mapMembersData($otherMembers, $family->lgd_district_code ?? null, $conn);

            // Format Application ID
            $appSerialDisplay = $family->tmp_application_id ?? 'N/A';
            if (!empty($family->app_serial)) {
                $distCodePadded = str_pad($family->created_by_dist_code ?? 0, 3, '0', STR_PAD_LEFT);
                $appSerialDisplay = $distCodePadded . $family->app_serial;
            }

            // Map IDs to Names
            $districtsList = collect($this->getMasterDataArray('districts.js', 'districts'));
            $blocksList = collect(array_merge($this->getMasterDataArray('blocks.js', 'blocks'), $this->getMasterDataArray('ulbs.js', 'ulbs')));
            $gpsList = collect(array_merge($this->getMasterDataArray('gps.js', 'gps'), $this->getMasterDataArray('ulb_wards.js', 'ulb_wards')));
            $assembliesList = collect($this->getMasterDataArray('assemblies.js', 'assemblies'));

            $formData['district_id'] = data_get($districtsList->firstWhere('id', $formData['district_id']), 'text', $formData['district_id']);
            $formData['blockurban'] = data_get($blocksList->firstWhere('id', $formData['blockurban']), 'text', $formData['blockurban']);
            $formData['gpward'] = data_get($gpsList->firstWhere('id', $formData['gpward']), 'text', $formData['gpward']);
            $formData['hof_assembly_constituency'] = data_get($assembliesList->firstWhere('id', $formData['hof_assembly_constituency']), 'text', $formData['hof_assembly_constituency']);

            $payload = \App\Helpers\PdfReceiptHelper::generatePdfPayload($formData, $mappedMembers);

            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.annapurna-application-receipt', [
                'hofHtml' => $payload['hofHtml'],
                'addressHtml' => $payload['addressHtml'],
                'otherDetailsHtml' => $payload['otherDetailsHtml'],
                'members' => $payload['members'],
                'submittedAppId' => $appSerialDisplay,
                'submittedHofName' => $hof->member_name ?? 'N/A',
                'submittedDate' => \Carbon\Carbon::parse($family->created_at)->format('d-M-Y h:i A'),
            ]);

            return response()->streamDownload(function () use ($pdf) {
                echo $pdf->output();
            }, 'Application_Receipt_' . ($family->tmp_application_id ?? $familyId) . '.pdf');
        } catch (\Exception $e) {
            dd($e);
            $this->dispatch('toastr', [
                'type' => 'error',
                'message' => 'Failed to download PDF.',
            ]);
        }
    }

    private function parseAddress($addressStr)
    {
        return \App\Helpers\PdfReceiptHelper::parseAddress($addressStr);
    }

    private function mapHofData($hof, $family, $conn = null)
    {
        $conn = $conn ?? $this->conn;
        $blankToNull = function ($val) {
            return ($val === '' || $val === null) ? null : $val;
        };

        $data = [
            'hof_name' => $blankToNull($hof->member_name ?? null),
            'hof_dob' => $blankToNull($hof->date_of_birth ?? null),
            'hof_gender' => $blankToNull($hof->gender ?? null),
            'hof_aadhaar' => $blankToNull($hof->aadhaar_no ?? null),
            'contact_no' => $blankToNull($hof->mobile_no ?? null),
            'category' => $blankToNull($hof->social_category ?? null),
            'religion' => $blankToNull($hof->religion ?? null),
            'hof_physical_disability' => ($hof->is_disabled ?? false) ? 'Yes' : 'No',
            'hof_physical_disability_percentage' => $blankToNull($hof->disability_percentage ?? null),
            'hof_physical_disability_cert_no' => $blankToNull($hof->disability_cert_no ?? null),
            'hof_applying_for_ay' => ($hof->applying_for_annapurna_bhandar ?? false) ? 'Yes' : 'No',
            'hof_epic_no' => $blankToNull($hof->epic_no ?? null),
            'hof_assembly_constituency' => $blankToNull($hof->assembly_constituency_no ?? null),
            'hof_part_no' => $blankToNull($hof->part_no ?? null),
            'hof_literate_status' => $blankToNull($hof->literacy_status === 'Literate' ? ($hof->highest_educational_qualifications ?? 'Literate') : $hof->literacy_status),
            'pays_tax' => is_null($hof->pays_income_or_professional_tax) ? null : ($hof->pays_income_or_professional_tax ? 'Yes' : 'No'),
            'total_annual_income' => $blankToNull($family->total_annual_family_income ?? null),
            'has_pan_card' => is_null($hof->has_pan_card) ? null : ($hof->has_pan_card ? 'Yes' : 'No'),
            'hof_pan_no' => $blankToNull($hof->pan_no ?? null),
            'has_pucca_rooms' => ($hof->has_three_pucca_rooms ?? false) ? 'Yes' : 'No',
            'owns_land' => ($hof->owns_land ?? false) ? 'Yes' : 'No',
            'land_size_decimals' => $blankToNull($hof->landholding_size_decimals ?? null),
            'owns_4_wheeler' => ($hof->has_four_wheeler ?? false) ? 'Yes' : 'No',
            'num_vehicles' => $blankToNull($hof->vehicle_count ?? null),
            'has_health_insurance' => ($hof->has_health_insurance ?? false) ? 'Yes' : 'No',
            'health_insurance_type' => $blankToNull($hof->health_insurance_type ?? null),
            'swasthya_sathi_urn' => $blankToNull($hof->insurance_no ?? null),
            'has_digital_ration_card' => ($hof->has_digital_ration_card || !empty($hof->digital_ration_card_no)) ? 'Yes' : 'No',
            'ration_card_type' => $blankToNull($hof->digital_ration_card_type ?? null),
            'hof_ration_card_id' => $blankToNull($hof->digital_ration_card_no ?? null),
            'has_constitutional_post' => ($hof->holds_constitutional_post ?? false) ? 'Yes' : 'No',
            'has_gst_reg' => ($hof->is_registered_gst ?? false) ? 'Yes' : 'No',
            'gstin' => $blankToNull($hof->gstin ?? null),
            'hof_caa_applied' => (! empty($hof->caa_application_status) && $hof->caa_application_status !== 'Not Applicable') ? 'Yes' : 'No',
            'hof_sir_tribunal_pending' => in_array($hof->sir2026tribunal_status ?? '', ['Yes', 'No', 'Not Applicable']) ? $hof->sir2026tribunal_status : null,
            'hof_employment_nature' => '—',
            'hof_dbt_benefits' => 'No',
        ];

        $hofEmp = DB::connection($conn)->table('dbt_apy.member_employment_natures')
            ->where('lgd_district_code', $family->lgd_district_code)
            ->where('family_member_id', $hof->id)
            ->where('is_deleted', false)
            ->select(
                'family_member_id',
                'government_sector',
                'private_sector',
                'formal_self_employed',
                'part_time',
                'informal_self_employed',
                'migrant_labourer',
                'unemployed',
                'others'
            )
            ->first();
        $natures = [];
        if ($hofEmp) {
            $empNatureCols = [
                'government_sector' => 'Government Sector',
                'private_sector' => 'Salaried in Private',
                'formal_self_employed' => 'Formal Sector Self-Employed',
                'part_time' => 'Part-time job',
                'informal_self_employed' => 'Informal Sector Self-Employed',
                'migrant_labourer' => 'Migrant Labourer',
                'unemployed' => 'Unemployed',
                'others' => 'Others',
            ];
            foreach ($empNatureCols as $col => $label) {
                if (! empty($hofEmp->$col ?? null)) {
                    $natures[] = $label;
                }
            }
        }
        if (!empty($natures)) {
            $data['hof_employment_nature'] = implode(', ', $natures);
        }

        $hofSchemesRaw = DB::connection($conn)->table('dbt_apy.member_govt_schemes')
            ->where('lgd_district_code', $family->lgd_district_code)
            ->where('family_member_id', $hof->id)
            ->where('is_deleted', 0)
            ->get(['scheme_name', 'opt_out']);

        if ($hofSchemesRaw->isNotEmpty()) {
            $schemesArr = [];
            foreach ($hofSchemesRaw as $hs) {
                if (! empty($hs->scheme_name ?? null)) {
                    $optOutStr = ($hs->opt_out ?? false) ? 'Yes' : 'No';
                    $schemesArr[] = ($hs->scheme_name ?? '') . ' (Opt-out: ' . $optOutStr . ')';
                }
            }
            if (!empty($schemesArr)) {
                $numbered = [];
                foreach ($schemesArr as $idx => $s) {
                    $numbered[] = ($idx + 1) . '. ' . $s;
                }
                $data['hof_dbt_benefits'] = "Yes\n" . implode("\n", $numbered);
                $data['hof_has_dbt_benefits'] = 'Yes';
            }
        }

        $vehiclesArr = [];
        if (!empty($hof->vehicle_registration_no)) {
            $regNos = json_decode($hof->vehicle_registration_no, true);
            if (is_array($regNos)) {
                foreach ($regNos as $reg) {
                    $vehiclesArr[] = ['reg_no' => $reg];
                }
            }
        }
        $data['vehicles'] = $vehiclesArr;

        return $data;
    }

    private function mapMembersData($otherMembers, $districtCode = null, $conn = null)
    {
        $conn = $conn ?? $this->conn;
        $memberIds = collect($otherMembers)->pluck('id')->toArray();

        $allMemberEmp = collect();
        $allMemberSchemes = collect();

        if (!empty($memberIds)) {
            $empQuery = DB::connection($conn)->table('dbt_apy.member_employment_natures');
            if ($districtCode) {
                $empQuery->where('lgd_district_code', $districtCode);
            }
            $allMemberEmp = $empQuery->where(function ($q) use ($memberIds) {
                $first = true;
                foreach ($memberIds as $mId) {
                    if ($first) {
                        $q->where('family_member_id', $mId);
                        $first = false;
                    } else {
                        $q->orWhere('family_member_id', $mId);
                    }
                }
            })
                ->where('is_deleted', false)
                ->select(
                    'family_member_id',
                    'government_sector',
                    'private_sector',
                    'formal_self_employed',
                    'part_time',
                    'informal_self_employed',
                    'migrant_labourer',
                    'unemployed',
                    'others'
                )
                ->get()
                ->keyBy('family_member_id');

            $schemesQuery = DB::connection($conn)->table('dbt_apy.member_govt_schemes');
            if ($districtCode) {
                $schemesQuery->where('lgd_district_code', $districtCode);
            }
            $allMemberSchemes = $schemesQuery->where(function ($q) use ($memberIds) {
                $first = true;
                foreach ($memberIds as $mId) {
                    if ($first) {
                        $q->where('family_member_id', $mId);
                        $first = false;
                    } else {
                        $q->orWhere('family_member_id', $mId);
                    }
                }
            })
                ->where('is_deleted', false)
                ->select('family_member_id', 'scheme_name', 'opt_out')
                ->get()
                ->groupBy('family_member_id');
        }

        $blankToNull = function ($val) {
            return ($val === '' || $val === null) ? null : $val;
        };

        $mappedMembers = [];
        foreach ($otherMembers as $m) {
            $mStructure = [
                'name' => $blankToNull($m->member_name ?? null),
                'relation' => $blankToNull($m->relation_with_head_of_family ?? null),
                'dob' => $blankToNull($m->date_of_birth ?? null),
                'gender' => $blankToNull($m->gender ?? null),
                'aadhaar' => $blankToNull($m->aadhaar_no ?? null),
                'contact_no' => $blankToNull($m->mobile_no ?? null),
                'applying_for_ay' => ($m->applying_for_annapurna_bhandar ?? false) ? 'Yes' : 'No',
                'category' => $blankToNull($m->social_category ?? null),
                'religion' => $blankToNull($m->religion ?? null),
                'epic_no' => $blankToNull($m->epic_no ?? null),
                'physical_disability' => ($m->is_disabled ?? false) ? 'Yes' : 'No',
                'physical_disability_percentage' => $blankToNull($m->disability_percentage ?? null),
                'physical_disability_cert_no' => $blankToNull($m->disability_cert_no ?? null),
                'has_digital_ration_card' => ($m->has_digital_ration_card || !empty($m->digital_ration_card_no)) ? 'Yes' : 'No',
                'ration_card_no' => $blankToNull($m->digital_ration_card_no ?? null),
                'ration_card_type' => $blankToNull($m->digital_ration_card_type ?? null),
                'has_health_insurance' => ($m->has_health_insurance ?? false) ? 'Yes' : 'No',
                'health_insurance_type' => $blankToNull($m->health_insurance_type ?? null),
                'swasthya_sathi_urn' => $blankToNull($m->insurance_no ?? null),
                'member_type' => ($m->is_child ?? false) ? 'child' : 'adult',
                'has_pan_card' => is_null($m->has_pan_card) ? null : ($m->has_pan_card ? 'Yes' : 'No'),
                'pan_name' => $blankToNull($m->pan_name ?? null),
                'pan_no' => $blankToNull($m->pan_no ?? null),
                'literate_status' => $blankToNull($m->literacy_status === 'Literate' ? ($m->highest_educational_qualifications ?? 'Literate') : $m->literacy_status),
                'highest_qualification' => $blankToNull($m->highest_educational_qualifications ?? null),
                'caa_applied' => (! empty($m->caa_application_status) && $m->caa_application_status !== 'Not Applicable') ? 'Yes' : 'No',
                'sir_tribunal_pending' => in_array($m->sir2026tribunal_status ?? '', ['Yes', 'No', 'Not Applicable']) ? $m->sir2026tribunal_status : null,
                'school_grade' => $blankToNull($m->school_grade ?? null),
                'school_name' => $blankToNull($m->school_name ?? null),
                'school_type' => $blankToNull($m->school_type ?? null),
                'vaccination_status' => $blankToNull($m->vaccination_status ?? null),
                'employment_nature' => '—',
                'dbt_benefits' => 'No',
            ];

            // Member employment nature
            $mEmp = $allMemberEmp->get($m->id);
            $natures = [];
            if ($mEmp) {
                $empNatureCols = [
                    'government_sector' => 'Government Sector',
                    'private_sector' => 'Salaried in Private',
                    'formal_self_employed' => 'Formal Sector Self-Employed',
                    'part_time' => 'Part-time job',
                    'informal_self_employed' => 'Informal Sector Self-Employed',
                    'migrant_labourer' => 'Migrant Labourer',
                    'unemployed' => 'Unemployed',
                    'others' => 'Others',
                ];
                foreach ($empNatureCols as $col => $label) {
                    if (! empty($mEmp->$col ?? null)) {
                        $natures[] = $label;
                    }
                }
            }
            if (!empty($natures)) {
                $mStructure['employment_nature'] = implode(', ', $natures);
            }
            // Member Govt schemes / DBT
            $mSchemes = $allMemberSchemes->get($m->id);
            if ($mSchemes && $mSchemes->isNotEmpty()) {
                $schemesArr = [];
                foreach ($mSchemes as $ms) {
                    if (! empty($ms->scheme_name ?? null)) {
                        $optOutStr = ($ms->opt_out ?? false) ? 'Yes' : 'No';
                        $schemesArr[] = ($ms->scheme_name ?? '') . ' (Opt-out: ' . $optOutStr . ')';
                    }
                }
                if (!empty($schemesArr)) {
                    $numbered = [];
                    foreach ($schemesArr as $idx => $s) {
                        $numbered[] = ($idx + 1) . '. ' . $s;
                    }
                    $mStructure['dbt_benefits'] = "Yes\n" . implode("\n", $numbered);
                    $mStructure['has_dbt_benefits'] = 'Yes';
                }
            }

            $mappedMembers[] = $mStructure;
        }
        return $mappedMembers;
    }

    public function edit($familyId)
    {
        try {
            $connections = $this->getReadConnections();
            $family = null;
            foreach ($connections as $c) {
                $f = DB::connection($c)->table('dbt_apy.families')
                    ->where('id', $familyId)
                    ->select('id', 'tmp_application_id', 'total_family_members', 'is_agreed', 'lgd_district_code', 'lgd_block_mc_code', 'lgd_gp_ward_code', 'address', 'no_of_illiterate_adults', 'no_of_literate_adults', 'total_annual_family_income', 'area_type', 'ulb', 'lifting_monthly_ration', 'next_level_role_id')
                    ->first();
                if ($f) {
                    $family = $f;
                    break;
                }
            }

            if (!$family || $family->next_level_role_id != 10) {
                $this->dispatch('toastr', ['type' => 'error', 'message' => 'Application not found.']);
                return;
            }
            // Explicitly clear editing flags to force AnnapurnaYojanaFormEdit to load fresh from the DB
            session()->forget('annapurna_is_draft_editing');
            session()->forget('annapurna_is_enquiry_editing');

            $appId = $family->tmp_application_id ? $family->tmp_application_id : $familyId;
            $dId = $family->lgd_district_code ?? '';

            return redirect()->to(route('form-edit') . '?app_id=' . urlencode(Crypt::encryptString($appId)) . '&d_id=' . urlencode(Crypt::encryptString($dId)));
        } catch (\Exception $e) {
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Failed to initiate edit.']);
        }
    }
}

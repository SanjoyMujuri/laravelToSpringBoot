<?php

namespace App\Livewire\MisReport;

use App\Facades\ZoneDB;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Livewire\Component;
use Livewire\WithPagination;

class AYBenListing extends Component
{
    use WithPagination;

    public $search = '';
    public $perPage = 10;

    // LGD Filter values received from FilterLgdMaster
    public $filterDistrictId    = null;
    public $filterRuralUrban    = null;
    public $filterSubdivisionId = null;
    public $filterBlockurban    = null;
    public $filterGpWard        = null;

    public $district_id;
    public $subdivision_id;
    public $blockurban;
    public $rural_urban;

    // Maps for address display
    public $districtsMap = [];
    public $blocksMap    = [];
    public $gpsMap       = [];
    public $select_lgd   = [];

    public $expandedFamilyId = null;
    public $familyMembers    = [];

    public $unmaskedFamilyAadhaars = [];

    protected $conn;

    protected $listeners = [
        'filtersApplied' => 'applyLgdFilters',
    ];

    public function applyLgdFilters($filters)
    {
        $this->filterDistrictId    = $filters['district_id']    ?? null;
        $this->filterRuralUrban    = $filters['rural_urban']    ?? null;
        $this->filterSubdivisionId = $filters['subdivision_id'] ?? null;
        $this->filterBlockurban    = $filters['blockurban']     ?? null;
        $this->filterGpWard        = $filters['gp_ward']        ?? null;

        $effectiveDistrictId = $this->filterDistrictId ?? $this->district_id;
        try {
            if ($effectiveDistrictId) {
                $this->conn = ZoneDB::getReadConnection((int) $effectiveDistrictId);
            } else {
                $this->conn = ZoneDB::getReadConnection();
            }
        } catch (\Exception $e) {
            $this->conn = config('zone_database.zones.' . config('zone_database.default_zone', 'zone1') . '.zone_read', 'pgsql');
        }

        $this->resetPage();
        $this->dispatch('hideLoader');
    }

    public function toggleFamilyMembers($familyId, $lgdDistrictCode = null)
    {
        if ($this->expandedFamilyId === $familyId) {
            $this->expandedFamilyId = null;
            $this->familyMembers = [];
        } else {
            $this->expandedFamilyId = $familyId;
            $query = DB::connection($this->conn)
                ->table('dbt_apy.family_members')
                ->where('family_id', $familyId)
                ->where('is_deleted', false);

            if (!empty($lgdDistrictCode)) {
                $query->where('lgd_district_code', $lgdDistrictCode);
            }

            $this->familyMembers = json_decode(json_encode($query
                ->select('fm.id', 'fm.member_name', 'fm.relation_with_head_of_family', 'fm.aadhaar_no', 'fm.mobile_no', 'fd.created_by_dist_code', 'fm.family_serial', 'fd.app_serial')
                ->get()), true);
        }
        $this->dispatch('hideLoader');
    }

    public function toggleFamilyAadhaar($id)
    {
        if (in_array($id, $this->unmaskedFamilyAadhaars)) {
            $this->unmaskedFamilyAadhaars = array_values(array_diff($this->unmaskedFamilyAadhaars, [$id]));
        } else {
            $this->unmaskedFamilyAadhaars[] = $id;
        }
    }

    public function boot()
    {
        $effectiveDistrictId = $this->filterDistrictId ?? $this->district_id;
        try {
            if ($effectiveDistrictId) {
                $this->conn = ZoneDB::getReadConnection((int) $effectiveDistrictId);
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
        $select_lgd = session('lgd_session');
        if (!empty($select_lgd['district_id'])) {
            $this->district_id = (int) Crypt::decryptString($select_lgd['district_id']);
        }

        if (!empty($select_lgd['block_id'])) {
            $this->blockurban  = (int) Crypt::decryptString($select_lgd['block_id']);
            $this->rural_urban = 2;
        }

        if (!empty($select_lgd['subdivision_id'])) {
            $this->subdivision_id = (int) Crypt::decryptString($select_lgd['subdivision_id']);
            $this->rural_urban    = 1;
        }
    }

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function updatedPerPage()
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
            Log::error('Error loading locations map: ' . $e->getMessage());
        }
    }

    public function render()
    {
        // Prefer the filter panel value; fall back to mount()-provided value
        $effectiveDistrictId = $this->filterDistrictId ?? $this->district_id;

        if (!empty($effectiveDistrictId)) {
            $whereCon = 't.lgd_district_code = ' . (int)$effectiveDistrictId;
        } else {
            $whereCon = '1=0';
        }

        // Block / Municipality
        $effectiveBlockurban = $this->filterBlockurban ?? $this->blockurban;
        if (!empty($effectiveBlockurban)) {
            $whereCon .= ' and t.lgd_block_mc_code = ' . (int)$effectiveBlockurban;
        }

        // Subdivision
        $effectiveSubdivision = $this->filterSubdivisionId ?? $this->subdivision_id;
        if (empty($effectiveBlockurban) && !empty($effectiveSubdivision)) {
            $whereCon .= ' and t.lgd_block_mc_code = ' . (int)$effectiveSubdivision;
        }

        // Optional GP / Ward filter
        if (!empty($this->filterGpWard)) {
            $whereCon .= ' and t.lgd_gp_ward_code = ' . (int)$this->filterGpWard;
        }

        if (! empty(trim($this->search))) {
            $searchValue = trim($this->search);
            $searchTerm = strtolower($searchValue);
            $numWhere = [];

            if (preg_match('/^\d+$/', $searchTerm)) {
                $numWhere[] = "trim(t.aadhaar_no) = '" . addslashes(trim($searchTerm)) . "'";
            } else {
                $numWhere[] = "LOWER(t.ben_name) ILIKE '%" . addslashes(trim($searchTerm)) . "%'";
            }

            $whereCon .= " and (" . implode(' OR ', $numWhere) . ")";
        }

        $baseSql = "SELECT t.id, t.family_id, t.member_id, t.ben_name, t.ben_aadhaar,
            t.payment_status, t.lgd_block_mc_code, t.lgd_gp_ward_code,
            t.is_hof, t.member_name, t.gender, t.applying_for_annapurna_bhandar,
            t.date_of_birth, t.mobile_no, t.aadhaar_no, t.create_mode,
            t.lgd_district_code, t.ben_district_code
            FROM cross_check.lb_data_paid_apy AS t
            WHERE t.aadhaar_no IS NOT NULL AND " . $whereCon;
        $countSql = "SELECT COUNT(1) as total FROM cross_check.lb_data_paid_apy AS t WHERE t.aadhaar_no IS NOT NULL AND " . $whereCon;
        $totalResult = DB::connection($this->conn)->select($countSql);
        $total = $totalResult[0]->total ?? 0;

        $page = method_exists($this, 'getPage') ? $this->getPage() : ($this->page ?? 1);
        $perPage = $this->perPage;
        $offset = ($page - 1) * $perPage;

        $sql = $baseSql . " ORDER BY t.id DESC LIMIT $perPage OFFSET $offset";
        $items = DB::connection($this->conn)->select($sql);

        $beneficiaries = new LengthAwarePaginator(
            $items,
            $total,
            $perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );

        return view('livewire.mis-report.a-y-ben-listing', [
            'beneficiaries' => $beneficiaries,
        ]);
    }

    public function downloadApplication($familyId)
    {
        try {
            $family = DB::connection($this->conn)->table('dbt_apy.families')->where('id', $familyId)->where('is_deleted', false)->first();
            if (!$family) {
                $this->dispatch('toastr', ['type' => 'error', 'message' => 'Application not found.']);
                return;
            }

            $members = DB::connection($this->conn)->table('dbt_apy.family_members')->where('family_id', $familyId)->where('is_deleted', false)->get();
            $hof = collect($members)->firstWhere('is_hof', true);
            $otherMembers = collect($members)->where('is_hof', false)->values()->all();

            $formData = (array) $family;

            $addressData = $this->parseAddress($family->address ?? '');
            $formData = array_merge($formData, $addressData);

            $formData['district_id'] = $family->lgd_district_code ?? null;
            $formData['blockurban'] = (($family->area_type ?? '') === 'URBAN') ? ($family->ulb ?? null) : ($family->lgd_block_mc_code ?? null);
            $formData['gpward'] = $family->lgd_gp_ward_code ?? null;

            if ($hof) {
                $hofData = $this->mapHofData($hof, $family);
                $formData = array_merge($formData, $hofData);
            }

            $mappedMembers = $this->mapMembersData($otherMembers);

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

            $formData['district_id'] = $districtsList->firstWhere('id', $formData['district_id'])['text'] ?? $formData['district_id'];
            $formData['blockurban'] = $blocksList->firstWhere('id', $formData['blockurban'])['text'] ?? $formData['blockurban'];
            $formData['gpward'] = $gpsList->firstWhere('id', $formData['gpward'])['text'] ?? $formData['gpward'];
            $formData['hof_assembly_constituency'] = $assembliesList->firstWhere('id', $formData['hof_assembly_constituency'])['text'] ?? $formData['hof_assembly_constituency'];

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

    private function mapHofData($hof, $family)
    {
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

        $hofEmp = DB::connection($this->conn)->table('dbt_apy.member_employment_natures')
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
                if (!empty($hofEmp->$col)) $natures[] = $label;
            }
        }
        if (!empty($natures)) {
            $data['hof_employment_nature'] = implode(', ', $natures);
        }

        $hofSchemesRaw = DB::connection($this->conn)->table('dbt_apy.member_govt_schemes')
            ->where('family_member_id', $hof->id)
            ->where('is_deleted', 0)
            ->get(['scheme_name', 'opt_out']);

        if ($hofSchemesRaw->isNotEmpty()) {
            $schemesArr = [];
            foreach ($hofSchemesRaw as $hs) {
                if (!empty($hs->scheme_name)) {
                    $optOutStr = (filter_var($hs->opt_out, FILTER_VALIDATE_BOOLEAN) || strtolower(trim($hs->opt_out ?? '')) === 'yes') ? 'Yes' : 'No';
                    $schemesArr[] = $hs->scheme_name . ' (Opt-out: ' . $optOutStr . ')';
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

    private function mapMembersData($otherMembers)
    {
        $memberIds = collect($otherMembers)->pluck('id')->toArray();

        $allMemberEmp = collect();
        $allMemberSchemes = collect();

        if (!empty($memberIds)) {
            $allMemberEmp = DB::connection($this->conn)->table('dbt_apy.member_employment_natures')
                ->whereIn('family_member_id', $memberIds)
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

            $allMemberSchemes = DB::connection($this->conn)->table('dbt_apy.member_govt_schemes')
                ->whereIn('family_member_id', $memberIds)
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
                    if (!empty($mEmp->$col)) $natures[] = $label;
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
                    if (!empty($ms->scheme_name)) {
                        $optOutStr = (filter_var($ms->opt_out, FILTER_VALIDATE_BOOLEAN) || strtolower(trim($ms->opt_out ?? '')) === 'yes') ? 'Yes' : 'No';
                        $schemesArr[] = $ms->scheme_name . ' (Opt-out: ' . $optOutStr . ')';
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
}

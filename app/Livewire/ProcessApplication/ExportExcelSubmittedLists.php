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

class ExportExcelSubmittedLists extends Component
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
                $this->conn = ZoneDB::getReadConnection($this->filterDistrict);
            } else {
                $this->conn = ZoneDB::getReadConnection();
            }
        } catch (\Exception $e) {
            $this->conn = config('zone_database.zones.' . config('zone_database.default_zone', 'zone1') . '.zone_read', 'pgsql');
        }

        $this->resetPage();
    }

    public function toggleFamilyMembers($familyId)
    {
        if ($this->expandedFamilyId === $familyId) {
            $this->expandedFamilyId = null;
            $this->familyMembers = [];
        } else {
            $this->expandedFamilyId = $familyId;
            $this->familyMembers = json_decode(json_encode(DB::connection($this->conn)
                ->table('dbt_apy.family_members')
                ->where('family_id', $familyId)
                ->where('is_deleted', false)
                ->where('is_hof', false)
                ->select('member_name', 'relation_with_head_of_family', 'aadhaar_no', 'mobile_no')
                ->get()), true);
        }
    }

    public function boot()
    {
        try {
            if ($this->filterDistrict) {
                $this->conn = ZoneDB::getReadConnection($this->filterDistrict);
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
        $filePath = public_path('js/master-data/'.$filename);
        if (! file_exists($filePath)) {
            $filePath = base_path('public/js/master-data/'.$filename);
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
            Log::error('Error loading locations map: '.$e->getMessage());
        }
    }

    private function buildWhereCondition()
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
                $whereCon .= ' and f.created_by_dist_code = '.$districtId;
            }

            if (! empty($selectLgd['block_id'])) {
                $blockId = (int) Crypt::decryptString($selectLgd['block_id']);
                $whereCon .= ' and f.created_by_local_body_code = '.$blockId;
            }

            if (! empty($selectLgd['subdivision_id'])) {
                $subdivId = (int) Crypt::decryptString($selectLgd['subdivision_id']);
                $whereCon .= ' and f.created_by_local_body_code = '.$subdivId;
            }
        }

        // Apply search term
        if (! empty(trim($this->search))) {
            $searchValue = trim($this->search);
            $length = strlen($searchValue);

            if (is_numeric($searchValue)) {
                $numWhere = [];
                if ($length === 10) {
                    $numWhere[] = "fm.mobile_no = '".addslashes($searchValue)."'";
                }
                if ($length === 12) {
                    // $numWhere[] = "fm.aadhaar_no = '".addslashes($searchValue)."'";
                        $numWhere[] = "trim(fm.aadhaar_no) = '" . addslashes(trim($searchValue)) . "'";
                }
                $numWhere[] = "CONCAT(LPAD(f.created_by_dist_code::text, 3, '0'), f.app_serial::text) = '".addslashes($searchValue)."'";
                $numWhere[] = "f.app_serial::text = '".addslashes($searchValue)."'";
                
                $whereCon .= " and (" . implode(' OR ', $numWhere) . ")";
            } else {
                $searchTerm = strtolower($searchValue);
                $whereCon .= " and LOWER(fm.member_name) LIKE '%".addslashes($searchTerm)."%'";
            }
        }

        if (strtolower($this->createMode) === 'c') {
            $whereCon .= " and (f.create_mode = 'C' or f.create_mode = 'c')";
        } else {
            $whereCon .= " and (f.create_mode = 'O' or f.create_mode = 'o')";
        }

        return $whereCon;
    }

    public function render()
    {
        $whereCon = $this->buildWhereCondition();


        $baseSql = "SELECT f.id as family_id, 
            CASE WHEN f.app_serial IS NOT NULL THEN CONCAT(LPAD(f.created_by_dist_code::text, 3, '0'), f.app_serial::text) ELSE f.tmp_application_id::text END as application_id, 
            f.created_at, f.updated_at, f.lgd_district_code, f.lgd_block_mc_code, f.lgd_gp_ward_code, fm.member_name as hof_name, fm.mobile_no as contact_no, fm.aadhaar_no as hof_aadhaar, f.create_mode 
            from dbt_apy.families as f inner join dbt_apy.family_members as fm on fm.family_id = f.id where fm.is_hof = true and fm.is_deleted = false  and f.next_level_role_id = 10 ".$whereCon;

        // Count for pagination
        $countSql = 'SELECT COUNT(1) as total FROM dbt_apy.families as f inner join dbt_apy.family_members as fm on fm.family_id = f.id where fm.is_hof = true and fm.is_deleted = false  and f.next_level_role_id = 10 '.$whereCon;
        $totalResult = DB::connection($this->conn)->select($countSql);
        $total = $totalResult[0]->total ?? 0;

        // Paginated results
        $page = method_exists($this, 'getPage') ? $this->getPage() : ($this->page ?? 1);
        $perPage = $this->perPage;
        $offset = ($page - 1) * $perPage;

        $sql = $baseSql." ORDER BY f.created_at ASC LIMIT $perPage OFFSET $offset";
        $items = DB::connection($this->conn)->select($sql);

        $submissions = new LengthAwarePaginator(
            $items,
            $total,
            $perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );

        return view('livewire.process-application.export-excel-submitted-lists', [
            'submissions' => $submissions,
            // 'conn' => $this->conn,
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

            $mappedMembers = $this->mapMembersData($otherMembers, $family->lgd_district_code ?? null);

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
            }, 'Application_Receipt_'.($family->tmp_application_id ?? $familyId).'.pdf');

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
        $blankToNull = function($val) {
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
                if (! empty($hofEmp->$col ?? null)) {
                    $natures[] = $label;
                }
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

    private function mapMembersData($otherMembers, $districtCode = null)
    {
        $memberIds = collect($otherMembers)->pluck('id')->toArray();
        
        $allMemberEmp = collect();
        $allMemberSchemes = collect();
        
        if (!empty($memberIds)) {
            $empQuery = DB::connection($this->conn)->table('dbt_apy.member_employment_natures');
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

            $schemesQuery = DB::connection($this->conn)->table('dbt_apy.member_govt_schemes');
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

        $blankToNull = function($val) {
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

    public function edit($familyId)
    {
        try {
            $family = DB::connection($this->conn)->table('dbt_apy.families')
                ->select('tmp_application_id', 'lgd_district_code', 'next_level_role_id')
                ->where('id', $familyId)
                ->first();

            if (! $family || $family->next_level_role_id != 10) {
                $this->dispatch('toastr', ['type' => 'error', 'message' => 'Application not found.']);

                return;
            }

            // Explicitly clear editing flags to force AnnapurnaYojanaFormEdit to load fresh from the DB
            session()->forget('annapurna_is_draft_editing');
            session()->forget('annapurna_is_enquiry_editing');

            $appId = $family->tmp_application_id ? $family->tmp_application_id : $familyId;
            $dId = $family->lgd_district_code ?? '';

            return redirect()->to(route('form-edit').'?app_id='.urlencode(Crypt::encryptString($appId)).'&d_id='.urlencode(Crypt::encryptString($dId)));
        } catch (\Exception $e) {
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Failed to initiate edit.']);
        }
    }

    public function exportExcel()
    {
        $whereCon = $this->buildWhereCondition();

        $baseSql = "SELECT f.id as family_id, 
            CASE WHEN f.app_serial IS NOT NULL THEN CONCAT(LPAD(f.created_by_dist_code::text, 3, '0'), f.app_serial::text) ELSE f.tmp_application_id::text END as application_id, 
            f.created_at, f.updated_at, f.lgd_district_code, f.lgd_block_mc_code, f.lgd_gp_ward_code, fm.member_name as hof_name, fm.mobile_no as contact_no, fm.aadhaar_no as hof_aadhaar, f.create_mode 
            from dbt_apy.families as f inner join dbt_apy.family_members as fm on fm.family_id = f.id where fm.is_hof = true and fm.is_deleted = false  and f.next_level_role_id = 10 ".$whereCon;

        $sql = $baseSql." ORDER BY f.created_at ASC";
        $items = \Illuminate\Support\Facades\DB::connection($this->conn)->select($sql);

        $exportData = [];
        foreach ($items as $item) {
            $location = '';
            if (isset($this->districtsMap[$item->lgd_district_code])) {
                $location .= $this->districtsMap[$item->lgd_district_code];
            }
            $subLoc = [];
            if (isset($this->blocksMap[$item->lgd_block_mc_code])) {
                $subLoc[] = $this->blocksMap[$item->lgd_block_mc_code];
            }
            if (isset($this->gpsMap[$item->lgd_gp_ward_code])) {
                $subLoc[] = $this->gpsMap[$item->lgd_gp_ward_code];
            }
            if (!empty($subLoc)) {
                $location .= "\n" . implode(' - ', $subLoc);
            }

            $exportData[] = [
                'Head of Family' => $item->hof_name . "\nID: " . $item->application_id,
                'Aadhaar No' => $item->hof_aadhaar ? 'XXXX - XXXX - ' . substr($item->hof_aadhaar, -4) : 'N/A',
                'Mobile No' => $item->contact_no ?: 'N/A',
                'Location' => $location ?: 'N/A',
                'Application Type' => strtolower($item->create_mode ?? 'o') === 'c' ? 'Citizen' : 'Office',
                'Submission Date' => \Carbon\Carbon::parse($item->updated_at ?? $item->created_at)->format('d M Y, h:i A'),
            ];
        }

        $headings = [
            'Head of Family',
            'Aadhaar No',
            'Mobile No',
            'Location',
            'Application Type',
            'Submission Date',
        ];

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\DynamicTableExport(collect($exportData), $headings), 
            'Submitted_Applications_' . date('Y_m_d_H_i_s') . '.xlsx'
        );
    }
}

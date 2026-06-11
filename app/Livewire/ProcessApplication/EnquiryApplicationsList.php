<?php

namespace App\Livewire\ProcessApplication;

use App\Facades\ZoneDB;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\WithFileUploads;

class EnquiryApplicationsList extends Component
{
    use WithPagination, WithFileUploads;

    public $search = '';

    public $createMode = 'o';

    public $perPage = 10;

    // Location names mapping
    public $districtsMap = [];

    public $blocksMap = [];

    public $gpsMap = [];

    public $expandedFamilyId = null;

    public $familyMembers = [];

    public $revertRemark = '';
    public $revertReasonId = '';
    public array $reasons = [];
    public $revertFamilyId = null;
    public $revertModalOpen = false;

    // File Upload properties
    public $singleDocument;
    public $showUploadModal = false;
    public $currentDocId = null;
    public $currentDocMinSize = '';
    public $currentDocMaxSize = '';
    public $currentDocExtensions = '';
    public $uploadedDocuments = [];

    protected $conn;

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
        $this->conn = ZoneDB::getReadConnection();
    }

    public $revertDocName = '';
    public $revertDocMaxSizeStr = '';
    public $revertDocExtensionsStr = '';

    public function mount()
    {
        $this->loadLocationMaps();
        // Hardcoded reasons as requested
        $this->reasons = [
            '1' => 'Incomplete documents',
            '2' => 'Invalid Aadhaar or Bank details',
            '3' => 'Age Criteria mismatch',
            '4' => 'Duplicate Application',
            '5' => 'Others'
        ];
        
        $this->loadRevertDocumentInfo();
    }

    protected function loadRevertDocumentInfo()
    {
        try {
            $path = public_path('js/document-master.json');
            if (!file_exists($path)) {
                $path = base_path('public/js/document-master.json');
            }
            if (file_exists($path)) {
                $docs = json_decode(file_get_contents($path), true);
                if (is_array($docs)) {
                    foreach ($docs as $doc) {
                        if (isset($doc['doc_type_id']) && $doc['doc_type_id'] == 124) {
                            $this->revertDocName = $doc['doc_name'] ?? 'Upload Support Document';
                            if (isset($doc['maxSize'])) {
                                $this->revertDocMaxSizeStr = ($doc['maxSize'] >= 1024) 
                                    ? ($doc['maxSize'] / 1024) . 'MB' 
                                    : $doc['maxSize'] . 'KB';
                            }
                            $this->revertDocExtensionsStr = $doc['displayExtensions'] ?? 'JPG, PNG, PDF, JPEG';
                            break;
                        }
                    }
                }
            }
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Error loading document-master.json: '.$e->getMessage());
        }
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

    public function render()
    {
        $whereCon = '';
        // Apply LGD Location session filter
        $selectLgd = session('lgd_session');
        if (! empty($selectLgd['district_id'])) {
            $districtId = (int) Crypt::decryptString($selectLgd['district_id']);
            $whereCon .= ' and f.created_by_dist_code = '.$districtId;
            // $query->where('f.created_by_dist_code', $districtId);
        }

        if (! empty($selectLgd['block_id'])) {
            $blockId = (int) Crypt::decryptString($selectLgd['block_id']);
            $whereCon .= ' and f.created_by_local_body_code = '.$blockId;
            // $query->where('f.created_by_local_body_code', $blockId);
        }

        if (! empty($selectLgd['subdivision_id'])) {
            $subdivId = (int) Crypt::decryptString($selectLgd['subdivision_id']);
            $whereCon .= ' and f.created_by_local_body_code = '.$subdivId;
            // $query->where('f.created_by_local_body_code', $subdivId);
        }

        // Apply search term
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
                    $numWhere[] = "fm.aadhaar_no = '".addslashes($searchValue)."'";
                }
                $numWhere[] = "CONCAT(LPAD(f.created_by_dist_code::text, 3, '0'), f.app_serial::text) = '".addslashes($searchValue)."'";
                $numWhere[] = "f.app_serial::text = '".addslashes($searchValue)."'";
                
                $whereCon .= " and (" . implode(' OR ', $numWhere) . ")";
            } else {
                $searchTerm = strtolower($searchValue);
                $whereCon .= " and LOWER(fm.member_name) LIKE '%".addslashes($searchTerm)."%'";
            }
        }

        // Apply Create Mode Filter
        if (strtolower($this->createMode) === 'o') {
            $whereCon .= " and (f.create_mode = 'O' or f.create_mode = 'o')";
            $roleId = 11;
        } else {
            $whereCon .= " and (f.create_mode = 'C' or f.create_mode = 'c')";
            $roleId = 10;
        }

        $baseSql = "SELECT f.id as family_id, f.create_mode, 
            CASE WHEN f.app_serial IS NOT NULL THEN CONCAT(LPAD(f.created_by_dist_code::text, 3, '0'), f.app_serial::text) ELSE f.tmp_application_id::text END as application_id, 
            f.created_at, f.updated_at, f.lgd_district_code, f.lgd_block_mc_code, f.lgd_gp_ward_code, fm.member_name as hof_name, fm.mobile_no as contact_no, fm.aadhaar_no as hof_aadhaar 
            from dbt_apy.families as f inner join dbt_apy.family_members as fm on fm.family_id = f.id where fm.is_hof = true and fm.is_deleted = false  and f.next_level_role_id = " . $roleId . $whereCon;

        // Count for pagination
        $countSql = 'SELECT COUNT(1) as total FROM dbt_apy.families as f inner join dbt_apy.family_members as fm on fm.family_id = f.id where fm.is_hof = true and fm.is_deleted = false  and f.next_level_role_id = ' . $roleId . $whereCon;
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

        return view('livewire.process-application.enquiry-applications-list', [
            'submissions' => $submissions,
            // 'conn' => $this->conn,
        ]);
    }
    public function downloadApplication($familyId)
    {
        try {
            $family = DB::connection($this->conn)->table('dbt_apy.families')->where('id', $familyId)->first();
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
        $houseNo = '';
        $villageTown = '';
        $postOffice = '';
        $policeStation = '';
        $pincode = '';

        if (preg_match('/PIN\s*([0-9]{6})/i', $addressStr, $matches)) {
            $pincode = $matches[1];
        }
        if (preg_match('/P\.S\.\s*([^,]+)/i', $addressStr, $matches)) {
            $policeStation = trim($matches[1]);
        }
        if (preg_match('/P\.O\.\s*([^,]+)/i', $addressStr, $matches)) {
            $postOffice = trim($matches[1]);
        }

        $beforePo = $addressStr;
        if (stripos($addressStr, 'P.O.') !== false) {
            $beforePo = substr($addressStr, 0, stripos($addressStr, 'P.O.'));
        }
        $beforePo = trim(rtrim(trim($beforePo), ','));

        if (! empty($beforePo)) {
            $commaPos = strpos($beforePo, ',');
            if ($commaPos !== false) {
                $houseNo = trim(substr($beforePo, 0, $commaPos));
                $villageTown = trim(substr($beforePo, $commaPos + 1));
            } else {
                $villageTown = $beforePo;
            }
        }

        return [
            'police_station' => $policeStation,
            'post_office' => $postOffice,
            'village_town' => $villageTown,
            'house_no' => $houseNo,
            'pincode' => $pincode,
        ];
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
                if (!empty($hofEmp->$col)) $natures[] = $label;
            }
        }
        if (!empty($natures)) {
            $data['hof_employment_nature'] = implode(', ', $natures);
        }

        $hofSchemes = DB::connection($this->conn)->table('dbt_apy.member_govt_schemes')
            ->where('family_member_id', $hof->id)
            ->where('is_deleted', 0)
            ->pluck('scheme_name')
            ->toArray();
        if (!empty($hofSchemes)) {
            $data['hof_dbt_benefits'] = 'Yes (' . implode(', ', $hofSchemes) . ')';
            $data['hof_has_dbt_benefits'] = 'Yes';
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
                ->where('is_deleted', 0)
                ->select('family_member_id', 'scheme_name')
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
                    if (!empty($mEmp->$col)) $natures[] = $label;
                }
            }
            if (!empty($natures)) {
                $mStructure['employment_nature'] = implode(', ', $natures);
            }

            // Member Govt schemes / DBT
            $mSchemes = $allMemberSchemes->get($m->id);
            if ($mSchemes && $mSchemes->isNotEmpty()) {
                $mStructure['dbt_benefits'] = 'Yes (' . $mSchemes->pluck('scheme_name')->filter()->implode(', ') . ')';
                $mStructure['has_dbt_benefits'] = 'Yes';
            }

            $mappedMembers[] = $mStructure;
        }
        return $mappedMembers;
    }

    public $processModalOpen = false;
    public $processFamilyId = null;
    public $processAction = 'send_to_verifier';
    public $processRemarks = '';

    public function openProcessModal($familyId)
    {
        $this->processFamilyId = $familyId;
        $this->revertFamilyId = $familyId; // Link to existing revert logic
        $this->processAction = 'send_to_verifier';
        $this->processRemarks = '';
        
        $this->revertRemark = '';
        $this->revertReasonId = '';
        $this->uploadedDocuments = [];
        $this->processModalOpen = true;
    }

    public function executeProcess()
    {
        if ($this->processAction === 'edit') {
            return $this->editEnquiry($this->processFamilyId);
        } elseif ($this->processAction === 'revert') {
            return $this->revertEnquiry();
        } elseif ($this->processAction === 'send_to_verifier') {
            return $this->sendToVerifier();
        }
    }

    public function sendToVerifier()
    {
        $this->validate([
            'processRemarks' => 'required|string|max:500'
        ]);

        try {
            DB::beginTransaction();

            $family = DB::connection($this->conn)->table('dbt_apy.families')
                ->where('id', $this->processFamilyId)
                ->first();

            if (!$family) {
                $this->dispatch('toastr', ['type' => 'error', 'message' => 'Application not found.']);
                return;
            }

            $remarkData = [
                'remark' => $this->processRemarks,
            ];
            $jsonRemark = json_encode($remarkData);
            
            $familyUpdate = [
                'next_level_role_id' => 20,
                'application_status' => 'ENQUIRY_PASSED',
                'updated_at' => now(),
                'updated_by' => \Illuminate\Support\Facades\Auth::id(),
                'verification_remarks' => $jsonRemark
            ];

            DB::connection($this->conn)->table('dbt_apy.families')
                ->where('id', $this->processFamilyId)
                ->update($familyUpdate);

            $memberUpdate = [
                'next_level_role_id' => 20,
                'application_status' => 'ENQUIRY_PASSED',
                'updated_at' => now(),
                'updated_by' => \Illuminate\Support\Facades\Auth::id(),
                'verification_remarks' => $jsonRemark
            ];

            DB::connection($this->conn)->table('dbt_apy.family_members')
                ->where('family_id', $this->processFamilyId)
                ->update($memberUpdate);

            $old_data = [
                'next_level_role_id' => $family->next_level_role_id,
                'application_status' => $family->application_status,
            ];

            DB::connection($this->conn)->table('dbt_apy.accept_reject_info')->insert([
                'tmp_application_id'         => $family->tmp_application_id ?? null,
                'lgd_district_code'          => $family->lgd_district_code ?? null,
                'created_by_dist_code'       => $family->created_by_dist_code ?? null,
                'created_by_local_body_code' => $family->created_by_local_body_code ?? null,
                'op_type'                    => 'ENQUIRY_PASSED',
                'user_id'                    => \Illuminate\Support\Facades\Auth::id(),
                'new_data'                   => json_encode($familyUpdate),
                'old_data'                   => json_encode($old_data),
                'remarks'                    => $jsonRemark,
                'ip_address'                 => request()->ip(),
                'app_serial'                 => $family->app_serial ?? null,
                'family_serial'              => null,
                'family_id'                  => $this->processFamilyId,
                'member_id'                  => null,
                'created_at'                 => now(),
                'updated_at'                 => now(),
            ]);

            DB::commit();

            $this->processModalOpen = false;
            $this->dispatch('toastr', ['type' => 'success', 'message' => 'Application forwarded to verifier successfully.']);
            
            $this->processFamilyId = null;
            $this->processRemarks = '';
        } catch (\Exception $e) {
            DB::rollBack();
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Failed to forward application.']);
            \Illuminate\Support\Facades\Log::error('Send to verifier error: ' . $e->getMessage());
        }
    }

    public function editEnquiry($familyId)
    {
        try {
            $family = DB::connection($this->conn)->table('dbt_apy.families')
                ->where('id', $familyId)
                ->first();

            if (! $family) {
                $this->dispatch('toastr', ['type' => 'error', 'message' => 'Application not found.']);
                return;
            }

            session(['annapurna_is_enquiry_editing' => true]);
            
            $appId = $family->tmp_application_id ? $family->tmp_application_id : $familyId;

            return redirect()->to(route('form-edit').'?app_id='.urlencode(Crypt::encryptString($appId)));
        } catch (\Exception $e) {
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Failed to initiate edit.']);
        }
    }

    public function openRevertModal($familyId)
    {
        // Keeping this for backward compatibility if needed, but Process Modal is used instead.
        $this->revertFamilyId = $familyId;
        $this->revertRemark = '';
        $this->revertReasonId = '';
        $this->uploadedDocuments = [];
        $this->revertModalOpen = true;
    }

    public function revertEnquiry()
    {
        $this->validate([
            'revertReasonId' => 'required',
            'revertRemark' => 'required|string|max:500'
        ]);

        try {
            DB::beginTransaction();

            $family = DB::connection($this->conn)->table('dbt_apy.families')
                ->where('id', $this->revertFamilyId)
                ->first();

            if (!$family) {
                $this->dispatch('toastr', ['type' => 'error', 'message' => 'Application not found.']);
                return;
            }

            if (empty($this->uploadedDocuments['124'])) {
                $this->dispatch('toastr', ['type' => 'error', 'message' => 'Revert Document is required.']);
                return;
            }

            // Save document to storage and get path
            $docPath = null;
            if (isset($this->uploadedDocuments['124']) && $this->uploadedDocuments['124'] instanceof \Illuminate\Http\UploadedFile) {
                $file = $this->uploadedDocuments['124'];
                $ext = $file->getClientOriginalExtension();
                $filename = 'revert_' . $this->revertFamilyId . '_' . time() . '.' . $ext;
                $docPath = $file->storeAs('revert_documents', $filename, 'public');
            }

            $remarkData = [
                'reason_id' => $this->revertReasonId,
                'remark' => $this->revertRemark,
                'document_path' => $docPath,
            ];
            $jsonRemark = json_encode($remarkData);
            
            // Revert condition given by user:
            // f.next_level_role_id = 5, fm.next_level_role_id = 5
            // application_status = 'ENQUIRY_REVERTED'
            
            $familyUpdate = [
                'next_level_role_id' => 5,
                'application_status' => 'ENQUIRY_REVERTED',
                'updated_at' => now(),
                'updated_by' => \Illuminate\Support\Facades\Auth::id(),
                'verification_remarks' => $jsonRemark
            ];

            DB::connection($this->conn)->table('dbt_apy.families')
                ->where('id', $this->revertFamilyId)
                ->update($familyUpdate);

            $memberUpdate = [
                'next_level_role_id' => 5,
                'application_status' => 'ENQUIRY_REVERTED',
                'updated_at' => now(),
                'updated_by' => \Illuminate\Support\Facades\Auth::id(),
                'verification_remarks' => $jsonRemark
            ];

            DB::connection($this->conn)->table('dbt_apy.family_members')
                ->where('family_id', $this->revertFamilyId)
                ->update($memberUpdate);

            $old_data = [
                'next_level_role_id' => $family->next_level_role_id,
                'application_status' => $family->application_status,
            ];

            DB::connection($this->conn)->table('dbt_apy.accept_reject_info')->insert([
                'tmp_application_id'         => $family->tmp_application_id ?? null,
                'lgd_district_code'          => $family->lgd_district_code ?? null,
                'created_by_dist_code'       => $family->created_by_dist_code ?? null,
                'created_by_local_body_code' => $family->created_by_local_body_code ?? null,
                'op_type'                    => 'ENQUIRY_REVERTED',
                'user_id'                    => \Illuminate\Support\Facades\Auth::id(),
                'new_data'                   => json_encode($familyUpdate),
                'old_data'                   => json_encode($old_data),
                'remarks'                    => $jsonRemark,
                'ip_address'                 => request()->ip(),
                'app_serial'                 => $family->app_serial ?? null,
                'family_serial'              => null,
                'family_id'                  => $this->revertFamilyId,
                'member_id'                  => null,
                'created_at'                 => now(),
                'updated_at'                 => now(),
            ]);

            DB::commit();

            $this->revertModalOpen = false;
            $this->processModalOpen = false;
            $this->dispatch('toastr', ['type' => 'success', 'message' => 'Application reverted successfully.']);
            
            $this->revertFamilyId = null;
            $this->revertRemark = '';
            $this->revertReasonId = '';
        } catch (\Exception $e) {
            DB::rollBack();
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Failed to revert application.']);
            Log::error('Revert enquiry error: ' . $e->getMessage());
        }
    }

    public function setCurrentDoc($docTypeId)
    {
        $this->currentDocId = $docTypeId;
        $this->resetErrorBag('singleDocument');
        $this->currentDocMinSize = '10 KB';
        $this->currentDocMaxSize = '2048 KB';
        $this->currentDocExtensions = 'JPG, PNG, PDF, JPEG';
    }

    public function resetSingleDocumentErrors()
    {
        $this->resetErrorBag('singleDocument');
    }

    public function saveSingleDocument()
    {
        if (! $this->singleDocument) {
            $this->addError('singleDocument', 'Document is required.');
            return;
        }

        $this->validate([
            'singleDocument' => 'required|file|min:10|max:2048|mimes:jpg,jpeg,png,pdf',
        ]);

        try {
            $this->uploadedDocuments[$this->currentDocId] = $this->singleDocument;
            
            $docId = $this->currentDocId;
            $this->singleDocument = null;
            $this->currentDocId = null;
            $this->showUploadModal = false;
            $this->dispatch('enclosure-saved', message: 'Document saved successfully.', docId: $docId);
        } catch (\Exception $e) {
            $this->addError('singleDocument', $e->getMessage());
        }
    }

    public function removeDocument($docId)
    {
        if (isset($this->uploadedDocuments[$docId])) {
            unset($this->uploadedDocuments[$docId]);
        }
    }

    public function getSecureDocumentUrl($docId)
    {
        if (isset($this->uploadedDocuments[$docId]) && $this->uploadedDocuments[$docId] instanceof \Illuminate\Http\UploadedFile) {
            return [
                'success' => true,
                'data' => $this->uploadedDocuments[$docId]->temporaryUrl(),
                'type' => $this->uploadedDocuments[$docId]->getMimeType()
            ];
        }
        return ['success' => false, 'message' => 'Document not found'];
    }

    public function downloadDocument($docId)
    {
        if (isset($this->uploadedDocuments[$docId]) && $this->uploadedDocuments[$docId] instanceof \Illuminate\Http\UploadedFile) {
            $file = $this->uploadedDocuments[$docId];
            return response()->download($file->getRealPath(), $file->getClientOriginalName(), [
                'Content-Type' => $file->getMimeType()
            ]);
        }
        $this->dispatch('toastr', ['type' => 'error', 'message' => 'Document not found.']);
    }
}

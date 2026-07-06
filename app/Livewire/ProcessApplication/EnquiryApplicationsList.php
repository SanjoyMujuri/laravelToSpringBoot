<?php

namespace App\Livewire\ProcessApplication;

use App\Facades\ZoneDB;
use App\Helpers\PdfReceiptHelper;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class EnquiryApplicationsList extends Component
{
    use WithFileUploads, WithPagination;
    public $search = '';
    public $processDistrictId = null;
    public $createMode = 'under_enquiry';
    public $perPage = 10;
    // Filter properties
    public $filterDistrict = null;
    public $filterRuralUrban = null;
    public $filterSubdivision = null;
    public $filterBlockUrban = null;
    public $filterBlock = null;
    public $filterGpWard = null;
    public $filterEntryBy = 'All';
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
    protected $connWrite;
    public $revertDocName = '';
    public $revertDocMaxSizeStr = '';
    public $revertDocExtensionsStr = '';
    public $previewModalOpen = false;
    public $previewFamilyId = null;
    public $previewFormData = [];
    public $previewMembers = [];
    public $previewAppSerialDisplay = '';
    public $previewHofName = '';
    public $previewDate = '';
    public $processModalOpen = false;
    public $processFamilyId = null;
    public $processBlockMcCode = null;
    public $processGpWardCode = null;
    public $processAction = 'send_to_verifier';
    public $processRemarks = '';
    public $processHofName = '';
    public $processApplicationId = '';
    public $processHofAadhaar = '';
    public $processContactNo = '';

    public function toggleFamilyMembers($familyId, $districtId = null, $blockMcCode = null, $gpWardCode = null)
    {
        if ($this->expandedFamilyId === $familyId) {
            $this->expandedFamilyId = null;
            $this->familyMembers = [];
        } else {
            $this->expandedFamilyId = $familyId;
            $dId = $districtId ?: $this->filterDistrict;
            $query = DB::connection($this->conn)->table('dbt_apy.family_members');
            if ($dId) {
                $query->where('lgd_district_code', $dId);
            }
            if ($blockMcCode) {
                $query->where('lgd_block_mc_code', $blockMcCode);
            }
            if ($gpWardCode) {
                $query->where('lgd_gp_ward_code', $gpWardCode);
            }
            $this->familyMembers = json_decode(json_encode($query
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
            $districtId = $this->filterDistrict;
            if (empty($districtId)) {
                $selectLgd = session('lgd_session');
                if (! empty($selectLgd['district_id'])) {
                    try {
                        $districtId = (int) Crypt::decryptString($selectLgd['district_id']);
                        $this->filterDistrict = $districtId;
                    } catch (\Exception $e) {
                        // ignore
                    }
                }
            }

            if ($districtId) {
                $this->conn = ZoneDB::getReadConnection($districtId);
                $this->connWrite = ZoneDB::getWriteConnection($districtId);
            } else {
                $this->conn = ZoneDB::getReadConnection();
                $this->connWrite = ZoneDB::getWriteConnection();
            }
        } catch (\Exception $e) {
            $this->conn = config('zone_database.zones.' . config('zone_database.default_zone', 'zone1') . '.zone_read', 'pgsql');
            $this->connWrite = config('zone_database.zones.' . config('zone_database.default_zone', 'zone1') . '.zone_write', 'pgsql');
        }
    }

    public function mount()
    {
        $this->loadLocationMaps();
        $this->reasons = config('enquiry_reasons.revert', []);
        $this->loadRevertDocumentInfo();
        $selectLgd = session('lgd_session');
        // dd($selectLgd);
        if (! empty($selectLgd)) {
            if (! empty($selectLgd['district_id'])) {
                $this->filterDistrict = (int) Crypt::decryptString($selectLgd['district_id']);
                try {
                    $this->conn = ZoneDB::getReadConnection($this->filterDistrict);
                } catch (\Exception $e) {
                    // fall back
                }
            }
            if (! empty($selectLgd['block_id'])) {
                $this->filterBlockUrban = (int) Crypt::decryptString($selectLgd['block_id']);
                $this->filterBlock = $this->filterBlockUrban;
            }
            if (! empty($selectLgd['subdivision_id'])) {
                $this->filterSubdivision = (int) Crypt::decryptString($selectLgd['subdivision_id']);
            }
            if (! empty($selectLgd['municipalitiy_id'])) {
                $this->filterBlockUrban = (int) Crypt::decryptString($selectLgd['municipalitiy_id']);
            }
            if (! empty($selectLgd['ward_id'])) {
                $this->filterGpWard = (int) Crypt::decryptString($selectLgd['ward_id']);
            }
            if (! empty($selectLgd['panchayat_id'])) {
                $this->filterGpWard = (int) Crypt::decryptString($selectLgd['panchayat_id']);
            }
            // dd($this->filterDistrict, $this->filterBlockUrban, $this->filterSubdivision, $this->filterGpWard);
        }
    }

    protected function loadRevertDocumentInfo()
    {
        try {
            $path = public_path('js/document-master.json');
            if (! file_exists($path)) {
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
            Log::error('Error loading document-master.json: ' . $e->getMessage());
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
        return Cache::rememberForever('master_data_json_' . $filename, function () use ($filename) {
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
        });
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
            Log::error('Error loading locations map: ' . $e->getMessage());
        }
    }

    public function render()
    {
        $whereCon = '';
        $joinSql = '';

        if ($this->filterDistrict) {
            $whereCon .= ' and f.created_by_dist_code = ' . (int) $this->filterDistrict;
        }
        if ($this->filterSubdivision) {
            $whereCon .= ' and f.created_by_local_body_code = ' . (int) $this->filterSubdivision;
        }
        if ($this->filterBlockUrban) {
            $whereCon .= ' and f.lgd_block_mc_code = ' . (int) $this->filterBlockUrban;
        }
        if ($this->filterGpWard) {
            $whereCon .= ' and f.lgd_gp_ward_code = ' . (int) $this->filterGpWard;
        }

        // Apply Create Mode Filter
        if (strtolower($this->createMode) === 'under_enquiry') {
            $whereCon .= " and f.under_enquiry = true";
            $roleId = 10;
        } elseif (strtolower($this->createMode) === 'o') {
            $whereCon .= " and (f.create_mode = 'O' or f.create_mode = 'o') and f.under_enquiry = false";
            $roleId = 10;
        } elseif (strtolower($this->createMode) === 'c') {
            $whereCon .= " and (f.create_mode = 'C' or f.create_mode = 'c') and f.under_enquiry = false";
            $roleId = 10;
        } elseif (strtolower($this->createMode) === 'ay') {
            $ccDistrictFilter = $this->filterDistrict ? ' AND cc.lgd_district_code = ' . (int) $this->filterDistrict : '';
            $whereCon .= " AND EXISTS (SELECT 1 FROM cross_check.lb_data_paid_apy as cc WHERE cc.family_id = f.id AND cc.lgd_district_code = f.lgd_district_code" . $ccDistrictFilter . ") and f.under_enquiry = false";
            $roleId = 10;
        } else {
            $roleId = 10;
        }
        $whereCon .= ' and f.next_level_role_id = ' . $roleId . ' and fm.next_level_role_id = ' . $roleId;
        if (! empty(trim($this->search))) {
            $whereCon .= \App\Helpers\Helper::getFamilySearchCondition($this->search, 'f');
        }

        $districtCond = '';
        if ($this->filterDistrict) {
            $districtCond = ' AND f.lgd_district_code = ' . (int) $this->filterDistrict
                . ' AND fm.lgd_district_code = ' . (int) $this->filterDistrict;
        }

        $baseSql = "SELECT f.id as family_id, 
            f.create_mode,
            f.tmp_application_id,
            f.app_serial,
            f.created_by_dist_code,
            f.created_at,
            f.updated_at,
            f.lgd_district_code,
            f.lgd_block_mc_code,
            f.lgd_gp_ward_code,
            fm.member_name as hof_name,
            fm.mobile_no as contact_no,
            fm.aadhaar_no as hof_aadhaar,
            CONCAT(LPAD(f.created_by_dist_code::text, 3, '0'), f.app_serial::text) as application_id
            FROM dbt_apy.families as f
            INNER JOIN dbt_apy.family_members as fm ON fm.family_id = f.id AND fm.lgd_district_code = f.lgd_district_code and fm.lgd_block_mc_code = f.lgd_block_mc_code and fm.lgd_gp_ward_code = f.lgd_gp_ward_code
            WHERE fm.is_hof = true AND fm.is_deleted = false" . $districtCond . $whereCon;

        $countSql = "SELECT COUNT(1) as total
            FROM dbt_apy.families as f
            INNER JOIN dbt_apy.family_members as fm ON fm.family_id = f.id AND fm.lgd_district_code = f.lgd_district_code and fm.lgd_block_mc_code = f.lgd_block_mc_code and fm.lgd_gp_ward_code = f.lgd_gp_ward_code
            WHERE fm.is_hof = true AND fm.is_deleted = false" . $districtCond . $whereCon;

        $totalResult = DB::connection($this->conn)->select($countSql);
        $total = $totalResult[0]->total ?? 0;
        // Paginated results
        $page = method_exists($this, 'getPage') ? $this->getPage() : ($this->page ?? 1);
        $perPage = $this->perPage;
        $offset = ($page - 1) * $perPage;
        $sql = $baseSql . " ORDER BY f.created_at ASC LIMIT $perPage OFFSET $offset";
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
        ]);
    }

    private function getApplicationDataForPdf($familyId, $districtCode = null)
    {
        $districtCode = $districtCode ?: $this->filterDistrict;
        // dd($districtCode);
        if ($districtCode) {
            try {
                $this->conn = ZoneDB::getReadConnection($districtCode);
            } catch (\Exception $e) {
                // fall back
            }
        }
        $blockCode = $this->processBlockMcCode ?: $this->filterBlockUrban;
        $gpCode = $this->processGpWardCode ?: $this->filterGpWard;

        $familyQuery = DB::connection($this->conn)->table('dbt_apy.families')
            ->where('lgd_district_code', $districtCode)
            ->where('lgd_block_mc_code', $blockCode)
            ->where('lgd_gp_ward_code', $gpCode)
            ->where('id', $familyId)
            ->select([
                'id',
                'tmp_application_id',
                'create_mode',
                'total_annual_family_income',
                'address',
                'lgd_district_code',
                'lgd_block_mc_code',
                'lgd_gp_ward_code',
                'area_type',
                'ulb',
                'app_serial',
                'created_by_dist_code',
                'created_at',
            ]);

        // dd($familyQuery->toSql(), $familyQuery->getBindings());
        $family = $familyQuery->first();
        $memberQuery = DB::connection($this->conn)->table('dbt_apy.family_members')
            ->where('lgd_district_code', $family->lgd_district_code)
            ->where('lgd_block_mc_code', $blockCode)
            ->where('lgd_gp_ward_code', $gpCode)
            ->where('family_id', $familyId)
            ->where('is_deleted', false);

        $members = $memberQuery->select([
            'id',
            'is_hof',
            'member_name',
            'date_of_birth',
            'gender',
            'relation_with_head_of_family',
            'aadhaar_no',
            'mobile_no',
            'applying_for_annapurna_bhandar',
            'social_category',
            'religion',
            'is_disabled',
            'disability_cert_no',
            'epic_no',
            'assembly_constituency_no',
            'part_no',
            'literacy_status',
            'highest_educational_qualifications',
            'pays_income_or_professional_tax',
            'has_pan_card',
            'pan_name',
            'pan_no',
            'has_three_pucca_rooms',
            'owns_land',
            'landholding_size_decimals',
            'has_four_wheeler',
            'vehicle_count',
            'has_health_insurance',
            'health_insurance_type',
            'insurance_no',
            'has_digital_ration_card',
            'digital_ration_card_no',
            'digital_ration_card_type',
            'holds_constitutional_post',
            'is_registered_gst',
            'gstin',
            'caa_application_status',
            'sir2026tribunal_status',
            'vehicle_registration_no',
            'is_child',
            'school_grade',
            'school_name',
            'school_type',
            'vaccination_status',
            'name_as_per_aadhaar',
            'gender_as_per_aadhaar',
            'date_of_birth_as_per_aadhaar'
        ])
            ->get();
        $hof = collect($members)->firstWhere('is_hof', true);
        $otherMembers = collect($members)->where('is_hof', false)->values()->all();
        $formData = (array) $family;
        $addressData = $this->parseAddress($family->address ?? '');
        $formData = array_merge($formData, $addressData);
        $formData['district_id'] = $family->lgd_district_code ?? null;
        $formData['blockurban'] = (($family->area_type ?? '') === 'URBAN') ? ($family->ulb ?? null) : ($family->lgd_block_mc_code ?? null);
        $formData['gpward'] = $family->lgd_gp_ward_code ?? null;

        // Map e-KYC details for all members directly from the loaded columns
        $ekycDataMap = [];
        foreach ($members as $m) {
            if (! empty($m->aadhaar_no)) {
                $ekycDataMap[$m->aadhaar_no] = [
                    'name_as_aadhar' => $m->name_as_per_aadhaar ?? null,
                    'gender_as_aadhar' => $m->gender_as_per_aadhaar ?? null,
                    'dob_as_aadhar' => $m->date_of_birth_as_per_aadhaar ?? null,
                    'data_status' => $m->data_status ?? null,
                ];
            }
        }

        $allMemberIds = collect($members)->pluck('id')->toArray();
        $docsMap = [];
        if (!empty($allMemberIds)) {
            $docs = DB::connection($this->conn)->table('dbt_apy.family_member_documents')
                ->where('lgd_district_code', $family->lgd_district_code)
                ->where(function ($q) use ($allMemberIds) {
                    $first = true;
                    foreach ($allMemberIds as $mId) {
                        if ($first) {
                            $q->where('family_member_id', $mId);
                            $first = false;
                        } else {
                            $q->orWhere('family_member_id', $mId);
                        }
                    }
                })
                ->where('is_deleted', false)
                ->select(['family_member_id', 'doc_type_id', 'response_id'])
                ->get();
            foreach ($docs as $doc) {
                $docsMap[$doc->family_member_id][$doc->doc_type_id] = $doc->response_id;
            }
        }

        if ($hof) {
            $hofData = $this->mapHofData($hof, $family);
            $formData = array_merge($formData, $hofData);
            $formData['name_as_aadhar'] = $ekycDataMap[$hof->aadhaar_no]['name_as_aadhar'] ?? null;
            $formData['gender_as_aadhar'] = $ekycDataMap[$hof->aadhaar_no]['gender_as_aadhar'] ?? null;
            $formData['dob_as_aadhar'] = $ekycDataMap[$hof->aadhaar_no]['dob_as_aadhar'] ?? null;
            $formData['ekyc_data_status'] = $ekycDataMap[$hof->aadhaar_no]['data_status'] ?? null;

            $formData['aadhaar_doc'] = $docsMap[$hof->id][1050] ?? ($docsMap[$hof->id][101] ?? null);
            $formData['epic_doc'] = $docsMap[$hof->id][102] ?? null;
            $formData['disability_doc'] = $docsMap[$hof->id][123] ?? null;
        }

        $mappedMembers = $this->mapMembersData($otherMembers, $family->lgd_district_code, $ekycDataMap, $docsMap);

        // Format Application ID
        $appSerialDisplay = $family->tmp_application_id ?? 'N/A';
        if (! empty($family->app_serial)) {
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

        return [
            'family' => $family,
            'hof' => $hof,
            'formData' => $formData,
            'mappedMembers' => $mappedMembers,
            'appSerialDisplay' => $appSerialDisplay,
        ];
    }

    public function openPreviewModal($familyId, $districtCode = null)
    {
        try {
            $data = $this->getApplicationDataForPdf($familyId, $districtCode);
            if (! $data) {
                $this->dispatch('toastr', ['type' => 'error', 'message' => 'Application not found.']);

                return;
            }
            $this->previewFormData = $data['formData'];
            $this->previewMembers = $data['mappedMembers'];
            $this->previewFamilyId = $familyId;
            $this->previewAppSerialDisplay = $data['appSerialDisplay'];
            $this->previewHofName = $data['hof']->member_name ?? 'N/A';
            $this->previewDate = Carbon::parse($data['family']->created_at)->format('d-M-Y h:i A');

            $this->uploadedDocuments = [];
            if (!empty($data['formData']['aadhaar_doc'])) {
                $this->uploadedDocuments['1050_hof'] = $data['formData']['aadhaar_doc'];
            }
            if (!empty($data['formData']['epic_doc'])) {
                $this->uploadedDocuments['102_hof'] = $data['formData']['epic_doc'];
            }
            if (!empty($data['formData']['disability_doc'])) {
                $this->uploadedDocuments['123_hof'] = $data['formData']['disability_doc'];
            }
            foreach ($data['mappedMembers'] as $idx => $member) {
                if (!empty($member['aadhaar_doc'])) {
                    $this->uploadedDocuments['1050_member_' . $idx] = $member['aadhaar_doc'];
                }
                if (!empty($member['epic_doc'])) {
                    $this->uploadedDocuments['102_member_' . $idx] = $member['epic_doc'];
                }
                if (!empty($member['disability_doc'])) {
                    $this->uploadedDocuments['123_member_' . $idx] = $member['disability_doc'];
                }
            }

            $this->previewModalOpen = true;
        } catch (\Exception $e) {
            dd($e);
            // Log::error('Preview error: ' . $e->getMessage());
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Failed to load preview data.']);
        }
    }

    public function downloadApplication($familyId, $districtCode = null)
    {
        try {
            // Reuse cached preview data if we just opened the preview modal for the same family
            if ($this->previewFamilyId == $familyId && ! empty($this->previewFormData)) {
                $formData = $this->previewFormData;
                $mappedMembers = $this->previewMembers;
                $appSerialDisplay = $this->previewAppSerialDisplay;
                $hofName = $this->previewHofName;
                $submittedDate = $this->previewDate;
                $tmpAppId = $formData['tmp_application_id'] ?? $familyId;
            } else {
                $data = $this->getApplicationDataForPdf($familyId, $districtCode);
                if (! $data) {
                    $this->dispatch('toastr', ['type' => 'error', 'message' => 'Application not found.']);

                    return;
                }
                $formData = $data['formData'];
                $mappedMembers = $data['mappedMembers'];
                $appSerialDisplay = $data['appSerialDisplay'];
                $hofName = $data['hof']->member_name ?? 'N/A';
                $submittedDate = Carbon::parse($data['family']->created_at)->format('d-M-Y h:i A');
                $tmpAppId = $data['family']->tmp_application_id ?? $familyId;
            }

            $payload = PdfReceiptHelper::generatePdfPayload($formData, $mappedMembers);
            $pdf = Pdf::loadView('pdf.annapurna-application-receipt', [
                'hofHtml' => $payload['hofHtml'],
                'addressHtml' => $payload['addressHtml'],
                'otherDetailsHtml' => $payload['otherDetailsHtml'],
                'members' => $payload['members'],
                'submittedAppId' => $appSerialDisplay,
                'submittedHofName' => $hofName,
                'submittedDate' => $submittedDate,
                'name_as_aadhar' => $formData['name_as_aadhar'] ?? null,
                'gender_as_aadhar' => $formData['gender_as_aadhar'] ?? null,
                'dob_as_aadhar' => $formData['dob_as_aadhar'] ?? null,
                'ekyc_data_status' => $formData['ekyc_data_status'] ?? null,
            ]);

            return response()->streamDownload(function () use ($pdf) {
                echo $pdf->output();
            }, 'Application_Receipt_' . $tmpAppId . '.pdf');
        } catch (\Exception $e) {
            // dd($e);
            $this->dispatch('toastr', [
                'type' => 'error',
                'message' => 'Failed to download PDF.',
            ]);
        }
    }

    private function parseAddress($addressStr)
    {
        return PdfReceiptHelper::parseAddress($addressStr);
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
            'has_digital_ration_card' => ($hof->has_digital_ration_card || ! empty($hof->digital_ration_card_no)) ? 'Yes' : 'No',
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
        if (! empty($natures)) {
            $data['hof_employment_nature'] = implode(', ', $natures);
        }

        $hofSchemes = DB::connection($this->conn)->table('dbt_apy.member_govt_schemes')
            ->where('lgd_district_code', $family->lgd_district_code)
            ->where('family_member_id', $hof->id)
            ->where('is_deleted', 0)
            ->select('scheme_name', 'opt_out')
            ->get();
        if ($hofSchemes->isNotEmpty()) {
            $schemesArr = [];
            foreach ($hofSchemes as $hs) {
                if (! empty($hs->scheme_name ?? null)) {
                    $optOutStr = ($hs->opt_out ?? false) ? 'Yes' : 'No';
                    $schemesArr[] = ($hs->scheme_name ?? '') . ' (Opt-out: ' . $optOutStr . ')';
                }
            }
            if (! empty($schemesArr)) {
                $numbered = [];
                foreach ($schemesArr as $idx => $s) {
                    $numbered[] = ($idx + 1) . '. ' . $s;
                }
                $data['hof_dbt_benefits'] = "Yes\n" . implode("\n", $numbered);
                $data['hof_has_dbt_benefits'] = 'Yes';
            }
        }

        $vehiclesArr = [];
        if (! empty($hof->vehicle_registration_no)) {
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

    private function mapMembersData($otherMembers, $districtCode = null, $ekycDataMap = [], $docsMap = [])
    {
        $memberIds = collect($otherMembers)->pluck('id')->toArray();

        $allMemberEmp = collect();
        $allMemberSchemes = collect();

        if (! empty($memberIds)) {
            $empQuery = DB::connection($this->conn)->table('dbt_apy.member_employment_natures')
                ->where('lgd_district_code', $districtCode)
                ->where(function ($q) use ($memberIds) {
                    $first = true;
                    foreach ($memberIds as $mId) {
                        if ($first) {
                            $q->where('family_member_id', $mId);
                            $first = false;
                        } else {
                            $q->orWhere('family_member_id', $mId);
                        }
                    }
                });
            $allMemberEmp = $empQuery->where('is_deleted', false)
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

            $schemesQuery = DB::connection($this->conn)->table('dbt_apy.member_govt_schemes')
                ->where('lgd_district_code', $districtCode)
                ->where(function ($q) use ($memberIds) {
                    $first = true;
                    foreach ($memberIds as $mId) {
                        if ($first) {
                            $q->where('family_member_id', $mId);
                            $first = false;
                        } else {
                            $q->orWhere('family_member_id', $mId);
                        }
                    }
                });
            $allMemberSchemes = $schemesQuery->where('is_deleted', 0)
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
                'name_as_aadhar' => $ekycDataMap[$m->aadhaar_no]['name_as_aadhar'] ?? null,
                'gender_as_aadhar' => $ekycDataMap[$m->aadhaar_no]['gender_as_aadhar'] ?? null,
                'dob_as_aadhar' => $ekycDataMap[$m->aadhaar_no]['dob_as_aadhar'] ?? null,
                'ekyc_data_status' => $ekycDataMap[$m->aadhaar_no]['data_status'] ?? null,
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
                'has_digital_ration_card' => ($m->has_digital_ration_card || ! empty($m->digital_ration_card_no)) ? 'Yes' : 'No',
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
                'aadhaar_doc' => $docsMap[$m->id][1050] ?? ($docsMap[$m->id][101] ?? null),
                'epic_doc' => $docsMap[$m->id][102] ?? null,
                'disability_doc' => $docsMap[$m->id][123] ?? null,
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
            if (! empty($natures)) {
                $mStructure['employment_nature'] = implode(', ', $natures);
            }

            $mSchemes = $allMemberSchemes->get($m->id);
            if ($mSchemes && $mSchemes->isNotEmpty()) {
                $schemesArr = [];
                foreach ($mSchemes as $hs) {
                    if (! empty($hs->scheme_name ?? null)) {
                        $optOutStr = ($hs->opt_out ?? false) ? 'Yes' : 'No';
                        $schemesArr[] = ($hs->scheme_name ?? '') . ' (Opt-out: ' . $optOutStr . ')';
                    }
                }
                if (! empty($schemesArr)) {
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

    public function openProcessModal($familyId, $districtId = null, $hofName = '', $applicationId = '', $hofAadhaar = '', $contactNo = '', $blockMcCode = null, $gpWardCode = null)
    {
        $dId = $districtId ?: $this->filterDistrict;
        $this->processDistrictId = $dId;
        $this->processBlockMcCode = $blockMcCode;
        $this->processGpWardCode = $gpWardCode;

        if ($dId) {
            $this->conn = ZoneDB::getReadConnection($dId);
            $this->connWrite = ZoneDB::getWriteConnection($dId);
        }

        $familyQuery = DB::connection($this->conn)->table('dbt_apy.families')
            ->where('lgd_district_code', $dId)
            ->where('lgd_block_mc_code', $blockMcCode)
            ->where('lgd_gp_ward_code', $gpWardCode)
            ->where('id', $familyId);
        $family = $familyQuery->select(['create_mode', 'next_level_role_id'])->first();

        if (! $family) {
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Application not found.']);
            return;
        }
        // $expectedRoleId = (strtolower($family->create_mode) === 'o') ? 11 : 10;
        $expectedRoleId = 10;
        if ($family->next_level_role_id != $expectedRoleId) {
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Application not found.']);

            return;
        }

        $this->processFamilyId = $familyId;
        $this->revertFamilyId = $familyId; // Link to existing revert logic
        $this->processAction = 'send_to_verifier';
        $this->processRemarks = '';

        $this->processHofName = $hofName;
        $this->processApplicationId = $applicationId;
        $this->processHofAadhaar = $hofAadhaar ? 'XXXX - XXXX - ' . substr($hofAadhaar, -4) : 'N/A';
        $this->processContactNo = $contactNo ?: 'N/A';

        $this->revertRemark = '';
        $this->revertReasonId = '';
        $this->reasons = config('enquiry_reasons.revert', []);
        $this->uploadedDocuments = [];
        $this->processModalOpen = true;
    }

    public function updatedProcessAction($value)
    {
        if ($value === 'send_to_verifier_reject') {
            $this->reasons = config('enquiry_reasons.reject', []);
        } else {
            $this->reasons = config('enquiry_reasons.revert', []);
        }
        $this->revertReasonId = '';
        $this->revertRemark = '';
    }

    public function executeProcess()
    {
        if ($this->processAction === 'edit') {
            return $this->editEnquiry($this->processFamilyId);
        } elseif ($this->processAction === 'revert') {
            return $this->revertEnquiry();
        } elseif ($this->processAction === 'send_to_verifier') {
            return $this->sendToVerifier();
        } elseif ($this->processAction === 'send_to_verifier_reject') {
            return $this->sendToVerifierReject();
        }
    }

    public function sendToVerifier()
    {
        $this->validate([
            'processRemarks' => 'required|string|max:500',
        ]);

        if (empty($this->uploadedDocuments['124'])) {
            $this->dispatch('toastr', ['type' => 'error', 'message' => $this->revertDocName . ' is required.']);
            return;
        }

        try {
            $dId = $this->processDistrictId ?: $this->filterDistrict;
            $blockCode = $this->processBlockMcCode ?: $this->filterBlockUrban;
            $gpCode = $this->processGpWardCode ?: $this->filterGpWard;

            if ($dId) {
                $this->conn = ZoneDB::getReadConnection($dId);
                $this->connWrite = ZoneDB::getWriteConnection($dId);
            }
            DB::connection($this->connWrite)->beginTransaction();

            $familyQuery = DB::connection($this->conn)->table('dbt_apy.families')
                ->where('lgd_district_code', $dId)
                ->where('lgd_block_mc_code', $blockCode)
                ->where('lgd_gp_ward_code', $gpCode)
                ->where('id', $this->processFamilyId)
                ->where('is_deleted', false);
            $family = $familyQuery->select([
                'id',
                'tmp_application_id',
                'lgd_district_code',
                'lgd_block_mc_code',
                'lgd_gp_ward_code',
                'created_by_dist_code',
                'created_by_local_body_code',
                'app_serial',
                'next_level_role_id',
                'application_status',
                'create_mode',
            ])
                ->first();
            if (! $family) {
                DB::connection($this->connWrite)->rollBack();
                $this->dispatch('toastr', ['type' => 'error', 'message' => 'Application not found.']);
                return;
            }
            // $expectedRoleId = (strtolower($family->create_mode) === 'o') ? 11 : 10;
            $expectedRoleId = 10;
            if ($family->next_level_role_id != $expectedRoleId) {
                DB::connection($this->connWrite)->rollBack();
                $this->dispatch('toastr', ['type' => 'error', 'message' => 'Application not found.']);
                $this->processModalOpen = false;
                return;
            }

            // Upload document to central storage server using DocumentService
            $apiDocumentId = null;
            if (isset($this->uploadedDocuments['124']) && $this->uploadedDocuments['124'] instanceof UploadedFile) {
                $file = $this->uploadedDocuments['124'];
                $documentService = app(\App\Services\DocumentService::class);
                $uploadRes = $documentService->uploadDocument($file);
                $apiDocumentId = $uploadRes['result']['documentId'] ?? null;

                if (empty($apiDocumentId)) {
                    throw new \Exception('Failed to obtain Document ID from Central Storage Service.');
                }

                $hofMember = DB::connection($this->conn)->table('dbt_apy.family_members')
                    ->where('lgd_district_code', $dId)
                    ->where('lgd_block_mc_code', $blockCode)
                    ->where('lgd_gp_ward_code', $gpCode)
                    ->where('family_id', $this->processFamilyId)
                    ->where('is_deleted', false)
                    ->where('is_hof', true)
                    ->select('id')
                    ->first();
                if (! $hofMember) {
                    $hofMember = DB::connection($this->conn)->table('dbt_apy.family_members')
                        ->where('lgd_district_code', $dId)
                        ->where('lgd_block_mc_code', $blockCode)
                        ->where('lgd_gp_ward_code', $gpCode)
                        ->where('family_id', $this->processFamilyId)
                        ->where('is_deleted', false)
                        ->orderBy('id', 'asc') // Get HOF
                        ->select('id')
                        ->first();
                }
                if ($hofMember) {
                    // Mark any old revert/support document as deleted
                    DB::connection($this->connWrite)->table('dbt_apy.family_member_documents')
                        ->where('lgd_district_code', $dId)
                        ->where('family_member_id', $hofMember->id)
                        ->where('doc_type_id', 124)
                        ->where('is_deleted', 0)
                        ->update(['is_deleted' => 1, 'updated_by' => Auth::id(), 'deleted_by' => Auth::id()]);
                    // Insert new document record
                    DB::connection($this->connWrite)->table('dbt_apy.family_member_documents')->insert([
                        'family_member_id' => $hofMember->id,
                        'lgd_district_code' => $family->lgd_district_code ?? $dId ?? null,
                        'doc_type_id' => 124,
                        'response_id' => $apiDocumentId,
                        'is_deleted' => 0,
                        'deleted_by' => null,
                        'created_at' => now(),
                        'updated_at' => now(),
                        'created_by' => Auth::id(),
                        'updated_by' => Auth::id(),
                    ]);
                }
            }

            $familyUpdate = [
                'next_level_role_id' => 15,
                'application_status' => 'ENQUIRY_PROCESSED',
                'enquiry_remarks' => $this->processRemarks,
                'enquiry_datetime' => now(),
                'enquiry_conducted_by' => Auth::id(),
                // 'updated_at' => now(),
                // 'updated_by' => Auth::id(),
                'ip_address' => request()->ip(),
            ];
            $familyUpdateQuery = DB::connection($this->connWrite)->table('dbt_apy.families')
                ->where('lgd_district_code', $dId)
                ->where('lgd_block_mc_code', $blockCode)
                ->where('lgd_gp_ward_code', $gpCode)
                ->where('id', $this->processFamilyId)
                ->where('is_deleted', false);
            $familyUpdateQuery->update($familyUpdate);
            $memberSelectQuery = DB::connection($this->conn)->table('dbt_apy.family_members')
                ->where('lgd_district_code', $dId)
                ->where('lgd_block_mc_code', $blockCode)
                ->where('lgd_gp_ward_code', $gpCode)
                ->where('family_id', $this->processFamilyId)
                ->where('is_deleted', false);
            $affectedMembers = $memberSelectQuery->select(['id', 'family_serial', 'lgd_district_code', 'next_level_role_id', 'application_status'])
                ->get();
            $memberUpdate = [
                'next_level_role_id' => 15,
                'application_status' => 'ENQUIRY_PROCESSED',
                // 'updated_at' => now(),
                // 'updated_by' => Auth::id(),
                'ip_address' => request()->ip(),
            ];
            $memberUpdateQuery = DB::connection($this->connWrite)->table('dbt_apy.family_members')
                ->where('lgd_district_code', $dId)
                ->where('lgd_block_mc_code', $blockCode)
                ->where('lgd_gp_ward_code', $gpCode)
                ->where('family_id', $this->processFamilyId)
                ->where('is_deleted', false);

            $memberUpdateQuery->update($memberUpdate);
            $old_data = [
                'next_level_role_id' => $family->next_level_role_id,
                'application_status' => $family->application_status,
            ];
            $insertData = [];
            foreach ($affectedMembers as $affectedMember) {
                $memberOldData = [
                    'next_level_role_id' => $affectedMember->next_level_role_id,
                    'application_status' => $affectedMember->application_status,
                ];
                $insertData[] = [
                    'tmp_application_id' => $family->tmp_application_id ?? null,
                    'lgd_district_code' => $affectedMember->lgd_district_code ?? $family->lgd_district_code ?? null,
                    'created_by_dist_code' => $family->created_by_dist_code ?? null,
                    'created_by_local_body_code' => $family->created_by_local_body_code ?? null,
                    'create_mode' => $family->create_mode ?? null,
                    'op_type' => 'ENQUIRY_PROCESSED',
                    'user_id' => Auth::id(),
                    'new_data' => json_encode($memberUpdate),
                    'old_data' => json_encode($memberOldData),
                    'remarks' => $this->processRemarks,
                    'ip_address' => request()->ip(),
                    'app_serial' => $family->app_serial ?? null,
                    'family_serial' => $affectedMember->family_serial ?? null,
                    'family_id' => $this->processFamilyId,
                    'member_id' => $affectedMember->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                    'reject_revert_cause_id' => null,
                ];
            }
            $insertData[] = [
                'tmp_application_id' => $family->tmp_application_id ?? null,
                'lgd_district_code' => $family->lgd_district_code ?? null,
                'created_by_dist_code' => $family->created_by_dist_code ?? null,
                'created_by_local_body_code' => $family->created_by_local_body_code ?? null,
                'create_mode' => $family->create_mode ?? null,
                'op_type' => 'ENQUIRY_PROCESSED',
                'user_id' => Auth::id(),
                'new_data' => json_encode($familyUpdate),
                'old_data' => json_encode($old_data),
                'remarks' => $this->processRemarks,
                'ip_address' => request()->ip(),
                'app_serial' => $family->app_serial ?? null,
                'family_serial' => null,
                'family_id' => $this->processFamilyId,
                'member_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
                'reject_revert_cause_id' => null,
            ];
            if (! empty($insertData)) {
                DB::connection($this->connWrite)->table('dbt_apy.accept_reject_info')->insert($insertData);
            }
            DB::connection($this->connWrite)->commit();
            $this->processModalOpen = false;
            $this->dispatch('toastr', ['type' => 'success', 'message' => 'Application forwarded to verifier successfully.']);
            $this->processFamilyId = null;
            $this->processRemarks = '';
        } catch (\Exception $e) {
            DB::connection($this->connWrite)->rollBack();
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Failed to forward application.']);
            Log::error('Send to verifier error: ' . $e->getMessage());
        }
    }

    public function sendToVerifierReject()
    {
        $this->validate([
            'revertReasonId' => 'required',
            'revertRemark' => $this->revertReasonId == 'RJO' ? 'required|string|max:500' : 'nullable|string|max:500',
        ]);

        if (empty($this->uploadedDocuments['124'])) {
            $this->dispatch('toastr', ['type' => 'error', 'message' => $this->revertDocName . ' is required.']);
            return;
        }

        try {
            $dId = $this->processDistrictId ?: $this->filterDistrict;
            $blockCode = $this->processBlockMcCode ?: $this->filterBlockUrban;
            $gpCode = $this->processGpWardCode ?: $this->filterGpWard;

            if ($dId) {
                $this->conn = ZoneDB::getReadConnection($dId);
                $this->connWrite = ZoneDB::getWriteConnection($dId);
            }
            DB::connection($this->connWrite)->beginTransaction();

            $familyQuery = DB::connection($this->conn)->table('dbt_apy.families')
                ->where('lgd_district_code', $dId)
                ->where('lgd_block_mc_code', $blockCode)
                ->where('lgd_gp_ward_code', $gpCode)
                ->where('id', $this->processFamilyId)
                ->where('is_deleted', false);
            $family = $familyQuery->select([
                'id',
                'tmp_application_id',
                'lgd_district_code',
                'lgd_block_mc_code',
                'lgd_gp_ward_code',
                'created_by_dist_code',
                'created_by_local_body_code',
                'app_serial',
                'next_level_role_id',
                'application_status',
                'create_mode',
            ])
                ->first();
            if (! $family) {
                DB::connection($this->connWrite)->rollBack();
                $this->dispatch('toastr', ['type' => 'error', 'message' => 'Application not found.']);
                return;
            }
            $expectedRoleId = 10;
            if ($family->next_level_role_id != $expectedRoleId) {
                DB::connection($this->connWrite)->rollBack();
                $this->dispatch('toastr', ['type' => 'error', 'message' => 'Application not found.']);
                $this->processModalOpen = false;
                return;
            }

            // Upload document to central storage server using DocumentService
            $apiDocumentId = null;
            if (isset($this->uploadedDocuments['124']) && $this->uploadedDocuments['124'] instanceof UploadedFile) {
                $file = $this->uploadedDocuments['124'];
                $documentService = app(\App\Services\DocumentService::class);
                $uploadRes = $documentService->uploadDocument($file);
                $apiDocumentId = $uploadRes['result']['documentId'] ?? null;

                if (empty($apiDocumentId)) {
                    throw new \Exception('Failed to obtain Document ID from Central Storage Service.');
                }

                $hofMember = DB::connection($this->conn)->table('dbt_apy.family_members')
                    ->where('lgd_district_code', $dId)
                    ->where('lgd_block_mc_code', $blockCode)
                    ->where('lgd_gp_ward_code', $gpCode)
                    ->where('family_id', $this->processFamilyId)
                    ->where('is_deleted', false)
                    ->where('is_hof', true)
                    ->select('id')
                    ->first();
                if (! $hofMember) {
                    $hofMember = DB::connection($this->conn)->table('dbt_apy.family_members')
                        ->where('lgd_district_code', $dId)
                        ->where('lgd_block_mc_code', $blockCode)
                        ->where('lgd_gp_ward_code', $gpCode)
                        ->where('family_id', $this->processFamilyId)
                        ->where('is_deleted', false)
                        ->orderBy('id', 'asc') // Get HOF
                        ->select('id')
                        ->first();
                }
                if ($hofMember) {
                    // Mark any old revert/support document as deleted
                    DB::connection($this->connWrite)->table('dbt_apy.family_member_documents')
                        ->where('lgd_district_code', $dId)
                        ->where('family_member_id', $hofMember->id)
                        ->where('doc_type_id', 124)
                        ->where('is_deleted', 0)
                        ->update(['is_deleted' => 1, 'updated_by' => Auth::id(), 'deleted_by' => Auth::id()]);
                    // Insert new document record
                    DB::connection($this->connWrite)->table('dbt_apy.family_member_documents')->insert([
                        'family_member_id' => $hofMember->id,
                        'lgd_district_code' => $family->lgd_district_code ?? $dId ?? null,
                        'doc_type_id' => 124,
                        'response_id' => $apiDocumentId,
                        'is_deleted' => 0,
                        'deleted_by' => null,
                        'created_at' => now(),
                        'updated_at' => now(),
                        'created_by' => Auth::id(),
                        'updated_by' => Auth::id(),
                    ]);
                }
            }

            $remarksValue = $this->revertReasonId === 'RJO' ? $this->revertRemark : ($this->reasons[$this->revertReasonId] ?? $this->revertRemark);

            $familyUpdate = [
                'next_level_role_id' => 13,
                'application_status' => 'ENQUIRY_REJECTED',
                'enquiry_remarks' => $remarksValue,
                'enquiry_datetime' => now(),
                'enquiry_conducted_by' => Auth::id(),
                'ip_address' => request()->ip(),
            ];
            $familyUpdateQuery = DB::connection($this->connWrite)->table('dbt_apy.families')
                ->where('lgd_district_code', $dId)
                ->where('lgd_block_mc_code', $blockCode)
                ->where('lgd_gp_ward_code', $gpCode)
                ->where('id', $this->processFamilyId)
                ->where('is_deleted', false);
            $familyUpdateQuery->update($familyUpdate);

            $memberSelectQuery = DB::connection($this->conn)->table('dbt_apy.family_members')
                ->where('lgd_district_code', $dId)
                ->where('lgd_block_mc_code', $blockCode)
                ->where('lgd_gp_ward_code', $gpCode)
                ->where('family_id', $this->processFamilyId)
                ->where('is_deleted', false);
            $affectedMembers = $memberSelectQuery->select(['id', 'family_serial', 'lgd_district_code', 'next_level_role_id', 'application_status'])
                ->get();
            $memberUpdate = [
                'next_level_role_id' => 13,
                'application_status' => 'ENQUIRY_REJECTED',
                'ip_address' => request()->ip(),
            ];
            $memberUpdateQuery = DB::connection($this->connWrite)->table('dbt_apy.family_members')
                ->where('lgd_district_code', $dId)
                ->where('lgd_block_mc_code', $blockCode)
                ->where('lgd_gp_ward_code', $gpCode)
                ->where('family_id', $this->processFamilyId)
                ->where('is_deleted', false);

            $memberUpdateQuery->update($memberUpdate);

            $old_data = [
                'next_level_role_id' => $family->next_level_role_id,
                'application_status' => $family->application_status,
            ];
            $insertData = [];
            foreach ($affectedMembers as $affectedMember) {
                $memberOldData = [
                    'next_level_role_id' => $affectedMember->next_level_role_id,
                    'application_status' => $affectedMember->application_status,
                ];
                $insertData[] = [
                    'tmp_application_id' => $family->tmp_application_id ?? null,
                    'lgd_district_code' => $affectedMember->lgd_district_code ?? $family->lgd_district_code ?? null,
                    'created_by_dist_code' => $family->created_by_dist_code ?? null,
                    'created_by_local_body_code' => $family->created_by_local_body_code ?? null,
                    'create_mode' => $family->create_mode ?? null,
                    'op_type' => 'ENQUIRY_REJECTED',
                    'user_id' => Auth::id(),
                    'new_data' => json_encode($memberUpdate),
                    'old_data' => json_encode($memberOldData),
                    'remarks' => $remarksValue,
                    'ip_address' => request()->ip(),
                    'app_serial' => $family->app_serial ?? null,
                    'family_serial' => $affectedMember->family_serial ?? null,
                    'family_id' => $this->processFamilyId,
                    'member_id' => $affectedMember->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                    'reject_revert_cause_id' => $this->revertReasonId,
                ];
            }
            $insertData[] = [
                'tmp_application_id' => $family->tmp_application_id ?? null,
                'lgd_district_code' => $family->lgd_district_code ?? null,
                'created_by_dist_code' => $family->created_by_dist_code ?? null,
                'created_by_local_body_code' => $family->created_by_local_body_code ?? null,
                'create_mode' => $family->create_mode ?? null,
                'op_type' => 'ENQUIRY_PROCESSED',
                'user_id' => Auth::id(),
                'new_data' => json_encode($familyUpdate),
                'old_data' => json_encode($old_data),
                'remarks' => $remarksValue,
                'ip_address' => request()->ip(),
                'app_serial' => $family->app_serial ?? null,
                'family_serial' => null,
                'family_id' => $this->processFamilyId,
                'member_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
                'reject_revert_cause_id' => $this->revertReasonId,
            ];
            if (! empty($insertData)) {
                DB::connection($this->connWrite)->table('dbt_apy.accept_reject_info')->insert($insertData);
            }
            DB::connection($this->connWrite)->commit();
            $this->processModalOpen = false;
            $this->dispatch('toastr', ['type' => 'success', 'message' => 'Application forwarded to verifier with reject recommendation successfully.']);
            $this->processFamilyId = null;
            $this->revertReasonId = '';
            $this->revertRemark = '';
        } catch (\Exception $e) {
            DB::connection($this->connWrite)->rollBack();
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Failed to forward application.']);
            Log::error('Send to verifier for reject error: ' . $e->getMessage());
        }
    }

    public function editEnquiry($familyId)
    {
        try {
            $dId = $this->processDistrictId ?: $this->filterDistrict;
            if ($dId) {
                $this->conn = ZoneDB::getReadConnection($dId);
            }
            $family = DB::connection($this->conn)->table('dbt_apy.families')
                ->where('lgd_district_code', $dId)
                ->where('id', $familyId)
                ->select(['tmp_application_id', 'lgd_district_code', 'create_mode', 'next_level_role_id'])
                ->first();

            if (! $family) {
                $this->dispatch('toastr', ['type' => 'error', 'message' => 'Application not found.']);

                return;
            }

            // $expectedRoleId = (strtolower($family->create_mode) === 'o') ? 11 : 10;
            $expectedRoleId = 10;
            if ($family->next_level_role_id != $expectedRoleId) {
                $this->dispatch('toastr', ['type' => 'error', 'message' => 'Application not found.']);
                $this->processModalOpen = false;

                return;
            }

            session()->forget([
                'annapurna_form_data',
                'annapurna_members',
                'annapurna_family_id',
                'annapurna_app_id',
                'annapurna_uploaded_documents',
            ]);

            session(['annapurna_is_enquiry_editing' => true]);

            $appId = $family->tmp_application_id ? $family->tmp_application_id : $familyId;
            $dId = $family->lgd_district_code ?? '';

            return redirect()->to(route('enquiry-form-edit') . '?app_id=' . urlencode(Crypt::encryptString($appId)) . '&d_id=' . urlencode(Crypt::encryptString($dId)));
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
            'revertRemark' => $this->revertReasonId == 'REO' ? 'required|string|max:500' : 'nullable|string|max:500',
        ]);

        try {
            $dId = $this->processDistrictId ?: $this->filterDistrict;
            $blockCode = $this->processBlockMcCode ?: $this->filterBlockUrban;
            $gpCode = $this->processGpWardCode ?: $this->filterGpWard;

            if ($dId) {
                $this->conn = ZoneDB::getReadConnection($dId);
                $this->connWrite = ZoneDB::getWriteConnection($dId);
            }
            DB::connection($this->connWrite)->beginTransaction();

            $family = DB::connection($this->conn)->table('dbt_apy.families')
                ->where('lgd_district_code', $dId)
                ->where('lgd_block_mc_code', $blockCode)
                ->where('lgd_gp_ward_code', $gpCode)
                ->where('id', $this->revertFamilyId)
                ->where('is_deleted', false)
                ->select([
                    'id',
                    'create_mode',
                    'next_level_role_id',
                    'application_status',
                    'tmp_application_id',
                    'lgd_district_code',
                    'created_by_dist_code',
                    'created_by_local_body_code',
                    'app_serial',
                ])
                ->first();
            if (! $family) {
                DB::connection($this->connWrite)->rollBack();
                $this->dispatch('toastr', ['type' => 'error', 'message' => 'Application not found.']);

                return;
            }
            // $expectedRoleId = (strtolower($family->create_mode) === 'o') ? 11 : 10;
            $expectedRoleId = 10;
            if ($family->next_level_role_id != $expectedRoleId) {
                DB::connection($this->connWrite)->rollBack();
                $this->dispatch('toastr', ['type' => 'error', 'message' => 'Application not found.']);
                $this->revertModalOpen = false;
                $this->processModalOpen = false;

                return;
            }
            if (empty($this->uploadedDocuments['124'])) {
                DB::connection($this->connWrite)->rollBack();
                $this->dispatch('toastr', ['type' => 'error', 'message' => 'Revert Document is required.']);
                return;
            }
            // Upload document to central storage server using DocumentService
            $apiDocumentId = null;
            if (isset($this->uploadedDocuments['124']) && $this->uploadedDocuments['124'] instanceof UploadedFile) {
                $file = $this->uploadedDocuments['124'];
                $documentService = app(\App\Services\DocumentService::class);
                $uploadRes = $documentService->uploadDocument($file);
                $apiDocumentId = $uploadRes['result']['documentId'] ?? null;

                if (empty($apiDocumentId)) {
                    throw new \Exception('Failed to obtain Document ID from Central Storage Service.');
                }

                $hofMember = DB::connection($this->conn)->table('dbt_apy.family_members')
                    ->where('lgd_district_code', $dId)
                    ->where('lgd_block_mc_code', $blockCode)
                    ->where('lgd_gp_ward_code', $gpCode)
                    ->where('family_id', $this->revertFamilyId)
                    ->where('is_deleted', false)
                    ->where('is_hof', true)
                    ->select('id')
                    ->first();
                if (! $hofMember) {
                    $hofMember = DB::connection($this->conn)->table('dbt_apy.family_members')
                        ->where('lgd_district_code', $dId)
                        ->where('lgd_block_mc_code', $blockCode)
                        ->where('lgd_gp_ward_code', $gpCode)
                        ->where('family_id', $this->revertFamilyId)
                        ->where('is_deleted', false)
                        ->orderBy('id', 'asc') // Get HOF
                        ->select('id')
                        ->first();
                }
                if ($hofMember) {
                    // Mark any old revert document as deleted
                    DB::connection($this->connWrite)->table('dbt_apy.family_member_documents')
                        ->where('lgd_district_code', $dId)
                        ->where('family_member_id', $hofMember->id)
                        ->where('doc_type_id', 124)
                        ->where('is_deleted', 0)
                        ->update(['is_deleted' => 1, 'updated_by' => Auth::id(), 'deleted_by' => Auth::id()]);
                    // Insert new document record
                    DB::connection($this->connWrite)->table('dbt_apy.family_member_documents')->insert([
                        'family_member_id' => $hofMember->id,
                        'lgd_district_code' => $family->lgd_district_code ?? $dId ?? null,
                        'doc_type_id' => 124,
                        'response_id' => $apiDocumentId,
                        'is_deleted' => 0,
                        'deleted_by' => null,
                        'created_at' => now(),
                        'updated_at' => now(),
                        'created_by' => Auth::id(),
                        'updated_by' => Auth::id(),
                    ]);
                }
            }

            $remarkData = [
                'reason_id' => $this->revertReasonId,
                'remark' => $this->revertRemark,
            ];
            $jsonRemark = json_encode($remarkData);
            // Revert condition given by user:
            // next level role id 7 for office created mode, 5 for citizen created mode
            // application_status = 'ENQUIRY_REVERTED'
            $nextLevelRoleId = (strtolower($family->create_mode) === 'o') ? 7 : 5;
            $familyUpdate = [
                'next_level_role_id' => $nextLevelRoleId,
                'application_status' => 'ENQUIRY_REVERTED',
                'enquiry_remarks' => $this->revertRemark,
                'enquiry_datetime' => now(),
                'enquiry_conducted_by' => Auth::id(),
                // 'updated_at' => now(),
                // 'updated_by' => Auth::id(),
                'ip_address' => request()->ip(),
            ];
            DB::connection($this->connWrite)->table('dbt_apy.families')
                ->where('lgd_district_code', $dId)
                ->where('lgd_block_mc_code', $blockCode)
                ->where('lgd_gp_ward_code', $gpCode)
                ->where('id', $this->revertFamilyId)
                ->where('created_by_dist_code', $family->created_by_dist_code)
                ->where('is_deleted', false)
                ->update($familyUpdate);
            $affectedMembers = DB::connection($this->conn)->table('dbt_apy.family_members')
                ->where('lgd_district_code', $dId)
                ->where('lgd_block_mc_code', $blockCode)
                ->where('lgd_gp_ward_code', $gpCode)
                ->where('family_id', $this->revertFamilyId)
                ->where('is_deleted', false)
                ->select(['id', 'family_serial', 'lgd_district_code', 'next_level_role_id', 'application_status'])
                ->get();
            $memberUpdate = [
                'next_level_role_id' => $nextLevelRoleId,
                'application_status' => 'ENQUIRY_REVERTED',
                // 'updated_at' => now(),
                // 'updated_by' => Auth::id(),
                'ip_address' => request()->ip(),
            ];
            DB::connection($this->connWrite)->table('dbt_apy.family_members')
                ->where('lgd_district_code', $dId)
                ->where('lgd_block_mc_code', $blockCode)
                ->where('lgd_gp_ward_code', $gpCode)
                ->where('family_id', $this->revertFamilyId)
                ->where('is_deleted', false)
                ->update($memberUpdate);
            $old_data = [
                'next_level_role_id' => $family->next_level_role_id,
                'application_status' => $family->application_status,
            ];

            $remarksValue = $this->revertReasonId === 'REO' ? $this->revertRemark : ($this->reasons[$this->revertReasonId] ?? $this->revertRemark);
            $insertData = [];
            foreach ($affectedMembers as $affectedMember) {
                $memberOldData = [
                    'next_level_role_id' => $affectedMember->next_level_role_id,
                    'application_status' => $affectedMember->application_status,
                ];
                $insertData[] = [
                    'tmp_application_id' => $family->tmp_application_id ?? null,
                    'lgd_district_code' => $affectedMember->lgd_district_code ?? $family->lgd_district_code ?? null,
                    'created_by_dist_code' => $family->created_by_dist_code ?? null,
                    'created_by_local_body_code' => $family->created_by_local_body_code ?? null,
                    'create_mode' => $family->create_mode ?? null,
                    'op_type' => 'ENQUIRY_REVERTED',
                    'user_id' => Auth::id(),
                    'new_data' => json_encode($memberUpdate),
                    'old_data' => json_encode($memberOldData),
                    'remarks' => $remarksValue,
                    'ip_address' => request()->ip(),
                    'app_serial' => $family->app_serial ?? null,
                    'family_serial' => $affectedMember->family_serial ?? null,
                    'family_id' => $this->revertFamilyId,
                    'member_id' => $affectedMember->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                    'reject_revert_cause_id' => $this->revertReasonId,
                ];
            }
            $insertData[] = [
                'tmp_application_id' => $family->tmp_application_id ?? null,
                'lgd_district_code' => $family->lgd_district_code ?? null,
                'created_by_dist_code' => $family->created_by_dist_code ?? null,
                'created_by_local_body_code' => $family->created_by_local_body_code ?? null,
                'create_mode' => $family->create_mode ?? null,
                'op_type' => 'ENQUIRY_REVERTED',
                'user_id' => Auth::id(),
                'new_data' => json_encode($familyUpdate),
                'old_data' => json_encode($old_data),
                'remarks' => $remarksValue,
                'ip_address' => request()->ip(),
                'app_serial' => $family->app_serial ?? null,
                'family_serial' => null,
                'family_id' => $this->revertFamilyId,
                'member_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
                'reject_revert_cause_id' => $this->revertReasonId,
            ];
            if (! empty($insertData)) {
                DB::connection($this->connWrite)->table('dbt_apy.accept_reject_info')->insert($insertData);
            }
            DB::connection($this->connWrite)->commit();
            $this->revertModalOpen = false;
            $this->processModalOpen = false;
            $this->dispatch('toastr', ['type' => 'success', 'message' => 'Application reverted successfully.']);
            $this->revertFamilyId = null;
            $this->revertRemark = '';
            $this->revertReasonId = '';
        } catch (\Exception $e) {
            DB::connection($this->connWrite)->rollBack();
            $this->dispatch('toastr', ['type' => 'error', 'message' => 'Failed to revert application.']);
            Log::error('Revert enquiry error: ' . $e->getMessage());
        }
    }
    public function setCurrentDoc($docTypeId)
    {
        $this->currentDocId = $docTypeId;
        $this->resetErrorBag('singleDocument');
        $this->currentDocMinSize = '10 KB';
        $this->currentDocMaxSize = '200 KB';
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
            'singleDocument' => 'required|file|min:10|max:200|mimes:jpg,jpeg,png,pdf',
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
        if (isset($this->uploadedDocuments[$docId])) {
            if ($this->uploadedDocuments[$docId] instanceof UploadedFile) {
                return [
                    'success' => true,
                    'data' => $this->uploadedDocuments[$docId]->temporaryUrl(),
                    'type' => $this->uploadedDocuments[$docId]->getMimeType(),
                ];
            } elseif (is_string($this->uploadedDocuments[$docId])) {
                $documentService = app(\App\Services\DocumentService::class);
                $response = $documentService->downloadDocument($this->uploadedDocuments[$docId]);
                if ($response->successful()) {
                    $fileData = $response->body();
                    $contentType = $response->header('Content-Type');
                    $base64 = base64_encode($fileData);
                    $typeString = is_array($contentType) ? ($contentType[0] ?? 'application/pdf') : ($contentType ?? 'application/pdf');
                    return [
                        'success' => true,
                        'data' => "data:{$typeString};base64,{$base64}",
                        'type' => $typeString,
                    ];
                }
            }
        }

        return ['success' => false, 'message' => 'Document not found'];
    }

    public function downloadDocument($docId)
    {
        if (isset($this->uploadedDocuments[$docId]) && $this->uploadedDocuments[$docId] instanceof UploadedFile) {
            $file = $this->uploadedDocuments[$docId];

            return response()->download($file->getRealPath(), $file->getClientOriginalName(), [
                'Content-Type' => $file->getMimeType(),
            ]);
        }
        $this->dispatch('toastr', ['type' => 'error', 'message' => 'Document not found.']);
    }
}

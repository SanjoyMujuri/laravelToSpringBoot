<?php

namespace App\Livewire;

use App\Facades\ZoneDB;
use App\Helpers\AadhaarHelper;
use App\Helpers\PdfReceiptHelper;
use App\Livewire\Traits\ValidatesAnnapurnaYojanaForm;
use App\Services\DocumentService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;

class AnnapurnaYojanaForm extends Component
{
    use ValidatesAnnapurnaYojanaForm;
    use WithFileUploads;
    public $schemeId;
    public $aadhaarDuplicateMessage = '';
    public $pendingDocuments = [];
    public $police_stations = [];
    public $schemeName;
    public $grievanceId;
    public $familyId = null;
    public $appId = null;
    public $createdByDistCode = null;
    public $createdByLocalBodyCode = null;
    // Form Navigation & Tabs
    public $activeMemberIndex = 0; // 0 = HOF, 1+ = Members
    public $activeSection = 'basic'; // basic, identity, bank, income, declaration
    // Form Data array
    public array $formData = [];

    // Master lists for location dropdowns
    public $districts = [];

    public $blocks = [];

    public $gps = [];

    public $assemblies = [];

    // Loaded from masterData.json
    public $genders = [];

    public $categories = [];

    public $rcTypes = [];

    public $liftingStatuses = [];

    public $landOwnershipTypes = [];

    public $electricityProviders = [];

    public $employmentNatures = [];

    /**
     * Returns all accepted employment nature values:
     * both the full strings from masterData.json and the
     * abbreviated values that the blade view stores.
     */
    protected function getAllowedEmploymentNatures(): array
    {
        $abbreviated = [
            'Salaried in Private',
            'Formal Sector Self-Employed',
            'Informal Sector Self-Employed',
        ];

        return array_unique(array_merge($this->employmentNatures, $abbreviated));
    }

    public $documentTypes = [];

    public $schoolTypes = [];

    public $schoolGrades = [];


    public $benefitSchemes = [];

    public $relations = [];

    public $religions = [];

    public $qualifications = [];

    // Dynamic list for family members (max 5)
    public array $members = [];

    // Status / Messages
    public $successMessage = null;

    public $errorMessage = null;

    public bool $showSubmitModal = false;

    // Success modal after final save
    public bool $showSuccessModal = false;

    public $submittedAppId = null;

    public $submittedHofName = null;

    public $submittedDate = null;

    // File Upload properties
    public $singleDocument;

    public $showUploadModal = false;

    public $currentDocId = null;

    public $currentDocMinSize = '';

    public $currentDocMaxSize = '';

    public $currentDocExtensions = '';

    public array $removedDocuments = [];

    public $uploadedDocuments = [];

    public $conn = null;

    // Dirty tracking — true when any field has changed since last save
    public bool $isDirty = false;

    public function mount($schemeId = 21, $schemeName = 'Annapurna Yojana', $grievanceId = null)
    {
        $this->conn = ZoneDB::getWriteConnection();
        $this->schemeId = $schemeId;
        $this->schemeName = $schemeName;
        $this->grievanceId = $grievanceId;
        $this->activeMemberIndex = 0;
        $this->activeSection = 'family_identity';

        // Clear session draft data to start fresh and avoid data retaining bugs
        session()->forget(['annapurna_form_data', 'annapurna_members', 'annapurna_family_id', 'annapurna_app_id', 'annapurna_uploaded_documents']);

        $this->uploadedDocuments = [];
        $this->pendingDocuments = [];
        $this->removedDocuments = [];

        // Initialize form structures
        $this->formData = [
            // HOF Details
            'hof_name' => '',
            'hof_dob' => '',
            'hof_gender' => '',
            'hof_aadhaar' => '',
            'hof_applying_for_ay' => '',
            'hof_ration_card_id' => '',
            'num_family_members' => 1,
            'contact_no' => '',
            'category' => '', // UR, UR-EWS, SC, ST, OBC, PVTG
            'religion' => '',
            'caste_certificate_no' => '',
            'ews_certificate_no' => '',
            'pvtg_certificate_no' => '',
            'hof_physical_disability' => '',
            'hof_physical_disability_percentage' => '',
            'hof_physical_disability_cert_no' => '',

            // Address details
            'state' => 'West Bengal',
            'district_id' => '',
            'rural_urban' => '', // 1 = Urban, 2 = Rural
            'blockurban' => '',
            'gpward' => '',
            'police_station' => '',
            'post_office' => '',
            'village_town' => '',
            'house_no' => '',
            'pincode' => '',

            // HOF EPIC details
            'hof_epic_no' => '',
            'hof_assembly_constituency' => '',
            'hof_part_no' => '',

            // Ration details (Section B)
            'has_digital_ration_card' => '',
            'ration_card_type' => '',
            'is_lifting_ration' => '',

            // Assets details (Section C)
            'has_pucca_rooms' => '',
            'owns_land' => '',
            'land_size_decimals' => '',
            'owns_4_wheeler' => '',
            'num_vehicles' => '',
            'vehicles' => [], // [{reg_no: '', model: ''}, ...] — one entry per vehicle,

            // HOF Assets (Health Insurance)
            'has_health_insurance' => '',
            'health_insurance_type' => '',
            'health_insurance_premium' => '',
            'health_insurance_sum_assured' => '',
            'swasthya_sathi_urn' => '',

            // Income / Profession details (Section D)
            'pays_tax' => '',
            'has_pan_card' => '',
            'hof_pan_name' => '',
            'hof_pan_no' => '',
            'hof_employment_nature' => [],
            'num_literate_adults' => '',
            'num_illiterate_adults' => '',
            'hof_literate_status' => '', // Literate / Illiterate
            'hof_highest_qualification' => '',
            'has_constitutional_post' => '',
            'constitutional_post_details' => '',
            'has_pensioner' => '',
            'pensioner_details' => '',
            'has_gst_reg' => '',
            'gstin' => '',
            'total_annual_income' => '',

            // Other identity documents (Section E)
            'hof_caa_applied' => '',         // Yes / No
            'hof_sir_tribunal_pending' => '', // Yes / No

            // Legacy fields kept for DB compatibility but no longer shown in the UI
            'hof_caa_status' => 'Not Applicable',
            'hof_caa_app_no' => '',
            'hof_caa_cert_no' => '',
            'hof_sir_status' => 'Not Applicable',
            'hof_sir_case_details' => '',

            // Children details (Section F)
            'children_school' => [
                ['name' => '', 'grade' => '', 'school_name' => '', 'school_type' => '', 'school_type_other' => ''],
            ],
            'children_vaccination' => [
                ['name' => '', 'status' => '', 'card_id' => '', 'last_vaccination_date' => '', 'reason_skipped' => ''],
            ],

            // Government Scheme Benefits (Section G)
            'hof_has_dbt_benefits' => '',
            'hof_dbt_benefits' => [
                ['scheme_name' => '', 'opt_out' => false],
            ],

            // Declaration & Consent (Section H)
            'agree_consent' => false,
        ];

        // Load masterData.json
        $masterDataPath = public_path('js/masterData.json');
        if (file_exists($masterDataPath)) {
            $masterData = json_decode(file_get_contents($masterDataPath), true);
            $this->genders = $masterData['genders'] ?? [];
            $this->categories = $masterData['categories'] ?? [];
            $this->rcTypes = $masterData['rcTypes'] ?? [];
            $this->liftingStatuses = $masterData['liftingStatuses'] ?? [];
            $this->landOwnershipTypes = $masterData['landOwnershipTypes'] ?? [];
            $this->electricityProviders = $masterData['electricityProviders'] ?? [];
            $this->employmentNatures = $masterData['employmentNatures'] ?? [];
            $this->documentTypes = $masterData['documentTypes'] ?? [];
            $this->schoolTypes = $masterData['schoolTypes'] ?? [];
            $this->schoolGrades = $masterData['schoolGrades'] ?? [];
            $this->benefitSchemes = $masterData['benefitSchemes'] ?? [];
            $this->relations = $masterData['relations'] ?? [];
            $this->religions = $masterData['religions'] ?? [];
            $this->qualifications = $masterData['qualifications'] ?? [];
        }

        // Load all districts from master-data file
        $rawDistricts = $this->getMasterDataArray('districts.js', 'districts');
        $districts = [];
        foreach ($rawDistricts as $d) {
            $obj = new \stdClass;
            $obj->id = $d['id'];
            $obj->name = strtoupper($d['text']);
            $districts[] = $obj;
        }
        usort($districts, function ($a, $b) {
            return strcmp($a->name, $b->name);
        });
        $this->districts = $districts;

        // Load all assemblies from master-data file
        $this->assemblies = $this->getMasterDataArray('assemblies.js', 'assemblies');

        // Start with empty members list
        $this->members = [];

        // Initialize created_by location codes from session
        $selectLgd = session('lgd_session');
        if (! empty($selectLgd['district_id'])) {
            $this->createdByDistCode = (int) Crypt::decryptString($selectLgd['district_id']);
            // Lock the district field to the logged-in user's district
            $this->formData['district_id'] = $this->createdByDistCode;
        }
        if (! empty($selectLgd['block_id'])) {
            $this->createdByLocalBodyCode = (int) Crypt::decryptString($selectLgd['block_id']);
        }
        if (! empty($selectLgd['subdivision_id'])) {
            $this->createdByLocalBodyCode = (int) Crypt::decryptString($selectLgd['subdivision_id']);
        }

        // Pre-load blocks and police stations for the locked district
        if (! empty($this->formData['district_id'])) {
            $this->loadPoliceStations();
        }
    }

    public function updatedFormDataDistrictId($value)
    {
        $this->formData['blockurban'] = '';
        $this->formData['gpward'] = '';
        $this->formData['police_station'] = '';
        $this->blocks = [];
        $this->gps = [];
        $this->police_stations = [];
        $this->loadBlocks();
        $this->loadPoliceStations();
        $this->isDirty = true;
    }

    public function updatedFormDataRuralUrban($value)
    {
        $this->formData['blockurban'] = '';
        $this->formData['gpward'] = '';
        $this->blocks = [];
        $this->gps = [];
        $this->loadBlocks();
        $this->isDirty = true;
    }

    public function updatedFormDataBlockurban($value)
    {
        $this->formData['gpward'] = '';
        $this->gps = [];
        $this->loadGps();
        $this->isDirty = true;
    }

    public function updatedFormDataGpward($value)
    {
        if (! empty($value)) {
            $this->isDirty = true;
        }
    }

    /**
     * When num_vehicles changes, resize the vehicles array to match.
     * Existing entries are preserved; new ones are added as empty rows.
     */
    public function updatedFormDataNumVehicles($value)
    {
        $count = max(0, (int) $value);
        $current = $this->formData['vehicles'] ?? [];

        if ($count > count($current)) {
            // Add empty rows
            for ($i = count($current); $i < $count; $i++) {
                $current[] = ['reg_no' => '', 'model' => ''];
            }
        } elseif ($count < count($current)) {
            // Trim excess rows
            $current = array_slice($current, 0, $count);
        }

        $this->formData['vehicles'] = $current;
        $this->isDirty = true;
    }

    /**
     * Livewire hook: fires whenever ANY formData field changes.
     * Marks the form as dirty and implements conditional cleanup.
     */
    public function updatedFormData($value, $field)
    {
        $skipFields = ['district_id', 'rural_urban', 'blockurban', 'gpward'];
        if (! in_array($field, $skipFields)) {
            $this->isDirty = true;
        }

        // Cleanup conditional fields
        if ($field === 'owns_4_wheeler' && $value === 'No') {
            $this->formData['num_vehicles'] = '';
            $this->formData['vehicles'] = [];
        } elseif ($field === 'owns_land' && $value === 'No') {
            $this->formData['land_size_decimals'] = '';
        } elseif ($field === 'has_pan_card' && $value === 'No') {
            $this->formData['hof_pan_name'] = '';
            $this->formData['hof_pan_no'] = '';
        } elseif ($field === 'has_health_insurance' && $value === 'No') {
            $this->formData['health_insurance_type'] = '';
            $this->formData['health_insurance_premium'] = '';
            $this->formData['health_insurance_sum_assured'] = '';
            $this->formData['swasthya_sathi_urn'] = '';
        } elseif ($field === 'health_insurance_type' && $value !== 'Government') {
            $this->formData['swasthya_sathi_urn'] = '';
        } elseif ($field === 'has_constitutional_post' && $value !== 'Yes') {
            $this->formData['constitutional_post_details'] = '';
        } elseif ($field === 'has_gst_reg' && $value !== 'Yes') {
            $this->formData['gstin'] = '';
        } elseif ($field === 'has_pensioner' && $value !== 'Yes') {
            $this->formData['pensioner_details'] = '';
        } elseif ($field === 'has_digital_ration_card' && $value === 'No') {
            $this->formData['ration_card_type'] = '';
            $this->formData['hof_ration_card_id'] = '';
        } elseif ($field === 'hof_caa_status' && $value === 'Not Applicable') {
            $this->formData['hof_caa_app_no'] = '';
            $this->formData['hof_caa_cert_no'] = '';
        } elseif ($field === 'hof_sir_status' && $value !== 'Yes') {
            $this->formData['hof_sir_case_details'] = '';
        } elseif ($field === 'hof_physical_disability' && $value === 'No') {
            $this->formData['hof_physical_disability_percentage'] = '';
            $this->formData['hof_physical_disability_cert_no'] = '';
        } elseif ($field === 'hof_has_dbt_benefits' && $value !== 'Yes') {
            $this->formData['hof_dbt_benefits'] = [
                ['scheme_name' => '', 'opt_out' => false],
            ];
        }

        if ($field === 'hof_gender' || $field === 'hof_dob') {
            if (! $this->isHofFemale25to60()) {
                $this->formData['hof_applying_for_ay'] = 'No';
            } else {
                $this->formData['hof_applying_for_ay'] = '';
            }
        }

        if ($field === 'hof_literate_status') {
            if ($value === 'Illiterate') {
                $this->formData['hof_highest_qualification'] = '';
            } else {
                $this->formData['hof_highest_qualification'] = $value;
            }
            $this->calculateAdultLiteracyCounts();
        }
    }

    /**
     * Livewire hook: fires whenever any member field changes.
     */
    public function updatedMembers($value, $field)
    {
        $this->isDirty = true;

        // $field format is like: "0.applying_for_ay", "1.bank_name", etc.
        $parts = explode('.', $field);



        if (count($parts) === 2) {
            $index = (int) $parts[0];
            $subField = $parts[1];

            if (isset($this->members[$index])) {
                if ($subField === 'has_digital_ration_card' && $value === 'No') {
                    $this->members[$index]['ration_card_no'] = '';
                    $this->members[$index]['ration_card_type'] = '';
                } elseif ($subField === 'has_health_insurance' && $value === 'No') {
                    $this->members[$index]['health_insurance_type'] = '';
                    $this->members[$index]['health_insurance_premium'] = '';
                    $this->members[$index]['health_insurance_sum_assured'] = '';
                    $this->members[$index]['swasthya_sathi_urn'] = '';
                } elseif ($subField === 'health_insurance_type' && $value !== 'Government') {
                    $this->members[$index]['swasthya_sathi_urn'] = '';
                } elseif ($subField === 'has_pan_card' && $value === 'No') {
                    $this->members[$index]['pan_name'] = '';
                    $this->members[$index]['pan_no'] = '';
                } elseif ($subField === 'caa_status' && $value === 'Not Applicable') {
                    $this->members[$index]['caa_app_no'] = '';
                    $this->members[$index]['caa_cert_no'] = '';
                } elseif ($subField === 'sir_status' && $value !== 'Yes') {
                    $this->members[$index]['sir_case_details'] = '';
                } elseif ($subField === 'physical_disability' && $value === 'No') {
                    $this->members[$index]['physical_disability_percentage'] = '';
                    $this->members[$index]['physical_disability_cert_no'] = '';
                } elseif ($subField === 'vaccination_status') {
                    if ($value === 'Yes') {
                        $this->members[$index]['vaccination_skip_reason_or_date'] = '';
                    } elseif ($value === 'No') {
                        $this->members[$index]['vaccination_card_id'] = '';
                    } elseif (empty($value)) {
                        $this->members[$index]['vaccination_card_id'] = '';
                        $this->members[$index]['vaccination_skip_reason_or_date'] = '';
                    }
                } elseif ($subField === 'literate_status') {
                    if ($value !== 'Literate') {
                        $this->members[$index]['highest_qualification'] = '';
                    }
                    $this->calculateAdultLiteracyCounts();
                } elseif ($subField === 'member_type') {
                    if ($value === 'child') {
                        $this->members[$index]['literate_status'] = '';
                        $this->members[$index]['highest_qualification'] = '';
                    } else {
                        $this->members[$index]['school_grade'] = '';
                        $this->members[$index]['school_name'] = '';
                        $this->members[$index]['school_type'] = '';
                        $this->members[$index]['school_type_other'] = '';
                        $this->members[$index]['vaccination_status'] = '';
                        $this->members[$index]['vaccination_card_id'] = '';
                        $this->members[$index]['vaccination_skip_reason_or_date'] = '';
                    }
                    $this->calculateAdultLiteracyCounts();
                } elseif ($subField === 'has_dbt_benefits' && $value !== 'Yes') {
                    $this->members[$index]['dbt_benefits'] = [
                        ['scheme_name' => '', 'opt_out' => false],
                    ];
                } elseif ($subField === 'dob' || $subField === 'gender') {
                    if (! $this->isMemberFemale25to60($index)) {
                        $this->members[$index]['applying_for_ay'] = 'No';
                    } else {
                        $this->members[$index]['applying_for_ay'] = '';
                    }
                }
            }
        }
    }

    /**
     * Save draft immediately only when dirty (called after any field change).
     * Uses a debounce-like guard: skips if nothing changed.
     */
    public function saveDraftIfDirty()
    {
        if ($this->isDirty) {
            $this->saveDraft();
        }
    }

    public function loadBlocks()
    {
        $districtId = $this->formData['district_id'] ?? null;
        $ruralUrban = $this->formData['rural_urban'] ?? null;

        if (! $districtId || ! $ruralUrban) {
            return;
        }

        $blocks = [];
        if ($ruralUrban == 2) {
            $rawBlocks = $this->getMasterDataArray('blocks.js', 'blocks');
            foreach ($rawBlocks as $b) {
                if (isset($b['district_code']) && (string) $b['district_code'] === (string) $districtId) {
                    $obj = new \stdClass;
                    $obj->id = $b['id'];
                    $obj->name = strtoupper($b['text']);
                    $blocks[] = $obj;
                }
            }
        } else {
            $rawUlbs = $this->getMasterDataArray('ulbs.js', 'ulbs');
            foreach ($rawUlbs as $u) {
                if (isset($u['district_code']) && (string) $u['district_code'] === (string) $districtId) {
                    $obj = new \stdClass;
                    $obj->id = $u['id'];
                    $obj->name = strtoupper($u['text']);
                    $blocks[] = $obj;
                }
            }
        }

        usort($blocks, function ($a, $b) {
            return strcmp($a->name, $b->name);
        });

        $this->blocks = $blocks;
    }

    public function loadPoliceStations()
    {
        $districtId = $this->formData['district_id'] ?? null;
        if (! $districtId) {
            $this->police_stations = [];

            return;
        }

        $rawPoliceStations = $this->getMasterDataArray('police_stations.js', 'police_stations');
        $police_stations = [];
        foreach ($rawPoliceStations as $ps) {
            if (isset($ps['district_code']) && (string) $ps['district_code'] === (string) $districtId) {
                $obj = new \stdClass;
                $obj->id = $ps['id'];
                $obj->name = strtoupper($ps['text']);
                $police_stations[] = $obj;
            }
        }

        usort($police_stations, function ($a, $b) {
            return strcmp($a->name, $b->name);
        });

        $this->police_stations = $police_stations;
    }

    public function loadGps()
    {
        $blockUrbanId = $this->formData['blockurban'] ?? null;
        $ruralUrban = $this->formData['rural_urban'] ?? null;

        if (! $blockUrbanId || ! $ruralUrban) {
            return;
        }

        $gps = [];
        if ($ruralUrban == 2) {
            $rawGps = $this->getMasterDataArray('gps.js', 'gps');
            foreach ($rawGps as $g) {
                if (isset($g['block_code']) && (string) $g['block_code'] === (string) $blockUrbanId) {
                    $obj = new \stdClass;
                    $obj->id = $g['id'];
                    $obj->name = strtoupper($g['text']);
                    $gps[] = $obj;
                }
            }
        } else {
            $rawWards = $this->getMasterDataArray('ulb_wards.js', 'ulb_wards');
            foreach ($rawWards as $w) {
                if (isset($w['urban_body_code']) && (string) $w['urban_body_code'] === (string) $blockUrbanId) {
                    $obj = new \stdClass;
                    $obj->id = $w['id'];
                    $obj->name = strtoupper($w['text']);
                    $gps[] = $obj;
                }
            }
        }

        usort($gps, function ($a, $b) {
            return strcmp($a->name, $b->name);
        });

        $this->gps = $gps;
    }

    public function getFilteredAssemblies()
    {
        $assemblies = $this->getMasterDataArray('assemblies.js', 'assemblies');
        usort($assemblies, function ($a, $b) {
            // return strcmp($a['text'] ?? '', $b['text'] ?? '');
            return ($a['id'] ?? 0) <=> ($b['id'] ?? 0);
        });

        return array_values($assemblies);
    }

    public function getEmptyMemberStructure()
    {
        return [
            'name' => '',
            'dob' => '',
            'gender' => '',
            'relation' => '',
            'aadhaar' => '',
            'contact_no' => '',
            'applying_for_ay' => '',
            'religion' => '',
            'epic_no' => '',
            'assembly_constituency' => '',
            'part_no' => '',
            'physical_disability' => '',
            'physical_disability_percentage' => '',
            'physical_disability_cert_no' => '',

            'member_type' => 'adult', // adult or child
            'school_grade' => '',
            'school_name' => '',
            'school_type' => '',
            'school_type_other' => '',
            'vaccination_card_id' => '',
            'vaccination_status' => '',
            'vaccination_skip_reason_or_date' => '',

            // Section B (Ration Card / Food Subsidy)
            'has_digital_ration_card' => '',
            'ration_card_no' => '',
            'ration_card_type' => '',
            'is_lifting_ration' => '',

            // Section C (Health Insurance)
            'has_health_insurance' => '',
            'health_insurance_type' => '',
            'health_insurance_premium' => '',
            'health_insurance_sum_assured' => '',
            'swasthya_sathi_urn' => '',

            // Section D (Income/PAN/Education)
            'has_pan_card' => '',
            'pan_name' => '',
            'pan_no' => '',
            'employment_nature' => '',
            'literate_status' => '',
            /* 'highest_qualification'  => '', */

            // Section E (CAA / SIR — simplified checkboxes)
            'caa_applied' => '',         // Yes / No
            'sir_tribunal_pending' => '', // Yes / No

            // Legacy fields kept for DB compatibility but no longer shown in the UI
            'caa_status' => 'Not Applicable',
            'caa_app_no' => '',
            'caa_cert_no' => '',
            'sir_status' => 'Not Applicable',
            'sir_case_details' => '',

            // Section G (Government Scheme Benefits)
            'has_dbt_benefits' => '',
            'dbt_benefits' => [
                ['scheme_name' => '', 'opt_out' => false],
            ],
        ];
    }

    public function updatedFormDataNumFamilyMembers($value)
    {
        $value = (int) $value;
        if ($value < 1) {
            $value = 1;
            $this->formData['num_family_members'] = 1;
        }

        if ($value > 20) {
            $this->dispatch('toastr', [
                'type' => 'error',
                'message' => 'Maximum 20 members are allowed.',
            ]);
            return redirect(request()->header('Referer'));
        }

        $neededMembers = $value - 1;
        $currentCount = count($this->members);

        if ($neededMembers > $currentCount) {
            // Add empty members
            for ($i = $currentCount; $i < $neededMembers; $i++) {
                $this->members[] = $this->getEmptyMemberStructure();
            }
        } elseif ($neededMembers < $currentCount) {
            // Truncate members
            $this->members = array_slice($this->members, 0, $neededMembers);
        }

        if ($this->activeMemberIndex > count($this->members)) {
            $this->activeMemberIndex = count($this->members);
        }
        $this->calculateAdultLiteracyCounts();
    }

    public function addMember()
    {
        if (count($this->members) >= 19) {
            $this->dispatch('toastr', [
                'type' => 'error',
                'message' => 'Maximum 20 members are allowed.',
            ]);
            return redirect(request()->header('Referer'));
        }

        try {
            $this->validateMember($this->activeMemberIndex);
        } catch (ValidationException $e) {
            $this->dispatch('hideLoader');
            throw $e;
        }

        // Adding a member is always a structural change — force save
        $this->isDirty = true;
        $this->saveDraft();

        $this->members[] = $this->getEmptyMemberStructure();
        $this->formData['num_family_members'] = count($this->members) + 1;

        // Recalculate literacy counts so HOF section-D stays valid
        $this->calculateAdultLiteracyCounts();

        // Auto-switch to the new member tab on basic info section
        $this->activeMemberIndex = count($this->members);
        $this->activeSection = 'family_identity';
        $this->dispatch('hideLoader');
    }

    public function removeMember($index)
    {
        unset($this->members[$index]);
        $this->members = array_values($this->members);
        $this->formData['num_family_members'] = count($this->members) + 1;

        if ($this->activeMemberIndex > count($this->members)) {
            $this->activeMemberIndex = count($this->members);
        }

        // Recalculate literacy counts
        $this->calculateAdultLiteracyCounts();

        // Adjust uploaded documents for shifted members
        $newDocs = [];
        foreach ($this->uploadedDocuments as $key => $val) {
            if (preg_match('/^(\d+)_member_(\d+)(.*)$/', $key, $matches)) {
                $baseId = $matches[1];
                $mIdx = (int) $matches[2];
                $suffix = $matches[3];
                if ($mIdx === $index) {
                    continue;
                } elseif ($mIdx > $index) {
                    $newDocs["{$baseId}_member_" . ($mIdx - 1) . $suffix] = $val;
                } else {
                    $newDocs[$key] = $val;
                }
            } else {
                $newDocs[$key] = $val;
            }
        }
        $this->uploadedDocuments = $newDocs;
        session(['annapurna_uploaded_documents' => $this->uploadedDocuments]);

        // Removing a member is always a structural change — force save
        $this->isDirty = true;
        $this->saveDraft();
        $this->dispatch('hideLoader');
    }



    public function addHofDbtBenefit()
    {
        $this->formData['hof_dbt_benefits'][] = ['scheme_name' => '', 'opt_out' => false];
        $this->isDirty = true;
    }

    public function removeHofDbtBenefit($index)
    {
        if (count($this->formData['hof_dbt_benefits']) > 1) {
            unset($this->formData['hof_dbt_benefits'][$index]);
            $this->formData['hof_dbt_benefits'] = array_values($this->formData['hof_dbt_benefits']);
        } else {
            $this->formData['hof_dbt_benefits'] = [
                ['scheme_name' => '', 'opt_out' => false],
            ];
        }
        $this->isDirty = true;
    }

    public function addMemberDbtBenefit($mIndex)
    {
        if (isset($this->members[$mIndex])) {
            $this->members[$mIndex]['dbt_benefits'][] = ['scheme_name' => '', 'opt_out' => false];
            $this->isDirty = true;
        }
    }

    public function removeMemberDbtBenefit($mIndex, $bIndex)
    {
        if (isset($this->members[$mIndex])) {
            if (count($this->members[$mIndex]['dbt_benefits']) > 1) {
                unset($this->members[$mIndex]['dbt_benefits'][$bIndex]);
                $this->members[$mIndex]['dbt_benefits'] = array_values($this->members[$mIndex]['dbt_benefits']);
            } else {
                $this->members[$mIndex]['dbt_benefits'] = [
                    ['scheme_name' => '', 'opt_out' => false],
                ];
            }
            $this->isDirty = true;
        }
    }

    public function isSectionClickable($section)
    {
        $sectionsList = array_keys($this->getSections());
        $targetIndex = array_search($section, $sectionsList);
        $currentIndex = array_search($this->activeSection, $sectionsList);

        if ($targetIndex === false || $currentIndex === false) {
            return false;
        }

        // Always allow clicking the current section or going backward
        if ($targetIndex <= $currentIndex) {
            return true;
        }

        // Going forward: all sections from 0 up to targetIndex - 1 must be filled
        for ($i = 0; $i < $targetIndex; $i++) {
            if (! $this->isSectionFilled($this->activeMemberIndex, $sectionsList[$i])) {
                return false;
            }
        }

        return true;
    }

    public function isMemberClickable($mIndex)
    {
        // Always allow clicking the active member or going backward
        if ($mIndex <= $this->activeMemberIndex) {
            return true;
        }

        // Going forward: all members from 0 up to mIndex - 1 must be fully filled
        for ($m = 0; $m < $mIndex; $m++) {
            if (! $this->isMemberFullyFilled($m)) {
                return false;
            }
        }

        return true;
    }

    public function selectMember($index)
    {
        try {
            if ($index > $this->activeMemberIndex) {
                // Going forwards: validate current and intermediate members first
                for ($m = $this->activeMemberIndex; $m < $index; $m++) {
                    try {
                        $this->validateMember($m);
                    } catch (ValidationException $e) {
                        throw $e;
                    }
                }

                // Check if target member is clickable
                if (! $this->isMemberClickable($index)) {
                    $this->dispatch('toastr', [
                        'type' => 'error',
                        'message' => 'Please fill and save the current member details first.',
                    ]);

                    return;
                }
            }
            if (! empty($this->pendingDocuments)) {
                $this->isDirty = true;
            }
            $this->uploadPendingDocuments();
            // Only save if something actually changed
            // if ($this->isDirty) {
            //     $this->saveDraft();
            // }
            $this->activeMemberIndex = $index;

            // Ensure the active section is valid for the newly selected member
            $validSections = array_keys($this->getSections());
            if (! in_array($this->activeSection, $validSections)) {
                $this->activeSection = 'family_identity';
            }
        } finally {
            $this->dispatch('hideLoader');
        }
    }

    public function selectSection($section)
    {
        try {
            $sectionsList = array_keys($this->getSections());
            $indexX = array_search($this->activeSection, $sectionsList);
            $indexY = array_search($section, $sectionsList);

            if ($indexX !== false && $indexY !== false && $indexY > $indexX) {
                // Check if target section is clickable
                if (! $this->isSectionClickable($section)) {
                    $this->dispatch('toastr', [
                        'type' => 'error',
                        'message' => 'Please fill and save the current section details first.',
                    ]);

                    return;
                }
                // Going forwards: validate intermediate sections for the current member
                for ($i = $indexX; $i < $indexY; $i++) {
                    $sectionToValidate = $sectionsList[$i];
                    try {
                        $this->validateSection($sectionToValidate);
                    } catch (ValidationException $e) {
                        $this->activeSection = $sectionToValidate;
                        throw $e;
                    }
                }
            }

            if ($section === 'declaration') {
                try {
                    $this->validateMember($this->activeMemberIndex);
                } catch (ValidationException $e) {
                    throw $e;
                }

                if (! $this->areAllMembersFullyFilled()) {
                    $this->dispatch('toastr', [
                        'type' => 'error',
                        'message' => 'Please fill all family member details first.',
                    ]);

                    return;
                }

                if ($this->isDirty) {
                    $this->saveDraft();
                }
            }

            if (! empty($this->pendingDocuments)) {
                $this->isDirty = true;
            }
            $this->uploadPendingDocuments();

            // Only hit DB if something actually changed
            // if ($this->isDirty) {
            //     $this->saveDraft();
            // }
            $this->activeSection = $section;
        } finally {
            $this->dispatch('hideLoader');
        }
    }

    public function saveAndSelectSection($section)
    {
        try {
            $this->validateSection($this->activeSection);
            if (! empty($this->pendingDocuments)) {
                $this->isDirty = true;
            }
            $this->uploadPendingDocuments();
            if ($this->isDirty) {
                $this->saveDraft();
            }
            $this->selectSection($section);
        } catch (ValidationException $e) {
            $this->dispatch('hideLoader');
            throw $e;
        }
    }

    public function saveAndSelectMember($index)
    {
        try {
            $this->validateSection($this->activeSection);
            if (! empty($this->pendingDocuments)) {
                $this->isDirty = true;
            }
            $this->uploadPendingDocuments();
            if ($this->isDirty) {
                $this->saveDraft();
            }
            $this->selectMember($index);
            $this->selectSection('family_identity');
        } catch (ValidationException $e) {
            $this->dispatch('hideLoader');
            throw $e;
        }
    }

    private function validateMember($memberIndex)
    {
        $originalMemberIndex = $this->activeMemberIndex;
        $originalSection = $this->activeSection;

        $this->activeMemberIndex = $memberIndex;

        $sectionsList = array_keys($this->getSections());
        foreach ($sectionsList as $sec) {
            if ($sec === 'declaration') {
                continue;
            }
            try {
                $this->validateSection($sec);
            } catch (ValidationException $e) {
                $this->activeSection = $sec;
                throw $e;
            }
        }

        $this->activeMemberIndex = $originalMemberIndex;
        $this->activeSection = $originalSection;
    }

    public function getSections()
    {
        $sections = [
            'family_identity' => ['label' => 'A. Family Identity', 'bengali' => 'পারিবারিক পরিচিতি'],
            'ration_subsidy' => ['label' => 'B. Ration Card / Food Subsidy', 'bengali' => 'রেশন কার্ড / খাদ্য ভর্তুকি'],
            'assets' => ['label' => 'C. Family Assets', 'bengali' => 'পারিবারিক সম্পত্তি'],
            'income_profession' => ['label' => 'D. Income/Profession', 'bengali' => 'আয় ও পেশা'],
            'other_docs' => ['label' => 'E. Other Identity Documents', 'bengali' => 'অন্যান্য পরিচয়পত্র'],
            'social_dependents' => ['label' => 'F. Social Status & Dependents', 'bengali' => 'সামাজিক মর্যাদা ও নির্ভরশীল সদস্য'],
            'gov_benefits' => ['label' => 'G. Gov Benefits', 'bengali' => 'সরকারি প্রকল্পের সুবিধা'],
        ];

        $isMember = ($this->activeMemberIndex > 0);

        if ($isMember) {
            $index = $this->activeMemberIndex - 1;
            $member = $this->members[$index] ?? null;
            $isChild = $member && ($member['member_type'] ?? 'adult') === 'child';

            if ($isChild) {
                // Child members only need A, F
                unset($sections['ration_subsidy']);
                unset($sections['assets']);
                unset($sections['income_profession']);
                unset($sections['other_docs']);
                unset($sections['gov_benefits']);
            } else {
                // Adult members need A, B, C, D, E, G (F is hidden)
                unset($sections['social_dependents']);
            }
        } else {
            // HOF needs A, B, C, D, E, G (F is hidden)
            unset($sections['social_dependents']);
        }

        return $sections;
    }

    public function nextSection()
    {
        try {
            $this->validateSection($this->activeSection);
            if (! empty($this->pendingDocuments)) {
                $this->isDirty = true;
            }
            $this->uploadPendingDocuments();

            // Only persist to DB if something actually changed
            if ($this->isDirty) {
                $this->saveDraft();
            }

            $sections = array_keys($this->getSections());
            $currentIndex = array_search($this->activeSection, $sections);

            if ($currentIndex !== false && $currentIndex < count($sections) - 1) {
                $nextSec = $sections[$currentIndex + 1];
                if ($nextSec === 'declaration' && ! $this->areAllMembersFullyFilled()) {
                    return;
                }
                $this->activeSection = $nextSec;
            }
        } finally {
            $this->dispatch('hideLoader');
        }
    }

    // public function previousSection()
    // {
    //     try {
    //         $sections = array_keys($this->getSections());
    //         $currentIndex = array_search($this->activeSection, $sections);

    //         if ($currentIndex !== false && $currentIndex > 0) {
    //             $this->activeSection = $sections[$currentIndex - 1];
    //         }
    //     } finally {
    //         $this->dispatch('hideLoader');
    //     }
    // }

    // public function openPreview()
    // {
    //     $this->dispatch('openFormPreview', [
    //         'formData'   => $this->formData,
    //         'members'    => $this->members,
    //         'districts'  => json_decode(json_encode($this->districts), true),
    //         'blocks'     => json_decode(json_encode($this->blocks), true),
    //         'gps'        => json_decode(json_encode($this->gps), true),
    //         'assemblies' => json_decode(json_encode($this->assemblies), true),
    //     ]);
    // }

    public function isSectionFilled($memberIndex, $section)
    {
        if ($memberIndex === 0) {
            if ($section === 'family_identity') {
                $category = $this->formData['category'] ?? '';
                $certOk = true; // Made optional as requested

                $epicOk = true;
                if ($this->getAgeFromDob($this->formData['hof_dob'] ?? '') >= 18) {
                    $epicOk = ! empty($this->formData['hof_epic_no']) && ! empty($this->formData['hof_assembly_constituency']) && ! empty($this->formData['hof_part_no']);
                } elseif (! empty($this->formData['hof_epic_no'])) {
                    $epicOk = ! empty($this->formData['hof_assembly_constituency']) && ! empty($this->formData['hof_part_no']);
                }

                return ! empty($this->formData['hof_name']) &&
                    ! empty($this->formData['hof_dob']) &&
                    ! empty($this->formData['hof_gender']) &&
                    ! empty($this->formData['contact_no']) &&
                    strlen($this->formData['contact_no']) === 10 &&
                    ! empty($category) &&
                    $certOk &&
                    $epicOk &&
                    ! empty($this->formData['district_id']) &&
                    ! empty($this->formData['rural_urban']) &&
                    ! empty($this->formData['blockurban']) &&
                    ! empty($this->formData['gpward']) &&
                    ! empty($this->formData['village_town']) &&
                    ! empty($this->formData['police_station']) &&
                    ! empty($this->formData['post_office']) &&
                    ! empty($this->formData['pincode']) &&
                    strlen($this->formData['pincode']) === 6 &&
                    ! empty($this->formData['hof_aadhaar']) &&
                    strlen($this->formData['hof_aadhaar']) === 12 &&
                    ! empty($this->formData['hof_physical_disability']) &&
                    ! empty($this->formData['religion']);
            }

            if ($section === 'ration_subsidy') {
                $hasCard = $this->formData['has_digital_ration_card'] ?? '';
                if ($hasCard === 'Yes' && empty($this->formData['ration_card_type'])) {
                    return false;
                }
                return true;
            }
            if ($section === 'assets') {
                if (
                    empty($this->formData['has_pucca_rooms']) ||
                    empty($this->formData['owns_land']) ||
                    empty($this->formData['owns_4_wheeler']) ||
                    empty($this->formData['has_health_insurance'])
                ) {
                    return false;
                }
                if ($this->formData['owns_land'] === 'Yes' && empty($this->formData['land_size_decimals'])) {
                    return false;
                }
                if ($this->formData['owns_4_wheeler'] === 'Yes') {
                    if (empty($this->formData['num_vehicles'])) {
                        return false;
                    }
                    foreach ($this->formData['vehicles'] ?? [] as $vehicle) {
                        if (empty($vehicle['reg_no'])) {
                            return false;
                        }
                    }
                }
                if ($this->formData['has_health_insurance'] === 'Yes') {
                    if (empty($this->formData['health_insurance_type'])) {
                        return false;
                    }
                    // if ($this->formData['health_insurance_type'] === 'Government' && empty($this->formData['swasthya_sathi_urn'])) {
                    //     return false;
                    // }
                }
                if (! isset($this->formData['total_annual_income']) || ! is_numeric($this->formData['total_annual_income'])) {
                    return false;
                }

                return true;
            }

            if ($section === 'income_profession') {
                if (
                    empty($this->formData['pays_tax']) ||
                    empty($this->formData['has_pan_card']) ||
                    empty($this->formData['has_constitutional_post']) ||
                    empty($this->formData['has_gst_reg']) ||
                    empty($this->formData['has_pensioner']) ||
                    empty($this->formData['hof_literate_status'])
                ) {
                    return false;
                }
                if ($this->formData['has_pan_card'] === 'Yes') {
                    if (empty($this->formData['hof_pan_no'])) {
                        return false;
                    }
                }
                if ($this->formData['has_gst_reg'] === 'Yes' && empty($this->formData['gstin'])) {
                    return false;
                }
                // if ($this->formData['has_pensioner'] === 'Yes' && empty($this->formData['pensioner_details'])) {
                //     return false;
                // }
                // if ($this->formData['hof_literate_status'] === 'Literate' && empty($this->formData['hof_highest_qualification'])) {
                //     return false;
                // }

                return true;
            }

            if ($section === 'other_docs') {
                if (empty($this->formData['hof_caa_applied']) || empty($this->formData['hof_sir_tribunal_pending'])) {
                    return false;
                }

                return true;
            }

            if ($section === 'gov_benefits') {
                if (empty($this->formData['hof_has_dbt_benefits'])) {
                    return false;
                }
                if ($this->formData['hof_has_dbt_benefits'] === 'Yes') {
                    if (empty($this->formData['hof_dbt_benefits'])) {
                        return false;
                    }
                    foreach ($this->formData['hof_dbt_benefits'] as $benefit) {
                        if (empty($benefit['scheme_name'])) {
                            return false;
                        }
                    }
                }

                return true;
            }

            if ($section === 'declaration') {
                return (bool) ($this->formData['agree_consent'] ?? false);
            }

            return true;
        } else {
            $index = $memberIndex - 1;
            if (! isset($this->members[$index])) {
                return false;
            }
            $member = $this->members[$index];
            $isChild = ($member['member_type'] ?? 'adult') === 'child';

            if ($section === 'family_identity') {
                $basicFilled = ! empty($member['member_type']) &&
                    ! empty($member['name']) &&
                    ! empty($member['dob']) &&
                    ! empty($member['gender']) &&
                    ! empty($member['relation']) &&
                    ! empty($member['physical_disability']);

                if (! $basicFilled) {
                    return false;
                }

                if (empty($member['physical_disability'])) {
                    return false;
                }

                // if ($member['physical_disability'] === 'Yes' && empty($member['physical_disability_percentage'])) {
                //     return false;
                // }

                if ($isChild) {
                    return true;
                }

                if ($this->getAgeFromDob($member['dob'] ?? '') >= 20) {
                    if (empty($member['epic_no']) || empty($member['assembly_constituency']) || empty($member['part_no'])) {
                        return false;
                    }
                } elseif (! empty($member['epic_no'])) {
                    if (empty($member['assembly_constituency']) || empty($member['part_no'])) {
                        return false;
                    }
                }

                $aadhaar = $member['aadhaar'] ?? '';
                $aadhaarOk = empty($aadhaar) || strlen($aadhaar) === 12;

                $bankOk = true;
                $memberAge18Plus = $this->getAgeFromDob($member['dob'] ?? '') >= 18;
                if ($memberAge18Plus) {
                    /* $bankOk = ! empty($member['bank_name']) &&
                        ! empty($member['acc_no']) &&
                        ! empty($member['ifsc']) &&
                        strlen($member['ifsc']) === 11; */
                    $bankOk = true;
                }

                return $aadhaarOk && $bankOk;
            }

            if ($section === 'ration_subsidy') {
                if ($isChild) {
                    return true;
                }
                if (empty($member['has_digital_ration_card'])) {
                    return false;
                }
                if ($member['has_digital_ration_card'] === 'Yes') {
                    // if (empty($member['ration_card_no']) || empty($member['ration_card_type'])) {
                    //     return false;
                    // }
                    if (empty($member['ration_card_type'])) {
                        return false;
                    }
                }

                return true;
            }

            if ($section === 'assets') {
                if ($isChild) {
                    return true;
                }
                if (empty($member['has_health_insurance'])) {
                    return false;
                }
                if ($member['has_health_insurance'] === 'Yes') {
                    if (empty($member['health_insurance_type'])) {
                        return false;
                    }
                    // if ($member['health_insurance_type'] === 'Government' && empty($member['swasthya_sathi_urn'])) {
                    //     return false;
                    // }
                }

                return true;
            }

            if ($section === 'income_profession') {
                if ($isChild) {
                    return true;
                }
                if (empty($member['has_pan_card']) || empty($member['literate_status'])) {
                    return false;
                }
                if ($member['has_pan_card'] === 'Yes') {
                    if (empty($member['pan_no'])) {
                        return false;
                    }
                }
                if ($member['literate_status'] === 'Literate' && empty($member['highest_qualification'])) {
                    return false;
                }

                return true;
            }

            if ($section === 'other_docs') {
                if (empty($this->formData['hof_caa_applied']) || empty($this->formData['hof_sir_tribunal_pending'])) {
                    return false;
                }

                return true;
            }

            if ($section === 'social_dependents') {
                if (! $isChild) {
                    return true;
                }
                if (! empty($member['school_type']) && $member['school_type'] === 'Others') {
                    if (empty($member['school_type_other'])) {
                        return false;
                    }
                }
                if (empty($member['vaccination_status'])) {
                    return false;
                }
                // if ($member['vaccination_status'] === 'Yes' && empty($member['vaccination_card_id'])) {
                //     return false;
                // }
                // if ($member['vaccination_status'] === 'No' && empty($member['vaccination_skip_reason_or_date'])) {
                //     return false;
                // }

                return true;
            }

            if ($section === 'gov_benefits') {
                if ($isChild) {
                    return true;
                }
                if (empty($member['has_dbt_benefits'])) {
                    return false;
                }
                if ($member['has_dbt_benefits'] === 'Yes') {
                    if (empty($member['dbt_benefits'])) {
                        return false;
                    }
                    foreach ($member['dbt_benefits'] as $benefit) {
                        if (empty($benefit['scheme_name'])) {
                            return false;
                        }
                    }
                }

                return true;
            }

            if ($section === 'declaration') {
                return (bool) ($this->formData['agree_consent'] ?? false);
            }

            return true;
        }

        return false;
    }

    public function isMemberFullyFilled($memberIndex)
    {
        if ($memberIndex === 0) {
            return $this->isSectionFilled(0, 'family_identity') &&
                $this->isSectionFilled(0, 'ration_subsidy') &&
                $this->isSectionFilled(0, 'assets') &&
                $this->isSectionFilled(0, 'income_profession') &&
                $this->isSectionFilled(0, 'other_docs') &&
                $this->isSectionFilled(0, 'gov_benefits');
        } else {
            $index = $memberIndex - 1;
            $member = $this->members[$index] ?? null;
            if (! $member) {
                return false;
            }
            if (($member['member_type'] ?? 'adult') === 'child') {
                return $this->isSectionFilled($memberIndex, 'family_identity') &&
                    $this->isSectionFilled($memberIndex, 'social_dependents');
            } else {
                return $this->isSectionFilled($memberIndex, 'family_identity') &&
                    $this->isSectionFilled($memberIndex, 'ration_subsidy') &&
                    $this->isSectionFilled($memberIndex, 'assets') &&
                    $this->isSectionFilled($memberIndex, 'income_profession') &&
                    $this->isSectionFilled($memberIndex, 'other_docs') &&
                    $this->isSectionFilled($memberIndex, 'gov_benefits');
            }
        }
    }

    public function canShowAddMemberButton($memberIndex)
    {
        if (count($this->members) >= 19) {
            return false;
        }

        if ($this->activeSection !== 'declaration') {
            return false;
        }

        return $this->areAllMembersFullyFilled();
    }

    public function areAllMembersFullyFilled()
    {
        if (! $this->isMemberFullyFilled(0)) {
            return false;
        }

        foreach ($this->members as $index => $member) {
            if (! $this->isMemberFullyFilled($index + 1)) {
                return false;
            }
        }

        return true;
    }

    public function previousSection()
    {
        if (! empty($this->pendingDocuments)) {
            $this->isDirty = true;
        }
        $this->uploadPendingDocuments();
        // Only persist to DB if something actually changed
        if ($this->isDirty) {
            $this->saveDraft();
        }

        if ($this->activeSection === 'declaration') {
            if (count($this->members) > 0) {
                $this->activeMemberIndex = count($this->members);
            } else {
                $this->activeMemberIndex = 0;
            }
            $sections = array_keys($this->getSections());
            $this->activeSection = end($sections);

            return;
        }

        $sections = array_keys($this->getSections());
        $currentIndex = array_search($this->activeSection, $sections);

        if ($currentIndex !== false && $currentIndex > 0) {
            $this->activeSection = $sections[$currentIndex - 1];
        }
    }

    private function getDocumentRules($docTypeId)
    {
        $baseDocId = $docTypeId;
        if (is_string($docTypeId) && strpos($docTypeId, '_') !== false) {
            $parts = explode('_', $docTypeId);
            $baseDocId = (int) $parts[0];
        }

        $jsonPath = public_path('js/document-master.json');
        $validations = [];
        if (file_exists($jsonPath)) {
            $jsonContent = file_get_contents($jsonPath);
            $docsArray = json_decode($jsonContent, true) ?: [];
            foreach ($docsArray as $doc) {
                if (isset($doc['doc_type_id'])) {
                    $validations[$doc['doc_type_id']] = $doc;
                }
            }
        }

        return $validations[$baseDocId] ?? [
            'maxSize' => 2048,
            'minSize' => 50,
            'extensions' => 'jpg,jpeg,png,pdf',
            'displayExtensions' => 'JPG, PNG, PDF',
        ];
    }

    public function resetSingleDocumentErrors()
    {
        $this->resetErrorBag('singleDocument');
    }

    public function setCurrentDoc($docTypeId)
    {
        $this->currentDocId = $docTypeId;
        $this->resetErrorBag('singleDocument');

        $docRules = $this->getDocumentRules($docTypeId);

        $this->currentDocMinSize = ($docRules['minSize'] ?? 50) . ' KB';
        $this->currentDocMaxSize = $docRules['maxSize'] . ' KB';
        $this->currentDocExtensions = $docRules['displayExtensions'];
    }

    public function saveSingleDocument()
    {
        if (! $this->singleDocument) {
            $this->addError('singleDocument', 'Document is required.');

            return;
        }

        $docRules = $this->getDocumentRules($this->currentDocId);

        $this->validate([
            'singleDocument' => 'required|file|min:' . ($docRules['minSize'] ?? 50) . '|max:' . $docRules['maxSize'] . '|mimes:' . $docRules['extensions'],
        ]);

        try {
            // Remove existing document if one is already uploaded to track it in removedDocuments
            if (isset($this->uploadedDocuments[$this->currentDocId])) {
                $this->removeDocument($this->currentDocId);
            }

            // Defer API call by adding the document to pendingDocuments
            $this->pendingDocuments[$this->currentDocId] = $this->singleDocument;
            $this->uploadedDocuments[$this->currentDocId] = 'pending';
            session(['annapurna_uploaded_documents' => $this->uploadedDocuments]);

            $docId = $this->currentDocId;
            $this->singleDocument = null;
            $this->currentDocId = null;
            $this->showUploadModal = false;
            $this->dispatch('enclosure-saved', message: 'Document saved successfully.', docId: $docId);
            $this->isDirty = true;
        } catch (\Exception $e) {
            $this->addError('singleDocument', $e->getMessage());
        }
    }

    public function removeDocument($docId)
    {
        if (isset($this->uploadedDocuments[$docId])) {
            $responseId = $this->uploadedDocuments[$docId];
            if ($responseId && $responseId !== true && $responseId !== 'pending') {
                $this->removedDocuments[$docId] = $responseId;
            }
            unset($this->uploadedDocuments[$docId]);
            session(['annapurna_uploaded_documents' => $this->uploadedDocuments]);
            $this->isDirty = true;
        }
    }

    public function uploadPendingDocuments()
    {

        if (empty($this->pendingDocuments)) {
            return;
        }

        $documentService = app(DocumentService::class);

        foreach ($this->pendingDocuments as $docId => $file) {
            try {
                $data = $documentService->uploadDocument($file);
                $this->uploadedDocuments[$docId] = $data['result']['documentId'] ?? true;
            } catch (\Exception $e) {
                // dd($e->getMessage());
                unset($this->uploadedDocuments[$docId]);
                $this->addError('singleDocument', $e->getMessage());
            }
        }

        $this->pendingDocuments = [];
        session(['annapurna_uploaded_documents' => $this->uploadedDocuments]);

        if ($this->getErrorBag()->has('singleDocument')) {
            $msg = $this->getErrorBag()->first('singleDocument');
            $this->dispatch('toastr', [
                'type' => 'error',
                'message' => $msg,
            ]);
            throw ValidationException::withMessages([
                'singleDocument' => $msg,
            ]);
        }
    }

    private function syncAllDocuments($hofMemberId, $lgdDistrictCode)
    {
        $docsToInsert = [];
        $now = now();

        // Build map of member identifiers to member IDs
        $memberIdMap = ['hof' => $hofMemberId];
        foreach ($this->members as $index => $member) {
            if (! empty($member['id'])) {
                $memberIdMap['member_' . $index] = $member['id'];
            }
        }

        if (! empty($this->removedDocuments)) {
            $documentService = app(DocumentService::class);
            $activeResponseIds = array_values($this->uploadedDocuments);

            foreach ($this->removedDocuments as $docKey => $removedResponseId) {
                // Try deleting from storage API only if no other active doc uses this responseId
                if (! in_array($removedResponseId, $activeResponseIds)) {
                    /*
                    try {
                        $documentService->deleteDocument($removedResponseId);
                    } catch (\Exception $e) {
                        // Ignore API delete error silently
                    }
                    */
                }

                $parts = explode('_', $docKey);
                $docTypeId = $this->resolveDocTypeIdFromKey($docKey);

                if ($docTypeId <= 0) {
                    $this->dispatch('toastr', [
                        'type' => 'error',
                        'message' => 'Invalid document type detected.',
                    ]);
                    continue;
                }

                $targetMemberId = $hofMemberId; // Default
                if (count($parts) >= 3 && $parts[1] === 'member') {
                    $mIndex = 'member_' . $parts[2];
                    if (isset($memberIdMap[$mIndex])) {
                        $targetMemberId = $memberIdMap[$mIndex];
                    }
                } elseif (count($parts) >= 2 && $parts[1] === 'hof') {
                    $targetMemberId = $hofMemberId;
                }

                // Update database specifically for this doc type and member
                if ($targetMemberId) {
                    DB::connection($this->conn)->table('dbt_apy.family_member_documents')
                        ->where('lgd_district_code', $lgdDistrictCode)
                        ->where('family_member_id', $targetMemberId)
                        ->where('doc_type_id', (int) $docTypeId)
                        ->update(['is_deleted' => 1, 'updated_by' => Auth::id(), 'deleted_by' => Auth::id()]);
                }
            }
            // Clear the tracking array after processing
            $this->removedDocuments = [];
        }

        foreach ($this->uploadedDocuments as $docKey => $responseId) {
            if ($responseId === 'pending' || $responseId === true) {
                continue;
            }

            $parts = explode('_', $docKey);
            $docTypeId = $this->resolveDocTypeIdFromKey($docKey);

            if ($docTypeId <= 0) {
                $this->dispatch('toastr', [
                    'type' => 'error',
                    'message' => 'Invalid document type detected.',
                ]);
                continue;
            }

            $targetMemberId = $hofMemberId; // Default

            // Check if key contains 'member_X' or 'hof'
            if (count($parts) >= 3 && $parts[1] === 'member') {
                $mIndex = 'member_' . $parts[2];
                if (isset($memberIdMap[$mIndex])) {
                    $targetMemberId = $memberIdMap[$mIndex];
                }
            } elseif (count($parts) >= 2 && $parts[1] === 'hof') {
                $targetMemberId = $hofMemberId;
            }

            if ($targetMemberId) {
                $docsToInsert[] = [
                    'family_member_id' => $targetMemberId,
                    'doc_type_id' => (int) $docTypeId,
                    'response_id' => (string) $responseId,
                    'lgd_district_code' => $lgdDistrictCode,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        if (! empty($docsToInsert)) {
            $memberIds = array_unique(array_column($docsToInsert, 'family_member_id'));

            // 1. Pre-fetch all active documents for these members
            $existingDocs = DB::connection($this->conn)->table('dbt_apy.family_member_documents')
                ->where('lgd_district_code', $lgdDistrictCode)
                ->whereIn('family_member_id', $memberIds)
                ->where('is_deleted', 0)
                ->select('id', 'family_member_id', 'doc_type_id', 'response_id')
                ->get()
                ->groupBy(function ($item) {
                    return $item->family_member_id . '_' . $item->doc_type_id;
                });

            $docsToUpdateIds = [];
            $docsToDeleteIds = [];
            $docsToInsertArray = [];

            foreach ($docsToInsert as $doc) {
                $key = $doc['family_member_id'] . '_' . $doc['doc_type_id'];
                $activeDocsForType = $existingDocs->get($key);
                $activeDoc = $activeDocsForType ? $activeDocsForType->sortByDesc('id')->first() : null;

                // 2. If the active document is exactly this one, we don't need to insert a new row
                if ($activeDoc && $activeDoc->response_id === $doc['response_id']) {
                    $docsToUpdateIds[] = $activeDoc->id;
                } else {
                    // 3. Mark previous active documents of this type as deleted
                    if ($activeDocsForType) {
                        $docsToDeleteIds = array_merge($docsToDeleteIds, $activeDocsForType->pluck('id')->toArray());
                    }

                    // 4. Prepare the new document to be inserted
                    $docsToInsertArray[] = [
                        'family_member_id' => $doc['family_member_id'],
                        'lgd_district_code' => $doc['lgd_district_code'],
                        'doc_type_id' => $doc['doc_type_id'],
                        'response_id' => $doc['response_id'],
                        'is_deleted' => 0,
                        'created_at' => $now,
                        'updated_at' => $now,
                        'created_by' => Auth::id(),
                        'updated_by' => Auth::id(),
                    ];
                }
            }

            // 5. Execute Bulk Updates and Inserts
            if (!empty($docsToUpdateIds)) {
                DB::connection($this->conn)->table('dbt_apy.family_member_documents')
                    ->where('lgd_district_code', $lgdDistrictCode)
                    ->whereIn('id', $docsToUpdateIds)
                    ->update(['updated_at' => $now, 'updated_by' => Auth::id()]);
            }

            if (!empty($docsToDeleteIds)) {
                DB::connection($this->conn)->table('dbt_apy.family_member_documents')
                    ->where('lgd_district_code', $lgdDistrictCode)
                    ->whereIn('id', $docsToDeleteIds)
                    ->update(['is_deleted' => 1, 'deleted_by' => Auth::id(), 'updated_by' => Auth::id()]);
            }

            if (!empty($docsToInsertArray)) {
                DB::connection($this->conn)->table('dbt_apy.family_member_documents')
                    ->insert($docsToInsertArray);
            }
        }
    }

    public function downloadDocument($documentId)
    {
        if (isset($this->pendingDocuments[$documentId])) {
            $file = $this->pendingDocuments[$documentId];

            return response()->streamDownload(function () use ($file) {
                echo file_get_contents($file->getRealPath());
            }, $file->getClientOriginalName(), [
                'Content-Type' => $file->getMimeType(),
            ]);
        }

        // Resolve key to documentId if it matches a key in uploadedDocuments
        $actualDocId = $this->uploadedDocuments[$documentId] ?? $documentId;

        if ($actualDocId === 'pending' || $actualDocId === true) {
            $this->addError('singleDocument', 'Document is not yet uploaded to server.');

            return;
        }

        $documentService = app(DocumentService::class);
        $response = $documentService->downloadDocument($actualDocId);

        if ($response->successful()) {
            $contentType = $response->header('Content-Type');
            $contentDisposition = $response->header('Content-Disposition');

            $filename = 'downloaded_file';

            if ($contentDisposition && preg_match('/filename="?([^"; ]+)"?/', $contentDisposition, $matches)) {
                $filename = trim($matches[1]);
            } else {
                $extensions = [
                    'application/msword' => '.doc',
                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => '.docx',
                    'application/pdf' => '.pdf',
                    'image/jpeg' => '.jpg',
                    'image/png' => '.png',
                    'application/vnd.ms-excel' => '.xls',
                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => '.xlsx',
                    'text/plain' => '.txt',
                    'application/zip' => '.zip',
                ];

                $typeString = is_array($contentType) ? ($contentType[0] ?? '') : ($contentType ?? '');
                $ext = $extensions[$typeString] ?? '';
                $filename .= $ext;
            }

            return response()->streamDownload(function () use ($response) {
                echo $response->body();
            }, $filename, [
                'Content-Type' => is_array($contentType) ? ($contentType[0] ?? 'application/octet-stream') : ($contentType ?? 'application/octet-stream'),
            ]);
        }

        $this->addError('singleDocument', 'Download failed.');
    }

    /**
     * Get validation rules for a section, or the full form if null.
     */


    /**
     * Get validation messages for a section, or the full form if null.
     */


    private function checkAadhaarUniqueGlobally($aadhaar)
    {
        if (app()->environment('local')) {
            $this->aadhaarDuplicateMessage = '';

            return true;
        } else {
            $result = AadhaarHelper::checkDuplicateGlobally($aadhaar);
            if (! $result['status']) {
                $this->aadhaarDuplicateMessage = $result['message'];

                return false;
            }
            $this->aadhaarDuplicateMessage = '';

            return true;
        }
    }

    private function checkAadhaarLocalCount($aadhaar)
    {
        $count = 0;
        if (! empty($this->formData['hof_aadhaar']) && $this->formData['hof_aadhaar'] === $aadhaar) {
            $count++;
        }
        foreach ($this->members as $member) {
            if (! empty($member['aadhaar']) && $member['aadhaar'] === $aadhaar) {
                $count++;
            }
        }

        return $count;
    }
    private function checkPanLocalCount($pan)
    {
        $count = 0;
        if (! empty($this->formData['hof_pan_no']) && $this->formData['hof_pan_no'] === $pan) {
            $count++;
        }
        foreach ($this->members as $member) {
            if (! empty($member['pan_no']) && $member['pan_no'] === $pan) {
                $count++;
            }
        }

        return $count;
    }

    private function checkRationCardLocalCount($rcNo)
    {
        $count = 0;
        if (! empty($this->formData['hof_ration_card_id']) && $this->formData['hof_ration_card_id'] === $rcNo) {
            $count++;
        }
        foreach ($this->members as $member) {
            if (! empty($member['ration_card_no']) && $member['ration_card_no'] === $rcNo) {
                $count++;
            }
        }

        return $count;
    }

    public function validateSection($section)
    {
        $this->successMessage = null;
        $this->errorMessage = null;

        $rules = $this->getValidationRules($section);
        $messages = $this->getValidationMessages($section);

        if (! empty($rules)) {
            try {
                $this->validate($rules, $messages);
            } catch (ValidationException $e) {
                $firstError = $e->validator->errors()->first();
                $this->dispatch('toastr', [
                    'type' => 'error',
                    'message' => $firstError ?: 'Validation failed.',
                ]);
                throw $e;
            }
        }
    }

    public function resetForm()
    {
        $this->activeMemberIndex = 0;
        $this->activeSection = 'family_identity';
        $this->familyId = null;
        $this->appId = null;
        session()->forget(['annapurna_form_data', 'annapurna_members', 'annapurna_family_id', 'annapurna_app_id', 'annapurna_uploaded_documents']);
        $this->mount($this->schemeId, $this->schemeName, $this->grievanceId);
        $this->dispatch('hideLoader');
    }

    public function closeSuccessModal()
    {
        if ($this->submittedAppId) {
            session()->forget('pdf_data_' . $this->submittedAppId);
        }
        $this->showSuccessModal = false;
        $this->submittedAppId = null;
        $this->submittedHofName = null;
        $this->submittedDate = null;
        // return redirect()->route('dashboard');
    }

    public function downloadPdf()
    {
        $pdfData = session('pdf_data_' . $this->submittedAppId, []);
        $formData = $pdfData['formData'] ?? [];
        $rawMembers = $pdfData['members'] ?? [];

        $districtsList = collect($pdfData['districts'] ?? []);
        $blocksList = collect($pdfData['blocks'] ?? []);
        $gpsList = collect($pdfData['gps'] ?? []);
        $assembliesList = collect($pdfData['assemblies'] ?? []);

        // Retrieve master names
        $distName = '';
        if ($d = $districtsList->firstWhere('id', $formData['district_id'] ?? '')) {
            $distName = is_object($d) ? ($d->name ?? '') : ($d['text'] ?? $d['name'] ?? '');
        } else {
            $distName = $formData['district_id'] ?? '—';
        }
        $formData['district_id'] = $distName;

        $blockName = '';
        if ($b = $blocksList->firstWhere('id', $formData['blockurban'] ?? '')) {
            $blockName = is_object($b) ? ($b->name ?? '') : ($b['text'] ?? $b['name'] ?? '');
        } else {
            $blockName = $formData['blockurban'] ?? '—';
        }
        $formData['blockurban'] = $blockName;

        $gpName = '';
        if ($g = $gpsList->firstWhere('id', $formData['gpward'] ?? '')) {
            $gpName = is_object($g) ? ($g->name ?? '') : ($g['text'] ?? $g['name'] ?? '');
        } else {
            $gpName = $formData['gpward'] ?? '—';
        }
        $formData['gpward'] = $gpName;

        $hofAssembly = '';
        if ($a = $assembliesList->firstWhere('id', $formData['hof_assembly_constituency'] ?? '')) {
            $hofAssembly = is_object($a) ? ($a->name ?? '') : ($a['text'] ?? $a['name'] ?? '');
        } else {
            $hofAssembly = $formData['hof_assembly_constituency'] ?? '—';
        }
        $formData['hof_assembly_constituency'] = $hofAssembly;

        $payload = PdfReceiptHelper::generatePdfPayload($formData, $rawMembers);

        $pdf = Pdf::loadView('pdf.annapurna-application-receipt', [
            'hofHtml' => $payload['hofHtml'],
            'addressHtml' => $payload['addressHtml'],
            'otherDetailsHtml' => $payload['otherDetailsHtml'],
            'members' => $payload['members'],
            'submittedAppId' => $this->submittedAppId,
            'submittedHofName' => $this->submittedHofName,
            'submittedDate' => $this->submittedDate,
        ]);

        return response()->streamDownload(function () use ($pdf) {
            echo $pdf->output();
        }, 'Application_Receipt_' . $this->submittedAppId . '.pdf');
    }

    public function showConfirmation()
    {
        $this->successMessage = null;
        $this->errorMessage = null;

        try {
            // 1. Validate declaration consent first
            try {
                $this->validate([
                    'formData.agree_consent' => 'accepted',
                ], [
                    'formData.agree_consent.accepted' => 'You must accept the declaration and consent.',
                ]);
            } catch (ValidationException $e) {
                $this->dispatch('toastr', [
                    'type' => 'error',
                    'message' => $e->validator->errors()->first() ?: 'You must accept the consent.',
                ]);
                throw $e;
            }

            // 2. Validate full form rules for HOF and members
            $rules = $this->getValidationRules(null);
            $messages = $this->getValidationMessages(null);

            try {
                $this->validate($rules, $messages);
                $this->showSubmitModal = true;
            } catch (ValidationException $e) {
                $firstError = $e->validator->errors()->first();
                $this->dispatch('toastr', [
                    'type' => 'error',
                    'message' => $firstError ?: 'Validation failed. Please verify all sections.',
                ]);
                // Smart UX redirection to tab containing error
                $firstErrorKey = array_key_first($e->validator->errors()->toArray());
                if ($firstErrorKey) {
                    if (str_starts_with($firstErrorKey, 'members.')) {
                        $parts = explode('.', $firstErrorKey);
                        if (isset($parts[1])) {
                            $this->activeMemberIndex = ((int) $parts[1]) + 1;
                            $field = $parts[2] ?? '';
                            if (in_array($field, ['member_type', 'name', 'dob', 'gender', 'relation', 'aadhaar', 'epic_no', 'assembly_constituency', 'part_no', 'applying_for_ay'])) {
                                $this->activeSection = 'family_identity';
                            } elseif (in_array($field, ['has_digital_ration_card', 'ration_card_no', 'ration_card_type'])) {
                                $this->activeSection = 'ration_subsidy';
                            } elseif (in_array($field, ['health_insurance_type', 'health_insurance_premium', 'health_insurance_sum_assured', 'has_health_insurance', 'total_annual_income'])) {
                                $this->activeSection = 'assets';
                            } elseif (in_array($field, ['has_pan_card', 'pan_name', 'pan_no', 'employment_nature', 'literate_status', 'highest_qualification'])) {
                                $this->activeSection = 'income_profession';
                            } elseif (in_array($field, ['caa_status', 'caa_app_no', 'caa_cert_no', 'sir_status', 'sir_case_details'])) {
                                $this->activeSection = 'other_docs';
                            } elseif (in_array($field, ['school_grade', 'school_name', 'school_type', 'school_type_other', 'vaccination_card_id', 'vaccination_status', 'vaccination_skip_reason_or_date'])) {
                                $this->activeSection = 'social_dependents';
                            } elseif (in_array($field, ['has_dbt_benefits', 'dbt_benefits'])) {
                                $this->activeSection = 'gov_benefits';
                            }
                        }
                    } elseif (str_starts_with($firstErrorKey, 'formData.')) {
                        $this->activeMemberIndex = 0; // HOF
                        $field = str_replace('formData.', '', $firstErrorKey);
                        $baseField = explode('.', $field)[0];

                        $familyIdentityFields = [
                            'hof_name',
                            'hof_dob',
                            'hof_gender',
                            'contact_no',
                            'category',
                            'caste_certificate_no',
                            'ews_certificate_no',
                            'pvtg_certificate_no',
                            'district_id',
                            'rural_urban',
                            'blockurban',
                            'gpward',
                            'village_town',
                            'police_station',
                            'post_office',
                            'pincode',
                            'hof_aadhaar',
                            'hof_epic_no',
                            'hof_assembly_constituency',
                            'hof_part_no',
                        ];

                        $rationSubsidyFields = [
                            'has_digital_ration_card',
                            'is_lifting_ration',
                            'hof_ration_card_id',
                            'ration_card_type',
                        ];

                        $assetsFields = [
                            'has_pucca_rooms',
                            'owns_land',
                            'land_size_decimals',
                            'owns_4_wheeler',
                            'num_vehicles',
                            'vehicles',
                            'health_insurance_type',
                            'health_insurance_premium',
                            'health_insurance_sum_assured',
                            'has_health_insurance',
                            'total_annual_income',
                        ];

                        $incomeProfessionFields = [
                            'pays_tax',
                            'has_pan_card',
                            'hof_pan_name',
                            'hof_pan_no',
                            'hof_employment_nature',
                            'has_constitutional_post',
                            'constitutional_post_details',
                            'has_gst_reg',
                            'gstin',
                            'has_pensioner',
                            'pensioner_details',
                            'num_literate_adults',
                            'num_illiterate_adults',
                            'hof_literate_status',
                            'hof_highest_qualification',
                        ];

                        $otherDocsFields = [
                            'hof_caa_status',
                            'hof_caa_app_no',
                            'hof_caa_cert_no',
                            'hof_sir_status',
                            'hof_sir_case_details',
                        ];

                        $govBenefitsFields = [
                            'hof_has_dbt_benefits',
                            'hof_dbt_benefits',
                        ];

                        if (in_array($baseField, $familyIdentityFields)) {
                            $this->activeSection = 'family_identity';
                        } elseif (in_array($baseField, $rationSubsidyFields)) {
                            $this->activeSection = 'ration_subsidy';
                        } elseif (in_array($baseField, $assetsFields)) {
                            $this->activeSection = 'assets';
                        } elseif (in_array($baseField, $incomeProfessionFields)) {
                            $this->activeSection = 'income_profession';
                        } elseif (in_array($baseField, $otherDocsFields)) {
                            $this->activeSection = 'other_docs';
                        } elseif (in_array($baseField, $govBenefitsFields)) {
                            $this->activeSection = 'gov_benefits';
                        }
                    }
                } elseif (str_starts_with($firstErrorKey, 'formData.')) {
                    $this->activeMemberIndex = 0; // HOF
                    $field = str_replace('formData.', '', $firstErrorKey);

                    $familyIdentityFields = [
                        'hof_name',
                        'hof_dob',
                        'hof_gender',
                        'contact_no',
                        'category',
                        'caste_certificate_no',
                        'ews_certificate_no',
                        'pvtg_certificate_no',
                        'district_id',
                        'rural_urban',
                        'blockurban',
                        'gpward',
                        'village_town',
                        'police_station',
                        'post_office',
                        'pincode',
                        'hof_aadhaar',
                        'hof_epic_no',
                        'hof_assembly_constituency',
                        'hof_part_no',
                    ];

                    $rationSubsidyFields = [
                        'has_digital_ration_card',
                        'is_lifting_ration',
                        'hof_ration_card_id',
                        'ration_card_type',
                    ];

                    $assetsFields = [
                        'has_pucca_rooms',
                        'owns_land',
                        'land_size_decimals',
                        'owns_4_wheeler',
                        'num_vehicles',
                        'vehicles',
                        'health_insurance_type',
                        'health_insurance_premium',
                        'health_insurance_sum_assured',
                        'total_annual_income',
                    ];

                    $incomeProfessionFields = [
                        'pays_tax',
                        'has_pan_card',
                        'hof_pan_name',
                        'hof_pan_no',
                        'hof_employment_nature',
                        'has_constitutional_post',
                        'constitutional_post_details',
                        'has_gst_reg',
                        'gstin',
                        'has_pensioner',
                        'pensioner_details',
                        'num_literate_adults',
                        'num_illiterate_adults',
                        'hof_literate_status',
                        'hof_highest_qualification',
                    ];

                    if (in_array($field, $familyIdentityFields)) {
                        $this->activeSection = 'family_identity';
                    } elseif (in_array($field, $rationSubsidyFields)) {
                        $this->activeSection = 'ration_subsidy';
                    } elseif (in_array($field, $assetsFields)) {
                        $this->activeSection = 'assets';
                    } elseif (in_array($field, $incomeProfessionFields)) {
                        $this->activeSection = 'income_profession';
                    } elseif (in_array($field, ['caa_status', 'caa_app_no', 'caa_cert_no', 'sir_status', 'sir_case_details'])) {
                        $this->activeSection = 'other_docs';
                    }
                }
                throw $e;
            }
        } finally {
            $this->dispatch('hideLoader');
        }
    }

    public function closeSubmitModal()
    {
        $this->showSubmitModal = false;
    }

    public function openPreview()
    {
        $this->dispatch('openFormPreview', [
            'formData' => $this->formData,
            'members' => $this->members,
            'districts' => $this->districts,
            'blocks' => $this->blocks,
            'gps' => $this->gps,
            'assemblies' => $this->assemblies,
        ]);
    }

    public function save()
    {
        $this->successMessage = null;
        $this->errorMessage = null;

        $originalFamilyId = $this->familyId;
        $originalAppId = $this->appId;
        $originalMembers = $this->members;

        // Run full validation inside save() to ensure zero database writes on outstanding errors
        $rules = $this->getValidationRules(null);
        $messages = $this->getValidationMessages(null);
        try {
            $this->validate([
                'formData.agree_consent' => 'accepted',
            ], [
                'formData.agree_consent.accepted' => 'You must accept the declaration and consent.',
            ]);
            $this->validate($rules, $messages);
        } catch (ValidationException $e) {
            $firstError = $e->validator->errors()->first();
            $this->dispatch('toastr', [
                'type' => 'error',
                'message' => $firstError ?: 'Validation failed. Cannot save.',
            ]);
            $this->showSubmitModal = false;
            throw $e;
        }

        try {
            DB::connection($this->conn)->beginTransaction();

            // 1. Get LGD codes for locations
            $districtId = $this->formData['district_id'] ?? null;
            $lgdDistrictCode = null;
            if ($districtId) {
                $districts = $this->getMasterDataArray('districts.js', 'districts');
                foreach ($districts as $d) {
                    if ((string) $d['id'] === (string) $districtId) {
                        $lgdDistrictCode = $d['id'];
                        break;
                    }
                }
            }

            $lgdBlockMcCode = null;
            $blockUrbanId = $this->formData['blockurban'] ?? null;
            if ($blockUrbanId) {
                if (($this->formData['rural_urban'] ?? null) == 2) {
                    $blocks = $this->getMasterDataArray('blocks.js', 'blocks');
                    foreach ($blocks as $b) {
                        if ((string) $b['id'] === (string) $blockUrbanId) {
                            $lgdBlockMcCode = $b['id'];
                            break;
                        }
                    }
                } else {
                    $ulbs = $this->getMasterDataArray('ulbs.js', 'ulbs');
                    foreach ($ulbs as $u) {
                        if ((string) $u['id'] === (string) $blockUrbanId) {
                            $lgdBlockMcCode = $u['id'];
                            break;
                        }
                    }
                }
            }

            $lgdGpWardCode = null;
            $gpWardId = $this->formData['gpward'] ?? null;
            if ($gpWardId) {
                if (($this->formData['rural_urban'] ?? null) == 2) {
                    $gps = $this->getMasterDataArray('gps.js', 'gps');
                    foreach ($gps as $g) {
                        if ((string) $g['id'] === (string) $gpWardId) {
                            $lgdGpWardCode = $g['id'];
                            break;
                        }
                    }
                } else {
                    $wards = $this->getMasterDataArray('ulb_wards.js', 'ulb_wards');
                    foreach ($wards as $w) {
                        if ((string) $w['id'] === (string) $gpWardId) {
                            $lgdGpWardCode = $w['id'];
                            break;
                        }
                    }
                }
            }

            $lgdDistrictCode = $lgdDistrictCode ? (int) $lgdDistrictCode : 0;
            $lgdBlockMcCode = $lgdBlockMcCode ? (int) $lgdBlockMcCode : 0;
            $lgdGpWardCode = $lgdGpWardCode ? (int) $lgdGpWardCode : 0;

            // 2. Construct address string
            $address = trim((($this->formData['house_no'] ?? '') ? $this->formData['house_no'] . ', ' : '') . ($this->formData['village_town'] ?? '') . ', P.O. ' . ($this->formData['post_office'] ?? '') . ', P.S. ' . ($this->formData['police_station'] ?? '') . ', PIN ' . ($this->formData['pincode'] ?? ''));
            // 3. Generate or reuse UUID for application_id
            if (! $this->appId) {
                $this->appId = (string) Str::uuid();
            }
            $appId = $this->appId;

            // 4. Pre-clean conditional fields
            $hasDigitalRationCard = (($this->formData['has_digital_ration_card'] ?? '') === 'Yes');
            $rationCardHouseholdId = $hasDigitalRationCard ? ($this->formData['hof_ration_card_id'] ?? null) : null;
            $rationCardType = $hasDigitalRationCard ? ($this->formData['ration_card_type'] ?? null) : null;
            $liftingMonthlyRation = $hasDigitalRationCard && (($this->formData['is_lifting_ration'] ?? '') === 'Yes');

            $hasConstitutionalPost = (($this->formData['has_constitutional_post'] ?? '') === 'Yes');
            $constitutionalPostDetails = null;

            $hasGstReg = (($this->formData['has_gst_reg'] ?? '') === 'Yes');
            $gstin = $hasGstReg ? ($this->formData['gstin'] ?? null) : null;

            $hasPensioner = (($this->formData['has_pensioner'] ?? '') === 'Yes');
            $pensionerDetails = null;

            // Simplified CAA/SIR checkbox values
            $hofCaaApplied = ($this->formData['hof_caa_applied'] ?? 'No') === 'Yes';
            $caaStatus = $hofCaaApplied ? 'Applied' : 'Not Applicable';
            $caaAppNo = null;
            $caaCertNo = null;

            $sirStatus = $this->formData['hof_sir_tribunal_pending'] ?? null;
            $sirCaseDetails = null;
            $hofSirTribunalPending = ($sirStatus === 'Yes');

            $hasHealthInsurance = (($this->formData['has_health_insurance'] ?? '') === 'Yes');
            $healthInsuranceType = $hasHealthInsurance ? ($this->formData['health_insurance_type'] ?? null) : null;
            $healthInsurancePremium = ($hasHealthInsurance && ! empty($this->formData['health_insurance_premium'])) ? (float) $this->formData['health_insurance_premium'] : null;
            $healthInsuranceSumAssured = ($hasHealthInsurance && ! empty($this->formData['health_insurance_sum_assured'])) ? (float) $this->formData['health_insurance_sum_assured'] : null;

            $ownsLand = (($this->formData['owns_land'] ?? '') === 'Yes');
            $landSizeDecimals = ($ownsLand && ! empty($this->formData['land_size_decimals'])) ? (float) $this->formData['land_size_decimals'] : null;

            $hasFourWheeler = (($this->formData['owns_4_wheeler'] ?? '') === 'Yes');
            $vehicleCount = $hasFourWheeler && ! empty($this->formData['num_vehicles']) ? (int) $this->formData['num_vehicles'] : null;
            $vehicleReg = $hasFourWheeler && ! empty($this->formData['vehicles']) ? json_encode(array_column($this->formData['vehicles'], 'reg_no')) : null;
            $vehicleModel = $hasFourWheeler && ! empty($this->formData['vehicles']) ? json_encode(array_column($this->formData['vehicles'], 'model')) : null;

            // 5. Update or Insert family details into dbt_apy.families
            $familyData = [
                'tmp_application_id' => $appId,
                'total_family_members' => (int) ($this->formData['num_family_members'] ?? 1),
                // 'lifting_monthly_ration' => $liftingMonthlyRation,
                // 'has_electricity_connection' => false,
                'is_agreed' => (bool) ($this->formData['agree_consent'] ?? false),
                'application_status' => 'SUBMITTED',
                'next_level_role_id' => 10,
                'lgd_district_code' => $lgdDistrictCode,
                'lgd_block_mc_code' => $lgdBlockMcCode,
                'lgd_gp_ward_code' => $lgdGpWardCode,
                'address' => $address,
                'has_digital_ration_card' => $hasDigitalRationCard,
                'ration_card_household_id' => $rationCardHouseholdId,
                'no_of_illiterate_adults' => ! empty($this->formData['num_illiterate_adults']) ? (int) $this->formData['num_illiterate_adults'] : null,
                'no_of_literate_adults' => ! empty($this->formData['num_literate_adults']) ? (int) $this->formData['num_literate_adults'] : null,
                'total_annual_family_income' => ! empty($this->formData['total_annual_income']) ? (int) $this->formData['total_annual_income'] : null,
                'area_type' => $this->formData['rural_urban'] == 2 ? 'RURAL' : 'URBAN',
                'ulb' => $this->formData['rural_urban'] == 1 ? (int) $this->formData['blockurban'] : null,
                'updated_at' => now(),
                'created_by_dist_code' => $this->createdByDistCode,
                'created_by_local_body_code' => $this->createdByLocalBodyCode,
                'ip_address' => request()->ip(),

            ];

            if (
                $this->familyId && DB::connection($this->conn)->table('dbt_apy.families')
                ->where('lgd_district_code', $lgdDistrictCode)
                ->where('id', $this->familyId)
                ->exists()
            ) {
                $familyData['updated_by'] = Auth::id();
                DB::connection($this->conn)->table('dbt_apy.families')
                    ->where('lgd_district_code', $lgdDistrictCode)
                    ->where('id', $this->familyId)
                    ->update($familyData);
                $familyId = $this->familyId;
            } else {
                $familyData['created_at'] = now();
                $familyData['created_by'] = Auth::id();
                if ($this->familyId) {
                    $familyData['id'] = $this->familyId;
                    DB::connection($this->conn)->table('dbt_apy.families')->insert($familyData);
                    $familyId = $this->familyId;
                } else {
                    $familyId = DB::connection($this->conn)->table('dbt_apy.families')->insertGetId($familyData, 'id');
                    $this->familyId = $familyId;
                }
            }

            $hofLiteracyStatus = $this->formData['hof_literate_status'] ?? '';
            $literacyStatus = null;
            $highestQual = null;
            if ($hofLiteracyStatus === 'Illiterate') {
                $literacyStatus = 'Illiterate';
            } elseif ($hofLiteracyStatus !== '') {
                $literacyStatus = 'Literate';
                $highestQual = $hofLiteracyStatus;
            }

            // 6. Get or Create HOF in dbt_apy.family_members
            $hofMemberData = [
                'family_id' => $familyId,
                'is_hof' => true,
                'application_status' => 'SUBMITTED',
                'next_level_role_id' => 10,
                'member_name' => $this->formData['hof_name'] ?? '',
                'aadhaar_no' => $this->formData['hof_aadhaar'] ?? '',
                'mobile_no' => $this->formData['contact_no'] ?? null,
                'date_of_birth' => ! empty($this->formData['hof_dob']) ? $this->formData['hof_dob'] : null,
                'gender' => $this->formData['hof_gender'] ?? null,
                'digital_ration_card_no' => $rationCardHouseholdId,
                'digital_ration_card_type' => $rationCardType,
                'has_digital_ration_card' => $hasDigitalRationCard,
                // 'lifting_monthly_ration' => $liftingMonthlyRation,
                'social_category' => $this->formData['category'] ?? null,
                'religion' => $this->formData['religion'] ?? null,
                'ifsc_code' => $this->formData['hof_ifsc'] ?? null,
                'epic_no' => $this->formData['hof_epic_no'] ?? null,
                'assembly_constituency_no' => $this->formData['hof_assembly_constituency'] ?? null,
                'part_no' => $this->formData['hof_part_no'] ?? null,
                'caa_application_status' => $caaStatus,
                'caa_application_no' => $caaAppNo,
                'caa_certificate_no' => $caaCertNo,
                'sir2026tribunal_status' => $sirStatus,
                'sir2026case_details' => $sirCaseDetails,
                'has_four_wheeler' => $hasFourWheeler,
                'vehicle_count' => $vehicleCount,
                'vehicle_registration_no' => $vehicleReg,
                'vehicle_model' => $vehicleModel,
                'has_health_insurance' => $hasHealthInsurance,
                'health_insurance_type' => $healthInsuranceType === 'None' ? null : $healthInsuranceType,
                'insurance_no' => ($hasHealthInsurance && $healthInsuranceType === 'Government') ? ($this->formData['swasthya_sathi_urn'] ?? null) : null,
                'health_insurance_sum_assured' => $healthInsuranceSumAssured,
                'health_insurance_annual_premium' => $healthInsurancePremium,
                'literacy_status' => $literacyStatus,
                'highest_educational_qualifications' => $highestQual,
                // 'gross_annual_income' => ! empty($this->formData['total_annual_income']) ? (float) $this->formData['total_annual_income'] : null,
                'pays_income_or_professional_tax' => (($this->formData['pays_tax'] ?? '') === 'Yes'),
                'pan_no' => (($this->formData['has_pan_card'] ?? '') === 'Yes') ? ($this->formData['hof_pan_no'] ?? null) : null,
                // 'pan_name' => null,
                'holds_constitutional_post' => $hasConstitutionalPost,
                'constitutional_post_member_no' => $constitutionalPostDetails,
                'is_registered_gst' => $hasGstReg,
                'gstin' => $gstin,
                'is_child' => false,
                'is_govt_pensioner' => $hasPensioner,
                // 'govt_pensioner_member_no' => $pensionerDetails,
                'relation_with_head_of_family' => 'Self',
                'applying_for_annapurna_bhandar' => $this->isHofFemale25to60() && (($this->formData['hof_applying_for_ay'] ?? '') === 'Yes'),
                'has_pan_card' => (($this->formData['has_pan_card'] ?? '') === 'Yes'),
                'has_three_pucca_rooms' => (($this->formData['has_pucca_rooms'] ?? '') === 'Yes'),
                'owns_land' => $ownsLand,
                'landholding_size_decimals' => $landSizeDecimals,
                'is_disabled' => (($this->formData['hof_physical_disability'] ?? '') === 'Yes'),
                'disability_percentage' => (($this->formData['hof_physical_disability'] ?? '') === 'Yes' && ($this->formData['hof_physical_disability_percentage'] ?? '') !== '') ? $this->formData['hof_physical_disability_percentage'] : null,
                'disability_cert_no' => (($this->formData['hof_physical_disability'] ?? '') === 'Yes') ? ($this->formData['hof_physical_disability_cert_no'] ?? null) : null,
                'lgd_district_code' => $lgdDistrictCode,
                'lgd_block_mc_code' => $lgdBlockMcCode,
                'lgd_gp_ward_code' => $lgdGpWardCode,
                'is_deleted' => 0,


                'created_by_dist_code' => $this->createdByDistCode,
                'created_by_local_body_code' => $this->createdByLocalBodyCode,
                'ip_address' => request()->ip(),
            ];

            $hofQuery = DB::connection($this->conn)
                ->table('dbt_apy.family_members')
                ->where('lgd_district_code', $lgdDistrictCode)
                ->where('family_id', $familyId)
                ->where('is_hof', true)
                ->where('is_deleted', 0);
            $hofMemberId = $hofQuery->value('id');
            if ($hofMemberId) {
                $hofMemberData['updated_by'] = Auth::id();
                DB::connection($this->conn)
                    ->table('dbt_apy.family_members')
                    ->where('lgd_district_code', $lgdDistrictCode)
                    ->where('id', $hofMemberId)
                    ->update($hofMemberData);
            } else {
                $hofMemberData['created_by'] = Auth::id();
                $hofMemberId = DB::connection($this->conn)
                    ->table('dbt_apy.family_members')
                    ->insertGetId($hofMemberData, 'id');
            }
            // $hofMember = DB::connection($this->conn)->table('dbt_apy.family_members')
            //     ->where('family_id', $familyId)
            //     ->where('is_hof', true)
            //     ->where('is_deleted', 0)
            //     ->first();

            // if ($hofMember) {
            //     $hofMemberId = $hofMember->id;
            //     $hofMemberData['updated_by'] = Auth::id();
            //     DB::connection($this->conn)->table('dbt_apy.family_members')
            //         ->where('id', $hofMemberId)
            //         ->where('lgd_district_code', $lgdDistrictCode)
            //         ->update($hofMemberData);
            // } else {
            //     $hofMemberData['created_by'] = Auth::id();
            //     $hofMemberId = DB::connection($this->conn)->table('dbt_apy.family_members')
            //         ->insertGetId($hofMemberData, 'id');
            // }

            // HOF employment nature — only when on income_profession section for HOF
            if ($this->activeMemberIndex === 0 && $this->activeSection === 'income_profession') {
                $this->syncMemberEmploymentNatures($hofMemberId, (array) ($this->formData['hof_employment_nature'] ?? []), $lgdDistrictCode);
            }
            // HOF govt schemes — only when on gov_benefits section for HOF
            if ($this->activeMemberIndex === 0 && $this->activeSection === 'gov_benefits') {
                $hofBenefits = (($this->formData['hof_has_dbt_benefits'] ?? 'No') === 'Yes') ? ($this->formData['hof_dbt_benefits'] ?? []) : [];
                $this->syncMemberGovtSchemes($hofMemberId, $hofBenefits, $lgdDistrictCode);
            }
            // HOF credit card / other id

            // HOF category certificate numbers — only when on family_identity section for HOF
            if ($this->activeMemberIndex === 0 && $this->activeSection === 'family_identity') {
                $this->syncHofCategoryCertificates($hofMemberId, $lgdDistrictCode);
            }
            // Identify non-HOF members in DB that need to be soft-deleted
            $currentThreadMemberIds = array_filter(array_column($this->members, 'id'));
            $existingDBCallMemberIds = DB::connection($this->conn)->table('dbt_apy.family_members')
                ->where('lgd_district_code', $lgdDistrictCode)
                ->where('family_id', $familyId)
                ->where('is_hof', false)
                ->where('is_deleted', 0)
                ->pluck('id')
                ->toArray();

            $membersToDelete = array_diff($existingDBCallMemberIds, $currentThreadMemberIds);
            if (! empty($membersToDelete)) {
                DB::connection($this->conn)->table('dbt_apy.member_employment_natures')
                    ->where('lgd_district_code', $lgdDistrictCode)
                    ->whereIn('family_member_id', $membersToDelete)
                    ->update(['is_deleted' => 1, 'deleted_by' => Auth::id(), 'deleted_at' => now()]);
                DB::connection($this->conn)->table('dbt_apy.member_govt_schemes')
                    ->where('lgd_district_code', $lgdDistrictCode)
                    ->whereIn('family_member_id', $membersToDelete)
                    ->update(['is_deleted' => 1, 'deleted_by' => Auth::id(), 'deleted_at' => now()]);
                DB::connection($this->conn)->table('dbt_apy.member_other_ids')
                    ->where('lgd_district_code', $lgdDistrictCode)
                    ->whereIn('family_member_id', $membersToDelete)
                    ->update(['is_deleted' => 1, 'deleted_by' => Auth::id(), 'deleted_at' => now()]);
                DB::connection($this->conn)->table('dbt_apy.family_members')
                    ->where('lgd_district_code', $lgdDistrictCode)
                    ->whereIn('id', $membersToDelete)
                    ->update(['is_deleted' => 1, 'deleted_by' => Auth::id(), 'deleted_at' => now()]);
            }

            // 7. Insert or update other family members
            foreach ($this->members as $index => $member) {
                $isChild = (($member['member_type'] ?? 'adult') === 'child');

                $mHasDigitalRationCard = ! $isChild && (($member['has_digital_ration_card'] ?? '') === 'Yes');
                $mRationCardNo = $mHasDigitalRationCard ? ($member['ration_card_no'] ?? null) : null;
                $mRationCardType = $mHasDigitalRationCard ? ($member['ration_card_type'] ?? null) : null;

                $mBankName = $member['bank_name'] ?? null;
                $mAccNo = $member['acc_no'] ?? null;
                $mIfsc = $member['ifsc'] ?? null;

                // Legacy CAA/SIR fields — no longer collected via UI, default to Not Applicable
                $mCaaStatus = 'Not Applicable';
                $mCaaAppNo = null;
                $mCaaCertNo = null;
                $mSirStatus = $member['sir_tribunal_pending'] ?? null;
                $mSirCaseDetails = null;

                $mHasHealthInsurance = ! $isChild && (($member['has_health_insurance'] ?? '') === 'Yes');
                $mHealthInsuranceType = $mHasHealthInsurance ? ($member['health_insurance_type'] ?? null) : null;
                $mHealthInsurancePremium = ($mHasHealthInsurance && ! empty($member['health_insurance_premium'])) ? (float) $member['health_insurance_premium'] : null;
                $mHealthInsuranceSumAssured = ($mHasHealthInsurance && ! empty($member['health_insurance_sum_assured'])) ? (float) $member['health_insurance_sum_assured'] : null;

                $mApplyingForAY = $this->isMemberFemale25to60($index) && (($member['applying_for_ay'] ?? '') === 'Yes');

                $memberData = [
                    'family_id' => $familyId,
                    'head_of_family_id' => $hofMemberId,
                    'is_hof' => false,
                    'application_status' => 'SUBMITTED',
                    'next_level_role_id' => 10,
                    'member_name' => $member['name'] ?? '',
                    'aadhaar_no' => $member['aadhaar'] ?? '',
                    'mobile_no' => $member['contact_no'] ?? null,
                    'date_of_birth' => ! empty($member['dob']) ? $member['dob'] : null,
                    'gender' => ! empty($member['gender']) ? $member['gender'] : null,
                    'digital_ration_card_no' => $mRationCardNo,
                    'digital_ration_card_type' => $mRationCardType,
                    'has_digital_ration_card' => $mHasDigitalRationCard,
                    'lifting_monthly_ration' => ! $isChild && $mHasDigitalRationCard && (($member['is_lifting_ration'] ?? '') === 'Yes'),
                    'social_category' => $this->formData['category'] ?? null,
                    'religion' => $member['religion'] ?? null,
                    'bank_name' => $mBankName,
                    'bank_account_no' => $mAccNo,
                    'ifsc_code' => $mIfsc,
                    'epic_no' => $isChild ? null : (! empty($member['epic_no']) ? $member['epic_no'] : null),
                    'assembly_constituency_no' => $isChild ? null : (! empty($member['assembly_constituency']) ? $member['assembly_constituency'] : null),
                    'part_no' => $isChild ? null : (! empty($member['part_no']) ? $member['part_no'] : null),
                    'caa_application_status' => $mCaaStatus,
                    'caa_application_no' => $mCaaAppNo,
                    'caa_certificate_no' => $mCaaCertNo,
                    'sir2026tribunal_status' => $mSirStatus,
                    'sir2026case_details' => $mSirCaseDetails,
                    'has_four_wheeler' => false,
                    'has_health_insurance' => $mHasHealthInsurance,
                    'health_insurance_type' => $mHealthInsuranceType === 'No' ? null : $mHealthInsuranceType,
                    'insurance_no' => ($mHasHealthInsurance && $mHealthInsuranceType === 'Government') ? ($member['swasthya_sathi_urn'] ?? null) : null,
                    'health_insurance_sum_assured' => $mHealthInsuranceSumAssured,
                    'health_insurance_annual_premium' => $mHealthInsurancePremium,
                    'literacy_status' => $isChild ? null : (empty($member['literate_status']) ? null : ($member['literate_status'] === 'Illiterate' ? 'Illiterate' : 'Literate')),
                    'highest_educational_qualifications' => $isChild ? null : (empty($member['literate_status']) || $member['literate_status'] === 'Illiterate' ? null : $member['literate_status']),
                    // 'gross_annual_income' => null,
                    'pays_income_or_professional_tax' => false,
                    'pan_no' => ($isChild || (($member['has_pan_card'] ?? '') !== 'Yes')) ? null : ($member['pan_no'] ?? null),
                    // 'pan_name' => null,
                    'holds_constitutional_post' => false,
                    'is_registered_gst' => false,
                    'is_child' => $isChild,
                    'is_govt_pensioner' => false,
                    'relation_with_head_of_family' => ! empty($member['relation']) ? $member['relation'] : null,
                    'applying_for_annapurna_bhandar' => $mApplyingForAY,
                    'has_pan_card' => ! $isChild && (($member['has_pan_card'] ?? '') === 'Yes'),
                    'is_disabled' => (($member['physical_disability'] ?? '') === 'Yes'),
                    'disability_percentage' => (($member['physical_disability'] ?? '') === 'Yes' && ($member['physical_disability_percentage'] ?? '') !== '') ? $member['physical_disability_percentage'] : null,
                    'disability_cert_no' => (($member['physical_disability'] ?? '') === 'Yes') ? ($member['physical_disability_cert_no'] ?? null) : null,
                    'lgd_district_code' => $lgdDistrictCode,
                    'lgd_block_mc_code' => $lgdBlockMcCode,
                    'lgd_gp_ward_code' => $lgdGpWardCode,
                    'school_grade' => $isChild ? ((isset($member['school_grade']) && $member['school_grade'] !== '') ? $member['school_grade'] : null) : null,
                    'school_name' => $isChild ? ((isset($member['school_name']) && $member['school_name'] !== '') ? $member['school_name'] : null) : null,
                    'school_type' => $isChild ? ((isset($member['school_type']) && $member['school_type'] !== '') ? $member['school_type'] : null) : null,
                    'school_type_other' => $isChild ? ((isset($member['school_type_other']) && $member['school_type_other'] !== '') ? $member['school_type_other'] : null) : null,
                    'vaccination_card_id' => ($isChild && (($member['vaccination_status'] ?? '') === 'Yes' || ($member['vaccination_status'] ?? '') === 'Partial')) ? ((isset($member['vaccination_card_id']) && $member['vaccination_card_id'] !== '') ? $member['vaccination_card_id'] : null) : null,
                    'vaccination_status' => $isChild ? ((isset($member['vaccination_status']) && $member['vaccination_status'] !== '') ? $member['vaccination_status'] : null) : null,
                    'vaccination_skip_reason_or_date' => ($isChild && (($member['vaccination_status'] ?? '') === 'No' || ($member['vaccination_status'] ?? '') === 'Partial')) ? ((isset($member['vaccination_skip_reason_or_date']) && $member['vaccination_skip_reason_or_date'] !== '') ? $member['vaccination_skip_reason_or_date'] : null) : null,
                    'is_deleted' => 0,


                    'created_by_dist_code' => $this->createdByDistCode,
                    'created_by_local_body_code' => $this->createdByLocalBodyCode,
                    'ip_address' => request()->ip(),
                ];

                if (! empty($member['id']) && in_array($member['id'], $existingDBCallMemberIds)) {
                    $memberId = $member['id'];
                    $memberData['updated_by'] = Auth::id();
                    DB::connection($this->conn)->table('dbt_apy.family_members')
                        ->where('lgd_district_code', $lgdDistrictCode)
                        ->where('id', $memberId)
                        ->update($memberData);
                } else {
                    $memberData['created_by'] = Auth::id();
                    if (! empty($member['id'])) {
                        $memberData['id'] = $member['id'];
                        DB::connection($this->conn)->table('dbt_apy.family_members')->insert($memberData);
                        $memberId = $member['id'];
                    } else {
                        $memberId = DB::connection($this->conn)->table('dbt_apy.family_members')
                            ->insertGetId($memberData, 'id');
                        $this->members[$index]['id'] = $memberId;
                    }
                }

                // Member employment nature — only when on income_profession section for this member
                if ($this->activeMemberIndex > 0 && ($this->activeMemberIndex - 1) === $index && $this->activeSection === 'income_profession') {
                    $memberEmployment = (! $isChild && ! empty($member['employment_nature'])) ? (array) $member['employment_nature'] : [];
                    $this->syncMemberEmploymentNatures($memberId, $memberEmployment, $lgdDistrictCode);
                }

                // Member govt schemes — only when on gov_benefits section for this member
                if ($this->activeMemberIndex > 0 && ($this->activeMemberIndex - 1) === $index && $this->activeSection === 'gov_benefits') {
                    $memberBenefits = (! $isChild && ($member['has_dbt_benefits'] ?? 'No') === 'Yes') ? ($member['dbt_benefits'] ?? []) : [];
                    $this->syncMemberGovtSchemes($memberId, $memberBenefits, $lgdDistrictCode);
                }
            }
            $this->uploadPendingDocuments();
            if ($this->getErrorBag()->has('singleDocument')) {
                throw new \Exception($this->getErrorBag()->first('singleDocument'));
            }
            $this->syncAllDocuments($hofMemberId, $lgdDistrictCode);
            DB::connection($this->conn)->commit();

            // Capture data before reset
            $savedFamily = DB::connection($this->conn)->table('dbt_apy.families')
                ->where('id', $familyId)
                ->first(['app_serial', 'created_by_dist_code']);

            $appSerial = $savedFamily->app_serial ?? '';
            $distCode = $savedFamily->created_by_dist_code ?? $this->createdByDistCode ?? '';

            $savedAppId = ($distCode !== '' && $appSerial !== '') ? $distCode . $appSerial : $appId;
            $savedHofName = $this->formData['hof_name'] ?? '';
            $savedDate = now()->format('d M Y, h:i A');

            // Capture pdf data in session against the Application ID
            session()->put('pdf_data_' . $savedAppId, [
                'formData' => $this->formData,
                'members' => $this->members,
                'districts' => $this->districts,
                'blocks' => $this->blocks,
                'gps' => $this->gps,
                'assemblies' => $this->assemblies,
            ]);

            // Reset form first
            $this->showSubmitModal = false;
            $this->successMessage = null;
            $this->resetForm();

            // Show success modal AFTER reset so values survive
            $this->submittedAppId = $savedAppId;
            $this->submittedHofName = $savedHofName;
            $this->submittedDate = $savedDate;
            $this->showSuccessModal = true;
        } catch (\Exception $e) {
            DB::connection($this->conn)->rollBack();
            $this->familyId = $originalFamilyId;
            $this->appId = $originalAppId;
            $this->members = $originalMembers;
            Log::error('Error saving Annapurna Yojana application: ' . $e->getMessage());
            $this->errorMessage = 'An error occurred while saving the application.';
            $this->dispatch('toastr', [
                'type' => 'error',
                'message' => 'An error occurred while saving the application',
            ]);
            $this->showSubmitModal = false;
        } finally {
            $this->dispatch('hideLoader');
        }
    }

    public function saveDraft()
    {
        $this->validateSection($this->activeSection);

        // Don't save draft if HOF name, contact no, and aadhaar are all completely blank
        if (empty($this->formData['hof_name']) && empty($this->formData['contact_no']) && empty($this->formData['hof_aadhaar'])) {
            return;
        }

        $originalFamilyId = $this->familyId;
        $originalAppId = $this->appId;
        $originalMembers = $this->members;

        try {
            DB::connection($this->conn)->beginTransaction();

            // 1. Get LGD codes for locations
            $districtId = $this->formData['district_id'] ?? null;
            $lgdDistrictCode = null;
            if ($districtId) {
                $districts = $this->getMasterDataArray('districts.js', 'districts');
                foreach ($districts as $d) {
                    if ((string) $d['id'] === (string) $districtId) {
                        $lgdDistrictCode = $d['id'];
                        break;
                    }
                }
            }

            $lgdBlockMcCode = null;
            $blockUrbanId = $this->formData['blockurban'] ?? null;
            if ($blockUrbanId) {
                if (($this->formData['rural_urban'] ?? null) == 2) {
                    $blocks = $this->getMasterDataArray('blocks.js', 'blocks');
                    foreach ($blocks as $b) {
                        if ((string) $b['id'] === (string) $blockUrbanId) {
                            $lgdBlockMcCode = $b['id'];
                            break;
                        }
                    }
                } else {
                    $ulbs = $this->getMasterDataArray('ulbs.js', 'ulbs');
                    foreach ($ulbs as $u) {
                        if ((string) $u['id'] === (string) $blockUrbanId) {
                            $lgdBlockMcCode = $u['id'];
                            break;
                        }
                    }
                }
            }

            $lgdGpWardCode = null;
            $gpWardId = $this->formData['gpward'] ?? null;
            if ($gpWardId) {
                if (($this->formData['rural_urban'] ?? null) == 2) {
                    $gps = $this->getMasterDataArray('gps.js', 'gps');
                    foreach ($gps as $g) {
                        if ((string) $g['id'] === (string) $gpWardId) {
                            $lgdGpWardCode = $g['id'];
                            break;
                        }
                    }
                } else {
                    $wards = $this->getMasterDataArray('ulb_wards.js', 'ulb_wards');
                    foreach ($wards as $w) {
                        if ((string) $w['id'] === (string) $gpWardId) {
                            $lgdGpWardCode = $w['id'];
                            break;
                        }
                    }
                }
            }

            $lgdDistrictCode = $lgdDistrictCode ? (int) $lgdDistrictCode : 0;
            $lgdBlockMcCode = $lgdBlockMcCode ? (int) $lgdBlockMcCode : 0;
            $lgdGpWardCode = $lgdGpWardCode ? (int) $lgdGpWardCode : 0;

            // 2. Construct address string
            $address = trim((($this->formData['house_no'] ?? '') ? $this->formData['house_no'] . ', ' : '') . ($this->formData['village_town'] ?? '') . ', P.O. ' . ($this->formData['post_office'] ?? '') . ', P.S. ' . ($this->formData['police_station'] ?? '') . ', PIN ' . ($this->formData['pincode'] ?? ''));

            // 3. Generate or reuse UUID for tmp_application_id
            if (! $this->appId) {
                $this->appId = (string) Str::uuid();
            }
            $appId = $this->appId;

            // 4. Pre-clean conditional fields
            $hasDigitalRationCard = (($this->formData['has_digital_ration_card'] ?? '') === 'Yes');
            $rationCardHouseholdId = $hasDigitalRationCard ? ($this->formData['hof_ration_card_id'] ?? null) : null;
            $rationCardType = $hasDigitalRationCard ? ($this->formData['ration_card_type'] ?? null) : null;
            $liftingMonthlyRation = $hasDigitalRationCard && (($this->formData['is_lifting_ration'] ?? '') === 'Yes');

            $hasConstitutionalPost = (($this->formData['has_constitutional_post'] ?? '') === 'Yes');
            $constitutionalPostDetails = null;

            $hasGstReg = (($this->formData['has_gst_reg'] ?? '') === 'Yes');
            $gstin = $hasGstReg ? ($this->formData['gstin'] ?? null) : null;

            $hasPensioner = (($this->formData['has_pensioner'] ?? '') === 'Yes');
            $pensionerDetails = null;

            $hofCaaApplied = ($this->formData['hof_caa_applied'] ?? '') === 'Yes';
            $caaStatus = $hofCaaApplied ? 'Applied' : 'Not Applicable';
            $caaAppNo = null;
            $caaCertNo = null;

            $hofSirTribunalPending = ($this->formData['hof_sir_tribunal_pending'] ?? '') === 'Yes';
            $sirStatus = $this->formData['hof_sir_tribunal_pending'] ?? null;
            $sirCaseDetails = null;

            $hasHealthInsurance = (($this->formData['has_health_insurance'] ?? '') === 'Yes');
            $healthInsuranceType = $hasHealthInsurance ? ($this->formData['health_insurance_type'] ?? null) : null;
            $healthInsurancePremium = ($hasHealthInsurance && ! empty($this->formData['health_insurance_premium'])) ? (float) $this->formData['health_insurance_premium'] : null;
            $healthInsuranceSumAssured = ($hasHealthInsurance && ! empty($this->formData['health_insurance_sum_assured'])) ? (float) $this->formData['health_insurance_sum_assured'] : null;

            $ownsLand = (($this->formData['owns_land'] ?? '') === 'Yes');
            $landSizeDecimals = ($ownsLand && ! empty($this->formData['land_size_decimals'])) ? (float) $this->formData['land_size_decimals'] : null;

            $hasFourWheeler = (($this->formData['owns_4_wheeler'] ?? '') === 'Yes');
            $vehicleCount = $hasFourWheeler && ! empty($this->formData['num_vehicles']) ? (int) $this->formData['num_vehicles'] : null;
            $vehicleReg = $hasFourWheeler && ! empty($this->formData['vehicles']) ? json_encode(array_column($this->formData['vehicles'], 'reg_no')) : null;
            $vehicleModel = $hasFourWheeler && ! empty($this->formData['vehicles']) ? json_encode(array_column($this->formData['vehicles'], 'model')) : null;

            // 5. Update or Insert family details into dbt_apy.families
            $familyData = [
                'tmp_application_id' => $appId,
                'total_family_members' => (int) ($this->formData['num_family_members'] ?? 1),
                // 'lifting_monthly_ration' => $liftingMonthlyRation,
                // 'has_electricity_connection' => false,
                'is_agreed' => (bool) ($this->formData['agree_consent'] ?? false),
                'application_status' => 'DRAFT',
                'lgd_district_code' => $lgdDistrictCode,
                'lgd_block_mc_code' => $lgdBlockMcCode,
                'lgd_gp_ward_code' => $lgdGpWardCode,
                'address' => $address,
                'has_digital_ration_card' => $hasDigitalRationCard,
                'ration_card_household_id' => $rationCardHouseholdId,
                'no_of_illiterate_adults' => ! empty($this->formData['num_illiterate_adults']) ? (int) $this->formData['num_illiterate_adults'] : null,
                'no_of_literate_adults' => ! empty($this->formData['num_literate_adults']) ? (int) $this->formData['num_literate_adults'] : null,
                'total_annual_family_income' => ! empty($this->formData['total_annual_income']) ? (int) $this->formData['total_annual_income'] : null,
                'area_type' => ($this->formData['rural_urban'] ?? '') == 2 ? 'RURAL' : (($this->formData['rural_urban'] ?? '') == 1 ? 'URBAN' : null),
                'ulb' => ($this->formData['rural_urban'] ?? '') == 1 ? (int) ($this->formData['blockurban'] ?? null) : null,
                'updated_at' => now(),
                'created_by_dist_code' => $this->createdByDistCode,
                'created_by_local_body_code' => $this->createdByLocalBodyCode,
                'ip_address' => request()->ip(),

            ];

            if ($this->familyId && DB::connection($this->conn)->table('dbt_apy.families')->where('lgd_district_code', $lgdDistrictCode)->where('id', $this->familyId)->exists()) {
                $familyData['updated_by'] = Auth::id();
                DB::connection($this->conn)->table('dbt_apy.families')->where('lgd_district_code', $lgdDistrictCode)->where('id', $this->familyId)->update($familyData);
                $familyId = $this->familyId;
            } else {
                $familyData['created_at'] = now();
                $familyData['created_by'] = Auth::id();
                if ($this->familyId) {
                    $familyData['id'] = $this->familyId;
                    DB::connection($this->conn)->table('dbt_apy.families')->insert($familyData);
                    $familyId = $this->familyId;
                } else {
                    $familyId = DB::connection($this->conn)->table('dbt_apy.families')->insertGetId($familyData, 'id');
                    $this->familyId = $familyId;
                }
            }

            $hofLiteracyStatus = $this->formData['hof_literate_status'] ?? '';
            $literacyStatus = null;
            $highestQual = null;
            if ($hofLiteracyStatus === 'Illiterate') {
                $literacyStatus = 'Illiterate';
            } elseif ($hofLiteracyStatus !== '') {
                $literacyStatus = 'Literate';
                $highestQual = $hofLiteracyStatus;
            }

            // 6. Get or Create HOF in dbt_apy.family_members
            $hofMemberData = [
                'family_id' => $familyId,
                'is_hof' => true,
                'member_name' => $this->formData['hof_name'] ?? '',
                'aadhaar_no' => $this->formData['hof_aadhaar'] ?? '',
                'mobile_no' => $this->formData['contact_no'] ?? null,
                'date_of_birth' => ! empty($this->formData['hof_dob']) ? $this->formData['hof_dob'] : null,
                'gender' => $this->formData['hof_gender'] ?? null,
                'digital_ration_card_no' => $rationCardHouseholdId,
                'digital_ration_card_type' => $rationCardType,
                'has_digital_ration_card' => $hasDigitalRationCard,
                // 'application_status' => 'DRAFT',
                // 'lifting_monthly_ration' => $liftingMonthlyRation,
                'social_category' => $this->formData['category'] ?? null,
                'religion' => $this->formData['religion'] ?? null,
                'ifsc_code' => $this->formData['hof_ifsc'] ?? null,
                'epic_no' => $this->formData['hof_epic_no'] ?? null,
                'part_no' => $this->formData['hof_part_no'] ?? null,
                'assembly_constituency_no' => $this->formData['hof_assembly_constituency'] ?? null,
                'caa_application_status' => $caaStatus,
                'caa_application_no' => $caaAppNo,
                'caa_certificate_no' => $caaCertNo,
                'sir2026tribunal_status' => $sirStatus,
                'sir2026case_details' => $sirCaseDetails,
                'has_four_wheeler' => $hasFourWheeler,
                'vehicle_count' => $vehicleCount,
                'vehicle_registration_no' => $vehicleReg,
                'vehicle_model' => $vehicleModel,
                'has_health_insurance' => $hasHealthInsurance,
                'health_insurance_type' => $healthInsuranceType === 'None' ? null : $healthInsuranceType,
                'insurance_no' => ($hasHealthInsurance && $healthInsuranceType === 'Government') ? ($this->formData['swasthya_sathi_urn'] ?? null) : null,
                'health_insurance_sum_assured' => $healthInsuranceSumAssured,
                'health_insurance_annual_premium' => $healthInsurancePremium,
                'literacy_status' => $literacyStatus,
                'highest_educational_qualifications' => $highestQual,
                // 'gross_annual_income' => ! empty($this->formData['total_annual_income']) ? (float) $this->formData['total_annual_income'] : null,
                'pays_income_or_professional_tax' => (($this->formData['pays_tax'] ?? '') === 'Yes'),
                'pan_no' => (($this->formData['has_pan_card'] ?? '') === 'Yes') ? ($this->formData['hof_pan_no'] ?? null) : null,
                // 'pan_name' => null,
                'holds_constitutional_post' => $hasConstitutionalPost,
                'constitutional_post_member_no' => $constitutionalPostDetails,
                'is_registered_gst' => $hasGstReg,
                'gstin' => $gstin,
                'is_child' => false,
                'is_govt_pensioner' => $hasPensioner,
                // 'govt_pensioner_member_no' => $pensionerDetails,
                'relation_with_head_of_family' => 'Self',
                'applying_for_annapurna_bhandar' => $this->isHofFemale25to60() && (($this->formData['hof_applying_for_ay'] ?? '') === 'Yes'),
                'has_pan_card' => (($this->formData['has_pan_card'] ?? '') === 'Yes'),
                'has_three_pucca_rooms' => (($this->formData['has_pucca_rooms'] ?? '') === 'Yes'),
                'owns_land' => $ownsLand,
                'landholding_size_decimals' => $landSizeDecimals,
                'is_disabled' => (($this->formData['hof_physical_disability'] ?? '') === 'Yes'),
                'disability_percentage' => (($this->formData['hof_physical_disability'] ?? '') === 'Yes' && ($this->formData['hof_physical_disability_percentage'] ?? '') !== '') ? $this->formData['hof_physical_disability_percentage'] : null,
                'disability_cert_no' => (($this->formData['hof_physical_disability'] ?? '') === 'Yes') ? ($this->formData['hof_physical_disability_cert_no'] ?? null) : null,
                'lgd_district_code' => $lgdDistrictCode,
                'lgd_block_mc_code' => $lgdBlockMcCode,
                'lgd_gp_ward_code' => $lgdGpWardCode,
                'is_deleted' => 0,


                'created_by_dist_code' => $this->createdByDistCode,
                'created_by_local_body_code' => $this->createdByLocalBodyCode,
                'ip_address' => request()->ip(),
            ];

            // $hofQuery = DB::connection($this->conn)
            //     ->table('dbt_apy.family_members')
            //     ->where('family_id', $familyId)
            //     ->where('is_hof', true)
            //     ->where('lgd_district_code', $lgdDistrictCode)
            //     ->where('is_deleted', 0);
            // $hofMemberId = $hofQuery->value('id');
            // if ($hofMemberId) {
            //     $hofMemberData['updated_by'] = Auth::id();
            //     $hofQuery->where('lgd_district_code', $lgdDistrictCode)->update($hofMemberData);
            // } else {
            //     $hofMemberData['created_by'] = Auth::id();
            //     $hofMemberId = DB::connection($this->conn)->table('dbt_apy.family_members')->insertGetId($hofMemberData, 'id');
            // }
            $hofQuery = DB::connection($this->conn)
                ->table('dbt_apy.family_members')
                ->where('lgd_district_code', $lgdDistrictCode)
                ->where('family_id', $familyId)
                ->where('is_hof', true)
                ->where('is_deleted', 0);
            $hofMemberId = $hofQuery->value('id');
            if ($hofMemberId) {
                $hofMemberData['updated_by'] = Auth::id();
                DB::connection($this->conn)
                    ->table('dbt_apy.family_members')
                    ->where('lgd_district_code', $lgdDistrictCode)
                    ->where('id', $hofMemberId)
                    ->update($hofMemberData);
            } else {
                $hofMemberData['created_by'] = Auth::id();
                $hofMemberId = DB::connection($this->conn)
                    ->table('dbt_apy.family_members')
                    ->insertGetId($hofMemberData, 'id');
            }
            // $hofMember = DB::connection($this->conn)->table('dbt_apy.family_members')
            //     ->where('family_id', $familyId)
            //     ->where('is_hof', true)
            //     ->where('is_deleted', 0)
            //     ->first();

            // if ($hofMember) {
            //     $hofMemberId = $hofMember->id;
            //     $hofMemberData['updated_by'] = Auth::id();
            //     DB::connection($this->conn)->table('dbt_apy.family_members')
            //         ->where('id', $hofMemberId)
            //         ->where('lgd_district_code', $lgdDistrictCode)
            //         ->update($hofMemberData);
            // } else {
            //     $hofMemberData['created_by'] = Auth::id();
            //     $hofMemberId = DB::connection($this->conn)->table('dbt_apy.family_members')
            //         ->insertGetId($hofMemberData, 'id');
            // }

            // HOF employment nature — only when on income_profession section for HOF
            if ($this->activeMemberIndex === 0 && $this->activeSection === 'income_profession') {
                $this->syncMemberEmploymentNatures($hofMemberId, (array) ($this->formData['hof_employment_nature'] ?? []), $lgdDistrictCode);
            }

            // HOF govt schemes — only when on gov_benefits section for HOF
            if ($this->activeMemberIndex === 0 && $this->activeSection === 'gov_benefits') {
                $hofBenefits = (($this->formData['hof_has_dbt_benefits'] ?? 'No') === 'Yes') ? ($this->formData['hof_dbt_benefits'] ?? []) : [];
                $this->syncMemberGovtSchemes($hofMemberId, $hofBenefits, $lgdDistrictCode);
            }

            // HOF credit card / other id

            // HOF category certificate numbers — only when on family_identity section for HOF
            if ($this->activeMemberIndex === 0 && $this->activeSection === 'family_identity') {
                $this->syncHofCategoryCertificates($hofMemberId, $lgdDistrictCode);
            }

            // Identify non-HOF members in DB that need to be soft-deleted
            $currentThreadMemberIds = array_filter(array_column($this->members, 'id'));
            $existingDBCallMemberIds = DB::connection($this->conn)->table('dbt_apy.family_members')
                ->where('lgd_district_code', $lgdDistrictCode)
                ->where('family_id', $familyId)
                ->where('is_hof', false)
                ->where('is_deleted', 0)
                ->pluck('id')
                ->toArray();

            $membersToDelete = array_diff($existingDBCallMemberIds, $currentThreadMemberIds);
            if (! empty($membersToDelete)) {
                DB::connection($this->conn)->table('dbt_apy.member_employment_natures')
                    ->where('lgd_district_code', $lgdDistrictCode)
                    ->whereIn('family_member_id', $membersToDelete)
                    ->update(['is_deleted' => 1, 'deleted_by' => Auth::id(), 'deleted_at' => now()]);
                DB::connection($this->conn)->table('dbt_apy.member_govt_schemes')
                    ->where('lgd_district_code', $lgdDistrictCode)
                    ->whereIn('family_member_id', $membersToDelete)
                    ->update(['is_deleted' => 1, 'deleted_by' => Auth::id(), 'deleted_at' => now()]);
                DB::connection($this->conn)->table('dbt_apy.member_other_ids')
                    ->where('lgd_district_code', $lgdDistrictCode)
                    ->whereIn('family_member_id', $membersToDelete)
                    ->update(['is_deleted' => 1, 'deleted_by' => Auth::id(), 'deleted_at' => now()]);
                DB::connection($this->conn)->table('dbt_apy.family_members')
                    ->where('lgd_district_code', $lgdDistrictCode)
                    ->whereIn('id', $membersToDelete)
                    ->update(['is_deleted' => 1, 'deleted_by' => Auth::id(), 'deleted_at' => now()]);
            }

            // 7. Insert or update other family members
            foreach ($this->members as $index => $member) {
                $isChild = (($member['member_type'] ?? 'adult') === 'child');

                $mHasDigitalRationCard = ! $isChild && (($member['has_digital_ration_card'] ?? '') === 'Yes');
                $mRationCardNo = $mHasDigitalRationCard ? ($member['ration_card_no'] ?? null) : null;
                $mRationCardType = $mHasDigitalRationCard ? ($member['ration_card_type'] ?? null) : null;

                $mBankName = $member['bank_name'] ?? null;
                $mAccNo = $member['acc_no'] ?? null;
                $mIfsc = $member['ifsc'] ?? null;

                $mCaaApplied = ! $isChild && ($member['caa_applied'] ?? '') === 'Yes';
                $mCaaStatus = $mCaaApplied ? 'Applied' : 'Not Applicable';
                $mCaaAppNo = null;
                $mCaaCertNo = null;

                $mSirPending = ! $isChild && ($member['sir_tribunal_pending'] ?? '') === 'Yes';
                $mSirStatus = ! $isChild ? ($member['sir_tribunal_pending'] ?? null) : null;
                $mSirCaseDetails = null;

                $mHasHealthInsurance = ! $isChild && (($member['has_health_insurance'] ?? '') === 'Yes');
                $mHealthInsuranceType = $mHasHealthInsurance ? ($member['health_insurance_type'] ?? null) : null;
                $mHealthInsurancePremium = ($mHasHealthInsurance && ! empty($member['health_insurance_premium'])) ? (float) $member['health_insurance_premium'] : null;
                $mHealthInsuranceSumAssured = ($mHasHealthInsurance && ! empty($member['health_insurance_sum_assured'])) ? (float) $member['health_insurance_sum_assured'] : null;

                $mApplyingForAY = $this->isMemberFemale25to60($index) && (($member['applying_for_ay'] ?? '') === 'Yes');

                $memberData = [
                    'family_id' => $familyId,
                    'head_of_family_id' => $hofMemberId,
                    'is_hof' => false,
                    // 'application_status' => 'DRAFT',
                    'member_name' => $member['name'] ?? '',
                    'aadhaar_no' => $member['aadhaar'] ?? '',
                    'mobile_no' => $member['contact_no'] ?? null,
                    'date_of_birth' => ! empty($member['dob']) ? $member['dob'] : null,
                    'gender' => ! empty($member['gender']) ? $member['gender'] : null,
                    'digital_ration_card_no' => $mRationCardNo,
                    'digital_ration_card_type' => $mRationCardType,
                    'has_digital_ration_card' => $mHasDigitalRationCard,
                    'lifting_monthly_ration' => ! $isChild && $mHasDigitalRationCard && (($member['is_lifting_ration'] ?? '') === 'Yes'),
                    'social_category' => $this->formData['category'] ?? null,
                    'religion' => $member['religion'] ?? null,
                    'bank_name' => $mBankName,
                    'bank_account_no' => $mAccNo,
                    'ifsc_code' => $mIfsc,
                    'epic_no' => $isChild ? null : (! empty($member['epic_no']) ? $member['epic_no'] : null),
                    'assembly_constituency_no' => $isChild ? null : (! empty($member['assembly_constituency']) ? $member['assembly_constituency'] : null),
                    'part_no' => $isChild ? null : (! empty($member['part_no']) ? $member['part_no'] : null),
                    'caa_application_status' => $mCaaStatus,
                    'caa_application_no' => $mCaaAppNo,
                    'caa_certificate_no' => $mCaaCertNo,
                    'sir2026tribunal_status' => $mSirStatus,
                    'sir2026case_details' => $mSirCaseDetails,
                    'has_four_wheeler' => false,
                    'has_health_insurance' => $mHasHealthInsurance,
                    'health_insurance_type' => $mHealthInsuranceType === 'No' ? null : $mHealthInsuranceType,
                    'insurance_no' => ($mHasHealthInsurance && $mHealthInsuranceType === 'Government') ? ($member['swasthya_sathi_urn'] ?? null) : null,
                    'health_insurance_sum_assured' => $mHealthInsuranceSumAssured,
                    'health_insurance_annual_premium' => $mHealthInsurancePremium,
                    'literacy_status' => $isChild ? null : (empty($member['literate_status']) ? null : ($member['literate_status'] === 'Illiterate' ? 'Illiterate' : 'Literate')),
                    'highest_educational_qualifications' => $isChild ? null : (empty($member['literate_status']) || $member['literate_status'] === 'Illiterate' ? null : $member['literate_status']),
                    // 'gross_annual_income' => null,
                    'pays_income_or_professional_tax' => false,
                    'pan_no' => ($isChild || (($member['has_pan_card'] ?? '') !== 'Yes')) ? null : ($member['pan_no'] ?? null),
                    // 'pan_name' => null,
                    'holds_constitutional_post' => false,
                    'is_registered_gst' => false,
                    'is_child' => $isChild,
                    'is_govt_pensioner' => false,
                    'relation_with_head_of_family' => ! empty($member['relation']) ? $member['relation'] : null,
                    'applying_for_annapurna_bhandar' => $mApplyingForAY,
                    'has_pan_card' => ! $isChild && (($member['has_pan_card'] ?? '') === 'Yes'),
                    'is_disabled' => (($member['physical_disability'] ?? '') === 'Yes'),
                    'disability_percentage' => (($member['physical_disability'] ?? '') === 'Yes' && ($member['physical_disability_percentage'] ?? '') !== '') ? $member['physical_disability_percentage'] : null,
                    'disability_cert_no' => (($member['physical_disability'] ?? '') === 'Yes') ? ($member['physical_disability_cert_no'] ?? null) : null,
                    'lgd_district_code' => $lgdDistrictCode,
                    'lgd_block_mc_code' => $lgdBlockMcCode,
                    'lgd_gp_ward_code' => $lgdGpWardCode,
                    'school_grade' => $isChild ? ((isset($member['school_grade']) && $member['school_grade'] !== '') ? $member['school_grade'] : null) : null,
                    'school_name' => $isChild ? ((isset($member['school_name']) && $member['school_name'] !== '') ? $member['school_name'] : null) : null,
                    'school_type' => $isChild ? ((isset($member['school_type']) && $member['school_type'] !== '') ? $member['school_type'] : null) : null,
                    'school_type_other' => $isChild ? ((isset($member['school_type_other']) && $member['school_type_other'] !== '') ? $member['school_type_other'] : null) : null,
                    'vaccination_card_id' => ($isChild && (($member['vaccination_status'] ?? '') === 'Yes' || ($member['vaccination_status'] ?? '') === 'Partial')) ? ((isset($member['vaccination_card_id']) && $member['vaccination_card_id'] !== '') ? $member['vaccination_card_id'] : null) : null,
                    'vaccination_status' => $isChild ? ((isset($member['vaccination_status']) && $member['vaccination_status'] !== '') ? $member['vaccination_status'] : null) : null,
                    'vaccination_skip_reason_or_date' => ($isChild && (($member['vaccination_status'] ?? '') === 'No' || ($member['vaccination_status'] ?? '') === 'Partial')) ? ((isset($member['vaccination_skip_reason_or_date']) && $member['vaccination_skip_reason_or_date'] !== '') ? $member['vaccination_skip_reason_or_date'] : null) : null,
                    'is_deleted' => 0,


                    'created_by_dist_code' => $this->createdByDistCode,
                    'created_by_local_body_code' => $this->createdByLocalBodyCode,
                    'ip_address' => request()->ip(),
                ];

                if (! empty($member['id']) && in_array($member['id'], $existingDBCallMemberIds)) {
                    $memberId = $member['id'];
                    $memberData['updated_by'] = Auth::id();
                    DB::connection($this->conn)->table('dbt_apy.family_members')
                        ->where('lgd_district_code', $lgdDistrictCode)
                        ->where('id', $memberId)
                        ->update($memberData);
                } else {
                    $memberData['created_by'] = Auth::id();
                    if (! empty($member['id'])) {
                        $memberData['id'] = $member['id'];
                        DB::connection($this->conn)->table('dbt_apy.family_members')->insert($memberData);
                        $memberId = $member['id'];
                    } else {
                        $memberId = DB::connection($this->conn)->table('dbt_apy.family_members')
                            ->insertGetId($memberData, 'id');
                        $this->members[$index]['id'] = $memberId;
                    }
                }
                // Member employment nature — only when on income_profession section for this member
                if ($this->activeMemberIndex > 0 && ($this->activeMemberIndex - 1) === $index && $this->activeSection === 'income_profession') {
                    $memberEmployment = (! $isChild && ! empty($member['employment_nature'])) ? [$member['employment_nature']] : [];
                    $this->syncMemberEmploymentNatures($memberId, $memberEmployment, $lgdDistrictCode);
                }
                // Member govt schemes — only when on gov_benefits section for this member
                if ($this->activeMemberIndex > 0 && ($this->activeMemberIndex - 1) === $index && $this->activeSection === 'gov_benefits') {
                    $memberBenefits = (! $isChild && ($member['has_dbt_benefits'] ?? 'No') === 'Yes') ? ($member['dbt_benefits'] ?? []) : [];
                    $this->syncMemberGovtSchemes($memberId, $memberBenefits, $lgdDistrictCode);
                }
            }
            $this->uploadPendingDocuments();
            if ($this->getErrorBag()->has('singleDocument')) {
                throw new \Exception($this->getErrorBag()->first('singleDocument'));
            }
            $this->syncAllDocuments($hofMemberId, $lgdDistrictCode);
            DB::connection($this->conn)->commit();
            // Update session data
            session([
                'annapurna_form_data' => $this->formData,
                'annapurna_members' => $this->members,
                'annapurna_family_id' => $this->familyId,
                'annapurna_app_id' => $this->appId,
            ]);
            // Mark as clean — no unsaved changes anymore
            $this->isDirty = false;
        } catch (\Exception $e) {
            // dd($e);
            DB::connection($this->conn)->rollBack();
            $this->familyId = $originalFamilyId;
            $this->appId = $originalAppId;
            $this->members = $originalMembers;
            Log::error('Error saving draft of Annapurna Yojana' . $e->getMessage());
            $this->dispatch('toastr', [
                'type' => 'error',
                'message' => 'Something went wrong. Please try again.',
            ]);
            throw ValidationException::withMessages([
                'draft' => 'Draft save failed.',
            ]);
        } finally {
            $this->dispatch('hideLoader');
        }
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
        // Normalize JavaScript keys to valid double-quoted JSON keys
        $jsonStr = preg_replace('/([{,]\s*)([a-zA-Z_][a-zA-Z0-9_]*)\s*:/', '$1"$2":', $jsArrayStr);
        // Remove trailing commas before closing braces/brackets
        $jsonStr = preg_replace('/,\s*([}\]])/', '$1', $jsonStr);
        // Strip JS comments
        $jsonStr = preg_replace('!/\*.*?\*/!s', '', $jsonStr);
        $jsonStr = preg_replace('!//.*?[\r\n]!', '', $jsonStr);

        $decoded = json_decode($jsonStr, true);

        return is_array($decoded) ? $decoded : [];
    }



    private function validateVerhoeff($aadhaar)
    {
        if (! preg_match('/^\d{12}$/', $aadhaar)) {
            return false;
        }

        $d = [
            [0, 1, 2, 3, 4, 5, 6, 7, 8, 9],
            [1, 2, 3, 4, 0, 6, 7, 8, 9, 5],
            [2, 3, 4, 0, 1, 7, 8, 9, 5, 6],
            [3, 4, 0, 1, 2, 8, 9, 5, 6, 7],
            [4, 0, 1, 2, 3, 9, 5, 6, 7, 8],
            [5, 9, 8, 7, 6, 0, 4, 3, 2, 1],
            [6, 5, 9, 8, 7, 1, 0, 4, 3, 2],
            [7, 6, 5, 9, 8, 2, 1, 0, 4, 3],
            [8, 7, 6, 5, 9, 3, 2, 1, 0, 4],
            [9, 8, 7, 6, 5, 4, 3, 2, 1, 0],
        ];

        $p = [
            [0, 1, 2, 3, 4, 5, 6, 7, 8, 9],
            [1, 5, 7, 6, 2, 8, 3, 0, 9, 4],
            [5, 8, 0, 3, 7, 9, 6, 1, 4, 2],
            [8, 9, 1, 6, 0, 4, 3, 5, 2, 7],
            [9, 4, 5, 3, 1, 2, 6, 8, 7, 0],
            [4, 2, 8, 6, 5, 7, 3, 9, 0, 1],
            [2, 7, 9, 3, 8, 0, 6, 4, 1, 5],
            [7, 0, 4, 6, 9, 1, 3, 2, 5, 8],
        ];

        $digits = array_reverse(str_split($aadhaar));
        $c = 0;
        foreach ($digits as $i => $digit) {
            $c = $d[$c][$p[$i % 8][$digit]];
        }

        return $c === 0;
    }

    public function getAgeFromDob($dob)
    {
        if (empty($dob)) {
            return 0;
        }
        try {
            $birthDate = new \DateTime($dob);
            $today = new \DateTime;

            return $today->diff($birthDate)->y;
        } catch (\Exception $e) {
            return 0;
        }
    }

    public function getMemberMaxDob($index)
    {
        $mType = $this->members[$index]['member_type'] ?? 'adult';

        return ($mType === 'adult') ? date('Y-m-d', strtotime('-18 years')) : date('Y-m-d');
    }

    public function getMemberMinDob($index)
    {
        $mType = $this->members[$index]['member_type'] ?? 'adult';

        return ($mType === 'child') ? date('Y-m-d', strtotime('-18 years')) : null;
    }

    public function isHofFemale25to60()
    {
        $gender = $this->formData['hof_gender'] ?? '';
        $dob = $this->formData['hof_dob'] ?? '';
        $age = $this->getAgeFromDob($dob);

        return ($gender === 'F' || $gender === 'Female') && $age >= 25 && $age <= 60;
    }

    public function isMemberFemale25to60($index)
    {
        if (! isset($this->members[$index])) {
            return false;
        }
        $member = $this->members[$index];
        $gender = $member['gender'] ?? '';
        $dob = $member['dob'] ?? '';
        $age = $this->getAgeFromDob($dob);

        return ($gender === 'F' || $gender === 'Female') && $age >= 25 && $age <= 60;
    }

    public function calculateAdultLiteracyCounts()
    {
        $literate = 0;
        $illiterate = 0;

        // Check HOF
        $hofStatus = $this->formData['hof_literate_status'] ?? '';
        if ($hofStatus === 'Illiterate') {
            $illiterate++;
        } elseif ($hofStatus !== '') {
            $literate++;
        }

        // Check members
        foreach ($this->members as $member) {
            $type = $member['member_type'] ?? 'adult';
            if ($type === 'adult') {
                $status = $member['literate_status'] ?? '';
                if ($status === 'Literate') {
                    $literate++;
                } elseif ($status === 'Illiterate') {
                    $illiterate++;
                }
            }
        }

        $this->formData['num_literate_adults'] = $literate;
        $this->formData['num_illiterate_adults'] = $illiterate;
    }

    private function syncMemberEmploymentNatures($memberId, array $employmentNatures, $lgdDistrictCode)
    {
        $hasActive = false;
        $data = [
            'government_sector' => false,
            'private_sector' => false,
            'formal_self_employed' => false,
            'part_time' => false,
            'informal_self_employed' => false,
            'migrant_labourer' => false,
            'unemployed' => false,
            'others' => false,
            'lgd_district_code' => $lgdDistrictCode,
            'is_deleted' => false,


            'updated_at' => now(),
            'created_by_dist_code' => $this->createdByDistCode,
            'created_by_local_body_code' => $this->createdByLocalBodyCode,
            'ip_address' => request()->ip(),
        ];

        foreach ($employmentNatures as $nature) {
            if (empty($nature)) {
                continue;
            }
            $hasActive = true;
            if ($nature === 'Government Sector') {
                $data['government_sector'] = true;
            } elseif ($nature === 'Salaried in Private') {
                $data['private_sector'] = true;
            } elseif ($nature === 'Formal Sector Self-Employed') {
                $data['formal_self_employed'] = true;
            } elseif ($nature === 'Part-time job') {
                $data['part_time'] = true;
            } elseif ($nature === 'Informal Sector Self-Employed') {
                $data['informal_self_employed'] = true;
            } elseif ($nature === 'Migrant Labourer') {
                $data['migrant_labourer'] = true;
            } elseif ($nature === 'Unemployed') {
                $data['unemployed'] = true;
            } elseif ($nature === 'Others' || $nature === 'Housewife') {
                $data['others'] = true;
            }
        }

        if (! $hasActive) {
            $data['is_deleted'] = true;
            $data['deleted_at'] = now();
        }

        // $existing = DB::connection($this->conn)->table('dbt_apy.member_employment_natures')
        //     ->where('family_member_id', $memberId)
        //     ->first();

        // if ($existing) {
        //     $data['updated_by'] = Auth::id();
        //     DB::connection($this->conn)->table('dbt_apy.member_employment_natures')
        //         ->where('id', $existing->id)
        //         ->update($data);
        // } else {
        //     $data['id'] = (string) Str::uuid();
        //     $data['family_member_id'] = $memberId;
        //     $data['created_at'] = now();
        //     $data['created_by'] = Auth::id();
        //     DB::connection($this->conn)->table('dbt_apy.member_employment_natures')->insert($data);
        // }

        $employmentQuery = DB::connection($this->conn)
            ->table('dbt_apy.member_employment_natures')
            ->where('lgd_district_code', $lgdDistrictCode)
            ->where('family_member_id', $memberId);
        $employmentId = $employmentQuery->value('id');
        if ($employmentId) {
            $data['updated_by'] = Auth::id();
            DB::connection($this->conn)
                ->table('dbt_apy.member_employment_natures')
                ->where('lgd_district_code', $lgdDistrictCode)
                ->where('id', $employmentId)
                ->update($data);
        } else {
            $data['id'] = (string) Str::uuid();
            $data['family_member_id'] = $memberId;
            $data['created_at'] = now();
            $data['created_by'] = Auth::id();

            DB::connection($this->conn)
                ->table('dbt_apy.member_employment_natures')
                ->insert($data);
        }
    }

    private function syncMemberGovtSchemes($memberId, array $dbtBenefits, $lgdDistrictCode)
    {
        $activeBenefits = [];
        foreach ($dbtBenefits as $benefit) {
            if (! empty($benefit['scheme_name'])) {
                $activeBenefits[$benefit['scheme_name']] = (bool) ($benefit['opt_out'] ?? false);
            }
        }
        $existing = DB::connection($this->conn)->table('dbt_apy.member_govt_schemes')
            ->where('lgd_district_code', $lgdDistrictCode)
            ->where('family_member_id', $memberId)
            ->select('id', 'scheme_name', 'opt_out', 'is_deleted', 'lgd_district_code')
            ->get()
            ->keyBy('scheme_name');

        // Soft delete those in DB but not active in input
        $toDelete = array_diff($existing->keys()->toArray(), array_keys($activeBenefits));
        if (! empty($toDelete)) {
            DB::connection($this->conn)->table('dbt_apy.member_govt_schemes')
                ->where('family_member_id', $memberId)
                ->whereIn('scheme_name', $toDelete)
                ->where('lgd_district_code', $lgdDistrictCode)
                ->update(['is_deleted' => 1, 'deleted_by' => Auth::id(), 'deleted_at' => now()]);
        }
        // Restore, Update or Insert active ones
        foreach ($activeBenefits as $schemeName => $optOut) {
            if ($existing->has($schemeName)) {
                $record = $existing->get($schemeName);
                if ($record->is_deleted == 1 || (bool) $record->opt_out !== (bool) $optOut || (int) $record->lgd_district_code !== (int) $lgdDistrictCode) {
                    DB::connection($this->conn)->table('dbt_apy.member_govt_schemes')
                        ->where('lgd_district_code', $lgdDistrictCode)
                        ->where('id', $record->id)
                        ->update([
                            'opt_out' => $optOut,
                            'is_deleted' => 0,
                            'lgd_district_code' => $lgdDistrictCode,
                            'updated_by' => Auth::id(),
                        ]);
                }
            } else {
                DB::connection($this->conn)->table('dbt_apy.member_govt_schemes')->insert([
                    'family_member_id' => $memberId,
                    'scheme_name' => $schemeName,
                    'opt_out' => $optOut,
                    'lgd_district_code' => $lgdDistrictCode,
                    'is_deleted' => 0,
                    'created_by' => Auth::id(),
                    'ip_address' => request()->ip(),
                ]);
            }
        }
    }
    private function syncHofCategoryCertificates($hofMemberId, $lgdDistrictCode)
    {
        $userId = Auth::id();
        $now = now();
        $ip = request()->ip();

        $category = $this->formData['category'] ?? '';
        $casteNo = in_array($category, ['SC', 'ST', 'OBC']) ? ($this->formData['caste_certificate_no'] ?? '') : '';
        $ewsNo = ($category === 'EWS' || $category === 'UR-EWS') ? ($this->formData['ews_certificate_no'] ?? '') : '';
        $pvtgNo = ($category === 'PVTG') ? ($this->formData['pvtg_certificate_no'] ?? '') : '';

        $certificates = [
            'Caste Certificate' => $casteNo,
            'EWS Certificate'   => $ewsNo,
            'PVTG Certificate'  => $pvtgNo,
        ];
        $activeCerts = array_filter($certificates);
        $certTypes = array_keys($certificates);

        $existing = DB::connection($this->conn)
            ->table('dbt_apy.member_other_ids')
            ->where('family_member_id', $hofMemberId)
            ->whereIn('id_type', $certTypes)
            ->where('is_deleted', 0)
            ->get(['id', 'id_type', 'id_no', 'lgd_district_code']);

        $idsToDelete = [];
        $rowsToInsert = [];
        $matchedTypes = [];

        foreach ($existing as $record) {
            $type = $record->id_type;
            $newIdNo = $activeCerts[$type] ?? null;

            if (!$newIdNo) {
                $idsToDelete[] = $record->id;
            } else {
                if (
                    (string)$record->id_no !== (string)$newIdNo ||
                    (int)$record->lgd_district_code !== (int)$lgdDistrictCode ||
                    in_array($type, $matchedTypes)
                ) {
                    $idsToDelete[] = $record->id;
                } else {
                    $matchedTypes[] = $type;
                }
            }
        }

        foreach ($activeCerts as $type => $newIdNo) {
            if (!in_array($type, $matchedTypes)) {
                $rowsToInsert[] = [
                    'family_member_id' => $hofMemberId,
                    'id_type' => $type,
                    'id_no' => $newIdNo,
                    'lgd_district_code' => $lgdDistrictCode,
                    'is_deleted' => 0,
                    'created_by' => $userId,
                    'ip_address' => $ip,
                ];
            }
        }

        // single update query
        if (!empty($idsToDelete)) {
            DB::connection($this->conn)
                ->table('dbt_apy.member_other_ids')
                ->whereIn('id', $idsToDelete)
                ->update([
                    'is_deleted' => 1,
                    'deleted_at' => $now,
                    // 'updated_by' => $userId,
                    'deleted_by' => $userId,
                ]);
        }

        // single bulk insert query
        if (!empty($rowsToInsert)) {
            DB::connection($this->conn)
                ->table('dbt_apy.member_other_ids')
                ->insert($rowsToInsert);
        }
    }

    public function getSecureDocumentUrl($documentId)
    {
        if (isset($this->pendingDocuments[$documentId])) {
            $file = $this->pendingDocuments[$documentId];
            $base64 = base64_encode(file_get_contents($file->getRealPath()));
            $contentType = $file->getMimeType();

            return [
                'success' => true,
                'data' => "data:{$contentType};base64,{$base64}",
                'type' => $contentType,
            ];
        }
        $actualDocId = $this->uploadedDocuments[$documentId] ?? $documentId;
        if ($actualDocId === 'pending' || $actualDocId === true) {
            return ['success' => false, 'message' => 'Document is not yet uploaded to server.'];
        }
        $documentService = app(DocumentService::class);
        $response = $documentService->downloadDocument($actualDocId);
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
        return ['success' => false, 'message' => 'Failed to retrieve document.'];
    }

    public function resolveDocTypeIdFromKey($docKey)
    {
        $parts = explode('_', $docKey);
        $docTypeId = (int) $parts[0];

        return $docTypeId;
    }
    public function render()
    {
        return view('livewire.annapurna-yojana-form');
    }
}

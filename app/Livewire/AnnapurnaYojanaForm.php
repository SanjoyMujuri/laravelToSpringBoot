<?php

namespace App\Livewire;

use App\Facades\ZoneDB;
use App\Helpers\AadhaarHelper;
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

            // HOF Bank & EPIC details
            'hof_bank_name' => '',
            'hof_acc_no' => '',
            'hof_ifsc' => '',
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
            'hof_kcc_cards' => [
                ['type' => '', 'id_no' => '', 'date' => '', 'issuing_authority' => ''],
            ],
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

        if ($field === 'hof_ifsc') {
            $ifsc = strtoupper(trim($value));
            if (strlen($ifsc) === 11) {
                $path = public_path('js/bank-ifsc-master.json');
                if (file_exists($path)) {
                    $json = file_get_contents($path);
                    $banks = json_decode($json, true);
                    if (is_array($banks)) {
                        foreach ($banks as $bank) {
                            if (strtoupper($bank['ifsc'] ?? '') === $ifsc) {
                                $this->formData['hof_bank_name'] = $bank['bankName'] ?? '';
                                $this->isDirty = true;
                                break;
                            }
                        }
                    }
                }
            }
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
        } elseif (str_starts_with($field, 'hof_kcc_cards.')) {
            $parts = explode('.', $field);
            if (count($parts) === 3 && $parts[2] === 'type') {
                $cIndex = (int) $parts[1];
                if (empty($value) || $value === 'None') {
                    $this->formData['hof_kcc_cards'][$cIndex]['id_no'] = '';
                    $this->formData['hof_kcc_cards'][$cIndex]['date'] = '';
                    $this->formData['hof_kcc_cards'][$cIndex]['issuing_authority'] = '';
                }
            }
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

        if (count($parts) === 4 && $parts[1] === 'kcc_cards' && $parts[3] === 'type') {
            $index = (int) $parts[0];
            $cIndex = (int) $parts[2];
            if ((empty($value) || $value === 'None') && isset($this->members[$index]['kcc_cards'][$cIndex])) {
                $this->members[$index]['kcc_cards'][$cIndex]['id_no'] = '';
                $this->members[$index]['kcc_cards'][$cIndex]['date'] = '';
                $this->members[$index]['kcc_cards'][$cIndex]['issuing_authority'] = '';
            }
        }

        if (count($parts) === 2) {
            $index = (int) $parts[0];
            $subField = $parts[1];

            if (isset($this->members[$index])) {
                if ($subField === 'ifsc') {
                    $ifsc = strtoupper(trim($value));
                    if (strlen($ifsc) === 11) {
                        $path = public_path('js/bank-ifsc-master.json');
                        if (file_exists($path)) {
                            $json = file_get_contents($path);
                            $banks = json_decode($json, true);
                            if (is_array($banks)) {
                                foreach ($banks as $bank) {
                                    if (strtoupper($bank['ifsc'] ?? '') === $ifsc) {
                                        $this->members[$index]['bank_name'] = $bank['bankName'] ?? '';
                                        break;
                                    }
                                }
                            }
                        }
                    }
                } elseif ($subField === 'has_digital_ration_card' && $value === 'No') {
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
            'bank_name' => '',
            'acc_no' => '',
            'ifsc' => '',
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
            'kcc_cards' => [
                ['type' => '', 'id_no' => '', 'date' => '', 'issuing_authority' => ''],
            ],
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
                    $newDocs["{$baseId}_member_".($mIdx - 1).$suffix] = $val;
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

    public function addHofKccCard()
    {
        $this->formData['hof_kcc_cards'][] = [
            'type' => '',
            'id_no' => '',
            'date' => '',
            'issuing_authority' => '',
        ];
        $this->isDirty = true;
    }

    public function removeHofKccCard($index)
    {
        if (count($this->formData['hof_kcc_cards']) > 1) {
            unset($this->formData['hof_kcc_cards'][$index]);
            $this->formData['hof_kcc_cards'] = array_values($this->formData['hof_kcc_cards']);

            $prefix = '114_hof_kcc_';
            $newDocs = [];
            foreach ($this->uploadedDocuments as $key => $val) {
                if (str_starts_with($key, $prefix)) {
                    $kIndex = (int) substr($key, strlen($prefix));
                    if ($kIndex === $index) {
                        continue;
                    } elseif ($kIndex > $index) {
                        $newDocs[$prefix.($kIndex - 1)] = $val;
                    } else {
                        $newDocs[$key] = $val;
                    }
                } else {
                    $newDocs[$key] = $val;
                }
            }
            $this->uploadedDocuments = $newDocs;
            session(['annapurna_uploaded_documents' => $this->uploadedDocuments]);
        } else {
            $this->formData['hof_kcc_cards'] = [
                ['type' => '', 'id_no' => '', 'date' => '', 'issuing_authority' => ''],
            ];
            unset($this->uploadedDocuments['114_hof_kcc_0']);
            session(['annapurna_uploaded_documents' => $this->uploadedDocuments]);
        }
        $this->isDirty = true;
    }

    public function addMemberKccCard($mIndex)
    {
        if (isset($this->members[$mIndex])) {
            $this->members[$mIndex]['kcc_cards'][] = [
                'type' => '',
                'id_no' => '',
                'date' => '',
                'issuing_authority' => '',
            ];
            $this->isDirty = true;
        }
    }

    public function removeMemberKccCard($mIndex, $cIndex)
    {
        if (isset($this->members[$mIndex])) {
            if (count($this->members[$mIndex]['kcc_cards']) > 1) {
                unset($this->members[$mIndex]['kcc_cards'][$cIndex]);
                $this->members[$mIndex]['kcc_cards'] = array_values($this->members[$mIndex]['kcc_cards']);

                $prefix = "114_member_{$mIndex}_kcc_";
                $newDocs = [];
                foreach ($this->uploadedDocuments as $key => $val) {
                    if (str_starts_with($key, $prefix)) {
                        $kIndex = (int) substr($key, strlen($prefix));
                        if ($kIndex === $cIndex) {
                            continue;
                        } elseif ($kIndex > $cIndex) {
                            $newDocs[$prefix.($kIndex - 1)] = $val;
                        } else {
                            $newDocs[$key] = $val;
                        }
                    } else {
                        $newDocs[$key] = $val;
                    }
                }
                $this->uploadedDocuments = $newDocs;
                session(['annapurna_uploaded_documents' => $this->uploadedDocuments]);
            } else {
                $this->members[$mIndex]['kcc_cards'] = [
                    ['type' => '', 'id_no' => '', 'date' => '', 'issuing_authority' => ''],
                ];
                unset($this->uploadedDocuments["114_member_{$mIndex}_kcc_0"]);
                session(['annapurna_uploaded_documents' => $this->uploadedDocuments]);
            }
            $this->isDirty = true;
        }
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
                // if (! isset($this->formData['total_annual_income']) || ! is_numeric($this->formData['total_annual_income'])) {
                //     return false;
                // }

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
        $cardType = '';
        if (is_string($docTypeId) && strpos($docTypeId, '_') !== false) {
            $parts = explode('_', $docTypeId);
            $baseDocId = (int) $parts[0];
            if ($baseDocId === 114 && strpos($docTypeId, '_kcc_') !== false) {
                $cardIndex = (int) end($parts);
                if (strpos($docTypeId, '_member_') !== false) {
                    $mIndex = (int) $parts[2];
                    $cardType = $this->members[$mIndex]['kcc_cards'][$cardIndex]['type'] ?? '';
                } else {
                    $cardType = $this->formData['hof_kcc_cards'][$cardIndex]['type'] ?? '';
                }
            }
        }

        $jsonPath = public_path('js/document-master.json');
        $validations = [];
        if (file_exists($jsonPath)) {
            $jsonContent = file_get_contents($jsonPath);
            $docsArray = json_decode($jsonContent, true) ?: [];
            foreach ($docsArray as $doc) {
                if (isset($doc['doc_type_id'])) {
                    $validations[$doc['doc_type_id']] = $doc;
                    if (! empty($cardType) && isset($doc['doc_name']) && strcasecmp($doc['doc_name'], $cardType) === 0) {
                        return $doc;
                    }
                }
            }
        }

        if (is_string($docTypeId) && strpos($docTypeId, '_kcc_') !== false) {
            return [
                'doc_name' => 'Card',
                'maxSize' => 200,
                'minSize' => 50,
                'extensions' => 'jpg,jpeg,png,pdf',
                'displayExtensions' => 'JPG, PNG, PDF, JPEG',
                'button_text' => 'Upload Certificate / সংশাপত্র আপলোড করুন',
            ];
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

        $this->currentDocMinSize = ($docRules['minSize'] ?? 50).' KB';
        $this->currentDocMaxSize = $docRules['maxSize'].' KB';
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
            'singleDocument' => 'required|file|min:'.($docRules['minSize'] ?? 50).'|max:'.$docRules['maxSize'].'|mimes:'.$docRules['extensions'],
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
                $memberIdMap['member_'.$index] = $member['id'];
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

                $targetMemberId = $hofMemberId; // Default
                if (count($parts) >= 3 && $parts[1] === 'member') {
                    $mIndex = 'member_'.$parts[2];
                    if (isset($memberIdMap[$mIndex])) {
                        $targetMemberId = $memberIdMap[$mIndex];
                    }
                } elseif (count($parts) >= 2 && $parts[1] === 'hof') {
                    $targetMemberId = $hofMemberId;
                }

                // Update database specifically for this doc type and member
                if ($targetMemberId) {
                    DB::connection($this->conn)->table('dbt_apy.family_member_documents')
                        ->where('family_member_id', $targetMemberId)
                        ->where('lgd_district_code', $lgdDistrictCode)
                        ->where('doc_type_id', (int) $docTypeId)
                        ->update(['is_deleted' => 1, 'updated_by' => Auth::id()]);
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

            $targetMemberId = $hofMemberId; // Default

            // Check if key contains 'member_X' or 'hof'
            if (count($parts) >= 3 && $parts[1] === 'member') {
                $mIndex = 'member_'.$parts[2];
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

            foreach ($docsToInsert as $doc) {
                // 1. Get the current active document for this member and doc_type
                $activeDoc = DB::connection($this->conn)->table('dbt_apy.family_member_documents')
                    ->where('family_member_id', $doc['family_member_id'])
                    ->where('lgd_district_code', $doc['lgd_district_code'])
                    ->where('doc_type_id', $doc['doc_type_id'])
                    ->where('is_deleted', 0)
                    ->orderBy('id', 'desc')
                    ->first();

                // 2. If the active document is exactly this one, we don't need to insert a new row
                if ($activeDoc && $activeDoc->response_id === $doc['response_id']) {
                    // Just update the updated_at timestamp to reflect the save
                    DB::connection($this->conn)->table('dbt_apy.family_member_documents')
                        ->where('id', $activeDoc->id)
                        ->where('lgd_district_code', $lgdDistrictCode)
                        ->update(['updated_at' => $now, 'updated_by' => Auth::id()]);
                } else {
                    // 3. Mark ALL previous documents of this type as deleted
                    DB::connection($this->conn)->table('dbt_apy.family_member_documents')
                        ->where('family_member_id', $doc['family_member_id'])
                        ->where('doc_type_id', $doc['doc_type_id'])
                        ->where('lgd_district_code', $doc['lgd_district_code'])
                        ->update(['is_deleted' => 1, 'updated_by' => Auth::id()]);

                    // 4. Insert the new document as a completely new row
                    DB::connection($this->conn)->table('dbt_apy.family_member_documents')
                        ->insert([
                            'family_member_id' => $doc['family_member_id'],
                            'lgd_district_code' => $doc['lgd_district_code'],
                            'doc_type_id' => $doc['doc_type_id'],
                            'response_id' => $doc['response_id'],
                            'is_deleted' => 0,
                            'created_at' => $now,
                            'updated_at' => $now,
                            'created_by' => Auth::id(),
                            'updated_by' => Auth::id(),
                        ]);
                }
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
    protected function getValidationRules(?string $section = null): array
    {
        $rules = [];
        $jsonRules = $this->getValidationRulesFromJson();

        $epicRegex = ! empty($jsonRules['epic']['regex'])
            ? 'regex:/'.$jsonRules['epic']['regex'].'/'
            : 'regex:@^([A-Z]{3}[0-9]{7}|[A-Z0-9/]{8,25})$@';

        $panRegex = ! empty($jsonRules['pan']['regex'])
            ? 'regex:/'.$jsonRules['pan']['regex'].'/'
            : 'regex:/^[A-Z]{5}[0-9]{4}[A-Z]$/';

        if ($section !== null) {
            // Section-specific validation (for validateSection)
            if ($section === 'family_identity') {
                if ($this->activeMemberIndex === 0) {
                    $rules['formData.hof_name'] = [
                        'required',
                        'string',
                        'min:2',
                        'max:100',
                        'regex:/^[A-Za-z\s.\-]+$/',
                        // function ($attribute, $value, $fail) {
                        //     if (! $this->checkAadhaarNameMatch($value, $this->formData['hof_aadhaar'] ?? '')) {
                        //         $fail('HOF name must match the name associated with this Aadhaar in the system.');
                        //     }
                        // },
                    ];
                    $rules['formData.hof_dob'] = [
                        'required',
                        'date',
                        'before_or_equal:today',
                        function ($attribute, $value, $fail) {
                            if ($this->getAgeFromDob($value) < 18) {
                                $fail('Head of Family must be at least 18 years old.');
                            }
                        },
                    ];
                    $rules['formData.hof_gender'] = 'required|in:M,F,Others';
                    $rules['formData.hof_physical_disability'] = 'required|in:Yes,No';
                    // if (($this->formData['hof_physical_disability'] ?? '') === 'Yes') {
                    //     $rules['formData.hof_physical_disability_percentage'] = 'nullable|numeric|min:1|max:100';
                    // }

                    if ($this->isHofFemale25to60()) {
                        $rules['formData.hof_applying_for_ay'] = 'required|in:Yes,No';
                    }
                    $rules['formData.contact_no'] = ['required', 'regex:/^[6-9]\d{9}$/'];
                    // $rules['formData.hof_ration_card_id'] = [
                    //     'nullable',
                    //     'regex:/^\d{8,10}$/',
                    //     function ($attribute, $value, $fail) {
                    //         if (! empty($value)) {
                    //             if ($this->checkRationCardLocalCount($value) > 1) {
                    //                 $fail('Duplicate Ration Card number detected within this family.');
                    //             }
                    //             // if (! $this->checkRationCardHouseholdIdUniqueGlobally($value)) {
                    //             //     $fail('This Ration Card Household ID is already registered in another family.');
                    //             // }
                    //         }
                    //     },
                    // ];

                    $rules['formData.religion'] = 'required|in:Buddhism,Christianity,Hinduism,Islam,Jainism,Sikhism,Zoroastrianism,Others';

                    // Category check with document dependency validation
                    $category = $this->formData['category'] ?? '';
                    $rules['formData.category'] = [
                        'required',
                        'in:UR,UR-EWS,SC,ST,OBC,PVTG',
                        function ($attribute, $value, $fail) {
                            /* Commented out document checks
                            if (in_array($category, ['SC', 'ST', 'OBC'])) {
                                if (empty($this->uploadedDocuments['106_hof'])) {
                                    $fail('Caste Certificate document upload is required for SC/ST/OBC category.');
                                }
                            } elseif ($category === 'UR-EWS') {
                                if (empty($this->uploadedDocuments['106_hof'])) {
                                    $fail('EWS Certificate document upload is required for UR-EWS category.');
                                }
                            } elseif ($category === 'PVTG') {
                                if (empty($this->uploadedDocuments['114_hof'])) {
                                    $fail('PVTG Declaration document upload is required for PVTG category.');
                                }
                            }
                            */
                        },
                    ];

                    $rules['formData.district_id'] = 'required';
                    $rules['formData.rural_urban'] = 'required';
                    $rules['formData.blockurban'] = 'required';
                    $rules['formData.gpward'] = 'required';
                    $rules['formData.village_town'] = [
                        'required',
                        'string',
                        'max:200',
                        function ($attribute, $value, $fail) {
                            $address = trim((($this->formData['house_no'] ?? '') ? $this->formData['house_no'].', ' : '').($this->formData['village_town'] ?? '').', P.O. '.($this->formData['post_office'] ?? '').', P.S. '.($this->formData['police_station'] ?? '').', PIN '.($this->formData['pincode'] ?? ''));
                            if (strlen($address) > 300) {
                                $fail('The total address length must not exceed 300 characters.');
                            }
                        },
                    ];
                    $rules['formData.police_station'] = 'required|string|max:200';
                    $rules['formData.post_office'] = 'required|string|max:200';
                    $rules['formData.pincode'] = 'required|digits:6';

                    $rules['formData.hof_aadhaar'] = [
                        'required',
                        'regex:/^[1-9]\d{11}$/', // no leading zero
                        function ($attribute, $value, $fail) {
                            if (! $this->validateVerhoeff($value)) {
                                $fail('The HOF Aadhaar number is invalid (checksum validation failed).');
                            }
                            if ($this->checkAadhaarLocalCount($value) > 1) {
                                $fail('Duplicate Aadhaar number detected within this family.');
                            }
                            if (! $this->checkAadhaarUniqueGlobally($value)) {
                                $fail($this->aadhaarDuplicateMessage ?: 'This Aadhaar number is already registered in the system.');
                            }
                        },
                    ];

                    // $rules['formData.hof_bank_name'] = ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9\s.\-]+$/'];
                    // $rules['formData.hof_acc_no'] = [
                    //     'required',
                    //     'digits_between:9,18',
                    //     function ($attribute, $value, $fail) {
                    //         if ($this->checkBankAccLocalCount($value) > 1) {
                    //             $fail('Duplicate Bank Account number detected within this family.');
                    //         }
                    //         if (! $this->checkBankAccUniqueGlobally($value)) {
                    //             $fail('This Bank Account number is already registered in the system.');
                    //         }
                    //     },
                    // ];
                    // $rules['formData.hof_ifsc'] = ['required', 'size:11', 'regex:/^[A-Z]{4}0[A-Z0-9]{6}$/'];

                    $isHof18Plus = $this->getAgeFromDob($this->formData['hof_dob'] ?? '') >= 18;
                    $isHofEpicMandatory = $this->getAgeFromDob($this->formData['hof_dob'] ?? '') >= 18;
                    if ($isHofEpicMandatory || ! empty($this->formData['hof_epic_no'])) {
                        $rules['formData.hof_epic_no'] = ['required', $epicRegex];
                        $rules['formData.hof_assembly_constituency'] = 'required';
                        $rules['formData.hof_part_no'] = 'required|regex:/^\d+$/|max:10';
                    } else {
                        $rules['formData.hof_epic_no'] = ['nullable', $epicRegex];
                    }

                    if (in_array($category, ['SC', 'ST', 'OBC'])) {
                        $rules['formData.caste_certificate_no'] = 'nullable|string|max:100'; // Made optional as requested
                    } elseif ($category == 'UR-EWS') {
                        $rules['formData.ews_certificate_no'] = 'nullable|string|max:100'; // Made optional as requested
                    } elseif ($category == 'PVTG') {
                        $rules['formData.pvtg_certificate_no'] = 'nullable|string|max:100'; // Made optional as requested
                    }

                    // HOF Document Upload Checks
                    if (empty($this->uploadedDocuments['1050_hof'])) {
                        $rules['uploadedDocuments.1050_hof'] = 'required';
                    }
                    // if ((($this->formData['hof_applying_for_ay'] ?? '') === 'Yes') && empty($this->uploadedDocuments['104_hof'])) {
                    //     $rules['uploadedDocuments.104_hof'] = 'required';
                    // }
                    if (! empty($this->formData['hof_epic_no']) && empty($this->uploadedDocuments['102_hof'])) {
                        $rules['uploadedDocuments.102_hof'] = 'required';
                    }
                    if (($this->formData['hof_physical_disability'] ?? '') === 'Yes' && empty($this->uploadedDocuments['123_hof'])) {
                        $rules['uploadedDocuments.123_hof'] = 'required';
                    }
                } else {
                    $index = $this->activeMemberIndex - 1;
                    $member = $this->members[$index] ?? [];
                    $rules["members.{$index}.member_type"] = 'required|in:adult,child';
                    $rules["members.{$index}.name"] = [
                        'required',
                        'string',
                        'min:2',
                        'max:100',
                        'regex:/^[A-Za-z\s.\-]+$/',
                        // function ($attribute, $value, $fail) use ($member) {
                        //     if (! $this->checkAadhaarNameMatch($value, $member['aadhaar'] ?? '')) {
                        //         $fail('Member name must match the name associated with this Aadhaar in the system.');
                        //     }
                        // },
                    ];

                    $rules["members.{$index}.physical_disability"] = 'required|in:Yes,No';
                    if (($member['physical_disability'] ?? '') === 'Yes') {
                        // $rules["members.{$index}.physical_disability_percentage"] = 'nullable|numeric|min:1|max:100';
                        if (empty($this->uploadedDocuments["123_member_{$index}"])) {
                            $rules["uploadedDocuments.123_member_{$index}"] = 'required';
                        }
                    }

                    $rules["members.{$index}.dob"] = [
                        'required',
                        'date',
                        'before_or_equal:today',
                        function ($attribute, $value, $fail) use ($member) {
                            $memberAge = $this->getAgeFromDob($value);
                            $memberType = $member['member_type'] ?? 'adult';
                            $eighteenYearsAgo = date('Y-m-d', strtotime('-18 years'));
                            if ($memberType === 'adult' && $value > $eighteenYearsAgo) {
                                $fail('An adult member must be at least 18 years old.');
                            } elseif ($memberType === 'child' && $value < $eighteenYearsAgo) {
                                $fail('A child member must be 18 years or younger.');
                            }

                            $hofDob = $this->formData['hof_dob'] ?? '';
                            if ($hofDob) {
                                $relation = $member['relation'] ?? '';
                                $hofAge = $this->getAgeFromDob($hofDob);
                                if (in_array($relation, ['Mother', 'Father', 'Father-in-law', 'Mother-in-law'])) {
                                    if ($memberAge <= $hofAge) {
                                        $fail("The member's age as '{$relation}' must be greater than the Head of Family's age.");
                                    }
                                } elseif (in_array($relation, ['Son', 'Daughter', 'Son-in-law', 'Daughter-in-law'])) {
                                    if ($memberAge >= $hofAge) {
                                        $fail("The member's age as '{$relation}' must be less than the Head of Family's age.");
                                    }
                                } elseif (in_array($relation, ['Grandson', 'Granddaughter'])) {
                                    if ($memberAge >= $hofAge - 15) {
                                        $fail("The member's age as '{$relation}' must be logically younger than the Head of Family.");
                                    }
                                } elseif (in_array($relation, ['Grandmother', 'Grandfather'])) {
                                    if ($memberAge <= $hofAge + 15) {
                                        $fail("The member's age as '{$relation}' must be logically older than the Head of Family.");
                                    }
                                }
                            }
                        },
                    ];
                    $rules["members.{$index}.gender"] = 'required';
                    $rules["members.{$index}.religion"] = 'required|in:Buddhism,Christianity,Hinduism,Islam,Jainism,Sikhism,Zoroastrianism,Others';
                    $rules["members.{$index}.relation"] = [
                        'required',
                        'string',
                        function ($attribute, $value, $fail) {
                            $allowed = ['Spouse', 'Son', 'Daughter', 'Father', 'Mother', 'Brother', 'Sister', 'Father-in-law', 'Mother-in-law', 'Son-in-law', 'Daughter-in-law', 'Grandson', 'Granddaughter', 'Grandfather', 'Grandmother', 'Uncle', 'Aunt', 'Nephew', 'Niece', 'Others'];
                            if (! str_starts_with($value, 'Others') && ! in_array($value, $allowed)) {
                                $fail('The selected relation with HOF is invalid.');
                            }
                        },
                    ];

                    // $rules["members.{$index}.physical_disability"] = 'required|in:Yes,No';
                    // if (($member['physical_disability'] ?? '') === 'Yes') {
                    //     $rules["members.{$index}.physical_disability_percentage"] = 'required|numeric|min:1|max:100';
                    // }

                    if (($member['member_type'] ?? 'adult') === 'adult') {
                        $rules["members.{$index}.aadhaar"] = [
                            'required',
                            'regex:/^[1-9]\d{11}$/', // no leading zero
                            function ($attribute, $value, $fail) {
                                if (! $this->validateVerhoeff($value)) {
                                    $fail('The Member Aadhaar number is invalid (checksum failed).');
                                }
                                if ($this->checkAadhaarLocalCount($value) > 1) {
                                    $fail('Duplicate Aadhaar number detected within this family.');
                                }
                                if (! $this->checkAadhaarUniqueGlobally($value)) {
                                    $fail($this->aadhaarDuplicateMessage ?: 'This Aadhaar number is already registered in the system.');
                                }
                            },
                        ];

                        $isMember18Plus = $this->getAgeFromDob($member['dob'] ?? '') >= 18;
                        $isMemberEpicMandatory = $this->getAgeFromDob($member['dob'] ?? '') >= 20;
                        if ($isMemberEpicMandatory || ! empty($member['epic_no'])) {
                            $rules["members.{$index}.epic_no"] = ['required', $epicRegex];
                            $rules["members.{$index}.assembly_constituency"] = 'required';
                            $rules["members.{$index}.part_no"] = 'required|regex:/^\d+$/|max:10';
                        } else {
                            $rules["members.{$index}.epic_no"] = ['nullable', $epicRegex];
                        }

                        if ($this->isMemberFemale25to60($index)) {
                            $rules["members.{$index}.applying_for_ay"] = 'required|in:Yes,No';
                        }

                        $rules["members.{$index}.contact_no"] = ['required', 'regex:/^[6-9]\d{9}$/'];

                        // Bank details required for ALL adult members (18+)
                        if ($isMember18Plus) {
                            /* $rules["members.{$index}.bank_name"] = ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9\s.\-]+$/'];
                            $rules["members.{$index}.acc_no"] = [
                                'required',
                                'digits_between:9,18',
                                function ($attribute, $value, $fail) {
                                    if ($this->checkBankAccLocalCount($value) > 1) {
                                        $fail('Duplicate Bank Account number detected within this family.');
                                    }
                                    if (! $this->checkBankAccUniqueGlobally($value)) {
                                        $fail('This Bank Account number is already registered in the system.');
                                    }
                                },
                            ];
                            $rules["members.{$index}.ifsc"] = ['required', 'size:11', 'regex:/^[A-Z]{4}0[A-Z0-9]{6}$/']; */
                        }

                        // Member Document Upload Checks
                        if (! empty($member['aadhaar']) && empty($this->uploadedDocuments["1050_member_{$index}"])) {
                            $rules["uploadedDocuments.1050_member_{$index}"] = 'required';
                        }
                        // if ($isMember18Plus && empty($this->uploadedDocuments["104_member_{$index}"])) {
                        //     $rules["uploadedDocuments.104_member_{$index}"] = 'required';
                        // }
                        if (($isMemberEpicMandatory || ! empty($member['epic_no'])) && empty($this->uploadedDocuments["102_member_{$index}"])) {
                            $rules["uploadedDocuments.102_member_{$index}"] = 'required';
                        }
                    } else {
                        // Child under 5: Aadhaar optional, otherwise required
                        $rules["members.{$index}.aadhaar"] = [
                            function ($attribute, $value, $fail) use ($member) {
                                $age = $this->getAgeFromDob($member['dob'] ?? '');
                                if ($age >= 5 && empty($value)) {
                                    $fail('Aadhaar number is required for family members aged 5 years or above.');

                                    return;
                                }
                                if (! empty($value)) {
                                    if (! preg_match('/^[1-9]\d{11}$/', $value)) {
                                        $fail('Aadhaar must be exactly 12 digits and cannot start with zero.');

                                        return;
                                    }
                                    if (! $this->validateVerhoeff($value)) {
                                        $fail('The Member Aadhaar number is invalid (checksum validation failed).');
                                    }
                                    if ($this->checkAadhaarLocalCount($value) > 1) {
                                        $fail('Duplicate Aadhaar number detected within this family.');
                                    }
                                    if (! $this->checkAadhaarUniqueGlobally($value)) {
                                        $fail($this->aadhaarDuplicateMessage ?: 'This Aadhaar number is already registered in the system.');
                                    }
                                }
                            },
                        ];
                    }
                }
            } elseif ($section === 'ration_subsidy') {
                if ($this->activeMemberIndex === 0) {
                    $rules['formData.has_digital_ration_card'] = 'required|in:Yes,No';
                    // $rules['formData.is_lifting_ration'] = 'required|in:Yes,No';
                    if (($this->formData['has_digital_ration_card'] ?? '') === 'Yes') {
                        $rules['formData.ration_card_type'] = 'required';
                        // $rules['formData.hof_ration_card_id'] = [
                        //     'required',
                        //     'regex:/^\d{8,10}$/',
                        //     function ($attribute, $value, $fail) {
                        //         if ($this->checkRationCardLocalCount($value) > 1) {
                        //             $fail('Duplicate Ration Card number detected within this family.');
                        //         }
                        //         // if (! $this->checkRationCardHouseholdIdUniqueGlobally($value)) {
                        //         //     $fail('This Ration Card Household ID is already registered in another family.');
                        //         // }
                        //     },
                        // ];
                        // if (empty($this->uploadedDocuments['105_hof'])) {
                        //     $rules['uploadedDocuments.105_hof'] = 'required';
                        // }
                    }
                } else {
                    $index = $this->activeMemberIndex - 1;
                    $member = $this->members[$index] ?? [];
                    if (($member['member_type'] ?? 'adult') === 'adult') {
                        $rules["members.{$index}.has_digital_ration_card"] = 'required|in:Yes,No';
                        if (($member['has_digital_ration_card'] ?? '') === 'Yes') {
                            $rules["members.{$index}.ration_card_no"] = [
                                'nullable',
                                'string',
                                'max:100',
                                function ($attribute, $value, $fail) {
                                    if ($this->checkRationCardLocalCount($value) > 1) {
                                        $fail('Duplicate Ration Card number detected within this family.');
                                    }
                                    // if (! $this->checkRationCardNoUniqueGlobally($value)) {
                                    //     $fail('This Ration Card number is already registered in the system.');
                                    // }
                                },
                            ];
                            $rules["members.{$index}.ration_card_type"] = 'required';
                            // if (empty($this->uploadedDocuments["105_member_{$index}"])) {
                            //     $rules["uploadedDocuments.105_member_{$index}"] = 'required';
                            // }
                        }
                    }
                }
            } elseif ($section === 'assets') {
                if ($this->activeMemberIndex === 0) {
                    $rules['formData.has_pucca_rooms'] = 'required|in:Yes,No';
                    $rules['formData.owns_land'] = 'required|in:Yes,No';
                    $rules['formData.owns_4_wheeler'] = 'required|in:Yes,No';
                    $rules['formData.has_health_insurance'] = 'required|in:Yes,No';
                    // $rules['formData.total_annual_income'] = 'required|numeric|min:0|max:100000000';

                    if (($this->formData['owns_land'] ?? '') === 'Yes') {
                        $rules['formData.land_size_decimals'] = ['required', 'numeric', 'min:0.01', 'regex:/^\d+(\.\d{1,5})?$/'];
                        // if (empty($this->uploadedDocuments['108_hof'])) {
                        //     $rules['uploadedDocuments.108_hof'] = 'required';
                        // }
                    }

                    if (($this->formData['owns_4_wheeler'] ?? '') === 'Yes') {
                        $rules['formData.num_vehicles'] = 'required|integer|min:1|max:10';
                        foreach ($this->formData['vehicles'] ?? [] as $vi => $vehicle) {
                            // $rules["formData.vehicles.{$vi}.reg_no"] = ['required', 'string', 'regex:/^[A-Z]{2}[ -]?[0-9]{2}[ -]?[A-Z]{1,3}[ -]?[0-9]{4}$/i'];
                            $rules["formData.vehicles.{$vi}.reg_no"] = ['required', 'string', 'alpha_num', 'min:6', 'max:11'];
                            // $rules["formData.vehicles.{$vi}.model"] = 'required|string|max:50';
                        }
                    }

                    if (($this->formData['has_health_insurance'] ?? '') === 'Yes') {
                        $rules['formData.health_insurance_type'] = 'required|in:Government,Private';
                        // if (($this->formData['health_insurance_type'] ?? '') === 'Government') {
                        //     $rules['formData.swasthya_sathi_urn'] = 'required|string|max:17';
                        // }
                        // $rules['formData.health_insurance_premium'] = ['required', 'numeric', 'min:0', 'regex:/^\d+(\.\d{1,2})?$/'];
                        // $rules['formData.health_insurance_sum_assured'] = [
                        //     'required',
                        //     'numeric',
                        //     'gt:formData.health_insurance_premium',
                        //     'regex:/^\d+(\.\d{1,2})?$/',
                        // ];
                        // if (empty($this->uploadedDocuments['107_hof'])) {
                        //     $rules['uploadedDocuments.107_hof'] = 'required';
                        // }
                    }
                } else {
                    $index = $this->activeMemberIndex - 1;
                    $member = $this->members[$index] ?? [];
                    if (($member['member_type'] ?? 'adult') === 'adult') {
                        $rules["members.{$index}.has_health_insurance"] = 'required|in:Yes,No';
                        if (($member['has_health_insurance'] ?? '') === 'Yes') {
                            $rules["members.{$index}.health_insurance_type"] = 'required|in:Government,Private';
                            // if (($member['health_insurance_type'] ?? '') === 'Government') {
                            //     $rules["members.{$index}.swasthya_sathi_urn"] = 'required|string|max:17';
                            // }
                            // $rules["members.{$index}.health_insurance_premium"] = ['required', 'numeric', 'min:0', 'regex:/^\d+(\.\d{1,2})?$/'];
                            // $rules["members.{$index}.health_insurance_sum_assured"] = [
                            //     'required',
                            //     'numeric',
                            //     'gt:members.'.$index.'.health_insurance_premium',
                            //     'regex:/^\d+(\.\d{1,2})?$/',
                            // ];
                            // if (empty($this->uploadedDocuments["107_member_{$index}"])) {
                            //     $rules["uploadedDocuments.107_member_{$index}"] = 'required';
                            // }
                        }
                    }
                }
            } elseif ($section === 'income_profession') {
                if ($this->activeMemberIndex === 0) {
                    $rules['formData.pays_tax'] = 'required|in:Yes,No';
                    $rules['formData.has_pan_card'] = 'required|in:Yes,No';
                    if (($this->formData['has_pan_card'] ?? '') === 'Yes') {
                        // $rules['formData.hof_pan_name'] = ['required', 'string', 'max:255', 'regex:/^[A-Za-z\s.\-]+$/'];
                        $rules['formData.hof_pan_no'] = [
                            'required',
                            'regex:/^[A-Z]{5}[0-9]{4}[A-Z]$/',
                            function ($attribute, $value, $fail) {
                                if ($this->checkPanLocalCount($value) > 1) {
                                    $fail('Duplicate PAN number detected within this family.');
                                }
                                // if (! $this->checkPanUniqueGlobally($value)) {
                                //     $fail('This PAN number is already registered in the system.');
                                // }
                            },
                        ];
                        // if (empty($this->uploadedDocuments['103_hof'])) {
                        //     $rules['uploadedDocuments.103_hof'] = 'required';
                        // }
                    }
                    $rules['formData.has_constitutional_post'] = 'required|in:Yes,No';
                    // if (($this->formData['has_constitutional_post'] ?? '') === 'Yes') {
                    //     $rules['formData.constitutional_post_details'] = 'nullable|regex:/^[0-9]+$/|max:255';
                    // }
                    $rules['formData.has_gst_reg'] = 'required|in:Yes,No';
                    if (($this->formData['has_gst_reg'] ?? '') === 'Yes') {
                        $rules['formData.gstin'] = ['required', 'regex:/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$/'];
                    }
                    $rules['formData.has_pensioner'] = 'required|in:Yes,No';
                    // if (($this->formData['has_pensioner'] ?? '') === 'Yes') {
                    //     $rules['formData.pensioner_details'] = 'required|string|max:255';
                    //     if (empty($this->uploadedDocuments['113_hof'])) {
                    //         $rules['uploadedDocuments.113_hof'] = 'required';
                    //     }
                    // }
                    $rules['formData.hof_literate_status'] = 'required|in:Illiterate,'.implode(',', array_keys($this->qualifications));
                    // $rules['formData.hof_highest_qualification'] = 'required|string|max:255';

                    $rules['formData.hof_employment_nature'] = [
                        'nullable',
                        'array',
                        function ($attribute, $value, $fail) {
                            $allowed = $this->getAllowedEmploymentNatures();
                            foreach ($value as $val) {
                                if (! in_array($val, $allowed)) {
                                    $fail('The selected employment nature is invalid.');
                                }
                            }
                        },
                    ];

                    // $rules['formData.num_literate_adults'] = [
                    //     'required',
                    //     'integer',
                    //     'min:0',
                    //     function ($attribute, $value, $fail) {
                    //         // Count adults who have already set their literacy status
                    //         // (newly-added members with empty status are excluded from the sum check
                    //         // — they will be validated when the user fills in their own section)
                    //         $adultsWithStatus = 0;
                    //         // HOF always counts (status set on this very form)
                    //         if (! empty($this->formData['hof_literate_status'])) {
                    //             $adultsWithStatus++;
                    //         }
                    //         foreach ($this->members as $m) {
                    //             if (($m['member_type'] ?? 'adult') === 'adult' && ! empty($m['literate_status'])) {
                    //                 $adultsWithStatus++;
                    //             }
                    //         }
                    //         $lit = (int) ($this->formData['num_literate_adults'] ?? 0);
                    //         $illit = (int) ($this->formData['num_illiterate_adults'] ?? 0);
                    //         if ($adultsWithStatus > 0 && $lit + $illit !== $adultsWithStatus) {
                    //             $fail("The sum of literate adults ({$lit}) and illiterate adults ({$illit}) must equal the number of adults who have provided their literacy status ({$adultsWithStatus}).");
                    //         }
                    //     },
                    // ];
                    // $rules['formData.num_illiterate_adults'] = 'required|integer|min:0';
                } else {
                    $index = $this->activeMemberIndex - 1;
                    $member = $this->members[$index] ?? [];
                    if (($member['member_type'] ?? 'adult') === 'adult') {
                        $rules["members.{$index}.has_pan_card"] = 'required|in:Yes,No';
                        if (($member['has_pan_card'] ?? '') === 'Yes') {
                            // $rules["members.{$index}.pan_name"] = ['required', 'string', 'max:255', 'regex:/^[A-Za-z\s.\-]+$/'];
                            $rules["members.{$index}.pan_no"] = [
                                'required',
                                'regex:/^[A-Z]{5}[0-9]{4}[A-Z]$/',
                                function ($attribute, $value, $fail) {
                                    if ($this->checkPanLocalCount($value) > 1) {
                                        $fail('Duplicate PAN number detected within this family.');
                                    }
                                    // if (! $this->checkPanUniqueGlobally($value)) {
                                    //     $fail('This PAN number is already registered in the system.');
                                    // }
                                },
                            ];
                            // if (empty($this->uploadedDocuments["103_member_{$index}"])) {
                            //     $rules["uploadedDocuments.103_member_{$index}"] = 'required';
                            // }
                        }
                        $rules["members.{$index}.literate_status"] = 'required|in:Illiterate,'.implode(',', array_keys($this->qualifications));
                        // if (($member['literate_status'] ?? '') === 'Literate') {
                        //     $rules["members.{$index}.highest_qualification"] = 'required|string|max:255';
                        // }
                        $rules["members.{$index}.employment_nature"] = [
                            'nullable',
                            'array',
                            function ($attribute, $value, $fail) {
                                $allowed = $this->getAllowedEmploymentNatures();
                                foreach ($value as $val) {
                                    if (! in_array($val, $allowed)) {
                                        $fail('The selected employment nature is invalid.');
                                    }
                                }
                            },
                        ];
                    }
                }
            } elseif ($section === 'other_docs') {
                if ($this->activeMemberIndex === 0) {
                    $rules['formData.hof_caa_applied'] = 'required|in:Yes,No';
                    $rules['formData.hof_sir_tribunal_pending'] = 'required|in:Yes,No,Not Applicable';
                } else {
                    $index = $this->activeMemberIndex - 1;
                    $member = $this->members[$index] ?? [];
                    if (($member['member_type'] ?? 'adult') === 'adult') {
                        $rules["members.{$index}.caa_applied"] = 'required|in:Yes,No';
                        $rules["members.{$index}.sir_tribunal_pending"] = 'required|in:Yes,No,Not Applicable';
                    }
                }
            } elseif ($section === 'social_dependents') {
                if ($this->activeMemberIndex > 0) {
                    $index = $this->activeMemberIndex - 1;
                    $member = $this->members[$index] ?? [];
                    if (($member['member_type'] ?? 'adult') === 'child') {
                        $isSchoolRequired = false;
                        if (! empty($member['dob'])) {
                            try {
                                if (Carbon::parse($member['dob'])->age > 6) {
                                    $isSchoolRequired = true;
                                }
                            } catch (\Exception $e) {
                            }
                        }
                        $schoolReqRule = $isSchoolRequired ? 'required' : 'nullable';

                        $rules["members.{$index}.school_grade"] = [$schoolReqRule, 'in:'.implode(',', array_keys($this->schoolGrades))];
                        $rules["members.{$index}.school_name"] = $schoolReqRule.'|string|max:255';
                        $rules["members.{$index}.school_type"] = $schoolReqRule.'|string|max:100';
                        if (($member['school_type'] ?? '') === 'Others') {
                            $rules["members.{$index}.school_type_other"] = 'required|string|max:255';
                        }
                        $rules["members.{$index}.vaccination_status"] = 'required|in:Yes,No';
                        // if (in_array(($member['vaccination_status'] ?? ''), ['Yes', 'Partial'])) {
                        //     $rules["members.{$index}.vaccination_card_id"] = 'required|string|max:100';
                        //     if (empty($this->uploadedDocuments["109_member_{$index}"])) {
                        //         $rules["uploadedDocuments.109_member_{$index}"] = 'required';
                        //     }
                        // }
                        // if (in_array(($member['vaccination_status'] ?? ''), ['No', 'Partial'])) {
                        //     $rules["members.{$index}.vaccination_skip_reason_or_date"] = 'required|string|max:255';
                        // }
                    }
                }
            } elseif ($section === 'gov_benefits') {
                if ($this->activeMemberIndex === 0) {
                    $rules['formData.hof_has_dbt_benefits'] = 'required|in:Yes,No';
                    if (($this->formData['hof_has_dbt_benefits'] ?? 'No') === 'Yes') {
                        foreach ($this->formData['hof_dbt_benefits'] ?? [] as $i => $benefit) {
                            $rules["formData.hof_dbt_benefits.{$i}.scheme_name"] = 'required|string|max:100';
                        }
                    }
                } else {
                    $index = $this->activeMemberIndex - 1;
                    $member = $this->members[$index] ?? [];
                    if (($member['member_type'] ?? 'adult') === 'adult') {
                        $rules["members.{$index}.has_dbt_benefits"] = 'required|in:Yes,No';
                        if (($member['has_dbt_benefits'] ?? 'No') === 'Yes') {
                            foreach ($member['dbt_benefits'] ?? [] as $i => $benefit) {
                                $rules["members.{$index}.dbt_benefits.{$i}.scheme_name"] = 'required|string|max:100';
                            }
                        }
                    }
                }
            }
        } else {
            // Full Form validation on Submit (showConfirmation)
            // Validate all sections for HOF (index 0)
            $rules = [
                'formData.hof_name' => [
                    'required',
                    'string',
                    'min:2',
                    'max:100',
                    'regex:/^[A-Za-z\s.\-]+$/',
                    // function ($attribute, $value, $fail) {
                    //     if (! $this->checkAadhaarNameMatch($value, $this->formData['hof_aadhaar'] ?? '')) {
                    //         $fail('HOF name must match the name associated with this Aadhaar in the system.');
                    //     }
                    // },
                ],
                'formData.hof_dob' => [
                    'required',
                    'date',
                    'before_or_equal:today',
                    function ($attribute, $value, $fail) {
                        if ($this->getAgeFromDob($value) < 18) {
                            $fail('Head of Family must be at least 18 years old.');
                        }
                    },
                ],
                'formData.hof_gender' => 'required|in:M,F,Others',
                'formData.contact_no' => ['required', 'regex:/^[6-9]\d{9}$/'],
                'formData.district_id' => 'required',
                'formData.rural_urban' => 'required',
                'formData.blockurban' => 'required',
                'formData.gpward' => 'required',
                'formData.village_town' => [
                    'required',
                    'string',
                    'max:200',
                    function ($attribute, $value, $fail) {
                        $address = trim((($this->formData['house_no'] ?? '') ? $this->formData['house_no'].', ' : '').($this->formData['village_town'] ?? '').', P.O. '.($this->formData['post_office'] ?? '').', P.S. '.($this->formData['police_station'] ?? '').', PIN '.($this->formData['pincode'] ?? ''));
                        if (strlen($address) > 300) {
                            $fail('The total address length must not exceed 300 characters.');
                        }
                    },
                ],
                'formData.police_station' => 'required|string|max:200',
                'formData.post_office' => 'required|string|max:200',
                'formData.pincode' => 'required|digits:6',
                'formData.hof_aadhaar' => [
                    'required',
                    'regex:/^[1-9]\d{11}$/', // no leading zero
                    function ($attribute, $value, $fail) {
                        if (! $this->validateVerhoeff($value)) {
                            $fail('The HOF Aadhaar number is invalid (checksum validation failed).');
                        }
                        if ($this->checkAadhaarLocalCount($value) > 1) {
                            $fail('Duplicate Aadhaar number detected within this family.');
                        }
                        if (! $this->checkAadhaarUniqueGlobally($value)) {
                            $fail($this->aadhaarDuplicateMessage ?: 'This Aadhaar number is already registered in the system.');
                        }
                    },
                ],
                'formData.has_digital_ration_card' => 'required|in:Yes,No',
                // 'formData.is_lifting_ration' => 'required|in:Yes,No',
                // 'formData.hof_bank_name' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9\s.\-]+$/'],
                // 'formData.hof_acc_no' => [
                //     'required',
                //     'digits_between:9,18',
                //     function ($attribute, $value, $fail) {
                //         if ($this->checkBankAccLocalCount($value) > 1) {
                //             $fail('Duplicate Bank Account number detected within this family.');
                //         }
                //         if (! $this->checkBankAccUniqueGlobally($value)) {
                //             $fail('This Bank Account number is already registered in the system.');
                //         }
                //     },
                // ],
                // 'formData.hof_ifsc' => ['required', 'size:11', 'regex:/^[A-Z]{4}0[A-Z0-9]{6}$/'],
                'formData.has_pan_card' => 'required|in:Yes,No',
                'formData.has_pucca_rooms' => 'required|in:Yes,No',
                'formData.owns_land' => 'required|in:Yes,No',
                'formData.owns_4_wheeler' => 'required|in:Yes,No',
                'formData.has_health_insurance' => 'required|in:Yes,No',
                'formData.pays_tax' => 'required|in:Yes,No',
                // 'formData.total_annual_income' => 'required|numeric|min:0|max:100000000',
                'formData.has_constitutional_post' => 'required|in:Yes,No',
                'formData.has_gst_reg' => 'required|in:Yes,No',
                'formData.has_pensioner' => 'required|in:Yes,No',
                'formData.hof_caa_applied' => 'required|in:Yes,No',
                'formData.hof_sir_tribunal_pending' => 'required|in:Yes,No,Not Applicable',
                'formData.hof_literate_status' => 'required|in:Illiterate,'.implode(',', array_keys($this->qualifications)),
                'formData.hof_has_dbt_benefits' => 'required|in:Yes,No',
            ];

            $isHof18Plus = $this->getAgeFromDob($this->formData['hof_dob'] ?? '') >= 18;
            if ($isHof18Plus) {
                // $rules['formData.hof_bank_name'] = ['required', 'string', 'min:2', 'max:100', 'regex:/^[\p{L}\s.\-]+$/u'];
                // $rules['formData.hof_acc_no'] = 'required|digits_between:9,18';
                // $rules['formData.hof_ifsc'] = ['required', 'size:11', 'regex:/^[A-Z]{4}0[A-Z0-9]{6}$/'];
            } else {
                // $rules['formData.hof_bank_name'] = ['nullable', 'string', 'min:2', 'max:100', 'regex:/^[\p{L}\s.\-]+$/u'];
                // $rules['formData.hof_acc_no'] = 'nullable|digits_between:9,18';
                // $rules['formData.hof_ifsc'] = ['nullable', 'size:11', 'regex:/^[A-Z]{4}0[A-Z0-9]{6}$/'];
            }

            if ($this->isHofFemale25to60()) {
                $rules['formData.hof_applying_for_ay'] = 'required|in:Yes,No';
            }

            // HOF EPIC Check
            $isHof18Plus = $this->getAgeFromDob($this->formData['hof_dob'] ?? '') >= 18;
            if ($isHof18Plus || ! empty($this->formData['hof_epic_no'])) {
                $rules['formData.hof_epic_no'] = ['required', $epicRegex];
                $rules['formData.hof_assembly_constituency'] = 'required';
                $rules['formData.hof_part_no'] = 'required|regex:/^\d+$/|max:10';
            } else {
                $rules['formData.hof_epic_no'] = ['nullable', $epicRegex];
            }

            $rules['formData.religion'] = 'required|in:Buddhism,Christianity,Hinduism,Islam,Jainism,Sikhism,Zoroastrianism,Others';

            // HOF Category and Documents dependency
            $category = $this->formData['category'] ?? '';
            $rules['formData.category'] = [
                'required',
                'in:UR,UR-EWS,SC,ST,OBC,PVTG',
                function ($attribute, $value, $fail) {
                    /* Commented out document checks
                    if (in_array($category, ['SC', 'ST', 'OBC'])) {
                        if (empty($this->uploadedDocuments['106_hof'])) {
                            $fail('Caste Certificate document upload is required for SC/ST/OBC category.');
                        }
                    } elseif ($category === 'UR-EWS') {
                        if (empty($this->uploadedDocuments['106_hof'])) {
                            $fail('EWS Certificate document upload is required for UR-EWS category.');
                        }
                    } elseif ($category === 'PVTG') {
                        if (empty($this->uploadedDocuments['114_hof'])) {
                            $fail('PVTG Declaration document upload is required for PVTG category.');
                        }
                    }
                    */
                },
            ];

            if (in_array($category, ['SC', 'ST', 'OBC'])) {
                $rules['formData.caste_certificate_no'] = 'nullable|string|max:100'; // Made optional as requested
            } elseif ($category == 'UR-EWS') {
                $rules['formData.ews_certificate_no'] = 'nullable|string|max:100'; // Made optional as requested
            } elseif ($category == 'PVTG') {
                $rules['formData.pvtg_certificate_no'] = 'nullable|string|max:100'; // Made optional as requested
            }

            // HOF Ration Card Check
            if (($this->formData['has_digital_ration_card'] ?? '') === 'Yes') {
                $rules['formData.ration_card_type'] = 'required';
                // $rules['formData.hof_ration_card_id'] = [
                //     'required',
                //     'regex:/^\d{8,10}$/',
                //     function ($attribute, $value, $fail) {
                //         if ($this->checkRationCardLocalCount($value) > 1) {
                //             $fail('Duplicate Ration Card number detected within this family.');
                //         }
                //         // if (! $this->checkRationCardHouseholdIdUniqueGlobally($value)) {
                //         //     $fail('This Ration Card Household ID is already registered in another family.');
                //         // }
                //     },
                // ];
                // if (empty($this->uploadedDocuments['105_hof'])) {
                //     $rules['uploadedDocuments.105_hof'] = 'required';
                // }
            }

            // HOF Landholding Check
            if (($this->formData['owns_land'] ?? '') === 'Yes') {
                $rules['formData.land_size_decimals'] = ['required', 'numeric', 'min:0.01', 'regex:/^\d+(\.\d{1,5})?$/'];
                // if (empty($this->uploadedDocuments['108_hof'])) {
                //     $rules['uploadedDocuments.108_hof'] = 'required';
                // }
            }

            // HOF Vehicles Check
            if (($this->formData['owns_4_wheeler'] ?? '') === 'Yes') {
                $rules['formData.num_vehicles'] = 'required|integer|min:1|max:10';
                foreach ($this->formData['vehicles'] ?? [] as $vi => $vehicle) {
                    $rules["formData.vehicles.{$vi}.reg_no"] = ['required', 'string', 'alpha_num', 'min:6', 'max:11'];
                    // $rules["formData.vehicles.{$vi}.model"] = 'required|string|max:50';
                }
            }

            // HOF Health Insurance Check
            // if (($this->formData['has_health_insurance'] ?? '') === 'Yes') {
            //     $rules['formData.health_insurance_type'] = 'required|in:Government,Private';
            //     $rules['formData.health_insurance_premium'] = ['required', 'numeric', 'min:0', 'regex:/^\d+(\.\d{1,2})?$/'];
            //     $rules['formData.health_insurance_sum_assured'] = [
            //         'required',
            //         'numeric',
            //         'gt:formData.health_insurance_premium',
            //         'regex:/^\d+(\.\d{1,2})?$/',
            //     ];
            //     if (empty($this->uploadedDocuments['107_hof'])) {
            //         $rules['uploadedDocuments.107_hof'] = 'required';
            //     }
            // }

            // if (($this->formData['health_insurance_type'] ?? '') === 'Government') {
            //     $rules['formData.swasthya_sathi_urn'] = 'required|string|max:17';
            // }

            // HOF PAN Check
            if (($this->formData['has_pan_card'] ?? '') === 'Yes') {
                // $rules['formData.hof_pan_name'] = ['required', 'string', 'max:255', 'regex:/^[A-Za-z\s.\-]+$/'];
                $rules['formData.hof_pan_no'] = [
                    'required',
                    'regex:/^[A-Z]{5}[0-9]{4}[A-Z]$/',
                    function ($attribute, $value, $fail) {
                        if ($this->checkPanLocalCount($value) > 1) {
                            $fail('Duplicate PAN number detected within this family.');
                        }
                        // if (! $this->checkPanUniqueGlobally($value)) {
                        //     $fail('This PAN number is already registered in the system.');
                        // }
                    },
                ];
                // if (empty($this->uploadedDocuments['103_hof'])) {
                //     $rules['uploadedDocuments.103_hof'] = 'required';
                // }
            }

            // if (($this->formData['has_constitutional_post'] ?? '') === 'Yes') {
            //     $rules['formData.constitutional_post_details'] = 'nullable|regex:/^[0-9]+$/|max:255';
            // }
            if (($this->formData['has_gst_reg'] ?? '') === 'Yes') {
                $rules['formData.gstin'] = ['required', 'regex:/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$/'];
            }
            // if (($this->formData['has_pensioner'] ?? '') === 'Yes') {
            //     $rules['formData.pensioner_details'] = 'required|string|max:255';
            //     if (empty($this->uploadedDocuments['113_hof'])) {
            //         $rules['uploadedDocuments.113_hof'] = 'required';
            //     }
            // }
            // if (($this->formData['hof_literate_status'] ?? '') === 'Literate') {
            //     $rules['formData.hof_highest_qualification'] = 'required|string|max:255';
            // }

            $rules['formData.hof_employment_nature'] = [
                'nullable',
                'array',
                function ($attribute, $value, $fail) {
                    $allowed = $this->getAllowedEmploymentNatures();
                    foreach ($value as $val) {
                        if (! in_array($val, $allowed)) {
                            $fail('The selected employment nature is invalid.');
                        }
                    }
                },
            ];

            // HOF CAA Check
            // if (($this->formData['hof_caa_status'] ?? '') === 'Applied') {
            //     $rules['formData.hof_caa_app_no'] = 'required|string|max:100';
            // } elseif (($this->formData['hof_caa_status'] ?? '') === 'Issued') {
            //     $rules['formData.hof_caa_cert_no'] = 'required|string|max:100';
            //     if (empty($this->uploadedDocuments['1150_hof'])) {
            //         $rules['uploadedDocuments.1150_hof'] = 'required';
            //     }
            // }

            // HOF SIR Check
            // if (($this->formData['hof_sir_status'] ?? '') === 'Yes') {
            //     $rules['formData.hof_sir_case_details'] = 'required|string|max:255';
            //     if (empty($this->uploadedDocuments['110_hof'])) {
            //         $rules['uploadedDocuments.110_hof'] = 'required';
            //     }
            // }

            // HOF KCC Cards Checks
            // foreach ($this->formData['hof_kcc_cards'] ?? [] as $ki => $card) {
            //     // $rules["formData.hof_kcc_cards.{$ki}.type"] = 'required';
            //     if (! empty($card['type']) && $card['type'] !== 'None') {
            //         $rules["formData.hof_kcc_cards.{$ki}.id_no"] = 'required|string|max:100';
            //         $rules["formData.hof_kcc_cards.{$ki}.date"] = 'nullable|date|before:today';
            //         $rules["formData.hof_kcc_cards.{$ki}.issuing_authority"] = 'nullable|string|max:255';
            //         if (empty($this->uploadedDocuments["114_hof_kcc_{$ki}"])) {
            //             $rules["uploadedDocuments.114_hof_kcc_{$ki}"] = 'required';
            //         }
            //     }
            // }

            // HOF DBT Benefits Checks
            if (($this->formData['hof_has_dbt_benefits'] ?? 'No') === 'Yes') {
                foreach ($this->formData['hof_dbt_benefits'] ?? [] as $i => $benefit) {
                    $rules["formData.hof_dbt_benefits.{$i}.scheme_name"] = 'required|string|max:100';
                }
            }

            // Family Member Count Check
            $rules['formData.num_family_members'] = [
                'required',
                'integer',
                'min:1',
                'max:10',
                function ($attribute, $value, $fail) {
                    $actualCount = count($this->members) + 1;
                    if ((int) $value !== $actualCount) {
                        $fail("Family Member Count must match the actual number of members entered ({$actualCount}).");
                    }
                },
            ];

            // Literate/Illiterate Counts cross check
            $rules['formData.num_literate_adults'] = [
                'required',
                'integer',
                'min:0',
                // function ($attribute, $value, $fail) {
                //     // Only count adults who have already provided their literacy status
                //     $adultsWithStatus = 0;
                //     if (! empty($this->formData['hof_literate_status'])) {
                //         $adultsWithStatus++;
                //     }
                //     foreach ($this->members as $m) {
                //         if (($m['member_type'] ?? 'adult') === 'adult' && ! empty($m['literate_status'])) {
                //             $adultsWithStatus++;
                //         }
                //     }
                //     $lit = (int) ($this->formData['num_literate_adults'] ?? 0);
                //     $illit = (int) ($this->formData['num_illiterate_adults'] ?? 0);
                //     if ($adultsWithStatus > 0 && $lit + $illit !== $adultsWithStatus) {
                //         $fail("The sum of literate adults ({$lit}) and illiterate adults ({$illit}) must equal the number of adults who have provided their literacy status ({$adultsWithStatus}).");
                //     }
                // },
            ];
            $rules['formData.num_illiterate_adults'] = 'required|integer|min:0';

            // Check HOF Core Documents
            if (empty($this->uploadedDocuments['1050_hof'])) {
                $rules['uploadedDocuments.1050_hof'] = 'required';
            }
            // if ((($this->formData['hof_applying_for_ay'] ?? '') === 'Yes') && empty($this->uploadedDocuments['104_hof'])) {
            //     $rules['uploadedDocuments.104_hof'] = 'required';
            // }
            if (! empty($this->formData['hof_epic_no']) && empty($this->uploadedDocuments['102_hof'])) {
                $rules['uploadedDocuments.102_hof'] = 'required';
            }
            $rules['formData.hof_physical_disability'] = 'required|in:Yes,No';
            if (($this->formData['hof_physical_disability'] ?? '') === 'Yes') {
                // $rules['formData.hof_physical_disability_percentage'] = 'nullable|numeric|min:1|max:100';
                if (empty($this->uploadedDocuments['123_hof'])) {
                    $rules['uploadedDocuments.123_hof'] = 'required';
                }
            }

            // 2. Validate all members rules
            foreach ($this->members as $index => $member) {
                $rules["members.{$index}.member_type"] = 'required|in:adult,child';
                $rules["members.{$index}.name"] = [
                    'required',
                    'string',
                    'min:2',
                    'max:100',
                    'regex:/^[A-Za-z\s.\-]+$/',
                    // function ($attribute, $value, $fail) use ($member) {
                    //     if (! $this->checkAadhaarNameMatch($value, $member['aadhaar'] ?? '')) {
                    //         $fail('Member name must match the name associated with this Aadhaar in the system.');
                    //     }
                    // },
                ];

                $rules["members.{$index}.physical_disability"] = 'required|in:Yes,No';
                if (($member['physical_disability'] ?? '') === 'Yes') {
                    // $rules["members.{$index}.physical_disability_percentage"] = 'nullable|numeric|min:1|max:100';
                    if (empty($this->uploadedDocuments["123_member_{$index}"])) {
                        $rules["uploadedDocuments.123_member_{$index}"] = 'required';
                    }
                }
                $rules["members.{$index}.dob"] = [
                    'required',
                    'date',
                    'before_or_equal:today',
                    function ($attribute, $value, $fail) use ($member) {
                        $memberAge = $this->getAgeFromDob($value);
                        $memberType = $member['member_type'] ?? 'adult';
                        $eighteenYearsAgo = date('Y-m-d', strtotime('-18 years'));
                        if ($memberType === 'adult' && $value > $eighteenYearsAgo) {
                            $fail('An adult member must be at least 18 years old.');
                        } elseif ($memberType === 'child' && $value < $eighteenYearsAgo) {
                            $fail('A child member must be 18 years or younger.');
                        }

                        $hofDob = $this->formData['hof_dob'] ?? '';
                        if ($hofDob) {
                            $relation = $member['relation'] ?? '';
                            $hofAge = $this->getAgeFromDob($hofDob);
                            if (in_array($relation, ['Mother', 'Father', 'Father-in-law', 'Mother-in-law'])) {
                                if ($memberAge <= $hofAge) {
                                    $fail("The member's age as '{$relation}' must be greater than HOF's age.");
                                }
                            } elseif (in_array($relation, ['Son', 'Daughter', 'Son-in-law', 'Daughter-in-law'])) {
                                if ($memberAge >= $hofAge) {
                                    $fail("The member's age as '{$relation}' must be less than HOF's age.");
                                }
                            } elseif (in_array($relation, ['Grandson', 'Granddaughter'])) {
                                if ($memberAge >= $hofAge - 15) {
                                    $fail("The member's age as '{$relation}' must be logically younger than the Head of Family.");
                                }
                            } elseif (in_array($relation, ['Grandmother', 'Grandfather'])) {
                                if ($memberAge <= $hofAge + 15) {
                                    $fail("The member's age as '{$relation}' must be logically older than the Head of Family.");
                                }
                            }
                        }
                    },
                ];
                $rules["members.{$index}.gender"] = 'required';
                $rules["members.{$index}.religion"] = 'required|in:Buddhism,Christianity,Hinduism,Islam,Jainism,Sikhism,Zoroastrianism,Others';
                $rules["members.{$index}.relation"] = [
                    'required',
                    'string',
                    function ($attribute, $value, $fail) {
                        $allowed = ['Spouse', 'Son', 'Daughter', 'Father', 'Mother', 'Brother', 'Sister', 'Father-in-law', 'Mother-in-law', 'Son-in-law', 'Daughter-in-law', 'Grandson', 'Granddaughter', 'Grandfather', 'Grandmother', 'Uncle', 'Aunt', 'Nephew', 'Niece', 'Others'];
                        if (! str_starts_with($value, 'Others') && ! in_array($value, $allowed)) {
                            $fail('The selected relation with HOF is invalid.');
                        }
                    },
                ];

                if (($member['member_type'] ?? 'adult') === 'adult') {
                    $rules["members.{$index}.aadhaar"] = [
                        'required',
                        'regex:/^[1-9]\d{11}$/',
                        function ($attribute, $value, $fail) {
                            if (! $this->validateVerhoeff($value)) {
                                $fail('The Member Aadhaar number is invalid (checksum failed).');
                            }
                            if ($this->checkAadhaarLocalCount($value) > 1) {
                                $fail('Duplicate Aadhaar number detected within this family.');
                            }
                            if (! $this->checkAadhaarUniqueGlobally($value)) {
                                $fail($this->aadhaarDuplicateMessage ?: 'This Aadhaar number is already registered in the system.');
                            }
                        },
                    ];

                    $isMember18Plus = $this->getAgeFromDob($member['dob'] ?? '') >= 18;
                    $isMemberEpicMandatory = $this->getAgeFromDob($member['dob'] ?? '') >= 20;
                    if ($isMemberEpicMandatory || ! empty($member['epic_no'])) {
                        $rules["members.{$index}.epic_no"] = ['required', $epicRegex];
                        $rules["members.{$index}.assembly_constituency"] = 'required';
                        $rules["members.{$index}.part_no"] = 'required|regex:/^\d+$/|max:10';
                    } else {
                        $rules["members.{$index}.epic_no"] = ['nullable', $epicRegex];
                    }

                    $rules["members.{$index}.contact_no"] = ['required', 'regex:/^[6-9]\d{9}$/'];

                    $rules["members.{$index}.has_digital_ration_card"] = 'required|in:Yes,No';
                    if (($member['has_digital_ration_card'] ?? '') === 'Yes') {
                        $rules["members.{$index}.ration_card_no"] = [
                            'nullable',
                            'string',
                            'max:100',
                            function ($attribute, $value, $fail) {
                                if (! empty($value) && $this->checkRationCardLocalCount($value) > 1) {
                                    $fail('Duplicate Ration Card number detected within this family.');
                                }
                                // if (! $this->checkRationCardNoUniqueGlobally($value)) {
                                //     $fail('This Ration Card number is already registered in the system.');
                                // }
                            },
                        ];
                        $rules["members.{$index}.ration_card_type"] = 'required';
                        // if (empty($this->uploadedDocuments["105_member_{$index}"])) {
                        //     $rules["uploadedDocuments.105_member_{$index}"] = 'required';
                        // }
                    }

                    $rules["members.{$index}.has_pan_card"] = 'required|in:Yes,No';
                    if (($member['has_pan_card'] ?? '') === 'Yes') {
                        // $rules["members.{$index}.pan_name"] = ['required', 'string', 'max:255', 'regex:/^[A-Za-z\s.\-]+$/'];
                        $rules["members.{$index}.pan_no"] = [
                            'required',
                            'regex:/^[A-Z]{5}[0-9]{4}[A-Z]$/',
                            function ($attribute, $value, $fail) {
                                if ($this->checkPanLocalCount($value) > 1) {
                                    $fail('Duplicate PAN number detected within this family.');
                                }
                                // if (! $this->checkPanUniqueGlobally($value)) {
                                //     $fail('This PAN number is already registered in the system.');
                                // }
                            },
                        ];
                        // if (empty($this->uploadedDocuments["103_member_{$index}"])) {
                        //     $rules["uploadedDocuments.103_member_{$index}"] = 'required';
                        // }
                    }

                    // $rules["members.{$index}.has_health_insurance"] = 'required|in:Yes,No';
                    // if (($member['has_health_insurance'] ?? '') === 'Yes') {
                    //     $rules["members.{$index}.health_insurance_type"] = 'required|in:Government,Private';
                    //     $rules["members.{$index}.health_insurance_premium"] = ['required', 'numeric', 'min:0', 'regex:/^\d+(\.\d{1,2})?$/'];
                    //     $rules["members.{$index}.health_insurance_sum_assured"] = [
                    //         'required',
                    //         'numeric',
                    //         'gt:members.'.$index.'.health_insurance_premium',
                    //         'regex:/^\d+(\.\d{1,2})?$/',
                    //     ];
                    //     if (empty($this->uploadedDocuments["107_member_{$index}"])) {
                    //         $rules["uploadedDocuments.107_member_{$index}"] = 'required';
                    //     }
                    // }

                    // if (($member['health_insurance_type'] ?? '') === 'Government') {
                    //     $rules["members.{$index}.swasthya_sathi_urn"] = 'required|string|max:17';
                    // }

                    // $rules["members.{$index}.caa_status"] = 'required|in:Not Applicable,Applied,Issued';
                    // if (($member['caa_status'] ?? '') === 'Applied') {
                    //     $rules["members.{$index}.caa_app_no"] = 'required|string|max:100';
                    // } elseif (($member['caa_status'] ?? '') === 'Issued') {
                    //     $rules["members.{$index}.caa_cert_no"] = 'required|string|max:100';
                    //     if (empty($this->uploadedDocuments["1150_member_{$index}"])) {
                    //         $rules["uploadedDocuments.1150_member_{$index}"] = 'required';
                    //     }
                    // }

                    // $rules["members.{$index}.sir_status"] = 'required|in:Not Applicable,No,Yes';
                    // if (($member['sir_status'] ?? '') === 'Yes') {
                    //     $rules["members.{$index}.sir_case_details"] = 'required|string|max:255';
                    //     if (empty($this->uploadedDocuments["110_member_{$index}"])) {
                    //         $rules["uploadedDocuments.110_member_{$index}"] = 'required';
                    //     }
                    // }

                    $rules["members.{$index}.literate_status"] = 'required|in:Illiterate,'.implode(',', array_keys($this->qualifications));
                    // if (($member['literate_status'] ?? '') === 'Literate') {
                    //     $rules["members.{$index}.highest_qualification"] = 'required|string|max:255';
                    // }

                    $rules["members.{$index}.has_dbt_benefits"] = 'required|in:Yes,No';
                    if (($member['has_dbt_benefits'] ?? 'No') === 'Yes') {
                        foreach ($member['dbt_benefits'] ?? [] as $i => $benefit) {
                            $rules["members.{$index}.dbt_benefits.{$i}.scheme_name"] = 'required|string|max:100';
                        }
                    }

                    if ($this->isMemberFemale25to60($index)) {
                        $rules["members.{$index}.applying_for_ay"] = 'required|in:Yes,No';
                    }

                    // Bank details required for ALL adult members (18+)
                    if ($isMember18Plus) {
                        /* $rules["members.{$index}.bank_name"] = ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9\s.\-]+$/'];
                        $rules["members.{$index}.acc_no"] = [
                            'required',
                            'digits_between:9,18',
                            function ($attribute, $value, $fail) {
                                if ($this->checkBankAccLocalCount($value) > 1) {
                                    $fail('Duplicate Bank Account number detected within this family.');
                                }
                                if (! $this->checkBankAccUniqueGlobally($value)) {
                                    $fail('This Bank Account number is already registered in the system.');
                                }
                            },
                        ];
                        $rules["members.{$index}.ifsc"] = ['required', 'size:11', 'regex:/^[A-Z]{4}0[A-Z0-9]{6}$/']; */
                    } else {
                        /* $rules["members.{$index}.bank_name"] = ['nullable', 'string', 'min:2', 'max:100', 'regex:/^[\p{L}\s.\-]+$/u'];
                        $rules["members.{$index}.acc_no"] = 'nullable|digits_between:9,18';
                        $rules["members.{$index}.ifsc"] = ['nullable', 'size:11', 'regex:/^[A-Z]{4}0[A-Z0-9]{6}$/']; */
                    }

                    // foreach ($member['kcc_cards'] ?? [] as $ki => $card) {
                    //     // $rules["members.{$index}.kcc_cards.{$ki}.type"] = 'required';
                    //     if (! empty($card['type']) && $card['type'] !== 'None') {
                    //         $rules["members.{$index}.kcc_cards.{$ki}.id_no"] = 'required|string|max:100';
                    //         $rules["members.{$index}.kcc_cards.{$ki}.date"] = 'nullable|date|before:today';
                    //         $rules["members.{$index}.kcc_cards.{$ki}.issuing_authority"] = 'nullable|string|max:255';
                    //         if (empty($this->uploadedDocuments["114_member_{$index}_kcc_{$ki}"])) {
                    //             $rules["uploadedDocuments.114_member_{$index}_kcc_{$ki}"] = 'required';
                    //         }
                    //     }
                    // }

                    // Documents for adult members
                    if (! empty($member['aadhaar']) && empty($this->uploadedDocuments["1050_member_{$index}"])) {
                        $rules["uploadedDocuments.1050_member_{$index}"] = 'required';
                    }
                    // if ($isMember18Plus && empty($this->uploadedDocuments["104_member_{$index}"])) {
                    //     $rules["uploadedDocuments.104_member_{$index}"] = 'required';
                    // }
                    if (($isMemberEpicMandatory || ! empty($member['epic_no'])) && empty($this->uploadedDocuments["102_member_{$index}"])) {
                        $rules["uploadedDocuments.102_member_{$index}"] = 'required';
                    }
                } elseif (($member['member_type'] ?? 'adult') === 'child') {
                    $isSchoolRequired = false;
                    if (! empty($member['dob'])) {
                        try {
                            if (Carbon::parse($member['dob'])->age > 6) {
                                $isSchoolRequired = true;
                            }
                        } catch (\Exception $e) {
                        }
                    }
                    $schoolReqRule = $isSchoolRequired ? 'required' : 'nullable';

                    $rules["members.{$index}.school_grade"] = [$schoolReqRule, 'in:'.implode(',', array_keys($this->schoolGrades))];
                    $rules["members.{$index}.school_name"] = $schoolReqRule.'|string|max:255';
                    $rules["members.{$index}.school_type"] = $schoolReqRule.'|string|max:100';
                    if (($member['school_type'] ?? '') === 'Others') {
                        $rules["members.{$index}.school_type_other"] = 'required|string|max:255';
                    }
                    $rules["members.{$index}.vaccination_status"] = 'required|in:Yes,No';
                    // if (in_array(($member['vaccination_status'] ?? ''), ['Yes', 'Partial'])) {
                    //     $rules["members.{$index}.vaccination_card_id"] = 'required|string|max:100';
                    //     if (empty($this->uploadedDocuments["109_member_{$index}"])) {
                    //         $rules["uploadedDocuments.109_member_{$index}"] = 'required';
                    //     }
                    // }
                    // if (in_array(($member['vaccination_status'] ?? ''), ['No', 'Partial'])) {
                    //     $rules["members.{$index}.vaccination_skip_reason_or_date"] = 'required|string|max:255';
                    // }

                    // Child Aadhaar constraint (required if >= 5 years)
                    $rules["members.{$index}.aadhaar"] = [
                        function ($attribute, $value, $fail) use ($member) {
                            $age = $this->getAgeFromDob($member['dob'] ?? '');
                            if ($age >= 5 && empty($value)) {
                                $fail('Aadhaar number is required for family members aged 5 years or above.');

                                return;
                            }
                            if (! empty($value)) {
                                if (! preg_match('/^[1-9]\d{11}$/', $value)) {
                                    $fail('Aadhaar must be exactly 12 digits and cannot start with zero.');

                                    return;
                                }
                                if (! $this->validateVerhoeff($value)) {
                                    $fail('The Member Aadhaar number is invalid (checksum validation failed).');
                                }
                                if ($this->checkAadhaarLocalCount($value) > 1) {
                                    $fail('Duplicate Aadhaar number detected within this family.');
                                }
                                if (! $this->checkAadhaarUniqueGlobally($value)) {
                                    $fail($this->aadhaarDuplicateMessage ?: 'This Aadhaar number is already registered in the system.');
                                }
                            }
                        },
                    ];

                    if (! empty($member['aadhaar']) && empty($this->uploadedDocuments["1050_member_{$index}"])) {
                        $rules["uploadedDocuments.1050_member_{$index}"] = 'required';
                    }
                }
            }

            // Cross-field Annapurna eligibility checkbox check (at least one member applying for AY)
            $rules['formData.agree_consent'] = [
                'accepted',
                function ($attribute, $value, $fail) {
                    $hofApplying = ($this->isHofFemale25to60() || ($this->formData['hof_applying_for_ay'] ?? '') === 'Yes');
                    $memberApplying = false;
                    foreach ($this->members as $m) {
                        if (($m['member_type'] ?? '') === 'adult' && ($m['applying_for_ay'] ?? '') === 'Yes') {
                            $memberApplying = true;
                            break;
                        }
                    }
                    // if (! $hofApplying && ! $memberApplying) {
                    //     $fail('At least one family member must be selected for Annapurna Yojana.');
                    // }
                },
            ];
        }

        return $rules;
    }

    /**
     * Get validation messages for a section, or the full form if null.
     */
    protected function getValidationMessages(?string $section = null): array
    {
        $messages = [];

        if ($section !== null) {
            // Section-specific validation messages
            if ($section === 'family_identity') {
                if ($this->activeMemberIndex === 0) {
                    $messages['formData.hof_name.required'] = 'Head of Family name is required.';
                    $messages['formData.hof_name.min'] = 'HOF name must be at least 2 characters.';
                    $messages['formData.hof_name.max'] = 'HOF name must not exceed 100 characters.';
                    $messages['formData.hof_name.regex'] = 'Name should contain letters, spaces, dots, and hyphens only.';
                    $messages['formData.hof_dob.required'] = 'HOF Date of Birth is required.';
                    $messages['formData.hof_dob.before_or_equal'] = 'Date of Birth must be in the past or today.';
                    $messages['formData.hof_gender.required'] = 'HOF Gender is required.';
                    $messages['formData.hof_physical_disability.required'] = 'Please select whether the Head of Family has a physical disability. (অনুগ্রহ করে জানান পরিবার প্রধানের শারীরিক প্রতিবন্ধকতা আছে কি না)';
                    // $messages['formData.hof_physical_disability_percentage.required'] = 'Please enter the percentage of physical disability for the Head of Family. (অনুগ্রহ করে পরিবার প্রধানের শারীরিক প্রতিবন্ধকতার শতাংশ উল্লেখ করুন)';
                    if ($this->isHofFemale25to60()) {
                        $messages['formData.hof_applying_for_ay.required'] = 'Please select if HOF is applying for Annapurna Yojana.';
                    }
                    $messages['formData.hof_gender.in'] = 'HOF Gender must be Male, Female, or Other.';
                    $messages['formData.hof_physical_disability.required'] = 'HOF Physical Disability selection is required.';
                    $messages['formData.hof_physical_disability.in'] = 'HOF Physical Disability must be Yes or No.';
                    // $messages['formData.hof_physical_disability_percentage.required'] = 'HOF Physical Disability Percentage is required when Disability is Yes.';
                    // $messages['formData.hof_physical_disability_percentage.numeric'] = 'Percentage must be a number.';
                    $messages['formData.contact_no.required'] = 'Contact number is required.';
                    $messages['formData.contact_no.regex'] = 'Contact number must be exactly 10 digits and start with 6, 7, 8, or 9.';
                    // $messages['formData.hof_ration_card_id.regex'] = 'Ration card Household ID must be between 8 and 10 digits.';
                    $messages['formData.category.required'] = 'Category is required.';
                    $messages['formData.religion.required'] = 'Religion is required.';
                    $messages['formData.category.in'] = 'Category must be UR, UR-EWS, SC, ST, OBC, or PVTG.';
                    $messages['formData.caste_certificate_no.required'] = 'Caste Certificate number is required for SC/ST/OBC.';
                    $messages['formData.ews_certificate_no.required'] = 'EWS Certificate number is required for General (EWS).';
                    $messages['formData.pvtg_certificate_no.required'] = 'PVTG Certificate number is required for PVTG.';
                    $messages['formData.district_id.required'] = 'District is required.';
                    $messages['formData.rural_urban.required'] = 'Rural/Urban area selection is required.';
                    $messages['formData.blockurban.required'] = 'Block/Municipality is required.';
                    $messages['formData.gpward.required'] = 'GP/Ward is required.';
                    $messages['formData.village_town.required'] = 'Village/Town/City is required.';
                    $messages['formData.police_station.required'] = 'Police Station is required.';
                    $messages['formData.post_office.required'] = 'Post Office is required.';
                    $messages['formData.pincode.required'] = 'Pincode is required.';
                    $messages['formData.pincode.digits'] = 'Pincode must be exactly 6 digits.';
                    $messages['formData.hof_aadhaar.required'] = 'HOF Aadhaar number is required.';
                    $messages['formData.hof_aadhaar.regex'] = 'Aadhaar must be exactly 12 digits and cannot start with zero.';
                    $messages['formData.hof_bank_name.required'] = 'HOF Bank Name is required.';
                    $messages['formData.hof_bank_name.regex'] = 'Bank Name should contain alphanumeric characters only.';
                    $messages['formData.hof_acc_no.required'] = 'HOF Account Number is required.';
                    $messages['formData.hof_acc_no.digits_between'] = 'Account Number must be 9 to 18 digits.';
                    $messages['formData.hof_ifsc.required'] = 'HOF IFSC Code is required.';
                    $messages['formData.hof_ifsc.size'] = 'IFSC Code must be exactly 11 characters.';
                    $messages['formData.hof_ifsc.regex'] = 'IFSC format is invalid (e.g. SBIN0001234).';
                    $messages['formData.hof_epic_no.required'] = 'HOF Voter ID (EPIC) is required.';
                    $messages['formData.hof_epic_no.regex'] = 'Voter ID (EPIC) format is invalid (e.g. ABC1234567).';
                    $messages['formData.hof_assembly_constituency.required'] = 'HOF Assembly Constituency is required.';
                    $messages['formData.hof_part_no.required'] = 'HOF Part Number is required.';
                    $messages['formData.hof_part_no.regex'] = 'HOF Part Number must be numeric.';

                    $messages['uploadedDocuments.1050_hof.required'] = 'HOF Aadhaar card document upload is required.';
                    // $messages['uploadedDocuments.104_hof.required'] = 'HOF Bank passbook document upload is required since HOF is applying for AY.';
                    $messages['uploadedDocuments.102_hof.required'] = 'HOF Voter card (EPIC) document upload is required.';
                    $messages['uploadedDocuments.123_hof.required'] = 'HOF Disability Certificate document upload is required.';
                } else {
                    $index = $this->activeMemberIndex - 1;
                    $messages["members.{$index}.member_type.required"] = 'Member category (Adult/Child) is required.';
                    $messages["members.{$index}.name.required"] = 'Member name is required.';
                    $messages["members.{$index}.name.min"] = 'Member name must be at least 2 characters.';
                    $messages["members.{$index}.name.max"] = 'Member name must not exceed 100 characters.';
                    $messages["members.{$index}.name.regex"] = 'Member name should contain letters, spaces, dots, and hyphens only.';
                    $messages["members.{$index}.physical_disability.required"] = 'Member Physical Disability Yes/No is required.';
                    $messages["members.{$index}.physical_disability.in"] = 'Member Physical Disability must be Yes or No.';
                    // $messages["members.{$index}.physical_disability_percentage.required"] = 'Disability percentage is required when Yes is selected.';
                    // $messages["members.{$index}.physical_disability_percentage.numeric"] = 'Disability percentage must be a number.';
                    $messages["members.{$index}.dob.required"] = 'Member DOB is required.';
                    $messages["members.{$index}.dob.before_or_equal"] = 'Member Date of Birth must be in the past or today.';
                    $messages["members.{$index}.gender.required"] = 'Member Gender is required.';
                    $messages["members.{$index}.relation.required"] = 'Member Relation is required.';
                    $messages["members.{$index}.religion.required"] = 'Member Religion is required.';
                    $messages["members.{$index}.physical_disability.required"] = 'Please select whether the member has a physical disability. (অনুগ্রহ করে জানান সদস্যের শারীরিক প্রতিবন্ধকতা আছে কি না)';
                    // $messages["members.{$index}.physical_disability_percentage.required"] = 'Please enter the percentage of physical disability for the member. (অনুগ্রহ করে সদস্যের শারীরিক প্রতিবন্ধকতার শতাংশ উল্লেখ করুন)';
                    $messages["members.{$index}.aadhaar.required"] = 'Member Aadhaar number is required.';
                    $messages["members.{$index}.aadhaar.regex"] = 'Member Aadhaar must be exactly 12 digits and cannot start with zero.';
                    $messages["members.{$index}.epic_no.required"] = 'Member Voter ID (EPIC) is required.';
                    $messages["members.{$index}.epic_no.regex"] = 'Member Voter ID (EPIC) format is invalid (e.g. ABC1234567).';
                    $messages["members.{$index}.assembly_constituency.required"] = 'Member Assembly Constituency is required.';
                    $messages["members.{$index}.part_no.required"] = 'Member Part Number of Electoral Roll is required.';
                    $messages["members.{$index}.part_no.regex"] = 'Member Part Number must be numeric.';
                    $messages["members.{$index}.contact_no.required"] = 'Contact number is required for adult members.';
                    $messages["members.{$index}.contact_no.regex"] = 'Contact number must be exactly 10 digits and start with 6, 7, 8, or 9.';
                    if ($this->isMemberFemale25to60($index)) {
                        $messages["members.{$index}.applying_for_ay.required"] = 'Please select if member is applying for Annapurna Yojana.';
                    }
                    $messages["members.{$index}.bank_name.required"] = 'Bank Name is required for adult members (18+).';
                    $messages["members.{$index}.bank_name.regex"] = 'Bank Name should contain alphanumeric characters only.';
                    $messages["members.{$index}.acc_no.required"] = 'Account Number is required for adult members (18+).';
                    $messages["members.{$index}.acc_no.digits_between"] = 'Account Number must be 9 to 18 digits.';
                    $messages["members.{$index}.ifsc.required"] = 'IFSC Code is required for adult members (18+).';
                    $messages["members.{$index}.ifsc.size"] = 'IFSC Code must be exactly 11 characters.';
                    $messages["members.{$index}.ifsc.regex"] = 'IFSC Code format is invalid (e.g. SBIN0001234).';

                    $messages["uploadedDocuments.1050_member_{$index}.required"] = 'Member Aadhaar card document upload is required.';
                    $messages["uploadedDocuments.104_member_{$index}.required"] = 'Member Bank passbook document upload is required.';
                    $messages["uploadedDocuments.102_member_{$index}.required"] = 'Member Voter card (EPIC) document upload is required.';
                    $messages["uploadedDocuments.123_member_{$index}.required"] = 'Member Disability Certificate document upload is required.';
                }
            } elseif ($section === 'ration_subsidy') {
                if ($this->activeMemberIndex === 0) {
                    $messages['formData.has_digital_ration_card.required'] = 'Ration card selection is required.';
                    // $messages['formData.is_lifting_ration.required'] = 'Ration lifting status selection is required.';
                    $messages['formData.ration_card_type.required'] = 'Ration card type is required.';
                    // $messages['formData.hof_ration_card_id.required'] = 'Ration card Household ID is required In Previous Tab.';
                    // $messages['formData.hof_ration_card_id.regex'] = 'Ration card Household ID must be between 8 and 10 digits.';
                    // $messages['uploadedDocuments.105_hof.required'] = 'HOF Digital Ration Card document upload is required.';
                } else {
                    $index = $this->activeMemberIndex - 1;
                    $messages["members.{$index}.has_digital_ration_card.required"] = 'Ration card selection is required for member.';
                    $messages["members.{$index}.ration_card_no.required"] = 'Ration card number is required.';
                    $messages["members.{$index}.ration_card_type.required"] = 'Ration card type is required.';
                    // $messages["uploadedDocuments.105_member_{$index}.required"] = 'Member Digital Ration Card document upload is required.';
                }
            } elseif ($section === 'assets') {
                if ($this->activeMemberIndex === 0) {
                    $messages['formData.has_pucca_rooms.required'] = 'House size selection is required.';
                    $messages['formData.owns_land.required'] = 'Land ownership selection is required.';
                    $messages['formData.land_size_decimals.required'] = 'Please specify the size of land in decimals.';
                    $messages['formData.land_size_decimals.numeric'] = 'Land size must be a valid number.';
                    $messages['formData.land_size_decimals.min'] = 'Land size must be at least 0.01 decimals.';
                    $messages['formData.land_size_decimals.regex'] = 'Land size can have up to 5 decimal places.';
                    $messages['formData.owns_4_wheeler.required'] = '4-wheeler ownership selection is required.';
                    $messages['formData.has_health_insurance.required'] = 'Health insurance selection is required.';
                    $messages['formData.health_insurance_type.required'] = 'Health insurance type selection is required.';
                    $messages['formData.swasthya_sathi_urn.required'] = 'Swasthya Sathi URN is required when Government insurance is selected.';
                    $messages['formData.health_insurance_premium.required'] = 'Health insurance premium is required.';
                    $messages['formData.health_insurance_premium.regex'] = 'Health insurance premium must have at most 2 decimal places.';
                    $messages['formData.health_insurance_sum_assured.required'] = 'Health insurance sum assured is required.';
                    $messages['formData.health_insurance_sum_assured.gt'] = 'Sum assured must be greater than the annual premium.';
                    $messages['formData.health_insurance_sum_assured.regex'] = 'Sum assured must have at most 2 decimal places.';
                    $messages['formData.num_vehicles.required'] = 'Please enter number of vehicles.';
                    $messages['formData.num_vehicles.min'] = 'Number of vehicles must be at least 1.';
                    $messages['formData.num_vehicles.max'] = 'Number of vehicles cannot exceed 10.';
                    // $messages['uploadedDocuments.108_hof.required'] = 'HOF Land documents upload is required.';
                    // $messages['uploadedDocuments.107_hof.required'] = 'HOF Health insurance document upload is required.';

                    foreach ($this->formData['vehicles'] ?? [] as $vi => $vehicle) {
                        $messages["formData.vehicles.{$vi}.reg_no.required"] = 'Registration number for Vehicle '.($vi + 1).' is required.';
                        $messages["formData.vehicles.{$vi}.reg_no.alpha_num"] = 'Registration number for Vehicle '.($vi + 1).' must be alphanumeric.';
                        $messages["formData.vehicles.{$vi}.reg_no.min"] = 'Registration number for Vehicle '.($vi + 1).' must be at least 6 characters.';
                        $messages["formData.vehicles.{$vi}.reg_no.max"] = 'Registration number for Vehicle '.($vi + 1).' must not exceed 11 characters.';
                        $messages["formData.vehicles.{$vi}.model.required"] = 'Model name for Vehicle '.($vi + 1).' is required.';
                        $messages["formData.vehicles.{$vi}.model.max"] = 'Model name for Vehicle '.($vi + 1).' must not exceed 50 characters.';
                    }
                } else {
                    $index = $this->activeMemberIndex - 1;
                    $messages["members.{$index}.has_health_insurance.required"] = 'Health insurance selection is required.';
                    $messages["members.{$index}.health_insurance_type.required"] = 'Health insurance type selection is required.';
                    $messages["members.{$index}.swasthya_sathi_urn.required"] = 'Swasthya Sathi URN is required when Government insurance is selected.';
                    $messages["members.{$index}.health_insurance_premium.required"] = 'Health insurance premium is required.';
                    $messages["members.{$index}.health_insurance_premium.regex"] = 'Premium must have at most 2 decimal places.';
                    $messages["members.{$index}.health_insurance_sum_assured.required"] = 'Sum assured is required.';
                    $messages["members.{$index}.health_insurance_sum_assured.gt"] = 'Sum assured must be greater than the premium.';
                    $messages["members.{$index}.health_insurance_sum_assured.regex"] = 'Sum assured must have at most 2 decimal places.';
                    // $messages["uploadedDocuments.107_member_{$index}.required"] = 'Member Health insurance document upload is required.';
                }
            } elseif ($section === 'income_profession') {
                if ($this->activeMemberIndex === 0) {
                    $messages['formData.pays_tax.required'] = 'Income Tax payment selection is required.';
                    $messages['formData.total_annual_income.required'] = 'Annual Income is required.';
                    $messages['formData.total_annual_income.numeric'] = 'Annual Income must be a number.';
                    $messages['formData.total_annual_income.min'] = 'Annual Income must be positive.';
                    $messages['formData.total_annual_income.max'] = 'Annual Income must not exceed 100,000,000.';
                    $messages['formData.has_pan_card.required'] = 'Please select if HOF has a PAN Card.';
                    $messages['formData.hof_pan_name.required'] = 'Name on PAN Card is required.';
                    $messages['formData.hof_pan_name.regex'] = 'Name on PAN Card should contain letters, spaces, dots, and hyphens only.';
                    $messages['formData.hof_pan_no.required'] = 'PAN Card Number is required.';
                    $messages['formData.hof_pan_no.regex'] = 'HOF PAN format is invalid (e.g. ABCDE1234F).';
                    $messages['formData.has_constitutional_post.required'] = 'Please select if HOF holds any constitutional post.';
                    $messages['formData.constitutional_post_details.required'] = 'Constitutional post details are required.';
                    $messages['formData.constitutional_post_details.regex'] = 'Member number must contain digits only.';
                    $messages['formData.has_gst_reg.required'] = 'Please select if HOF is registered under GST.';
                    $messages['formData.gstin.required'] = 'GSTIN is required.';
                    $messages['formData.gstin.regex'] = 'GSTIN format is invalid (e.g. 19ABCDE1234F1Z5).';
                    $messages['formData.has_pensioner.required'] = 'Please select if HOF is a government pensioner.';
                    $messages['formData.pensioner_details.required'] = 'Government pensioner details are required.';
                    $messages['formData.hof_literate_status.required'] = 'Literacy status of HOF is required.';
                    $messages['formData.hof_highest_qualification.required'] = 'Highest Educational Qualification of HOF is required.';
                    // $messages['uploadedDocuments.103_hof.required'] = 'HOF PAN card document upload is required.';
                    $messages['uploadedDocuments.113_hof.required'] = 'HOF Pension document upload is required.';
                } else {
                    $index = $this->activeMemberIndex - 1;
                    $messages["members.{$index}.has_pan_card.required"] = 'Please select if member has a PAN Card.';
                    $messages["members.{$index}.pan_name.required"] = 'Member Name on PAN Card is required.';
                    $messages["members.{$index}.pan_name.regex"] = 'Member Name on PAN Card should contain letters, spaces, dots, and hyphens only.';
                    $messages["members.{$index}.pan_no.required"] = 'Member PAN Card Number is required.';
                    $messages["members.{$index}.pan_no.regex"] = 'Member PAN format is invalid (e.g. ABCDE1234F).';
                    $messages["members.{$index}.literate_status.required"] = 'Literacy status of member is required.';
                    // $messages["uploadedDocuments.103_member_{$index}.required"] = 'Member PAN card document upload is required.';
                }
            } elseif ($section === 'other_docs') {
                if ($this->activeMemberIndex === 0) {
                    $messages['formData.hof_caa_applied.required'] = 'Please select whether you have applied under CAA.';
                    $messages['formData.hof_caa_applied.in'] = 'CAA selection must be Yes or No.';
                    $messages['formData.hof_sir_tribunal_pending.required'] = 'Please select whether a case is pending in SIR 2026 Tribunal.';
                    $messages['formData.hof_sir_tribunal_pending.in'] = 'SIR Tribunal selection must be Yes, No, or Not applicable.';
                } else {
                    $index = $this->activeMemberIndex - 1;
                    $messages["members.{$index}.caa_applied.required"] = 'Please select whether member has applied under CAA.';
                    $messages["members.{$index}.caa_applied.in"] = 'CAA selection must be Yes or No.';
                    $messages["members.{$index}.sir_tribunal_pending.required"] = 'Please select whether a case is pending in SIR 2026 Tribunal for this member.';
                    $messages["members.{$index}.sir_tribunal_pending.in"] = 'SIR Tribunal selection must be Yes, No, or Not applicable.';
                }
            } elseif ($section === 'social_dependents') {
                if ($this->activeMemberIndex > 0) {
                    $index = $this->activeMemberIndex - 1;
                    $messages["members.{$index}.school_grade.required"] = 'Please select the Class/Grade.';
                    $messages["members.{$index}.school_name.required"] = 'Please enter the School Name.';
                    $messages["members.{$index}.school_type.required"] = 'Please select the School Type.';
                    $messages["members.{$index}.school_type_other.required"] = 'Please enter the School Type Name.';
                    $messages["members.{$index}.vaccination_status.required"] = 'Vaccination status selection is required.';
                    $messages["members.{$index}.vaccination_card_id.required"] = 'Vaccination Card ID is required.';
                    $messages["members.{$index}.vaccination_skip_reason_or_date.required"] = 'Last vaccination date or skip reason is required.';
                    $messages["uploadedDocuments.109_member_{$index}.required"] = 'Member Vaccination card document upload is required.';
                }
            } elseif ($section === 'gov_benefits') {
                if ($this->activeMemberIndex === 0) {
                    $messages['formData.hof_has_dbt_benefits.required'] = 'Please select if HOF receives DBT benefits.';
                    foreach ($this->formData['hof_dbt_benefits'] ?? [] as $i => $benefit) {
                        $messages["formData.hof_dbt_benefits.{$i}.scheme_name.required"] = 'Please select a scheme name for HOF scheme row '.($i + 1).'.';
                    }
                } else {
                    $index = $this->activeMemberIndex - 1;
                    $messages["members.{$index}.has_dbt_benefits.required"] = 'Please select if member receives DBT benefits.';
                    foreach ($this->members[$index]['dbt_benefits'] ?? [] as $i => $benefit) {
                        $messages["members.{$index}.dbt_benefits.{$i}.scheme_name.required"] = 'Please select a scheme name for member scheme row '.($i + 1).'.';
                    }
                }
            }
        } else {
            // Full Form validation messages on Submit
            $messages = [
                'formData.hof_name.required' => 'Head of Family name is required.',
                'formData.hof_name.min' => 'HOF name must be at least 2 characters.',
                'formData.hof_name.max' => 'HOF name must not exceed 100 characters.',
                'formData.hof_name.regex' => 'Name should contain letters, spaces, dots, and hyphens only.',
                'formData.hof_dob.required' => 'HOF Date of Birth is required.',
                'formData.hof_dob.before_or_equal' => 'Date of Birth must be in the past or today.',
                'formData.hof_gender.required' => 'HOF Gender is required.',
                'formData.hof_gender.in' => 'HOF Gender must be Male, Female, or Other.',
                'formData.hof_applying_for_ay.required' => 'Please select if HOF is applying for Annapurna Yojana.',
                'formData.contact_no.required' => 'Contact number is required.',
                'formData.contact_no.regex' => 'Contact number must be exactly 10 digits and start with 6, 7, 8, or 9.',
                'formData.district_id.required' => 'District is required.',
                'formData.rural_urban.required' => 'Rural/Urban area selection is required.',
                'formData.blockurban.required' => 'Block/Municipality is required.',
                'formData.gpward.required' => 'GP/Ward is required.',
                'formData.village_town.required' => 'Village/Town/City is required.',
                'formData.police_station.required' => 'Police Station is required.',
                'formData.post_office.required' => 'Post Office is required.',
                'formData.pincode.required' => 'Pincode is required.',
                'formData.pincode.digits' => 'Pincode must be exactly 6 digits.',
                'formData.hof_aadhaar.required' => 'HOF Aadhaar number is required.',
                'formData.hof_aadhaar.regex' => 'Aadhaar must be exactly 12 digits and cannot start with zero.',
                'formData.has_digital_ration_card.required' => 'Ration card selection is required.',
                // 'formData.is_lifting_ration.required' => 'Ration lifting status selection is required.',
                'formData.ration_card_type.required' => 'Ration card type is required.',
                // 'formData.hof_ration_card_id.required' => 'Ration card Household ID is required.',
                // 'formData.hof_ration_card_id.regex' => 'Ration card Household ID must be between 8 and 10 digits.',
                'formData.hof_bank_name.required' => 'HOF Bank Name is required.',
                'formData.hof_bank_name.regex' => 'Bank Name should contain alphanumeric characters only.',
                'formData.hof_acc_no.required' => 'HOF Account Number is required.',
                'formData.hof_acc_no.digits_between' => 'Account Number must be 9 to 18 digits.',
                'formData.hof_ifsc.required' => 'HOF IFSC Code is required.',
                'formData.hof_ifsc.size' => 'IFSC Code must be exactly 11 characters.',
                'formData.hof_ifsc.regex' => 'IFSC format is invalid (e.g. SBIN0001234).',
                'formData.has_pan_card.required' => 'Please select if HOF has a PAN Card.',
                'formData.hof_pan_name.required' => 'Name on PAN Card is required.',
                'formData.hof_pan_name.regex' => 'Name on PAN Card should contain letters, spaces, dots, and hyphens only.',
                'formData.hof_pan_no.required' => 'PAN Card Number is required.',
                'formData.hof_pan_no.regex' => 'PAN format is invalid (e.g. ABCDE1234F).',
                'formData.hof_epic_no.required' => 'HOF Voter ID (EPIC) is required.',
                'formData.hof_epic_no.regex' => 'Voter ID (EPIC) format is invalid (e.g. ABC1234567).',
                'formData.hof_assembly_constituency.required' => 'HOF Assembly Constituency is required.',
                'formData.hof_part_no.required' => 'HOF Part Number of Electoral Roll is required.',
                'formData.hof_part_no.regex' => 'HOF Part Number must be numeric.',
                'formData.has_pucca_rooms.required' => 'House size selection is required.',
                'formData.owns_land.required' => 'Land ownership selection is required.',
                'formData.land_size_decimals.required' => 'Please specify the size of land in decimals.',
                'formData.land_size_decimals.numeric' => 'Land size must be a valid number.',
                'formData.land_size_decimals.min' => 'Land size must be at least 0.01 decimals.',
                'formData.land_size_decimals.regex' => 'Land size can have up to 5 decimal places.',
                'formData.owns_4_wheeler.required' => '4-wheeler ownership selection is required.',
                'formData.has_health_insurance.required' => 'Health insurance selection is required.',
                'formData.health_insurance_type.required' => 'Health insurance type selection is required.',
                'formData.swasthya_sathi_urn.required' => 'Swasthya Sathi URN is required when Government insurance is selected.',
                'formData.health_insurance_premium.required' => 'Premium is required.',
                'formData.health_insurance_premium.regex' => 'Premium must have at most 2 decimal places.',
                'formData.health_insurance_sum_assured.required' => 'Sum assured is required.',
                'formData.health_insurance_sum_assured.gt' => 'Sum assured must be greater than the premium.',
                'formData.health_insurance_sum_assured.regex' => 'Sum assured must have at most 2 decimal places.',
                'formData.num_vehicles.required' => 'Please enter number of vehicles.',
                'formData.num_vehicles.min' => 'Number of vehicles must be at least 1.',
                'formData.num_vehicles.max' => 'Number of vehicles cannot exceed 10.',
                'formData.pays_tax.required' => 'Income Tax payment selection is required.',
                'formData.total_annual_income.required' => 'Annual Income is required.',
                'formData.total_annual_income.numeric' => 'Annual Income must be a number.',
                'formData.total_annual_income.min' => 'Annual Income must be positive.',
                'formData.total_annual_income.max' => 'Annual Income must not exceed 100,000,000.',
                'formData.has_constitutional_post.required' => 'Please select if HOF holds any constitutional post.',
                'formData.constitutional_post_details.required' => 'Constitutional post details are required.',
                'formData.constitutional_post_details.regex' => 'Member number must contain digits only.',
                'formData.has_gst_reg.required' => 'Please select if HOF is registered under GST.',
                'formData.gstin.required' => 'HOF GSTIN is required.',
                'formData.gstin.regex' => 'GSTIN format is invalid (e.g. 19ABCDE1234F1Z5).',
                'formData.has_pensioner.required' => 'Please select if HOF is a government pensioner.',
                'formData.pensioner_details.required' => 'HOF Government pensioner details are required.',
                'formData.hof_caa_applied.required' => 'Please select whether you have applied under CAA.',
                'formData.hof_caa_applied.in' => 'CAA selection must be Yes or No.',
                'formData.hof_sir_tribunal_pending.required' => 'Please select whether a case is pending in SIR 2026 Tribunal.',
                'formData.hof_sir_tribunal_pending.in' => 'SIR Tribunal selection must be Yes, No, or Not applicable.',
                'formData.hof_literate_status.required' => 'Literacy status of HOF is required.',
                'formData.hof_highest_qualification.required' => 'Highest Educational Qualification of HOF is required.',
                'formData.hof_has_dbt_benefits.required' => 'Please select if HOF receives DBT benefits.',
                'formData.agree_consent.accepted' => 'You must accept the declaration and consent.',

                'uploadedDocuments.1050_hof.required' => 'HOF Aadhaar card document upload is required.',
                // 'uploadedDocuments.104_hof.required' => 'HOF Bank passbook document upload is required since HOF is applying for AY.',
                'uploadedDocuments.102_hof.required' => 'HOF Voter card (EPIC) document upload is required.',
                // 'uploadedDocuments.105_hof.required' => 'HOF Digital Ration Card document upload is required.',
                // 'uploadedDocuments.108_hof.required' => 'HOF Land documents upload is required.',
                // 'uploadedDocuments.107_hof.required' => 'HOF Health insurance document upload is required.',
                // 'uploadedDocuments.103_hof.required' => 'HOF PAN card document upload is required.',
                'uploadedDocuments.113_hof.required' => 'HOF Pension document upload is required.',
                'uploadedDocuments.1150_hof.required' => 'HOF CAA document upload is required.',
                'uploadedDocuments.110_hof.required' => 'HOF SIR document upload is required.',
                'uploadedDocuments.115_hof.required' => 'HOF Signature document upload is required.',
                'uploadedDocuments.123_hof.required' => 'HOF Disability Certificate document upload is required.',
                'formData.category.required' => 'Category is required.',
                'formData.religion.required' => 'Religion is required.',
            ];

            // HOF cards validation messages
            foreach ($this->formData['hof_kcc_cards'] ?? [] as $ki => $card) {
                $messages["formData.hof_kcc_cards.{$ki}.type.required"] = 'Card Type selection is required for HOF Card '.($ki + 1).'.';
                $messages["formData.hof_kcc_cards.{$ki}.id_no.required"] = 'Card ID Number is required for HOF Card '.($ki + 1).'.';
                $messages["formData.hof_kcc_cards.{$ki}.date.before"] = 'Issue Date must be in the past for HOF Card '.($ki + 1).'.';
                $messages["uploadedDocuments.114_hof_kcc_{$ki}.required"] = 'Document upload is required for HOF Card '.($ki + 1).'.';
            }

            // HOF DBT messages
            foreach ($this->formData['hof_dbt_benefits'] ?? [] as $i => $benefit) {
                $messages["formData.hof_dbt_benefits.{$i}.scheme_name.required"] = 'Please select a scheme name for HOF scheme row '.($i + 1).'.';
            }

            foreach ($this->members as $index => $member) {
                $messages["members.{$index}.member_type.required"] = 'Member #'.($index + 1).' category is required.';
                $messages["members.{$index}.name.required"] = 'Member #'.($index + 1).' name is required.';
                $messages["members.{$index}.name.min"] = 'Member #'.($index + 1).' name must be at least 2 characters.';
                $messages["members.{$index}.name.max"] = 'Member #'.($index + 1).' name must not exceed 100 characters.';
                $messages["members.{$index}.name.regex"] = 'Member #'.($index + 1).' name should contain letters, spaces, dots, and hyphens only.';
                $messages["members.{$index}.physical_disability.required"] = 'Member #'.($index + 1).' Physical Disability Yes/No is required.';
                $messages["members.{$index}.physical_disability.in"] = 'Member #'.($index + 1).' Physical Disability must be Yes or No.';
                // $messages["members.{$index}.physical_disability_percentage.required"] = 'Member #' . ($index + 1) . ' Physical Disability Percentage is required when Yes is selected.';
                // $messages["members.{$index}.physical_disability_percentage.numeric"] = 'Member #' . ($index + 1) . ' Percentage must be a number.';
                $messages["members.{$index}.dob.required"] = 'Member #'.($index + 1).' DOB is required.';
                $messages["members.{$index}.dob.before_or_equal"] = 'Member #'.($index + 1).' Date of Birth must be in the past or today.';
                $messages["members.{$index}.gender.required"] = 'Member #'.($index + 1).' Gender is required.';
                $messages["members.{$index}.relation.required"] = 'Member #'.($index + 1).' Relation is required.';
                $messages["members.{$index}.religion.required"] = 'Member #'.($index + 1).' Religion is required.';
                $messages["members.{$index}.aadhaar.required"] = 'Member #'.($index + 1).' Aadhaar number is required.';
                $messages["members.{$index}.aadhaar.regex"] = 'Member #'.($index + 1).' Aadhaar must be exactly 12 digits and cannot start with zero.';
                $messages["members.{$index}.contact_no.required"] = 'Member #'.($index + 1).' Contact number is required for adult members.';
                $messages["members.{$index}.contact_no.regex"] = 'Member #'.($index + 1).' Contact number must be exactly 10 digits and start with 6, 7, 8, or 9.';
                $messages["members.{$index}.has_health_insurance.required"] = 'Member #'.($index + 1).' health insurance selection is required.';
                $messages["members.{$index}.health_insurance_type.required"] = 'Member #'.($index + 1).' health insurance type selection is required.';
                $messages["members.{$index}.swasthya_sathi_urn.required"] = 'Member #'.($index + 1).' Swasthya Sathi URN is required when Government insurance is selected.';
                $messages["members.{$index}.health_insurance_premium.required"] = 'Member #'.($index + 1).' premium is required.';
                $messages["members.{$index}.health_insurance_premium.regex"] = 'Member #'.($index + 1).' premium must have at most 2 decimal places.';
                $messages["members.{$index}.health_insurance_sum_assured.required"] = 'Member #'.($index + 1).' sum assured is required.';
                $messages["members.{$index}.health_insurance_sum_assured.gt"] = 'Member #'.($index + 1).' sum assured must be greater than the premium.';
                $messages["members.{$index}.health_insurance_sum_assured.regex"] = 'Member #'.($index + 1).' sum assured must have at most 2 decimal places.';
                $messages["members.{$index}.epic_no.required"] = 'Member #'.($index + 1).' Voter ID (EPIC) is required.';
                $messages["members.{$index}.epic_no.regex"] = 'Member #'.($index + 1).' Voter ID (EPIC) format is invalid (e.g. ABC1234567).';
                $messages["members.{$index}.has_pan_card.required"] = 'Member #'.($index + 1).' PAN Card selection is required.';
                $messages["members.{$index}.pan_name.required"] = 'Member #'.($index + 1).' Name on PAN Card is required.';
                $messages["members.{$index}.pan_name.regex"] = 'Member #'.($index + 1).' Name on PAN Card should contain letters, spaces, dots, and hyphens only.';
                $messages["members.{$index}.pan_no.required"] = 'Member #'.($index + 1).' PAN Card Number is required.';
                $messages["members.{$index}.pan_no.regex"] = 'Member #'.($index + 1).' PAN format is invalid (e.g. ABCDE1234F).';
                $messages["members.{$index}.has_digital_ration_card.required"] = 'Ration card selection is required for Member #'.($index + 1).'.';
                $messages["members.{$index}.ration_card_no.required"] = 'Ration card number is required for Member #'.($index + 1).'.';
                $messages["members.{$index}.ration_card_type.required"] = 'Ration card type is required for Member #'.($index + 1).'.';
                $messages["members.{$index}.caa_status.required"] = 'CAA status is required for Member #'.($index + 1).'.';
                $messages["members.{$index}.caa_app_no.required"] = 'CAA application number is required for Member #'.($index + 1).'.';
                $messages["members.{$index}.caa_cert_no.required"] = 'CAA certificate number is required for Member #'.($index + 1).'.';
                $messages["members.{$index}.sir_status.required"] = 'SIR status is required for Member #'.($index + 1).'.';
                $messages["members.{$index}.sir_case_details.required"] = 'SIR case details are required for Member #'.($index + 1).'.';
                $messages["members.{$index}.literate_status.required"] = 'Literacy status is required for Member #'.($index + 1).'.';
                $messages["members.{$index}.has_dbt_benefits.required"] = 'DBT benefits selection is required for Member #'.($index + 1).'.';
                $messages["members.{$index}.bank_name.required"] = 'Member #'.($index + 1).' bank name is required since they are applying for AY.';
                $messages["members.{$index}.bank_name.regex"] = 'Bank Name should contain alphanumeric characters only.';
                $messages["members.{$index}.acc_no.required"] = 'Member #'.($index + 1).' account number is required since they are applying for AY.';
                $messages["members.{$index}.acc_no.digits_between"] = 'Account Number must be 9 to 18 digits.';
                $messages["members.{$index}.ifsc.required"] = 'Member #'.($index + 1).' bank account number is required since they are applying for AY.';
                $messages["members.{$index}.ifsc.size"] = 'Member #'.($index + 1).' IFSC must be exactly 11 characters.';
                $messages["members.{$index}.ifsc.regex"] = 'Member #'.($index + 1).' IFSC format is invalid (e.g. SBIN0001234).';
                $messages["members.{$index}.assembly_constituency.required"] = 'Member #'.($index + 1).' Assembly Constituency is required.';
                $messages["members.{$index}.part_no.required"] = 'Member #'.($index + 1).' Part Number of Electoral Roll is required.';
                $messages["members.{$index}.part_no.regex"] = 'Member #'.($index + 1).' Part Number must be numeric.';
                if ($this->isMemberFemale25to60($index)) {
                    $messages["members.{$index}.applying_for_ay.required"] = 'Please select if Member #'.($index + 1).' is applying for Annapurna Yojana.';
                }

                $messages["uploadedDocuments.1050_member_{$index}.required"] = 'Member #'.($index + 1).' Aadhaar card document upload is required.';
                // $messages["uploadedDocuments.104_member_{$index}.required"] = 'Member #'.($index + 1).' Bank passbook document upload is required.';
                $messages["uploadedDocuments.102_member_{$index}.required"] = 'Member #'.($index + 1).' Voter card (EPIC) document upload is required.';
                // $messages["uploadedDocuments.105_member_{$index}.required"] = 'Member #'.($index + 1).' Digital Ration Card document upload is required.';
                // $messages["uploadedDocuments.103_member_{$index}.required"] = 'Member #'.($index + 1).' PAN card document upload is required.';
                // $messages["uploadedDocuments.107_member_{$index}.required"] = 'Member #'.($index + 1).' Health insurance document upload is required.';
                $messages["uploadedDocuments.1150_member_{$index}.required"] = 'Member #'.($index + 1).' CAA document upload is required.';
                $messages["uploadedDocuments.110_member_{$index}.required"] = 'Member #'.($index + 1).' SIR document upload is required.';
                $messages["uploadedDocuments.123_member_{$index}.required"] = 'Member #'.($index + 1).' Disability Certificate document upload is required.';

                foreach ($member['kcc_cards'] ?? [] as $ki => $card) {
                    $messages["members.{$index}.kcc_cards.{$ki}.type.required"] = 'Card Type selection is required for Member #'.($index + 1).' Card '.($ki + 1).'.';
                    $messages["members.{$index}.kcc_cards.{$ki}.id_no.required"] = 'Card ID Number is required for Member #'.($index + 1).' Card '.($ki + 1).'.';
                    $messages["members.{$index}.kcc_cards.{$ki}.date.before"] = 'Issue Date must be in the past for Member #'.($index + 1).' Card '.($ki + 1).'.';
                    $messages["uploadedDocuments.114_member_{$index}_kcc_{$ki}.required"] = 'Document upload is required for Member #'.($index + 1).' Card '.($ki + 1).'.';
                }

                foreach ($member['dbt_benefits'] ?? [] as $i => $benefit) {
                    $messages["members.{$index}.dbt_benefits.{$i}.scheme_name.required"] = 'Please select a scheme name for Member #'.($index + 1).' scheme row '.($i + 1).'.';
                }

                // Child specific messages
                $messages["members.{$index}.school_grade.required"] = 'Please select the Class/Grade for child Member #'.($index + 1).'.';
                $messages["members.{$index}.school_name.required"] = 'Please enter the School Name for child Member #'.($index + 1).'.';
                $messages["members.{$index}.school_type.required"] = 'Please select the School Type for child Member #'.($index + 1).'.';
                $messages["members.{$index}.school_type_other.required"] = 'Please enter the School Type Name for child Member #'.($index + 1).'.';
                $messages["members.{$index}.vaccination_status.required"] = 'Vaccination status selection is required for child Member #'.($index + 1).'.';
                $messages["members.{$index}.vaccination_card_id.required"] = 'Vaccination Card ID is required for child Member #'.($index + 1).'.';
                $messages["members.{$index}.vaccination_skip_reason_or_date.required"] = 'Last vaccination date or skip reason is required for child Member #'.($index + 1).'.';
                $messages["uploadedDocuments.109_member_{$index}.required"] = 'Child Member #'.($index + 1).' Vaccination card document upload is required.';
            }
        }

        return $messages;
    }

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

    private function checkPanUniqueGlobally($pan)
    {
        $query = DB::connection($this->conn)->table('dbt_apy.family_members')
            ->where('pan_no', $pan)
            ->where('is_deleted', 0);
        if ($this->familyId) {
            $query->where('family_id', '!=', $this->familyId);
        }

        return ! $query->exists();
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

    private function checkBankAccUniqueGlobally($accNo)
    {
        $query = DB::connection($this->conn)->table('dbt_apy.family_members')
            ->where('bank_account_no', $accNo)
            ->where('is_deleted', 0);
        if ($this->familyId) {
            $query->where('family_id', '!=', $this->familyId);
        }

        return ! $query->exists();
    }

    private function checkBankAccLocalCount($accNo)
    {
        $count = 0;
        if (! empty($this->formData['hof_acc_no']) && $this->formData['hof_acc_no'] === $accNo) {
            $count++;
        }
        foreach ($this->members as $member) {
            if (! empty($member['acc_no']) && $member['acc_no'] === $accNo) {
                $count++;
            }
        }

        return $count;
    }

    private function checkRationCardHouseholdIdUniqueGlobally($rcId)
    {
        $query = DB::connection($this->conn)->table('dbt_apy.families')
            ->where('ration_card_household_id', $rcId);
        if ($this->familyId) {
            $query->where('id', '!=', $this->familyId);
        }

        return ! $query->exists();
    }

    private function checkRationCardNoUniqueGlobally($rcNo)
    {
        $query = DB::connection($this->conn)->table('dbt_apy.family_members')
            ->where('digital_ration_card_no', $rcNo)
            ->where('is_deleted', 0);
        if ($this->familyId) {
            $query->where('family_id', '!=', $this->familyId);
        }

        return ! $query->exists();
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
            session()->forget('pdf_data_'.$this->submittedAppId);
        }
        $this->showSuccessModal = false;
        $this->submittedAppId = null;
        $this->submittedHofName = null;
        $this->submittedDate = null;
        // return redirect()->route('dashboard');
    }

    private function maskAadhaar($aadhaar)
    {
        if (!$aadhaar || strlen(trim($aadhaar)) < 4) {
            return trim($aadhaar) ?: '—';
        }
        return 'XXXX - XXXX - ' . substr(trim($aadhaar), -4);
    }

    private function renderSectionHtml($fields)
    {
        $html = '<table class="data-table">';
        $chunks = array_chunk($fields, 2);
        foreach ($chunks as $chunk) {
            $html .= '<tr>';
            $label1 = $chunk[0]['label'];
            $val1 = htmlspecialchars($chunk[0]['value'] ?? '—');
            $html .= "<td class='field-label'>{$label1}</td><td class='field-value'>{$val1}</td>";

            if (isset($chunk[1])) {
                $label2 = $chunk[1]['label'];
                $val2 = htmlspecialchars($chunk[1]['value'] ?? '—');
                $html .= "<td class='field-label'>{$label2}</td><td class='field-value'>{$val2}</td>";
            } else {
                $html .= "<td class='field-label'></td><td class='field-value'></td>";
            }
            $html .= '</tr>';
        }
        $html .= '</table>';
        return $html;
    }

    public function downloadPdf()
    {
        $pdfData = session('pdf_data_'.$this->submittedAppId, []);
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

        $blockName = '';
        if ($b = $blocksList->firstWhere('id', $formData['blockurban'] ?? '')) {
            $blockName = is_object($b) ? ($b->name ?? '') : ($b['text'] ?? $b['name'] ?? '');
        } else {
            $blockName = $formData['blockurban'] ?? '—';
        }

        $gpName = '';
        if ($g = $gpsList->firstWhere('id', $formData['gpward'] ?? '')) {
            $gpName = is_object($g) ? ($g->name ?? '') : ($g['text'] ?? $g['name'] ?? '');
        } else {
            $gpName = $formData['gpward'] ?? '—';
        }

        $hofAssembly = '';
        if ($a = $assembliesList->firstWhere('id', $formData['hof_assembly_constituency'] ?? '')) {
            $hofAssembly = is_object($a) ? ($a->name ?? '') : ($a['text'] ?? $a['name'] ?? '');
        } else {
            $hofAssembly = $formData['hof_assembly_constituency'] ?? '—';
        }

        $genderMap = ['M' => 'Male', 'F' => 'Female', 'O' => 'Other'];

        $hofFields = [
            ['label' => 'Name', 'value' => $formData['hof_name'] ?? '—'],
            ['label' => 'Date of Birth', 'value' => $formData['hof_dob'] ?? '—'],
            ['label' => 'Gender', 'value' => $genderMap[$formData['hof_gender'] ?? ''] ?? ($formData['hof_gender'] ?? '—')],
            ['label' => 'Aadhaar Number', 'value' => $this->maskAadhaar($formData['hof_aadhaar'] ?? '')],
            ['label' => 'Contact No. (Mobile)', 'value' => $formData['contact_no'] ?? '—'],
            ['label' => 'Category', 'value' => $formData['category'] ?? '—'],
            ['label' => 'Religion', 'value' => $formData['religion'] ?? '—'],
        ];
        $hofHtml = $this->renderSectionHtml($hofFields);

        $addressFields = [
            ['label' => 'District', 'value' => $distName],
            ['label' => 'Block / ULB', 'value' => $blockName],
            ['label' => 'GP / Ward', 'value' => $gpName],
            ['label' => 'Village / Town / City', 'value' => $formData['village_town'] ?? '—'],
            ['label' => 'Post Office', 'value' => $formData['post_office'] ?? '—'],
            ['label' => 'Pincode', 'value' => $formData['pincode'] ?? '—'],
            ['label' => 'Police Station', 'value' => $formData['police_station'] ?? '—'],
        ];
        $addressHtml = $this->renderSectionHtml($addressFields);

        $employmentNature = is_array($formData['hof_employment_nature'] ?? null) 
            ? implode(', ', $formData['hof_employment_nature']) 
            : ($formData['hof_employment_nature'] ?? '—');

        $otherDetailsFields = [
            ['label' => 'Apply Annapurna Yojana?', 'value' => $formData['hof_applying_for_ay'] ?? '—'],
            ['label' => 'EPIC/Voter ID No.', 'value' => $formData['hof_epic_no'] ?? '—'],
            ['label' => 'Assembly Constituency No.', 'value' => $hofAssembly],
            ['label' => 'Part No. of Electoral Roll', 'value' => $formData['hof_part_no'] ?? '—'],
            ['label' => 'Has Digital Ration Card?', 'value' => $formData['has_digital_ration_card'] ?? '—'],
            ['label' => 'Type of Digital Ration Card', 'value' => $formData['ration_card_type'] ?? '—'],
            ['label' => 'House size: ≥ 3 Pucca rooms?', 'value' => $formData['has_pucca_rooms'] ?? '—'],
            ['label' => 'Owns land?', 'value' => $formData['owns_land'] ?? '—'],
            ['label' => 'Owns 4-Wheeler?', 'value' => $formData['owns_4_wheeler'] ?? '—'],
            ['label' => 'Health Insurance covered?', 'value' => $formData['has_health_insurance'] ?? '—'],
            ['label' => 'Swasthya Sathi URN', 'value' => $formData['swasthya_sathi_urn'] ?? '—'],
            ['label' => 'Literacy Status', 'value' => $formData['hof_literate_status'] ?? '—'],
            ['label' => 'Nature of Employment', 'value' => $employmentNature],
            ['label' => 'Pays Income or Professional Tax?', 'value' => $formData['pays_tax'] ?? '—'],
            ['label' => 'Total annual family income (in Rs.)', 'value' => $formData['total_annual_income'] ?? '—'],
            ['label' => 'Has PAN card?', 'value' => $formData['has_pan_card'] ?? '—'],
            ['label' => 'PAN Number', 'value' => $formData['hof_pan_no'] ?? '—'],
            ['label' => 'Does HOF receive Govt benefits?', 'value' => $formData['hof_has_dbt_benefits'] ?? '—'],
        ];
        $otherDetailsHtml = $this->renderSectionHtml($otherDetailsFields);

        $mappedMembersHtml = [];
        foreach ($rawMembers as $member) {
            $memberType = $member['member_type'] ?? 'adult';
            $memberFields = [
                ['label' => 'Date of Birth', 'value' => $member['dob'] ?? '—'],
                ['label' => 'Gender', 'value' => $genderMap[$member['gender'] ?? ''] ?? ($member['gender'] ?? '—')],
                ['label' => 'Aadhaar Number', 'value' => $this->maskAadhaar($member['aadhaar'] ?? '')],
                ['label' => 'Contact No. (Mobile)', 'value' => $member['contact_no'] ?? '—'],
                ['label' => 'Apply Annapurna Yojana?', 'value' => $member['applying_for_ay'] ?? '—'],
                ['label' => 'Member Category', 'value' => ucfirst($memberType)],
                ['label' => 'Category', 'value' => $member['category'] ?? '—'],
                ['label' => 'Religion', 'value' => $member['religion'] ?? '—'],
                ['label' => 'EPIC/Voter ID No.', 'value' => $member['epic_no'] ?? '—'],
                ['label' => 'Disability Yes/No', 'value' => $member['physical_disability'] ?? '—'],
                ['label' => '% of Disability', 'value' => $member['physical_disability_percentage'] ?? '—'],
                ['label' => 'Certificate Number', 'value' => $member['physical_disability_cert_no'] ?? '—'],
                ['label' => 'Has Digital Ration Card?', 'value' => $member['has_digital_ration_card'] ?? '—'],
                ['label' => 'Type of Digital Ration Card', 'value' => $member['ration_card_type'] ?? '—'],
                ['label' => 'Health Insurance covered?', 'value' => $member['has_health_insurance'] ?? '—'],
                ['label' => 'Swasthya Sathi URN', 'value' => $member['swasthya_sathi_urn'] ?? '—'],
                ['label' => 'Literacy Status', 'value' => $member['literate_status'] ?? '—'],
            ];

            if ($memberType !== 'child') {
                $memberFields = array_merge($memberFields, [
                    ['label' => 'Nature of Employment', 'value' => is_array($member['employment_nature'] ?? null) ? implode(', ', $member['employment_nature']) : ($member['employment_nature'] ?? '—')],
                    ['label' => 'Has PAN card?', 'value' => $member['has_pan_card'] ?? '—'],
                    ['label' => 'Name as on PAN Card', 'value' => $member['pan_name'] ?? '—'],
                    ['label' => 'PAN Number', 'value' => $member['pan_no'] ?? '—'],
                    ['label' => 'CAA Application Status', 'value' => $member['caa_applied'] ?? '—'],
                    ['label' => 'SIR 2026 / Tribunal Pending?', 'value' => $member['sir_tribunal_pending'] ?? '—'],
                    ['label' => 'Does Member receive Govt benefits?', 'value' => $member['has_dbt_benefits'] ?? '—'],
                ]);
            } else {
                $memberFields = array_merge($memberFields, [
                    ['label' => 'Vaccination status', 'value' => $member['vaccination_status'] ?? '—'],
                    ['label' => 'School Name', 'value' => $member['school_name'] ?? '—'],
                    ['label' => 'School Type', 'value' => $member['school_type'] ?? '—'],
                    ['label' => 'School Grade', 'value' => $member['school_grade'] ?? '—'],
                ]);
            }
            $member['html'] = $this->renderSectionHtml($memberFields);
            $mappedMembersHtml[] = $member;
        }

        $pdf = Pdf::loadView('pdf.annapurna-application-receipt', [
            'hofHtml' => $hofHtml,
            'addressHtml' => $addressHtml,
            'otherDetailsHtml' => $otherDetailsHtml,
            'members' => $mappedMembersHtml,
            'submittedAppId' => $this->submittedAppId,
            'submittedHofName' => $this->submittedHofName,
            'submittedDate' => $this->submittedDate,
        ]);

        return response()->streamDownload(function () use ($pdf) {
            echo $pdf->output();
        }, 'Application_Receipt_'.$this->submittedAppId.'.pdf');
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
                            if (in_array($field, ['member_type', 'name', 'dob', 'gender', 'relation', 'aadhaar', 'bank_name', 'acc_no', 'ifsc', 'epic_no', 'assembly_constituency', 'part_no', 'applying_for_ay'])) {
                                $this->activeSection = 'family_identity';
                            } elseif (in_array($field, ['has_digital_ration_card', 'ration_card_no', 'ration_card_type'])) {
                                $this->activeSection = 'ration_subsidy';
                            } elseif (in_array($field, ['health_insurance_type', 'health_insurance_premium', 'health_insurance_sum_assured', 'has_health_insurance'])) {
                                $this->activeSection = 'assets';
                            } elseif (in_array($field, ['has_pan_card', 'pan_name', 'pan_no', 'employment_nature', 'literate_status', 'highest_qualification'])) {
                                $this->activeSection = 'income_profession';
                            } elseif (in_array($field, ['caa_status', 'caa_app_no', 'caa_cert_no', 'kcc_type', 'kcc_id_no', 'kcc_date', 'kcc_issuing_authority', 'sir_status', 'sir_case_details', 'kcc_cards'])) {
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
                            'hof_bank_name',
                            'hof_acc_no',
                            'hof_ifsc',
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
                        ];

                        $incomeProfessionFields = [
                            'pays_tax',
                            'has_pan_card',
                            'hof_pan_name',
                            'hof_pan_no',
                            'hof_employment_nature',
                            'total_annual_income',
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
                            'hof_kcc_cards',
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
                        'hof_bank_name',
                        'hof_acc_no',
                        'hof_ifsc',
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
                    ];

                    $incomeProfessionFields = [
                        'pays_tax',
                        'has_pan_card',
                        'hof_pan_name',
                        'hof_pan_no',
                        'hof_employment_nature',
                        'total_annual_income',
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
                    } elseif (in_array($field, ['caa_status', 'caa_app_no', 'caa_cert_no', 'kcc_type', 'kcc_id_no', 'kcc_date', 'kcc_issuing_authority', 'sir_status', 'sir_case_details']) || str_starts_with($field, 'hof_kcc_cards')) {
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
            $address = trim((($this->formData['house_no'] ?? '') ? $this->formData['house_no'].', ' : '').($this->formData['village_town'] ?? '').', P.O. '.($this->formData['post_office'] ?? '').', P.S. '.($this->formData['police_station'] ?? '').', PIN '.($this->formData['pincode'] ?? ''));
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

            // Legacy CAA/SIR fields — no longer collected via UI, default to Not Applicable
            $caaStatus = 'Not Applicable';
            $caaAppNo = null;
            $caaCertNo = null;
            $sirStatus = $this->formData['hof_sir_tribunal_pending'] ?? null;
            $sirCaseDetails = null;
            // New simplified CAA/SIR checkbox values
            $hofCaaApplied = ($this->formData['hof_caa_applied'] ?? 'No') === 'Yes';
            $hofSirTribunalPending = ($sirStatus === 'Yes');

            $healthInsuranceType = $this->formData['health_insurance_type'] ?? 'None';
            $hasHealthInsurance = ($healthInsuranceType !== 'None');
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
            ];

            if ($this->familyId && DB::connection($this->conn)->table('dbt_apy.families')->where('id', $this->familyId)->where('lgd_district_code', $lgdDistrictCode)->exists()) {
                $familyData['updated_by'] = Auth::id();
                DB::connection($this->conn)->table('dbt_apy.families')->where('id', $this->familyId)->where('lgd_district_code', $lgdDistrictCode)->update($familyData);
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
                'bank_name' => $this->formData['hof_bank_name'] ?? null,
                'bank_account_no' => $this->formData['hof_acc_no'] ?? null,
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
                'deleted_at' => null,
                'created_by_dist_code' => $this->createdByDistCode,
                'created_by_local_body_code' => $this->createdByLocalBodyCode,
            ];

            $hofQuery = DB::connection($this->conn)
                ->table('dbt_apy.family_members')
                ->where('family_id', $familyId)
                ->where('is_hof', true)
                ->where('is_deleted', 0);
            $hofMemberId = $hofQuery->value('id');
            if ($hofMemberId) {
                $hofMemberData['updated_by'] = Auth::id();
                DB::connection($this->conn)
                    ->table('dbt_apy.family_members')
                    ->where('id', $hofMemberId)
                    ->where('lgd_district_code', $lgdDistrictCode)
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

            // HOF employment nature
            $this->syncMemberEmploymentNatures($hofMemberId, (array) ($this->formData['hof_employment_nature'] ?? []), $lgdDistrictCode);
            // HOF govt schemes
            $hofBenefits = (($this->formData['hof_has_dbt_benefits'] ?? 'No') === 'Yes') ? ($this->formData['hof_dbt_benefits'] ?? []) : [];
            $this->syncMemberGovtSchemes($hofMemberId, $hofBenefits, $lgdDistrictCode);
            // HOF credit card / other id
            $this->syncMemberOtherIds($hofMemberId, $this->formData['hof_kcc_cards'] ?? [], $lgdDistrictCode);
            // HOF category certificate numbers
            $this->syncHofCategoryCertificates($hofMemberId, $lgdDistrictCode);
            // Identify non-HOF members in DB that need to be soft-deleted
            $currentThreadMemberIds = array_filter(array_column($this->members, 'id'));
            $existingDBCallMemberIds = DB::connection($this->conn)->table('dbt_apy.family_members')
                ->where('family_id', $familyId)
                ->where('is_hof', false)
                ->where('is_deleted', 0)
                ->pluck('id')
                ->toArray();

            $membersToDelete = array_diff($existingDBCallMemberIds, $currentThreadMemberIds);
            if (! empty($membersToDelete)) {
                DB::connection($this->conn)->table('dbt_apy.member_employment_natures')->whereIn('family_member_id', $membersToDelete)->where('lgd_district_code', $lgdDistrictCode)->update(['is_deleted' => 1, 'deleted_at' => now(), 'updated_by' => Auth::id()]);
                DB::connection($this->conn)->table('dbt_apy.member_govt_schemes')->whereIn('family_member_id', $membersToDelete)->where('lgd_district_code', $lgdDistrictCode)->update(['is_deleted' => 1, 'deleted_at' => now(), 'updated_by' => Auth::id()]);
                DB::connection($this->conn)->table('dbt_apy.member_other_ids')->whereIn('family_member_id', $membersToDelete)->where('lgd_district_code', $lgdDistrictCode)->update(['is_deleted' => 1, 'deleted_at' => now(), 'updated_by' => Auth::id()]);
                DB::connection($this->conn)->table('dbt_apy.family_members')->whereIn('id', $membersToDelete)->where('lgd_district_code', $lgdDistrictCode)->update(['is_deleted' => 1, 'deleted_at' => now(), 'updated_by' => Auth::id()]);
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

                $mHealthInsuranceType = $isChild ? 'No' : ($member['health_insurance_type'] ?? 'No');
                $mHasHealthInsurance = ! $isChild && ($mHealthInsuranceType !== 'No');
                $mHealthInsurancePremium = ($mHasHealthInsurance && ! empty($member['health_insurance_premium'])) ? (float) $member['health_insurance_premium'] : null;
                $mHealthInsuranceSumAssured = ($mHasHealthInsurance && ! empty($member['health_insurance_sum_assured'])) ? (float) $member['health_insurance_sum_assured'] : null;

                $mApplyingForAY = $this->isMemberFemale25to60($index) && (($member['applying_for_ay'] ?? '') === 'Yes');

                $memberData = [
                    'family_id' => $familyId,
                    'head_of_family_id' => $hofMemberId,
                    'is_hof' => false,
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
                    'deleted_at' => null,
                    'created_by_dist_code' => $this->createdByDistCode,
                    'created_by_local_body_code' => $this->createdByLocalBodyCode,
                ];

                if (! empty($member['id']) && DB::connection($this->conn)->table('dbt_apy.family_members')->where('id', $member['id'])->where('lgd_district_code', $lgdDistrictCode)->exists()) {
                    $memberId = $member['id'];
                    $memberData['updated_by'] = Auth::id();
                    DB::connection($this->conn)->table('dbt_apy.family_members')
                        ->where('id', $memberId)
                        ->where('lgd_district_code', $lgdDistrictCode)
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

                // Member employment nature
                $memberEmployment = (! $isChild && ! empty($member['employment_nature'])) ? (array) $member['employment_nature'] : [];
                $this->syncMemberEmploymentNatures($memberId, $memberEmployment, $lgdDistrictCode);

                // Member govt schemes
                $memberBenefits = (! $isChild && ($member['has_dbt_benefits'] ?? 'No') === 'Yes') ? ($member['dbt_benefits'] ?? []) : [];
                $this->syncMemberGovtSchemes($memberId, $memberBenefits, $lgdDistrictCode);

                // Member credit card / other id
                $memberKcc = (! $isChild && ! empty($member['kcc_cards'])) ? $member['kcc_cards'] : [];
                $this->syncMemberOtherIds($memberId, $memberKcc, $lgdDistrictCode);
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

            $savedAppId = ($distCode !== '' && $appSerial !== '') ? $distCode.$appSerial : $appId;
            $savedHofName = $this->formData['hof_name'] ?? '';
            $savedDate = now()->format('d M Y, h:i A');

            // Capture pdf data in session against the Application ID
            session()->put('pdf_data_'.$savedAppId, [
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
            Log::error('Error saving Annapurna Yojana application: '.$e->getMessage());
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
            $address = trim((($this->formData['house_no'] ?? '') ? $this->formData['house_no'].', ' : '').($this->formData['village_town'] ?? '').', P.O. '.($this->formData['post_office'] ?? '').', P.S. '.($this->formData['police_station'] ?? '').', PIN '.($this->formData['pincode'] ?? ''));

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

            $healthInsuranceType = $this->formData['health_insurance_type'] ?? 'None';
            $hasHealthInsurance = ($healthInsuranceType !== 'None');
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
            ];

            if ($this->familyId && DB::connection($this->conn)->table('dbt_apy.families')->where('id', $this->familyId)->where('lgd_district_code', $lgdDistrictCode)->exists()) {
                $familyData['updated_by'] = Auth::id();
                DB::connection($this->conn)->table('dbt_apy.families')->where('id', $this->familyId)->where('lgd_district_code', $lgdDistrictCode)->update($familyData);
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
                'bank_name' => $this->formData['hof_bank_name'] ?? null,
                'bank_account_no' => $this->formData['hof_acc_no'] ?? null,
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
                'deleted_at' => null,
                'created_by_dist_code' => $this->createdByDistCode,
                'created_by_local_body_code' => $this->createdByLocalBodyCode,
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
                ->where('family_id', $familyId)
                ->where('is_hof', true)
                ->where('is_deleted', 0);
            $hofMemberId = $hofQuery->value('id');
            if ($hofMemberId) {
                $hofMemberData['updated_by'] = Auth::id();
                DB::connection($this->conn)
                    ->table('dbt_apy.family_members')
                    ->where('id', $hofMemberId)
                    ->where('lgd_district_code', $lgdDistrictCode)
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

            // HOF employment nature
            $this->syncMemberEmploymentNatures($hofMemberId, (array) ($this->formData['hof_employment_nature'] ?? []), $lgdDistrictCode);

            // HOF govt schemes
            $hofBenefits = (($this->formData['hof_has_dbt_benefits'] ?? 'No') === 'Yes') ? ($this->formData['hof_dbt_benefits'] ?? []) : [];
            $this->syncMemberGovtSchemes($hofMemberId, $hofBenefits, $lgdDistrictCode);

            // HOF credit card / other id
            $this->syncMemberOtherIds($hofMemberId, $this->formData['hof_kcc_cards'] ?? [], $lgdDistrictCode);
            // HOF category certificate numbers
            $this->syncHofCategoryCertificates($hofMemberId, $lgdDistrictCode);

            // Identify non-HOF members in DB that need to be soft-deleted
            $currentThreadMemberIds = array_filter(array_column($this->members, 'id'));
            $existingDBCallMemberIds = DB::connection($this->conn)->table('dbt_apy.family_members')
                ->where('family_id', $familyId)
                ->where('is_hof', false)
                ->where('is_deleted', 0)
                ->pluck('id')
                ->toArray();

            $membersToDelete = array_diff($existingDBCallMemberIds, $currentThreadMemberIds);
            if (! empty($membersToDelete)) {
                DB::connection($this->conn)->table('dbt_apy.member_employment_natures')->whereIn('family_member_id', $membersToDelete)->where('lgd_district_code', $lgdDistrictCode)->update(['is_deleted' => 1, 'deleted_at' => now(), 'updated_by' => Auth::id()]);
                DB::connection($this->conn)->table('dbt_apy.member_govt_schemes')->whereIn('family_member_id', $membersToDelete)->where('lgd_district_code', $lgdDistrictCode)->update(['is_deleted' => 1, 'deleted_at' => now(), 'updated_by' => Auth::id()]);
                DB::connection($this->conn)->table('dbt_apy.member_other_ids')->whereIn('family_member_id', $membersToDelete)->where('lgd_district_code', $lgdDistrictCode)->update(['is_deleted' => 1, 'deleted_at' => now(), 'updated_by' => Auth::id()]);
                DB::connection($this->conn)->table('dbt_apy.family_members')->whereIn('id', $membersToDelete)->where('lgd_district_code', $lgdDistrictCode)->update(['is_deleted' => 1, 'deleted_at' => now(), 'updated_by' => Auth::id()]);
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

                $mHealthInsuranceType = $isChild ? 'No' : ($member['health_insurance_type'] ?? 'No');
                $mHasHealthInsurance = ! $isChild && ($mHealthInsuranceType !== 'No');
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
                    'deleted_at' => null,
                    'created_by_dist_code' => $this->createdByDistCode,
                    'created_by_local_body_code' => $this->createdByLocalBodyCode,
                ];

                if (! empty($member['id']) && DB::connection($this->conn)->table('dbt_apy.family_members')->where('id', $member['id'])->where('lgd_district_code', $lgdDistrictCode)->exists()) {
                    $memberId = $member['id'];
                    $memberData['updated_by'] = Auth::id();
                    DB::connection($this->conn)->table('dbt_apy.family_members')
                        ->where('id', $memberId)
                        ->where('lgd_district_code', $lgdDistrictCode)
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
                // Member employment nature
                $memberEmployment = (! $isChild && ! empty($member['employment_nature'])) ? [$member['employment_nature']] : [];
                $this->syncMemberEmploymentNatures($memberId, $memberEmployment, $lgdDistrictCode);
                // Member govt schemes
                $memberBenefits = (! $isChild && ($member['has_dbt_benefits'] ?? 'No') === 'Yes') ? ($member['dbt_benefits'] ?? []) : [];
                $this->syncMemberGovtSchemes($memberId, $memberBenefits, $lgdDistrictCode);
                // Member credit card / other id
                $memberKcc = (! $isChild && ! empty($member['kcc_cards'])) ? $member['kcc_cards'] : [];
                $this->syncMemberOtherIds($memberId, $memberKcc, $lgdDistrictCode);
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
            Log::error('Error saving draft of Annapurna Yojana');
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

    private function getValidationRulesFromJson(): array
    {
        $path = public_path('js/masterData.json');
        if (file_exists($path)) {
            $data = json_decode(file_get_contents($path), true);

            return $data['validationRules'] ?? [];
        }

        return [];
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
            'deleted_at' => null,
            'updated_at' => now(),
            'created_by_dist_code' => $this->createdByDistCode,
            'created_by_local_body_code' => $this->createdByLocalBodyCode,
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
            ->where('family_member_id', $memberId)
            ->where('lgd_district_code', $lgdDistrictCode)
            ->where('is_deleted', 0);
        $employmentId = $employmentQuery->value('id');
        if ($employmentId) {
            $data['updated_by'] = Auth::id();
            DB::connection($this->conn)
                ->table('dbt_apy.member_employment_natures')
                ->where('id', $employmentId)
                ->where('lgd_district_code', $lgdDistrictCode)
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
            ->where('family_member_id', $memberId)
            ->get()
            ->keyBy('scheme_name');

        // Soft delete those in DB but not active in input
        $toDelete = array_diff($existing->keys()->toArray(), array_keys($activeBenefits));
        if (! empty($toDelete)) {
            DB::connection($this->conn)->table('dbt_apy.member_govt_schemes')
                ->where('family_member_id', $memberId)
                ->whereIn('scheme_name', $toDelete)
                ->where('lgd_district_code', $lgdDistrictCode)
                ->update(['is_deleted' => 1, 'deleted_at' => now(), 'updated_by' => Auth::id()]);
        }

        // Restore, Update or Insert active ones
        foreach ($activeBenefits as $schemeName => $optOut) {
            if ($existing->has($schemeName)) {
                $record = $existing->get($schemeName);
                if ($record->is_deleted == 1 || (bool) $record->opt_out !== (bool) $optOut || (int) $record->lgd_district_code !== (int) $lgdDistrictCode) {
                    DB::connection($this->conn)->table('dbt_apy.member_govt_schemes')
                        ->where('id', $record->id)
                        ->where('lgd_district_code', $lgdDistrictCode)
                        ->update([
                            'opt_out' => $optOut,
                            'is_deleted' => 0,
                            'deleted_at' => null,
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
                ]);
            }
        }
    }

    private function syncMemberOtherIds($memberId, array $kccCards, $lgdDistrictCode)
    {
        $activeCards = [];
        foreach ($kccCards as $card) {
            if (! empty($card['type']) && $card['type'] !== 'None') {
                $dbType = $card['type'] === 'Others' ? 'Other' : $card['type'];
                $activeCards[$dbType] = [
                    'date' => $card['date'] ?? null,
                    'id_no' => $card['id_no'] ?? null,
                    'issuing_authority' => $card['issuing_authority'] ?? null,
                ];
            }
        }

        $existing = DB::connection($this->conn)->table('dbt_apy.member_other_ids')
            ->where('family_member_id', $memberId)
            ->get()
            ->keyBy('id_type');

        // Soft delete those in DB but not active in input (excluding category certificates)
        $certTypes = ['Caste Certificate', 'EWS Certificate', 'PVTG Certificate'];
        $toDelete = array_diff($existing->keys()->toArray(), array_keys($activeCards));
        $toDelete = array_diff($toDelete, $certTypes);

        if (! empty($toDelete)) {
            DB::connection($this->conn)->table('dbt_apy.member_other_ids')
                ->where('family_member_id', $memberId)
                ->whereIn('id_type', $toDelete)
                ->update(['is_deleted' => 1, 'deleted_at' => now(), 'updated_by' => Auth::id()]);
        }

        // Restore, Update or Insert active ones
        foreach ($activeCards as $idType => $cardData) {
            $issueDate = $cardData['date'];
            $idNo = $cardData['id_no'];
            $issuingAuthority = $cardData['issuing_authority'];

            if ($existing->has($idType)) {
                $record = $existing->get($idType);
                if (
                    $record->is_deleted == 1
                    || (string) $record->issue_date !== (string) $issueDate
                    || (string) $record->id_no !== (string) $idNo
                    || (string) $record->issuing_authority !== (string) $issuingAuthority
                    || (int) $record->lgd_district_code !== (int) $lgdDistrictCode
                ) {
                    DB::connection($this->conn)->table('dbt_apy.member_other_ids')
                        ->where('id', $record->id)
                        ->where('lgd_district_code', $lgdDistrictCode)
                        ->update([
                            'issue_date' => $issueDate,
                            'id_no' => $idNo,
                            'issuing_authority' => $issuingAuthority,
                            'is_deleted' => 0,
                            'deleted_at' => null,
                            'lgd_district_code' => $lgdDistrictCode,
                            'updated_by' => Auth::id(),
                        ]);
                }
            } else {
                DB::connection($this->conn)->table('dbt_apy.member_other_ids')->insert([
                    'family_member_id' => $memberId,
                    'id_type' => $idType,
                    'id_no' => $idNo,
                    'issue_date' => $issueDate,
                    'issuing_authority' => $issuingAuthority,
                    'lgd_district_code' => $lgdDistrictCode,
                    'is_deleted' => 0,
                    'created_by' => Auth::id(),
                ]);
            }
        }
    }

    private function syncHofCategoryCertificates($hofMemberId, $lgdDistrictCode)
    {
        $casteNo = $this->formData['caste_certificate_no'] ?? '';
        $ewsNo = $this->formData['ews_certificate_no'] ?? '';
        $pvtgNo = $this->formData['pvtg_certificate_no'] ?? '';

        $activeCerts = [];
        if (! empty($casteNo)) {
            $activeCerts['Caste Certificate'] = $casteNo;
        }
        if (! empty($ewsNo)) {
            $activeCerts['EWS Certificate'] = $ewsNo;
        }
        if (! empty($pvtgNo)) {
            $activeCerts['PVTG Certificate'] = $pvtgNo;
        }

        $certTypes = ['Caste Certificate', 'EWS Certificate', 'PVTG Certificate'];

        $existing = DB::connection($this->conn)->table('dbt_apy.member_other_ids')
            ->where('family_member_id', $hofMemberId)
            ->whereIn('id_type', $certTypes)
            ->get()
            ->keyBy('id_type');

        // Soft delete those that are not active/applicable
        $toDelete = array_diff($certTypes, array_keys($activeCerts));
        foreach ($toDelete as $type) {
            if ($existing->has($type)) {
                DB::connection($this->conn)->table('dbt_apy.member_other_ids')
                    ->where('family_member_id', $hofMemberId)
                    ->where('id_type', $type)
                    ->where('lgd_district_code', $lgdDistrictCode)
                    ->update(['is_deleted' => 1, 'deleted_at' => now(), 'updated_by' => Auth::id()]);
            }
        }

        // Restore, Update or Insert active ones
        foreach ($activeCerts as $idType => $idNo) {
            if ($existing->has($idType)) {
                $record = $existing->get($idType);
                if (
                    $record->is_deleted == 1
                    || (string) $record->id_no !== (string) $idNo
                    || (int) $record->lgd_district_code !== (int) $lgdDistrictCode
                ) {
                    DB::connection($this->conn)->table('dbt_apy.member_other_ids')
                        ->where('id', $record->id)
                        ->where('lgd_district_code', $lgdDistrictCode)
                        ->update([
                            'id_no' => $idNo,
                            'is_deleted' => 0,
                            'deleted_at' => null,
                            'lgd_district_code' => $lgdDistrictCode,
                            'updated_by' => Auth::id(),
                        ]);
                }
            } else {
                DB::connection($this->conn)->table('dbt_apy.member_other_ids')->insert([
                    'family_member_id' => $hofMemberId,
                    'id_type' => $idType,
                    'id_no' => $idNo,
                    'lgd_district_code' => $lgdDistrictCode,
                    'is_deleted' => 0,
                    'created_by' => Auth::id(),
                ]);
            }
        }
    }

    public function getDocTypeIdForCardType($cardType)
    {
        switch ($cardType) {
            case 'KCC':
                return 116;
            case 'ARD KCC':
            case 'KCC ARD':
                return 117;
            case 'MJCC':
                return 118;
            case 'Disability Certificate':
                return 119;
            case 'Fisherman Registration Card':
                return 120;
            case 'Student CC':
                return 121;
            case 'Artisan Credit Card':
                return 122;
            default:
                return 114;
        }
    }

    public function getCardTypeForDocTypeId($docTypeId)
    {
        switch ($docTypeId) {
            case 116:
                return 'KCC';
            case 117:
                return 'ARD KCC';
            case 118:
                return 'MJCC';
            case 119:
                return 'Disability Certificate';
            case 120:
                return 'Fisherman Registration Card';
            case 121:
                return 'Student CC';
            case 122:
                return 'Artisan Credit Card';
            default:
                return 'Others';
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

        if ($docTypeId === 114 && strpos($docKey, '_kcc_') !== false) {
            $cardIndex = (int) end($parts);
            $cardType = '';
            if (strpos($docKey, '_member_') !== false) {
                $mIndex = (int) $parts[2];
                $cardType = $this->members[$mIndex]['kcc_cards'][$cardIndex]['type'] ?? '';
            } else {
                $cardType = $this->formData['hof_kcc_cards'][$cardIndex]['type'] ?? '';
            }
            $docTypeId = $this->getDocTypeIdForCardType($cardType);
        }

        return $docTypeId;
    }

    // private function checkAadhaarNameMatch($name, $aadhaar)
    // {
    //     if (empty($aadhaar) || empty($name)) {
    //         return true;
    //     }

    //     $record = DB::connection($this->conn)->table('dbt_apy.family_members')
    //         ->where('aadhaar_no', $aadhaar)
    //         ->where('is_deleted', 0)
    //         ->first();

    //     if (! $record) {
    //         return true;
    //     }

    //     $dbName = $record->member_name ?? '';
    //     if (empty($dbName)) {
    //         return true;
    //     }

    //     $normalizedInputName = strtolower(preg_replace('/\s+/', ' ', trim($name)));
    //     $normalizedDbName = strtolower(preg_replace('/\s+/', ' ', trim($dbName)));

    //     return $normalizedInputName === $normalizedDbName;
    // }

    public function render()
    {
        // Log::info('AnnapurnaYojanaForm rendering', [
        //     'district_id' => $this->formData['district_id'] ?? null,
        //     'activeSection' => $this->activeSection,
        // ]);

        return view('livewire.annapurna-yojana-form');
    }
}

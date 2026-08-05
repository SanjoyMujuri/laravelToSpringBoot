<?php

namespace App\Livewire;

use App\Facades\ZoneDB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AnnapurnaYojanaEnquiryFormEdit extends AnnapurnaYojanaForm
{
    public $editedFields = [];

    public function boot()
    {
        $districtId = null;

        $dIdParam = request()->query('d_id') ?? request()->query('dist_code') ?? request()->query('district_code') ?? request()->query('distCode');
        if ($dIdParam) {
            try {
                $districtId = (int) Crypt::decryptString($dIdParam);
            } catch (\Exception $e) {
                $districtId = (int) $dIdParam;
            }
        }

        if (! $districtId) {
            $districtId = session('annapurna_form_data.district_id')
                ?? ($this->formData['district_id'] ?? null)
                ?? ($this->createdByDistCode ?? null);
        }

        if ($districtId) {
            $this->conn = ZoneDB::getWriteConnection((int) $districtId);
        } else {
            $this->conn = ZoneDB::getWriteConnection(0);
        }
    }

    public function updated($propertyName)
    {
        $this->editedFields[$propertyName] = true;
    }

    public function isMemberClickable($mIndex)
    {
        return true;
    }

    public function isSectionClickable($section)
    {
        return true;
    }

    public function areAllMembersFullyFilled()
    {
        return true;
    }

    public function validateSection($section = null)
    {
        $allRules = $this->getValidationRules($section);
        $filteredRules = [];
        
        foreach ($allRules as $field => $rule) {
            if (isset($this->editedFields[$field])) {
                $filteredRules[$field] = $rule;
            }
        }
        
        if (!empty($filteredRules)) {
            $this->validate($filteredRules);
        }
    }

    protected function validateMember($index)
    {
        // Bypass strict full-member validation when editing
    }

    public function mount($schemeId = 21, $schemeName = 'Annapurna Yojana', $grievanceId = null)
    {
        // Check if the request contains app_id query parameter
        $appIdParam = request()->query('app_id');
        $hasAppId = ! empty($appIdParam);

        if (! $hasAppId) {
            // User clicked the sidebar link directly for a fresh application
            session()->forget([
                'annapurna_form_data',
                'annapurna_members',
                'annapurna_family_id',
                'annapurna_app_id',
                'annapurna_uploaded_documents',
                'annapurna_is_enquiry_editing',
                'annapurna_is_enquiry_editing',
            ]);

            parent::mount($schemeId, $schemeName, $grievanceId);

            return;
        }

        // 1. Check if we have draft editing data stored in session for THIS specific app
        $isDraftEditing = session('annapurna_is_enquiry_editing', false);
        $hasSessionData = session()->has('annapurna_form_data');
        
        $decryptedAppId = null;
        try {
            $decryptedAppId = Crypt::decryptString($appIdParam);
        } catch (\Exception $e) {
             $this->dispatch('toastr', ['type' => 'error', 'message' => $e->getMessage()]);
            // Log::error('Failed to decrypt app_id: '.$e->getMessage());
        }

        // We only restore from session if the session has data AND it belongs to this app
        $sessionAppId = session('annapurna_app_id');
        $shouldRestoreFromSession = $isDraftEditing && $hasSessionData && ($sessionAppId == $decryptedAppId);

        if ($shouldRestoreFromSession) {
            // Backup the draft data from session
            $backupFormData = session('annapurna_form_data');
            $backupMembers = session('annapurna_members');
            $backupFamilyId = session('annapurna_family_id');
            $backupAppId = session('annapurna_app_id');
            $backupUploadedDocuments = session('annapurna_uploaded_documents');

            // 2. Call the parent mount to initialize base lists/structures
            parent::mount($schemeId, $schemeName, $grievanceId);

            // 3. Restore the backup values into component properties
            if (! empty($backupFormData)) {
                $this->formData = array_merge($this->formData, $backupFormData);
            }
            if (! empty($backupMembers)) {
                $this->members = $backupMembers;
            }
            if (! empty($backupFamilyId)) {
                $this->familyId = $backupFamilyId;
            }
            if (! empty($backupAppId)) {
                $this->appId = $backupAppId;
            }
            if (! empty($backupUploadedDocuments)) {
                $this->uploadedDocuments = $backupUploadedDocuments;
            }

            // 4. Pre-load dropdown data (Blocks, Police Stations, GPs) based on loaded address
            $this->loadBlocks();
            $this->loadPoliceStations();
            $this->loadGps();

            // Calculate adult literacy counts based on loaded data
            $this->calculateAdultLiteracyCounts();

            // 5. Restore the session variables that parent::mount() cleared so they remain available for steps
            session([
                'annapurna_form_data' => $this->formData,
                'annapurna_members' => $this->members,
                'annapurna_family_id' => $this->familyId,
                'annapurna_app_id' => $this->appId,
                'annapurna_uploaded_documents' => $this->uploadedDocuments,
                'annapurna_is_enquiry_editing' => true,
            ]);

            // Log::info('AnnapurnaYojanaFormEdit: Restored draft session data successfully.', [
            //     'familyId' => $this->familyId,
            //     'appId' => $this->appId,
            // ]);
        } else {
            // Fallback: Session was forgotten, or doesn't match, or is empty but ?app_id exists in URL
            if ($decryptedAppId) {
                // Initialize base structures first
                parent::mount($schemeId, $schemeName, $grievanceId);

                // Fetch draft data directly from database tables
                $this->loadDraftFromDatabase($decryptedAppId);

                session([
                    'annapurna_form_data' => $this->formData,
                    'annapurna_members' => $this->members,
                    'annapurna_family_id' => $this->familyId,
                    'annapurna_app_id' => $this->appId,
                    'annapurna_uploaded_documents' => $this->uploadedDocuments,
                    'annapurna_is_enquiry_editing' => true,
                ]);
            } else {
                parent::mount($schemeId, $schemeName, $grievanceId);
            }
        }
    }

    protected function loadDraftFromDatabase($appId)
    {
        try {
            $family = DB::connection($this->conn)->table('dbt_apy.families')
                ->where('tmp_application_id', $appId)
                ->first();

            if (! $family) {
                return;
            }

            $familyId = $family->id;

            $formData = [
                // HOF Details
                'hof_name' => '',
                'hof_dob' => '',
                'hof_gender' => '',
                'hof_aadhaar' => '',
                'hof_applying_for_ay' => '',
                'hof_ration_card_id' => '',
                'num_family_members' => $family->total_family_members,
                'contact_no' => '',
                'category' => '',
                'caste_certificate_no' => '',
                'ews_certificate_no' => '',
                'pvtg_certificate_no' => '',
                'hof_physical_disability' => '',
                'hof_physical_disability_percentage' => '',
                'hof_physical_disability_cert_no' => '',

                // Address details
                'state' => 'West Bengal',
                'district_id' => $family->lgd_district_code,
                'rural_urban' => $family->area_type === 'RURAL' ? 2 : ($family->area_type === 'URBAN' ? 1 : ''),
                'blockurban' => $family->area_type === 'URBAN' ? $family->ulb : $family->lgd_block_mc_code,
                'gpward' => $family->lgd_gp_ward_code,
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
                'is_lifting_ration' => $family->lifting_monthly_ration ? 'Yes' : 'No',

                // Assets details (Section C)
                'has_pucca_rooms' => '',
                'owns_land' => '',
                'land_size_decimals' => '',
                'owns_4_wheeler' => '',
                'num_vehicles' => '',
                'vehicles' => [],

                // HOF Assets (Health Insurance)
                'has_health_insurance' => '',
                'health_insurance_type' => '',
                'health_insurance_premium' => '',
                'health_insurance_sum_assured' => '',

                // Income / Profession details (Section D)
                'pays_tax' => '',
                'has_pan_card' => '',
                'hof_pan_name' => '',
                'hof_pan_no' => '',
                'hof_employment_nature' => [],
                'num_literate_adults' => $family->no_of_literate_adults,
                'num_illiterate_adults' => $family->no_of_illiterate_adults,
                'hof_literate_status' => '',
                'hof_highest_qualification' => '',
                'has_constitutional_post' => '',
                'constitutional_post_details' => '',
                'has_pensioner' => '',
                'pensioner_details' => '',
                'has_gst_reg' => '',
                'gstin' => '',
                'total_annual_income' => $family->total_annual_family_income,

                // Other identity documents (Section E)
                'hof_caa_status' => '',
                'hof_caa_app_no' => '',
                'hof_caa_cert_no' => '',

                // HOF Other Credit Cards (KCC, Student CC, etc.)
                'hof_kcc_cards' => [
                    ['type' => '', 'id_no' => '', 'date' => '', 'issuing_authority' => ''],
                ],

                // HOF SIR status
                'hof_sir_status' => '',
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
                'agree_consent' => (bool) $family->is_agreed,
            ];

            // Address Parsing Logic
            $addressData = \App\Helpers\PdfReceiptHelper::parseAddress($family->address ?? '');
            $formData['police_station'] = $addressData['police_station'];
            $formData['post_office'] = $addressData['post_office'];
            $formData['village_town'] = $addressData['village_town'];
            $formData['house_no'] = $addressData['house_no'];
            $formData['pincode'] = $addressData['pincode'];

            // Load HOF details
            $hof = DB::connection($this->conn)->table('dbt_apy.family_members')
                ->where('family_id', $familyId)
                ->where('is_hof', true)
                ->where('is_deleted', 0)
                ->first();

            // Query and load members details
            $dbMembers = DB::connection($this->conn)->table('dbt_apy.family_members')
                ->where('family_id', $familyId)
                ->where('is_hof', false)
                ->where('is_deleted', 0)
                ->orderBy('id', 'asc')
                ->get();

            // Pre-fetch related data for all members to prevent N+1 queries
            $allMembersIds = [];
            if ($hof) {
                $allMembersIds[] = $hof->id;
            }
            if ($dbMembers->count() > 0) {
                $allMembersIds = array_merge($allMembersIds, $dbMembers->pluck('id')->toArray());
            }

            $allEmpNatures = collect();
            $allSchemes = collect();
            $allOtherIds = collect();

            if (!empty($allMembersIds)) {
                $allEmpNatures = DB::connection($this->conn)->table('dbt_apy.member_employment_natures')
                    ->select('family_member_id', 'government_sector', 'private_sector', 'formal_self_employed', 'part_time', 'informal_self_employed', 'migrant_labourer', 'unemployed', 'others')
                    ->where(function ($q) use ($allMembersIds) {
                        $first = true;
                        foreach ($allMembersIds as $mId) {
                            if ($first) {
                                $q->where('family_member_id', $mId);
                                $first = false;
                            } else {
                                $q->orWhere('family_member_id', $mId);
                            }
                        }
                    })
                    ->where('is_deleted', false)
                    ->get()
                    ->keyBy('family_member_id');

                $allSchemes = DB::connection($this->conn)->table('dbt_apy.member_govt_schemes')
                    ->select('family_member_id', 'scheme_name', 'opt_out')
                    ->where(function ($q) use ($allMembersIds) {
                        $first = true;
                        foreach ($allMembersIds as $mId) {
                            if ($first) {
                                $q->where('family_member_id', $mId);
                                $first = false;
                            } else {
                                $q->orWhere('family_member_id', $mId);
                            }
                        }
                    })
                    ->where('is_deleted', 0)
                    ->get()
                    ->groupBy('family_member_id');

                $allOtherIds = DB::connection($this->conn)->table('dbt_apy.member_other_ids')
                    ->select('family_member_id', 'id_type', 'id_no', 'issue_date', 'issuing_authority')
                    ->where(function ($q) use ($allMembersIds) {
                        $first = true;
                        foreach ($allMembersIds as $mId) {
                            if ($first) {
                                $q->where('family_member_id', $mId);
                                $first = false;
                            } else {
                                $q->orWhere('family_member_id', $mId);
                            }
                        }
                    })
                    ->where('is_deleted', 0)
                    ->get()
                    ->groupBy('family_member_id');
            }

            if ($hof) {
                $formData['hof_name'] = $hof->member_name;
                $formData['hof_aadhaar'] = $hof->aadhaar_no;
                $formData['contact_no'] = $hof->mobile_no;
                $formData['hof_dob'] = $hof->date_of_birth;
                $formData['hof_gender'] = $hof->gender;
                $formData['hof_ration_card_id'] = $hof->digital_ration_card_no;
                $formData['ration_card_type'] = $hof->digital_ration_card_type;
                $formData['has_digital_ration_card'] = ($hof->has_digital_ration_card || ! empty($hof->digital_ration_card_no)) ? 'Yes' : 'No';
                $formData['category'] = $hof->social_category;
                $formData['religion'] = $hof->religion;
                $formData['hof_physical_disability'] = $hof->is_disabled ? 'Yes' : 'No';
                $formData['hof_physical_disability_percentage'] = $hof->disability_percentage;
                $formData['hof_physical_disability_cert_no'] = $hof->disability_cert_no;
                $formData['hof_bank_name'] = $hof->bank_name;
                $formData['hof_acc_no'] = $hof->bank_account_no;
                $formData['hof_ifsc'] = $hof->ifsc_code;
                $formData['hof_epic_no'] = $hof->epic_no;
                $formData['hof_assembly_constituency'] = $hof->assembly_constituency_no;
                $formData['hof_part_no'] = $hof->part_no;

                $formData['hof_caa_status'] = $hof->caa_application_status ?: 'Not Applicable';
                $formData['hof_caa_app_no'] = $hof->caa_application_no;
                $formData['hof_caa_cert_no'] = $hof->caa_certificate_no;
                // Map to new UI field: 'Applied' or any truthy caa_status means Yes
                $formData['hof_caa_applied'] = (! empty($hof->caa_application_status) && $hof->caa_application_status !== 'Not Applicable') ? 'Yes' : 'No';

                $formData['hof_sir_status'] = $hof->sir2026tribunal_status ?: 'Not Applicable';
                $formData['hof_sir_case_details'] = $hof->sir2026case_details;
                // Map to new UI field: match DB value, default to empty to force selection
                $formData['hof_sir_tribunal_pending'] = in_array($hof->sir2026tribunal_status, ['Yes', 'No', 'Not Applicable']) ? $hof->sir2026tribunal_status : '';

                $formData['owns_4_wheeler'] = $hof->has_four_wheeler ? 'Yes' : 'No';
                $formData['num_vehicles'] = $hof->vehicle_count;

                if ($hof->vehicle_registration_no && $hof->vehicle_model) {
                    $regs = json_decode($hof->vehicle_registration_no, true) ?: [];
                    $models = json_decode($hof->vehicle_model, true) ?: [];
                    $vehicles = [];
                    for ($v = 0; $v < count($regs); $v++) {
                        $vehicles[] = [
                            'reg_no' => $regs[$v] ?? '',
                            'model' => $models[$v] ?? '',
                        ];
                    }
                    $formData['vehicles'] = $vehicles;
                }

                $formData['has_health_insurance'] = ($hof->has_health_insurance && ! empty($hof->health_insurance_type)) ? 'Yes' : 'No';
                $formData['health_insurance_type'] = $hof->health_insurance_type ?: '';
                $formData['health_insurance_sum_assured'] = $hof->health_insurance_sum_assured;
                $formData['health_insurance_premium'] = $hof->health_insurance_annual_premium;
                $formData['swasthya_sathi_urn'] = $hof->insurance_no ?: '';

                $formData['hof_literate_status'] = ($hof->literacy_status === 'Literate' ? $hof->highest_educational_qualifications : $hof->literacy_status) ?? '';
                $formData['hof_highest_qualification'] = $hof->highest_educational_qualifications ?? '';
                $formData['pays_tax'] = is_null($hof->pays_income_or_professional_tax) ? '' : ($hof->pays_income_or_professional_tax ? 'Yes' : 'No');
                $formData['has_pan_card'] = is_null($hof->has_pan_card) ? '' : ($hof->has_pan_card ? 'Yes' : 'No');
                $formData['hof_pan_no'] = $hof->pan_no;
                $formData['hof_pan_name'] = $hof->pan_name;

                $formData['has_constitutional_post'] = is_null($hof->holds_constitutional_post) ? '' : ($hof->holds_constitutional_post ? 'Yes' : 'No');
                $formData['constitutional_post_details'] = $hof->constitutional_post_member_no;
                $formData['has_gst_reg'] = is_null($hof->is_registered_gst) ? '' : ($hof->is_registered_gst ? 'Yes' : 'No');
                $formData['gstin'] = $hof->gstin;
                $formData['has_pensioner'] = is_null($hof->is_govt_pensioner) ? '' : ($hof->is_govt_pensioner ? 'Yes' : 'No');
                $formData['pensioner_details'] = $hof->govt_pensioner_member_no;

                $formData['hof_applying_for_ay'] = $hof->applying_for_annapurna_bhandar ? 'Yes' : 'No';
                $formData['has_pucca_rooms'] = $hof->has_three_pucca_rooms ? 'Yes' : 'No';
                $formData['owns_land'] = $hof->owns_land ? 'Yes' : 'No';
                $formData['land_size_decimals'] = $hof->landholding_size_decimals;

                // HOF employment nature
                $hofEmp = $allEmpNatures->get($hof->id);
                if ($hofEmp) {
                    $natures = [];
                    if ($hofEmp->government_sector) {
                        $natures[] = 'Government Sector';
                    }
                    if ($hofEmp->private_sector) {
                        $natures[] = 'Salaried in Private';
                    }
                    if ($hofEmp->formal_self_employed) {
                        $natures[] = 'Formal Sector Self-Employed';
                    }
                    if ($hofEmp->part_time) {
                        $natures[] = 'Part-time job';
                    }
                    if ($hofEmp->informal_self_employed) {
                        $natures[] = 'Informal Sector Self-Employed';
                    }
                    if ($hofEmp->migrant_labourer) {
                        $natures[] = 'Migrant Labourer';
                    }
                    if ($hofEmp->unemployed) {
                        $natures[] = 'Unemployed';
                    }
                    if ($hofEmp->others) {
                        $natures[] = 'Others';
                    }
                    $formData['hof_employment_nature'] = $natures;
                }

                // HOF Govt schemes / DBT
                $hofSchemes = $allSchemes->get($hof->id, collect());
                if ($hofSchemes->count() > 0) {
                    $formData['hof_has_dbt_benefits'] = 'Yes';
                    $benefits = [];
                    foreach ($hofSchemes as $scheme) {
                        $benefits[] = [
                            'scheme_name' => $scheme->scheme_name,
                            'opt_out' => (bool) $scheme->opt_out,
                        ];
                    }
                    $formData['hof_dbt_benefits'] = $benefits;
                } else {
                    $formData['hof_has_dbt_benefits'] = 'No';
                }

                // HOF Credit cards and Certificates
                $hofOtherIds = $allOtherIds->get($hof->id, collect());
                if ($hofOtherIds->count() > 0) {
                    $cards = [];
                    foreach ($hofOtherIds as $kcc) {
                        if ($kcc->id_type === 'Caste Certificate') {
                            $formData['caste_certificate_no'] = $kcc->id_no ?? '';
                        } elseif ($kcc->id_type === 'EWS Certificate') {
                            $formData['ews_certificate_no'] = $kcc->id_no ?? '';
                        } elseif ($kcc->id_type === 'PVTG Certificate') {
                            $formData['pvtg_certificate_no'] = $kcc->id_no ?? '';
                        } else {
                            $cardType = $kcc->id_type;
                            if ($cardType === 'Other') {
                                $cardType = 'Others';
                            } elseif ($cardType === 'KCC ARD') {
                                $cardType = 'ARD KCC';
                            }
                            $cards[] = [
                                'type' => $cardType,
                                'id_no' => $kcc->id_no ?? '',
                                'date' => $kcc->issue_date,
                                'issuing_authority' => $kcc->issuing_authority ?? '',
                            ];
                        }
                    }
                    if (! empty($cards)) {
                        $formData['hof_kcc_cards'] = $cards;
                    }
                }
            }

            $members = [];
            foreach ($dbMembers as $index => $dbm) {
                $mStructure = [
                    'id' => $dbm->id,
                    'name' => $dbm->member_name,
                    'dob' => $dbm->date_of_birth,
                    'gender' => $dbm->gender,
                    'relation' => $dbm->relation_with_head_of_family,
                    'aadhaar' => $dbm->aadhaar_no,
                    'religion' => $dbm->religion,
                    'contact_no' => $dbm->mobile_no ?? '',
                    'applying_for_ay' => $dbm->applying_for_annapurna_bhandar ? 'Yes' : 'No',
                    'bank_name' => $dbm->bank_name,
                    'acc_no' => $dbm->bank_account_no,
                    'ifsc' => $dbm->ifsc_code,
                    'epic_no' => $dbm->epic_no,
                    'assembly_constituency' => $dbm->assembly_constituency_no,
                    'part_no' => $dbm->part_no,
                    'physical_disability' => $dbm->is_disabled ? 'Yes' : 'No',
                    'physical_disability_percentage' => $dbm->disability_percentage,
                    'physical_disability_cert_no' => $dbm->disability_cert_no,

                    'member_type' => $dbm->is_child ? 'child' : 'adult',
                    'school_grade' => $dbm->school_grade ?? '',
                    'school_name' => $dbm->school_name ?? '',
                    'school_type' => $dbm->school_type ?? '',
                    'school_type_other' => $dbm->school_type_other ?? '',
                    'vaccination_card_id' => $dbm->vaccination_card_id ?? '',
                    'vaccination_status' => $dbm->vaccination_status ?? '',
                    'vaccination_skip_reason_or_date' => $dbm->vaccination_skip_reason_or_date ?? '',

                    // Section B
                    'has_digital_ration_card' => ($dbm->has_digital_ration_card || ! empty($dbm->digital_ration_card_no)) ? 'Yes' : 'No',
                    'ration_card_no' => $dbm->digital_ration_card_no,
                    'ration_card_type' => $dbm->digital_ration_card_type,
                    'is_lifting_ration' => $dbm->lifting_monthly_ration ? 'Yes' : 'No',

                    // Section C
                    'has_health_insurance' => ($dbm->has_health_insurance && ! empty($dbm->health_insurance_type)) ? 'Yes' : 'No',
                    'health_insurance_type' => $dbm->health_insurance_type ?: '',
                    'health_insurance_premium' => $dbm->health_insurance_annual_premium,
                    'health_insurance_sum_assured' => $dbm->health_insurance_sum_assured,
                    'swasthya_sathi_urn' => $dbm->insurance_no ?: '',

                    // Section D
                    'has_pan_card' => is_null($dbm->has_pan_card) ? '' : ($dbm->has_pan_card ? 'Yes' : 'No'),
                    'pan_name' => $dbm->pan_name,
                    'pan_no' => $dbm->pan_no,
                    'employment_nature' => '',
                    'literate_status' => ($dbm->literacy_status === 'Literate' ? $dbm->highest_educational_qualifications : $dbm->literacy_status) ?? '',
                    'highest_qualification' => $dbm->highest_educational_qualifications ?? '',

                    // Section E — Other docs (new UI field names)
                    'caa_applied' => (! empty($dbm->caa_application_status) && $dbm->caa_application_status !== 'Not Applicable') ? 'Yes' : 'No',
                    'sir_tribunal_pending' => in_array($dbm->sir2026tribunal_status, ['Yes', 'No', 'Not Applicable']) ? $dbm->sir2026tribunal_status : '',
                    // Legacy fields kept for reference
                    'caa_status' => $dbm->caa_application_status ?: 'Not Applicable',
                    'caa_app_no' => $dbm->caa_application_no,
                    'caa_cert_no' => $dbm->caa_certificate_no,
                    'sir_status' => $dbm->sir2026tribunal_status ?: 'Not Applicable',
                    'sir_case_details' => $dbm->sir2026case_details,
                    'kcc_cards' => [
                        ['type' => '', 'id_no' => '', 'date' => '', 'issuing_authority' => ''],
                    ],

                    // Section G
                    'has_dbt_benefits' => '',
                    'dbt_benefits' => [
                        ['scheme_name' => '', 'opt_out' => false],
                    ],
                ];

                // Member employment nature
                $mStructure['employment_nature'] = [];
                $mEmp = $allEmpNatures->get($dbm->id);
                if ($mEmp) {
                    $natures = [];
                    if ($mEmp->government_sector) {
                        $natures[] = 'Government Sector';
                    }
                    if ($mEmp->private_sector) {
                        $natures[] = 'Salaried in Private';
                    }
                    if ($mEmp->formal_self_employed) {
                        $natures[] = 'Formal Sector Self-Employed';
                    }
                    if ($mEmp->part_time) {
                        $natures[] = 'Part-time job';
                    }
                    if ($mEmp->informal_self_employed) {
                        $natures[] = 'Informal Sector Self-Employed';
                    }
                    if ($mEmp->migrant_labourer) {
                        $natures[] = 'Migrant Labourer';
                    }
                    if ($mEmp->unemployed) {
                        $natures[] = 'Unemployed';
                    }
                    if ($mEmp->others) {
                        $natures[] = 'Others';
                    }
                    $mStructure['employment_nature'] = $natures;
                }

                // Member Govt schemes / DBT
                $mSchemes = $allSchemes->get($dbm->id, collect());
                if ($mSchemes->count() > 0) {
                    $mStructure['has_dbt_benefits'] = 'Yes';
                    $benefits = [];
                    foreach ($mSchemes as $scheme) {
                        $benefits[] = [
                            'scheme_name' => $scheme->scheme_name,
                            'opt_out' => (bool) $scheme->opt_out,
                        ];
                    }
                    $mStructure['dbt_benefits'] = $benefits;
                } else {
                    $mStructure['has_dbt_benefits'] = 'No';
                }

                // Member KCC Cards
                $mKccs = $allOtherIds->get($dbm->id, collect());
                if ($mKccs->count() > 0) {
                    $mCards = [];
                    foreach ($mKccs as $mKcc) {
                        $cardType = $mKcc->id_type;
                        if ($cardType === 'Other') {
                            $cardType = 'Others';
                        } elseif ($cardType === 'KCC ARD') {
                            $cardType = 'ARD KCC';
                        }
                        $mCards[] = [
                            'type' => $cardType,
                            'id_no' => $mKcc->id_no ?? '',
                            'date' => $mKcc->issue_date,
                            'issuing_authority' => $mKcc->issuing_authority ?? '',
                        ];
                    }
                    $mStructure['kcc_cards'] = $mCards;
                }

                $members[] = $mStructure;
            }

            // Query and load uploaded documents
            $dbDocs = DB::connection($this->conn)->table('dbt_apy.family_member_documents')
                ->select('family_member_id', 'doc_type_id', 'response_id')
                ->where(function ($q) use ($allMembersIds) {
                    $first = true;
                    foreach ($allMembersIds as $mId) {
                        if ($first) {
                            $q->where('family_member_id', $mId);
                            $first = false;
                        } else {
                            $q->orWhere('family_member_id', $mId);
                        }
                    }
                })
                ->where('is_deleted', 0)
                ->get();

            $uploadedDocuments = [];
            foreach ($dbDocs as $doc) {
                $docKey = '';
                $isKccDoc = (($doc->doc_type_id >= 116 && $doc->doc_type_id <= 122)
                    || ($doc->doc_type_id == 114 && ($formData['category'] ?? '') !== 'PVTG')
                    || ($doc->doc_type_id == 114 && isset($uploadedDocuments['114_hof'])));

                if ($doc->family_member_id === $hof->id) {
                    if ($isKccDoc) {
                        $cardType = $this->getCardTypeForDocTypeId($doc->doc_type_id);
                        $foundIndex = -1;
                        foreach ($formData['hof_kcc_cards'] ?? [] as $ki => $card) {
                            if ($card['type'] === $cardType) {
                                $potentialKey = "114_hof_kcc_{$ki}";
                                if (! isset($uploadedDocuments[$potentialKey])) {
                                    $foundIndex = $ki;
                                    break;
                                }
                            }
                        }
                        if ($foundIndex !== -1) {
                            $docKey = "114_hof_kcc_{$foundIndex}";
                        } else {
                            $docKey = '114_hof_kcc_0';
                        }
                    } else {
                        $docKey = $doc->doc_type_id.'_hof';
                    }
                } else {
                    $mIdx = $dbMembers->search(function ($item) use ($doc) {
                        return $item->id === $doc->family_member_id;
                    });
                    if ($mIdx !== false) {
                        if (($doc->doc_type_id >= 116 && $doc->doc_type_id <= 122) || $doc->doc_type_id == 114) {
                            $cardType = $this->getCardTypeForDocTypeId($doc->doc_type_id);
                            $foundIndex = -1;
                            $memberCards = $members[$mIdx]['kcc_cards'] ?? [];
                            foreach ($memberCards as $ci => $card) {
                                if ($card['type'] === $cardType) {
                                    $potentialKey = "114_member_{$mIdx}_kcc_{$ci}";
                                    if (! isset($uploadedDocuments[$potentialKey])) {
                                        $foundIndex = $ci;
                                        break;
                                    }
                                }
                            }
                            if ($foundIndex !== -1) {
                                $docKey = "114_member_{$mIdx}_kcc_{$foundIndex}";
                            } else {
                                $docKey = "114_member_{$mIdx}_kcc_0";
                            }
                        } else {
                            $docKey = $doc->doc_type_id.'_member_'.$mIdx;
                        }
                    }
                }

                if ($docKey) {
                    $uploadedDocuments[$docKey] = $doc->response_id;
                }
            }

            $this->formData = array_merge($this->formData, $formData);
            $this->members = $members;
            $this->familyId = $familyId;
            $this->appId = $appId;
            $this->uploadedDocuments = $uploadedDocuments;

            // Pre-load dropdown data based on loaded address
            $this->loadBlocks();
            $this->loadPoliceStations();
            $this->loadGps();

            // Calculate adult literacy counts based on loaded data
            $this->calculateAdultLiteracyCounts();

            // Save back to session
            session([
                'annapurna_form_data' => $this->formData,
                'annapurna_members' => $this->members,
                'annapurna_family_id' => $this->familyId,
                'annapurna_app_id' => $this->appId,
                'annapurna_uploaded_documents' => $this->uploadedDocuments,
                'annapurna_is_enquiry_editing' => true,
            ]);
        } catch (\Exception $e) {
             $this->dispatch('toastr', ['type' => 'error', 'message' => $e->getMessage()]);
            // Log::error('Fallback load draft failed inside AnnapurnaYojanaFormEdit: '.$e->getMessage());
        }
    }

    public function saveDraft()
    {
        // 1. Always update role and status to processed immediately when editing starts/saves
        if ($this->familyId) {
            DB::connection($this->conn)->table('dbt_apy.families')->where('id', $this->familyId)->update([
                'application_status' => 'ENQUIRY_PROCESSED',
                'next_level_role_id' => 15,
                'updated_at' => now(),
                'updated_by' => Auth::id()
            ]);
            DB::connection($this->conn)->table('dbt_apy.family_members')->where('family_id', $this->familyId)->update([
                'application_status' => 'ENQUIRY_PROCESSED',
                'next_level_role_id' => 15,
                'updated_at' => now(),
                'updated_by' => Auth::id()
            ]);
        }

        if (empty($this->editedFields)) {
            return;
        }

        $this->preprocessBeforeSave();
        $this->applySelectiveUpdates();

        if ($this->familyId) {
            $this->saveMemberOtherIdsEditModeWithData($this->familyId, $this->formData, $this->members);
            $lgdDistrictCode = ! empty($this->formData['district_id']) ? (int) $this->formData['district_id'] : 0;
            $hof = DB::connection($this->conn)->table('dbt_apy.family_members')
                ->where('family_id', $this->familyId)
                ->where('is_hof', true)
                ->where('is_deleted', 0)
                ->select('id')
                ->first();
            if ($hof) {
                $this->syncMemberEmploymentNatures($hof->id, (array) ($this->formData['hof_employment_nature'] ?? []), $lgdDistrictCode);
                $hofBenefits = (($this->formData['hof_has_dbt_benefits'] ?? 'No') === 'Yes') ? ($this->formData['hof_dbt_benefits'] ?? []) : [];
                $this->syncMemberGovtSchemes($hof->id, $hofBenefits, $lgdDistrictCode);
            }
            if (is_array($this->members)) {
                foreach ($this->members as $member) {
                    $mId = $member['id'] ?? null;
                    if ($mId) {
                        $isChild = (($member['member_type'] ?? 'adult') === 'child');
                        $mEmp = (! $isChild && ! empty($member['employment_nature'])) ? (array) $member['employment_nature'] : [];
                        $this->syncMemberEmploymentNatures($mId, $mEmp, $lgdDistrictCode);
                        $mBenefits = (! $isChild && ($member['has_dbt_benefits'] ?? 'No') === 'Yes') ? ($member['dbt_benefits'] ?? []) : [];
                        $this->syncMemberGovtSchemes($mId, $mBenefits, $lgdDistrictCode);
                    }
                }
            }
        }
        $this->updateLiteracyCountsInDb();
    }

    public function save()
    {
        // For final save, we do exactly the same logic
        $this->saveDraft();
    }

    protected function applySelectiveUpdates()
    {
        $familyUpdates = [];
        $memberUpdates = []; // keyed by member ID or 'hof'

        foreach ($this->editedFields as $field => $isEdited) {
            if (str_starts_with($field, 'formData.')) {
                $key = str_replace('formData.', '', $field);

                if ($key === 'num_family_members') $familyUpdates['total_family_members'] = (int)($this->formData[$key] ?? 1);
                if ($key === 'agree_consent') $familyUpdates['is_agreed'] = (bool)($this->formData[$key] ?? false);
                if ($key === 'district_id') $familyUpdates['lgd_district_code'] = $this->formData[$key] ?? 0;
                
                if (in_array($key, ['rural_urban', 'blockurban'])) {
                    $familyUpdates['area_type'] = ($this->formData['rural_urban'] ?? '') == 2 ? 'RURAL' : (($this->formData['rural_urban'] ?? '') == 1 ? 'URBAN' : null);
                    $familyUpdates['ulb'] = ($this->formData['rural_urban'] ?? '') == 1 ? (int) ($this->formData['blockurban'] ?? 0) : null;
                    $familyUpdates['lgd_block_mc_code'] = (int) ($this->formData['blockurban'] ?? 0);
                }
                if ($key === 'gpward') $familyUpdates['lgd_gp_ward_code'] = (int)($this->formData['gpward'] ?? 0);
                
                if (in_array($key, ['house_no', 'village_town', 'post_office', 'police_station', 'pincode'])) {
                    $familyUpdates['address'] = trim((($this->formData['house_no'] ?? '') ? $this->formData['house_no'] . ', ' : '') . ($this->formData['village_town'] ?? '') . ', P.O. ' . ($this->formData['post_office'] ?? '') . ', P.S. ' . ($this->formData['police_station'] ?? '') . ', PIN ' . ($this->formData['pincode'] ?? ''));
                }

                if ($key === 'has_digital_ration_card') $familyUpdates['has_digital_ration_card'] = (($this->formData['has_digital_ration_card'] ?? '') === 'Yes');
                if ($key === 'hof_ration_card_id') $familyUpdates['ration_card_household_id'] = $this->formData['hof_ration_card_id'] ?? null;
                
                if ($key === 'num_illiterate_adults') $familyUpdates['no_of_illiterate_adults'] = (int)($this->formData['num_illiterate_adults'] ?? 0);
                if ($key === 'num_literate_adults') $familyUpdates['no_of_literate_adults'] = (int)($this->formData['num_literate_adults'] ?? 0);
                if ($key === 'total_annual_income') $familyUpdates['total_annual_family_income'] = (int)($this->formData['total_annual_income'] ?? 0);

                // HOF fields
                $hofMap = [
                    'hof_name' => 'member_name',
                    'hof_dob' => 'dob',
                    'hof_gender' => 'gender',
                    'contact_no' => 'mobile_no',
                    'religion' => 'religion',
                    'category' => 'caste', 
                    'hof_aadhaar' => 'aadhaar_no',
                    'hof_bank_name' => 'bank_name',
                    'hof_acc_no' => 'bank_account_no',
                    'hof_ifsc' => 'bank_ifsc',
                    'hof_epic_no' => 'epic_no',
                    'hof_part_no' => 'part_no',
                    'hof_assembly_constituency' => 'assembly_constituency',
                    'hof_pan_no' => 'pan_no',
                    'hof_highest_qualification' => 'highest_educational_qualifications',
                ];

                if (array_key_exists($key, $hofMap)) {
                    $memberUpdates['hof'][$hofMap[$key]] = $this->formData[$key] ?? null;
                }
                if ($key === 'hof_physical_disability') {
                    $memberUpdates['hof']['physically_challenged'] = (($this->formData['hof_physical_disability'] ?? '') === 'Yes');
                }
                if ($key === 'is_lifting_ration') $memberUpdates['hof']['lifting_monthly_ration'] = (($this->formData['is_lifting_ration'] ?? '') === 'Yes');
                if ($key === 'has_pan_card') $memberUpdates['hof']['has_pan_card'] = (($this->formData['has_pan_card'] ?? '') === 'Yes');
                if ($key === 'hof_literate_status') $memberUpdates['hof']['literacy_status'] = $this->formData['hof_literate_status'] ?? null;
                if ($key === 'has_constitutional_post') $memberUpdates['hof']['holds_constitutional_post'] = (($this->formData['has_constitutional_post'] ?? '') === 'Yes');
                if ($key === 'constitutional_post_details') $memberUpdates['hof']['constitutional_post_member_no'] = $this->formData['constitutional_post_details'] ?? null;
                if ($key === 'has_gst_reg') $memberUpdates['hof']['is_registered_gst'] = (($this->formData['has_gst_reg'] ?? '') === 'Yes');
                if ($key === 'gstin') $memberUpdates['hof']['gstin'] = (($this->formData['has_gst_reg'] ?? '') === 'Yes') ? ($this->formData['gstin'] ?? null) : null;
                if ($key === 'has_pensioner') $memberUpdates['hof']['is_govt_pensioner'] = (($this->formData['has_pensioner'] ?? '') === 'Yes');
                if ($key === 'pensioner_details') $memberUpdates['hof']['govt_pensioner_member_no'] = $this->formData['pensioner_details'] ?? null;

            } elseif (preg_match('/^members\.(\d+)\.(.+)$/', $field, $matches)) {
                $mIndex = (int) $matches[1];
                $key = $matches[2];
                $mId = $this->members[$mIndex]['id'] ?? null;

                if ($mId) {
                    $mMap = [
                        'name' => 'member_name',
                        'dob' => 'dob',
                        'gender' => 'gender',
                        'contact_no' => 'mobile_no',
                        'religion' => 'religion',
                        'caste' => 'caste',
                        'aadhaar' => 'aadhaar_no',
                        'bank_name' => 'bank_name',
                        'acc_no' => 'bank_account_no',
                        'ifsc' => 'bank_ifsc',
                        'epic_no' => 'epic_no',
                        'part_no' => 'part_no',
                        'assembly_constituency' => 'assembly_constituency',
                        'ration_card_no' => 'digital_ration_card_no',
                        'ration_card_type' => 'digital_ration_card_type',
                        'pan_no' => 'pan_no',
                        'highest_qualification' => 'highest_educational_qualifications',
                    ];

                    if (array_key_exists($key, $mMap)) {
                        $memberUpdates[$mId][$mMap[$key]] = $this->members[$mIndex][$key] ?? null;
                    }
                    if ($key === 'physical_disability') {
                        $memberUpdates[$mId]['physically_challenged'] = (($this->members[$mIndex]['physical_disability'] ?? '') === 'Yes');
                    }
                    if ($key === 'is_lifting_ration') $memberUpdates[$mId]['lifting_monthly_ration'] = (($this->members[$mIndex]['is_lifting_ration'] ?? '') === 'Yes');
                    if ($key === 'has_pan_card') $memberUpdates[$mId]['has_pan_card'] = (($this->members[$mIndex]['has_pan_card'] ?? '') === 'Yes');
                    if ($key === 'literate_status') $memberUpdates[$mId]['literacy_status'] = $this->members[$mIndex]['literate_status'] ?? null;
                }
            }
        }

        if (!empty($familyUpdates)) {
            $familyUpdates['updated_at'] = now();
            $familyUpdates['updated_by'] = Auth::id();
            DB::connection($this->conn)->table('dbt_apy.families')->where('id', $this->familyId)->update($familyUpdates);
        }

        foreach ($memberUpdates as $mId => $mUpdates) {
            if (empty($mUpdates)) continue;
            $mUpdates['updated_at'] = now();
            $mUpdates['updated_by'] = Auth::id();

            if ($mId === 'hof') {
                DB::connection($this->conn)->table('dbt_apy.family_members')
                    ->where('family_id', $this->familyId)
                    ->where('is_hof', true)
                    ->update($mUpdates);
            } else {
                DB::connection($this->conn)->table('dbt_apy.family_members')
                    ->where('id', $mId)
                    ->update($mUpdates);
            }
        }
    }

    protected function saveMemberOtherIdsEditModeWithData($familyId, array $formData, array $members)
    {
        $lgdDistrictCode = $formData['district_id'] ? (int) $formData['district_id'] : 0;

        // 1. Save HOF credit cards
        $hof = DB::connection($this->conn)->table('dbt_apy.family_members')
            ->where('family_id', $familyId)
            ->where('is_hof', true)
            ->where('is_deleted', 0)
            ->first();

        if ($hof) {
            $this->syncMemberOtherIdsManually($hof->id, $formData['hof_kcc_cards'] ?? [], $lgdDistrictCode);
            $this->syncHofCategoryCertificatesManually($hof->id, $formData, $lgdDistrictCode);
        }

        // 2. Save members credit cards
        if (is_array($members)) {
            foreach ($members as $index => $member) {
                $isChild = (($member['member_type'] ?? 'adult') === 'child');

                $memberId = $member['id'] ?? null;
                if (! $memberId && ! empty($member['aadhaar'])) {
                    $dbMember = DB::connection($this->conn)->table('dbt_apy.family_members')
                        ->where('family_id', $familyId)
                        ->where('aadhaar_no', $member['aadhaar'])
                        ->where('is_deleted', 0)
                        ->first();
                    if ($dbMember) {
                        $memberId = $dbMember->id;
                    }
                }

                if (! $isChild && $memberId) {
                    $memberKcc = ! empty($member['kcc_cards']) ? $member['kcc_cards'] : [];
                    $this->syncMemberOtherIdsManually($memberId, $memberKcc, $lgdDistrictCode);
                }
            }
        }
    }

    protected function syncMemberOtherIdsManually($memberId, array $kccCards, $lgdDistrictCode)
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
                ->where(function ($q) use ($toDelete) {
                    $first = true;
                    foreach ($toDelete as $type) {
                        if ($first) {
                            $q->where('id_type', $type);
                            $first = false;
                        } else {
                            $q->orWhere('id_type', $type);
                        }
                    }
                })
                ->update([
                    'is_deleted' => 1,
                    'updated_at' => now(),
                    'updated_by' => Auth::id(),
                ]);
        }

        // Restore, Update or Insert active ones
        foreach ($activeCards as $idType => $cardData) {
            $issueDate = $cardData['date'];
            $idNo = $cardData['id_no'];
            $issuingAuthority = $cardData['issuing_authority'];

            if ($existing->has($idType)) {
                $record = $existing->get($idType);
                if ($record->is_deleted == 1
                    || (string) $record->issue_date !== (string) $issueDate
                    || (string) $record->id_no !== (string) $idNo
                    || (string) $record->issuing_authority !== (string) $issuingAuthority
                    || (int) $record->lgd_district_code !== (int) $lgdDistrictCode) {
                    DB::connection($this->conn)->table('dbt_apy.member_other_ids')
                        ->where('id', $record->id)
                        ->update([
                            'issue_date' => $issueDate,
                            'id_no' => $idNo,
                            'issuing_authority' => $issuingAuthority,
                            'is_deleted' => 0,
                            'deleted_at' => null,
                            'lgd_district_code' => $lgdDistrictCode,
                            'updated_at' => now(),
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
                    'updated_at' => now(),
                    'updated_by' => Auth::id(),
                ]);
            }
        }
    }

    protected function syncHofCategoryCertificatesManually($hofMemberId, array $formData, $lgdDistrictCode)
    {
        $casteNo = $formData['caste_certificate_no'] ?? '';
        $ewsNo = $formData['ews_certificate_no'] ?? '';
        $pvtgNo = $formData['pvtg_certificate_no'] ?? '';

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
            ->where(function ($q) use ($certTypes) {
                $first = true;
                foreach ($certTypes as $type) {
                    if ($first) {
                        $q->where('id_type', $type);
                        $first = false;
                    } else {
                        $q->orWhere('id_type', $type);
                    }
                }
            })
            ->get()
            ->keyBy('id_type');

        // Soft delete those that are not active/applicable
        $toDelete = array_diff($certTypes, array_keys($activeCerts));
        foreach ($toDelete as $type) {
            if ($existing->has($type)) {
                DB::connection($this->conn)->table('dbt_apy.member_other_ids')
                    ->where('family_member_id', $hofMemberId)
                    ->where('id_type', $type)
                    ->update([
                        'is_deleted' => 1,
                        'updated_at' => now(),
                        'updated_by' => Auth::id(),
                    ]);
            }
        }

        // Restore, Update or Insert active ones
        foreach ($activeCerts as $idType => $idNo) {
            if ($existing->has($idType)) {
                $record = $existing->get($idType);
                if ($record->is_deleted == 1
                    || (string) $record->id_no !== (string) $idNo
                    || (int) $record->lgd_district_code !== (int) $lgdDistrictCode) {
                    DB::connection($this->conn)->table('dbt_apy.member_other_ids')
                        ->where('id', $record->id)
                        ->update([
                            'id_no' => $idNo,
                            'is_deleted' => 0,
                            'deleted_at' => null,
                            'lgd_district_code' => $lgdDistrictCode,
                            'updated_at' => now(),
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
                    'updated_at' => now(),
                    'updated_by' => Auth::id(),
                ]);
            }
        }
    }

    protected function preprocessBeforeSave()
    {
        // Clear PAN names as they are no longer used
        $this->formData['hof_pan_name'] = '';

        // HOF digital ration card
        if (! empty($this->formData['hof_ration_card_id'])) {
            $this->formData['has_digital_ration_card'] = 'Yes';
        }

        // HOF health insurance
        if (($this->formData['has_health_insurance'] ?? '') !== 'Yes') {
            $this->formData['health_insurance_type'] = 'None';
            $this->formData['health_insurance_premium'] = '';
            $this->formData['health_insurance_sum_assured'] = '';
            $this->formData['swasthya_sathi_urn'] = '';
        } elseif (($this->formData['health_insurance_type'] ?? '') !== 'Government') {
            $this->formData['swasthya_sathi_urn'] = '';
        }

        // Members digital ration card and health insurance
        if (is_array($this->members)) {
            foreach ($this->members as $index => $member) {
                $this->members[$index]['pan_name'] = '';

                if (! empty($member['ration_card_no'])) {
                    $this->members[$index]['has_digital_ration_card'] = 'Yes';
                }
                if (($member['has_health_insurance'] ?? '') !== 'Yes') {
                    $this->members[$index]['health_insurance_type'] = 'No';
                    $this->members[$index]['health_insurance_premium'] = '';
                    $this->members[$index]['health_insurance_sum_assured'] = '';
                    $this->members[$index]['swasthya_sathi_urn'] = '';
                } elseif (($member['health_insurance_type'] ?? '') !== 'Government') {
                    $this->members[$index]['swasthya_sathi_urn'] = '';
                }
            }
        }
    }

    protected function updateLiteracyCountsInDb()
    {
        if ($this->familyId) {
            $numLiterate = isset($this->formData['num_literate_adults']) && $this->formData['num_literate_adults'] !== '' ? (int) $this->formData['num_literate_adults'] : null;
            $numIlliterate = isset($this->formData['num_illiterate_adults']) && $this->formData['num_illiterate_adults'] !== '' ? (int) $this->formData['num_illiterate_adults'] : null;

            DB::connection($this->conn)->table('dbt_apy.families')
                ->where('id', $this->familyId)
                ->update([
                    'no_of_literate_adults' => $numLiterate,
                    'no_of_illiterate_adults' => $numIlliterate,
                    'updated_at' => now(),
                    'updated_by' => Auth::id(),
                ]);
        }
    }

    protected function getValidationRules(?string $section = null): array
    {
        $rules = parent::getValidationRules($section);

        // Intercept and replace checkAadhaarNameMatch with edit-mode aware validation
        foreach ($rules as $key => $ruleSet) {
            if ($key === 'formData.hof_name' || preg_match('/^members\.\d+\.name$/', $key)) {
                if (is_array($ruleSet)) {
                    foreach ($ruleSet as $index => $rule) {
                        if ($rule instanceof \Closure) {
                            if ($key === 'formData.hof_name') {
                                $ruleSet[$index] = function ($attribute, $value, $fail) {
                                    if (! $this->checkAadhaarNameMatchEditMode($value, $this->formData['hof_aadhaar'] ?? '')) {
                                        $fail('HOF name must match the name associated with this Aadhaar in the system.');
                                    }
                                };
                            } else {
                                $ruleSet[$index] = function ($attribute, $value, $fail) {
                                    if (preg_match('/^members\.(\d+)\.name$/', $attribute, $matches)) {
                                        $mIdx = (int) $matches[1];
                                        $member = $this->members[$mIdx] ?? [];
                                        $aadhaar = $member['aadhaar'] ?? '';
                                        if (! $this->checkAadhaarNameMatchEditMode($value, $aadhaar)) {
                                            $fail('Member name must match the name associated with this Aadhaar in the system.');
                                        }
                                    }
                                };
                            }
                        }
                    }
                    $rules[$key] = $ruleSet;
                }
            }
        }

        if (session('annapurna_is_enquiry_editing')) {
            $filteredRules = [];
            foreach ($rules as $key => $rule) {
                if (isset($this->editedFields[$key])) {
                    $filteredRules[$key] = $rule;
                }
            }
            return $filteredRules;
        }

        return $rules;
    }

    public function checkAadhaarNameMatchEditMode($name, $aadhaar)
    {
        if (empty($aadhaar) || empty($name)) {
            return true;
        }

        $query = DB::connection($this->conn)->table('dbt_apy.family_members')
            ->where('aadhaar_no', $aadhaar)
            ->where('is_deleted', 0);
        if ($this->familyId) {
            $query->where('family_id', '!=', $this->familyId);
        }

        $record = $query->first();

        if (! $record) {
            return true;
        }

        $dbName = $record->member_name ?? '';
        if (empty($dbName)) {
            return true;
        }

        $normalizedInputName = strtolower(preg_replace('/\s+/', ' ', trim($name)));
        $normalizedDbName = strtolower(preg_replace('/\s+/', ' ', trim($dbName)));

        return $normalizedInputName === $normalizedDbName;
    }

    public function render()
    {
        // Log::info('AnnapurnaYojanaEnquiryFormEdit rendering', [
        //     'district_id' => $this->formData['district_id'] ?? null,
        //     'activeSection' => $this->activeSection,
        //     'isDraft' => $this->familyId ? true : false,
        // ]);

        return view('livewire.annapurna-yojana-enquiry-form-edit');
    }
}


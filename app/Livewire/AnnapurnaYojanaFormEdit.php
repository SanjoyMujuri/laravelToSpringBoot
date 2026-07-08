<?php

namespace App\Livewire;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AnnapurnaYojanaFormEdit extends AnnapurnaYojanaForm
{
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
                'annapurna_is_draft_editing',
                'annapurna_is_enquiry_editing',
            ]);

            parent::mount($schemeId, $schemeName, $grievanceId);

            return;
        }

        $decryptedAppId = null;
        try {
            $decryptedAppId = Crypt::decryptString($appIdParam);
        } catch (\Exception $e) {
            Log::error('Failed to decrypt app_id: ' . $e->getMessage());
        }

        // 1. Check if we have draft editing data stored in session AND it matches the current app_id
        $isDraftEditing = session('annapurna_is_draft_editing', false);
        $sessionAppId = session('annapurna_app_id');

        if ($isDraftEditing && $sessionAppId === $decryptedAppId) {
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
                'annapurna_is_draft_editing' => true,
            ]);

            Log::info('AnnapurnaYojanaFormEdit: Restored draft session data successfully.', [
                'familyId' => $this->familyId,
                'appId' => $this->appId,
            ]);
        } else {
            // Fallback: Session was forgotten or mismatched, but ?app_id exists in URL
            try {
                // Clear any old session data first since it mismatched
                session()->forget([
                    'annapurna_form_data',
                    'annapurna_members',
                    'annapurna_family_id',
                    'annapurna_app_id',
                    'annapurna_uploaded_documents',
                    'annapurna_is_draft_editing',
                    'annapurna_is_enquiry_editing',
                ]);

                // Initialize base structures first
                parent::mount($schemeId, $schemeName, $grievanceId);

                // Fetch draft data directly from database tables
                $this->loadDraftFromDatabase($decryptedAppId);
            } catch (\Exception $e) {
                Log::error('Failed to decrypt or load fallback draft app_id: ' . $e->getMessage());
                parent::mount($schemeId, $schemeName, $grievanceId);
            }
        }
    }

    protected function loadDraftFromDatabase($appId)
    {
        try {
            // Check for JSON draft first
            $draft = DB::connection($this->conn)->table('drafts_application.application')
                ->where(function ($query) use ($appId) {
                    $query->where('tmp_application_id', $appId);
                    if (is_numeric($appId)) {
                        $query->orWhere('family_id', $appId);
                    }
                })
                ->where('next_level_role_id', 0)
                ->where('is_deleted', 0)
                ->where('is_final', 0)
                ->where('is_hof', true)
                ->first();

            if ($draft) {
                $this->formData = json_decode($draft->family_details, true) ?? [];
                $this->members = json_decode($draft->family_member, true) ?? [];
                $docDetails = json_decode($draft->document_details, true) ?? [];
                $this->uploadedDocuments = $docDetails['uploadedDocuments'] ?? [];
                if (isset($docDetails['activeSection'])) {
                    $this->activeSection = $docDetails['activeSection'];
                }
                if (isset($docDetails['activeMemberIndex'])) {
                    $this->activeMemberIndex = $docDetails['activeMemberIndex'];
                }
                $this->familyId = $draft->family_id;
                $this->appId = $draft->tmp_application_id;

                // Recover family_id from main table if missing (repairs corrupted drafts)
                if (empty($this->familyId)) {
                    $mainFamily = DB::connection($this->conn)->table('dbt_apy.families')
                        ->where('tmp_application_id', $this->appId)
                        ->first();
                    if ($mainFamily) {
                        $this->familyId = $mainFamily->id;
                    }
                }

                $this->loadBlocks();
                $this->loadPoliceStations();
                $this->loadGps();
                $this->calculateAdultLiteracyCounts();

                session([
                    'annapurna_form_data' => $this->formData,
                    'annapurna_members' => $this->members,
                    'annapurna_family_id' => $this->familyId,
                    'annapurna_app_id' => $this->appId,
                    'annapurna_uploaded_documents' => $this->uploadedDocuments,
                    'annapurna_is_draft_editing' => true,
                ]);
                return;
            }

            $family = DB::connection($this->conn)->table('dbt_apy.families')
                ->where(function ($query) use ($appId) {
                    $query->where('tmp_application_id', $appId);
                    if (is_numeric($appId)) {
                        $query->orWhere('id', $appId);
                    }
                })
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
                ->where('lgd_district_code', $this->createdByDistCode)
                ->where('family_id', $familyId)
                ->where('is_hof', true)
                ->where('is_deleted', 0)
                ->select(
                    'id',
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
                    'pan_no',
                    'pan_name'
                )
                ->first();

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
                $formData['hof_bank_name'] = isset($hof->bank_name) ? $hof->bank_name : '';
                $formData['hof_acc_no'] = isset($hof->bank_account_no) ? $hof->bank_account_no : '';
                $formData['hof_ifsc'] = isset($hof->ifsc_code) ? $hof->ifsc_code : '';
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

                $defaultNo = str_contains($family->application_status ?? '', 'REVERTED') ? 'No' : '';

                $formData['owns_4_wheeler'] = is_null($hof->has_four_wheeler) ? $defaultNo : ($hof->has_four_wheeler ? 'Yes' : 'No');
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
                $formData['pays_tax'] = is_null($hof->pays_income_or_professional_tax) ? $defaultNo : ($hof->pays_income_or_professional_tax ? 'Yes' : 'No');
                $formData['has_pan_card'] = is_null($hof->has_pan_card) ? $defaultNo : ($hof->has_pan_card ? 'Yes' : 'No');
                $formData['hof_pan_no'] = $hof->pan_no;
                $formData['hof_pan_name'] = $hof->pan_name;

                $formData['has_constitutional_post'] = is_null($hof->holds_constitutional_post) ? $defaultNo : ($hof->holds_constitutional_post ? 'Yes' : 'No');
                $formData['constitutional_post_details'] = $hof->constitutional_post_member_no;
                $formData['has_gst_reg'] = is_null($hof->is_registered_gst) ? $defaultNo : ($hof->is_registered_gst ? 'Yes' : 'No');
                $formData['gstin'] = $hof->gstin;
                $formData['has_pensioner'] = is_null($hof->is_govt_pensioner) ? $defaultNo : ($hof->is_govt_pensioner ? 'Yes' : 'No');
                $formData['pensioner_details'] = $hof->govt_pensioner_member_no;

                $formData['hof_applying_for_ay'] = is_null($hof->applying_for_annapurna_bhandar) ? $defaultNo : ($hof->applying_for_annapurna_bhandar ? 'Yes' : 'No');
                $formData['has_pucca_rooms'] = is_null($hof->has_three_pucca_rooms) ? $defaultNo : ($hof->has_three_pucca_rooms ? 'Yes' : 'No');
                $formData['owns_land'] = is_null($hof->owns_land) ? $defaultNo : ($hof->owns_land ? 'Yes' : 'No');
                $formData['land_size_decimals'] = $hof->landholding_size_decimals;

                // HOF employment nature
                $hofEmp = DB::connection($this->conn)->table('dbt_apy.member_employment_natures')
                    ->where('family_member_id', $hof->id)
                    ->where('is_deleted', false)
                    ->select('id', 'family_member_id', 'government_sector', 'private_sector', 'unorganized_sector', 'other_employment')
                    ->first();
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
                $hofSchemes = DB::connection($this->conn)->table('dbt_apy.member_govt_schemes')
                    ->where('family_member_id', $hof->id)
                    ->where('is_deleted', 0)
                    ->select('id', 'family_member_id', 'scheme_name', 'opt_out')
                    ->get();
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
                $hofOtherIds = DB::connection($this->conn)->table('dbt_apy.member_other_ids')
                    ->where('family_member_id', $hof->id)
                    ->where('is_deleted', 0)
                    ->select('id', 'family_member_id', 'id_type', 'id_no')
                    ->get();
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

            // Query and load members details
            $dbMembers = DB::connection($this->conn)->table('dbt_apy.family_members')
                ->where('lgd_district_code', $this->createdByDistCode)
                ->where('family_id', $familyId)
                ->where('is_hof', false)
                ->where('is_deleted', 0)
                ->select(
                    'id',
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
                    'pan_no',
                    'pan_name',
                    'relation_with_head_of_family'
                )
                ->orderBy('id', 'asc')
                ->get();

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
                    'has_pan_card' => is_null($dbm->has_pan_card) ? $defaultNo : ($dbm->has_pan_card ? 'Yes' : 'No'),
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
                $mEmp = DB::connection($this->conn)->table('dbt_apy.member_employment_natures')
                    ->where('family_member_id', $dbm->id)
                    ->where('is_deleted', false)
                    ->select('id', 'family_member_id', 'government_sector', 'private_sector', 'unorganized_sector', 'other_employment')
                    ->first();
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
                $mSchemes = DB::connection($this->conn)->table('dbt_apy.member_govt_schemes')
                    ->where('family_member_id', $dbm->id)
                    ->where('is_deleted', 0)
                    ->select('id', 'family_member_id', 'scheme_name', 'opt_out')
                    ->get();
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
                $mKccs = DB::connection($this->conn)->table('dbt_apy.member_other_ids')
                    ->where('family_member_id', $dbm->id)
                    ->where('is_deleted', 0)
                    ->select('id', 'family_member_id', 'id_type', 'id_no')
                    ->get();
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
            $allMembersIds = array_merge([$hof->id], $dbMembers->pluck('id')->toArray());
            $dbDocs = DB::connection($this->conn)->table('dbt_apy.family_member_documents')
                ->select('doc_type_id', 'family_member_id', 'response_id')
                ->where('lgd_district_code', $this->createdByDistCode)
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
                        $docKey = $doc->doc_type_id . '_hof';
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
                            $docKey = $doc->doc_type_id . '_member_' . $mIdx;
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
                'annapurna_is_draft_editing' => true,
            ]);
        } catch (\Exception $e) {
            Log::error('Fallback load draft failed inside AnnapurnaYojanaFormEdit: ' . $e->getMessage());
        }
    }

    public function saveDraft()
    {
        $this->preprocessBeforeSave();

        $this->validateSection($this->activeSection);

        // Don't save draft if completely empty
        if (empty($this->formData['hof_name']) && empty($this->formData['contact_no']) && empty($this->formData['hof_aadhaar'])) {
            return;
        }

        try {
            DB::connection($this->conn)->beginTransaction();

            $lgdDistrictCode = (int) ($this->formData['district_id'] ?? 0);
            $lgdBlockMcCode = (int) ($this->formData['blockurban'] ?? 0);
            $lgdGpWardCode = (int) ($this->formData['gpward'] ?? 0);

            \Illuminate\Support\Facades\Log::info('SAVE DRAFT DEBUG: familyId=' . json_encode($this->familyId) . ' is_numeric=' . (is_numeric($this->familyId)?'true':'false'));
            $draftData = [
                'family_id' => is_numeric($this->familyId) ? $this->familyId : null,
                'tmp_application_id' => $this->appId,
                'lgd_district_code' => $lgdDistrictCode,
                'lgd_block_mc_code' => $lgdBlockMcCode,
                'lgd_gp_ward_code' => $lgdGpWardCode,
                'next_level_role_id' => 0,
                'is_deleted' => false,
                'is_hof' => true,
                'is_final' => false,
                'family_details' => json_encode($this->formData),
                'family_member' => json_encode($this->members),
                'document_details' => json_encode([
                    'uploadedDocuments' => $this->uploadedDocuments,
                    'activeSection' => $this->activeSection,
                    'activeMemberIndex' => $this->activeMemberIndex,
                ]),
                'updated_at' => now(),
                'updated_by' => \Illuminate\Support\Facades\Auth::id(),
            ];

            $draftQuery = DB::connection($this->conn)->table('drafts_application.application');
            if ($this->familyId && is_numeric($this->familyId)) {
                $draftQuery->where('family_id', $this->familyId);
            } else {
                $draftQuery->where('tmp_application_id', $this->appId);
            }

            $existing = (clone $draftQuery)->first();
            if ($existing) {
                $draftQuery->update($draftData);
            } else {
                $draftData['created_at'] = now();
                $draftData['created_by'] = \Illuminate\Support\Facades\Auth::id();
                DB::connection($this->conn)->table('drafts_application.application')->insert($draftData);
            }

            DB::connection($this->conn)->commit();

            session([
                'annapurna_form_data' => $this->formData,
                'annapurna_members' => $this->members,
                'annapurna_family_id' => $this->familyId,
                'annapurna_app_id' => $this->appId,
                'annapurna_uploaded_documents' => $this->uploadedDocuments,
                'annapurna_is_draft_editing' => true,
            ]);

            $this->isDirty = false;
        } catch (\Exception $e) {
            dd($e);
            DB::connection($this->conn)->rollBack();
            Log::error('Draft Save Error in Edit Mode: ' . $e->getMessage());
            $this->dispatch('toastr', [
                'type' => 'error',
                'message' => 'Something went wrong while saving draft.',
            ]);
        } finally {
            $this->dispatch('hideLoader');
        }
    }

    public function save()
    {
        $this->preprocessBeforeSave();

        $familyIdBefore = $this->familyId;
        $formDataBefore = $this->formData;
        $membersBefore = $this->members;

        // Run full validation — zero DB writes on any outstanding errors
        $rules    = $this->getValidationRules(null);
        $messages = $this->getValidationMessages(null);
        try {
            $this->validate([
                'formData.agree_consent' => 'accepted',
            ], [
                'formData.agree_consent.accepted' => 'You must accept the declaration and consent.',
            ]);
            $this->validate($rules, $messages);
        } catch (\Illuminate\Validation\ValidationException $e) {
            $firstError = $e->validator->errors()->first();
            $this->dispatch('toastr', [
                'type'    => 'error',
                'message' => $firstError ?: 'Validation failed. Cannot save.',
            ]);
            $this->showSubmitModal = false;
            $this->dispatch('hideLoader');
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

            $hasDigitalRationCard = (($this->formData['has_digital_ration_card'] ?? '') === 'Yes');
            $rationCardHouseholdId = $hasDigitalRationCard ? ($this->formData['hof_ration_card_id'] ?? null) : null;

            $ownsLand = (($this->formData['owns_land'] ?? '') === 'Yes');
            $landSizeDecimals = ($ownsLand && ! empty($this->formData['land_size_decimals'])) ? (float) $this->formData['land_size_decimals'] : null;

            // Update family details into dbt_apy.families
            $familyData = [
                'total_family_members' => (int) ($this->formData['num_family_members'] ?? 1),
                'is_agreed' => (bool) ($this->formData['agree_consent'] ?? false),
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
                'updated_by' => Auth::id(),
                'ip_address' => request()->ip(),
            ];

            if ($this->familyId && is_numeric($this->familyId)) {
                DB::connection($this->conn)->table('dbt_apy.families')
                    ->where('lgd_district_code', $this->createdByDistCode)
                    ->where('id', $this->familyId)
                    ->update($familyData);
            }

            // Fetch HOF Member ID
            $hofMemberId = null;
            if ($this->familyId && is_numeric($this->familyId)) {
                $hofMemberId = DB::connection($this->conn)
                    ->table('dbt_apy.family_members')
                    ->where('lgd_district_code', $lgdDistrictCode)
                    ->where('family_id', $this->familyId)
                    ->where('is_hof', true)
                    ->where('is_deleted', 0)
                    ->value('id');
            }

            // 6. Identify non-HOF members in DB that need to be soft-deleted
            $currentThreadMemberIds = array_filter(array_column($this->members, 'id'));
            $existingDBCallMemberIds = [];
            if ($this->familyId && is_numeric($this->familyId)) {
                $existingDBCallMemberIds = DB::connection($this->conn)->table('dbt_apy.family_members')
                    ->where('lgd_district_code', $lgdDistrictCode)
                    ->where('family_id', $this->familyId)
                    ->where('is_hof', false)
                    ->where('is_deleted', 0)
                    ->pluck('id')
                    ->toArray();
            }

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
                DB::connection($this->conn)->table('dbt_apy.family_member_documents')
                    ->where('lgd_district_code', $lgdDistrictCode)
                    ->whereIn('family_member_id', $membersToDelete)
                    ->update(['is_deleted' => 1, 'deleted_by' => Auth::id(), 'updated_by' => Auth::id()]);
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
                    'family_id' => is_numeric($this->familyId) ? $this->familyId : null,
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
                    'pays_income_or_professional_tax' => false,
                    'pan_no' => ($isChild || (($member['has_pan_card'] ?? '') !== 'Yes')) ? null : ($member['pan_no'] ?? null),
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
                    $memberData['updated_at'] = now();
                    DB::connection($this->conn)->table('dbt_apy.family_members')
                        ->where('lgd_district_code', $lgdDistrictCode)
                        ->where('id', $memberId)
                        ->update($memberData);
                } else {
                    $memberData['created_by'] = Auth::id();
                    $memberData['created_at'] = now();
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
                
                // Sync Member employment and schemes
                if (!$isChild) {
                    $this->editModeSyncMemberEmploymentNatures($memberId, (array) ($member['employment_nature'] ?? []), $lgdDistrictCode);
                    $memberBenefits = (($member['has_dbt_benefits'] ?? 'No') === 'Yes') ? ($member['dbt_benefits'] ?? []) : [];
                    $this->editModeSyncMemberGovtSchemes($memberId, $memberBenefits, $lgdDistrictCode);
                }
            }

            // Set JSON Draft as final
            $draftUpdateQuery = DB::connection($this->conn)->table('drafts_application.application');
            if ($this->familyId && is_numeric($this->familyId)) {
                $draftUpdateQuery->where('family_id', $this->familyId);
            } else {
                $draftUpdateQuery->where('tmp_application_id', $this->appId);
            }
            $draftUpdateQuery->update(['is_final' => 1, 'updated_at' => now(), 'updated_by' => Auth::id()]);

            DB::connection($this->conn)->commit();
        } catch (\Exception $e) {
            DB::connection($this->conn)->rollBack();
            Log::error('Error applying draft to main tables in Edit Mode: ' . $e->getMessage());
            $this->dispatch('toastr', [
                'type' => 'error',
                'message' => 'Something went wrong while applying draft edits to main tables.',
            ]);
            $this->showSubmitModal = false;
            $this->dispatch('hideLoader');
            throw $e;
        }

        // Fetch old data for audit BEFORE parent updates it
        $oldFamilyForAudit = null;
        $oldMembersForAudit = [];
        if ($familyIdBefore) {
            $oldFamilyForAudit = DB::connection($this->conn)->table('dbt_apy.families')
                ->where('lgd_district_code', $this->createdByDistCode)
                ->where('id', $familyIdBefore)
                ->select([
                    'tmp_application_id',
                    'lgd_district_code',
                    'created_by_dist_code',
                    'created_by_local_body_code',
                    'app_serial',
                    'next_level_role_id',
                    'application_status',
                    'create_mode'
                ])
                ->first();

            $oldMembersForAudit = DB::connection($this->conn)->table('dbt_apy.family_members')
                ->where('lgd_district_code', $this->createdByDistCode)
                ->where('family_id', $familyIdBefore)
                ->where('is_deleted', false)
                ->select(['id', 'family_serial', 'lgd_district_code', 'next_level_role_id', 'application_status'])
                ->get();
        }

        parent::save();

        $familyId = $familyIdBefore ?: $this->familyId;
        if ($familyId) {
            $this->saveMemberOtherIdsEditModeWithData($familyId, $formDataBefore, $membersBefore);

            if (session('annapurna_is_enquiry_editing')) {
                DB::connection($this->conn)->table('dbt_apy.families')
                    ->where('lgd_district_code', $this->createdByDistCode)
                    ->where('id', $familyId)
                    ->update([
                        'application_status' => 'ENQUIRY_PROCESSED',
                        'next_level_role_id' => 15,
                        'updated_at' => now(),
                        'updated_by' => Auth::id()
                    ]);

                DB::connection($this->conn)->table('dbt_apy.family_members')
                    ->where('lgd_district_code', $this->createdByDistCode)
                    ->where('family_id', $familyId)
                    ->update([
                        'application_status' => 'ENQUIRY_PROCESSED',
                        'next_level_role_id' => 15,
                        'updated_at' => now(),
                        'updated_by' => Auth::id()
                    ]);
            } else {
                $family = $oldFamilyForAudit;
                $affectedMembers = $oldMembersForAudit;

                if ($family) {
                    $old_data = $family;

                    // Force update status to SUBMITTED and role to 10 if it was reverted
                    DB::connection($this->conn)->table('dbt_apy.families')
                        ->where('lgd_district_code', $this->createdByDistCode)
                        ->where('id', $familyId)
                        ->where(function ($q) {
                            $q->where('application_status', 'REVERTED')->orWhere('application_status', 'DRAFT');
                        })
                        ->update([
                            'application_status' => 'SUBMITTED',
                            'next_level_role_id' => 10,
                            'updated_at' => now(),
                            'updated_by' => Auth::id()
                        ]);

                    DB::connection($this->conn)->table('dbt_apy.family_members')
                        ->where('lgd_district_code', $this->createdByDistCode)
                        ->where('family_id', $familyId)
                        ->where(function ($q) {
                            $q->where('application_status', 'REVERTED')->orWhere('application_status', 'DRAFT');
                        })
                        ->update([
                            'application_status' => 'SUBMITTED',
                            'next_level_role_id' => 10,
                            'updated_at' => now(),
                            'updated_by' => Auth::id()
                        ]);


                    $memberUpdate = [
                        'application_status' => 'SUBMITTED',
                        'next_level_role_id' => 10,
                        'updated_at' => now(),
                        'updated_by' => Auth::id(),
                        'ip_address' => request()->ip(),
                    ];

                    $insertData = [];
                    foreach ($affectedMembers as $affectedMember) {
                        $memberOldData = $affectedMember;

                        $insertData[] = [
                            'tmp_application_id' => $family->tmp_application_id ?? null,
                            'lgd_district_code' => $affectedMember->lgd_district_code ?? $family->lgd_district_code ?? null,
                            'created_by_dist_code' => $family->created_by_dist_code ?? null,
                            'created_by_local_body_code' => $family->created_by_local_body_code ?? null,
                            'create_mode' => $family->create_mode ?? null,
                            'op_type' => 'SUBMITTED',
                            'user_id' => Auth::id(),
                            'new_data' => json_encode($memberUpdate),
                            'old_data' => json_encode($memberOldData),
                            'remarks' => json_encode(['remark' => 'Application edited by Enquiry Officer']),
                            'ip_address' => request()->ip(),
                            'app_serial' => $family->app_serial ?? null,
                            'family_serial' => $affectedMember->family_serial ?? null,
                            'family_id' => $familyId,
                            'member_id' => $affectedMember->id,
                            'created_at' => now(),
                            'updated_at' => now(),
                            'updated_by' => Auth::id(),
                            'reject_revert_cause_id' => null,
                        ];
                    }



                    if (! empty($insertData)) {
                        DB::connection($this->conn)->table('dbt_apy.accept_reject_info')->insert($insertData);
                    }
                }
            }
        }
        // $this->updateLiteracyCountsInDb();

        $this->dispatch('toastr', [
            'type' => 'success',
            'message' => 'Reverted Application updated successfully.'
        ]);
    }

    // protected function saveMemberOtherIdsEditModeWithData($familyId, array $formData, array $members)
//     {
//         $lgdDistrictCode = $formData['district_id'] ? (int) $formData['district_id'] : 0;
// 
//         // 1. Save HOF credit cards
//         $hof = DB::connection($this->conn)->table('dbt_apy.family_members')
//             ->where('lgd_district_code', $this->createdByDistCode)
//             ->where('family_id', $familyId)
//             ->where('is_hof', true)
//             ->where('is_deleted', 0)
//             ->select('id')
//             ->first();
// 
//         if ($hof) {
//             $this->syncMemberOtherIdsManually($hof->id, $formData['hof_kcc_cards'] ?? [], $lgdDistrictCode);
//             $this->syncHofCategoryCertificatesManually($hof->id, $formData, $lgdDistrictCode);
//         }
// 
//         // 2. Save members credit cards
//         if (is_array($members)) {
//             foreach ($members as $index => $member) {
//                 $isChild = (($member['member_type'] ?? 'adult') === 'child');
// 
//                 $memberId = $member['id'] ?? null;
//                 if (! $memberId && ! empty($member['aadhaar'])) {
//                     $dbMember = DB::connection($this->conn)->table('dbt_apy.family_members')
//                         ->where('family_id', $familyId)
//                         ->where('aadhaar_no', $member['aadhaar'])
//                         ->where('is_deleted', 0)
//                         ->first();
//                     if ($dbMember) {
//                         $memberId = $dbMember->id;
//                     }
//                 }
// 
//                 if (! $isChild && $memberId) {
//                     $memberKcc = ! empty($member['kcc_cards']) ? $member['kcc_cards'] : [];
//                     $this->syncMemberOtherIdsManually($memberId, $memberKcc, $lgdDistrictCode);
//                 }
//             }
//         }
//     }

    // protected function syncMemberOtherIdsManually($memberId, array $kccCards, $lgdDistrictCode)
//     {
//         $activeCards = [];
//         foreach ($kccCards as $card) {
//             if (! empty($card['type']) && $card['type'] !== 'None') {
//                 $dbType = $card['type'] === 'Others' ? 'Other' : $card['type'];
//                 $activeCards[$dbType] = [
//                     'date' => $card['date'] ?? null,
//                     'id_no' => $card['id_no'] ?? null,
//                     'issuing_authority' => $card['issuing_authority'] ?? null,
//                 ];
//             }
//         }
// 
//         $existing = DB::connection($this->conn)->table('dbt_apy.member_other_ids')
//             ->where('family_member_id', $memberId)
//             ->get()
//             ->keyBy('id_type');
// 
//         // Soft delete those in DB but not active in input (excluding category certificates)
//         $certTypes = ['Caste Certificate', 'EWS Certificate', 'PVTG Certificate'];
//         $toDelete = array_diff($existing->keys()->toArray(), array_keys($activeCards));
//         $toDelete = array_diff($toDelete, $certTypes);
// 
//         if (! empty($toDelete)) {
//             DB::connection($this->conn)->table('dbt_apy.member_other_ids')
//                 ->where('family_member_id', $memberId)
//                 ->where(function ($q) use ($toDelete) {
//                     $first = true;
//                     foreach ($toDelete as $type) {
//                         if ($first) {
//                             $q->where('id_type', $type);
//                             $first = false;
//                         } else {
//                             $q->orWhere('id_type', $type);
//                         }
//                     }
//                 })
//                 ->update([
//                     'is_deleted' => 1,
//                     'updated_at' => now(),
//                     'updated_by' => Auth::id(),
//                 ]);
//         }
// 
//         // Restore, Update or Insert active ones
//         foreach ($activeCards as $idType => $cardData) {
//             $issueDate = $cardData['date'];
//             $idNo = $cardData['id_no'];
//             $issuingAuthority = $cardData['issuing_authority'];
// 
//             if ($existing->has($idType)) {
//                 $record = $existing->get($idType);
//                 if (
//                     $record->is_deleted == 1
//                     || (string) $record->issue_date !== (string) $issueDate
//                     || (string) $record->id_no !== (string) $idNo
//                     || (string) $record->issuing_authority !== (string) $issuingAuthority
//                     || (int) $record->lgd_district_code !== (int) $lgdDistrictCode
//                 ) {
//                     DB::connection($this->conn)->table('dbt_apy.member_other_ids')
//                         ->where('id', $record->id)
//                         ->update([
//                             'issue_date' => $issueDate,
//                             'id_no' => $idNo,
//                             'issuing_authority' => $issuingAuthority,
//                             'is_deleted' => 0,
//                             'deleted_at' => null,
//                             'lgd_district_code' => $lgdDistrictCode,
//                             'updated_at' => now(),
//                             'updated_by' => Auth::id(),
//                         ]);
//                 }
//             } else {
//                 DB::connection($this->conn)->table('dbt_apy.member_other_ids')->insert([
//                     'family_member_id' => $memberId,
//                     'id_type' => $idType,
//                     'id_no' => $idNo,
//                     'issue_date' => $issueDate,
//                     'issuing_authority' => $issuingAuthority,
//                     'lgd_district_code' => $lgdDistrictCode,
//                     'is_deleted' => 0,
//                     'updated_at' => now(),
//                     'updated_by' => Auth::id(),
//                 ]);
//             }
//         }
//     }

    // protected function syncHofCategoryCertificatesManually($hofMemberId, array $formData, $lgdDistrictCode)
//     {
//         $category = $formData['category'] ?? '';
//         $casteNo = in_array($category, ['SC', 'ST', 'OBC']) ? ($formData['caste_certificate_no'] ?? '') : '';
//         $ewsNo = ($category === 'EWS' || $category === 'UR-EWS') ? ($formData['ews_certificate_no'] ?? '') : '';
//         $pvtgNo = ($category === 'PVTG') ? ($formData['pvtg_certificate_no'] ?? '') : '';
// 
//         $activeCerts = [];
//         if (! empty($casteNo)) {
//             $activeCerts['Caste Certificate'] = $casteNo;
//         }
//         if (! empty($ewsNo)) {
//             $activeCerts['EWS Certificate'] = $ewsNo;
//         }
//         if (! empty($pvtgNo)) {
//             $activeCerts['PVTG Certificate'] = $pvtgNo;
//         }
// 
//         $certTypes = ['Caste Certificate', 'EWS Certificate', 'PVTG Certificate'];
// 
//         $existing = DB::connection($this->conn)->table('dbt_apy.member_other_ids')
//             ->where('family_member_id', $hofMemberId)
//             ->where(function ($q) use ($certTypes) {
//                 $first = true;
//                 foreach ($certTypes as $type) {
//                     if ($first) {
//                         $q->where('id_type', $type);
//                         $first = false;
//                     } else {
//                         $q->orWhere('id_type', $type);
//                     }
//                 }
//             })
//             ->where('is_deleted', 0)
//             ->get(['id', 'id_type', 'id_no', 'lgd_district_code']);
// 
//         $idsToDelete = [];
//         $rowsToInsert = [];
//         $matchedTypes = [];
// 
//         foreach ($existing as $record) {
//             $type = $record->id_type;
//             $newIdNo = $activeCerts[$type] ?? null;
// 
//             if (!$newIdNo) {
//                 $idsToDelete[] = $record->id;
//             } else {
//                 if (
//                     (string)$record->id_no !== (string)$newIdNo ||
//                     (int)$record->lgd_district_code !== (int)$lgdDistrictCode ||
//                     in_array($type, $matchedTypes)
//                 ) {
//                     $idsToDelete[] = $record->id;
//                 } else {
//                     $matchedTypes[] = $type;
//                 }
//             }
//         }
// 
//         foreach ($activeCerts as $type => $newIdNo) {
//             if (!in_array($type, $matchedTypes)) {
//                 $rowsToInsert[] = [
//                     'family_member_id' => $hofMemberId,
//                     'id_type' => $type,
//                     'id_no' => $newIdNo,
//                     'lgd_district_code' => $lgdDistrictCode,
//                     'is_deleted' => 0,
//                     'updated_at' => now(),
//                     'updated_by' => Auth::id(),
//                 ];
//             }
//         }
// 
//         if (!empty($idsToDelete)) {
//             DB::connection($this->conn)
//                 ->table('dbt_apy.member_other_ids')
//                 ->where(function ($q) use ($idsToDelete) {
//                     $first = true;
//                     foreach ($idsToDelete as $id) {
//                         if ($first) {
//                             $q->where('id', $id);
//                             $first = false;
//                         } else {
//                             $q->orWhere('id', $id);
//                         }
//                     }
//                 })
//                 ->update([
//                     'is_deleted' => 1,
//                     'deleted_at' => now(),
//                     'updated_by' => Auth::id(),
//                 ]);
//         }
// 
//         if (!empty($rowsToInsert)) {
//             DB::connection($this->conn)
//                 ->table('dbt_apy.member_other_ids')
//                 ->insert($rowsToInsert);
//         }
//     }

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

    // protected function updateLiteracyCountsInDb()
//     {
//         if ($this->familyId) {
//             $numLiterate = isset($this->formData['num_literate_adults']) && $this->formData['num_literate_adults'] !== '' ? (int) $this->formData['num_literate_adults'] : null;
//             $numIlliterate = isset($this->formData['num_illiterate_adults']) && $this->formData['num_illiterate_adults'] !== '' ? (int) $this->formData['num_illiterate_adults'] : null;
// 
//             DB::connection($this->conn)->table('dbt_apy.families')
//                 ->where('id', $this->familyId)
//                 ->update([
//                     'no_of_literate_adults' => $numLiterate,
//                     'no_of_illiterate_adults' => $numIlliterate,
//                     'updated_at' => now(),
//                     'updated_by' => Auth::id(),
//                 ]);
//         }
//     }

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

            // Intercept and replace Aadhaar validations to use edit-mode global uniqueness check
            if ($key === 'formData.hof_aadhaar' || preg_match('/^members\.\d+\.aadhaar$/', $key)) {
                if (is_array($ruleSet)) {
                    foreach ($ruleSet as $index => $rule) {
                        if ($rule instanceof \Closure) {
                            $ruleSet[$index] = function ($attribute, $value, $fail) {
                                if (empty($value)) {
                                    return;
                                }
                                if (! preg_match('/^[1-9]\d{11}$/', $value)) {
                                    $fail('Aadhaar must be exactly 12 digits and cannot start with zero.');
                                    return;
                                }
                                if (! \App\Helpers\AadhaarHelper::validate($value)) {
                                    $fail('The Aadhaar number is invalid (checksum validation failed).');
                                }
                                if ($this->checkAadhaarLocalCountEditMode($value) > 1) {
                                    $fail('Duplicate Aadhaar number detected within this family.');
                                }
                                if (! $this->checkAadhaarUniqueGloballyEditMode($value)) {
                                    $fail($this->aadhaarDuplicateMessage ?: 'This Aadhaar number is already registered in the system.');
                                }
                            };
                        }
                    }
                    $rules[$key] = $ruleSet;
                }
            }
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

    public function checkAadhaarLocalCountEditMode($aadhaar)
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

    public function checkAadhaarUniqueGloballyEditMode($aadhaar)
    {
        if (app()->environment('local') || app()->environment('testing')) {
            $this->aadhaarDuplicateMessage = '';
            return true;
        }

        $result = \App\Helpers\AadhaarHelper::checkRevertedDuplicateGlobally($aadhaar);

        if (! $result['status']) {
            if ($this->familyId) {
                $existsInCurrentFamily = false;

                if (!empty($result['duplicate_ids'])) {
                    $existsInCurrentFamily = DB::connection($this->conn)->table('dbt_apy.family_members')
                        ->where('lgd_district_code', $this->createdByDistCode)
                        ->whereIn('id', $result['duplicate_ids'])
                        ->where('family_id', $this->familyId)
                        ->where('is_deleted', 0)
                        ->exists();
                }

                if (!$existsInCurrentFamily) {
                    // Fallback: Check if this Aadhaar is already registered to this specific family
                    $existsInCurrentFamily = DB::connection($this->conn)->table('dbt_apy.family_members')
                        ->where('lgd_district_code', $this->createdByDistCode)
                        ->where('aadhaar_no', $aadhaar)
                        ->where('family_id', $this->familyId)
                        ->where('is_deleted', 0)
                        ->exists();
                }

                if ($existsInCurrentFamily) {
                    $this->aadhaarDuplicateMessage = '';
                    return true;
                }
            }

            $this->aadhaarDuplicateMessage = $result['message'];
            return false;
        }

        $this->aadhaarDuplicateMessage = '';
        return true;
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

        return redirect()->route('reverted-applications');
    }

    public function render()
    {
        Log::info('AnnapurnaYojanaFormEdit rendering', [
            'district_id' => $this->formData['district_id'] ?? null,
            'activeSection' => $this->activeSection,
            'isDraft' => $this->familyId ? true : false,
        ]);

        return view('livewire.annapurna-yojana-form');
    }

    protected function getMasterDataArray($filename, $varName)
    {
        $path = public_path('js/master_data/' . $filename);
        if (! file_exists($path)) return [];
        $content = file_get_contents($path);
        $content = preg_replace('/^\s*const\s+'.$varName.'\s*=\s*/', '', $content);
        $content = preg_replace('/;*\s*$/', '', $content);
        $content = preg_replace('/([a-zA-Z0-9_]+)\s*:/', '"":', $content);
        $content = str_replace("'", '"', $content);
        return json_decode($content, true) ?? [];
    }


    protected function editModeSyncMemberEmploymentNatures($memberId, array $employmentNatures, $lgdDistrictCode)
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
            if (empty($nature)) continue;
            $hasActive = true;
            if ($nature === 'Government Sector') $data['government_sector'] = true;
            elseif ($nature === 'Salaried in Private') $data['private_sector'] = true;
            elseif ($nature === 'Formal Sector Self-Employed') $data['formal_self_employed'] = true;
            elseif ($nature === 'Part-time job') $data['part_time'] = true;
            elseif ($nature === 'Informal Sector Self-Employed') $data['informal_self_employed'] = true;
            elseif ($nature === 'Migrant Labourer') $data['migrant_labourer'] = true;
            elseif ($nature === 'Unemployed') $data['unemployed'] = true;
            elseif ($nature === 'Others' || $nature === 'Housewife') $data['others'] = true;
        }

        if (! $hasActive) {
            $data['is_deleted'] = true;
            $data['deleted_at'] = now();
        }

        $employmentQuery = \Illuminate\Support\Facades\DB::connection($this->conn)
            ->table('dbt_apy.member_employment_natures')
            ->where('lgd_district_code', $lgdDistrictCode)
            ->where('family_member_id', $memberId);
            
        $employmentId = $employmentQuery->value('id');
        
        if ($employmentId) {
            $data['updated_by'] = \Illuminate\Support\Facades\Auth::id();
            \Illuminate\Support\Facades\DB::connection($this->conn)
                ->table('dbt_apy.member_employment_natures')
                ->where('lgd_district_code', $lgdDistrictCode)
                ->where('id', $employmentId)
                ->update($data);
        } else {
            $data['id'] = (string) \Illuminate\Support\Str::uuid();
            $data['family_member_id'] = $memberId;
            $data['created_at'] = now();
            $data['created_by'] = \Illuminate\Support\Facades\Auth::id();
            \Illuminate\Support\Facades\DB::connection($this->conn)
                ->table('dbt_apy.member_employment_natures')
                ->insert($data);
        }
    }

    protected function editModeSyncMemberGovtSchemes($memberId, array $dbtBenefits, $lgdDistrictCode)
    {
        $activeBenefits = [];
        foreach ($dbtBenefits as $benefit) {
            if (! empty($benefit['scheme_name'])) {
                $activeBenefits[$benefit['scheme_name']] = (bool) ($benefit['opt_out'] ?? false);
            }
        }
        
        $existing = \Illuminate\Support\Facades\DB::connection($this->conn)->table('dbt_apy.member_govt_schemes')
            ->where('lgd_district_code', $lgdDistrictCode)
            ->where('family_member_id', $memberId)
            ->select('id', 'scheme_name', 'opt_out', 'is_deleted', 'lgd_district_code')
            ->get()
            ->keyBy('scheme_name');

        $toDelete = array_diff($existing->keys()->toArray(), array_keys($activeBenefits));
        if (! empty($toDelete)) {
            \Illuminate\Support\Facades\DB::connection($this->conn)->table('dbt_apy.member_govt_schemes')
                ->where('family_member_id', $memberId)
                ->where('lgd_district_code', $lgdDistrictCode)
                ->where(function ($q) use ($toDelete) {
                    $first = true;
                    foreach ($toDelete as $scheme) {
                        if ($first) {
                            $q->where('scheme_name', $scheme);
                            $first = false;
                        } else {
                            $q->orWhere('scheme_name', $scheme);
                        }
                    }
                })
                ->update(['is_deleted' => 1, 'deleted_by' => \Illuminate\Support\Facades\Auth::id(), 'deleted_at' => now()]);
        }
        
        foreach ($activeBenefits as $schemeName => $optOut) {
            if ($existing->has($schemeName)) {
                $record = $existing->get($schemeName);
                if ($record->is_deleted == 1 || (bool) $record->opt_out !== (bool) $optOut || (int) $record->lgd_district_code !== (int) $lgdDistrictCode) {
                    \Illuminate\Support\Facades\DB::connection($this->conn)->table('dbt_apy.member_govt_schemes')
                        ->where('lgd_district_code', $lgdDistrictCode)
                        ->where('id', $record->id)
                        ->update([
                            'opt_out' => $optOut,
                            'is_deleted' => 0,
                            'lgd_district_code' => $lgdDistrictCode,
                            'updated_by' => \Illuminate\Support\Facades\Auth::id(),
                        ]);
                }
            } else {
                \Illuminate\Support\Facades\DB::connection($this->conn)->table('dbt_apy.member_govt_schemes')->insert([
                    'family_member_id' => $memberId,
                    'scheme_name' => $schemeName,
                    'opt_out' => $optOut,
                    'lgd_district_code' => $lgdDistrictCode,
                    'is_deleted' => 0,
                    'created_by' => \Illuminate\Support\Facades\Auth::id(),
                    'ip_address' => request()->ip(),
                ]);
            }
        }
    }

}

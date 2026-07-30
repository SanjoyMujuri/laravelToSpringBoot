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

class DraftApplicationsList extends Component
{
    use WithPagination;

    public $search = '';

    public $perPage = 10;

    // Delete Modal State
    public $showDeleteModal = false;

    public $deletingFamilyId = null;

    public $deletingHofName = '';

    // Location names mapping
    public $districtsMap = [];

    public $blocksMap = [];

    public $gpsMap = [];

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

    // public function confirmDelete($familyId, $hofName)
    // {
    //     $this->deletingFamilyId = $familyId;
    //     $this->deletingHofName = $hofName;
    //     $this->showDeleteModal = true;
    // }

    // public function cancelDelete()
    // {
    //     $this->showDeleteModal = false;
    //     $this->deletingFamilyId = null;
    //     $this->deletingHofName = '';
    // }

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
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function editDraft($familyId, $districtId)
    {
        try {
            $this->conn = ZoneDB::getReadConnection($districtId);
            $family = DB::connection($this->conn)->table('dbt_apy.families')
                ->where('lgd_district_code', $districtId)
                ->where('id', $familyId)
                ->select('id', 'tmp_application_id', 'total_family_members', 'is_agreed', 'lgd_district_code', 'lgd_block_mc_code', 'lgd_gp_ward_code', 'address', 'no_of_illiterate_adults', 'no_of_literate_adults', 'total_annual_family_income', 'area_type', 'ulb', 'lifting_monthly_ration')
                ->first();

            if (! $family) {
                $this->dispatch('hideloader');
                $this->dispatch('toastr', [
                    'type' => 'error',
                    'message' => 'Draft application not found.',
                ]);

                return;
            }

            $appId = $family->tmp_application_id;

            // Parse address string back into components
            $addressData = \App\Helpers\PdfReceiptHelper::parseAddress($family->address ?? '');
            $policeStation = $addressData['police_station'];
            $postOffice = $addressData['post_office'];
            $villageTown = $addressData['village_town'];
            $houseNo = $addressData['house_no'];
            $pincode = $addressData['pincode'];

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
                'police_station' => $policeStation,
                'post_office' => $postOffice,
                'village_town' => $villageTown,
                'house_no' => $houseNo,
                'pincode' => $pincode,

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

            // Load HOF details
            $hof = DB::connection($this->conn)->table('dbt_apy.family_members')
                ->where('lgd_district_code', $districtId)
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
                    'has_pan_card'
                )
                ->first();

            // Bulk load all members first to optimize queries
            $dbMembers = DB::connection($this->conn)->table('dbt_apy.family_members')
                ->where('lgd_district_code', $districtId)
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
                    'relation_with_head_of_family'
                )
                ->orderBy('id', 'asc')
                ->get();

            $allMembersIds = $dbMembers->pluck('id')->toArray();
            if ($hof) {
                $allMembersIds[] = $hof->id;
            }

            $allEmpNatures = DB::connection($this->conn)->table('dbt_apy.member_employment_natures')
                ->where('lgd_district_code', $districtId)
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
                ->select('family_member_id')
                ->get()->keyBy('family_member_id');

            $allGovtSchemes = DB::connection($this->conn)->table('dbt_apy.member_govt_schemes')
                ->where('lgd_district_code', $districtId)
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
                ->select('family_member_id', 'scheme_name', 'opt_out')
                ->get()->groupBy('family_member_id');

            $allOtherIds = DB::connection($this->conn)->table('dbt_apy.member_other_ids')
                ->where('lgd_district_code', $districtId)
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
                ->select('family_member_id', 'id_type', 'id_no', 'issue_date', 'issuing_authority')
                ->get()->groupBy('family_member_id');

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
                // Map to new UI field
                $formData['hof_caa_applied'] = (! empty($hof->caa_application_status) && $hof->caa_application_status !== 'Not Applicable') ? 'Yes' : 'No';

                $formData['hof_sir_status'] = $hof->sir2026tribunal_status ?: 'Not Applicable';
                $formData['hof_sir_case_details'] = $hof->sir2026case_details;
                // Map to new UI field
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
                $formData['pays_tax'] = is_null($hof->pays_income_or_professional_tax ?? null) ? '' : ($hof->pays_income_or_professional_tax ? 'Yes' : 'No');
                $formData['has_pan_card'] = is_null($hof->has_pan_card ?? null) ? '' : ($hof->has_pan_card ? 'Yes' : 'No');
                $formData['hof_pan_no'] = $hof->pan_no ?? '';
                $formData['hof_pan_name'] = $hof->pan_name ?? '';

                $formData['has_constitutional_post'] = is_null($hof->holds_constitutional_post ?? null) ? '' : ($hof->holds_constitutional_post ? 'Yes' : 'No');
                $formData['constitutional_post_details'] = $hof->constitutional_post_member_no ?? '';
                $formData['has_gst_reg'] = is_null($hof->is_registered_gst ?? null) ? '' : ($hof->is_registered_gst ? 'Yes' : 'No');
                $formData['gstin'] = $hof->gstin ?? '';
                $formData['has_pensioner'] = is_null($hof->is_govt_pensioner ?? null) ? '' : ($hof->is_govt_pensioner ? 'Yes' : 'No');
                $formData['pensioner_details'] = $hof->govt_pensioner_member_no ?? '';

                $formData['hof_applying_for_ay'] = ($hof->applying_for_annapurna_bhandar ?? false) ? 'Yes' : 'No';
                $formData['has_pucca_rooms'] = ($hof->has_three_pucca_rooms ?? false) ? 'Yes' : 'No';
                $formData['owns_land'] = ($hof->owns_land ?? false) ? 'Yes' : 'No';
                $formData['land_size_decimals'] = $hof->landholding_size_decimals ?? '';

                // HOF employment nature
                $hofEmp = DB::connection($this->conn)->table('dbt_apy.member_employment_natures')
                    ->where('lgd_district_code', $districtId)
                    ->where('family_member_id', $hof->id)
                    ->where('is_deleted', false)
                    ->select('id', 'family_member_id',)
                    ->first();
                if ($hofEmp) {
                    $natures = [];
                    if ($hofEmp->government_sector ?? false) {
                        $natures[] = 'Government Sector';
                    }
                    if ($hofEmp->private_sector ?? false) {
                        $natures[] = 'Salaried in Private';
                    }
                    if ($hofEmp->formal_self_employed ?? false) {
                        $natures[] = 'Formal Sector Self-Employed';
                    }
                    if ($hofEmp->part_time ?? false) {
                        $natures[] = 'Part-time job';
                    }
                    if ($hofEmp->informal_self_employed ?? false) {
                        $natures[] = 'Informal Sector Self-Employed';
                    }
                    if ($hofEmp->migrant_labourer ?? false) {
                        $natures[] = 'Migrant Labourer';
                    }
                    if ($hofEmp->unemployed ?? false) {
                        $natures[] = 'Unemployed';
                    }
                    if ($hofEmp->others ?? false) {
                        $natures[] = 'Others';
                    }
                    $formData['hof_employment_nature'] = $natures;
                }

                // HOF Govt schemes / DBT
                $hofSchemes = DB::connection($this->conn)->table('dbt_apy.member_govt_schemes')
                    ->where('lgd_district_code', $districtId)
                    ->where('family_member_id', $hof->id)
                    ->where('is_deleted', 0)
                    ->select('id', 'family_member_id', 'scheme_name', 'opt_out')
                    ->get();
                if ($hofSchemes->count() > 0) {
                    $formData['hof_has_dbt_benefits'] = 'Yes';
                    $benefits = [];
                    foreach ($hofSchemes as $scheme) {
                        $benefits[] = [
                            'scheme_name' => $scheme->scheme_name ?? '',
                            'opt_out' => (bool) ($scheme->opt_out ?? false),
                        ];
                    }
                    $formData['hof_dbt_benefits'] = $benefits;
                } else {
                    $formData['hof_has_dbt_benefits'] = 'No';
                }

                // HOF Credit cards and Certificates
                $hofOtherIds = DB::connection($this->conn)->table('dbt_apy.member_other_ids')
                    ->where('lgd_district_code', $districtId)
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
                ->where('lgd_district_code', $districtId)
                ->where('family_id', $familyId)
                ->where('is_hof', false)
                ->where('is_deleted', 0)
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
                    'pan_name' => $dbm->pan_name ?? '',
                    'pan_no' => $dbm->pan_no ?? '',
                    'employment_nature' => '',
                    'literate_status' => ($dbm->literacy_status === 'Literate' ? $dbm->highest_educational_qualifications : $dbm->literacy_status) ?? '',
                    'highest_qualification' => $dbm->highest_educational_qualifications ?? '',

                    // Section E — Other docs (new UI field names)
                    'caa_applied' => (! empty($dbm->caa_application_status) && $dbm->caa_application_status !== 'Not Applicable') ? 'Yes' : 'No',
                    'sir_tribunal_pending' => in_array($dbm->sir2026tribunal_status, ['Yes', 'No', 'Not Applicable']) ? $dbm->sir2026tribunal_status : '',
                    // Legacy
                    'caa_status' => $dbm->caa_application_status ?: 'Not Applicable',
                    'caa_app_no' => $dbm->caa_application_no,
                    'caa_cert_no' => $dbm->caa_certificate_no,
                    'kcc_cards' => [
                        ['type' => '', 'id_no' => '', 'date' => '', 'issuing_authority' => ''],
                    ],
                    'sir_status' => $dbm->sir2026tribunal_status ?: 'Not Applicable',
                    'sir_case_details' => $dbm->sir2026case_details,

                    // Section G
                    'has_dbt_benefits' => '',
                    'dbt_benefits' => [
                        ['scheme_name' => '', 'opt_out' => false],
                    ],
                ];

                // Member employment nature
                $mStructure['employment_nature'] = [];
                $mEmp = DB::connection($this->conn)->table('dbt_apy.member_employment_natures')
                    ->where('lgd_district_code', $districtId)
                    ->where('family_member_id', $dbm->id)
                    ->where('is_deleted', false)
                    ->select('id', 'family_member_id')
                    ->first();
                if ($mEmp) {
                    $natures = [];
                    if ($mEmp->government_sector ?? false) {
                        $natures[] = 'Government Sector';
                    }
                    if ($mEmp->private_sector ?? false) {
                        $natures[] = 'Salaried in Private';
                    }
                    if ($mEmp->formal_self_employed ?? false) {
                        $natures[] = 'Formal Sector Self-Employed';
                    }
                    if ($mEmp->part_time ?? false) {
                        $natures[] = 'Part-time job';
                    }
                    if ($mEmp->informal_self_employed ?? false) {
                        $natures[] = 'Informal Sector Self-Employed';
                    }
                    if ($mEmp->migrant_labourer ?? false) {
                        $natures[] = 'Migrant Labourer';
                    }
                    if ($mEmp->unemployed ?? false) {
                        $natures[] = 'Unemployed';
                    }
                    if ($mEmp->others ?? false) {
                        $natures[] = 'Others';
                    }
                    $mStructure['employment_nature'] = $natures;
                }

                // Member Govt schemes / DBT
                $mSchemes = DB::connection($this->conn)->table('dbt_apy.member_govt_schemes')
                    ->where('lgd_district_code', $districtId)
                    ->where('family_member_id', $dbm->id)
                    ->where('is_deleted', 0)
                    ->select('id', 'family_member_id')
                    ->get();
                if ($mSchemes->count() > 0) {
                    $mStructure['has_dbt_benefits'] = 'Yes';
                    $benefits = [];
                    foreach ($mSchemes as $scheme) {
                        $benefits[] = [
                            'scheme_name' => $scheme->scheme_name ?? '',
                            'opt_out' => (bool) ($scheme->opt_out ?? false),
                        ];
                    }
                    $mStructure['dbt_benefits'] = $benefits;
                } else {
                    $mStructure['has_dbt_benefits'] = 'No';
                }

                // Member KCC Cards
                $mKccs = DB::connection($this->conn)->table('dbt_apy.member_other_ids')
                    ->where('lgd_district_code', $districtId)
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
                ->where('lgd_district_code', $districtId)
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
                ->select('doc_type_id', 'family_member_id', 'response_id')
                ->get();

            $getCardType = function ($docTypeId) {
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
            };

            $uploadedDocuments = [];
            foreach ($dbDocs as $doc) {
                $docKey = '';
                $isKccDoc = (($doc->doc_type_id >= 116 && $doc->doc_type_id <= 122)
                    || ($doc->doc_type_id == 114 && ($formData['category'] ?? '') !== 'PVTG')
                    || ($doc->doc_type_id == 114 && isset($uploadedDocuments['114_hof'])));

                if ($doc->family_member_id === $hof->id) {
                    if ($isKccDoc) {
                        $cardType = $getCardType($doc->doc_type_id);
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
                            $cardType = $getCardType($doc->doc_type_id);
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

            // Re-store session data for the form component to read upon mounting
            session([
                'annapurna_form_data' => $formData,
                'annapurna_members' => $members,
                'annapurna_family_id' => $familyId,
                'annapurna_app_id' => $appId,
                'annapurna_uploaded_documents' => $uploadedDocuments,
                'annapurna_is_draft_editing' => true,
            ]);

            $dId = $formData['district_id'] ?? '';
            return redirect()->to(route('form-edit') . '?app_id=' . urlencode(Crypt::encryptString($appId)) . '&d_id=' . urlencode(Crypt::encryptString($dId)));
        } catch (\Exception $e) {
            dd($e);
            $this->dispatch('hideloader');
            $this->dispatch('toastr', [
                'type' => 'error',
                'message' => 'Failed to load draft data.',
            ]);
        }
    }

    public function deleteDraft()
    {
        if (! $this->deletingFamilyId) {
            return;
        }
        $familyId = $this->deletingFamilyId;
        try {
            $writeConn = ZoneDB::getWriteConnection();
            DB::connection($writeConn)->beginTransaction();

            $family = DB::connection($writeConn)->table('dbt_apy.families')
                ->where('id', $familyId)
                ->where('application_status', 'DRAFT')
                ->where(DB::raw('COALESCE(next_level_role_id, 0)'), '=', 0)
                ->first();

            if ($family) {
                // Soft delete related structures
                $memberIds = DB::connection($writeConn)->table('dbt_apy.family_members')
                    ->where('lgd_district_code', $family->lgd_district_code)
                    ->where('family_id', $familyId)
                    ->pluck('id')
                    ->toArray();

                if (! empty($memberIds)) {
                    DB::connection($writeConn)->table('dbt_apy.member_employment_natures')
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
                        })
                        ->update(['is_deleted' => 1, 'deleted_at' => now()]);

                    DB::connection($writeConn)->table('dbt_apy.member_govt_schemes')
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
                        })
                        ->update(['is_deleted' => 1, 'deleted_at' => now()]);

                    DB::connection($writeConn)->table('dbt_apy.member_other_ids')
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
                        })
                        ->update(['is_deleted' => 1, 'deleted_at' => now()]);

                    DB::connection($writeConn)->table('dbt_apy.family_members')
                        ->where('lgd_district_code', $family->lgd_district_code)
                        ->where(function ($q) use ($memberIds) {
                            $first = true;
                            foreach ($memberIds as $id) {
                                if ($first) {
                                    $q->where('id', $id);
                                    $first = false;
                                } else {
                                    $q->orWhere('id', $id);
                                }
                            }
                        })
                        ->update(['is_deleted' => 1, 'deleted_at' => now()]);
                }

                // Soft delete the family
                DB::connection($writeConn)->table('dbt_apy.families')
                    ->where('id', $familyId)
                    ->update([
                        'application_status' => 'DELETED',
                        'updated_at' => now(),
                    ]);

                DB::connection($writeConn)->commit();

                $this->dispatch('toastr', [
                    'type' => 'success',
                    'message' => 'Draft application deleted successfully.',
                ]);
            }
            $this->cancelDelete();
        } catch (\Exception $e) {
            DB::connection($writeConn)->rollBack();
            Log::error('Error deleting draft family ID ' . $familyId . ': ' . $e->getMessage());
            $this->dispatch('toastr', [
                'type' => 'error',
                'message' => 'Failed to delete draft application.',
            ]);
            $this->cancelDelete();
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
            $searchValue = trim($this->search);
            $length = strlen($searchValue);

            if ($length === 10 && is_numeric($searchValue)) {
                $whereCon .= " and fm.mobile_no = '" . addslashes($searchValue) . "'";
            } elseif ($length === 12 && is_numeric($searchValue)) {
                $whereCon .= " and trim(fm.aadhaar_no) = '" . addslashes(trim($searchValue)) . "'";
            } else {
                $searchTerm = strtolower($searchValue);
                $whereCon .= " and LOWER(fm.member_name) LIKE '%" . addslashes($searchTerm) . "%'";
            }
        }

        if (! empty($this->createMode)) {
            $mode = strtolower(trim($this->createMode));
            if ($mode === 'o') {
                $whereCon .= " and f.create_mode = 'o'";
            }
            // elseif ($mode === 'c') {
            //     $whereCon .= " and (f.create_mode = 'C' or f.create_mode = 'c')";
            // }
        }
        // Filter applications where any family member's Aadhaar number has next_level_role_id <> 0
        $whereCon .= " and EXISTS (SELECT 1 FROM dbt_apy.family_members fm_sub INNER JOIN dbt_apy.family_members fm_chk ON trim(fm_chk.aadhaar_no) = trim(fm_sub.aadhaar_no) WHERE fm_sub.family_id = f.id AND fm_sub.is_deleted = false AND fm_sub.aadhaar_no IS NOT NULL AND trim(fm_sub.aadhaar_no) <> '' AND fm_chk.is_deleted = false AND COALESCE(fm_chk.next_level_role_id, 0) <> 0)";

        $baseSql = 'SELECT f.id as family_id, f.created_by_dist_code, f.tmp_application_id as application_id, f.created_at, f.updated_at, f.lgd_district_code, f.lgd_block_mc_code, f.lgd_gp_ward_code, fm.member_name as hof_name, fm.mobile_no as contact_no, fm.aadhaar_no as hof_aadhaar from dbt_apy.families as f inner join dbt_apy.family_members as fm on fm.family_id = f.id where fm.is_hof = true and fm.is_deleted = false  and f.next_level_role_id = 0 ' . $whereCon . '';

        // Count for pagination
        $countSql = 'SELECT COUNT(1) as total FROM dbt_apy.families as f inner join dbt_apy.family_members as fm on fm.family_id = f.id where fm.is_hof = true and fm.is_deleted = false  and f.next_level_role_id = 0 ' . $whereCon . '';
        $totalResult = DB::connection($this->conn)->select($countSql);
        $total = $totalResult[0]->total ?? 0;

        // Paginated results
        $page = method_exists($this, 'getPage') ? $this->getPage() : ($this->page ?? 1);
        $perPage = $this->perPage;
        $offset = ($page - 1) * $perPage;

        $sql = $baseSql . " ORDER BY f.created_at ASC LIMIT $perPage OFFSET $offset";
        $items = DB::connection($this->conn)->select($sql);

        $drafts = new LengthAwarePaginator(
            $items,
            $total,
            $perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );

        return view('livewire.process-application.draft-applications-list', [
            'drafts' => $drafts,
        ]);
    }
}

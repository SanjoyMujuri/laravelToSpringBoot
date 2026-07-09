<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * DraftDataComparisonService
 *
 * Fetches the OLD application data stored in ofc_draft.draft_data_edit
 * and the CURRENT (new) application data from the dbt_apy partition tables,
 * then returns both as structured arrays for comparison in the blade view.
 *
 * Usage (in a Livewire component or controller):
 *
 *   $service = new DraftDataComparisonService();
 *   $result  = $service->getComparisonData(
 *       familyId:         $family->id,
 *       tmpApplicationId: $family->tmp_application_id,
 *       lgdDistrictCode:  $family->lgd_district_code,
 *       connection:       'pgsql_annapurna'   // optional, defaults to 'pgsql_annapurna'
 *   );
 *
 *   $result = [
 *       'old_data'   => array|null,   // decoded JSON from ofc_draft.draft_data_edit.old_data
 *       'new_data'   => array|null,   // built from live dbt_apy tables
 *       'draft_meta' => object|null,  // full draft row (status, remarks, created_by, …)
 *       'found'      => bool,         // false when no draft record exists for this application
 *   ]
 */
class DraftDataComparisonService
{
    // -------------------------------------------------------------------------
    // Table constants – dbt_apy tables are partitioned on lgd_district_code
    // -------------------------------------------------------------------------
    private const TBL_FAMILIES = 'dbt_apy.families';
    private const TBL_FAMILY_MEMBERS = 'dbt_apy.family_members';
    private const TBL_MEMBER_OTHER_IDS = 'dbt_apy.member_other_ids';
    private const TBL_MEMBER_GOV_SCHEME = 'dbt_apy.member_govt_schemes';
    private const TBL_MEMBER_EMPLOYMENT = 'dbt_apy.member_employment_natures';
    private const TBL_DRAFT = 'ofc_draft.draft_data_edit';

    // -------------------------------------------------------------------------

    /**
     * Main entry point.
     *
     * @param  int|string  $familyId          families.id
     * @param  string      $tmpApplicationId  families.tmp_application_id (UUID)
     * @param  int|string  $lgdDistrictCode   families.lgd_district_code (partition key)
     * @param  string      $connection        Laravel DB connection name
     *
     * @return array{
     *     old_data:   array|null,
     *     new_data:   array|null,
     *     draft_meta: object|null,
     *     found:      bool
     * }
     */
    public function getComparisonData(
        int|string $familyId,
        string $tmpApplicationId,
        int|string $lgdDistrictCode,
        string $connection = 'pgsql_annapurna'
    ): array {
        // 1. Pull the draft record (contains old_data JSONB column)
        $draft = $this->fetchDraftRecord($tmpApplicationId, $lgdDistrictCode, $connection);

        if (!$draft) {
            return [
                'old_data' => null,
                'new_data' => null,
                'draft_meta' => null,
                'found' => false,
            ];
        }

        // 2. Decode old_data (the PostgreSQL driver returns JSONB as a plain string)
        $oldData = $this->decodeJson($draft->old_data);

        // 3. Build current (new) data from live tables
        $newData = $this->fetchCurrentData(
            $familyId,
            $tmpApplicationId,
            $lgdDistrictCode,
            $connection
        );

        return [
            'old_data' => $oldData,
            'new_data' => $newData,
            'draft_meta' => $draft,
            'found' => true,
        ];
    }

    // -------------------------------------------------------------------------
    // Private helpers
    // -------------------------------------------------------------------------

    /**
     * Fetch the single draft row for this application.
     * If multiple rows exist (re-edits), the latest one is returned.
     */
    private function fetchDraftRecord(
        string $tmpApplicationId,
        int|string $lgdDistrictCode,
        string $connection
    ): ?object {
        $draft = DB::connection($connection)
            ->table(self::TBL_DRAFT)
            ->where('tmp_app_id', $tmpApplicationId)
            ->where('lgd_district_code', $lgdDistrictCode)
            ->orderByDesc('created_at')
            ->first();

        if ($draft && $draft->created_by) {
            $user = User::where('id', $draft->created_by)->first(['name', 'designation']);
            if ($user) {
                $draft->editor_username = $user->name;
                $draft->editor_designation = $user->designation;
            }
        }

        return $draft;
    }

    /**
     * Build the current application snapshot from live dbt_apy tables.
     * Mirrors the jsonb_build_object query provided in the requirement,
     * using parameterised queries to keep it safe and partition-aware.
     *
     * Returns a PHP array or null when the family row no longer exists.
     */
    private function fetchCurrentData(
        int|string $familyId,
        string $tmpApplicationId,
        int|string $lgdDistrictCode,
        string $connection
    ): ?array {
        // ── 1. Fetch the family row ──────────────────────────────────────────
        $family = DB::connection($connection)
            ->table(self::TBL_FAMILIES . ' as f')
            ->where('f.id', $familyId)
            ->where('f.lgd_district_code', $lgdDistrictCode)
            ->where('f.tmp_application_id', $tmpApplicationId)
            ->where('f.is_deleted', false)
            ->first();

        if (!$family) {
            return null;
        }

        // ── 2. Fetch all active members for this family ──────────────────────
        $members = DB::connection($connection)
            ->table(self::TBL_FAMILY_MEMBERS . ' as fm')
            ->where('fm.family_id', $familyId)
            ->where('fm.lgd_district_code', $lgdDistrictCode)
            ->where('fm.is_deleted', false)
            ->orderByDesc('fm.is_hof')
            ->orderBy('fm.id')
            ->get();

        $memberIds = $members->pluck('id')->toArray();

        // ── 3. Batch-load sub-entities (avoids N+1) ──────────────────────────
        $otherIdsMap = $this->fetchOtherIds($memberIds, $lgdDistrictCode, $connection);
        $govtSchemesMap = $this->fetchGovtSchemes($memberIds, $lgdDistrictCode, $connection);
        $employmentMap = $this->fetchEmploymentNatures($memberIds, $lgdDistrictCode, $connection);

        // ── 4. Build per-member payloads (mirrors jsonb_build_object members) ─
        $memberPayloads = $members->map(function ($fm) use ($otherIdsMap, $govtSchemesMap, $employmentMap) {
            $id = $fm->id;

            return [
                // Block 1
                'gstin' => $fm->gstin ?? '',
                'isHoF' => $fm->is_hof,
                'memberId' => $id,
                'panNo' => $fm->pan_no ?? '',
                'epicNo' => $fm->epic_no ?? '',
                'gender' => $fm->gender,
                'partNo' => $fm->part_no ?? '',
                'isChild' => $fm->is_child,
                'panName' => $fm->pan_name ?? '',
                'bankName' => $fm->bank_name ?? '',
                'ifscCode' => $fm->ifsc_code ?? '',
                // Block 2
                'mobileNo' => $fm->mobile_no ?? '',
                'ownsLand' => $fm->owns_land,
                'aadhaarNo' => $fm->aadhaar_no,
                'otherIdNo' => '',
                'hasPanCard' => $fm->has_pan_card,
                'isDisabled' => $fm->is_disabled ?? false,
                'memberName' => $fm->member_name,
                'nameAsInAadhar' => $fm->name_as_per_aadhaar,
                'genderAsInAadhar' => $fm->gender_as_per_aadhaar,
                'dobAsInAadhar' => $fm->date_of_birth_as_per_aadhaar,
                'schoolName' => $fm->school_name ?? '',
                'schoolType' => $fm->school_type ?? '',
                'dateOfBirth' => $fm->date_of_birth,
                // Block 3
                'schoolGrade' => $fm->school_grade ?? '',
                'vehicleCount' => $fm->vehicle_count,
                'vehicleModel' => $fm->vehicle_model ?? '',
                'bankAccountNo' => $fm->bank_account_no ?? '',
                'disabilityIdNo' => $fm->disability_cert_no ?? '',
                'hasFourWheeler' => $fm->has_four_wheeler,
                'literacyStatus' => $fm->literacy_status ?? '',
                'socialCategory' => $fm->social_category ?? '',
                'isGovtPensioner' => $fm->is_govt_pensioner,
                'isRegisteredGst' => $fm->is_registered_gst,
                // Block 4
                'schoolTypeOther' => $fm->school_type_other ?? '',
                'caaApplicationNo' => $fm->caa_application_no ?? '',
                'caaCertificateNo' => $fm->caa_certificate_no ?? '',
                'grossAnnualIncome' => null,
                'otherIdIssuedDate' => '',
                'vaccinationCardId' => $fm->vaccination_card_id ?? '',
                'vaccinationStatus' => $fm->vaccination_status ?? '',
                'govtEmploymentType' => null,
                'hasHealthInsurance' => $fm->has_health_insurance,
                'hasThreePuccaRooms' => $fm->has_three_pucca_rooms,
                // Block 5
                'healthInsuranceUrn' => $fm->insurance_no ?? '',
                'digitalRationCardNo' => $fm->digital_ration_card_no,
                'healthInsuranceType' => $fm->health_insurance_type ?? '',
                'caaApplicationStatus' => $fm->caa_application_status ?? 'Not Applicable',
                'disabilityIssuedDate' => '',
                'disabilityPercentage' => $fm->disability_percentage,
                'digitalRationCardType' => $fm->digital_ration_card_type ?? '',
                'govtPensionerMemberNo' => $fm->govt_pensioner_member_no ?? '',
                'sir2026TribunalStatus' => $fm->sir2026tribunal_status ?? 'Not Applicable',
                'sir2026CaseDetails' => $fm->sir2026case_details ?? '',
                'religion' => $fm->religion ?? '',
                'vehicleRegistrationNo' => $fm->vehicle_registration_no ?? '',
                // Block 6
                'assemblyConstituencyNo' => $fm->assembly_constituency_no ?? '',
                'holdsConstitutionalPost' => $fm->holds_constitutional_post,
                'landholdingSizeDecimals' => $fm->landholding_size_decimals,
                'otherIdIssuingAuthority' => '',
                'relationWithHeadOfFamily' => $fm->relation_with_head_of_family ?? '',
                'healthInsuranceSumAssured' => $fm->health_insurance_sum_assured,
                'professionalTaxProfession' => $fm->professional_tax_profession,
                'constitutionalPostMemberNo' => $fm->constitutional_post_member_no ?? '',
                'disabilityIssuingAuthority' => '',
                'applyingForAnnapurnaBhandar' => $fm->applying_for_annapurna_bhandar,
                // Block 7 + sub-entities
                'paysIncomeOrProfessionalTax' => $fm->pays_income_or_professional_tax,
                'vaccinationSkipReasonOrDate' => $fm->vaccination_skip_reason_or_date ?? '',
                'healthInsuranceAnnualPremium' => $fm->health_insurance_annual_premium,
                'highestEducationalQualifications' => $fm->highest_educational_qualifications ?? '',
                'otherSpecificIds' => $otherIdsMap[$id] ?? [],
                'govtSchemeBenefits' => $govtSchemesMap[$id] ?? [],
                'natureOfEmployment' => $employmentMap[$id] ?? [],
            ];
        })->values()->toArray();

        // ── 5. Build the family-level payload ───────────────────────────────
        return [
            'gp' => $family->lgd_gp_ward_code,
            'ulb' => $family->ulb,
            'ward' => $family->lgd_gp_ward_code,
            'block' => $family->lgd_block_mc_code,
            'address' => $family->address,
            'areaType' => $family->area_type,
            'district' => $family->lgd_district_code,
            'isAgreed' => $family->is_agreed,
            'applicationId' => $family->tmp_application_id,
            'validDemographics' => false,
            'noOfLiterateAdults' => $family->no_of_literate_adults,
            'powerUnitsConsumed' => null,
            'totalFamilyMembers' => $family->total_family_members,
            'hasDigitalRationCard' => $family->has_digital_ration_card,
            'liftingMonthlyRation' => $family->lifting_monthly_ration,
            'noOfIlliterateAdults' => $family->no_of_illiterate_adults,
            'electricityConsumerId' => '',
            'rationCardHouseholdId' => $family->ration_card_household_id,
            'totalAnnualFamilyIncome' => $family->total_annual_family_income,
            'hasElectricityConnection' => false,
            'members' => $memberPayloads,
        ];
    }

    // -------------------------------------------------------------------------
    // Sub-entity batch fetchers
    // -------------------------------------------------------------------------

    /**
     * Fetch member_other_ids grouped by family_member_id.
     *
     * @param  int[]  $memberIds
     * @return array<int|string, array>
     */
    private function fetchOtherIds(
        array $memberIds,
        int|string $lgdDistrictCode,
        string $connection
    ): array {
        if (empty($memberIds)) {
            return [];
        }

        return DB::connection($connection)
            ->table(self::TBL_MEMBER_OTHER_IDS)
            ->whereIn('family_member_id', $memberIds)
            ->where('lgd_district_code', $lgdDistrictCode)
            ->where('is_deleted', false)
            ->select('family_member_id', 'id_type', 'id_no', 'issue_date', 'issuing_authority')
            ->get()
            ->groupBy('family_member_id')
            ->map(fn($rows) => $rows->map(fn($r) => [
                'idType' => $r->id_type,
                'idNo' => $r->id_no,
                'issueDate' => $r->issue_date,
                'issuingAuthority' => $r->issuing_authority,
            ])->values()->toArray())
            ->toArray();
    }

    /**
     * Fetch member_govt_schemes grouped by family_member_id.
     *
     * @param  int[]  $memberIds
     * @return array<int|string, array>
     */
    private function fetchGovtSchemes(
        array $memberIds,
        int|string $lgdDistrictCode,
        string $connection
    ): array {
        if (empty($memberIds)) {
            return [];
        }

        return DB::connection($connection)
            ->table(self::TBL_MEMBER_GOV_SCHEME)
            ->whereIn('family_member_id', $memberIds)
            ->where('lgd_district_code', $lgdDistrictCode)
            ->where('is_deleted', false)
            ->select('family_member_id', 'scheme_name', 'opt_out')
            ->get()
            ->groupBy('family_member_id')
            ->map(fn($rows) => $rows->map(fn($r) => [
                'schemeName' => $r->scheme_name,
                'optOut' => $r->opt_out,
            ])->values()->toArray())
            ->toArray();
    }

    /**
     * Fetch member_employment_natures and convert boolean columns to an array
     * of active employment-type strings, mirroring the UNION ALL subquery.
     *
     * @param  int[]  $memberIds
     * @return array<int|string, string[]>
     */
    private function fetchEmploymentNatures(
        array $memberIds,
        int|string $lgdDistrictCode,
        string $connection
    ): array {
        if (empty($memberIds)) {
            return [];
        }

        $rows = DB::connection($connection)
            ->table(self::TBL_MEMBER_EMPLOYMENT)
            ->whereIn('family_member_id', $memberIds)
            ->where('lgd_district_code', $lgdDistrictCode)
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
            ->get();

        $result = [];
        foreach ($rows as $row) {
            $types = [];
            if ($row->government_sector)
                $types[] = 'government_sector';
            if ($row->private_sector)
                $types[] = 'private_sector';
            if ($row->formal_self_employed)
                $types[] = 'formal_self_employed';
            if ($row->part_time)
                $types[] = 'part_time';
            if ($row->informal_self_employed)
                $types[] = 'informal_self_employed';
            if ($row->migrant_labourer)
                $types[] = 'migrant_labourer';
            if ($row->unemployed)
                $types[] = 'unemployed';
            if ($row->others)
                $types[] = 'others';

            $result[$row->family_member_id] = $types;
        }

        return $result;
    }

    // -------------------------------------------------------------------------
    // Utilities
    // -------------------------------------------------------------------------

    /**
     * Safely decode a JSONB value coming from the PostgreSQL driver.
     * The driver may return it as a plain PHP string or (rarely) already decoded.
     */
    private function decodeJson(mixed $value): ?array
    {
        if ($value === null) {
            return null;
        }
        if (is_array($value)) {
            return $value;
        }
        $decoded = json_decode((string) $value, true);
        return is_array($decoded) ? $decoded : null;
    }
}

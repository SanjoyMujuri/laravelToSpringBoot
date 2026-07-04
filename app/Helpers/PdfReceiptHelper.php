<?php

namespace App\Helpers;

class PdfReceiptHelper
{
    public static function maskAadhaar($aadhaar)
    {
        if (! $aadhaar || strlen(trim($aadhaar)) < 4) {
            return trim($aadhaar) ?: '—';
        }

        return 'XXXX - XXXX - ' . substr(trim($aadhaar), -4);
    }

    public static function renderSectionHtml($fields)
    {
        $html = '<table class="data-table">';
        $chunks = array_chunk($fields, 2);
        foreach ($chunks as $chunk) {
            $html .= '<tr>';
            $label1 = $chunk[0]['label'];
            $val1 = nl2br(htmlspecialchars($chunk[0]['value'] ?? '—'));
            $html .= "<td class='field-label'>{$label1}</td><td class='field-value'>{$val1}</td>";

            if (isset($chunk[1])) {
                $label2 = $chunk[1]['label'];
                $val2 = nl2br(htmlspecialchars($chunk[1]['value'] ?? '—'));
                $html .= "<td class='field-label'>{$label2}</td><td class='field-value'>{$val2}</td>";
            } else {
                $html .= "<td class='field-label'></td><td class='field-value'></td>";
            }
            $html .= '</tr>';
        }
        $html .= '</table>';

        return $html;
    }

    public static function generatePdfPayload($formData, $members)
    {
        $genderMap = ['M' => 'Male', 'F' => 'Female', 'O' => 'Other'];

        $hofFields = [
            ['label' => 'Name', 'value' => $formData['hof_name'] ?? '—'],
            ['label' => 'Date of Birth', 'value' => $formData['hof_dob'] ?? '—'],
            ['label' => 'Gender', 'value' => $genderMap[$formData['hof_gender'] ?? ''] ?? ($formData['hof_gender'] ?? '—')],
            ['label' => 'Aadhaar Number', 'value' => self::maskAadhaar($formData['hof_aadhaar'] ?? '')],
            ['label' => 'Contact No. (Mobile)', 'value' => $formData['contact_no'] ?? '—'],
            ['label' => 'Category', 'value' => $formData['category'] ?? '—'],
            ['label' => 'Religion', 'value' => $formData['religion'] ?? '—'],
            ['label' => 'Disability Yes/No', 'value' => $formData['hof_physical_disability'] ?? '—'],
            ['label' => '% of Disability', 'value' => $formData['hof_physical_disability_percentage'] ?? '—'],
            ['label' => 'Certificate Number', 'value' => $formData['hof_physical_disability_cert_no'] ?? '—'],
        ];
        $hofHtml = self::renderSectionHtml($hofFields);

        $isCreateModeC = strtolower($formData['create_mode'] ?? 'o') === 'c';

        if ($isCreateModeC) {
            $addressFields = [
                ['label' => 'District', 'value' => $formData['district_id'] ?? '—'],
                ['label' => 'Block / ULB', 'value' => $formData['blockurban'] ?? '—'],
                ['label' => 'GP / Ward', 'value' => $formData['gpward'] ?? '—'],
                ['label' => 'Address', 'value' => $formData['address'] ?? '—'],
            ];
        } else {
            $addressFields = [
                ['label' => 'District', 'value' => $formData['district_id'] ?? '—'],
                ['label' => 'Block / ULB', 'value' => $formData['blockurban'] ?? '—'],
                ['label' => 'GP / Ward', 'value' => $formData['gpward'] ?? '—'],
                ['label' => 'Village / Town / City', 'value' => $formData['village_town'] ?? '—'],
                ['label' => 'House / Premise No', 'value' => $formData['house_no'] ?? '—'],
                ['label' => 'Post Office', 'value' => $formData['post_office'] ?? '—'],
                ['label' => 'Pincode', 'value' => $formData['pincode'] ?? '—'],
                ['label' => 'Police Station', 'value' => $formData['police_station'] ?? '—'],
            ];
        }
        $addressHtml = self::renderSectionHtml($addressFields);

        $employmentNature = is_array($formData['hof_employment_nature'] ?? null)
            ? implode(', ', $formData['hof_employment_nature'])
            : ($formData['hof_employment_nature'] ?? '—');

        $hofDbtBenefits = $formData['hof_has_dbt_benefits'] ?? null;
        if (is_array($formData['hof_dbt_benefits'] ?? null)) {
            $schemes = [];
            foreach ($formData['hof_dbt_benefits'] as $idx => $benefit) {
                if (!empty($benefit['scheme_name'])) {
                    $optOutStr = (filter_var($benefit['opt_out'] ?? false, FILTER_VALIDATE_BOOLEAN) || strtolower(trim($benefit['opt_out'] ?? '')) === 'yes') ? 'Yes' : 'No';
                    $schemes[] = ($idx + 1) . ". " . $benefit['scheme_name'] . " (Opt-out: " . $optOutStr . ")";
                }
            }
            if (! empty($schemes)) {
                $schemesStr = implode("\n", $schemes);
                $hofDbtBenefits = ($hofDbtBenefits === 'Yes') ? "Yes\n" . $schemesStr : $schemesStr;
            }
        } elseif (is_string($formData['hof_dbt_benefits'] ?? null) && ! empty($formData['hof_dbt_benefits'])) {
            $hofDbtBenefits = $formData['hof_dbt_benefits'];
        }
        $hofDbtBenefits = $hofDbtBenefits ?: '—';

        $vehiclesText = '—';
        if (!empty($formData['vehicles']) && is_array($formData['vehicles'])) {
            $regNos = array_filter(array_column($formData['vehicles'], 'reg_no'));
            if (!empty($regNos)) {
                $vehiclesText = implode(', ', $regNos);
            }
        }

        $otherDetailsFields = [
            ['label' => 'Apply Annapurna Yojana?', 'value' => $formData['hof_applying_for_ay'] ?? '—'],
            ['label' => 'EPIC/Voter ID No.', 'value' => $formData['hof_epic_no'] ?? '—'],
            ['label' => 'Assembly Constituency No.', 'value' => $formData['hof_assembly_constituency'] ?? '—'],
            ['label' => 'Part No. of Electoral Roll', 'value' => $formData['hof_part_no'] ?? '—'],
            ['label' => 'Has Digital Ration Card?', 'value' => $formData['has_digital_ration_card'] ?? '—'],
            ['label' => 'Ration Card Number', 'value' => $formData['hof_ration_card_id'] ?? '—'],
            ['label' => 'Type of Digital Ration Card', 'value' => $formData['ration_card_type'] ?? '—'],
            ['label' => 'House size: ≥ 3 Pucca rooms?', 'value' => $formData['has_pucca_rooms'] ?? '—'],
            ['label' => 'Owns land?', 'value' => $formData['owns_land'] ?? '—'],
            ['label' => 'Size of Land (in Decimals)', 'value' => $formData['land_size_decimals'] ?? '—'],
            ['label' => ' Do any member own a motorized non-commercial 4wheeler?', 'value' => $formData['owns_4_wheeler'] ?? '—'],
            ['label' => 'No. of Vehicles', 'value' => $formData['num_vehicles'] ?? '—'],
            ['label' => 'Vehicle Registration No.', 'value' => $vehiclesText],
            ['label' => 'Health Insurance covered?', 'value' => $formData['has_health_insurance'] ?? '—'],
            ['label' => 'Health Insurance Type', 'value' => $formData['health_insurance_type'] ?? '—'],
            ['label' => 'Swasthya Sathi URN', 'value' => $formData['swasthya_sathi_urn'] ?? '—'],
            ['label' => 'Literacy Status', 'value' => $formData['hof_literate_status'] ?? '—'],
            ['label' => 'Nature of Employment', 'value' => $employmentNature],
            ['label' => 'Are you a former/current holder of any constitutional posts, ministers, MPs, MLAs, urban local bodies or panchayat local bodies?', 'value' => $formData['has_constitutional_post'] ?? '—'],
            ['label' => 'Pays Income or Professional Tax?', 'value' => $formData['pays_tax'] ?? '—'],
            ['label' => 'Total annual family income (in Rs.)', 'value' => $formData['total_annual_income'] ?? '—'],
            ['label' => 'Has PAN card?', 'value' => $formData['has_pan_card'] ?? '—'],
            ['label' => 'PAN Number', 'value' => $formData['hof_pan_no'] ?? '—'],
            ['label' => 'Registered under GST?', 'value' => $formData['has_gst_reg'] ?? '—'],
            ['label' => 'GSTIN', 'value' => $formData['gstin'] ?? '—'],
            ['label' => 'Have you applied under CAA ?', 'value' => $formData['hof_caa_applied'] ?? '—'],
            ['label' => 'If Deleted in SIR 2026, whether case pending in Tribunal ?', 'value' => $formData['hof_sir_tribunal_pending'] ?? '—'],
            ['label' => 'Receiving DBT Benefits?', 'value' => $hofDbtBenefits],
        ];
        $otherDetailsHtml = self::renderSectionHtml($otherDetailsFields);

        $mappedMembersHtml = [];
        foreach ($members as $member) {
            $memberType = $member['member_type'] ?? 'adult';
            $memberFields = array_merge([
                ['label' => 'Date of Birth', 'value' => $member['dob'] ?? '—'],
                ['label' => 'Gender', 'value' => $genderMap[$member['gender'] ?? ''] ?? ($member['gender'] ?? '—')],
                ['label' => 'Aadhaar Number', 'value' => self::maskAadhaar($member['aadhaar'] ?? '')],
            ], [
                ['label' => 'Contact No. (Mobile)', 'value' => $member['contact_no'] ?? '—'],
                ['label' => 'Apply Annapurna Yojana?', 'value' => $member['applying_for_ay'] ?? '—'],
                ['label' => 'Member Type', 'value' => ucfirst($memberType)],
                ['label' => 'Religion', 'value' => $member['religion'] ?? '—'],
                ['label' => 'EPIC/Voter ID No.', 'value' => $member['epic_no'] ?? '—'],
                ['label' => 'Disability Yes/No', 'value' => $member['physical_disability'] ?? '—'],
                ['label' => '% of Disability', 'value' => $member['physical_disability_percentage'] ?? '—'],
                ['label' => 'Certificate Number', 'value' => $member['physical_disability_cert_no'] ?? '—'],
                ['label' => 'Has Digital Ration Card?', 'value' => $member['has_digital_ration_card'] ?? '—'],
                ['label' => 'Ration Card Number', 'value' => $member['ration_card_no'] ?? '—'],
                ['label' => 'Type of Digital Ration Card', 'value' => $member['ration_card_type'] ?? '—'],
                ['label' => 'Health Insurance covered?', 'value' => $member['has_health_insurance'] ?? '—'],
                ['label' => 'Health Insurance Type', 'value' => $member['health_insurance_type'] ?? '—'],
                ['label' => 'Swasthya Sathi URN', 'value' => $member['swasthya_sathi_urn'] ?? '—'],
                ['label' => 'Literacy Status', 'value' => $member['literate_status'] ?? '—'],
            ]);

            if ($memberType !== 'child') {
                $memberEmp = is_array($member['employment_nature'] ?? null)
                    ? implode(', ', $member['employment_nature'])
                    : ($member['employment_nature'] ?? '—');

                $memberDbt = $member['has_dbt_benefits'] ?? null;
                if (is_array($member['dbt_benefits'] ?? null)) {
                    $schemes = [];
                    foreach ($member['dbt_benefits'] as $idx => $benefit) {
                        if (!empty($benefit['scheme_name'])) {
                            $optOutStr = (filter_var($benefit['opt_out'] ?? false, FILTER_VALIDATE_BOOLEAN) || strtolower(trim($benefit['opt_out'] ?? '')) === 'yes') ? 'Yes' : 'No';
                            $schemes[] = ($idx + 1) . ". " . $benefit['scheme_name'] . " (Opt-out: " . $optOutStr . ")";
                        }
                    }
                    if (! empty($schemes)) {
                        $schemesStr = implode("\n", $schemes);
                        $memberDbt = ($memberDbt === 'Yes') ? "Yes\n" . $schemesStr : $schemesStr;
                    }
                } elseif (is_string($member['dbt_benefits'] ?? null) && ! empty($member['dbt_benefits'])) {
                    $memberDbt = $member['dbt_benefits'];
                }
                $memberDbt = $memberDbt ?: '—';

                $memberFields = array_merge($memberFields, [
                    ['label' => 'Nature of Employment', 'value' => $memberEmp],
                    ['label' => 'Has PAN card?', 'value' => $member['has_pan_card'] ?? '—'],
                    // ['label' => 'Name as on PAN Card', 'value' => $member['pan_name'] ?? '—'],
                    ['label' => 'PAN Number', 'value' => $member['pan_no'] ?? '—'],
                    ['label' => 'Have you applied under CAA ?', 'value' => $member['caa_applied'] ?? '—'],
                    ['label' => 'If Deleted in SIR 2026, whether case pending in Tribunal ?', 'value' => $member['sir_tribunal_pending'] ?? '—'],
                    ['label' => 'Receiving DBT Benefits?', 'value' => $memberDbt],
                ]);
            } else {
                $memberFields = array_merge($memberFields, [
                    ['label' => 'Vaccination status', 'value' => $member['vaccination_status'] ?? '—'],
                    ['label' => 'School Name', 'value' => $member['school_name'] ?? '—'],
                    ['label' => 'School Type', 'value' => $member['school_type'] ?? '—'],
                    ['label' => 'School Grade', 'value' => $member['school_grade'] ?? '—'],
                ]);
            }
            $member['html'] = self::renderSectionHtml($memberFields);
            $mappedMembersHtml[] = $member;
        }

        return [
            'hofHtml' => $hofHtml,
            'addressHtml' => $addressHtml,
            'otherDetailsHtml' => $otherDetailsHtml,
            'members' => $mappedMembersHtml,
        ];
    }

    public static function parseAddress($addressStr)
    {
        $houseNo = '';
        $villageTown = '';
        $postOffice = '';
        $policeStation = '';
        $pincode = '';

        if (! empty($addressStr)) {
            $addressStr = trim($addressStr);

            // 1. Match Pincode (6 digits, optional PIN prefix, colons, hyphens, spaces)
            if (preg_match('/(?:^|[\s,])PIN[\s:\.\-]*([0-9]{6})/i', $addressStr, $matches)) {
                $pincode = $matches[1];
            } elseif (preg_match('/\b([0-9]{6})\b/', $addressStr, $matches)) {
                $pincode = $matches[1];
            }

            // 2. Match Police Station (P.S., P.S, PS, Police Station prefix)
            if (preg_match('/(?:^|[\s,])(?:P\.?S\.?|POLICE\s+STATION)[\s:\.\-]*([^,]+)/i', $addressStr, $matches)) {
                $policeStation = trim($matches[1]);
            }

            // 3. Match Post Office (P.O., P.O, PO, Post Office prefix)
            if (preg_match('/(?:^|[\s,])(?:P\.?O\.?|POST\s+OFFICE)[\s:\.\-]*([^,]+)/i', $addressStr, $matches)) {
                $postOffice = trim($matches[1]);
            }

            // 4. Extract base address (house details + village town city) by splitting at the first marker
            $baseAddressParts = preg_split('/(?:^|[\s,])(?:P\.?O\.?[\s:\.\-]|P\.?S\.?[\s:\.\-]|POST\s+OFFICE[\s:\.\-]|POLICE\s+STATION[\s:\.\-]|PIN[\s:\.\-])/i', $addressStr);
            $baseAddress = $baseAddressParts[0] ?? $addressStr;
            $baseAddress = trim(rtrim(trim($baseAddress), ','));

            if (! empty($baseAddress)) {
                $commaPos = strpos($baseAddress, ',');
                if ($commaPos !== false) {
                    $houseNo = trim(substr($baseAddress, 0, $commaPos));
                    $villageTown = trim(substr($baseAddress, $commaPos + 1));
                } else {
                    $houseNo = '';
                    $villageTown = $baseAddress;
                }
            }

            // 5. Clean up overlapping keywords captured in policeStation or postOffice
            $policeStation = preg_split('/(?:^|[\s,])(?:P\.?O\.?[\s:\.\-]|POST\s+OFFICE[\s:\.\-]|PIN[\s:\.\-])/i', $policeStation)[0];
            $postOffice = preg_split('/(?:^|[\s,])(?:P\.?S\.?[\s:\.\-]|POLICE\s+STATION[\s:\.\-]|PIN[\s:\.\-])/i', $postOffice)[0];

            if (!empty($pincode)) {
                $policeStation = preg_replace('/\b' . preg_quote($pincode, '/') . '\b.*/', '', $policeStation);
                $postOffice = preg_replace('/\b' . preg_quote($pincode, '/') . '\b.*/', '', $postOffice);
                // Also clean up any dangling "PIN" or "PIN:" string
                $policeStation = preg_replace('/(?:^|[\s,])PIN[\s:\.\-]*$/i', '', $policeStation);
                $postOffice = preg_replace('/(?:^|[\s,])PIN[\s:\.\-]*$/i', '', $postOffice);
            }

            $policeStation = trim(rtrim(trim($policeStation), ','));
            $postOffice = trim(rtrim(trim($postOffice), ','));
        }

        return [
            'police_station' => $policeStation,
            'post_office' => $postOffice,
            'village_town' => $villageTown,
            'house_no' => $houseNo,
            'pincode' => $pincode,
        ];
    }

    /**
     * Fetch application data formatted for preview or PDF generation.
     */
    public static function getApplicationDataForPdf($familyId, $districtCode)
    {
        $conn = 'pgsql';
        if ($districtCode) {
            try {
                $conn = \App\Facades\ZoneDB::getReadConnection($districtCode);
            } catch (\Exception $e) {
                // fall back
            }
        }

        $family = null;
        // First try the resolved connection
        try {
            $family = \Illuminate\Support\Facades\DB::connection($conn)->table('dbt_apy.families')
                ->where('lgd_district_code', $districtCode)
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
                ])->first();
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::warning('Resolved connection query failed, falling back: ' . $e->getMessage());
        }

        // If fallback needed or query returned null, try pgsql connection
        if (!$family && $conn !== 'pgsql') {
            try {
                $family = \Illuminate\Support\Facades\DB::connection('pgsql')->table('dbt_apy.families')
                    ->where('lgd_district_code', $districtCode)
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
                    ])->first();
                if ($family) {
                    $conn = 'pgsql';
                }
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error('Fallback connection query failed: ' . $e->getMessage());
            }
        }

        if (!$family) {
            return null;
        }

        $members = collect();
        try {
            $members = \Illuminate\Support\Facades\DB::connection($conn)->table('dbt_apy.family_members')
                ->where('lgd_district_code', $family->lgd_district_code)
                ->where('family_id', $familyId)
                ->where('is_deleted', false)
                ->select([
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
                    'digital_ration_card_type',
                    'digital_ration_card_no',
                    'holds_constitutional_post',
                    'is_registered_gst',
                    'gstin',
                    'caa_application_status',
                    'sir2026tribunal_status',
                    'name_as_per_aadhaar',
                    'gender_as_per_aadhaar',
                    'date_of_birth_as_per_aadhaar',
                    'disability_percentage',
                    'is_child',
                    'school_grade',
                    'school_name',
                    'school_type',
                    'vaccination_status'
                ])->get();
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::warning('Members query failed on connection ' . $conn . ': ' . $e->getMessage() . ', trying fallback connection');
            // If the connection was not pgsql, try falling back to pgsql
            if ($conn !== 'pgsql') {
                try {
                    $members = \Illuminate\Support\Facades\DB::connection('pgsql')->table('dbt_apy.family_members')
                        ->where('lgd_district_code', $family->lgd_district_code)
                        ->where('family_id', $familyId)
                        ->where('is_deleted', false)
                        ->select([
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
                            'epic_no',
                            'assembly_constituency_no',
                            'part_no',
                            'literacy_status',
                            'highest_educational_qualifications',
                            'pays_income_or_professional_tax',
                            'has_pan_card',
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
                            'digital_ration_card_type',
                            'digital_ration_card_no',
                            'holds_constitutional_post',
                            'is_registered_gst',
                            'gstin',
                            'caa_application_status',
                            'sir2026tribunal_status',
                            'is_disabled',
                            'disability_cert_no',
                            'disability_percentage',
                            'name_as_per_aadhaar',
                            'gender_as_per_aadhaar',
                            'date_of_birth_as_per_aadhaar',
                            'is_child',
                            'school_grade',
                            'school_name',
                            'school_type',
                            'vaccination_status'
                        ])->get();
                    $conn = 'pgsql';
                } catch (\Exception $fallbackEx) {
                    \Illuminate\Support\Facades\Log::error('Fallback members query failed: ' . $fallbackEx->getMessage());
                    return null;
                }
            } else {
                return null;
            }
        }

        $hof = collect($members)->firstWhere('is_hof', true);
        $otherMembers = collect($members)->where('is_hof', false)->values()->all();
        $formData = (array) $family;

        $addressData = self::parseAddress($family->address ?? '');
        $formData = array_merge($formData, $addressData);

        $ekycDataMap = [];
        foreach ($members as $m) {
            if (!empty($m->aadhaar_no)) {
                $ekycDataMap[$m->aadhaar_no] = [
                    'name_as_aadhar' => $m->name_as_per_aadhaar ?? null,
                    'gender_as_aadhar' => $m->gender_as_per_aadhaar ?? null,
                    'dob_as_aadhar' => $m->date_of_birth_as_per_aadhaar ?? null,
                    'data_status' => null,
                ];
            }
        }

        $allMemberIds = collect($members)->pluck('id')->toArray();
        $docsMap = [];
        $employmentMap = [];
        $schemesMap = [];

        if (!empty($allMemberIds)) {
            try {
                $docs = \Illuminate\Support\Facades\DB::connection($conn)->table('dbt_apy.family_member_documents')
                    ->where('lgd_district_code', $family->lgd_district_code)
                    ->whereIn('family_member_id', $allMemberIds)
                    ->where('is_deleted', false)
                    ->select(['family_member_id', 'doc_type_id', 'response_id'])
                    ->get();
                foreach ($docs as $doc) {
                    $docsMap[$doc->family_member_id][$doc->doc_type_id] = $doc->response_id;
                }
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::warning('Documents query failed on connection ' . $conn . ': ' . $e->getMessage() . ', trying fallback connection');
                if ($conn !== 'pgsql') {
                    try {
                        $docs = \Illuminate\Support\Facades\DB::connection('pgsql')->table('dbt_apy.family_member_documents')
                            ->where('lgd_district_code', $family->lgd_district_code)
                            ->whereIn('family_member_id', $allMemberIds)
                            ->where('is_deleted', false)
                            ->select(['family_member_id', 'doc_type_id', 'response_id'])
                            ->get();
                        foreach ($docs as $doc) {
                            $docsMap[$doc->family_member_id][$doc->doc_type_id] = $doc->response_id;
                        }
                    } catch (\Exception $fallbackEx) {
                        \Illuminate\Support\Facades\Log::error('Fallback documents query failed: ' . $fallbackEx->getMessage());
                    }
                }
            }

            // Fetch employment natures
            try {
                $employmentNatures = \Illuminate\Support\Facades\DB::connection($conn)->table('dbt_apy.member_employment_natures')
                    ->whereIn('family_member_id', $allMemberIds)
                    ->where('is_deleted', false)
                    ->get();
                foreach ($employmentNatures as $emp) {
                    $employmentMap[$emp->family_member_id] = $emp;
                }
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::warning('Employment query failed on connection ' . $conn . ': ' . $e->getMessage());
                if ($conn !== 'pgsql') {
                    try {
                        $employmentNatures = \Illuminate\Support\Facades\DB::connection('pgsql')->table('dbt_apy.member_employment_natures')
                            ->whereIn('family_member_id', $allMemberIds)
                            ->where('is_deleted', false)
                            ->get();
                        foreach ($employmentNatures as $emp) {
                            $employmentMap[$emp->family_member_id] = $emp;
                        }
                    } catch (\Exception $fallbackEx) {
                        \Illuminate\Support\Facades\Log::error('Fallback employment query failed: ' . $fallbackEx->getMessage());
                    }
                }
            }

            // Fetch government schemes
            try {
                $govtSchemes = \Illuminate\Support\Facades\DB::connection($conn)->table('dbt_apy.member_govt_schemes')
                    ->whereIn('family_member_id', $allMemberIds)
                    ->where('is_deleted', false)
                    ->get();
                foreach ($govtSchemes as $scheme) {
                    $schemesMap[$scheme->family_member_id][] = $scheme;
                }
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::warning('Govt schemes query failed on connection ' . $conn . ': ' . $e->getMessage());
                if ($conn !== 'pgsql') {
                    try {
                        $govtSchemes = \Illuminate\Support\Facades\DB::connection('pgsql')->table('dbt_apy.member_govt_schemes')
                            ->whereIn('family_member_id', $allMemberIds)
                            ->where('is_deleted', false)
                            ->get();
                        foreach ($govtSchemes as $scheme) {
                            $schemesMap[$scheme->family_member_id][] = $scheme;
                        }
                    } catch (\Exception $fallbackEx) {
                        \Illuminate\Support\Facades\Log::error('Fallback govt schemes query failed: ' . $fallbackEx->getMessage());
                    }
                }
            }
        }

        if ($hof) {
            $hofData = self::mapHofData($hof, $family, $employmentMap, $schemesMap);
            $formData = array_merge($formData, $hofData);
            $formData['name_as_aadhar'] = $ekycDataMap[$hof->aadhaar_no]['name_as_aadhar'] ?? null;
            $formData['gender_as_aadhar'] = $ekycDataMap[$hof->aadhaar_no]['gender_as_aadhar'] ?? null;
            $formData['dob_as_aadhar'] = $ekycDataMap[$hof->aadhaar_no]['dob_as_aadhar'] ?? null;
            $formData['ekyc_data_status'] = $ekycDataMap[$hof->aadhaar_no]['data_status'] ?? null;

            $formData['aadhaar_doc'] = $docsMap[$hof->id][1050] ?? ($docsMap[$hof->id][101] ?? null);
            $formData['epic_doc'] = $docsMap[$hof->id][102] ?? null;
            $formData['disability_doc'] = $docsMap[$hof->id][123] ?? null;
        }

        $mappedMembers = self::mapMembersData($otherMembers, $family->lgd_district_code, $ekycDataMap, $docsMap, $employmentMap, $schemesMap);

        $appSerialDisplay = $family->tmp_application_id ?? 'N/A';
        if (!empty($family->app_serial)) {
            $distCodePadded = str_pad($family->created_by_dist_code ?? 0, 3, '0', STR_PAD_LEFT);
            $appSerialDisplay = $distCodePadded . $family->app_serial;
        }

        $formData['district_id'] = $family->lgd_district_code ?? null;
        $formData['blockurban'] = (($family->area_type ?? '') === 'URBAN') ? ($family->ulb ?? null) : ($family->lgd_block_mc_code ?? null);
        $formData['gpward'] = $family->lgd_gp_ward_code ?? null;

        $districtsList = collect(self::getMasterDataArray('districts.js', 'districts'));
        $blocksList = collect(array_merge(self::getMasterDataArray('blocks.js', 'blocks'), self::getMasterDataArray('ulbs.js', 'ulbs')));
        $gpsList = collect(array_merge(self::getMasterDataArray('gps.js', 'gps'), self::getMasterDataArray('ulb_wards.js', 'ulb_wards')));
        $assembliesList = collect(self::getMasterDataArray('assemblies.js', 'assemblies'));

        $districtItem = $districtsList->firstWhere('id', $formData['district_id']);
        $formData['district_id'] = is_array($districtItem) ? ($districtItem['text'] ?? $formData['district_id']) : $formData['district_id'];

        $blockItem = $blocksList->firstWhere('id', $formData['blockurban']);
        $formData['blockurban'] = is_array($blockItem) ? ($blockItem['text'] ?? $formData['blockurban']) : $formData['blockurban'];

        $gpItem = $gpsList->firstWhere('id', $formData['gpward']);
        $formData['gpward'] = is_array($gpItem) ? ($gpItem['text'] ?? $formData['gpward']) : $formData['gpward'];

        $assemblyItem = $assembliesList->firstWhere('id', $formData['hof_assembly_constituency'] ?? null);
        $formData['hof_assembly_constituency'] = is_array($assemblyItem) ? ($assemblyItem['text'] ?? ($formData['hof_assembly_constituency'] ?? null)) : ($formData['hof_assembly_constituency'] ?? null);

        return [
            'family' => $family,
            'hof' => $hof,
            'formData' => $formData,
            'mappedMembers' => $mappedMembers,
            'appSerialDisplay' => $appSerialDisplay,
            'conn' => $conn,
        ];
    }

    private static function mapHofData($hof, $family, $employmentMap = [], $schemesMap = [])
    {
        $blankToNull = function ($val) {
            return ($val === '' || $val === null) ? null : $val;
        };

        $hofEmp = $employmentMap[$hof->id] ?? null;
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
                if (!empty($hofEmp->$col)) {
                    $natures[] = $label;
                }
            }
        }

        $hofSchemes = [];
        if (!empty($schemesMap[$hof->id])) {
            foreach ($schemesMap[$hof->id] as $s) {
                if (!empty($s->scheme_name)) {
                    $hofSchemes[] = [
                        'scheme_name' => $s->scheme_name,
                        'opt_out' => $s->opt_out,
                    ];
                }
            }
        }

        return [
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
            'hof_employment_nature' => $natures,
            'hof_dbt_benefits' => $hofSchemes,
            'hof_has_dbt_benefits' => !empty($hofSchemes) ? 'Yes' : 'No',
        ];
    }

    private static function mapMembersData($members, $districtCode, $ekycMap, $docsMap, $employmentMap = [], $schemesMap = [])
    {
        $mapped = [];
        $genderMap = ['M' => 'Male', 'F' => 'Female', 'O' => 'Other'];
        $blankToNull = function ($val) {
            return ($val === '' || $val === null) ? null : $val;
        };

        foreach ($members as $idx => $m) {
            $mEmp = $employmentMap[$m->id] ?? null;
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
                    if (!empty($mEmp->$col)) {
                        $natures[] = $label;
                    }
                }
            }

            $mSchemes = [];
            if (!empty($schemesMap[$m->id])) {
                foreach ($schemesMap[$m->id] as $s) {
                    if (!empty($s->scheme_name)) {
                        $mSchemes[] = [
                            'scheme_name' => $s->scheme_name,
                            'opt_out' => $s->opt_out,
                        ];
                    }
                }
            }

            $mapped[] = [
                'name' => $m->member_name ?? '—',
                'dob' => !empty($m->date_of_birth) ? \Carbon\Carbon::parse($m->date_of_birth)->format('d-M-Y') : '—',
                'gender' => $genderMap[strtoupper($m->gender ?? '')] ?? ($m->gender ?? '—'),
                'relation' => $m->relation_with_head_of_family ?? '—',
                'aadhaar' => $m->aadhaar_no ?? '—',
                'mobile' => $m->mobile_no ?? '—',
                'contact_no' => $blankToNull($m->mobile_no ?? null),
                'religion' => $m->religion ?? '—',
                'applying_for_ay' => ($m->applying_for_annapurna_bhandar ?? false) ? 'Yes' : 'No',
                'member_type' => ($m->is_child ?? false) ? 'child' : 'adult',

                'name_as_aadhar' => $ekycMap[$m->aadhaar_no]['name_as_aadhar'] ?? null,
                'gender_as_aadhar' => $ekycMap[$m->aadhaar_no]['gender_as_aadhar'] ?? null,
                'dob_as_aadhar' => $ekycMap[$m->aadhaar_no]['dob_as_aadhar'] ?? null,
                'ekyc_data_status' => $ekycMap[$m->aadhaar_no]['data_status'] ?? null,

                'aadhaar_doc' => $docsMap[$m->id][1050] ?? ($docsMap[$m->id][101] ?? null),
                'epic_doc' => $docsMap[$m->id][102] ?? null,
                'disability_doc' => $docsMap[$m->id][123] ?? null,
                'disability_percentage' => $m->disability_percentage ?? null,
                'disability_cert_no' => $m->disability_cert_no ?? null,
                'is_disabled' => ($m->is_disabled ?? false) ? 'Yes' : 'No',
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
                'literate_status' => $blankToNull($m->literacy_status === 'Literate' ? ($m->highest_educational_qualifications ?? 'Literate') : $m->literacy_status),
                'employment_nature' => $natures,
                'dbt_benefits' => $mSchemes,
                'has_dbt_benefits' => !empty($mSchemes) ? 'Yes' : 'No',
                'has_pan_card' => is_null($m->has_pan_card) ? null : ($m->has_pan_card ? 'Yes' : 'No'),
                'pan_no' => $blankToNull($m->pan_no ?? null),
                'caa_applied' => (! empty($m->caa_application_status) && $m->caa_application_status !== 'Not Applicable') ? 'Yes' : 'No',
                'sir_tribunal_pending' => in_array($m->sir2026tribunal_status ?? '', ['Yes', 'No', 'Not Applicable']) ? $m->sir2026tribunal_status : null,
                'school_grade' => $blankToNull($m->school_grade ?? null),
                'school_name' => $blankToNull($m->school_name ?? null),
                'school_type' => $blankToNull($m->school_type ?? null),
                'vaccination_status' => $blankToNull($m->vaccination_status ?? null),
            ];
        }
        return $mapped;
    }

    private static function getMasterDataArray($filename, $varName)
    {
        $filePath = public_path('js/master-data/' . $filename);
        if (!file_exists($filePath)) {
            $filePath = base_path('public/js/master-data/' . $filename);
            if (!file_exists($filePath)) {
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

    /**
     * Stream PDF download response.
     */
    public static function downloadApplicationPdf($familyId, $districtCode, $cachedFormData = null, $cachedMembers = null, $cachedAppSerial = null, $cachedHofName = null, $cachedDate = null)
    {
        if (!empty($cachedFormData) && !empty($cachedMembers)) {
            $formData = $cachedFormData;
            $mappedMembers = $cachedMembers;
            $appSerialDisplay = $cachedAppSerial;
            $hofName = $cachedHofName;
            $submittedDate = $cachedDate;
            $tmpAppId = $formData['tmp_application_id'] ?? $familyId;
        } else {
            $data = self::getApplicationDataForPdf($familyId, $districtCode);
            if (!$data) {
                return null;
            }
            $formData = $data['formData'];
            $mappedMembers = $data['mappedMembers'];
            $appSerialDisplay = $data['appSerialDisplay'];
            $hofName = $data['hof']->member_name ?? 'N/A';
            $submittedDate = \Carbon\Carbon::parse($data['family']->created_at)->format('d-M-Y h:i A');
            $tmpAppId = $data['family']->tmp_application_id ?? $familyId;
        }

        $payload = self::generatePdfPayload($formData, $mappedMembers);
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.annapurna-application-receipt', [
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
            echo $pdf->stream();
        }, 'AY_Application_' . ($appSerialDisplay ?? $familyId) . '.pdf');
    }
}

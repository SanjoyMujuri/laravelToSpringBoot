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
}


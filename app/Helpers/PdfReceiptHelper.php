<?php

namespace App\Helpers;

class PdfReceiptHelper
{
    public static function maskAadhaar($aadhaar)
    {
        if (! $aadhaar || strlen(trim($aadhaar)) < 4) {
            return trim($aadhaar) ?: '—';
        }

        return 'XXXX - XXXX - '.substr(trim($aadhaar), -4);
    }

    public static function renderSectionHtml($fields)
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
        ];
        $hofHtml = self::renderSectionHtml($hofFields);

        $addressFields = [
            ['label' => 'District', 'value' => $formData['district_id'] ?? '—'],
            ['label' => 'Block / ULB', 'value' => $formData['blockurban'] ?? '—'],
            ['label' => 'GP / Ward', 'value' => $formData['gpward'] ?? '—'],
            ['label' => 'Village / Town / City', 'value' => $formData['village_town'] ?? '—'],
            ['label' => 'Post Office', 'value' => $formData['post_office'] ?? '—'],
            ['label' => 'Pincode', 'value' => $formData['pincode'] ?? '—'],
            ['label' => 'Police Station', 'value' => $formData['police_station'] ?? '—'],
        ];
        $addressHtml = self::renderSectionHtml($addressFields);

        $employmentNature = is_array($formData['hof_employment_nature'] ?? null)
            ? implode(', ', $formData['hof_employment_nature'])
            : ($formData['hof_employment_nature'] ?? '—');

        $hofDbtBenefits = $formData['hof_has_dbt_benefits'] ?? null;
        if (is_array($formData['hof_dbt_benefits'] ?? null)) {
            $schemes = array_filter(array_column($formData['hof_dbt_benefits'], 'scheme_name'));
            if (! empty($schemes)) {
                $schemesStr = implode(', ', $schemes);
                $hofDbtBenefits = ($hofDbtBenefits === 'Yes') ? "Yes ($schemesStr)" : $schemesStr;
            }
        } elseif (is_string($formData['hof_dbt_benefits'] ?? null) && ! empty($formData['hof_dbt_benefits'])) {
            $hofDbtBenefits = $formData['hof_dbt_benefits'];
        }
        $hofDbtBenefits = $hofDbtBenefits ?: '—';

        $otherDetailsFields = [
            ['label' => 'Apply Annapurna Yojana?', 'value' => $formData['hof_applying_for_ay'] ?? '—'],
            ['label' => 'EPIC/Voter ID No.', 'value' => $formData['hof_epic_no'] ?? '—'],
            ['label' => 'Assembly Constituency No.', 'value' => $formData['hof_assembly_constituency'] ?? '—'],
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
            ['label' => 'Does HOF receive Govt benefits?', 'value' => $hofDbtBenefits],
        ];
        $otherDetailsHtml = self::renderSectionHtml($otherDetailsFields);

        $mappedMembersHtml = [];
        foreach ($members as $member) {
            $memberType = $member['member_type'] ?? 'adult';
            $memberFields = [
                ['label' => 'Date of Birth', 'value' => $member['dob'] ?? '—'],
                ['label' => 'Gender', 'value' => $genderMap[$member['gender'] ?? ''] ?? ($member['gender'] ?? '—')],
                ['label' => 'Aadhaar Number', 'value' => self::maskAadhaar($member['aadhaar'] ?? '')],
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
                $memberEmp = is_array($member['employment_nature'] ?? null)
                    ? implode(', ', $member['employment_nature'])
                    : ($member['employment_nature'] ?? '—');

                $memberDbt = $member['has_dbt_benefits'] ?? null;
                if (is_array($member['dbt_benefits'] ?? null)) {
                    $schemes = array_filter(array_column($member['dbt_benefits'], 'scheme_name'));
                    if (! empty($schemes)) {
                        $schemesStr = implode(', ', $schemes);
                        $memberDbt = ($memberDbt === 'Yes') ? "Yes ($schemesStr)" : $schemesStr;
                    }
                } elseif (is_string($member['dbt_benefits'] ?? null) && ! empty($member['dbt_benefits'])) {
                    $memberDbt = $member['dbt_benefits'];
                }
                $memberDbt = $memberDbt ?: '—';

                $memberFields = array_merge($memberFields, [
                    ['label' => 'Nature of Employment', 'value' => $memberEmp],
                    ['label' => 'Has PAN card?', 'value' => $member['has_pan_card'] ?? '—'],
                    ['label' => 'Name as on PAN Card', 'value' => $member['pan_name'] ?? '—'],
                    ['label' => 'PAN Number', 'value' => $member['pan_no'] ?? '—'],
                    ['label' => 'CAA Application Status', 'value' => $member['caa_applied'] ?? '—'],
                    ['label' => 'SIR 2026 / Tribunal Pending?', 'value' => $member['sir_tribunal_pending'] ?? '—'],
                    ['label' => 'Does Member receive Govt benefits?', 'value' => $memberDbt],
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
}

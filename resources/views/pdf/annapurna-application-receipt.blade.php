<!DOCTYPE html>
<html>

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Application Receipt - {{ $submittedAppId }}</title>
    <style>
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 11px;
            color: #333;
            line-height: 1.4;
        }

        .header-box {
            background-color: #78350f;
            color: white;
            border-radius: 8px;
            padding: 15px;
            text-align: center;
            margin-bottom: 20px;
        }

        .header-box .label {
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
            color: #fde68a;
            margin-bottom: 5px;
        }

        .header-box .value {
            font-size: 20px;
            font-family: monospace;
            font-weight: bold;
            color: #fef3c7;
            margin: 0;
        }

        .info-table {
            width: 100%;
            border: 1px solid #e5e7eb;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        .info-table td {
            padding: 8px;
            border-bottom: 1px solid #f3f4f6;
        }

        .info-table .bg-gray {
            background-color: #f9fafb;
        }

        .info-table .label {
            font-size: 10px;
            color: #6b7280;
            text-transform: uppercase;
            font-weight: bold;
            margin-bottom: 2px;
        }

        .info-table .value {
            font-size: 13px;
            font-weight: bold;
            color: #1f2937;
        }

        /* Data tables */
        .section-title {
            font-size: 12px;
            font-weight: bold;
            color: #b45309;
            border-bottom: 1px solid #b45309;
            margin-bottom: 8px;
            padding-bottom: 4px;
            margin-top: 15px;
            text-transform: uppercase;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            table-layout: fixed;
        }

        .data-table td {
            padding: 5px 4px;
            vertical-align: top;
            border-bottom: 1px dotted #ccc;
        }

        .data-table td.field-label {
            width: 20%;
            font-weight: bold;
            color: #4b5563;
            font-size: 10px;
        }

        .data-table td.field-value {
            width: 30%;
            color: #1f2937;
            font-size: 11px;
        }

        /* Watermark */
        .watermark {
            position: fixed;
            top: 40%;
            left: 5%;
            width: 90%;
            text-align: center;
            transform: rotate(-35deg);
            transform-origin: 50% 50%;
            z-index: -1;
            font-size: 55px;
            font-weight: bold;
            color: rgba(0, 0, 0, 0.08);
            /* Use rgba instead of opacity for DOMPDF */
        }
    </style>
</head>

<body>

    <div class="watermark">GOVERNMENT OF WEST BENGAL</div>

    <div style="text-align: center; margin-bottom: 15px; border-bottom: 2px solid #78350f; padding-bottom: 10px;">
        <h2 style="margin: 0; font-size: 18px; text-transform: uppercase; letter-spacing: 1px; color: #78350f;">
            Government of West Bengal</h2>
        <div style="font-size: 14px; font-weight: bold; margin-top: 5px; color: #b45309;">FDLC Submitted Application
            Form Receipt</div>
    </div>

    <div class="header-box">
        <div class="label">FDLC Submitted Application ID</div>
        <div class="value">{{ $submittedAppId }}</div>
    </div>

    <table class="info-table">
        <tr>
            <td class="bg-gray" width="50%">
                <div class="label">Head of Family (HOF)</div>
                <div class="value">{{ $submittedHofName ?: '—' }}</div>
            </td>
            <td width="50%">
                <div class="label">Submission Date & Time</div>
                <div class="value">{{ $submittedDate }}</div>
            </td>
        </tr>
    </table>

    @php
        function maskAadhaar($aadhaar)
        {
            if (!$aadhaar || strlen(trim($aadhaar)) < 4)
                return trim($aadhaar) ?: '—';
            return 'XXXX - XXXX - ' . substr(trim($aadhaar), -4);
        }

        $districtLabel = data_get(collect($districts)->firstWhere('id', $formData['district_id'] ?? null), 'name') ?? ($formData['district_id'] ?? '—');
        $blockLabel = data_get(collect($blocks)->firstWhere('id', $formData['blockurban'] ?? null), 'name') ?? ($formData['blockurban'] ?? '—');
        $gpLabel = data_get(collect($gps)->firstWhere('id', $formData['gpward'] ?? null), 'name') ?? ($formData['gpward'] ?? '—');

        $hofEmployment = is_array($formData['hof_employment_nature'] ?? null)
            ? implode(', ', $formData['hof_employment_nature'])
            : ($formData['hof_employment_nature'] ?? '—');

        $hofGovtBenefits = ($formData['hof_has_dbt_benefits'] ?? 'No') === 'Yes' && !empty($formData['hof_dbt_benefits'])
            ? (is_array($formData['hof_dbt_benefits']) ? implode(', ', array_filter(array_column($formData['hof_dbt_benefits'], 'scheme_name'))) : $formData['hof_dbt_benefits'])
            : ($formData['hof_has_dbt_benefits'] ?? '—');

        $genderMap = ['M' => 'Male', 'F' => 'Female', 'O' => 'Other',];

        function renderSection($fields)
        {
            $html = '<table class="data-table">';
            $chunks = array_chunk($fields, 2);
            foreach ($chunks as $chunk) {
                $html .= '<tr>';
                // First column
                $label1 = $chunk[0]['label'];
                $val1 = htmlspecialchars($chunk[0]['value'] ?? '—');
                $html .= "<td class='field-label'>{$label1}</td><td class='field-value'>{$val1}</td>";

                // Second column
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
    @endphp

    <div class="section-title">Head of Family Details</div>
    {!! renderSection([
    ['label' => 'Name', 'value' => $formData['hof_name'] ?? '—'],
    ['label' => 'Date of Birth', 'value' => $formData['hof_dob'] ?? '—'],
    ['label' => 'Gender', 'value' => $genderMap[$formData['hof_gender'] ?? ''] ?? ($formData['hof_gender'] ?? '—')],
    ['label' => 'Aadhaar', 'value' => !empty($formData['hof_aadhaar']) ? '********' . substr($formData['hof_aadhaar'], -4) : '—'],
    ['label' => 'Contact No.', 'value' => $formData['contact_no'] ?? '—'],
    ['label' => 'Category', 'value' => $formData['category'] ?? '—'],
    ['label' => 'Religion', 'value' => $formData['religion'] ?? '—'],
]) !!}

    <div class="section-title">Address Details</div>
    {!! renderSection([
    ['label' => 'District', 'value' => $districtLabel],
    ['label' => 'Block/ULB', 'value' => $blockLabel],
    ['label' => 'GP/Ward', 'value' => $gpLabel],
    ['label' => 'Village/Town', 'value' => $formData['village_town'] ?? '—'],
    ['label' => 'Post Office', 'value' => $formData['post_office'] ?? '—'],
    ['label' => 'PIN Code', 'value' => $formData['pincode'] ?? '—'],
    ['label' => 'Police Station', 'value' => $formData['police_station'] ?? '—'],
]) !!}

    <div class="section-title">Other Details</div>
    {!! renderSection([
    ['label' => 'Applying for AY?', 'value' => $formData['hof_applying_for_ay'] ?? '—'],
    ['label' => 'EPIC / Voter ID', 'value' => $formData['hof_epic_no'] ?? '—'],
    ['label' => 'Assembly Const.', 'value' => $formData['hof_assembly_constituency'] ?? '—'],
    ['label' => 'Part No.', 'value' => $formData['hof_part_no'] ?? '—'],
    ['label' => 'Digital Ration Card?', 'value' => $formData['has_digital_ration_card'] ?? '—'],
    ['label' => 'Ration Card Type', 'value' => $formData['ration_card_type'] ?? '—'],
    ['label' => 'Pucca Rooms?', 'value' => $formData['has_pucca_rooms'] ?? '—'],
    ['label' => 'Owns Land?', 'value' => $formData['owns_land'] ?? '—'],
    ['label' => 'Owns 4-Wheeler?', 'value' => $formData['owns_4_wheeler'] ?? '—'],
    ['label' => 'Health Insurance?', 'value' => $formData['has_health_insurance'] ?? '—'],
    ['label' => 'Swasthya Sathi URN', 'value' => $formData['swasthya_sathi_urn'] ?? '—'],
    ['label' => 'Literacy Status', 'value' => $formData['hof_literate_status'] ?? '—'],
    ['label' => 'Employment Nature', 'value' => $hofEmployment],
    ['label' => 'Pays Tax?', 'value' => $formData['pays_tax'] ?? '—'],
    ['label' => 'Annual Income', 'value' => $formData['total_annual_income'] ?? '—'],
    ['label' => 'Has PAN?', 'value' => $formData['has_pan_card'] ?? '—'],
    ['label' => 'PAN No.', 'value' => $formData['hof_pan_no'] ?? '—'],
    ['label' => 'Govt Benefits?', 'value' => $hofGovtBenefits],
]) !!}

    @if(!empty($members) && count($members) > 0)
        <div style="page-break-before: always;"></div>
        <div class="section-title">Family Members</div>

        @foreach($members as $index => $member)
            <div
                style="background:#f3f4f6; padding: 5px; margin-bottom: 5px; font-weight: bold; border-left: 3px solid #b45309;">
                Member {{ $index + 1 }}: {{ $member['name'] ?? '—' }} ({{ $member['relation'] ?? '—' }})
            </div>
            @php
                $memberType = $member['member_type'] ?? 'adult';
                $memberEmployment = is_array($member['employment_nature'] ?? null)
                    ? implode(', ', $member['employment_nature'])
                    : ($member['employment_nature'] ?? '—');

                $memberGovtBenefits = ($member['has_dbt_benefits'] ?? 'No') === 'Yes' && !empty($member['dbt_benefits'])
                    ? (is_array($member['dbt_benefits']) ? implode(', ', array_filter(array_column($member['dbt_benefits'], 'scheme_name'))) : $member['dbt_benefits'])
                    : ($member['has_dbt_benefits'] ?? '—');

                $memberFields = [
                    ['label' => 'Date of Birth', 'value' => $member['dob'] ?? '—'],
                    ['label' => 'Gender', 'value' => $genderMap[$member['gender'] ?? ''] ?? ($member['gender'] ?? '—')],
                    ['label' => 'Aadhaar', 'value' => !empty($member['aadhaar']) ? '********' . substr($member['aadhaar'], -4) : '—'],
                    ['label' => 'Contact No.', 'value' => $member['contact_no'] ?? '—'],
                    ['label' => 'Applying for AY?', 'value' => $member['applying_for_ay'] ?? '—'],
                    ['label' => 'Member Type', 'value' => ucfirst($memberType)],
                    ['label' => 'Category', 'value' => $member['category'] ?? '—'],
                    ['label' => 'Religion', 'value' => $member['religion'] ?? '—'],
                    ['label' => 'EPIC / Voter ID', 'value' => $member['epic_no'] ?? '—'],
                    ['label' => 'Physical Disability?', 'value' => $member['physical_disability'] ?? '—'],
                    ['label' => 'Disability %', 'value' => $member['physical_disability_percentage'] ?? '—'],
                    ['label' => 'Disability Cert No.', 'value' => $member['physical_disability_cert_no'] ?? '—'],
                    ['label' => 'Digital Ration Card?', 'value' => $member['has_digital_ration_card'] ?? '—'],
                    ['label' => 'Ration Card Type', 'value' => $member['ration_card_type'] ?? '—'],
                    ['label' => 'Health Insurance?', 'value' => $member['has_health_insurance'] ?? '—'],
                    ['label' => 'Swasthya Sathi URN', 'value' => $member['swasthya_sathi_urn'] ?? '—'],
                ];

                if ($memberType === 'adult') {
                    $memberFields = array_merge($memberFields, [
                        ['label' => 'Literacy Status', 'value' => $member['literate_status'] ?? '—'],
                        ['label' => 'Employment Nature', 'value' => $memberEmployment],
                        ['label' => 'Has PAN?', 'value' => $member['has_pan_card'] ?? '—'],
                        ['label' => 'PAN No.', 'value' => $member['pan_no'] ?? '—'],
                        ['label' => 'CAA Applied?', 'value' => $member['caa_applied'] ?? '—'],
                        ['label' => 'SIR Tribunal?', 'value' => $member['sir_tribunal_pending'] ?? '—'],
                        ['label' => 'Govt Benefits?', 'value' => $memberGovtBenefits],
                    ]);
                } else {
                    $memberFields = array_merge($memberFields, [
                        ['label' => 'School Grade', 'value' => $member['school_grade'] ?? '—'],
                        ['label' => 'School Name', 'value' => $member['school_name'] ?? '—'],
                        ['label' => 'School Type', 'value' => $member['school_type'] ?? '—'],
                        ['label' => 'Vaccination Status', 'value' => $member['vaccination_status'] ?? '—'],
                    ]);
                }
            @endphp
            {!! renderSection($memberFields) !!}
            <div style="margin-bottom: 15px;"></div>
        @endforeach
    @endif

</body>

</html>
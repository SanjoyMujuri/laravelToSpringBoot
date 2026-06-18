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
            padding: 10px;
            text-align: center;
            margin-bottom: 15px;
        }

        .header-box .label {
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
            color: #fde68a;
            margin-bottom: 3px;
        }

        .header-box .value {
            font-size: 18px;
            font-family: monospace;
            font-weight: bold;
            color: #fef3c7;
            margin: 0;
        }

        .info-table {
            width: 100%;
            border: 1px solid #e5e7eb;
            border-collapse: collapse;
            margin-bottom: 15px;
        }

        .info-table td {
            padding: 6px 8px;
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
            margin-bottom: 5px;
            padding-bottom: 2px;
            margin-top: 10px;
            text-transform: uppercase;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
            table-layout: fixed;
        }

        .data-table td {
            padding: 3px 4px;
            vertical-align: top;
            border-bottom: 1px dotted #ccc;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        .data-table td.field-label {
            width: 30%;
            font-weight: bold;
            color: #4b5563;
            font-size: 10px;
        }

        .data-table td.field-value {
            width: 20%;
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
        .ekyc-highlight-box {
            background-color: #fdf8e2;
            border: 1px solid #d97706;
            border-radius: 4px;
            padding: 6px 10px;
            margin-top: 5px;
            margin-bottom: 8px;
        }
        .ekyc-title {
            font-size: 9px;
            font-weight: bold;
            color: #b45309;
            text-transform: uppercase;
            margin-bottom: 3px;
        }
        .ekyc-grid {
            width: 100%;
            border-collapse: collapse;
        }
        .ekyc-grid td {
            padding: 2px 4px;
            vertical-align: top;
        }
        .ekyc-label {
            font-size: 8px;
            color: #78350f;
            font-weight: bold;
            text-transform: uppercase;
        }
        .ekyc-value {
            font-size: 10px;
            font-weight: bold;
            color: #1f2937;
        }
    </style>
</head>

<body>

    <div class="watermark">GOVERNMENT OF WEST BENGAL</div>

    <div style="text-align: center; margin-bottom: 15px; border-bottom: 2px solid #78350f; padding-bottom: 10px;">
        <img src="{{ public_path('images/Emblem_of_India.png') }}" style="height: 45px; margin-bottom: 5px;"
            alt="Ashoka Stambh"><br>
        <h2 style="margin: 0; font-size: 18px; text-transform: uppercase; letter-spacing: 1px; color: #78350f;">
            Government of West Bengal</h2>
        <div style="font-size: 14px; font-weight: bold; margin-top: 5px; color: #b45309;">FLDC Submitted Application
            Form Receipt</div>
    </div>

    <div class="header-box">
        <div class="label">FLDC Submitted Application ID</div>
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

    <div class="section-title">
        Head of Family Details
        @if(($formData['hof_applying_for_ay'] ?? '') === 'Yes')
            <span style="font-size: 11px; padding: 2px 6px; background-color: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; border-radius: 4px; margin-left: 10px; vertical-align: middle;">
                Applying for AY
            </span>
        @endif
    </div>
    @if(!empty($name_as_aadhar) || !empty($gender_as_aadhar) || !empty($dob_as_aadhar))
        <div class="ekyc-highlight-box" style="page-break-inside: avoid;">
            <div class="ekyc-title">✔ Aadhaar {{ $ekyc_data_status ?? '' }} Details</div>
            <table class="ekyc-grid">
                <tr>
                    <td width="33%">
                        <div class="ekyc-label">Name as per Aadhaar</div>
                        <div class="ekyc-value">{{ $name_as_aadhar ?? '—' }}</div>
                    </td>
                    <td width="33%">
                        <div class="ekyc-label">Gender as per Aadhaar</div>
                        <div class="ekyc-value">
                            @php
                                $genderMap = ['M' => 'Male', 'F' => 'Female', 'O' => 'Other'];
                                $genderText = $genderMap[strtoupper($gender_as_aadhar ?? '')] ?? ($gender_as_aadhar ?? '—');
                            @endphp
                            {{ $genderText }}
                        </div>
                    </td>
                    <td width="34%">
                        <div class="ekyc-label">DOB as per Aadhaar</div>
                        <div class="ekyc-value">
                            @php
                                $dobText = $dob_as_aadhar ?? '';
                                if (!empty($dobText)) {
                                    try {
                                        $dobText = \Carbon\Carbon::parse($dobText)->format('d-M-Y');
                                    } catch (\Exception $e) {}
                                }
                            @endphp
                            {{ $dobText ?: '—' }}
                        </div>
                    </td>
                </tr>
            </table>
        </div>
    @endif
    {!! $hofHtml !!}

    <div class="section-title">Address Details</div>
    {!! $addressHtml !!}

    <div class="section-title">Other Details</div>
    {!! $otherDetailsHtml !!}

    @if (!empty($members) && count($members) > 0)
        <div class="section-title" style="margin-top: 15px;">Family Members</div>

        @foreach ($members as $index => $member)
            <div style="page-break-inside: avoid; margin-bottom: 15px;">
                <div
                style="background:#f3f4f6; padding: 5px; margin-bottom: 5px; font-weight: bold; border-left: 3px solid #b45309;">
                Member {{ $index + 1 }}: {{ $member['name'] ?? '—' }} ({{ $member['relation'] ?? '—' }})
                @if(($member['applying_for_ay'] ?? '') === 'Yes')
                    <span style="font-size: 11px; padding: 2px 6px; background-color: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; border-radius: 4px; margin-left: 10px; vertical-align: middle;">
                        Applying for AY
                    </span>
                @endif
            </div>
            @if(!empty($member['name_as_aadhar']) || !empty($member['gender_as_aadhar']) || !empty($member['dob_as_aadhar']))
                <div class="ekyc-highlight-box" style="page-break-inside: avoid;">
                    <div class="ekyc-title">✔ Aadhaar{{ $member['ekyc_data_status'] ?? '' }} Details</div>
                    <table class="ekyc-grid">
                        <tr>
                            <td width="33%">
                                <div class="ekyc-label">Name as per Aadhaar</div>
                                <div class="ekyc-value">{{ $member['name_as_aadhar'] ?? '—' }}</div>
                            </td>
                            <td width="33%">
                                <div class="ekyc-label">Gender as per Aadhaar</div>
                                <div class="ekyc-value">
                                    @php
                                        $genderMap = ['M' => 'Male', 'F' => 'Female', 'O' => 'Other'];
                                        $genderText = $genderMap[strtoupper($member['gender_as_aadhar'] ?? '')] ?? ($member['gender_as_aadhar'] ?? '—');
                                    @endphp
                                    {{ $genderText }}
                                </div>
                            </td>
                            <td width="34%">
                                <div class="ekyc-label">DOB as per Aadhaar</div>
                                <div class="ekyc-value">
                                    @php
                                        $dobText = $member['dob_as_aadhar'] ?? '';
                                        if (!empty($dobText)) {
                                            try {
                                                $dobText = \Carbon\Carbon::parse($dobText)->format('d-M-Y');
                                            } catch (\Exception $e) {}
                                        }
                                    @endphp
                                    {{ $dobText ?: '—' }}
                                </div>
                            </td>
                        </tr>
                    </table>
                </div>
            @endif
                {!! $member['html'] !!}
            </div>
        @endforeach
    @endif

    <div style="margin-top: 25px; padding-top: 15px; border-top: 2px dashed #78350f; page-break-inside: avoid;">
        <div class="section-title" style="margin-bottom: 10px;">Declaration & Consent</div>
        <table style="width: 100%; border: none;">
            <tr>
                <td
                    style="width: 30px; vertical-align: top; font-family: DejaVu Sans, sans-serif; font-size: 18px; color: #15803d;">
                    ☑
                </td>
                <td
                    style="vertical-align: top; font-size: 11px; color: #374151; line-height: 1.5; text-align: justify;">
                    <strong>I hereby declare that the above information is true to the best of my knowledge and I have
                        provided all the supporting documents where applicable and HAVE NOT missed any criteria as
                        mentioned above. I understand that my social protection benefits will be stopped if any
                        information provided by me turns out to be false.</strong>
                </td>
            </tr>
        </table>
    </div>

</body>

</html>

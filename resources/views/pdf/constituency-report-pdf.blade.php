<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>ANNAPURNA SCHEME - CONSTITUENCY REPORT</title>
    <style>
        @page {
            margin: 35px 25px 35px 25px;
            size: letter landscape;
        }

        body {
            font-family: 'Helvetica', 'DejaVu Sans', sans-serif;
            font-size: 8pt;
            color: #1F2937;
            margin: 0;
            padding: 0;
        }

        /* Running Header & Footer styling */
        .page-border {
            position: fixed;
            top: -15px;
            left: -10px;
            right: -10px;
            bottom: -15px;
            border: 1.5pt solid #C2410C;
            z-index: -1000;
        }

        .page-border-inner {
            position: fixed;
            top: -12px;
            left: -7px;
            right: -7px;
            bottom: -12px;
            border: 0.5pt solid #FED7AA;
            z-index: -999;
        }

        /* Cover Page Styling */
        .cover-container {
            text-align: center;
            padding-top: 40px;
        }

        .cover-title {
            font-size: 20pt;
            font-weight: bold;
            color: #7C2D12;
            margin-bottom: 12px;
            text-transform: uppercase;
        }

        .cover-subtitle {
            font-size: 13pt;
            color: #9A3412;
            margin-bottom: 30px;
        }

        .summary-table {
            width: 520px;
            margin: 0 auto 30px auto;
            border-collapse: collapse;
            font-size: 9.5pt;
        }

        .summary-table th {
            background-color: #C2410C;
            color: #FFFFFF;
            font-size: 10pt;
            font-weight: bold;
            padding: 8px 12px;
            text-align: left;
            border: 0.5pt solid #FED7AA;
        }

        .summary-table td {
            padding: 7px 12px;
            border: 0.5pt solid #FED7AA;
            text-align: left;
        }

        .summary-table tr:nth-child(even) {
            background-color: #FFF7ED;
        }

        .summary-table tr:nth-child(odd) {
            background-color: #FFFFFF;
        }

        .label-text {
            color: #4B5563;
        }

        .val-text {
            font-weight: bold;
            color: #1F2937;
        }

        .subnote {
            font-style: italic;
            font-size: 8.5pt;
            color: #6B7280;
            margin-top: 25px;
        }

        .page-break {
            page-break-after: always;
        }

        /* Data Section */
        .section-heading {
            font-size: 13pt;
            font-weight: bold;
            color: #7C2D12;
            margin-bottom: 10px;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 5px;
        }

        .data-table th {
            background-color: #C2410C;
            color: #FFFFFF;
            font-weight: bold;
            font-size: 7.5pt;
            padding: 6px 4px;
            border: 0.4pt solid #FED7AA;
            text-align: left;
        }

        .data-table td {
            font-size: 7pt;
            padding: 4px 4px;
            border: 0.4pt solid #FED7AA;
            vertical-align: middle;
        }

        .main-row {
            background-color: #FFFFFF;
        }

        .address-row td {
            background-color: #FFF7ED;
            font-style: italic;
            font-size: 7pt;
            color: #4B5563;
            padding: 3px 6px;
        }
    </style>
</head>
<body>

    <script type="text/php">
        if (isset($pdf)) {
            $font = $fontMetrics->get_font("Helvetica", "normal");
            $fontBold = $fontMetrics->get_font("Helvetica", "bold");
            $size = 8;
            
            // Running Header
            $pdf->page_text(35, 18, "ANNAPURNA SCHEME - CONSTITUENCY REPORT", $fontBold, $size, array(0.486, 0.176, 0.07));
            
            // Running Footer
            $pdf->page_text(35, 575, "Confidential", $font, $size, array(0.294, 0.333, 0.388));
            $pdf->page_text(700, 575, "Page {PAGE_NUM} of {PAGE_COUNT}", $font, $size, array(0.294, 0.333, 0.388));
        }
    </script>

    <!-- Page Borders -->
    <div class="page-border"></div>
    <div class="page-border-inner"></div>

    <!-- COVER PAGE -->
    <div class="cover-container">
        <div class="cover-title">ANNAPURNA SCHEME BENEFICIARY REPORT</div>
        <div class="cover-subtitle">Assembly Constituency: <strong>{{ $assemblyText }}</strong> (No: {{ $groupKey }})</div>

        <table class="summary-table">
            <thead>
                <tr>
                    <th style="width: 70%;">Description</th>
                    <th style="width: 30%;">Count / Value</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="label-text">Total Annapurna Applied / Beneficiaries</td>
                    <td class="val-text">{{ number_format($metrics['total_members']) }}</td>
                </tr>
                <tr>
                    <td class="label-text">June Paid Count</td>
                    <td class="val-text">{{ number_format($metrics['june_payment_count']) }}</td>
                </tr>
                <tr>
                    <td class="label-text">July Paid Count</td>
                    <td class="val-text">{{ number_format($metrics['july_payment_count']) }}</td>
                </tr>
                <tr>
                    <td class="label-text">JKS Count</td>
                    <td class="val-text">{{ number_format($metrics['jks_non_null_count']) }}</td>
                </tr>
                <tr>
                    <td class="label-text">Under Enquiry Count</td>
                    <td class="val-text">{{ number_format($metrics['under_enquiry_count']) }}</td>
                </tr>
                <tr>
                    <td class="label-text">Rejected Count</td>
                    <td class="val-text">{{ number_format($metrics['rejected_count']) }}</td>
                </tr>
            </tbody>
        </table>

        <div class="subnote">
            This document contains confidential beneficiary listings categorized by constituency. Detailed records follow on subsequent pages.
        </div>
    </div>

    <!-- PAGE BREAK FOR DATA LISTING -->
    <div class="page-break"></div>

    <!-- DATA LISTING PAGE -->
    <div>
        <div class="section-heading">
            Detailed Beneficiary Records - {{ $assemblyText }} (Constituency No: {{ $groupKey }})
        </div>

        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 4%; text-align: center;">Sl. No.</th>
                    <th style="width: 10%;">Application No</th>
                    <th style="width: 13%;">Member Name</th>
                    <th style="width: 9%;">Mobile No</th>
                    <th style="width: 9%;">District</th>
                    <th style="width: 9%;">Block/MC</th>
                    <th style="width: 9%;">GP/Ward</th>
                    <th style="width: 10%;">Assembly Constituency</th>
                    <th style="width: 6%; text-align: center;">June Paid</th>
                    <th style="width: 6%; text-align: center;">July Paid</th>
                    <th style="width: 8%;">Beneficiary Status</th>
                    <th style="width: 7%;">Application Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($rows as $idx => $row)
                    @php
                        $juneVal = $row['june_payment'] ?? null;
                        $julyVal = $row['july_payment'] ?? null;

                        $junePaid = ($juneVal === true || $juneVal === 't' || $juneVal === 'True' || $juneVal == 1 || $juneVal === '1') ? 'Yes' : 'No';
                        $julyPaid = ($julyVal === true || $julyVal === 't' || $julyVal === 'True' || $julyVal == 1 || $julyVal === '1') ? 'Yes' : 'No';
                    @endphp
                    <tr class="main-row">
                        <td style="text-align: center;">{{ $idx + 1 }}</td>
                        <td>{{ $row['app_serial'] ?? '' }}</td>
                        <td>{{ $row['member_name'] ?? '' }}</td>
                        <td>{{ $row['mobile_no'] ?? '' }}</td>
                        <td>{{ $row['district_name'] ?? '' }}</td>
                        <td>{{ $row['block_name'] ?? '' }}</td>
                        <td>{{ $row['panchayat_name'] ?? '' }}</td>
                        <td>{{ $row['assembly_text'] ?? '' }}</td>
                        <td style="text-align: center;">{{ $junePaid }}</td>
                        <td style="text-align: center;">{{ $julyPaid }}</td>
                        <td>{{ $row['beneficiary_status'] ?? '' }}</td>
                        <td>{{ $row['applicatation_stat'] ?? '' }}</td>
                    </tr>
                    <tr class="address-row">
                        <td colspan="12">
                            <strong>Address:</strong> {{ $row['address'] ?? '' }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

</body>
</html>

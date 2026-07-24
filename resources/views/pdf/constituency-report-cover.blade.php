<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>ANNAPURNA SCHEME - CONSTITUENCY REPORT COVER</title>
    <style>
        @page { margin: 35px 25px; size: letter landscape; }
        body {
            font-family: Helvetica, sans-serif;
            font-size: 9pt;
            color: #1F2937;
            margin: 0;
            padding: 0;
        }
        .border-outer {
            position: fixed;
            top: -18px; left: -12px; right: -12px; bottom: -18px;
            border: 1.5pt solid #C2410C;
            z-index: -1000;
        }
        .border-inner {
            position: fixed;
            top: -14px; left: -8px; right: -8px; bottom: -14px;
            border: 0.5pt solid #FED7AA;
            z-index: -999;
        }
        .running-header {
            position: fixed;
            top: -28px; left: 0; right: 0;
            font-size: 7.5pt;
            font-weight: bold;
            color: #7C2D12;
            text-align: left;
        }
        .running-footer {
            position: fixed;
            bottom: -28px; left: 0; right: 0;
            font-size: 7.5pt;
            color: #4B5563;
        }
        .running-footer .right { text-align: right; float: right; }

        .cover-wrap {
            text-align: center;
            padding-top: 50px;
        }
        .cover-title {
            font-size: 20pt;
            font-weight: bold;
            color: #7C2D12;
            text-transform: uppercase;
            margin-bottom: 12px;
        }
        .cover-subtitle {
            font-size: 13pt;
            color: #9A3412;
            margin-bottom: 35px;
        }
        .summary-table {
            width: 540px;
            margin: 0 auto 30px auto;
            border-collapse: collapse;
            font-size: 10pt;
        }
        .summary-table thead th {
            background-color: #C2410C;
            color: #FFFFFF;
            font-weight: bold;
            padding: 8px 14px;
            text-align: left;
            border: 0.5pt solid #FED7AA;
        }
        .summary-table tbody td {
            padding: 7px 14px;
            border: 0.5pt solid #FED7AA;
        }
        .summary-table tbody tr:nth-child(even) td { background-color: #FFF7ED; }
        .summary-table tbody tr:nth-child(odd)  td { background-color: #FFFFFF; }
        .label { color: #4B5563; }
        .val   { font-weight: bold; color: #1F2937; }
        .subnote {
            font-style: italic;
            font-size: 8.5pt;
            color: #6B7280;
            max-width: 600px;
            margin: 0 auto;
        }
    </style>
</head>
<body>
    <div class="border-outer"></div>
    <div class="border-inner"></div>
    <div class="running-header">ANNAPURNA SCHEME - CONSTITUENCY REPORT</div>
    <div class="running-footer">
        <span>Confidential</span>
        <span class="right">Page <script type="text/php">echo $PAGE_NUM; </script> of <script type="text/php">echo $PAGE_COUNT; </script></span>
    </div>

    <div class="cover-wrap">
        <div class="cover-title">ANNAPURNA SCHEME BENEFICIARY REPORT</div>
        <div class="cover-subtitle">
            Assembly Constituency: <strong>{{ $assemblyText }}</strong> (No: {{ $groupKey }})
        </div>

        <table class="summary-table">
            <thead>
                <tr>
                    <th style="width: 75%;">Description</th>
                    <th style="width: 25%;">Count</th>
                </tr>
            </thead>
            <tbody>
                @foreach ([
                    'Total Annapurna Applied / Beneficiaries' => $metrics['total_members'],
                    'June Paid Count'                         => $metrics['june_payment_count'],
                    'July Paid Count'                         => $metrics['july_payment_count'],
                    'JKS Count'                               => $metrics['jks_non_null_count'],
                    'Under Enquiry Count'                     => $metrics['under_enquiry_count'],
                    'Rejected Count'                          => $metrics['rejected_count'],
                ] as $label => $value)
                <tr>
                    <td class="label">{{ $label }}</td>
                    <td class="val">{{ number_format($value) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <div class="subnote">
            This document contains confidential beneficiary listings categorized by constituency.
            Detailed records follow in the subsequent part files.
        </div>
    </div>
</body>
</html>

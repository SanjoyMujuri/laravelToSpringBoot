<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>ANNAPURNA SCHEME - CONSTITUENCY REPORT COVER</title>
    <style>
        body {
            font-family: Helvetica, sans-serif;
            font-size: 9pt;
            color: #1F2937;
            margin: 40px;
            text-align: center;
        }
        h1 {
            font-size: 18pt;
            color: #7C2D12;
            text-transform: uppercase;
            margin-bottom: 8px;
        }
        h2 {
            font-size: 12pt;
            color: #9A3412;
            font-weight: normal;
            margin-bottom: 30px;
        }
        table {
            width: 500px;
            margin: 0 auto 25px auto;
            border-collapse: collapse;
            font-size: 9.5pt;
            text-align: left;
        }
        th {
            background: #C2410C;
            color: #fff;
            padding: 7px 12px;
            border: 0.5pt solid #FED7AA;
        }
        td {
            padding: 6px 12px;
            border: 0.5pt solid #FED7AA;
        }
        tr.even td { background: #FFF7ED; }
        tr.odd  td { background: #fff; }
        .val { font-weight: bold; }
        p.note {
            font-style: italic;
            font-size: 8pt;
            color: #6B7280;
        }
    </style>
</head>
<body>
    <h1>ANNAPURNA SCHEME BENEFICIARY REPORT</h1>
    <h2>Assembly Constituency: <strong>{{ $assemblyText }}</strong> (No: {{ $groupKey }})</h2>

    <table>
        <thead>
            <tr>
                <th style="width:75%">Description</th>
                <th style="width:25%">Count</th>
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
            @php $loop_even = $loop->even ? 'even' : 'odd'; @endphp
            <tr class="{{ $loop_even }}">
                <td>{{ $label }}</td>
                <td class="val">{{ number_format($value) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <p class="note">
        This document contains confidential beneficiary listings categorized by constituency.
        Detailed records follow in the subsequent part files.
    </p>
</body>
</html>

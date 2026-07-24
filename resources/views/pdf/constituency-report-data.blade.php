<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ $assemblyText }} Part {{ $partNumber }}</title>
    <style>
        /*
         * KEEP CSS MINIMAL — DomPDF allocates a Style object per element × rule.
         * With 300 rows × 2 tr × 12 td = 7200 elements, every extra rule
         * multiplies memory usage. Avoid: position:fixed, nth-child, complex selectors.
         */
        body {
            font-family: Helvetica, sans-serif;
            font-size: 7pt;
            color: #222;
            margin: 0;
            padding: 0;
        }
        h2 {
            font-size: 10pt;
            color: #7C2D12;
            margin: 0 0 2px 0;
        }
        p.meta {
            font-size: 7pt;
            color: #666;
            margin: 0 0 5px 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        th {
            background: #C2410C;
            color: #fff;
            font-size: 6.5pt;
            padding: 4px 3px;
            border: 0.3pt solid #aaa;
            text-align: left;
        }
        td {
            font-size: 6pt;
            padding: 3px 3px;
            border: 0.3pt solid #ccc;
            vertical-align: top;
        }
        tr.even td { background: #FFF7ED; }
        tr.odd  td { background: #fff; }
        tr.addr td {
            background: #FFF7ED;
            font-style: italic;
            font-size: 6pt;
            color: #555;
            padding: 1px 5px;
        }
    </style>
</head>
<body>
    <h2>{{ $assemblyText }} — Constituency No: {{ $groupKey }}</h2>
    <p class="meta">Part {{ $partNumber }} &nbsp;|&nbsp; Records in this part: {{ count($rows) }}</p>

    <table>
        <thead>
            <tr>
                <th style="width:3%">Sl.</th>
                <th style="width:9%">App No</th>
                <th style="width:12%">Member Name</th>
                <th style="width:8%">Mobile</th>
                <th style="width:8%">District</th>
                <th style="width:8%">Block/MC</th>
                <th style="width:8%">GP/Ward</th>
                <th style="width:9%">Assembly</th>
                <th style="width:5%">June Paid</th>
                <th style="width:5%">July Paid</th>
                <th style="width:12%">Benef. Status</th>
                <th style="width:13%">App Status</th>
            </tr>
        </thead>
        <tbody>
        @foreach($rows as $idx => $row)
            @php
                $even = ($idx % 2 === 0) ? 'even' : 'odd';
                $junePaid = ($row['june_payment'] === true || $row['june_payment'] === 't' || $row['june_payment'] == 1) ? 'Yes' : 'No';
                $julyPaid = ($row['july_payment'] === true || $row['july_payment'] === 't' || $row['july_payment'] == 1) ? 'Yes' : 'No';
            @endphp
            <tr class="{{ $even }}">
                <td>{{ $idx + 1 }}</td>
                <td>{{ $row['app_serial'] ?? '' }}</td>
                <td>{{ $row['member_name'] ?? '' }}</td>
                <td>{{ $row['mobile_no'] ?? '' }}</td>
                <td>{{ $row['district_name'] ?? '' }}</td>
                <td>{{ $row['block_name'] ?? '' }}</td>
                <td>{{ $row['panchayat_name'] ?? '' }}</td>
                <td>{{ $row['assembly_text'] ?? '' }}</td>
                <td>{{ $junePaid }}</td>
                <td>{{ $julyPaid }}</td>
                <td>{{ $row['beneficiary_status'] ?? '' }}</td>
                <td>{{ $row['applicatation_stat'] ?? '' }}</td>
            </tr>
            <tr class="addr">
                <td colspan="12">Addr: {{ $row['address'] ?? '' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</body>
</html>

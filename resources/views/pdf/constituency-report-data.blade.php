<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>{{ $assemblyText }} - Part {{ $partNumber }}</title>
    <style>
        @page { margin: 35px 25px; size: letter landscape; }
        body {
            font-family: Helvetica, sans-serif;
            font-size: 7.5pt;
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
        }
        .running-footer {
            position: fixed;
            bottom: -28px; left: 0; right: 0;
            font-size: 7.5pt;
            color: #4B5563;
        }
        .running-footer .right { float: right; }

        .section-heading {
            font-size: 11pt;
            font-weight: bold;
            color: #7C2D12;
            margin-bottom: 8px;
        }
        .part-label {
            font-size: 8pt;
            color: #6B7280;
            margin-bottom: 6px;
        }

        table.data-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;   /* ← critical: prevents DomPDF from re-measuring each cell */
        }
        table.data-table thead th {
            background-color: #C2410C;
            color: #FFFFFF;
            font-weight: bold;
            font-size: 7pt;
            padding: 5px 3px;
            border: 0.4pt solid #FED7AA;
            text-align: left;
            word-wrap: break-word;
        }
        table.data-table tbody td {
            font-size: 6.5pt;
            padding: 3px 3px;
            border: 0.4pt solid #FED7AA;
            vertical-align: top;
            word-wrap: break-word;
        }
        .main-row td { background-color: #FFFFFF; }
        .addr-row td {
            background-color: #FFF7ED;
            font-style: italic;
            font-size: 6.5pt;
            color: #4B5563;
            padding: 2px 5px;
        }
        .badge-green { color: #065f46; font-weight: bold; }
        .badge-gray  { color: #6B7280; }
        .badge-amber { color: #92400e; font-weight: bold; }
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

    <div class="section-heading">
        Detailed Beneficiary Records — {{ $assemblyText }} (Constituency No: {{ $groupKey }})
    </div>
    <div class="part-label">Part {{ $partNumber }} &nbsp;|&nbsp; Records in this part: {{ number_format(count($rows)) }}</div>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 3%;">Sl.</th>
                <th style="width: 9%;">Application No</th>
                <th style="width: 12%;">Member Name</th>
                <th style="width: 8%;">Mobile No</th>
                <th style="width: 8%;">District</th>
                <th style="width: 8%;">Block/MC</th>
                <th style="width: 8%;">GP/Ward</th>
                <th style="width: 9%;">Assembly Constituency</th>
                <th style="width: 5%; text-align:center;">June Paid</th>
                <th style="width: 5%; text-align:center;">July Paid</th>
                <th style="width: 12%;">Beneficiary Status</th>
                <th style="width: 13%;">Application Status</th>
            </tr>
        </thead>
        <tbody>
        @foreach($rows as $idx => $row)
            @php
                $junePaid = ($row['june_payment'] === true || $row['june_payment'] === 't' || $row['june_payment'] == 1) ? 'Yes' : 'No';
                $julyPaid = ($row['july_payment'] === true || $row['july_payment'] === 't' || $row['july_payment'] == 1) ? 'Yes' : 'No';
            @endphp
            <tr class="main-row">
                <td>{{ $idx + 1 }}</td>
                <td>{{ $row['app_serial'] ?? '' }}</td>
                <td>{{ $row['member_name'] ?? '' }}</td>
                <td>{{ $row['mobile_no'] ?? '' }}</td>
                <td>{{ $row['district_name'] ?? '' }}</td>
                <td>{{ $row['block_name'] ?? '' }}</td>
                <td>{{ $row['panchayat_name'] ?? '' }}</td>
                <td>{{ $row['assembly_text'] ?? '' }}</td>
                <td style="text-align:center;">
                    <span class="{{ $junePaid === 'Yes' ? 'badge-green' : 'badge-gray' }}">{{ $junePaid }}</span>
                </td>
                <td style="text-align:center;">
                    <span class="{{ $julyPaid === 'Yes' ? 'badge-green' : 'badge-gray' }}">{{ $julyPaid }}</span>
                </td>
                <td>
                    @php $bs = $row['beneficiary_status'] ?? ''; @endphp
                    <span class="{{ str_contains($bs,'Rejected') ? 'badge-amber' : ($bs ? 'badge-green' : 'badge-gray') }}">
                        {{ $bs ?: '—' }}
                    </span>
                </td>
                <td>{{ $row['applicatation_stat'] ?? '—' }}</td>
            </tr>
            <tr class="addr-row">
                <td colspan="12"><strong>Address:</strong> {{ $row['address'] ?? '' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</body>
</html>

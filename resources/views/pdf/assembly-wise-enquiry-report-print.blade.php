<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Assembly Wise Enquiry Report - {{ $assemblyName }}</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 10mm 10mm 15mm 10mm;
        }

        @media print {
            .no-print {
                display: none !important;
            }

            body {
                font-size: 9px;
                padding: 0;
            }

            table {
                page-break-inside: auto;
            }

            tr {
                page-break-inside: avoid;
                page-break-after: auto;
            }

            thead {
                display: table-header-group;
            }

            tfoot {
                display: table-footer-group;
            }
        }

        body {
            font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            font-size: 10px;
            color: #1e293b;
            margin: 0;
            padding: 15px;
            background: #fff;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #4f46e5;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }

        .title {
            font-size: 16px;
            font-weight: bold;
            color: #312e81;
            text-transform: uppercase;
            margin: 0;
        }

        .subtitle {
            font-size: 10px;
            color: #64748b;
            margin-top: 2px;
        }

        .meta-box {
            display: flex;
            justify-content: space-between;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            padding: 8px 12px;
            border-radius: 6px;
            margin-bottom: 12px;
            font-size: 10px;
        }

        .report-table {
            width: 100%;
            border-collapse: collapse;
        }

        .report-table th {
            background-color: #4f46e5;
            color: white;
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            padding: 5px 6px;
            border: 1px solid #3730a3;
            text-align: left;
        }

        .report-table td {
            padding: 4px 6px;
            border: 1px solid #cbd5e1;
            font-size: 9px;
            vertical-align: top;
            word-break: break-word;
        }

        .report-table tr:nth-child(even) {
            background-color: #f8fafc;
        }

        .badge {
            display: inline-block;
            padding: 1px 5px;
            border-radius: 3px;
            font-size: 8.5px;
            font-weight: bold;
        }

        .badge-green {
            background: #dcfce7;
            color: #166534;
        }

        .badge-gray {
            background: #f1f5f9;
            color: #475569;
        }

        .badge-amber {
            background: #fef3c7;
            color: #92400e;
        }

        .badge-indigo {
            background: #e0e7ff;
            color: #3730a3;
        }

        .btn-print {
            padding: 8px 16px;
            background: #4f46e5;
            color: white;
            border: none;
            border-radius: 6px;
            font-weight: bold;
            cursor: pointer;
            font-size: 12px;
            transition: background 0.2s;
        }

        .btn-print:hover {
            background: #3730a3;
        }
    </style>
</head>

<body>
    <div class="no-print"
        style="margin-bottom: 15px; display: flex; justify-content: space-between; align-items: center; background: #e0e7ff; padding: 10px 15px; border-radius: 8px;">
        <span style="font-weight: bold; color: #3730a3;">Report ready ({{ number_format($totalRecords) }} records).
            Click "Print / Save as PDF" below.</span>
        <button onclick="window.print()" class="btn-print">Print / Save as PDF</button>
    </div>

    <div class="header">
        <div>
            <h1 class="title">Annapurna Yojona - Assembly Wise Enquiry Report</h1>
            <div class="subtitle">Government of West Bengal — Department of Food & Supplies</div>
        </div>
        <div style="text-align: right; font-size: 9.5px; color: #64748b;">
            Generated on: {{ $reportGeneratedAt }}
        </div>
    </div>

    <div class="meta-box">
        <div><strong>District:</strong> {{ $districtName }} (Code: {{ $districtId }})</div>
        <div><strong>Assembly:</strong> {{ $assemblyName }} (No: {{ $assemblyNo }})</div>
        <div><strong>Total Applicants:</strong> {{ number_format($totalRecords) }}</div>
    </div>

    <table class="report-table">
        <thead>
            <tr>
                <th style="width: 4%; text-align: center;">Sl</th>
                <th style="width: 10%;">App No</th>
                <th style="width: 15%;">Member Name</th>
                <th style="width: 9%;">Mobile</th>
                <th style="width: 11%;">Block / MC</th>
                <th style="width: 11%;">GP / Ward</th>
                <th style="width: 18%;">Address</th>
                <th style="width: 6%; text-align: center;">July Pay</th>
                <th style="width: 6%; text-align: center;">Enquiry</th>
                <th style="width: 5%;">JKS ID</th>
                <th style="width: 5%;">Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach($records as $i => $row)
                <tr>
                    <td style="text-align: center;">{{ $i + 1 }}</td>
                    <td><strong>{{ !empty($row->app_serial) ? (str_starts_with((string) $row->app_serial, (string) $row->lgd_district_code) ? $row->app_serial : ($row->lgd_district_code . $row->app_serial)) : 'N/A' }}</strong>
                    </td>
                    <td>{{ $row->member_name ?? 'N/A' }}</td>
                    <td>{{ $row->mobile_no ?? '—' }}</td>
                    <td>{{ $blocksMap[$row->lgd_block_mc_code] ?? $row->lgd_block_mc_code ?? 'N/A' }}</td>
                    <td>{{ $gpsMap[$row->lgd_gp_ward_code] ?? $row->lgd_gp_ward_code ?? 'N/A' }}</td>
                    <td>{{ $row->address ?? '—' }}</td>
                    <td style="text-align: center;">
                        @if($row->july_payment)
                            <span class="badge badge-green">Yes</span>
                        @else
                            <span class="badge badge-gray">No</span>
                        @endif
                    </td>
                    <td style="text-align: center;">
                        @if($row->under_enquiry)
                            <span class="badge badge-amber">Yes</span>
                        @else
                            <span class="badge badge-gray">No</span>
                        @endif
                    </td>
                    <td>{{ $row->jks_id ?? '—' }}</td>
                    <td>
                        <span class="badge badge-indigo">{{ $row->application_status ?? 'Pending' }}</span>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <script>
        window.addEventListener('DOMContentLoaded', () => {
            setTimeout(() => {
                window.print();
            }, 600);
        });
    </script>
</body>

</html>
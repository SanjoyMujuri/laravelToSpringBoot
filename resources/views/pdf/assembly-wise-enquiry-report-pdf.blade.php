<!DOCTYPE html>
<html>

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Assembly Wise Annapurna Bhandar Report</title>
    <style>
        @page {
            margin: 15px;
            size: A4 landscape;
        }

        body {
            font-family: 'DejaVu Sans', sans-serif, helvetica;
            font-size: 10px;
            color: #1f2937;
            margin: 0;
            padding: 0;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }

        .header-title {
            font-size: 16px;
            font-weight: bold;
            color: #3730a3;
            text-align: center;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .header-subtitle {
            font-size: 10px;
            color: #4b5563;
            text-align: center;
            margin-top: 3px;
        }

        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            background-color: #f3f4f6;
            border: 1px solid #e5e7eb;
            border-radius: 4px;
        }

        .meta-table td {
            padding: 6px 10px;
            font-size: 10px;
        }

        .meta-label {
            font-weight: bold;
            color: #4b5563;
        }

        .meta-value {
            color: #111827;
            font-weight: bold;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 5px;
        }

        .data-table th {
            background-color: #3730a3;
            color: #ffffff;
            font-weight: bold;
            font-size: 9px;
            text-transform: uppercase;
            padding: 6px 4px;
            border: 1px solid #312e81;
            text-align: left;
        }

        .data-table td {
            padding: 5px 4px;
            border: 1px solid #d1d5db;
            font-size: 9px;
        }

        .data-table tr:nth-child(even) {
            background-color: #f9fafb;
        }

        .badge-green {
            color: #065f46;
            font-weight: bold;
        }

        .badge-gray {
            color: #4b5563;
        }

        .badge-amber {
            color: #92400e;
            font-weight: bold;
        }

        .footer {
            margin-top: 15px;
            text-align: right;
            font-size: 8px;
            color: #6b7280;
        }
    </style>
</head>

<body>

    <!-- Header Section -->
    <table class="header-table">
        <tr>
            <td class="header-title">Annapurna Bhandar — Assembly Wise Report</td>
        </tr>
        <tr>
            <td class="header-subtitle">Generated on {{ $reportGeneratedAt }}</td>
        </tr>
    </table>

    <!-- Metadata Section -->
    <table class="meta-table">
        <tr>
            <td width="33%"><span class="meta-label">District:</span> <span class="meta-value">{{ $districtName }} (Code: {{ $districtId }})</span></td>
            <td width="34%"><span class="meta-label">Assembly:</span> <span class="meta-value">{{ $assemblyName }} (No: {{ $assemblyNo }})</span></td>
            <td width="33%"><span class="meta-label">Total Records:</span> <span class="meta-value">{{ number_format($totalRecords) }}</span></td>
        </tr>
    </table>

    @if(!empty($summaryData['rows']))
    <!-- Summary Section -->
    <div style="font-weight: bold; font-size: 10px; color: #3730a3; margin-top: 10px; margin-bottom: 4px; text-transform: uppercase;">
        Block / MC & GP / Ward Wise Summary Report
    </div>
    <table class="data-table" style="margin-bottom: 15px;">
        <thead>
            <tr>
                <th width="4%" style="text-align: center;">Sl</th>
                <th width="10%">Block/MC Code</th>
                <th width="16%">Block/MC Name</th>
                <th width="10%">GP/Ward Code</th>
                <th width="16%">GP/Ward Name</th>
                <th width="10%" style="text-align: right;">Total Applicants</th>
                <th width="11%" style="text-align: right;">July Pay Get</th>
                <th width="11%" style="text-align: right;">LB Paid APY Get</th>
                <th width="11%" style="text-align: right;">Under Enquiry</th>
                <th width="11%" style="text-align: right;">PAE Marking</th>
            </tr>
        </thead>
        <tbody>
            @foreach($summaryData['rows'] as $sIndex => $sRow)
            <tr>
                <td style="text-align: center;">{{ $sIndex + 1 }}</td>
                <td>{{ $sRow['block_code'] }}</td>
                <td>{{ $sRow['block_name'] }}</td>
                <td>{{ $sRow['gp_code'] }}</td>
                <td>{{ $sRow['gp_name'] }}</td>
                <td style="text-align: right;">{{ number_format($sRow['total_count']) }}</td>
                <td style="text-align: right;">{{ number_format($sRow['july_payment_count']) }}</td>
                <td style="text-align: right;">{{ number_format($sRow['lb_data_paid_apy_count']) }}</td>
                <td style="text-align: right;">{{ number_format($sRow['under_enquiry_count']) }}</td>
                <td style="text-align: right;">{{ number_format($sRow['pae_marking_count']) }}</td>
            </tr>
            @endforeach
            <tr style="font-weight: bold; background-color: #e0e7ff;">
                <td colspan="5" style="text-align: right;">GRAND TOTAL</td>
                <td style="text-align: right;">{{ number_format($summaryData['totals']['total_count']) }}</td>
                <td style="text-align: right;">{{ number_format($summaryData['totals']['july_payment_count']) }}</td>
                <td style="text-align: right;">{{ number_format($summaryData['totals']['lb_data_paid_apy_count']) }}</td>
                <td style="text-align: right;">{{ number_format($summaryData['totals']['under_enquiry_count']) }}</td>
                <td style="text-align: right;">{{ number_format($summaryData['totals']['pae_marking_count']) }}</td>
            </tr>
        </tbody>
    </table>
    @endif

    <div style="font-weight: bold; font-size: 10px; color: #3730a3; margin-top: 10px; margin-bottom: 4px; text-transform: uppercase;">
        Detailed Beneficiary Listing
    </div>
    <!-- Data Table -->
    <table class="data-table">
        <thead>
            <tr>
                <th width="3%" style="text-align: center;">#</th>
                <th width="12%">Application No</th>
                <th width="16%">Member Name</th>
                <th width="10%">Mobile No</th>
                <th width="12%">Block / MC</th>
                <th width="12%">GP / Ward</th>
                <th width="7%" style="text-align: center;">July Pay</th>
                <th width="7%" style="text-align: center;">Enquiry</th>
                <th width="11%" style="text-align: center;">JKS Status</th>
                <th width="10%">App Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($records as $index => $row)
            <tr>
                <td style="text-align: center;">{{ $index + 1 }}</td>
                <td><strong>{{ !empty($row->app_serial) ? ($row->lgd_district_code . '.' . $row->app_serial) : 'N/A' }}</strong></td>
                <td>{{ $row->member_name }}</td>
                <td>{{ $row->mobile_no ?? '—' }}</td>
                <td>{{ $blocksMap[$row->lgd_block_mc_code] ?? $row->lgd_block_mc_code }}</td>
                <td>{{ $gpsMap[$row->lgd_gp_ward_code] ?? $row->lgd_gp_ward_code }}</td>
                <td style="text-align: center;">
                    <span class="{{ $row->july_payment ? 'badge-green' : 'badge-gray' }}">
                        {{ $row->july_payment ? 'Yes' : 'No' }}
                    </span>
                </td>
                <td style="text-align: center;">
                    <span class="{{ $row->under_enquiry ? 'badge-amber' : 'badge-gray' }}">
                        {{ $row->under_enquiry ? 'Yes' : 'No' }}
                    </span>
                </td>
                <td style="text-align: center;">
                    @php
                        $rawJksId = trim((string) ($row->jks_id ?? ''));
                    @endphp
                    @if(empty($rawJksId) || strtolower($rawJksId) === 'null')
                        <span class="badge-gray">No</span>
                    @elseif($rawJksId === '0000000000000')
                        <span class="badge-amber">PAE Marking</span>
                    @else
                        <span class="badge-green">Yes</span>
                    @endif
                </td>
                <td>{{ $row->application_status ?? 'Pending' }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="10" style="text-align: center; padding: 15px; color: #6b7280;">
                    No family records found for the selected Assembly.
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Page 1 of 1 | Report Generated Automatically from Annapurna Bhandar Portal
    </div>

</body>

</html>
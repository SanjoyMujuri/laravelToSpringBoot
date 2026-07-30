<?php

namespace App\Http\Controllers\MisReport;

use App\Http\Controllers\Controller;
use App\Exports\AssemblyWiseEnquiryExport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\LazyCollection;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;

class AssemblyWiseEnquiryReportController extends Controller
{
    public function index(Request $request)
    {
        return view('mis-report.assembly-wise-enquiry-report');
    }

    public function indexNew(Request $request)
    {
        return view('mis-report.assembly-wise-enquiry-report-new');
    }

    public function indexAYApplicantReport(Request $request)
    {
        return view('mis-report.ay-applicant-list-report');
    }

    // ─────────────────────────────────────────────────────────────
    // EXCEL EXPORT  (2-sheet: Summary + Data)
    // Uses the JOIN-based query with computed beneficiary_status
    // and applicatation_status columns as specified.
    // ─────────────────────────────────────────────────────────────
    public function exportExcel(Request $request)
    {
        $districtId = $request->query('district_id');
        $assemblyId = $request->query('assembly_id');
        $blockurban = $request->query('blockurban');
        $gpWard = $request->query('gp_ward');

        if (str_contains((string) $assemblyId, '|')) {
            [$dId, $aNo] = explode('|', (string) $assemblyId);
            $districtId = $districtId ?: $dId;
            $assemblyId = $aNo;
        }

        if (empty($assemblyId) && empty($districtId) && empty($blockurban) && empty($gpWard)) {
            abort(400, 'Please select at least one filter parameter first.');
        }

        try {
            ini_set('memory_limit', '4096M');
            set_time_limit(0);

            $assembliesMap = $this->getLocationMap('assemblies.js');
            $districtsMap = $this->getLocationMap('districts.js');
            $blocksMap = $this->getLocationMap('blocks.js') + $this->getLocationMap('ulbs.js');
            $gpsMap = $this->getLocationMap('gps.js') + $this->getLocationMap('ulb_wards.js');

            $selectedAsmName = 'ALL';
            if (!empty($assemblyId)) {
                $selectedAsmName = $assembliesMap[$assemblyId]
                    ?? $assembliesMap[(int) $assemblyId]
                    ?? $assemblyId;
            }

            $districtName = !empty($districtId) ? ($districtsMap[$districtId] ?? (string) $districtId) : 'ALL';
            $blockName = !empty($blockurban) ? ($blocksMap[$blockurban] ?? (string) $blockurban) : 'ALL';
            $gpWardName = !empty($gpWard) ? ($gpsMap[$gpWard] ?? (string) $gpWard) : 'ALL';

            // Convert names to uppercase
            $selectedAsmName = strtoupper($selectedAsmName);
            $districtName = strtoupper($districtName);
            $blockName = strtoupper($blockName);
            $gpWardName = strtoupper($gpWardName);

            // ── Summary totals for Sheet 1 ──
            $summaryTotals = $this->getSummaryTotals($assemblyId, $districtId, $blockurban, $gpWard);

            // ── Full data with JOIN query for Sheet 2 ──
            $params = [];
            $whereClauses = [];

            if (!empty($assemblyId)) {
                $whereClauses[] = "fm.assembly_constituency_no = ?";
                $params[] = (string) $assemblyId;
            } else {
                $whereClauses[] = "fm.assembly_constituency_no <> '' AND fm.assembly_constituency_no IS NOT NULL";
            }

            if (!empty($districtId)) {
                $whereClauses[] = "fm.lgd_district_code = ?";
                $params[] = (int) $districtId;
            }

            if (!empty($blockurban)) {
                $whereClauses[] = "fm.lgd_block_mc_code = ?";
                $params[] = (int) $blockurban;
            }

            if (!empty($gpWard)) {
                $whereClauses[] = "fm.lgd_gp_ward_code = ?";
                $params[] = (int) $gpWard;
            }

            $whereSql = implode(' AND ', $whereClauses);

            $sql = <<<SQL
SELECT
    (fm.lgd_district_code::text || fm.app_serial::text)    AS app_serial,
    fm.member_name,
    fm.mobile_no,
    d.name                                                  AS district_name,
    b.name                                                  AS block_name,
    p.name                                                  AS panchayat_name,
    fm.address,
    ma.text                                                 AS assembly_text,
    fm.july_payment,
    fm.lb_data_paid_apy,
    fm.assembly_constituency_no,
    CASE
        WHEN fm.next_level_role_id < 0                                   THEN 'District Rejected'
        WHEN fm.jks_id IS NOT NULL AND fm.jks_id = '0000000000000'       THEN 'Offline Now Digitized'
        WHEN fm.jks_id IS NOT NULL AND fm.jks_id <> '0000000000000'      THEN 'JKS'
        WHEN fm.under_enquiry = TRUE                                     THEN 'Under Enquiry'
    END AS beneficiary_status,
    CASE
        WHEN fm.next_level_role_id < 0                                                THEN 'District Rejected'
        WHEN fm.next_level_role_id > 0  AND fm.next_level_role_id < 10               THEN 'Reverted for Correction'
        WHEN fm.next_level_role_id = 10                                               THEN 'Submitted'
        WHEN fm.next_level_role_id > 10 AND fm.next_level_role_id < 20               THEN 'Verification Pending'
        WHEN fm.next_level_role_id >= 20 AND fm.next_level_role_id < 30              THEN 'Verified - Approval Pending'
        WHEN fm.next_level_role_id = 30                                               THEN 'Approved'
    END AS applicatation_status
FROM cross_check.ac_wise_beneficiary_details_consolidate_new fm
JOIN public.districts d
    ON fm.lgd_district_code = d.lgd_code::numeric
JOIN (
    SELECT lgd_code::int, name FROM public.blocks
    UNION ALL
    SELECT lgd_code::int, name FROM public.municipalities
) AS b
    ON fm.lgd_block_mc_code = b.lgd_code::int
JOIN (
    SELECT lgd_code::int, name FROM public.panchayats
    UNION ALL
    SELECT lgd_code::int, name FROM public.wards
) p
    ON fm.lgd_gp_ward_code = p.lgd_code::int
LEFT JOIN cross_check.mas_assemblies ma
    ON fm.assembly_constituency_no = ma.id::text
WHERE {$whereSql}
ORDER BY d.name, b.name, p.name, fm.app_serial
SQL;

            // Use cursor: streams rows from PostgreSQL one at a time instead of
            // loading all 1-1.5 lakh records into a PHP array at once.
            // Empty check reuses the already-fetched summary count (no extra query).
            if (!$summaryTotals || $summaryTotals->total_records == 0) {
                abort(404, 'No records found for the selected filters.');
            }

            $records = DB::connection('psql_conRead')->cursor($sql, $params);

            $fileName = 'AC_Report_' . ($assemblyId ?: ($blockurban ?: ($gpWard ?: $districtId))) . '.xlsx';

            return Excel::download(
                new AssemblyWiseEnquiryExport(
                    $summaryTotals,
                    $records,
                    $selectedAsmName,
                    $districtName,
                    (string) $assemblyId,
                    date('d-M-Y h:i:s A'),
                    $blockName,
                    $gpWardName
                ),
                $fileName
            );
        } catch (\Exception $e) {
            Log::error('Assembly wise Excel export error: ' . $e->getMessage() . "\n" . $e->getTraceAsString());
            abort(500, 'Failed to export Excel. ' . $e->getMessage());
        }
    }

    public function exportPdf(Request $request)
    {
        $districtId = $request->query('district_id');
        $assemblyId = $request->query('assembly_id');

        if (str_contains((string) $assemblyId, '|')) {
            [$dId, $aNo] = explode('|', (string) $assemblyId);
            $districtId = $districtId ?: $dId;
            $assemblyId = $aNo;
        }

        if (empty($assemblyId)) {
            abort(400, 'Please select an Assembly first.');
        }

        try {
            ini_set('memory_limit', '4096M');
            set_time_limit(0);

            $districtsMap = $this->getLocationMap('districts.js');
            $blocksMap = $this->getLocationMap('blocks.js') + $this->getLocationMap('ulbs.js');
            $gpsMap = $this->getLocationMap('gps.js') + $this->getLocationMap('ulb_wards.js');
            $assembliesMap = $this->getLocationMap('assemblies.js');

            $totals = $this->getSummaryTotals($assemblyId);

            $query = DB::connection('psql_conRead')
                ->table('cross_check.ac_wise_beneficiary_details_consolidate')
                ->where('assembly_constituency_no', (string) $assemblyId);

            $exportData = [];
            $index = 0;

            foreach (
                $query->select([
                    'member_name',
                    'mobile_no',
                    'lgd_district_code',
                    'lgd_block_mc_code',
                    'lgd_gp_ward_code',
                    'address',
                    'app_serial',
                    'assembly_constituency_no',
                    'july_payment',
                    'lb_data_paid_apy',
                    'under_enquiry',
                    'jks_id',
                    'detail_status',
                    'next_level_role_id',
                    'family_id',
                    'application_status'
                ])->orderBy('lgd_district_code', 'asc')
                    ->orderBy('lgd_block_mc_code', 'asc')
                    ->orderBy('lgd_gp_ward_code', 'asc')
                    ->cursor() as $row
            ) {
                $index++;
                $asmNo = $row->assembly_constituency_no;
                $assemblyName = $assembliesMap[$asmNo] ?? $assembliesMap[(int) $asmNo] ?? $asmNo ?? 'N/A';
                $blockName = $blocksMap[$row->lgd_block_mc_code] ?? $row->lgd_block_mc_code ?? 'N/A';
                $gpName = $gpsMap[$row->lgd_gp_ward_code] ?? $row->lgd_gp_ward_code ?? 'N/A';
                $appSerialDisplay = !empty($row->app_serial) ? (' ' . (str_starts_with((string) $row->app_serial, (string) $row->lgd_district_code) ? $row->app_serial : ($row->lgd_district_code . $row->app_serial))) : 'N/A';

                $exportData[] = [
                    'sl_no' => (string) $index,
                    'app_serial' => (string) $appSerialDisplay,
                    'member_name' => (string) ($row->member_name ?? 'N/A'),
                    'mobile_no' => (string) ($row->mobile_no ?? 'N/A'),
                    'district' => (string) ($districtsMap[$row->lgd_district_code] ?? $row->lgd_district_code),
                    'block_mc' => (string) $blockName,
                    'gp_ward' => (string) $gpName,
                    'address' => !empty($row->address) ? trim(preg_replace('/\s*,\s*/', ', ', preg_replace('/\s+/', ' ', str_replace(["\r\n", "\r", "\n", "\t"], ', ', (string) $row->address))), " \t\n\r\0\x0B,") : 'N/A',
                    'assembly_constituency_no' => (string) $assemblyName,
                    'july_payment' => $row->july_payment ? 'Yes' : 'No',
                    'lb_data_paid_apy' => $row->lb_data_paid_apy ? 'Yes' : 'No',
                    'under_enquiry' => $row->under_enquiry ? 'Yes' : 'No',
                    'jks_id' => (string) ($row->jks_id ?? 'N/A'),
                    'detail_status' => (string) ($row->detail_status ?? 'N/A'),
                    'next_level_role_id' => (string) ($row->next_level_role_id ?? 'N/A'),
                    'family_id' => (string) ($row->family_id ?? 'N/A'),
                    'application_status' => (string) ($row->application_status ?? 'N/A'),
                ];
            }

            if (empty($exportData)) {
                abort(404, 'No records found for the selected assembly.');
            }

            $selectedAsmName = $assembliesMap[$assemblyId] ?? $assemblyId;
            $fileName = 'AC_Report_' . $assemblyId . '.pdf';

            $pdf = Pdf::loadView('pdf.assembly-wise-enquiry-report-pdf', [
                'records' => collect($exportData),
                'totals' => $totals,
                'districtName' => $districtsMap[$districtId] ?? $districtId,
                'districtId' => $districtId,
                'assemblyName' => $selectedAsmName,
                'assemblyNo' => $assemblyId,
                'generatedAt' => date('d-M-Y h:i:s A'),
                'totalRecords' => count($exportData),
            ])
                ->setPaper('a4', 'landscape')
                ->setOption('isHtml5ParserEnabled', true)
                ->setOption('isRemoteEnabled', false)
                ->setOption('enable_font_subsetting', false)
                ->setOption('dpi', 72);

            return $pdf->download($fileName);
        } catch (\Exception $e) {
            Log::error('Assembly wise PDF export error: ' . $e->getMessage());
            abort(500, 'Failed to export PDF. ' . $e->getMessage());
        }
    }

    public function printReport(Request $request)
    {
        $districtId = $request->query('district_id');
        $assemblyId = $request->query('assembly_id');

        if (str_contains((string) $assemblyId, '|')) {
            [$dId, $aNo] = explode('|', (string) $assemblyId);
            $districtId = $districtId ?: $dId;
            $assemblyId = $aNo;
        }

        if (empty($assemblyId)) {
            abort(400, 'Please select an Assembly first.');
        }

        return response()->stream(function () use ($districtId, $assemblyId) {
            ini_set('memory_limit', '2048M');
            set_time_limit(0);

            $districtsMap = $this->getLocationMap('districts.js');
            $blocksMap = $this->getLocationMap('blocks.js') + $this->getLocationMap('ulbs.js');
            $gpsMap = $this->getLocationMap('gps.js') + $this->getLocationMap('ulb_wards.js');
            $assembliesMap = $this->getLocationMap('assemblies.js');

            $selectedAsmName = $assembliesMap[$assemblyId] ?? $assembliesMap[(int) $assemblyId] ?? $assemblyId;
            $districtName = $districtsMap[$districtId] ?? $districtId;

            $totals = $this->getSummaryTotals($assemblyId);

            echo '<!DOCTYPE html><html><head><meta charset="utf-8">';
            echo '<title>Assembly Wise Report - ' . htmlspecialchars($selectedAsmName) . '</title>';
            echo '<style>
                @page { size: A4 landscape; margin: 8mm; }
                @media print { .no-print { display: none !important; } }
                body { font-family: Arial, sans-serif; font-size: 9px; color: #000; margin: 0; padding: 10px; }
                table { width: 100%; border-collapse: collapse; margin-top: 8px; margin-bottom: 15px; }
                th, td { border: 1px solid #999; padding: 3px 4px; text-align: left; font-size: 8.5px; }
                th { background-color: #312e81; color: #fff; font-weight: bold; }
                tr:nth-child(even) { background-color: #f9fafb; }
                .btn { padding: 6px 14px; background: #312e81; color: white; border: none; border-radius: 4px; font-weight: bold; cursor: pointer; font-size: 11px; text-decoration: none; display: inline-block; }
                .card-grid { display: table; width: 100%; margin-bottom: 12px; }
                .card-cell { display: table-cell; width: 20%; padding: 4px; text-align: center; }
                .card-box { border: 1px solid #c7d2fe; border-radius: 6px; padding: 8px; background: #f5f3ff; }
                .card-title { font-size: 8px; color: #4338ca; text-transform: uppercase; font-weight: bold; }
                .card-val { font-size: 14px; font-weight: bold; color: #1e1b4b; margin-top: 2px; }
            </style></head><body>';

            echo '<div class="no-print" style="margin-bottom:12px; background:#e0e7ff; padding:10px 14px; border-radius:6px; display:flex; justify-content:space-between; align-items:center;">';
            echo '<div><strong style="color:#312e81; font-size:13px;">ANNAPURNA BHANDAR — ASSEMBLY WISE REPORT</strong><br><span style="font-size:10px; color:#475569;">District: ' . htmlspecialchars($districtName) . ' | Assembly: ' . htmlspecialchars($selectedAsmName) . ' (' . htmlspecialchars($assemblyId) . ') | Total Applicants: ' . number_format($totals->total_records) . '</span></div>';
            echo '<button onclick="window.print()" class="btn">Print / Save as PDF</button>';
            echo '</div>';

            echo '<div class="card-grid">';
            echo '<div class="card-cell"><div class="card-box" style="background:#e0e7ff; border-color:#818cf8;"><div class="card-title" style="color:#312e81;">TOTAL RECORDS</div><div class="card-val">' . number_format($totals->total_records) . '</div></div></div>';
            echo '<div class="card-cell"><div class="card-box" style="background:#d1fae5; border-color:#34d399;"><div class="card-title" style="color:#065f46;">JULY PAY GET</div><div class="card-val">' . number_format($totals->total_july_payment) . '</div></div></div>';
            echo '<div class="card-cell"><div class="card-box" style="background:#dbeafe; border-color:#60a5fa;"><div class="card-title" style="color:#1e40af;">LB PAID APY GET</div><div class="card-val">' . number_format($totals->total_lb_paid_apy) . '</div></div></div>';
            echo '<div class="card-cell"><div class="card-box" style="background:#fef3c7; border-color:#fbbf24;"><div class="card-title" style="color:#92400e;">UNDER ENQUIRY</div><div class="card-val">' . number_format($totals->total_under_enquiry) . '</div></div></div>';
            echo '<div class="card-cell"><div class="card-box" style="background:#f3e8ff; border-color:#c084fc;"><div class="card-title" style="color:#6b21a8;">PAE MARKING</div><div class="card-val">' . number_format($totals->total_pae_marking) . '</div></div></div>';
            echo '</div>';

            echo '<table><thead><tr>';
            echo '<th width="3%">#</th><th width="12%">App No</th><th width="16%">Member Name</th><th width="10%">Mobile</th>';
            echo '<th width="12%">Block/MC</th><th width="12%">GP/Ward</th><th width="15%">Address</th>';
            echo '<th width="6%">July Pay</th><th width="6%">Enquiry</th><th width="8%">JKS Status</th>';
            echo '</tr></thead><tbody>';

            if (ob_get_level() > 0)
                ob_flush();
            flush();

            $query = DB::connection('psql_conRead')
                ->table('cross_check.ac_wise_beneficiary_details_consolidate')
                ->where('assembly_constituency_no', (string) $assemblyId);

            $index = 0;
            foreach (
                $query->select([
                    'member_name',
                    'mobile_no',
                    'lgd_district_code',
                    'lgd_block_mc_code',
                    'lgd_gp_ward_code',
                    'address',
                    'app_serial',
                    'assembly_constituency_no',
                    'july_payment',
                    'lb_data_paid_apy',
                    'under_enquiry',
                    'jks_id',
                    'detail_status',
                    'next_level_role_id',
                    'family_id',
                    'application_status'
                ])->orderBy('lgd_district_code', 'asc')
                    ->orderBy('lgd_block_mc_code', 'asc')
                    ->orderBy('lgd_gp_ward_code', 'asc')
                    ->orderBy('app_serial', 'asc')
                    ->cursor() as $row
            ) {
                $index++;
                $blockName = $blocksMap[$row->lgd_block_mc_code] ?? $row->lgd_block_mc_code ?? 'N/A';
                $gpName = $gpsMap[$row->lgd_gp_ward_code] ?? $row->lgd_gp_ward_code ?? 'N/A';
                $appSerialDisplay = !empty($row->app_serial) ? (' ' . (str_starts_with((string) $row->app_serial, (string) $row->lgd_district_code) ? $row->app_serial : ($row->lgd_district_code . $row->app_serial))) : 'N/A';

                $rawJksId = trim((string) ($row->jks_id ?? ''));
                if (empty($rawJksId) || strtolower($rawJksId) === 'null') {
                    $jksStatus = 'No';
                } elseif ($rawJksId === '0000000000000') {
                    $jksStatus = 'PAE Marking';
                } else {
                    $jksStatus = 'Yes';
                }

                echo '<tr>';
                echo '<td>' . $index . '</td>';
                echo '<td>' . htmlspecialchars($appSerialDisplay) . '</td>';
                echo '<td>' . htmlspecialchars($row->member_name ?? 'N/A') . '</td>';
                echo '<td>' . htmlspecialchars($row->mobile_no ?? '—') . '</td>';
                echo '<td>' . htmlspecialchars($blockName) . '</td>';
                echo '<td>' . htmlspecialchars($gpName) . '</td>';
                $cleanAddress = !empty($row->address) ? trim(preg_replace('/\s*,\s*/', ', ', preg_replace('/\s+/', ' ', str_replace(["\r\n", "\r", "\n", "\t"], ', ', (string) $row->address))), " \t\n\r\0\x0B,") : 'N/A';
                echo '<td>' . htmlspecialchars($cleanAddress) . '</td>';
                echo '<td>' . ($row->july_payment ? 'Yes' : 'No') . '</td>';
                echo '<td>' . ($row->under_enquiry ? 'Yes' : 'No') . '</td>';
                echo '<td>' . htmlspecialchars($jksStatus) . '</td>';
                echo '</tr>';

                if ($index % 500 === 0) {
                    if (ob_get_level() > 0)
                        ob_flush();
                    flush();
                }
            }

            echo '</tbody></table></body></html>';
            if (ob_get_level() > 0)
                ob_flush();
            flush();
        }, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ]);
    }

    public function downloadHtml(Request $request)
    {
        $districtId = $request->query('district_id');
        $assemblyId = $request->query('assembly_id');

        if (str_contains((string) $assemblyId, '|')) {
            [$dId, $aNo] = explode('|', (string) $assemblyId);
            $districtId = $districtId ?: $dId;
            $assemblyId = $aNo;
        }

        if (empty($assemblyId)) {
            abort(400, 'Please select an Assembly first.');
        }

        $fileName = 'Assembly_' . $assemblyId . '_Full_Report_' . date('Ymd_His') . '.html';

        return response()->streamDownload(function () use ($districtId, $assemblyId) {
            ini_set('memory_limit', '2048M');
            set_time_limit(0);

            $districtsMap = $this->getLocationMap('districts.js');
            $blocksMap = $this->getLocationMap('blocks.js') + $this->getLocationMap('ulbs.js');
            $gpsMap = $this->getLocationMap('gps.js') + $this->getLocationMap('ulb_wards.js');
            $assembliesMap = $this->getLocationMap('assemblies.js');

            $selectedAsmName = $assembliesMap[$assemblyId] ?? $assembliesMap[(int) $assemblyId] ?? $assemblyId;
            $districtName = $districtsMap[$districtId] ?? $districtId;

            $totals = $this->getSummaryTotals($assemblyId);

            echo '<!DOCTYPE html><html><head><meta charset="utf-8">';
            echo '<title>Assembly Wise Report - ' . htmlspecialchars($selectedAsmName) . '</title>';
            echo '<style>
                body { font-family: Arial, sans-serif; font-size: 11px; color: #1e293b; margin: 0; padding: 20px; background: #f8fafc; }
                .header { background: #312e81; color: white; padding: 15px 20px; border-radius: 8px; margin-bottom: 20px; }
                .header h2 { margin: 0 0 5px 0; font-size: 18px; }
                .cards-row { display: flex; gap: 12px; margin-bottom: 20px; }
                .card { flex: 1; padding: 14px; border-radius: 8px; color: white; box-shadow: 0 2px 4px rgba(0,0,0,0.08); }
                .card-lbl { font-size: 10px; font-weight: bold; text-transform: uppercase; opacity: 0.85; }
                .card-val { font-size: 22px; font-weight: bold; margin-top: 4px; }
                table { width: 100%; border-collapse: collapse; background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.1); margin-bottom: 25px; }
                th, td { border: 1px solid #e2e8f0; padding: 8px 10px; text-align: left; font-size: 11px; }
                th { background-color: #4338ca; color: #fff; font-weight: bold; text-transform: uppercase; font-size: 10px; }
                tr:nth-child(even) { background-color: #f8fafc; }
                .badge { display: inline-block; padding: 2px 6px; border-radius: 4px; font-size: 10px; font-weight: bold; }
                .badge-yes { background: #dcfce7; color: #15803d; }
                .badge-no { background: #f1f5f9; color: #475569; }
                .badge-pae { background: #fef3c7; color: #b45309; }
            </style></head><body>';

            echo '<div class="header">';
            echo '<h2>ANNAPURNA BHANDAR — ASSEMBLY WISE REPORT</h2>';
            echo '<div>District: ' . htmlspecialchars($districtName) . ' | Assembly: ' . htmlspecialchars($selectedAsmName) . ' (' . htmlspecialchars($assemblyId) . ') | Generated On: ' . date('d-M-Y h:i A') . '</div>';
            echo '</div>';

            echo '<div class="cards-row">';
            echo '<div class="card" style="background:#4338ca;"><div class="card-lbl">TOTAL RECORDS</div><div class="card-val">' . number_format($totals->total_records) . '</div></div>';
            echo '<div class="card" style="background:#059669;"><div class="card-lbl">JULY PAY GET</div><div class="card-val">' . number_format($totals->total_july_payment) . '</div></div>';
            echo '<div class="card" style="background:#2563eb;"><div class="card-lbl">LB PAID APY GET</div><div class="card-val">' . number_format($totals->total_lb_paid_apy) . '</div></div>';
            echo '<div class="card" style="background:#d97706;"><div class="card-lbl">UNDER ENQUIRY</div><div class="card-val">' . number_format($totals->total_under_enquiry) . '</div></div>';
            echo '<div class="card" style="background:#7c3aed;"><div class="card-lbl">PAE MARKING</div><div class="card-val">' . number_format($totals->total_pae_marking) . '</div></div>';
            echo '</div>';

            echo '<table><thead><tr>';
            echo '<th width="4%">Sl No</th><th width="14%">App No</th><th width="18%">Member Name</th><th width="10%">Mobile No</th>';
            echo '<th width="12%">Block/MC</th><th width="12%">GP/Ward</th><th width="14%">Address</th>';
            echo '<th width="6%">July Pay</th><th width="6%">Enquiry</th><th width="8%">JKS Status</th>';
            echo '</tr></thead><tbody>';

            if (ob_get_level() > 0)
                ob_flush();
            flush();

            $query = DB::connection('psql_conRead')
                ->table('cross_check.ac_wise_beneficiary_details_consolidate')
                ->where('assembly_constituency_no', (string) $assemblyId);

            $index = 0;
            foreach (
                $query->select([
                    'member_name',
                    'mobile_no',
                    'lgd_district_code',
                    'lgd_block_mc_code',
                    'lgd_gp_ward_code',
                    'address',
                    'app_serial',
                    'assembly_constituency_no',
                    'july_payment',
                    'lb_data_paid_apy',
                    'under_enquiry',
                    'jks_id',
                    'detail_status',
                    'next_level_role_id',
                    'family_id',
                    'application_status'
                ])->orderBy('lgd_district_code', 'asc')
                    ->orderBy('lgd_block_mc_code', 'asc')
                    ->orderBy('lgd_gp_ward_code', 'asc')
                    ->orderBy('app_serial', 'asc')
                    ->cursor() as $row
            ) {
                $index++;
                $blockName = $blocksMap[$row->lgd_block_mc_code] ?? $row->lgd_block_mc_code ?? 'N/A';
                $gpName = $gpsMap[$row->lgd_gp_ward_code] ?? $row->lgd_gp_ward_code ?? 'N/A';
                $appSerialDisplay = !empty($row->app_serial) ? (' ' . (str_starts_with((string) $row->app_serial, (string) $row->lgd_district_code) ? $row->app_serial : ($row->lgd_district_code . $row->app_serial))) : 'N/A';

                $rawJksId = trim((string) ($row->jks_id ?? ''));
                if (empty($rawJksId) || strtolower($rawJksId) === 'null') {
                    $jksBadge = '<span class="badge badge-no">No</span>';
                } elseif ($rawJksId === '0000000000000') {
                    $jksBadge = '<span class="badge badge-pae">PAE Marking</span>';
                } else {
                    $jksBadge = '<span class="badge badge-yes">Yes</span>';
                }

                echo '<tr>';
                echo '<td>' . $index . '</td>';
                echo '<td>' . htmlspecialchars($appSerialDisplay) . '</td>';
                echo '<td>' . htmlspecialchars($row->member_name ?? 'N/A') . '</td>';
                echo '<td>' . htmlspecialchars($row->mobile_no ?? '—') . '</td>';
                echo '<td>' . htmlspecialchars($blockName) . '</td>';
                echo '<td>' . htmlspecialchars($gpName) . '</td>';
                $cleanAddress = !empty($row->address) ? trim(preg_replace('/\s*,\s*/', ', ', preg_replace('/\s+/', ' ', str_replace(["\r\n", "\r", "\n", "\t"], ', ', (string) $row->address))), " \t\n\r\0\x0B,") : 'N/A';
                echo '<td>' . htmlspecialchars($cleanAddress) . '</td>';
                echo '<td>' . ($row->july_payment ? '<span class="badge badge-yes">Yes</span>' : '<span class="badge badge-no">No</span>') . '</td>';
                echo '<td>' . ($row->under_enquiry ? '<span class="badge badge-pae">Yes</span>' : '<span class="badge badge-no">No</span>') . '</td>';
                echo '<td>' . $jksBadge . '</td>';
                echo '</tr>';

                if ($index % 500 === 0) {
                    if (ob_get_level() > 0)
                        ob_flush();
                    flush();
                }
            }

            echo '</tbody></table></body></html>';
            if (ob_get_level() > 0)
                ob_flush();
            flush();
        }, $fileName, [
            'Content-Type' => 'text/html',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ]);
    }

    // ─────────────────────────────────────────────────────────────
    // Summary totals for Sheet 1 (cover page)
    // Includes: total, june paid (lb_data_paid_apy), july paid,
    //           jks count (jks_id not null and != '0000000000000'),
    //           under enquiry, rejected (next_level_role_id < 0)
    // ─────────────────────────────────────────────────────────────
    private function getSummaryTotals($assemblyId, $districtId = null, $blockurban = null, $gpWard = null)
    {
        $query = DB::connection('psql_conRead')
            ->table('cross_check.ac_wise_beneficiary_details_consolidate_new')
            ->select([
                DB::raw('COUNT(*) as total_records'),
                DB::raw("COUNT(CASE WHEN july_payment = true OR july_payment::text = '1' OR july_payment::text = 'true' THEN 1 END) as total_july_payment"),
                DB::raw("COUNT(CASE WHEN lb_data_paid_apy = true OR lb_data_paid_apy::text = '1' OR lb_data_paid_apy::text = 'true' THEN 1 END) as total_lb_paid_apy"),
                DB::raw("COUNT(CASE WHEN under_enquiry = true OR under_enquiry::text = '1' OR under_enquiry::text = 'true' THEN 1 END) as total_under_enquiry"),
                DB::raw("COUNT(CASE WHEN trim(coalesce(jks_id, '')) = '0000000000000' THEN 1 END) as total_pae_marking"),
                DB::raw("COUNT(CASE WHEN jks_id IS NOT NULL AND trim(jks_id) <> '' AND trim(jks_id) <> '0000000000000' THEN 1 END) as total_jks"),
                DB::raw("COUNT(CASE WHEN next_level_role_id < 0 THEN 1 END) as total_rejected"),
            ]);

        if (!empty($assemblyId)) {
            $query->where('assembly_constituency_no', (string) $assemblyId);
        }
        if (!empty($districtId)) {
            $query->where('lgd_district_code', (int) $districtId);
        }
        if (!empty($blockurban)) {
            $query->where('lgd_block_mc_code', (int) $blockurban);
        }
        if (!empty($gpWard)) {
            $query->where('lgd_gp_ward_code', (int) $gpWard);
        }

        return $query->first();
    }

    private function getLocationMap($filename)
    {
        $filePath = public_path('js/master-data/' . $filename);
        if (!file_exists($filePath)) {
            $filePath = base_path('public/js/master-data/' . $filename);
            if (!file_exists($filePath)) {
                return [];
            }
        }
        $content = file_get_contents($filePath);
        $startPos = strpos($content, '[');
        $endPos = strrpos($content, ']');
        if ($startPos === false || $endPos === false) {
            return [];
        }
        $jsArrayStr = substr($content, $startPos, $endPos - $startPos + 1);
        $jsonStr = preg_replace('/([{,]\s*)([a-zA-Z_][a-zA-Z0-9_]*)\s*:/', '$1"$2":', $jsArrayStr);
        $jsonStr = preg_replace('/,\s*([}\]])/', '$1', $jsonStr);
        $jsonStr = preg_replace('!/\*.*?\*/!s', '', $jsonStr);
        $jsonStr = preg_replace('!//.*?[\r\n]!', '', $jsonStr);

        $decoded = json_decode($jsonStr, true);
        $map = [];
        if (is_array($decoded)) {
            foreach ($decoded as $item) {
                if (isset($item['id']) && isset($item['text'])) {
                    $map[$item['id']] = strtoupper($item['text']);
                }
            }
        }
        return $map;
    }
}

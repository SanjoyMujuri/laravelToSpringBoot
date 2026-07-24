<?php

namespace App\Http\Controllers\MisReport;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Barryvdh\DomPDF\Facade\Pdf;

class AssemblyWiseEnquiryReportController extends Controller
{
    public function index(Request $request)
    {
        return view('mis-report.assembly-wise-enquiry-report');
    }

    public function exportPdf(Request $request)
    {
        $districtId = $request->query('district_id');
        $assemblyId = $request->query('assembly_id');

        if (str_contains((string)$assemblyId, '|')) {
            [$dId, $aNo] = explode('|', (string)$assemblyId);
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
            $blocksMap = array_merge(
                $this->getLocationMap('blocks.js'),
                $this->getLocationMap('ulbs.js')
            );
            $gpsMap = array_merge(
                $this->getLocationMap('gps.js'),
                $this->getLocationMap('ulb_wards.js')
            );
            $assembliesMap = $this->getLocationMap('assemblies.js');

            $summaryData = $this->getSummaryData($assemblyId);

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
                $assemblyName = $assembliesMap[$asmNo] ?? $assembliesMap[(int)$asmNo] ?? $asmNo ?? 'N/A';
                $blockName = $blocksMap[$row->lgd_block_mc_code] ?? $row->lgd_block_mc_code ?? 'N/A';
                $gpName = $gpsMap[$row->lgd_gp_ward_code] ?? $row->lgd_gp_ward_code ?? 'N/A';
                $appSerialDisplay = !empty($row->app_serial) ? (' ' . $row->lgd_district_code . '.' . $row->app_serial) : 'N/A';

                $exportData[] = [
                    'sl_no'                    => (string) $index,
                    'app_serial'               => (string) $appSerialDisplay,
                    'member_name'              => (string) ($row->member_name ?? 'N/A'),
                    'mobile_no'                => (string) ($row->mobile_no ?? 'N/A'),
                    'district'                 => (string) ($districtsMap[$row->lgd_district_code] ?? $row->lgd_district_code),
                    'block_mc'                 => (string) $blockName,
                    'gp_ward'                  => (string) $gpName,
                    'address'                  => (string) ($row->address ?? 'N/A'),
                    'assembly_constituency_no' => (string) $assemblyName,
                    'july_payment'             => $row->july_payment ? 'Yes' : 'No',
                    'lb_data_paid_apy'         => $row->lb_data_paid_apy ? 'Yes' : 'No',
                    'under_enquiry'            => $row->under_enquiry ? 'Yes' : 'No',
                    'jks_id'                   => (string) ($row->jks_id ?? 'N/A'),
                    'detail_status'            => (string) ($row->detail_status ?? 'N/A'),
                    'next_level_role_id'       => (string) ($row->next_level_role_id ?? 'N/A'),
                    'family_id'                => (string) ($row->family_id ?? 'N/A'),
                    'application_status'       => (string) ($row->application_status ?? 'N/A'),
                ];
            }

            if (empty($exportData)) {
                abort(404, 'No records found for the selected assembly.');
            }

            $selectedAsmName = $assembliesMap[$assemblyId] ?? $assemblyId;
            $fileName = 'Assembly_' . $assemblyId . '_Enquiry_Report_' . date('Ymd_His') . '.pdf';

            $pdf = Pdf::loadView('pdf.assembly-wise-enquiry-report-pdf', [
                'records' => collect($exportData),
                'summaryData' => $summaryData,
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

        if (str_contains((string)$assemblyId, '|')) {
            [$dId, $aNo] = explode('|', (string)$assemblyId);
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
            $blocksMap = array_merge(
                $this->getLocationMap('blocks.js'),
                $this->getLocationMap('ulbs.js')
            );
            $gpsMap = array_merge(
                $this->getLocationMap('gps.js'),
                $this->getLocationMap('ulb_wards.js')
            );
            $assembliesMap = $this->getLocationMap('assemblies.js');

            $selectedAsmName = $assembliesMap[$assemblyId] ?? $assembliesMap[(int)$assemblyId] ?? $assemblyId;
            $districtName = $districtsMap[$districtId] ?? $districtId;

            $summaryData = $this->getSummaryData($assemblyId);
            $totalCount = $summaryData['totals']['total_count'];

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
                .summary-header { background: #e0e7ff; color: #312e81; font-weight: bold; font-size: 11px; padding: 6px 10px; margin-top: 10px; border-radius: 4px; border: 1px solid #c7d2fe; }
            </style></head><body>';

            echo '<div class="no-print" style="margin-bottom:12px; background:#e0e7ff; padding:10px 14px; border-radius:6px; display:flex; justify-content:space-between; align-items:center;">';
            echo '<div><strong style="color:#312e81; font-size:13px;">ANNAPURNA BHANDAR — ASSEMBLY WISE REPORT</strong><br><span style="font-size:10px; color:#475569;">District: ' . htmlspecialchars($districtName) . ' | Assembly: ' . htmlspecialchars($selectedAsmName) . ' (' . htmlspecialchars($assemblyId) . ') | Total Applicants: ' . number_format($totalCount) . '</span></div>';
            echo '<button onclick="window.print()" class="btn">Print / Save as PDF</button>';
            echo '</div>';

            // --- Render Summary Table ---
            echo '<div class="summary-header">BLOCK / MC & GP / WARD WISE SUMMARY REPORT</div>';
            echo '<table><thead><tr>';
            echo '<th width="4%">Sl</th><th width="10%">Block/MC Code</th><th width="16%">Block/MC Name</th><th width="10%">GP/Ward Code</th><th width="16%">GP/Ward Name</th>';
            echo '<th width="10%" style="text-align:right;">Total Applicants</th><th width="11%" style="text-align:right;">July Pay Get</th><th width="11%" style="text-align:right;">LB Paid APY Get</th>';
            echo '<th width="11%" style="text-align:right;">Under Enquiry</th><th width="11%" style="text-align:right;">PAE Marking</th>';
            echo '</tr></thead><tbody>';

            $sIndex = 0;
            foreach ($summaryData['rows'] as $sRow) {
                $sIndex++;
                echo '<tr>';
                echo '<td>' . $sIndex . '</td>';
                echo '<td>' . htmlspecialchars($sRow['block_code']) . '</td>';
                echo '<td>' . htmlspecialchars($sRow['block_name']) . '</td>';
                echo '<td>' . htmlspecialchars($sRow['gp_code']) . '</td>';
                echo '<td>' . htmlspecialchars($sRow['gp_name']) . '</td>';
                echo '<td style="text-align:right;">' . number_format($sRow['total_count']) . '</td>';
                echo '<td style="text-align:right;">' . number_format($sRow['july_payment_count']) . '</td>';
                echo '<td style="text-align:right;">' . number_format($sRow['lb_data_paid_apy_count']) . '</td>';
                echo '<td style="text-align:right;">' . number_format($sRow['under_enquiry_count']) . '</td>';
                echo '<td style="text-align:right;">' . number_format($sRow['pae_marking_count']) . '</td>';
                echo '</tr>';
            }

            // Grand Total Row
            $t = $summaryData['totals'];
            echo '<tr style="font-weight:bold; background-color:#e0e7ff; color:#1e1b4b;">';
            echo '<td colspan="5" style="text-align:right;">GRAND TOTAL</td>';
            echo '<td style="text-align:right;">' . number_format($t['total_count']) . '</td>';
            echo '<td style="text-align:right;">' . number_format($t['july_payment_count']) . '</td>';
            echo '<td style="text-align:right;">' . number_format($t['lb_data_paid_apy_count']) . '</td>';
            echo '<td style="text-align:right;">' . number_format($t['under_enquiry_count']) . '</td>';
            echo '<td style="text-align:right;">' . number_format($t['pae_marking_count']) . '</td>';
            echo '</tr>';
            echo '</tbody></table>';

            // --- Render Detailed Applicants Table ---
            echo '<div class="summary-header" style="margin-top:20px;">DETAILED BENEFICIARY LISTING</div>';
            echo '<table><thead><tr>';
            echo '<th width="3%">#</th><th width="12%">App No</th><th width="16%">Member Name</th><th width="10%">Mobile</th>';
            echo '<th width="12%">Block/MC</th><th width="12%">GP/Ward</th><th width="15%">Address</th>';
            echo '<th width="6%">July Pay</th><th width="6%">Enquiry</th><th width="8%">JKS Status</th>';
            echo '</tr></thead><tbody>';

            if (ob_get_level() > 0) ob_flush();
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
                    ->cursor() as $row
            ) {
                $index++;
                $blockName = $blocksMap[$row->lgd_block_mc_code] ?? $row->lgd_block_mc_code ?? 'N/A';
                $gpName = $gpsMap[$row->lgd_gp_ward_code] ?? $row->lgd_gp_ward_code ?? 'N/A';
                $appSerialDisplay = !empty($row->app_serial) ? ($row->lgd_district_code . '.' . $row->app_serial) : 'N/A';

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
                echo '<td>' . htmlspecialchars($row->address ?? 'N/A') . '</td>';
                echo '<td>' . ($row->july_payment ? 'Yes' : 'No') . '</td>';
                echo '<td>' . ($row->under_enquiry ? 'Yes' : 'No') . '</td>';
                echo '<td>' . htmlspecialchars($jksStatus) . '</td>';
                echo '</tr>';

                if ($index % 500 === 0) {
                    if (ob_get_level() > 0) ob_flush();
                    flush();
                }
            }

            echo '</tbody></table></body></html>';
            if (ob_get_level() > 0) ob_flush();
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

        if (str_contains((string)$assemblyId, '|')) {
            [$dId, $aNo] = explode('|', (string)$assemblyId);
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
            $blocksMap = array_merge(
                $this->getLocationMap('blocks.js'),
                $this->getLocationMap('ulbs.js')
            );
            $gpsMap = array_merge(
                $this->getLocationMap('gps.js'),
                $this->getLocationMap('ulb_wards.js')
            );
            $assembliesMap = $this->getLocationMap('assemblies.js');

            $selectedAsmName = $assembliesMap[$assemblyId] ?? $assembliesMap[(int)$assemblyId] ?? $assemblyId;
            $districtName = $districtsMap[$districtId] ?? $districtId;

            $summaryData = $this->getSummaryData($assemblyId);

            echo '<!DOCTYPE html><html><head><meta charset="utf-8">';
            echo '<title>Assembly Wise Report - ' . htmlspecialchars($selectedAsmName) . '</title>';
            echo '<style>
                body { font-family: Arial, sans-serif; font-size: 11px; color: #1e293b; margin: 0; padding: 20px; background: #f8fafc; }
                .header { background: #312e81; color: white; padding: 15px 20px; border-radius: 8px; margin-bottom: 20px; }
                .header h2 { margin: 0 0 5px 0; font-size: 18px; }
                .summary-title { background: #e0e7ff; color: #312e81; padding: 8px 12px; font-weight: bold; border-radius: 6px; margin: 20px 0 10px 0; font-size: 13px; }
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

            // --- Render Summary Table ---
            echo '<div class="summary-title">BLOCK / MC & GP / WARD WISE SUMMARY REPORT</div>';
            echo '<table><thead><tr>';
            echo '<th width="4%">Sl</th><th width="10%">Block/MC Code</th><th width="16%">Block/MC Name</th><th width="10%">GP/Ward Code</th><th width="16%">GP/Ward Name</th>';
            echo '<th width="10%" style="text-align:right;">Total Applicants</th><th width="11%" style="text-align:right;">July Payment Get</th><th width="11%" style="text-align:right;">LB Paid APY Get</th>';
            echo '<th width="11%" style="text-align:right;">Under Enquiry</th><th width="11%" style="text-align:right;">PAE Marking</th>';
            echo '</tr></thead><tbody>';

            $sIndex = 0;
            foreach ($summaryData['rows'] as $sRow) {
                $sIndex++;
                echo '<tr>';
                echo '<td>' . $sIndex . '</td>';
                echo '<td>' . htmlspecialchars($sRow['block_code']) . '</td>';
                echo '<td>' . htmlspecialchars($sRow['block_name']) . '</td>';
                echo '<td>' . htmlspecialchars($sRow['gp_code']) . '</td>';
                echo '<td>' . htmlspecialchars($sRow['gp_name']) . '</td>';
                echo '<td style="text-align:right;">' . number_format($sRow['total_count']) . '</td>';
                echo '<td style="text-align:right;">' . number_format($sRow['july_payment_count']) . '</td>';
                echo '<td style="text-align:right;">' . number_format($sRow['lb_data_paid_apy_count']) . '</td>';
                echo '<td style="text-align:right;">' . number_format($sRow['under_enquiry_count']) . '</td>';
                echo '<td style="text-align:right;">' . number_format($sRow['pae_marking_count']) . '</td>';
                echo '</tr>';
            }

            // Grand Total Row
            $t = $summaryData['totals'];
            echo '<tr style="font-weight:bold; background-color:#e0e7ff; color:#1e1b4b;">';
            echo '<td colspan="5" style="text-align:right;">GRAND TOTAL</td>';
            echo '<td style="text-align:right;">' . number_format($t['total_count']) . '</td>';
            echo '<td style="text-align:right;">' . number_format($t['july_payment_count']) . '</td>';
            echo '<td style="text-align:right;">' . number_format($t['lb_data_paid_apy_count']) . '</td>';
            echo '<td style="text-align:right;">' . number_format($t['under_enquiry_count']) . '</td>';
            echo '<td style="text-align:right;">' . number_format($t['pae_marking_count']) . '</td>';
            echo '</tr>';
            echo '</tbody></table>';

            // --- Render Detailed Table ---
            echo '<div class="summary-title">DETAILED BENEFICIARY LISTING</div>';
            echo '<table><thead><tr>';
            echo '<th width="4%">Sl No</th><th width="14%">App No</th><th width="18%">Member Name</th><th width="10%">Mobile No</th>';
            echo '<th width="12%">Block/MC</th><th width="12%">GP/Ward</th><th width="14%">Address</th>';
            echo '<th width="6%">July Pay</th><th width="6%">Enquiry</th><th width="8%">JKS Status</th>';
            echo '</tr></thead><tbody>';

            if (ob_get_level() > 0) ob_flush();
            flush();

            $query = DB::connection('psql_conRead')
                ->table('cross_check.ac_wise_beneficiary_details_consolidate')
                ->where('assembly_constituency_no', (string) $assemblyId);

            $index = 0;
            foreach (
                $query->select([
                    'member_name', 'mobile_no', 'lgd_district_code', 'lgd_block_mc_code', 'lgd_gp_ward_code',
                    'address', 'app_serial', 'assembly_constituency_no', 'july_payment', 'lb_data_paid_apy',
                    'under_enquiry', 'jks_id', 'detail_status', 'next_level_role_id', 'family_id', 'application_status'
                ])->orderBy('lgd_district_code', 'asc')
                    ->orderBy('lgd_block_mc_code', 'asc')
                    ->orderBy('lgd_gp_ward_code', 'asc')
                    ->cursor() as $row
            ) {
                $index++;
                $blockName = $blocksMap[$row->lgd_block_mc_code] ?? $row->lgd_block_mc_code ?? 'N/A';
                $gpName = $gpsMap[$row->lgd_gp_ward_code] ?? $row->lgd_gp_ward_code ?? 'N/A';
                $appSerialDisplay = !empty($row->app_serial) ? ($row->lgd_district_code . '.' . $row->app_serial) : 'N/A';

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
                echo '<td>' . htmlspecialchars($row->address ?? 'N/A') . '</td>';
                echo '<td>' . ($row->july_payment ? '<span class="badge badge-yes">Yes</span>' : '<span class="badge badge-no">No</span>') . '</td>';
                echo '<td>' . ($row->under_enquiry ? '<span class="badge badge-pae">Yes</span>' : '<span class="badge badge-no">No</span>') . '</td>';
                echo '<td>' . $jksBadge . '</td>';
                echo '</tr>';

                if ($index % 500 === 0) {
                    if (ob_get_level() > 0) ob_flush();
                    flush();
                }
            }

            echo '</tbody></table></body></html>';
            if (ob_get_level() > 0) ob_flush();
            flush();
        }, $fileName, [
            'Content-Type' => 'text/html',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ]);
    }

    private function getSummaryData($assemblyId)
    {
        $blocksMap = array_merge(
            $this->getLocationMap('blocks.js'),
            $this->getLocationMap('ulbs.js')
        );
        $gpsMap = array_merge(
            $this->getLocationMap('gps.js'),
            $this->getLocationMap('ulb_wards.js')
        );

        $rawSummary = DB::connection('psql_conRead')
            ->table('cross_check.ac_wise_beneficiary_details_consolidate')
            ->select([
                'lgd_block_mc_code',
                'lgd_gp_ward_code',
                DB::raw('COUNT(*) as total_count'),
                DB::raw("COUNT(CASE WHEN july_payment = true OR july_payment::text = '1' OR july_payment::text = 'true' THEN 1 END) as july_payment_count"),
                DB::raw("COUNT(CASE WHEN lb_data_paid_apy = true OR lb_data_paid_apy::text = '1' OR lb_data_paid_apy::text = 'true' THEN 1 END) as lb_data_paid_apy_count"),
                DB::raw("COUNT(CASE WHEN under_enquiry = true OR under_enquiry::text = '1' OR under_enquiry::text = 'true' THEN 1 END) as under_enquiry_count"),
                DB::raw("COUNT(CASE WHEN trim(coalesce(jks_id, '')) = '0000000000000' THEN 1 END) as pae_marking_count")
            ])
            ->where('assembly_constituency_no', (string) $assemblyId)
            ->groupBy('lgd_block_mc_code', 'lgd_gp_ward_code')
            ->orderBy('lgd_block_mc_code', 'asc')
            ->orderBy('lgd_gp_ward_code', 'asc')
            ->get();

        $rows = [];
        $totals = [
            'total_count' => 0,
            'july_payment_count' => 0,
            'lb_data_paid_apy_count' => 0,
            'under_enquiry_count' => 0,
            'pae_marking_count' => 0,
        ];

        foreach ($rawSummary as $r) {
            $bCode = $r->lgd_block_mc_code;
            $gCode = $r->lgd_gp_ward_code;
            $bName = $blocksMap[$bCode] ?? $blocksMap[(int)$bCode] ?? $bCode ?? 'N/A';
            $gName = $gpsMap[$gCode] ?? $gpsMap[(int)$gCode] ?? $gCode ?? 'N/A';

            $tCount = (int) $r->total_count;
            $julyCount = (int) $r->july_payment_count;
            $lbCount = (int) $r->lb_data_paid_apy_count;
            $enquiryCount = (int) $r->under_enquiry_count;
            $paeCount = (int) $r->pae_marking_count;

            $rows[] = [
                'block_code' => $bCode,
                'block_name' => $bName,
                'gp_code' => $gCode,
                'gp_name' => $gName,
                'total_count' => $tCount,
                'july_payment_count' => $julyCount,
                'lb_data_paid_apy_count' => $lbCount,
                'under_enquiry_count' => $enquiryCount,
                'pae_marking_count' => $paeCount,
            ];

            $totals['total_count'] += $tCount;
            $totals['july_payment_count'] += $julyCount;
            $totals['lb_data_paid_apy_count'] += $lbCount;
            $totals['under_enquiry_count'] += $enquiryCount;
            $totals['pae_marking_count'] += $paeCount;
        }

        return [
            'rows' => $rows,
            'totals' => $totals,
        ];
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

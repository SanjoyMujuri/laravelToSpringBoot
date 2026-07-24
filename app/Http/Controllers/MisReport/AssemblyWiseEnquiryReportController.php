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
        $search = $request->query('search', '');

        if (str_contains((string)$assemblyId, '|')) {
            [$dId, $aNo] = explode('|', (string)$assemblyId);
            $districtId = $districtId ?: $dId;
            $assemblyId = $aNo;
        }

        if (empty($assemblyId)) {
            abort(400, 'Please select an Assembly first.');
        }

        try {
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

            $query = DB::connection('psql_conRead')
                ->table('cross_check.ac_wise_beneficiary_details_consolidate')
                ->where('assembly_constituency_no', (string) $assemblyId);

            if (!empty($search)) {
                $searchTerm = '%' . trim($search) . '%';
                $query->where(function ($q) use ($searchTerm) {
                    $q->where('member_name', 'ilike', $searchTerm)
                        ->orWhere('mobile_no', 'ilike', $searchTerm)
                        ->orWhere('family_id', 'ilike', $searchTerm)
                        ->orWhere('jks_id', 'ilike', $searchTerm);
                });
            }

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
        $search = $request->query('search', '');
        $part = (int) $request->query('part', 1);
        if ($part < 1) $part = 1;
        $perPart = 5000;

        if (str_contains((string)$assemblyId, '|')) {
            [$dId, $aNo] = explode('|', (string)$assemblyId);
            $districtId = $districtId ?: $dId;
            $assemblyId = $aNo;
        }

        if (empty($assemblyId)) {
            abort(400, 'Please select an Assembly first.');
        }

        return response()->stream(function () use ($districtId, $assemblyId, $search, $part, $perPart) {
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

            // 1. Total count query
            $countQuery = DB::connection('psql_conRead')
                ->table('cross_check.ac_wise_beneficiary_details_consolidate')
                ->where('assembly_constituency_no', (string) $assemblyId);

            if (!empty($search)) {
                $searchTerm = '%' . trim($search) . '%';
                $countQuery->where(function ($q) use ($searchTerm) {
                    $q->where('member_name', 'ilike', $searchTerm)
                        ->orWhere('mobile_no', 'ilike', $searchTerm)
                        ->orWhere('family_id', 'ilike', $searchTerm)
                        ->orWhere('jks_id', 'ilike', $searchTerm);
                });
            }

            $totalCount = $countQuery->count();
            $totalPages = (int) ceil($totalCount / $perPart);
            if ($totalPages < 1) $totalPages = 1;
            $currentPart = min($part, $totalPages);
            $offset = ($currentPart - 1) * $perPart;

            echo '<!DOCTYPE html><html><head><meta charset="utf-8">';
            echo '<title>Assembly Wise Report - ' . htmlspecialchars($selectedAsmName) . ' (Part ' . $currentPart . ')</title>';
            echo '<style>
                @page { size: A4 landscape; margin: 8mm; }
                @media print { .no-print { display: none !important; } }
                body { font-family: Arial, sans-serif; font-size: 9px; color: #000; margin: 0; padding: 10px; }
                table { width: 100%; border-collapse: collapse; margin-top: 10px; }
                th, td { border: 1px solid #999; padding: 3px 4px; text-align: left; font-size: 8.5px; }
                th { background-color: #312e81; color: #fff; font-weight: bold; }
                tr:nth-child(even) { background-color: #f9fafb; }
                .btn { padding: 6px 14px; background: #312e81; color: white; border: none; border-radius: 4px; font-weight: bold; cursor: pointer; font-size: 11px; text-decoration: none; display: inline-block; }
                .part-btn { padding: 4px 8px; background: #fff; color: #312e81; border: 1px solid #312e81; border-radius: 4px; font-size: 10px; text-decoration: none; margin: 2px; display: inline-block; }
                .part-btn.active { background: #312e81; color: #fff; font-weight: bold; }
            </style></head><body>';

            echo '<div class="no-print" style="margin-bottom:12px; background:#e0e7ff; padding:10px 14px; border-radius:6px;">';
            echo '<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">';
            echo '<div><strong style="color:#312e81; font-size:13px;">ANNAPURNA BHANDAR — ASSEMBLY WISE REPORT</strong><br><span style="font-size:10px; color:#475569;">District: ' . htmlspecialchars($districtName) . ' | Assembly: ' . htmlspecialchars($selectedAsmName) . ' (' . htmlspecialchars($assemblyId) . ') | Total Applicants: ' . number_format($totalCount) . '</span></div>';
            echo '<button onclick="window.print()" class="btn">Print / Save as PDF</button>';
            echo '</div>';

            if ($totalPages > 1) {
                echo '<div style="font-size:11px; margin-top:6px; color:#1e1b4b; line-height:1.8;"><strong>Print Batches (5,000 per part):</strong> ';
                for ($p = 1; $p <= $totalPages; $p++) {
                    $pStart = (($p - 1) * $perPart) + 1;
                    $pEnd = min($p * $perPart, $totalCount);
                    $activeClass = ($p == $currentPart) ? 'part-btn active' : 'part-btn';
                    $url = request()->fullUrlWithQuery(['part' => $p]);
                    echo '<a href="' . htmlspecialchars($url) . '" class="' . $activeClass . '">Part ' . $p . ' (' . number_format($pStart) . '-' . number_format($pEnd) . ')</a> ';
                }
                echo '</div>';
            }
            echo '</div>';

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

            if (!empty($search)) {
                $searchTerm = '%' . trim($search) . '%';
                $query->where(function ($q) use ($searchTerm) {
                    $q->where('member_name', 'ilike', $searchTerm)
                        ->orWhere('mobile_no', 'ilike', $searchTerm)
                        ->orWhere('family_id', 'ilike', $searchTerm)
                        ->orWhere('jks_id', 'ilike', $searchTerm);
                });
            }

            $index = $offset;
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
                    ->offset($offset)
                    ->limit($perPart)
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

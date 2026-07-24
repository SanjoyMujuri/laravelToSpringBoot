<?php

namespace App\Http\Controllers\MisReport;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Facades\ZoneDB;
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

        if (empty($districtId) || empty($assemblyId)) {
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

            $connection = ZoneDB::getReadConnection($districtId);

            $query = DB::connection($connection)
                ->table('dbt_apy.family_members as a')
                ->join('dbt_apy.families as b', function ($join) {
                    $join->on('a.lgd_district_code', '=', 'b.lgd_district_code')
                        ->on('a.family_id', '=', 'b.id');
                })
                ->where('a.lgd_district_code', (int) $districtId)
                ->where('b.lgd_district_code', (int) $districtId)
                ->where('a.assembly_constituency_no', (string) $assemblyId)
                ->where('a.applying_for_annapurna_bhandar', true)
                ->where('a.is_deleted', false);

            if (!empty($search)) {
                $searchTerm = '%' . trim($search) . '%';
                $query->where(function ($q) use ($searchTerm) {
                    $q->where('a.member_name', 'ilike', $searchTerm)
                        ->orWhere('a.mobile_no', 'ilike', $searchTerm)
                        ->orWhere('a.family_id', 'ilike', $searchTerm)
                        ->orWhere('a.jks_id', 'ilike', $searchTerm);
                });
            }

            $exportData = [];
            $index = 0;

            foreach ($query->select([
                'a.member_name',
                'a.mobile_no',
                'a.lgd_district_code',
                'a.lgd_block_mc_code',
                'a.lgd_gp_ward_code',
                'b.address',
                'b.app_serial',
                'a.assembly_constituency_no',
                'a.july_payment',
                'a.lb_data_paid_apy',
                'a.under_enquiry',
                'a.jks_id',
                'a.detail_status',
                'a.next_level_role_id',
                'a.family_id',
                'a.application_status'
            ])->orderBy('a.member_name', 'asc')->cursor() as $row) {
                $index++;
                $asmNo = $row->assembly_constituency_no;
                $assemblyName = $assembliesMap[$asmNo] ?? $assembliesMap[(int)$asmNo] ?? $asmNo ?? 'N/A';
                $blockName = $blocksMap[$row->lgd_block_mc_code] ?? $row->lgd_block_mc_code ?? 'N/A';
                $gpName = $gpsMap[$row->lgd_gp_ward_code] ?? $row->lgd_gp_ward_code ?? 'N/A';
                $appSerialDisplay = !empty($row->app_serial) ? ($row->lgd_district_code . '.' . $row->app_serial) : 'N/A';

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

        if (empty($districtId) || empty($assemblyId)) {
            abort(400, 'Please select an Assembly first.');
        }

        try {
            ini_set('memory_limit', '1024M');
            set_time_limit(300);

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

            $connection = ZoneDB::getReadConnection($districtId);

            $query = DB::connection($connection)
                ->table('dbt_apy.family_members as a')
                ->join('dbt_apy.families as b', function ($join) {
                    $join->on('a.lgd_district_code', '=', 'b.lgd_district_code')
                        ->on('a.family_id', '=', 'b.id');
                })
                ->where('a.lgd_district_code', (int) $districtId)
                ->where('b.lgd_district_code', (int) $districtId)
                ->where('a.assembly_constituency_no', (string) $assemblyId)
                ->where('a.applying_for_annapurna_bhandar', true)
                ->where('a.is_deleted', false);

            if (!empty($search)) {
                $searchTerm = '%' . trim($search) . '%';
                $query->where(function ($q) use ($searchTerm) {
                    $q->where('a.member_name', 'ilike', $searchTerm)
                        ->orWhere('a.mobile_no', 'ilike', $searchTerm)
                        ->orWhere('a.family_id', 'ilike', $searchTerm)
                        ->orWhere('a.jks_id', 'ilike', $searchTerm);
                });
            }

            $exportData = [];
            $index = 0;

            foreach ($query->select([
                'a.member_name',
                'a.mobile_no',
                'a.lgd_district_code',
                'a.lgd_block_mc_code',
                'a.lgd_gp_ward_code',
                'b.address',
                'b.app_serial',
                'a.assembly_constituency_no',
                'a.july_payment',
                'a.lb_data_paid_apy',
                'a.under_enquiry',
                'a.jks_id',
                'a.detail_status',
                'a.next_level_role_id',
                'a.family_id',
                'a.application_status'
            ])->orderBy('a.member_name', 'asc')->cursor() as $row) {
                $index++;
                $asmNo = $row->assembly_constituency_no;
                $assemblyName = $assembliesMap[$asmNo] ?? $assembliesMap[(int)$asmNo] ?? $asmNo ?? 'N/A';
                $blockName = $blocksMap[$row->lgd_block_mc_code] ?? $row->lgd_block_mc_code ?? 'N/A';
                $gpName = $gpsMap[$row->lgd_gp_ward_code] ?? $row->lgd_gp_ward_code ?? 'N/A';
                $appSerialDisplay = !empty($row->app_serial) ? ($row->lgd_district_code . '.' . $row->app_serial) : 'N/A';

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

            $selectedAsmName = $assembliesMap[$assemblyId] ?? $assemblyId;

            return view('pdf.assembly-wise-enquiry-report-print', [
                'records' => $exportData,
                'districtName' => $districtsMap[$districtId] ?? $districtId,
                'districtId' => $districtId,
                'assemblyName' => $selectedAsmName,
                'assemblyNo' => $assemblyId,
                'generatedAt' => date('d-M-Y h:i:s A'),
                'totalRecords' => count($exportData),
            ]);
        } catch (\Exception $e) {
            Log::error('Assembly wise print error: ' . $e->getMessage());
            abort(500, 'Failed to generate print report. ' . $e->getMessage());
        }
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

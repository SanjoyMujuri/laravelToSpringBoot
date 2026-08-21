<?php

namespace App\Http\Controllers\CrossCheck;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ApyDataPrepExportController extends Controller
{
    public string $connRead = 'psql_conRead';
    public string $tableName = 'cross_check.apy_data_prep_07082026_1526';

    public array $districts = [
        303 => '24 PARAGANAS NORTH',
        304 => '24 PARAGANAS SOUTH',
        664 => 'ALIPURDUAR',
        305 => 'BANKURA',
        307 => 'BIRBHUM',
        308 => 'COOCHBEHAR',
        309 => 'DARJEELING',
        310 => 'DINAJPUR DAKSHIN',
        311 => 'DINAJPUR UTTAR',
        312 => 'HOOGHLY',
        313 => 'HOWRAH',
        314 => 'JALPAIGURI',
        703 => 'JHARGRAM',
        702 => 'KALIMPONG',
        316 => 'MALDAH',
        317 => 'MEDINIPUR EAST',
        318 => 'MEDINIPUR WEST',
        319 => 'MURSHIDABAD',
        320 => 'NADIA',
        704 => 'PASCHIM BARDHAMAN',
        306 => 'PURBA BARDHAMAN',
        321 => 'PURULIA',
        315 => 'KMC',
    ];

    /**
     * Direct HTTP GET streaming export for large datasets (up to 20+ lakh records)
     */
    public function export(Request $request)
    {
        $districtCode = $request->query('district');
        $searchQuery  = trim((string) $request->query('search', ''));

        if (empty($districtCode)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'District parameter is required for CSV export.'
            ], 400);
        }

        $districtId   = (int) $districtCode;
        $districtName = $this->districts[$districtId] ?? 'District_' . $districtId;
        $filename     = 'apy_data_prep_' . str_replace(' ', '_', $districtName) . '_' . date('Ymd_His') . '.csv';

        try {
            $query = DB::connection($this->connRead)
                ->table($this->tableName)
                ->select(['id', 'member_name'])
                ->where('is_sent', true)
                ->where('lgd_district_code', $districtId);

            if (!empty($searchQuery)) {
                $q = $searchQuery;
                $query->where(function ($sub) use ($q) {
                    if (is_numeric($q) && strlen($q) <= 18) {
                        $sub->where('id', (int) $q)
                            ->orWhere('member_name', 'ILIKE', "{$q}%");
                    } else {
                        $sub->where('member_name', 'ILIKE', "%{$q}%")
                            ->orWhereRaw('id::text ILIKE ?', ["%{$q}%"]);
                    }
                });
            }

            $query->orderBy('id');

            return response()->streamDownload(
                function () use ($query, $districtName) {
                    if (function_exists('set_time_limit')) {
                        @set_time_limit(0);
                    }
                    @ini_set('memory_limit', '1024M');
                    if (function_exists('apache_setenv')) {
                        @apache_setenv('no-gzip', '1');
                    }
                    @ini_set('zlib.output_compression', 'Off');

                    while (ob_get_level() > 0) {
                        ob_end_clean();
                    }

                    $handle = fopen('php://output', 'w');

                    // UTF-8 BOM
                    fwrite($handle, "\xEF\xBB\xBF");

                    // Title Header
                    fputcsv($handle, ['APY Data Prep Report — ' . $districtName . ' — Generated: ' . date('d-m-Y H:i:s')]);
                    fputcsv($handle, ['Sl. No.', 'ID', 'Member Name']);

                    $idx = 0;
                    foreach ($query->cursor() as $row) {
                        $idx++;
                        fputcsv($handle, [
                            $idx,
                            $row->id ?? 'N/A',
                            $row->member_name ?? 'N/A',
                        ]);

                        if ($idx % 2000 === 0) {
                            fflush($handle);
                        }
                    }

                    fclose($handle);
                },
                $filename,
                [
                    'Content-Type'        => 'text/csv; charset=UTF-8',
                    'Content-Disposition' => 'attachment; filename="' . $filename . '"',
                    'Pragma'              => 'no-cache',
                    'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
                    'Expires'             => '0',
                ]
            );
        } catch (\Throwable $e) {
            Log::error('ApyDataPrepExportController export failed: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json([
                'status'  => 'error',
                'message' => 'Export failed: ' . $e->getMessage()
            ], 500);
        }
    }
}

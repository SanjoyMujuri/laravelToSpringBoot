<?php

namespace App\Services;

use App\Models\District;
use App\Models\Block;
use App\Models\Municipality;
use App\Models\Panchayat;
use App\Models\Ward;
use App\Facades\ZoneDB;

class ApplicationExportService
{
    protected DynamicExcelService $excelService;

    public function __construct(DynamicExcelService $excelService)
    {
        $this->excelService = $excelService;
    }

    /**
     * Exports application data to an Excel file.
     *
     * @param string $where SQL WHERE clause
     * @param array $bindings Query bindings
     * @param int|null $district_id District ID to resolve location
     * @param string $fileSuffix Suffix for the generated file name
     * @param array $customHeadings Optional custom headings
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse
     * @throws \Exception
     */
    public function exportData(
        string $where,
        array $bindings,
        $district_id,
        string $fileSuffix = '_AY_Verified_Data',
        array $customHeadings = [],
        string $tabName = '',
        bool $includeTabColumn = true
    ) {
        $conn = ZoneDB::getReadConnection();
        $sql = "
            SELECT
                f.id AS family_id,
                f.app_serial,
                f.created_by_dist_code,
                f.area_type,
                f.lgd_district_code AS family_lgd_district_code,
                f.lgd_block_mc_code,
                f.lgd_gp_ward_code,
                f.create_mode,
                fm.family_serial AS member_serial,
                fm.member_name,
                fm.mobile_no,
                fm.aadhaar_no,
                fm.epic_no,
                COALESCE(hof.member_name, fm.member_name) as hof_name
            FROM   dbt_apy.families f
            JOIN   dbt_apy.family_members fm ON fm.family_id = f.id AND fm.lgd_district_code = f.lgd_district_code
            LEFT JOIN dbt_apy.family_members hof ON hof.family_id = f.id AND hof.is_hof = true AND hof.is_deleted = false
            WHERE  {$where}
              AND fm.is_deleted = false
              AND f.is_deleted = false
        ";

        // Preload all location data from JS files instead of database
        $districts = $this->readJsMasterData('districts.js');
        $blocks = $this->readJsMasterData('blocks.js');
        $gps = $this->readJsMasterData('gps.js');
        $ulbs = $this->readJsMasterData('ulbs.js');
        $wards = $this->readJsMasterData('ulb_wards.js');

        $mapCallback = function ($rows) use ($districts, $blocks, $gps, $ulbs, $wards, $tabName, $includeTabColumn) {
            $exportData = [];
            $seenMembers = []; // Prevent duplicates if family has multiple HOFs

            foreach ($rows as $row) {
                // Ensure unique members
                if (isset($seenMembers[$row->member_serial])) {
                    continue;
                }
                $seenMembers[$row->member_serial] = true;

                $appId = $row->app_serial ? $row->created_by_dist_code . $row->app_serial : '';
                $memberId = $row->member_serial ? $row->created_by_dist_code . $row->member_serial : '';

                $distCode = $row->family_lgd_district_code ?? null;
                $blockCode = $row->lgd_block_mc_code ?? null;
                $gpCode = $row->lgd_gp_ward_code ?? null;
                $areaType = strtoupper($row->area_type ?? '');

                $parts = [];
                if ($distCode && isset($districts[$distCode])) {
                    $parts[] = 'Dist: ' . $districts[$distCode];
                }

                if ($areaType === 'RURAL') {
                    $blockName = ($blockCode && isset($blocks[$blockCode])) ? $blocks[$blockCode] : '';
                    $gpWardName = ($gpCode && isset($gps[$gpCode])) ? $gps[$gpCode] : '';
                    if ($blockName) $parts[] = 'Block: ' . $blockName;
                    if ($gpWardName) $parts[] = 'GP: ' . $gpWardName;
                } else {
                    $blockName = ($blockCode && isset($ulbs[$blockCode])) ? $ulbs[$blockCode] : '';
                    $gpWardName = ($gpCode && isset($wards[$gpCode])) ? $wards[$gpCode] : '';
                    if ($blockName) $parts[] = 'ULB: ' . $blockName;
                    if ($gpWardName) $parts[] = 'Ward: ' . $gpWardName;
                }
                $address = $parts ? implode(' / ', $parts) : '';
                $entryMode = strtoupper($row->create_mode ?? '') === 'C' ? 'Citizen' : 'Office';

                // Mask Aadhaar: show only last 4 digits
                $rawAadhaar = $row->aadhaar_no ?? '';
                $maskedAadhaar = $rawAadhaar
                    ? str_repeat('X', max(0, strlen($rawAadhaar) - 4)) . substr($rawAadhaar, -4)
                    : '';

                $row_data = [
                    '' . $appId,
                    '' . $memberId,
                    $row->hof_name ?? '',
                    $row->member_name ?? '',
                    $maskedAadhaar,
                    $row->epic_no ?? '',
                    $row->mobile_no ?? '',
                    $blockName,
                    $gpWardName,
                    $address,
                    $entryMode,
                ];
                if ($includeTabColumn) {
                    $row_data[] = $tabName;
                }
                $exportData[] = $row_data;
            }
            return $exportData;
        };

        $location_name = $districts[$district_id] ?? 'All_Districts';
        $filename = $location_name . $fileSuffix;

        $baseHeadings = [
            'Application ID',
            'Member ID',
            'HOF Name',
            'Name',
            'Aadhaar No',
            'Epic',
            'Mobile',
            'Block/Municipality',
            'GP/Ward',
            'Address',
            'Entry Mode',
        ];
        if ($includeTabColumn) {
            $baseHeadings[] = 'Tab/Criteria';
        }
        $headings = !empty($customHeadings) ? $customHeadings : $baseHeadings;

        return $this->excelService->exportFromQuery(
            $conn,
            $sql,
            $bindings,
            $headings,
            $filename,
            $mapCallback
        );
    }

    /**
     * Read and parse master data from public JS files.
     */
    private function readJsMasterData(string $filename): array
    {
        $path = public_path('js/master-data/' . $filename);
        if (!file_exists($path)) {
            return [];
        }

        $content = file_get_contents($path);

        // Extract the JSON array part
        if (preg_match('/\[\s*\{.*\}\s*\]/s', $content, $matches)) {
            $jsonStr = $matches[0];

            // Fix unquoted keys (like: id: 303 -> "id": 303)
            $jsonStr = preg_replace('/([{,]\s*)([a-zA-Z0-9_]+)\s*:/', '$1"$2":', $jsonStr);

            // Remove trailing commas before closing brackets
            $jsonStr = preg_replace('/,\s*([\]}])/', '$1', $jsonStr);

            $data = json_decode($jsonStr, true);
            if (is_array($data)) {
                $map = [];
                foreach ($data as $item) {
                    if (isset($item['id']) && isset($item['text'])) {
                        $map[$item['id']] = $item['text'];
                    }
                }
                return $map;
            }
        }
        return [];
    }
}

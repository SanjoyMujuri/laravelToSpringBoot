<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ElkSearchHelper
{
    /**
     * Perform the search based on connection configuration.
     *
     * @param string $type
     * @param string $value
     * @param mixed $district
     * @param string|null $connection
     * @return array
     */
    public static function search(string $type, string $value, $district, string $connection, ?callable $dbFormatter = null): array
    {
        $elkDbConfig = config("elk.connections.{$connection}.elk_db", 2);

        if ($elkDbConfig == 0) {
            return self::queryElasticsearch($type, $value, $district, $connection);
        } elseif ($elkDbConfig == 1) {
            return self::queryDatabase($type, $value, $district, $dbFormatter);
        } else {
            $results = self::queryElasticsearch($type, $value, $district, $connection);
            if (empty($results)) {
                $results = self::queryDatabase($type, $value, $district, $dbFormatter);
            }
            return $results;
        }
    }

    public static function queryElasticsearch(string $type, string $value, $district, string $connection): array
    {
        $elkHost = config("elk.connections.{$connection}.host", 'http://172.25.134.250:9200');
        if (!str_starts_with($elkHost, 'http')) {
            $elkHost = 'http://' . $elkHost;
        }
        // $zone = app(\App\Services\ZoneDatabaseManager::class)->resolveZone((int) $district);
        // $index = config("elk.connections.{$connection}.indices.{$zone}");
        $index = config("elk.connections.{$connection}.index", 'apy_family_member_data_all_z1');
        $url = rtrim($elkHost, '/') . "/{$index}/_search";
        $field = $type === 'application_id' ? 'app_serial' : $type;
        $mustConditions = [
            [
                'match' => [
                    $field => $value
                ]
            ]
        ];
        if ($district) {
            $mustConditions[] = [
                'match' => [
                    'lgd_district_code' => $district
                ]
            ];
        }
        $payload = [
            'size' => 100,
            'query' => [
                'bool' => [
                    'must' => $mustConditions
                ]
            ]
        ];

        try {
            $username = config("elk.connections.{$connection}.username");
            $password = config("elk.connections.{$connection}.password");

            $request = Http::timeout(5)->withHeaders(['Content-Type' => 'application/json']);
            if (!empty($username) && !empty($password)) {
                $request = $request->withBasicAuth($username, $password);
            }

            $response = $request->post($url, $payload);

            if ($response->successful()) {
                $data = $response->json();
                $hits = $data['hits']['hits'] ?? [];
                $results = [];
                foreach ($hits as $hit) {
                    $source = $hit['_source'] ?? [];

                    // Filter: must have applied for annapurna bhandar
                    $applyingVal = $source['applying_for_annapurna_bhandar'] ?? $source['applyingforannapurnabhandar'] ?? null;
                    $isApplying = ($applyingVal === true || $applyingVal === 'true' || $applyingVal == 1 || $applyingVal === 't');

                    if (!$isApplying) {
                        continue;
                    }
                    $results[] = [
                        'family_id' => $source['family_id'] ?? $source['familyid'] ?? null,
                        'member_id' => $source['id'] ?? $source['member_id'] ?? null,
                        'lgd_district_code' => $source['lgd_district_code'] ?? $source['lgddistrictcode'] ?? $district,
                        'lgd_block_mc_code' => $source['lgd_block_mc_code'] ?? $source['lgdblockmccode'] ?? null,
                        'lgd_gp_ward_code' => $source['lgd_gp_ward_code'] ?? $source['lgdgpwardcode'] ?? null,
                        'app_serial' => $source['app_serial'] ?? $source['appaserial'] ?? 'N/A',
                        'family_serial' => $source['family_serial'] ?? $source['familyserial'] ?? null,
                        'head_of_family_id' => $source['head_of_family_id'] ?? $source['headoffamilyid'] ?? null,
                        'name' => $source['member_name'] ?? $source['membername'] ?? 'N/A',
                        'aadhaar_no' => $source['aadhaar_no'] ?? $source['aadhaarno'] ?? 'N/A',
                        'mobile_no' => $source['mobile_no'] ?? $source['mobileno'] ?? 'N/A',
                        'created_at' => isset($source['created_at']) && $source['created_at'] ? date('d-m-Y h:i A', strtotime($source['created_at'])) : 'N/A',
                    ];
                }
                return $results;
            }
        } catch (\Exception $e) {
            Log::warning('Elasticsearch query error in ElkSearchHelper: ' . $e->getMessage());
        }
        return [];
    }
    public static function queryDatabase(string $type, string $value, $district, ?callable $dbFormatter = null): array
    {
        $connection = \App\Facades\ZoneDB::getReadConnection((int) $district);

        if ($type === 'application_id') {
            $query = DB::connection($connection)->table('dbt_apy.family_members as fm')
                ->join('dbt_apy.families as f', 'fm.family_id', '=', 'f.id')
                ->where('f.lgd_district_code', $district)
                ->where('fm.is_deleted', false)
                ->where('f.is_deleted', false)
                ->where('fm.applying_for_annapurna_bhandar', true); // Must have applied
            if (is_numeric($value)) {
                $query->where('f.app_serial', (int) $value);
            } else {
                $query->whereRaw('f.app_serial::text = ?', [$value]);
            }
            $results = $query->select(
                'f.id as family_id',
                'f.app_serial',
                'f.family_serial',
                'f.head_of_family_id',
                'f.lgd_block_mc_code',
                'f.lgd_gp_ward_code',
                'f.lgd_district_code',
                'fm.id as member_id',
                'fm.member_name',
                'fm.aadhaar_no',
                'fm.mobile_no',
                'f.created_at'
            )->orderBy('f.created_at', 'desc')->get();
            if ($dbFormatter) {
                return $dbFormatter($results, null);
            }
            return self::formatQueryResults($results, null, $district);
        } else {
            $query = DB::connection($connection)->table('dbt_apy.family_members as fm')
                ->select([
                    'fm.id as member_id',
                    'fm.member_name',
                    'fm.mobile_no',
                    'fm.aadhaar_no',
                    'fm.lgd_district_code',
                    'fm.family_id',
                ])
                ->where('fm.lgd_district_code', $district)
                ->where('fm.is_deleted', false)
                ->where('fm.applying_for_annapurna_bhandar', true); // Must have applied
            if ($type === 'aadhaar_no') {
                $query->where('fm.aadhaar_no', $value);
            } elseif ($type === 'mobile_no') {
                $query->where('fm.mobile_no', $value);
            }
            $results = $query->get();
            $familyIds = collect($results)->pluck('family_id')->filter()->unique()->values()->toArray();
            $familiesMap = [];
            if (!empty($familyIds)) {
                $familiesData = DB::connection($connection)->table('dbt_apy.families')
                    ->select('id', 'app_serial', 'lgd_block_mc_code', 'lgd_gp_ward_code', 'lgd_district_code', 'created_at')
                    ->where('lgd_district_code', $district)
                    ->where(function ($q) use ($familyIds) {
                        foreach ($familyIds as $id) {
                            $q->orWhere('id', $id);
                        }
                    })
                    ->where('is_deleted', false)
                    ->get();
                foreach ($familiesData as $fd) {
                    $familiesMap[$fd->id] = $fd;
                }
            }
            if ($dbFormatter) {
                return $dbFormatter($results, $familiesMap);
            }
            return self::formatQueryResults($results, $familiesMap, $district);
        }
    }

    protected static function formatQueryResults($results, ?array $familiesMap, $district): array
    {
        $formatted = [];
        foreach ($results as $row) {
            $familyId = $row->family_id ?? null;
            $familyData = $familiesMap ? ($familiesMap[$familyId] ?? null) : $row;
            $formatted[] = [
                'family_id' => $familyId,
                'member_id' => $row->member_id,
                'lgd_district_code' => $familyData->lgd_district_code ?? $row->lgd_district_code ?? $district,
                'lgd_block_mc_code' => $familyData->lgd_block_mc_code ?? null,
                'lgd_gp_ward_code' => $familyData->lgd_gp_ward_code ?? null,
                'app_serial' => $familyData->app_serial ?? 'N/A',
                'family_serial' => $familyData->family_serial ?? null,
                'head_of_family_id' => $familyData->head_of_family_id ?? null,
                'name' => $row->member_name ?? 'N/A',
                'aadhaar_no' => $row->aadhaar_no ?? 'N/A',
                'mobile_no' => $row->mobile_no ?? 'N/A',
                'created_at' => isset($familyData->created_at) && $familyData->created_at ? date('d-m-Y h:i A', strtotime($familyData->created_at)) : 'N/A',
            ];
        }
        return $formatted;
    }
}

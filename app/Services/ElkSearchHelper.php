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
     * @param string $connection
     * @param callable|null $dbFormatter
     * @param array|null $debugTrace
     * @return array
     */
    public static function search(string $type, string $value, $district, string $connection, ?callable $dbFormatter = null, ?array &$debugTrace = null): array
    {
        $elkDbConfig = config("elk.connections.{$connection}.elk_db", 2);

        if ($debugTrace !== null) {
            if ($elkDbConfig == 0) {
                $debugTrace['strategy'] = 'ELK Only (elk_db = 0)';
            } elseif ($elkDbConfig == 1) {
                $debugTrace['strategy'] = 'Database Only (elk_db = 1)';
            } else {
                $debugTrace['strategy'] = 'ELK with DB Fallback (elk_db = ' . $elkDbConfig . ')';
            }
        }

        if ($elkDbConfig == 0) {
            $results = self::queryElasticsearch($type, $value, $district, $connection, $debugTrace);
            if ($debugTrace !== null && !empty($results)) {
                $debugTrace['final_source'] = 'Elasticsearch';
            }
            if ($dbFormatter && !empty($results)) {
                return $dbFormatter($results, null);
            }
            return $results;
        } elseif ($elkDbConfig == 1) {
            $results = self::queryDatabase($type, $value, $district, $dbFormatter, $debugTrace);
            if ($debugTrace !== null && !empty($results)) {
                $debugTrace['final_source'] = 'Database';
            }
            return $results;
        } else {
            $results = self::queryElasticsearch($type, $value, $district, $connection, $debugTrace);
            if (!empty($results)) {
                if ($debugTrace !== null) {
                    $debugTrace['final_source'] = 'Elasticsearch';
                }
                if ($dbFormatter) {
                    return $dbFormatter($results, null);
                }
                return $results;
            }
            $results = self::queryDatabase($type, $value, $district, $dbFormatter, $debugTrace);
            if ($debugTrace !== null && !empty($results)) {
                $debugTrace['final_source'] = 'Database (Fallback)';
            }
            return $results;
        }
    }

    public static function queryElasticsearch(string $type, string $value, $district, string $connection, ?array &$debugTrace = null): array
    {
        $elkHost = config("elk.connections.{$connection}.host", 'http://172.25.145.141:9200');
        if (!str_starts_with($elkHost, 'http')) {
            $elkHost = 'http://' . $elkHost;
        }
        $index = config("elk.connections.{$connection}.index", 'fldc_family_member_all_details');
        $url = rtrim($elkHost, '/') . "/{$index}/_search";
        
        // Dynamically map search field based on the index name
        $field = $type;
        if ($index === 'fldc_family_member_all_details') {
            if ($type === 'application_id') {
                $field = 'application_id';
            } elseif ($type === 'mobile_no') {
                $field = 'mobile_list';
            } elseif ($type === 'aadhaar_no') {
                $field = 'aadhaar_list';
            } elseif ($type === 'epic_no') {
                $field = 'epic_no';
            }
        } else {
            $field = $type === 'application_id' ? 'app_serial' : $type;
        }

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

        if ($debugTrace !== null) {
            $debugTrace['elk']['attempted'] = true;
            $debugTrace['elk']['url'] = $url;
            $debugTrace['elk']['index'] = $index;
            $debugTrace['elk']['payload'] = json_encode($payload, JSON_PRETTY_PRINT);
        }

        $startTime = microtime(true);
        try {
            $username = config("elk.connections.{$connection}.username");
            $password = config("elk.connections.{$connection}.password");

            $request = Http::timeout(1)->withHeaders(['Content-Type' => 'application/json']);
            if (!empty($username) && !empty($password)) {
                $request = $request->withBasicAuth($username, $password);
            }

            $response = $request->post($url, $payload);
            $durationMs = round((microtime(true) - $startTime) * 1000);

            if ($debugTrace !== null) {
                $debugTrace['elk']['duration_ms'] = $durationMs;
                $debugTrace['elk']['status'] = $response->status();
            }

            if ($response->successful()) {
                $data = $response->json();
                $hits = $data['hits']['hits'] ?? [];

                if ($debugTrace !== null) {
                    $debugTrace['elk']['hits_count'] = count($hits);
                }

                $results = [];
                foreach ($hits as $hit) {
                    $source = $hit['_source'] ?? [];

                    // Check if it is the new nested family details format (has member_details)
                    if (isset($source['member_details'])) {
                        $memberDetailsStr = $source['member_details'] ?? '[]';
                        $members = json_decode($memberDetailsStr, true);
                        if (!is_array($members)) {
                            $members = [];
                        }

                        // Determine HOF ID
                        $hofId = null;
                        foreach ($members as $m) {
                            if (!empty($m['is_hof'])) {
                                $hofId = $m['member_id'] ?? null;
                                break;
                            }
                        }

                        foreach ($members as $member) {
                            // Filter: must have applied for annapurna bhandar
                            $applyingVal = $member['applying_for_annapurna_bhandar'] ?? null;
                            $isApplying = ($applyingVal === true || $applyingVal === 'true' || $applyingVal == 1 || $applyingVal === 't');

                            if (!$isApplying) {
                                continue;
                            }

                            // If searching by mobile/aadhaar/epic, only return the specific matching member
                            if ($type === 'mobile_no') {
                                $memberMobile = $member['mobile_no'] ?? $member['mobile'] ?? '';
                                if ($memberMobile != $value) {
                                    continue;
                                }
                            } elseif ($type === 'aadhaar_no') {
                                $memberAadhaar = $member['aadhaar_no'] ?? $member['aadhaar'] ?? '';
                                if ($memberAadhaar != $value) {
                                    continue;
                                }
                            } elseif ($type === 'epic_no') {
                                $memberEpic = strtoupper(trim($member['epic_no'] ?? $member['epic'] ?? ''));
                                $searchEpic = strtoupper(trim($value));
                                $cleanMemberEpic = preg_replace('/[^A-Z0-9]/', '', $memberEpic);
                                $cleanSearchEpic = preg_replace('/[^A-Z0-9]/', '', $searchEpic);
                                if ($memberEpic !== $searchEpic && $cleanMemberEpic !== $cleanSearchEpic) {
                                    continue;
                                }
                            }

                            $rId = $member['next_level_role_id'] ?? $member['nextlevelroleid'] ?? $source['next_level_role_id'] ?? $source['nextlevelroleid'] ?? null;
                            $isDel = $member['is_deleted'] ?? $member['isdeleted'] ?? $source['is_deleted'] ?? $source['isdeleted'] ?? false;
                            $isDelBool = ($isDel === true || $isDel === 'true' || $isDel == 1 || $isDel === 't');

                            $applyingVal = $member['applying_for_annapurna_bhandar'] ?? $member['applyingforannapurnabhandar'] ?? $source['applying_for_annapurna_bhandar'] ?? $source['applyingforannapurnabhandar'] ?? null;
                            $isApplying = ($applyingVal === true || $applyingVal === 'true' || $applyingVal == 1 || $applyingVal === 't' || $applyingVal === null);

                            $detailStat = $member['detail_status'] ?? $member['detailstatus'] ?? $source['detail_status'] ?? $source['detailstatus'] ?? null;
                            $julyPay = $member['july_payment'] ?? $member['julypayment'] ?? $source['july_payment'] ?? $source['julypayment'] ?? null;

                            $results[] = [
                                'family_id' => $source['family_id'] ?? $source['familyid'] ?? null,
                                'member_id' => $member['member_id'] ?? $member['id'] ?? null,
                                'lgd_district_code' => $source['lgd_district_code'] ?? $source['lgddistrictcode'] ?? $district,
                                'lgd_block_mc_code' => $source['lgd_block_mc_code'] ?? $source['lgdblockmccode'] ?? null,
                                'lgd_gp_ward_code' => $source['lgd_gp_ward_code'] ?? $source['lgdgpwardcode'] ?? null,
                                'app_serial' => $source['application_no'] ?? $source['application_id'] ?? $source['app_serial'] ?? $source['appaserial'] ?? 'N/A',
                                'family_serial' => $source['family_serial'] ?? $source['familyserial'] ?? null,
                                'head_of_family_id' => $hofId,
                                'name' => $member['member_name'] ?? $member['membername'] ?? $member['name'] ?? 'N/A',
                                'aadhaar_no' => $member['aadhaar_no'] ?? $member['aadhaarno'] ?? $member['aadhaar'] ?? 'N/A',
                                'mobile_no' => $member['mobile_no'] ?? $member['mobileno'] ?? $member['mobile'] ?? 'N/A',
                                'create_mode' => $member['create_mode'] ?? $member['createmode'] ?? $source['create_mode'] ?? $source['createmode'] ?? null,
                                'area_type' => $source['area_type'] ?? $source['areatype'] ?? null,
                                'created_at' => isset($source['created_at']) && $source['created_at'] ? date('d-m-Y h:i A', strtotime($source['created_at'])) : 'N/A',
                                'next_level_role_id' => ($rId !== null) ? (int)$rId : null,
                                'is_deleted' => $isDelBool,
                                'applying_for_annapurna_bhandar' => $isApplying,
                                'detail_status' => $detailStat,
                                'july_payment' => $julyPay,
                            ];
                        }
                    } else {
                        // Old flat document format
                        $applyingVal = $source['applying_for_annapurna_bhandar'] ?? $source['applyingforannapurnabhandar'] ?? null;
                        $isApplying = ($applyingVal === true || $applyingVal === 'true' || $applyingVal == 1 || $applyingVal === 't' || $applyingVal === null);

                        if ($applyingVal !== null && !$isApplying) {
                            continue;
                        }
                        $rId = $source['next_level_role_id'] ?? $source['nextlevelroleid'] ?? null;
                        $isDel = $source['is_deleted'] ?? $source['isdeleted'] ?? false;
                        $isDelBool = ($isDel === true || $isDel === 'true' || $isDel == 1 || $isDel === 't');

                        $results[] = [
                            'family_id' => $source['family_id'] ?? $source['familyid'] ?? null,
                            'member_id' => $source['id'] ?? $source['member_id'] ?? null,
                            'lgd_district_code' => $source['lgd_district_code'] ?? $source['lgddistrictcode'] ?? $district,
                            'lgd_block_mc_code' => $source['lgd_block_mc_code'] ?? $source['lgdblockmccode'] ?? null,
                            'lgd_gp_ward_code' => $source['lgd_gp_ward_code'] ?? $source['lgdgpwardcode'] ?? null,
                            'app_serial' => $source['app_serial'] ?? $source['appaserial'] ?? $source['application_no'] ?? 'N/A',
                            'family_serial' => $source['family_serial'] ?? $source['familyserial'] ?? null,
                            'head_of_family_id' => $source['head_of_family_id'] ?? $source['headoffamilyid'] ?? null,
                            'name' => $source['member_name'] ?? $source['membername'] ?? 'N/A',
                            'aadhaar_no' => $source['aadhaar_no'] ?? $source['aadhaarno'] ?? 'N/A',
                            'mobile_no' => $source['mobile_no'] ?? $source['mobileno'] ?? 'N/A',
                            'create_mode' => $source['create_mode'] ?? $source['createmode'] ?? null,
                            'area_type' => $source['area_type'] ?? $source['areatype'] ?? null,
                            'created_at' => isset($source['created_at']) && $source['created_at'] ? date('d-m-Y h:i A', strtotime($source['created_at'])) : 'N/A',
                            'next_level_role_id' => ($rId !== null) ? (int)$rId : null,
                            'is_deleted' => $isDelBool,
                            'applying_for_annapurna_bhandar' => $isApplying,
                            'detail_status' => $source['detail_status'] ?? $source['detailstatus'] ?? null,
                            'july_payment' => $source['july_payment'] ?? $source['julypayment'] ?? null,
                        ];
                    }
                }

                if ($debugTrace !== null) {
                    $debugTrace['elk']['filtered_count'] = count($results);
                }

                return $results;
            } else {
                if ($debugTrace !== null) {
                    $debugTrace['elk']['error'] = 'HTTP ' . $response->status() . ': ' . $response->body();
                }
            }
        } catch (\Exception $e) {
            Log::warning('Elasticsearch query error in ElkSearchHelper: ' . $e->getMessage());
            if ($debugTrace !== null) {
                $debugTrace['elk']['error'] = $e->getMessage();
                $debugTrace['elk']['duration_ms'] = round((microtime(true) - $startTime) * 1000);
            }
        }
        return [];
    }

    public static function queryDatabase(string $type, string $value, $district, ?callable $dbFormatter = null, ?array &$debugTrace = null): array
    {
        $primaryConn = \App\Facades\ZoneDB::getReadConnection((int) $district);
        $connectionsToTry = array_unique(array_merge([$primaryConn], ['zone1_read', 'zone2_read']));

        $results = [];
        $usedConnection = $primaryConn;
        $startTime = microtime(true);

        try {
            foreach ($connectionsToTry as $connName) {
                $usedConnection = $connName;
                if ($type === 'application_id') {
                    $query = DB::connection($connName)->table('dbt_apy.family_members as fm')
                        ->join('dbt_apy.families as f', 'fm.family_id', '=', 'f.id')
                        ->where(function ($q) {
                            $q->where('fm.is_deleted', false)
                                ->orWhere(function ($subQ) {
                                    $subQ->where('fm.is_deleted', true)
                                        ->where('fm.next_level_role_id', 30);
                                });
                        });

                    if ($district) {
                        $query->where('f.lgd_district_code', $district);
                    }

                    if (is_numeric($value)) {
                        $query->where('f.app_serial', (int) $value);
                    } else {
                        $query->whereRaw('f.app_serial::text = ?', [$value]);
                    }
                    $dbResults = $query->select(
                        'f.id as family_id',
                        'f.app_serial',
                        'fm.family_serial',
                        'fm.head_of_family_id',
                        'f.lgd_block_mc_code',
                        'f.lgd_gp_ward_code',
                        'f.lgd_district_code',
                        'fm.id as member_id',
                        'fm.member_name',
                        'fm.aadhaar_no',
                        'fm.mobile_no',
                        'fm.next_level_role_id',
                        'fm.is_deleted',
                        'fm.applying_for_annapurna_bhandar',
                        'fm.detail_status',
                        'fm.july_payment',
                        'f.created_at'
                    )->orderBy('f.created_at', 'desc')->get();

                    if ($dbResults->count() > 0) {
                        $results = $dbResults;
                        break;
                    }
                } else {
                    $query = DB::connection($connName)->table('dbt_apy.family_members as fm')
                        ->select([
                            'fm.id as member_id',
                            'fm.member_name',
                            'fm.mobile_no',
                            'fm.aadhaar_no',
                            'fm.lgd_district_code',
                            'fm.family_id',
                            'fm.next_level_role_id',
                            'fm.is_deleted',
                            'fm.applying_for_annapurna_bhandar',
                            'fm.detail_status',
                            'fm.july_payment',
                        ])
                        ->where(function ($q) {
                            $q->where('fm.is_deleted', false)
                                ->orWhere(function ($subQ) {
                                    $subQ->where('fm.is_deleted', true)
                                        ->where('fm.next_level_role_id', 30);
                                });
                        });

                    if ($district) {
                        $query->where('fm.lgd_district_code', $district);
                    }

                    if ($type === 'aadhaar_no') {
                        $query->where('fm.aadhaar_no', $value);
                    } elseif ($type === 'mobile_no') {
                        $query->where('fm.mobile_no', $value);
                    } elseif ($type === 'epic_no') {
                        $cleanInput = strtoupper(trim($value));
                        $rawSearch = preg_replace('/[^A-Z0-9]/', '', $cleanInput);
                        $query->whereRaw(
                            "(UPPER(TRIM(fm.epic_no)) = ? OR REGEXP_REPLACE(UPPER(TRIM(fm.epic_no)), '[^A-Z0-9]', '', 'g') = ?)",
                            [$cleanInput, $rawSearch]
                        );
                    }

                    $dbResults = $query->get();
                    if ($dbResults->count() > 0) {
                        $familyIds = collect($dbResults)->pluck('family_id')->filter()->unique()->values()->toArray();
                        $familiesMap = [];
                        if (!empty($familyIds)) {
                            $deletedRole30Families = DB::connection($connName)->table('dbt_apy.family_members')
                                ->whereIn('family_id', $familyIds)
                                ->where('next_level_role_id', 30)
                                ->where('is_deleted', true)
                                ->pluck('family_id')
                                ->toArray();

                            $familiesData = DB::connection($connName)->table('dbt_apy.families')
                                ->select('id', 'app_serial', 'lgd_block_mc_code', 'lgd_gp_ward_code', 'lgd_district_code', 'created_at')
                                ->whereIn('id', $familyIds)
                                ->get();
                            foreach ($familiesData as $fd) {
                                $fd->has_deleted_role30_in_family = in_array($fd->id, $deletedRole30Families);
                                $familiesMap[$fd->id] = $fd;
                            }
                        }

                        $durationMs = round((microtime(true) - $startTime) * 1000);
                        if ($debugTrace !== null) {
                            $debugTrace['db']['attempted'] = true;
                            $debugTrace['db']['connection'] = $connName;
                            $debugTrace['db']['query_details'] = "Search Type: {$type}, Value: {$value}, District: {$district}";
                            $debugTrace['db']['duration_ms'] = $durationMs;
                            $debugTrace['db']['status'] = 'Success';
                            $debugTrace['db']['results_count'] = count($dbResults);
                        }

                        if ($dbFormatter) {
                            return $dbFormatter($dbResults, $familiesMap);
                        }
                        return self::formatQueryResults($dbResults, $familiesMap, $district);
                    }
                }
            }

            $durationMs = round((microtime(true) - $startTime) * 1000);
            if ($debugTrace !== null) {
                $debugTrace['db']['attempted'] = true;
                $debugTrace['db']['connection'] = $usedConnection;
                $debugTrace['db']['query_details'] = "Search Type: {$type}, Value: {$value}, District: {$district}";
                $debugTrace['db']['duration_ms'] = $durationMs;
                $debugTrace['db']['status'] = 'Success';
                $debugTrace['db']['results_count'] = count($results);
            }

            if ($dbFormatter) {
                return $dbFormatter($results, null);
            }
            return self::formatQueryResults($results, null, $district);
        } catch (\Exception $e) {
            $durationMs = round((microtime(true) - $startTime) * 1000);
            if ($debugTrace !== null) {
                $debugTrace['db']['attempted'] = true;
                $debugTrace['db']['connection'] = $usedConnection;
                $debugTrace['db']['query_details'] = "Search Type: {$type}, Value: {$value}, District: {$district}";
                $debugTrace['db']['duration_ms'] = $durationMs;
                $debugTrace['db']['status'] = 'Error';
                $debugTrace['db']['error'] = $e->getMessage();
            }
            throw $e;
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
                'member_id' => $row->member_id ?? null,
                'lgd_district_code' => $familyData->lgd_district_code ?? $row->lgd_district_code ?? $district,
                'lgd_block_mc_code' => $familyData->lgd_block_mc_code ?? null,
                'lgd_gp_ward_code' => $familyData->lgd_gp_ward_code ?? null,
                'app_serial' => $familyData->app_serial ?? 'N/A',
                'family_serial' => $familyData->family_serial ?? null,
                'head_of_family_id' => $familyData->head_of_family_id ?? null,
                'name' => $row->member_name ?? $row->name ?? 'N/A',
                'aadhaar_no' => $row->aadhaar_no ?? 'N/A',
                'mobile_no' => $row->mobile_no ?? 'N/A',
                'create_mode' => $row->create_mode ?? $familyData->create_mode ?? null,
                'area_type' => $familyData->area_type ?? $row->area_type ?? null,
                'created_at' => isset($familyData->created_at) && $familyData->created_at ? date('d-m-Y h:i A', strtotime($familyData->created_at)) : 'N/A',
                'next_level_role_id' => $row->next_level_role_id ?? $familyData->next_level_role_id ?? null,
                'is_deleted' => (bool) ($row->is_deleted ?? $familyData->is_deleted ?? false),
                'applying_for_annapurna_bhandar' => isset($row->applying_for_annapurna_bhandar) ? (bool)$row->applying_for_annapurna_bhandar : (isset($familyData->applying_for_annapurna_bhandar) ? (bool)$familyData->applying_for_annapurna_bhandar : true),
                'has_deleted_role30_in_family' => (bool) ($row->has_deleted_role30_in_family ?? $familyData->has_deleted_role30_in_family ?? false),
                'detail_status' => $row->detail_status ?? $familyData->detail_status ?? null,
                'july_payment' => $row->july_payment ?? $familyData->july_payment ?? null,
            ];
        }
        return $formatted;
    }
}

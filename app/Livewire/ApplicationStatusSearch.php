<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\User;
use App\Facades\ZoneDB;

class ApplicationStatusSearch extends Component
{
    public $searchType = 'aadhaar';
    public $searchValue = '';
    public $selectedDistrict = '';
    public $results = null;
    public $searched = false;
    public $searchTime = null;

    public $districts = [
        ['id' => 303, 'text' => "24 PARAGANAS NORTH"],
        ['id' => 304, 'text' => "24 PARAGANAS SOUTH"],
        ['id' => 664, 'text' => "Alipurduar"],
        ['id' => 305, 'text' => "BANKURA"],
        ['id' => 307, 'text' => "BIRBHUM"],
        ['id' => 308, 'text' => "COOCHBEHAR"],
        ['id' => 309, 'text' => "DARJEELING"],
        ['id' => 310, 'text' => "DINAJPUR DAKSHIN"],
        ['id' => 311, 'text' => "DINAJPUR UTTAR"],
        ['id' => 312, 'text' => "HOOGHLY"],
        ['id' => 313, 'text' => "HOWRAH"],
        ['id' => 314, 'text' => "JALPAIGURI"],
        ['id' => 703, 'text' => "Jhargram"],
        ['id' => 702, 'text' => "KALIMPONG"],
        ['id' => 316, 'text' => "MALDAH"],
        ['id' => 317, 'text' => "MEDINIPUR EAST"],
        ['id' => 318, 'text' => "MEDINIPUR WEST"],
        ['id' => 319, 'text' => "MURSHIDABAD"],
        ['id' => 320, 'text' => "NADIA"],
        ['id' => 704, 'text' => "PASCHIM BARDHAMAN"],
        ['id' => 306, 'text' => "PURBA BARDHAMAN"],
        ['id' => 321, 'text' => "PURULIA"],
        ['id' => 315, 'text' => "KMC"]
    ];

    protected $validationAttributes = [
        'selectedDistrict' => 'district',
        'searchValue' => 'search value',
        'searchType' => 'search type',
    ];

    public function rules()
    {
        return [
            'searchValue' => $this->searchType === 'aadhaar'
                ? 'required|digits:12'
                : ($this->searchType === 'phone' ? 'required|digits:10' : 'required|numeric'),
            'searchType' => 'required|in:aadhaar,phone,app_id',
            'selectedDistrict' => 'required|integer|in:' . implode(',', array_column($this->districts, 'id')),
        ];
    }

    public function search()
    {
        $startTime = microtime(true);
        $this->validate();
        $this->searched = true;

        $activeZones = [];
        if ($this->selectedDistrict) {
            try {
                $resolvedZone = ZoneDB::resolveZone((int) $this->selectedDistrict);
                $activeZones = [$resolvedZone];
            } catch (\Exception $e) {
                $activeZones = ZoneDB::activeZones();
            }
        } else {
            $activeZones = ZoneDB::activeZones();
        }
        $allResults = collect();

        // Helper to apply OR conditions instead of whereIn
        $applyOrConditions = function ($query, $column, $values) {
            if (empty($values)) {
                return $query->whereRaw('1=0');
            }
            return $query->where(function ($q) use ($column, $values) {
                foreach ($values as $val) {
                    $q->orWhere($column, $val);
                }
            });
        };

        foreach ($activeZones as $zone) {
            $connName = config("zone_database.zones.{$zone}.zone_read");
            if (!$connName) continue;

            try {
                if ($this->searchType === 'app_id') {
                    $searchSerial = $this->searchValue;
                    if (strlen($searchSerial) > 3) {
                        $searchSerial = substr($searchSerial, 3);
                    }

                    $matches = DB::connection($connName)->table('dbt_apy.families')
                        ->select(['id as family_id', 'lgd_district_code', 'created_by_dist_code'])
                        ->where(function ($q) use ($searchSerial) {
                            if (is_numeric($searchSerial)) {
                                $q->where('app_serial', (int)$searchSerial);
                            } else {
                                $q->whereRaw('app_serial::text = ?', [(string)$searchSerial]);
                            }
                        })
                        ->where('lgd_district_code', (int) $this->selectedDistrict)
                        ->where(function ($q) {
                            $q->where('is_deleted', false)
                                ->orWhereNull('is_deleted');
                        })
                        ->get();
                } else {
                    $searchField = $this->searchType === 'aadhaar' ? 'aadhaar_no' : 'mobile_no';

                    // Step 1: Find matching family IDs and district codes based ONLY on indexed search field
                    $matches = DB::connection($connName)->table('dbt_apy.family_members')
                        ->select(['family_id', 'lgd_district_code', 'created_by_dist_code'])
                        ->where($searchField, $this->searchValue)
                        ->where('lgd_district_code', (int) $this->selectedDistrict)
                        ->where(function ($q) {
                            $q->where('is_deleted', false)
                                ->orWhereNull('is_deleted');
                        })
                        ->get();
                }

                if ($matches->isEmpty()) {
                    continue;
                }

                $matchingFamilyIds = $matches->pluck('family_id')->filter()->unique()->values()->toArray();
                $matchingDistrictCodes = $matches->pluck('lgd_district_code')->filter()->unique()->values()->toArray();
                $matchingCreatedByDistrictCodes = $matches->pluck('created_by_dist_code')->filter()->unique()->values()->toArray();

                // Step 2 & 3: Fetch family details and family members for all matched family IDs in one go (with partition pruning)
                if (count($matchingFamilyIds) === 1) {
                    $fid = $matchingFamilyIds[0];
                    $districtCode = $matchingDistrictCodes[0] ?? null;
                    $createdByDistCode = $matchingCreatedByDistrictCodes[0] ?? null;

                    $familiesQuery = DB::connection($connName)->table('dbt_apy.families')
                        ->select([
                            'id',
                            'created_by',
                            'verification_datetime',
                            'verification_remarks',
                            'approval_datetime',
                            'approval_remarks',
                            'updated_by',
                            'lgd_district_code',
                            'created_by_dist_code',
                            'app_serial'
                        ])
                        ->where('id', $fid);
                    if ($districtCode) {
                        $familiesQuery->where('lgd_district_code', $districtCode);
                    }
                    if ($createdByDistCode) {
                        $familiesQuery->where('created_by_dist_code', $createdByDistCode);
                    }
                    $families = $familiesQuery->get()->keyBy('id');

                    $membersQuery = DB::connection($connName)->table('dbt_apy.family_members')
                        ->select([
                            'id',
                            'member_name',
                            'aadhaar_no',
                            'mobile_no',
                            'create_mode',
                            'application_status',
                            'created_at',
                            'created_by',
                            'date_of_birth',
                            'gender',
                            'relation_with_head_of_family',
                            'epic_no',
                            'digital_ration_card_no',
                            'pan_no',
                            'applying_for_annapurna_bhandar',
                            'bank_name',
                            'bank_account_no',
                            'is_reverted',
                            'verification_datetime',
                            'verification_remarks',
                            'approval_datetime',
                            'approval_remarks',
                            'updated_by',
                            'updated_at',
                            'lgd_district_code',
                            'lgd_block_mc_code',
                            'family_id',
                            'created_by_dist_code'
                        ])
                        ->where('family_id', $fid);
                    if ($districtCode) {
                        $membersQuery->where('lgd_district_code', $districtCode);
                    }
                    if ($createdByDistCode) {
                        $membersQuery->where('created_by_dist_code', $createdByDistCode);
                    }
                    $members = $membersQuery
                        ->where(function ($q) {
                            $q->where('is_deleted', false)
                                ->orWhereNull('is_deleted');
                        })
                        ->where(function ($q) {
                            $q->whereRaw("UPPER(create_mode) = 'O'")
                                ->orWhereRaw("UPPER(create_mode) = 'C'");
                        })
                        ->get();
                } else {
                    $familiesQuery = DB::connection($connName)->table('dbt_apy.families')
                        ->select([
                            'id',
                            'created_by',
                            'verification_datetime',
                            'verification_remarks',
                            'approval_datetime',
                            'approval_remarks',
                            'updated_by',
                            'lgd_district_code',
                            'created_by_dist_code',
                            'app_serial'
                        ]);
                    $familiesQuery = $applyOrConditions($familiesQuery, 'id', $matchingFamilyIds);
                    $familiesQuery = $applyOrConditions($familiesQuery, 'lgd_district_code', $matchingDistrictCodes);
                    $familiesQuery = $applyOrConditions($familiesQuery, 'created_by_dist_code', $matchingCreatedByDistrictCodes);
                    $families = $familiesQuery->get()->keyBy('id');

                    $membersQuery = DB::connection($connName)->table('dbt_apy.family_members')
                        ->select([
                            'id',
                            'member_name',
                            'aadhaar_no',
                            'mobile_no',
                            'create_mode',
                            'application_status',
                            'created_at',
                            'created_by',
                            'date_of_birth',
                            'gender',
                            'relation_with_head_of_family',
                            'epic_no',
                            'digital_ration_card_no',
                            'pan_no',
                            'applying_for_annapurna_bhandar',
                            'bank_name',
                            'bank_account_no',
                            'is_reverted',
                            'verification_datetime',
                            'verification_remarks',
                            'approval_datetime',
                            'approval_remarks',
                            'updated_by',
                            'updated_at',
                            'lgd_district_code',
                            'lgd_block_mc_code',
                            'family_id',
                            'created_by_dist_code'
                        ]);
                    $membersQuery = $applyOrConditions($membersQuery, 'family_id', $matchingFamilyIds);
                    $membersQuery = $applyOrConditions($membersQuery, 'lgd_district_code', $matchingDistrictCodes);
                    $membersQuery = $applyOrConditions($membersQuery, 'created_by_dist_code', $matchingCreatedByDistrictCodes);
                    $members = $membersQuery
                        ->where(function ($q) {
                            $q->where('is_deleted', false)
                                ->orWhereNull('is_deleted');
                        })
                        ->where(function ($q) {
                            $q->whereRaw("UPPER(create_mode) = 'O'")
                                ->orWhereRaw("UPPER(create_mode) = 'C'");
                        })
                        ->get();
                }

                $logsQuery = DB::connection($connName)->table('dbt_apy.accept_reject_info')
                    ->select([
                        'id',
                        'family_id',
                        'member_id',
                        'op_type',
                        'user_id',
                        'remarks',
                        'created_at',
                        'lgd_district_code'
                    ]);
                $logsQuery = $applyOrConditions($logsQuery, 'family_id', $matchingFamilyIds);
                if (count($matchingFamilyIds) === 1) {
                    $districtCode = $matchingDistrictCodes[0] ?? null;
                    if ($districtCode) {
                        $logsQuery->where('lgd_district_code', $districtCode);
                    }
                } else {
                    $logsQuery = $applyOrConditions($logsQuery, 'lgd_district_code', $matchingDistrictCodes);
                }
                $logs = $logsQuery->orderBy('created_at', 'asc')->orderBy('id', 'asc')->get();

                foreach ($members as $member) {
                    $family = $families->get($member->family_id);
                    // Attach family details to members to match the structure of original join results
                    $member->f_created_by = $family->created_by ?? null;
                    $member->f_verification_datetime = $family->verification_datetime ?? null;
                    $member->f_verification_remarks = $family->verification_remarks ?? null;
                    $member->f_approval_datetime = $family->approval_datetime ?? null;
                    $member->f_approval_remarks = $family->approval_remarks ?? null;
                    $member->f_updated_by = $family->updated_by ?? null;
                    $member->fm_updated_by = $member->updated_by ?? null;
                    $member->fm_updated_at = $member->updated_at ?? null;
                    $member->f_lgd_district_code = $family->lgd_district_code ?? null;
                    $member->f_created_by_dist_code = $family->created_by_dist_code ?? null;
                    $member->f_app_serial = $family->app_serial ?? null;

                    // Filter logs for this specific member (where family_id matches, and member_id matches member->id)
                    $member->logs = $logs->filter(function ($log) use ($member) {
                        return $log->family_id == $member->family_id &&
                            (!empty($log->member_id) && $log->member_id == $member->id);
                    })->values()->toArray();

                    $allResults->push($member);
                }

                // If match found on Aadhaar, break early since Aadhaar is globally unique
                if ($allResults->isNotEmpty() && $this->searchType === 'aadhaar') {
                    break;
                }
            } catch (\Exception $e) {
                Log::error("ApplicationStatusSearch error fetching details in conn {$connName}: " . $e->getMessage());
            }
        }

        if ($allResults->isEmpty()) {
            $this->results = [];
            return;
        }

        $results = $allResults->sortBy('family_id')->values();

        // Gather all unique codes/IDs for bulk pre-fetching (avoids queries in foreach loop)
        $districtCodes = $results->pluck('lgd_district_code')
            ->concat($results->pluck('created_by_dist_code'))
            ->concat($results->pluck('f_created_by_dist_code'))
            ->filter()
            ->unique()
            ->values()
            ->toArray();
        $blockCodes = $results->pluck('lgd_block_mc_code')->filter()->unique()->values()->toArray();

        $userIds = collect();
        foreach ($results as $res) {
            if ($res->created_by) $userIds->push($res->created_by);
            if ($res->f_created_by) $userIds->push($res->f_created_by);
            if ($res->fm_updated_by) $userIds->push($res->fm_updated_by);
            if ($res->f_updated_by) $userIds->push($res->f_updated_by);
            if (!empty($res->logs)) {
                foreach ($res->logs as $log) {
                    if (!empty($log->user_id)) {
                        $userIds->push($log->user_id);
                    }
                }
            }
        }
        $userIds = $userIds->filter()->unique()->values()->toArray();

        // 1. Bulk fetch districts
        $districtMap = [];
        if (!empty($districtCodes)) {
            $query = DB::table('districts')
                ->select(['lgd_code', 'name']);
            $districtMap = $applyOrConditions($query, 'lgd_code', $districtCodes)
                ->pluck('name', 'lgd_code')
                ->toArray();
        }

        // 2. Bulk fetch blocks and municipalities
        $blockMap = [];
        if (!empty($blockCodes)) {
            $queryBlocks = DB::table('blocks')
                ->select(['lgd_code', 'name']);
            $blocks = $applyOrConditions($queryBlocks, 'lgd_code', $blockCodes)
                ->pluck('name', 'lgd_code')
                ->toArray();

            $queryMun = DB::table('municipalities')
                ->select(['lgd_code', 'name']);
            $municipalities = $applyOrConditions($queryMun, 'lgd_code', $blockCodes)
                ->pluck('name', 'lgd_code')
                ->toArray();

            $blockMap = array_replace($municipalities, $blocks);
        }

        // 3. Bulk fetch users and their offices
        $userInfoMap = [];
        if (!empty($userIds)) {
            $queryUsers = DB::table('users')
                ->select(['id', 'name']);
            $users = $applyOrConditions($queryUsers, 'id', $userIds)
                ->pluck('name', 'id')
                ->toArray();

            $queryMap = DB::table('user_role_scheme_office_mappings')
                ->select(['user_id', 'office_id']);
            $mappings = $applyOrConditions($queryMap, 'user_id', $userIds)
                ->pluck('office_id', 'user_id')
                ->toArray();

            $officeIds = array_filter(array_values($mappings));

            $officeMap = [];
            if (!empty($officeIds)) {
                $queryOffices = DB::table('office_masters')
                    ->select(['id', 'name']);
                $officeMap = $applyOrConditions($queryOffices, 'id', $officeIds)
                    ->pluck('name', 'id')
                    ->toArray();
            }

            foreach ($userIds as $uid) {
                $userName = $users[$uid] ?? null;
                if (!$userName) {
                    $userInfoMap[$uid] = "User ID: " . $uid;
                    continue;
                }

                $officeId = $mappings[$uid] ?? null;
                $officeName = $officeId ? ($officeMap[$officeId] ?? 'Unknown Office') : 'Unknown Office';

                $userInfoMap[$uid] = "{$userName} ({$officeName})";
            }
        }

        $mapped = [];
        foreach ($results as $index => $res) {
            $districtName = !empty($res->lgd_district_code) ? ($districtMap[$res->lgd_district_code] ?? 'Unknown') : 'Unknown';
            $blockName = !empty($res->lgd_block_mc_code) ? ($blockMap[$res->lgd_block_mc_code] ?? 'Unknown') : 'Unknown';

            $createdByDistCode = $res->created_by_dist_code ?? $res->f_created_by_dist_code ?? null;
            $createdByDistName = !empty($createdByDistCode) ? ($districtMap[$createdByDistCode] ?? 'Unknown') : 'Unknown';

            $source = 'Unknown';
            if (strtoupper($res->create_mode) === 'C') {
                $source = 'Citizen';
            } elseif (strtoupper($res->create_mode) === 'O') {
                $source = 'Office';
            }

            $getUserInfo = function ($userId) use ($userInfoMap) {
                if (!$userId) return null;
                return $userInfoMap[$userId] ?? "User ID: " . $userId;
            };

            // Construct Timeline
            $timeline = [];
            $createdByUserId = $res->created_by ?? $res->f_created_by;

            $opTypeMap = [
                'SUBMITTED' => [
                    'title' => 'Application Submitted',
                    'actor' => 'Citizen/Office',
                    'icon' => 'submit'
                ],
                'ACCEPT_FAMILY' => [
                    'title' => 'Application Accepted (Family Level)',
                    'actor' => 'Office (Verifier)',
                    'icon' => 'verify'
                ],
                'VERIFY' => [
                    'title' => 'Application Verified',
                    'actor' => 'Office (Verifier)',
                    'icon' => 'verify'
                ],
                'APPROVE' => [
                    'title' => 'Application Approved',
                    'actor' => 'Office (Approver)',
                    'icon' => 'approve'
                ],
                'APPROVED' => [
                    'title' => 'Application Approved',
                    'actor' => 'Office (Approver)',
                    'icon' => 'approve'
                ],
                'REJECT' => [
                    'title' => 'Application Rejected',
                    'actor' => 'Office',
                    'icon' => 'reject'
                ],
                'REJECT_FAMILY' => [
                    'title' => 'Application Rejected (Family Level)',
                    'actor' => 'Office',
                    'icon' => 'reject'
                ],
                'REVERT' => [
                    'title' => 'Application Reverted',
                    'actor' => 'Office',
                    'icon' => 'revert'
                ],
                'REVERT_FAMILY' => [
                    'title' => 'Application Reverted (Family Level)',
                    'actor' => 'Office',
                    'icon' => 'revert'
                ],
                'RECOMMEND_ENQUIRY' => [
                    'title' => 'Application Sent for Enquiry',
                    'actor' => 'Office',
                    'icon' => 'enquiry'
                ],
                'ENQUIRY_PROCESSED' => [
                    'title' => 'Enquiry Processed',
                    'actor' => 'Office',
                    'icon' => 'enquiry'
                ],
                'ENQUIRY_REVERTED' => [
                    'title' => 'Enquiry Reverted',
                    'actor' => 'Office',
                    'icon' => 'enquiry'
                ],
                'REJECTED_A' => [
                    'title' => 'Application Rejected',
                    'actor' => 'Office',
                    'icon' => 'reject'
                ],
                'REVERTED_A' => [
                    'title' => 'Application Reverted',
                    'actor' => 'Office',
                    'icon' => 'revert'
                ],
                'REVERTED_R_A' => [
                    'title' => 'Application Reverted',
                    'actor' => 'Office',
                    'icon' => 'revert'
                ],
                'APPROVE_FROM_REJECT' => [
                    'title' => 'Application Approved (from Rejection)',
                    'actor' => 'Office',
                    'icon' => 'approve'
                ],
                'REJECT_TO_ENQUIRY' => [
                    'title' => 'Sent for Enquiry (from Rejection)',
                    'actor' => 'Office',
                    'icon' => 'enquiry'
                ],
                'ENQUIRY_REJECTED' => [
                    'title' => 'Enquiry Rejected',
                    'actor' => 'Office',
                    'icon' => 'enquiry'
                ],
                'HELDUP_A' => [
                    'title' => 'Application Held Up',
                    'actor' => 'Office (Approver)',
                    'icon' => 'heldup'
                ],
                'HELDUP_V' => [
                    'title' => 'Application Held Up',
                    'actor' => 'Office (Verifier)',
                    'icon' => 'heldup'
                ],
                'HOLD_GOVT_ASHA' => [
                    'title' => 'Application Held Up (ASHA Workers)',
                    'actor' => 'Office (Approver)',
                    'icon' => 'heldup'
                ],
                'HOLD_THREE_ROOM_URB' => [
                    'title' => 'Application Held Up (>3 Rooms in ULB)',
                    'actor' => 'Office (Approver)',
                    'icon' => 'heldup'
                ],
                'HOLD_CHD_OTH_MADRASA' => [
                    'title' => 'Application Held Up (Child Studying in Unrecognized Inst.)',
                    'actor' => 'Office (Approver)',
                    'icon' => 'heldup'
                ],
                'HOLD_50_DEC_CROP' => [
                    'title' => 'Application Held Up (>50 Dec. Land Holding)',
                    'actor' => 'Office (Approver)',
                    'icon' => 'heldup'
                ],
                'REJECTED_HOLD_A' => [
                    'title' => 'Application Rejected (Hold List)',
                    'actor' => 'Office (Approver)',
                    'icon' => 'reject'
                ],
                'RECOMEND_FOR_REJECT' => [
                    'title' => 'Recommended for Rejection',
                    'actor' => 'Office (Verifier)',
                    'icon' => 'reject'
                ],
                'REJECT_RECOMENDED' => [
                    'title' => 'Application Rejected',
                    'actor' => 'Office (Approver)',
                    'icon' => 'reject'
                ],
                'MEMBER_EDITED' => [
                    'title' => 'Member Details Edited',
                    'actor' => 'Office',
                    'icon' => 'verify'
                ],
            ];

            if (!empty($res->logs)) {
                $hasSubmittedLog = false;
                foreach ($res->logs as $log) {
                    if (strtoupper($log->op_type) === 'SUBMITTED') {
                        $hasSubmittedLog = true;
                        break;
                    }
                }

                if (!$hasSubmittedLog) {
                    $timeline[] = [
                        'title' => 'Application Submitted',
                        'datetime' => $res->created_at ? date('d M Y, h:i A', strtotime($res->created_at)) : 'N/A',
                        'actor' => $source,
                        'user' => strtoupper($res->create_mode) === 'C' ? $res->mobile_no : ($createdByUserId ? $getUserInfo($createdByUserId) : 'System'),
                        'location' => "Block/Municipality: $blockName, District: $districtName",
                        'remarks' => null,
                        'icon' => 'submit'
                    ];
                }

                foreach ($res->logs as $log) {
                    $op = strtoupper($log->op_type);
                    if ($op === 'SUBMITTED') {
                        $timeline[] = [
                            'title' => 'Application Submitted',
                            'datetime' => $log->created_at ? date('d M Y, h:i A', strtotime($log->created_at)) : 'N/A',
                            'actor' => $source,
                            'user' => $log->user_id ? $getUserInfo($log->user_id) : ($res->mobile_no ?: 'System'),
                            'location' => "Block/Municipality: $blockName, District: $districtName",
                            'remarks' => $log->remarks,
                            'icon' => 'submit'
                        ];
                        continue;
                    }

                    if (isset($opTypeMap[$op])) {
                        $map = $opTypeMap[$op];

                        $logLocation = "Block/Municipality: $blockName, District: $districtName";
                        if (in_array($op, ['APPROVE', 'APPROVED', 'REJECT', 'REJECT_FAMILY', 'REJECTED_A', 'REVERTED_A', 'REVERTED_R_A', 'REJECT_RECOMENDED', 'HELDUP_A', 'APPROVE_FROM_REJECT', 'REJECT_TO_ENQUIRY', 'HOLD_GOVT_ASHA', 'HOLD_THREE_ROOM_URB', 'HOLD_CHD_OTH_MADRASA', 'HOLD_50_DEC_CROP', 'REJECTED_HOLD_A'])) {
                            $logLocation = "District: $districtName";
                        } elseif (in_array($op, ['VERIFY', 'ACCEPT_FAMILY', 'REVERT', 'REVERT_FAMILY', 'RECOMMEND_ENQUIRY', 'RECOMEND_FOR_REJECT', 'HELDUP_V', 'MEMBER_EDITED'])) {
                            $logLocation = "Block/Municipality: $blockName";
                        }

                        $timeline[] = [
                            'title' => $map['title'],
                            'datetime' => $log->created_at ? date('d M Y, h:i A', strtotime($log->created_at)) : 'N/A',
                            'actor' => $map['actor'],
                            'user' => $log->user_id ? $getUserInfo($log->user_id) : null,
                            'location' => $logLocation,
                            'remarks' => $log->remarks,
                            'icon' => $map['icon']
                        ];
                    }
                }
            } else {
                // Fallback to original hardcoded timeline logic
                // 1. Submission
                $timeline[] = [
                    'title' => 'Application Submitted',
                    'datetime' => $res->created_at ? date('d M Y, h:i A', strtotime($res->created_at)) : 'N/A',
                    'actor' => $source,
                    'user' => strtoupper($res->create_mode) === 'C' ? $res->mobile_no : ($createdByUserId ? $getUserInfo($createdByUserId) : 'System'),
                    'location' => "Block/Municipality: $blockName, District: $districtName",
                    'remarks' => null,
                    'icon' => 'submit'
                ];

                // 2. Verification
                if (!empty($res->verification_datetime)) {
                    $timeline[] = [
                        'title' => 'Application Verified (Member Level)',
                        'datetime' => date('d M Y, h:i A', strtotime($res->verification_datetime)),
                        'actor' => 'Office (Verifier)',
                        'user' => $res->fm_updated_by ? $getUserInfo($res->fm_updated_by) : null,
                        'location' => "Block/Municipality: $blockName",
                        'remarks' => $res->verification_remarks,
                        'icon' => 'verify'
                    ];
                } elseif (!empty($res->f_verification_datetime)) {
                    $timeline[] = [
                        'title' => 'Application Verified (Family Level)',
                        'datetime' => date('d M Y, h:i A', strtotime($res->f_verification_datetime)),
                        'actor' => 'Office (Verifier)',
                        'user' => $res->f_updated_by ? $getUserInfo($res->f_updated_by) : null,
                        'location' => "Block/Municipality: $blockName",
                        'remarks' => $res->f_verification_remarks,
                        'icon' => 'verify'
                    ];
                }

                // 3. Approval
                if (!empty($res->approval_datetime)) {
                    $timeline[] = [
                        'title' => 'Application Approved (Member Level)',
                        'datetime' => date('d M Y, h:i A', strtotime($res->approval_datetime)),
                        'actor' => 'Office (Approver)',
                        'user' => $res->fm_updated_by ? $getUserInfo($res->fm_updated_by) : null,
                        'location' => "District: $districtName",
                        'remarks' => $res->approval_remarks,
                        'icon' => 'approve'
                    ];
                } elseif (!empty($res->f_approval_datetime)) {
                    $timeline[] = [
                        'title' => 'Application Approved (Family Level)',
                        'datetime' => date('d M Y, h:i A', strtotime($res->f_approval_datetime)),
                        'actor' => 'Office (Approver)',
                        'user' => $res->f_updated_by ? $getUserInfo($res->f_updated_by) : null,
                        'location' => "District: $districtName",
                        'remarks' => $res->f_approval_remarks,
                        'icon' => 'approve'
                    ];
                }

                // 4. Reverted
                if ($res->is_reverted) {
                    $timeline[] = [
                        'title' => 'Application Reverted',
                        'datetime' => 'Unknown',
                        'actor' => 'Office',
                        'user' => null,
                        'location' => 'Unknown',
                        'remarks' => 'Application sent back for correction.',
                        'icon' => 'revert'
                    ];
                }

                // 5. Sent for Enquiry
                if (in_array(strtoupper($res->application_status), ['SENT_FOR_ENQUIRY', 'ENQUIRY_PROCESSED', 'ENQUIRY_REVERTED'])) {
                    $timeline[] = [
                        'title' => 'Application Sent for Enquiry',
                        'datetime' => !empty($res->fm_updated_at) ? date('d M Y, h:i A', strtotime($res->fm_updated_at)) : 'Unknown',
                        'actor' => 'Office',
                        'user' => null,
                        'location' => "Block/Municipality: $blockName",
                        'remarks' => 'Application has been sent for enquiry. Please contact the concerned office.',
                        'icon' => 'enquiry'
                    ];
                }
            }

            $appSerialVal = $res->f_app_serial ?? null;
            $fullAppId = 'N/A';
            if ($appSerialVal) {
                $paddedDist = str_pad($createdByDistCode ?? $res->lgd_district_code ?? '', 3, '0', STR_PAD_LEFT);
                $fullAppId = $paddedDist . $appSerialVal;
            }

            $mapped[] = [
                'index' => $index,
                'name' => $res->member_name ?? 'Unknown',
                'aadhaar' => $res->aadhaar_no,
                'mobile' => $res->mobile_no,
                'status' => $res->application_status ?? 'Pending',
                'source' => $source,
                'created_at' => $res->created_at ? date('d M Y, h:i A', strtotime($res->created_at)) : 'N/A',
                'created_by' => $res->created_by,
                'district' => $districtName,
                'block' => $blockName,
                'lgd_district_code' => $res->lgd_district_code ?? $res->f_lgd_district_code ?? null,
                'created_by_dist_code' => $createdByDistCode,
                'created_by_district' => $createdByDistName,
                // Extra Application Details
                'dob' => $res->date_of_birth ?? 'N/A',
                'gender' => $res->gender ?? 'N/A',
                'relation' => (!empty($res->relation_with_head_of_family) && $res->relation_with_head_of_family !== 'N/A') ? $res->relation_with_head_of_family : 'Self',
                'epic_no' => $res->epic_no ?? 'N/A',
                'ration_card' => $res->digital_ration_card_no ?? 'N/A',
                'pan_no' => $res->pan_no ?? 'N/A',
                'applying_for_annapurna' => $res->applying_for_annapurna_bhandar,
                'bank_name' => $res->bank_name ?? 'N/A',
                'bank_account_no' => $res->bank_account_no ?? 'N/A',
                'timeline' => $timeline,
                'app_serial' => $appSerialVal,
                'app_id_display' => $fullAppId,
            ];
        }
        $this->results = $mapped;
        $this->searchTime = round(microtime(true) - $startTime, 4);
    }

    public function clearSearch()
    {
        $this->searchValue = '';
        $this->selectedDistrict = '';
        $this->results = null;
        $this->searched = false;
        $this->searchTime = null;
        $this->resetErrorBag();
    }

    #[Layout('components.layouts.app')]
    public function render()
    {
        return view('livewire.application-status-search');
    }
}

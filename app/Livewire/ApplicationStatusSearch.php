<?php

namespace App\Livewire;

use Livewire\Component;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Facades\ZoneDB;

class ApplicationStatusSearch extends Component
{
    public $searchType = 'aadhaar';
    public $searchValue = '';
    public $results = null;
    public $searched = false;

    public function rules()
    {
        return [
            'searchValue' => $this->searchType === 'aadhaar' 
                ? 'required|digits:12' 
                : 'required|digits:10',
            'searchType' => 'required|in:aadhaar,phone',
        ];
    }

    public function search()
    {
        $this->validate();
        $this->searched = true;
        
        $activeZones = ZoneDB::activeZones();
        $allResults = collect();

        foreach ($activeZones as $zone) {
            $connName = config("zone_database.zones.{$zone}.zone_read");
            if (!$connName) continue;
            
            try {
                // Step 1: Find matching records based ONLY on indexed search field
                $searchField = $this->searchType === 'aadhaar' ? 'aadhaar_no' : 'mobile_no';
                
                $matches = DB::connection($connName)->table('dbt_apy.family_members')
                    ->where($searchField, $this->searchValue)
                    ->get(['id', 'family_id']);

                if ($matches->isEmpty()) {
                    continue; // Skip this zone if no matches found
                }

                $matchingFamilyIds = $matches->pluck('family_id')->filter()->unique()->values()->toArray();
                $allMemberIds = collect($matches->pluck('id')->unique()->values()->toArray());

                // Step 2: Fetch ALL member IDs belonging to those families
                if (!empty($matchingFamilyIds)) {
                    $familyMemberIds = DB::connection($connName)->table('dbt_apy.family_members')
                        ->where(function($q) use ($matchingFamilyIds) {
                            foreach ($matchingFamilyIds as $fid) {
                                $q->orWhere('family_id', $fid);
                            }
                        })
                        ->pluck('id');
                    $allMemberIds = $allMemberIds->concat($familyMemberIds)->unique();
                }

                if ($allMemberIds->isEmpty()) {
                    continue;
                }

                $finalIds = $allMemberIds->values()->toArray();

                // Step 3: Fetch the complete dataset with joins using Primary Key IN (extremely fast)
                $query = DB::connection($connName)->table('dbt_apy.family_members as fm')
                    ->leftJoin('dbt_apy.families as f', 'fm.family_id', '=', 'f.id')
                    ->select(
                        'fm.member_name',
                        'fm.aadhaar_no',
                        'fm.mobile_no',
                        'fm.create_mode',
                        'fm.application_status',
                        'fm.created_at',
                        'fm.created_by',
                        'f.created_by as f_created_by',
                        'fm.date_of_birth',
                        'fm.gender',
                        'fm.relation_with_head_of_family',
                        'fm.epic_no',
                        'fm.digital_ration_card_no',
                        'fm.pan_no',
                        'fm.applying_for_annapurna_bhandar',
                        'fm.bank_name',
                        'fm.bank_account_no',
                        'fm.is_reverted',
                        'fm.verification_datetime',
                        'fm.verification_remarks',
                        'fm.approval_datetime',
                        'fm.approval_remarks',
                        'fm.updated_by as fm_updated_by',
                        'fm.updated_at as fm_updated_at',
                        'fm.lgd_district_code',
                        'fm.lgd_block_mc_code',
                        'f.verification_datetime as f_verification_datetime',
                        'f.verification_remarks as f_verification_remarks',
                        'f.approval_datetime as f_approval_datetime',
                        'f.approval_remarks as f_approval_remarks',
                        'f.updated_by as f_updated_by',
                        'fm.family_id'
                    )
                    ->where(function($q) use ($finalIds) {
                        foreach ($finalIds as $id) {
                            $q->orWhere('fm.id', $id);
                        }
                    })
                    ->where(function($q) {
                        $q->whereRaw("UPPER(fm.create_mode) = 'O'")
                          ->orWhereRaw("UPPER(fm.create_mode) = 'C'");
                    })
                    ->where(function($q) {
                        $q->where('fm.is_deleted', false)
                          ->orWhereNull('fm.is_deleted');
                    });
                    
                $zoneResults = $query->get();
                $allResults = $allResults->concat($zoneResults);
            } catch (\Exception $e) {
                \Log::error("ApplicationStatusSearch error fetching details in conn {$connName}: " . $e->getMessage());
            }
        }
        
        if ($allResults->isEmpty()) {
            $this->results = [];
            return;
        }

        $results = $allResults->sortBy('family_id');

        $mapped = [];
        foreach($results as $res) {
            $districtName = 'Unknown';
            if (!empty($res->lgd_district_code)) {
                $d = DB::table('districts')->where('lgd_code', $res->lgd_district_code)->first();
                if ($d) {
                    $districtName = $d->name;
                }
            }
            
            $blockName = 'Unknown';
            if (!empty($res->lgd_block_mc_code)) {
                $b = DB::table('blocks')->where('lgd_code', $res->lgd_block_mc_code)->first();
                if ($b) {
                    $blockName = $b->name;
                } else {
                    $m = DB::table('municipalities')->where('lgd_code', $res->lgd_block_mc_code)->first();
                    if ($m) {
                        $blockName = $m->name;
                    }
                }
            }

            $source = 'Unknown';
            if (strtoupper($res->create_mode) === 'C') {
                $source = 'Citizen';
            } elseif (strtoupper($res->create_mode) === 'O') {
                $source = 'Office';
            }

            // Helper to get User Name & Office
            $getUserInfo = function($userId) {
                if (!$userId) return null;
                $user = DB::table('users')->where('id', $userId)->first();
                if (!$user) return "User ID: " . $userId;
                
                $officeName = 'Unknown Office';
                $mapping = DB::table('user_role_scheme_office_mappings')->where('user_id', $userId)->first();
                if ($mapping && !empty($mapping->office_id)) {
                    $office = DB::table('office_masters')->where('id', $mapping->office_id)->first();
                    if ($office) {
                        $officeName = $office->name;
                    }
                }
                return "{$user->name} ({$officeName})";
            };

            // Construct Timeline
            $timeline = [];
            
            $createdByUserId = $res->created_by ?? $res->f_created_by;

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

            $mapped[] = [
                'name' => $res->member_name ?? 'Unknown',
                'aadhaar' => $res->aadhaar_no,
                'mobile' => $res->mobile_no,
                'status' => $res->application_status ?? 'Pending',
                'source' => $source,
                'created_at' => $res->created_at ? date('d M Y, h:i A', strtotime($res->created_at)) : 'N/A',
                'created_by' => $res->created_by,
                'district' => $districtName,
                'block' => $blockName,
                // Extra Application Details
                'dob' => $res->date_of_birth ?? 'N/A',
                'gender' => $res->gender ?? 'N/A',
                'relation' => $res->relation_with_head_of_family ?? 'N/A',
                'epic_no' => $res->epic_no ?? 'N/A',
                'ration_card' => $res->digital_ration_card_no ?? 'N/A',
                'pan_no' => $res->pan_no ?? 'N/A',
                'applying_for_annapurna' => $res->applying_for_annapurna_bhandar,
                'bank_name' => $res->bank_name ?? 'N/A',
                'bank_account_no' => $res->bank_account_no ?? 'N/A',
                'timeline' => $timeline
            ];
        }
        $this->results = $mapped;
    }
    
    public function render()
    {
        return view('livewire.application-status-search')->layout('components.layouts.app');
    }
}

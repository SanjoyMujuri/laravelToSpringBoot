<?php

namespace App\Http\Controllers;

use App\Models\Block;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Auth;
use App\Models\DbtApy\AcceptRejectInfoAY;
use App\Models\District;
use App\Models\Municipality;
use App\Models\Panchayat;
use App\Models\Ward;
use Illuminate\Support\Facades\Log;
use App\Facades\ZoneDB;


class AnnapurnaYojanaVerificationController extends Controller
{

    public $conn = null;

    public function __construct()
    {
        $this->conn = ZoneDB::getWriteConnection();
    }
    // ── Index Pages ──────────────────────────────────────────────────────────

    public function verifierIndex(Request $request)
    {
        return view('livewire.annapurna-yojana.verifier-index');
    }

    public function approverIndex(Request $request)
    {
        return view('livewire.annapurna-yojana.approver-index');
    }

    // ── Detail Pages ─────────────────────────────────────────────────────────

    /**
     * Single dynamic details route — resolves verifier/approver context automatically.
     */
    public function details(Request $request, $family_id)
    {
        return $this->showDetailsPage($request, $family_id);
    }

    /**
     * Load application details, resolve location names, compute workflow status,
     * run schema checks, and render the details page view.
     */
    protected function showDetailsPage(Request $request, $family_id, ?bool $isApprover = null)
    {
        [$distCode] = $this->resolveLgdCodes();

        $familyQuery = "SELECT id, lgd_district_code, area_type, lgd_block_mc_code, lgd_gp_ward_code, application_status, next_level_role_id, created_by_dist_code, address, has_digital_ration_card, ration_card_household_id, lifting_monthly_ration, total_family_members, no_of_literate_adults, no_of_illiterate_adults, total_annual_family_income, is_agreed, app_serial FROM dbt_apy.families WHERE id = ?::uuid";
        $familyParams = [$family_id];
        if ($distCode) {
            $familyQuery .= " AND created_by_dist_code = ?";
            $familyParams[] = $distCode;
        }

        $family = DB::connection($this->conn)->selectOne($familyQuery, $familyParams);
        // dd($family);


        if (!$family) {
            return redirect()->route('annapurna-yojana-verification')
                ->with('error', 'Family application not found.');
        }

        // Resolve location names
        $family->district = !empty($family->lgd_district_code)
            ? District::where('lgd_code', $family->lgd_district_code)->value('name')
            : null;

        if ($family->area_type === 'RURAL') {
            $family->block = !empty($family->lgd_block_mc_code)
                ? Block::where('lgd_code', $family->lgd_block_mc_code)->value('name')
                : null;
            $family->gp   = !empty($family->lgd_gp_ward_code)
                ? Panchayat::where('lgd_code', $family->lgd_gp_ward_code)->value('name')
                : null;
            $family->ward = null;
            $family->ulb  = null;
        } else {
            $family->block = null;
            $family->gp    = null;
            $family->ulb   = !empty($family->lgd_block_mc_code)
                ? Municipality::where('lgd_code', $family->lgd_block_mc_code)->value('name')
                : null;
            $family->ward  = !empty($family->lgd_gp_ward_code)
                ? Ward::where('lgd_code', $family->lgd_gp_ward_code)->value('name')
                : null;
        }

        // dd($family);
        $family->status = $family->application_status ?? null;

        // Compute workflow verification status
        $roleId = (int) ($family->next_level_role_id ?? 10);
        $verificationStatus = match (true) {
            $roleId === 10                                                                     => 'Pending',
            $roleId === 20                                                                    => 'Verified',
            $roleId === 30                                                                   => 'Approved',
            $roleId === -20 || strtolower((string) ($family->status ?? '')) === 'reverted'   => 'Reverted',
            $roleId < 0  || strtolower((string) ($family->status ?? '')) === 'rejected'      => 'Rejected',
            default                                                                           => $family->status ?? 'Pending',
        };

        // Auto-resolve isApprover when not explicitly set by route wrapper
        if ($isApprover === null) {
            $isApprover = $request->has('type')
                ? in_array(strtolower($request->query('type')), ['approver', 'approval'])
                : $roleId === 20;
        }

        // Fetch all family members
        $membersQuery = "SELECT id, family_id, member_name, is_hof, applying_for_annapurna_bhandar, next_level_role_id, is_reverted, relation_with_head_of_family, aadhaar_no, mobile_no, gender, date_of_birth, social_category, epic_no, assembly_constituency_no, part_no, pan_no, pan_name, bank_name, bank_account_no, ifsc_code, pays_income_or_professional_tax, professional_tax_profession, is_registered_gst, gstin, has_three_pucca_rooms, owns_land, landholding_size_decimals, has_four_wheeler, vehicle_count, vehicle_model, vehicle_registration_no, holds_constitutional_post, constitutional_post_member_no, is_govt_pensioner, govt_pensioner_member_no, has_health_insurance, health_insurance_type, health_insurance_sum_assured, health_insurance_annual_premium, family_serial FROM dbt_apy.family_members WHERE family_id = ?::uuid";
        $memberParams = [$family_id];
        if ($distCode) {
            $membersQuery .= " AND created_by_dist_code = ?";
            $memberParams[] = $distCode;
        }

        $members = collect(DB::connection($this->conn)->select(
            $membersQuery . " ORDER BY is_hof DESC, id ASC",
            $memberParams
        ))->each(fn($m) => $m->is_hof = $m->is_hof ?? false);


        $cons_Family_id = $family->app_serial . '000000' . str_pad($family->created_by_dist_code, 3, '0', STR_PAD_LEFT);

        // dd($cons_Family_id);

        return view('livewire.annapurna-yojana.details-page', [
            'family_id'          => $family_id,
            'familyId'           => $family_id,
            'family'             => $family,
            'members'            => $members,
            'verificationStatus' => $verificationStatus,
            'isApprover'         => $isApprover,
            'cons_Family_id'     => $cons_Family_id,
        ]);
    }


    // ── Workflow Action Helpers ───────────────────────────────────────────────

    /**
     * Resolve LGD district and local body codes from the session.
     */
    private function resolveLgdCodes(): array
    {
        $lgd      = session('lgd_session', []);
        $distCode = !empty($lgd['district_id'])
            ? (int) Crypt::decryptString($lgd['district_id'])
            : null;

        $localBodyCode = null;
        if (!empty($lgd['block_id'])) {
            $localBodyCode = (int) Crypt::decryptString($lgd['block_id']);
        } elseif (!empty($lgd['subdivision_id'])) {
            $localBodyCode = (int) Crypt::decryptString($lgd['subdivision_id']);
        }

        return [$distCode, $localBodyCode];
    }


    private function snapshotFamilyData(string $familyId, string $memberId): array
    {

        [$distCode] = $this->resolveLgdCodes();

        $familyQuery = "SELECT id, tmp_application_id, app_serial , created_by_dist_code, created_by_local_body_code,  next_level_role_id FROM dbt_apy.families WHERE id = ?::uuid";
        $familyParams = [$familyId];

        if ($distCode) {
            $familyQuery .= " AND created_by_dist_code = ?";
            $familyParams[] = $distCode;
        }
        // dd($familyQuery, $familyParams);
        $family = DB::connection($this->conn)->selectOne($familyQuery, $familyParams);

        $memberQuery = "SELECT id, family_id, family_serial, next_level_role_id, created_by_dist_code, lgd_district_code, lgd_block_mc_code, lgd_gp_ward_code FROM dbt_apy.family_members WHERE id = ?::uuid";
        $memberParams = [$memberId];
        if ($distCode) {
            $memberQuery .= " AND created_by_dist_code = ?";
            $memberParams[] = $distCode;
        }
        $member = DB::connection($this->conn)->selectOne($memberQuery, $memberParams);


        // dd($family, $member);
        return [
            'family'  => (array) $family,
            'member' => (array) $member,
        ];
    }



    public function verify(Request $request)
    {

        // dd($request->all());
        $request->validate([
            'family_id' => 'required|string',
            'member_id' => 'required|string',
            'lgd_district_code' => 'required|string',
            'remarks'   => 'nullable|string|max:1000',
        ]);

        $familyId = $request->input('family_id');
        $memberId = $request->input('member_id');
        $lgd_district_code = $request->input('lgd_district_code');
        $remarks = $request->input('remarks');

        // dd($request->all());
        DB::connection($this->conn)->beginTransaction();

        try {
            [$distCode, $localBodyCode] = $this->resolveLgdCodes();
            $family_data = $this->snapshotFamilyData($familyId, $memberId);
            // dd($family_data);

            if (!$family_data['family']) {
                return back()->with('error', 'Application not found.');
            }
            $old_data = [
                'next_level_role_id' => 10,
                'is_reverted' => 0,
                'verification_datetime' => NULL
            ];

            $update = [
                'next_level_role_id' => 50,
                'is_reverted' => 0,
                'verification_datetime' => now()
            ];

            $memberUpdateQuery = DB::connection($this->conn)->table("dbt_apy.family_members")->where('id', $memberId)->where('family_id', $familyId);
            if ($lgd_district_code) {
                $memberUpdateQuery->where('lgd_district_code', $lgd_district_code);
            }
            $is_saved = $memberUpdateQuery->update($update);
            // dd($is_saved);

            $new_data = json_encode($update);
            $old_data = json_encode($old_data);

            $isLogSaved = AcceptRejectInfoAY::create([
                'tmp_application_id'         => $family_data['family']['tmp_application_id'],
                'lgd_district_code'          => $family_data['member']['lgd_district_code'],
                'created_by_dist_code'       => $distCode,
                'created_by_local_body_code' => $localBodyCode,
                'op_type'                    => 'VERIFY',
                'user_id'                    => Auth::id(),
                'new_data'                   => $new_data,
                'old_data'                   => $old_data,
                'remarks'                    => $remarks,
                'ip_address'                 => $request->ip(),
                'app_serial'                 => $family_data['family']['app_serial'],
                'family_serial'              => $family_data['member']['family_serial'],
                'family_id'                  => $familyId,
                'member_id'                  => $memberId


            ]);

            // dd($isLogSaved, $is_saved);

            if ($isLogSaved && $is_saved) {
                DB::connection($this->conn)->commit();
                return redirect()->route('annapurna-yojana-verification')
                    ->with('success', 'Family application verified successfully. Family ID : ' . $family_data['family']['app_serial'] . ' Member ID: ' . $family_data['member']['family_serial']);
            } else {
                DB::connection($this->conn)->rollBack();
                return back()->with('error', 'Failed to verify application.')->withInput();
            }
        } catch (\Exception $e) {
            DB::connection($this->conn)->rollBack();
            return back()->with('error', 'Failed to verify application: ' . $e->getMessage())->withInput();
        }
    }


    public function approve(Request $request)
    {
        $request->validate([
            'family_id' => 'required|string',
            'member_id' => 'nullable|string',
            'remarks'   => 'nullable|string|max:1000',
            'lgd_district_code' => 'required|string',

        ]);
        [$distCode, $localBodyCode] = $this->resolveLgdCodes();

        $familyId = $request->input('family_id');
        $remarks  = $request->input('remarks');
        $memberId = $request->input('member_id');
        $lgd_district_code = $request->input('lgd_district_code');

        DB::connection($this->conn)->beginTransaction();

        try {
            $family_data = $this->snapshotFamilyData($familyId, $memberId);

            if (!$family_data['family']) {
                return back()->with('error', 'Application not found.');
            }

            $currentRoleId = $family_data['family']['next_level_role_id'];

            if ($currentRoleId === 20) {
                $old_data = [
                    'next_level_role_id' => 20,
                    'is_reverted' => 0,

                ];
            } else {
                $old_data = [
                    'next_level_role_id' => 10,
                    'is_reverted' => 0,
                ];
            }


            $update = [
                'is_reverted' => 0,
                'approval_datetime' => now()
            ];

            if ($currentRoleId === 20) {
                $update['next_level_role_id'] = -30;
                $update['verification_datetime'] = now();
            } else {
                $update['next_level_role_id'] = -20;
                $update['approval_datetime'] = now();
            }

            $memberUpdateQuery = DB::connection($this->conn)->table("dbt_apy.family_members")->where('id', $memberId)->where('family_id', $familyId);
            if ($lgd_district_code) {
                $memberUpdateQuery->where('lgd_district_code', $lgd_district_code);
            }
            $is_saved = $memberUpdateQuery->update($update);

            $new_data = json_encode($update);
            $old_data = json_encode($old_data);

            $isLogSaved = AcceptRejectInfoAY::create([
                'tmp_application_id'         => $family_data['family']['tmp_application_id'],
                'lgd_district_code'          => $family_data['member']['lgd_district_code'],
                'created_by_dist_code'       => $distCode,
                'created_by_local_body_code' => $localBodyCode,
                'op_type'                    => 'APPROVE',
                'user_id'                    => Auth::id(),
                'new_data'                   => $new_data,
                'old_data'                   => $old_data,
                'remarks'                    => $remarks,
                'ip_address'                 => $request->ip(),
                'app_serial'                 => $family_data['family']['app_serial'],
                'family_serial'              => $family_data['member']['family_serial'],
                'family_id'                  => $familyId,
                'member_id'                  => $memberId

            ]);

            // dd($isLogSaved, $is_saved);

            if ($isLogSaved && $is_saved) {
                DB::connection($this->conn)->commit();
                return redirect()->route('annapurna-yojana-approval')
                    ->with('success', 'Family application approved and finalized successfully. Family ID : ' . $family_data['family']['app_serial'] . ' Member ID: ' . $family_data['member']['family_serial']);
            } else {
                DB::connection($this->conn)->rollBack();
                return back()->with('error', 'Failed to verify application.')->withInput();
            }
        } catch (\Exception $e) {
            DB::connection($this->conn)->rollBack();
            return back()->with('error', 'Failed to approve application: ' . $e->getMessage())->withInput();
        }
    }


    public function revert(Request $request)
    {


        $request->validate([
            'family_id' => 'required|string',
            'member_id' => 'nullable|string',
            'remarks'   => 'required|string|max:1000',
            'lgd_district_code' => 'required|string',
        ]);



        $familyId = $request->input('family_id');
        $memberId = $request->input('member_id');
        $remarks  = $request->input('remarks');
        $lgdDistrictCode  = $request->input('lgd_district_code');

        DB::connection($this->conn)->beginTransaction();

        try {
            [$distCode, $localBodyCode] = $this->resolveLgdCodes();
            $family_data      = $this->snapshotFamilyData($familyId, $memberId);
            $currentRoleId = (int) ($family_data['family']['next_level_role_id'] ?? 10);

            if (!$family_data['family']) {
                return back()->with('error', 'Application not found.');
            }

            // Approver reverts to verifier (20), verifier reverts to operator (10)
            $nextRoleId = $currentRoleId === 20 ? 20 : 10;

            if ($currentRoleId == 20) {
                $old_data = [
                    'next_level_role_id' => 20,
                    'is_reverted' => 0,
                ];
            } else {
                $old_data = [
                    'next_level_role_id' => 10,
                    'is_reverted' => 0,
                ];
            }

            if ($currentRoleId == 20) {
                $new_data = [
                    'next_level_role_id' => 10,
                    'is_reverted' => 1,
                    'approval_datetime' => now(),
                ];
            } else {
                $new_data = [
                    'next_level_role_id' => 20,
                    'is_reverted' => 1,
                    'verification_datetime' => now(),
                ];
            }

            $memberUpdateQuery = DB::connection($this->conn)->table("dbt_apy.family_members")->where('id', $memberId)->where('family_id', $familyId)->where('created_by_dist_code', $distCode)->where('next_level_role_id', $currentRoleId);
            // dd($memberUpdateQuery);
            if ($lgdDistrictCode) {
                $memberUpdateQuery->where('lgd_district_code', $lgdDistrictCode);
            }
            $is_saved = $memberUpdateQuery->update($new_data);

            $new_data = json_encode($new_data);
            $old_data = json_encode($old_data);

            $is_logSaved = AcceptRejectInfoAY::create([
                'tmp_application_id'         => $family_data['family']['tmp_application_id'],
                'lgd_district_code'          => $family_data['member']['lgd_district_code'],
                'created_by_dist_code'       => $distCode,
                'created_by_local_body_code' => $localBodyCode,
                'op_type'                    => 'REVERT',
                'user_id'                    => Auth::id(),
                'new_data'                   => $new_data,
                'old_data'                   => $old_data,
                'remarks'                    => $remarks,
                'ip_address'                 => $request->ip(),
                'app_serial'                 => $family_data['family']['app_serial'],
                'family_serial'              => $family_data['member']['family_serial'],
                'family_id'                  => $familyId,
                'member_id'                  => $memberId
            ]);


            $successRoute = $currentRoleId === 50 ? 'annapurna-yojana-approval' : 'annapurna-yojana-verification';
            $successMsg   = $currentRoleId === 50
                ? 'Family application reverted to Verifier successfully. ' .  'Family ID : ' . $family_data['family']['app_serial'] . ' Member ID: ' . $family_data['member']['family_serial']
                : 'Family application reverted to Operator successfully. ' .  'Family ID : ' . $family_data['family']['app_serial'] . ' Member ID: ' . $family_data['member']['family_serial'];

            // dd($is_logSaved, $is_saved);

            if ($is_saved && $is_logSaved) {
                DB::connection($this->conn)->commit();
                return redirect()->route($successRoute)->with('success', $successMsg);
            } else {
                DB::connection($this->conn)->rollBack();
                return back()->with('error', 'Failed to revert application.')->withInput();
            }
        } catch (\Exception $e) {
            DB::connection($this->conn)->rollBack();
            return back()->with('error', 'Failed to revert application: ' . $e->getMessage())->withInput();
        }
    }


    public function reject(Request $request)
    {
        $request->validate([
            'family_id' => 'required|string',
            'member_id' => 'nullable|string',
            'remarks'   => 'required|string|min:5|max:1000',
            'lgd_district_code' => 'required|string',
        ]);

        $familyId = $request->input('family_id');
        $memberId = $request->input('member_id');
        $remarks  = $request->input('remarks');
        $lgdDistrictCode  = $request->input('lgd_district_code');

        DB::connection($this->conn)->beginTransaction();

        try {
            [$distCode, $localBodyCode] = $this->resolveLgdCodes();
            $family_data = $this->snapshotFamilyData($familyId, $memberId);
            $currentRoleId = (int) ($family_data['family']['next_level_role_id'] ?? 10);

            if (!$family_data['family']) {
                return back()->with('error', 'Application not found.');
            }

            $old_data = [
                'next_level_role_id' => $currentRoleId,
                'is_reverted' => 0
            ];

            $update = [
                'next_level_role_id' => -30,
                'verification_datetime' => now(),
                'is_reverted' => 0
            ];

            $memberUpdateQuery = DB::connection($this->conn)->table("dbt_apy.family_members")->where('id', $memberId)->where('family_id', $familyId);
            if ($lgdDistrictCode) {
                $memberUpdateQuery->where('lgd_district_code', $lgdDistrictCode);
            }
            $is_saved = $memberUpdateQuery->update($update);

            $new_data = [
                'next_level_role_id' => -30,
                'remarks' => $remarks,
                'verification_datetime' => now(),
            ];

            $lgd_district_code_val = $family_data['family']['lgd_district_code'] ?? $lgdDistrictCode;
            $tmp_app_id_val = $family_data['family']['tmp_application_id'] ?? null;
            $app_serial_val = $family_data['family']['app_serial'] ?? null;
            $family_serial_val = $family_data['member']['family_serial'] ?? null;

            $new_data_encoded = json_encode($new_data);
            $old_data_encoded = json_encode($old_data);

            $is_logSaved = AcceptRejectInfoAY::create([
                'tmp_application_id'         => $tmp_app_id_val,
                'lgd_district_code'          => $lgd_district_code_val,
                'created_by_dist_code'       => $distCode,
                'created_by_local_body_code' => $localBodyCode,
                'op_type'                    => 'REJECT',
                'user_id'                    => Auth::id(),
                'new_data'                   => $new_data_encoded,
                'old_data'                   => $old_data_encoded,
                'remarks'                    => $remarks,
                'ip_address'                 => $request->ip(),
                'app_serial'                 => $app_serial_val,
                'family_serial'              => $family_serial_val,
                'family_id'                  => $familyId,
                'member_id'                  => $memberId
            ]);

            $successRoute = $currentRoleId === 20 ? 'annapurna-yojana-approval' : 'annapurna-yojana-verification';

            // dd($is_logSaved, $is_saved);
            if ($is_saved && $is_logSaved) {
                DB::connection($this->conn)->commit();
                return redirect()->route($successRoute)
                    ->with('success', 'Family application rejected successfully.');
            } else {
                DB::connection($this->conn)->rollBack();
                return back()->with('error', 'Failed to reject application.')->withInput();
            }
        } catch (\Exception $e) {
            DB::connection($this->conn)->rollBack();
            return back()->with('error', 'Failed to reject application: ' . $e->getMessage())->withInput();
        }
    }
}

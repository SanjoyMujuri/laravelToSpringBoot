<?php

namespace App\Http\Controllers;

use App\Facades\ZoneDB;
use App\Helpers\GlobalUpdateCheckHelper;
use App\Helpers\WorkFlowPermissionHelper;
use App\Models\Block;
use App\Models\DbtApy\AcceptRejectInfoAY;
use App\Models\District;
use App\Models\Municipality;
use App\Models\Panchayat;
use App\Models\User;
use App\Models\Ward;
use App\Services\DocumentService;
use App\Services\DraftDataComparisonService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class AYPriorityProcessController extends Controller
{
    public $connRead = null;
    public $connWrite = null;

    public $distCode;
    public $localBodyCode;

    public function __construct()
    {
        $this->connRead = ZoneDB::getWriteConnection();
        $this->connWrite = ZoneDB::getWriteConnection();

        $userLgd = $this->resolveLgdCodes();
        $this->distCode = $userLgd[0];
        $this->localBodyCode = $userLgd[1];
    }

    private function resolveLgdCodes(): array
    {
        $lgd = session('lgd_session', []);
        $userdistCode = !empty($lgd['district_id'])
            ? (int) Crypt::decryptString($lgd['district_id'])
            : null;

        if (empty($userdistCode)) {
            abort(403, 'Unauthorized access: Invalid session or missing district context.');
        }

        $userLocalBodyCode = null;
        if (!empty($lgd['block_id'])) {
            $userLocalBodyCode = (int) Crypt::decryptString($lgd['block_id']);
        } elseif (!empty($lgd['subdivision_id'])) {
            $userLocalBodyCode = (int) Crypt::decryptString($lgd['subdivision_id']);
        }

        return [$userdistCode, $userLocalBodyCode];
    }

    // ── Index Pages ──────────────────────────────────────────────────────────


    public function approverIndex(Request $request)
    {
        if (view()->exists('livewire.ay-priority-process.index')) {
            return view('livewire.ay-priority-process.index');
        }
        if (view()->exists('ay-priority-process.index')) {
            return view('ay-priority-process.index');
        }
        return view('livewire.annapurna-yojana.approver-index');
    }

    public function verifierIndex(Request $request)
    {
        if (view()->exists('livewire.ay-priority-process.verifier-index')) {
            return view('livewire.ay-priority-process.verifier-index');
        }
        if (view()->exists('ay-priority-process.verifier_index')) {
            return view('ay-priority-process.verifier_index');
        }
        return view('livewire.annapurna-yojana.verifier-index');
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
        if (!Str::isUuid($family_id)) {
            return redirect()->route('annapurna-yojana-verification')
                ->with('error', 'Invalid Family ID format.');
        }

        $lgd_session = Session::get('lgd_session');
        if (!$lgd_session || !isset($lgd_session['role_id'])) {
            return redirect()->route('login')->with('error', 'Session expired.');
        }
        $role_id = Crypt::decryptString($lgd_session['role_id']);

        $typeView = $request->query('type');

        $isProcess = false;

        if ($typeView == 'verifier' && WorkFlowPermissionHelper::canProcessVerifyApplication()) {
            $isProcess = true;
        }

        if ($typeView == 'approver' && WorkFlowPermissionHelper::canProcessApproveApplication()) {
            $isProcess = true;
        }

        if (!$isProcess) {
            return redirect()->route('dashboard')->with('error', 'You are not authorized to access this page.');
        }

        $showEditChanges = true;

        [$distCode] = $this->resolveLgdCodes();

        $familyQuery = 'SELECT id, tmp_application_id, lgd_district_code, area_type, lgd_block_mc_code, lgd_gp_ward_code, application_status, next_level_role_id, created_by_dist_code, address, has_digital_ration_card, ration_card_household_id, lifting_monthly_ration, total_family_members, no_of_literate_adults, no_of_illiterate_adults, total_annual_family_income, is_agreed, app_serial, create_mode, enquiry_remarks, enquiry_datetime, enquiry_conducted_by FROM dbt_apy.families WHERE lgd_district_code = ? AND created_by_dist_code = ? AND id = ?::uuid AND is_deleted = false';
        $familyParams = [$distCode, $distCode, $family_id];

        $family = DB::connection($this->connRead)->selectOne($familyQuery, $familyParams);
        $lgd_district_code = $family->lgd_district_code ?? null;

        if (!$family) {
            return redirect()->route('annapurna-yojana-verification')
                ->with('error', 'Family application not found.');
        }

        // Resolve location names
        $family->district = !empty($family->lgd_district_code)
            ? District::where('lgd_code', $family->lgd_district_code)->value('name')
            : null;

        if (strtoupper($family->area_type ?? '') === 'RURAL') {
            $family->block = !empty($family->lgd_block_mc_code)
                ? Block::where('lgd_code', $family->lgd_block_mc_code)->value('name')
                : null;
            $family->gp = !empty($family->lgd_gp_ward_code)
                ? Panchayat::where('lgd_code', $family->lgd_gp_ward_code)->value('name')
                : null;
            $family->ward = null;
            $family->ulb = null;
            $family->rural_urban_id = 1;
        } else {
            $family->block = null;
            $family->gp = null;
            $family->ulb = !empty($family->lgd_block_mc_code)
                ? Municipality::where('lgd_code', $family->lgd_block_mc_code)->value('name')
                : null;
            $family->ward = !empty($family->lgd_gp_ward_code)
                ? Ward::where('lgd_code', $family->lgd_gp_ward_code)->value('name')
                : null;
            $family->rural_urban_id = 2;
        }

        $family->status = $family->application_status ?? null;

        // Compute workflow verification status based solely on next_level_role_id and application_status
        $roleId = (int) ($family->next_level_role_id ?? 10);
        $verificationStatus = match (true) {
            $roleId === 7 => 'Reverted',
            $roleId === 30 => 'Approved',
            $roleId === 20 => 'Verified',
            $roleId === 18 || strtoupper($family->application_status ?? '') === 'ACCEPTED' => 'Accepted',
            $roleId === 15 => 'Enquiry Processed',
            $roleId === 11 => 'Sent for Enquiry',
            $roleId === 10 => 'Pending',
            $roleId < 0 || strtolower((string) ($family->status ?? '')) === 'rejected' => 'Rejected',
            default => $family->status ?? 'Pending',
        };

        if ($isApprover === null) {
            $isApprover = $request->has('type')
                ? in_array(strtolower($request->query('type')), ['approver', 'approval']) && in_array($role_id, [4, 5])
                : in_array($role_id, [4, 5]);
        }

        // Fetch all family members
        $membersQuery = "SELECT is_child, id, family_id, member_name, is_hof, applying_for_annapurna_bhandar, next_level_role_id, application_status, relation_with_head_of_family, aadhaar_no, mobile_no, gender, date_of_birth, social_category, epic_no, assembly_constituency_no, part_no, pan_no, pan_name, bank_name, bank_account_no, ifsc_code, pays_income_or_professional_tax, professional_tax_profession, is_registered_gst, gstin, has_three_pucca_rooms, owns_land, landholding_size_decimals, has_four_wheeler, vehicle_count, vehicle_model, vehicle_registration_no, holds_constitutional_post, constitutional_post_member_no, is_govt_pensioner, govt_pensioner_member_no, has_health_insurance, health_insurance_type, health_insurance_sum_assured, health_insurance_annual_premium, family_serial, lgd_district_code, digital_ration_card_no as ration_card_no, digital_ration_card_type as ration_card_type, has_digital_ration_card, lifting_monthly_ration, insurance_no as swasthya_sathi_urn, highest_educational_qualifications as highest_qualification, caa_application_status as caa_status, sir2026tribunal_status as sir_status, school_name, school_grade, school_type, school_type_other, vaccination_card_id, vaccination_status, vaccination_skip_reason_or_date, religion, is_disabled, disability_percentage, disability_cert_no, caa_application_no, caa_certificate_no, sir2026case_details, name_as_per_aadhaar, gender_as_per_aadhaar, date_of_birth_as_per_aadhaar FROM dbt_apy.family_members WHERE lgd_district_code = ? AND created_by_dist_code = ? AND family_id = ?::uuid AND is_deleted = false";
        $memberParams = [$distCode, $distCode, $family_id];

        $members = collect(DB::connection($this->connRead)->select(
            $membersQuery . ' ORDER BY is_hof DESC, id ASC',
            $memberParams
        ))->each(fn($m) => $m->is_hof = $m->is_hof ?? false);

        $cons_Family_id = '' . str_pad($family->created_by_dist_code, 3, '0', STR_PAD_LEFT) . $family->app_serial;

        /** Calculate age from a date string */
        $calcAge = function (?string $dob): string {
            if (!$dob) {
                return '—';
            }
            try {
                return (string) Carbon::parse($dob)->age;
            } catch (\Throwable) {
                return '—';
            }
        };

        /** Status colour map */
        $statusColor = fn(?string $s): string => match (strtolower((string) $s)) {
            'submitted' => 'bg-amber-50 text-amber-700 border-amber-200',
            'pending' => 'bg-amber-50 text-amber-700 border-amber-200',
            'accepted' => 'bg-blue-50 text-blue-700 border-blue-200',
            'verified' => 'bg-blue-50 text-blue-700 border-blue-200',
            'approved' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'rejected' => 'bg-red-50 text-red-700 border-red-200',
            'reverted' => 'bg-orange-50 text-orange-700 border-orange-200',
            'sent for enquiry' => 'bg-violet-50 text-violet-700 border-violet-200',
            'enquiry processed' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
            default => 'bg-gray-50 text-gray-600 border-gray-200',
        };

        $familyRoleId = isset($family->next_level_role_id) ? (int) $family->next_level_role_id : 18;
        $familyAccepted = $familyRoleId === 18;
        $familyRejected = $familyRoleId < 0;
        $familyIsReverted = $familyRoleId === 7;
        $canAcceptRejectFamily =
            !$isApprover && in_array($familyRoleId, [10, 15, 13]) && !$familyRejected && !$familyIsReverted && !$familyAccepted;
        $familyCreateMode = strtoupper($family->create_mode ?? '');
        $canRevertFamily = true;
        $canProcessMembersVerifier = !$isApprover && $familyAccepted;
        $canProcessMembersApprover = $isApprover;

        // Master Global Variables
        $acceptFamily = true;
        $revertFamily = true;
        $rejectFamily = true;
        $heldupFamily = true;

        $verifyMember = true;
        $rejectMember = true;
        $revertMember = true;

        $ApproveMember = true;
        $HeldUpMember = true;
        $HeldUpSingleMember = true;

        $eligibleMembersMap = collect($members)
            ->filter(function ($m) {
                if (!($m->applying_for_annapurna_bhandar ?? false)) {
                    return false;
                }
                $mRoleId = isset($m->next_level_role_id) ? (int) $m->next_level_role_id : 10;
                return $mRoleId === 18;
            })
            ->mapWithKeys(function ($m) use ($calcAge, $family) {
                $age = $calcAge($m->date_of_birth);
                $ageVal = is_numeric($age) ? (int) $age : 0;
                return [
                    $m->id => [
                        'name' => $m->member_name,
                        'serial' => $m->family_serial,
                        'district_code' => $m->lgd_district_code ?? $family->lgd_district_code,
                        'is_eligible_for_verify' => ($m->applying_for_annapurna_bhandar ?? false)
                            && ($m->gender ?? '') === 'F'
                            && ($ageVal >= 25 && $ageVal <= 60),
                    ],
                ];
            })
            ->toArray();

        $getAssemblyName = function ($id) {
            if (!$id) {
                return '—';
            }
            static $assembliesMap = null;
            if ($assembliesMap === null) {
                $assembliesMap = [];
                $path = public_path('js/master-data/assemblies.js');
                if (file_exists($path)) {
                    $str = file_get_contents($path);
                    if (preg_match('/\[\s*\{.*\}\s*\]/s', $str, $matches)) {
                        $arr = json_decode($matches[0], true);
                        if (is_array($arr)) {
                            foreach ($arr as $a) {
                                if (isset($a['id'], $a['text'])) {
                                    $assembliesMap[$a['id']] = $a['text'];
                                }
                            }
                        }
                    }
                }
            }

            return isset($assembliesMap[$id]) ? $assembliesMap[$id] . ' - ' . $id : $id;
        };

        // ── Load Document Master & Uploaded Documents ──
        $documentMasterPath = public_path('js/document-master.json');
        $documentMaster = [];
        if (file_exists($documentMasterPath)) {
            $documentMaster = json_decode(file_get_contents($documentMasterPath), true) ?? [];
        }

        $memberIds = collect($members)->pluck('id')->toArray();
        $memberDocuments = [];
        $memberEmploymentNatures = [];
        $memberGovtSchemes = [];
        $memberOtherIds = [];
        if (!empty($memberIds)) {
            $dbDocs = DB::connection($this->connRead)
                ->table('dbt_apy.family_member_documents')
                ->select('family_member_id', 'doc_type_id', 'response_id')
                ->where('lgd_district_code', $lgd_district_code)
                ->where(function ($q) {
                    $q->where('doc_type_id', 1050)
                        ->orWhere('doc_type_id', 123)
                        ->orWhere('doc_type_id', 102)
                        ->orWhere('doc_type_id', 115);
                })
                ->where(function ($q) use ($memberIds) {
                    foreach ($memberIds as $id) {
                        $q->orWhere('family_member_id', $id);
                    }
                })
                ->where('is_deleted', false)
                ->get();
            foreach ($dbDocs as $doc) {
                $memberDocuments[$doc->family_member_id][$doc->doc_type_id] = $doc->response_id;
            }

            $dbEmp = DB::connection($this->connRead)->table('dbt_apy.member_employment_natures')
                ->select('family_member_id', 'government_sector', 'private_sector', 'formal_self_employed', 'part_time', 'informal_self_employed', 'migrant_labourer', 'unemployed', 'others')
                ->where('lgd_district_code', $lgd_district_code)
                ->where(function ($q) use ($memberIds) {
                    foreach ($memberIds as $id) {
                        $q->orWhere('family_member_id', $id);
                    }
                })
                ->where('is_deleted', false)
                ->get();
            foreach ($dbEmp as $emp) {
                $memberEmploymentNatures[$emp->family_member_id] = $emp;
            }

            $dbSchemes = DB::connection($this->connRead)->table('dbt_apy.member_govt_schemes')
                ->select('family_member_id', 'scheme_name', 'opt_out')
                ->where('lgd_district_code', $lgd_district_code)
                ->where(function ($q) use ($memberIds) {
                    foreach ($memberIds as $id) {
                        $q->orWhere('family_member_id', $id);
                    }
                })
                ->where('is_deleted', false)
                ->get();
            foreach ($dbSchemes as $scheme) {
                $memberGovtSchemes[$scheme->family_member_id][] = $scheme;
            }

            $dbOtherIds = DB::connection($this->connRead)->table('dbt_apy.member_other_ids')
                ->select('family_member_id', 'id_type', 'id_no', 'issue_date', 'issuing_authority')
                ->where('lgd_district_code', $lgd_district_code)
                ->where(function ($q) use ($memberIds) {
                    foreach ($memberIds as $id) {
                        $q->orWhere('family_member_id', $id);
                    }
                })
                ->where('is_deleted', false)
                ->get();
            foreach ($dbOtherIds as $otherId) {
                $memberOtherIds[$otherId->family_member_id][] = $otherId;
            }
        }

        $members->each(function ($m) use ($canProcessMembersVerifier, $canProcessMembersApprover, $calcAge, $getAssemblyName, $documentMaster, $memberDocuments, $memberEmploymentNatures, $memberGovtSchemes, $memberOtherIds, $lgd_district_code) {
            $m->memberIdKey = 'm_' . $m->id;
            $m->mRoleId = isset($m->next_level_role_id) ? (int) $m->next_level_role_id : 10;
            $m->mReverted = $m->mRoleId === 7 ? 1 : 0;
            $m->mStatus = $m->application_status ?? null;
            $m->mEligible = (bool) ($m->applying_for_annapurna_bhandar ?? false);

            if ($m->mRoleId === -101) {
                $m->mBadgeLabel = 'Rejected (Verifier)';
                $m->mBadgeColor = 'bg-red-100 text-red-800 border-red-200';
            } elseif ($m->mRoleId === -102) {
                $m->mBadgeLabel = 'Rejected (Approver)';
                $m->mBadgeColor = 'bg-red-100 text-red-800 border-red-200';
            } elseif ($m->mRoleId === -100) {
                $m->mBadgeLabel = 'Rejected (Enquiry Officer)';
                $m->mBadgeColor = 'bg-red-100 text-red-800 border-red-200';
            } elseif ($m->mRoleId < 0) {
                $m->mBadgeLabel = 'Rejected';
                $m->mBadgeColor = 'bg-red-100 text-red-800 border-red-200';
            } elseif ($m->mRoleId === 7 || $m->mRoleId === 8 || $m->mRoleId === 9) {
                $m->mBadgeLabel = 'Reverted';
                $m->mBadgeColor = 'bg-orange-100 text-orange-800 border-orange-200';
            } elseif ($m->mRoleId === 15) {
                $m->mBadgeLabel = 'Submitted After Enquiry';
                $m->mBadgeColor = 'bg-orange-100 text-orange-800 border-orange-200';
            } elseif ($m->mRoleId === 18) {
                $m->mBadgeLabel = 'Accepted (Pending Verification)';
                $m->mBadgeColor = 'bg-blue-100 text-blue-800 border-blue-200';
            } elseif ($m->mRoleId === 20) {
                $m->mBadgeLabel = 'Verified';
                $m->mBadgeColor = 'bg-indigo-100 text-indigo-800 border-indigo-200';
            } elseif ($m->mRoleId === 30) {
                $m->mBadgeLabel = 'Approved';
                $m->mBadgeColor = 'bg-emerald-100 text-emerald-800 border-emerald-200';
            } else {
                $m->mBadgeLabel = $m->mStatus ?? 'Unknown';
                $m->mBadgeColor = 'bg-gray-100 text-gray-700 border-gray-200';
            }

            $m->age = $calcAge($m->date_of_birth);

            $ageVal = is_numeric($m->age) ? (int) $m->age : 0;
            $m->is_eligible_for_verify = $m->mEligible &&
                $m->gender === 'F' &&
                $ageVal >= 25 &&
                $ageVal <= 60;

            $m->canVerifierProcessMember = $canProcessMembersVerifier &&
                $m->mEligible &&
                $m->mRoleId === 18 &&
                $m->mReverted === 0;

            $m->canApproverProcessMember = $canProcessMembersApprover && $m->mEligible && $m->mRoleId === 20 && $m->mReverted === 0;

            $m->masked_aadhaar = $m->aadhaar_no
                ? str_repeat('×', max(0, strlen(trim($m->aadhaar_no)) - 4)) . substr(trim($m->aadhaar_no), -4)
                : '—';

            $clean = trim($m->aadhaar_no ?? '');
            $m->full_aadhaar = strlen($clean) === 12
                ? substr($clean, 0, 4) . '-' . substr($clean, 4, 4) . '-' . substr($clean, 8, 4)
                : ($clean ?: '—');

            $m->assembly_name = $getAssemblyName($m->assembly_constituency_no);

            $genderVal = $m->gender ?? '';
            $m->genderLabel = match ($genderVal) {
                'M' => 'Male',
                'F' => 'Female',
                'Others' => 'Others',
                default => $genderVal ?: '—',
            };
            $m->genderClass = match ($genderVal) {
                'M' => 'bg-sky-50 text-sky-700',
                'F' => 'bg-pink-50 text-pink-700',
                'Others' => 'bg-purple-50 text-purple-700',
                default => 'bg-gray-50 text-gray-600',
            };

            $mEmp = $memberEmploymentNatures[$m->id] ?? null;
            $natures = [];
            if ($mEmp) {
                if ($mEmp->government_sector)
                    $natures[] = 'Government Sector';
                if ($mEmp->private_sector)
                    $natures[] = 'Salaried in Private';
                if ($mEmp->formal_self_employed)
                    $natures[] = 'Formal Sector Self-Employed';
                if ($mEmp->part_time)
                    $natures[] = 'Part-time job';
                if ($mEmp->informal_self_employed)
                    $natures[] = 'Informal Sector Self-Employed';
                if ($mEmp->migrant_labourer)
                    $natures[] = 'Migrant Labourer';
                if ($mEmp->unemployed)
                    $natures[] = 'Unemployed';
                if ($mEmp->others)
                    $natures[] = 'Others';
            }
            $m->govt_employment_type = !empty($natures) ? implode(', ', $natures) : 'None / Unemployed';

            $mSchemes = $memberGovtSchemes[$m->id] ?? [];
            $m->has_dbt_benefits = count($mSchemes) > 0;
            $m->dbt_benefits = [];
            foreach ($mSchemes as $scheme) {
                $m->dbt_benefits[] = [
                    'scheme_name' => $scheme->scheme_name,
                    'opt_out' => (bool) $scheme->opt_out,
                ];
            }

            $mOtherIds = $memberOtherIds[$m->id] ?? [];
            $m->other_ids = [];
            foreach ($mOtherIds as $otherId) {
                $m->other_ids[] = [
                    'id_type' => $otherId->id_type,
                    'id_no' => $otherId->id_no,
                    'issue_date' => $otherId->issue_date,
                    'issuing_authority' => $otherId->issuing_authority,
                ];
            }

            $m->documents = [];
            if (isset($memberDocuments[$m->id])) {
                foreach ($memberDocuments[$m->id] as $docTypeId => $responseId) {
                    $docName = collect($documentMaster)->firstWhere('doc_type_id', $docTypeId)['doc_name'] ?? 'Document (' . $docTypeId . ')';
                    $viewUrl = route('annapurna-yojana.document', ['documentId' => $responseId, 'lgd_district_code' => $lgd_district_code]);
                    $m->documents[] = [
                        'doc_type_id' => $docTypeId,
                        'response_id' => $responseId,
                        'name' => $docName,
                        'view_url' => $viewUrl,
                    ];
                }
            }
        });

        $appliedCount = collect($members)->where('applying_for_annapurna_bhandar', true)->count();
        $family->has_three_pucca_rooms = collect($members)->some(fn($m) => !empty($m->has_three_pucca_rooms));
        $family->has_four_wheeler = collect($members)->some(fn($m) => !empty($m->has_four_wheeler));
        $family->pays_tax = collect($members)->some(fn($m) => !empty($m->pays_income_or_professional_tax));
        $family->has_gstin = collect($members)->some(fn($m) => !empty($m->is_registered_gst));
        $family->total_land_holding = collect($members)->sum(fn($m) => is_numeric($m->landholding_size_decimals) ? (float) $m->landholding_size_decimals : 0);
        $family->land_holding_gt_50 = $family->total_land_holding > 50;

        if (!empty($family->enquiry_conducted_by)) {
            $enquiryOfficer = User::find($family->enquiry_conducted_by);
            $enquiry_offier_name = $enquiryOfficer->name ?? 'N/A';
            $enquiry_offier_designation = $enquiryOfficer->designation ?? 'N/A';
        } else {
            $enquiry_offier_name = 'N/A';
            $enquiry_offier_designation = 'N/A';
        }

        $enquiryAttachmentUrl = null;
        $hofMember = collect($members)->firstWhere('is_hof', true);
        if ($hofMember && $lgd_district_code) {
            $enquiryDoc = DB::connection($this->connRead)
                ->table('dbt_apy.family_member_documents')
                ->where('lgd_district_code', $lgd_district_code)
                ->where('family_member_id', $hofMember->id)
                ->where('doc_type_id', 124)
                ->where('is_deleted', false)
                ->value('response_id');
            if ($enquiryDoc) {
                $enquiryAttachmentUrl = route('annapurna-yojana.document', [
                    'documentId' => $enquiryDoc,
                    'lgd_district_code' => $lgd_district_code,
                ]);
            }
        }

        $draftComparison = null;
        if ($showEditChanges) {
            $draftComparison = (new DraftDataComparisonService())->getComparisonData(
                familyId: $family->id,
                tmpApplicationId: (string) $family->tmp_application_id,
                lgdDistrictCode: $lgd_district_code,
                connection: $this->connRead
            );
        }

        return view('livewire.annapurna-yojana.details-page', [
            'showEditChanges' => $showEditChanges,
            'family_id' => $family_id,
            'familyId' => $family_id,
            'family' => $family,
            'members' => $members,
            'verificationStatus' => $verificationStatus,
            'isApprover' => $isApprover,
            'cons_Family_id' => $cons_Family_id,
            'statusColor' => $statusColor,
            'appliedCount' => $appliedCount,
            'canAcceptRejectFamily' => $canAcceptRejectFamily,
            'canRevertFamily' => $canRevertFamily,
            'familyAccepted' => $familyAccepted,
            'familyRejected' => $familyRejected,
            'familyIsReverted' => $familyIsReverted,
            'familyRoleId' => $familyRoleId,
            'eligibleMembersMap' => $eligibleMembersMap,
            'enquiry_offier_name' => $enquiry_offier_name,
            'enquiry_offier_designation' => $enquiry_offier_designation,
            'enquiryAttachmentUrl' => $enquiryAttachmentUrl,
            'acceptFamily' => $acceptFamily,
            'revertFamily' => $revertFamily,
            'rejectFamily' => $rejectFamily,
            'heldupFamily' => $heldupFamily,
            'verifyMember' => $verifyMember,
            'rejectMember' => $rejectMember,
            'revertMember' => $revertMember,
            'ApproveMember' => $ApproveMember,
            'HeldUpMember' => $HeldUpMember,
            'HeldUpSingleMember' => $HeldUpSingleMember,
            'draftComparison' => $draftComparison,
        ]);
    }

    // ── Workflow Action Helpers ───────────────────────────────────────────────

    private function snapshotFamilyData(string $familyId, ?string $memberId = null): array
    {
        if (!Str::isUuid($familyId)) {
            abort(400, 'Invalid Family ID');
        }
        if ($memberId && !Str::isUuid($memberId)) {
            abort(400, 'Invalid Member ID');
        }

        $familyQuery = 'SELECT id, tmp_application_id, app_serial, created_by_dist_code, created_by_local_body_code, next_level_role_id, application_status, lgd_district_code, create_mode FROM dbt_apy.families WHERE lgd_district_code = ? AND id = ?::uuid AND is_deleted = false';
        $familyParams = [$this->distCode, $familyId];
        $family = DB::connection($this->connRead)->selectOne($familyQuery, $familyParams);

        $member = null;
        if ($memberId) {
            $memberQuery = 'SELECT id, family_id, family_serial, next_level_role_id, application_status, created_by_dist_code, lgd_district_code, lgd_block_mc_code, lgd_gp_ward_code, create_mode FROM dbt_apy.family_members WHERE lgd_district_code = ? AND id = ?::uuid AND is_deleted = false';
            $memberParams = [$this->distCode, $memberId];
            $member = DB::connection($this->connRead)->selectOne($memberQuery, $memberParams);
        }

        return [
            'family' => (array) $family,
            'member' => (array) ($member ?? []),
        ];
    }

    // ─────────────────────────────────────────────────────────────────────────
    // VERIFIER — Family-Level Actions
    // ─────────────────────────────────────────────────────────────────────────


}

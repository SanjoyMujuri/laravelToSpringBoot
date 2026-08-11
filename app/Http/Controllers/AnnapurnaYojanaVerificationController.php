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

class AnnapurnaYojanaVerificationController extends Controller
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
        //temporary stoped
        // return redirect()->route('dashboard')->with('error', 'Verification / Approval Temporarily stoped.');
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
        // dd($typeView);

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
        // Show edit changes feature flag
        $showEditChanges = true;


        // $lgd_session = Session::get('lgd_session');
        // $role_id = Crypt::decryptString($lgd_session['role_id']);
        // if (in_array(strtolower($request->query('type')), ['approver', 'approval']) && in_array($role_id, [4, 5])) {
        // } else {
        //     return redirect()->route('annapurna-yojana-verification')->with('error', 'You are not authorized to access this page.');
        // }

        [$distCode] = $this->resolveLgdCodes();

        $familyQuery = 'SELECT id, tmp_application_id,lgd_district_code, area_type, lgd_block_mc_code, lgd_gp_ward_code, application_status, next_level_role_id, created_by_dist_code, address, has_digital_ration_card, ration_card_household_id, lifting_monthly_ration, total_family_members, no_of_literate_adults, no_of_illiterate_adults, total_annual_family_income, is_agreed, app_serial, create_mode, enquiry_remarks, enquiry_datetime, enquiry_conducted_by FROM dbt_apy.families WHERE lgd_district_code = ? AND created_by_dist_code = ? AND id = ?::uuid AND is_deleted = false';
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

        // Auto-resolve isApprover when not explicitly set by route wrapper
        $lgd_session = Session::get('lgd_session');
        if (!$lgd_session || !isset($lgd_session['role_id'])) {
            return redirect()->route('login')->with('error', 'Session expired.');
        }
        $role_id = Crypt::decryptString($lgd_session['role_id']);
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


        // Filter removed as Approver needs to see all members, but only actionable members get buttons.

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
        $canRevertFamily = TRUE;
        $canProcessMembersVerifier = !$isApprover && $familyAccepted;
        $canProcessMembersApprover = $isApprover;

        // Master Global Variables
        // Process Application - Verifier
        $acceptFamily = true;
        $revertFamily = true;
        $rejectFamily = true;
        $heldupFamily = true;

        // Process Member - Verifier
        $verifyMember = true;
        $rejectMember = true;
        $revertMember = true;

        // Process Member - Approver
        $ApproveMember = true;
        $HeldUpMember = true;
        $HeldUpSingleMember = true;

        $eligibleMembersMap = collect($members)
            ->filter(function ($m) {
                if (!($m->applying_for_annapurna_bhandar ?? false)) {
                    return false;
                }
                // Include all members with next_level_role_id = 18 and applying_for_annapurna_bhandar = true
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

        $areaTypeUpper = strtoupper($family->area_type ?? '');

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
            // Reverted state is determined by next_level_role_id = 7 (no is_reverted column)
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

            $m->next_level_role_id = $m->next_level_role_id;

            // dump($m->mRoleId, $m->mReverted, $m->mEligible, $m->mBadgeLabel, $m->mBadgeColor);
            // die();

            // Age
            $m->age = $calcAge($m->date_of_birth);

            // Can verifier process this member?
            $ageVal = is_numeric($m->age) ? (int) $m->age : 0;
            $m->is_eligible_for_verify = $m->mEligible &&
                $m->gender === 'F' &&
                $ageVal >= 25 &&
                $ageVal <= 60;

            $m->canVerifierProcessMember = $canProcessMembersVerifier &&
                $m->mEligible &&
                $m->mRoleId === 18 &&
                $m->mReverted === 0;
            // Can approver process this member?
            $m->canApproverProcessMember = $canProcessMembersApprover && $m->mEligible && $m->mRoleId === 20 && $m->mReverted === 0;

            // Aadhaar formatting
            $m->masked_aadhaar = $m->aadhaar_no
                ? str_repeat('×', max(0, strlen(trim($m->aadhaar_no)) - 4)) . substr(trim($m->aadhaar_no), -4)
                : '—';

            $clean = trim($m->aadhaar_no ?? '');
            $m->full_aadhaar = strlen($clean) === 12
                ? substr($clean, 0, 4) . '-' . substr($clean, 4, 4) . '-' . substr($clean, 8, 4)
                : ($clean ?: '—');

            // Assembly name
            $m->assembly_name = $getAssemblyName($m->assembly_constituency_no);

            // Gender mapping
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

            // Fetch employment natures from memory
            $mEmp = $memberEmploymentNatures[$m->id] ?? null;
            $natures = [];
            if ($mEmp) {
                if ($mEmp->government_sector) {
                    $natures[] = 'Government Sector';
                }
                if ($mEmp->private_sector) {
                    $natures[] = 'Salaried in Private';
                }
                if ($mEmp->formal_self_employed) {
                    $natures[] = 'Formal Sector Self-Employed';
                }
                if ($mEmp->part_time) {
                    $natures[] = 'Part-time job';
                }
                if ($mEmp->informal_self_employed) {
                    $natures[] = 'Informal Sector Self-Employed';
                }
                if ($mEmp->migrant_labourer) {
                    $natures[] = 'Migrant Labourer';
                }
                if ($mEmp->unemployed) {
                    $natures[] = 'Unemployed';
                }
                if ($mEmp->others) {
                    $natures[] = 'Others';
                }
            }
            $m->govt_employment_type = !empty($natures) ? implode(', ', $natures) : 'None / Unemployed';

            // Fetch DBT Benefits / Schemes from memory
            $mSchemes = $memberGovtSchemes[$m->id] ?? [];
            $m->has_dbt_benefits = count($mSchemes) > 0;
            $m->dbt_benefits = [];
            foreach ($mSchemes as $scheme) {
                $m->dbt_benefits[] = [
                    'scheme_name' => $scheme->scheme_name,
                    'opt_out' => (bool) $scheme->opt_out,
                ];
            }

            // Fetch Member Other IDs from memory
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

            // Documents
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
        // dump($members->mRoleId);
        // dump($members);
        // die();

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

        // Fetch Enquiry Attachment (doc_type_id = 124) from HOF member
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
            // ── Load Old vs New data from the draft edit table ──────────────────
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

    /**
     * Resolve LGD district and local body codes from the session.
     */

    private function snapshotFamilyData(string $familyId, ?string $memberId = null): array
    {
        if (!Str::isUuid($familyId)) {
            abort(400, 'Invalid Family ID');
        }
        if ($memberId && !Str::isUuid($memberId)) {
            abort(400, 'Invalid Member ID');
        }

        // [$distCode] = $this->resolveLgdCodes();

        $familyQuery = 'SELECT id, tmp_application_id, app_serial, created_by_dist_code, created_by_local_body_code, next_level_role_id, application_status, lgd_district_code, create_mode FROM dbt_apy.families WHERE lgd_district_code = ? AND id = ?::uuid AND is_deleted = false';
        $familyParams = [$this->distCode, $familyId];
        $family = DB::connection($this->connRead)->selectOne($familyQuery, $familyParams);

        $lgd_district_code = $family->lgd_district_code;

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

    /**
     * Accept Family Application (Verifier End)
     *
     * f.next_level_role_id => 20
     * f.application_status => 'ACCEPTED'
     */
    public function acceptFamily(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'family_id' => 'required|string',
            'lgd_district_code' => 'nullable|string',
            'remarks' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return back()->with('error', $validator->errors()->first())->withInput();
        }

        $familyId = $request->input('family_id');
        $remarks = $request->input('remarks');

        // [$distCode, $localBodyCode] = $this->resolveLgdCodes();
        $family_data = $this->snapshotFamilyData($familyId);

        if (empty($family_data['family'])) {
            return back()->with('error', 'Application not found.');
        }
        // $lgdDistrictCode = $family_data['family']['lgd_district_code'];

        $isStateValid = GlobalUpdateCheckHelper::checkingExistingStateFamily(
            $this->connRead,
            $familyId,
            null,
            [13, 15],
            $this->distCode,
            $this->localBodyCode
        );
        if (!$isStateValid) {
            return back()->with('error', 'Application is not available for verification');
        }


        DB::connection($this->connWrite)->beginTransaction();
        try {
            $old_data = [
                'next_level_role_id' => $family_data['family']['next_level_role_id'],
                'application_status' => $family_data['family']['application_status'],
            ];

            $familyUpdate = [
                'application_status' => 'ACCEPTED',
                'next_level_role_id' => 18,
            ];

            $familyQuery = DB::connection($this->connWrite)
                ->table('dbt_apy.families')
                ->where('lgd_district_code', $this->distCode)
                ->where('created_by_dist_code', $this->distCode)
                ->where('created_by_local_body_code', $this->localBodyCode)
                ->where('id', $familyId)
                ->where('is_deleted', false);
            $is_saved = $familyQuery->update($familyUpdate);

            $memberUpdate = [
                'application_status' => 'ACCEPTED',
                'next_level_role_id' => 18,
            ];
            $memberQuery = DB::connection($this->connWrite)
                ->table('dbt_apy.family_members')
                ->where('lgd_district_code', $this->distCode)
                ->where('created_by_dist_code', $this->distCode)
                ->where('created_by_local_body_code', $this->localBodyCode)
                ->where('family_id', $familyId)
                ->where('is_deleted', false);
            $memberQuery->update($memberUpdate);

            // Log per-member rows for batch member update
            $affectedMembersQuery = DB::connection($this->connRead)
                ->table('dbt_apy.family_members')
                ->where('lgd_district_code', $this->distCode)
                ->where('created_by_dist_code', $this->distCode)
                ->where('created_by_local_body_code', $this->localBodyCode)
                ->where('family_id', $familyId)
                ->where('is_deleted', false);

            $affectedMembers = $affectedMembersQuery
                ->select('id', 'family_serial', 'lgd_district_code')
                ->get();

            $logRows = [];
            foreach ($affectedMembers as $affectedMember) {
                $logRows[] = [
                    'tmp_application_id' => $family_data['family']['tmp_application_id'] ?? null,
                    'lgd_district_code' => $affectedMember->lgd_district_code ?? $family_data['family']['lgd_district_code'] ?? null,
                    'created_by_dist_code' => $this->distCode,
                    'created_by_local_body_code' => $this->localBodyCode,
                    'op_type' => 'ACCEPT_FAMILY',
                    'user_id' => Auth::id(),
                    // 'new_data' => json_encode($memberUpdate),
                    // 'old_data' => json_encode($old_data),
                    'remarks' => $remarks,
                    'ip_address' => $request->ip(),
                    'app_serial' => $family_data['family']['app_serial'],
                    'family_serial' => $affectedMember->family_serial,
                    'family_id' => $familyId,
                    'member_id' => $affectedMember->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            // Log family-level row
            $logRows[] = [
                'tmp_application_id' => $family_data['family']['tmp_application_id'] ?? null,
                'lgd_district_code' => $family_data['family']['lgd_district_code'] ?? null,
                'created_by_dist_code' => $this->distCode,
                'created_by_local_body_code' => $this->localBodyCode,
                'op_type' => 'ACCEPT_FAMILY',
                'user_id' => Auth::id(),
                // 'new_data' => json_encode($familyUpdate),
                // 'old_data' => json_encode($old_data),
                'remarks' => $remarks,
                'ip_address' => $request->ip(),
                'app_serial' => $family_data['family']['app_serial'],
                'family_serial' => null,
                'family_id' => $familyId,
                'member_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            $isLogSaved = DB::connection($this->connWrite)
                ->table('dbt_apy.accept_reject_info')
                ->insert($logRows);

            if ($is_saved && $isLogSaved) {
                DB::connection($this->connWrite)->commit();

                return redirect()
                    ->route('annapurna-yojana.details', ['family_id' => $familyId, 'type' => 'verifier'])
                    ->with('success', 'Family Application Accepted. Family ID: ' . ($family_data['family']['app_serial'] ?? $familyId));
            } else {
                DB::connection($this->connWrite)->rollBack();

                return back()->with('error', 'Failed to accept family application.')->withInput();
            }
        } catch (\Exception $e) {
            DB::connection($this->connWrite)->rollBack();

            return back()->with('error', 'Failed to accept family application: ' . $e->getMessage())->withInput();
        }
    }

    public function heldupFamily(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'family_id' => 'required|string',
            'lgd_district_code' => 'nullable|string',
            'remarks' => 'required|string|min:15|max:1000',
        ], [
            'remarks.min' => 'Enter Valid Remarks. Minimum 15 Characters',
        ]);

        if ($validator->fails()) {
            return back()->with('error', $validator->errors()->first())->withInput();
        }

        $familyId = $request->input('family_id');
        $remarks = $request->input('remarks');

        // [$distCode, $localBodyCode] = $this->resolveLgdCodes();
        $family_data = $this->snapshotFamilyData($familyId);

        if (empty($family_data['family'])) {
            return back()->with('error', 'Application not found.');
        }
        // $lgdDistrictCode = $family_data['family']['lgd_district_code'];

        $isStateValid = GlobalUpdateCheckHelper::checkingExistingStateFamily(
            $this->connRead,
            $familyId,
            null,
            [13, 15],
            $this->distCode,
            $this->localBodyCode
        );
        if (!$isStateValid) {
            return back()->with('error', 'Application is not available for verification');
        }


        DB::connection($this->connWrite)->beginTransaction();
        try {
            $old_data = [
                'next_level_role_id' => $family_data['family']['next_level_role_id'],
                'application_status' => $family_data['family']['application_status'],
            ];

            $familyUpdate = [
                'application_status' => 'HELDUP_V',
                'next_level_role_id' => 17,
                'verification_remarks' => $remarks
            ];

            $familyQuery = DB::connection($this->connWrite)
                ->table('dbt_apy.families')
                ->where('lgd_district_code', $this->distCode)
                ->where('created_by_dist_code', $this->distCode)
                ->where('created_by_local_body_code', $this->localBodyCode)
                ->where('id', $familyId)
                ->where('is_deleted', false);
            $is_saved = $familyQuery->update($familyUpdate);

            $memberUpdate = [
                'application_status' => 'HELDUP_V',
                'next_level_role_id' => 17,
                'verification_remarks' => $remarks
            ];
            $memberQuery = DB::connection($this->connWrite)
                ->table('dbt_apy.family_members')
                ->where('lgd_district_code', $this->distCode)
                ->where('created_by_dist_code', $this->distCode)
                ->where('created_by_local_body_code', $this->localBodyCode)
                ->where('family_id', $familyId)
                ->where('is_deleted', false);
            $memberQuery->update($memberUpdate);

            // Log per-member rows for batch member update
            $affectedMembersQuery = DB::connection($this->connRead)
                ->table('dbt_apy.family_members')
                ->where('lgd_district_code', $this->distCode)
                ->where('created_by_dist_code', $this->distCode)
                ->where('created_by_local_body_code', $this->localBodyCode)
                ->where('family_id', $familyId)
                ->where('is_deleted', false);

            $affectedMembers = $affectedMembersQuery
                ->select('id', 'family_serial', 'lgd_district_code')
                ->get();

            $logRows = [];
            foreach ($affectedMembers as $affectedMember) {
                $logRows[] = [
                    'tmp_application_id' => $family_data['family']['tmp_application_id'] ?? null,
                    'lgd_district_code' => $affectedMember->lgd_district_code ?? $family_data['family']['lgd_district_code'] ?? null,
                    'created_by_dist_code' => $this->distCode,
                    'created_by_local_body_code' => $this->localBodyCode,
                    'op_type' => 'HELDUP_V',
                    'user_id' => Auth::id(),
                    // 'new_data' => json_encode($memberUpdate),
                    // 'old_data' => json_encode($old_data),
                    'remarks' => $remarks,
                    'ip_address' => $request->ip(),
                    'app_serial' => $family_data['family']['app_serial'],
                    'family_serial' => $affectedMember->family_serial,
                    'family_id' => $familyId,
                    'member_id' => $affectedMember->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            // Log family-level row
            $logRows[] = [
                'tmp_application_id' => $family_data['family']['tmp_application_id'] ?? null,
                'lgd_district_code' => $family_data['family']['lgd_district_code'] ?? null,
                'created_by_dist_code' => $this->distCode,
                'created_by_local_body_code' => $this->localBodyCode,
                'op_type' => 'HELDUP_V',
                'user_id' => Auth::id(),
                // 'new_data' => json_encode($familyUpdate),
                // 'old_data' => json_encode($old_data),
                'remarks' => $remarks,
                'ip_address' => $request->ip(),
                'app_serial' => $family_data['family']['app_serial'],
                'family_serial' => null,
                'family_id' => $familyId,
                'member_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            $isLogSaved = DB::connection($this->connWrite)
                ->table('dbt_apy.accept_reject_info')
                ->insert($logRows);

            if ($is_saved && $isLogSaved) {
                DB::connection($this->connWrite)->commit();
                return redirect()
                    ->route('annapurna-yojana-verification')
                    ->with('success', 'Family Application Heldup. Family ID: ' . ($family_data['family']['app_serial'] ?? $familyId));
            } else {
                DB::connection($this->connWrite)->rollBack();
                return back()->with('error', 'Failed to heldup family application.')->withInput();
            }
        } catch (\Exception $e) {
            DB::connection($this->connWrite)->rollBack();
            return back()->with('error', 'Failed to heldup family application: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Confirm Verification of Accepted Family Application (Verifier End)
     *
     * Saves all drafted member actions in a transaction and promotes the family.
     */
    public function confirmVerification(Request $request)
    {
        // dd($request->all());
        $validator = Validator::make($request->all(), [
            'family_id' => 'required|string',
            'decisions' => 'required|string', // JSON string from Alpine.js
        ]);

        if ($validator->fails()) {
            return back()->with('error', $validator->errors()->first())->withInput();
        }

        $familyId = $request->input('family_id');
        $decisions = json_decode($request->input('decisions'), true);

        if (!is_array($decisions)) {
            return back()->with('error', 'Invalid decisions data.');
        }

        // [$distCode, $localBodyCode] = $this->resolveLgdCodes();

        $family_data = $this->snapshotFamilyData($familyId);
        if (empty($family_data['family'])) {
            return back()->with('error', 'Family application not found.');
        }

        // Derive eligible member IDs directly from the decisions payload sent by the frontend.
        // The frontend already applies all eligibility filters (gender=F, age 25-60,
        // applying_for_annapurna_bhandar=true, next_level_role_id=18) when building the map.
        $eligibleIds = array_keys($decisions);

        if (empty($eligibleIds)) {
            return back()->with('error', 'No eligible members found in the submitted decisions.');
        }

        foreach ($eligibleIds as $member_id) {
            $isStateValid = GlobalUpdateCheckHelper::checkingExistingStateMembers(
                $this->connRead,
                $familyId,
                $member_id,
                18,
                $this->distCode,
                $this->localBodyCode
            );
            if (!$isStateValid) {
                return back()->with('error', 'Application is not available for verification');
            }
        }

        // Validate op_type and reject_revert_cause_id for every decision key
        foreach ($eligibleIds as $eid) {
            $opType = $decisions[$eid]['op_type'] ?? '';
            if (!in_array($opType, ['Verify', 'Reject', 'Revert'])) {
                return back()->with('error', 'Invalid operation type provided for one or more members.');
            }
            if (in_array($opType, ['Reject', 'Revert']) && empty($decisions[$eid]['reject_revert_cause_id'])) {
                return back()->with('error', 'Reject/Revert cause is required for the selected operation.');
            }
        }

        // Check if any decision is a revert — scan $decisions directly (faster, no member loop)
        $hasRevert = collect($decisions)->contains(fn($d) => ($d['op_type'] ?? '') === 'Revert');

        // Fetch snapshot data (family_serial, lgd_district_code, current status) for the
        // members — used for audit log rows.
        $membersQuery = DB::connection($this->connRead)
            ->table('dbt_apy.family_members')
            ->where('lgd_district_code', $this->distCode)
            ->where('created_by_dist_code', $this->distCode)
            ->where('created_by_local_body_code', $this->localBodyCode)
            ->where('family_id', $familyId)
            ->where('next_level_role_id', 18)
            ->where('is_deleted', false);
        if (!$hasRevert) {
            $membersQuery->whereIn('id', $eligibleIds);
        }
        $targetMembers = $membersQuery
            ->select('id', 'family_id', 'family_serial', 'next_level_role_id', 'application_status', 'created_by_dist_code', 'lgd_district_code')
            ->get()
            ->keyBy('id');  // keyed by member UUID for O(1) lookup in loops

        // If not reverting, we expect at least some of our eligibleIds to be found
        if (!$hasRevert && $targetMembers->isEmpty()) {
            return back()->with('error', 'No matching members found for the submitted decisions.');
        }
        // If reverting, we still expect at least one member to exist
        if ($hasRevert && $targetMembers->isEmpty()) {
            return back()->with('error', 'No members found in this family.');
        }

        DB::connection($this->connWrite)->beginTransaction();
        try {
            if ($hasRevert) {
                // return redirect()->route('dashboard')->with('error', 'Revert Funationality is Not Available Currently !!');
                $createMode = strtolower($family_data['family']['create_mode'] ?? '');
                $revertRoleId = ($createMode === 'c') ? 6 : 8;

                // Revert all members
                $memberUpdate = [
                    'next_level_role_id' => $revertRoleId,
                    'application_status' => 'REVERTED',
                    'verification_datetime' => now(),
                    'detail_status' => 99
                ];
                DB::connection($this->connWrite)
                    ->table('dbt_apy.family_members')
                    ->where('lgd_district_code', $this->distCode)
                    ->where('created_by_dist_code', $this->distCode)
                    ->where('created_by_local_body_code', $this->localBodyCode)
                    ->where('family_id', $familyId)
                    ->where('next_level_role_id', 18)
                    ->where('is_deleted', false)
                    ->update($memberUpdate);

                // Log all members
                $revertLogRows = [];
                foreach ($targetMembers as $member) {
                    $eid = $member->id;
                    $rejectRevertCauseId = $decisions[$eid]['reject_revert_cause_id'] ?? null;
                    if ($rejectRevertCauseId === 'REO') {
                        $remarks = $decisions[$eid]['remarks'] ?? 'Reverted via batch verification';
                    } else {
                        $remarks = config("enquiry_reasons.revert.{$rejectRevertCauseId}") ?? 'Reverted via batch verification';
                    }

                    $revertLogRows[] = [
                        'tmp_application_id' => $family_data['family']['tmp_application_id'] ?? null,
                        'lgd_district_code' => $member->lgd_district_code ?? null,
                        'created_by_dist_code' => $this->distCode,
                        'created_by_local_body_code' => $this->localBodyCode,
                        'op_type' => 'REVERT',
                        'user_id' => Auth::id(),
                        // 'new_data' => json_encode($memberUpdate),
                        // 'old_data' => json_encode($old_data),
                        'reject_revert_cause_id' => $rejectRevertCauseId,
                        'remarks' => $remarks,
                        'ip_address' => $request->ip(),
                        'app_serial' => $family_data['family']['app_serial'] ?? null,
                        'family_serial' => $member->family_serial ?? null,
                        'family_id' => $familyId,
                        'member_id' => $eid,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }

                // Update family
                $familyUpdate = [
                    'application_status' => 'REVERTED',
                    'next_level_role_id' => $revertRoleId,
                    'verification_datetime' => now(),
                    'detail_status' => 99
                ];
                $familyQuery = DB::connection($this->connWrite)
                    ->table('dbt_apy.families')
                    ->where('lgd_district_code', $this->distCode)
                    ->where('created_by_dist_code', $this->distCode)
                    ->where('created_by_local_body_code', $this->localBodyCode)
                    ->where('id', $familyId)
                    ->where('next_level_role_id', 18);

                $familyQuery->update($familyUpdate);

                // Log family Revert
                $revertLogRows[] = [
                    'tmp_application_id' => $family_data['family']['tmp_application_id'] ?? null,
                    'lgd_district_code' => $family_data['family']['lgd_district_code'] ?? null,
                    'created_by_dist_code' => $this->distCode,
                    'created_by_local_body_code' => $this->localBodyCode,
                    'op_type' => 'REVERT_FAMILY',
                    'user_id' => Auth::id(),
                    // 'new_data' => json_encode($memberUpdate),
                    // 'old_data' => json_encode($old_data),
                    'reject_revert_cause_id' => null,
                    'remarks' => 'Family reverted to Operator because one or more members were reverted.',
                    'ip_address' => $request->ip(),
                    'app_serial' => $family_data['family']['app_serial'] ?? null,
                    'family_serial' => null,
                    'family_id' => $familyId,
                    'member_id' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                DB::connection($this->connWrite)
                    ->table('dbt_apy.accept_reject_info')
                    ->insert($revertLogRows);
            } else {
                // No reverts. Process each member as Verify or Reject.
                $hasVerified = false;
                $batchLogRows = [];
                foreach ($targetMembers as $member) {
                    $eid = $member->id;
                    $mDecision = $decisions[$eid];
                    $opType = $mDecision['op_type'];
                    $rejectRevertCauseId = $mDecision['reject_revert_cause_id'] ?? null;

                    if ($opType === 'Verify') {
                        $remarks = $mDecision['remarks'] ?? null;
                    } elseif ($opType === 'Reject') {
                        if ($rejectRevertCauseId === 'RJO') {
                            $remarks = $mDecision['remarks'] ?? null;
                        } else {
                            $remarks = config("enquiry_reasons.reject.{$rejectRevertCauseId}") ?? 'Rejected via batch verification';
                        }
                    } else {
                        $remarks = $mDecision['remarks'] ?? null;
                    }

                    $old_data = [
                        'next_level_role_id' => $member->next_level_role_id,
                        'application_status' => $member->application_status,
                    ];

                    if ($opType === 'Verify') {
                        $notInAsdd = filter_var($mDecision['not_in_asdd'] ?? false, FILTER_VALIDATE_BOOLEAN);
                        $appealTribunal = $mDecision['appeal_tribunal'] ?? null;
                        if ($notInAsdd == TRUE && empty($appealTribunal)) {
                            DB::connection($this->connWrite)->rollBack();
                            return back()->with('error', 'Verification Confirmation is Required to Proceed Verification')->withInput();
                        }

                        $new_data = [
                            'next_level_role_id' => 20,
                            'application_status' => 'VERIFIED',
                            'verification_datetime' => now(),
                            'verified_by' => Auth::id(),
                            'not_in_asdd' => $notInAsdd,
                            'appeal_tribunal' => $appealTribunal,
                        ];
                        $logOpType = 'VERIFY';
                        $hasVerified = true;
                    } elseif ($opType === 'Reject') {
                        $new_data = [
                            'next_level_role_id' => -101,
                            'application_status' => 'REJECTED',
                            'verification_datetime' => now(),
                        ];
                        $logOpType = 'REJECT';
                    } else {
                        throw new \Exception("Invalid decision operation type: {$opType}");
                    }

                    DB::connection($this->connWrite)
                        ->table('dbt_apy.family_members')
                        ->where('lgd_district_code', $this->distCode)
                        ->where('created_by_dist_code', $this->distCode)
                        ->where('created_by_local_body_code', $this->localBodyCode)
                        ->where('is_deleted', false)
                        ->where('id', $eid)
                        ->where('family_id', $familyId)
                        ->where('next_level_role_id', 18)
                        ->update($new_data);

                    // Create log
                    DB::connection($this->connWrite)
                        ->table('dbt_apy.accept_reject_info')
                        ->insert([
                            [
                                'tmp_application_id' => $family_data['family']['tmp_application_id'] ?? null,
                                'lgd_district_code' => $member->lgd_district_code ?? null,
                                'created_by_dist_code' => $this->distCode,
                                'created_by_local_body_code' => $this->localBodyCode,
                                'op_type' => $logOpType,
                                'user_id' => Auth::id(),
                                // 'new_data' => json_encode($new_data),
                                // 'old_data' => json_encode($old_data),
                                'reject_revert_cause_id' => $rejectRevertCauseId,
                                'remarks' => $remarks,
                                'ip_address' => $request->ip(),
                                'app_serial' => $family_data['family']['app_serial'] ?? null,
                                'family_serial' => $member->family_serial ?? null,
                                'family_id' => $familyId,
                                'member_id' => $eid,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]
                        ]);
                }

                // Family record is not updated when processing members to keep family state intact
            }

            DB::connection($this->connWrite)->commit();

            return redirect()
                ->route('annapurna-yojana-verification')
                ->with('success', 'Verification completed successfully for Family ID: ' . ($family_data['family']['app_serial'] ?? $familyId));
        } catch (\Exception $e) {
            DB::connection($this->connWrite)->rollBack();

            return back()->with('error', 'Failed to confirm verification: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Reject Family Application (Verifier End)
     *
     * f.next_level_role_id  => -100
     * f.application_status  => 'REJECTED'
     * fm.next_level_role_id => -100  (for eligible members)
     * fm.application_status => 'REJECTED'
     */
    public function rejectFamily(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'family_id' => 'required|string',
            'lgd_district_code' => 'nullable|string',
            'reject_revert_cause_id' => 'required|string',
            'remarks' => 'required_if:reject_revert_cause_id,RJO|nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return back()->with('error', $validator->errors()->first())->withInput();
        }

        $familyId = $request->input('family_id');
        $lgdDistrictCode = $request->input('lgd_district_code');
        $rejectRevertCauseId = $request->input('reject_revert_cause_id');
        $remarks = $rejectRevertCauseId === 'RJO' ? $request->input('remarks') : config("enquiry_reasons.reject.{$rejectRevertCauseId}");

        // [$distCode, $localBodyCode] = $this->resolveLgdCodes();
        $family_data = $this->snapshotFamilyData($familyId);

        if (empty($family_data['family'])) {
            return back()->with('error', 'Application not found.');
        }
        $isStateValid = GlobalUpdateCheckHelper::checkingExistingStateFamily(
            $this->connRead,
            $familyId,
            null,
            [13, 15],
            $this->distCode,
            $this->localBodyCode
        );
        if (!$isStateValid) {
            return back()->with('error', 'Application is not available for verification');
        }

        // $lgdDistrictCode = $family_data['family']['lgd_district_code'];

        DB::connection($this->connWrite)->beginTransaction();
        try {
            $old_data = [
                'next_level_role_id' => $family_data['family']['next_level_role_id'],
                'application_status' => $family_data['family']['application_status'],
            ];

            // Reject family record
            $familyUpdate = [
                'next_level_role_id' => -100,
                'application_status' => 'REJECTED',
                'verification_datetime' => now(),
            ];

            $familyQuery = DB::connection($this->connWrite)
                ->table('dbt_apy.families')
                ->where('lgd_district_code', $this->distCode)
                ->where('created_by_dist_code', $this->distCode)
                ->where('created_by_local_body_code', $this->localBodyCode)
                ->where('is_deleted', false)
                ->where('id', $familyId);
            $familyQuery->update($familyUpdate);

            // Reject all family members too
            $memberUpdate = [
                'next_level_role_id' => -100,
                'application_status' => 'REJECTED',
                'verification_datetime' => now(),
            ];

            $memberQuery = DB::connection($this->connWrite)
                ->table('dbt_apy.family_members')
                ->where('lgd_district_code', $this->distCode)
                ->where('created_by_dist_code', $this->distCode)
                ->where('created_by_local_body_code', $this->localBodyCode)
                ->where('is_deleted', false)
                ->where('family_id', $familyId);
            $memberQuery->update($memberUpdate);

            // Log per-member rows for batch member update
            $affectedMembersQuery = DB::connection($this->connRead)
                ->table('dbt_apy.family_members')
                ->where('lgd_district_code', $this->distCode)
                ->where('created_by_dist_code', $this->distCode)
                ->where('created_by_local_body_code', $this->localBodyCode)
                ->where('is_deleted', false)
                ->where('family_id', $familyId);

            $affectedMembers = $affectedMembersQuery
                ->select('id', 'family_serial', 'lgd_district_code')
                ->get();

            $rejectLogRows = [];
            foreach ($affectedMembers as $affectedMember) {
                $rejectLogRows[] = [
                    'tmp_application_id' => $family_data['family']['tmp_application_id'] ?? null,
                    'lgd_district_code' => $affectedMember->lgd_district_code ?? $family_data['family']['lgd_district_code'] ?? null,
                    'created_by_dist_code' => $this->distCode,
                    'created_by_local_body_code' => $this->localBodyCode,
                    'op_type' => 'REJECT_FAMILY',
                    'user_id' => Auth::id(),
                    // 'new_data' => json_encode($memberUpdate),
                    // 'old_data' => json_encode($old_data),
                    'reject_revert_cause_id' => $rejectRevertCauseId,
                    'remarks' => $remarks,
                    'ip_address' => $request->ip(),
                    'app_serial' => $family_data['family']['app_serial'],
                    'family_serial' => $affectedMember->family_serial,
                    'family_id' => $familyId,
                    'member_id' => $affectedMember->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            $isLogSaved = !empty($rejectLogRows)
                ? DB::connection($this->connWrite)->table('dbt_apy.accept_reject_info')->insert($rejectLogRows)
                : false;

            if ($isLogSaved) {
                DB::connection($this->connWrite)->commit();

                return redirect()
                    ->route('annapurna-yojana-verification')
                    ->with('success', 'Family Application Rejected. Family ID: ' . ($family_data['family']['app_serial'] ?? $familyId));
            } else {
                DB::connection($this->connWrite)->rollBack();

                return back()->with('error', 'Failed to reject family application.')->withInput();
            }
        } catch (\Exception $e) {
            DB::connection($this->connWrite)->rollBack();

            return back()->with('error', 'Failed to reject family application: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Revert Family Application (Verifier End)
     *
     * f.next_level_role_id => 10
     * f.application_status => 'REVERTED'
     */
    public function revertFamily(Request $request)
    {
        // return redirect()->route('dashboard')->with('error', 'Revert Funationality is Not Available Currently !!');
        $validator = Validator::make($request->all(), [
            'family_id' => 'required|string',
            'lgd_district_code' => 'nullable|string',
            'reject_revert_cause_id' => 'required|string',
            'remarks' => 'required_if:reject_revert_cause_id,REO|nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return back()->with('error', $validator->errors()->first())->withInput();
        }

        $familyId = $request->input('family_id');
        $lgdDistrictCode = $request->input('lgd_district_code');
        $rejectRevertCauseId = $request->input('reject_revert_cause_id');
        $remarks = $rejectRevertCauseId === 'REO' ? $request->input('remarks') : config("enquiry_reasons.revert.{$rejectRevertCauseId}");

        // [$distCode, $localBodyCode] = $this->resolveLgdCodes();
        $family_data = $this->snapshotFamilyData($familyId);

        if (empty($family_data['family'])) {
            return back()->with('error', 'Application not found.');
        }
        $isStateValid = GlobalUpdateCheckHelper::checkingExistingStateFamily(
            $this->connRead,
            $familyId,
            null,
            [13, 15],
            $this->distCode,
            $this->localBodyCode
        );
        if (!$isStateValid) {
            return back()->with('error', 'Application is not available for verification');
        }
        // $lgdDistrictCode = $family_data['family']['lgd_district_code'];

        DB::connection($this->connWrite)->beginTransaction();
        try {
            $old_data = [
                'next_level_role_id' => $family_data['family']['next_level_role_id'],
                'application_status' => $family_data['family']['application_status'],
            ];

            $createMode = strtolower($family_data['family']['create_mode'] ?? '');
            $revertRoleId = ($createMode === 'c') ? 6 : 8;

            $familyUpdate = [
                'next_level_role_id' => $revertRoleId,
                'application_status' => 'REVERTED',
                'verification_datetime' => now(),
                'detail_status' => 99
            ];

            $familyQuery = DB::connection($this->connWrite)
                ->table('dbt_apy.families')
                ->where('lgd_district_code', $this->distCode)
                ->where('created_by_dist_code', $this->distCode)
                ->where('created_by_local_body_code', $this->localBodyCode)
                ->where('is_deleted', false)
                ->where('id', $familyId);
            $is_saved = $familyQuery->update($familyUpdate);

            $memberUpdate = [
                'next_level_role_id' => $revertRoleId,
                'application_status' => 'REVERTED',
                'verification_datetime' => now(),
                'detail_status' => 99
            ];
            $memberQuery = DB::connection($this->connWrite)
                ->table('dbt_apy.family_members')
                ->where('lgd_district_code', $this->distCode)
                ->where('created_by_dist_code', $this->distCode)
                ->where('created_by_local_body_code', $this->localBodyCode)
                ->where('is_deleted', false)
                ->where('family_id', $familyId);
            $memberQuery->update($memberUpdate);

            // Log per-member rows for batch member update
            $affectedMembersQuery = DB::connection($this->connRead)
                ->table('dbt_apy.family_members')
                ->where('lgd_district_code', $this->distCode)
                ->where('created_by_dist_code', $this->distCode)
                ->where('created_by_local_body_code', $this->localBodyCode)
                ->where('is_deleted', false)
                ->where('family_id', $familyId);
            $affectedMembers = $affectedMembersQuery
                ->select('id', 'family_serial', 'lgd_district_code')
                ->get();

            $revertFamilyLogRows = [];
            foreach ($affectedMembers as $affectedMember) {
                $revertFamilyLogRows[] = [
                    'tmp_application_id' => $family_data['family']['tmp_application_id'] ?? null,
                    'lgd_district_code' => $affectedMember->lgd_district_code ?? $family_data['family']['lgd_district_code'] ?? null,
                    'created_by_dist_code' => $this->distCode,
                    'created_by_local_body_code' => $this->localBodyCode,
                    'op_type' => 'REVERT_FAMILY',
                    'user_id' => Auth::id(),
                    // 'new_data' => json_encode($memberUpdate),
                    // 'old_data' => json_encode($old_data),
                    'reject_revert_cause_id' => $rejectRevertCauseId,
                    'remarks' => $remarks,
                    'ip_address' => $request->ip(),
                    'app_serial' => $family_data['family']['app_serial'],
                    'family_serial' => $affectedMember->family_serial,
                    'family_id' => $familyId,
                    'member_id' => $affectedMember->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            // Log family-level row
            $revertFamilyLogRows[] = [
                'tmp_application_id' => $family_data['family']['tmp_application_id'] ?? null,
                'lgd_district_code' => $family_data['family']['lgd_district_code'] ?? null,
                'created_by_dist_code' => $this->distCode,
                'created_by_local_body_code' => $this->localBodyCode,
                'op_type' => 'REVERT_FAMILY',
                'user_id' => Auth::id(),
                // 'new_data' => json_encode($familyUpdate),
                // 'old_data' => json_encode($old_data),
                'reject_revert_cause_id' => $rejectRevertCauseId,
                'remarks' => $remarks,
                'ip_address' => $request->ip(),
                'app_serial' => $family_data['family']['app_serial'],
                'family_serial' => null,
                'family_id' => $familyId,
                'member_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            $isLogSaved = DB::connection($this->connWrite)
                ->table('dbt_apy.accept_reject_info')
                ->insert($revertFamilyLogRows);

            if ($is_saved && $isLogSaved) {
                DB::connection($this->connWrite)->commit();

                return redirect()
                    ->route('annapurna-yojana-verification')
                    ->with('success', 'Family Application Reverted to Operator. Family ID: ' . ($family_data['family']['app_serial'] ?? $familyId));
            } else {
                DB::connection($this->connWrite)->rollBack();

                return back()->with('error', 'Failed to revert family application.')->withInput();
            }
        } catch (\Exception $e) {
            DB::connection($this->connWrite)->rollBack();

            return back()->with('error', 'Failed to revert family application: ' . $e->getMessage())->withInput();
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // VERIFIER — Member-Level Actions
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Verify Member (Verifier End)
     *
     * fm.next_level_role_id => 20
     * fm.application_status => 'VERIFIED'
     * f.next_level_role_id  => 20  (family promoted to approver view)
     */
    public function verify(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'family_id' => 'required|string',
            'member_id' => 'required|string',
            'lgd_district_code' => 'required|string',
            'remarks' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return back()->with('error', $validator->errors()->first())->withInput();
        }

        $familyId = $request->input('family_id');
        $memberId = $request->input('member_id');
        $lgdDistrictCode = $request->input('lgd_district_code');
        $remarks = $request->input('remarks');

        // [$distCode, $localBodyCode] = $this->resolveLgdCodes();
        $family_data = $this->snapshotFamilyData($familyId, $memberId);

        if (empty($family_data['family'])) {
            return back()->with('error', 'Application not found.');
        }

        // $lgdDistrictCode = $family_data['family']['lgd_district_code'];

        DB::connection($this->connWrite)->beginTransaction();

        try {
            $old_data = [
                'next_level_role_id' => $family_data['member']['next_level_role_id'] ?? 10,
                'application_status' => $family_data['member']['application_status'] ?? null,
            ];

            $memberUpdate = [
                'next_level_role_id' => 20,
                'application_status' => 'VERIFIED',
                'verification_datetime' => now(),
            ];

            // Update member
            $is_saved = DB::connection($this->connWrite)
                ->table('dbt_apy.family_members')
                ->where('lgd_district_code', $this->distCode)
                ->where('created_by_dist_code', $this->distCode)
                ->where('created_by_local_body_code', $this->localBodyCode)
                ->where('is_deleted', false)
                ->where('id', $memberId)
                ->where('family_id', $familyId)
                ->update($memberUpdate);

            $isLogSaved = DB::connection($this->connWrite)
                ->table('dbt_apy.accept_reject_info')
                ->insert([
                    [
                        'tmp_application_id' => $family_data['family']['tmp_application_id'] ?? null,
                        'lgd_district_code' => $family_data['member']['lgd_district_code'] ?? null,
                        'created_by_dist_code' => $this->distCode,
                        'created_by_local_body_code' => $this->localBodyCode,
                        'op_type' => 'VERIFY',
                        'user_id' => Auth::id(),
                        // 'new_data' => json_encode($memberUpdate),
                        // 'old_data' => json_encode($old_data),
                        'remarks' => $remarks,
                        'ip_address' => $request->ip(),
                        'app_serial' => $family_data['family']['app_serial'] ?? null,
                        'family_serial' => $family_data['member']['family_serial'] ?? null,
                        'family_id' => $familyId,
                        'member_id' => $memberId,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                ]);

            if ($isLogSaved && $is_saved) {
                DB::connection($this->connWrite)->commit();

                return redirect()
                    ->route('annapurna-yojana.details', ['family_id' => $familyId, 'type' => 'verifier'])
                    ->with('success', 'Member Verified. Family ID: ' . ($family_data['family']['app_serial'] ?? '') . ' | Member ID: ' . ($family_data['member']['family_serial'] ?? ''));
            } else {
                DB::connection($this->connWrite)->rollBack();

                return back()->with('error', 'Failed to verify member.')->withInput();
            }
        } catch (\Exception $e) {
            DB::connection($this->connWrite)->rollBack();

            return back()->with('error', 'Failed to verify member: ' . $e->getMessage())->withInput();
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // APPROVER — Member-Level Actions
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Approve Member (Approver End)
     *
     * fm.application_status => 'APPROVED'
     * fm.next_level_role_id => 30
     * f.next_level_role_id  => 30
     */
    public function approve(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'family_id' => 'required|string',
            'member_id' => 'required|string',
            'remarks' => 'nullable|string|max:1000',
            'lgd_district_code' => 'required|string',
        ]);

        if ($validator->fails()) {
            return back()->with('error', $validator->errors()->first())->withInput();
        }

        // [$distCode, $localBodyCode] = $this->resolveLgdCodes();

        $familyId = $request->input('family_id');
        $memberId = $request->input('member_id');
        $remarks = $request->input('remarks');
        $family_data = $this->snapshotFamilyData($familyId, $memberId);

        if (empty($family_data['family'])) {
            return back()->with('error', 'Application not found.');
        }

        $isStateValid = GlobalUpdateCheckHelper::checkingExistingStateMembers(
            $this->connRead,
            $familyId,
            $memberId,
            20,
            $this->distCode,
            $this->localBodyCode
        );
        if (!$isStateValid) {
            return back()->with('error', 'Application not Availabe to take action.');
        }

        $lgdDistrictCode = $family_data['family']['lgd_district_code'];

        DB::connection($this->connWrite)->beginTransaction();

        try {
            $old_data = [
                'next_level_role_id' => $family_data['member']['next_level_role_id'] ?? 20,
                'application_status' => $family_data['member']['application_status'] ?? null,
            ];

            $memberUpdate = [
                'next_level_role_id' => 30,
                'application_status' => 'APPROVED',
                'approval_datetime' => now(),
                'approved_by' => Auth::id(),
            ];

            // Update member
            $is_saved = DB::connection($this->connWrite)
                ->table('dbt_apy.family_members')
                ->where('lgd_district_code', $this->distCode)
                ->where('created_by_dist_code', $this->distCode)
                ->where('is_deleted', false)
                ->where('id', $memberId)
                ->where('family_id', $familyId)
                ->update($memberUpdate);

            // // Promote family to approved level
            // DB::connection($this->connWrite)
            //     ->table('dbt_apy.families')
            //     ->where('is_deleted', false)
            //     ->where('id', $familyId)
            //     ->where('lgd_district_code', $lgdDistrictCode)
            //     ->update([
            //         'next_level_role_id' => 30,
            //         'application_status' => 'APPROVED',
            //     ]);

            $isLogSaved = DB::connection($this->connWrite)
                ->table('dbt_apy.accept_reject_info')
                ->insert([
                    [
                        'tmp_application_id' => $family_data['family']['tmp_application_id'] ?? null,
                        'lgd_district_code' => $family_data['member']['lgd_district_code'] ?? null,
                        'created_by_dist_code' => $this->distCode,
                        'created_by_local_body_code' => $this->localBodyCode,
                        'op_type' => 'APPROVE',
                        'user_id' => Auth::id(),
                        // 'new_data' => json_encode($memberUpdate),
                        // 'old_data' => json_encode($old_data),
                        'remarks' => $remarks,
                        'ip_address' => $request->ip(),
                        'app_serial' => $family_data['family']['app_serial'] ?? null,
                        'family_serial' => $family_data['member']['family_serial'] ?? null,
                        'family_id' => $familyId,
                        'member_id' => $memberId,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                ]);

            if ($isLogSaved && $is_saved) {
                DB::connection($this->connWrite)->commit();

                return redirect()
                    ->route('annapurna-yojana-approval')
                    ->with('success', 'Member Approved. Family ID: ' . ($family_data['family']['app_serial'] ?? '') . ' | Member ID: ' . ($family_data['member']['family_serial'] ?? ''));
            } else {
                DB::connection($this->connWrite)->rollBack();

                return back()->with('error', 'Failed to approve member.')->withInput();
            }
        } catch (\Exception $e) {
            DB::connection($this->connWrite)->rollBack();

            return back()->with('error', 'Failed to approve member: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Revert Member
     *
     * Verifier End:
     *   fm.next_level_role_id => 7
     *   fm.application_status => 'REVERTED'
     *
     * Approver End (current member role = 20):
     *   fm.next_level_role_id => 7
     *   fm.application_status => 'REVERTED'
     */
    public function revert(Request $request)
    {
        // return redirect()->route('dashboard')->with('error', 'Revert Funationality is Not Available Currently !!');

        $validator = Validator::make($request->all(), [
            'family_id' => 'required|string',
            'member_id' => 'nullable|string',
            'reject_revert_cause_id' => 'required|string',
            'remarks' => 'required_if:reject_revert_cause_id,REO|nullable|string|max:1000',
            'lgd_district_code' => 'required|string',
        ]);

        if ($validator->fails()) {
            return back()->with('error', $validator->errors()->first())->withInput();
        }

        $familyId = $request->input('family_id');
        $memberId = $request->input('member_id');
        $rejectRevertCauseId = $request->input('reject_revert_cause_id');
        $remarks = $rejectRevertCauseId === 'REO' ? $request->input('remarks') : config("enquiry_reasons.revert.{$rejectRevertCauseId}");
        [$distCode, $localBodyCode] = $this->resolveLgdCodes();
        $family_data = $this->snapshotFamilyData($familyId, $memberId);
        $currentRoleId = (int) ($family_data['member']['next_level_role_id'] ?? 10);
        $lgdDistrictCode = $family_data['family']['lgd_district_code'];

        if (empty($family_data['family'])) {
            return back()->with('error', 'Application not found.');
        }


        DB::connection($this->connWrite)->beginTransaction();

        try {
            $old_data = [
                'next_level_role_id' => $currentRoleId,
                'application_status' => $family_data['member']['application_status'] ?? null,
            ];

            $createMode = strtolower($family_data['family']['create_mode'] ?? '');

            // Approver revert: member role 20 → revert whole family+members back to operator/citizen
            // Verifier revert: member back to operator/citizen
            if ($currentRoleId === 20) {
                // Approver reverting a verified member back to operator/citizen
                $revertRoleId = ($createMode === 'c') ? 4 : 9;
                $new_data = [
                    'next_level_role_id' => $revertRoleId,
                    'application_status' => 'REVERTED',
                    'approval_datetime' => now(),
                    'detail_status' => 99
                ];
                $successRoute = 'annapurna-yojana-approval';
                $successMsg = 'Member and Family reverted. Family ID: ' . ($family_data['family']['app_serial'] ?? '') . ' | Member ID: ' . ($family_data['member']['family_serial'] ?? '');

                // Revert all members
                DB::connection($this->connWrite)
                    ->table('dbt_apy.family_members')
                    ->where('lgd_district_code', $this->distCode)
                    ->where('created_by_dist_code', $this->distCode)
                    ->where('is_deleted', false)
                    ->where('family_id', $familyId)
                    ->update($new_data);

                // Revert family
                DB::connection($this->connWrite)
                    ->table('dbt_apy.families')
                    ->where('lgd_district_code', $this->distCode)
                    ->where('created_by_dist_code', $this->distCode)
                    ->where('is_deleted', false)
                    ->where('id', $familyId)
                    ->update([
                        'next_level_role_id' => $revertRoleId,
                        'application_status' => 'REVERTED',
                        'approval_datetime' => now(),
                        'detail_status' => 99
                    ]);
                $is_saved = true;
            } else {
                // Verifier reverting member back to operator/citizen
                $revertRoleId = ($createMode === 'c') ? 6 : 8;
                $new_data = [
                    'next_level_role_id' => $revertRoleId,
                    'application_status' => 'REVERTED',
                    'verification_datetime' => now(),
                    'detail_status' => 99
                ];
                $successRoute = 'annapurna-yojana-verification';
                $successMsg = 'Member and Family reverted. Family ID: ' . ($family_data['family']['app_serial'] ?? '') . ' | Member ID: ' . ($family_data['member']['family_serial'] ?? '');

                // Update all members
                DB::connection($this->connWrite)
                    ->table('dbt_apy.family_members')
                    ->where('lgd_district_code', $this->distCode)
                    ->where('created_by_dist_code', $this->distCode)
                    ->where('is_deleted', false)
                    ->where('family_id', $familyId)
                    ->update($new_data);

                // Update family
                $is_saved = DB::connection($this->connWrite)
                    ->table('dbt_apy.families')
                    ->where('lgd_district_code', $this->distCode)
                    ->where('created_by_dist_code', $this->distCode)
                    ->where('is_deleted', false)
                    ->where('id', $familyId)
                    ->update([
                        'next_level_role_id' => $revertRoleId,
                        'application_status' => 'REVERTED',
                        'verification_datetime' => now(),
                        'detail_status' => 99
                    ]);
            }

            $affectedMembersQuery = DB::connection($this->connRead)
                ->table('dbt_apy.family_members')
                ->where('lgd_district_code', $this->distCode)
                ->where('created_by_dist_code', $this->distCode)
                ->where('family_id', $familyId)
                ->where('is_deleted', false);
            $affectedMembers = $affectedMembersQuery
                ->select('id', 'family_serial', 'lgd_district_code')
                ->get();

            $revertMemberLogRows = [];
            foreach ($affectedMembers as $affectedMember) {
                $revertMemberLogRows[] = [
                    'tmp_application_id' => $family_data['family']['tmp_application_id'] ?? null,
                    'lgd_district_code' => $affectedMember->lgd_district_code ?? $family_data['family']['lgd_district_code'] ?? null,
                    'created_by_dist_code' => $this->distCode,
                    'created_by_local_body_code' => $this->localBodyCode,
                    'op_type' => 'REVERT',
                    'user_id' => Auth::id(),
                    // 'new_data' => json_encode($new_data),
                    // 'old_data' => json_encode($old_data),
                    'reject_revert_cause_id' => $rejectRevertCauseId,
                    'remarks' => $remarks,
                    'ip_address' => $request->ip(),
                    'app_serial' => $family_data['family']['app_serial'] ?? null,
                    'family_serial' => $affectedMember->family_serial,
                    'family_id' => $familyId,
                    'member_id' => $affectedMember->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            // Log family-level revert row
            $revertMemberLogRows[] = [
                'tmp_application_id' => $family_data['family']['tmp_application_id'] ?? null,
                'lgd_district_code' => $family_data['family']['lgd_district_code'] ?? null,
                'created_by_dist_code' => $this->distCode,
                'created_by_local_body_code' => $this->localBodyCode,
                'op_type' => 'REVERT',
                'user_id' => Auth::id(),
                // 'new_data' => json_encode($new_data),
                // 'old_data' => json_encode($old_data),
                'reject_revert_cause_id' => $rejectRevertCauseId,
                'remarks' => $remarks,
                'ip_address' => $request->ip(),
                'app_serial' => $family_data['family']['app_serial'] ?? null,
                'family_serial' => null,
                'family_id' => $familyId,
                'member_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            $is_logSaved = DB::connection($this->connWrite)
                ->table('dbt_apy.accept_reject_info')
                ->insert($revertMemberLogRows);

            if ($is_saved && $is_logSaved) {
                DB::connection($this->connWrite)->commit();
                $type = ($currentRoleId === 20) ? 'approver' : 'verifier';
                $redirectRoute = ($type === 'approver') ? 'annapurna-yojana-approval' : 'annapurna-yojana.details';
                $redirectParams = ($type === 'approver') ? [] : ['family_id' => $familyId, 'type' => $type];

                return redirect()
                    ->route($redirectRoute, $redirectParams)
                    ->with('success', $successMsg);
            } else {
                DB::connection($this->connWrite)->rollBack();

                return back()->with('error', 'Failed to revert member.')->withInput();
            }
        } catch (\Exception $e) {
            DB::connection($this->connWrite)->rollBack();

            return back()->with('error', 'Failed to revert member: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Reject Member
     *
     * Verifier End:
     *   fm.next_level_role_id => -101
     *   fm.application_status => 'REJECTED'
     *
     * Approver End (current member role = 20):
     *   fm.next_level_role_id => -102
     *   fm.application_status => 'REJECTED'
     */
    public function reject(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'family_id' => 'required|string',
            'member_id' => 'nullable|string',
            'reject_revert_cause_id' => 'required|string',
            'remarks' => 'required_if:reject_revert_cause_id,RJO|nullable|string|max:1000',
            'lgd_district_code' => 'required|string',
        ]);

        if ($validator->fails()) {
            return back()->with('error', $validator->errors()->first())->withInput();
        }

        $familyId = $request->input('family_id');
        $memberId = $request->input('member_id');
        $rejectRevertCauseId = $request->input('reject_revert_cause_id');
        $remarks = $rejectRevertCauseId === 'RJO' ? $request->input('remarks') : config("enquiry_reasons.reject.{$rejectRevertCauseId}");

        // [$distCode, $localBodyCode] = $this->resolveLgdCodes();
        $family_data = $this->snapshotFamilyData($familyId, $memberId);
        $currentRoleId = (int) ($family_data['member']['next_level_role_id'] ?? 10);
        $lgdDistrictCode = $family_data['family']['lgd_district_code'];

        if (empty($family_data['family'])) {
            return back()->with('error', 'Application not found.');
        }
        $isStateValid = GlobalUpdateCheckHelper::checkingExistingStateMembers(
            $this->connRead,
            $familyId,
            $memberId,
            [20, 18],
            $this->distCode,
            $this->localBodyCode
        );
        if (!$isStateValid) {
            return back()->with('error', 'Application not Availabe to take action.');
        }

        DB::connection($this->connWrite)->beginTransaction();

        try {
            $old_data = [
                'next_level_role_id' => $currentRoleId,
                'application_status' => $family_data['member']['application_status'] ?? null,
            ];

            // Approver rejects verified member
            if ($currentRoleId === 20) {
                $update = [
                    'next_level_role_id' => -102,
                    'application_status' => 'REJECTED',
                    'approval_datetime' => now(),
                ];
                $successRoute = 'annapurna-yojana-approval';

                $is_saved = DB::connection($this->connWrite)
                    ->table('dbt_apy.family_members')
                    ->where('lgd_district_code', $this->distCode)
                    ->where('created_by_dist_code', $this->distCode)
                    ->where('is_deleted', false)
                    ->where('id', $memberId)
                    ->where('family_id', $familyId)
                    ->update($update);
            } else {
                // Verifier rejects member
                $update = [
                    'next_level_role_id' => -101,
                    'application_status' => 'REJECTED',
                    'verification_datetime' => now(),
                ];
                $successRoute = 'annapurna-yojana-verification';

                $is_saved = DB::connection($this->connWrite)
                    ->table('dbt_apy.family_members')
                    ->where('lgd_district_code', $this->distCode)
                    ->where('created_by_dist_code', $this->distCode)
                    ->where('is_deleted', false)
                    ->where('id', $memberId)
                    ->where('family_id', $familyId)
                    ->update($update);
            }

            $is_logSaved = DB::connection($this->connWrite)
                ->table('dbt_apy.accept_reject_info')
                ->insert([
                    [
                        'tmp_application_id' => $family_data['family']['tmp_application_id'] ?? null,
                        'lgd_district_code' => $family_data['member']['lgd_district_code'] ?? null,
                        'created_by_dist_code' => $this->distCode,
                        'created_by_local_body_code' => $this->localBodyCode,
                        'op_type' => 'REJECT',
                        'user_id' => Auth::id(),
                        // 'new_data' => json_encode($memberUpdate),
                        // 'old_data' => json_encode($old_data),
                        'reject_revert_cause_id' => $rejectRevertCauseId,
                        'remarks' => $remarks,
                        'ip_address' => $request->ip(),
                        'app_serial' => $family_data['family']['app_serial'] ?? null,
                        'family_serial' => $family_data['member']['family_serial'] ?? null,
                        'family_id' => $familyId,
                        'member_id' => $memberId,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                ]);

            if ($is_saved && $is_logSaved) {
                DB::connection($this->connWrite)->commit();
                $type = ($currentRoleId === 20) ? 'approver' : 'verifier';
                $redirectRoute = ($type === 'approver') ? 'annapurna-yojana-approval' : 'annapurna-yojana.details';
                $redirectParams = ($type === 'approver') ? [] : ['family_id' => $familyId, 'type' => $type];

                return redirect()
                    ->route($redirectRoute, $redirectParams)
                    ->with('success', 'Member rejected. Family ID: ' . ($family_data['family']['app_serial'] ?? '') . ' | Member ID: ' . ($family_data['member']['family_serial'] ?? ''));
            } else {
                DB::connection($this->connWrite)->rollBack();

                return back()->with('error', 'Failed to reject member.')->withInput();
            }
        } catch (\Exception $e) {
            DB::connection($this->connWrite)->rollBack();

            return back()->with('error', 'Failed to reject member: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Download / View Document via Document Service
     */
    public function viewDocument($documentId, $lgd_district_code)
    {

        $hasAccess = DB::connection($this->connRead)
            ->table('dbt_apy.family_member_documents as doc')
            ->where('doc.is_deleted', false)
            ->join('dbt_apy.family_members as fm', function ($join) {
                $join->on('fm.id', '=', 'doc.family_member_id')
                    ->where('fm.is_deleted', false);
            })
            ->where('doc.response_id', $documentId)
            ->where('doc.lgd_district_code', $lgd_district_code)
            ->where('fm.lgd_district_code', $lgd_district_code)
            ->exists();

        if (!$hasAccess) {
            abort(403, 'Unauthorized access to document.');
        }

        $documentService = app(DocumentService::class);
        $response = $documentService->downloadDocument($documentId);

        if ($response->successful()) {
            $fileData = $response->body();
            $contentType = $response->header('Content-Type');
            $typeString = is_array($contentType) ? ($contentType[0] ?? 'application/pdf') : ($contentType ?? 'application/pdf');

            return response($fileData, 200)->header('Content-Type', $typeString);
        }

        return abort(404, 'Document not found or inaccessible.');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // VERIFIER — Recommend for Enquiry
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Recommend Application for Enquiry (Verifier End)
     *
     * Works for both Citizen (create_mode = C) and Office (create_mode = O/o) entries.
     *
     * f.next_level_role_id  => 11
     * fm.next_level_role_id => 11
     * f.application_status  => 'SENT_FOR_ENQUIRY'
     * fm.application_status => 'SENT_FOR_ENQUIRY'
     */
    public function recommendForEnquiry(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'family_id' => 'required|string',
            'lgd_district_code' => 'nullable|string',
            'remarks' => 'required|string|min:5|max:1000',
        ]);

        if ($validator->fails()) {
            return back()->with('error', $validator->errors()->first())->withInput();
        }

        $familyId = $request->input('family_id');
        $remarks = $request->input('remarks');

        // [$distCode, $localBodyCode] = $this->resolveLgdCodes();
        $family_data = $this->snapshotFamilyData($familyId);

        if (empty($family_data['family'])) {
            return back()->with('error', 'Application not found.');
        }

        $lgdDistrictCode = $family_data['family']['lgd_district_code'];

        DB::connection($this->connWrite)->beginTransaction();
        try {
            $old_data = [
                'next_level_role_id' => $family_data['family']['next_level_role_id'],
                'application_status' => $family_data['family']['application_status'],
            ];

            $familyUpdate = [
                'next_level_role_id' => 11,
                'application_status' => 'SENT_FOR_ENQUIRY',
                'verification_datetime' => now(),
            ];

            $familyQuery = DB::connection($this->connWrite)
                ->table('dbt_apy.families')
                ->where('lgd_district_code', $this->distCode)
                ->where('created_by_dist_code', $this->distCode)
                ->where('is_deleted', false)
                ->where('id', $familyId);

            $is_saved = $familyQuery->update($familyUpdate);

            $memberUpdate = [
                'next_level_role_id' => 11,
                'application_status' => 'SENT_FOR_ENQUIRY',
                'verification_datetime' => now(),
            ];
            $memberQuery = DB::connection($this->connWrite)
                ->table('dbt_apy.family_members')
                ->where('lgd_district_code', $this->distCode)
                ->where('created_by_dist_code', $this->distCode)
                ->where('is_deleted', false)
                ->where('family_id', $familyId);
            $memberQuery->update($memberUpdate);

            // Log per-member rows for batch member update
            $affectedMembersQuery = DB::connection($this->connRead)
                ->table('dbt_apy.family_members')
                ->where('lgd_district_code', $this->distCode)
                ->where('created_by_dist_code', $this->distCode)
                ->where('is_deleted', false)
                ->where('family_id', $familyId);

            $affectedMembers = $affectedMembersQuery
                ->select('id', 'family_serial', 'lgd_district_code')
                ->get();

            $enquiryLogRows = [];
            foreach ($affectedMembers as $affectedMember) {
                $enquiryLogRows[] = [
                    'tmp_application_id' => $family_data['family']['tmp_application_id'] ?? null,
                    'lgd_district_code' => $affectedMember->lgd_district_code ?? $family_data['family']['lgd_district_code'] ?? null,
                    'created_by_dist_code' => $this->distCode,
                    'created_by_local_body_code' => $this->localBodyCode,
                    'create_mode' => $family_data['family']['create_mode'] ?? null,
                    'op_type' => 'RECOMMEND_ENQUIRY',
                    'user_id' => Auth::id(),
                    // 'new_data' => json_encode($memberUpdate),
                    // 'old_data' => json_encode($old_data),
                    'remarks' => $remarks,
                    'ip_address' => $request->ip(),
                    'app_serial' => $family_data['family']['app_serial'],
                    'family_serial' => $affectedMember->family_serial,
                    'family_id' => $familyId,
                    'member_id' => $affectedMember->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                    'reject_revert_cause_id' => null,

                ];
            }

            $enquiryLogRows[] = [
                'tmp_application_id' => $family_data['family']['tmp_application_id'] ?? null,
                'lgd_district_code' => $family_data['family']['lgd_district_code'] ?? null,
                'created_by_dist_code' => $this->distCode,
                'created_by_local_body_code' => $this->localBodyCode,
                'create_mode' => $family_data['family']['create_mode'] ?? null,
                'op_type' => 'RECOMMEND_ENQUIRY',
                'user_id' => Auth::id(),
                // 'new_data' => json_encode($familyUpdate),
                // 'old_data' => json_encode($old_data),
                'remarks' => $remarks,
                'ip_address' => $request->ip(),
                'app_serial' => $family_data['family']['app_serial'],
                'family_serial' => null,
                'family_id' => $familyId,
                'member_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
                'reject_revert_cause_id' => null,
            ];

            $isEnquiryLogSaved = !empty($enquiryLogRows)
                ? DB::connection($this->connWrite)->table('dbt_apy.accept_reject_info')->insert($enquiryLogRows)
                : false;

            if ($is_saved && $isEnquiryLogSaved) {
                DB::connection($this->connWrite)->commit();

                return redirect()
                    ->route('annapurna-yojana-verification')
                    ->with('success', 'Application Recommended for Enquiry. Family ID: ' . ($family_data['family']['app_serial'] ?? $familyId));
            } else {
                DB::connection($this->connWrite)->rollBack();

                return back()->with('error', 'Failed to recommend application for enquiry.')->withInput();
            }
        } catch (\Exception $e) {
            DB::connection($this->connWrite)->rollBack();

            return back()->with('error', 'Failed to recommend application for enquiry: ' . $e->getMessage())->withInput();
        }
    }
    /**
     * Bulk Approve Members from List View (Approver End)
     *
     * Accepts arrays of family_id[] and member_id[] pairs.
     * Calls dbt_apy.ay_approve_member() per member.
     */
    public function bulkApproveList(Request $request)
    {
        if (!WorkFlowPermissionHelper::canAYBulkApprove()) {
            return back()->with('error', 'You do not have permission to bulk approve applications.');
        }

        $validator = Validator::make($request->all(), [
            'family_id' => 'required|array',
            'family_id.*' => 'string|uuid',
            'member_id' => 'required|array',
            'member_id.*' => 'string|uuid',
            'app_serial' => 'required|array',
            'app_serial.*' => 'nullable|string',
            'family_serial' => 'required|array',
            'family_serial.*' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return back()->with('error', 'Invalid selection: ' . $validator->errors()->first());
        }

        $familyIds = $request->input('family_id');
        $memberIds = $request->input('member_id');
        $appSerials = $request->input('app_serial', []);
        $familySerials = $request->input('family_serial', []);

        if (count($familyIds) !== count($memberIds)) {
            return back()->with('error', 'Mismatched family and member selections.');
        }

        // [$distCode, $localBodyCode] = $this->resolveLgdCodes();

        $pairs = array_map(null, $familyIds, $memberIds, $appSerials, $familySerials);
        $successCount = 0;
        $failCount = 0;
        $errors = [];

        DB::connection($this->connWrite)->beginTransaction();

        foreach ($pairs as [$familyId, $memberId, $appSerial, $familySerial]) {
            try {
                $remarks = $request->input('remarks') ?: 'Bulk Approved - SG';

                $result = DB::connection($this->connWrite)
                    ->selectOne("SELECT dbt_apy.ay_approve_member(?,?,?,?,?,?,?,?,?,?,?,?) AS result", [
                        $memberId,
                        $familyId,
                        $remarks,
                        $this->distCode,
                        Auth::id(),
                        $this->distCode,
                        NULL,
                        $request->ip(),
                        NULL,
                        $this->distCode,
                        $appSerial,
                        $familySerial,
                    ]);

                $is_saved = (bool) ($result->result ?? false);

                if ($is_saved) {
                    $successCount++;
                } else {
                    $failCount++;
                    $errors[] = "Member {$memberId}: approve_member returned 0.";
                }
            } catch (\Exception $e) {
                $failCount++;
                $errors[] = "Member {$memberId}: " . $e->getMessage();
            }
        }

        if ($successCount === count($pairs)) {
            DB::connection($this->connWrite)->commit();
            return back()->with('success', "Bulk Approved {$successCount} member(s) successfully.");
        }

        DB::connection($this->connWrite)->rollBack();
        $msg = "Bulk update failed and was rolled back. Approved {$successCount}/" . count($pairs) . ".";
        if (!empty($errors)) {
            $msg .= ' Errors: ' . implode('; ', array_slice($errors, 0, 3));
        }

        return back()->with('error', $msg);
    }


    public function heldup(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'family_id' => 'required|string',
            'member_id' => 'required|string',
            'remarks' => 'required|string|min:15|max:1000',
            'lgd_district_code' => 'required|string',
        ], [
            'remarks.min' => 'Enter Valid Remarks. Minimum 15 Characters',
        ]);

        if ($validator->fails()) {
            return back()->with('error', $validator->errors()->first())->withInput();
        }

        // [$distCode, $localBodyCode] = $this->resolveLgdCodes();

        $familyId = $request->input('family_id');
        $memberId = $request->input('member_id');
        $remarks = $request->input('remarks');
        $family_data = $this->snapshotFamilyData($familyId, $memberId);

        if (empty($family_data['family'])) {
            return back()->with('error', 'Application not found.');
        }

        $isStateValid = GlobalUpdateCheckHelper::checkingExistingStateMembers(
            $this->connRead,
            $familyId,
            $memberId,
            20,
            $this->distCode,
            $this->localBodyCode
        );
        if (!$isStateValid) {
            return back()->with('error', 'Application not Availabe to take action.');
        }

        $lgdDistrictCode = $family_data['family']['lgd_district_code'];

        DB::connection($this->connWrite)->beginTransaction();

        try {
            $new_data = [
                'next_level_role_id' => 26,
                'application_status' => 'HELDUP_A',
                'approval_datetime' => now(),
                'approval_remarks' => $remarks
            ];
            $successRoute = 'annapurna-yojana-verification';
            $successMsg = 'Member and Family Held-Up. Family ID: ' . ($family_data['family']['app_serial'] ?? '') . ' | Member ID: ' . ($family_data['member']['family_serial'] ?? '');

            // Update all members
            DB::connection($this->connWrite)
                ->table('dbt_apy.family_members')
                ->where('lgd_district_code', $this->distCode)
                ->where('created_by_dist_code', $this->distCode)
                ->where('is_deleted', false)
                ->where('family_id', $familyId)
                ->update($new_data);

            // Update family
            $is_saved = DB::connection($this->connWrite)
                ->table('dbt_apy.families')
                ->where('lgd_district_code', $this->distCode)
                ->where('created_by_dist_code', $this->distCode)
                ->where('is_deleted', false)
                ->where('id', $familyId)
                ->update([
                    'next_level_role_id' => 26,
                    'application_status' => 'HELDUP_A',
                    'approval_datetime' => now(),
                    'approval_remarks' => $remarks
                ]);




            $affectedMembersQuery = DB::connection($this->connRead)
                ->table('dbt_apy.family_members')
                ->where('lgd_district_code', $this->distCode)
                ->where('created_by_dist_code', $this->distCode)
                ->where('family_id', $familyId)
                ->where('is_deleted', false);
            $affectedMembers = $affectedMembersQuery
                ->select('id', 'family_serial', 'lgd_district_code')
                ->get();

            $revertMemberLogRows = [];
            foreach ($affectedMembers as $affectedMember) {
                $revertMemberLogRows[] = [
                    'tmp_application_id' => $family_data['family']['tmp_application_id'] ?? null,
                    'lgd_district_code' => $affectedMember->lgd_district_code ?? $family_data['family']['lgd_district_code'] ?? null,
                    'created_by_dist_code' => $this->distCode,
                    'created_by_local_body_code' => $this->localBodyCode,
                    'op_type' => 'HELDUP_A',
                    'user_id' => Auth::id(),
                    // 'new_data' => json_encode($new_data),
                    // 'old_data' => json_encode($old_data),
                    'remarks' => $remarks,
                    'ip_address' => $request->ip(),
                    'app_serial' => $family_data['family']['app_serial'] ?? null,
                    'family_serial' => $affectedMember->family_serial,
                    'family_id' => $familyId,
                    'member_id' => $affectedMember->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            // Log family-level revert row
            $revertMemberLogRows[] = [
                'tmp_application_id' => $family_data['family']['tmp_application_id'] ?? null,
                'lgd_district_code' => $family_data['family']['lgd_district_code'] ?? null,
                'created_by_dist_code' => $this->distCode,
                'created_by_local_body_code' => $this->localBodyCode,
                'op_type' => 'HELDUP_A',
                'user_id' => Auth::id(),
                // 'new_data' => json_encode($new_data),
                // 'old_data' => json_encode($old_data),
                'remarks' => $remarks,
                'ip_address' => $request->ip(),
                'app_serial' => $family_data['family']['app_serial'] ?? null,
                'family_serial' => null,
                'family_id' => $familyId,
                'member_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            $is_logSaved = DB::connection($this->connWrite)
                ->table('dbt_apy.accept_reject_info')
                ->insert($revertMemberLogRows);


            if ($is_logSaved && $is_saved) {
                DB::connection($this->connWrite)->commit();

                return redirect()
                    ->route('annapurna-yojana-approval')
                    ->with('success', $successMsg);
            } else {
                DB::connection($this->connWrite)->rollBack();

                return back()->with('error', 'Failed to heldup member.')->withInput();
            }
        } catch (\Exception $e) {
            DB::connection($this->connWrite)->rollBack();

            return back()->with('error', 'Failed to heldup member: ' . $e->getMessage())->withInput();
        }
    }




    public function heldupSingle(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'family_id' => 'required|string',
            'member_id' => 'required|string',
            'remarks' => 'required|string|min:15|max:1000',
            'lgd_district_code' => 'required|string',
        ], [
            'remarks.min' => 'Enter Valid Remarks. Minimum 15 Characters',
        ]);

        if ($validator->fails()) {
            return back()->with('error', $validator->errors()->first())->withInput();
        }

        // [$distCode, $localBodyCode] = $this->resolveLgdCodes();

        $familyId = $request->input('family_id');
        $memberId = $request->input('member_id');
        $remarks = $request->input('remarks');
        $family_data = $this->snapshotFamilyData($familyId, $memberId);

        if (empty($family_data['family'])) {
            return back()->with('error', 'Application not found.');
        }

        $isStateValid = GlobalUpdateCheckHelper::checkingExistingStateMembers(
            $this->connRead,
            $familyId,
            $memberId,
            20,
            $this->distCode,
            NULL
        );
        if (!$isStateValid) {
            return back()->with('error', 'Application not Availabe to take action.');
        }

        $lgdDistrictCode = $family_data['family']['lgd_district_code'];

        DB::connection($this->connWrite)->beginTransaction();

        try {
            $new_data = [
                'next_level_role_id' => 26,
                'application_status' => 'HELDUP_M_A',
                'approval_datetime' => now(),
                'approval_remarks' => $remarks
            ];
            $successRoute = 'annapurna-yojana-verification';
            $successMsg = 'Member Held-Up. Family ID: ' . ($family_data['family']['app_serial'] ?? '') . ' | Member ID: ' . ($family_data['member']['family_serial'] ?? '');

            // Update all members
            $is_member = DB::connection($this->connWrite)
                ->table('dbt_apy.family_members')
                ->where('lgd_district_code', $this->distCode)
                ->where('created_by_dist_code', $this->distCode)
                ->where('is_deleted', false)
                ->where('family_id', $familyId)
                ->where('id', $memberId)
                ->update($new_data);




            $affectedMembersQuery = DB::connection($this->connRead)
                ->table('dbt_apy.family_members')
                ->where('lgd_district_code', $this->distCode)
                ->where('created_by_dist_code', $this->distCode)
                ->where('family_id', $familyId)
                ->where('id', $memberId)
                ->where('is_deleted', false);
            $affectedMembers = $affectedMembersQuery
                ->select('id', 'family_serial', 'lgd_district_code')
                ->get();

            $revertMemberLogRows = [];
            foreach ($affectedMembers as $affectedMember) {
                $revertMemberLogRows[] = [
                    'tmp_application_id' => $family_data['family']['tmp_application_id'] ?? null,
                    'lgd_district_code' => $affectedMember->lgd_district_code ?? $family_data['family']['lgd_district_code'] ?? null,
                    'created_by_dist_code' => $this->distCode,
                    'created_by_local_body_code' => $this->localBodyCode,
                    'op_type' => 'HELDUP_A',
                    'user_id' => Auth::id(),
                    // 'new_data' => json_encode($new_data),
                    // 'old_data' => json_encode($old_data),
                    'remarks' => $remarks,
                    'ip_address' => $request->ip(),
                    'app_serial' => $family_data['family']['app_serial'] ?? null,
                    'family_serial' => $affectedMember->family_serial,
                    'family_id' => $familyId,
                    'member_id' => $affectedMember->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            $is_logSaved = DB::connection($this->connWrite)
                ->table('dbt_apy.accept_reject_info')
                ->insert($revertMemberLogRows);


            if ($is_logSaved && $is_member) {
                DB::connection($this->connWrite)->commit();

                return redirect()
                    ->route('annapurna-yojana-approval')
                    ->with('success', $successMsg);
            } else {
                DB::connection($this->connWrite)->rollBack();

                return back()->with('error', 'Failed to heldup member.')->withInput();
            }
        } catch (\Exception $e) {
            DB::connection($this->connWrite)->rollBack();

            return back()->with('error', 'Failed to heldup member: ' . $e->getMessage())->withInput();
        }
    }
}

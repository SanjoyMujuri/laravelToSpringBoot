<?php

namespace App\Http\Controllers\Home;

use App\Http\Controllers\Controller;
use App\Models\AcceptRejectInfo;
use App\Models\BenDocs;
use App\Models\Beneficiary;
use App\Models\BeneficiaryBankDetail;
use App\Models\BeneficiaryEnclosure;
use App\Models\BeneficiaryJBLB;
use App\Models\BeneficiaryPersonalDetail;
use App\Models\BenEntry;
use App\Models\BenFailedPaymentDetailsJB;
use App\Models\BenFailedPaymentDetailsLB;
use App\Models\BenPaymentDetailsJB;
use App\Models\BenPaymentDetailsLB;
use App\Models\BenTransactionDetailsJB;
use App\Models\BenTransactionDetailsLB;
use App\Models\Block;
use App\Models\Codemaster;
use App\Models\District;
use App\Models\GP;
use App\Models\Scheme;
use App\Models\Taluka;
use App\Models\UrbanBody;
use App\Models\Ward;
use App\Models\DocumentType;
use App\Models\Municipality;
use App\Models\Panchayat;
use App\Models\Subdivision;
use App\Models\WorkflowStep;
use App\Models\WorkflowsteproleMapping;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;

class BeneficiaryTrackController extends Controller
{
    public function trackBeneficiary(Request $request)
    {
        // Initial Page Load
        $schemes = Scheme::where('is_active', 1)->get();
        $districts = District::all();
        // Count total accessible records via DB
        $results = BeneficiaryPersonalDetail::count();
        // dd($results);
        // Fetch Location Data for Scripts
        $blocks = Block::select('id  as id', 'name as name', 'district_id')
            ->get();
        $subDistricts = Subdivision::select('id as id', 'name as name', 'district_id')
            ->get();
        $ulbs = Municipality::select('id as id', 'name as name', 'subdivision_id')
            ->get();
        $gps = Panchayat::select('id as id', 'name as name', 'block_id')
            ->get();
        $ulb_wards = Ward::select('id as id', 'name as name', 'municipality_id')
            ->get();
        return view('frontend.track-ben.ben-track', compact(
            'schemes',
            'districts',
            'results',
            'blocks',
            'subDistricts',
            'ulbs',
            'gps',
            'ulb_wards'
        ));
    }

    public function trackBeneficiaryData(Request $request)
    {
        try {

            if ($request->wantsJson()) {

                $limit = 20;
                $offset = (int) $request->get('offset', 0);
                $page = ($offset / $limit) + 1;
                $search = $request->search;

                // DB query replacing Meilisearch
                $query = BeneficiaryPersonalDetail::query()
                    ->with(['contact']);

                if ($search) {
                    $query->where(function ($q) use ($search) {
                        $q->where('beneficiary_name', 'ilike', '%' . $search . '%')
                          ->orWhere('application_id', 'ilike', '%' . $search . '%')
                          ->orWhere('beneficiary_id', 'ilike', '%' . $search . '%');
                    });
                }

                if ($request->scheme) {
                    $query->where('scheme_id', (int) $request->scheme);
                }

                if ($request->district || $request->urban_code || $request->block || $request->muncid || $request->gp_ward) {
                    $query->whereHas('contact', function ($q) use ($request) {
                        if ($request->district) {
                            $q->where('district_id', (int) $request->district);
                        }
                        if ($request->urban_code) {
                            $q->where('rural_urban', $request->urban_code);
                        }
                        if ($request->block) {
                            $q->where('blockurban', (int) $request->block);
                        }
                        if ($request->muncid) {
                            $q->where('blockurban', (int) $request->muncid);
                        }
                        if ($request->gp_ward) {
                            $q->where('gpward', (int) $request->gp_ward);
                        }
                    });
                }

                $beneficiaries = $query->orderBy('application_id', 'desc')
                    ->paginate($limit, ['*'], 'page', $page);

                $total = $beneficiaries->total();
                $html = '';

                foreach ($beneficiaries as $b) {

                    $data = $this->getBeneficiaryDetails($b);

                    $paymentUrl = URL::signedRoute('beneficiary.payment.history', ['id' => $data['applicationId']]);
                    $BenDetailsUrl = URL::signedRoute('beneficiary.details', ['id' => $data['applicationId']]);

                    $html .= view('frontend.track-ben.beneficiary-card', [
                        'status' => $data['status'],
                        'statusClass' => $data['statusClass'],
                        'statusColor' => $data['statusColor'],
                        'applicationId' => $data['applicationId'],
                        'beneficiaryId' => $data['beneficiaryId'],
                        'name' => $data['name'],
                        'relation' => $data['relation'],
                        'relationName' => $data['relationName'],
                        'schemeName' => $data['schemeName'],
                        'location' => $data['location'],
                        'mobile' => $data['mobile'],
                        'paymentUrl' => $paymentUrl,
                        'beneficiaryDetailsUrl' => $BenDetailsUrl,
                        'ben_profile_pic' => $data['ben_profile_pic'],
                    ])->render();
                }

                return response()->json([
                    'html' => $html,
                    'total' => $total,
                    'loaded' => $offset + count($beneficiaries->items())
                ]);
            }
        } catch (\Throwable $e) {

            return response()->json([
                'html' => '',
                'total' => 0,
                'loaded' => 0,
                'error' => $e->getMessage()
            ]);
        }
    }


    public function trackBeneficiaryPaymentHistory($id)
    {
        $ben_status = NULL;
        $ben_status_color = NULL;
        $ben_status_reason = NULL;
        $application_id = $id;

        $benPersonal = BeneficiaryPersonalDetail::where('application_id', $application_id)->first();

        if (empty($benPersonal)) {
            return redirect()->back()->with([
                'toastr' => [
                    'type' => 'error',
                    'message' => 'Beneficiary details not found.'
                ]
            ]);
        }
        if ($benPersonal->scheme_id == 20) {
            $paymentDetails = BenPaymentDetailsLB::where('ben_id', $benPersonal->beneficiary_id)->first();
            $transactionDetails = BenTransactionDetailsLB::where('ben_id', $benPersonal->beneficiary_id)->get();
        } else {
            $paymentDetails = BenPaymentDetailsJB::where('ben_id', $benPersonal->beneficiary_id)->first();
            $transactionDetails = BenTransactionDetailsJB::where('ben_id', $benPersonal->beneficiary_id)->get();
        }

        if (empty($paymentDetails)) {
            return redirect()->back()->with([
                'toastr' => [
                    'type' => 'error',
                    'message' => 'Payment details not found.'
                ]
            ]);
        }
        if ($benPersonal->scheme_id == 20) {
            $paymentDetails = BenPaymentDetailsLB::where('ben_id', $benPersonal->beneficiary_id)->first();
            $transactionDetails = BenTransactionDetailsLB::where('ben_id', $benPersonal->beneficiary_id)->get();


            if ($paymentDetails->ben_status == 1) {
                $ben_status = 'Active';
                $ben_status_color = 'green';
            } else {
                $ben_status = 'Inactive';
                $ben_status_color = 'red';
                if ($paymentDetails->ben_status == 0) {
                    $ben_status_reason = 'Duplicate Aadhaar Beneficiary';
                } elseif ($paymentDetails->ben_status == 9) {
                    $ben_status_reason = 'DOB or name or ss_card is null';
                } elseif ($paymentDetails->ben_status == 77) {
                    $ben_status_reason = 'Duplicate faulty beneficiary with lot not generated';
                } elseif ($paymentDetails->ben_status == 88) {
                    $ben_status_reason = 'Temporary disabled for MCC';
                } elseif ($paymentDetails->ben_status == -30) {
                    $ben_status_reason = 'The beneficiary which are rejected but still getting payment in the payment server';
                } elseif ($paymentDetails->ben_status == -94) {
                    $ben_status_reason = 'Deactivated Due To Death As Per Janma Mrityu Portal';
                } elseif ($paymentDetails->ben_status == -96) {
                    $ben_status_reason = 'Ready For Correction From DDO End';
                } elseif ($paymentDetails->ben_status == -97) {
                    $ben_status_reason = 'Duplicate Bank Account And IFSC';
                } elseif ($paymentDetails->ben_status == -98) {
                    $ben_status_reason = 'Duplicate Bank Account Beneficiary';
                } elseif ($paymentDetails->ben_status == -99) {
                    $ben_status_reason = 'Deactivate Stop Beneficiary';
                } elseif ($paymentDetails->ben_status == -102) {
                    $ben_status_reason = 'Caste category change';
                } elseif ($paymentDetails->ben_status == -400) {
                    $ben_status_reason = 'Application rejected due to major mismatch account';
                } else {
                    $ben_status_reason = 'Invalid Beneficiary';
                }
            }
        } else {
            $paymentDetails = BenPaymentDetailsJB::where('ben_id', $benPersonal->beneficiary_id)->first();
            $transactionDetails = BenTransactionDetailsJB::where('ben_id', $benPersonal->beneficiary_id)->get();


            if ($paymentDetails->ben_status == 1) {
                $ben_status = 'Active';
                $ben_status_color = 'green';
            } else {
                $ben_status = 'Inactive';
                if ($paymentDetails->ben_status == 2) {
                    $ben_status_reason = 'Deactivated Due To Death As Per Janma Mrityu Portal';
                    $ben_status_color = 'red';
                } elseif ($paymentDetails->ben_status == 3) {
                    $ben_status_reason = 'Pause Payment';
                    $ben_status_color = 'red';
                } elseif ($paymentDetails->ben_status == 5) {
                    $ben_status_reason = 'Payment suspended between OAP & WP Duplicate';
                    $ben_status_color = 'red';
                } else {
                    $ben_status_reason = 'Deactivated';
                    $ben_status_color = 'red';
                }
            }
        }

        $benBankDetails = BeneficiaryBankDetail::where('application_id', $application_id)->first();

        $encryptIfsc = $this->maskValue($benBankDetails->ifscode);
        $encryptBankCode = $this->maskValue($benBankDetails->bankaccountnumber);
        $schemename = Scheme::where('id', $benPersonal->scheme_id)->first()->name;

        $acc_validation_txt = NULL;
        $acc_validation_txt_1 = NULL;
        $acc_validation_txt_2 = NULL;
        $acc_validation_txt_name_1 = NULL;
        $acc_validation_txt_name_2 = NULL;
        $acc_validation_txt_name = NULL;
        $acc_validation_icon = NULL;
        $acc_validation_class = NULL;
        $acc_validation_color = NULL;


        if ($benPersonal->scheme_id == 20) {
            if ($paymentDetails->ben_status == 1) {
                $acc_validation_icon = 'fa-solid fa-circle-check';
                $acc_validation_color = 'emerald';
                if ($paymentDetails->acc_validated == 0) {
                    $acc_validation_txt_1 = 'Ready for account validation';
                } elseif ($paymentDetails->acc_validated == 1) {
                    $acc_validation_txt_1 = 'Account Validation Lot Generated';
                } elseif ($paymentDetails->acc_validated == 2) {
                    $acc_validation_txt_1 = 'Validation Success.';
                    $acc_validation_txt_2 = 'Ready For Payment';
                } elseif ($paymentDetails->acc_validated == 3) {
                    $acc_validation_txt_1 = 'Validation Failed.';
                    $acc_validation_txt_2 = 'Please Update Bank Details';
                    $acc_validation_icon = 'fa-solid fa-circle-xmark';
                    $acc_validation_color = 'red';

                    $BenFailedPaymentDetailsLB = BenFailedPaymentDetailsLB::where('ben_id', $benPersonal->beneficiary_id)->orderBy('created_at', 'desc')->wherein('edited_status', [0, 1, 2])->first();
                    if ($BenFailedPaymentDetailsLB->failed_type == 1) {
                        $acc_validation_txt_name_1 = 'Account Validation Failed';
                    } elseif ($BenFailedPaymentDetailsLB->failed_type == 3) {
                        $acc_validation_txt_name_1 = 'Name Validation Failed';
                        $acc_validation_txt_name_2 = $BenFailedPaymentDetailsLB->matching_score;
                    } else {
                        $acc_validation_txt_name_1 = NULL;
                    }
                } elseif ($paymentDetails->acc_validated == 4) {
                    $acc_validation_txt_1 = 'Payment Transaction Failed.';
                    $acc_validation_txt_2 = 'Please Update Bank Details';
                    $acc_validation_icon = 'fa-solid fa-circle-xmark';
                    $acc_validation_color = 'red';
                } else {
                    $acc_validation_txt = NULL;
                    $acc_validation_txt_1 = NULL;
                    $acc_validation_txt_2 = NULL;
                    $acc_validation_icon = NULL;
                    $acc_validation_class = NULL;
                    $acc_validation_color = NULL;
                    $acc_validation_txt_name_1 = NULL;
                    $acc_validation_txt_name_2 = NULL;
                }

                $acc_validation_txt = $acc_validation_txt_1 . $acc_validation_txt_2;
            } else {

                $acc_validation_txt = 'Inactive Beneficiary';
                $acc_validation_icon = 'fa-solid fa-circle-xmark';
                $acc_validation_color = 'red';
            }
        } else {
            if ($paymentDetails->ben_status == 1) {
                $acc_validation_icon = 'fa-solid fa-circle-check';
                $acc_validation_color = 'emerald';
                $acc_validation_txt_2 = 'Ready For Payment';

                if (in_array($benPersonal->scheme_id, [2, 10, 11, 13])) {
                    if ($paymentDetails->acc_validated == 0) {
                        $acc_validation_txt_1 = 'Ready for account validation';
                        $acc_validation_txt_2 = NULL;
                    } elseif ($paymentDetails->acc_validated == 1) {
                        $acc_validation_txt_1 = 'Account Validation Lot Generated';
                        $acc_validation_txt_2 = NULL;
                    } elseif ($paymentDetails->acc_validated == 2) {
                        $acc_validation_txt_1 = 'Validation Success.';
                    } elseif (in_array($benPersonal->scheme_id, [2, 10, 11, 13]) && in_array($paymentDetails->acc_validated, [3, 4])) {
                        if (in_array($paymentDetails->acc_validated, [3, 4]) && (in_array($benPersonal->scheme_id, [2, 10, 11]))) {
                            $acc_validation_txt_1 = 'Validation Failed.';
                            $acc_validation_txt_2 = 'Please Update Bank Details';
                            $acc_validation_icon = 'fa-solid fa-circle-xmark';
                            $acc_validation_color = 'red';
                            if ($paymentDetails->acc_validated == 3) {
                                $acc_validation_txt_name_1 = 'Account Validation Failed';
                            } elseif ($paymentDetails->acc_validated == 4) {
                                $acc_validation_txt_name_1 = 'Name Validation Failed';
                                if (in_array($benPersonal->scheme_id, [2, 10, 11])) {
                                    $BenFailedPaymentDetailsLB = BenFailedPaymentDetailsJB::where('ben_id', $benPersonal->beneficiary_id)->where('failed_type', 2)->orderBy('created_at', 'desc')->wherein('edited_status', [0, 1, 2])->first();
                                    $acc_validation_txt_name_2 = $BenFailedPaymentDetailsLB->matching_score;
                                } else {
                                    $acc_validation_txt_name_2 = NULL;
                                }
                            }
                        } elseif (in_array($paymentDetails->acc_validated, [3, 4]) && ($paymentDetails->scheme_id == 13)) {
                            $acc_validation_txt_1 = 'Validation Failed.';
                            $acc_validation_txt_2 = 'Please Update Bank Details';
                            $acc_validation_icon = 'fa-solid fa-circle-xmark';
                            $acc_validation_color = 'red';
                        }
                    }
                }

                if (in_array($paymentDetails->pay_validated, [3, 4, 5])) {
                    $acc_validation_txt_1 = 'Payment Transaction Failed.';
                    $acc_validation_txt_2 = 'Please Update Bank Details';
                    $acc_validation_icon = 'fa-solid fa-circle-xmark';
                    $acc_validation_color = 'red';
                }
                $acc_validation_txt = $acc_validation_txt_1 . $acc_validation_txt_2;
            } else {

                $acc_validation_txt = 'Inactive Beneficiary';
                $acc_validation_icon = 'fa-solid fa-circle-xmark';
                $acc_validation_color = 'red';
            }
        }

        $acc_validated = array();
        $acc_validated['txt'] = $acc_validation_txt;
        $acc_validated['icon'] = $acc_validation_icon;
        $acc_validated['color'] = $acc_validation_color;
        $acc_validated['txt_name_1'] = $acc_validation_txt_name_1;
        $acc_validated['txt_name_2'] = $acc_validation_txt_name_2;


        // dd($acc_validated);

        $benPayComment = $this->benPayComment($benPersonal, $paymentDetails);

        return view('frontend.track-ben.ben-payment-status', [
            'application_id' => $application_id,
            'beneficiary_id' => $benPersonal->beneficiary_id,
            'scheme_id' => $benPersonal->scheme_id,
            'paymentDetails' => $paymentDetails,
            'benPersonal' => $benPersonal,
            'benBankDetails' => $benBankDetails,
            'encryptIfsc' => $encryptIfsc,
            'encryptBankCode' => $encryptBankCode,
            'schemename' => $schemename,
            'ben_status' => $ben_status,
            'ben_status_reason' => $ben_status_reason,
            'ben_status_color' => $ben_status_color,
            'acc_validated' => $acc_validated,
            'benPayComment' => $benPayComment,
        ]);
    }


    public function getBeneficiaryDetails($b)
    {
        $returnData = [];
        $districtcode = $b->contact->district_id ?? NULL;
        $districtName = District::where('id', $districtcode)->first()->name ?? 'Unknown';
        $schemeName = Scheme::where('id', $b->scheme_id)->first()->name ?? 'Unknown';
        // $status = $b->next_level_role_id == 0 ? 'Approved' : 'Approval Pending';
        // $statusClass = $b->next_level_role_id == 0
        //     ? 'status-active'
        //     : 'status-pending';
        $status = NULL;
        $statusClass = NULL;
        // $nextlevelRoleVer = WorkflowsteproleMapping::where('scheme_id', $b->scheme_id)->where('module_id', Null)->where('rank', 3)->value('next_level_role_id');
        // dd($nextlevelRoleVer);
        if ($b->is_final == 0 && $b->next_level_role_id == NULL) {
            $status = 'Application Partial Entry';
            $statusClass = 'status-pending';
            $statusColor = 'yellow';
            $beneficiaryId = NULL;
        } elseif ($b->is_final == 1 && $b->next_level_role_id == 0) {
            $status = 'Application Final Submitted';
            $statusClass = 'status-active';
            $statusColor = 'orange';
            $beneficiaryId = NULL;
        } elseif ($b->is_final == 1 && $b->next_level_role_id == WorkflowsteproleMapping::where('scheme_id', $b->scheme_id)->where('module_id', Null)->where('rank', 2)->value('next_level_role_id')) {
            $status = 'Verified';
            $statusClass = 'status-active';
            $statusColor = 'blue';
            $beneficiaryId = NULL;
        } elseif ($b->is_final == 1 && $b->next_level_role_id == WorkflowsteproleMapping::where('scheme_id', $b->scheme_id)->where('module_id', Null)->where('rank', 3)->value('next_level_role_id')) {
            $status = 'Approved';
            $statusClass = 'status-active';
            $statusColor = 'green';
            $beneficiaryId = $b->beneficiary_id;
        } else {
            $status = 'Rejected';
            $statusClass = 'status-rejected';
            $statusColor = 'red';
            $beneficiaryId = NULL;
        }


        $relation = NULL;
        $relationName = NULL;
        if (!is_null($b->ben_father_name)) {
            $relation = 'Father';
            $relationName = $b->ben_father_name;
        } elseif (!is_null($b->ben_mother_name)) {
            $relation = 'Mother';
            $relationName = $b->ben_mother_name;
        } elseif (!is_null($b->ben_spouse_name)) {
            $relation = 'Spouse';
            $relationName = $b->ben_spouse_name;
        } else {
            $relation = 'N/A';
            $relationName = 'N/A';
        }


        $ben_profile_pic = $b->enclosers()
            ->where('document_type', 103)
            ->first()?->toArray() ?? [];
        // dd($ben_profile_pic);

        $returnData['status'] = $status;
        $returnData['statusClass'] = $statusClass;
        $returnData['applicationId'] = $b->application_id;
        $returnData['name'] = $b->beneficiary_name ?? 'N/A';
        $returnData['relation'] = $relation;
        $returnData['relationName'] = $relationName;
        $returnData['schemeName'] = $schemeName;
        $returnData['location'] = $districtName . ', West Bengal';
        $returnData['mobile'] = $b->other_details['mobile_no'] ?? 'N/A';
        $returnData['beneficiaryId'] = $beneficiaryId;
        $returnData['statusColor'] = $statusColor;
        $returnData['ben_profile_pic'] = $ben_profile_pic;

        // $ben_profile_pic = BeneficiaryEnclosure::where('application_id', $b->application_id)->where('document_type', 103)->first();
        // $returnData['ben_profile_pic'] = NULL;

        return $returnData;
    }
    function maskValue($value)
    {
        $length = strlen($value);

        if ($length <= 6) {
            return str_repeat('X', $length); // fully masked if too short
        }

        return substr($value, 0, 3)
            . str_repeat('X', $length - 6)
            . substr($value, -3);
    }

    public function trackBeneficiaryDetails($id)
    {
        // dd($id);
        $applicationId = $id;

        $benPersonal = BeneficiaryPersonalDetail::where('application_id', $id)->first();
        if (empty($benPersonal)) {
            return redirect()->back()->with([
                'toastr' => [
                    'type' => 'error',
                    'message' => 'Beneficiary details not found.'
                ]
            ]);
        }

        $schemeId = $benPersonal->scheme_id;
        $schemename = Scheme::where('id', $schemeId)->first()->name;

        $benDetailsData = $this->getBeneficiaryDetails($benPersonal);
        $status = $benDetailsData['status'];
        $statusClass = $benDetailsData['statusClass'];
        $ben_profile_pic = $benDetailsData['ben_profile_pic'];
        // dd($ben_profile_pic);

        $activityLogData = $this->benActivityLog($applicationId);

        return view('frontend.track-ben.ben-details-status', [
            'benPersonal' => $benPersonal,
            'application_id' => $applicationId,
            'scheme_id' => $schemeId,
            'schemename' => $schemename,
            'status' => $status,
            'statusClass' => $statusClass,
            'activityLogData' => $activityLogData,
            'ben_profile_pic' => $ben_profile_pic,
        ]);
    }

    public function benActivityLog($application_id)
    {
        $benPersonal = BeneficiaryPersonalDetail::where('application_id', $application_id)->first();
        $activityLog = AcceptRejectInfo::where('application_id', $application_id)->get();


        $activityLogData = [];
        foreach ($activityLog as $key => $value) {
            $activityLogData[$key]['operation'] = Codemaster::where('id', $value->op_type)->first()->name;
            $activityLogData[$key]['action_date'] = $value->created_at->format('d-m-Y H:i:s');
            $activityLogData[$key]['action_by'] = $value->user->name ?? 'System';
            $activityLogData[$key]['new_data'] = $value->new_value;
            $activityLogData[$key]['old_data'] = $value->old_value;
        }

        return $activityLogData;
    }

    public function benPayComment($benPersonlDetails, $benPayDetail)
    {
        $response = [];
        $response['comment'] = NULL;
        $response['color'] = 'green';

        if ($benPersonlDetails->scheme_id == 20) {
            if ($benPayDetail->ben_status == 1) {
                if (in_array($benPayDetail->acc_validated, [3, 4])) {
                    $response['comment'] = 'Contact with District (Approver) Office for Bank Details Updation';
                }
            }
            if ($benPayDetail->ben_status == 9) {
                $response['comment'] = 'Contact with District (Approver) or Department (HOD) Office for Bank Details Updation';
            }
            if ($benPayDetail->ben_status == 0) {
                $response['comment'] = 'Contact with Block / Sub-Divisional Office for Bank Details Updation';
            }
            if (in_array($benPayDetail->ben_status, [-400, -99, -98, -97])) {
                $response['comment'] = 'Contact with District (Approver) or Department (HOD) Office for Bank Details Updation';
            }
            if (in_array($benPayDetail->ben_status, [-94])) {
                $response['comment'] = 'Contact with District (Approver) Office for Beneficiary Re-activation';
            }
        } else {
            if ($benPayDetail->ben_status == 1) {
                if (in_array($benPersonlDetails->scheme_id, [2, 10, 11, 13]) && in_array($benPayDetail->acc_validated, [3, 4])) {
                    if (in_array($benPayDetail->acc_validated, [3, 4]) && (in_array($benPayDetail->scheme_id, [2, 10, 11]))) {
                        $response['comment'] = 'Contact with District (Approver) Office for Bank Details Updation';
                    }
                    if (in_array($benPayDetail->acc_validated, [3, 4]) && ($benPayDetail->scheme_id == 13)) {
                        $response['comment'] = 'Contact with Block / Sub-Divisional Office for Bank Details Updation';
                    }
                }

                if (in_array($benPersonlDetails->scheme_id, [2, 10, 11]) && in_array($benPayDetail->pay_validated, [3, 4, 5])) {
                    if (in_array($benPersonlDetails->scheme_id, [2, 10, 11])) {
                        $response['comment'] = 'Contact with District (Approver) Office for Bank Details Updation';
                    }
                    if (in_array($benPersonlDetails->scheme_id, [1, 5, 6, 7, 19])) {
                        $response['comment'] = 'Contact with Block / Sub-Divisional Office for Bank Details Updation';
                    }
                    if (in_array($benPersonlDetails->scheme_id, [3])) {
                        $response['comment'] = 'Contact with Block / Sub-Divisional Office for Bank Details Updation';
                    }
                    if (in_array($benPersonlDetails->scheme_id, [13])) {
                        $response['comment'] = 'Contact with Block / Sub-Divisional Office for Bank Details Updation';
                    }
                    if (in_array($benPersonlDetails->scheme_id, [8, 9])) {
                        $response['comment'] = 'Contact with District (Approver) Office for Bank Details Updation';
                    }
                    if (in_array($benPersonlDetails->scheme_id, [17])) {
                        $response['comment'] = 'Contact with Block / Sub-Divisional Office for Bank Details Updation';
                    }
                }
            } elseif ($benPayDetail->ben_status == 2) {
                if ($benPersonlDetails->scheme_id == 13) {
                    $response['comment'] = 'Contact with Block / Sub-Divisional Office for Beneficiary Re-activation';
                } else {
                    $response['comment'] = 'Contact with District (Approver) Office for Beneficiary Re-activation';
                }
            } elseif ($benPayDetail->ben_status == 3 || $benPayDetail->ben_status == 5) {
                $response['comment'] = 'Contact with Block / Sub-Divisional Office for Bank Details Updation';
            } else {
                $response['comment'] = NULL;
            }
        }

        return $response;
    }
}

<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ClaimGrievanceController extends Controller
{
    /**
     * Grievance & Claim Processing (Verifier) View
     */
    public function grievanceClaimProcessing(Request $request)
    {
        return view('claim-grievance.grievance-claim-processing');
    }

    /**
     * Grievance & Claim Approval (Approver) View
     */
    public function grievanceClaimApproval(Request $request)
    {
        return view('claim-grievance.grievance-claim-approval');
    }

    /**
     * Aliases for alternative method names
     */
    public function processing(Request $request)
    {
        return $this->grievanceClaimProcessing($request);
    }

    public function approval(Request $request)
    {
        return $this->grievanceClaimApproval($request);
    }

    public function processingIndex(Request $request)
    {
        return $this->grievanceClaimProcessing($request);
    }

    public function approverIndex(Request $request)
    {
        return $this->grievanceClaimApproval($request);
    }
}

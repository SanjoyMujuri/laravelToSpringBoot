<?php

namespace App\Http\Controllers\MisReport;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use Illuminate\Support\Facades\Auth;

class GrievanceClaimTrackController extends Controller
{
    public function index()
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }
        $header = 'Grievance and Claim Tracking';
        return view('mis-report.grievance-claim-track', compact('header'));
    }
}

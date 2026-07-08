<?php

namespace App\Http\Controllers\MisReport;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;

class ApplicantStatusTrackController extends Controller
{
    public function index()
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }
        $header = 'Applicant Status Check';
        return view('mis-report.applicant-status-track', compact('header'));
    }
}

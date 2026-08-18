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
    public function index1()
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }
        $header = 'Applicant Status Check1';
        return view('mis-report.applicant-status-track1', compact('header'));
    }
    public function indexNew()
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }
        $header = 'Applicant Status Check New';
        return view('mis-report.applicant-status-track-new', compact('header'));
    }
}

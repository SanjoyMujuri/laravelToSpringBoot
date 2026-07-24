<?php

namespace App\Http\Controllers\MisReport;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class AssemblyWiseEnquiryReportController extends Controller
{
    public function index(Request $request)
    {
        return view('mis-report.assembly-wise-enquiry-report');
    }
}

<?php

namespace App\Http\Controllers\MisReport;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class GpWardWiseEnquiryQueueReportController extends Controller
{
    public function index(Request $request)
    {
        return view('mis-report.gp-ward-wise-enquiry-queue-report');
    }
}

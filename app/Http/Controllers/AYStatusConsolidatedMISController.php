<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class AYStatusConsolidatedMISController extends Controller
{
    public function enquiryIndex(Request $request)
    {
        return view('mis-report.ay-status-consolidated-mis-enquiry');
    }

    public function verifierIndex(Request $request)
    {
        return view('mis-report.ay-consolidated-verification-mis');
    }

    public function approverIndex(Request $request)
    {
        return view('mis-report.ay-status-consolidated-mis-approver');
    }

    public function jksPfeConsolidatedMisIndex(Request $request)
    {
        return view('mis-report.ay-jks-pfe-consolidated-mis');
    }

    public function consolidatedStatusIndex(Request $request)
    {
        return view('mis-report.ay-consolidated-status-report');
    }

    public function consolidatedMisJulyIndex(Request $request)
    {
        return view('mis-report.ay-consolidated-mis-july');
    }

    public function detailedStatusIndex(Request $request)
    {
        return view('mis-report.ay-detailed-status-report');
    }

    public function consolidatedMisAugustPaymentIndex(Request $request)
    {
        return view('mis-report.ay-consolidated-mis-august-payment');
    }
}

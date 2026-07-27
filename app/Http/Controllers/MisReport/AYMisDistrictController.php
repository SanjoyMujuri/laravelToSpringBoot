<?php

namespace App\Http\Controllers\MisReport;

use App\Http\Controllers\Controller;

class AYMisDistrictController extends Controller
{
    public function index()
    {
        return view('mis-report.ay-mis-district');
    }

    public function blockSubdivisionIndex()
    {
        return view('mis-report.ay-mis-block-subdivision');
    }

    public function gpWardIndex()
    {
        return view('mis-report.ay-mis-gp-ward');
    }

    public function benListingIndex()
    {
        return view('mis-report.ay-ben-listing');
    }
    public function districtCountIndex()
    {
        return view('mis-report.ay-mis-district-count');
    }

    public function blockSubdivisionCountIndex()
    {
        return view('mis-report.ay-mis-block-subdivision-count');
    }

    public function gpWardCountIndex()
    {
        return view('mis-report.ay-mis-gp-ward-count');
    }

    public function appStatusMisIndex()
    {
        return view('mis-report.app-status-mis');
    }

    public function ayAppStatusMisIndex()
    {
        return view('mis-report.ay-app-status-mis');
    }
    public function blockMunicipalityIndex()
    {
        return view('mis-report.ay-mis-block-municipality');
    }
    public function ayEnquiryReportIndex()
    {
        return view('mis-report.ay-enquiry-report-mis');
    }
    public function consolidatedEnquiryMisReportIndex()
    {
        return view('mis-report.ay-consolidated-enquiry-mis');
    }
    public function summarisedReportMisIndex()
    {
        return view('mis-report.ay-enquiry-report-mis');
    }

    public function digitalizationStatusIndex()
    {
        return view('mis-report.digitalization-status-mis');
    }

    public function nonAppliedFamiliesIndex()
    {
        return view('mis-report.non-applied-families');
    }
}

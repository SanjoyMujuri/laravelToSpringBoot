<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class AYBenListingReportController extends Controller
{
    /**
     * Single entry point for the Beneficiary Listing SPA.
     */
    public function index(Request $request)
    {
        return view('ay-ben-listing.master');
    }
}

<?php

namespace App\Http\Controllers\MisReport;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class AugustPaidBeneficiaryListController extends Controller
{
    public function index(Request $request)
    {
        return view('mis-report.august-paid-beneficiary-list');
    }
}

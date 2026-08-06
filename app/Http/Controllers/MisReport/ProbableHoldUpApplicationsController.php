<?php

namespace App\Http\Controllers\MisReport;

use App\Http\Controllers\Controller;

class ProbableHoldUpApplicationsController extends Controller
{
    public function index()
    {
        return view('mis-report.probable-holdup-applications');
    }
}

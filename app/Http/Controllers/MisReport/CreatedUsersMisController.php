<?php

namespace App\Http\Controllers\MisReport;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class CreatedUsersMisController extends Controller
{
    public function index()
    {
        return view('mis-report.created-users-mis');
    }
}

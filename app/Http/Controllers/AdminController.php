<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function lgdMismatchReport()
    {
        return view('admin.lgd-mismatch-report');
    }
}

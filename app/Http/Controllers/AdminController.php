<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function lgdMismatchReport()
    {
        return view('admin.lgd-mismatch-report');
    }
    public function roleWiseMenu()
    {
        return view('admin.role-wise-menu');
    }
}

<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class AadhaarCheckerController extends Controller
{
    public function index()
    {
        return view('aadhaar-checker');
    }
}

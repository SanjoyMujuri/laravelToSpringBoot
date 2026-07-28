<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class AYApplicationSearchController extends Controller
{
    public function index(Request $request)
    {
        return view('process-application.ay-application-search');
    }
}

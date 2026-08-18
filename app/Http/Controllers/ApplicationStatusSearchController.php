<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ApplicationStatusSearchController extends Controller
{
    public function index(Request $request)
    {
        return view('application-status-search.index');
    }
}

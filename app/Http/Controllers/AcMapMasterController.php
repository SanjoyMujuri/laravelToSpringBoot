<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class AcMapMasterController extends Controller
{
    /**
     * Display the Assembly Constituency (AC) Map Master management page.
     */
    public function index()
    {
        return view('ac-map-master.index');
    }
}

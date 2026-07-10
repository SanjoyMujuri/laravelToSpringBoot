<?php

namespace App\Http\Controllers\JKSPAEMarking;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class JksPaeMarkingController extends Controller
{
    public function index(Request $request)
    {
        return view('jks-pae-marking.index');
    }
}

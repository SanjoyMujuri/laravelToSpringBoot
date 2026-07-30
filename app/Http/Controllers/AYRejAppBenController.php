<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class AYRejAppBenController extends Controller
{
    public function verifierIndex(Request $request)
    {
        return view('ay_rej_app_ben.verifier_index');
    }

    public function approverIndex(Request $request)
    {
        return view('ay_rej_app_ben.approver_index');
    }

    public function approverRejectIndex(Request $request)
    {
        return view('ay_rej_app_ben.approver_reject_index');
    }

    public function revertRejectIndex(Request $request)
    {
        return view('ay_rej_app_ben.revert_reject_index');
    }
}

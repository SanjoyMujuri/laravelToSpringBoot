<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class AnnapurnaYojanaLotController extends Controller
{
    public function lotGenerationIndex(Request $request)
    {
        return view('annapurna-yojana.lot-generation-index');
    }

    public function lotApprovalIndex(Request $request)
    {
        return view('annapurna-yojana.lot-approval-index');
    }
}

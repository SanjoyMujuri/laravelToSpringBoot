<?php

namespace App\Http\Controllers;

use App\Facades\ZoneDB;
use App\Helpers\GlobalUpdateCheckHelper;
use App\Helpers\WorkFlowPermissionHelper;
use App\Models\Block;
use App\Models\DbtApy\AcceptRejectInfoAY;
use App\Models\District;
use App\Models\Municipality;
use App\Models\Panchayat;
use App\Models\User;
use App\Models\Ward;
use App\Services\DocumentService;
use App\Services\DraftDataComparisonService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class AnnapurnaYojanaApproverController extends Controller
{
    public $connRead = null;
    public $connWrite = null;

    public $distCode;
    public $localBodyCode;

    public function __construct()
    {
        $this->connRead = ZoneDB::getWriteConnection();
        $this->connWrite = ZoneDB::getWriteConnection();

        $userLgd = $this->resolveLgdCodes();
        $this->distCode = $userLgd[0];
        $this->localBodyCode = $userLgd[1];
    }

    private function resolveLgdCodes(): array
    {
        $lgd = session('lgd_session', []);
        $userdistCode = !empty($lgd['district_id'])
            ? (int) Crypt::decryptString($lgd['district_id'])
            : null;

        if (empty($userdistCode)) {
            abort(403, 'Unauthorized access: Invalid session or missing district context.');
        }

        $userLocalBodyCode = null;
        if (!empty($lgd['block_id'])) {
            $userLocalBodyCode = (int) Crypt::decryptString($lgd['block_id']);
        } elseif (!empty($lgd['subdivision_id'])) {
            $userLocalBodyCode = (int) Crypt::decryptString($lgd['subdivision_id']);
        }

        return [$userdistCode, $userLocalBodyCode];
    }

    public function approverIndex(Request $request)
    {
        return view('livewire.annapurna-yojana.temp-approver-index');
    }

}
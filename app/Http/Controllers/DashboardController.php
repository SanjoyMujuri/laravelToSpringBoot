<?php

namespace App\Http\Controllers;

use App\Models\Panchayat;
use App\Models\Scheme;
use App\Models\UserRoleSchemeOfficeMapping;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __construct() {}
    public function index()
    {
        $user_id = Auth::id();
        $allMappings = UserRoleSchemeOfficeMapping::with('Office')->where('user_id', $user_id)->where('is_active', 1)->get();
        $roleSchemeOfficeMappings = $allMappings->first();
        $scheme_ids = [];

        foreach ($allMappings as $mapping) {
            if (!is_null($mapping->scheme_id)) {
                $scheme_ids[] = Crypt::encryptString($mapping->scheme_id);
            }
        }
        Session::put('scheme_ids', $scheme_ids);

        $lgd_session = [];
        $results = DB::table('users')
            ->join('user_role_scheme_office_mappings', 'users.id', '=', 'user_role_scheme_office_mappings.user_id')
            ->join('roles', 'user_role_scheme_office_mappings.role_id', '=', 'roles.id')
            ->join('office_masters', 'user_role_scheme_office_mappings.office_id', '=', 'office_masters.id')
            ->select(
                'users.name as user_name',
                'roles.name as role_name',
                'office_masters.name as office_name'
            )
            ->where('users.id', $user_id)
            ->where('user_role_scheme_office_mappings.is_active', 1)
            ->first();
        if (!is_null($roleSchemeOfficeMappings)) {

            if (! empty($scheme_ids)) {
                $lgd_session['scheme_id'] = $scheme_ids;
            }

            if (!is_null($roleSchemeOfficeMappings->role_id)) {
                $lgd_session['role_id'] = Crypt::encryptString($roleSchemeOfficeMappings->role_id);
            }

            if (!is_null($roleSchemeOfficeMappings->Office)) {

                $office = $roleSchemeOfficeMappings->Office;

                if (!is_null($office->office_type_id)) {
                    $lgd_session['office_type_id'] = Crypt::encryptString($office->office_type_id);
                }

                if (!is_null($office->state_id)) {
                    $lgd_session['state_id'] = Crypt::encryptString($office->state_id);
                }

                if (!is_null($office->district_id)) {
                    $lgd_session['district_id'] = Crypt::encryptString($office->district_id);
                }

                if (!is_null($office->block_id)) {
                    $lgd_session['block_id'] = Crypt::encryptString($office->block_id);
                }

                if (!is_null($office->subdivision_id)) {
                    $lgd_session['subdivision_id'] = Crypt::encryptString($office->subdivision_id);
                }

                if (!is_null($office->panchayat_id)) {
                    $panchayat = Panchayat::find($office->panchayat_id);
                    if ($panchayat && !is_null($panchayat->lgd_code)) {
                        $lgd_session['panchayat_id'] = Crypt::encryptString($panchayat->lgd_code);
                    }
                }

                if (!is_null($office->municipalitiy_id)) {
                    $lgd_session['municipalitiy_id'] = Crypt::encryptString($office->municipalitiy_id);
                }

                if (!is_null($office->ward_id)) {
                    $lgd_session['ward_id'] = Crypt::encryptString($office->ward_id);
                }
            }
        } else {

            $scheme = Scheme::where('short_name', 'AY')->first();
            $lgd_session['scheme_id'] = [Crypt::encryptString($scheme->id)];
            $lgd_session['office_type_id'] = Crypt::encryptString(151);
            $lgd_session['state_id'] = Crypt::encryptString(1);
        }

        Session::put('lgd_session', $lgd_session);

        $roleID = $roleSchemeOfficeMappings->role_id ?? 0;

        $dashBoardVisible = ($roleID == 1) ? 1 : 0;

        return view('admin.index', compact('dashBoardVisible', 'results'));
    }
}

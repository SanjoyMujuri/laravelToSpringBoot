<?php

namespace App\Helpers;

use Illuminate\Support\Facades\DB;

class GlobalUpdateCheckHelper
{
    public static function checkingExistingStateFamily($conn = NULL, $family_id = NULL, $member_id = NULL, $roleId = NULL, $distCode = NULL, $localBodyCode = NULL){
        return DB::connection($conn)->table('dbt_apy.families')
            ->where('lgd_district_code', $distCode)
            ->when(!empty($localBodyCode), function ($q) use ($localBodyCode) {
                $q->where('created_by_local_body_code', $localBodyCode);
            })
            ->where('id', $family_id)
            ->where('is_deleted', false)
            ->when(!is_null($roleId), function ($q) use ($roleId) {
                if (is_array($roleId)) {
                    $q->where(function ($subQ) use ($roleId) {
                        foreach ($roleId as $id) {
                            $subQ->orWhere('next_level_role_id', $id);
                        }
                    });
                } else {
                    $q->where('next_level_role_id', $roleId);
                }
            })
            ->exists();
    }

     public static function checkingExistingStateMembers($conn = NULL, $family_id = NULL, $member_id = NULL, $roleId = NULL, $distCode = NULL, $localBodyCode = NULL){
        return DB::connection($conn)->table('dbt_apy.family_members')
            ->where('lgd_district_code', $distCode)
            ->when(!empty($localBodyCode), function ($q) use ($localBodyCode) {
                $q->where('created_by_local_body_code', $localBodyCode);
            })
            ->where('id', $member_id)
            ->when(!empty($family_id), function ($q) use ($family_id) {
                $q->where('family_id', $family_id);
            })
            ->where('is_deleted', false)
            ->when(!is_null($roleId), function ($q) use ($roleId) {
                if (is_array($roleId)) {
                    $q->where(function ($subQ) use ($roleId) {
                        foreach ($roleId as $id) {
                            $subQ->orWhere('next_level_role_id', $id);
                        }
                    });
                } else {
                    $q->where('next_level_role_id', $roleId);
                }
            })
            ->exists();
    }
}
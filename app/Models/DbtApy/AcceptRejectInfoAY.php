<?php

namespace App\Models\DbtApy;

use Illuminate\Database\Eloquent\Model;

/**
 * Eloquent model for the `dbt_apy.accept_reject_info` table for Annapurna Yojana.
 * Connects to pgsql_annapurna database.
 */
class AcceptRejectInfoAY extends Model
{
    /**
     * The database connection to use for Annapurna Yojana.
     */
    protected $connection = 'pgsql_annapurna';

    /**
     * The table associated with the model.
     */
    protected $table = 'dbt_apy.accept_reject_info';

    /**
     * The attributes that aren't mass assignable.
     */
    protected $guarded = [];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'old_data'                   => 'array',
        'new_data'                   => 'array',
        'family_id'                  => 'integer',
        'created_by_dist_code'       => 'integer',
        'created_by_local_body_code' => 'integer',
        'user_id'                    => 'integer',
        'created_at'                 => 'datetime',
        'updated_at'                 => 'datetime',
    ];
}

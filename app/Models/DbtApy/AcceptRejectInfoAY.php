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
}

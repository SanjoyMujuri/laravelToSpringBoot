<?php

namespace App\Models\DbtApy;

use App\Facades\ZoneDB;
use Illuminate\Database\Eloquent\Model;

class AcceptRejectInfoAY extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'dbt_apy.accept_reject_info';

    /**
     * The attributes that aren't mass assignable.
     */
    protected $guarded = [];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);

        $this->setConnection(ZoneDB::getWriteConnection());
    }
}

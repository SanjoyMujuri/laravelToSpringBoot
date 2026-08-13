<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

class AcMapMaster extends Model
{
    use HasFactory;

    protected $table = 'ac_map_master';

    protected $fillable = [
        'district_id',
        'rural_urban',
        'block_id',
        'panchayat_id',
        'sub_division_id',
        'municipality_id',
        'ward_id',
        'ac_id',
        'created_by',
        'updated_by',
        'operation_log',
    ];

    protected $casts = [
        'operation_log' => 'array',
    ];

    /**
     * Helper to create or update mapping record while appending to jsonb operation_log
     */
    public static function createOrUpdateWithLog(array $attributes, int $acId, ?int $userId = null): self
    {
        $userId = $userId ?? Auth::id() ?? session('user_id');

        $record = self::on('psql_conRead')->where($attributes)->first();

        $logEntry = [
            'timestamp' => now()->toDateTimeString(),
            'user_id'   => $userId,
        ];

        if ($record) {
            $logEntry['action'] = 'UPDATE';
            $logEntry['old_data'] = [
                'district_id'     => $record->district_id,
                'rural_urban'     => $record->rural_urban,
                'block_id'        => $record->block_id,
                'panchayat_id'    => $record->panchayat_id,
                'sub_division_id' => $record->sub_division_id,
                'municipality_id' => $record->municipality_id,
                'ward_id'         => $record->ward_id,
                'ac_id'           => $record->ac_id,
            ];
            $logEntry['new_data'] = [
                'district_id'     => $attributes['district_id']     ?? $record->district_id,
                'rural_urban'     => $attributes['rural_urban']     ?? $record->rural_urban,
                'block_id'        => $attributes['block_id']        ?? $record->block_id,
                'panchayat_id'    => $attributes['panchayat_id']    ?? $record->panchayat_id,
                'sub_division_id' => $attributes['sub_division_id'] ?? $record->sub_division_id,
                'municipality_id' => $attributes['municipality_id'] ?? $record->municipality_id,
                'ward_id'         => $attributes['ward_id']         ?? $record->ward_id,
                'ac_id'           => $acId,
            ];

            $logs = $record->operation_log ?? [];
            $logs[] = $logEntry;

            $record->setConnection('psql_conWrite');
            $record->ac_id = $acId;
            $record->updated_by = $userId;
            $record->operation_log = $logs;
            $record->save();
        } else {
            $logEntry['action'] = 'CREATE';
            $logEntry['old_data'] = null;
            $logEntry['new_data'] = [
                'district_id'     => $attributes['district_id']     ?? null,
                'rural_urban'     => $attributes['rural_urban']     ?? null,
                'block_id'        => $attributes['block_id']        ?? null,
                'panchayat_id'    => $attributes['panchayat_id']    ?? null,
                'sub_division_id' => $attributes['sub_division_id'] ?? null,
                'municipality_id' => $attributes['municipality_id'] ?? null,
                'ward_id'         => $attributes['ward_id']         ?? null,
                'ac_id'           => $acId,
            ];

            $data = array_merge($attributes, [
                'ac_id'         => $acId,
                'created_by'    => $userId,
                'updated_by'    => $userId,
                'operation_log' => [$logEntry],
            ]);
            $record = (new self($data))->setConnection('psql_conWrite');
            $record->save();
        }

        return $record;
    }

    /**
     * Get the district associated with the AC mapping.
     */
    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class, 'district_id');
    }

    /**
     * Get the block associated with the AC mapping (for Rural).
     */
    public function block(): BelongsTo
    {
        return $this->belongsTo(Block::class, 'block_id');
    }

    /**
     * Get the Gram Panchayat associated with the AC mapping (for Rural).
     */
    public function panchayat(): BelongsTo
    {
        return $this->belongsTo(Panchayat::class, 'panchayat_id');
    }

    /**
     * Get the subdivision associated with the AC mapping (for Urban).
     */
    public function subdivision(): BelongsTo
    {
        return $this->belongsTo(Subdivision::class, 'sub_division_id');
    }

    /**
     * Get the municipality associated with the AC mapping (for Urban).
     */
    public function municipality(): BelongsTo
    {
        return $this->belongsTo(Municipality::class, 'municipality_id');
    }

    /**
     * Get the ward associated with the AC mapping (for Urban).
     */
    public function ward(): BelongsTo
    {
        return $this->belongsTo(Ward::class, 'ward_id');
    }
}

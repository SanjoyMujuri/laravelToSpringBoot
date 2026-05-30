<?php

namespace App\Facades;

use App\Services\ZoneDatabaseManager;
use Illuminate\Support\Facades\Facade;

/**
 * @method static int    getDistrictId()
 * @method static string resolveZone(?int $districtId = null)
 * @method static string getReadConnection(?int $districtId = null)
 * @method static string getWriteConnection(?int $districtId = null)
 * @method static string getConnection(string $mode = 'read', ?int $districtId = null)
 * @method static string currentZone()
 * @method static array  activeZones()
 *
 * @see \App\Services\ZoneDatabaseManager
 */
class ZoneDB extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return ZoneDatabaseManager::class;
    }
}

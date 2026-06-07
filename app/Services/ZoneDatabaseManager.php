<?php

namespace App\Services;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;

class ZoneDatabaseManager
{
    /**
     * Cached zone lookup map: [district_id => zone_name]
     */
    protected ?array $districtZoneMap = null;

    /**
     * Get the district ID from the current session (lgd_session).
     * The district_id is stored encrypted via Crypt::encryptString().
     */
    public function getDistrictId(): int
    {
        $encrypted = session('lgd_session.district_id');

        if (empty($encrypted)) {
            throw new \RuntimeException(
                'district_id is not available in the session. '
                . 'All users must have a district_id in lgd_session.'
            );
        }

        return (int) Crypt::decryptString($encrypted);
    }

    /**
     * Resolve the zone name for a given district ID.
     *
     * @param  int|null  $districtId  Explicit district ID; if null, read from session.
     * @return string  Zone name (e.g. 'zone1', 'zone2', 'zone3')
     */
    public function resolveZone(?int $districtId = null): string
    {
        $districtId = $districtId ?? $this->getDistrictId();
        $map = $this->getDistrictZoneMap();

        if (isset($map[$districtId])) {
            $zone = $map[$districtId];

            // If this zone exceeds the active zone count, fall back to default
            $activeZones = config('zone_database.active_zones', 3);
            $zoneNumber = (int) str_replace('zone', '', $zone);

            if ($zoneNumber > $activeZones) {
                Log::warning("ZoneDatabaseManager: Zone {$zone} is inactive (active_zones={$activeZones}). Falling back to default.", [
                    'district_id' => $districtId,
                ]);
                return config('zone_database.default_zone', 'zone1');
            }

            return $zone;
        }

        Log::warning("ZoneDatabaseManager: District ID {$districtId} not found in any zone config. Using default zone.", [
            'district_id' => $districtId,
        ]);

        return config('zone_database.default_zone', 'zone1');
    }

    /**
     * Get the READ database connection name for a district.
     *
     * @param  int|null  $districtId  Explicit district ID; if null, read from session.
     * @return string  Laravel DB connection name (e.g. 'zone1_read')
     */
    public function getReadConnection(?int $districtId = null): string
    {
        $zone = $this->resolveZone($districtId);

        return config("zone_database.zones.{$zone}.zone_read", 'pgsql');
    }

    /**
     * Get the WRITE database connection name for a district.
     *
     * @param  int|null  $districtId  Explicit district ID; if null, read from session.
     * @return string  Laravel DB connection name (e.g. 'zone1_write')
     */
    public function getWriteConnection(?int $districtId = null): string
    {
        $zone = $this->resolveZone($districtId);

        return config("zone_database.zones.{$zone}.zone_write", 'pgsql');
    }

    /**
     * Unified method to get a connection by mode.
     *
     * @param  string    $mode        'read' or 'write'
     * @param  int|null  $districtId  Explicit district ID; if null, read from session.
     * @return string  Laravel DB connection name
     */
    public function getConnection(string $mode = 'read', ?int $districtId = null): string
    {
        return match ($mode) {
            'write' => $this->getWriteConnection($districtId),
            default => $this->getReadConnection($districtId),
        };
    }

    /**
     * Get the current zone name for the logged-in user.
     *
     * @return string
     */
    public function currentZone(): string
    {
        return $this->resolveZone();
    }

    /**
     * Get all available zone names that are currently active.
     *
     * @return array<string>
     */
    public function activeZones(): array
    {
        $activeCount = config('zone_database.active_zones', 3);
        $allZones = array_keys(config('zone_database.zones', []));

        return array_filter($allZones, function (string $zone) use ($activeCount) {
            $number = (int) str_replace('zone', '', $zone);
            return $number <= $activeCount;
        });
    }

    /**
     * Build and cache the district-to-zone lookup map.
     *
     * @return array<int, string>  [district_id => zone_name]
     */
    protected function getDistrictZoneMap(): array
    {
        if ($this->districtZoneMap !== null) {
            return $this->districtZoneMap;
        }

        $this->districtZoneMap = [];

        foreach (config('zone_database.zones', []) as $zoneName => $zoneConfig) {
            $districts = $zoneConfig['districts'] ?? [];
            foreach ($districts as $districtId) {
                $this->districtZoneMap[(int) $districtId] = $zoneName;
            }
        }

        return $this->districtZoneMap;
    }
}

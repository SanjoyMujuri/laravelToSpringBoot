<?php

namespace App\Traits;

use App\Services\ZoneDatabaseManager;

/**
 * Trait ZoneAwareModel
 *
 * Add this trait to any Eloquent model that should automatically route
 * its database queries to the correct zone based on the logged-in
 * user's district_id from the session.
 *
 * - SELECT queries → zone{N}_read  (read replica)
 * - INSERT/UPDATE/DELETE → zone{N}_write  (primary server)
 *
 * Usage:
 *   class BeneficiaryPersonalDetail extends Model
 *   {
 *       use ZoneAwareModel;
 *   }
 */
trait ZoneAwareModel
{
    /**
     * Override Eloquent's getConnectionName to route reads to the
     * zone's read connection based on the session district_id.
     *
     * @return string|null
     */
    public function getConnectionName()
    {
        // If a connection was explicitly set on this instance, respect it
        if ($this->connection) {
            return $this->connection;
        }

        try {
            return app(ZoneDatabaseManager::class)->getReadConnection();
        } catch (\Exception $e) {
            // If session is not available (e.g., CLI, queue), fall back to default
            return parent::getConnectionName();
        }
    }

    /**
     * Get the write connection name for mutation operations.
     *
     * @return string
     */
    public function getWriteConnectionName(): string
    {
        try {
            return app(ZoneDatabaseManager::class)->getWriteConnection();
        } catch (\Exception $e) {
            return parent::getConnectionName() ?? config('database.default');
        }
    }

    /**
     * Override save to use the write connection.
     *
     * @param  array  $options
     * @return bool
     */
    public function save(array $options = [])
    {
        $originalConnection = $this->connection;
        $this->connection = $this->getWriteConnectionName();

        try {
            return parent::save($options);
        } finally {
            $this->connection = $originalConnection;
        }
    }

    /**
     * Override delete to use the write connection.
     *
     * @return bool|null
     */
    public function delete()
    {
        $originalConnection = $this->connection;
        $this->connection = $this->getWriteConnectionName();

        try {
            return parent::delete();
        } finally {
            $this->connection = $originalConnection;
        }
    }

    /**
     * Override update to use the write connection.
     *
     * @param  array  $attributes
     * @param  array  $options
     * @return bool
     */
    public function update(array $attributes = [], array $options = [])
    {
        $originalConnection = $this->connection;
        $this->connection = $this->getWriteConnectionName();

        try {
            return parent::update($attributes, $options);
        } finally {
            $this->connection = $originalConnection;
        }
    }

    /**
     * Static helper: get a new query builder using the zone's read connection.
     *
     * @param  int|null  $districtId  Optional explicit district ID override.
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public static function onZoneRead(?int $districtId = null)
    {
        $connection = app(ZoneDatabaseManager::class)->getReadConnection($districtId);

        return static::on($connection);
    }

    /**
     * Static helper: get a new query builder using the zone's write connection.
     *
     * @param  int|null  $districtId  Optional explicit district ID override.
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public static function onZoneWrite(?int $districtId = null)
    {
        $connection = app(ZoneDatabaseManager::class)->getWriteConnection($districtId);

        return static::on($connection);
    }
}

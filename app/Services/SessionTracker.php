<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

class SessionTracker
{
    public static function store(int $userId, string $sessionId): void
    {
        if (config('session.driver') === 'redis') {
            $ttl = config('session.lifetime') * 60; // convert minutes → seconds
            $connectionName = config('session.connection') ?: config('cache.stores.redis.connection', 'default');
            Redis::connection($connectionName)->setex(self::trackerKey($userId), $ttl, $sessionId);
        }
    }

    public static function killOldSession(int $userId): bool
    {
        $driver = config('session.driver');

        if ($driver === 'redis') {
            $connectionName = config('session.connection') ?: config('cache.stores.redis.connection', 'default');
            $redisConnection = Redis::connection($connectionName);

            $trackerKey   = self::trackerKey($userId);
            $oldSessionId = $redisConnection->get($trackerKey);

            if (! $oldSessionId) {
                return false;
            }

            // Delete the actual session data from Redis using Laravel's Cache store
            // to ensure prefix and connection settings are handled correctly.
            $storeName = config('session.store') ?: 'redis';
            $cache = clone Cache::store($storeName);
            $store = $cache->getStore();
            $connection = config('session.connection');
            if ($connection && method_exists($store, 'setConnection')) {
                $store->setConnection($connection);
            }
            $cache->forget($oldSessionId);

            // Delete our tracker key
            $redisConnection->del($trackerKey);

            return true;
        }

        if ($driver === 'database') {
            $currentSessionId = session()->getId();
            $deleted = DB::table('sessions')
                ->where('user_id', $userId)
                ->where('id', '!=', $currentSessionId)
                ->delete();
            return $deleted > 0;
        }

        return false;
    }

    public static function clear(int $userId): void
    {
        if (config('session.driver') === 'redis') {
            $connectionName = config('session.connection') ?: config('cache.stores.redis.connection', 'default');
            Redis::connection($connectionName)->del(self::trackerKey($userId));
        }
        // Database driver: Laravel's session invalidate() handles cleanup automatically.
    }

    private static function trackerKey(int $userId): string
    {
        return 'user_session:' . $userId;
    }
}

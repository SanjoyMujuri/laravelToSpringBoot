<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;

class SessionTracker
{
    public static function store(int $userId, string $sessionId): void
    {
        if (config('session.driver') === 'redis') {
            $ttl = config('session.lifetime') * 60; // convert minutes → seconds
            $connectionName = config('session.connection') ?: config('cache.stores.redis.connection', 'default');
            $trackerKey = self::trackerKey($userId);
            Redis::connection($connectionName)->setex($trackerKey, $ttl, $sessionId);

            Log::info("SessionTracker::store", [
                'user_id' => $userId,
                'session_id' => $sessionId,
                'tracker_key' => $trackerKey,
                'connection' => $connectionName,
                'ttl' => $ttl,
            ]);
        }
    }

    public static function killOldSession(int $userId): bool
    {
        $driver = config('session.driver');
        Log::info("SessionTracker::killOldSession initiated", [
            'user_id' => $userId,
            'driver' => $driver,
        ]);

        if ($driver === 'redis') {
            $connectionName = config('session.connection') ?: config('cache.stores.redis.connection', 'default');
            $redisConnection = Redis::connection($connectionName);

            $trackerKey   = self::trackerKey($userId);
            $oldSessionId = $redisConnection->get($trackerKey);

            Log::info("SessionTracker::killOldSession Redis details", [
                'tracker_key' => $trackerKey,
                'old_session_id' => $oldSessionId,
                'connection' => $connectionName,
            ]);

            if (! $oldSessionId) {
                Log::info("SessionTracker::killOldSession: No old session ID found in tracker.");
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
            
            $deleted = $cache->forget($oldSessionId);
            // Delete our tracker key
            $trackerDeleted = $redisConnection->del($trackerKey);

            Log::info("SessionTracker::killOldSession Redis deletion outcome", [
                'session_deleted' => $deleted,
                'tracker_deleted' => $trackerDeleted,
                'store_name' => $storeName,
                'cache_prefix' => method_exists($store, 'getPrefix') ? $store->getPrefix() : 'unknown',
            ]);

            return true;
        }

        if ($driver === 'database') {
            $currentSessionId = session()->getId();
            $deleted = DB::table('sessions')
                ->where('user_id', $userId)
                ->where('id', '!=', $currentSessionId)
                ->delete();

            Log::info("SessionTracker::killOldSession DB deletion outcome", [
                'deleted_count' => $deleted,
                'current_session_id' => $currentSessionId,
            ]);

            return $deleted > 0;
        }

        return false;
    }

    public static function clear(int $userId): void
    {
        Log::info("SessionTracker::clear initiated", [
            'user_id' => $userId,
            'driver' => config('session.driver'),
        ]);

        if (config('session.driver') === 'redis') {
            $connectionName = config('session.connection') ?: config('cache.stores.redis.connection', 'default');
            $trackerKey = self::trackerKey($userId);
            $deleted = Redis::connection($connectionName)->del($trackerKey);

            Log::info("SessionTracker::clear Redis outcome", [
                'tracker_key' => $trackerKey,
                'deleted' => $deleted,
            ]);
        }
        // Database driver: Laravel's session invalidate() handles cleanup automatically.
    }

    private static function trackerKey(int $userId): string
    {
        return 'user_session:' . $userId;
    }
}

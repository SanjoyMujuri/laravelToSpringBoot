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
        $ttlMinutes = (int) config('session.lifetime', 120);
        $ttlSeconds = $ttlMinutes * 60;
        $trackerKey = self::trackerKey($userId);

        Cache::put($trackerKey, $sessionId, $ttlSeconds);

        if (config('session.driver') === 'redis') {
            try {
                $connectionName = config('session.connection') ?: 'default';
                Redis::connection($connectionName)->setex($trackerKey, $ttlSeconds, $sessionId);
            } catch (\Throwable $e) {
                // Fallback handled by Cache::put above
            }
        }
    }

    public static function getActiveSessionId(int $userId): ?string
    {
        $trackerKey = self::trackerKey($userId);

        if (config('session.driver') === 'redis') {
            try {
                $connectionName = config('session.connection') ?: 'default';
                $sessionId = Redis::connection($connectionName)->get($trackerKey);
                if ($sessionId) {
                    return $sessionId;
                }
            } catch (\Throwable $e) {
            }
        }

        $sessionId = Cache::get($trackerKey);
        if ($sessionId) {
            return $sessionId;
        }

        if (config('session.driver') === 'database') {
            return DB::table('sessions')
                ->where('user_id', $userId)
                ->orderBy('last_activity', 'desc')
                ->value('id');
        }

        return null;
    }

    public static function killOldSession(int $userId): bool
    {
        $driver = config('session.driver');
        $currentSessionId = session()->getId();
        $oldSessionId = self::getActiveSessionId($userId);

        $trackerKey = self::trackerKey($userId);
        Cache::forget($trackerKey);

        if ($driver === 'database') {
            DB::table('sessions')
                ->where('user_id', $userId)
                ->where('id', '!=', $currentSessionId)
                ->delete();
        }

        if ($driver === 'file') {
            if ($oldSessionId && $oldSessionId !== $currentSessionId) {
                $filePath = storage_path('framework/sessions/' . $oldSessionId);
                if (file_exists($filePath)) {
                    @unlink($filePath);
                }
            }
        }

        if ($driver === 'redis') {
            try {
                $connectionName = config('session.connection') ?: 'default';
                $redisConnection = Redis::connection($connectionName);
                $redisConnection->del($trackerKey);

                if ($oldSessionId && $oldSessionId !== $currentSessionId) {
                    try {
                        $storeName = config('session.store') ?: 'redis';
                        $cache = clone Cache::store($storeName);
                        $cache->forget($oldSessionId);
                    } catch (\Throwable $e) {
                    }
                    $redisConnection->del($oldSessionId);
                    $redisConnection->del('session:' . $oldSessionId);
                }
            } catch (\Throwable $e) {
            }
        }

        return true;
    }

    public static function clear(int $userId): void
    {
        $trackerKey = self::trackerKey($userId);
        Cache::forget($trackerKey);

        if (config('session.driver') === 'redis') {
            try {
                $connectionName = config('session.connection') ?: 'default';
                Redis::connection($connectionName)->del($trackerKey);
            } catch (\Throwable $e) {
            }
        }
    }

    private static function trackerKey(int $userId): string
    {
        return 'user_session:' . $userId;
    }
}


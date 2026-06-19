<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

class SessionTracker
{
    public static function store(int $userId, string $sessionId): void
    {
        if (config('session.driver') === 'redis') {
            $ttl = config('session.lifetime') * 60; // convert minutes → seconds
            Redis::setex(self::trackerKey($userId), $ttl, $sessionId);
        }
    }
    public static function killOldSession(int $userId): bool
    {
        $driver = config('session.driver');

        if ($driver === 'redis') {
            $trackerKey   = self::trackerKey($userId);
            $oldSessionId = Redis::get($trackerKey);

            if (! $oldSessionId) {
                return false;
            }

            $prefix = config('database.redis.options.prefix', 'laravel_database_');
            Redis::del($prefix . 'session:' . $oldSessionId);

            Redis::del($trackerKey);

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
            Redis::del(self::trackerKey($userId));
        }
        // Database driver: Laravel's session invalidate() handles cleanup automatically.
    }

    private static function trackerKey(int $userId): string
    {
        return 'user_session:' . $userId;
    }
}

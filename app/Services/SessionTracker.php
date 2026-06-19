<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

/**
 * SessionTracker — Driver-aware single-session management.
 *
 * Local  (SESSION_DRIVER=database): stores/removes session ID in `sessions` table via DB.
 * Live   (SESSION_DRIVER=redis):    stores/removes session ID via a Redis tracker key
 *                                   AND destroys the actual session key in Redis.
 */
class SessionTracker
{
    /**
     * Store the current session ID for a user after successful login.
     * Called from LogSuccessfulLogin listener.
     */
    public static function store(int $userId, string $sessionId): void
    {
        if (config('session.driver') === 'redis') {
            $ttl = config('session.lifetime') * 60; // convert minutes → seconds
            Redis::setex(self::trackerKey($userId), $ttl, $sessionId);
        }
        // Database driver: Laravel already writes user_id to the sessions table,
        // so no extra work needed for tracking.
    }

    /**
     * Kill the previous session of a user (called from continueLogin).
     * Returns true if an old session was found and removed.
     */
    public static function killOldSession(int $userId): bool
    {
        $driver = config('session.driver');

        if ($driver === 'redis') {
            $trackerKey   = self::trackerKey($userId);
            $oldSessionId = Redis::get($trackerKey);

            if (! $oldSessionId) {
                return false;
            }

            // Delete the actual session data from Redis
            $prefix = config('database.redis.options.prefix', 'laravel_database_');
            Redis::del($prefix . 'session:' . $oldSessionId);

            // Delete our tracker key
            Redis::del($trackerKey);

            return true;
        }

        // Database driver: delete all OTHER sessions belonging to this user
        // (exclude current request session so Device 2 is not accidentally removed)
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

    /**
     * Clear the session tracker for a user on logout / timeout.
     */
    public static function clear(int $userId): void
    {
        if (config('session.driver') === 'redis') {
            Redis::del(self::trackerKey($userId));
        }
        // Database driver: Laravel's session invalidate() handles cleanup automatically.
    }

    /**
     * Redis tracker key for a given user ID.
     */
    private static function trackerKey(int $userId): string
    {
        return 'user_session:' . $userId;
    }
}

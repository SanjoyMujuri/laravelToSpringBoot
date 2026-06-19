<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

class SysDiagSessionProfilerController extends Controller
{
    public function inspect(Request $request)
    {
        $config = [
            'driver' => config('session.driver'),
            'lifetime' => config('session.lifetime'),
            'connection' => config('session.connection'),
            'store' => config('session.store'),
            'redis_prefix' => config('database.redis.options.prefix'),
            'cache_prefix' => config('cache.prefix'),
        ];

        $inspection = null;
        $userId = $request->get('user_id');

        if ($userId) {
            try {
                $inspection = [
                    'user_id' => $userId,
                    'connection_test' => 'FAILED',
                    'redis_error' => null,
                    'tracker_key' => 'user_session:' . $userId,
                    'old_session_id' => null,
                    'exists_in_default' => false,
                    'exists_in_cache_conn' => false,
                    'exists_in_cache_store' => false,
                    'default_keys' => [],
                    'cache_keys' => [],
                    'all_user_session_keys' => [],
                    'store_name' => config('session.store') ?: 'redis',
                    'details' => [],
                ];

                if (config('session.driver') === 'redis') {
                    // 1. Session Redis Connection Test & Tracker retrieval
                    try {
                        $connectionName = config('session.connection') ?: 'default';
                        $redisConnection = Redis::connection($connectionName);
                        
                        // Test Write/Read
                        $redisConnection->setex('diagnostic_test_key', 60, 'Working!');
                        $testVal = $redisConnection->get('diagnostic_test_key');
                        if ($testVal === 'Working!') {
                            $inspection['connection_test'] = 'SUCCESS';
                        }

                        // Get tracker values
                        $oldSessionId = $redisConnection->get($inspection['tracker_key']);
                        $inspection['old_session_id'] = is_string($oldSessionId) ? $oldSessionId : null;
                        
                        // Scan for matching keys
                        $keys = $redisConnection->keys('*user_session*');
                        $inspection['all_user_session_keys'] = is_array($keys) ? $keys : [];
                    } catch (\Throwable $e) {
                        $inspection['redis_error'] = 'Session connection error: ' . $e->getMessage();
                    }

                    // 2. Check existence on default connection (DB 0)
                    if (!empty($inspection['old_session_id'])) {
                        try {
                            $defaultRedis = Redis::connection('default');
                            $inspection['exists_in_default'] = $defaultRedis->exists($inspection['old_session_id']) || $defaultRedis->exists('session:' . $inspection['old_session_id']);
                            $defaultKeys = $defaultRedis->keys('*' . $inspection['old_session_id'] . '*');
                            $inspection['default_keys'] = is_array($defaultKeys) ? $defaultKeys : [];
                        } catch (\Throwable $e) {
                            $inspection['details'][] = 'Default connection (DB 0) error: ' . $e->getMessage();
                        }
                    }

                    // 3. Check existence on cache connection (DB 1)
                    if (!empty($inspection['old_session_id'])) {
                        try {
                            $cacheRedis = Redis::connection('cache');
                            $inspection['exists_in_cache_conn'] = $cacheRedis->exists($inspection['old_session_id']) || $cacheRedis->exists('session:' . $inspection['old_session_id']);
                            $cacheKeys = $cacheRedis->keys('*' . $inspection['old_session_id'] . '*');
                            $inspection['cache_keys'] = is_array($cacheKeys) ? $cacheKeys : [];
                        } catch (\Throwable $e) {
                            $inspection['details'][] = 'Cache connection (DB 1) error: ' . $e->getMessage();
                        }
                    }

                    // 4. Check via Cache store
                    if (!empty($inspection['old_session_id'])) {
                        try {
                            $cache = Cache::store($inspection['store_name']);
                            $inspection['exists_in_cache_store'] = $cache->has($inspection['old_session_id']);
                        } catch (\Throwable $e) {
                            $inspection['details'][] = 'Cache store check error: ' . $e->getMessage();
                        }
                    }
                } else if (config('session.driver') === 'database') {
                    try {
                        $sessions = DB::table('sessions')
                            ->where('user_id', $userId)
                            ->get();
                        
                        $inspection['connection_test'] = 'SUCCESS'; // DB driver is active
                        $inspection['default_keys'] = $sessions->pluck('id')->toArray(); // pluck only string IDs
                        $inspection['exists_in_default'] = count($inspection['default_keys']) > 0;
                    } catch (\Throwable $e) {
                        $inspection['redis_error'] = 'Database driver error: ' . $e->getMessage();
                    }
                }

                // Dump successfully gathered information
                dd([
                    'status' => 'success_inspection',
                    'config' => $config,
                    'inspection' => $inspection,
                ]);

            } catch (\Throwable $e) {
                // Dump any fatal error/exception that crashed the inspection code
                dd([
                    'status' => 'fatal_crashed',
                    'error_message' => $e->getMessage(),
                    'error_file' => $e->getFile(),
                    'error_line' => $e->getLine(),
                    'trace' => $e->getTraceAsString(),
                ]);
            }
        }

        return view('auth.debug-session', compact('config', 'inspection'));
    }
}

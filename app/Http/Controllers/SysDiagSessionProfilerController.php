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
            ];

            if (config('session.driver') === 'redis') {
                try {
                    $connectionName = config('session.connection') ?: 'default';
                    $redisConnection = Redis::connection($connectionName);
                    
                    // 1. Test Write/Read
                    $redisConnection->setex('diagnostic_test_key', 60, 'Working!');
                    $testVal = $redisConnection->get('diagnostic_test_key');
                    if ($testVal === 'Working!') {
                        $inspection['connection_test'] = 'SUCCESS';
                    }

                    // Get tracker values
                    $oldSessionId = $redisConnection->get($inspection['tracker_key']);
                    $inspection['old_session_id'] = $oldSessionId;
                    
                    // Scan for matching keys
                    $inspection['all_user_session_keys'] = $redisConnection->keys('*user_session*');
                    
                    if ($oldSessionId) {
                        // Check existence on default connection (DB 0)
                        $defaultRedis = Redis::connection('default');
                        $inspection['exists_in_default'] = $defaultRedis->exists($oldSessionId) || $defaultRedis->exists('session:' . $oldSessionId);
                        $inspection['default_keys'] = $defaultRedis->keys('*' . $oldSessionId . '*');
                        
                        // Check existence on cache connection (DB 1)
                        $cacheRedis = Redis::connection('cache');
                        $inspection['exists_in_cache_conn'] = $cacheRedis->exists($oldSessionId) || $cacheRedis->exists('session:' . $oldSessionId);
                        $inspection['cache_keys'] = $cacheRedis->keys('*' . $oldSessionId . '*');
                        
                        // Check via Cache store
                        $cache = clone Cache::store($inspection['store_name']);
                        $store = $cache->getStore();
                        $connection = config('session.connection');
                        if (method_exists($store, 'setConnection')) {
                            $store->setConnection($connection);
                        }
                        $inspection['exists_in_cache_store'] = $cache->has($oldSessionId);
                    }
                } catch (\Exception $e) {
                    $inspection['redis_error'] = $e->getMessage();
                }
            } else if (config('session.driver') === 'database') {
                try {
                    $sessions = DB::table('sessions')
                        ->where('user_id', $userId)
                        ->get();
                    
                    $inspection['connection_test'] = 'SUCCESS'; // DB driver is active
                    $inspection['default_keys'] = $sessions->toArray(); // reuse default_keys for DB session listings
                    $inspection['exists_in_default'] = $sessions->count() > 0;
                } catch (\Exception $e) {
                    $inspection['redis_error'] = $e->getMessage();
                }
            }
        }

        return view('auth.debug-session', compact('config', 'inspection'));
    }
}

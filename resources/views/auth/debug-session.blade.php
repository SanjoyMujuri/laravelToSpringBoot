<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-950">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Session & Redis Diagnostic Profiler</title>
    <!-- Style Css -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        .glass-panel {
            background: rgba(15, 23, 42, 0.65);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
    </style>
</head>
<body class="h-full text-slate-100 font-sans">
    <div class="min-h-screen flex flex-col justify-between py-8 px-4 sm:px-6 lg:px-8">
        
        <!-- Header -->
        <header class="max-w-7xl mx-auto w-full flex items-center justify-between border-b border-slate-800 pb-6 mb-8">
            <div class="flex items-center gap-3">
                <div class="h-10 w-10 rounded-xl bg-violet-600 flex items-center justify-center shadow-lg shadow-violet-500/20">
                    <svg class="h-6 w-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                    </svg>
                </div>
                <div>
                    <h1 class="text-xl font-bold tracking-tight bg-gradient-to-r from-violet-400 via-indigo-200 to-emerald-400 bg-clip-text text-transparent">Session Diagnostic Profiler</h1>
                    <p class="text-xs text-slate-400">Live environment status & key validation</p>
                </div>
            </div>
            <div class="text-xs text-slate-500">
                Current server time: {{ now()->format('Y-m-d H:i:s T') }}
            </div>
        </header>

        <!-- Main Content -->
        <main class="max-w-7xl mx-auto w-full flex-grow grid grid-cols-1 lg:grid-cols-3 gap-8">
            
            <!-- Left Panel: Configuration Info -->
            <div class="lg:col-span-1 space-y-6">
                <div class="glass-panel rounded-2xl p-6 shadow-xl">
                    <h2 class="text-lg font-semibold text-violet-400 mb-4 flex items-center gap-2">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        Environment Settings
                    </h2>
                    
                    <div class="space-y-4">
                        <div class="border-b border-slate-800 pb-3">
                            <span class="text-xs text-slate-400 block mb-1">Session Driver</span>
                            <span class="text-sm font-semibold tracking-wide font-mono px-2 py-0.5 rounded bg-violet-950/50 text-violet-300 border border-violet-800/30">{{ $config['driver'] }}</span>
                        </div>
                        <div class="border-b border-slate-800 pb-3">
                            <span class="text-xs text-slate-400 block mb-1">Session Lifetime</span>
                            <span class="text-sm font-semibold text-slate-200">{{ $config['lifetime'] }} minutes</span>
                        </div>
                        <div class="border-b border-slate-800 pb-3">
                            <span class="text-xs text-slate-400 block mb-1">Session Connection</span>
                            <span class="text-sm font-semibold text-slate-200 font-mono">{{ $config['connection'] ?: 'null (uses default connection)' }}</span>
                        </div>
                        <div class="border-b border-slate-800 pb-3">
                            <span class="text-xs text-slate-400 block mb-1">Session Store</span>
                            <span class="text-sm font-semibold text-slate-200 font-mono">{{ $config['store'] ?: 'null (falls back to redis)' }}</span>
                        </div>
                        <div class="border-b border-slate-800 pb-3">
                            <span class="text-xs text-slate-400 block mb-1">Redis Connection Prefix</span>
                            <span class="text-sm font-semibold text-slate-200 font-mono">{{ $config['redis_prefix'] ?: 'not set' }}</span>
                        </div>
                        <div>
                            <span class="text-xs text-slate-400 block mb-1">Cache Prefix</span>
                            <span class="text-sm font-semibold text-slate-200 font-mono">{{ $config['cache_prefix'] ?: 'empty' }}</span>
                        </div>
                    </div>
                </div>

                <!-- Inspect Box -->
                <div class="glass-panel rounded-2xl p-6 shadow-xl">
                    <h2 class="text-lg font-semibold text-emerald-400 mb-4 flex items-center gap-2">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        Inspect User Session
                    </h2>
                    
                    <form action="{{ route('debug-session-logs') }}" method="GET" class="space-y-4">
                        <div>
                            <label for="user_id" class="text-xs text-slate-400 block mb-1">Enter User ID</label>
                            <input type="number" name="user_id" id="user_id" value="{{ request('user_id') }}" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-2.5 text-slate-200 focus:outline-none focus:ring-2 focus:ring-violet-500 focus:border-transparent transition-all font-mono" placeholder="e.g. 19" required>
                        </div>
                        <button type="submit" class="w-full bg-gradient-to-r from-violet-600 to-indigo-600 hover:from-violet-500 hover:to-indigo-500 text-white font-semibold py-2.5 px-4 rounded-xl shadow-lg hover:shadow-violet-600/20 active:scale-[0.98] transition-all">
                            Run Inspection
                        </button>
                    </form>
                </div>
            </div>

            <!-- Right Panel: Inspection Results -->
            <div class="lg:col-span-2 space-y-6">
                
                @if(isset($inspection))
                    <div class="glass-panel rounded-2xl p-6 shadow-xl space-y-6">
                        <div class="flex items-center justify-between border-b border-slate-800 pb-4">
                            <h2 class="text-xl font-bold text-slate-200">
                                Inspection Results for User ID: <span class="text-indigo-400 font-mono">{{ $inspection['user_id'] }}</span>
                            </h2>
                            @if($inspection['connection_test'] === 'SUCCESS')
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                                    <span class="h-2 w-2 rounded-full bg-emerald-400 animate-pulse"></span>
                                    Redis Active
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-red-500/10 text-red-400 border border-red-500/20">
                                    <span class="h-2 w-2 rounded-full bg-red-500"></span>
                                    Redis Offline
                                </span>
                            @endif
                        </div>

                        @if($inspection['redis_error'])
                            <div class="bg-red-950/30 border border-red-800/40 rounded-xl p-4 text-sm text-red-300">
                                <strong>Redis Connection Error:</strong> {{ $inspection['redis_error'] }}
                            </div>
                        @else
                            @if(!empty($inspection['details']))
                                <div class="bg-amber-950/30 border border-amber-800/40 rounded-xl p-4 text-sm text-amber-300 mb-6">
                                    <strong class="block mb-1">Diagnostic Warnings:</strong>
                                    <ul class="list-disc list-inside space-y-1 font-mono text-xs">
                                        @foreach($inspection['details'] as $warn)
                                            <li>{{ $warn }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            <!-- Key Details -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div class="bg-slate-900/50 border border-slate-800 rounded-xl p-4">
                                    <span class="text-xs text-slate-400 block mb-1">Tracker Key</span>
                                    <span class="text-sm font-semibold font-mono text-slate-200">{{ $inspection['tracker_key'] }}</span>
                                </div>
                                <div class="bg-slate-900/50 border border-slate-800 rounded-xl p-4">
                                    <span class="text-xs text-slate-400 block mb-1">Tracker Value (Session ID)</span>
                                    <span class="text-sm font-semibold font-mono text-slate-200 block break-all">
                                        {!! $inspection['old_session_id'] ? e($inspection['old_session_id']) : '<span class="text-slate-500 italic">Not Found / Empty</span>' !!}
                                    </span>
                                </div>
                            </div>

                            <!-- Existence Checks -->
                            @if($inspection['old_session_id'])
                                <div>
                                    <h3 class="text-sm font-semibold text-slate-400 mb-3">Key Existence Check in Redis DBs</h3>
                                    <div class="space-y-3">
                                        <div class="flex items-center justify-between p-3.5 rounded-xl bg-slate-900/30 border border-slate-800">
                                            <div>
                                                <span class="text-sm font-medium text-slate-200 block">Database 0 (Default Connection)</span>
                                                <span class="text-xs text-slate-400">Used by Laravel Session driver when connection is null</span>
                                            </div>
                                            <div>
                                                @if($inspection['exists_in_default'])
                                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">FOUND (ACTIVE)</span>
                                                @else
                                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-red-500/10 text-red-400 border border-red-500/20">NOT FOUND</span>
                                                @endif
                                            </div>
                                        </div>

                                        <div class="flex items-center justify-between p-3.5 rounded-xl bg-slate-900/30 border border-slate-800">
                                            <div>
                                                <span class="text-sm font-medium text-slate-200 block">Database 1 (Cache Connection)</span>
                                                <span class="text-xs text-slate-400">Standard Redis Cache store connection</span>
                                            </div>
                                            <div>
                                                @if($inspection['exists_in_cache_conn'])
                                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">FOUND</span>
                                                @else
                                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-red-500/10 text-red-400 border border-red-500/20">NOT FOUND</span>
                                                @endif
                                            </div>
                                        </div>

                                        <div class="flex items-center justify-between p-3.5 rounded-xl bg-slate-900/30 border border-slate-800">
                                            <div>
                                                <span class="text-sm font-medium text-slate-200 block">Laravel Cache Store ('{{ $inspection['store_name'] }}')</span>
                                                <span class="text-xs text-slate-400">Resolved via Cache store abstraction</span>
                                            </div>
                                            <div>
                                                @if($inspection['exists_in_cache_store'])
                                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">FOUND</span>
                                                @else
                                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-red-500/10 text-red-400 border border-red-500/20">NOT FOUND</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Actual Redis Keys found -->
                                <div class="space-y-4">
                                    <div>
                                        <span class="text-xs text-slate-400 block mb-1">Found keys matching Session ID in Database 0 (default):</span>
                                        <div class="bg-slate-950 border border-slate-800 rounded-xl p-3 font-mono text-xs text-indigo-300 block break-all">
                                            {{ !empty($inspection['default_keys']) ? implode(', ', $inspection['default_keys']) : 'None' }}
                                        </div>
                                    </div>
                                    <div>
                                        <span class="text-xs text-slate-400 block mb-1">Found keys matching Session ID in Database 1 (cache):</span>
                                        <div class="bg-slate-950 border border-slate-800 rounded-xl p-3 font-mono text-xs text-indigo-300 block break-all">
                                            {{ !empty($inspection['cache_keys']) ? implode(', ', $inspection['cache_keys']) : 'None' }}
                                        </div>
                                    </div>
                                </div>
                            @endif

                            <!-- Scanning user_sessions -->
                            <div>
                                <h3 class="text-sm font-semibold text-slate-400 mb-3">All Active Tracked Session Keys in Redis</h3>
                                <div class="bg-slate-950 border border-slate-800 rounded-xl p-4 font-mono text-xs text-violet-300 space-y-1 max-h-40 overflow-y-auto">
                                    @if(!empty($inspection['all_user_session_keys']))
                                        @foreach($inspection['all_user_session_keys'] as $k)
                                            <div class="flex items-center justify-between">
                                                <span>{{ $k }}</span>
                                                @if(\Illuminate\Support\Str::endsWith((string)$k, ':' . $inspection['user_id']))
                                                    <span class="text-xs text-emerald-400 font-bold">(Currently Inspected)</span>
                                                @endif
                                            </div>
                                        @endforeach
                                    @else
                                        <span class="text-slate-500 italic">No tracked sessions found in Redis connection.</span>
                                    @endif
                                </div>
                            </div>
                        @endif

                    </div>
                @else
                    <div class="glass-panel rounded-2xl p-8 shadow-xl flex flex-col items-center justify-center text-center h-80">
                        <div class="h-12 w-12 rounded-full bg-slate-900 border border-slate-700 flex items-center justify-center text-slate-400 mb-4 animate-bounce">
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <h3 class="text-lg font-semibold text-slate-200">No Active Inspection</h3>
                        <p class="text-sm text-slate-400 max-w-sm mt-1">Please enter a User ID in the left panel and click 'Run Inspection' to analyze session health.</p>
                    </div>
                @endif
                
            </div>
        </main>

        <!-- Footer -->
        <footer class="max-w-7xl mx-auto w-full text-center border-t border-slate-800 pt-6 mt-8 text-xs text-slate-500">
            Social Registry & DBT System | Security Diagnostics Tools
        </footer>

    </div>
</body>
</html>

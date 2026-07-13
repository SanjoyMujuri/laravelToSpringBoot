<div class="min-h-screen bg-slate-900 text-slate-100 font-sans p-6 lg:p-8">
    <!-- Google Fonts Outfit & JetBrains Mono -->
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap');
        .font-outfit { font-family: 'Outfit', sans-serif; }
        .font-mono-custom { font-family: 'JetBrains Mono', monospace; }
        .glass-panel {
            background: rgba(30, 41, 59, 0.7);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
    </style>

    <div class="max-w-7xl mx-auto space-y-8 font-outfit">
        <!-- Header Section -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-slate-800/50 p-6 rounded-3xl border border-slate-700/50 backdrop-blur-md">
            <div>
                <h1 class="text-3xl font-extrabold tracking-tight bg-gradient-to-r from-cyan-400 via-blue-500 to-indigo-500 bg-clip-text text-transparent">
                    Elasticsearch Dev Studio
                </h1>
                <p class="text-slate-400 mt-1 text-sm">
                    Interactive API search playground.
                </p>
            </div>
            
            <!-- Connection Status Badge -->
            <div class="flex items-center gap-3">
                <div class="glass-panel px-4 py-2.5 rounded-2xl flex items-center gap-2">
                    <span class="relative flex h-3 w-3">
                        @if($connectionStatus)
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-3 w-3 bg-emerald-500"></span>
                        @else
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-rose-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-3 w-3 bg-rose-500"></span>
                        @endif
                    </span>
                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-300">
                        {{ $connectionStatus ? 'Node Active' : 'Node Offline' }}
                    </span>
                </div>
                <button wire:click="testConnection" class="p-2.5 rounded-2xl bg-slate-800 border border-slate-700 text-slate-300 hover:text-white hover:bg-slate-700 transition-all duration-200 shadow-lg">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-5 h-5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                    </svg>
                </button>
            </div>
        </div>

        @if($connectionError)
            <!-- Connection Error Banner -->
            <div class="bg-rose-950/40 border border-rose-800/80 rounded-2xl p-4 flex gap-3 text-rose-300 animate-pulse">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-6 h-6 shrink-0">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                </svg>
                <div class="text-sm font-mono-custom">
                    <span class="font-bold font-outfit text-rose-200">Elasticsearch Node Unreachable:</span> {{ $connectionError }}
                </div>
            </div>
        @endif

        <!-- Connection settings managed via environment variables -->

        <!-- Search Area -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Form Block -->
            <div class="glass-panel p-6 rounded-3xl h-fit space-y-6">
                <div class="pb-4 border-b border-slate-800">
                    <h3 class="text-lg font-bold text-slate-100">Query Parameters</h3>
                </div>

                <form wire:submit.prevent="runSingleSearch" class="space-y-5">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2 font-outfit">Elasticsearch Index</label>
                        <select wire:model="elkIndex" class="w-full bg-slate-900 border border-slate-700 focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 rounded-xl px-4 py-3 text-sm text-slate-200 transition-all font-outfit">
                            @foreach(config('services.elk.indices', []) as $index)
                                <option value="{{ $index }}">{{ $index }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2 font-outfit">Search Attribute</label>
                        <select wire:model="searchField" class="w-full bg-slate-900 border border-slate-700 focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 rounded-xl px-4 py-3 text-sm text-slate-200 transition-all font-outfit">
                            <option value="aadhaar_no">Aadhaar Number (aadhaar_no)</option>
                            <option value="mobile_no">Mobile Number (mobile_no)</option>
                            <option value="app_serial">Application Serial (app_serial)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2 font-outfit">Search Value</label>
                        <input type="text" wire:model="searchValue" class="w-full bg-slate-900 border border-slate-700 focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 rounded-xl px-4 py-3 text-sm text-slate-200 placeholder-slate-600 font-mono-custom transition-all" placeholder="e.g. 0000000">
                    </div>

                    <button type="submit" class="w-full bg-gradient-to-r from-cyan-500 to-blue-600 hover:from-cyan-400 hover:to-blue-500 text-white font-bold py-3.5 px-4 rounded-xl shadow-lg shadow-cyan-950/50 hover:shadow-cyan-900/50 transition-all duration-200 flex items-center justify-center gap-2 transform active:scale-98">
                        <svg wire:loading wire:target="runSingleSearch" class="animate-spin h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <span wire:loading.remove wire:target="runSingleSearch">Execute Search</span>
                        <span wire:loading wire:target="runSingleSearch">Querying Node...</span>
                    </button>
                </form>
            </div>

            <!-- Response Block -->
            <div class="lg:col-span-2 glass-panel rounded-3xl flex flex-col overflow-hidden min-h-[400px]">
                <div class="px-6 py-4 bg-slate-800/40 border-b border-slate-800 flex items-center justify-between">
                    <h3 class="text-lg font-bold text-slate-100">Response Payload</h3>
                    @if($timeTaken)
                        <span class="text-xs font-semibold font-mono-custom bg-cyan-950/80 border border-cyan-800/80 text-cyan-400 px-3 py-1 rounded-lg">
                            {{ $timeTaken }} ms
                        </span>
                    @endif
                </div>

                <div class="flex-1 p-6 overflow-y-auto max-h-[500px] bg-slate-950/80 text-cyan-400 font-mono-custom text-sm">
                    @if($singleResult)
                        <pre><code>{{ json_encode($singleResult, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</code></pre>
                    @elseif($errorMessage)
                        <div class="text-rose-400 p-4 border border-rose-900/60 bg-rose-950/30 rounded-2xl">
                            {{ $errorMessage }}
                        </div>
                    @else
                        <div class="h-full flex flex-col items-center justify-center text-slate-500 space-y-3">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-12 h-12 text-slate-600 animate-pulse">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17.25 6.75 22.5 12l-5.25 5.25m-10.5 0L1.5 12l5.25-5.25m7.5-3-4.5 16.5" />
                            </svg>
                            <span>Ready to search. Execute a query to view results.</span>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

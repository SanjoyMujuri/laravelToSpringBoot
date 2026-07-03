<div class="min-h-screen bg-slate-900 text-slate-100 font-sans p-6 lg:p-8" x-data="{ activeTab: 'single' }">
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
                    Interactive API search playground & bulk file processing node.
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

        <!-- Node & Query Configuration -->
        <div class="glass-panel p-6 rounded-3xl space-y-6">
            <div class="flex items-center gap-2 pb-4 border-b border-slate-800">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-6 h-6 text-cyan-400">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.324.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.43l-1.003.828c-.293.241-.438.613-.43.992a7.723 7.723 0 0 1 0 .255c-.008.378.137.75.43.991l1.004.827c.424.35.534.954.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.47 6.47 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.281c-.09.543-.56.94-1.11.94h-2.594c-.55 0-1.019-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.43l1.004-.827c.292-.24.437-.613.43-.991a6.936 6.936 0 0 1 0-.255c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.086.22-.128.332-.183.582-.495.644-.869l.214-1.28Z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                </svg>
                <h2 class="text-xl font-bold text-slate-100">Connection Settings</h2>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2">ES Host Endpoint</label>
                    <input type="text" wire:model="elkHost" class="w-full bg-slate-900 border border-slate-700 focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 rounded-xl px-4 py-3 text-sm text-slate-200 placeholder-slate-600 transition-all font-mono-custom" placeholder="http://127.0.0.1:9200">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2">Index Name</label>
                    <input type="text" wire:model="elkIndex" class="w-full bg-slate-900 border border-slate-700 focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 rounded-xl px-4 py-3 text-sm text-slate-200 placeholder-slate-600 transition-all font-mono-custom" placeholder="e.g. index_name">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2">Username (Optional)</label>
                    <input type="text" wire:model="elkUsername" class="w-full bg-slate-900 border border-slate-700 focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 rounded-xl px-4 py-3 text-sm text-slate-200 placeholder-slate-600 transition-all font-mono-custom">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2">Password (Optional)</label>
                    <input type="password" wire:model="elkPassword" class="w-full bg-slate-900 border border-slate-700 focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 rounded-xl px-4 py-3 text-sm text-slate-200 placeholder-slate-600 transition-all font-mono-custom">
                </div>
            </div>
        </div>

        <!-- Mode Selector Tabs -->
        <div class="flex border-b border-slate-800 gap-4">
            <button @click="activeTab = 'single'" :class="activeTab === 'single' ? 'border-cyan-500 text-cyan-400' : 'border-transparent text-slate-400 hover:text-slate-200'" class="pb-4 px-2 font-semibold text-lg border-b-2 transition-all duration-150">
                Single Value Lookup
            </button>
            <button @click="activeTab = 'bulk'" :class="activeTab === 'bulk' ? 'border-cyan-500 text-cyan-400' : 'border-transparent text-slate-400 hover:text-slate-200'" class="pb-4 px-2 font-semibold text-lg border-b-2 transition-all duration-150">
                Bulk File Process (.csv, .txt)
            </button>
        </div>

        <!-- Single Search Area -->
        <div x-show="activeTab === 'single'" class="grid grid-cols-1 lg:grid-cols-3 gap-6" x-transition>
            <!-- Form Block -->
            <div class="glass-panel p-6 rounded-3xl h-fit space-y-6">
                <div class="pb-4 border-b border-slate-800">
                    <h3 class="text-lg font-bold text-slate-100">Query Parameters</h3>
                </div>

                <form wire:submit.prevent="runSingleSearch" class="space-y-5">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2">Target Property/Field</label>
                        <input type="text" wire:model="searchField" class="w-full bg-slate-900 border border-slate-700 focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 rounded-xl px-4 py-3 text-sm text-slate-200 placeholder-slate-600 font-mono-custom transition-all" placeholder="e.g. aadhaar_no">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2">Search Value</label>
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

        <!-- Bulk Search Area -->
        <div x-show="activeTab === 'bulk'" class="space-y-6" x-transition>
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Bulk Config -->
                <div class="glass-panel p-6 rounded-3xl h-fit space-y-6">
                    <div class="pb-4 border-b border-slate-800">
                        <h3 class="text-lg font-bold text-slate-100">Bulk Parameters</h3>
                    </div>

                    <form wire:submit.prevent="runBulkSearch" class="space-y-5">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2">Target Property/Field</label>
                            <input type="text" wire:model="searchField" class="w-full bg-slate-900 border border-slate-700 focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 rounded-xl px-4 py-3 text-sm text-slate-200 placeholder-slate-600 font-mono-custom transition-all" placeholder="e.g. aadhaar_no">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2">Upload Source File (.csv, .txt)</label>
                            <div class="relative w-full h-32 border-2 border-dashed border-slate-700 hover:border-cyan-500 bg-slate-950/40 rounded-2xl flex flex-col items-center justify-center transition-all cursor-pointer overflow-hidden">
                                <input type="file" wire:model="uploadFile" class="absolute inset-0 opacity-0 cursor-pointer w-full h-full">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-8 h-8 text-slate-500 mb-2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 16.5V9.75m0 0 3 3m-3-3-3 3M6.75 19.5a4.5 4.5 0 0 1-1.41-8.775 5.25 5.25 0 0 1 10.233-2.33 3 3 0 0 1 3.758 3.848A3.752 3.752 0 0 1 18 19.5H6.75Z" />
                                </svg>
                                @if($uploadFile)
                                    <span class="text-xs text-cyan-400 font-semibold truncate px-4">{{ $uploadFile->getClientOriginalName() }}</span>
                                @else
                                    <span class="text-xs text-slate-400">Click or drag file here</span>
                                    <span class="text-[10px] text-slate-600 mt-1">Maximum 10MB</span>
                                @endif
                            </div>
                            @error('uploadFile') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        @if(!empty($csvHeaders))
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2">Select Key Column</label>
                                <select wire:model="selectedColumn" class="w-full bg-slate-900 border border-slate-700 focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 rounded-xl px-4 py-3 text-sm text-slate-200 transition-all font-mono-custom">
                                    @foreach($csvHeaders as $header)
                                        <option value="{{ $header }}">{{ $header }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        <button type="submit" :disabled="{{ $isProcessing ? 'true' : 'false' }}" class="w-full bg-gradient-to-r from-cyan-500 to-indigo-600 hover:from-cyan-400 hover:to-indigo-500 text-white font-bold py-3.5 px-4 rounded-xl shadow-lg shadow-cyan-950/50 transition-all duration-200 flex items-center justify-center gap-2 disabled:opacity-50">
                            @if($isProcessing)
                                <svg class="animate-spin h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                <span>Processing...</span>
                            @else
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5.25 5.653c0-.856.917-1.398 1.667-.986l11.54 6.347a1.125 1.125 0 0 1 0 1.972l-11.54 6.347a1.125 1.125 0 0 1-1.667-.986V5.653Z" />
                                </svg>
                                <span>Start Batch Search</span>
                            @endif
                        </button>
                    </form>
                </div>

                <!-- Stats Dashboard -->
                <div class="lg:col-span-2 flex flex-col gap-6">
                    <div class="grid grid-cols-3 gap-5">
                        <div class="glass-panel p-5 rounded-2xl flex flex-col justify-between">
                            <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Total Queried</span>
                            <span class="text-3xl font-bold text-slate-100 mt-2">{{ count($bulkResults) }}</span>
                        </div>
                        <div class="glass-panel p-5 rounded-2xl flex flex-col justify-between">
                            <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Matches Found</span>
                            <span class="text-3xl font-bold text-emerald-400 mt-2">
                                {{ collect($bulkResults)->where('status', 'Matched')->count() }}
                            </span>
                        </div>
                        <div class="glass-panel p-5 rounded-2xl flex flex-col justify-between">
                            <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Time Elapsed</span>
                            <span class="text-3xl font-bold text-cyan-400 mt-2">
                                {{ $timeTaken ? $timeTaken . 'ms' : '0.0ms' }}
                            </span>
                        </div>
                    </div>

                    @if(!empty($bulkResults))
                        <!-- Bulk Results Table -->
                        <div class="glass-panel rounded-3xl overflow-hidden flex flex-col flex-1">
                            <div class="px-6 py-4 bg-slate-800/40 border-b border-slate-800 flex items-center justify-between shrink-0">
                                <h3 class="text-lg font-bold text-slate-100">Batch Matches</h3>
                                <button wire:click="exportBulkResults" class="inline-flex items-center gap-2 bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold px-4 py-2 rounded-xl transition-all shadow-md shadow-emerald-950/50">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                                    </svg>
                                    Export Matched CSV
                                </button>
                            </div>

                            <div class="flex-1 overflow-y-auto max-h-[360px]">
                                <table class="w-full text-left border-collapse">
                                    <thead class="bg-slate-950/60 sticky top-0 border-b border-slate-800">
                                        <tr>
                                            <th class="px-6 py-3.5 text-xs font-bold uppercase tracking-wider text-slate-400">Search Key</th>
                                            <th class="px-6 py-3.5 text-xs font-bold uppercase tracking-wider text-slate-400">Status</th>
                                            <th class="px-6 py-3.5 text-xs font-bold uppercase tracking-wider text-slate-400">Matches</th>
                                            <th class="px-6 py-3.5 text-xs font-bold uppercase tracking-wider text-slate-400">Retrieved Fields</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-800/50">
                                        @foreach($bulkResults as $row)
                                            <tr class="hover:bg-slate-800/30 transition-colors">
                                                <td class="px-6 py-4 font-mono-custom text-sm text-slate-300">
                                                    {{ $row['search_value'] }}
                                                </td>
                                                <td class="px-6 py-4 text-xs font-bold">
                                                    @if($row['status'] === 'Matched')
                                                        <span class="bg-emerald-950/60 text-emerald-400 border border-emerald-800/50 px-2.5 py-1 rounded-full uppercase tracking-wide">
                                                            Found
                                                        </span>
                                                    @else
                                                        <span class="bg-rose-950/60 text-rose-400 border border-rose-800/50 px-2.5 py-1 rounded-full uppercase tracking-wide">
                                                            Missing
                                                        </span>
                                                    @endif
                                                </td>
                                                <td class="px-6 py-4 text-sm font-semibold text-slate-200">
                                                    {{ $row['match_count'] }}
                                                </td>
                                                <td class="px-6 py-4 text-xs text-slate-400 max-w-xs truncate font-mono-custom" title="{{ json_encode($row['matches']) }}">
                                                    {{ $row['match_count'] > 0 ? json_encode($row['matches'][0]) : '-' }}
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @else
                        <!-- No bulk results yet -->
                        <div class="glass-panel rounded-3xl flex-1 flex flex-col items-center justify-center p-8 text-slate-500 min-h-[300px]">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1" stroke="currentColor" class="w-16 h-16 text-slate-700 mb-3">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                            </svg>
                            <span>Ready to batch process. Select and upload a file to start.</span>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

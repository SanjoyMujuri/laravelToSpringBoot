@layout('layouts.app')

<div class="w-full space-y-6" wire:loading.class="opacity-70">

    {{-- Loading Bar --}}
    <div wire:loading.flex wire:target="selectedDistrict, perPage, searchQuery, downloadCsv"
        class="h-1 w-full bg-gradient-to-r from-blue-500 via-indigo-500 to-purple-500 animate-pulse rounded-t-2xl fixed top-0 left-0 z-50">
    </div>

    {{-- Page Header Card --}}
    <div class="bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 rounded-2xl shadow-xl overflow-hidden relative">
        <div class="absolute inset-0 opacity-10 pointer-events-none"
            style="background: radial-gradient(ellipse at 80% 50%, #6366f1 0%, transparent 70%)"></div>
        <div class="relative z-10 px-6 py-5 flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="p-3 bg-white/10 backdrop-blur rounded-xl ring-1 ring-white/20 text-indigo-300">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <div>
                    <h1 class="text-lg font-extrabold text-white tracking-wide drop-shadow-sm">APY Data Prep Viewer</h1>
                    <p class="text-xs text-indigo-300/80 mt-0.5 font-mono">cross_check.apy_data_prep_07082026_1526 &nbsp;·&nbsp; is_sent = true</p>
                </div>
            </div>

            {{-- Stats Badge --}}
            @if(!empty($selectedDistrict))
            <div class="flex items-center gap-3">
                <div class="px-4 py-2 bg-white/10 rounded-xl border border-white/20 text-white text-xs font-bold backdrop-blur-sm flex items-center gap-2">
                    <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    Total Records:
                    <span class="text-emerald-300 font-extrabold text-sm">{{ number_format($totalCount ?? 0) }}</span>
                </div>
            </div>
            @endif
        </div>
    </div>

    {{-- Filter & Action Bar --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-5">
        <div class="flex flex-wrap items-end gap-4">

            {{-- District Selector --}}
            <div class="flex-1 min-w-[220px]">
                <label class="block text-xs font-bold text-gray-600 dark:text-gray-300 mb-1.5 uppercase tracking-wider">
                    Select District <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                    <select id="district-select" wire:model.live="selectedDistrict"
                        class="w-full appearance-none pl-10 pr-8 py-2.5 text-sm font-semibold border-2 border-gray-200 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 dark:focus:ring-indigo-800 transition-all cursor-pointer shadow-sm">
                        <option value="">— Choose District —</option>
                        @foreach($districts as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                    <div class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-indigo-500">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </div>
                </div>
            </div>

            {{-- Search --}}
            <div class="flex-1 min-w-[200px]">
                <label class="block text-xs font-bold text-gray-600 dark:text-gray-300 mb-1.5 uppercase tracking-wider">Search</label>
                <div class="relative">
                    <input id="search-input" type="text" wire:model.live.debounce.400ms="searchQuery"
                        placeholder="Search by ID or Member Name..."
                        class="w-full pl-10 pr-4 py-2.5 text-sm border-2 border-gray-200 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-700 text-gray-800 dark:text-white placeholder-gray-400 focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 dark:focus:ring-indigo-800 transition-all shadow-sm">
                    <div class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-gray-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                    @if(!empty($searchQuery))
                    <button type="button" wire:click="$set('searchQuery', '')"
                        class="absolute inset-y-0 right-3 flex items-center text-gray-400 hover:text-rose-500 transition-colors cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                    @endif
                </div>
            </div>

            {{-- Per Page --}}
            <div class="min-w-[120px]">
                <label class="block text-xs font-bold text-gray-600 dark:text-gray-300 mb-1.5 uppercase tracking-wider">Rows/Page</label>
                <select id="per-page-select" wire:model.live="perPage"
                    class="w-full px-3 py-2.5 text-sm font-semibold border-2 border-gray-200 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:outline-none focus:border-indigo-500 transition-all cursor-pointer shadow-sm">
                    <option value="25">25</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                    <option value="200">200</option>
                    <option value="500">500</option>
                </select>
            </div>

            {{-- CSV Download Button --}}
            <div class="min-w-fit flex items-center gap-2">
                <div>
                    <label class="block text-xs font-bold text-transparent mb-1.5 uppercase tracking-wider select-none">Action</label>
                    <button id="csv-download-btn" type="button"
                        wire:click="downloadCsv"
                        wire:loading.attr="disabled"
                        x-on:click="$dispatch('showloader'); setTimeout(() => $dispatch('hideloader'), 2500)"
                        @disabled(empty($selectedDistrict))
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-sm font-bold shadow-md transition-all border
                            {{ empty($selectedDistrict)
                                ? 'bg-gray-100 dark:bg-gray-700 text-gray-400 dark:text-gray-500 border-gray-200 dark:border-gray-600 cursor-not-allowed'
                                : 'bg-emerald-600 hover:bg-emerald-700 active:scale-95 text-white border-emerald-500 cursor-pointer hover:shadow-lg hover:shadow-emerald-200' }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <span wire:loading.remove wire:target="downloadCsv">Download CSV</span>
                        <span wire:loading wire:target="downloadCsv" class="inline-flex items-center gap-1.5">
                            <svg class="animate-spin h-3.5 w-3.5 text-white" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            Streaming...
                        </span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Table Area --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">

        @if(empty($selectedDistrict))
        {{-- No District Selected --}}
        <div class="flex flex-col items-center justify-center py-20 gap-4">
            <div class="w-16 h-16 rounded-2xl bg-indigo-50 dark:bg-indigo-950/40 flex items-center justify-center">
                <svg class="w-8 h-8 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
            </div>
            <div class="text-center">
                <p class="text-base font-bold text-gray-700 dark:text-gray-200">Select a District to View Data</p>
                <p class="text-sm text-gray-400 mt-1">Choose a district from the dropdown above to load records.</p>
            </div>
        </div>

        @elseif($rows instanceof \Illuminate\Pagination\LengthAwarePaginator && count($rows) > 0)
        {{-- Table --}}
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-100 dark:divide-gray-700 text-left text-sm">
                <thead class="bg-slate-900 text-white text-[11px] font-extrabold uppercase tracking-wider">
                    <tr>
                        <th class="px-4 py-3.5 w-16">Sl. No.</th>
                        <th class="px-4 py-3.5 w-40">ID</th>
                        <th class="px-4 py-3.5">Member Name</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700 bg-white dark:bg-gray-800">
                    @foreach($rows as $idx => $row)
                    @php
                        $rowArr = (array) $row;
                    @endphp
                    <tr class="hover:bg-indigo-50/40 dark:hover:bg-indigo-950/20 transition-colors group">
                        <td class="px-4 py-3 font-mono text-xs text-gray-400 dark:text-gray-500">
                            {{ (($rows->currentPage() - 1) * $rows->perPage()) + $idx + 1 }}
                        </td>
                        <td class="px-4 py-3">
                            <span class="font-mono text-xs font-bold text-indigo-800 dark:text-indigo-300 bg-indigo-50 dark:bg-indigo-950/50 px-2.5 py-1 rounded-lg border border-indigo-200/80 dark:border-indigo-800/60">
                                {{ $rowArr['id'] ?? 'N/A' }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            <span class="font-semibold text-gray-900 dark:text-white text-sm">
                                {{ $rowArr['member_name'] ?? 'N/A' }}
                            </span>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($rows->hasPages())
        <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-900/30 flex items-center justify-between gap-4 flex-wrap">
            <p class="text-xs text-gray-500 dark:text-gray-400 font-medium">
                Showing <span class="font-bold text-gray-700 dark:text-gray-200">{{ $rows->firstItem() }}</span>
                to <span class="font-bold text-gray-700 dark:text-gray-200">{{ $rows->lastItem() }}</span>
                of <span class="font-bold text-indigo-600 dark:text-indigo-400">{{ number_format($rows->total()) }}</span> records
            </p>
            <div class="text-xs">
                {{ $rows->links('vendor.livewire.simple') }}
            </div>
        </div>
        @endif

        @else
        {{-- Empty State --}}
        <div class="flex flex-col items-center justify-center py-16 gap-4">
            <div class="w-16 h-16 rounded-2xl bg-rose-50 dark:bg-rose-950/30 flex items-center justify-center">
                <svg class="w-8 h-8 text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
            </div>
            <div class="text-center">
                <p class="text-base font-bold text-gray-600 dark:text-gray-300">No Records Found</p>
                <p class="text-sm text-gray-400 mt-1">No sent records found for the selected district{{ !empty($searchQuery) ? ' matching "' . e($searchQuery) . '"' : '' }}.</p>
            </div>
        </div>
        @endif
    </div>
</div>

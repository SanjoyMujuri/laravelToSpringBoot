<div class="w-full space-y-6" wire:loading.class="opacity-75">

    {{-- Loading indicator --}}
    <div wire:loading.flex wire:target="exportExcel"
        class="h-1.5 w-full bg-gradient-to-r from-teal-500 via-emerald-500 to-indigo-500
               animate-pulse rounded-t-2xl fixed top-0 left-0 z-50">
    </div>

    {{-- LGD Filter --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700/80 p-6">
        <div class="flex items-center gap-3 mb-4">
            <div class="p-2 bg-teal-50 dark:bg-teal-950/40 text-teal-600 dark:text-teal-400 rounded-xl">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4" />
                </svg>
            </div>
            <div>
                <h3 class="text-sm font-bold text-gray-800 dark:text-gray-200">Filter Location</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400">Select LGD parameters to filter the enquiry queue records</p>
            </div>
        </div>
        @livewire('filter-lgd-master', ['button_show' => 1])
    </div>

    {{-- Report Action Cards --}}
    @if ($showReport)
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mt-4">
            {{-- Total Records Card --}}
            <div class="bg-gradient-to-br from-teal-600 to-emerald-700 rounded-2xl p-5 text-white shadow-md relative overflow-hidden group hover:scale-[1.01] transition-all duration-300">
                <div class="absolute -right-6 -bottom-6 opacity-10 group-hover:scale-110 transition-transform duration-300">
                    <svg class="w-32 h-32" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5s-3 1.34-3 3 1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/>
                    </svg>
                </div>
                <p class="text-teal-100 text-xs font-semibold uppercase tracking-wider">Total Pending Records</p>
                <h3 class="text-3xl font-black mt-2 tracking-tight">
                    {{ number_format($totalRecords) }}
                </h3>
                <p class="text-teal-200 text-xs mt-1">Pending enquiry records found</p>
            </div>

            {{-- Location Card --}}
            <div class="bg-white dark:bg-gray-800 rounded-2xl p-5 border border-gray-100 dark:border-gray-700/80 shadow-sm relative overflow-hidden group hover:scale-[1.01] transition-all duration-300">
                <div class="absolute -right-4 -bottom-4 text-slate-100 dark:text-gray-700/30 group-hover:scale-110 transition-transform duration-300">
                    <svg class="w-24 h-24" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </div>
                <p class="text-slate-400 dark:text-gray-400 text-xs font-semibold uppercase tracking-wider">Selected Location</p>
                <div class="mt-2.5 space-y-1">
                    <div class="flex items-center gap-1.5 text-slate-700 dark:text-gray-200 text-sm font-bold">
                        <span class="w-1.5 h-1.5 rounded-full bg-teal-500"></span>
                        {{ $districtsMap[$district_id] ?? $district_id }}
                    </div>
                    <div class="text-xs text-slate-500 dark:text-gray-400 pl-3">
                        {{ $blocksMap[$block_mc_code] ?? $block_mc_code }} • {{ $gpsMap[$filterGpWard] ?? $filterGpWard }}
                    </div>
                </div>
            </div>

            {{-- Generated At Card --}}
            <div class="bg-white dark:bg-gray-800 rounded-2xl p-5 border border-gray-100 dark:border-gray-700/80 shadow-sm relative overflow-hidden group hover:scale-[1.01] transition-all duration-300">
                <div class="absolute -right-4 -bottom-4 text-slate-100 dark:text-gray-700/30 group-hover:scale-110 transition-transform duration-300">
                    <svg class="w-24 h-24" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                </div>
                <p class="text-slate-400 dark:text-gray-400 text-xs font-semibold uppercase tracking-wider">Generation Timestamp</p>
                <div class="mt-2.5">
                    <div class="text-slate-700 dark:text-gray-200 text-sm font-bold flex items-center gap-1.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        Active Session
                    </div>
                    <div class="text-xs text-slate-500 dark:text-gray-400 pl-3 mt-1">
                        {{ $reportGeneratedAt }}
                    </div>
                </div>
            </div>
        </div>

        {{-- Export Excel Panel --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700/80 overflow-hidden mt-6 p-6">
            <div class="flex flex-col md:flex-row items-center justify-between gap-6">
                <div class="flex items-center gap-4">
                    <div class="p-3 bg-teal-50 dark:bg-teal-950/40 text-teal-600 dark:text-teal-400 rounded-2xl">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                    </div>
                    <div>
                        <h4 class="text-base font-bold text-gray-800 dark:text-gray-200">Export Enquiry Queue</h4>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Export the pending enquiry queue records to a spreadsheet file (.xlsx)</p>
                    </div>
                </div>
                
                <div>
                    @if ($totalRecords > 0)
                        @if (\App\Helpers\WorkFlowPermissionHelper::canDownloadGPWardWiseEnquiryQueueReport())
                            <button wire:click="exportExcel" wire:loading.attr="disabled"
                                class="inline-flex justify-center items-center gap-2.5 px-6 py-3.5 bg-teal-600 hover:bg-teal-700 text-white font-bold rounded-xl shadow-md transition-all hover:scale-[1.02] focus:ring-2 focus:ring-teal-500/50">
                                <!-- Download Icon -->
                                <svg wire:loading.remove wire:target="exportExcel" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                </svg>
                                <!-- Spinner Icon -->
                                <svg wire:loading wire:target="exportExcel" class="animate-spin w-5 h-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                <span>Download Excel Report</span>
                            </button>
                        @else
                            <button disabled
                                class="inline-flex justify-center items-center gap-2.5 px-6 py-3.5 bg-gray-100 text-gray-400 font-bold rounded-xl cursor-not-allowed">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                </svg>
                                <span>No Download Permission</span>
                            </button>
                        @endif
                    @else
                        <button disabled
                            class="inline-flex justify-center items-center gap-2.5 px-6 py-3.5 bg-gray-100 text-gray-400 font-bold rounded-xl cursor-not-allowed">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                            <span>No Records to Export</span>
                        </button>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>

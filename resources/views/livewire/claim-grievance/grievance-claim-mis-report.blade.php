<div class="w-full space-y-4" wire:loading.class="opacity-60">

    {{-- Top loading progress bar --}}
    <div wire:loading.flex wire:target="filtersApplied,loadReport,setTab"
        class="h-1 w-full bg-gradient-to-r from-orange-500 via-amber-500 to-indigo-600 animate-pulse rounded-t-2xl fixed top-0 left-0 z-50">
    </div>

    @livewire('loader')

    {{-- Tab Selection: Claim / Grievance --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl p-2 shadow-sm border border-gray-100 dark:border-gray-700 flex flex-wrap items-center justify-start gap-3">
        <div class="flex items-center gap-2 p-1 bg-slate-100 dark:bg-gray-900/60 rounded-xl border border-slate-200 dark:border-gray-700">
            <button type="button" wire:click="setTab('claim')"
                class="px-5 py-2.5 text-xs font-extrabold rounded-lg transition-all flex items-center gap-2 cursor-pointer {{ $activeTab === 'claim' ? 'bg-gradient-to-r from-orange-600 to-amber-600 text-white shadow-md shadow-orange-500/20' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white hover:bg-slate-200/50' }}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <span>Claims MIS</span>
                @if ($activeTab === 'claim')
                    <span class="ml-1 px-2 py-0.5 text-[10px] font-bold bg-white/20 text-white rounded-full">Active</span>
                @endif
            </button>

            <button type="button" wire:click="setTab('grievance')"
                class="px-5 py-2.5 text-xs font-extrabold rounded-lg transition-all flex items-center gap-2 cursor-pointer {{ $activeTab === 'grievance' ? 'bg-gradient-to-r from-indigo-600 to-blue-600 text-white shadow-md shadow-indigo-500/20' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white hover:bg-slate-200/50' }}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                <span>Grievances MIS</span>
                @if ($activeTab === 'grievance')
                    <span class="ml-1 px-2 py-0.5 text-[10px] font-bold bg-white/20 text-white rounded-full">Active</span>
                @endif
            </button>
        </div>
    </div>

    {{-- LGD Location Filter Bar --}}
    @livewire('filter-lgd-master', [
        'button_show'     => 1,
        'show_date_range' => 0,
    ])

    {{-- MIS Report Table Section --}}
    @if ($showReport && !empty($reportData))
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden mt-4">
            {{-- Header --}}
            <div class="px-6 py-4 flex flex-wrap items-center justify-between gap-3"
                style="{{ $activeTab === 'grievance' ? 'background: linear-gradient(135deg, #1e1b4b 0%, #312e81 50%, #3730a3 100%);' : 'background: linear-gradient(135deg, #7c2d12 0%, #9a3412 50%, #c2410c 100%);' }}">
                <div>
                    <h2 class="text-base font-bold text-white flex items-center gap-2">
                        <svg class="w-5 h-5 opacity-90" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <span>{{ $reportHeading }}</span>
                    </h2>
                    <p class="text-white/80 text-xs mt-0.5">
                        Report Generated: {{ $reportGeneratedAt }}
                    </p>
                </div>

                <div class="flex items-center gap-3">
                    <span class="inline-flex items-center px-3 py-1 text-xs font-bold text-slate-900 bg-white/90 backdrop-blur rounded-full shadow-sm">
                        {{ count($reportData) }} {{ $locationLabel }}{{ count($reportData) > 1 ? 's' : '' }}
                    </span>

                    <button wire:click="exportExcel"
                        class="inline-flex items-center gap-2 px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl border border-emerald-500 shadow-sm transition-all duration-200 transform hover:scale-[1.02] focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 cursor-pointer">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                        </svg>
                        <span>Export Excel</span>
                    </button>
                </div>
            </div>

            {{-- 2-Column Table (Location | Total) --}}
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm border-collapse" id="grievance-claim-mis-table">
                    <thead>
                        <tr class="{{ $activeTab === 'grievance' ? 'bg-indigo-900/90 text-white' : 'bg-orange-950/90 text-white' }}">
                            <th class="px-4 py-3.5 text-center whitespace-nowrap border border-white/10 text-xs font-bold w-16">
                                Sl. No.
                            </th>
                            <th class="px-6 py-3.5 text-left whitespace-nowrap border border-white/10 text-xs font-bold">
                                {{ $locationLabel }}
                            </th>
                            <th class="px-6 py-3.5 text-center whitespace-nowrap border border-white/10 text-xs font-bold w-64">
                                {{ $totalColumnHeader }}
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700 bg-white dark:bg-gray-800">
                        @foreach ($reportData as $index => $row)
                            <tr class="hover:bg-slate-50 dark:hover:bg-gray-700/50 transition-colors {{ $index % 2 === 0 ? 'bg-white dark:bg-gray-800' : 'bg-slate-50/60 dark:bg-gray-800/60' }}">
                                <td class="px-4 py-3 text-center whitespace-nowrap text-xs text-gray-500 dark:text-gray-400 font-medium border border-gray-100 dark:border-gray-700">
                                    {{ $index + 1 }}
                                </td>
                                <td class="px-6 py-3 text-left whitespace-nowrap text-xs font-bold text-gray-800 dark:text-gray-200 border border-gray-100 dark:border-gray-700">
                                    {{ $row['location_name'] }}
                                </td>
                                <td class="px-6 py-3 text-center whitespace-nowrap text-xs font-extrabold text-gray-900 dark:text-white border border-gray-100 dark:border-gray-700">
                                    @if ($row['total_count'] > 0)
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold {{ $activeTab === 'grievance' ? 'bg-indigo-50 dark:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300 ring-1 ring-indigo-500/20' : 'bg-orange-50 dark:bg-orange-950/50 text-orange-700 dark:text-orange-300 ring-1 ring-orange-500/20' }}">
                                            {{ number_format($row['total_count']) }}
                                        </span>
                                    @else
                                        <span class="text-gray-400 dark:text-gray-500 font-normal">0</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    {{-- Grand Total Footer --}}
                    <tfoot>
                        <tr class="{{ $activeTab === 'grievance' ? 'bg-indigo-950 text-white font-extrabold' : 'bg-orange-950 text-white font-extrabold' }}">
                            <td class="px-4 py-3.5 text-center whitespace-nowrap border border-white/10 text-xs">
                                —
                            </td>
                            <td class="px-6 py-3.5 text-left whitespace-nowrap border border-white/10 text-xs font-black uppercase tracking-wider">
                                Grand Total
                            </td>
                            <td class="px-6 py-3.5 text-center whitespace-nowrap border border-white/10 text-sm font-black">
                                <span class="inline-flex items-center px-3.5 py-1 rounded-full bg-white text-slate-950 font-black shadow-sm">
                                    {{ number_format($grandTotal) }}
                                </span>
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    @elseif ($showReport)
        <div class="bg-white dark:bg-gray-800 rounded-2xl p-12 text-center shadow-sm border border-gray-100 dark:border-gray-700 mt-4">
            <div class="w-16 h-16 mx-auto mb-4 rounded-full bg-amber-50 dark:bg-amber-950/40 flex items-center justify-center text-amber-500">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
                </svg>
            </div>
            <h3 class="text-base font-bold text-gray-800 dark:text-gray-200">No {{ ucfirst($activeTab) }} Records Found</h3>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">No data available for the selected filters and location level.</p>
        </div>
    @endif

</div>

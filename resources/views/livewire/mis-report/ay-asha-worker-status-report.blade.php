<div class="w-full space-y-6" wire:loading.class="opacity-60">

    {{-- Top loading indicator bar --}}
    <div wire:loading.flex wire:target="filtersApplied,loadReport,setCategoryTab"
        class="h-1.5 w-full bg-gradient-to-r from-orange-500 via-amber-500 to-emerald-500 animate-pulse rounded-t-2xl fixed top-0 left-0 z-50">
    </div>

    @livewire('loader')

    {{-- LGD Master Filters --}}
    @livewire('filter-lgd-master', ['button_show' => 1])

    {{-- ── Main Category Tabs Navigation Bar ── --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-3 overflow-x-auto">
        <div class="flex items-center space-x-3">
            @foreach ($reportTabs as $key => $tab)
                <button
                    wire:click="setCategoryTab('{{ $key }}')"
                    class="px-5 py-2.5 rounded-xl font-bold text-sm transition-all duration-200 flex items-center gap-2 border shadow-sm
                           {{ $activeCategoryTab === $key
                              ? 'bg-gradient-to-r from-orange-600 via-amber-600 to-yellow-500 text-white border-orange-500 shadow-orange-500/25 ring-2 ring-orange-500/30'
                              : 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200 border-gray-200 dark:border-gray-700 hover:bg-orange-50 hover:border-orange-200' }}">
                    <svg class="w-4.5 h-4.5 opacity-90" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                    <span>{{ $tab['name'] }}</span>
                    @if (isset($totals[$tab['columns'][count($tab['columns'])-1]['key']]))
                        <span class="ml-1 text-xs px-2.5 py-0.5 rounded-full font-black {{ $activeCategoryTab === $key ? 'bg-white/25 text-white' : 'bg-orange-100 text-orange-800 dark:bg-orange-950 dark:text-orange-300' }}">
                            {{ number_format($totals[$tab['columns'][count($tab['columns'])-1]['key']]) }}
                        </span>
                    @endif
                </button>
            @endforeach

            {{-- Future Tab Extensibility Notice --}}
            <div class="text-xs text-gray-400 italic px-3.5 py-2 bg-gray-50 dark:bg-gray-800 rounded-xl border border-dashed border-gray-200 dark:border-gray-700 flex items-center gap-1.5">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-ping"></span>
                <span>+ Additional Category Tabs will appear here dynamically</span>
            </div>
        </div>
    </div>

    {{-- ── Consolidated Location Summary Table ── --}}
    @if ($showReport && !empty($reportData))
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
        {{-- Card Header --}}
        <div class="px-6 py-4 flex flex-wrap items-center justify-between gap-3 bg-gradient-to-r from-orange-800 via-amber-700 to-yellow-600 text-white">
            <div>
                <h2 class="text-base font-bold flex items-center gap-2">
                    <svg class="w-5 h-5 opacity-90" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                    </svg>
                    {{ $reportHeading }}
                </h2>
                <p class="text-amber-100 text-xs mt-0.5">
                    Category: <strong>{{ $currentTab['name'] }}</strong> &middot; Generated: {{ $reportGeneratedAt }}
                </p>
            </div>

            <div class="flex items-center gap-3">
                <span class="inline-flex items-center px-3 py-1 text-xs font-bold text-amber-950 bg-amber-100 rounded-full shadow-sm">
                    {{ count($reportData) }} {{ $locationLabel }}{{ count($reportData) > 1 ? 's' : '' }}
                </span>
                <button
                    wire:click="exportExcel"
                    class="inline-flex items-center gap-2 px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-lg border border-emerald-500 shadow-sm transition-all duration-200 transform hover:scale-[1.02] focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                    </svg>
                    <span>Export Excel</span>
                </button>
            </div>
        </div>

        {{-- Dynamic Location Table --}}
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm border-collapse">
                <thead>
                    <tr class="bg-gray-800 text-white text-xs uppercase font-bold border-b border-gray-700">
                        <th class="px-3 py-3 text-center border-r border-gray-700 w-12">Sl. No.</th>
                        <th class="px-4 py-3 text-left border-r border-gray-700">{{ $locationLabel }}</th>
                        @foreach ($currentTab['columns'] as $col)
                            <th class="px-4 py-3 text-center border-r border-gray-700 {{ $col['header_bg'] }}">
                                {{ $col['label'] }}
                                @if (!empty($col['sub_label']))
                                    <br><span class="font-normal opacity-75 text-[10px]">{{ $col['sub_label'] }}</span>
                                @endif
                            </th>
                        @endforeach
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @foreach ($reportData as $index => $row)
                    <tr class="{{ $index % 2 === 0 ? 'bg-white' : 'bg-orange-50/20' }} hover:bg-orange-100/40 dark:hover:bg-gray-700/50 transition-colors duration-150">
                        <td class="px-3 py-2.5 text-center text-xs font-semibold text-gray-600 dark:text-gray-400 border-r border-gray-100 dark:border-gray-700">
                            {{ $loop->iteration }}
                        </td>
                        <td class="px-4 py-2.5 text-left text-xs font-bold text-gray-800 dark:text-gray-100 border-r border-gray-100 dark:border-gray-700">
                            {{ $row['location_name'] }}
                        </td>
                        @foreach ($currentTab['columns'] as $col)
                            <td class="px-4 py-2.5 text-center text-xs font-extrabold border-r border-gray-100 {{ $col['cell_class'] }}">
                                {{ number_format($row[$col['key']] ?? 0) }}
                            </td>
                        @endforeach
                    </tr>
                    @endforeach
                </tbody>

                @if (!empty($totals))
                <tfoot>
                    <tr class="bg-amber-100/80 dark:bg-amber-950/40 font-bold border-t-2 border-amber-300 dark:border-amber-700">
                        <td class="px-3 py-3 border-r border-amber-200"></td>
                        <td class="px-4 py-3 text-left text-xs font-black text-gray-900 dark:text-gray-100 border-r border-amber-200">
                            GRAND TOTAL:
                        </td>
                        @foreach ($currentTab['columns'] as $col)
                            <td class="px-4 py-3 text-center text-sm font-black border-r border-amber-200 {{ $col['total_bg'] }}">
                                {{ number_format($totals[$col['key']] ?? 0) }}
                            </td>
                        @endforeach
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
    </div>
    @endif

</div>

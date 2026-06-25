<div class="w-full space-y-4" wire:loading.class="opacity-60">

    <div wire:loading.flex wire:target="filtersApplied,loadReport"
        class="h-1 w-full bg-gradient-to-r from-[#b34700] via-[#e06b00] to-[#f5a623]
               animate-pulse rounded-t-2xl fixed top-0 left-0 z-50">
    </div>

    @livewire('loader')

    @livewire('filter-lgd-master', ['button_show' => 1])
    @if ($showReport && !empty($reportData))
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden mt-4">
        <div class="px-6 py-4 flex flex-wrap items-center justify-between gap-3"
            style="background: linear-gradient(135deg, #b34700 0%, #e06b00 50%, #f5a623 100%);">
            <div>
                <h2 class="text-base font-bold text-white flex items-center gap-2">
                    <svg class="w-5 h-5 opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    {{ $reportHeading }}
                </h2>
                <p class="text-yellow-100 text-xs mt-0.5">
                    Report Generated: {{ $reportGeneratedAt }}
                </p>
            </div>
            <div class="flex items-center gap-3">
                <span class="inline-flex items-center px-3 py-1 text-xs font-bold text-orange-950 bg-yellow-100 rounded-full shadow-sm">
                    {{ count($reportData) }} {{ $locationLabel }}{{ count($reportData) > 1 ? 's' : '' }}
                </span>
                <button
                    wire:click="exportExcel"
                    class="inline-flex items-center gap-2 px-3 py-1.5
                               bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-lg
                               border border-emerald-500 shadow-sm transition-all duration-200 transform hover:scale-[1.02]
                               focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                    </svg>
                    <span>Export Excel</span>
                </button>
            </div>
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm border-collapse" id="ay-enquiry-report-mis-table">
                <thead>
                    <tr>
                        <th rowspan="2" class="px-3 py-3 text-center whitespace-nowrap border text-xs font-bold"
                            style="background-color:#9a3412 !important; color:#ffffff !important; min-width:50px; border-color:#7c2d12;">
                            Sl. No.
                        </th>

                        <th rowspan="2" class="px-3 py-3 text-left whitespace-nowrap border text-xs font-bold"
                            style="background-color:#9a3412 !important; color:#ffffff !important; min-width:180px; border-color:#7c2d12;">
                            {{ $locationLabel }}
                        </th>

                        <th colspan="7" class="px-4 py-3 text-center whitespace-nowrap border text-sm font-bold tracking-wider"
                            style="background-color:#0269a4 !important; color:#ffffff !important; border-color:#02588a;">
                            ONLINE
                        </th>

                        <th colspan="7" class="px-4 py-3 text-center whitespace-nowrap border text-sm font-bold tracking-wider"
                            style="background-color:#b45309 !important; color:#ffffff !important; border-color:#92400e;">
                            OFFLINE
                        </th>
                    </tr>
                    <tr>
                        {{-- ONLINE (7 columns) --}}
                        <th class="px-3 py-2 text-center whitespace-nowrap border text-[11px] font-semibold" style="background-color:#0284c7; color:#fff; border-color:#0269a4;">Number of online<br>applications</th>
                        <th class="px-3 py-2 text-center whitespace-nowrap border text-[11px] font-semibold" style="background-color:#0284c7; color:#fff; border-color:#0269a4;">Number of Annapurna Yojana<br>Applications</th>
                        <th class="px-3 py-2 text-center whitespace-nowrap border text-[11px] font-semibold" style="background-color:#0284c7; color:#fff; border-color:#0269a4;">Number of Annapurna Yojana applications<br>enquired by enquiry officer</th>
                        <th class="px-3 py-2 text-center whitespace-nowrap border text-[11px] font-semibold" style="background-color:#0284c7; color:#fff; border-color:#0269a4;">Number of Annapurna Yojana applications<br>verified by verified</th>
                        <th class="px-3 py-2 text-center whitespace-nowrap border text-[11px] font-semibold" style="background-color:#0284c7; color:#fff; border-color:#0269a4;">Number of Annapurna Yojana applications<br>finally approved</th>
                        <th class="px-3 py-2 text-center whitespace-nowrap border text-[11px] font-semibold" style="background-color:#0284c7; color:#fff; border-color:#0269a4;">Number of Annapurna Yojana applications<br>reverted</th>
                        <th class="px-3 py-2 text-center whitespace-nowrap border text-[11px] font-semibold" style="background-color:#0284c7; color:#fff; border-color:#0269a4;">Number of Annapurna Yojana applications<br>rejected</th>

                        {{-- OFFLINE (7 columns) --}}
                        <th class="px-3 py-2 text-center whitespace-nowrap border text-[11px] font-semibold" style="background-color:#d97706; color:#fff; border-color:#b45309;">Number of offline<br>applications digitised</th>
                        <th class="px-3 py-2 text-center whitespace-nowrap border text-[11px] font-semibold" style="background-color:#d97706; color:#fff; border-color:#b45309;">Number of Annapurna Yojana<br>applications</th>
                        <th class="px-3 py-2 text-center whitespace-nowrap border text-[11px] font-semibold" style="background-color:#d97706; color:#fff; border-color:#b45309;">Number of Annapurna Yojana applications<br>enquired by enquiry officer</th>
                        <th class="px-3 py-2 text-center whitespace-nowrap border text-[11px] font-semibold" style="background-color:#d97706; color:#fff; border-color:#b45309;">Number of Annapurna Yojana applications<br>verified by verified</th>
                        <th class="px-3 py-2 text-center whitespace-nowrap border text-[11px] font-semibold" style="background-color:#d97706; color:#fff; border-color:#b45309;">Number of Annapurna Yojana applications<br>finally approved</th>
                        <th class="px-3 py-2 text-center whitespace-nowrap border text-[11px] font-semibold" style="background-color:#d97706; color:#fff; border-color:#b45309;">Number of Annapurna Yojana applications<br>reverted</th>
                        <th class="px-3 py-2 text-center whitespace-nowrap border text-[11px] font-semibold" style="background-color:#d97706; color:#fff; border-color:#b45309;">Number of Annapurna Yojana applications<br>rejected</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach ($reportData as $index => $row)
                    <tr class="{{ $index % 2 === 0 ? 'bg-white' : 'bg-orange-50/40' }} hover:bg-orange-100/50 dark:hover:bg-gray-700 transition-colors duration-150">

                        <td class="px-3 py-2 text-center text-xs font-semibold text-gray-600 border border-gray-200">
                            {{ $loop->iteration }}
                        </td>

                        <td class="px-3 py-2 text-left text-xs font-bold text-gray-800 dark:text-gray-100 border border-gray-200">
                            {{ $row['location_name'] }}
                        </td>

                        {{-- Online --}}
                        <td class="px-3 py-2 text-center text-sm font-semibold border border-gray-200" style="color:#0369a1;">
                            {{ number_format($row['online_apps']) }}
                        </td>
                        <td class="px-3 py-2 text-center text-sm font-semibold border border-gray-200" style="color:#0369a1;">
                            {{ number_format($row['online_ay_apps']) }}
                        </td>
                        <td class="px-3 py-2 text-center text-sm font-semibold border border-gray-200" style="color:#0369a1;">
                            {{ number_format($row['online_enq_completed']) }}
                        </td>
                        <td class="px-3 py-2 text-center text-sm font-semibold border border-gray-200" style="color:#0369a1;">
                            {{ number_format($row['online_ver_completed']) }}
                        </td>
                        <td class="px-3 py-2 text-center text-sm font-extrabold border border-gray-200 bg-sky-50/30" style="color:#0284c7;">
                            {{ number_format($row['online_approved']) }}
                        </td>
                        <td class="px-3 py-2 text-center text-sm font-semibold border border-gray-200" style="color:#ea580c;">
                            {{ number_format($row['online_revert']) }}
                        </td>
                        <td class="px-3 py-2 text-center text-sm font-semibold border border-gray-200" style="color:#dc2626;">
                            {{ number_format($row['online_reject']) }}
                        </td>

                        {{-- Offline --}}
                        <td class="px-3 py-2 text-center text-sm font-semibold border border-gray-200" style="color:#b45309;">
                            {{ number_format($row['offline_apps']) }}
                        </td>
                        <td class="px-3 py-2 text-center text-sm font-semibold border border-gray-200" style="color:#b45309;">
                            {{ number_format($row['offline_ay_apps']) }}
                        </td>
                        <td class="px-3 py-2 text-center text-sm font-semibold border border-gray-200" style="color:#b45309;">
                            {{ number_format($row['offline_enq_completed']) }}
                        </td>
                        <td class="px-3 py-2 text-center text-sm font-semibold border border-gray-200" style="color:#b45309;">
                            {{ number_format($row['offline_ver_completed']) }}
                        </td>
                        <td class="px-3 py-2 text-center text-sm font-extrabold border border-gray-200 bg-orange-50/30" style="color:#d97706;">
                            {{ number_format($row['offline_approved']) }}
                        </td>
                        <td class="px-3 py-2 text-center text-sm font-semibold border border-gray-200" style="color:#ea580c;">
                            {{ number_format($row['offline_revert']) }}
                        </td>
                        <td class="px-3 py-2 text-center text-sm font-semibold border border-gray-200" style="color:#dc2626;">
                            {{ number_format($row['offline_reject']) }}
                        </td>

                    </tr>
                    @endforeach
                </tbody>

                @if (!empty($totals))
                <tfoot class="sticky bottom-0 z-10 shadow-sm">
                    <tr style="background-color:#ffedd5 !important;" class="font-bold border-t-2 border-orange-300">
                        <td class="px-3 py-2.5 text-center border border-orange-200"></td>
                        <td class="px-3 py-2.5 text-left text-xs font-extrabold text-gray-800 border border-orange-200">
                            Grand Total:
                        </td>

                        {{-- Online --}}
                        <td class="px-3 py-2.5 text-center text-sm font-extrabold border border-orange-200" style="color:#0369a1; background-color:#e0f2fe;">
                            {{ number_format($totals['online_apps']) }}
                        </td>
                        <td class="px-3 py-2.5 text-center text-sm font-extrabold border border-orange-200" style="color:#0369a1; background-color:#e0f2fe;">
                            {{ number_format($totals['online_ay_apps']) }}
                        </td>
                        <td class="px-3 py-2.5 text-center text-sm font-extrabold border border-orange-200" style="color:#0369a1; background-color:#e0f2fe;">
                            {{ number_format($totals['online_enq_completed']) }}
                        </td>
                        <td class="px-3 py-2.5 text-center text-sm font-extrabold border border-orange-200" style="color:#0369a1; background-color:#e0f2fe;">
                            {{ number_format($totals['online_ver_completed']) }}
                        </td>
                        <td class="px-3 py-2.5 text-center text-sm font-black border border-orange-200 bg-sky-100" style="color:#0284c7;">
                            {{ number_format($totals['online_approved']) }}
                        </td>
                        <td class="px-3 py-2.5 text-center text-sm font-extrabold border border-orange-200" style="color:#ea580c; background-color:#fff7ed;">
                            {{ number_format($totals['online_revert']) }}
                        </td>
                        <td class="px-3 py-2.5 text-center text-sm font-extrabold border border-orange-200" style="color:#dc2626; background-color:#fef2f2;">
                            {{ number_format($totals['online_reject']) }}
                        </td>

                        {{-- Offline --}}
                        <td class="px-3 py-2.5 text-center text-sm font-extrabold border border-orange-200" style="color:#b45309; background-color:#fef3c7;">
                            {{ number_format($totals['offline_apps']) }}
                        </td>
                        <td class="px-3 py-2.5 text-center text-sm font-extrabold border border-orange-200" style="color:#b45309; background-color:#fef3c7;">
                            {{ number_format($totals['offline_ay_apps']) }}
                        </td>
                        <td class="px-3 py-2.5 text-center text-sm font-extrabold border border-orange-200" style="color:#b45309; background-color:#fef3c7;">
                            {{ number_format($totals['offline_enq_completed']) }}
                        </td>
                        <td class="px-3 py-2.5 text-center text-sm font-extrabold border border-orange-200" style="color:#b45309; background-color:#fef3c7;">
                            {{ number_format($totals['offline_ver_completed']) }}
                        </td>
                        <td class="px-3 py-2.5 text-center text-sm font-black border border-orange-200 bg-orange-100" style="color:#d97706;">
                            {{ number_format($totals['offline_approved']) }}
                        </td>
                        <td class="px-3 py-2.5 text-center text-sm font-extrabold border border-orange-200" style="color:#ea580c; background-color:#fff7ed;">
                            {{ number_format($totals['offline_revert']) }}
                        </td>
                        <td class="px-3 py-2.5 text-center text-sm font-extrabold border border-orange-200" style="color:#dc2626; background-color:#fef2f2;">
                            {{ number_format($totals['offline_reject']) }}
                        </td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-4
                        border-t border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/30">
            <div class="flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>
                    Showing <strong>{{ count($reportData) }}</strong> {{ Str::lower($locationLabel) }}{{ count($reportData) > 1 ? 's' : '' }}
                    · Level: <strong class="text-orange-600">{{ $locationLabel }}</strong>
                </span>
            </div>
            <div class="text-xs text-gray-400">
                Last updated: {{ $reportGeneratedAt }}
            </div>
        </div>
    </div>

    @elseif ($showReport && empty($reportData))
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden mt-4">
        <div class="px-6 py-16 text-center">
            <div class="flex flex-col items-center gap-3 text-gray-400">
                <svg class="w-12 h-12 opacity-40" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1"
                        d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <p class="text-sm font-semibold text-gray-500">No data found for this selection</p>
                <p class="text-xs text-gray-400">Try adjusting your location filters and search again</p>
            </div>
        </div>
    </div>
    @endif
</div>
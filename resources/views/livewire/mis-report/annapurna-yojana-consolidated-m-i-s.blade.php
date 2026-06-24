{{--
    Consolidated MIS Report — Annapurna Yojana
    Component : App\Livewire\AnnapurnaYojanaConsolidatedMIS
    Route     : (include via @livewire or route-bound view)
--}}

<div class="w-full space-y-4" wire:loading.class="opacity-60">

    {{-- Loading bar --}}
    <div wire:loading.flex wire:target="filtersApplied,loadReport"
        class="h-1 w-full bg-gradient-to-r from-[#b34700] via-[#e06b00] to-[#f5a623]
               animate-pulse rounded-t-2xl fixed top-0 left-0 z-50">
    </div>

    {{-- ─── Filter bar (shared FilterLgdMaster component) ─── --}}
    @livewire('filter-lgd-master', ['button_show' => 1])

    {{-- ─── Report body ─── --}}
    @if ($showReport && !empty($reportData))
    {{-- Report Results Card --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden mt-4">

        {{-- Report Header --}}
        <div class="px-6 py-4 flex flex-wrap items-center justify-between gap-3"
            style="background: linear-gradient(135deg, #b34700 0%, #e06b00 50%, #f5a623 100%);">
            <div>
                <h2 class="text-base font-bold text-white flex items-center gap-2">
                    <svg class="w-5 h-5 opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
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
            <table class="min-w-full text-sm border-collapse" id="consolidated-mis-report-table">
                <thead>
                    {{-- Row 1: Group Headers --}}
                    <tr style="background-color: #9a3412 !important; color: #ffffff !important;">
                        <th rowspan="2" class="px-3 py-3 text-center whitespace-nowrap border border-orange-900/30 text-xs font-bold"
                            style="background-color: #9a3412 !important; color: #ffffff !important; min-width: 50px;">
                            Sl. No.
                        </th>
                        <th rowspan="2" class="px-3 py-3 text-left whitespace-nowrap border border-orange-900/30 text-xs font-bold"
                            style="background-color: #9a3412 !important; color: #ffffff !important; min-width: 160px;">
                            {{ $locationLabel }}
                        </th>

                        {{-- Application Submitted --}}
                        <th colspan="6" class="px-3 py-3 text-center whitespace-nowrap border border-orange-900/30 text-xs font-bold"
                            style="background-color: #b45309 !important; color: #fef3c7 !important;">
                            Application Submitted but not Enquired
                        </th>

                        {{-- Enquiry Processed --}}
                        <th colspan="2" class="px-3 py-3 text-center whitespace-nowrap border border-orange-900/30 text-xs font-bold"
                            style="background-color: #92400e !important; color: #fde68a !important;">
                            Enquiry Processed but not Verified
                        </th>

                        {{-- Verified --}}
                        <th colspan="2" class="px-3 py-3 text-center whitespace-nowrap border border-orange-900/30 text-xs font-bold"
                            style="background-color: #e06b00 !important; color: #ffffff !important;">
                            Verified but not Approved
                        </th>

                        {{-- Approved --}}
                        <th rowspan="2" class="px-3 py-3 text-center whitespace-nowrap border border-orange-900/30 text-xs font-bold"
                            style="background-color: #15803d !important; color: #dcfce7 !important; min-width: 100px;">
                            <div class="flex flex-col items-center gap-1">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                Approved
                            </div>
                        </th>

                        {{-- Rejected --}}
                        <th colspan="2" class="px-3 py-3 text-center whitespace-nowrap border border-orange-900/30 text-xs font-bold"
                            style="background-color: #9f1239 !important; color: #ffe4e6 !important;">
                            Rejected
                        </th>
                    </tr>

                    {{-- Row 2: Sub-headers --}}
                    <tr>
                        {{-- Submitted — Citizen --}}
                        <th class="px-2 py-2 text-center whitespace-nowrap border border-orange-900/30 text-xs font-bold"
                            style="background-color: #b45309 !important; color: #fef3c7 !important; min-width: 90px;">
                            Applications<br><span class="font-normal opacity-80">(Citizen)</span>
                        </th>
                        <th class="px-2 py-2 text-center whitespace-nowrap border border-orange-900/30 text-xs font-bold"
                            style="background-color: #b45309 !important; color: #fef3c7 !important; min-width: 80px;">
                            Members<br><span class="font-normal opacity-80">(Citizen)</span>
                        </th>
                        <th class="px-2 py-2 text-center whitespace-nowrap border border-orange-900/30 text-xs font-bold"
                            style="background-color: #b45309 !important; color: #fef3c7 !important; min-width: 110px;">
                            APY Request<br><span class="font-normal opacity-80">(Citizen)</span>
                        </th>

                        {{-- Submitted — Office --}}
                        <th class="px-2 py-2 text-center whitespace-nowrap border border-orange-900/30 text-xs font-bold"
                            style="background-color: #b45309 !important; color: #fef3c7 !important; min-width: 90px;">
                            Applications<br><span class="font-normal opacity-80">(Office)</span>
                        </th>
                        <th class="px-2 py-2 text-center whitespace-nowrap border border-orange-900/30 text-xs font-bold"
                            style="background-color: #b45309 !important; color: #fef3c7 !important; min-width: 80px;">
                            Members<br><span class="font-normal opacity-80">(Office)</span>
                        </th>
                        <th class="px-2 py-2 text-center whitespace-nowrap border border-orange-900/30 text-xs font-bold"
                            style="background-color: #b45309 !important; color: #fef3c7 !important; min-width: 110px;">
                            APY Request<br><span class="font-normal opacity-80">(Office)</span>
                        </th>

                        {{-- Enquiry Processed --}}
                        <th class="px-2 py-2 text-center whitespace-nowrap border border-orange-900/30 text-xs font-bold"
                            style="background-color: #92400e !important; color: #fde68a !important; min-width: 90px;">
                            Applications<br><span class="font-normal opacity-80">(Citizen)</span>
                        </th>
                        <th class="px-2 py-2 text-center whitespace-nowrap border border-orange-900/30 text-xs font-bold"
                            style="background-color: #92400e !important; color: #fde68a !important; min-width: 90px;">
                            Applications<br><span class="font-normal opacity-80">(Office)</span>
                        </th>

                        {{-- Verified --}}
                        <th class="px-2 py-2 text-center whitespace-nowrap border border-orange-900/30 text-xs font-bold"
                            style="background-color: #e06b00 !important; color: #ffffff !important; min-width: 100px;">
                            App<br><span class="font-normal opacity-80">Accepted</span>
                        </th>
                        <th class="px-2 py-2 text-center whitespace-nowrap border border-orange-900/30 text-xs font-bold"
                            style="background-color: #e06b00 !important; color: #ffffff !important; min-width: 100px;">
                            Member<br><span class="font-normal opacity-80">Verified</span>
                        </th>

                        {{-- Rejected --}}
                        <th class="px-2 py-2 text-center whitespace-nowrap border border-orange-900/30 text-xs font-bold"
                            style="background-color: #9f1239 !important; color: #ffe4e6 !important; min-width: 90px;">
                            App<br><span class="font-normal opacity-80">Rejected</span>
                        </th>
                        <th class="px-2 py-2 text-center whitespace-nowrap border border-orange-900/30 text-xs font-bold"
                            style="background-color: #9f1239 !important; color: #ffe4e6 !important; min-width: 90px;">
                            Member<br><span class="font-normal opacity-80">Rejected</span>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($reportData as $index => $row)
                    <tr class="{{ $index % 2 === 0 ? 'bg-white' : 'bg-orange-50/40' }} hover:bg-orange-100/50 dark:hover:bg-gray-700 transition-colors duration-150">

                        {{-- General --}}
                        <td class="px-3 py-2 text-center text-xs font-semibold text-gray-600 border border-gray-200">
                            {{ $loop->iteration }}
                        </td>
                        <td class="px-3 py-2 text-left text-xs font-bold text-gray-800 dark:text-gray-100 border border-gray-200">
                            {{ $row['location_name'] }}
                        </td>

                        {{-- Submitted — Citizen --}}
                        <td class="px-3 py-2 text-center text-xs font-medium text-amber-800 border border-gray-200">
                            {{ number_format($row['citizen_apps']) }}
                        </td>
                        <td class="px-3 py-2 text-center text-xs font-medium text-amber-700 border border-gray-200">
                            {{ number_format($row['citizen_members']) }}
                        </td>
                        <td class="px-3 py-2 text-center text-xs font-semibold text-yellow-800 border border-gray-200">
                            {{ number_format($row['citizen_apy']) }}
                        </td>

                        {{-- Submitted — Office --}}
                        <td class="px-3 py-2 text-center text-xs font-medium text-amber-800 border border-gray-200">
                            {{ number_format($row['office_apps']) }}
                        </td>
                        <td class="px-3 py-2 text-center text-xs font-medium text-amber-700 border border-gray-200">
                            {{ number_format($row['office_members']) }}
                        </td>
                        <td class="px-3 py-2 text-center text-xs font-semibold text-yellow-800 border border-gray-200">
                            {{ number_format($row['office_apy']) }}
                        </td>

                        {{-- Enquiry Processed --}}
                        <td class="px-3 py-2 text-center text-xs font-semibold text-orange-800 border border-gray-200">
                            {{ number_format($row['enq_citizen_apps']) }}
                        </td>
                        <td class="px-3 py-2 text-center text-xs font-semibold text-orange-800 border border-gray-200">
                            {{ number_format($row['enq_office_apps']) }}
                        </td>

                        {{-- Verified --}}
                        <td class="px-3 py-2 text-center text-xs font-bold text-emerald-700 border border-gray-200">
                            {{ number_format($row['app_accepted']) }}
                        </td>
                        <td class="px-3 py-2 text-center text-xs font-bold text-emerald-700 border border-gray-200">
                            {{ number_format($row['member_verified']) }}
                        </td>

                        {{-- Approved --}}
                        <td class="px-3 py-2 text-center text-sm font-extrabold text-green-700 border border-gray-200 bg-green-50/30">
                            {{ number_format($row['approved']) }}
                        </td>

                        {{-- Rejected --}}
                        <td class="px-3 py-2 text-center text-xs font-semibold text-rose-700 border border-gray-200">
                            {{ number_format($row['rejected_apps']) }}
                        </td>
                        <td class="px-3 py-2 text-center text-xs font-semibold text-rose-700 border border-gray-200">
                            {{ number_format($row['rejected_members']) }}
                        </td>
                    </tr>
                    @endforeach
                </tbody>

                {{-- Footer: Grand Total --}}
                @if (!empty($totals))
                <tfoot class="sticky bottom-0 z-10 shadow-sm shadow-t">
                    <tr style="background-color: #ffedd5 !important;" class="font-bold border-t-2 border-orange-300">
                        <td class="px-3 py-2.5 text-center border border-orange-200"></td>
                        <td class="px-3 py-2.5 text-left text-xs font-extrabold text-gray-800 border border-orange-200">
                            Grand Total:
                        </td>

                        {{-- Submitted — Citizen --}}
                        <td class="px-3 py-2.5 text-center text-xs font-extrabold text-amber-900 border border-orange-200">
                            {{ number_format($totals['citizen_apps']) }}
                        </td>
                        <td class="px-3 py-2.5 text-center text-xs font-extrabold text-amber-800 border border-orange-200">
                            {{ number_format($totals['citizen_members']) }}
                        </td>
                        <td class="px-3 py-2.5 text-center text-xs font-extrabold text-yellow-900 border border-orange-200">
                            {{ number_format($totals['citizen_apy']) }}
                        </td>

                        {{-- Submitted — Office --}}
                        <td class="px-3 py-2.5 text-center text-xs font-extrabold text-amber-900 border border-orange-200">
                            {{ number_format($totals['office_apps']) }}
                        </td>
                        <td class="px-3 py-2.5 text-center text-xs font-extrabold text-amber-800 border border-orange-200">
                            {{ number_format($totals['office_members']) }}
                        </td>
                        <td class="px-3 py-2.5 text-center text-xs font-extrabold text-yellow-900 border border-orange-200">
                            {{ number_format($totals['office_apy']) }}
                        </td>

                        {{-- Enquiry Processed --}}
                        <td class="px-3 py-2.5 text-center text-xs font-extrabold text-orange-900 border border-orange-200">
                            {{ number_format($totals['enq_citizen_apps']) }}
                        </td>
                        <td class="px-3 py-2.5 text-center text-xs font-extrabold text-orange-900 border border-orange-200">
                            {{ number_format($totals['enq_office_apps']) }}
                        </td>

                        {{-- Verified --}}
                        <td class="px-3 py-2.5 text-center text-xs font-extrabold text-emerald-800 border border-orange-200">
                            {{ number_format($totals['app_accepted']) }}
                        </td>
                        <td class="px-3 py-2.5 text-center text-xs font-extrabold text-emerald-800 border border-orange-200">
                            {{ number_format($totals['member_verified']) }}
                        </td>

                        {{-- Approved --}}
                        <td class="px-3 py-2.5 text-center text-sm font-black text-green-800 border border-orange-200 bg-orange-100">
                            {{ number_format($totals['approved']) }}
                        </td>

                        {{-- Rejected --}}
                        <td class="px-3 py-2.5 text-center text-xs font-extrabold text-rose-800 border border-orange-200">
                            {{ number_format($totals['rejected_apps']) }}
                        </td>
                        <td class="px-3 py-2.5 text-center text-xs font-extrabold text-rose-800 border border-orange-200">
                            {{ number_format($totals['rejected_members']) }}
                        </td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>

        {{-- Footer Info --}}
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
    {{-- Empty State --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden mt-4">
        <div class="px-6 py-16 text-center">
            <div class="flex flex-col items-center gap-3 text-gray-400">
                <svg class="w-12 h-12 opacity-40" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1"
                        d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                </svg>
                <p class="text-sm font-semibold text-gray-500">No data found for this selection</p>
                <p class="text-xs text-gray-400">Try adjusting your location filters and search again</p>
            </div>
        </div>
    </div>

    @endif
</div>
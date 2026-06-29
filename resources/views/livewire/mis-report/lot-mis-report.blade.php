{{--
    Lot MIS Report — Annapurna Yojana
    Component : App\Livewire\MisReport\LotMisReport
--}}

<div class="w-full space-y-4" wire:loading.class="opacity-60">

    {{-- Loading bar --}}
    <div wire:loading.flex wire:target="filtersApplied,loadReport"
        class="h-1 w-full bg-gradient-to-r from-[#1e3a5f] via-[#2563eb] to-[#60a5fa]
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
            style="background: linear-gradient(135deg, #1e3a5f 0%, #2563eb 50%, #60a5fa 100%);">
            <div>
                <h2 class="text-base font-bold text-white flex items-center gap-2">
                    <svg class="w-5 h-5 opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                    </svg>
                    {{ $reportHeading }}
                </h2>
                <p class="text-blue-100 text-xs mt-0.5">
                    Report Generated: {{ $reportGeneratedAt }}
                </p>
            </div>
            <div class="flex items-center gap-3">
                <span class="inline-flex items-center px-3 py-1 text-xs font-bold text-blue-950 bg-blue-100 rounded-full shadow-sm">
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
            <table class="min-w-full text-sm border-collapse" id="lot-mis-report-table">
                <thead>
                    {{-- Row 1: Group Headers --}}
                    <tr style="background-color: #1e3a5f !important; color: #ffffff !important;">
                        <th rowspan="2" class="px-3 py-3 text-center whitespace-nowrap border border-blue-900/30 text-xs font-bold"
                            style="background-color: #1e3a5f !important; color: #ffffff !important; min-width: 50px;">
                            Sl. No.
                        </th>
                        <th rowspan="2" class="px-3 py-3 text-left whitespace-nowrap border border-blue-900/30 text-xs font-bold"
                            style="background-color: #1e3a5f !important; color: #ffffff !important; min-width: 160px;">
                            {{ $locationLabel }}
                        </th>

                        {{-- Remaining --}}
                        <th rowspan="2" class="px-3 py-3 text-center whitespace-nowrap border border-blue-900/30 text-xs font-bold"
                            style="background-color: #4f46e5 !important; color: #e0e7ff !important; min-width: 140px;">
                            <div class="flex flex-col items-center justify-center gap-1">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                </svg>
                                <span>Remaining to be Created</span>
                                <span class="text-[10px] opacity-80">(Beneficiaries)</span>
                            </div>
                        </th>

                        {{-- Total --}}
                        <th colspan="2" class="px-3 py-3 text-center whitespace-nowrap border border-blue-900/30 text-xs font-bold"
                            style="background-color: #1e40af !important; color: #dbeafe !important;">
                            Total Created
                        </th>

                        {{-- Pending --}}
                        <th colspan="2" class="px-3 py-3 text-center whitespace-nowrap border border-blue-900/30 text-xs font-bold"
                            style="background-color: #d97706 !important; color: #fffbeb !important;">
                            <div class="flex items-center justify-center gap-1">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                Pending
                            </div>
                        </th>

                        {{-- Verified --}}
                        <th colspan="2" class="px-3 py-3 text-center whitespace-nowrap border border-blue-900/30 text-xs font-bold"
                            style="background-color: #0369a1 !important; color: #e0f2fe !important;">
                            <div class="flex items-center justify-center gap-1">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                </svg>
                                Verified
                            </div>
                        </th>

                        {{-- Approved --}}
                        <th colspan="2" class="px-3 py-3 text-center whitespace-nowrap border border-blue-900/30 text-xs font-bold"
                            style="background-color: #15803d !important; color: #dcfce7 !important;">
                            <div class="flex items-center justify-center gap-1">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                Approved
                            </div>
                        </th>

                        {{-- Rejected --}}
                        <th rowspan="2" class="px-3 py-3 text-center whitespace-nowrap border border-blue-900/30 text-xs font-bold"
                            style="background-color: #9f1239 !important; color: #ffe4e6 !important; min-width: 120px;">
                            <div class="flex flex-col items-center justify-center gap-1">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span>Rejected</span>
                                <span class="text-[10px] opacity-80">(Beneficiaries)</span>
                            </div>
                        </th>
                    </tr>

                    {{-- Row 2: Sub-headers --}}
                    <tr>
                        {{-- Total --}}
                        <th class="px-2 py-2 text-center whitespace-nowrap border border-blue-900/30 text-xs font-bold"
                            style="background-color: #1e40af !important; color: #dbeafe !important; min-width: 70px;">
                            Lots
                        </th>
                        <th class="px-2 py-2 text-center whitespace-nowrap border border-blue-900/30 text-xs font-bold"
                            style="background-color: #1e40af !important; color: #dbeafe !important; min-width: 80px;">
                            Beneficiaries
                        </th>

                        {{-- Pending --}}
                        <th class="px-2 py-2 text-center whitespace-nowrap border border-blue-900/30 text-xs font-bold"
                            style="background-color: #d97706 !important; color: #fffbeb !important; min-width: 70px;">
                            Lots
                        </th>
                        <th class="px-2 py-2 text-center whitespace-nowrap border border-blue-900/30 text-xs font-bold"
                            style="background-color: #d97706 !important; color: #fffbeb !important; min-width: 80px;">
                            Beneficiaries
                        </th>

                        {{-- Verified --}}
                        <th class="px-2 py-2 text-center whitespace-nowrap border border-blue-900/30 text-xs font-bold"
                            style="background-color: #0369a1 !important; color: #e0f2fe !important; min-width: 70px;">
                            Lots
                        </th>
                        <th class="px-2 py-2 text-center whitespace-nowrap border border-blue-900/30 text-xs font-bold"
                            style="background-color: #0369a1 !important; color: #e0f2fe !important; min-width: 80px;">
                            Beneficiaries
                        </th>

                        {{-- Approved --}}
                        <th class="px-2 py-2 text-center whitespace-nowrap border border-blue-900/30 text-xs font-bold"
                            style="background-color: #15803d !important; color: #dcfce7 !important; min-width: 70px;">
                            Lots
                        </th>
                        <th class="px-2 py-2 text-center whitespace-nowrap border border-blue-900/30 text-xs font-bold"
                            style="background-color: #15803d !important; color: #dcfce7 !important; min-width: 80px;">
                            Beneficiaries
                        </th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($reportData as $index => $row)
                    <tr class="{{ $index % 2 === 0 ? 'bg-white' : 'bg-blue-50/40' }} hover:bg-blue-100/50 dark:hover:bg-gray-700 transition-colors duration-150">

                        {{-- Sl No --}}
                        <td class="px-3 py-2 text-center text-xs font-semibold text-gray-600 border border-gray-200">
                            {{ $loop->iteration }}
                        </td>
                        <td class="px-3 py-2 text-left text-xs font-bold text-gray-800 dark:text-gray-100 border border-gray-200">
                            {{ $row['location_name'] }}
                        </td>

                        {{-- Total --}}
                        <td class="px-3 py-2 text-center text-xs font-bold text-blue-800 border border-gray-200 bg-blue-50/30">
                            {{ number_format($row['total_lots']) }}
                        </td>
                        <td class="px-3 py-2 text-center text-xs font-bold text-blue-700 border border-gray-200 bg-blue-50/30">
                            {{ number_format($row['total_ben']) }}
                        </td>

                        {{-- Remaining --}}
                        <td class="px-3 py-2 text-center text-xs font-bold text-indigo-700 border border-gray-200 bg-indigo-50/20">
                            {{ number_format($row['remaining_ben']) }}
                        </td>

                        {{-- Pending --}}
                        <td class="px-3 py-2 text-center text-xs font-medium text-amber-800 border border-gray-200">
                            {{ number_format($row['pending_lots']) }}
                        </td>
                        <td class="px-3 py-2 text-center text-xs font-medium text-amber-700 border border-gray-200">
                            {{ number_format($row['pending_ben']) }}
                        </td>

                        {{-- Verified --}}
                        <td class="px-3 py-2 text-center text-xs font-semibold text-sky-800 border border-gray-200">
                            {{ number_format($row['verified_lots']) }}
                        </td>
                        <td class="px-3 py-2 text-center text-xs font-semibold text-sky-700 border border-gray-200">
                            {{ number_format($row['verified_ben']) }}
                        </td>

                        {{-- Approved --}}
                        <td class="px-3 py-2 text-center text-xs font-bold text-emerald-700 border border-gray-200 bg-green-50/30">
                            {{ number_format($row['approved_lots']) }}
                        </td>
                        <td class="px-3 py-2 text-center text-xs font-bold text-emerald-700 border border-gray-200 bg-green-50/30">
                            {{ number_format($row['approved_ben']) }}
                        </td>

                        {{-- Rejected --}}
                        <td class="px-3 py-2 text-center text-xs font-semibold text-rose-700 border border-gray-200">
                            {{ number_format($row['rejected_ben']) }}
                        </td>
                    </tr>
                    @endforeach
                </tbody>

                {{-- Footer: Grand Total --}}
                @if (!empty($totals))
                <tfoot class="sticky bottom-0 z-10 shadow-sm shadow-t">
                    <tr style="background-color: #dbeafe !important;" class="font-bold border-t-2 border-blue-300">
                        <td class="px-3 py-2.5 text-center border border-blue-200"></td>
                        <td class="px-3 py-2.5 text-left text-xs font-extrabold text-gray-800 border border-blue-200">
                            Grand Total:
                        </td>

                        {{-- Total --}}
                        <td class="px-3 py-2.5 text-center text-xs font-extrabold text-blue-900 border border-blue-200 bg-blue-100">
                            {{ number_format($totals['total_lots']) }}
                        </td>
                        <td class="px-3 py-2.5 text-center text-xs font-extrabold text-blue-900 border border-blue-200 bg-blue-100">
                            {{ number_format($totals['total_ben']) }}
                        </td>

                        {{-- Remaining --}}
                        <td class="px-3 py-2.5 text-center text-xs font-extrabold text-indigo-900 border border-blue-200 bg-indigo-100">
                            {{ number_format($totals['remaining_ben']) }}
                        </td>

                        {{-- Pending --}}
                        <td class="px-3 py-2.5 text-center text-xs font-extrabold text-amber-900 border border-blue-200">
                            {{ number_format($totals['pending_lots']) }}
                        </td>
                        <td class="px-3 py-2.5 text-center text-xs font-extrabold text-amber-900 border border-blue-200">
                            {{ number_format($totals['pending_ben']) }}
                        </td>

                        {{-- Verified --}}
                        <td class="px-3 py-2.5 text-center text-xs font-extrabold text-sky-900 border border-blue-200">
                            {{ number_format($totals['verified_lots']) }}
                        </td>
                        <td class="px-3 py-2.5 text-center text-xs font-extrabold text-sky-900 border border-blue-200">
                            {{ number_format($totals['verified_ben']) }}
                        </td>

                        {{-- Approved --}}
                        <td class="px-3 py-2.5 text-center text-sm font-black text-green-800 border border-blue-200 bg-blue-100">
                            {{ number_format($totals['approved_lots']) }}
                        </td>
                        <td class="px-3 py-2.5 text-center text-sm font-black text-green-800 border border-blue-200 bg-blue-100">
                            {{ number_format($totals['approved_ben']) }}
                        </td>

                        {{-- Rejected --}}
                        <td class="px-3 py-2.5 text-center text-xs font-extrabold text-rose-800 border border-blue-200">
                            {{ number_format($totals['rejected_ben']) }}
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
                    · Level: <strong class="text-blue-600">{{ $locationLabel }}</strong>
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
                        d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                </svg>
                <p class="text-sm font-semibold text-gray-500">No lot data found for this selection</p>
                <p class="text-xs text-gray-400">Try adjusting your location filters and search again</p>
            </div>
        </div>
    </div>

    @endif
</div>

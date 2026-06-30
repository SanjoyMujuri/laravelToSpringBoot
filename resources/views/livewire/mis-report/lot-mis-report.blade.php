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

                        {{-- Remaining --}}
                        <td class="px-3 py-2 text-center text-xs font-bold text-indigo-700 border border-gray-200 bg-indigo-50/20">
                            @if(in_array($reportLevel, ['state', 'block-subdivision', 'block', 'subdivision', 'municipality']) && $row['remaining_ben'] > 0)
                                <button type="button" wire:click="openRemainingModal({{ $row['location_id'] }}, '{{ addslashes($row['location_name']) }}')" class="hover:underline text-indigo-700 hover:text-indigo-900 focus:outline-none flex items-center justify-center gap-1 mx-auto font-bold">
                                    <span>{{ number_format($row['remaining_ben']) }}</span>
                                    <svg class="w-3.5 h-3.5 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                </button>
                            @else
                                {{ number_format($row['remaining_ben']) }}
                            @endif
                        </td>

                        {{-- Total --}}
                        <td class="px-3 py-2 text-center text-xs font-bold text-blue-800 border border-gray-200 bg-blue-50/30">
                            {{ number_format($row['total_lots']) }}
                        </td>
                        <td class="px-3 py-2 text-center text-xs font-bold text-blue-700 border border-gray-200 bg-blue-50/30">
                            {{ number_format($row['total_ben']) }}
                        </td>

                        {{-- Pending --}}
                        <td class="px-3 py-2 text-center text-xs font-medium text-amber-800 border border-gray-200">
                            @if($row['pending_lots'] > 0)
                                <button type="button" wire:click="openCreatorModal({{ $row['location_id'] }}, 'pending', '{{ addslashes($row['location_name']) }}')" class="hover:underline text-amber-800 hover:text-amber-900 focus:outline-none flex items-center justify-center gap-1 mx-auto font-bold">
                                    <span>{{ number_format($row['pending_lots']) }}</span>
                                    <svg class="w-3 h-3 opacity-60" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                </button>
                            @else
                                0
                            @endif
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

                        {{-- Remaining --}}
                        <td class="px-3 py-2.5 text-center text-xs font-extrabold text-indigo-900 border border-blue-200 bg-indigo-100">
                            {{ number_format($totals['remaining_ben']) }}
                        </td>

                        {{-- Total --}}
                        <td class="px-3 py-2.5 text-center text-xs font-extrabold text-blue-900 border border-blue-200 bg-blue-100">
                            {{ number_format($totals['total_lots']) }}
                        </td>
                        <td class="px-3 py-2.5 text-center text-xs font-extrabold text-blue-900 border border-blue-200 bg-blue-100">
                            {{ number_format($totals['total_ben']) }}
                        </td>

                        {{-- Pending --}}
                        <td class="px-3 py-2.5 text-center text-xs font-extrabold text-amber-900 border border-blue-200">
                            @if($totals['pending_lots'] > 0)
                                <button type="button" wire:click="openCreatorModal(null, 'pending', 'Grand Total')" class="hover:underline text-amber-900 hover:text-amber-950 focus:outline-none flex items-center justify-center gap-1 mx-auto font-extrabold">
                                    <span>{{ number_format($totals['pending_lots']) }}</span>
                                    <svg class="w-3 h-3 opacity-60" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                </button>
                            @else
                                0
                            @endif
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

    {{-- Creator Details Modal --}}
    @if ($showCreatorModal)
    <!-- Modal Backdrop -->
    <div class="fixed inset-0 z-[9998] transition-opacity duration-300" style="background:rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px);"></div>

    <!-- Modal Box -->
    <div class="fixed inset-0 z-[9999] flex items-center justify-center p-4 overflow-y-auto">
        <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl w-full max-w-4xl flex flex-col max-h-[85vh] transform transition-all duration-300 scale-100 border border-gray-100 dark:border-gray-700">
            
            <!-- Modal Header -->
            <div class="px-6 py-4 flex items-center justify-between border-b border-gray-100 dark:border-gray-700 bg-gradient-to-r from-blue-900 via-blue-800 to-blue-700 text-white rounded-t-2xl">
                <div>
                    <h3 class="text-base font-bold text-white flex items-center gap-2">
                        <svg class="w-5 h-5 opacity-90" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                        {{ $creatorModalTitle }}
                    </h3>
                </div>
                <button type="button" wire:click="closeCreatorModal" class="text-white hover:text-blue-100 bg-blue-950/20 hover:bg-blue-950/40 p-1.5 rounded-full transition-all focus:outline-none focus:ring-2 focus:ring-blue-300">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Modal Content -->
            <div class="p-6 overflow-y-auto flex-1 dark:text-gray-100">
                @if (empty($creatorModalData))
                    <div class="py-12 text-center text-gray-500 dark:text-gray-400">
                        <svg class="w-12 h-12 mx-auto text-gray-300 dark:text-gray-600 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                        <p class="font-medium text-sm text-gray-500">No creator details found for this selection</p>
                    </div>
                @else
                    <div class="overflow-x-auto rounded-xl border border-gray-100 dark:border-gray-700">
                        <table class="min-w-full divide-y divide-gray-100 dark:divide-gray-700 text-sm">
                            <thead class="bg-gray-50 dark:bg-gray-900/50">
                                <tr>
                                    <th scope="col" class="px-4 py-3 text-center text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Sl. No.</th>
                                    <th scope="col" class="px-4 py-3 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Creator Name</th>
                                    <th scope="col" class="px-4 py-3 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Mobile Number</th>
                                    <th scope="col" class="px-4 py-3 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Block / Office</th>
                                    <th scope="col" class="px-4 py-3 text-center text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Pending Lots</th>
                                    <th scope="col" class="px-4 py-3 text-center text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Pending Beneficiaries (For Verifier)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-700 bg-white dark:bg-gray-800">
                                @foreach ($creatorModalData as $idx => $creator)
                                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                                        <td class="px-4 py-3 text-center text-xs text-gray-500 font-medium">{{ $loop->iteration }}</td>
                                        <td class="px-4 py-3 text-left text-xs font-bold text-gray-900 dark:text-white">{{ $creator['name'] }}</td>
                                        <td class="px-4 py-3 text-left text-xs font-mono text-gray-600 dark:text-gray-300">
                                            @if($creator['mobile'] !== 'N/A')
                                                <a href="tel:{{ $creator['mobile'] }}" class="text-blue-600 dark:text-blue-400 hover:underline flex items-center gap-1 font-semibold">
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.94.725l.548 2.2a1 1 0 01-.321.988l-1.305.98a10.582 10.582 0 004.872 4.872l.98-1.305a1 1 0 01.988-.321l2.2.548a1 1 0 01.725.94V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                                                    </svg>
                                                    {{ $creator['mobile'] }}
                                                </a>
                                            @else
                                                <span class="text-gray-400">N/A</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-left text-xs text-gray-600 dark:text-gray-300 font-semibold">{{ $creator['block'] }}</td>
                                        <td class="px-4 py-3 text-center text-xs font-bold text-blue-700 dark:text-blue-400 bg-blue-50/20">
                                            {{ $creator['lots_count'] }}
                                        </td>
                                        <td class="px-4 py-3 text-center text-xs font-bold text-emerald-700 dark:text-emerald-400 bg-emerald-50/20">
                                            {{ number_format($creator['ben_count']) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <!-- Modal Footer -->
            <div class="px-6 py-3 bg-gray-50 dark:bg-gray-900/30 border-t border-gray-100 dark:border-gray-700 flex justify-end rounded-b-2xl">
                <button type="button" wire:click="closeCreatorModal" class="px-4 py-2 bg-gray-200 dark:bg-gray-700 hover:bg-gray-300 dark:hover:bg-gray-600 text-gray-800 dark:text-gray-200 text-xs font-bold rounded-lg transition-all focus:outline-none">
                    Close
                </button>
            </div>
        </div>
    </div>
    @endif

    {{-- Remaining Beneficiaries Breakdown Modal --}}
    @if ($showRemainingModal)
    <!-- Modal Backdrop -->
    <div class="fixed inset-0 z-[9998] transition-opacity duration-300" style="background:rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px);"></div>

    <!-- Modal Box -->
    <div class="fixed inset-0 z-[9999] flex items-center justify-center p-4 overflow-y-auto">
        <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl w-full max-w-2xl flex flex-col max-h-[85vh] transform transition-all duration-300 scale-100 border border-gray-100 dark:border-gray-700">
            
            <!-- Modal Header -->
            <div class="px-6 py-4 flex items-center justify-between border-b border-gray-100 dark:border-gray-700 bg-gradient-to-r from-indigo-900 via-indigo-800 to-indigo-700 text-white rounded-t-2xl">
                <div>
                    <h3 class="text-base font-bold text-white flex items-center gap-2">
                        <svg class="w-5 h-5 opacity-90" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                        </svg>
                        {{ $remainingModalTitle }}
                    </h3>
                </div>
                <button type="button" wire:click="closeRemainingModal" class="text-white hover:text-indigo-100 bg-indigo-950/20 hover:bg-indigo-950/40 p-1.5 rounded-full transition-all focus:outline-none focus:ring-2 focus:ring-indigo-300">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Modal Content -->
            <div class="p-6 overflow-y-auto flex-1 dark:text-gray-100">
                @if (empty($remainingModalData))
                    <div class="py-12 text-center text-gray-500 dark:text-gray-400">
                        <svg class="w-12 h-12 mx-auto text-gray-300 dark:text-gray-600 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                        <p class="font-medium text-sm text-gray-500">No breakdown details found for this selection</p>
                    </div>
                @else
                    <div class="overflow-x-auto rounded-xl border border-gray-100 dark:border-gray-700">
                        <table class="min-w-full divide-y divide-gray-100 dark:divide-gray-700 text-sm">
                            <thead class="bg-gray-50 dark:bg-gray-900/50">
                                <tr>
                                    <th scope="col" class="px-4 py-3 text-center text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider w-16">Sl. No.</th>
                                    <th scope="col" class="px-4 py-3 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Sub-Location Name</th>
                                    <th scope="col" class="px-4 py-3 text-center text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider w-40">Remaining Beneficiaries</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-700 bg-white dark:bg-gray-800">
                                @foreach ($remainingModalData as $idx => $subLoc)
                                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                                        <td class="px-4 py-3 text-center text-xs text-gray-500 font-medium">{{ $loop->iteration }}</td>
                                        <td class="px-4 py-3 text-left text-xs font-bold text-gray-900 dark:text-white">{{ $subLoc['name'] }}</td>
                                        <td class="px-4 py-3 text-center text-xs font-bold text-indigo-700 dark:text-indigo-400 bg-indigo-50/20">
                                            {{ number_format($subLoc['count']) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="bg-indigo-50/40 dark:bg-indigo-950/20 font-bold">
                                <tr>
                                    <td class="px-4 py-3 text-center text-xs text-gray-500"></td>
                                    <td class="px-4 py-3 text-left text-xs font-extrabold text-gray-900 dark:text-white">Total</td>
                                    <td class="px-4 py-3 text-center text-xs font-extrabold text-indigo-800 dark:text-indigo-300">
                                        {{ number_format($remainingModalTotal) }}
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                @endif
            </div>

            <!-- Modal Footer -->
            <div class="px-6 py-3 bg-gray-50 dark:bg-gray-900/30 border-t border-gray-100 dark:border-gray-700 flex justify-end rounded-b-2xl">
                <button type="button" wire:click="closeRemainingModal" class="px-4 py-2 bg-gray-200 dark:bg-gray-700 hover:bg-gray-300 dark:hover:bg-gray-600 text-gray-800 dark:text-gray-200 text-xs font-bold rounded-lg transition-all focus:outline-none">
                    Close
                </button>
            </div>
        </div>
    </div>
    @endif
</div>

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
            <table class="min-w-full text-sm border-collapse" id="ay-app-status-mis-report-table">
                <thead>
                    <tr>
                        <th class="px-3 py-3 text-center whitespace-nowrap border text-xs font-bold"
                            style="background-color:#9a3412 !important; color:#ffffff !important; min-width:50px; border-color:#7c2d12;">
                            Sl. No.
                        </th>

                        <th class="px-3 py-3 text-left whitespace-nowrap border text-xs font-bold"
                            style="background-color:#9a3412 !important; color:#ffffff !important; min-width:180px; border-color:#7c2d12;">
                            {{ $locationLabel }}
                        </th>

                        {{-- Total Submitted --}}
                        <th class="px-4 py-3 text-center whitespace-nowrap border text-xs font-bold"
                            style="background-color:#0369a1 !important; color:#e0f2fe !important; min-width:140px; border-color:#075985;">
                            <div class="flex flex-col items-center gap-1">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 opacity-90" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2" />
                                </svg>
                                Total Submitted<br><span class="font-normal opacity-90 text-[11px]">(AY Beneficiary)</span>
                            </div>
                        </th>

                        {{-- Pending Enquiry --}}
                        {{-- <th class="px-4 py-3 text-center whitespace-nowrap border text-xs font-bold"
                            style="background-color:#b45309 !important; color:#fef3c7 !important; min-width:140px; border-color:#92400e;">
                            <div class="flex flex-col items-center gap-1">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 opacity-90" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                Pending Enquiry<br><span class="font-normal opacity-90 text-[11px]">(AY Beneficiary)</span>
                            </div>
                        </th> --}}

                        {{-- Enquiry Completed --}}
                        <th class="px-4 py-3 text-center whitespace-nowrap border text-xs font-bold"
                            style="background-color:#92400e !important; color:#fde68a !important; min-width:140px; border-color:#78350f;">
                            <div class="flex flex-col items-center gap-1">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 opacity-90" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2" />
                                </svg>
                                Enquiry Completed<br><span class="font-normal opacity-90 text-[11px]">(AY Beneficiary)</span>
                            </div>
                        </th>

                        {{-- Verification Completed --}}
                        <th class="px-4 py-3 text-center whitespace-nowrap border text-xs font-bold"
                            style="background-color:#e06b00 !important; color:#ffffff !important; min-width:155px; border-color:#c05e00;">
                            <div class="flex flex-col items-center gap-1">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 opacity-90" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806" />
                                </svg>
                                Verification Completed<br><span class="font-normal opacity-90 text-[11px]">(AY Beneficiary)</span>
                            </div>
                        </th>

                        {{-- Approved --}}
                        <th class="px-4 py-3 text-center whitespace-nowrap border text-xs font-bold"
                            style="background-color:#15803d !important; color:#dcfce7 !important; min-width:110px; border-color:#166534;">
                            <div class="flex flex-col items-center gap-1">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 opacity-90" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                Approved<br><span class="font-normal opacity-90 text-[11px]">(AY Beneficiary)</span>
                            </div>
                        </th>
                    </tr>
                </thead>

                <tbody>
                    @foreach ($reportData as $index => $row)
                    <tr class="{{ $index % 2 === 0 ? 'bg-white' : 'bg-orange-50/40' }} hover:bg-orange-100/50 dark:hover:bg-gray-700 transition-colors duration-150">

                        {{-- Sl. No. --}}
                        <td class="px-3 py-2 text-center text-xs font-semibold text-gray-600 border border-gray-200">
                            {{ $loop->iteration }}
                        </td>

                        {{-- Location --}}
                        <td class="px-3 py-2 text-left text-xs font-bold text-gray-800 dark:text-gray-100 border border-gray-200">
                            {{ $row['location_name'] }}
                        </td>

                        {{-- Total Submitted --}}
                        <td class="px-3 py-2 text-center text-sm font-semibold border border-gray-200"
                            style="color:#0369a1;">
                            {{ number_format($row['total_submitted']) }}
                        </td>

                        {{-- Pending Enquiry --}}
                        {{-- <td class="px-3 py-2 text-center text-sm font-semibold border border-gray-200"
                            style="color:#b45309;">
                            {{ number_format($row['enq_pending']) }}
                        </td> --}}

                        {{-- Enquiry Completed --}}
                        <td class="px-3 py-2 text-center text-sm font-semibold border border-gray-200"
                            style="color:#92400e;">
                            {{ number_format($row['enq_completed']) }}
                        </td>

                        {{-- Verification Completed --}}
                        <td class="px-3 py-2 text-center text-sm font-semibold border border-gray-200"
                            style="color:#c05e00;">
                            {{ number_format($row['ver_completed']) }}
                        </td>

                        {{-- Approved --}}
                        <td class="px-3 py-2 text-center text-sm font-extrabold border border-gray-200 bg-green-50/30"
                            style="color:#15803d;">
                            {{ number_format($row['approved']) }}
                        </td>

                    </tr>
                    @endforeach
                </tbody>

                {{-- Grand Total footer --}}
                @if (!empty($totals))
                <tfoot class="sticky bottom-0 z-10 shadow-sm">
                    <tr style="background-color:#ffedd5 !important;" class="font-bold border-t-2 border-orange-300">

                        <td class="px-3 py-2.5 text-center border border-orange-200"></td>

                        <td class="px-3 py-2.5 text-left text-xs font-extrabold text-gray-800 border border-orange-200">
                            Grand Total:
                        </td>

                        {{-- Total Submitted total --}}
                        <td class="px-3 py-2.5 text-center text-sm font-extrabold border border-orange-200"
                            style="color:#0369a1; background-color:#e0f2fe;">
                            {{ number_format($totals['total_submitted']) }}
                        </td>

                        {{-- Pending Enquiry total --}}
                        {{-- <td class="px-3 py-2.5 text-center text-sm font-extrabold border border-orange-200"
                            style="color:#92400e; background-color:#fef3c7;">
                            {{ number_format($totals['enq_pending']) }}
                        </td> --}}

                        {{-- Enquiry Completed total --}}
                        <td class="px-3 py-2.5 text-center text-sm font-extrabold border border-orange-200"
                            style="color:#78350f; background-color:#fef9c3;">
                            {{ number_format($totals['enq_completed']) }}
                        </td>

                        {{-- Verification Completed total --}}
                        <td class="px-3 py-2.5 text-center text-sm font-extrabold border border-orange-200"
                            style="color:#9a3412; background-color:#ffedd5;">
                            {{ number_format($totals['ver_completed']) }}
                        </td>

                        {{-- Approved total --}}
                        <td class="px-3 py-2.5 text-center text-sm font-black border border-orange-200 bg-orange-100"
                            style="color:#14532d;">
                            {{ number_format($totals['approved']) }}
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
                        d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <p class="text-sm font-semibold text-gray-500">No data found for this selection</p>
                <p class="text-xs text-gray-400">Try adjusting your location filters and search again</p>
            </div>
        </div>
    </div>

    @endif
</div>

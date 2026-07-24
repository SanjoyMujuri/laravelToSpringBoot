<div class="w-full space-y-4" wire:loading.class="opacity-60">

    <div wire:loading.flex wire:target="filtersApplied,loadReport" class="h-1 w-full bg-gradient-to-r from-[#1e3a8a] via-[#3b82f6] to-[#60a5fa]
               animate-pulse rounded-t-2xl fixed top-0 left-0 z-50">
    </div>

    @livewire('loader')

    @livewire('filter-lgd-master', ['button_show' => 1])
    @if ($showReport && !empty($reportData))
        <div
            class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden mt-4">
            <div class="px-6 py-4 flex flex-wrap items-center justify-between gap-3"
                style="background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 50%, #60a5fa 100%);">
                <div>
                    <h2 class="text-base font-bold text-white flex items-center gap-2">
                        <svg class="w-5 h-5 opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        {{ $reportHeading }}
                    </h2>
                    <p class="text-blue-100 text-xs mt-0.5">
                        Report Generated: {{ $reportGeneratedAt }}
                    </p>
                </div>
                <div class="flex items-center gap-3">
                    <span
                        class="inline-flex items-center px-3 py-1 text-xs font-bold text-blue-955 bg-blue-50 rounded-full shadow-sm">
                        {{ count($reportData) }} {{ $locationLabel }}{{ count($reportData) > 1 ? 's' : '' }}
                    </span>
                    <button wire:click="exportExcel" class="inline-flex items-center gap-2 px-3 py-1.5
                                    bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-lg
                                    border border-emerald-500 shadow-sm transition-all duration-200 transform hover:scale-[1.02]
                                    focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"
                            stroke="currentColor" class="w-4 h-4">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                        </svg>
                        <span>Export Excel</span>
                    </button>
                </div>
            </div>

            {{-- Table --}}
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm border-collapse" id="ay-consolidated-mis-july-table">
                    <thead>
                        <tr>
                            <th
                                class="px-3 py-3 text-center whitespace-nowrap border text-xs font-bold bg-blue-800 text-white border-blue-900">
                                Sl. No.
                            </th>

                            <th
                                class="px-3 py-3 text-left whitespace-nowrap border text-xs font-bold bg-blue-800 text-white border-blue-900 min-w-[180px]">
                                {{ $locationLabel }}
                            </th>

                            <th
                                class="px-4 py-3 text-center whitespace-nowrap border text-xs font-bold bg-blue-700 text-white border-blue-800">
                                <div class="flex flex-col items-center gap-1">
                                    Total Annapurna Applications - July<br><span class="font-normal opacity-90 text-[11px]">(No. Members)</span>
                                </div>
                            </th>

                            <th
                                class="px-4 py-3 text-center whitespace-nowrap border text-xs font-bold bg-blue-700 text-white border-blue-800">
                                <div class="flex flex-col items-center gap-1">
                                    Revert<br><span class="font-normal opacity-90 text-[11px]">(No. Members)</span>
                                </div>
                            </th>

                            <th
                                class="px-4 py-3 text-center whitespace-nowrap border text-xs font-bold bg-blue-700 text-white border-blue-800">
                                <div class="flex flex-col items-center gap-1">
                                    Enquiry Pending<br><span class="font-normal opacity-90 text-[11px]">(No. Members)</span>
                                </div>
                            </th>

                            <th
                                class="px-4 py-3 text-center whitespace-nowrap border text-xs font-bold bg-blue-700 text-white border-blue-800">
                                <div class="flex flex-col items-center gap-1">
                                    Enquiry Done<br><span class="font-normal opacity-90 text-[11px]">(No. Members)</span>
                                </div>
                            </th>

                            <th
                                class="px-4 py-3 text-center whitespace-nowrap border text-xs font-bold bg-blue-700 text-white border-blue-800">
                                <div class="flex flex-col items-center gap-1">
                                    Verification Pending<br><span class="font-normal opacity-90 text-[11px]">(Enquiry Done)</span>
                                </div>
                            </th>

                            <th
                                class="px-4 py-3 text-center whitespace-nowrap border text-xs font-bold bg-blue-700 text-white border-blue-800">
                                <div class="flex flex-col items-center gap-1">
                                    Further Verification Required<br><span class="font-normal opacity-90 text-[11px]">(No. Members)</span>
                                </div>
                            </th>

                            <th
                                class="px-4 py-3 text-center whitespace-nowrap border text-xs font-bold bg-blue-700 text-white border-blue-800">
                                <div class="flex flex-col items-center gap-1">
                                    Verification Done<br><span class="font-normal opacity-90 text-[11px]">(No. Members)</span>
                                </div>
                            </th>

                            <th
                                class="px-4 py-3 text-center whitespace-nowrap border text-xs font-bold bg-blue-700 text-white border-blue-800">
                                <div class="flex flex-col items-center gap-1">
                                    Approval Pending<br><span class="font-normal opacity-90 text-[11px]">(Approval Pending)</span>
                                </div>
                            </th>

                            <th
                                class="px-4 py-3 text-center whitespace-nowrap border text-xs font-bold bg-blue-700 text-white border-blue-800">
                                <div class="flex flex-col items-center gap-1">
                                    Approval Done<br><span class="font-normal opacity-90 text-[11px]">(No. Members)</span>
                                </div>
                            </th>

                            <th
                                class="px-4 py-3 text-center whitespace-nowrap border text-xs font-bold bg-red-800 text-white border-red-900">
                                <div class="flex flex-col items-center gap-1">
                                    Reject<br><span class="font-normal opacity-90 text-[11px]">(No. Members)</span>
                                </div>
                            </th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($reportData as $index => $row)
                            <tr
                                class="{{ $index % 2 === 0 ? 'bg-white' : 'bg-blue-50/20' }} hover:bg-blue-100/40 dark:hover:bg-gray-700 transition-colors duration-150">

                                <td class="px-3 py-2 text-center text-xs font-semibold text-gray-600 border border-gray-200">
                                    {{ $loop->iteration }}
                                </td>

                                <td
                                    class="px-3 py-2 text-left text-xs font-bold text-gray-800 dark:text-gray-100 border border-gray-200">
                                    {{ $row['location_name'] }}
                                </td>

                                <td class="px-3 py-2 text-center text-sm font-semibold border border-gray-200 text-blue-800">
                                    {{ number_format($row['total_annapurna_applied_july']) }}
                                </td>

                                <td class="px-3 py-2 text-center text-sm font-semibold border border-gray-200 text-blue-800">
                                    {{ number_format($row['revert']) }}
                                </td>

                                <td class="px-3 py-2 text-center text-sm font-semibold border border-gray-200 text-blue-800">
                                    {{ number_format($row['enquiry_pending']) }}
                                </td>

                                <td class="px-3 py-2 text-center text-sm font-semibold border border-gray-200 text-blue-800">
                                    {{ number_format($row['enquiry_done']) }}
                                </td>

                                <td class="px-3 py-2 text-center text-sm font-semibold border border-gray-200 text-blue-800">
                                    {{ number_format($row['verification_pending']) }}
                                </td>

                                <td class="px-3 py-2 text-center text-sm font-semibold border border-gray-200 text-blue-800">
                                    {{ number_format($row['further_verification_req']) }}
                                </td>

                                <td class="px-3 py-2 text-center text-sm font-semibold border border-gray-200 text-blue-800">
                                    {{ number_format($row['verification_complete']) }}
                                </td>

                                <td class="px-3 py-2 text-center text-sm font-semibold border border-gray-200 text-blue-800">
                                    {{ number_format($row['approval_pending']) }}
                                </td>

                                <td class="px-3 py-2 text-center text-sm font-semibold border border-gray-200 text-blue-800">
                                    {{ number_format($row['approval_done']) }}
                                </td>

                                <td
                                    class="px-3 py-2 text-center text-sm font-bold border border-gray-200 text-red-800 bg-red-50/20">
                                    {{ number_format($row['reject']) }}
                                </td>

                            </tr>
                        @endforeach
                    </tbody>

                    @if (!empty($totals))
                        <tfoot class="sticky bottom-0 z-10 shadow-sm">
                            <tr class="font-bold border-t-2 border-blue-300 bg-blue-100">

                                <td class="px-3 py-2.5 text-center border border-blue-200"></td>

                                <td class="px-3 py-2.5 text-left text-xs font-extrabold text-gray-800 border border-blue-200">
                                    Grand Total:
                                </td>

                                <td class="px-3 py-2.5 text-center text-sm font-extrabold border border-blue-200 text-blue-900">
                                    {{ number_format($totals['total_annapurna_applied_july']) }}
                                </td>

                                <td class="px-3 py-2.5 text-center text-sm font-extrabold border border-blue-200 text-blue-900">
                                    {{ number_format($totals['revert']) }}
                                </td>

                                <td class="px-3 py-2.5 text-center text-sm font-extrabold border border-blue-200 text-blue-900">
                                    {{ number_format($totals['enquiry_pending']) }}
                                </td>

                                <td class="px-3 py-2.5 text-center text-sm font-extrabold border border-blue-200 text-blue-900">
                                    {{ number_format($totals['enquiry_done']) }}
                                </td>

                                <td class="px-3 py-2.5 text-center text-sm font-extrabold border border-blue-200 text-blue-900">
                                    {{ number_format($totals['verification_pending']) }}
                                </td>

                                <td class="px-3 py-2.5 text-center text-sm font-extrabold border border-blue-200 text-blue-900">
                                    {{ number_format($totals['further_verification_req']) }}
                                </td>

                                <td class="px-3 py-2.5 text-center text-sm font-extrabold border border-blue-200 text-blue-900">
                                    {{ number_format($totals['verification_complete']) }}
                                </td>

                                <td class="px-3 py-2.5 text-center text-sm font-extrabold border border-blue-200 text-blue-900">
                                    {{ number_format($totals['approval_pending']) }}
                                </td>

                                <td class="px-3 py-2.5 text-center text-sm font-extrabold border border-blue-200 text-blue-900">
                                    {{ number_format($totals['approval_done']) }}
                                </td>

                                <td
                                    class="px-3 py-2.5 text-center text-sm font-extrabold border border-red-200 text-red-900 bg-red-100/50">
                                    {{ number_format($totals['reject']) }}
                                </td>

                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>
    @else
        @if ($showReport)
            <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 text-center mt-4">
                <p class="text-sm text-amber-800 font-medium">No data found for the selected filters.</p>
            </div>
        @endif
    @endif
</div>

<div class="w-full space-y-4" wire:loading.class="opacity-60">

    <div wire:loading.flex wire:target="filtersApplied,loadReport" class="h-1 w-full bg-gradient-to-r from-[#0f766e] via-[#0d9488] to-[#14b8a6]
               animate-pulse rounded-t-2xl fixed top-0 left-0 z-50">
    </div>

    @livewire('loader')

    @livewire('filter-lgd-master', ['button_show' => 1])
    @if ($showReport && !empty($reportData))
        <div
            class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden mt-4">
            <div class="px-6 py-4 flex flex-wrap items-center justify-between gap-3"
                style="background: linear-gradient(135deg, #0f766e 0%, #0d9488 50%, #14b8a6 100%);">
                <div>
                    <h2 class="text-base font-bold text-white flex items-center gap-2">
                        <svg class="w-5 h-5 opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        {{ $reportHeading }}
                    </h2>
                    <p class="text-teal-100 text-xs mt-0.5">
                        Report Generated: {{ $reportGeneratedAt }}
                    </p>
                </div>
                <div class="flex items-center gap-3">
                    <span
                        class="inline-flex items-center px-3 py-1 text-xs font-bold text-teal-950 bg-teal-100 rounded-full shadow-sm">
                        {{ count($reportData) }} {{ $locationLabel }}{{ count($reportData) > 1 ? 's' : '' }}
                    </span>
                    <button wire:click="exportExcel"
                        class="inline-flex items-center gap-2 px-3 py-1.5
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
                <table class="min-w-full text-sm border-collapse" id="ay-consolidated-status-mis-report-table">
                    <thead>
                        <tr>
                            <th
                                class="px-3 py-3 text-center whitespace-nowrap border text-xs font-bold bg-teal-800 text-white border-teal-900">
                                Sl. No.
                            </th>

                            <th
                                class="px-3 py-3 text-left whitespace-nowrap border text-xs font-bold bg-teal-800 text-white border-teal-900 min-w-[180px]">
                                {{ $locationLabel }}
                            </th>

                            <th
                                class="px-4 py-3 text-center whitespace-nowrap border text-xs font-bold bg-teal-700 text-white border-teal-800">
                                <div class="flex flex-col items-center gap-1">
                                    Total Annapurna Applied<br><span class="font-normal opacity-90 text-[11px]">(No.
                                        Members)</span>
                                </div>
                            </th>

                            <th
                                class="px-4 py-3 text-center whitespace-nowrap border text-xs font-bold bg-teal-700 text-white border-teal-800">
                                <div class="flex flex-col items-center gap-1">
                                    Total Reverted<br><span class="font-normal opacity-90 text-[11px]">(No.
                                        Members)</span>
                                </div>
                            </th>

                            <th
                                class="px-4 py-3 text-center whitespace-nowrap border text-xs font-bold bg-teal-700 text-white border-teal-800">
                                <div class="flex flex-col items-center gap-1">
                                    Total Enquiry Pending<br><span class="font-normal opacity-90 text-[11px]">(No.
                                        Members)</span>
                                </div>
                            </th>
                            <th
                                class="px-4 py-3 text-center whitespace-nowrap border text-xs font-bold bg-teal-700 text-white border-teal-800">
                                <div class="flex flex-col items-center gap-1">
                                    Total Enquiry Done<br><span class="font-normal opacity-90 text-[11px]">(No.
                                        Members)</span>
                                </div>
                            </th>

                            <th
                                class="px-4 py-3 text-center whitespace-nowrap border text-xs font-bold bg-teal-700 text-white border-teal-800">
                                <div class="flex flex-col items-center gap-1">
                                    Total Verification Pending<br><span class="font-normal opacity-90 text-[11px]">(No.
                                        Members)</span>
                                </div>
                            </th>

                            <th
                                class="px-4 py-3 text-center whitespace-nowrap border text-xs font-bold bg-teal-700 text-white border-teal-800">
                                <div class="flex flex-col items-center gap-1">
                                    Total Verification Done<br><span class="font-normal opacity-90 text-[11px]">(No.
                                        Members)</span>
                                </div>
                            </th>

                            <th
                                class="px-4 py-3 text-center whitespace-nowrap border text-xs font-bold bg-teal-700 text-white border-teal-800">
                                <div class="flex flex-col items-center gap-1">
                                    Total Further Verification Required<br><span
                                        class="font-normal opacity-90 text-[11px]">(No.
                                        Members)</span>
                                </div>
                            </th>
                            <th
                                class="px-4 py-3 text-center whitespace-nowrap border text-xs font-bold bg-teal-700 text-white border-teal-800">
                                <div class="flex flex-col items-center gap-1">
                                    Total Approval Pending<br><span class="font-normal opacity-90 text-[11px]">(No.
                                        Members)</span>
                                </div>
                            </th>
                            <th
                                class="px-4 py-3 text-center whitespace-nowrap border text-xs font-bold bg-teal-700 text-white border-teal-800">
                                <div class="flex flex-col items-center gap-1">
                                    Total Approved<br><span class="font-normal opacity-90 text-[11px]">(No. Members)</span>
                                </div>
                            </th>

                            <th
                                class="px-4 py-3 text-center whitespace-nowrap border text-xs font-bold bg-teal-700 text-white border-teal-800">
                                <div class="flex flex-col items-center gap-1">
                                    Total Rejected<br><span class="font-normal opacity-90 text-[11px]">(No. Members)</span>
                                </div>
                            </th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($reportData as $index => $row)
                            <tr
                                class="{{ $index % 2 === 0 ? 'bg-white' : 'bg-teal-50/40' }} hover:bg-teal-100/50 dark:hover:bg-gray-700 transition-colors duration-150">

                                <td class="px-3 py-2 text-center text-xs font-semibold text-gray-600 border border-gray-200">
                                    {{ $loop->iteration }}
                                </td>

                                <td
                                    class="px-3 py-2 text-left text-xs font-bold text-gray-800 dark:text-gray-100 border border-gray-200">
                                    {{ $row['location_name'] }}
                                </td>

                                <td class="px-3 py-2 text-right text-sm font-semibold border border-gray-200 text-teal-800">
                                    {{ number_format($row['total_annapurna_applied']) }}
                                </td>

                                <td class="px-3 py-2 text-right text-sm font-semibold border border-gray-200 text-teal-800">
                                    {{ number_format($row['total_reverted']) }}
                                </td>

                                <td class="px-3 py-2 text-right text-sm font-semibold border border-gray-200 text-teal-800">
                                    {{ number_format($row['total_enquiry_pending']) }}
                                </td>

                                <td class="px-3 py-2 text-right text-sm font-semibold border border-gray-200 text-teal-800">
                                    {{ number_format($row['total_enquiry_done']) }}
                                </td>

                                <td class="px-3 py-2 text-right text-sm font-semibold border border-gray-200 text-teal-800">
                                    {{ number_format($row['total_verification_pending'] ?? 0) }}
                                </td>

                                <td class="px-3 py-2 text-right text-sm font-semibold border border-gray-200 text-teal-800">
                                    {{ number_format($row['total_verification_done']) }}
                                </td>

                                <td class="px-3 py-2 text-right text-sm font-semibold border border-gray-200 text-teal-800">
                                    {{ number_format($row['total_verification_required']) }}
                                </td>

                                <td class="px-3 py-2 text-right text-sm font-semibold border border-gray-200 text-teal-800">
                                    {{ number_format($row['total_approval_pending'] ?? 0) }}
                                </td>

                                <td class="px-3 py-2 text-right text-sm font-semibold border border-gray-200 text-teal-800">
                                    {{ number_format($row['total_approved']) }}
                                </td>

                                <td class="px-3 py-2 text-right text-sm font-semibold border border-gray-200 text-teal-800">
                                    {{ number_format($row['total_rejected']) }}
                                </td>

                            </tr>
                        @endforeach
                    </tbody>

                    @if (!empty($totals))
                        <tfoot class="sticky bottom-0 z-10 shadow-sm">
                            <tr class="font-bold border-t-2 border-teal-300 bg-teal-100">

                                <td class="px-3 py-2.5 text-center border border-teal-200"></td>

                                <td class="px-3 py-2.5 text-left text-xs font-extrabold text-gray-800 border border-teal-200">
                                    Grand Total:
                                </td>

                                <td class="px-3 py-2.5 text-right text-sm font-extrabold border border-teal-200 text-teal-900">
                                    {{ number_format($totals['total_annapurna_applied']) }}
                                </td>
                                <td class="px-3 py-2.5 text-right text-sm font-extrabold border border-teal-200 text-teal-900">
                                    {{ number_format($totals['total_reverted']) }}
                                </td>
                                <td class="px-3 py-2.5 text-right text-sm font-extrabold border border-teal-200 text-teal-900">
                                    {{ number_format($totals['total_enquiry_pending']) }}
                                </td>
                                <td class="px-3 py-2.5 text-right text-sm font-extrabold border border-teal-200 text-teal-900">
                                    {{ number_format($totals['total_enquiry_done']) }}
                                </td>
                                <td class="px-3 py-2.5 text-right text-sm font-extrabold border border-teal-200 text-teal-900">
                                    {{ number_format($totals['total_verification_pending'] ?? 0) }}
                                </td>

                                <td class="px-3 py-2.5 text-right text-sm font-extrabold border border-teal-200 text-teal-900">
                                    {{ number_format($totals['total_verification_done']) }}
                                </td>
                                <td class="px-3 py-2.5 text-right text-sm font-extrabold border border-teal-200 text-teal-900">
                                    {{ number_format($totals['total_verification_required']) }}
                                </td>
                                <td class="px-3 py-2.5 text-right text-sm font-extrabold border border-teal-200 text-teal-900">
                                    {{ number_format($totals['total_approval_pending'] ?? 0) }}
                                </td>
                                <td class="px-3 py-2.5 text-right text-sm font-extrabold border border-teal-200 text-teal-900">
                                    {{ number_format($totals['total_approved']) }}
                                </td>

                                <td class="px-3 py-2.5 text-right text-sm font-extrabold border border-teal-200 text-teal-900">
                                    {{ number_format($totals['total_rejected']) }}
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
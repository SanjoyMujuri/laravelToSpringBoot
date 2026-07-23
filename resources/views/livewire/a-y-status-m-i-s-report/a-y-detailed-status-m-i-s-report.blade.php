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
                <table class="min-w-full text-sm border-collapse shadow-sm" id="ay-detailed-status-mis-report-table">
                    <thead>
                        {{-- Row 1: Group Headers --}}
                        <tr class="bg-teal-900 text-white">
                            <th rowspan="2" class="px-3 py-3 text-center whitespace-nowrap border border-teal-700 text-xs font-bold w-12">
                                Sl. No.
                            </th>
                            <th rowspan="2" class="px-3 py-3 text-left whitespace-nowrap border border-teal-700 text-xs font-bold min-w-[150px]">
                                {{ $locationLabel }}
                            </th>
                            <th rowspan="2" class="px-4 py-3 text-center whitespace-nowrap border border-teal-700 text-xs font-bold bg-teal-800">
                                <div class="flex flex-col items-center gap-1">
                                    Total Annapurna Applied<br><span class="font-normal opacity-90 text-[10px]">(Total Members)</span>
                                </div>
                            </th>
                            <th colspan="2" class="px-3 py-2 text-center whitespace-nowrap border border-teal-700 text-xs font-bold bg-sky-800">
                                Entry Stage
                            </th>
                            <th colspan="6" class="px-3 py-2 text-center whitespace-nowrap border border-teal-700 text-xs font-bold bg-indigo-800">
                                Verification Stage
                            </th>
                            <th colspan="2" class="px-3 py-2 text-center whitespace-nowrap border border-teal-700 text-xs font-bold bg-purple-800">
                                Approval Stage
                            </th>
                            <th colspan="2" class="px-3 py-2 text-center whitespace-nowrap border border-teal-700 text-xs font-bold bg-emerald-800">
                                Final Status
                            </th>
                        </tr>
                        {{-- Row 2: Sub-headers --}}
                        <tr class="text-white">
                            {{-- Entry Stage --}}
                            <th class="px-2 py-2 text-center whitespace-nowrap border border-teal-700 text-[11px] font-semibold bg-sky-700 min-w-[80px]">
                                Draft
                            </th>
                            <th class="px-2 py-2 text-center whitespace-nowrap border border-teal-700 text-[11px] font-semibold bg-sky-700 min-w-[100px]">
                                Final Submitted
                            </th>
                            {{-- Verification Stage --}}
                            <th class="px-2 py-2 text-center whitespace-nowrap border border-teal-700 text-[11px] font-semibold bg-indigo-700 min-w-[80px]">
                                Reverted
                            </th>
                            <th class="px-2 py-2 text-center whitespace-nowrap border border-teal-700 text-[11px] font-semibold bg-indigo-700 min-w-[90px]">
                                Verifier Hold
                            </th>
                            <th class="px-2 py-2 text-center whitespace-nowrap border border-teal-700 text-[11px] font-semibold bg-indigo-700 min-w-[120px]">
                                Recommend Reject
                            </th>
                            <th class="px-2 py-2 text-center whitespace-nowrap border border-teal-700 text-[11px] font-semibold bg-indigo-700 min-w-[120px]">
                                Recommend Accept
                            </th>
                            <th class="px-2 py-2 text-center whitespace-nowrap border border-teal-700 text-[11px] font-semibold bg-indigo-700 min-w-[110px]">
                                Accepted Family
                            </th>
                            <th class="px-2 py-2 text-center whitespace-nowrap border border-teal-700 text-[11px] font-semibold bg-indigo-700 min-w-[120px]">
                                Verify Complete
                            </th>
                            {{-- Approval Stage --}}
                            <th class="px-2 py-2 text-center whitespace-nowrap border border-teal-700 text-[11px] font-semibold bg-purple-700 min-w-[90px]">
                                Approver Hold
                            </th>
                            <th class="px-2 py-2 text-center whitespace-nowrap border border-teal-700 text-[11px] font-semibold bg-purple-700 min-w-[130px]">
                                Recommend App. Reject
                            </th>
                            {{-- Final Status --}}
                            <th class="px-2 py-2 text-center whitespace-nowrap border border-teal-700 text-[11px] font-bold bg-emerald-700 min-w-[80px]">
                                Approved
                            </th>
                            <th class="px-2 py-2 text-center whitespace-nowrap border border-teal-700 text-[11px] font-bold bg-rose-700 min-w-[80px]">
                                Rejected
                            </th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700 bg-white dark:bg-gray-800">
                        @foreach ($reportData as $index => $row)
                            <tr class="hover:bg-teal-50 dark:hover:bg-gray-700 transition-colors duration-150 group">
                                <td class="px-3 py-2 text-center text-xs font-medium text-gray-500 border-x border-gray-200">
                                    {{ $loop->iteration }}
                                </td>
                                <td class="px-3 py-2 text-left text-xs font-bold text-gray-800 dark:text-gray-100 border-x border-gray-200 bg-gray-50 group-hover:bg-teal-50">
                                    {{ $row['location_name'] }}
                                </td>
                                <td class="px-3 py-2 text-center text-sm font-bold text-teal-700 border-x border-gray-200 bg-teal-50/30">
                                    {{ number_format($row['total_annapurna_applied']) }}
                                </td>
                                {{-- Entry Stage --}}
                                <td class="px-2 py-2 text-center text-xs font-semibold text-gray-600 border-x border-gray-200">
                                    {{ number_format($row['draft_count']) }}
                                </td>
                                <td class="px-2 py-2 text-center text-xs font-semibold text-sky-700 border-x border-gray-200 bg-sky-50/20">
                                    {{ number_format($row['final_submit_count']) }}
                                </td>
                                {{-- Verification Stage --}}
                                <td class="px-2 py-2 text-center text-xs font-semibold text-amber-600 border-x border-gray-200">
                                    {{ number_format($row['revert_all_count']) }}
                                </td>
                                <td class="px-2 py-2 text-center text-xs font-semibold text-amber-600 border-x border-gray-200">
                                    {{ number_format($row['verifier_hold_count']) }}
                                </td>
                                <td class="px-2 py-2 text-center text-xs font-semibold text-rose-600 border-x border-gray-200 bg-rose-50/10">
                                    {{ number_format($row['recommend_reject_count']) }}
                                </td>
                                <td class="px-2 py-2 text-center text-xs font-semibold text-emerald-600 border-x border-gray-200 bg-emerald-50/10">
                                    {{ number_format($row['recommend_accept_count']) }}
                                </td>
                                <td class="px-2 py-2 text-center text-xs font-semibold text-emerald-700 border-x border-gray-200 bg-emerald-50/20">
                                    {{ number_format($row['accept_family_count']) }}
                                </td>
                                <td class="px-2 py-2 text-center text-xs font-bold text-indigo-700 border-x border-gray-200 bg-indigo-50/20">
                                    {{ number_format($row['verify_complete_count']) }}
                                </td>
                                {{-- Approval Stage --}}
                                <td class="px-2 py-2 text-center text-xs font-semibold text-amber-600 border-x border-gray-200">
                                    {{ number_format($row['approver_hold_count']) }}
                                </td>
                                <td class="px-2 py-2 text-center text-xs font-semibold text-rose-600 border-x border-gray-200 bg-rose-50/10">
                                    {{ number_format($row['recommend_approver_reject_count']) }}
                                </td>
                                {{-- Final Status --}}
                                <td class="px-2 py-2 text-center text-sm font-extrabold text-emerald-700 border-x border-gray-200 bg-emerald-100/50">
                                    {{ number_format($row['approve_count']) }}
                                </td>
                                <td class="px-2 py-2 text-center text-sm font-extrabold text-rose-700 border-x border-gray-200 bg-rose-100/50">
                                    {{ number_format($row['reject_all_count']) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>

                    @if (!empty($totals))
                        <tfoot class="sticky bottom-0 z-10 shadow-[0_-4px_6px_-1px_rgba(0,0,0,0.1)]">
                            <tr class="border-t-[3px] border-teal-600 bg-teal-50">
                                <td class="px-3 py-3 text-center border-x border-teal-200"></td>
                                <td class="px-3 py-3 text-left text-xs font-extrabold text-teal-900 border-x border-teal-200 uppercase tracking-wide">
                                    Grand Total
                                </td>
                                <td class="px-3 py-3 text-center text-base font-black text-teal-800 border-x border-teal-200 bg-teal-100/50">
                                    {{ number_format($totals['total_annapurna_applied']) }}
                                </td>
                                <td class="px-2 py-3 text-center text-xs font-bold text-gray-700 border-x border-teal-200">
                                    {{ number_format($totals['draft_count']) }}
                                </td>
                                <td class="px-2 py-3 text-center text-sm font-black text-sky-800 border-x border-teal-200 bg-sky-100/30">
                                    {{ number_format($totals['final_submit_count']) }}
                                </td>
                                <td class="px-2 py-3 text-center text-xs font-bold text-amber-700 border-x border-teal-200">
                                    {{ number_format($totals['revert_all_count']) }}
                                </td>
                                <td class="px-2 py-3 text-center text-xs font-bold text-amber-700 border-x border-teal-200">
                                    {{ number_format($totals['verifier_hold_count']) }}
                                </td>
                                <td class="px-2 py-3 text-center text-xs font-bold text-rose-700 border-x border-teal-200 bg-rose-50">
                                    {{ number_format($totals['recommend_reject_count']) }}
                                </td>
                                <td class="px-2 py-3 text-center text-xs font-bold text-emerald-700 border-x border-teal-200 bg-emerald-50">
                                    {{ number_format($totals['recommend_accept_count']) }}
                                </td>
                                <td class="px-2 py-3 text-center text-sm font-black text-emerald-800 border-x border-teal-200 bg-emerald-100/30">
                                    {{ number_format($totals['accept_family_count']) }}
                                </td>
                                <td class="px-2 py-3 text-center text-sm font-black text-indigo-800 border-x border-teal-200 bg-indigo-100/50">
                                    {{ number_format($totals['verify_complete_count']) }}
                                </td>
                                <td class="px-2 py-3 text-center text-xs font-bold text-amber-700 border-x border-teal-200">
                                    {{ number_format($totals['approver_hold_count']) }}
                                </td>
                                <td class="px-2 py-3 text-center text-xs font-bold text-rose-700 border-x border-teal-200 bg-rose-50">
                                    {{ number_format($totals['recommend_approver_reject_count']) }}
                                </td>
                                <td class="px-2 py-3 text-center text-base font-black text-emerald-800 border-x border-teal-200 bg-emerald-200/50 shadow-inner">
                                    {{ number_format($totals['approve_count']) }}
                                </td>
                                <td class="px-2 py-3 text-center text-base font-black text-rose-800 border-x border-teal-200 bg-rose-200/50 shadow-inner">
                                    {{ number_format($totals['reject_all_count']) }}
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

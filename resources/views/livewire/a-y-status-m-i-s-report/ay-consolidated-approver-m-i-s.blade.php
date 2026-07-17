<div class="w-full space-y-4" wire:loading.class="opacity-60">

    <div wire:loading.flex wire:target="filtersApplied,loadReport" class="h-1 w-full bg-gradient-to-r from-[#1e3a8a] via-[#2563eb] to-[#3b82f6]
               animate-pulse rounded-t-2xl fixed top-0 left-0 z-50">
    </div>

    @livewire('loader')

    @livewire('filter-lgd-master', ['button_show' => 1])
    @if ($showReport && !empty($reportData))
        <div
            class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden mt-4">
            <div class="px-6 py-4 flex flex-wrap items-center justify-between gap-3"
                style="background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 50%, #3b82f6 100%);">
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
                        class="inline-flex items-center px-3 py-1 text-xs font-bold text-blue-950 bg-blue-100 rounded-full shadow-sm">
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
                <table class="min-w-full text-sm border-collapse" id="ay-approved-report-mis-table">
                    <thead>
                        <tr>
                            <th class="px-3 py-3 text-center whitespace-nowrap border text-xs font-bold"
                                style="background-color:#1e3a8a !important; color:#ffffff !important; min-width:50px; border-color:#1e40af;">
                                Sl. No.
                            </th>

                            <th class="px-3 py-3 text-left whitespace-nowrap border text-xs font-bold"
                                style="background-color:#1e3a8a !important; color:#ffffff !important; min-width:180px; border-color:#1e40af;">
                                {{ $locationLabel }}
                            </th>

                            {{-- Total Application : next_level_role_id = 30 OR (july_payment=true AND next_level_role_id >
                            0) --}}
                            {{-- <th class="px-4 py-3 text-center whitespace-nowrap border text-xs font-bold"
                                style="background-color:#1d4ed8 !important; color:#dbeafe !important; min-width:160px; border-color:#1e40af;">
                                <div class="flex flex-col items-center gap-1">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 opacity-90" fill="none"
                                        viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                    </svg>
                                    Total Application<br><span class="font-normal opacity-90 text-[11px]">(No.
                                        Members)</span>
                                </div>
                            </th> --}}

                            {{-- Approved But Enquiry Pending : july_payment=true AND next_level_role_id = 10 --}}
                            {{-- <th class="px-4 py-3 text-center whitespace-nowrap border text-xs font-bold"
                                style="background-color:#b45309 !important; color:#fef3c7 !important; min-width:175px; border-color:#92400e;">
                                <div class="flex flex-col items-center gap-1">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 opacity-90" fill="none"
                                        viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    Approved But Enquiry Pending<br><span class="font-normal opacity-90 text-[11px]">(No.
                                        Members)</span>
                                </div>
                            </th> --}}

                            {{-- Enquiry Done Verification Pending : july_payment=true AND next_level_role_id > 10 AND
                            next_level_role_id < 20 --}} {{-- <th
                                class="px-4 py-3 text-center whitespace-nowrap border text-xs font-bold"
                                style="background-color:#7c3aed !important; color:#ede9fe !important; min-width:195px; border-color:#6d28d9;">
                                <div class="flex flex-col items-center gap-1">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 opacity-90" fill="none"
                                        viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                    </svg>
                                    Enquiry Done — Verification Pending<br><span
                                        class="font-normal opacity-90 text-[11px]">(No. Members)</span>
                                </div>
                                </th> --}}

                                {{-- Verification Done Final Approval Pending : july_payment=true AND next_level_role_id =
                                20 --}}
                                {{-- <th class="px-4 py-3 text-center whitespace-nowrap border text-xs font-bold"
                                    style="background-color:#065f46 !important; color:#d1fae5 !important; min-width:205px; border-color:#047857;">
                                    <div class="flex flex-col items-center gap-1">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 opacity-90" fill="none"
                                            viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        Verification Done — Final Approval Pending<br><span
                                            class="font-normal opacity-90 text-[11px]">(No. Members)</span>
                                    </div>
                                </th> --}}
                                {{-- Approval Pending (Paid in July) --}}
                                <th class="px-4 py-3 text-center whitespace-nowrap border text-xs font-bold"
                                    style="background-color:#0284c7 !important; color:#e0f2fe !important; min-width:175px; border-color:#0369a1;">
                                    <div class="flex flex-col items-center gap-1">
                                        Approval Pending (Paid in July)<br><span
                                            class="font-normal opacity-90 text-[11px]">(No. Members)</span>
                                    </div>
                                </th>
                                {{-- Approval Pending (Paid on 3rd June) --}}
                                <th class="px-4 py-3 text-center whitespace-nowrap border text-xs font-bold"
                                    style="background-color:#0284c7 !important; color:#e0f2fe !important; min-width:175px; border-color:#0369a1;">
                                    <div class="flex flex-col items-center gap-1">
                                        Approval Pending (Paid on 3rd June)<br><span
                                            class="font-normal opacity-90 text-[11px]">(No. Members)</span>
                                    </div>
                                </th>

                                {{-- Approval Pending (JKS Marked) --}}
                                <th class="px-4 py-3 text-center whitespace-nowrap border text-xs font-bold"
                                    style="background-color:#c026d3 !important; color:#fae8ff !important; min-width:175px; border-color:#a21caf;">
                                    <div class="flex flex-col items-center gap-1">
                                        Approval Pending (JKS Marked)<br><span
                                            class="font-normal opacity-90 text-[11px]">(No. Members)</span>
                                    </div>
                                </th>

                                {{-- Approval Pending (Physical Application Marked) --}}
                                <th class="px-4 py-3 text-center whitespace-nowrap border text-xs font-bold"
                                    style="background-color:#e11d48 !important; color:#ffe4e6 !important; min-width:175px; border-color:#be123c;">
                                    <div class="flex flex-col items-center gap-1">
                                        Approval Pending (Physical Application Marked)<br><span
                                            class="font-normal opacity-90 text-[11px]">(No. Members)</span>
                                    </div>
                                </th>

                                {{-- Total Approval Pending --}}
                                <th class="px-4 py-3 text-center whitespace-nowrap border text-xs font-bold"
                                    style="background-color:#4338ca !important; color:#e0e7ff !important; min-width:175px; border-color:#3730a3;">
                                    <div class="flex flex-col items-center gap-1">
                                        Total Approval Pending<br><span class="font-normal opacity-90 text-[11px]">(No.
                                            Members)</span>
                                    </div>
                                </th>

                                {{-- Total Approved --}}
                                <th class="px-4 py-3 text-center whitespace-nowrap border text-xs font-bold"
                                    style="background-color:#065f46 !important; color:#d1fae5 !important; min-width:160px; border-color:#047857;">
                                    <div class="flex flex-col items-center gap-1">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 opacity-90" fill="none"
                                            viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        Total Approved<br><span class="font-normal opacity-90 text-[11px]">(No.
                                            Members)</span>
                                    </div>
                                </th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($reportData as $index => $row)
                            <tr
                                class="{{ $index % 2 === 0 ? 'bg-white' : 'bg-blue-50/40' }} hover:bg-blue-100/50 dark:hover:bg-gray-700 transition-colors duration-150">

                                {{-- Sl. No. --}}
                                <td class="px-3 py-2 text-center text-xs font-semibold text-gray-600 border border-gray-200">
                                    {{ $loop->iteration }}
                                </td>

                                {{-- Location --}}
                                <td
                                    class="px-3 py-2 text-left text-xs font-bold text-gray-800 dark:text-gray-100 border border-gray-200">
                                    {{ $row['location_name'] }}
                                </td>

                                {{-- Total Application --}}
                                {{-- <td class="px-3 py-2 text-center text-sm font-semibold border border-gray-200"
                                    style="color:#1d4ed8;">
                                    {{ number_format($row['total_application']) }}
                                </td> --}}

                                {{-- Approved But Enquiry Pending --}}
                                {{-- <td class="px-3 py-2 text-center text-sm font-semibold border border-gray-200"
                                    style="color:#b45309;">
                                    {{ number_format($row['enquiry_pending']) }}
                                </td> --}}

                                {{-- Enquiry Done Verification Pending --}}
                                {{-- <td class="px-3 py-2 text-center text-sm font-semibold border border-gray-200"
                                    style="color:#7c3aed;">
                                    {{ number_format($row['verification_pending']) }}
                                </td> --}}

                                {{-- Verification Done Final Approval Pending --}}
                                {{-- <td class="px-3 py-2 text-center text-sm font-semibold border border-gray-200"
                                    style="color:#065f46;">
                                    {{ number_format($row['final_approval_pending']) }}
                                </td> --}}

                                {{-- Approval Pending (Paid in July) --}}
                                <td class="px-3 py-2 text-center text-sm font-semibold border border-gray-200"
                                    style="color:#0284c7;">
                                    {{ number_format($row['pending_paid_on_july']) }}
                                </td>

                                {{-- Approval Pending (Paid on 3rd June) --}}
                                <td class="px-3 py-2 text-center text-sm font-semibold border border-gray-200"
                                    style="color:#0284c7;">
                                    {{ number_format($row['pending_paid_3rd_june']) }}
                                </td>

                                {{-- Approval Pending (JKS Marked) --}}
                                <td class="px-3 py-2 text-center text-sm font-semibold border border-gray-200"
                                    style="color:#c026d3;">
                                    {{ number_format($row['pending_jks_marked']) }}
                                </td>

                                {{-- Approval Pending (Physical Application Marked) --}}
                                <td class="px-3 py-2 text-center text-sm font-semibold border border-gray-200"
                                    style="color:#e11d48;">
                                    {{ number_format($row['pending_physical_marked']) }}
                                </td>

                                {{-- Total Approval Pending --}}
                                <td class="px-3 py-2 text-center text-sm font-semibold border border-gray-200"
                                    style="color:#4338ca;">
                                    {{ number_format($row['total_approval_pending']) }}
                                </td>

                                {{-- Total Approved --}}
                                <td class="px-3 py-2 text-center text-sm font-bold border border-gray-200"
                                    style="color:#065f46; background-color:#f0fdf4;">
                                    {{ number_format($row['total_approved']) }}
                                </td>

                            </tr>
                        @endforeach
                    </tbody>

                    {{-- Grand Total footer --}}
                    @if (!empty($totals))
                        <tfoot class="sticky bottom-0 z-10 shadow-sm">
                            <tr style="background-color:#dbeafe !important;" class="font-bold border-t-2 border-blue-300">

                                <td class="px-3 py-2.5 text-center border border-blue-200"></td>

                                <td class="px-3 py-2.5 text-left text-xs font-extrabold text-gray-800 border border-blue-200">
                                    Grand Total:
                                </td>

                                {{-- Total Application Total --}}
                                {{-- <td class="px-3 py-2.5 text-center text-sm font-extrabold border border-blue-200"
                                    style="color:#1d4ed8; background-color:#eff6ff;">
                                    {{ number_format($totals['total_application']) }}
                                </td> --}}

                                {{-- Enquiry Pending Total --}}
                                {{-- <td class="px-3 py-2.5 text-center text-sm font-extrabold border border-blue-200"
                                    style="color:#92400e; background-color:#fef3c7;">
                                    {{ number_format($totals['enquiry_pending']) }}
                                </td> --}}

                                {{-- Verification Pending Total --}}
                                {{-- <td class="px-3 py-2.5 text-center text-sm font-extrabold border border-blue-200"
                                    style="color:#6d28d9; background-color:#f5f3ff;">
                                    {{ number_format($totals['verification_pending']) }}
                                </td> --}}

                                {{-- Final Approval Pending Total --}}
                                {{-- <td class="px-3 py-2.5 text-center text-sm font-extrabold border border-blue-200"
                                    style="color:#065f46; background-color:#d1fae5;">
                                    {{ number_format($totals['final_approval_pending']) }}
                                </td> --}}

                                {{-- Approval Pending (Paid in July) Total --}}
                                <td class="px-3 py-2.5 text-center text-sm font-extrabold border border-blue-200"
                                    style="color:#0284c7; background-color:#e0f2fe;">
                                    {{ number_format($totals['pending_paid_on_july']) }}
                                </td>

                                {{-- Approval Pending (Paid on 3rd June) Total --}}
                                <td class="px-3 py-2.5 text-center text-sm font-extrabold border border-blue-200"
                                    style="color:#0284c7; background-color:#e0f2fe;">
                                    {{ number_format($totals['pending_paid_3rd_june']) }}
                                </td>

                                {{-- Approval Pending (JKS Marked) Total --}}
                                <td class="px-3 py-2.5 text-center text-sm font-extrabold border border-blue-200"
                                    style="color:#c026d3; background-color:#fae8ff;">
                                    {{ number_format($totals['pending_jks_marked']) }}
                                </td>

                                {{-- Approval Pending (Physical Application Marked) Total --}}
                                <td class="px-3 py-2.5 text-center text-sm font-extrabold border border-blue-200"
                                    style="color:#e11d48; background-color:#ffe4e6;">
                                    {{ number_format($totals['pending_physical_marked']) }}
                                </td>

                                {{-- Total Approval Pending Total --}}
                                <td class="px-3 py-2.5 text-center text-sm font-extrabold border border-blue-200"
                                    style="color:#4338ca; background-color:#e0e7ff;">
                                    {{ number_format($totals['total_approval_pending']) }}
                                </td>

                                {{-- Total Approved Grand Total --}}
                                <td class="px-3 py-2.5 text-center text-sm font-extrabold border border-blue-200"
                                    style="color:#065f46; background-color:#d1fae5;">
                                    {{ number_format($totals['total_approved']) }}
                                </td>

                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>
    @else
        @if ($showReport)
            <div class="bg-blue-50 border border-blue-200 rounded-xl p-4 text-center mt-4">
                <p class="text-sm text-blue-800 font-medium">No data found for the selected filters.</p>
            </div>
        @endif
    @endif

</div>
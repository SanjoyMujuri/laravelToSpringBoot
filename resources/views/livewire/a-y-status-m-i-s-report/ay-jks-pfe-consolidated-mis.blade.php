<div class="w-full space-y-4" wire:loading.class="opacity-60">

    @php
        $themeBase = $activeTab == 1 ? 'teal' : 'orange';

        // Gradients & Headers
        $gradient = $activeTab == 1
            ? 'linear-gradient(135deg, #0f766e 0%, #0d9488 50%, #14b8a6 100%)' // Teal
            : 'linear-gradient(135deg, #c2410c 0%, #ea580c 50%, #f97316 100%)'; // Orange

        $badgeBg = $activeTab == 1 ? 'bg-teal-100 text-teal-950' : 'bg-orange-100 text-orange-950';
        $btnBg = $activeTab == 1 ? 'bg-emerald-600 hover:bg-emerald-700 border-emerald-500' : 'bg-orange-600 hover:bg-orange-700 border-orange-500';

        // Table Colors
        $thPrimary = $activeTab == 1 ? 'bg-teal-800 border-teal-900' : 'bg-orange-800 border-orange-900';
        $thSecondary = $activeTab == 1 ? 'bg-teal-700 border-teal-800' : 'bg-orange-700 border-orange-800';
        $thDark = $activeTab == 1 ? 'bg-teal-900 border-teal-950' : 'bg-orange-900 border-orange-950';

        $trHover = $activeTab == 1 ? 'hover:bg-teal-100/50' : 'hover:bg-orange-100/50';
        $trAlt = $activeTab == 1 ? 'bg-teal-50/40' : 'bg-orange-50/40';
        $tdText = $activeTab == 1 ? 'text-teal-800' : 'text-orange-800';
        $tdTextDark = $activeTab == 1 ? 'text-teal-900 bg-teal-50/30' : 'text-orange-900 bg-orange-50/30';

        $tfootBg = $activeTab == 1 ? 'bg-teal-100 border-teal-300' : 'bg-orange-100 border-orange-300';
        $tfootBorder = $activeTab == 1 ? 'border-teal-200' : 'border-orange-200';
        $tfootText = $activeTab == 1 ? 'text-teal-900' : 'text-orange-900';
        $tfootTextDark = $activeTab == 1 ? 'text-teal-950 bg-teal-200/50' : 'text-orange-950 bg-orange-200/50';
    @endphp

    @livewire('loader')

    @livewire('filter-lgd-master', ['button_show' => 1])

    <div class="mt-4 flex">
        <div class="inline-flex bg-slate-100 rounded-full p-1.5 shadow-inner border border-slate-200">
            <!-- Tab 1 -->
            <button x-on:click="$dispatch('showLoader')" wire:click="switchTab(1)"
                class="px-5 py-2 rounded-full flex items-center gap-2.5 text-sm transition-all duration-200 {{ $activeTab == 1 ? 'bg-white border border-teal-200 text-teal-700 font-bold shadow-sm' : 'text-slate-500 hover:text-slate-700 font-semibold border border-transparent' }}"
                type="button">
                <span
                    class="w-2.5 h-2.5 rounded-full {{ $activeTab == 1 ? 'bg-teal-500 shadow-[0_0_8px_rgba(20,184,166,0.6)]' : 'bg-slate-300' }}"></span>
                Jana Kalyan Sibir Report
            </button>
            <!-- Tab 2 -->
            <button x-on:click="$dispatch('showLoader')" wire:click="switchTab(2)"
                class="px-5 py-2 rounded-full flex items-center gap-2.5 text-sm transition-all duration-200 {{ $activeTab == 2 ? 'bg-white border border-orange-200 text-orange-700 font-bold shadow-sm' : 'text-slate-500 hover:text-slate-700 font-semibold border border-transparent' }}"
                type="button">
                <span
                    class="w-2.5 h-2.5 rounded-full {{ $activeTab == 2 ? 'bg-orange-500 shadow-[0_0_8px_rgba(249,115,22,0.6)]' : 'bg-slate-300' }}"></span>
                Physical Application Earlier Report
            </button>
        </div>
    </div>

    @if ($showReport && !empty($reportData))
        <div
            class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden mt-4">
            <div class="px-6 py-4 flex flex-wrap items-center justify-between gap-3" style="background: {{ $gradient }};">
                <div>
                    <h2 class="text-base font-bold text-white flex items-center gap-2">
                        <svg class="w-5 h-5 opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        {{ $reportHeading }}
                    </h2>
                    <p class="text-white/80 text-xs mt-0.5">
                        Report Generated: {{ $reportGeneratedAt }}
                    </p>
                </div>
                <div class="flex items-center gap-3">
                    <span
                        class="inline-flex items-center px-3 py-1 text-xs font-bold {{ $badgeBg }} rounded-full shadow-sm">
                        {{ count($reportData) }} {{ $locationLabel }}{{ count($reportData) > 1 ? 's' : '' }}
                    </span>
                    <button wire:click="exportExcel"
                        class="inline-flex items-center gap-2 px-3 py-1.5 {{ $btnBg }} text-white text-xs font-bold rounded-lg border shadow-sm transition-all duration-200 transform hover:scale-[1.02] focus:outline-none focus:ring-2 focus:ring-offset-2">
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
                <table class="min-w-full text-sm border-collapse">
                    <thead>
                        <tr>
                            <th
                                class="px-3 py-3 text-center whitespace-nowrap border text-xs font-bold {{ $thPrimary }} text-white">
                                Sl. No.
                            </th>

                            <th
                                class="px-3 py-3 text-left whitespace-nowrap border text-xs font-bold {{ $thPrimary }} text-white min-w-[180px]">
                                {{ $locationLabel }}
                            </th>

                            <th
                                class="px-4 py-3 text-center whitespace-nowrap border text-xs font-bold {{ $thSecondary }} text-white">
                                <div class="flex flex-col items-center gap-1">
                                    Total Marked<br><span class="font-normal opacity-90 text-[11px]">(No. Members)</span>
                                </div>
                            </th>

                            <th
                                class="px-4 py-3 text-center whitespace-nowrap border text-xs font-bold {{ $thSecondary }} text-white">
                                <div class="flex flex-col items-center gap-1">
                                    Total Enquiry Pending<br><span class="font-normal opacity-90 text-[11px]">(No.
                                        Members)</span>
                                </div>
                            </th>

                            <th
                                class="px-4 py-3 text-center whitespace-nowrap border text-xs font-bold {{ $thSecondary }} text-white">
                                <div class="flex flex-col items-center gap-1">
                                    Total Enquiry Processed<br><span class="font-normal opacity-90 text-[11px]">(No.
                                        Members)</span>
                                </div>
                            </th>

                            <th
                                class="px-4 py-3 text-center whitespace-nowrap border text-xs font-bold {{ $thSecondary }} text-white">
                                <div class="flex flex-col items-center gap-1">
                                    Total Verified<br><span class="font-normal opacity-90 text-[11px]">(No. Members)</span>
                                </div>
                            </th>

                            <th
                                class="px-4 py-3 text-center whitespace-nowrap border text-xs font-bold {{ $thDark }} text-white">
                                <div class="flex flex-col items-center gap-1">
                                    Total Approved<br><span class="font-normal opacity-90 text-[11px]">(No. Members)</span>
                                </div>
                            </th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($reportData as $index => $row)
                            <tr
                                class="{{ $index % 2 === 0 ? 'bg-white' : $trAlt }} {{ $trHover }} transition-colors duration-150">

                                <td class="px-3 py-2 text-center text-xs font-semibold text-gray-600 border border-gray-200">
                                    {{ $loop->iteration }}
                                </td>

                                <td class="px-3 py-2 text-left text-xs font-bold text-gray-800 border border-gray-200">
                                    {{ $row['location_name'] }}
                                </td>

                                <td class="px-3 py-2 text-center text-sm font-semibold border border-gray-200 {{ $tdText }}">
                                    {{ number_format($row['total_marked']) }}
                                </td>

                                <td class="px-3 py-2 text-center text-sm font-semibold border border-gray-200 {{ $tdText }}">
                                    {{ number_format($row['total_enquiry_pending']) }}
                                </td>

                                <td class="px-3 py-2 text-center text-sm font-semibold border border-gray-200 {{ $tdText }}">
                                    {{ number_format($row['total_enquiry_processed']) }}
                                </td>

                                <td class="px-3 py-2 text-center text-sm font-semibold border border-gray-200 {{ $tdText }}">
                                    {{ number_format($row['total_verified']) }}
                                </td>

                                <td class="px-3 py-2 text-center text-sm font-bold border border-gray-200 {{ $tdTextDark }}">
                                    {{ number_format($row['total_approved']) }}
                                </td>

                            </tr>
                        @endforeach
                    </tbody>

                    @if (!empty($totals))
                        <tfoot class="sticky bottom-0 z-10 shadow-sm">
                            <tr class="font-bold border-t-2 {{ $tfootBg }}">

                                <td class="px-3 py-2.5 text-center border {{ $tfootBorder }}"></td>

                                <td
                                    class="px-3 py-2.5 text-left text-xs font-extrabold text-gray-800 border {{ $tfootBorder }}">
                                    Grand Total:
                                </td>

                                <td
                                    class="px-3 py-2.5 text-center text-sm font-extrabold border {{ $tfootBorder }} {{ $tfootText }}">
                                    {{ number_format($totals['total_marked']) }}
                                </td>

                                <td
                                    class="px-3 py-2.5 text-center text-sm font-extrabold border {{ $tfootBorder }} {{ $tfootText }}">
                                    {{ number_format($totals['total_enquiry_pending']) }}
                                </td>

                                <td
                                    class="px-3 py-2.5 text-center text-sm font-extrabold border {{ $tfootBorder }} {{ $tfootText }}">
                                    {{ number_format($totals['total_enquiry_processed']) }}
                                </td>

                                <td
                                    class="px-3 py-2.5 text-center text-sm font-extrabold border {{ $tfootBorder }} {{ $tfootText }}">
                                    {{ number_format($totals['total_verified']) }}
                                </td>

                                <td
                                    class="px-3 py-2.5 text-center text-sm font-extrabold border {{ $tfootBorder }} {{ $tfootTextDark }}">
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
            <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 text-center mt-4">
                <p class="text-sm text-amber-800 font-medium">No data found for the selected filters.</p>
            </div>
        @endif
    @endif
</div>
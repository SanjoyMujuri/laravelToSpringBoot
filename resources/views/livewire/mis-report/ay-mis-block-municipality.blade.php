<div class="w-full space-y-4" wire:loading.class="opacity-60">

    {{-- Pulse loader line for Livewire requests --}}
    <div wire:loading.flex wire:target="search,exportExcel"
        class="h-1 w-full bg-gradient-to-r from-[#b34700] via-[#e06b00] to-[#f5a623]
               animate-pulse rounded-t-2xl fixed top-0 left-0 z-50">
    </div>

    {{-- Error messages --}}
    @if (session()->has('error'))
        <div class="p-4 mb-4 text-sm text-red-800 rounded-lg bg-red-50 dark:bg-gray-800 dark:text-red-400 border border-red-200" role="alert">
            <span class="font-medium">Error:</span> {{ session('error') }}
        </div>
    @endif

    {{-- Selection Card --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
            <div class="flex flex-col md:flex-row items-stretch md:items-end gap-4 flex-1">
                {{-- District Selection --}}
                <div class="flex-1 max-w-sm">
                    @if(empty($district_id))
                        <label for="selectedDistrictCode" class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">
                            Select District
                        </label>
                        <select wire:model.live="selectedDistrictCode" id="selectedDistrictCode"
                            class="w-full px-4 py-2 text-sm bg-gray-50 border border-gray-200 rounded-xl text-gray-800 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-orange-500 transition-all duration-200">
                            <option value="">-- Choose a District --</option>
                            @foreach ($districts as $d)
                                <option value="{{ $d['lgd_code'] }}">{{ strtoupper($d['name']) }}</option>
                            @endforeach
                        </select>
                    @else
                        <span class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">District Session</span>
                        <div class="inline-flex items-center w-full px-4 py-2 bg-orange-50 border border-orange-100 rounded-xl text-sm font-semibold text-orange-800">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                            </svg>
                            District LGD Code: {{ $district_id }}
                        </div>
                    @endif
                </div>

                {{-- Sector Type Selection --}}
                <div class="flex-1 max-w-xs">
                    <label for="sectorType" class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">
                        Select Sector Type
                    </label>
                    <select wire:model.live="sectorType" id="sectorType"
                        class="w-full px-4 py-2 text-sm bg-gray-50 border border-gray-200 rounded-xl text-gray-800 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-orange-500 transition-all duration-200">
                        <option value="all">ALL</option>
                        <option value="rural">RURAL (BLOCK)</option>
                        <option value="urban">URBAN (MUNICIPALITY)</option>
                    </select>
                </div>
            </div>

            {{-- Action Buttons --}}
            <div class="flex items-center gap-3 self-stretch md:self-end justify-end">
                <button wire:click="search" @if(empty($selectedDistrictCode)) disabled @endif
                    class="inline-flex items-center gap-2 px-5 py-2.5 bg-orange-600 hover:bg-orange-700 disabled:opacity-50 text-white text-xs font-bold rounded-xl border border-orange-500 shadow-sm transition-all duration-200 transform hover:scale-[1.02] focus:outline-none focus:ring-2 focus:ring-orange-500">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.637 10.637Z" />
                    </svg>
                    <span>Search</span>
                </button>

                @if ($showReport && !empty($reportData))
                    <button wire:click="exportExcel"
                        class="inline-flex items-center gap-2 px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl border border-emerald-500 shadow-sm transition-all duration-200 transform hover:scale-[1.02] focus:outline-none focus:ring-2 focus:ring-emerald-500">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                        </svg>
                        <span>Export Excel</span>
                    </button>
                @endif
            </div>
        </div>
    </div>

    {{-- Report Card --}}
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
                <div>
                    <span class="inline-flex items-center px-3 py-1 text-xs font-bold text-orange-950 bg-yellow-100 rounded-full shadow-sm">
                        {{ count($reportData) }} Local Bodies Found
                    </span>
                </div>
            </div>

            {{-- Table --}}
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm border-collapse">
                    <thead>
                        <tr>
                            <th class="px-3 py-3 text-center border text-xs font-bold"
                                style="background-color:#9a3412 !important; color:#ffffff !important; min-width:60px; border-color:#7c2d12;">
                                Sl. No.
                            </th>

                            <th class="px-3 py-3 text-left border text-xs font-bold"
                                style="background-color:#9a3412 !important; color:#ffffff !important; min-width:180px; border-color:#7c2d12;">
                                Local Body Name
                            </th>

                            <th class="px-3 py-3 text-center border text-xs font-bold"
                                style="background-color:#9a3412 !important; color:#ffffff !important; min-width:140px; border-color:#7c2d12;">
                                Sector Type
                            </th>

                            {{-- Total Submitted --}}
                            <th class="px-4 py-3 text-center border text-xs font-bold"
                                style="background-color:#0369a1 !important; color:#e0f2fe !important; min-width:150px; border-color:#075985;">
                                <div class="flex flex-col items-center gap-1">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 opacity-90" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2" />
                                    </svg>
                                    Total Submitted<br><span class="font-normal opacity-90 text-[10px]">(AY Beneficiary)</span>
                                </div>
                            </th>

                            {{-- Enquiry Processed --}}
                            <th class="px-4 py-3 text-center border text-xs font-bold"
                                style="background-color:#92400e !important; color:#fde68a !important; min-width:150px; border-color:#78350f;">
                                <div class="flex flex-col items-center gap-1">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 opacity-90" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4" />
                                    </svg>
                                    Enquiry Processed<br><span class="font-normal opacity-90 text-[10px]">(AY Beneficiary)</span>
                                </div>
                            </th>

                            {{-- Verification Processed --}}
                            <th class="px-4 py-3 text-center border text-xs font-bold"
                                style="background-color:#e06b00 !important; color:#ffffff !important; min-width:160px; border-color:#c05e00;">
                                <div class="flex flex-col items-center gap-1">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 opacity-90" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806" />
                                    </svg>
                                    Verification Processed<br><span class="font-normal opacity-90 text-[10px]">(AY Beneficiary)</span>
                                </div>
                            </th>

                            {{-- Approved --}}
                            <th class="px-4 py-3 text-center border text-xs font-bold"
                                style="background-color:#15803d !important; color:#dcfce7 !important; min-width:130px; border-color:#166534;">
                                <div class="flex flex-col items-center gap-1">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 opacity-90" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    Approved<br><span class="font-normal opacity-90 text-[10px]">(AY Beneficiary)</span>
                                </div>
                            </th>

                            {{-- Revert --}}
                            <th class="px-4 py-3 text-center border text-xs font-bold"
                                style="background-color:#7c2d12 !important; color:#ffedd5 !important; min-width:140px; border-color:#9a3412;">
                                <div class="flex flex-col items-center gap-1">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 opacity-90" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6" />
                                    </svg>
                                    Revert<br><span class="font-normal opacity-90 text-[10px]">(AY Beneficiary)</span>
                                </div>
                            </th>

                            {{-- Reject --}}
                            <th class="px-4 py-3 text-center border text-xs font-bold"
                                style="background-color:#991b1b !important; color:#fee2e2 !important; min-width:140px; border-color:#7f1d1d;">
                                <div class="flex flex-col items-center gap-1">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 opacity-90" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    Reject<br><span class="font-normal opacity-90 text-[10px]">(AY Beneficiary)</span>
                                </div>
                            </th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($reportData as $index => $row)
                            <tr class="{{ $index % 2 === 0 ? 'bg-white' : 'bg-orange-50/40' }} hover:bg-orange-100/30 dark:hover:bg-gray-700 transition-colors duration-150">
                                {{-- Sl. No. --}}
                                <td class="px-3 py-2 text-center text-xs font-semibold text-gray-500 border border-gray-200">
                                    {{ $index + 1 }}
                                </td>

                                {{-- Name --}}
                                <td class="px-3 py-2 text-left text-xs font-bold text-gray-800 dark:text-gray-100 border border-gray-200">
                                    {{ $row['local_body_name'] }}
                                </td>

                                {{-- Type --}}
                                <td class="px-3 py-2 text-center text-xs font-medium text-gray-600 border border-gray-200">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $row['sector_type'] === 'RURAL (BLOCK)' ? 'bg-blue-50 text-blue-700' : 'bg-purple-50 text-purple-700' }}">
                                        {{ $row['sector_type'] }}
                                    </span>
                                </td>

                                {{-- Total Submitted --}}
                                <td class="px-3 py-2 text-center text-sm font-semibold border border-gray-200" style="color:#0369a1;">
                                    {{ number_format($row['total_submitted']) }}
                                </td>

                                {{-- Enquiry Processed --}}
                                <td class="px-3 py-2 text-center text-sm font-semibold border border-gray-200" style="color:#92400e;">
                                    {{ number_format($row['enq_processed']) }}
                                </td>

                                {{-- Verification Processed --}}
                                <td class="px-3 py-2 text-center text-sm font-semibold border border-gray-200" style="color:#c05e00;">
                                    {{ number_format($row['ver_processed']) }}
                                </td>

                                {{-- Approved --}}
                                <td class="px-3 py-2 text-center text-sm font-extrabold border border-gray-200 bg-green-50/30" style="color:#15803d;">
                                    {{ number_format($row['approved']) }}
                                </td>

                                {{-- Revert --}}
                                <td class="px-3 py-2 text-center text-sm font-semibold border border-gray-200 bg-orange-50/10" style="color:#7c2d12;">
                                    {{ number_format($row['revert']) }}
                                </td>

                                {{-- Reject --}}
                                <td class="px-3 py-2 text-center text-sm font-semibold border border-gray-200 bg-red-50/10" style="color:#991b1b;">
                                    {{ number_format($row['reject']) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>

                    {{-- Totals Footer --}}
                    @if (!empty($totals))
                        <tfoot class="sticky bottom-0 z-10 shadow-sm">
                            <tr style="background-color:#ffedd5 !important;" class="font-bold border-t-2 border-orange-300">
                                <td class="px-3 py-2.5 text-center border border-orange-200"></td>
                                <td class="px-3 py-2.5 text-left text-xs font-extrabold text-gray-800 border border-orange-200">
                                    GRAND TOTAL:
                                </td>
                                <td class="px-3 py-2.5 text-center border border-orange-200"></td>

                                {{-- Total Submitted Total --}}
                                <td class="px-3 py-2.5 text-center text-sm font-extrabold border border-orange-200"
                                    style="color:#0369a1; background-color:#e0f2fe;">
                                    {{ number_format($totals['total_submitted']) }}
                                </td>

                                {{-- Enquiry Processed Total --}}
                                <td class="px-3 py-2.5 text-center text-sm font-extrabold border border-orange-200"
                                    style="color:#78350f; background-color:#fef9c3;">
                                    {{ number_format($totals['enq_processed']) }}
                                </td>

                                {{-- Verification Processed Total --}}
                                <td class="px-3 py-2.5 text-center text-sm font-extrabold border border-orange-200"
                                    style="color:#9a3412; background-color:#ffedd5;">
                                    {{ number_format($totals['ver_processed']) }}
                                </td>

                                {{-- Approved Total --}}
                                <td class="px-3 py-2.5 text-center text-sm font-black border border-orange-200"
                                    style="color:#15803d; background-color:#dcfce7;">
                                    {{ number_format($totals['approved']) }}
                                </td>

                                {{-- Revert Total --}}
                                <td class="px-3 py-2.5 text-center text-sm font-extrabold border border-orange-200"
                                    style="color:#7c2d12; background-color:#ffedd5;">
                                    {{ number_format($totals['revert']) }}
                                </td>

                                {{-- Reject Total --}}
                                <td class="px-3 py-2.5 text-center text-sm font-extrabold border border-orange-200"
                                    style="color:#991b1b; background-color:#fee2e2;">
                                    {{ number_format($totals['reject']) }}
                                </td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>
    @elseif($showReport)
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-8 text-center text-gray-500">
            No report data found for the selected district.
        </div>
    @endif
</div>

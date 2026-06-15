<div class="space-y-6">
    {{-- Filter Panel & Actions --}}
    <div class="bg-white dark:bg-gray-800 rounded-3xl shadow-xl border border-gray-100 dark:border-gray-700/50 p-6 relative overflow-hidden">
        <!-- Decorative background element -->
        <div class="absolute top-0 right-0 -mt-4 -mr-4 w-24 h-24 bg-gradient-to-br from-green-100 to-green-50 rounded-full blur-2xl opacity-60 pointer-events-none"></div>

        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6 relative z-10">
            {{-- Filters --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 flex-grow">
                {{-- District Filter --}}
                <div>
                    <label class="block text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-1.5">
                        District
                    </label>
                    @if ($distCode !== null)
                        @php
                            $userDist = collect($districts)->firstWhere('lgd_code', $selectedDistrictCode);
                        @endphp
                        <input type="text" disabled value="{{ $userDist ? strtoupper($userDist['name']) : 'YOUR DISTRICT' }}"
                            class="w-full text-xs p-3.5 border rounded-2xl bg-gray-50 dark:bg-gray-700 border-gray-200 dark:border-gray-600 text-gray-500 font-bold" />
                    @else
                        <select wire:model.live="selectedDistrictCode" 
                            class="w-full text-xs p-3.5 border rounded-2xl border-gray-200 dark:border-gray-600 focus:ring-green-500 focus:border-green-500 block shadow-sm dark:bg-gray-700 dark:text-white font-semibold">
                            @foreach ($districts as $d)
                                <option value="{{ $d['lgd_code'] }}">
                                    {{ strtoupper($d['name']) }}
                                </option>
                            @endforeach
                        </select>
                    @endif
                </div>

                {{-- Rural / Urban Sector Filter --}}
                <div>
                    <label class="block text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-1.5">
                        Sector Type (Rural/Urban)
                    </label>
                    @if ($sessionBlockId !== null)
                        <input type="text" disabled value="RURAL (GPs ONLY)" class="w-full text-xs p-3.5 border rounded-2xl bg-gray-50 dark:bg-gray-700 border-gray-200 dark:border-gray-600 text-gray-500 font-bold" />
                    @elseif ($sessionSubdivisionId !== null)
                        <input type="text" disabled value="URBAN (WARDS ONLY)" class="w-full text-xs p-3.5 border rounded-2xl bg-gray-50 dark:bg-gray-700 border-gray-200 dark:border-gray-600 text-gray-500 font-bold" />
                    @else
                        <select wire:model.live="ruralUrban" 
                            class="w-full text-xs p-3.5 border rounded-2xl border-gray-200 dark:border-gray-600 focus:ring-green-500 focus:border-green-500 block shadow-sm dark:bg-gray-700 dark:text-white font-semibold">
                            <option value="both">Both (GPs & Wards)</option>
                            <option value="rural">Rural (GPs only)</option>
                            <option value="urban">Urban (Wards only)</option>
                        </select>
                    @endif
                </div>
            </div>

            {{-- Action Buttons --}}
            <div class="flex items-center space-x-3 self-end lg:self-auto">
                <!-- Reload Button -->
                <button wire:click="reload" wire:loading.attr="disabled" class="bg-gradient-to-r from-blue-500 to-blue-600 hover:from-blue-600 hover:to-blue-700 text-white font-medium py-2.5 px-5 rounded-xl shadow-md hover:shadow-lg flex items-center transition-all duration-300 transform hover:-translate-y-0.5 disabled:opacity-50 disabled:cursor-not-allowed text-xs">
                    <svg wire:loading.remove wire:target="reload" class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 1121.21 7.89M9 11l3-3 3 3m-3-3v12"></path>
                    </svg>
                    <svg wire:loading wire:target="reload" class="animate-spin -ml-1 mr-3 h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span wire:loading.remove wire:target="reload">Reload</span>
                    <span wire:loading wire:target="reload">Reloading...</span>
                </button>

                <!-- Export Excel Button -->
                <button wire:click="exportExcel" wire:loading.attr="disabled" class="bg-gradient-to-r from-green-500 to-green-600 hover:from-green-600 hover:to-green-700 text-white font-medium py-2.5 px-5 rounded-xl shadow-md hover:shadow-lg flex items-center transition-all duration-300 transform hover:-translate-y-0.5 disabled:opacity-50 disabled:cursor-not-allowed text-xs">
                    <svg wire:loading.remove wire:target="exportExcel" class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    <svg wire:loading wire:target="exportExcel" class="animate-spin -ml-1 mr-3 h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span wire:loading.remove wire:target="exportExcel">Export Excel</span>
                    <span wire:loading wire:target="exportExcel">Exporting...</span>
                </button>
            </div>
        </div>
    </div>

    {{-- GP-wise Report Table --}}
    @if ($ruralUrban === 'rural' || $ruralUrban === 'both')
        <div class="bg-white dark:bg-gray-800 rounded-3xl shadow-xl border border-gray-100 dark:border-gray-700/50 overflow-hidden relative">
            <div class="px-6 py-5 border-b border-gray-100 dark:border-gray-700/50 bg-green-50/20 dark:bg-green-900/5 flex items-center justify-between">
                <h3 class="text-sm font-bold text-gray-800 dark:text-white uppercase tracking-wider flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-green-500"></span>
                    GP-wise Applications (Rural Sector)
                </h3>
                <span class="px-3 py-1 text-2xs font-extrabold bg-green-100 text-green-800 dark:bg-green-950/30 dark:text-green-400 rounded-full">
                    {{ count($gpsReport) }} GPs
                </span>
            </div>
            <div class="overflow-x-auto max-h-[600px] overflow-y-auto">
                <table class="w-full text-xs text-left text-gray-500 dark:text-gray-400 relative whitespace-nowrap">
                    <thead class="text-2xs text-gray-700 dark:text-gray-300 uppercase bg-slate-50 dark:bg-gray-700/50 tracking-wider sticky top-0 z-10 shadow-sm">
                        <tr>
                            <th class="px-6 py-4 font-bold">Sl. No.</th>
                            <th class="px-6 py-4 font-bold">Block Name</th>
                            <th class="px-6 py-4 font-bold">GP Name</th>
                            <th class="px-6 py-4 font-bold text-right">Citizen Apps</th>
                            <th class="px-6 py-4 font-bold text-right">Citizen Members</th>
                            <th class="px-6 py-4 font-bold text-right text-green-600 dark:text-green-400 bg-green-50/20 dark:bg-green-950/5">Applied APY (Citizen)</th>
                            <th class="px-6 py-4 font-bold text-right">Office Apps</th>
                            <th class="px-6 py-4 font-bold text-right">Office Members</th>
                            <th class="px-6 py-4 font-bold text-right text-green-600 dark:text-green-400 bg-green-50/20 dark:bg-green-950/5">Applied APY (Office)</th>
                            <th class="px-6 py-4 font-bold text-right text-green-600 dark:text-green-400 bg-green-50/30 dark:bg-green-950/10">Total Apps</th>
                            <th class="px-6 py-4 font-bold text-right text-green-600 dark:text-green-400 bg-green-50/30 dark:bg-green-950/10">Total Members</th>
                            <th class="px-6 py-4 font-bold text-right text-green-600 dark:text-green-400 bg-green-50/30 dark:bg-green-950/10">Total Applied APY</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700/50">
                        @forelse ($gpsReport as $idx => $row)
                            <tr class="hover:bg-green-50/20 dark:hover:bg-green-900/5 transition">
                                <td class="px-6 py-3.5 font-medium text-gray-900 dark:text-white">{{ $idx + 1 }}</td>
                                <td class="px-6 py-3.5 font-bold text-gray-700 dark:text-gray-300">{{ $row['parent_name'] }}</td>
                                <td class="px-6 py-3.5 font-bold text-gray-900 dark:text-white">{{ $row['local_body_name'] }}</td>
                                <td class="px-6 py-3.5 text-right font-semibold text-gray-700 dark:text-gray-300">{{ number_format($row['citizen_apps']) }}</td>
                                <td class="px-6 py-3.5 text-right text-gray-600 dark:text-gray-400">{{ number_format($row['citizen_members']) }}</td>
                                <td class="px-6 py-3.5 text-right font-semibold text-green-600 dark:text-green-400 bg-green-50/5 dark:bg-green-950/5">{{ number_format($row['citizen_applied_apy']) }}</td>
                                <td class="px-6 py-3.5 text-right font-semibold text-gray-700 dark:text-gray-300">{{ number_format($row['office_apps']) }}</td>
                                <td class="px-6 py-3.5 text-right text-gray-600 dark:text-gray-400">{{ number_format($row['office_members']) }}</td>
                                <td class="px-6 py-3.5 text-right font-semibold text-green-600 dark:text-green-400 bg-green-50/5 dark:bg-green-950/5">{{ number_format($row['office_applied_apy']) }}</td>
                                <td class="px-6 py-3.5 text-right font-bold text-green-600 dark:text-green-400 bg-green-50/10 dark:bg-green-950/5">{{ number_format($row['total_apps']) }}</td>
                                <td class="px-6 py-3.5 text-right font-bold text-green-600 dark:text-green-400 bg-green-50/10 dark:bg-green-950/5">{{ number_format($row['total_members']) }}</td>
                                <td class="px-6 py-3.5 text-right font-bold text-green-600 dark:text-green-400 bg-green-50/10 dark:bg-green-950/5">{{ number_format($row['total_applied_apy']) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="12" class="px-6 py-10 text-center text-gray-400 dark:text-gray-500 font-semibold bg-gray-50/30">
                                    No GP data found for the selected district.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if (count($gpsReport) > 0)
                        <tfoot class="bg-gradient-to-r from-green-500 to-green-600 text-white font-black border-t-2 border-gray-200 dark:border-gray-600 sticky bottom-0 z-10 shadow-md">
                            <tr>
                                <td colspan="3" class="px-6 py-4 text-left uppercase tracking-wider font-bold">GPs Total:</td>
                                <td class="px-6 py-4 text-right text-sm font-bold">{{ number_format($gpsTotals['citizen_apps']) }}</td>
                                <td class="px-6 py-4 text-right font-semibold">{{ number_format($gpsTotals['citizen_members']) }}</td>
                                <td class="px-6 py-4 text-right text-sm font-bold text-white/90">{{ number_format($gpsTotals['citizen_applied_apy']) }}</td>
                                <td class="px-6 py-4 text-right text-sm font-bold">{{ number_format($gpsTotals['office_apps']) }}</td>
                                <td class="px-6 py-4 text-right font-semibold">{{ number_format($gpsTotals['office_members']) }}</td>
                                <td class="px-6 py-4 text-right text-sm font-bold text-white/90">{{ number_format($gpsTotals['office_applied_apy']) }}</td>
                                <td class="px-6 py-4 text-right text-sm font-extrabold bg-black/10">{{ number_format($gpsTotals['total_apps']) }}</td>
                                <td class="px-6 py-4 text-right text-sm font-extrabold bg-black/10">{{ number_format($gpsTotals['total_members']) }}</td>
                                <td class="px-6 py-4 text-right text-sm font-extrabold bg-black/10">{{ number_format($gpsTotals['total_applied_apy']) }}</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>
    @endif

    {{-- Ward-wise Report Table --}}
    @if ($ruralUrban === 'urban' || $ruralUrban === 'both')
        <div class="bg-white dark:bg-gray-800 rounded-3xl shadow-xl border border-gray-100 dark:border-gray-700/50 overflow-hidden relative">
            <div class="px-6 py-5 border-b border-gray-100 dark:border-gray-700/50 bg-indigo-50/20 dark:bg-indigo-900/5 flex items-center justify-between">
                <h3 class="text-sm font-bold text-gray-800 dark:text-white uppercase tracking-wider flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-indigo-500"></span>
                    Ward-wise Applications (Urban Sector)
                </h3>
                <span class="px-3 py-1 text-2xs font-extrabold bg-indigo-100 text-indigo-800 dark:bg-indigo-950/30 dark:text-indigo-400 rounded-full">
                    {{ count($wardsReport) }} Wards
                </span>
            </div>
            <div class="overflow-x-auto max-h-[600px] overflow-y-auto">
                <table class="w-full text-xs text-left text-gray-500 dark:text-gray-400 relative whitespace-nowrap">
                    <thead class="text-2xs text-gray-700 dark:text-gray-300 uppercase bg-slate-50 dark:bg-gray-700/50 tracking-wider sticky top-0 z-10 shadow-sm">
                        <tr>
                            <th class="px-6 py-4 font-bold">Sl. No.</th>
                            <th class="px-6 py-4 font-bold">Municipality Name</th>
                            <th class="px-6 py-4 font-bold">Ward Name</th>
                            <th class="px-6 py-4 font-bold text-right">Citizen Apps</th>
                            <th class="px-6 py-4 font-bold text-right">Citizen Members</th>
                            <th class="px-6 py-4 font-bold text-right text-indigo-600 dark:text-indigo-400 bg-indigo-50/20 dark:bg-indigo-950/5">Applied APY (Citizen)</th>
                            <th class="px-6 py-4 font-bold text-right">Office Apps</th>
                            <th class="px-6 py-4 font-bold text-right">Office Members</th>
                            <th class="px-6 py-4 font-bold text-right text-indigo-600 dark:text-indigo-400 bg-indigo-50/20 dark:bg-indigo-950/5">Applied APY (Office)</th>
                            <th class="px-6 py-4 font-bold text-right text-indigo-600 dark:text-indigo-400 bg-indigo-50/30 dark:bg-indigo-950/10">Total Apps</th>
                            <th class="px-6 py-4 font-bold text-right text-indigo-600 dark:text-indigo-400 bg-indigo-50/30 dark:bg-indigo-950/10">Total Members</th>
                            <th class="px-6 py-4 font-bold text-right text-indigo-600 dark:text-indigo-400 bg-indigo-50/30 dark:bg-indigo-950/10">Total Applied APY</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700/50">
                        @forelse ($wardsReport as $idx => $row)
                            <tr class="hover:bg-indigo-50/20 dark:hover:bg-indigo-900/5 transition">
                                <td class="px-6 py-3.5 font-medium text-gray-900 dark:text-white">{{ $idx + 1 }}</td>
                                <td class="px-6 py-3.5 font-bold text-gray-700 dark:text-gray-300">{{ $row['parent_name'] }}</td>
                                <td class="px-6 py-3.5 font-bold text-gray-900 dark:text-white">{{ $row['local_body_name'] }}</td>
                                <td class="px-6 py-3.5 text-right font-semibold text-gray-700 dark:text-gray-300">{{ number_format($row['citizen_apps']) }}</td>
                                <td class="px-6 py-3.5 text-right text-gray-600 dark:text-gray-400">{{ number_format($row['citizen_members']) }}</td>
                                <td class="px-6 py-3.5 text-right font-semibold text-indigo-600 dark:text-indigo-400 bg-indigo-50/5 dark:bg-indigo-950/5">{{ number_format($row['citizen_applied_apy']) }}</td>
                                <td class="px-6 py-3.5 text-right font-semibold text-gray-700 dark:text-gray-300">{{ number_format($row['office_apps']) }}</td>
                                <td class="px-6 py-3.5 text-right text-gray-600 dark:text-gray-400">{{ number_format($row['office_members']) }}</td>
                                <td class="px-6 py-3.5 text-right font-semibold text-indigo-600 dark:text-indigo-400 bg-indigo-50/5 dark:bg-indigo-950/5">{{ number_format($row['office_applied_apy']) }}</td>
                                <td class="px-6 py-3.5 text-right font-bold text-indigo-600 dark:text-indigo-400 bg-indigo-50/10 dark:bg-indigo-950/5">{{ number_format($row['total_apps']) }}</td>
                                <td class="px-6 py-3.5 text-right font-bold text-indigo-600 dark:text-indigo-400 bg-indigo-50/10 dark:bg-indigo-950/5">{{ number_format($row['total_members']) }}</td>
                                <td class="px-6 py-3.5 text-right font-bold text-indigo-600 dark:text-indigo-400 bg-indigo-50/10 dark:bg-indigo-950/5">{{ number_format($row['total_applied_apy']) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="12" class="px-6 py-10 text-center text-gray-400 dark:text-gray-500 font-semibold bg-gray-50/30">
                                    No Ward data found for the selected district.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if (count($wardsReport) > 0)
                        <tfoot class="bg-gradient-to-r from-indigo-500 to-indigo-600 text-white font-black border-t-2 border-gray-200 dark:border-gray-600 sticky bottom-0 z-10 shadow-md">
                            <tr>
                                <td colspan="3" class="px-6 py-4 text-left uppercase tracking-wider font-bold">Wards Total:</td>
                                <td class="px-6 py-4 text-right text-sm font-bold">{{ number_format($wardsTotals['citizen_apps']) }}</td>
                                <td class="px-6 py-4 text-right font-semibold">{{ number_format($wardsTotals['citizen_members']) }}</td>
                                <td class="px-6 py-4 text-right text-sm font-bold text-white/90">{{ number_format($wardsTotals['citizen_applied_apy']) }}</td>
                                <td class="px-6 py-4 text-right text-sm font-bold">{{ number_format($wardsTotals['office_apps']) }}</td>
                                <td class="px-6 py-4 text-right font-semibold">{{ number_format($wardsTotals['office_members']) }}</td>
                                <td class="px-6 py-4 text-right text-sm font-bold text-white/90">{{ number_format($wardsTotals['office_applied_apy']) }}</td>
                                <td class="px-6 py-4 text-right text-sm font-extrabold bg-black/10">{{ number_format($wardsTotals['total_apps']) }}</td>
                                <td class="px-6 py-4 text-right text-sm font-extrabold bg-black/10">{{ number_format($wardsTotals['total_members']) }}</td>
                                <td class="px-6 py-4 text-right text-sm font-extrabold bg-black/10">{{ number_format($wardsTotals['total_applied_apy']) }}</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>
    @endif
</div>

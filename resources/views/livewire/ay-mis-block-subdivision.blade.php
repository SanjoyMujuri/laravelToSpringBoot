<div class="space-y-6">
    {{-- Filter Panel & Actions --}}
    <div class="bg-white dark:bg-gray-800 rounded-3xl shadow-xl border border-gray-100 dark:border-gray-700/50 p-6 relative overflow-hidden">
        <!-- Decorative background element -->
        <div class="absolute top-0 right-0 -mt-4 -mr-4 w-24 h-24 bg-gradient-to-br from-orange-100 to-orange-50 rounded-full blur-2xl opacity-60 pointer-events-none"></div>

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
                            class="w-full text-xs p-3.5 border rounded-2xl border-gray-200 dark:border-gray-600 focus:ring-orange-500 focus:border-orange-500 block shadow-sm dark:bg-gray-700 dark:text-white font-semibold">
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
                    <select wire:model.live="ruralUrban" 
                        class="w-full text-xs p-3.5 border rounded-2xl border-gray-200 dark:border-gray-600 focus:ring-orange-500 focus:border-orange-500 block shadow-sm dark:bg-gray-700 dark:text-white font-semibold">
                        <option value="both">Both (Blocks & Subdivisions)</option>
                        <option value="rural">Rural (Blocks only)</option>
                        <option value="urban">Urban (Subdivisions only)</option>
                    </select>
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

    {{-- Block-wise Report Table --}}
    @if ($ruralUrban === 'rural' || $ruralUrban === 'both')
        <div class="bg-white dark:bg-gray-800 rounded-3xl shadow-xl border border-gray-100 dark:border-gray-700/50 overflow-hidden relative">
            <div class="px-6 py-5 border-b border-gray-100 dark:border-gray-700/50 bg-orange-50/20 dark:bg-orange-900/5 flex items-center justify-between">
                <h3 class="text-sm font-bold text-gray-800 dark:text-white uppercase tracking-wider flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-orange-500"></span>
                    Block-wise Applications (Rural Sector)
                </h3>
                <span class="px-3 py-1 text-2xs font-extrabold bg-orange-100 text-orange-800 dark:bg-orange-950/30 dark:text-orange-400 rounded-full">
                    {{ count($blocksReport) }} Blocks
                </span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left text-gray-500 dark:text-gray-400 whitespace-nowrap">
                    <thead class="text-2xs text-gray-700 dark:text-gray-300 uppercase bg-slate-50 dark:bg-gray-700/50 tracking-wider">
                        <tr>
                            <th class="px-6 py-4 font-bold">Sl. No.</th>
                            <th class="px-6 py-4 font-bold">Block Name</th>
                            <th class="px-6 py-4 font-bold text-right">Citizen Apps</th>
                            <th class="px-6 py-4 font-bold text-right">Citizen Members</th>
                            <th class="px-6 py-4 font-bold text-right text-orange-600 dark:text-orange-400 bg-orange-50/20 dark:bg-orange-950/5">Applied APY (Citizen)</th>
                            <th class="px-6 py-4 font-bold text-right">Office Apps</th>
                            <th class="px-6 py-4 font-bold text-right">Office Members</th>
                            <th class="px-6 py-4 font-bold text-right text-orange-600 dark:text-orange-400 bg-orange-50/20 dark:bg-orange-950/5">Applied APY (Office)</th>
                            <th class="px-6 py-4 font-bold text-right text-orange-600 dark:text-orange-400 bg-orange-50/30 dark:bg-orange-950/10">Total Apps</th>
                            <th class="px-6 py-4 font-bold text-right text-orange-600 dark:text-orange-400 bg-orange-50/30 dark:bg-orange-950/10">Total Members</th>
                            <th class="px-6 py-4 font-bold text-right text-orange-600 dark:text-orange-400 bg-orange-50/30 dark:bg-orange-950/10">Total Applied APY</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700/50">
                        @forelse ($blocksReport as $idx => $row)
                            <tr class="hover:bg-orange-50/20 dark:hover:bg-orange-900/5 transition">
                                <td class="px-6 py-3.5 font-medium text-gray-900 dark:text-white">{{ $idx + 1 }}</td>
                                <td class="px-6 py-3.5 font-bold text-gray-900 dark:text-white">{{ $row['local_body_name'] }}</td>
                                <td class="px-6 py-3.5 text-right font-semibold text-gray-700 dark:text-gray-300">{{ number_format($row['citizen_apps']) }}</td>
                                <td class="px-6 py-3.5 text-right text-gray-600 dark:text-gray-400">{{ number_format($row['citizen_members']) }}</td>
                                <td class="px-6 py-3.5 text-right font-semibold text-orange-600 dark:text-orange-400 bg-orange-50/5 dark:bg-orange-950/5">{{ number_format($row['citizen_applied_apy']) }}</td>
                                <td class="px-6 py-3.5 text-right font-semibold text-gray-700 dark:text-gray-300">{{ number_format($row['office_apps']) }}</td>
                                <td class="px-6 py-3.5 text-right text-gray-600 dark:text-gray-400">{{ number_format($row['office_members']) }}</td>
                                <td class="px-6 py-3.5 text-right font-semibold text-orange-600 dark:text-orange-400 bg-orange-50/5 dark:bg-orange-950/5">{{ number_format($row['office_applied_apy']) }}</td>
                                <td class="px-6 py-3.5 text-right font-bold text-orange-600 dark:text-orange-400 bg-orange-50/10 dark:bg-orange-950/5">{{ number_format($row['total_apps']) }}</td>
                                <td class="px-6 py-3.5 text-right font-bold text-orange-600 dark:text-orange-400 bg-orange-50/10 dark:bg-orange-950/5">{{ number_format($row['total_members']) }}</td>
                                <td class="px-6 py-3.5 text-right font-bold text-orange-600 dark:text-orange-400 bg-orange-50/10 dark:bg-orange-950/5">{{ number_format($row['total_applied_apy']) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="px-6 py-10 text-center text-gray-400 dark:text-gray-500 font-semibold bg-gray-50/30">
                                    No Block data found for the selected district.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if (count($blocksReport) > 0)
                        <tfoot class="bg-gradient-to-r from-orange-500 to-orange-600 text-white font-black border-t-2 border-gray-200 dark:border-gray-600">
                            <tr>
                                <td colspan="2" class="px-6 py-4 text-left uppercase tracking-wider font-bold">Blocks Total:</td>
                                <td class="px-6 py-4 text-right text-sm font-bold">{{ number_format($blocksTotals['citizen_apps']) }}</td>
                                <td class="px-6 py-4 text-right font-semibold">{{ number_format($blocksTotals['citizen_members']) }}</td>
                                <td class="px-6 py-4 text-right text-sm font-bold text-white/90">{{ number_format($blocksTotals['citizen_applied_apy']) }}</td>
                                <td class="px-6 py-4 text-right text-sm font-bold">{{ number_format($blocksTotals['office_apps']) }}</td>
                                <td class="px-6 py-4 text-right font-semibold">{{ number_format($blocksTotals['office_members']) }}</td>
                                <td class="px-6 py-4 text-right text-sm font-bold text-white/90">{{ number_format($blocksTotals['office_applied_apy']) }}</td>
                                <td class="px-6 py-4 text-right text-sm font-extrabold bg-black/10">{{ number_format($blocksTotals['total_apps']) }}</td>
                                <td class="px-6 py-4 text-right text-sm font-extrabold bg-black/10">{{ number_format($blocksTotals['total_members']) }}</td>
                                <td class="px-6 py-4 text-right text-sm font-extrabold bg-black/10">{{ number_format($blocksTotals['total_applied_apy']) }}</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>
    @endif

    {{-- Subdivision-wise Report Table --}}
    @if ($ruralUrban === 'urban' || $ruralUrban === 'both')
        <div class="bg-white dark:bg-gray-800 rounded-3xl shadow-xl border border-gray-100 dark:border-gray-700/50 overflow-hidden relative">
            <div class="px-6 py-5 border-b border-gray-100 dark:border-gray-700/50 bg-amber-50/20 dark:bg-amber-900/5 flex items-center justify-between">
                <h3 class="text-sm font-bold text-gray-800 dark:text-white uppercase tracking-wider flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
                    Subdivision-wise Applications (Urban Sector)
                </h3>
                <span class="px-3 py-1 text-2xs font-extrabold bg-amber-100 text-amber-800 dark:bg-amber-950/30 dark:text-amber-400 rounded-full">
                    {{ count($subdivisionsReport) }} Subdivisions
                </span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left text-gray-500 dark:text-gray-400 whitespace-nowrap">
                    <thead class="text-2xs text-gray-700 dark:text-gray-300 uppercase bg-slate-50 dark:bg-gray-700/50 tracking-wider">
                        <tr>
                            <th class="px-6 py-4 font-bold">Sl. No.</th>
                            <th class="px-6 py-4 font-bold">Subdivision Name</th>
                            <th class="px-6 py-4 font-bold text-right">Citizen Apps</th>
                            <th class="px-6 py-4 font-bold text-right">Citizen Members</th>
                            <th class="px-6 py-4 font-bold text-right text-amber-600 dark:text-amber-400 bg-amber-50/20 dark:bg-amber-950/5">Applied APY (Citizen)</th>
                            <th class="px-6 py-4 font-bold text-right">Office Apps</th>
                            <th class="px-6 py-4 font-bold text-right">Office Members</th>
                            <th class="px-6 py-4 font-bold text-right text-amber-600 dark:text-amber-400 bg-amber-50/20 dark:bg-amber-950/5">Applied APY (Office)</th>
                            <th class="px-6 py-4 font-bold text-right text-amber-600 dark:text-amber-400 bg-amber-50/30 dark:bg-amber-950/10">Total Apps</th>
                            <th class="px-6 py-4 font-bold text-right text-amber-600 dark:text-amber-400 bg-amber-50/30 dark:bg-amber-950/10">Total Members</th>
                            <th class="px-6 py-4 font-bold text-right text-amber-600 dark:text-amber-400 bg-amber-50/30 dark:bg-amber-950/10">Total Applied APY</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700/50">
                        @forelse ($subdivisionsReport as $idx => $row)
                            <tr class="hover:bg-amber-50/20 dark:hover:bg-amber-900/5 transition">
                                <td class="px-6 py-3.5 font-medium text-gray-900 dark:text-white">{{ $idx + 1 }}</td>
                                <td class="px-6 py-3.5 font-bold text-gray-900 dark:text-white">{{ $row['local_body_name'] }}</td>
                                <td class="px-6 py-3.5 text-right font-semibold text-gray-700 dark:text-gray-300">{{ number_format($row['citizen_apps']) }}</td>
                                <td class="px-6 py-3.5 text-right text-gray-600 dark:text-gray-400">{{ number_format($row['citizen_members']) }}</td>
                                <td class="px-6 py-3.5 text-right font-semibold text-amber-600 dark:text-amber-400 bg-amber-50/5 dark:bg-amber-950/5">{{ number_format($row['citizen_applied_apy']) }}</td>
                                <td class="px-6 py-3.5 text-right font-semibold text-gray-700 dark:text-gray-300">{{ number_format($row['office_apps']) }}</td>
                                <td class="px-6 py-3.5 text-right text-gray-600 dark:text-gray-400">{{ number_format($row['office_members']) }}</td>
                                <td class="px-6 py-3.5 text-right font-semibold text-amber-600 dark:text-amber-400 bg-amber-50/5 dark:bg-amber-950/5">{{ number_format($row['office_applied_apy']) }}</td>
                                <td class="px-6 py-3.5 text-right font-bold text-amber-600 dark:text-amber-400 bg-amber-50/10 dark:bg-amber-950/5">{{ number_format($row['total_apps']) }}</td>
                                <td class="px-6 py-3.5 text-right font-bold text-amber-600 dark:text-amber-400 bg-amber-50/10 dark:bg-amber-950/5">{{ number_format($row['total_members']) }}</td>
                                <td class="px-6 py-3.5 text-right font-bold text-amber-600 dark:text-amber-400 bg-amber-50/10 dark:bg-amber-950/5">{{ number_format($row['total_applied_apy']) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="px-6 py-10 text-center text-gray-400 dark:text-gray-500 font-semibold bg-gray-50/30">
                                    No Subdivision data found for the selected district.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if (count($subdivisionsReport) > 0)
                        <tfoot class="bg-gradient-to-r from-amber-500 to-amber-600 text-white font-black border-t-2 border-gray-200 dark:border-gray-600">
                            <tr>
                                <td colspan="2" class="px-6 py-4 text-left uppercase tracking-wider font-bold">Subdivisions Total:</td>
                                <td class="px-6 py-4 text-right text-sm font-bold">{{ number_format($subdivisionsTotals['citizen_apps']) }}</td>
                                <td class="px-6 py-4 text-right font-semibold">{{ number_format($subdivisionsTotals['citizen_members']) }}</td>
                                <td class="px-6 py-4 text-right text-sm font-bold text-white/90">{{ number_format($subdivisionsTotals['citizen_applied_apy']) }}</td>
                                <td class="px-6 py-4 text-right text-sm font-bold">{{ number_format($subdivisionsTotals['office_apps']) }}</td>
                                <td class="px-6 py-4 text-right font-semibold">{{ number_format($subdivisionsTotals['office_members']) }}</td>
                                <td class="px-6 py-4 text-right text-sm font-bold text-white/90">{{ number_format($subdivisionsTotals['office_applied_apy']) }}</td>
                                <td class="px-6 py-4 text-right text-sm font-extrabold bg-black/10">{{ number_format($subdivisionsTotals['total_apps']) }}</td>
                                <td class="px-6 py-4 text-right text-sm font-extrabold bg-black/10">{{ number_format($subdivisionsTotals['total_members']) }}</td>
                                <td class="px-6 py-4 text-right text-sm font-extrabold bg-black/10">{{ number_format($subdivisionsTotals['total_applied_apy']) }}</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>
    @endif
</div>

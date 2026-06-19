<div class="bg-white rounded-2xl shadow-xl border border-gray-100 p-6 overflow-hidden relative">
    <div class="absolute top-0 right-0 -mt-4 -mr-4 w-24 h-24 bg-gradient-to-br from-orange-100 to-orange-50 rounded-full blur-2xl opacity-60 pointer-events-none"></div>

    <div class="flex justify-between items-center mb-6 relative z-10">
        <h2 class="text-xl font-bold text-gray-800 tracking-tight">GP/Ward Wise Applications (Done/Pending)</h2>
        <div class="flex items-center space-x-3">
            <button wire:click="reload" wire:loading.attr="disabled" class="bg-gradient-to-r from-blue-500 to-blue-600 hover:from-blue-600 hover:to-blue-700 text-white font-medium py-2.5 px-5 rounded-xl shadow-md hover:shadow-lg flex items-center transition-all duration-300">
                <svg wire:loading.remove wire:target="reload" class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 1121.21 7.89M9 11l3-3 3 3m-3-3v12"></path></svg>
                <span wire:loading.remove wire:target="reload">Reload</span>
                <span wire:loading wire:target="reload">Reloading...</span>
            </button>
            <button wire:click="exportExcel" wire:loading.attr="disabled" class="bg-gradient-to-r from-green-500 to-green-600 hover:from-green-600 hover:to-green-700 text-white font-medium py-2.5 px-5 rounded-xl shadow-md hover:shadow-lg flex items-center transition-all duration-300">
                <svg wire:loading.remove wire:target="exportExcel" class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                <span wire:loading.remove wire:target="exportExcel">Export Excel</span>
                <span wire:loading wire:target="exportExcel">Exporting...</span>
            </button>
        </div>
    </div>

    <!-- Filters -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-8 relative z-10 bg-gray-50/50 p-5 rounded-xl border border-gray-100">
        <div class="space-y-1.5">
            <label for="district" class="block text-sm font-bold text-gray-700">District <span class="text-red-500">*</span></label>
            <select wire:model.live="selectedDistrictCode" id="district" class="block w-full rounded-xl border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 text-sm font-medium transition-colors" {{ $distCode ? 'disabled' : '' }}>
                @if(!$distCode)
                    <option value="">-- Select District --</option>
                @endif
                @foreach($districts as $district)
                    <option value="{{ $district['lgd_code'] }}">{{ strtoupper($district['name']) }}</option>
                @endforeach
            </select>
        </div>
        <div class="space-y-1.5">
            <label for="rural_urban" class="block text-sm font-bold text-gray-700">Rural / Urban <span class="text-red-500">*</span></label>
            <select wire:model.live="ruralUrban" id="rural_urban" class="block w-full rounded-xl border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 text-sm font-medium transition-colors">
                <option value="both">Both</option>
                <option value="rural">Rural</option>
                <option value="urban">Urban</option>
            </select>
        </div>
        <div class="space-y-1.5 {{ $ruralUrban === 'urban' ? 'opacity-50 pointer-events-none' : '' }}">
            <label for="block" class="block text-sm font-bold text-gray-700">Block</label>
            <select wire:model.live="selectedBlockCode" id="block" class="block w-full rounded-xl border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 text-sm font-medium transition-colors" {{ $blockCode ? 'disabled' : '' }}>
                <option value="">-- All Blocks --</option>
                @foreach($blocks as $b)
                    <option value="{{ $b['lgd_code'] }}">{{ strtoupper($b['name']) }}</option>
                @endforeach
            </select>
        </div>
        <div class="space-y-1.5 {{ $ruralUrban === 'rural' ? 'opacity-50 pointer-events-none' : '' }}">
            <label for="subdivision" class="block text-sm font-bold text-gray-700">Subdivision / Municipality</label>
            <select wire:model.live="selectedSubdivisionCode" id="subdivision" class="block w-full rounded-xl border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 text-sm font-medium transition-colors" {{ $subdivisionCode ? 'disabled' : '' }}>
                <option value="">-- All Subdivisions --</option>
                @foreach($subdivisions as $s)
                    <option value="{{ $s['ref_code'] }}">{{ strtoupper($s['name']) }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="overflow-x-auto rounded-xl border border-gray-200 relative z-10 shadow-sm mt-4">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-gradient-to-r from-orange-50 to-orange-100/50">
                    <th rowspan="2" class="px-5 py-4 text-sm font-bold text-gray-800 border-b border-r border-gray-200 uppercase tracking-wider text-left align-middle">GP/Ward Name</th>
                    <th class="px-5 py-2 text-sm font-bold text-gray-800 border-b border-r border-gray-200 uppercase tracking-wider text-center">Citizen Portal</th>
                    <th class="px-5 py-2 text-sm font-bold text-gray-800 border-b border-r border-gray-200 uppercase tracking-wider text-center">Office Portal</th>
                    <th class="px-5 py-2 text-sm font-extrabold text-orange-700 border-b border-gray-200 uppercase tracking-wider text-center bg-orange-100/50">Overall Totals</th>
                    <!-- <th colspan="3" class="px-5 py-2 text-sm font-extrabold text-orange-700 border-b border-gray-200 uppercase tracking-wider text-center bg-orange-100/50">Overall Totals</th> -->
                </tr>
                <tr class="bg-gradient-to-r from-orange-50 to-orange-100/50">
                    <th class="px-5 py-2 text-xs font-bold text-green-700 border-b border-r border-gray-200 uppercase tracking-wider text-right">Done</th>
                    <th class="px-5 py-2 text-xs font-bold text-green-700 border-b border-r border-gray-200 uppercase tracking-wider text-right">Done</th>
                    <th class="px-5 py-2 text-xs font-bold text-green-700 border-b border-gray-200 uppercase tracking-wider text-right bg-orange-100/50">Total Done</th>
                    <!-- <th class="px-5 py-2 text-xs font-bold text-red-700 border-b border-gray-200 uppercase tracking-wider text-right bg-orange-100/50">Total Pending</th>
                    <th class="px-5 py-2 text-xs font-black text-orange-800 border-b border-gray-200 uppercase tracking-wider text-right bg-orange-100/50">Grand Total</th> -->
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 bg-white">
                @if(empty($gpsReport) && empty($wardsReport))
                    <tr>
                        <td colspan="6" class="px-5 py-12 text-center text-gray-500 bg-gray-50/50">
                            No data available for the selected filters.
                        </td>
                    </tr>
                @endif
                
                @if(count($gpsReport) > 0)
                    <tr>
                        <td colspan="6" class="px-5 py-2 text-sm font-bold text-white bg-blue-600/80 uppercase tracking-wider">Rural (GPs)</td>
                    </tr>
                    @foreach($gpsReport as $row)
                        <tr class="hover:bg-orange-50/40 transition-colors duration-200 even:bg-gray-50/50">
                            <td class="px-5 py-3.5 text-sm font-semibold text-gray-800 border-r border-gray-100">{{ $row['gp_ward_name'] }}</td>
                            <td class="px-5 py-3.5 text-sm font-medium text-green-600 text-right border-r border-gray-100">{{ number_format($row['citizen_done']) }}</td>
                            <td class="px-5 py-3.5 text-sm font-medium text-green-600 text-right border-r border-gray-100">{{ number_format($row['office_done']) }}</td>
                            <td class="px-5 py-3.5 text-sm font-bold text-green-700 text-right bg-orange-50/30">{{ number_format($row['total_done']) }}</td>
                            <!-- <td class="px-5 py-3.5 text-sm font-bold text-red-600 text-right bg-orange-50/30">{{ number_format($row['total_pending']) }}</td>
                            <td class="px-5 py-3.5 text-sm font-black text-orange-700 text-right bg-orange-50/50">{{ number_format($row['total_apps']) }}</td> -->
                        </tr>
                    @endforeach
                    <tr class="bg-blue-50/50 font-bold border-t-2 border-blue-200">
                        <td class="px-5 py-3.5 text-sm tracking-wide text-blue-800 border-r border-blue-100">GPS TOTAL:</td>
                        <td class="px-5 py-3.5 text-sm text-right text-blue-700 border-r border-blue-100">{{ number_format($gpsTotals['citizen_done']) }}</td>
                        <td class="px-5 py-3.5 text-sm text-right text-blue-700 border-r border-blue-100">{{ number_format($gpsTotals['office_done']) }}</td>
                        <td class="px-5 py-3.5 text-sm text-right text-green-700 bg-orange-100/30">{{ number_format($gpsTotals['total_done']) }}</td>
                        <!-- <td class="px-5 py-3.5 text-sm text-right text-red-600 bg-orange-100/30">{{ number_format($gpsTotals['total_pending']) }}</td>
                        <td class="px-5 py-3.5 text-sm text-right text-orange-800 bg-orange-100/50">{{ number_format($gpsTotals['total_apps']) }}</td> -->
                    </tr>
                @endif
                
                @if(count($wardsReport) > 0)
                    <tr>
                        <td colspan="6" class="px-5 py-2 text-sm font-bold text-white bg-indigo-600/80 uppercase tracking-wider">Urban (Wards)</td>
                    </tr>
                    @foreach($wardsReport as $row)
                        <tr class="hover:bg-orange-50/40 transition-colors duration-200 even:bg-gray-50/50">
                            <td class="px-5 py-3.5 text-sm font-semibold text-gray-800 border-r border-gray-100">{{ $row['gp_ward_name'] }}</td>
                            <td class="px-5 py-3.5 text-sm font-medium text-green-600 text-right border-r border-gray-100">{{ number_format($row['citizen_done']) }}</td>
                            <td class="px-5 py-3.5 text-sm font-medium text-green-600 text-right border-r border-gray-100">{{ number_format($row['office_done']) }}</td>
                            <td class="px-5 py-3.5 text-sm font-bold text-green-700 text-right bg-orange-50/30">{{ number_format($row['total_done']) }}</td>
                            <!-- <td class="px-5 py-3.5 text-sm font-bold text-red-600 text-right bg-orange-50/30">{{ number_format($row['total_pending']) }}</td>
                            <td class="px-5 py-3.5 text-sm font-black text-orange-700 text-right bg-orange-50/50">{{ number_format($row['total_apps']) }}</td> -->
                        </tr>
                    @endforeach
                    <tr class="bg-indigo-50/50 font-bold border-t-2 border-indigo-200">
                        <td class="px-5 py-3.5 text-sm tracking-wide text-indigo-800 border-r border-indigo-100">WARDS TOTAL:</td>
                        <td class="px-5 py-3.5 text-sm text-right text-indigo-700 border-r border-indigo-100">{{ number_format($wardsTotals['citizen_done']) }}</td>
                        <td class="px-5 py-3.5 text-sm text-right text-indigo-700 border-r border-indigo-100">{{ number_format($wardsTotals['office_done']) }}</td>
                        <td class="px-5 py-3.5 text-sm text-right text-green-700 bg-orange-100/30">{{ number_format($wardsTotals['total_done']) }}</td>
                        <!-- <td class="px-5 py-3.5 text-sm text-right text-red-600 bg-orange-100/30">{{ number_format($wardsTotals['total_pending']) }}</td>
                        <td class="px-5 py-3.5 text-sm text-right text-orange-800 bg-orange-100/50">{{ number_format($wardsTotals['total_apps']) }}</td> -->
                    </tr>
                @endif
            </tbody>
            @if(count($gpsReport) > 0 && count($wardsReport) > 0 && $ruralUrban === 'both')
            <tfoot>
                <tr class="bg-gradient-to-r from-orange-500 to-orange-600 text-white shadow-inner">
                    <td class="px-5 py-4 text-sm font-bold tracking-wide rounded-bl-lg text-left border-r border-orange-400/30">GRAND TOTAL:</td>
                    <td class="px-5 py-4 text-sm font-bold text-right border-r border-orange-400/30">{{ number_format($gpsTotals['citizen_done'] + $wardsTotals['citizen_done']) }}</td>
                    <td class="px-5 py-4 text-sm font-bold text-right border-r border-orange-400/30">{{ number_format($gpsTotals['office_done'] + $wardsTotals['office_done']) }}</td>
                    <td class="px-5 py-4 text-sm font-black text-right bg-black/10 text-green-100">{{ number_format($gpsTotals['total_done'] + $wardsTotals['total_done']) }}</td>
                    <!-- <td class="px-5 py-4 text-sm font-black text-right bg-black/10 text-red-100">{{ number_format($gpsTotals['total_pending'] + $wardsTotals['total_pending']) }}</td>
                    <td class="px-5 py-4 text-sm font-black text-right bg-black/20 rounded-br-lg">{{ number_format($gpsTotals['total_apps'] + $wardsTotals['total_apps']) }}</td> -->
                </tr>
            </tfoot>
            @endif
        </table>
    </div>
</div>
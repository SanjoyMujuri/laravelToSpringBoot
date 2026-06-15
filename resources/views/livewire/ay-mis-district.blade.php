<div class="bg-white rounded-2xl shadow-xl border border-gray-100 p-6 overflow-hidden relative">
    <!-- Decorative background element -->
    <div class="absolute top-0 right-0 -mt-4 -mr-4 w-24 h-24 bg-gradient-to-br from-orange-100 to-orange-50 rounded-full blur-2xl opacity-60 pointer-events-none"></div>

    <div class="flex justify-between items-center mb-6 relative z-10">
        <h2 class="text-xl font-bold text-gray-800 tracking-tight">District Wise Applications & Members MIS</h2>
        <div class="flex items-center space-x-3">
            <!-- Reload Button -->
            <button wire:click="reload" wire:loading.attr="disabled" class="bg-gradient-to-r from-blue-500 to-blue-600 hover:from-blue-600 hover:to-blue-700 text-white font-medium py-2.5 px-5 rounded-xl shadow-md hover:shadow-lg flex items-center transition-all duration-300 transform hover:-translate-y-0.5 disabled:opacity-50 disabled:cursor-not-allowed">
                <svg wire:loading.remove wire:target="reload" class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 1121.21 7.89M9 11l3-3 3 3m-3-3v12"></path>
                </svg>
                <svg wire:loading wire:target="reload" class="animate-spin -ml-1 mr-3 h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span wire:loading.remove wire:target="reload">Reload</span>
                <span wire:loading wire:target="reload">Reloading...</span>
            </button>

            <!-- Export Excel Button -->
            <button wire:click="exportExcel" wire:loading.attr="disabled" class="bg-gradient-to-r from-green-500 to-green-600 hover:from-green-600 hover:to-green-700 text-white font-medium py-2.5 px-5 rounded-xl shadow-md hover:shadow-lg flex items-center transition-all duration-300 transform hover:-translate-y-0.5 disabled:opacity-50 disabled:cursor-not-allowed">
                <svg wire:loading.remove wire:target="exportExcel" class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                </svg>
                <svg wire:loading wire:target="exportExcel" class="animate-spin -ml-1 mr-3 h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span wire:loading.remove wire:target="exportExcel">Export Excel</span>
                <span wire:loading wire:target="exportExcel">Exporting...</span>
            </button>
        </div>
    </div>

    <!-- Table structured/styled like the provided screenshot -->
    <div class="overflow-x-auto rounded-xl border border-gray-200 relative z-10 shadow-sm mt-4">
        <table class="w-full text-left border-collapse whitespace-nowrap">
            <thead>
                <tr class="bg-gradient-to-r from-orange-50 to-orange-100/50">
                    <th class="px-5 py-4 text-sm font-bold text-gray-800 border-b border-gray-200 uppercase tracking-wider text-left">Districts</th>
                    <th class="px-5 py-4 text-sm font-bold text-gray-800 border-b border-gray-200 uppercase tracking-wider text-right">Applications (Citizen Portal)</th>
                    <th class="px-5 py-4 text-sm font-bold text-gray-800 border-b border-gray-200 uppercase tracking-wider text-right">Members (Citizen Portal)</th>
                    <th class="px-5 py-4 text-sm font-bold text-gray-800 border-b border-gray-200 uppercase tracking-wider text-right">Applied APY (Citizen)</th>
                    <th class="px-5 py-4 text-sm font-bold text-gray-800 border-b border-gray-200 uppercase tracking-wider text-right">Applications (Office Portal)</th>
                    <th class="px-5 py-4 text-sm font-bold text-gray-800 border-b border-gray-200 uppercase tracking-wider text-right">Members (Office Portal)</th>
                    <th class="px-5 py-4 text-sm font-bold text-gray-800 border-b border-gray-200 uppercase tracking-wider text-right">Applied APY (Office)</th>
                    <th class="px-5 py-4 text-sm font-extrabold text-orange-700 border-b border-gray-200 uppercase tracking-wider text-right bg-orange-100/50">Total Applications</th>
                    <th class="px-5 py-4 text-sm font-extrabold text-orange-700 border-b border-gray-200 uppercase tracking-wider text-right bg-orange-100/50">Total Members</th>
                    <th class="px-5 py-4 text-sm font-extrabold text-orange-700 border-b border-gray-200 uppercase tracking-wider text-right bg-orange-100/50">Total Applied APY</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 bg-white">
                @forelse($reportData as $row)
                <tr class="hover:bg-orange-50/40 transition-colors duration-200 even:bg-gray-50/50">
                    <td class="px-5 py-3.5 text-sm font-semibold text-gray-800 whitespace-nowrap">{{ $row['district_name'] }}</td>
                    <td class="px-5 py-3.5 text-sm font-medium text-gray-600 text-right">{{ number_format($row['citizen_apps']) }}</td>
                    <td class="px-5 py-3.5 text-sm font-medium text-gray-600 text-right">{{ number_format($row['citizen_members']) }}</td>
                    <td class="px-5 py-3.5 text-sm font-medium text-blue-600 text-right">{{ number_format($row['citizen_applied_apy']) }}</td>
                    <td class="px-5 py-3.5 text-sm font-medium text-gray-600 text-right">{{ number_format($row['office_apps']) }}</td>
                    <td class="px-5 py-3.5 text-sm font-medium text-gray-600 text-right">{{ number_format($row['office_members']) }}</td>
                    <td class="px-5 py-3.5 text-sm font-medium text-blue-600 text-right">{{ number_format($row['office_applied_apy']) }}</td>
                    <td class="px-5 py-3.5 text-sm font-bold text-orange-600 text-right bg-orange-50/30">{{ number_format($row['total_apps']) }}</td>
                    <td class="px-5 py-3.5 text-sm font-bold text-orange-600 text-right bg-orange-50/30">{{ number_format($row['total_members']) }}</td>
                    <td class="px-5 py-3.5 text-sm font-bold text-blue-700 text-right bg-orange-50/30">{{ number_format($row['total_applied_apy']) }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="10" class="px-5 py-12 text-center text-gray-500 bg-gray-50/50">
                        <div class="flex flex-col items-center justify-center space-y-3">
                            <div class="p-3 rounded-full bg-white shadow-sm border border-gray-100">
                                <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
                                </svg>
                            </div>
                            <span class="font-medium text-gray-600">No district data available at the moment</span>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
            @if(count($reportData) > 0)
            <tfoot>
                <tr class="bg-gradient-to-r from-orange-500 to-orange-600 text-white shadow-inner">
                    <td class="px-5 py-4 text-sm font-bold tracking-wide rounded-bl-lg text-left">Grand Total:</td>
                    <td class="px-5 py-4 text-sm font-bold text-right">{{ number_format($totals['citizen_apps']) }}</td>
                    <td class="px-5 py-4 text-sm font-bold text-right">{{ number_format($totals['citizen_members']) }}</td>
                    <td class="px-5 py-4 text-sm font-bold text-right text-blue-100">{{ number_format($totals['citizen_applied_apy']) }}</td>
                    <td class="px-5 py-4 text-sm font-bold text-right">{{ number_format($totals['office_apps']) }}</td>
                    <td class="px-5 py-4 text-sm font-bold text-right">{{ number_format($totals['office_members']) }}</td>
                    <td class="px-5 py-4 text-sm font-bold text-right text-blue-100">{{ number_format($totals['office_applied_apy']) }}</td>
                    <td class="px-5 py-4 text-sm font-black text-right bg-black/10">{{ number_format($totals['total_apps']) }}</td>
                    <td class="px-5 py-4 text-sm font-black text-right bg-black/10">{{ number_format($totals['total_members']) }}</td>
                    <td class="px-5 py-4 text-sm font-black text-right bg-black/10 rounded-br-lg text-blue-50">{{ number_format($totals['total_applied_apy']) }}</td>
                </tr>
            </tfoot>
            @endif
        </table>
    </div>
</div>
<div class="bg-white rounded-2xl shadow-xl border border-gray-100 p-6 overflow-hidden relative">
    <div class="absolute top-0 right-0 -mt-4 -mr-4 w-24 h-24 bg-gradient-to-br from-blue-100 to-blue-50 rounded-full blur-2xl opacity-60 pointer-events-none"></div>

    <div class="flex justify-between items-center mb-6 relative z-10">
        <h2 class="text-xl font-bold text-gray-800 tracking-tight">Digitalization Status (District Wise)</h2>
        <div class="flex items-center space-x-3">
            <button wire:click="reload" wire:loading.attr="disabled" class="bg-gradient-to-r from-blue-500 to-blue-600 hover:from-blue-600 hover:to-blue-700 text-white font-medium py-2.5 px-5 rounded-xl shadow-md hover:shadow-lg flex items-center transition-all duration-300 transform hover:-translate-y-0.5 disabled:opacity-50 disabled:cursor-not-allowed">
                <svg wire:loading.remove wire:target="reload" class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 1121.21 7.89M9 11l3-3 3 3m-3-3v12"></path>
                </svg>
                <span wire:loading.remove wire:target="reload">Reload</span>
                <span wire:loading wire:target="reload">Reloading...</span>
            </button>

            <button wire:click="exportExcel" wire:loading.attr="disabled" class="bg-gradient-to-r from-green-500 to-green-600 hover:from-green-600 hover:to-green-700 text-white font-medium py-2.5 px-5 rounded-xl shadow-md hover:shadow-lg flex items-center transition-all duration-300 transform hover:-translate-y-0.5 disabled:opacity-50 disabled:cursor-not-allowed">
                <svg wire:loading.remove wire:target="exportExcel" class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                </svg>
                <span wire:loading.remove wire:target="exportExcel">Export Excel</span>
                <span wire:loading wire:target="exportExcel">Exporting...</span>
            </button>
        </div>
    </div>

    <div class="overflow-x-auto rounded-xl border border-gray-200 relative z-10 shadow-sm mt-4">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-gradient-to-r from-blue-50 to-blue-100/50">
                    <th class="px-5 py-4 text-sm font-bold text-gray-800 border-b border-r border-gray-200 uppercase tracking-wider text-left align-middle">Districts</th>
                    <th class="px-5 py-2 text-sm font-bold text-gray-800 border-b border-r border-gray-200 uppercase tracking-wider text-right">Not Digitalized</th>
                    <th class="px-5 py-2 text-sm font-bold text-gray-800 border-b border-r border-gray-200 uppercase tracking-wider text-right">Is Digitalized</th>
                    <th class="px-5 py-2 text-xs font-bold text-blue-700 border-b border-gray-200 uppercase tracking-wider text-right bg-blue-100/50">Total</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 bg-white">
                @forelse($reportData as $row)
                <tr class="hover:bg-blue-50/40 transition-colors duration-200 even:bg-gray-50/50">
                    <td class="px-5 py-3.5 text-sm font-semibold text-gray-800 whitespace-nowrap border-r border-gray-100">{{ $row['district_name'] }}</td>
                    <td class="px-5 py-3.5 text-sm font-medium text-red-600 text-right">{{ number_format($row['not_digitalized']) }}</td>
                    <td class="px-5 py-3.5 text-sm font-medium text-green-600 text-right">{{ number_format($row['is_digitalized']) }}</td>
                    <td class="px-5 py-3.5 text-sm font-bold text-blue-700 text-right bg-blue-50/30">{{ number_format($row['total']) }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="4" class="px-5 py-12 text-center text-gray-500 bg-gray-50/50">
                        <div class="flex flex-col items-center justify-center space-y-3">
                            <span class="font-medium text-gray-600">No district data available at the moment</span>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
            @if(count($reportData) > 0)
            <tfoot>
                <tr class="bg-gradient-to-r from-blue-500 to-blue-600 text-white shadow-inner">
                    <td class="px-5 py-4 text-sm font-bold tracking-wide rounded-bl-lg text-left border-r border-blue-400/30">Grand Total:</td>
                    <td class="px-5 py-4 text-sm font-bold text-right border-r border-blue-400/30">{{ number_format($totals['not_digitalized']) }}</td>
                    <td class="px-5 py-4 text-sm font-bold text-right border-r border-blue-400/30">{{ number_format($totals['is_digitalized']) }}</td>
                    <td class="px-5 py-4 text-sm font-black text-right bg-black/10 text-blue-100">{{ number_format($totals['total']) }}</td>
                </tr>
            </tfoot>
            @endif
        </table>
    </div>
</div>

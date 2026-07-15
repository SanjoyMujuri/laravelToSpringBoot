<div class="p-4 bg-white rounded shadow">
    <h2 class="text-xl font-bold mb-4">LGD / Name Mismatch Report</h2>

    <div class="flex gap-4 mb-6">
        <div>
            <label class="block text-sm font-medium text-gray-700">Entity Type</label>
            <select wire:model="entityType" class="mt-1 block w-full py-2 px-3 border border-gray-300 bg-white rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
                <option value="District">District (districts.js vs DB)</option>
                <option value="Subdivision">Subdivision (subdistricts.js vs DB)</option>
                <option value="Block">Block (blocks.js vs DB)</option>
                <option value="Panchayat">Panchayat (gps.js vs DB)</option>
                <option value="Municipality">Municipality (ulbs.js vs DB)</option>
                <option value="Ward">Ward (ulb_wards.js vs DB)</option>
            </select>
        </div>
        <div class="flex items-end">
            <button wire:click="checkMismatches" class="bg-indigo-600 text-white px-4 py-2 rounded shadow hover:bg-indigo-700">
                <span wire:loading.remove wire:target="checkMismatches">Check Mismatches</span>
                <span wire:loading wire:target="checkMismatches">Checking...</span>
            </button>
        </div>
    </div>

    @if(count($mismatches) > 0)
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">JS ID</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">JS Name</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">DB ID</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">DB Name</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Issue</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @foreach($mismatches as $m)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $m['id'] }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $m['js_name'] }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $m['db_id'] }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $m['db_name'] }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-red-600 font-semibold">{{ $m['issue'] }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        @if($hasRun)
            <div class="p-4 mb-4 text-sm text-green-800 rounded-lg bg-green-50 dark:bg-gray-800 dark:text-green-400" role="alert">
                <span class="font-medium">Success!</span> No mismatches found between JS data and DB records for this entity.
            </div>
        @else
            <p class="text-gray-500">Select an entity and click "Check Mismatches" to generate the report.</p>
        @endif
    @endif
</div>

<div class="w-full space-y-6 relative">
    <!-- Header Card -->
    <div class="bg-white dark:bg-gray-800 shadow-sm border border-gray-100 dark:border-gray-700 rounded-2xl p-5 flex items-center justify-between">
        <div class="flex items-center space-x-3">
            <div class="p-2 bg-amber-50 dark:bg-amber-950/40 rounded-lg">
                <svg class="w-6 h-6 text-amber-700 dark:text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                </svg>
            </div>
            <div>
                <h1 class="text-xl font-bold text-gray-900 dark:text-white">
                    Central Revert Documents
                </h1>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5 font-medium">
                    List of files uploaded to Central Storage Service / সেন্ট্রাল সার্ভার রিভার্ট নথিপত্র তালিকা
                </p>
            </div>
        </div>
        <x-form.back-button :url="route('dashboard')" />
    </div>

    <!-- Filter & Select Card -->
    <div class="bg-white dark:bg-gray-800 shadow-sm border border-amber-100/60 dark:border-gray-700 rounded-xl p-5">
        <div class="max-w-md">
            <label for="district-select" class="block text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-2">
                Select District to Filter Central Files / জেলা নির্বাচন করুন
            </label>
            <div class="relative">
                <select id="district-select" wire:model.live="selectedDistrict"
                    class="block w-full pl-3 pr-10 py-2.5 text-sm font-semibold bg-white dark:bg-gray-900 border border-orange-200 dark:border-gray-700 rounded-xl text-gray-700 dark:text-gray-250 focus:ring-2 focus:ring-amber-500 focus:border-amber-500 focus:outline-none transition duration-150 cursor-pointer shadow-sm">
                    <option value="">-- Select District --</option>
                    @foreach ($districtsList as $district)
                        <option value="{{ $district['id'] }}">{{ $district['name'] }}</option>
                    @endforeach
                </select>
                <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none text-amber-600 dark:text-amber-500">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7" />
                    </svg>
                </div>
            </div>
        </div>
    </div>

    <!-- Table Card -->
    <div class="bg-white dark:bg-gray-800 shadow-sm border border-amber-100/60 dark:border-gray-700 rounded-xl overflow-hidden">
        <div class="overflow-x-auto w-full">
            <table class="min-w-full text-sm divide-y divide-orange-100 dark:divide-gray-750">
                <thead class="text-white uppercase text-[10px] tracking-wider font-bold">
                    <tr class="bg-[#9a3412] dark:bg-amber-900">
                        <th class="px-6 py-4 text-left text-white font-bold whitespace-nowrap">Family Member ID</th>
                        <th class="px-6 py-4 text-left text-white font-bold whitespace-nowrap">Document ID / Response ID</th>
                        <th class="px-6 py-4 text-left text-white font-bold whitespace-nowrap">Upload Time</th>
                        <th class="px-6 py-4 text-center text-white font-bold whitespace-nowrap">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-orange-100/60 dark:divide-gray-750 bg-white dark:bg-gray-800">
                    @forelse ($filesList as $file)
                        <tr class="hover:bg-amber-50/30 dark:hover:bg-gray-750/30 transition-colors duration-150">
                            <td class="px-6 py-4 text-gray-800 dark:text-gray-200 font-bold whitespace-nowrap">
                                {{ $file['family_member_id'] }}
                            </td>
                            <td class="px-6 py-4 text-gray-650 dark:text-gray-400 font-mono text-xs whitespace-nowrap">
                                {{ $file['document_id'] }}
                            </td>
                            <td class="px-6 py-4 text-gray-600 dark:text-gray-400 text-xs whitespace-nowrap">
                                {{ $file['uploaded_time'] }}
                            </td>
                            <td class="px-6 py-4 text-center flex items-center justify-center gap-3 whitespace-nowrap">
                                <!-- View Button (dynamic: local or central) -->
                                @if ($file['is_local'])
                                    <a href="{{ asset('storage/revert_documents/' . $file['document_id']) }}" target="_blank"
                                        class="inline-flex items-center gap-1.5 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-lg shadow-sm transition-colors focus:ring-2 focus:ring-blue-500 focus:outline-none">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                        View Document (Local)
                                    </a>
                                @else
                                    <a href="{{ route('annapurna-yojana.document', ['documentId' => $file['document_id'], 'lgd_district_code' => $selectedDistrict]) }}" target="_blank"
                                        class="inline-flex items-center gap-1.5 px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold rounded-lg shadow-sm transition-colors focus:ring-2 focus:ring-amber-500 focus:outline-none">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                        View Document (Central)
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-10 text-center text-gray-500 dark:text-gray-400">
                                <div class="flex flex-col items-center justify-center space-y-2">
                                    @if(empty($selectedDistrict))
                                        <svg class="w-8 h-8 text-amber-500 animate-bounce" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 15l-2 5L9 9l11 4-5 2zm0 0l5 5M7.188 2.239l.777 2.897M5.136 7.965l-2.898-.777M13.95 4.05l-2.122 2.122m-5.657 5.656l-2.12 2.122" />
                                        </svg>
                                        <span class="font-medium text-amber-600 dark:text-amber-400">Please select a district to view documents / অনুগ্রহ করে জেলা নির্বাচন করুন।</span>
                                    @else
                                        <svg class="w-8 h-8 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0a2 2 0 01-2 2H6a2 2 0 01-2-2m16 0V9a2 2 0 00-2-2M5 13V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                                        </svg>
                                        <span class="font-medium">No revert documents found on the central server for this district.</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

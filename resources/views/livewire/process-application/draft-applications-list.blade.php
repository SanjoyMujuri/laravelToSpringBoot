<div class="w-full space-y-6 relative">
    <!-- Full Page Loader -->
    <x-full-page-loader />

    <!-- Header Card -->
    <div
        class="bg-white dark:bg-gray-800 shadow-sm border border-gray-100 dark:border-gray-700 rounded-2xl p-5 flex items-center justify-between">
        <div class="flex items-center space-x-3">
            <style>
                @media (max-width: 767px) {
                    .mobile-card-table thead { display: none; }
                    .mobile-card-table, .mobile-card-table tbody, .mobile-card-table tr, .mobile-card-table td { display: block; width: 100%; }
                    .mobile-card-table tr { margin-bottom: 1rem; background-color: #fff; border-radius: 0.75rem; border: 1px solid #ffedd5; overflow: hidden; box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05); }
                    .mobile-card-table td { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #fff7ed; padding: 0.75rem 1rem !important; text-align: right; }
                    .mobile-card-table td > div { text-align: right; }
                    .mobile-card-table td > div.flex { justify-content: flex-end; }
                    .mobile-label { display: block; font-size: 10px; font-weight: bold; color: #6b7280; text-transform: uppercase; letter-spacing: 0.05em; }
                    .dark .mobile-card-table tr { background-color: #1f2937; border-color: #374151; }
                    .dark .mobile-card-table td { border-color: #111827; }
                    .dark .mobile-label { color: #9ca3af; }
                }
                @media (min-width: 768px) {
                    .mobile-label { display: none; }
                }
            </style>
            <div class="p-2 bg-amber-50 dark:bg-amber-950/40 rounded-lg">
                <svg class="w-6 h-6 text-amber-700 dark:text-amber-400" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
            </div>
            <div>
                <h1 class="text-xl font-bold text-gray-900 dark:text-white">
                    Draft Applications
                </h1>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5 font-medium">
                    {{ config('jblbConf.headLine') }} Scheme / অন্নপূর্ণা যোজনা খসড়া তালিকা
                </p>
            </div>
        </div>
        <x-form.back-button :url="route('dashboard')" />
    </div>

    <!-- Filter Component -->
    <livewire:filter-lgd-master :button_show="1" />

    <!-- Table Card -->
    <div
        class="bg-white dark:bg-gray-800 shadow-sm border border-amber-100/60 dark:border-gray-700 rounded-xl overflow-hidden">
        <!-- Integrated Header & Toolbar -->
        <div class="px-6 py-4 border-b border-gray-150 dark:border-gray-750 bg-amber-50/20 dark:bg-gray-900/20">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <!-- Search Input Component -->
                <div class="group/search flex items-center w-full md:w-96 rounded-full border border-orange-200 bg-white dark:bg-gray-900 shadow-sm hover:shadow-md hover:border-amber-300 dark:hover:border-amber-700 focus-within:border-amber-400 dark:focus-within:border-amber-500 focus-within:shadow-md outline-none transition-all duration-300"
                    x-data="{
                        localSearch: '{{ str_replace('\'', '\\\\\'', $search) }}',
                        checkSearch() {
                            let input = this.localSearch.trim();
                            if (input === '') {
                                $dispatch('showloader');
                                $wire.call('doSearch', input);
                            } else if (isNaN(input)) {
                                if (input.length >= 3) {
                                    $dispatch('showloader');
                                    $wire.call('doSearch', input);
                                }
                            } else {
                                if (input.length === 9 || input.length === 10 || input.length === 12) {
                                    $dispatch('showloader');
                                    $wire.call('doSearch', input);
                                }
                            }
                        }
                    }">
                    {{-- Left Icon --}}
                    <div class="pl-4 flex items-center pointer-events-none shrink-0">
                        <svg class="h-4 w-4 text-amber-400 dark:text-amber-500 group-focus-within/search:text-amber-500 transition-colors duration-300"
                            fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                    {{-- Input --}}
                    <input x-model="localSearch" @keydown.enter="checkSearch" type="text"
                        class="flex-grow min-w-0 px-3 py-2 text-sm bg-transparent text-gray-800 dark:text-white placeholder-gray-400 border-0 focus:ring-0 focus:outline-none outline-none"
                        placeholder="Search App ID, Name, Aadhaar, Mobile..." />
                    {{-- Search Button --}}
                    <div class="pr-1.5 shrink-0">
                        <button @click="checkSearch"
                            class="relative overflow-hidden flex items-center gap-1.5 px-4 py-1.5 bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-400 hover:to-orange-400 text-white text-xs font-bold tracking-wide rounded-full shadow-md hover:shadow-amber-400/40 active:scale-95 focus:outline-none transition-all duration-300 whitespace-nowrap">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                            <span class="relative z-10">Search</span>
                            {{-- Shimmer --}}
                            <span
                                class="absolute inset-0 -translate-x-full bg-gradient-to-r from-transparent via-white/30 to-transparent group-hover/search:translate-x-full transition-transform duration-700 ease-in-out rounded-full"></span>
                        </button>
                    </div>
                </div>

                <!-- Rows Per Page & Showing Counts -->
                <div class="flex flex-wrap items-center gap-4 text-sm text-gray-600 dark:text-gray-300">
                    <div class="flex items-center gap-2">
                        <span class="font-medium text-gray-500 dark:text-gray-400 text-xs">Rows per page:</span>
                        <div class="relative inline-block">
                            <select wire:model.live="perPage"
                                class="appearance-none pl-3 pr-8 py-1.5 text-xs font-semibold bg-white dark:bg-gray-900 border border-orange-200 dark:border-gray-700 rounded-lg text-gray-700 dark:text-gray-200 focus:ring-2 focus:ring-amber-500 focus:border-amber-500 focus:outline-none transition duration-150 cursor-pointer shadow-sm">
                                @foreach ([10, 15, 25, 50, 100] as $n)
                                    <option value="{{ $n }}">{{ $n }}</option>
                                @endforeach
                            </select>
                            <!-- Custom dropdown arrow SVG -->
                            <div
                                class="absolute inset-y-0 right-0 flex items-center pr-2.5 pointer-events-none text-amber-600 dark:text-amber-500">
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                        d="M19 9l-7 7-7-7" />
                                </svg>
                            </div>
                        </div>
                    </div>

                    <div class="h-4 w-[1px] bg-orange-200 dark:bg-gray-700 hidden sm:block"></div>

                    <div
                        class="bg-amber-50/80 dark:bg-amber-950/40 text-amber-800 dark:text-amber-300 px-3 py-1.5 rounded-lg text-xs font-semibold border border-orange-200/50 dark:border-orange-900/50 shadow-sm flex items-center gap-1.5">
                        <span class="w-1.5 h-1.5 bg-amber-500 dark:bg-amber-400 rounded-full"></span>
                        Showing <span>{{ $drafts->firstItem() ?? 0 }}</span>–<span>{{ $drafts->lastItem() ?? 0 }}</span>
                        of <span
                            class="text-amber-900 dark:text-amber-200 font-bold">{{ number_format($drafts->total()) }}</span>
                        drafts
                    </div>
                </div>
            </div>
        </div>

        <div class="overflow-x-auto w-full">
            <table class="min-w-full text-sm divide-y divide-orange-100 dark:divide-gray-700 mobile-card-table">
                <thead class="text-white uppercase text-[10px] tracking-wider font-bold">
                    <tr class="bg-[#9a3412] dark:bg-amber-900">
                        <th class="px-6 py-4 text-left bg-[#9a3412] dark:bg-amber-900 text-white font-bold">Head of
                            Family</th>
                        <th class="px-6 py-4 text-left bg-[#9a3412] dark:bg-amber-900 text-white font-bold">Aadhaar No
                        </th>
                        <th class="px-6 py-4 text-left bg-[#9a3412] dark:bg-amber-900 text-white font-bold">Mobile No
                        </th>
                        <th class="px-6 py-4 text-left bg-[#9a3412] dark:bg-amber-900 text-white font-bold">Location
                        </th>
                        <th class="px-6 py-4 text-left bg-[#9a3412] dark:bg-amber-900 text-white font-bold">Saved Date
                        </th>
                        <th class="px-6 py-4 text-center bg-[#9a3412] dark:bg-amber-900 text-white font-bold">Actions
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-orange-100/60 dark:divide-gray-750 bg-white dark:bg-gray-800">
                    @forelse ($drafts as $draft)
                        <tr class="hover:bg-amber-50/30 dark:hover:bg-gray-750/30 transition-colors duration-150">
                            <td class="px-6 py-4 text-gray-800 dark:text-gray-200 font-medium">
                                <span class="mobile-label">Head of Family</span>
                                <span>{{ $draft->hof_name }}</span>
                            </td>                          
                             <td class="px-6 py-4 text-gray-700 dark:text-gray-300 font-mono text-xs">
                                <span class="mobile-label">Aadhaar No</span>
                                <span>{{ $draft->hof_aadhaar ? 'XXXX - XXXX - ' . substr($draft->hof_aadhaar, -4) : 'N/A' }}</span>
                            </td>
                            <td class="px-6 py-4 text-gray-700 dark:text-gray-300 font-mono text-xs">
                                <span class="mobile-label">Mobile No</span>
                                <span>{{ $draft->contact_no ?: 'N/A' }}</span>
                            </td>
                            <td class="px-6 py-4 text-gray-600 dark:text-gray-400 text-xs">
                                <span class="mobile-label">Location</span>
                                <div>
                                    <div class="font-semibold text-gray-800 dark:text-gray-200">
                                        {{ $districtsMap[$draft->lgd_district_code] ?? 'N/A' }}
                                    </div>
                                    <div class="text-[11px] text-gray-500 dark:text-gray-400">
                                        {{ $blocksMap[$draft->lgd_block_mc_code] ?? 'N/A' }} -
                                        {{ $gpsMap[$draft->lgd_gp_ward_code] ?? 'N/A' }}
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-gray-600 dark:text-gray-400 text-xs">
                                <span class="mobile-label">Saved Date</span>
                                <span>{{ \Carbon\Carbon::parse($draft->created_at)->format('d M Y, h:i A') }}</span>
                            </td>
                            <td class="px-6 py-4 text-center space-x-2 whitespace-nowrap">
                                <span class="mobile-label" style="text-align: left;">Actions</span>
                                <button wire:click="editDraft('{{ $draft->family_id }}', '{{ $draft->created_by_dist_code }}')" x-on:click="$dispatch('showloader')"
                                    class="inline-flex items-center px-3 py-1.5 bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold rounded-lg shadow-sm transition duration-150">
                                    <svg class="w-3.5 h-3.5 mr-1" fill="none" viewBox="0 0 24 24"
                                        stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                            d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                    </svg>
                                    Edit Form
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
                                <div class="flex flex-col items-center justify-center space-y-2">
                                    <svg class="h-12 w-12 text-gray-300 dark:text-gray-600" fill="none"
                                        viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                            d="M9 13h6m-3-3v6m-9 1V4a2 2 0 012-2h6l2 2h6a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z" />
                                    </svg>
                                    <span class="font-medium text-sm text-gray-400">No draft applications found.</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <!-- Pagination Links Centered at Bottom -->
        @if ($drafts->hasPages())
            <div
                class="px-6 py-4 border-t border-gray-150 dark:border-gray-750 bg-gray-50/50 dark:bg-gray-900/30 flex justify-center">
                <div class="text-xs">
                    {{ $drafts->links('vendor.livewire.simple') }}
                </div>
            </div>
        @endif
    </div>

    {{-- Delete Confirmation Modal --}}
    @if ($showDeleteModal)
        <!-- Backdrop -->
        <div class="fixed inset-0 transition-opacity backdrop-blur-xs"
            style="background-color: rgba(0,0,0,0.5); z-index: 40;" wire:click="cancelDelete"></div>

        <!-- Modal Wrapper -->
        <div class="fixed inset-0 flex items-center justify-center p-4 overflow-y-auto" style="z-index: 50;">
            <!-- Modal Panel -->
            <div
                class="relative bg-white dark:bg-gray-800 rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all max-w-md w-full border border-orange-200 dark:border-gray-700">

                {{-- Header Ribbon --}}
                <div
                    class="px-6 py-4 flex items-center justify-between border-b border-orange-100 dark:border-gray-750 bg-orange-50/50 dark:bg-gray-900/40">
                    <h3 class="text-sm font-bold text-[#9a3412] dark:text-amber-400 flex items-center gap-2">
                        <svg class="w-5 h-5 text-amber-600 dark:text-amber-500 animate-bounce" fill="none"
                            stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                        Confirm Delete | মুছে ফেলার নিশ্চিতকরণ
                    </h3>
                    <button type="button" wire:click="cancelDelete"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                {{-- Modal Body --}}
                <div class="px-6 py-6 bg-white dark:bg-gray-800 space-y-3">
                    <p class="text-sm text-gray-700 dark:text-gray-250 font-semibold leading-relaxed">
                        Are you sure you want to delete the draft application of <span
                            class="text-[#9a3412] dark:text-amber-400 font-bold">"{{ $deletingHofName }}"</span>?
                    </p>
                    <p
                        class="text-xs text-gray-500 dark:text-gray-400 leading-relaxed bg-amber-50/50 dark:bg-amber-950/20 p-3 rounded-lg border border-amber-100/50 dark:border-amber-900/30">
                        আপনি কি নিশ্চিত যে আপনি <span
                            class="font-semibold text-amber-900 dark:text-amber-300">"{{ $deletingHofName }}"</span>-এর
                        খসড়া আবেদনটি মুছে ফেলতে চান? একবার মুছে ফেললে এই তথ্য আর পুনরুদ্ধার করা যাবে না।
                    </p>
                </div>

                {{-- Footer Buttons --}}
                <div
                    class="px-6 py-4 bg-orange-50/20 dark:bg-gray-900/20 border-t border-orange-100 dark:border-gray-750 flex justify-end gap-3">
                    <button type="button" wire:click="cancelDelete"
                        class="px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 text-xs font-bold rounded-lg shadow-sm transition duration-150">
                        Cancel / বাতিল
                    </button>
                    <button type="button" wire:click="deleteDraft"
                        class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white text-xs font-bold rounded-lg shadow-sm transition duration-150 flex items-center gap-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                        Yes, Delete / হ্যাঁ, মুছুন
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>

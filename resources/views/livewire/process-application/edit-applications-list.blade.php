<div class="w-full space-y-6 relative">
    <!-- Full Page Loader -->
    <x-full-page-loader wire:target="search, createModeFilter, perPage, gotoPage, nextPage, previousPage" />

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
                        d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                </svg>
            </div>
            <div>
                <h1 class="text-xl font-bold text-gray-900 dark:text-white">
                    Edit Applications
                </h1>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5 font-medium">
                    {{ config('jblbConf.headLine') }} Scheme / অন্নপূর্ণা যোজনা সম্পাদনা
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
                <div class="flex flex-col md:flex-row gap-4 w-full md:w-auto">
                    <!-- Type Dropdown -->
                    <div class="relative w-full md:w-48">
                        <select wire:model.live="createModeFilter"
                            class="appearance-none block w-full pl-3 pr-8 py-2 border border-orange-200 dark:border-gray-700 rounded-lg text-sm bg-white dark:bg-gray-900 text-gray-700 dark:text-gray-200 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-amber-500 transition-all duration-150 shadow-sm cursor-pointer">
                            <option value="">All Types</option>
                            <option value="O">Office</option>
                            <option value="C">Citizen</option>
                        </select>
                        <div
                            class="absolute inset-y-0 right-0 flex items-center pr-2.5 pointer-events-none text-amber-600 dark:text-amber-500">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M19 9l-7 7-7-7" />
                            </svg>
                        </div>
                    </div>

                    <!-- Search Input -->
                    <div class="relative w-full md:w-96">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <svg class="h-4 w-4 text-amber-600 dark:text-amber-400" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </div>
                        <div x-data="{
                            localSearch: '{{ str_replace('\'', '\\\'', $search) }}',
                            checkSearch() {
                                let input = this.localSearch.trim();
                                if (input === '') {
                                    $wire.set('search', input);
                                } else if (isNaN(input)) {
                                    if (input.length >= 3) {
                                        $wire.set('search', input);
                                    }
                                } else {
                                    if (input.length === 10 || input.length === 12) {
                                        $wire.set('search', input);
                                    }
                                }
                            }
                        }">
                            <input x-model="localSearch" @input.debounce.300ms="checkSearch" type="text"
                                class="block w-full pl-9 pr-3 py-2 border border-orange-200 dark:border-gray-700 rounded-lg text-sm bg-white dark:bg-gray-900 dark:text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-amber-500 transition-all duration-150 shadow-sm"
                                placeholder="Search by Name, Aadhaar or Mobile..." />
                        </div>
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
                        Showing
                        <span>{{ $applications->firstItem() ?? 0 }}</span>–<span>{{ $applications->lastItem() ?? 0 }}</span>
                        of <span
                            class="text-amber-900 dark:text-amber-200 font-bold">{{ number_format($applications->total()) }}</span>
                        applications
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
                        <th class="px-6 py-4 text-left bg-[#9a3412] dark:bg-amber-900 text-white font-bold">Mode
                        </th>
                        <th class="px-6 py-4 text-left bg-[#9a3412] dark:bg-amber-900 text-white font-bold">Status
                        </th>
                        <th class="px-6 py-4 text-center bg-[#9a3412] dark:bg-amber-900 text-white font-bold">Actions
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-orange-100/60 dark:divide-gray-750 bg-white dark:bg-gray-800">
                    @forelse ($applications as $app)
                        <tr class="hover:bg-amber-50/30 dark:hover:bg-gray-750/30 transition-colors duration-150">
                            <td class="px-6 py-4 text-gray-800 dark:text-gray-200 font-medium">
                                <span class="mobile-label">Head of Family</span>
                                <span>{{ $app->hof_name }}</span>
                            </td>
                            <td class="px-6 py-4 text-gray-700 dark:text-gray-300 font-mono text-xs">
                                <span class="mobile-label">Aadhaar No</span>
                                <span>{{ $app->hof_aadhaar ? 'XXXX - XXXX - ' . substr($app->hof_aadhaar, -4) : 'N/A' }}</span>
                            </td>
                            <td class="px-6 py-4 text-gray-700 dark:text-gray-300 font-mono text-xs">
                                <span class="mobile-label">Mobile No</span>
                                <span>{{ $app->contact_no ?: 'N/A' }}</span>
                            </td>
                            <td class="px-6 py-4 text-gray-600 dark:text-gray-400 text-xs">
                                <span class="mobile-label">Location</span>
                                <div>
                                    <div class="font-semibold text-gray-800 dark:text-gray-200">
                                        {{ $districtsMap[$app->lgd_district_code] ?? 'N/A' }}
                                    </div>
                                    <div class="text-[11px] text-gray-500 dark:text-gray-400">
                                        {{ $blocksMap[$app->lgd_block_mc_code] ?? 'N/A' }} -
                                        {{ $gpsMap[$app->lgd_gp_ward_code] ?? 'N/A' }}
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-gray-600 dark:text-gray-400 text-xs">
                                <span class="mobile-label">Mode</span>
                                @if (strtoupper($app->create_mode) === 'O')
                                    <span
                                        class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 uppercase tracking-wider">Office</span>
                                @elseif(strtoupper($app->create_mode) === 'C')
                                    <span
                                        class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-indigo-100 text-indigo-800 dark:bg-indigo-900/50 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800 uppercase tracking-wider">Citizen</span>
                                @else
                                    <span
                                        class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300 border border-gray-200 dark:border-gray-600 uppercase tracking-wider">N/A</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-gray-600 dark:text-gray-400 text-xs">
                                <span class="mobile-label">Status</span>
                                <span
                                    class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800 dark:bg-blue-900/50 dark:text-blue-300 border border-blue-200 dark:border-blue-800 uppercase tracking-wider">
                                    {{ $app->application_status }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-center space-x-2 whitespace-nowrap">
                                <span class="mobile-label" style="text-align: left;">Actions</span>
                                <button wire:click="edit('{{ $app->family_id }}')" x-on:click="$dispatch('showloader')"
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
                            <td colspan="7" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
                                <div class="flex flex-col items-center justify-center space-y-2">
                                    <svg class="h-12 w-12 text-gray-300 dark:text-gray-600" fill="none"
                                        viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                            d="M9 13h6m-3-3v6m-9 1V4a2 2 0 012-2h6l2 2h6a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z" />
                                    </svg>
                                    <span class="font-medium text-sm text-gray-400">No applications found.</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <!-- Pagination Links Centered at Bottom -->
        @if ($applications->hasPages())
            <div
                class="px-6 py-4 border-t border-gray-150 dark:border-gray-750 bg-gray-50/50 dark:bg-gray-900/30 flex justify-center">
                <div class="text-xs">
                    {{ $applications->links('vendor.livewire.simple') }}
                </div>
            </div>
        @endif
    </div>
</div>

<div class="w-full space-y-6 relative">
    <!-- Full Page Loader -->
    <x-full-page-loader wire:target="search, createMode, perPage, toggleFamilyMembers, openProcessModal, downloadApplication, processAction, executeProcess, gotoPage, nextPage, previousPage" />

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
                    Enquiry Applications
                </h1>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5 font-medium">
                    {{ config('jblbConf.headLine') }} Scheme / অন্নপূর্ণা যোজনা ইনকোয়ারি তালিকা
                </p>

            </div>
        </div>
        <x-form.back-button :url="route('dashboard')" />
    </div>
    <!-- Table Card -->
    <div
        class="bg-white dark:bg-gray-800 shadow-sm border border-amber-100/60 dark:border-gray-700 rounded-xl overflow-hidden">
        <!-- Integrated Header & Toolbar -->
        <div class="px-6 py-4 border-b border-gray-150 dark:border-gray-750 bg-amber-50/20 dark:bg-gray-900/20">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <!-- Search Input -->
                {{-- Search Input Group --}}
                <div class="group/search flex items-center w-full md:w-96 rounded-full border border-orange-200 bg-white dark:bg-gray-900 shadow-sm hover:shadow-md hover:border-amber-300 dark:hover:border-amber-700 focus-within:border-amber-400 dark:focus-within:border-amber-500 focus-within:shadow-md outline-none transition-all duration-300"
                    x-data="{
                        localSearch: '{{ str_replace('\'', '\\\\\'', $search) }}',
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
                    {{-- Left Icon --}}
                    <div class="pl-4 flex items-center pointer-events-none shrink-0">
                        <svg class="h-4 w-4 text-amber-400 dark:text-amber-500 group-focus-within/search:text-amber-500 transition-colors duration-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                    {{-- Input --}}
                    <input x-model="localSearch" @keydown.enter="checkSearch" type="text"
                        class="flex-grow min-w-0 px-3 py-2 text-sm bg-transparent text-gray-800 dark:text-white placeholder-gray-400 border-0 focus:ring-0 focus:outline-none outline-none"
                        placeholder="Search Name, Aadhaar, Mobile..." />
                    {{-- Search Button --}}
                    <div class="pr-1.5 shrink-0">
                        <button @click="checkSearch" class="relative overflow-hidden flex items-center gap-1.5 px-4 py-1.5 bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-400 hover:to-orange-400 text-white text-xs font-bold tracking-wide rounded-full shadow-md hover:shadow-amber-400/40 active:scale-95 focus:outline-none transition-all duration-300 whitespace-nowrap">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                            <span class="relative z-10">Search</span>
                            {{-- Shimmer --}}
                            <span class="absolute inset-0 -translate-x-full bg-gradient-to-r from-transparent via-white/30 to-transparent group-hover/search:translate-x-full transition-transform duration-700 ease-in-out rounded-full"></span>
                        </button>
                    </div>
                </div>

                <!-- Rows Per Page & Showing Counts -->
                <div class="flex flex-wrap items-center gap-4 text-sm text-gray-600 dark:text-gray-300">
                    <div class="flex items-center gap-2">
                        <span class="font-medium text-gray-500 dark:text-gray-400 text-xs">Application Type:</span>
                        <div class="relative inline-block">
                            <select wire:model.live="createMode"
                                class="appearance-none pl-3 pr-8 py-1.5 text-xs font-semibold bg-white dark:bg-gray-900 border border-orange-200 dark:border-gray-700 rounded-lg text-gray-700 dark:text-gray-200 focus:ring-2 focus:ring-amber-500 focus:border-amber-500 focus:outline-none transition duration-150 cursor-pointer shadow-sm">
                                <option value="under_enquiry">Under Enquiry</option>
                                <option value="o">Office (O)</option>
                                {{-- <option value="c">Citizen (C)</option>
                                <option value="ay">Disbursed AY in June2026 (Any Member)</option> --}}
                            </select>
                            <div
                                class="absolute inset-y-0 right-0 flex items-center pr-2.5 pointer-events-none text-amber-600 dark:text-amber-500">
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                        d="M19 9l-7 7-7-7" />
                                </svg>
                            </div>
                        </div>
                    </div>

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
                        class="bg-amber-50/80 dark:bg-amber-950/40 text-amber-800 dark:text-amber-300 px-3 py-1.5 rounded-lg text-xs font-semibold border border-orange-200/50 dark:border-orange-900/50 shadow-sm flex items-center gap-1.5 shrink-0">
                        <span class="w-1.5 h-1.5 bg-amber-500 dark:bg-amber-400 rounded-full"></span>
                        Showing
                        <span>{{ $submissions->firstItem() ?? 0 }}</span>–<span>{{ $submissions->lastItem() ?? 0 }}</span>
                        of <span
                            class="text-amber-900 dark:text-amber-200 font-bold">{{ number_format($submissions->total()) }}</span>
                        applications
                    </div>
                </div>
            </div>
        </div>

        <div class="overflow-x-auto w-full">
            <table class="min-w-full text-sm divide-y divide-orange-100 dark:divide-gray-750 mobile-card-table">
                <thead class="text-white uppercase text-[10px] tracking-wider font-bold">
                    <tr class="bg-[#9a3412] dark:bg-amber-900">
                        <th
                            class="px-6 py-4 text-left bg-[#9a3412] dark:bg-amber-900 text-white font-bold whitespace-nowrap">
                            Head of Family</th>
                        <th
                            class="px-6 py-4 text-left bg-[#9a3412] dark:bg-amber-900 text-white font-bold whitespace-nowrap">
                            Aadhaar No</th>
                        <th
                            class="px-6 py-4 text-left bg-[#9a3412] dark:bg-amber-900 text-white font-bold whitespace-nowrap">
                            Mobile No</th>
                        <th
                            class="px-6 py-4 text-left bg-[#9a3412] dark:bg-amber-900 text-white font-bold whitespace-nowrap">
                            Location</th>
                        <th
                            class="px-6 py-4 text-left bg-[#9a3412] dark:bg-amber-900 text-white font-bold whitespace-nowrap">
                            Created Mode</th>
                        <th
                            class="px-6 py-4 text-left bg-[#9a3412] dark:bg-amber-900 text-white font-bold whitespace-nowrap">
                            Submission Date</th>
                        <th
                            class="px-6 py-4 text-center bg-[#9a3412] dark:bg-amber-900 text-white font-bold whitespace-nowrap">
                            Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-orange-100/60 dark:divide-gray-750 bg-white dark:bg-gray-800">
                    @forelse ($submissions as $sub)
                        <tr class="hover:bg-amber-50/30 dark:hover:bg-gray-750/30 transition-colors duration-150">
                            <td class="px-6 py-4 text-gray-800 dark:text-gray-200 font-medium whitespace-nowrap">
                                <span class="mobile-label">Head of Family</span>
                                <div class="flex items-center gap-3">
                                    <div wire:click="toggleFamilyMembers('{{ $sub->family_id }}', '{{ $sub->lgd_district_code }}', '{{ $sub->lgd_block_mc_code }}', '{{ $sub->lgd_gp_ward_code }}')"
                                        class="cursor-pointer flex-shrink-0 w-8 h-8 rounded-full bg-orange-50 dark:bg-gray-700 flex items-center justify-center text-orange-500 dark:text-orange-400 border border-orange-100 dark:border-gray-600 transition-all duration-200 {{ $expandedFamilyId === (string) $sub->family_id ? 'rotate-90 bg-orange-100 shadow-sm dark:bg-gray-600' : 'hover:bg-orange-100 dark:hover:bg-gray-600' }}">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                                d="M9 5l7 7-7 7" />
                                        </svg>
                                    </div>
                                    <div>
                                        <div class="font-bold">{{ $sub->hof_name }}</div>
                                        <div class="text-[10px] text-gray-450 dark:text-gray-400 mt-0.5">ID:
                                            {{ $sub->application_id }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-gray-700 dark:text-gray-300 font-mono text-xs whitespace-nowrap">
                                <span class="mobile-label">Aadhaar No</span>
                                <span>{{ $sub->hof_aadhaar ? 'XXXX - XXXX - ' . substr($sub->hof_aadhaar, -4) : 'N/A' }}</span>
                            </td>
                            <td class="px-6 py-4 text-gray-700 dark:text-gray-300 font-mono text-xs whitespace-nowrap">
                                <span class="mobile-label">Mobile No</span>
                                <span>{{ $sub->contact_no ?: 'N/A' }}</span>
                            </td>
                            <td class="px-6 py-4 text-gray-600 dark:text-gray-400 text-xs whitespace-nowrap">
                                <span class="mobile-label">Location</span>
                                <div>
                                    <div class="font-semibold text-gray-800 dark:text-gray-200">
                                        {{ $districtsMap[$sub->lgd_district_code] ?? 'N/A' }}</div>
                                    <div class="text-[11px] text-gray-500 dark:text-gray-400">
                                        {{ $blocksMap[$sub->lgd_block_mc_code] ?? 'N/A' }} -
                                        {{ $gpsMap[$sub->lgd_gp_ward_code] ?? 'N/A' }}</div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="mobile-label">Created Mode</span>
                                @if(strtoupper($sub->create_mode ?? '') === 'O')
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-md text-[11px] font-bold bg-blue-50 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300 border border-blue-200 dark:border-blue-800/50 shadow-sm">
                                        Office
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-md text-[11px] font-bold bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/50 shadow-sm">
                                        Citizen
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-gray-600 dark:text-gray-400 text-xs whitespace-nowrap">
                                <span class="mobile-label">Submission Date</span>
                                <span>{{ \Carbon\Carbon::parse($sub->updated_at ?? $sub->created_at)->format('d M Y, h:i A') }}</span>
                            </td>
                            <td class="px-6 py-4 text-center flex items-center justify-center gap-2 whitespace-nowrap">
                                <span class="mobile-label" style="text-align: left;">Action</span>
                                <button wire:click.stop="openProcessModal('{{ $sub->family_id }}', '{{ $sub->lgd_district_code }}', '{{ addslashes($sub->hof_name) }}', '{{ $sub->application_id }}', '{{ $sub->hof_aadhaar }}', '{{ $sub->contact_no }}', '{{ $sub->lgd_block_mc_code }}', '{{ $sub->lgd_gp_ward_code }}')"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-lg shadow-sm transition-colors focus:ring-2 focus:ring-blue-500 focus:outline-none">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                                    </svg>
                                    Process
                                </button>
                                @if(\App\Helpers\WorkFlowPermissionHelper::canDownloadApplication())
                                <button wire:click.stop="openPreviewModal('{{ $sub->family_id }}', '{{ $sub->lgd_district_code }}')" wire:loading.attr="disabled" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-amber-700 hover:bg-amber-800 text-white text-xs font-semibold rounded-lg shadow-sm transition-colors focus:ring-2 focus:ring-amber-500 focus:outline-none disabled:opacity-75">
                                    <svg wire:loading.remove wire:target="openPreviewModal('{{ $sub->family_id }}', '{{ $sub->lgd_district_code }}')" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                    <svg wire:loading wire:target="openPreviewModal('{{ $sub->family_id }}', '{{ $sub->lgd_district_code }}')" class="animate-spin w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                    </svg>
                                    <span wire:loading.remove wire:target="openPreviewModal('{{ $sub->family_id }}', '{{ $sub->lgd_district_code }}')">Preview</span>
                                    <span wire:loading wire:target="openPreviewModal('{{ $sub->family_id }}', '{{ $sub->lgd_district_code }}')">Loading...</span>
                                </button>
                                @endif
                            </td>
                        </tr>
                        @if ($expandedFamilyId === (string) $sub->family_id)
                            <tr class="bg-amber-50/10 dark:bg-gray-900/40">
                                <td colspan="8"
                                    class="px-6 py-4 border-b border-orange-100/60 dark:border-gray-750">
                                    <div class="pl-6 border-l-2 border-amber-300 dark:border-amber-700 ml-2">
                                        <h4
                                            class="text-xs font-bold text-gray-700 dark:text-gray-300 mb-3 uppercase tracking-wider flex items-center gap-2">
                                            <svg class="w-4 h-4 text-amber-600" fill="none" viewBox="0 0 24 24"
                                                stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                                            </svg>
                                            Family Members
                                        </h4>
                                        @if (count($familyMembers) > 0)
                                            <div
                                                class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 w-full">
                                                <table
                                                    class="min-w-full text-xs text-left text-gray-600 dark:text-gray-400 mobile-card-table">
                                                    <thead
                                                        class="bg-gray-50 dark:bg-gray-900/50 text-gray-700 dark:text-gray-300 border-b border-gray-200 dark:border-gray-700">
                                                        <tr>
                                                            <th class="py-2.5 px-4 font-semibold">Name</th>
                                                            <th class="py-2.5 px-4 font-semibold">Relation</th>
                                                            <th class="py-2.5 px-4 font-semibold">Aadhaar</th>
                                                            <th class="py-2.5 px-4 font-semibold">Mobile</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody class="divide-y divide-gray-100 dark:divide-gray-750">
                                                        @foreach ($familyMembers as $member)
                                                            <tr
                                                                class="hover:bg-gray-50 dark:hover:bg-gray-800/80 transition-colors">
                                                                <td
                                                                    class="py-2.5 px-4 font-medium text-gray-800 dark:text-gray-200">
                                                                    <span class="mobile-label">Name</span>
                                                                    <span>{{ $member['member_name'] ?? 'N/A' }}</span></td>
                                                                <td class="py-2.5 px-4">
                                                                    <span class="mobile-label">Relation</span>
                                                                    <span
                                                                        class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-medium bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300">
                                                                        {{ $member['relation_with_head_of_family'] ?? 'N/A' }}
                                                                    </span>
                                                                </td>
                                                                <td class="py-2.5 px-4 font-mono">
                                                                    <span class="mobile-label">Aadhaar</span>
                                                                    <span>{{ !empty($member['aadhaar_no']) ? 'XXXX - XXXX - ' . substr($member['aadhaar_no'], -4) : 'N/A' }}</span>
                                                                </td>
                                                                <td class="py-2.5 px-4 font-mono">
                                                                    <span class="mobile-label">Mobile</span>
                                                                    <span>{{ !empty($member['mobile_no']) ? $member['mobile_no'] : 'N/A' }}</span>
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        @else
                                            <div
                                                class="flex items-center gap-2 text-sm text-amber-600 dark:text-amber-500 bg-amber-50 dark:bg-amber-900/20 p-3 rounded-lg border border-amber-100 dark:border-amber-900/30">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                                                    stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                </svg>
                                                No other family members associated with this application.
                                            </div>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
                                <div class="flex flex-col items-center justify-center space-y-2">
                                    <svg class="h-12 w-12 text-gray-300 dark:text-gray-600" fill="none"
                                        viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                            d="M9 13h6m-3-3v6m-9 1V4a2 2 0 012-2h6l2 2h6a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z" />
                                    </svg>
                                    <span class="font-medium text-sm text-gray-400">No submitted applications
                                        found.</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <!-- Pagination Links Centered at Bottom -->
        @if ($submissions->hasPages())
            <div
                class="px-6 py-4 border-t border-gray-150 dark:border-gray-750 bg-gray-50/50 dark:bg-gray-900/30 flex justify-center">
                <div class="text-xs">
                    {{ $submissions->links('vendor.livewire.simple') }}
                </div>
            </div>
        @endif
    </div>

    <!-- Process Modal -->
    <x-modal wire:model="processModalOpen" maxWidth="2xl">
        <x-slot name="title">
            <!-- Premium Header Region -->
            <div class="px-6 py-8 bg-gradient-to-br from-blue-700 to-indigo-900 relative overflow-hidden">
                <!-- Background Pattern overlay -->
                <div class="absolute inset-0 opacity-10"
                    style="background-image: url('data:image/svg+xml,%3Csvg width=\'20\' height=\'20\' viewBox=\'0 0 20 20\' xmlns=\'http://www.w3.org/2000/svg\'%3E%3Cg fill=\'%23ffffff\' fill-opacity=\'1\' fill-rule=\'evenodd\'%3E%3Ccircle cx=\'3\' cy=\'3\' r=\'3\'/%3E%3Ccircle cx=\'13\' cy=\'13\' r=\'3\'/%3E%3C/g%3E%3C/svg%3E');">
                </div>
                <!-- Decorative Circles -->
                <div class="absolute -top-10 -right-10 w-40 h-40 bg-white opacity-10 rounded-full blur-2xl"></div>
                <div class="absolute -bottom-10 -left-10 w-32 h-32 bg-blue-400 opacity-20 rounded-full blur-xl"></div>

                <div class="relative z-10 flex items-start gap-4">
                    <div class="p-3 bg-white/10 rounded-xl backdrop-blur-md shadow-inner border border-white/20">
                        <svg class="w-8 h-8 text-blue-100" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-2xl font-bold text-white tracking-tight drop-shadow-md">Process Application</h3>
                        <p class="text-blue-100 text-sm mt-1.5 font-medium opacity-90 max-w-sm">
                            Choose an action to proceed with this application.
                        </p>
                    </div>
                </div>
            </div>
        </x-slot>

        <x-slot name="body">
            <div class="space-y-6 px-2 sm:px-4 pb-2">
                <!-- Premium Applicant Details Card -->
                @if(!empty($processFamilyId))
                <div class="bg-gradient-to-br from-white to-orange-50/10 dark:from-slate-900 dark:to-slate-950 border border-orange-100/60 dark:border-gray-850 rounded-2xl p-5 sm:p-6 shadow-sm shadow-orange-500/5 relative overflow-hidden transition-all duration-300">
                    <!-- Top orange accent glow line -->
                    <div class="absolute top-0 left-0 right-0 h-[2px] bg-gradient-to-r from-transparent via-orange-400 to-transparent"></div>
                    
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 relative z-10">
                        <!-- Left Part: HOF Profile Details -->
                        <div class="flex items-center gap-4">
                            <!-- Avatar with Gradient -->
                            <div class="w-10 h-10 rounded-2xl bg-gradient-to-br from-orange-500 to-amber-600 text-white flex items-center justify-center font-extrabold text-xl shadow-md shadow-orange-500/20 shrink-0">
                                {{ substr($processHofName, 0, 1) }}
                            </div>
                            <div class="space-y-1">
                                <h4 class="text-xl font-black text-slate-800 dark:text-white tracking-tight leading-tight">
                                    {{ $processHofName }}
                                </h4>
                                <span class="text-xs text-slate-400 dark:text-slate-500 font-semibold block">
                                    আবেদন আইডি / Application ID: <span class="font-mono text-slate-600 dark:text-slate-300 font-bold">{{ $processApplicationId }}</span>
                                </span>
                            </div>
                        </div>

                        <!-- Right Part: Aadhaar & Mobile Credentials (capsule style) -->
                        <div class="flex flex-col sm:flex-row items-stretch gap-4 w-full md:w-auto md:min-w-[450px]">
                            <!-- Aadhaar Capsule -->
                            <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-850 rounded-2xl p-4 flex items-center justify-between gap-4 flex-1 shadow-sm transition-all hover:border-orange-200/50">
                                <div class="space-y-1 min-w-0">
                                    <span class="text-[9px] font-bold text-slate-400 uppercase tracking-wider block whitespace-nowrap">AADHAAR / আধার নম্বর</span>
                                    <span class="font-mono text-sm font-extrabold text-slate-800 dark:text-slate-200 tracking-wider whitespace-nowrap block truncate">
                                        {{ $processHofAadhaar }}
                                    </span>
                                </div>
                                <span class="text-[9px] font-extrabold text-emerald-700 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-100/30 px-2 py-0.5 rounded-md shrink-0">
                                    LINKED
                                </span>
                            </div>

                            <!-- Mobile Capsule -->
                            <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-850 rounded-2xl p-4 flex items-center justify-between gap-4 flex-1 shadow-sm transition-all hover:border-orange-200/50">
                                <div class="space-y-1 min-w-0">
                                    <span class="text-[9px] font-bold text-slate-400 uppercase tracking-wider block whitespace-nowrap">MOBILE / মোবাইল নম্বর</span>
                                    <span class="font-mono text-sm font-extrabold text-slate-800 dark:text-slate-200 whitespace-nowrap block truncate">
                                        {{ $processContactNo }}
                                    </span>
                                </div>
                               
                            </div>
                        </div>
                    </div>
                </div>
                @endif

                <!-- Action Cards -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <!-- Send to Verifier -->
                    <label class="cursor-pointer relative">
                        <input type="radio" wire:model.live="processAction" value="send_to_verifier" class="peer sr-only">
                        <div class="h-full rounded-xl border-2 border-gray-200 dark:border-gray-700 p-4 transition-all hover:border-blue-300 dark:hover:border-blue-600 peer-checked:border-blue-500 peer-checked:bg-blue-50 dark:peer-checked:bg-blue-900/30 peer-checked:shadow-sm">
                            <div class="flex items-center gap-3 mb-2">
                                <div class="p-2 rounded-lg bg-blue-100 dark:bg-blue-900/50 text-blue-600 dark:text-blue-400">
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                    </svg>
                                </div>
                                <h4 class="font-bold text-gray-800 dark:text-gray-200">Send to Verifier For Verification</h4>
                            </div>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Approve and forward this application to the verification stage.</p>
                        </div>
                    </label>

                    <!-- Send to Verifier for Reject -->
                    <label class="cursor-pointer relative">
                        <input type="radio" wire:model.live="processAction" value="send_to_verifier_reject" class="peer sr-only">
                        <div class="h-full rounded-xl border-2 border-gray-200 dark:border-gray-700 p-4 transition-all hover:border-red-300 dark:hover:border-red-600 peer-checked:border-red-500 peer-checked:bg-red-50 dark:peer-checked:bg-red-900/30 peer-checked:shadow-sm">
                            <div class="flex items-center gap-3 mb-2">
                                <div class="p-2 rounded-lg bg-red-100 dark:bg-red-900/50 text-red-600 dark:text-red-400">
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                </div>
                                <h4 class="font-bold text-gray-800 dark:text-gray-200">Send to Verifier for Reject</h4>
                            </div>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Recommend rejection and forward to the verifier.</p>
                        </div>
                    </label>

                    <!-- Revert (Disabled/Commented Out) -->
                    <!--
                    <label class="cursor-pointer relative">
                        <input type="radio" wire:model.live="processAction" value="revert" class="peer sr-only">
                        <div class="h-full rounded-xl border-2 border-gray-200 dark:border-gray-700 p-4 transition-all hover:border-amber-300 dark:hover:border-amber-600 peer-checked:border-amber-500 peer-checked:bg-amber-50 dark:peer-checked:bg-amber-900/30 peer-checked:shadow-sm">
                            <div class="flex items-center gap-3 mb-2">
                                <div class="p-2 rounded-lg bg-amber-100 dark:bg-amber-900/50 text-amber-600 dark:text-amber-400">
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6" />
                                    </svg>
                                </div>
                                <h4 class="font-bold text-gray-800 dark:text-gray-200">Revert Application</h4>
                            </div>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Send the application back with remarks and document.</p>
                        </div>
                    </label>
                    -->

                    <!--
                    <label class="cursor-pointer relative">
                        <input type="radio" wire:model.live="processAction" value="edit" class="peer sr-only">
                        <div class="h-full rounded-xl border-2 border-gray-200 dark:border-gray-700 p-4 transition-all hover:border-gray-300 dark:hover:border-gray-600 peer-checked:border-gray-500 peer-checked:bg-gray-50 dark:peer-checked:bg-gray-800/60 peer-checked:shadow-sm">
                            <div class="flex items-center gap-3 mb-2">
                                <div class="p-2 rounded-lg bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300">
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                    </svg>
                                </div>
                                <h4 class="font-bold text-gray-800 dark:text-gray-200">Edit Details</h4>
                            </div>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Open the application form to modify existing details.</p>
                        </div>
                    </label>
                    -->
                </div>

                <!-- Dynamic Content Area -->
                <div class="mt-6 border-t border-gray-100 dark:border-gray-800 pt-6">
                    @if($processAction === 'send_to_verifier')
                        <div class="space-y-6">
                            <div class="bg-blue-50/50 dark:bg-gray-800/60 p-5 rounded-xl border border-blue-100 dark:border-gray-700 shadow-sm transition-all hover:shadow-md">
                                <div class="flex items-center gap-2 mb-3">
                                    <label class="block text-sm font-bold text-gray-800 dark:text-gray-200">Process Remarks <span class="text-xs font-normal text-gray-500">(Required)</span></label>
                                </div>
                                <textarea wire:model="processRemarks" rows="3"
                                    class="w-full px-4 py-3 border border-gray-200 dark:border-gray-600 rounded-lg text-sm bg-white dark:bg-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-shadow placeholder-gray-400"
                                    placeholder="Enter remarks for the verifier..."></textarea>
                                @error('processRemarks')
                                    <div class="flex items-center gap-1 mt-2 text-red-500 text-xs font-semibold bg-red-50 p-2 rounded">
                                        <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                                        </svg>
                                        {{ $message }}
                                    </div>
                                @enderror
                            </div>

                            <!-- Document Upload Field -->
                            <div class="bg-gray-50 dark:bg-gray-800/60 p-5 rounded-xl border border-gray-100 dark:border-gray-700 shadow-sm transition-all hover:shadow-md">
                                <div class="flex items-center gap-2 mb-3">
                                    <label class="block text-sm font-bold text-gray-800 dark:text-gray-200">{{ $revertDocName }}
                                        <span class="text-xs font-normal text-gray-500">(Required: {{ $revertDocExtensionsStr }} max {{ $revertDocMaxSizeStr }})</span></label>
                                </div>
                                <x-upload-button doc-id="124" />
                            </div>
                        </div>
                    @elseif($processAction === 'send_to_verifier_reject')
                        <div class="space-y-6">
                            <!-- Select Reason Field -->
                            <div class="bg-amber-50/50 dark:bg-gray-800/60 p-5 rounded-xl border border-amber-100 dark:border-gray-700 shadow-sm transition-all hover:shadow-md hover:border-amber-200">
                                <div class="flex items-center gap-2 mb-3">
                                    <label class="block text-sm font-bold text-gray-800 dark:text-gray-200">Primary Reason</label>
                                </div>
                                <select wire:model.live="revertReasonId" class="w-full px-4 py-2.5 border border-gray-200 dark:border-gray-600 rounded-lg text-sm bg-white dark:bg-gray-900 dark:text-white focus:ring-2 focus:ring-amber-500 focus:border-amber-500 transition-shadow">
                                    <option value="">-- Click to choose a reason --</option>
                                    @foreach ($reasons as $id => $name)
                                        <option value="{{ $id }}">{{ $name }}</option>
                                    @endforeach
                                </select>
                                @error('revertReasonId')
                                    <div class="flex items-center gap-1 mt-2 text-red-500 text-xs font-semibold bg-red-50 p-2 rounded">
                                        <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                                        </svg>
                                        {{ $message }}
                                    </div>
                                @enderror
                            </div>

                            <!-- Remarks Field -->
                            <div class="bg-gray-50 dark:bg-gray-800/60 p-5 rounded-xl border border-gray-100 dark:border-gray-700 shadow-sm transition-all hover:shadow-md">
                                <div class="flex items-center gap-2 mb-3">
                                    <label class="block text-sm font-bold text-gray-800 dark:text-gray-200">
                                        Additional Remarks 
                                        @if((string)$revertReasonId === 'RJO')
                                            <span class="text-xs font-normal text-red-500">(Required)</span>
                                        @else
                                            <span class="text-xs font-normal text-gray-500">(Optional)</span>
                                        @endif
                                    </label>
                                </div>
                                <textarea wire:model="revertRemark" rows="3"
                                    class="w-full px-4 py-3 border border-gray-200 dark:border-gray-600 rounded-lg text-sm bg-white dark:bg-gray-900 dark:text-white focus:ring-2 focus:ring-amber-500 focus:border-amber-500 transition-shadow placeholder-gray-400"
                                    placeholder="Please elaborate on the exact issue..."></textarea>
                                @error('revertRemark')
                                    <div class="flex items-center gap-1 mt-2 text-red-500 text-xs font-semibold bg-red-50 p-2 rounded">
                                        <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                                        </svg>
                                        {{ $message }}
                                    </div>
                                @enderror
                            </div>

                            <!-- Document Upload Field -->
                            <div class="bg-gray-50 dark:bg-gray-800/60 p-5 rounded-xl border border-gray-100 dark:border-gray-700 shadow-sm transition-all hover:shadow-md">
                                <div class="flex items-center gap-2 mb-3">
                                    <label class="block text-sm font-bold text-gray-800 dark:text-gray-200">{{ $revertDocName }}
                                        <span class="text-xs font-normal text-gray-500">(Required: {{ $revertDocExtensionsStr }} max {{ $revertDocMaxSizeStr }})</span></label>
                                </div>
                                <x-upload-button doc-id="124" />
                            </div>
                        </div>
                    @elseif($processAction === 'revert')
                        <div class="space-y-6">
                            <!-- Select Reason Field -->
                            <div class="bg-amber-50/50 dark:bg-gray-800/60 p-5 rounded-xl border border-amber-100 dark:border-gray-700 shadow-sm transition-all hover:shadow-md hover:border-amber-200">
                                <div class="flex items-center gap-2 mb-3">
                                    <label class="block text-sm font-bold text-gray-800 dark:text-gray-200">Primary Reason</label>
                                </div>
                                <select wire:model.live="revertReasonId" class="w-full px-4 py-2.5 border border-gray-200 dark:border-gray-600 rounded-lg text-sm bg-white dark:bg-gray-900 dark:text-white focus:ring-2 focus:ring-amber-500 focus:border-amber-500 transition-shadow">
                                    <option value="">-- Click to choose a reason --</option>
                                    @foreach ($reasons as $id => $name)
                                        <option value="{{ $id }}">{{ $name }}</option>
                                    @endforeach
                                </select>
                                @error('revertReasonId')
                                    <div class="flex items-center gap-1 mt-2 text-red-500 text-xs font-semibold bg-red-50 p-2 rounded">
                                        <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                                        </svg>
                                        {{ $message }}
                                    </div>
                                @enderror
                            </div>

                            <!-- Remarks Field -->
                            <div class="bg-gray-50 dark:bg-gray-800/60 p-5 rounded-xl border border-gray-100 dark:border-gray-700 shadow-sm transition-all hover:shadow-md">
                                <div class="flex items-center gap-2 mb-3">
                                    <label class="block text-sm font-bold text-gray-800 dark:text-gray-200">
                                        Additional Remarks 
                                        @if((string)$revertReasonId === 'REO')
                                            <span class="text-xs font-normal text-red-500">(Required)</span>
                                        @else
                                            <span class="text-xs font-normal text-gray-500">(Optional)</span>
                                        @endif
                                    </label>
                                </div>
                                <textarea wire:model="revertRemark" rows="3"
                                    class="w-full px-4 py-3 border border-gray-200 dark:border-gray-600 rounded-lg text-sm bg-white dark:bg-gray-900 dark:text-white focus:ring-2 focus:ring-amber-500 focus:border-amber-500 transition-shadow placeholder-gray-400"
                                    placeholder="Please elaborate on the exact issue..."></textarea>
                                @error('revertRemark')
                                    <div class="flex items-center gap-1 mt-2 text-red-500 text-xs font-semibold bg-red-50 p-2 rounded">
                                        <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                                        </svg>
                                        {{ $message }}
                                    </div>
                                @enderror
                            </div>

                            <!-- Document Upload Field -->
                            <div class="bg-gray-50 dark:bg-gray-800/60 p-5 rounded-xl border border-gray-100 dark:border-gray-700 shadow-sm transition-all hover:shadow-md">
                                <div class="flex items-center gap-2 mb-3">
                                    <label class="block text-sm font-bold text-gray-800 dark:text-gray-200">{{ $revertDocName }}
                                        <span class="text-xs font-normal text-gray-500">(Required: {{ $revertDocExtensionsStr }} max {{ $revertDocMaxSizeStr }})</span></label>
                                </div>
                                <x-upload-button doc-id="124" />
                            </div>
                        </div>
                    @elseif($processAction === 'edit')
                        <div class="bg-gray-50 dark:bg-gray-800/60 p-5 rounded-xl border border-gray-100 dark:border-gray-700 text-center py-8 shadow-sm">
                            <svg class="w-12 h-12 text-gray-400 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                            </svg>
                            <h4 class="text-lg font-bold text-gray-800 dark:text-gray-200 mb-2">Proceed to Edit Form</h4>
                            <p class="text-sm text-gray-500 dark:text-gray-400 max-w-sm mx-auto">
                                You will be redirected to the application form where you can modify all submitted details and save changes.
                            </p>
                        </div>
                    @endif
                </div>
            </div>
        </x-slot>

        <x-slot name="actions">
            <div class="flex justify-end gap-3 w-full border-t border-gray-100 dark:border-gray-800 pt-4 px-2 sm:px-4">
                <button wire:click="$set('processModalOpen', false)" type="button"
                    class="px-5 py-2.5 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 font-semibold rounded-lg shadow-sm transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-200">
                    Cancel
                </button>
                <button wire:click.prevent="executeProcess" wire:loading.attr="disabled" type="button"
                    class="group relative px-6 py-2.5 text-white font-bold rounded-lg shadow-md hover:shadow-lg transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-offset-2 overflow-hidden flex items-center gap-2 {{ $processAction === 'send_to_verifier' ? 'bg-gradient-to-r from-blue-600 to-indigo-700 hover:from-blue-700 hover:to-indigo-800 focus:ring-blue-500' : ($processAction === 'send_to_verifier_reject' ? 'bg-gradient-to-r from-red-600 to-rose-700 hover:from-red-700 hover:to-rose-800 focus:ring-red-500' : ($processAction === 'revert' ? 'bg-gradient-to-r from-amber-600 to-orange-700 hover:from-amber-700 hover:to-orange-800 focus:ring-amber-500' : 'bg-gradient-to-r from-gray-700 to-gray-900 hover:from-gray-800 hover:to-black focus:ring-gray-700')) }}">
                    <div class="absolute inset-0 w-full h-full bg-white/20 translate-y-full group-hover:translate-y-0 transition-transform duration-300 ease-out"></div>
                    <span class="relative z-10 flex items-center gap-2" wire:loading.remove wire:target="executeProcess">
                        @if($processAction === 'send_to_verifier')
                            <svg class="w-4 h-4 text-blue-100" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                            </svg>
                            Submit to Verifier
                        @elseif($processAction === 'send_to_verifier_reject')
                            <svg class="w-4 h-4 text-red-100" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            Confirm Reject Recommendation
                        @elseif($processAction === 'revert')
                            <svg class="w-4 h-4 text-amber-100" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6" />
                            </svg>
                            Confirm Revert
                        @elseif($processAction === 'edit')
                            Go to Edit Form
                        @endif
                    </span>
                    <span class="relative z-10 flex items-center gap-2" wire:loading wire:target="executeProcess">
                        <svg class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        Processing...
                    </span>
                </button>
            </div>
        </x-slot>
    </x-modal>

    @include('livewire.process-application.partials.application-preview-modal')

    @include('livewire.annapurna.global-upload-modal')
</div>

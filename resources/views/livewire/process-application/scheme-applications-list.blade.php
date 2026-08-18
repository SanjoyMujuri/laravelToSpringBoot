<div class="w-full space-y-6 relative">
    <!-- Full Page Loader -->
    <x-full-page-loader />

    <!-- Header Card -->
    <div
        class="bg-white dark:bg-gray-800 shadow-sm border border-gray-100 dark:border-gray-700 rounded-2xl p-5 flex items-center justify-between">
        <div class="flex items-center space-x-3">
            <style>
                @media (max-width: 767px) {
                    .mobile-card-table thead {
                        display: none;
                    }

                    .mobile-card-table,
                    .mobile-card-table tbody,
                    .mobile-card-table tr,
                    .mobile-card-table td {
                        display: block;
                        width: 100%;
                    }

                    .mobile-card-table tr {
                        margin-bottom: 1rem;
                        background-color: #fff;
                        border-radius: 0.75rem;
                        border: 1px solid #ffedd5;
                        overflow: hidden;
                        box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
                    }

                    .mobile-card-table td {
                        display: flex;
                        justify-content: space-between;
                        align-items: center;
                        border-bottom: 1px solid #fff7ed;
                        padding: 0.75rem 1rem !important;
                        text-align: right;
                    }

                    .mobile-card-table td>div {
                        text-align: right;
                    }

                    .mobile-card-table td>div.flex {
                        justify-content: flex-end;
                    }

                    .mobile-label {
                        display: block;
                        font-size: 10px;
                        font-weight: bold;
                        color: #6b7280;
                        text-transform: uppercase;
                        letter-spacing: 0.05em;
                    }

                    .dark .mobile-card-table tr {
                        background-color: #1f2937;
                        border-color: #374151;
                    }

                    .dark .mobile-card-table td {
                        border-color: #111827;
                    }

                    .dark .mobile-label {
                        color: #9ca3af;
                    }
                }

                @media (min-width: 768px) {
                    .mobile-label {
                        display: none;
                    }
                }
            </style>
            <div class="p-2 bg-amber-50 dark:bg-amber-950/40 rounded-lg">
                <svg class="w-6 h-6 text-amber-700 dark:text-amber-400" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                </svg>
            </div>
            <div>
                <h1 class="text-xl font-bold text-gray-900 dark:text-white">
                    Family Member Schemes
                </h1>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5 font-medium">
                    Scheme / প্রকল্প তালিকা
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
                            if (input === '' || input.length === 12) {
                                $wire.set('search', input);
                            }
                        }
                    }">
                        <input x-model="localSearch" @input.debounce.300ms="checkSearch" type="text" maxlength="12"
                            oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                            class="block w-full pl-9 pr-3 py-2 border border-orange-200 dark:border-gray-700 rounded-lg text-sm bg-white dark:bg-gray-900 dark:text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-amber-500 transition-all duration-150 shadow-sm"
                            placeholder="Search by Aadhaar..." />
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
                        <span>{{ $members->firstItem() ?? 0 }}</span>–<span>{{ $members->lastItem() ?? 0 }}</span>
                        of <span
                            class="text-amber-900 dark:text-amber-200 font-bold">{{ number_format($members->total()) }}</span>
                        members
                    </div>
                </div>
            </div>
        </div>

        <div class="overflow-x-auto w-full">
            <table class="min-w-full text-sm divide-y divide-orange-100 dark:divide-gray-700 mobile-card-table">
                <thead class="text-white uppercase text-[10px] tracking-wider font-bold">
                    <tr class="bg-[#9a3412] dark:bg-amber-900">
                        <th class="px-6 py-4 text-left bg-[#9a3412] dark:bg-amber-900 text-white font-bold">Member Name
                        </th>
                        <th class="px-6 py-4 text-left bg-[#9a3412] dark:bg-amber-900 text-white font-bold">Gender & DOB
                        </th>
                        <th class="px-6 py-4 text-left bg-[#9a3412] dark:bg-amber-900 text-white font-bold">Aadhaar No
                        </th>
                        <th class="px-6 py-4 text-left bg-[#9a3412] dark:bg-amber-900 text-white font-bold">Location
                        </th>
                        <th class="px-6 py-4 text-center bg-[#9a3412] dark:bg-amber-900 text-white font-bold">Annapurna
                            Yojona</th>
                        <th class="px-6 py-4 text-center bg-[#9a3412] dark:bg-amber-900 text-white font-bold">Actions
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-orange-100/60 dark:divide-gray-750 bg-white dark:bg-gray-800">
                    @forelse ($members as $member)
                        <tr class="hover:bg-amber-50/30 dark:hover:bg-gray-750/30 transition-colors duration-150">
                            <td class="px-6 py-4 text-gray-800 dark:text-gray-200 font-medium">
                                <span class="mobile-label">Member Name</span>
                                <span>{{ $member->member_name }}</span>
                            </td>
                            <td class="px-6 py-4 text-gray-700 dark:text-gray-300 font-mono text-xs">
                                <span class="mobile-label">Gender & DOB</span>
                                <div>
                                    <div class="font-semibold">{{ $member->gender ?: 'N/A' }}</div>
                                    <div class="text-[11px] text-gray-500">
                                        {{ $member->date_of_birth ? \Carbon\Carbon::parse($member->date_of_birth)->format('d M Y') : 'N/A' }}
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-gray-700 dark:text-gray-300 font-mono text-xs">
                                <span class="mobile-label">Aadhaar No</span>
                                <span>{{ $member->aadhaar_no ? 'XXXX - XXXX - ' . substr($member->aadhaar_no, -4) : 'N/A' }}</span>
                            </td>
                            <td class="px-6 py-4 text-gray-600 dark:text-gray-400 text-xs">
                                <span class="mobile-label">Location</span>
                                <div>
                                    <div class="font-semibold text-gray-800 dark:text-gray-200">
                                        {{ $districtsMap[$member->lgd_district_code] ?? 'N/A' }}
                                    </div>
                                    <div class="text-[11px] text-gray-500 dark:text-gray-400">
                                        {{ $blocksMap[$member->lgd_block_mc_code] ?? 'N/A' }} -
                                        {{ $gpsMap[$member->lgd_gp_ward_code] ?? 'N/A' }}
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <span class="mobile-label" style="text-align: left;">Annapurna Yojona</span>
                                @if($member->applying_for_annapurna_bhandar)
                                    <span
                                        class="px-2 py-1 bg-green-100 text-green-800 text-[10px] font-bold rounded-full">Yes</span>
                                @else
                                    <span
                                        class="px-2 py-1 bg-gray-100 text-gray-800 text-[10px] font-bold rounded-full">No</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center space-x-2 whitespace-nowrap">
                                <span class="mobile-label" style="text-align: left;">Actions</span>
                                <button wire:click="viewSchemes('{{ $member->id }}')"
                                    class="inline-flex items-center justify-center w-8 h-8 bg-amber-100 hover:bg-amber-200 text-amber-700 rounded-full shadow-sm transition duration-150"
                                    title="View Schemes">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
                                <div class="flex flex-col items-center justify-center space-y-2">
                                    <svg class="h-12 w-12 text-gray-300 dark:text-gray-600" fill="none" viewBox="0 0 24 24"
                                        stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                            d="M9 13h6m-3-3v6m-9 1V4a2 2 0 012-2h6l2 2h6a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z" />
                                    </svg>
                                    <span class="font-medium text-sm text-gray-400">No records found.</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <!-- Pagination Links Centered at Bottom -->
        @if ($members->hasPages())
            <div
                class="px-6 py-4 border-t border-gray-150 dark:border-gray-750 bg-gray-50/50 dark:bg-gray-900/30 flex justify-center">
                <div class="text-xs">
                    {{ $members->links('vendor.livewire.simple') }}
                </div>
            </div>
        @endif
    </div>

    {{-- View Schemes Modal --}}
    @if ($showSchemeModal)
        <!-- Backdrop -->
        <div class="fixed inset-0 transition-opacity backdrop-blur-xs"
            style="background-color: rgba(0,0,0,0.5); z-index: 40;" wire:click="closeSchemeModal"></div>

        <!-- Modal Wrapper -->
        <div class="fixed inset-0 flex items-center justify-center p-4 overflow-y-auto" style="z-index: 50;">
            <!-- Modal Panel -->
            <div
                class="relative bg-white dark:bg-gray-800 rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all max-w-lg w-full border border-orange-200 dark:border-gray-700">

                {{-- Header Ribbon --}}
                <div
                    class="px-6 py-4 flex items-center justify-between border-b border-orange-100 dark:border-gray-750 bg-orange-50/50 dark:bg-gray-900/40">
                    <h3 class="text-sm font-bold text-[#9a3412] dark:text-amber-400 flex items-center gap-2">
                        <svg class="w-5 h-5 text-amber-600 dark:text-amber-500" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        Schemes for {{ $selectedMemberName }}
                    </h3>
                    <button type="button" wire:click="closeSchemeModal"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                {{-- Modal Body --}}
                <div class="px-6 py-6 bg-white dark:bg-gray-800 space-y-5">
                    <div>
                        <h4 class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Member Schemes
                            (scheme_names)</h4>
                        @if(count($selectedSchemeNames) > 0)
                            <div class="flex flex-wrap gap-2">
                                @foreach($selectedSchemeNames as $scheme)
                                    <span
                                        class="px-3 py-1 bg-amber-100 text-amber-800 text-xs font-semibold rounded-full border border-amber-200">
                                        {{ $scheme }}
                                    </span>
                                @endforeach
                            </div>
                        @else
                            <p class="text-sm text-gray-500 italic">No scheme names available.</p>
                        @endif
                    </div>

                    <hr class="border-gray-100 dark:border-gray-700">

                    <div>
                        <h4 class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">SRS Schemes</h4>
                        @if(count($selectedSrsSchemes) > 0)
                            <div class="flex flex-wrap gap-2">
                                @foreach($selectedSrsSchemes as $srs)
                                    <span
                                        class="px-3 py-1 bg-blue-100 text-blue-800 text-xs font-semibold rounded-full border border-blue-200">
                                        {{ $srs }}
                                    </span>
                                @endforeach
                            </div>
                        @else
                            <p class="text-sm text-gray-500 italic">No SRS schemes available.</p>
                        @endif
                    </div>
                </div>

                {{-- Footer Buttons --}}
                <div
                    class="px-6 py-4 bg-orange-50/20 dark:bg-gray-900/20 border-t border-orange-100 dark:border-gray-750 flex justify-end">
                    <button type="button" wire:click="closeSchemeModal"
                        class="px-5 py-2 bg-gray-600 hover:bg-gray-700 text-white text-xs font-bold rounded-lg shadow-sm transition duration-150">
                        Close / বন্ধ করুন
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
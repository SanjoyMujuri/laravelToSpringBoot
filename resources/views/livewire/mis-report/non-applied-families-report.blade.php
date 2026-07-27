<div class="w-full relative">
    {{-- Progress bar while exporting --}}
    <div wire:loading.flex wire:target="exportExcel"
         class="h-1.5 w-full bg-gradient-to-r from-orange-500 via-rose-500 to-pink-500
                animate-pulse rounded-t-2xl fixed top-0 left-0 z-50">
    </div>

    @if($selectedFamilyId)
        <div class="space-y-6 pb-12 w-full">
            {{-- Detail View Header with Back button --}}
            <div class="shadow-md rounded-2xl px-6 py-5 flex items-center justify-between border border-white/5"
                 style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #334155 100%);">
                <div>
                    <h1 class="text-xl font-black text-white tracking-wide uppercase">
                        Beneficiary Details
                    </h1>
                    <p class="text-slate-300 text-xs mt-1">
                        Reviewing details for selected beneficiary.
                    </p>
                </div>
                <div class="flex items-center gap-3">
                    <button type="button" wire:click="closeDetails" x-data x-on:click="$dispatch('showloader')"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white/10 hover:bg-white/20 text-white text-xs font-bold rounded-lg transition duration-150">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                        </svg>
                        Back to List
                    </button>
                </div>
            </div>

            <livewire:a-y-application.application-details wire:key="app-details-{{ $selectedFamilyId }}"
                                                          :familyId="$selectedFamilyId" :distCode="$selectedDistCode" :isApprover="false" />
        </div>
    @else
        <div class="space-y-6 pb-12 w-full">
            {{-- Page Header --}}
            <div class="shadow-md rounded-2xl px-6 py-5 flex items-center justify-between border border-white/5"
                 style="background: linear-gradient(135deg, #b34700 0%, #e06b00 50%, #f5a623 100%);">
                <div>
                    <h1 class="text-xl font-black text-white tracking-wide uppercase">
                        Non-Applied Families Report
                    </h1>
                    <p class="text-orange-100 text-xs mt-1">
                        List of family members where no member in the family has applied for Annapurna Yojana.
                    </p>
                </div>
                <div class="flex items-center gap-3">
                    <x-icon.mis-report />
                </div>
            </div>

            {{-- LGD Filter --}}
            <div class="mb-4">
                <livewire:filter-lgd-master :button_show="1" session_key="non_applied_families_filters" />
            </div>

            @if(!$showReport)
                <div class="bg-amber-50 border-l-4 border-amber-400 p-4 rounded-md shadow-sm mt-6">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <svg class="h-5 w-5 text-amber-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"
                                 fill="currentColor">
                                <path fill-rule="evenodd"
                                      d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z"
                                      clip-rule="evenodd" />
                            </svg>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm text-amber-700 font-medium">
                                Please select a district to view the beneficiary list.
                            </p>
                        </div>
                    </div>
                </div>
            @else
                {{-- Table Card --}}
                <div class="bg-white dark:bg-gray-800 shadow-sm border border-amber-100/60 dark:border-gray-700 rounded-xl overflow-hidden mt-6">
                    
                    {{-- Integrated Header & Toolbar --}}
                    <div class="px-6 py-4 border-b border-gray-150 dark:border-gray-750 bg-amber-50/20 dark:bg-gray-900/20">
                        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                            
                            {{-- Search Input --}}
                            <div class="group/search flex items-center w-full md:w-96 rounded-full border border-orange-200 bg-white dark:bg-gray-900 shadow-sm hover:shadow-md hover:border-amber-300 dark:hover:border-amber-700 focus-within:border-amber-400 dark:focus-within:border-amber-500 focus-within:shadow-md outline-none transition-all duration-300"
                                 x-data="{
                                     localSearch: '{{ str_replace('\'', '\\\\\'', $search) }}',
                                     checkSearch() {
                                         let input = this.localSearch.trim();
                                         $dispatch('showloader');
                                         $wire.call('set', 'search', input);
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
                                        <span class="absolute inset-0 -translate-x-full bg-gradient-to-r from-transparent via-white/30 to-transparent group-hover/search:translate-x-full transition-transform duration-700 ease-in-out rounded-full"></span>
                                    </button>
                                </div>
                            </div>

                            {{-- Export Excel --}}
                            <div class="flex items-center gap-2">
                                <button type="button" wire:click="exportExcel" x-data x-on:click="$dispatch('showloader')"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-green-600 hover:bg-green-700 text-white text-xs font-bold rounded-lg transition duration-150 shadow-sm focus:ring-2 focus:ring-green-500 focus:outline-none">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    Export Excel
                                </button>
                            </div>

                            {{-- Rows Per Page & Showing Counts --}}
                            <div class="flex flex-wrap items-center gap-4 text-sm text-gray-600 dark:text-gray-300">
                                <div class="flex items-center gap-2">
                                    <span class="font-medium text-gray-500 dark:text-gray-400 text-xs">Rows per page:</span>
                                    <div class="relative inline-block">
                                        <select wire:model.live="perPage"
                                                class="appearance-none pl-3 pr-8 py-1.5 text-xs font-semibold bg-white dark:bg-gray-900 border border-orange-200 dark:border-gray-700 rounded-lg text-gray-700 dark:text-gray-200 focus:ring-2 focus:ring-amber-500 focus:border-amber-500 focus:outline-none transition duration-150 cursor-pointer shadow-sm">
                                            @foreach ([10, 20, 30, 50, 100] as $limit)
                                                <option value="{{ $limit }}">{{ $limit }}</option>
                                            @endforeach
                                        </select>
                                        <div class="absolute inset-y-0 right-0 flex items-center pr-2.5 pointer-events-none text-amber-600 dark:text-amber-500">
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                                      d="M19 9l-7 7-7-7" />
                                            </svg>
                                        </div>
                                    </div>
                                </div>

                                <div class="h-4 w-[1px] bg-orange-200 dark:bg-gray-700 hidden sm:block"></div>

                                <div class="bg-amber-50/80 dark:bg-amber-950/40 text-amber-800 dark:text-amber-300 px-3 py-1.5 rounded-lg text-xs font-semibold border border-orange-200/50 dark:border-orange-900/50 shadow-sm flex items-center gap-1.5">
                                    <span class="w-1.5 h-1.5 bg-amber-500 dark:bg-amber-400 rounded-full"></span>
                                    Showing
                                    <span>{{ ($families instanceof \Illuminate\Pagination\LengthAwarePaginator) ? $families->firstItem() ?? 0 : 0 }}</span>–<span>{{ ($families instanceof \Illuminate\Pagination\LengthAwarePaginator) ? $families->lastItem() ?? 0 : 0 }}</span>
                                    of <span class="text-amber-900 dark:text-amber-200 font-bold">{{ number_format(($families instanceof \Illuminate\Pagination\LengthAwarePaginator) ? $families->total() : 0) }}</span>
                                    results
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Data Table --}}
                    <div class="overflow-x-auto w-full">
                        <table class="min-w-full text-sm divide-y divide-orange-100 dark:divide-gray-750 mobile-card-table">
                            <thead class="text-white uppercase text-[10px] tracking-wider font-bold">
                                <tr class="bg-[#9a3412] dark:bg-amber-900">
                                    <th scope="col" class="px-4 py-3 text-left text-white font-bold uppercase tracking-wider text-xs">Application / Member ID</th>
                                    <th scope="col" class="px-4 py-3 text-left text-white font-bold uppercase tracking-wider text-xs">Member Name</th>
                                    <th scope="col" class="px-4 py-3 text-left text-white font-bold uppercase tracking-wider text-xs">HOF Details</th>
                                    <th scope="col" class="px-4 py-3 text-left text-white font-bold uppercase tracking-wider text-xs">DOB</th>
                                    <th scope="col" class="px-4 py-3 text-left text-white font-bold uppercase tracking-wider text-xs">Aadhaar No</th>
                                    <th scope="col" class="px-4 py-3 text-left text-white font-bold uppercase tracking-wider text-xs">EPIC No</th>
                                    <th scope="col" class="px-4 py-3 text-left text-white font-bold uppercase tracking-wider text-xs">Mobile No</th>
                                    <th scope="col" class="px-4 py-3 text-left text-white font-bold uppercase tracking-wider text-xs">Entry Mode</th>
                                    <th scope="col" class="px-4 py-3 text-left text-white font-bold uppercase tracking-wider text-xs">Address</th>
                                    <th scope="col" class="px-4 py-3 text-center text-white font-bold uppercase tracking-wider text-xs">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-orange-100/60 dark:divide-gray-750 bg-white dark:bg-gray-800">
                                @forelse ($families as $ben)
                                    @php
                                        // Address mapping resolution
                                        $distName = $districtsMap[$ben->lgd_district_code] ?? $ben->lgd_district_code;
                                        $blockName = $blocksMap[$ben->lgd_block_mc_code] ?? $ben->lgd_block_mc_code;
                                        $gpWardName = $gpsMap[$ben->lgd_gp_ward_code] ?? $ben->lgd_gp_ward_code;
                                        $fullAddress = implode(', ', array_filter([$distName, $blockName, $gpWardName, $ben->address]));

                                        // Entry mode formatting
                                        $mode = strtolower($ben->create_mode ?? '');
                                        $entryMode = ($mode === 'o') ? 'Office' : (($mode === 'c') ? 'Citizen' : 'N/A');
                                    @endphp
                                    <tr class="hover:bg-amber-50/30 dark:hover:bg-gray-750/30 transition-colors duration-150">
                                        <!-- IDs -->
                                        <td class="px-4 py-3 text-gray-800 dark:text-gray-200">
                                            <div class="text-xs font-semibold">App ID: <span class="font-mono text-amber-800 dark:text-amber-400">{{ $ben->app_id ?: '—' }}</span></div>
                                            <div class="text-[10px] text-gray-500 dark:text-gray-400 mt-0.5">Mem ID: <span class="font-mono">{{ $ben->member_id ?: '—' }}</span></div>
                                        </td>
                                        <!-- Member Name -->
                                        <td class="px-4 py-3 text-gray-800 dark:text-gray-200 font-medium">
                                            <div class="font-bold text-xs">{{ $ben->member_name ?? 'N/A' }}</div>
                                        </td>
                                        <!-- HOF Name & Relation -->
                                        <td class="px-4 py-3 text-gray-755 dark:text-gray-300">
                                            <div class="text-xs font-semibold text-gray-800 dark:text-gray-200">
                                                {{ $ben->hof_name ?? '—' }}
                                            </div>
                                            <div class="text-[10px] text-amber-600 dark:text-amber-400 font-medium mt-0.5">Relation:
                                                {{ $ben->relation_with_head_of_family ?? '—' }}
                                            </div>
                                        </td>
                                        <!-- DOB -->
                                        <td class="px-4 py-3 text-gray-650 dark:text-gray-400 text-xs font-mono">
                                            {{ $ben->date_of_birth ? \Carbon\Carbon::parse($ben->date_of_birth)->format('d-M-Y') : '—' }}
                                        </td>
                                        <!-- Aadhaar (Masked) -->
                                        <td class="px-4 py-3 text-gray-750 dark:text-gray-300 font-mono text-xs">
                                            @if(!empty($ben->aadhaar_no))
                                                @php
                                                    $aadhaar = trim($ben->aadhaar_no);
                                                    $masked = 'XXXX-XXXX-' . substr($aadhaar, -4);
                                                @endphp
                                                <span>{{ $masked }}</span>
                                            @else
                                                —
                                            @endif
                                        </td>
                                        <!-- EPIC No -->
                                        <td class="px-4 py-3 text-gray-750 dark:text-gray-300 font-mono text-xs">
                                            {{ $ben->epic_no ?? '—' }}
                                        </td>
                                        <!-- Mobile -->
                                        <td class="px-4 py-3 text-gray-750 dark:text-gray-300 font-mono text-xs">
                                            {{ $ben->mobile_no ?? '—' }}
                                        </td>
                                        <!-- Entry Mode -->
                                        <td class="px-4 py-3">
                                            @if($mode === 'c')
                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-blue-50 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300 border border-blue-200 dark:border-blue-800/50 shadow-sm">
                                                    Citizen
                                                </span>
                                            @elseif($mode === 'o')
                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-purple-50 text-purple-700 dark:bg-purple-900/30 dark:text-purple-300 border border-purple-200 dark:border-purple-800/50 shadow-sm">
                                                    Office
                                                </span>
                                            @else
                                                <span class="text-xs text-gray-500">—</span>
                                            @endif
                                        </td>
                                        <!-- Address -->
                                        <td class="px-4 py-3 text-gray-600 dark:text-gray-400 text-xs max-w-xs truncate" title="{{ $fullAddress }}">
                                            {{ $fullAddress ?: '—' }}
                                        </td>
                                        <!-- Action -->
                                        <td class="px-4 py-3 text-center">
                                            <button type="button" wire:click="viewDetails('{{ $ben->family_id }}', '{{ $ben->created_by_dist_code }}')" x-data x-on:click="$dispatch('showloader')"
                                                    class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold rounded-lg shadow-sm transition-colors focus:ring-2 focus:ring-amber-500 focus:outline-none">
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                </svg>
                                                <span>View Details</span>
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="10" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
                                            <div class="flex flex-col items-center justify-center space-y-2">
                                                <svg class="h-12 w-12 text-gray-300 dark:text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 13h6m-3-3v6m-9 1V4a2 2 0 012-2h6l2 2h6a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z" />
                                                </svg>
                                                <span class="font-medium text-sm text-gray-400">No beneficiaries found matching the criteria.</span>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    {{-- Pagination --}}
                    @if ($families instanceof \Illuminate\Pagination\LengthAwarePaginator && $families->hasPages())
                        <div class="px-6 py-4 border-t border-gray-150 dark:border-gray-750 bg-amber-50/10 dark:bg-gray-900/10">
                            {{ $families->links() }}
                        </div>
                    @endif
                </div>
            @endif
        </div>
    @endif
</div>

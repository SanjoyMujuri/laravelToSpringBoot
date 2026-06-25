<div class="w-full">
    <div class="mb-4">
        <livewire:filter-lgd-master :button_show="1" />
    </div>

    <!-- Table Card -->
    <div class="bg-white dark:bg-gray-800 shadow-sm border border-amber-100/60 dark:border-gray-700 rounded-xl overflow-hidden mt-6">
        <!-- Integrated Header & Toolbar -->
        <div class="px-6 py-4 border-b border-gray-150 dark:border-gray-750 bg-amber-50/20 dark:bg-gray-900/20">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <!-- Search Input -->
                <div class="relative w-full md:w-96"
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
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <svg class="h-4 w-4 text-amber-600 dark:text-amber-400" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                    <input type="text" x-model="localSearch" @input.debounce.500ms="checkSearch"
                        class="block w-full pl-9 pr-3 py-2 border border-orange-200 dark:border-gray-700 rounded-lg text-sm bg-white dark:bg-gray-900 dark:text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-amber-500 transition-all duration-150 shadow-sm"
                        placeholder="Search by App ID or Name..." />
                </div>

                <!-- Rows Per Page & Showing Counts -->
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
                            <!-- Custom dropdown arrow SVG -->
                            <div class="absolute inset-y-0 right-0 flex items-center pr-2.5 pointer-events-none text-amber-600 dark:text-amber-500">
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7" />
                                </svg>
                            </div>
                        </div>
                    </div>

                    <div class="h-4 w-[1px] bg-orange-200 dark:bg-gray-700 hidden sm:block"></div>

                    <div class="bg-amber-50/80 dark:bg-amber-950/40 text-amber-800 dark:text-amber-300 px-3 py-1.5 rounded-lg text-xs font-semibold border border-orange-200/50 dark:border-orange-900/50 shadow-sm flex items-center gap-1.5">
                        <span class="w-1.5 h-1.5 bg-amber-500 dark:bg-amber-400 rounded-full"></span>
                        Showing
                        <span>{{ $beneficiaries->firstItem() ?? 0 }}</span>–<span>{{ $beneficiaries->lastItem() ?? 0 }}</span>
                        of <span class="text-amber-900 dark:text-amber-200 font-bold">{{ number_format($beneficiaries->total()) }}</span>
                        results
                    </div>
                </div>
            </div>
        </div>

        <div class="overflow-x-auto w-full">
            <table class="min-w-full text-sm divide-y divide-orange-100 dark:divide-gray-750 mobile-card-table">
                <thead class="text-white uppercase text-[10px] tracking-wider font-bold">
                    <tr class="bg-[#9a3412] dark:bg-amber-900">
                        <th scope="col" class="px-6 py-4 text-left bg-[#9a3412] dark:bg-amber-900 text-white font-bold uppercase tracking-wider text-xs">
                            Name
                        </th>
                        <th scope="col" class="px-6 py-4 text-left bg-[#9a3412] dark:bg-amber-900 text-white font-bold uppercase tracking-wider text-xs">
                            Aadhar No
                        </th>
                        <th scope="col" class="px-6 py-4 text-left bg-[#9a3412] dark:bg-amber-900 text-white font-bold uppercase tracking-wider text-xs">
                            Address
                        </th>
                        <th scope="col" class="px-6 py-4 text-left bg-[#9a3412] dark:bg-amber-900 text-white font-bold uppercase tracking-wider text-xs">
                            Mobile No
                        </th>
                        <th scope="col" class="px-6 py-4 text-left bg-[#9a3412] dark:bg-amber-900 text-white font-bold uppercase tracking-wider text-xs">
                            Mode
                        </th>
                        @if (\App\Helpers\WorkFlowPermissionHelper::canDownloadApplication())
                            <th scope="col" class="px-6 py-4 text-center bg-[#9a3412] dark:bg-amber-900 text-white font-bold uppercase tracking-wider text-xs">
                                Action
                            </th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-orange-100/60 dark:divide-gray-750 bg-white dark:bg-gray-800">
                    @forelse ($beneficiaries as $ben)
                        <tr class="hover:bg-amber-50/30 dark:hover:bg-gray-750/30 transition-colors duration-150">
                            <!-- Name -->
                            <td class="px-6 py-4 text-gray-800 dark:text-gray-200 font-medium">
                                <div class="flex items-center gap-3">
                                    <div x-on:click="Livewire.dispatch('showLoader')" wire:click="toggleFamilyMembers('{{ $ben->family_id }}', '{{ $ben->lgd_district_code }}')"
                                        class="cursor-pointer flex-shrink-0 w-8 h-8 rounded-full bg-orange-50 dark:bg-gray-700 flex items-center justify-center text-orange-500 dark:text-orange-400 border border-orange-100 dark:border-gray-600 transition-all duration-200 {{ $expandedFamilyId === (string) $ben->family_id ? 'rotate-90 bg-orange-100 shadow-sm dark:bg-gray-600' : 'hover:bg-orange-100 dark:hover:bg-gray-600' }}">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7" />
                                        </svg>
                                    </div>
                                    <div>
                                        <div class="font-bold">{{ $ben->ben_name ?? 'N/A' }}</div>
                                        <div class="text-[10px] text-gray-450 dark:text-gray-400 mt-0.5">ID: {{ $ben->id }}</div>
                                    </div>
                                </div>
                            </td>
                            <!-- Aadhaar No -->
                            <td class="px-6 py-4 text-gray-750 dark:text-gray-300 font-mono text-xs">
                                @if(!empty($ben->aadhaar_no))
                                    @php
                                        $aadhaar = $ben->aadhaar_no;
                                        $maskedAadhaar = str_repeat('*', max(0, strlen($aadhaar) - 4)) . substr($aadhaar, -4);
                                    @endphp
                                    {{ $maskedAadhaar }}
                                @else
                                    N/A
                                @endif
                            </td>
                            <!-- Address -->
                            <td class="px-6 py-4 text-gray-600 dark:text-gray-400 text-xs">
                                @php
                                    $dist = $districtsMap[$ben->lgd_district_code] ?? $ben->lgd_district_code;
                                    $block = $blocksMap[$ben->lgd_block_mc_code] ?? $ben->lgd_block_mc_code;
                                    $gp = $gpsMap[$ben->lgd_gp_ward_code] ?? $ben->lgd_gp_ward_code;
                                    $addressParts = array_filter([$dist, $block, $gp]);
                                    $fullAddress = implode(', ', $addressParts);
                                @endphp
                                {{ $fullAddress ?: 'N/A' }}
                            </td>
                            <td class="py-2.5 px-4 font-mono">                              
                                <span>{{ !empty($ben->mobile_no) ? $ben->mobile_no : 'N/A' }}</span>
                            </td>
                            <!-- Mode -->
                            <td class="px-6 py-4 text-gray-700 dark:text-gray-300 font-bold text-xs">
                                @if($ben->create_mode == 'C')
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-md text-[11px] font-bold bg-blue-50 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300 border border-blue-200 dark:border-blue-800/50 shadow-sm">
                                        Citizen Portal
                                    </span>
                                @elseif(in_array(strtolower($ben->create_mode), ['o', 'O']))
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-md text-[11px] font-bold bg-purple-50 text-purple-700 dark:bg-purple-900/30 dark:text-purple-300 border border-purple-200 dark:border-purple-800/50 shadow-sm">
                                        Office
                                    </span>
                                @else
                                    {{ $ben->create_mode ?? 'N/A' }}
                                @endif
                            </td>
                            <!-- Action -->
                            @if (\App\Helpers\WorkFlowPermissionHelper::canDownloadApplication())
                                <td class="px-6 py-4 text-center">
                                    <div class="flex items-center justify-center gap-2">
                                        <button wire:click.stop="downloadApplication('{{ $ben->family_id }}')"
                                            wire:loading.attr="disabled"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold rounded-lg shadow-sm transition-colors focus:ring-2 focus:ring-amber-500 focus:outline-none disabled:opacity-75">
                                            <svg wire:loading.remove wire:target="downloadApplication('{{ $ben->family_id }}')"
                                                class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                            </svg>
                                            <svg wire:loading wire:target="downloadApplication('{{ $ben->family_id }}')"
                                                class="animate-spin w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                            </svg>
                                            <span wire:loading.remove wire:target="downloadApplication('{{ $ben->family_id }}')">Download</span>
                                            <span wire:loading wire:target="downloadApplication('{{ $ben->family_id }}')">Downloading...</span>
                                        </button>
                                    </div>
                                </td>
                            @endif
                        </tr>

                        @if($expandedFamilyId === (string) $ben->family_id)
                            <tr class="bg-amber-50/10 dark:bg-gray-900/40">
                                <td colspan="{{ \App\Helpers\WorkFlowPermissionHelper::canDownloadApplication() ? 5 : 4 }}" class="px-6 py-4 border-b border-orange-100/60 dark:border-gray-750">
                                    <div class="pl-6 border-l-2 border-amber-300 dark:border-amber-700 ml-2">
                                        <h4 class="text-xs font-bold text-gray-700 dark:text-gray-300 mb-3 uppercase tracking-wider flex items-center gap-2">
                                            <svg class="w-4 h-4 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                                            </svg>
                                            Family Members
                                        </h4>
                                        @if(count($familyMembers) > 0)
                                            <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 w-full">
                                                <table class="min-w-full text-xs text-left text-gray-600 dark:text-gray-400 mobile-card-table">
                                                    <thead class="bg-gray-50 dark:bg-gray-900/50 text-gray-700 dark:text-gray-300 border-b border-gray-200 dark:border-gray-700">
                                                        <tr>
                                                            <th class="py-2 px-4 font-semibold">Application ID</th>
                                                            <th class="py-2 px-4 font-semibold">Member ID</th>
                                                            <th class="py-2 px-4 font-semibold">Name</th>
                                                            <th class="py-2 px-4 font-semibold">Relation</th>
                                                            <th class="py-2 px-4 font-semibold">Aadhaar</th>
                                                            <th class="py-2 px-4 font-semibold">Mobile</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody class="divide-y divide-gray-100 dark:divide-gray-750">
                                                        @foreach($familyMembers as $member)
                                                            <tr wire:key="family-member-{{ $loop->index }}" class="hover:bg-gray-50 dark:hover:bg-gray-800/80 transition-colors">
                                                                <td class="py-2 px-4 font-mono">{{ ($member['created_by_dist_code'] ?? '') . ($member['app_serial'] ?? '') ?: 'N/A' }}</td>
                                                                <td class="py-2 px-4 font-mono">{{ ($member['created_by_dist_code'] ?? '') . ($member['family_serial'] ?? '') ?: 'N/A' }}</td>
                                                                <td class="py-2.5 px-4 font-medium text-gray-800 dark:text-gray-200">{{ $member['member_name'] ?? 'N/A' }}</td>
                                                                <td class="py-2.5 px-4">
                                                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-medium bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300">
                                                                        {{ $member['relation_with_head_of_family'] ?? 'N/A' }}
                                                                    </span>
                                                                </td>
                                                                <td class="py-2.5 px-4 font-mono">
                                                                    <div class="flex items-center gap-2">
                                                                        <span>
                                                                            @if(in_array($loop->index, $unmaskedFamilyAadhaars))
                                                                                {{ $member['aadhaar_no'] }}
                                                                            @else
                                                                                {{ 'XXXX - XXXX - ' . substr($member['aadhaar_no'], -4) }}
                                                                            @endif
                                                                        </span>
                                                                        <button wire:click.prevent="toggleFamilyAadhaar({{ $loop->index }})" class="text-[10px] text-blue-600 hover:text-blue-800 focus:outline-none bg-blue-50 dark:bg-gray-900 px-1.5 py-0.5 rounded border border-blue-100 dark:border-gray-700 transition-colors">
                                                                            @if(in_array($loop->index, $unmaskedFamilyAadhaars))
                                                                                Mask
                                                                            @else
                                                                                UnMask
                                                                            @endif
                                                                        </button>
                                                                    </div>
                                                                </td>
                                                                <td class="py-2.5 px-4 font-mono">{{ !empty($member['mobile_no']) ? $member['mobile_no'] : 'N/A' }}</td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        @else
                                            <div class="flex items-center gap-2 text-sm text-amber-600 dark:text-amber-500 bg-amber-50 dark:bg-amber-900/20 p-3 rounded-lg border border-amber-100 dark:border-amber-900/30">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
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
                            <td colspan="{{ \App\Helpers\WorkFlowPermissionHelper::canDownloadApplication() ? 5 : 4 }}" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
                                <div class="flex flex-col items-center justify-center space-y-2">
                                    <svg class="h-12 w-12 text-gray-300 dark:text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 13h6m-3-3v6m-9 1V4a2 2 0 012-2h6l2 2h6a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z" />
                                    </svg>
                                    <span class="font-medium text-sm text-gray-400">No beneficiaries found.</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <!-- Pagination Links Centered at Bottom -->
        @if ($beneficiaries->hasPages())
            <div class="px-6 py-4 border-t border-gray-150 dark:border-gray-750 bg-gray-50/50 dark:bg-gray-900/30 flex justify-center">
                <div class="text-xs">
                    {{ $beneficiaries->links('vendor.livewire.simple') }}
                </div>
            </div>
        @endif
    </div>
</div>
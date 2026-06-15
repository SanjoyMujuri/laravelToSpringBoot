<div class="w-full">
    <div class="mb-4">
        <livewire:filter-lgd-master :button_show="1" />
    </div>

    <div class="mb-4 flex flex-wrap justify-between items-center gap-4">
        <div class="w-full md:w-1/3">
            <input type="text" wire:model.live.debounce.500ms="search" placeholder="Search by App ID or Name..."
                class="w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring focus:ring-orange-200 focus:ring-opacity-50 text-sm">
        </div>
        <div class="flex items-center gap-4 text-sm text-gray-600">
            <div class="flex items-center gap-2">
                <span class="font-medium text-xs text-gray-500">Rows per page:</span>
                <select wire:model.live="perPage" class="rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring focus:ring-orange-200 focus:ring-opacity-50 text-xs font-semibold py-1.5 pl-3 pr-8">
                    @foreach([10, 20, 30, 50, 100] as $limit)
                    <option value="{{ $limit }}">{{ $limit }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <div class="bg-white shadow overflow-x-auto w-full sm:rounded-lg">
        <table class="min-w-full divide-y divide-gray-200 whitespace-nowrap">
            <thead class="bg-gray-50">
                <tr>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Name
                    </th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Aadhar No
                    </th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Address
                    </th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Mode
                    </th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse ($beneficiaries as $ben)
                <tr>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                        <div class="flex items-center gap-2">
                            <div x-on:click="Livewire.dispatch('showLoader')" wire:click="toggleFamilyMembers('{{ $ben->family_id }}')" class="cursor-pointer flex-shrink-0 w-6 h-6 rounded-full bg-orange-50 flex items-center justify-center text-orange-500 border border-orange-100 transition-all duration-200 {{ $expandedFamilyId === (string) $ben->family_id ? 'rotate-90 bg-orange-100 shadow-sm' : 'hover:bg-orange-100' }}">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7" />
                                </svg>
                            </div>
                            <span>{{ $ben->ben_name ?? 'N/A' }}</span>
                        </div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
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
                    <td class="px-6 py-4 text-sm text-gray-900">
                        @php
                        $dist = $districtsMap[$ben->lgd_district_code] ?? $ben->lgd_district_code;
                        $block = $blocksMap[$ben->lgd_block_mc_code] ?? $ben->lgd_block_mc_code;
                        $gp = $gpsMap[$ben->lgd_gp_ward_code] ?? $ben->lgd_gp_ward_code;
                        $addressParts = array_filter([$dist, $block, $gp]);
                        $fullAddress = implode(', ', $addressParts);
                        @endphp
                        {{ $fullAddress ?: 'N/A' }}
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                        @if($ben->create_mode == 'C')
                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                            Citizen Portal
                        </span>
                        @elseif(in_array(strtolower($ben->create_mode), ['o', 'O']))
                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800">
                            Office
                        </span>
                        @else
                        {{ $ben->create_mode ?? 'N/A' }}
                        @endif
                    </td>
                </tr>

                @if($expandedFamilyId === (string) $ben->family_id)
                <tr class="bg-gray-50">
                    <td colspan="4" class="px-6 py-4 border-b border-gray-200">
                        <div class="pl-8 border-l-2 border-orange-300 ml-2">
                            <h4 class="text-xs font-bold text-gray-700 mb-3 uppercase tracking-wider flex items-center gap-2">
                                <svg class="w-4 h-4 text-orange-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                                </svg>
                                Family Members
                            </h4>
                            @if(count($familyMembers) > 0)
                            <div class="overflow-x-auto w-full rounded-lg border border-gray-200 bg-white">
                                <table class="min-w-full text-xs text-left text-gray-600 whitespace-nowrap">
                                    <thead class="bg-gray-100 text-gray-700 border-b border-gray-200">
                                        <tr>
                                            <th class="py-2 px-4 font-semibold">Application ID</th>
                                            <th class="py-2 px-4 font-semibold">Member ID</th>
                                            <th class="py-2 px-4 font-semibold">Name</th>
                                            <th class="py-2 px-4 font-semibold">Relation</th>
                                            <th class="py-2 px-4 font-semibold">Aadhaar</th>
                                            <th class="py-2 px-4 font-semibold">Mobile</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100">
                                        @foreach($familyMembers as $member)
                                        <tr wire:key="family-member-{{ $loop->index }}" class="hover:bg-gray-50 transition-colors">
                                            <td class="py-2 px-4 font-mono">{{ ($member['created_by_dist_code'] ?? '') . ($member['app_serial'] ?? '') ?: 'N/A' }}</td>
                                            <td class="py-2 px-4 font-mono">{{ ($member['created_by_dist_code'] ?? '') . ($member['family_serial'] ?? '') ?: 'N/A' }}</td>
                                            <td class="py-2 px-4 font-medium text-gray-800">{{ $member['member_name'] ?? 'N/A' }}</td>
                                            <td class="py-2 px-4">
                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-medium bg-blue-100 text-blue-800">
                                                    {{ $member['relation_with_head_of_family'] ?? 'N/A' }}
                                                </span>
                                            </td>
                                            <td class="py-2 px-4 font-mono">
                                                @if(!empty($member['aadhaar_no']))
                                                <div class="flex items-center gap-2">
                                                    <span>
                                                        @if(in_array($loop->index, $unmaskedFamilyAadhaars))
                                                        {{ $member['aadhaar_no'] }}
                                                        @else
                                                        {{ 'XXXX - XXXX - ' . substr($member['aadhaar_no'], -4) }}
                                                        @endif
                                                    </span>
                                                    <button wire:click.prevent="toggleFamilyAadhaar({{ $loop->index }})" class="text-[10px] text-blue-600 hover:text-blue-800 focus:outline-none bg-blue-50 px-1.5 py-0.5 rounded border border-blue-100 transition-colors">
                                                        @if(in_array($loop->index, $unmaskedFamilyAadhaars))
                                                        Mask
                                                        @else
                                                        UnMask
                                                        @endif
                                                    </button>
                                                </div>
                                                @else
                                                N/A
                                                @endif
                                            </td>
                                            <td class="py-2 px-4 font-mono">{{ !empty($member['mobile_no']) ? $member['mobile_no'] : 'N/A' }}</td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            @else
                            <div class="flex items-center gap-2 text-sm text-orange-600 bg-orange-50 p-3 rounded-lg border border-orange-100">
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
                    <td colspan="4" class="px-6 py-4 whitespace-nowrap text-sm text-center text-gray-500">
                        No beneficiaries found.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4 bg-white px-4 py-3 flex items-center justify-between border-t border-gray-200 sm:px-6 rounded-lg shadow-sm">
        <div class="hidden sm:flex-1 sm:flex sm:items-center sm:justify-between">
            <div>
                <p class="text-xs text-gray-700">
                    Showing <span class="font-medium">{{ $beneficiaries->firstItem() ?? 0 }}</span> to <span class="font-medium">{{ $beneficiaries->lastItem() ?? 0 }}</span> of <span class="font-medium">{{ number_format($beneficiaries->total()) }}</span> results
                </p>
            </div>
            <div>
                {{ $beneficiaries->links() }}
            </div>
        </div>
        <div class="sm:hidden w-full">
            {{ $beneficiaries->links() }}
        </div>
    </div>
</div>
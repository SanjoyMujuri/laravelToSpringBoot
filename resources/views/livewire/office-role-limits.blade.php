<div>
    <!-- Top Header Card -->
    <div class="bg-[#fdfefe] border border-gray-100 shadow-sm rounded-lg mb-6">
        <div class="flex justify-between items-center p-4 px-6">
            <div class="flex items-center">
                <div class="flex justify-center items-center mr-4 w-11 h-11 bg-orange-50 text-orange-600 border border-orange-100 rounded-md">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-6 h-6">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21M3 3h12m-.75 4.5H21m-3.75 3.75h.008v.008h-.008v-.008zm0 3h.008v.008h-.008v-.008zm0 3h.008v.008h-.008v-.008z" />
                    </svg>
                </div>
                <div>
                    <h5 class="mb-0 font-bold text-slate-800 text-lg">Office Wise Role Limits</h5>
                    <div class="text-gray-500 text-xs mt-0.5">Manage operator, verifier and enquiry officer limits</div>
                </div>
            </div>
            <a href="{{ route('dashboard') }}" class="text-white px-5 py-2 rounded-full flex items-center transition hover:bg-cyan-600 bg-[#0aa5b6] text-sm font-medium shadow-sm">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4 mr-2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                </svg> Back
            </a>
        </div>
    </div>

    <!-- Main Content Card -->
    <div class="bg-white border border-gray-100 shadow-sm rounded-xl overflow-hidden">
        <div class="p-6">
            @if (session()->has('message'))
            <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg mb-6 flex items-center shadow-sm" role="alert">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-6 h-6 mr-3">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span class="block sm:inline font-medium">{{ session('message') }}</span>
            </div>
            @endif

            <!-- Filter Row -->
            <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
                <!-- Search Input -->
                <div class="relative w-full sm:w-auto flex-grow sm:max-w-xs md:max-w-sm">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-5 h-5 absolute text-orange-600 left-4 top-1/2 -translate-y-1/2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                    </svg>
                    <input type="text" class="w-full border border-orange-200 text-slate-700 pl-11 pr-4 py-2 rounded-full focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent shadow-sm text-sm" placeholder="Search by office or district..." wire:model.live.debounce.300ms="search">
                </div>

                <div class="flex items-center flex-wrap gap-4">
                    <!-- Sync Limits Button -->
                    <!-- <button
                        wire:click="syncLimits"
                        wire:confirm="This will sync ALL offices: if current user count > 10, that count will be set; otherwise 10 will be set. Continue?"
                        class="text-white px-4 py-1.5 shadow-sm flex items-center bg-[#0aa5b6] hover:bg-[#0891a0] transition-colors rounded-full font-medium text-sm">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4 mr-1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                        </svg> Sync Limits
                    </button> -->

                    <!-- District Select -->
                    <div class="flex items-center">
                        <span class="text-slate-500 mr-2 text-sm font-semibold">District:</span>
                        <select class="border border-orange-200 text-slate-700 bg-white rounded-md py-1.5 pl-3 pr-8 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent shadow-sm" wire:model.live="selectedDistrict">
                            @if(count($districts) > 1)
                            <option value="">All Districts</option>
                            @endif
                            @foreach($districts as $district)
                            <option value="{{ $district->id }}">{{ $district->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Office Type Select -->
                    <div class="flex items-center">
                        <span class="text-slate-500 mr-2 text-sm font-semibold">Office Type:</span>
                        <select class="border border-orange-200 text-slate-700 bg-white rounded-md py-1.5 pl-3 pr-8 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent shadow-sm" wire:model.live="selectedOfficeType">
                            <option value="">All Types</option>
                            @foreach($officeTypes as $type)
                            <option value="{{ $type->code }}">{{ $type->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Rows per page -->
                    <div class="flex items-center">
                        <span class="text-slate-500 mr-2 text-sm font-semibold">Rows:</span>
                        <select class="border border-orange-200 text-slate-700 bg-white rounded-md py-1.5 pl-3 pr-8 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent shadow-sm" wire:model.live="perPage">
                            <option value="10">10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                        </select>
                    </div>

                    <!-- Reset Filters Button -->
                    <button wire:click="resetFilters" class="flex items-center text-orange-600 bg-orange-50 hover:bg-orange-100 border border-orange-200 px-3 py-1.5 rounded-md shadow-sm text-sm font-medium transition" title="Reset Filters">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4 mr-1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                        </svg> Reset
                    </button>

                    <!-- Showing count -->
                    <div class="flex items-center px-3 py-1.5 bg-orange-50 border border-orange-100 rounded-full shadow-sm">
                        <span class="text-orange-500 text-[8px] mr-1.5">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-2 h-2">
                                <circle cx="12" cy="12" r="12" />
                            </svg>
                        </span>
                        <span class="text-xs font-bold text-orange-800 whitespace-nowrap">Showing {{ $offices->firstItem() ?? 0 }} - {{ $offices->lastItem() ?? 0 }} of {{ $offices->total() }}</span>
                    </div>
                </div>
            </div>

            <!-- Table -->
            <div class="overflow-x-auto rounded-lg shadow-sm border border-slate-200">
                <table class="w-full text-left border-collapse bg-white">
                    <thead class="bg-[#a03c17] text-white">
                        <tr class="text-xs uppercase tracking-wider">
                            <th class="py-4 px-4 font-semibold w-[20%]">OFFICE DETAILS</th>
                            <th class="py-4 px-4 font-semibold w-[14%]">LOCATION</th>
                            <th class="py-4 px-2 font-semibold text-center w-[8%]">PRESENT<br>OPERATORS</th>
                            <th class="py-4 px-2 font-semibold text-center w-[8%]">MAX<br>OPERATORS</th>
                            <th class="py-4 px-2 font-semibold text-center w-[8%]">PRESENT<br>VERIFIERS</th>
                            <th class="py-4 px-2 font-semibold text-center w-[8%]">MAX<br>VERIFIERS</th>
                            <th class="py-4 px-2 font-semibold text-center w-[9%]">PRESENT<br>DELEGATED<br>VERIFIERS</th>
                            <th class="py-4 px-2 font-semibold text-center w-[9%]">MAX<br>DELEGATED<br>VERIFIERS</th>
                            <th class="py-4 px-2 font-semibold text-center w-[8%]">PRESENT<br>ENQUIRY OFFICER</th>
                            <th class="py-4 px-2 font-semibold text-center w-[8%]">MAX<br>ENQUIRY OFFICER</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($offices as $office)
                        <tr wire:key="office-{{ $office->id }}" class="hover:bg-slate-50 transition duration-150 ease-in-out">
                            <td class="py-4 px-6">
                                <div class="flex items-center">
                                    <div class="flex justify-center items-center mr-4 w-8 h-8 border border-orange-200 bg-orange-50 text-orange-600 rounded-full shrink-0 shadow-sm">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
                                        </svg>
                                    </div>
                                    <div>
                                        <div class="font-bold text-slate-800 text-sm">{{ $office->name }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="py-4 px-6">
                                <div class="font-bold text-slate-700 uppercase text-[13px] tracking-wide">{{ $office->district->name ?? 'N/A' }}</div>
                                <div class="text-slate-500 uppercase text-xs mt-1 tracking-wide">{{ $office->officeType->name ?? 'N/A' }}</div>
                            </td>

                            <!-- Present Operators -->
                            <td class="py-4 px-4 text-center">
                                @if(in_array($office->office_type_id, [153, 154]))
                                <div class="inline-block border border-orange-200 rounded-md bg-slate-50 text-slate-500 shadow-sm w-24 py-2 text-sm font-medium">
                                    {{ $userCounts[$office->id]['operator'] }}
                                </div>
                                @else
                                <div class="text-center text-slate-400 font-medium">-</div>
                                @endif
                            </td>

                            <!-- Max Operators -->
                            <td class="py-4 px-4">
                                @if(in_array($office->office_type_id, [153, 154]))
                                <div class="mx-auto border border-orange-300 rounded-md bg-white shadow-sm focus-within:ring-2 focus-within:ring-orange-500 focus-within:border-transparent transition w-24 overflow-hidden">
                                    <input type="number" min="{{ max(0, $userCounts[$office->id]['operator']) }}" class="w-full border-0 text-center font-bold text-slate-800 py-2 text-sm focus:outline-none focus:ring-0 bg-transparent" wire:model="limits.{{ $office->id }}.max_operator">
                                </div>
                                @error('limits.'.$office->id.'.max_operator') <div class="text-red-500 text-[11px] mt-1.5 text-center font-medium">{{ $message }}</div> @enderror
                                @else
                                <div class="text-center text-slate-400 font-medium">-</div>
                                @endif
                            </td>

                            <!-- Present Verifiers -->
                            <td class="py-4 px-4 text-center">
                                @if(in_array($office->office_type_id, [153, 154]))
                                <div class="inline-block border border-orange-200 rounded-md bg-slate-50 text-slate-500 shadow-sm w-24 py-2 text-sm font-medium">
                                    {{ $userCounts[$office->id]['verifier'] }}
                                </div>
                                @else
                                <div class="text-center text-slate-400 font-medium">-</div>
                                @endif
                            </td>

                            <!-- Max Verifiers -->
                            <td class="py-4 px-4">
                                @if(in_array($office->office_type_id, [153, 154]))
                                <div class="mx-auto border border-orange-300 rounded-md bg-white shadow-sm focus-within:ring-2 focus-within:ring-orange-500 focus-within:border-transparent transition w-24 overflow-hidden">
                                    <input type="number" min="{{ max(0, $userCounts[$office->id]['verifier']) }}" class="w-full border-0 text-center font-bold text-slate-800 py-2 text-sm focus:outline-none focus:ring-0 bg-transparent" wire:model="limits.{{ $office->id }}.max_verifier">
                                </div>
                                @error('limits.'.$office->id.'.max_verifier') <div class="text-red-500 text-[11px] mt-1.5 text-center font-medium">{{ $message }}</div> @enderror
                                @else
                                <div class="text-center text-slate-400 font-medium">-</div>
                                @endif
                            </td>

                            <!-- Present Delegated Verifiers -->
                            <td class="py-4 px-4 text-center">
                                @if(in_array($office->office_type_id, [153, 154]))
                                <div class="inline-block border border-orange-200 rounded-md bg-slate-50 text-slate-500 shadow-sm w-24 py-2 text-sm font-medium">
                                    {{ $userCounts[$office->id]['delegated_verifier'] }}
                                </div>
                                @else
                                <div class="text-center text-slate-400 font-medium">-</div>
                                @endif
                            </td>

                            <!-- Max Delegated Verifiers -->
                            <td class="py-4 px-4">
                                @if(in_array($office->office_type_id, [153, 154]))
                                <div class="mx-auto border border-orange-300 rounded-md bg-white shadow-sm focus-within:ring-2 focus-within:ring-orange-500 focus-within:border-transparent transition w-24 overflow-hidden">
                                    <input type="number" min="{{ max(0, $userCounts[$office->id]['delegated_verifier']) }}" class="w-full border-0 text-center font-bold text-slate-800 py-2 text-sm focus:outline-none focus:ring-0 bg-transparent" wire:model="limits.{{ $office->id }}.max_delegated_verifier">
                                </div>
                                @error('limits.'.$office->id.'.max_delegated_verifier') <div class="text-red-500 text-[11px] mt-1.5 text-center font-medium">{{ $message }}</div> @enderror
                                @else
                                <div class="text-center text-slate-400 font-medium">-</div>
                                @endif
                            </td>

                            <!-- Present Enquiry -->
                            <td class="py-4 px-4 text-center">
                                @if(in_array($office->office_type_id, [156, 159]))
                                <div class="inline-block border border-orange-200 rounded-md bg-slate-50 text-slate-500 shadow-sm w-24 py-2 text-sm font-medium">
                                    {{ $userCounts[$office->id]['enquiry'] }}
                                </div>
                                @else
                                <div class="text-center text-slate-400 font-medium">-</div>
                                @endif
                            </td>

                            <!-- Max Enquiry -->
                            <td class="py-4 px-4">
                                @if(in_array($office->office_type_id, [156, 159]))
                                <div class="mx-auto border border-orange-300 rounded-md bg-white shadow-sm focus-within:ring-2 focus-within:ring-orange-500 focus-within:border-transparent transition w-24 overflow-hidden">
                                    <input type="number" min="{{ max(0, $userCounts[$office->id]['enquiry']) }}" class="w-full border-0 text-center font-bold text-slate-800 py-2 text-sm focus:outline-none focus:ring-0 bg-transparent" wire:model="limits.{{ $office->id }}.max_enquiry_officer">
                                </div>
                                @error('limits.'.$office->id.'.max_enquiry_officer') <div class="text-red-500 text-[11px] mt-1.5 text-center font-medium">{{ $message }}</div> @enderror
                                @else
                                <div class="text-center text-slate-400 font-medium">-</div>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="10" class="text-center py-12">
                                <div class="mb-4">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-12 h-12 text-slate-300 mx-auto">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 9.776c.112-.017.227-.026.344-.026h15.812c.117 0 .232.009.344.026m-16.5 0a2.25 2.25 0 00-1.883 2.542l.857 6a2.25 2.25 0 002.227 1.932H19.05a2.25 2.25 0 002.227-1.932l.857-6a2.25 2.25 0 00-1.883-2.542m-16.5 0V6A2.25 2.25 0 016 3.75h3.879a1.5 1.5 0 011.06.44l2.122 2.12a1.5 1.5 0 001.06.44H18A2.25 2.25 0 0120.25 9v.776" />
                                    </svg>
                                </div>
                                <div class="text-slate-500 font-medium text-sm">No offices found matching your criteria.</div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-6 flex justify-between items-center pt-2">
                <div class="w-full md:w-auto overflow-x-auto">
                    {{ $offices->links('vendor.livewire.simple') }}
                </div>
                <button wire:click="save" class="text-white px-6 py-2.5 shadow-md flex items-center bg-[#a03c17] hover:bg-[#853010] transition-colors rounded-full font-medium text-sm ml-4 shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5 mr-2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 3.75V16.5L12 14.25 7.5 16.5V3.75m9 0H18A2.25 2.25 0 0120.25 6v12A2.25 2.25 0 0118 20.25H6A2.25 2.25 0 013.75 18V6A2.25 2.25 0 016 3.75h1.5m9 0h-9" />
                    </svg> Save Changes
                </button>
            </div>
        </div>
    </div>
</div>
<div class="w-full space-y-4" wire:loading.class="opacity-60">
    {{-- Loading bar --}}
    <div wire:loading.flex wire:target="track, openMarkModal, submitMarking"
        class="h-1 w-full bg-gradient-to-r from-orange-500 via-amber-500 to-yellow-500
               animate-pulse rounded-t-2xl fixed top-0 left-0 z-50">
    </div>

    {{-- Main Search Card --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
        {{-- Card Header --}}
        <div class="px-6 py-4 flex flex-wrap items-center justify-between gap-3"
            style="background: linear-gradient(135deg, #b34700 0%, #e06b00 50%, #f5a623 100%);">
            <div>
                <h2 class="text-base font-bold text-white flex items-center gap-2">
                    <svg class="w-5 h-5 opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                    </svg>
                    JKS & PAE Marking Panel
                </h2>
                <p class="text-orange-100 text-xs mt-0.5">
                    Search and mark JKS (Janma Kalyan Scheme) or PAE (Physical Application Earlier) status of applicants
                </p>
            </div>
        </div>

        {{-- Form Section --}}
        <div class="p-6 bg-gray-50 dark:bg-gray-800/50 border-b border-gray-100 dark:border-gray-700">
            <form onsubmit="return validateJksPaeSearchForm(event)" wire:submit.prevent="track" class="space-y-4" x-data>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">

                    {{-- Column 1: District Dropdown --}}
                    <div>
                        <label for="selected_district" class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">
                            District <span class="text-red-500">*</span>
                        </label>
                        <select id="selected_district"
                            wire:model.live="selected_district"
                            @if($is_district_disabled) disabled @endif
                            onchange="let errDist = document.getElementById('error-district'); if(errDist) errDist.innerText = ''"
                            class="w-full px-4 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-orange-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white shadow-sm transition-all cursor-pointer disabled:bg-gray-100 disabled:text-gray-500 disabled:cursor-not-allowed">
                            <option value="">Select District</option>
                            @foreach($districts as $dist)
                                <option value="{{ $dist['lgd_code'] }}">{{ strtoupper($dist['name']) }}</option>
                            @endforeach
                        </select>
                        <span id="error-district" class="text-red-500 text-xs mt-1 font-semibold block"></span>
                        @error('selected_district') <span class="text-red-500 text-xs mt-1 font-semibold block">{{ $message }}</span> @enderror
                    </div>

                    {{-- Column 2: Search By Dropdown --}}
                    <div>
                        <label for="search_type" class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">
                            Search By <span class="text-red-500">*</span>
                        </label>
                        <select id="search_type" wire:model.live="search_type"
                            onchange="let errVal = document.getElementById('error-value'); if(errVal) errVal.innerText = ''"
                            class="w-full px-4 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-orange-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white shadow-sm transition-all cursor-pointer">
                            <option value="aadhaar_no">Aadhaar Number</option>
                            <option value="mobile_no">Mobile Number</option>
                            <option value="application_id">Application ID</option>
                        </select>
                        @error('search_type') <span class="text-red-500 text-xs mt-1 font-semibold block">{{ $message }}</span> @enderror
                    </div>

                    {{-- Column 3: Search Value Input --}}
                    <div>
                        <label for="search_value" class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">
                            <span x-text="$wire.search_type === 'application_id' ? 'Application ID' : ($wire.search_type === 'mobile_no' ? 'Mobile Number' : 'Aadhaar Number')">Aadhaar Number</span> <span class="text-red-500">*</span>
                        </label>
                        <input type="text" id="search_value" wire:model="search_value"
                            :maxlength="$wire.search_type === 'aadhaar_no' ? 12 : ($wire.search_type === 'mobile_no' ? 10 : 12)"
                            inputmode="numeric"
                            :placeholder="$wire.search_type === 'application_id' ? 'Enter 12-digit Application ID' : ($wire.search_type === 'mobile_no' ? 'Enter 10-digit Mobile Number' : 'Enter 12-digit Aadhaar Number')"
                            @input="let errVal = document.getElementById('error-value'); if(errVal) errVal.innerText = ''; $el.value = $el.value.replace(/[^0-9]/g, '')"
                            class="w-full px-4 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-orange-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white shadow-sm transition-all">
                        <span id="error-value" class="text-red-500 text-xs mt-1 font-semibold block"></span>
                        @error('search_value') <span class="text-red-500 text-xs mt-1 font-semibold block">{{ $message }}</span> @enderror
                    </div>
                </div>

                {{-- Action Buttons --}}
                <div class="flex flex-wrap gap-3 pt-2">
                    <button type="submit" wire:loading.attr="disabled"
                        class="inline-flex items-center gap-2 px-5 py-2
                               bg-orange-600 hover:bg-orange-700 disabled:opacity-75 disabled:cursor-not-allowed text-white text-sm font-bold rounded-lg
                               shadow-sm transition-all duration-200 transform hover:scale-[1.02]
                               focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-2 justify-center cursor-pointer">
                        <svg wire:loading wire:target="track" class="animate-spin w-4 h-4 text-white" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <svg wire:loading.remove wire:target="track" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <span>Search</span>
                    </button>

                    <button type="button" wire:click="resetSearch" wire:loading.attr="disabled"
                        class="inline-flex items-center gap-2 px-5 py-2
                               bg-gray-500 hover:bg-gray-600 disabled:opacity-75 disabled:cursor-not-allowed text-white text-sm font-bold rounded-lg
                               shadow-sm transition-all duration-200 transform hover:scale-[1.02]
                               focus:outline-none focus:ring-2 focus:ring-gray-400 focus:ring-offset-2 justify-center cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                        </svg>
                        <span>Reset</span>
                    </button>
                </div>
            </form>
        </div>

        {{-- Results Section --}}
        @if($searchResults !== null)
            @if(count($searchResults) > 0)
                <div>
                    {{-- Results heading --}}
                    <div class="flex items-center gap-3 px-6 pt-6 pb-4">
                        <span class="w-1 h-6 bg-orange-600 rounded-full"></span>
                        <h3 class="text-base font-extrabold text-gray-800 dark:text-gray-100 tracking-wide">
                            SEARCH RESULTS
                        </h3>
                    </div>

                    {{-- Scrollable table wrapper --}}
                    <div class="overflow-x-auto w-full">
                        <div class="inline-block min-w-full align-middle">
                            <div class="overflow-hidden border-t border-gray-100 dark:border-gray-700">
                                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-left text-sm text-gray-700 dark:text-gray-300">
                                    <thead class="bg-orange-50/80 dark:bg-gray-700/60 text-xs text-orange-900 dark:text-orange-300 uppercase font-bold tracking-wider border-b-2 border-orange-100 dark:border-gray-700">
                                        <tr>
                                            <th scope="col" class="px-6 py-3.5 whitespace-nowrap">Head of Family</th>
                                            <th scope="col" class="px-6 py-3.5 whitespace-nowrap">Aadhaar No</th>
                                            <th scope="col" class="px-6 py-3.5 whitespace-nowrap">Mobile No</th>
                                            <th scope="col" class="px-6 py-3.5 whitespace-nowrap">Location</th>
                                            <th scope="col" class="px-6 py-3.5 whitespace-nowrap">Created Mode</th>
                                            <th scope="col" class="px-6 py-3.5 whitespace-nowrap text-center">Marking Status</th>
                                            <th scope="col" class="px-6 py-3.5 text-center whitespace-nowrap">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700 bg-white dark:bg-gray-800">
                                        @foreach($searchResults as $result)
                                            <tr class="hover:bg-orange-50/20 dark:hover:bg-orange-950/5 transition-colors duration-150">
                                                <td class="px-6 py-4 whitespace-nowrap">
                                                    <div>
                                                        <div class="font-bold text-gray-900 dark:text-white">{{ $result->hof_name }}</div>
                                                        <div class="text-[10px] font-mono text-gray-500 dark:text-gray-400 mt-0.5">
                                                            ID: {{ $result->application_id }}
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="px-6 py-4 font-mono text-xs text-gray-600 dark:text-gray-400 whitespace-nowrap">
                                                    {{ $result->hof_aadhaar ? 'XXXX-XXXX-' . substr($result->hof_aadhaar, -4) : 'N/A' }}
                                                </td>
                                                <td class="px-6 py-4 font-medium text-gray-600 dark:text-gray-400 whitespace-nowrap">
                                                    {{ $result->contact_no ?? 'N/A' }}
                                                </td>
                                                <td class="px-6 py-4 text-xs whitespace-nowrap">
                                                    <div class="font-semibold text-gray-800 dark:text-gray-200">
                                                        DISTRICT: {{ $districtsMap[$result->lgd_district_code] ?? $result->lgd_district_code }}
                                                    </div>
                                                    <div class="text-[10px] text-gray-500 mt-0.5 uppercase">
                                                        BLOCK: {{ $blocksMap[$result->lgd_block_mc_code] ?? $result->lgd_block_mc_code }} | 
                                                        GP/WARD: {{ $gpsMap[$result->lgd_gp_ward_code] ?? $result->lgd_gp_ward_code }}
                                                    </div>
                                                </td>
                                                <td class="px-6 py-4 whitespace-nowrap text-center">
                                                    @if(strtolower($result->create_mode) === 'c')
                                                        <span class="px-2 py-0.5 rounded text-xs font-bold bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400">
                                                            Citizen
                                                        </span>
                                                    @elseif(strtolower($result->create_mode) === 'o')
                                                        <span class="px-2 py-0.5 rounded text-xs font-bold bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400">
                                                            Office
                                                        </span>
                                                    @else
                                                        <span class="px-2 py-0.5 rounded text-xs font-bold bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-400">
                                                            {{ strtoupper($result->create_mode ?? 'N/A') }}
                                                        </span>
                                                    @endif
                                                </td>
                                                <td class="px-6 py-4 text-center whitespace-nowrap">
                                                    @if(!empty($result->jks_id))
                                                        @if($result->jks_id === '0000000000000')
                                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-200 dark:bg-amber-900/30 dark:text-amber-400 dark:border-amber-800">
                                                                Physical App Earlier (PAE)
                                                            </span>
                                                        @elseif($result->jks_id === '9999999999999' || $result->jks_id === '9999999999')
                                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-purple-100 text-purple-800 border border-purple-200 dark:bg-purple-900/30 dark:text-purple-400 dark:border-purple-800">
                                                                Prioritized Application
                                                            </span>
                                                        @else
                                                            <div class="inline-block text-left">
                                                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200 dark:bg-emerald-900/30 dark:text-emerald-400 dark:border-emerald-800">
                                                                    JKS Marked
                                                                </span>
                                                                <div class="text-[9px] font-mono text-gray-500 mt-1">
                                                                    ID: {{ $result->jks_id }}<br>
                                                                    Date: {{ \Carbon\Carbon::parse($result->jks_date)->format('d-M-Y') }}
                                                                </div>
                                                            </div>
                                                        @endif
                                                    @else
                                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-400">
                                                            Pending Marking
                                                        </span>
                                                    @endif
                                                </td>
                                                <td class="px-6 py-4 text-center whitespace-nowrap">
                                                    <button type="button" wire:click="openMarkModal('{{ $result->family_id }}', '{{ $result->application_id }}', '{{ str_replace("'", "\\'", $result->hof_name) }}', '{{ $result->jks_id }}', '{{ $result->jks_date }}')"
                                                        wire:loading.attr="disabled"
                                                        class="inline-flex items-center gap-1 px-4 py-1.5 bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold rounded-lg shadow transition-all duration-200 transform hover:scale-105 cursor-pointer">
                                                        <svg wire:loading wire:target="openMarkModal('{{ $result->family_id }}', '{{ $result->application_id }}', '{{ str_replace("'", "\\'", $result->hof_name) }}', '{{ $result->jks_id }}', '{{ $result->jks_date }}')" class="animate-spin w-3 h-3 text-white" fill="none" viewBox="0 0 24 24">
                                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                                        </svg>
                                                        <svg wire:loading.remove wire:target="openMarkModal('{{ $result->family_id }}', '{{ $result->application_id }}', '{{ str_replace("'", "\\'", $result->hof_name) }}', '{{ $result->jks_id }}', '{{ $result->jks_date }}')" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                                        </svg>
                                                        <span>{{ !empty($result->jks_id) ? 'Update Mark' : 'Mark' }}</span>
                                                    </button>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            @else
                <div class="px-6 pb-6">
                    <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200/80 dark:border-amber-900/60 rounded-2xl p-5 shadow-sm transition-all duration-200 transform hover:scale-[1.01]">
                        <div class="flex items-start gap-4">
                            <div class="p-2.5 bg-amber-100 dark:bg-amber-900/40 rounded-xl text-amber-600 dark:text-amber-400 shrink-0 shadow-sm">
                                <svg class="w-6 h-6 animate-pulse" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                </svg>
                            </div>
                            <div class="space-y-1">
                                <h3 class="text-sm font-bold text-amber-900 dark:text-amber-300">No Records Found</h3>
                                <p class="text-xs text-amber-700 dark:text-amber-400 leading-relaxed font-medium">We couldn't find any matching applicant records for the entered search criteria within your assigned region. Please verify the Aadhaar, Mobile, or Application ID and try again.</p>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        @endif
    </div>

    {{-- Mark Dialog Modal --}}
    @if($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm overflow-y-auto">
            <div class="relative w-full max-w-xl bg-white dark:bg-gray-800 rounded-2xl shadow-2xl border border-gray-100 dark:border-gray-700 overflow-hidden transform transition-all">
                {{-- Modal Header --}}
                <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700 bg-gradient-to-r from-orange-600 to-amber-600 flex justify-between items-center text-white">
                    <div>
                        <h3 class="text-base font-bold">Mark Status</h3>
                        <p class="text-orange-100 text-xs mt-0.5">HOF: {{ $selectedFamilyHof }} | ID: {{ $selectedFamilyAppId }}</p>
                    </div>
                    <button type="button" wire:click="$set('showModal', false)" class="text-orange-100 hover:text-white transition-colors duration-150 cursor-pointer">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                {{-- Modal Body --}}
                <form wire:submit.prevent="submitMarking" class="p-6 space-y-4">
                    {{-- Mutually Exclusive Options Selector --}}
                    <div>
                        <span class="block text-xs font-extrabold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-2">Select Action Type</span>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            {{-- Option 1 --}}
                            <label class="flex flex-col p-3 border-2 rounded-xl cursor-pointer hover:bg-orange-50/10 transition-all select-none {{ $markingType === 'jks' ? 'border-orange-500 bg-orange-50/20 dark:bg-orange-950/10' : 'border-gray-200 dark:border-gray-700' }}">
                                <div class="flex items-center gap-2">
                                    <input type="radio" wire:model.live="markingType" value="jks" class="text-orange-600 focus:ring-orange-500">
                                    <span class="text-xs font-bold text-gray-900 dark:text-white">1. Mark as JKS</span>
                                </div>
                                <span class="text-[10px] text-gray-500 dark:text-gray-400 mt-1 pl-5">Enter JKS ID & date</span>
                            </label>

                            {{-- Option 2 --}}
                            <label class="flex flex-col p-3 border-2 rounded-xl cursor-pointer hover:bg-orange-50/10 transition-all select-none {{ $markingType === 'pae' ? 'border-orange-500 bg-orange-50/20 dark:bg-orange-950/10' : 'border-gray-200 dark:border-gray-700' }}">
                                <div class="flex items-center gap-2">
                                    <input type="radio" wire:model.live="markingType" value="pae" class="text-orange-600 focus:ring-orange-500">
                                    <span class="text-xs font-bold text-gray-900 dark:text-white">2. Physical App Earlier</span>
                                </div>
                                <span class="text-[10px] text-gray-500 dark:text-gray-400 mt-1 pl-5">Sets JKS ID to zeros</span>
                            </label>

                            {{-- Option 3 --}}
                            <label class="flex flex-col p-3 border-2 rounded-xl cursor-pointer hover:bg-purple-50/10 transition-all select-none {{ $markingType === 'prioritize' ? 'border-purple-500 bg-purple-50/20 dark:bg-purple-950/10' : 'border-gray-200 dark:border-gray-700' }}">
                                <div class="flex items-center gap-2">
                                    <input type="radio" wire:model.live="markingType" value="prioritize" class="text-purple-600 focus:ring-purple-500">
                                    <span class="text-xs font-bold text-gray-900 dark:text-white">3. Prioritize Application</span>
                                </div>
                                <span class="text-[10px] text-gray-500 dark:text-gray-400 mt-1 pl-5">Sets JKS ID to nines</span>
                            </label>
                        </div>
                    </div>

                    {{-- Conditional Inputs --}}
                    <div class="relative min-h-[145px]">
                        {{-- Loading spinner overlay for option toggle --}}
                        <div wire:loading.flex wire:target="markingType" class="absolute inset-0 bg-white/70 dark:bg-gray-800/70 z-10 flex-col items-center justify-center rounded-xl transition-all">
                            <svg class="animate-spin w-8 h-8 text-orange-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <span class="text-[10px] font-bold text-gray-500 dark:text-gray-400 mt-2 uppercase tracking-wider">Switching Option...</span>
                        </div>

                        @if($markingType === 'jks')
                            <div class="space-y-4 pt-2 border-t border-gray-100 dark:border-gray-700">
                                <div>
                                    <label for="jks_id" class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">
                                        JKS ID <span class="text-red-500">*</span>
                                    </label>
                                    <input type="text" id="jks_id" wire:model="jks_id"
                                        class="w-full px-4 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-orange-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white shadow-sm transition-all"
                                        placeholder="Enter JKS ID number">
                                    @error('jks_id') <span class="text-red-500 text-xs mt-1 font-semibold">{{ $message }}</span> @enderror
                                </div>

                                <div>
                                    <label for="jks_date" class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">
                                        JKS Date <span class="text-red-500">*</span>
                                    </label>
                                    <input type="date" id="jks_date" wire:model="jks_date" max="{{ date('Y-m-d') }}"
                                        class="w-full px-4 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-orange-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white shadow-sm transition-all">
                                    @error('jks_date') <span class="text-red-500 text-xs mt-1 font-semibold">{{ $message }}</span> @enderror
                                </div>
                            </div>
                        @elseif($markingType === 'pae')
                            <div class="p-3 bg-amber-50 dark:bg-amber-950/20 border border-amber-200/60 dark:border-amber-900/60 rounded-xl flex items-start gap-2.5">
                                <svg class="w-5 h-5 text-amber-600 dark:text-amber-400 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <div class="text-[11px] text-amber-800 dark:text-amber-300 font-medium">
                                    <p class="font-bold uppercase tracking-wider">Physical Application Earlier (PAE) Info</p>
                                    <p class="mt-1">Selecting this option will automatically mark the JKS ID as <code class="font-mono bg-amber-100/50 px-1 py-0.5 rounded font-bold">0000000000000</code> and JKS Date as today's date upon submission.</p>
                                </div>
                            </div>
                        @elseif($markingType === 'prioritize')
                            <div class="p-3 bg-purple-50 dark:bg-purple-950/20 border border-purple-200/60 dark:border-purple-900/60 rounded-xl flex items-start gap-2.5">
                                <svg class="w-5 h-5 text-purple-600 dark:text-purple-400 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <div class="text-[11px] text-purple-800 dark:text-purple-300 font-medium">
                                    <p class="font-bold uppercase tracking-wider">Prioritize Application Info</p>
                                    <p class="mt-1">Selecting this option will automatically mark the JKS ID as <code class="font-mono bg-purple-100/50 px-1 py-0.5 rounded font-bold">9999999999999</code> and JKS Date as today's date upon submission.</p>
                                </div>
                            </div>
                        @endif
                    </div>

                    {{-- Modal Footer --}}
                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100 dark:border-gray-700">
                        <button type="button" wire:click="$set('showModal', false)"
                            class="px-4 py-2 border border-gray-300 hover:bg-gray-50 text-gray-700 dark:text-gray-300 dark:border-gray-600 dark:hover:bg-gray-700 text-sm font-semibold rounded-lg shadow-sm transition-all duration-150 cursor-pointer">
                            Cancel
                        </button>
                        <button type="submit" wire:loading.attr="disabled"
                            class="px-5 py-2 bg-orange-600 hover:bg-orange-700 disabled:opacity-75 text-white text-sm font-bold rounded-lg shadow-sm transition-all duration-150 flex items-center justify-center gap-2 cursor-pointer">
                            <svg wire:loading wire:target="submitMarking" class="animate-spin w-4 h-4 text-white" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <span>Submit Marking</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <script>
        function validateJksPaeSearchForm(event) {
            let dist = document.getElementById('selected_district').value;
            let type = document.getElementById('search_type').value;
            let val = document.getElementById('search_value').value.trim();

            let errorDistrict = document.getElementById('error-district');
            let errorValue = document.getElementById('error-value');

            if (errorDistrict) errorDistrict.innerText = '';
            if (errorValue) errorValue.innerText = '';

            let hasError = false;
            if (!dist) {
                if (errorDistrict) errorDistrict.innerText = 'Please select a district.';
                hasError = true;
            }
            if (!val) {
                if (errorValue) errorValue.innerText = 'Please enter a search value.';
                hasError = true;
            } else {
                if (type === 'aadhaar_no' && val.length !== 12) {
                    if (errorValue) errorValue.innerText = 'Aadhaar Number must be a 12-digit number.';
                    hasError = true;
                } else if (type === 'mobile_no' && val.length !== 10) {
                    if (errorValue) errorValue.innerText = 'Mobile Number must be a 10-digit number.';
                    hasError = true;
                } else if (type === 'application_id') {
                    if (val.length !== 12 || !/^\d+$/.test(val)) {
                        if (errorValue) errorValue.innerText = 'Application ID must be a 12-digit number.';
                        hasError = true;
                    } else {
                        let prefix = parseInt(val.substring(0, 3), 10);
                        let distCode = parseInt(dist, 10);
                        if (prefix !== distCode) {
                            if (errorValue) errorValue.innerText = 'The Application ID does not match the selected district.';
                            hasError = true;
                        }
                    }
                }
            }

            if (hasError) {
                event.preventDefault();
                event.stopImmediatePropagation();
                return false;
            }
            return true;
        }
    </script>
</div>

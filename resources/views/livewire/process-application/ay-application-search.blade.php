<div class="w-full space-y-3" x-data="{ previewOpen: @entangle('showPreview'), finalConfirmOpen: @entangle('showFinalConfirmModal') }">
    {{-- Loading bar --}}
    <div wire:loading.flex wire:target="search"
        class="h-1 w-full bg-gradient-to-r from-orange-500 via-amber-500 to-yellow-500
               animate-pulse rounded-t-2xl fixed top-0 left-0 z-50">
    </div>

    {{-- Success Message Alert Banner --}}
    <div wire:key="success-banner-wrapper">
        @if($updateSuccessMsg)
            <div wire:key="update-success-alert" class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-800 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 flex items-center justify-between text-sm font-semibold shadow-sm">
                <div class="flex items-center gap-2">
                    <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>{{ $updateSuccessMsg }}</span>
                </div>
                <button type="button" wire:click="dismissUpdateSuccessMsg" class="text-emerald-600 dark:text-emerald-400 hover:text-emerald-800 text-xs font-bold cursor-pointer">Dismiss</button>
            </div>
        @endif
    </div>

    {{-- ══ MAIN SEARCH CARD ══════════════════════════════════════════════════ --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
        {{-- Card Header --}}
        <div class="px-6 py-4 flex flex-wrap items-center justify-between gap-3"
            style="background: linear-gradient(135deg, #b34700 0%, #e06b00 50%, #f5a623 100%);">
            <div>
                <h2 class="text-base font-bold text-white flex items-center gap-2">
                    <svg class="w-5 h-5 opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    Edit Non Applied Annapurna Application
                </h2>
                <p class="text-orange-100 text-xs mt-0.5">
                    Search and edit non-applied Annapurna Yojana applicants
                </p>
            </div>
            <x-form.back-button :url="route('dashboard')" />
        </div>

        {{-- Form Section --}}
        <div class="p-6 bg-gray-50 dark:bg-gray-800/50 border-b border-gray-100 dark:border-gray-700">
            <form onsubmit="return validateAYSearchForm(event)" wire:submit.prevent="search" class="space-y-4" x-data>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">

                    {{-- Column 1: District Dropdown --}}
                    <div>
                        <label for="selectedDistrict" class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">
                            District <span class="text-red-500">*</span>
                        </label>
                        <select id="selectedDistrict"
                            wire:model.live="selectedDistrict"
                            onchange="let errDist = document.getElementById('error-district'); if(errDist) errDist.innerText = ''"
                            class="w-full px-4 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-orange-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white shadow-sm transition-all cursor-pointer">
                            <option value="">Select District</option>
                            @foreach($districts as $dist)
                                <option value="{{ $dist['id'] }}">{{ strtoupper($dist['text']) }}</option>
                            @endforeach
                        </select>
                        <span id="error-district" class="text-red-500 text-xs mt-1 font-semibold block"></span>
                        @error('selectedDistrict') <span class="text-red-500 text-xs mt-1 font-semibold block">{{ $message }}</span> @enderror
                    </div>

                    {{-- Column 2: Search By Dropdown --}}
                    <div>
                        <label for="searchType" class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">
                            Search By <span class="text-red-500">*</span>
                        </label>
                        <select id="searchType"
                            wire:model.live="searchType"
                            onchange="let errType = document.getElementById('error-value'); if(errType) errType.innerText = ''"
                            class="w-full px-4 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-orange-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white shadow-sm transition-all cursor-pointer">
                            <option value="application_id">Application ID</option>
                            <option value="mobile_no">Mobile Number</option>
                            <option value="aadhaar_no">Aadhaar Number</option>
                        </select>
                        @error('searchType') <span class="text-red-500 text-xs mt-1 font-semibold block">{{ $message }}</span> @enderror
                    </div>

                    {{-- Column 3: Search Value Input --}}
                    <div>
                        <label for="searchValue" class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">
                            <span x-text="$wire.searchType === 'application_id' ? 'Application ID' : ($wire.searchType === 'mobile_no' ? 'Mobile Number' : 'Aadhaar Number')">Application ID</span> <span class="text-red-500">*</span>
                        </label>
                        <input
                            type="text"
                            id="searchValue"
                            wire:model="searchValue"
                            :maxlength="$wire.searchType === 'aadhaar_no' ? 12 : ($wire.searchType === 'mobile_no' ? 10 : 20)"
                            :inputmode="$wire.searchType === 'application_id' ? 'text' : 'numeric'"
                            :placeholder="$wire.searchType === 'application_id' ? 'Enter Application ID' : ($wire.searchType === 'mobile_no' ? 'Enter 10-digit Mobile Number' : 'Enter 12-digit Aadhaar Number')"
                            @input="let errVal = document.getElementById('error-value'); if(errVal) errVal.innerText = ''; if($wire.searchType !== 'application_id') $el.value = $el.value.replace(/[^0-9]/g, '')"
                            class="w-full px-4 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-orange-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white shadow-sm transition-all">
                        <span id="error-value" class="text-red-500 text-xs mt-1 font-semibold block"></span>
                        @error('searchValue') <span class="text-red-500 text-xs mt-1 font-semibold block">{{ $message }}</span> @enderror
                    </div>

                </div>

                {{-- Action Buttons Row --}}
                <div class="flex flex-wrap gap-3 pt-2">
                    {{-- Search Button --}}
                    <button type="submit" wire:loading.attr="disabled"
                        class="inline-flex items-center gap-2 px-5 py-2
                               bg-orange-600 hover:bg-orange-700 disabled:opacity-75 disabled:cursor-not-allowed text-white text-sm font-bold rounded-lg
                               shadow-sm transition-all duration-200 transform hover:scale-[1.02]
                               focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-2 justify-center cursor-pointer">
                        <svg wire:loading wire:target="search" class="animate-spin w-4 h-4 text-white" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <svg wire:loading.remove wire:target="search" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <span>Search</span>
                    </button>

                    {{-- Reset Button --}}
                    <button type="button" wire:click="clearSearch" wire:loading.attr="disabled"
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
    </div>

    {{-- ══ RESULTS ═══════════════════════════════════════════════════════ --}}
    @if($searched)
        <div wire:loading.remove wire:target="search">

            {{-- Error message --}}
            @if($errorMsg)
                <div class="flex items-center gap-3 p-4 bg-rose-50 dark:bg-rose-900/20 border border-rose-200 dark:border-rose-800 rounded-xl text-sm text-rose-700 dark:text-rose-300">
                    <svg class="w-5 h-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span class="font-semibold">{{ $errorMsg }}</span>
                </div>

            {{-- No results --}}
            @elseif(empty($results))
                <div class="bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-2xl p-12 text-center shadow-sm">
                    <svg class="h-14 w-14 text-gray-300 dark:text-gray-600 mx-auto mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <p class="font-bold text-gray-500 dark:text-gray-400">No applications found</p>
                    <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">Try searching with a different value or search type.</p>
                </div>

            @else
                {{-- Results meta --}}
                <div class="flex items-center justify-between mb-2">
                    <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-orange-100/80 dark:bg-orange-950/50 border border-orange-200/80 dark:border-orange-900/60 shadow-2xs">
                        <span class="w-2 h-2 rounded-full bg-orange-600 animate-pulse"></span>
                        <span class="text-xs font-bold text-orange-950 dark:text-orange-200">
                            {{ count($results) }} result(s) found
                        </span>
                        @if($searchTime)
                            <span class="text-xs font-mono font-medium text-orange-800/80 dark:text-orange-300/80 ml-1">• {{ $searchTime }}s</span>
                        @endif
                    </div>
                </div>

                {{-- ── Results List ───────────────────────────────────────── --}}
                <div class="space-y-4">
                    @foreach($results as $row)
                        @php
                            $familyId    = $row['family_id'];
                            $appId       = $row['application_id'] ?? '—';
                            $hofName     = $row['hof_name'] ?? '—';
                            $contactNo   = $row['contact_no'] ?? '—';
                            $hofAadhaar  = $row['hof_aadhaar'] ?? null;
                            $hofEpic     = $row['hof_epic'] ?? null;
                            $hofGenderRaw = $row['hof_gender'] ?? null;
                            $hofApplying = !empty($row['hof_applying_for_annapurna']);
                            $roleId      = (int) ($row['next_level_role_id'] ?? 0);
                            $distCode    = (int) ($row['lgd_district_code'] ?? $districtId);
                            $appStatus   = $row['application_status'] ?? 'Pending';
                            $isExpanded  = $expandedFamilyId === $familyId;

                            $formatGender = function(?string $g): string {
                                return match(strtoupper(trim((string)$g))) {
                                    'F', 'FEMALE' => 'Female',
                                    'M', 'MALE' => 'Male',
                                    'OTHERS', 'O' => 'Others',
                                    default => $g ?: '—'
                                };
                            };

                            $hofGender = $formatGender($hofGenderRaw);

                            $statusColor = match(true) {
                                $roleId === 30 => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800',
                                $roleId === 20 => 'bg-indigo-50 text-indigo-700 border-indigo-200 dark:bg-indigo-950/40 dark:text-indigo-300 dark:border-indigo-800',
                                $roleId === 18 => 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800',
                                $roleId < 0    => 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800',
                                $roleId === 7  => 'bg-orange-50 text-orange-700 border-orange-200 dark:bg-orange-950/40 dark:text-orange-300 dark:border-orange-800',
                                $roleId === 15 => 'bg-amber-100 text-amber-800 border-amber-300 dark:bg-amber-950/60 dark:text-amber-200 dark:border-amber-700',
                                default        => 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800',
                            };
                            $statusLabel = match(true) {
                                $roleId === 30 => 'Approved',
                                $roleId === 20 => 'Verified',
                                $roleId === 18 => 'Accepted',
                                $roleId < 0    => 'Rejected',
                                $roleId === 7  => 'Reverted',
                                $roleId === 11 => 'Sent for Enquiry',
                                $roleId === 15 => 'Enquiry Processed',
                                default        => 'In Process',
                            };
                        @endphp

                        <div wire:key="family-card-{{ $familyId }}" class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 hover:border-orange-300 dark:hover:border-orange-700/60 rounded-2xl shadow-sm hover:shadow-md transition-all duration-200 overflow-hidden">

                            {{-- ── Family row ──────────────────────────────────── --}}
                            <div wire:key="family-row-{{ $familyId }}" class="p-5 flex flex-wrap items-center justify-between gap-4">

                                {{-- Left: toggle + info --}}
                                <div class="flex items-center gap-3.5 flex-1 min-w-0">
                                    {{-- Toggle members --}}
                                    <button type="button"
                                        wire:click="toggleMembers('{{ $familyId }}', {{ $distCode }})"
                                        wire:loading.attr="disabled"
                                        title="{{ $isExpanded ? 'Collapse members' : 'Expand members' }}"
                                        class="flex-shrink-0 w-9 h-9 rounded-xl flex items-center justify-center transition-all duration-200 cursor-pointer disabled:opacity-75 {{ $isExpanded ? 'bg-orange-500 text-white shadow-md rotate-90' : 'bg-orange-50 text-orange-600 hover:bg-orange-100 dark:bg-gray-700 dark:text-orange-400' }}">
                                        <svg wire:loading.remove wire:target="toggleMembers('{{ $familyId }}', {{ $distCode }})" class="w-4 h-4 transition-transform duration-200" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/>
                                        </svg>
                                        <svg wire:loading wire:target="toggleMembers('{{ $familyId }}', {{ $distCode }})" class="animate-spin w-4 h-4 text-current" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                        </svg>
                                    </button>

                                    <div class="min-w-0 space-y-1">
                                        <div class="flex flex-wrap items-center gap-2.5">
                                            <span class="font-extrabold text-gray-900 dark:text-white text-base tracking-tight">{{ $hofName }}</span>
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-bold bg-purple-50 text-purple-700 border border-purple-200/60 dark:bg-purple-950/40 dark:text-purple-300 dark:border-purple-800">
                                                {{ $hofGender }}
                                            </span>
                                            <span class="inline-flex items-center gap-1.5 px-3 py-0.5 rounded-full text-[11px] font-extrabold uppercase tracking-wider border shadow-2xs {{ $statusColor }}">
                                                <span class="w-1.5 h-1.5 rounded-full bg-current"></span>
                                                {{ $statusLabel }}
                                            </span>
                                            @if($hofApplying)
                                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                                                    <svg class="w-3 h-3 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                                    Applying for Annapurna
                                                </span>
                                            @else
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-400 border border-gray-200 dark:border-gray-600">
                                                    Not Applying
                                                </span>
                                            @endif
                                        </div>
                                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-gray-500 dark:text-gray-400">
                                            <span class="inline-flex items-center gap-1 font-mono font-bold text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-700/60 px-2 py-0.5 rounded-md border border-gray-200/50 dark:border-gray-600/50">
                                                ID: {{ $appId }}
                                            </span>
                                            <span class="text-gray-300 dark:text-gray-600">•</span>
                                            <span class="inline-flex items-center gap-1 text-gray-600 dark:text-gray-300 font-medium">
                                                <svg class="w-3.5 h-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                                                Mobile: <strong class="text-gray-800 dark:text-gray-200">{{ $contactNo }}</strong>
                                            </span>
                                            @if($hofAadhaar)
                                                <span class="text-gray-300 dark:text-gray-600">•</span>
                                                <span class="inline-flex items-center gap-1 text-gray-600 dark:text-gray-300 font-mono">
                                                    <svg class="w-3.5 h-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>
                                                    Aadhaar: <strong class="text-gray-800 dark:text-gray-200 font-semibold">XXXX–XXXX–{{ substr($hofAadhaar, -4) }}</strong>
                                                </span>
                                            @endif
                                            @if($hofEpic)
                                                <span class="text-gray-300 dark:text-gray-600">•</span>
                                                <span class="inline-flex items-center gap-1 text-gray-600 dark:text-gray-300 font-mono">
                                                    <svg class="w-3.5 h-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"/></svg>
                                                    EPIC: <strong class="text-gray-800 dark:text-gray-200 font-bold">{{ $hofEpic }}</strong>
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                {{-- Right: action buttons --}}
                                <div class="flex items-center gap-2 flex-shrink-0">
                                    {{-- Preview button --}}
                                    <button type="button"
                                        wire:click="openPreview('{{ $familyId }}')"
                                        wire:loading.attr="disabled"
                                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-extrabold text-white bg-gradient-to-r from-violet-600 to-indigo-600 hover:from-violet-700 hover:to-indigo-700 shadow-md hover:shadow-lg transition-all duration-150 transform hover:scale-[1.02] cursor-pointer disabled:opacity-75">
                                        <svg wire:loading.remove wire:target="openPreview('{{ $familyId }}')" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                        <svg wire:loading wire:target="openPreview('{{ $familyId }}')" class="animate-spin w-3.5 h-3.5 text-white" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                        </svg>
                                        <span>Edit Details</span>
                                    </button>
                                </div>
                            </div>

                            {{-- ── Expanded members table ───────────────────────── --}}
                            @if($isExpanded)
                                <div wire:key="expanded-members-{{ $familyId }}" class="border-t border-gray-100 dark:border-gray-700 bg-gradient-to-b from-gray-50/90 to-white dark:from-gray-900/40 dark:to-gray-800 p-5 space-y-3">
                                    <div class="flex items-center justify-between">
                                        <h4 class="text-xs font-extrabold uppercase tracking-wider text-violet-700 dark:text-violet-400 flex items-center gap-2">
                                            <span class="p-1 bg-violet-100 dark:bg-violet-950/60 rounded-lg">
                                                <svg class="w-4 h-4 text-violet-600 dark:text-violet-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                            </span>
                                            Family Members (NON-HOF)
                                        </h4>
                                        <span class="text-[11px] font-bold text-violet-700 dark:text-violet-300 bg-violet-50 dark:bg-violet-950/40 px-2.5 py-1 rounded-full border border-violet-200/60 dark:border-violet-800">
                                            {{ count($familyMembers) }} member(s)
                                        </span>
                                    </div>

                                    @if(count($familyMembers) > 0)
                                        <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-xs">
                                            <table class="min-w-full text-xs text-left divide-y divide-gray-100 dark:divide-gray-700">
                                                <thead class="bg-gradient-to-r from-violet-50 via-purple-50 to-indigo-50 dark:from-gray-800 dark:to-gray-800 text-violet-900 dark:text-violet-300 font-extrabold uppercase tracking-wider text-[11px]">
                                                    <tr>
                                                        <th class="py-3 px-4">Name</th>
                                                        <th class="py-3 px-4">Gender</th>
                                                        <th class="py-3 px-4">Relation</th>
                                                        <th class="py-3 px-4">EPIC No</th>
                                                        <th class="py-3 px-4">Aadhaar</th>
                                                        <th class="py-3 px-4">Mobile</th>
                                                        <th class="py-3 px-4 text-center">Applying for Annapurna</th>
                                                        <th class="py-3 px-4 text-center">Status</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                                                    @foreach($familyMembers as $member)
                                                        @php
                                                            $mRoleId      = (int) ($member['next_level_role_id'] ?? 0);
                                                            $mGender      = $formatGender($member['gender'] ?? null);
                                                            $mEpic        = $member['epic_no'] ?? '—';
                                                            $mApplying    = !empty($member['applying_for_annapurna_bhandar']);
                                                            $mStatusLabel = match(true) {
                                                                $mRoleId === 30  => 'Approved',
                                                                $mRoleId === 20  => 'Verified',
                                                                $mRoleId === 18  => 'Accepted',
                                                                $mRoleId < 0     => 'Rejected',
                                                                $mRoleId === 7   => 'Reverted',
                                                                $mRoleId === 11  => 'Sent for Enquiry',
                                                                $mRoleId === 15  => 'Enquiry Processed',
                                                                $mRoleId === 17  => 'Locked (17)',
                                                                $mRoleId === 26  => 'Locked (26)',
                                                                $mRoleId === 27  => 'Locked (27)',
                                                                default          => 'In Process',
                                                            };
                                                            $mStatusColor = match(true) {
                                                                $mRoleId === 30 => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800',
                                                                $mRoleId === 20 => 'bg-indigo-50 text-indigo-700 border-indigo-200 dark:bg-indigo-950/40 dark:text-indigo-300 dark:border-indigo-800',
                                                                $mRoleId === 18 => 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800',
                                                                $mRoleId < 0    => 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800',
                                                                $mRoleId === 7  => 'bg-orange-50 text-orange-700 border-orange-200 dark:bg-orange-950/40 dark:text-orange-300 dark:border-orange-800',
                                                                $mRoleId === 15 => 'bg-amber-100 text-amber-800 border-amber-300 dark:bg-amber-950/60 dark:text-amber-200 dark:border-amber-700',
                                                                in_array($mRoleId, [17,26,27]) => 'bg-gray-100 text-gray-600 border-gray-200',
                                                                default         => 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800',
                                                            };
                                                        @endphp
                                                        <tr class="hover:bg-violet-50/40 dark:hover:bg-violet-900/10 transition-colors">
                                                            <td class="py-3 px-4 font-bold text-gray-900 dark:text-gray-100">
                                                                {{ $member['member_name'] ?? '—' }}
                                                            </td>
                                                            <td class="py-3 px-4 font-medium text-gray-700 dark:text-gray-300">
                                                                {{ $mGender }}
                                                            </td>
                                                            <td class="py-3 px-4">
                                                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold bg-sky-50 text-sky-700 border border-sky-200/60 dark:bg-sky-950/40 dark:text-sky-300 dark:border-sky-800">
                                                                    {{ $member['relation_with_head_of_family'] ?? '—' }}
                                                                </span>
                                                            </td>
                                                            <td class="py-3 px-4 font-mono text-xs font-bold text-gray-700 dark:text-gray-200">
                                                                {{ $mEpic }}
                                                            </td>
                                                            <td class="py-3 px-4 font-mono text-xs font-medium text-gray-600 dark:text-gray-300">
                                                                {{ !empty($member['aadhaar_no']) ? 'XXXX–XXXX–' . substr($member['aadhaar_no'], -4) : '—' }}
                                                            </td>
                                                            <td class="py-3 px-4 font-mono text-xs font-medium text-gray-600 dark:text-gray-300">
                                                                {{ $member['mobile_no'] ?? '—' }}
                                                            </td>
                                                            <td class="py-3 px-4 text-center">
                                                                @if($mApplying)
                                                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-emerald-100 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                                                                        <svg class="w-3 h-3 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                                                        Yes
                                                                    </span>
                                                                @else
                                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-400 border border-gray-200 dark:border-gray-600">
                                                                        No
                                                                    </span>
                                                                @endif
                                                            </td>
                                                            <td class="py-3 px-4 text-center">
                                                                <span class="inline-flex items-center gap-1.5 px-3 py-0.5 rounded-full border text-[11px] font-extrabold uppercase tracking-wider {{ $mStatusColor }}">
                                                                    <span class="w-1.5 h-1.5 rounded-full bg-current"></span>
                                                                    {{ $mStatusLabel }}
                                                                </span>
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    @else
                                        <div class="flex items-center gap-2 text-xs font-semibold text-amber-700 bg-amber-50 dark:bg-amber-950/40 p-3.5 rounded-xl border border-amber-200 dark:border-amber-800">
                                            <svg class="w-4 h-4 flex-shrink-0 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                            No other family members found.
                                        </div>
                                    @endif
                                </div>
                            @endif

                        </div>{{-- end family card --}}
                    @endforeach
                </div>{{-- end results list --}}
            @endif
        </div>{{-- end wire:loading.remove --}}


    @endif

    {{-- ══ PREVIEW PANEL — nested livewire always in DOM, Alpine controls visibility ══ --}}
    {{--
        IMPORTANT ARCHITECTURE NOTE:
        The nested <livewire:application-details> component is ALWAYS rendered (no @if).
        It is wrapped in wire:ignore so Livewire's morpher NEVER touches it.
        Alpine x-show controls all visibility — zero DOM insertions/removals = zero morph crashes.
    --}}
    <div wire:key="preview-panel-wrapper" x-show="previewOpen" x-cloak>
        <div class="bg-white dark:bg-gray-800 border border-violet-200 dark:border-violet-800 rounded-2xl shadow-lg overflow-hidden">

            {{-- Panel header --}}
            <div class="flex items-center justify-between px-5 py-3 bg-gradient-to-r from-violet-600 to-indigo-600 text-white">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span class="text-sm font-bold">Application Details Preview</span>
                </div>
                <button type="button" wire:click="closePreview" class="p-1 rounded-lg hover:bg-white/20 transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            {{-- Nested child — wire:ignore stops morph crashes AND prevents wire:model bleeding.    --}}
            {{-- Data is loaded via Livewire 'loadApplicationDetails' event from openPreview().      --}}
            <div class="p-4" wire:ignore>
                <livewire:a-y-application.application-details
                    wire:key="app-details-static"
                    :familyId="null"
                    :distCode="$this->effectiveDistrictId()"
                    :isApprover="false"
                    :isSearchEditFlow="true" />
            </div>

        </div>
    </div>

    {{-- ══ PENDING EDITS BAR — completely outside preview panel, Livewire can morph this safely ══ --}}
    @if(!empty($pendingMemberEdits))
        <div wire:key="pending-edits-bar-{{ count($pendingMemberEdits) }}" class="p-4 rounded-xl bg-gradient-to-r from-amber-500 via-orange-500 to-amber-600 text-white shadow-xl flex flex-wrap items-center justify-between gap-4 border-2 border-amber-300">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-white/20 flex items-center justify-center font-black text-base shadow-inner">
                    {{ count($pendingMemberEdits) }}
                </div>
                <div>
                    <h4 class="font-extrabold text-sm leading-tight flex items-center gap-2">
                        <span>Member Changes Staged</span>
                        <span class="px-2 py-0.5 rounded bg-white/20 text-[10px] uppercase font-bold tracking-wider">Draft</span>
                    </h4>
                    <p class="text-xs text-amber-100 font-medium">Click Final Submit to permanently save all staged changes to the database.</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" wire:click="clearPendingMemberEdits"
                    class="px-3.5 py-2 rounded-xl text-xs font-bold bg-white/20 hover:bg-white/30 text-white transition-colors cursor-pointer">
                    Discard
                </button>
                <button type="button" wire:click="openFinalConfirmModal"
                    class="px-6 py-2.5 rounded-xl text-xs font-black uppercase tracking-wider text-slate-900 bg-white hover:bg-amber-100 shadow-lg hover:shadow-xl transition-all flex items-center gap-2 cursor-pointer">
                    <svg class="w-4 h-4 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    Final Submit
                </button>
            </div>
        </div>
    @endif

    <template x-teleport="body" wire:ignore>
        <div x-show="finalConfirmOpen" wire:key="confirm-submit-modal" class="fixed inset-0 z-[99999999] flex items-center justify-center bg-black/80 backdrop-blur-md p-4 overflow-y-auto">
            <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl w-full max-w-md overflow-hidden border border-amber-200 dark:border-amber-800">
            {{-- Header --}}
            <div class="flex items-center justify-between px-5 py-4 bg-gradient-to-r from-amber-500 to-orange-600 text-white">
                <div class="flex items-center gap-2.5 font-bold text-sm">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Confirm Final Submit</span>
                </div>
                <button type="button" @click="$dispatch('closeFinalConfirmModal')" class="p-1 rounded-lg hover:bg-white/20 text-white transition-colors cursor-pointer">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            {{-- Body --}}
            <div class="p-6 text-center space-y-4">
                <div class="w-16 h-16 bg-amber-50 dark:bg-amber-950/30 rounded-full flex items-center justify-center mx-auto text-amber-500 border border-amber-200 dark:border-amber-800">
                    <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <h3 class="text-sm font-extrabold text-gray-900 dark:text-gray-100">Are you sure you want to proceed?</h3>
                <p class="text-xs font-semibold text-gray-500 dark:text-gray-400 leading-relaxed px-2">
                    All staged member edits will be permanently saved to the database. This action cannot be undone.
                </p>
            </div>
            {{-- Footer Buttons --}}
            <div class="flex items-center justify-center gap-3 px-5 py-4 bg-gray-50 dark:bg-gray-800/80 border-t border-gray-100 dark:border-gray-700">
                <button type="button" @click="$dispatch('closeFinalConfirmModal')"
                    class="px-4 py-2.5 rounded-xl text-xs font-bold text-gray-700 dark:text-gray-300 bg-gray-200 hover:bg-gray-300 dark:bg-gray-700 dark:hover:bg-gray-600 transition cursor-pointer w-28">
                    Go Back
                </button>
                <button type="button" @click="$dispatch('submitFinalMemberUpdates')"
                    wire:loading.attr="disabled"
                    class="px-5 py-2.5 rounded-xl text-xs font-black uppercase tracking-wider text-white bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 shadow-md transition flex items-center justify-center gap-1.5 cursor-pointer w-44 disabled:opacity-75">
                    <svg wire:loading.remove wire:target="submitFinalMemberUpdates" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    <svg wire:loading wire:target="submitFinalMemberUpdates" class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span>Confirm &amp; Submit</span>
                </button>
            </div>

            </div>
        </div>
    </template>

    {{-- ══ STANDALONE DEDICATED MEMBER EDIT MODAL COMPONENT ═══════════ --}}
    <div wire:ignore>
        <livewire:process-application.a-y-member-edit-modal />
    </div>

    <script>
        function validateAYSearchForm(event) {
            let dist = document.getElementById('selectedDistrict').value;
            let type = document.getElementById('searchType').value;
            let val = document.getElementById('searchValue').value.trim();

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
                } else if (type === 'application_id' && val.length < 4) {
                    if (errorValue) errorValue.innerText = 'Application ID must be at least 4 characters.';
                    hasError = true;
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

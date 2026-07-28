<div class="w-full space-y-6 relative" x-data="{ previewOpen: @entangle('showPreview') }">
    {{-- ══ HEADER CARD ══════════════════════════════════════════════════ --}}
    <div class="bg-white dark:bg-gray-800 shadow-sm border border-gray-100 dark:border-gray-700 rounded-2xl p-5 flex items-center justify-between">
        <div class="flex items-center space-x-3">
            <div class="p-2 bg-violet-50 dark:bg-violet-950/40 rounded-lg">
                <svg class="w-6 h-6 text-violet-700 dark:text-violet-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
            </div>
            <div>
                <h1 class="text-xl font-bold text-gray-900 dark:text-white">Application Search</h1>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5 font-medium">
                    Search by Application ID, Mobile Number, or Aadhaar — {{ config('jblbConf.headLine') }}
                </p>
            </div>
        </div>
        <x-form.back-button :url="route('dashboard')" />
    </div>

    {{-- Success Message Alert Banner --}}
    @if($updateSuccessMsg)
        <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-800 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 flex items-center justify-between text-sm font-semibold shadow-sm">
            <div class="flex items-center gap-2">
                <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>{{ $updateSuccessMsg }}</span>
            </div>
            <button type="button" wire:click="$set('updateSuccessMsg', null)" class="text-emerald-600 dark:text-emerald-400 hover:text-emerald-800 text-xs font-bold">Dismiss</button>
        </div>
    @endif

    {{-- ══ SEARCH FORM ══════════════════════════════════════════════════ --}}
    <div class="bg-white dark:bg-gray-800 shadow-sm border border-gray-200 dark:border-gray-700 rounded-xl p-6">
        <form wire:submit.prevent="search" x-data>
            {{-- 3 Column Inputs Row --}}
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-5">

                {{-- Column 1: District --}}
                <div>
                    <label for="selectedDistrict" class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">
                        District <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <select id="selectedDistrict"
                            wire:model.live="selectedDistrict"
                            class="w-full border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-2 text-sm bg-white dark:bg-gray-900 text-gray-800 dark:text-gray-200 focus:outline-none focus:border-orange-500 focus:ring-1 focus:ring-orange-500 shadow-sm appearance-none pr-8 cursor-pointer">
                            <option value="">-- Select District --</option>
                            @foreach($districts as $dist)
                                <option value="{{ $dist['id'] }}">{{ $dist['text'] }}</option>
                            @endforeach
                        </select>
                        <div class="absolute inset-y-0 right-0 flex items-center pr-2.5 pointer-events-none text-gray-400">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </div>
                    </div>
                    @error('selectedDistrict') <span class="text-rose-500 text-xs mt-1 block font-medium">{{ $message }}</span> @enderror
                </div>

                {{-- Column 2: Search By --}}
                <div>
                    <label for="searchType" class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">
                        Search By <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <select id="searchType"
                            wire:model.live="searchType"
                            x-model="$wire.searchType"
                            class="w-full border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-2 text-sm bg-white dark:bg-gray-900 text-gray-800 dark:text-gray-200 focus:outline-none focus:border-orange-500 focus:ring-1 focus:ring-orange-500 shadow-sm appearance-none pr-8 cursor-pointer">
                            <option value="application_id">Application ID</option>
                            <option value="mobile_no">Mobile Number</option>
                            <option value="aadhaar_no">Aadhaar Number</option>
                        </select>
                        <div class="absolute inset-y-0 right-0 flex items-center pr-2.5 pointer-events-none text-gray-400">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </div>
                    </div>
                    @error('searchType') <span class="text-rose-500 text-xs mt-1 block font-medium">{{ $message }}</span> @enderror
                </div>

                {{-- Column 3: Search Input Value --}}
                <div>
                    <label for="searchValue" class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">
                        <span x-text="$wire.searchType === 'application_id' ? 'Application ID' : ($wire.searchType === 'mobile_no' ? 'Mobile Number' : 'Aadhaar Number')">Application ID</span> <span class="text-red-500">*</span>
                    </label>
                    <input
                        type="text"
                        id="searchValue"
                        wire:model="searchValue"
                        :maxlength="$wire.searchType === 'aadhaar_no' ? 12 : ($wire.searchType === 'mobile_no' ? 10 : 20)"
                        :inputmode="$wire.searchType === 'application_id' ? 'text' : 'numeric'"
                        :placeholder="$wire.searchType === 'application_id' ? '306106442548' : ($wire.searchType === 'mobile_no' ? 'Enter 10-digit Mobile Number' : 'Enter 12-digit Aadhaar Number')"
                        @input="if($wire.searchType !== 'application_id') $event.target.value = $event.target.value.replace(/[^0-9]/g, '')"
                        class="w-full border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-2 text-sm bg-white dark:bg-gray-900 text-gray-800 dark:text-gray-200 focus:outline-none focus:border-orange-500 focus:ring-1 focus:ring-orange-500 shadow-sm">
                    @error('searchValue') <span class="text-rose-500 text-xs mt-1 block font-medium">{{ $message }}</span> @enderror
                </div>

            </div>

            {{-- Action Buttons Row --}}
            <div class="flex items-center gap-3">
                {{-- Search Button --}}
                <button type="submit"
                    wire:loading.attr="disabled"
                    class="inline-flex items-center gap-2 px-5 py-2 rounded-lg font-semibold text-sm text-white bg-[#fa541c] hover:bg-[#e04815] focus:ring-2 focus:ring-orange-400 transition shadow-sm cursor-pointer disabled:opacity-70">
                    <svg wire:loading.remove wire:target="search" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    <svg wire:loading wire:target="search" class="animate-spin w-4 h-4 text-white" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    Search
                </button>

                {{-- Reset Button --}}
                <button type="button"
                    wire:click="clearSearch"
                    wire:loading.attr="disabled"
                    class="inline-flex items-center gap-2 px-5 py-2 rounded-lg font-semibold text-sm text-white bg-[#64748b] hover:bg-[#475569] focus:ring-2 focus:ring-slate-400 transition shadow-sm cursor-pointer disabled:opacity-70">
                    <svg wire:loading.remove wire:target="clearSearch" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                    </svg>
                    <svg wire:loading wire:target="clearSearch" class="animate-spin w-4 h-4 text-white" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    Reset
                </button>
            </div>
        </form>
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
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs font-semibold text-gray-500 dark:text-gray-400">
                        {{ count($results) }} result(s) found
                        @if($searchTime)
                            &nbsp;•&nbsp;{{ $searchTime }}s
                        @endif
                    </span>
                </div>

                {{-- ── Results List ───────────────────────────────────────── --}}
                <div class="space-y-3">
                    @foreach($results as $row)
                        @php
                            $familyId    = $row['family_id'];
                            $appId       = $row['application_id'] ?? '—';
                            $hofName     = $row['hof_name'] ?? '—';
                            $contactNo   = $row['contact_no'] ?? '—';
                            $hofAadhaar  = $row['hof_aadhaar'] ?? null;
                            $roleId      = (int) ($row['next_level_role_id'] ?? 0);
                            $distCode    = (int) ($row['lgd_district_code'] ?? $districtId);
                            $appStatus   = $row['application_status'] ?? 'Pending';
                            $isExpanded  = $expandedFamilyId === $familyId;

                            $statusColor = match(true) {
                                $roleId === 30 => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                                $roleId === 20 => 'bg-indigo-100 text-indigo-800 border-indigo-200',
                                $roleId === 18 => 'bg-blue-100 text-blue-800 border-blue-200',
                                $roleId < 0    => 'bg-red-100 text-red-800 border-red-200',
                                $roleId === 7  => 'bg-orange-100 text-orange-800 border-orange-200',
                                default        => 'bg-amber-100 text-amber-800 border-amber-200',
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

                        <div class="bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-2xl shadow-sm overflow-hidden">

                            {{-- ── Family row ──────────────────────────────────── --}}
                            <div class="p-4 flex flex-wrap items-center justify-between gap-3">

                                {{-- Left: toggle + info --}}
                                <div class="flex items-center gap-3 flex-1 min-w-0">
                                    {{-- Toggle members --}}
                                    <button type="button"
                                        wire:click="toggleMembers('{{ $familyId }}', {{ $distCode }})"
                                        title="{{ $isExpanded ? 'Collapse members' : 'Expand members' }}"
                                        class="flex-shrink-0 w-8 h-8 rounded-full flex items-center justify-center border transition-all duration-200 {{ $isExpanded ? 'bg-violet-100 border-violet-300 text-violet-700 rotate-90' : 'bg-gray-50 border-gray-200 text-gray-500 hover:bg-violet-50 hover:border-violet-200 hover:text-violet-600 dark:bg-gray-700 dark:border-gray-600' }}">
                                        <svg class="w-4 h-4 transition-transform duration-200" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/>
                                        </svg>
                                    </button>

                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-bold text-gray-900 dark:text-white text-sm">{{ $hofName }}</span>
                                            <span class="text-[10px] font-extrabold tracking-wider uppercase px-2 py-0.5 rounded border {{ $statusColor }}">{{ $statusLabel }}</span>
                                        </div>
                                        <div class="flex flex-wrap items-center gap-x-3 gap-y-0.5 mt-0.5 text-xs text-gray-500 dark:text-gray-400 font-mono">
                                            <span>ID: <strong class="text-gray-700 dark:text-gray-200">{{ $appId }}</strong></span>
                                            <span>•</span>
                                            <span>Mobile: <strong class="text-gray-700 dark:text-gray-200">{{ $contactNo }}</strong></span>
                                            @if($hofAadhaar)
                                                <span>•</span>
                                                <span>Aadhaar: <strong class="text-gray-700 dark:text-gray-200">XXXX–XXXX–{{ substr($hofAadhaar, -4) }}</strong></span>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                {{-- Right: action buttons --}}
                                <div class="flex items-center gap-2 flex-shrink-0">
                                    {{-- Preview button --}}
                                    <button type="button"
                                        wire:click="openPreview('{{ $familyId }}')"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold text-white bg-gradient-to-r from-violet-600 to-indigo-600 hover:from-violet-700 hover:to-indigo-700 shadow-sm transition-all duration-150">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        Preview
                                    </button>
                                </div>
                            </div>

                            {{-- ── Expanded members table ───────────────────────── --}}
                            @if($isExpanded)
                                <div class="border-t border-gray-100 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-900/30 px-4 py-4">
                                    <h4 class="text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-400 mb-3 flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5 text-violet-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                        Family Members (non-HOF)
                                    </h4>

                                    @if(count($familyMembers) > 0)
                                        <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800">
                                            <table class="min-w-full text-xs text-left">
                                                <thead class="bg-violet-50 dark:bg-violet-900/20 text-violet-800 dark:text-violet-300 border-b border-violet-100 dark:border-violet-800">
                                                    <tr>
                                                        <th class="py-2.5 px-4 font-bold uppercase tracking-wider text-[10px]">Name</th>
                                                        <th class="py-2.5 px-4 font-bold uppercase tracking-wider text-[10px]">Relation</th>
                                                        <th class="py-2.5 px-4 font-bold uppercase tracking-wider text-[10px]">Aadhaar</th>
                                                        <th class="py-2.5 px-4 font-bold uppercase tracking-wider text-[10px]">Mobile</th>
                                                        <th class="py-2.5 px-4 font-bold uppercase tracking-wider text-[10px]">Status</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                                                    @foreach($familyMembers as $member)
                                                        @php
                                                            $mRoleId      = (int) ($member['next_level_role_id'] ?? 0);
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
                                                                $mRoleId === 30 => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                                                                $mRoleId === 20 => 'bg-indigo-100 text-indigo-800 border-indigo-200',
                                                                $mRoleId === 18 => 'bg-blue-100 text-blue-800 border-blue-200',
                                                                $mRoleId < 0    => 'bg-red-100 text-red-800 border-red-200',
                                                                $mRoleId === 7  => 'bg-orange-100 text-orange-800 border-orange-200',
                                                                in_array($mRoleId, [17,26,27]) => 'bg-gray-100 text-gray-600 border-gray-200',
                                                                default         => 'bg-amber-100 text-amber-800 border-amber-200',
                                                            };
                                                        @endphp
                                                        <tr class="hover:bg-violet-50/40 dark:hover:bg-violet-900/10 transition-colors">
                                                            <td class="py-2.5 px-4 font-semibold text-gray-800 dark:text-gray-200">
                                                                {{ $member['member_name'] ?? '—' }}
                                                            </td>
                                                            <td class="py-2.5 px-4">
                                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-sky-100 text-sky-800 dark:bg-sky-900/30 dark:text-sky-300">
                                                                    {{ $member['relation_with_head_of_family'] ?? '—' }}
                                                                </span>
                                                            </td>
                                                            <td class="py-2.5 px-4 font-mono text-gray-600 dark:text-gray-400">
                                                                {{ !empty($member['aadhaar_no']) ? 'XXXX–XXXX–' . substr($member['aadhaar_no'], -4) : '—' }}
                                                            </td>
                                                            <td class="py-2.5 px-4 font-mono text-gray-600 dark:text-gray-400">
                                                                {{ $member['mobile_no'] ?? '—' }}
                                                            </td>
                                                            <td class="py-2.5 px-4">
                                                                <span class="inline-flex items-center px-2 py-0.5 rounded border text-[10px] font-extrabold uppercase tracking-wider {{ $mStatusColor }}">
                                                                    {{ $mStatusLabel }}
                                                                </span>
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    @else
                                        <div class="flex items-center gap-2 text-sm text-amber-600 bg-amber-50 dark:bg-amber-900/20 p-3 rounded-xl border border-amber-100 dark:border-amber-800">
                                            <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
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

        {{-- Loading state --}}
        <div wire:loading wire:target="search" class="flex items-center justify-center p-16">
            <div class="flex flex-col items-center gap-3">
                <svg class="animate-spin w-10 h-10 text-violet-600" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span class="text-sm font-semibold text-gray-500 dark:text-gray-400">Searching applications…</span>
            </div>
        </div>
    @endif

    {{-- ══ PREVIEW PANEL (full-width slide-in below results) ═══════════ --}}
    @if($showPreview && $selectedFamilyId)
        <div class="bg-white dark:bg-gray-800 border border-violet-200 dark:border-violet-800 rounded-2xl shadow-lg overflow-hidden">
            {{-- Panel header --}}
            <div class="flex items-center justify-between px-5 py-3 bg-gradient-to-r from-violet-600 to-indigo-600 text-white">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span class="text-sm font-bold">Application Details Preview</span>
                </div>
                <button type="button"
                    wire:click="closePreview"
                    class="p-1 rounded-lg hover:bg-white/20 transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            {{-- Embedded ApplicationDetails component --}}
            <div class="p-4">
                <livewire:a-y-application.application-details
                    wire:key="app-details-{{ $selectedFamilyId }}-{{ $previewKey }}"
                    :familyId="$selectedFamilyId"
                    :distCode="$selectedFamilyDistrict ?? $this->effectiveDistrictId()"
                    :isApprover="false"
                    :isSearchEditFlow="true" />
            </div>

            {{-- ══ FINAL SUBMIT BAR INSIDE PREVIEW PANEL ═══════════ --}}
            @if(!empty($pendingMemberEdits))
                <div class="m-4 p-4 rounded-xl bg-gradient-to-r from-amber-500 via-orange-500 to-amber-600 text-white shadow-xl flex flex-wrap items-center justify-between gap-4 border-2 border-amber-300">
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
                        <button type="button" wire:click="submitFinalMemberUpdates"
                            wire:loading.attr="disabled"
                            class="px-6 py-2.5 rounded-xl text-xs font-black uppercase tracking-wider text-slate-900 bg-white hover:bg-amber-100 shadow-lg hover:shadow-xl transition-all flex items-center gap-2 cursor-pointer">
                            <span wire:loading.remove wire:target="submitFinalMemberUpdates" class="flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                Final Submit
                            </span>
                            <span wire:loading wire:target="submitFinalMemberUpdates" class="flex items-center gap-1.5">
                                <svg class="animate-spin w-4 h-4 text-slate-900" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                Saving…
                            </span>
                        </button>
                    </div>
                </div>
            @endif
        </div>
    @endif

    {{-- ══ STANDALONE DEDICATED MEMBER EDIT MODAL COMPONENT ═══════════ --}}
    <livewire:process-application.a-y-member-edit-modal />

</div>

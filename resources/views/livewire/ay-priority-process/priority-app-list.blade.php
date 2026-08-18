<div class="w-full space-y-6 relative">
    <!-- Full Page Loader -->
    <x-full-page-loader wire:target="search, doSearch, switchTab, perPage, openActionModal, viewDetails, submitAction, selectAll, openRejectionModal, exportExcel" />

    <!-- Header Section -->
    <div class="bg-white dark:bg-gray-800 shadow-sm border border-gray-100 dark:border-gray-700 rounded-2xl p-5 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div class="flex items-center space-x-3">
            <div class="p-2.5 bg-gradient-to-br from-amber-500 to-orange-600 text-white rounded-xl shadow-md shadow-orange-500/20 shrink-0">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
            </div>
            <div>
                <h1 class="text-xl font-bold text-gray-900 dark:text-white">
                    Priority Application Processing
                </h1>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5 font-medium">
                    অন্নপূর্ণা ভাণ্ডার প্রায়োরিটি আবেদন প্রসেসিং ও তালিকা
                </p>
            </div>
        </div>
        <div class="flex items-center gap-3">
            <div class="hidden sm:flex items-center space-x-2 bg-amber-50 dark:bg-amber-950/40 px-3.5 py-1.5 rounded-lg border border-orange-200/60 dark:border-orange-900/50 text-xs">
                <span class="font-medium text-amber-700 dark:text-amber-400">Active Tab:</span>
                <span class="font-bold text-amber-900 dark:text-amber-200">{{ $tabMap[$activeTab]['name'] ?? 'Processing' }}</span>
            </div>
            <x-form.back-button :url="route('dashboard')" />
        </div>
    </div>

    <!-- Top LGD Master Filter Component -->
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-orange-100/60 dark:border-gray-700 p-5">
        <div class="flex items-center gap-2 mb-4">
            <div class="p-1.5 bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 rounded-lg">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
            </div>
            <h2 class="text-xs font-bold text-gray-800 dark:text-gray-200 uppercase tracking-wider">
                Location Filter Criteria / অবস্থান ফিল্টার
            </h2>
        </div>
        @livewire('filter-lgd-master', ['button_show' => true])
    </div>

    <!-- Main Content Card -->
    <div class="bg-white dark:bg-gray-800 shadow-sm border border-amber-100/60 dark:border-gray-700 rounded-2xl overflow-hidden">
        <!-- Navigation Tabs Bar -->
        <div class="border-b border-orange-100/60 dark:border-gray-700 bg-slate-100 dark:bg-gray-900/80 p-3.5 overflow-x-auto">
            <nav class="flex space-x-3 min-w-max" aria-label="Tabs">
                @foreach ($tabMap as $key => $tab)
                    <button
                        type="button"
                        wire:click="switchTab('{{ $key }}')"
                        class="px-4 py-2.5 font-black text-xs rounded-xl transition-all duration-200 flex items-center space-x-2.5 cursor-pointer select-none {{ $this->getTabStyle($key) }}"
                    >
                        @if ($this->isTabActive($key))
                            <svg class="w-4 h-4 text-amber-300 shrink-0 animate-bounce" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/>
                            </svg>
                        @endif
                        <span class="tracking-wide">{{ $tab['name'] }}</span>
                        <span class="px-2.5 py-0.5 text-xs font-black rounded-full transition-all {{ $this->getTabBadgeStyle($key) }}">
                            {{ number_format($tabCounts[$key] ?? 0) }}
                        </span>
                    </button>
                @endforeach
            </nav>
        </div>

        <!-- Integrated Header & Toolbar -->
        <div class="px-6 py-4 border-b border-orange-100/60 dark:border-gray-700 bg-white dark:bg-gray-800">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <!-- Search Input Group -->
                <div class="group/search flex items-center w-full md:w-96 rounded-full border border-orange-200 bg-white dark:bg-gray-900 shadow-sm hover:shadow-md hover:border-amber-300 dark:hover:border-amber-700 focus-within:border-amber-400 dark:focus-within:border-amber-500 focus-within:shadow-md outline-none transition-all duration-300"
                    x-data="{
                        localSearch: '{{ str_replace('\'', '\\\\\'', $search) }}',
                        checkSearch() {
                            let input = this.localSearch.trim();
                            if (input === '') {
                                $dispatch('showloader');
                                $wire.call('doSearch', input);
                            } else if (input.length >= 3) {
                                $dispatch('showloader');
                                $wire.call('doSearch', input);
                            }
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
                            {{-- Shimmer --}}
                            <span
                                class="absolute inset-0 -translate-x-full bg-gradient-to-r from-transparent via-white/30 to-transparent group-hover/search:translate-x-full transition-transform duration-700 ease-in-out rounded-full"></span>
                        </button>
                    </div>
                </div>

                <!-- Right Side Actions & Per Page & Counters -->
                <div class="flex flex-wrap items-center gap-3">
                    @if (count($selectedMemberIds) > 0)
                        <button
                            type="button"
                            wire:click="openActionModal"
                            class="px-4 py-2 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white font-extrabold text-xs rounded-full shadow-lg shadow-emerald-600/30 border-2 border-white/20 ring-2 ring-emerald-500/40 transition-all flex items-center space-x-2 cursor-pointer"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <span>{{ $this->getBulkActionLabel() }}</span>
                        </button>
                    @endif

                    <!-- Export to CSV Button -->
                    <button
                        type="button"
                        wire:click="exportExcel"
                        wire:loading.attr="disabled"
                        wire:target="exportExcel"
                        class="px-3.5 py-1.5 bg-gradient-to-r from-emerald-600 to-green-600 hover:from-emerald-500 hover:to-green-500 text-white font-bold text-xs rounded-lg shadow-sm hover:shadow-md transition-all duration-200 flex items-center space-x-1.5 cursor-pointer border border-emerald-500/30 disabled:opacity-50"
                        title="Export current table to CSV file"
                    >
                        <svg wire:loading.remove wire:target="exportExcel" class="w-4 h-4 text-emerald-100 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <svg wire:loading wire:target="exportExcel" class="animate-spin w-4 h-4 text-white shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <span wire:loading.remove wire:target="exportExcel">CSV Export</span>
                        <span wire:loading wire:target="exportExcel">Exporting CSV...</span>
                    </button>

                    <!-- Rows Per Page -->
                    <div class="flex items-center gap-2 text-xs text-gray-600 dark:text-gray-300">
                        <span class="font-medium text-gray-500 dark:text-gray-400">Rows:</span>
                        <div class="relative inline-block">
                            <select wire:model.live="perPage"
                                class="appearance-none pl-3 pr-8 py-1.5 text-xs font-semibold bg-white dark:bg-gray-900 border border-orange-200 dark:border-gray-700 rounded-lg text-gray-700 dark:text-gray-200 focus:ring-2 focus:ring-amber-500 focus:border-amber-500 focus:outline-none transition duration-150 cursor-pointer shadow-sm">
                                @foreach ([10, 25, 50] as $n)
                                    <option value="{{ $n }}">{{ $n }}</option>
                                @endforeach
                            </select>
                            <div class="absolute inset-y-0 right-0 flex items-center pr-2 pointer-events-none text-amber-600 dark:text-amber-500">
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7" />
                                </svg>
                            </div>
                        </div>
                    </div>

                    <!-- Counter Badge -->
                    <div class="bg-amber-50/80 dark:bg-amber-950/40 text-amber-800 dark:text-amber-300 px-3 py-1.5 rounded-lg text-xs font-semibold border border-orange-200/50 dark:border-orange-900/50 shadow-sm flex items-center gap-1.5 shrink-0">
                        <span class="w-1.5 h-1.5 bg-amber-500 rounded-full"></span>
                        Showing <span>{{ $applications->firstItem() ?? 0 }}</span>–<span>{{ $applications->lastItem() ?? 0 }}</span>
                        of <span class="text-amber-900 dark:text-amber-200 font-bold">{{ number_format($applications->total()) }}</span>
                    </div>
                </div>
            </div>
        </div>


        <!-- Data Table -->
        <div class="overflow-x-auto w-full">
            <table class="min-w-full text-sm">
                <thead class="text-white uppercase text-[10px] tracking-wider font-bold">
                    <tr class="bg-[#9a3412] dark:bg-amber-900">
                        <th scope="col" class="px-4 py-3.5 text-left whitespace-nowrap">#</th>
                        <th scope="col" class="px-3 py-3.5 text-center whitespace-nowrap">
                            <input
                                type="checkbox"
                                wire:model.live="selectAll"
                                class="w-4 h-4 text-orange-600 rounded border-gray-300 focus:ring-orange-500 cursor-pointer accent-orange-600"
                                style="accent-color: #ea580c; width: 1.1rem; height: 1.1rem;"
                                title="Select All Members"
                            />
                        </th>
                        <th scope="col" class="px-4 py-3.5 text-left whitespace-nowrap">Application No.</th>
                        <th scope="col" class="px-4 py-3.5 text-left whitespace-nowrap">Head of Family</th>
                        <th scope="col" class="px-4 py-3.5 text-left whitespace-nowrap">Applicants</th>
                        <th scope="col" class="px-4 py-3.5 text-left whitespace-nowrap">Location</th>
                        <th scope="col" class="px-4 py-3.5 text-center whitespace-nowrap">Status</th>
                        <th scope="col" class="px-4 py-3.5 text-center whitespace-nowrap">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-orange-100/60 dark:divide-gray-700 bg-white dark:bg-gray-800">
                    @forelse ($applications as $app)
                        @php
                            $membersList = is_string($app->members_json ?? null) ? json_decode($app->members_json, true) : (array) ($app->members_json ?? []);
                            $hof = collect($membersList)->firstWhere('is_hof', true) ?? ($membersList[0] ?? null);
                            $rowBg = $loop->even ? 'bg-white dark:bg-gray-800' : 'bg-amber-50/20 dark:bg-gray-750';
                        @endphp
                        <tr class="{{ $rowBg }} hover:bg-orange-50/40 dark:hover:bg-gray-700/40 transition-colors duration-150">

                            {{-- # Row Number --}}
                            <td class="px-4 py-3 text-xs text-gray-400 font-mono align-top">
                                {{ ($applications->currentPage() - 1) * $applications->perPage() + $loop->iteration }}
                            </td>

                            {{-- Select: Member Checkboxes --}}
                            <td class="px-3 py-3 align-top text-center">
                                <div class="flex flex-col gap-2">
                                    @foreach ($membersList as $m)
                                        <div class="min-h-[68px] flex items-center justify-center py-2" title="{{ $m['member_name'] ?? '' }}">
                                            <input
                                                type="checkbox"
                                                value="{{ (string) $m['id'] }}"
                                                wire:model.live="selectedMemberIds"
                                                class="w-4 h-4 rounded border-gray-300 focus:ring-orange-500 cursor-pointer accent-orange-600"
                                                style="accent-color: #ea580c; width: 1.1rem; height: 1.1rem;"
                                            />
                                        </div>
                                    @endforeach
                                </div>
                            </td>

                            {{-- Application No. --}}
                            <td class="px-4 py-3 whitespace-nowrap align-top">
                                <div class="flex flex-col gap-0.5">
                                    <span class="font-mono text-xs font-bold text-amber-800 dark:text-amber-400 bg-amber-50 dark:bg-amber-950/50 px-2.5 py-1 rounded-md border border-amber-200/70 dark:border-amber-900/40 inline-block shadow-xs w-fit">
                                        {{ $this->formatAppSerialNo($app) }}
                                    </span>
                                    @if (count($membersList) > 1)
                                        <div class="text-[10px] font-extrabold text-blue-600 dark:text-blue-400 mt-1 flex items-center gap-1">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                                            </svg>
                                            <span>{{ count($membersList) }} Members</span>
                                        </div>
                                    @endif
                                </div>
                            </td>

                            {{-- Head of Family --}}
                            <td class="px-4 py-3 align-top">
                                @php
                                    $hName = $app->hof_name ?? ($hof['member_name'] ?? '—');
                                    $hMobile = $app->hof_mobile ?? ($hof['mobile_no'] ?? null);
                                    $hAadhaar = $app->hof_aadhaar ?? ($hof['aadhaar_no'] ?? null);
                                    $hEpic = $app->hof_epic ?? ($hof['epic_no'] ?? null);
                                @endphp
                                <div class="flex items-center gap-2">
                                    <div class="w-8 h-8 rounded-full bg-amber-700 text-white flex items-center justify-center text-sm font-bold flex-shrink-0 shadow-sm">
                                        {{ strtoupper(substr($hName ?? '?', 0, 1)) }}
                                    </div>
                                    <div>
                                        <p class="font-semibold text-gray-800 dark:text-gray-100 text-sm leading-tight">
                                            {{ $hName }}
                                        </p>
                                        @if (!empty($hMobile))
                                            <span class="font-mono text-[11px] text-gray-500 dark:text-gray-400">
                                                📱 {{ $hMobile }}
                                            </span>
                                        @endif
                                        @if (!empty($hAadhaar))
                                            <div class="font-mono text-[10px] text-gray-400">
                                                🪪 {{ \App\Helpers\PdfReceiptHelper::maskAadhaar($hAadhaar) }}
                                            </div>
                                        @endif
                                        @if (!empty($hEpic))
                                            <div class="font-mono text-[10px] font-bold text-purple-700 dark:text-purple-300 mt-0.5">
                                                🆔 {{ $hEpic }}
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </td>

                            {{-- Applicants Column --}}
                            <td class="px-4 py-3 align-top min-w-[200px]">
                                <div class="flex flex-col gap-2">
                                    @foreach ($membersList as $m)
                                        <div class="p-2 rounded-xl bg-amber-50/60 dark:bg-amber-950/30 border border-amber-200/70 dark:border-amber-900/40 shadow-2xs space-y-0.5 min-h-[68px] flex flex-col justify-center">
                                            <div class="font-semibold text-xs text-gray-900 dark:text-gray-100 flex items-center gap-1">
                                                <span>👤</span>
                                                <span>{{ $m['member_name'] ?? '—' }}</span>
                                            </div>
                                            @if (!empty($m['mobile_no']))
                                                <div class="font-mono text-[10px] text-gray-600 dark:text-gray-400 pl-4">
                                                    📱 {{ $m['mobile_no'] }}
                                                </div>
                                            @endif
                                            @if (!empty($m['aadhaar_no']))
                                                <div class="font-mono text-[10px] text-gray-500 dark:text-gray-400 pl-4">
                                                    🪪 {{ \App\Helpers\PdfReceiptHelper::maskAadhaar($m['aadhaar_no']) }}
                                                </div>
                                            @endif
                                            @if (!empty($m['epic_no']))
                                                <div class="font-mono text-[10px] font-bold text-purple-700 dark:text-purple-300 pl-4">
                                                    🆔 {{ $m['epic_no'] }}
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </td>

                            {{-- Location --}}
                            <td class="px-4 py-3 text-xs max-w-[180px] text-gray-600 dark:text-gray-400 align-top">
                                <div class="leading-snug space-y-0.5">
                                    @php
                                        $distName = $this->getDistrictName($app->lgd_district_code);
                                        $blockName = $app->lgd_block_mc_code ? $this->getBlockName($app->lgd_block_mc_code) : '';
                                        $gpName = $app->lgd_gp_ward_code ? $this->getGpName($app->lgd_gp_ward_code) : '';
                                    @endphp
                                    <div class="font-semibold text-slate-800 dark:text-gray-200">
                                        {{ $distName }}
                                    </div>
                                    @if ($blockName && strcasecmp(trim($blockName), trim($distName)) !== 0)
                                        <div class="text-[11px] text-slate-500 dark:text-gray-400">
                                            {{ $blockName }}
                                        </div>
                                    @endif
                                    @if ($gpName && strcasecmp(trim($gpName), trim($blockName)) !== 0 && strcasecmp(trim($gpName), trim($distName)) !== 0)
                                        <div class="text-[11px] text-slate-500 dark:text-gray-400">
                                            {{ $gpName }}
                                        </div>
                                    @endif
                                    @if (!empty($app->address))
                                        <div class="text-[11px] text-slate-400 dark:text-gray-500 truncate" title="{{ $app->address }}">
                                            {{ $app->address }}
                                        </div>
                                    @endif
                                </div>
                            </td>

                            {{-- Status --}}
                            <td class="px-4 py-3 text-center whitespace-nowrap align-top">
                                <div class="flex flex-col gap-2">
                                    @foreach ($membersList as $m)
                                        @php $mRoleId = (int) ($m['next_level_role_id'] ?? 0); @endphp
                                        <div class="min-h-[68px] flex flex-col items-center justify-center gap-1.5 py-1">
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold border shadow-xs {{ $this->getStatusBadgeStyle($mRoleId) }}">
                                                {{ $this->getStatusLabel($mRoleId, $m['application_status'] ?? null) }}
                                            </span>
                                            @if ($mRoleId < 0)
                                                <button
                                                    type="button"
                                                    wire:click="openRejectionModal('{{ (string)($m['id'] ?? '') }}', '{{ (string)$app->family_id }}', {{ $app->lgd_district_code ?? 'null' }})"
                                                    wire:loading.attr="disabled"
                                                    wire:target="openRejectionModal('{{ (string)($m['id'] ?? '') }}', '{{ (string)$app->family_id }}', {{ $app->lgd_district_code ?? 'null' }})"
                                                    class="inline-flex items-center gap-1 px-2 py-1 bg-red-100 hover:bg-red-200 text-red-700 text-[9px] font-bold rounded-lg border border-red-300 transition-colors cursor-pointer disabled:opacity-60"
                                                    title="View rejection remarks"
                                                >
                                                    <svg class="w-2.5 h-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                    </svg>
                                                    <span>Why Rejected?</span>
                                                </button>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </td>

                            {{-- Actions --}}
                            <td class="px-4 py-3 whitespace-nowrap text-center align-top">
                                <div class="flex items-center justify-center gap-1.5">
                                    <button
                                        type="button"
                                        wire:click="openActionModal('{{ (string)$app->family_id }}')"
                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-[10px] font-bold rounded-lg shadow-sm transition-colors focus:ring-2 focus:ring-blue-500 focus:outline-none cursor-pointer"
                                    >
                                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                        <span>Process</span>
                                    </button>

                                    <button
                                        type="button"
                                        wire:click="viewDetails('{{ (string)$app->family_id }}', {{ $app->lgd_district_code ?? 'null' }})"
                                        wire:loading.attr="disabled"
                                        wire:target="viewDetails('{{ (string)$app->family_id }}', {{ $app->lgd_district_code ?? 'null' }})"
                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-amber-700 hover:bg-amber-800 text-white text-[10px] font-semibold rounded-lg shadow-sm transition-colors focus:ring-2 focus:ring-amber-500 focus:outline-none disabled:opacity-75 cursor-pointer"
                                    >
                                        <svg wire:loading.remove wire:target="viewDetails('{{ (string)$app->family_id }}', {{ $app->lgd_district_code ?? 'null' }})" class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                        <svg wire:loading wire:target="viewDetails('{{ (string)$app->family_id }}', {{ $app->lgd_district_code ?? 'null' }})" class="animate-spin w-3 h-3 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                        </svg>
                                        <span wire:loading.remove wire:target="viewDetails('{{ (string)$app->family_id }}', {{ $app->lgd_district_code ?? 'null' }})">View</span>
                                        <span wire:loading wire:target="viewDetails('{{ (string)$app->family_id }}', {{ $app->lgd_district_code ?? 'null' }})">...</span>
                                    </button>
                                </div>
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-14 text-center text-slate-500 dark:text-gray-400 bg-slate-50/50 dark:bg-gray-900/30">
                                <div class="flex flex-col items-center justify-center space-y-3">
                                    <svg class="w-12 h-12 text-amber-300 dark:text-amber-600/50" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    <span class="text-sm font-bold text-slate-700 dark:text-gray-300">No applications found under <strong>{{ $tabMap[$activeTab]['name'] ?? '' }}</strong> tab</span>
                                    <p class="text-xs text-slate-400">Try adjusting your location filters or search query.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination Footer -->
        @if ($applications->hasPages())
            <div class="px-6 py-4 border-t border-orange-100/60 dark:border-gray-700 bg-amber-50/20 dark:bg-gray-900/30 flex justify-center">
                {{ $applications->links('livewire.priority-app.custom-pagination') }}
            </div>
        @endif
    </div>


    <!-- Action Modal -->
    @if ($showActionModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4 overflow-y-auto">
            <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-2xl border border-slate-200 dark:border-gray-700 max-w-lg w-full overflow-hidden transform transition-all">
                <!-- Modal Header -->
                <div class="bg-gradient-to-r from-emerald-700 to-teal-800 px-6 py-4 text-white flex justify-between items-center">
                    <div>
                        <h3 class="text-lg font-bold">Verify Application Action</h3>
                        <p class="text-xs text-emerald-100 mt-0.5">Active Tab: <span class="font-semibold text-amber-300">{{ $tabMap[$activeTab]['name'] ?? '' }}</span></p>
                    </div>
                    <button type="button" wire:click="$set('showActionModal', false)" class="text-emerald-100 hover:text-white text-2xl font-bold focus:outline-none">&times;</button>
                </div>

                <!-- Modal Form Body -->
                <div class="p-6 space-y-5">
                    <div class="bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-900/50 rounded-xl p-3.5 text-xs text-emerald-800 dark:text-emerald-300 flex items-center justify-between">
                        <span>Selected Member Applications:</span>
                        <strong class="text-emerald-900 dark:text-emerald-200 font-extrabold text-sm">{{ count($selectedMemberIds) }} item(s)</strong>
                    </div>

                    <!-- Action Status Display -->
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-gray-300 mb-1.5">Action Status</label>
                        <div class="flex items-center gap-2 px-3 py-2.5 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-900/50 rounded-xl text-emerald-800 dark:text-emerald-300 font-bold text-sm">
                            <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>Verified (ভেরিফাই করা হবে)</span>
                        </div>
                    </div>

                    <!-- Remarks Textarea -->
                    <div>
                        <label for="actionRemarks" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-gray-300 mb-1.5">Remarks / Reason <span class="text-red-500">*</span></label>
                        <textarea
                            id="actionRemarks"
                            wire:model="remarks"
                            rows="4"
                            placeholder="Enter detailed verification remarks..."
                            class="w-full p-3 bg-white dark:bg-gray-900 border border-slate-300 dark:border-gray-600 rounded-xl text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 dark:text-white"
                        ></textarea>
                        @error('remarks') <span class="text-xs text-red-600 mt-1 block">{{ $message }}</span> @enderror
                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="bg-slate-50 dark:bg-gray-900/50 px-6 py-4 border-t border-slate-200 dark:border-gray-700 flex justify-end space-x-3">
                    <button
                        type="button"
                        wire:click="$set('showActionModal', false)"
                        class="px-4 py-2 bg-white dark:bg-gray-800 border border-slate-300 dark:border-gray-600 hover:bg-slate-100 dark:hover:bg-gray-700 text-slate-700 dark:text-gray-300 font-bold text-xs rounded-xl transition-all cursor-pointer"
                    >
                        Cancel
                    </button>
                    <button
                        type="button"
                        wire:click="submitAction"
                        class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs rounded-xl shadow-md transition-all flex items-center space-x-2 cursor-pointer"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>Submit Verification</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- Preview Modal -->
    @include('livewire.process-application.partials.application-preview-modal')

    <!-- Rejection Info Modal -->
    @if ($showRejectionModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4 overflow-y-auto">
            <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-2xl border border-slate-200 dark:border-gray-700 max-w-lg w-full overflow-hidden">
                <!-- Modal Header -->
                <div class="bg-gradient-to-r from-red-600 to-rose-700 px-6 py-4 text-white flex justify-between items-center">
                    <div>
                        <h3 class="text-base font-bold flex items-center gap-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                            </svg>
                            Rejection Info
                        </h3>
                        <p class="text-xs text-red-100 mt-0.5">Member ID: <span class="font-mono font-bold text-white">{{ $rejectionModalMemberName }}</span></p>
                    </div>
                    <button type="button" wire:click="$set('showRejectionModal', false)" class="text-red-100 hover:text-white text-2xl font-bold focus:outline-none leading-none">&times;</button>
                </div>

                <!-- Modal Body -->
                <div class="p-5 space-y-3 max-h-[65vh] overflow-y-auto">
                    @forelse ($rejectionInfoList as $log)
                        @php
                            $opKey      = strtoupper(trim($log['op_type'] ?? ''));
                            $opMap      = config('ay_op_type_map.' . $opKey, []);
                            $opTitle    = $opMap['title'] ?? $opKey;
                            $opActor    = $opMap['actor'] ?? null;
                            $opIcon     = $opMap['icon'] ?? 'default';
                            $badgeStyle = match($opIcon) {
                                'reject'  => 'bg-red-200 text-red-900 border-red-300/60 dark:bg-red-900/50 dark:text-red-200',
                                'revert'  => 'bg-orange-200 text-orange-900 border-orange-300/60 dark:bg-orange-900/50 dark:text-orange-200',
                                'approve' => 'bg-emerald-200 text-emerald-900 border-emerald-300/60 dark:bg-emerald-900/50 dark:text-emerald-200',
                                'verify'  => 'bg-blue-200 text-blue-900 border-blue-300/60 dark:bg-blue-900/50 dark:text-blue-200',
                                'enquiry' => 'bg-purple-200 text-purple-900 border-purple-300/60 dark:bg-purple-900/50 dark:text-purple-200',
                                'heldup'  => 'bg-yellow-200 text-yellow-900 border-yellow-300/60 dark:bg-yellow-900/50 dark:text-yellow-200',
                                default   => 'bg-slate-200 text-slate-800 border-slate-300/60',
                            };
                        @endphp
                        <div class="border border-red-200 dark:border-red-900/50 rounded-xl p-4 bg-red-50/60 dark:bg-red-950/20 space-y-2">
                            <div class="flex items-start justify-between gap-2 flex-wrap">
                                <div class="flex flex-col gap-0.5">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 text-[10px] font-bold rounded-full border {{ $badgeStyle }}">
                                        {{ $opTitle }}
                                        @if ($opKey && $opKey !== $opTitle)
                                            <span class="font-mono opacity-60 text-[9px]">({{ $opKey }})</span>
                                        @endif
                                    </span>
                                    @if ($opActor || !empty($log['user_name']))
                                        <span class="text-[10px] text-gray-500 dark:text-gray-400 pl-1 flex items-center gap-1">
                                            <svg class="w-2.5 h-2.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                            </svg>
                                            @if (!empty($log['user_name']))
                                                <span class="font-semibold text-gray-700 dark:text-gray-300">{{ $log['user_name'] }}</span>
                                                @if ($opActor)
                                                    <span class="opacity-50">({{ $opActor }})</span>
                                                @endif
                                            @else
                                                <span>{{ $opActor }}</span>
                                            @endif
                                        </span>
                                    @endif
                                </div>
                                @if (!empty($log['created_at']))
                                    <span class="text-[10px] text-gray-400 font-mono shrink-0">
                                        {{ \Carbon\Carbon::parse($log['created_at'])->format('d-M-Y h:i A') }}
                                    </span>
                                @endif
                            </div>
                            <div class="text-sm text-gray-800 dark:text-gray-200 leading-relaxed">
                                {{ $log['remarks'] ?? '(কোনো remarks নেই)' }}
                            </div>
                        </div>
                    @empty
                        <div class="flex flex-col items-center justify-center py-10 text-center space-y-3">
                            <svg class="w-10 h-10 text-red-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            <p class="text-sm font-semibold text-slate-600 dark:text-gray-400">কোনো rejection তথ্য পাওয়া যায়নি।</p>
                        </div>
                    @endforelse
                </div>

                <!-- Modal Footer -->
                <div class="bg-slate-50 dark:bg-gray-900/50 px-6 py-3 border-t border-slate-200 dark:border-gray-700 flex justify-end">
                    <button
                        type="button"
                        wire:click="$set('showRejectionModal', false)"
                        class="px-5 py-2 bg-red-600 hover:bg-red-700 text-white font-bold text-xs rounded-xl shadow-md transition-all cursor-pointer"
                    >
                        Close
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>

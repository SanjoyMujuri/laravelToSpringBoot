@php
    /**
     * Helpers (available inside this blade only)
     */

    /** Mask Aadhaar — show only last 4 digits */
    $maskAadhaar = fn(?string $no): string =>
        $no ? str_repeat('×', max(0, strlen(trim($no)) - 4)) . substr(trim($no), -4) : '—';

    /** Build readable address from family row */
    $buildAddress = function ($row): string {
        $parts = [];
        if (strtoupper($row->area_type ?? '') === 'RURAL') {
            if ($row->district ?? null)
                $parts[] = 'Dist: ' . $row->district;
            if ($row->block ?? null)
                $parts[] = 'Block: ' . $row->block;
            if ($row->gp ?? null)
                $parts[] = 'GP: ' . $row->gp;
        } else {
            if ($row->district ?? null)
                $parts[] = 'Dist: ' . $row->district;
            if ($row->ulb ?? null)
                $parts[] = 'ULB: ' . $row->ulb;
            if ($row->ward ?? null)
                $parts[] = 'Ward: ' . $row->ward;
        }
        return $parts ? implode(' / ', $parts) : '—';
    };

@endphp

<div class="w-full space-y-4" wire:loading.class="opacity-60">

    {{-- Toast/Session messages --}}
    @if (session()->has('success'))
        <div
            class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-2xl shadow-sm flex items-center gap-3">
            <svg class="w-5 h-5 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span class="text-sm font-semibold">{{ session('success') }}</span>
        </div>
    @endif

    @if (session()->has('error'))
        <div
            class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-2xl shadow-sm flex items-center gap-3">
            <svg class="w-5 h-5 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span class="text-sm font-semibold">{{ session('error') }}</span>
        </div>
    @endif

    {{-- ── Filters ─────────────────────────────────────────────────────────── --}}
    <div
        class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-4 space-y-3">

        {{-- LGD Location Filter --}}
        <livewire:filter-lgd-master :button_show="1" session_key="apy_verifier_lgd_filter" />

        {{-- Search + Application Entry Mode Filter --}}
        <div class="pt-2 border-t border-gray-100 dark:border-gray-700 flex flex-col md:flex-row gap-4 items-end">
            <div class="flex-1">
                <label class="block text-xs font-semibold text-gray-500 mb-1 uppercase tracking-wide">Search</label>
                <div class="flex gap-2">
                    <div class="relative flex-1">
                        <span
                            class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-gray-400">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M21 21l-4.35-4.35M17 11A6 6 0 1 1 5 11a6 6 0 0 1 12 0z" />
                            </svg>
                        </span>
                        <input wire:model="search" wire:keydown.enter="$refresh" type="text"
                            placeholder="App ID / HoF Name / Mobile No" class="w-full pl-9 pr-3 py-2 text-sm border border-gray-200 rounded-lg
                                   focus:ring-2 focus:ring-violet-500 focus:border-violet-500
                                   dark:bg-gray-700 dark:border-gray-600 dark:text-white" />
                    </div>
                    <button wire:click="$refresh"
                        class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold text-white bg-violet-600 border border-violet-600 rounded-lg hover:bg-violet-700 transition shadow-sm dark:bg-violet-500 dark:hover:bg-violet-600">
                        Search
                    </button>
                </div>
            </div>

            {{-- Application Entry Mode filter (always visible) --}}
            <div class="md:w-56">
                <label class="block text-xs font-semibold text-gray-500 mb-1 uppercase tracking-wide">Application Entry
                    Mode</label>
                <select wire:model.live="create_mode_filter" class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg
                           focus:ring-2 focus:ring-violet-500 focus:border-violet-500
                           dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                    <option value="">All Applications</option>
                    <option value="online">Online Application</option>
                    <option value="office">Office Application</option>
                </select>
            </div>

            {{-- Reset --}}
            @if ($search || $create_mode_filter)
                <div class="flex gap-2">
                    <button wire:click="resetFilters"
                        class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-medium
                                                                                   text-red-600 border border-red-200 rounded-lg hover:bg-red-50 transition h-[38px]">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M6 18L18 6M6 6l12 12" />
                        </svg>
                        Clear Filters
                    </button>
                </div>
            @endif
        </div>
    </div>

    {{-- ── Verification Queue Tabs ──────────────────────────────────────────── --}}
    <div
        class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden mt-4">
        <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-700 overflow-x-auto">
            <div class="flex">
                {{-- Tab 0: ALL --}}
                @if($all)
                <button wire:click="$set('verifier_filter', 0)" class="flex-shrink-0 px-5 py-3 text-xs font-bold uppercase tracking-wide transition-all border-b-2
                    {{ $verifier_filter == 0
    ? 'border-purple-600 text-purple-700 bg-purple-50/60 dark:text-purple-400 dark:bg-purple-950/20'
    : 'border-transparent text-gray-500 hover:text-purple-600 hover:bg-purple-50/30 dark:hover:bg-gray-700' }}">
                    <i class="fas fa-list mr-1.5 text-[10px]"></i>
                    ALL
                </button>
                @endif
                {{-- Tab 7: Paid on July --}}
                @if($july_lot_conn)
                <button wire:click="$set('verifier_filter', 7)" class="flex-shrink-0 px-5 py-3 text-xs font-bold uppercase tracking-wide transition-all border-b-2
                    {{ $verifier_filter == 7
    ? 'border-indigo-600 text-indigo-700 bg-indigo-50/60 dark:text-indigo-400 dark:bg-indigo-950/20'
    : 'border-transparent text-gray-500 hover:text-indigo-600 hover:bg-indigo-50/30 dark:hover:bg-gray-700' }}">
                    <i class="fas fa-calendar-check mr-1.5 text-[10px]"></i>
                    July Lot
                </button>
                @endif
                @if($enquiry_conn)
                            {{-- Tab 1: Under Enquiry --}}
                            <button wire:click="$set('verifier_filter', 1)"
                                class="flex-shrink-0 px-5 py-3 text-xs font-bold uppercase tracking-wide transition-all border-b-2
                                                                                                                                                                                            {{ $verifier_filter == 1
                    ? 'border-violet-600 text-violet-700 bg-violet-50/60 dark:text-violet-400 dark:bg-violet-950/20'
                    : 'border-transparent text-gray-500 hover:text-violet-600 hover:bg-violet-50/30 dark:hover:bg-gray-700' }}">
                                <i class="fas fa-clock mr-1.5 text-[10px]"></i>
                                Under Enquiry Processed
                            </button>
                @endif
                {{-- Tab 2: Paid on June --}}
                @if($paid_on_june_conn)
                <button wire:click="$set('verifier_filter', 4)" class="flex-shrink-0 px-5 py-3 text-xs font-bold uppercase tracking-wide transition-all border-b-2
                    {{ $verifier_filter == 4
    ? 'border-amber-600 text-amber-700 bg-amber-50/60 dark:text-amber-400 dark:bg-amber-950/20'
    : 'border-transparent text-gray-500 hover:text-amber-600 hover:bg-amber-50/30 dark:hover:bg-gray-700' }}">
                    <i class="fas fa-calendar-check mr-1.5 text-[10px]"></i>
                    Paid on June
                </button>
                @endif
                {{-- Tab 3: JKS Entry --}}
                @if($jks_entry_conn)
                <button wire:click="$set('verifier_filter', 5)" class="flex-shrink-0 px-5 py-3 text-xs font-bold uppercase tracking-wide transition-all border-b-2
                    {{ $verifier_filter == 5
    ? 'border-blue-600 text-blue-700 bg-blue-50/60 dark:text-blue-400 dark:bg-blue-950/20'
    : 'border-transparent text-gray-500 hover:text-blue-600 hover:bg-blue-50/30 dark:hover:bg-gray-700' }}">
                    <i class="fas fa-file-alt mr-1.5 text-[10px]"></i>
                    JKS Entry
                </button>
                @endif
                {{-- Tab 4: Physical Application -Earlier --}}
                @if($physical_application_conn)
                <button wire:click="$set('verifier_filter', 6)" class="flex-shrink-0 px-5 py-3 text-xs font-bold uppercase tracking-wide transition-all border-b-2
                    {{ $verifier_filter == 6
    ? 'border-pink-600 text-pink-700 bg-pink-50/60 dark:text-pink-400 dark:bg-pink-950/20'
    : 'border-transparent text-gray-500 hover:text-pink-600 hover:bg-pink-50/30 dark:hover:bg-gray-700' }}">
                    <i class="fas fa-file-signature mr-1.5 text-[10px]"></i>
                    Physical Application -Earlier
                </button>
                @endif
                {{-- Tab 5: Pending for Verification after Enquiry --}}
                @if($enquiry_processed_conn)
                <button wire:click="$set('verifier_filter', 2)" class="flex-shrink-0 px-5 py-3 text-xs font-bold uppercase tracking-wide transition-all border-b-2
                    {{ $verifier_filter == 2
    ? 'border-cyan-600 text-cyan-700 bg-cyan-50/60 dark:text-cyan-400 dark:bg-cyan-950/20'
    : 'border-transparent text-gray-500 hover:text-cyan-600 hover:bg-cyan-50/30 dark:hover:bg-gray-700' }}">
                    <i class="fas fa-search mr-1.5 text-[10px]"></i>
                    Enquiry Processed
                </button>
                @endif
                {{-- Tab 6: Pending for Verification after Accepting --}}
                @if($accepted_applications_conn)
                <button wire:click="$set('verifier_filter', 3)" class="flex-shrink-0 px-5 py-3 text-xs font-bold uppercase tracking-wide transition-all border-b-2
                    {{ $verifier_filter == 3
    ? 'border-emerald-600 text-emerald-700 bg-emerald-50/60 dark:text-emerald-400 dark:bg-emerald-950/20'
    : 'border-transparent text-gray-500 hover:text-emerald-600 hover:bg-emerald-50/30 dark:hover:bg-gray-700' }}">
                    <i class="fas fa-check-circle mr-1.5 text-[10px]"></i>
                    Accepted Applications
                </button>
                @endif
            </div>

            {{-- Export Button Aligned to Right --}}
            <div class="px-4 py-2">
                <button wire:click="exportExcel"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-emerald-600 border border-emerald-600 rounded-lg hover:bg-emerald-700 transition shadow-sm dark:bg-emerald-500 dark:hover:bg-emerald-600">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    Export to Excel
                </button>
            </div>
        </div>

        {{-- Loading bar --}}
        <div wire:loading.delay class="h-1 w-full bg-gradient-to-r from-violet-500 via-indigo-500 to-violet-500
                   animate-pulse">
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                @php
                    $headerColor = match ((int) $verifier_filter) {
                        1 => '#6d28d9', // violet-700
                        4 => '#b45309', // amber-700
                        5 => '#1d4ed8', // blue-700
                        6 => '#be185d', // pink-700
                        2 => '#0e7490', // cyan-700
                        3 => '#047857', // emerald-700
                        7 => '#4338ca', // indigo-700
                        default => '#6d28d9',
                    };
                @endphp
                <thead style="background-color: {{ $headerColor }} !important; color: #ffffff !important;"
                    class="text-xs uppercase tracking-wider">
                    <tr style="background-color: {{ $headerColor }} !important;">
                        <th style="color:#fff;" class="px-4 py-3 text-left whitespace-nowrap">#</th>
                        <th style="color:#fff;" class="px-4 py-3 text-left whitespace-nowrap">Application No. </th>
                        <th style="color:#fff;" class="px-4 py-3 text-left whitespace-nowrap">Head of Family</th>
                        <th style="color:#fff;" class="px-4 py-3 text-center whitespace-nowrap">Members</th>
                        <th style="color:#fff;" class="px-4 py-3 text-left whitespace-nowrap">Location</th>
                        <th style="color:#fff;" class="px-4 py-3 text-center whitespace-nowrap">Area</th>
                        <th style="color:#fff;" class="px-4 py-3 text-center whitespace-nowrap">Entry Mode</th>
                        <th style="color:#fff;" class="px-4 py-3 text-center whitespace-nowrap">Enquiry Details</th>
                        <th style="color:#fff;" class="px-4 py-3 text-center whitespace-nowrap">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse ($families as $familyId => $members)
                                    @php
                                        $firstMember = $members->first();
                                        $hof = $members->firstWhere('is_hof', true) ?? $firstMember;
                                        $rowBg = $loop->even ? 'bg-white dark:bg-gray-800' : 'bg-violet-50/30 dark:bg-gray-750';
                                    @endphp
                                    <tr class="{{ $rowBg }} hover:bg-violet-50/60 dark:hover:bg-gray-700 transition-colors">

                                        {{-- Row # --}}
                                        <td class="px-4 py-3 text-xs text-gray-400 font-mono align-top">
                                            {{ ($paginator->currentPage() - 1) * $perPage + $loop->iteration }}
                                        </td>

                                        {{-- App Serial / ID --}}
                                        <td class="px-4 py-3 whitespace-nowrap align-top">
                                            <div class="flex flex-col gap-0.5">
                                                @if($firstMember->app_serial)
                                                    <span
                                                        class="font-mono text-xs font-bold text-violet-700 bg-violet-50 px-2 py-0.5 rounded border border-violet-100 w-fit">
                                                        {{ $firstMember->created_by_dist_code . $firstMember->app_serial }}
                                                    </span>
                                                @endif
                                            </div>
                                        </td>

                                        {{-- Head of Family --}}
                                        <td class="px-4 py-3 align-top">
                                            <div class="flex items-center gap-2 mb-1">
                                                <div
                                                    class="w-7 h-7 rounded-full bg-violet-600 text-white flex items-center justify-center text-xs font-bold flex-shrink-0">
                                                    {{ strtoupper(substr($hof->member_name ?? '?', 0, 1)) }}
                                                </div>
                                                <div>
                                                    <p class="font-semibold text-gray-800 dark:text-gray-100 text-sm leading-tight">
                                                        {{ $hof->member_name ?? '—' }} <span
                                                            class="text-[10px] font-normal text-violet-600 bg-violet-100 px-1 rounded">HoF</span>
                                                    </p>
                                                    @if($hof->mobile_no)
                                                        <span class="font-mono text-[11px] text-gray-500"><i
                                                                class="fas fa-phone-alt text-[10px]"></i> {{ $hof->mobile_no }}</span>
                                                    @endif
                                                </div>
                                            </div>
                                        </td>

                                        {{-- Members List --}}
                                        <td class="px-4 py-3 align-top">
                                            <div class="flex flex-col gap-1.5">
                                                @foreach($members as $m)
                                                    <div class="text-xs flex items-start gap-1">
                                                        <i class="fas fa-user-circle text-gray-400 mt-0.5"></i>
                                                        <div>
                                                            <span
                                                                class="font-medium text-gray-700 dark:text-gray-200">{{ $m->member_name }}</span>
                                                            @if(!$m->is_hof)
                                                                <span class="text-gray-400 text-[10px]">
                                                                    ({{ ucfirst(strtolower($m->gender ?? 'U')) }})
                                                                </span>
                                                            @endif
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </td>

                                        {{-- Location --}}
                                        <td class="px-4 py-3 text-xs text-gray-600 dark:text-gray-400 max-w-[180px] align-top">
                                            <div class="leading-snug">
                                                {{ $buildAddress($firstMember) }}
                                            </div>
                                        </td>

                                        {{-- Area Type --}}
                                        <td class="px-4 py-3 text-center align-top">
                                            @if($firstMember->area_type)
                                                                <span class="px-2 py-0.5 text-[10px] font-bold rounded
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        {{ strtoupper($firstMember->area_type) === 'RURAL'
                                                ? 'bg-emerald-100 text-emerald-700'
                                                : 'bg-sky-100 text-sky-700' }}">
                                                                    {{ ucfirst(strtolower($firstMember->area_type)) }}
                                                                </span>
                                            @endif
                                        </td>

                                        {{-- Entry Mode --}}
                                        <td class="px-4 py-3 text-center align-top">
                                            @php
                                                $entryMode = strtoupper($firstMember->create_mode ?? '');
                                            @endphp
                                            <span class="px-2 py-0.5 text-[10px] font-bold rounded
                                                                                                                                                                                                                                                                {{ $entryMode === 'C'
                        ? 'bg-cyan-100 text-cyan-700'
                        : 'bg-amber-100 text-amber-700' }}">
                                                {{ $entryMode === 'C' ? 'Citizen' : 'Office' }}
                                            </span>
                                        </td>

                                        <td class="px-4 py-3 align-top text-xs w-64">
                                            <div class="flex flex-col gap-2">
                                                @if(isset($firstMember->family_role_id) && $firstMember->family_role_id == 13)
                                                    <div class="px-1 pt-1">
                                                        <span
                                                            class="px-2 py-0.5 text-[9px] font-extrabold uppercase rounded bg-red-100 text-red-700 border border-red-200 inline-block mb-1">
                                                            Recommended for Rejection
                                                        </span>
                                                    </div>
                                                @endif
                                                {{-- Remarks & Date --}}
                                                <div class="pl-1">
                                                    <div class="mb-1.5">
                                                        <span
                                                            class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-0.5">Enquiry
                                                            Remarks:</span>
                                                        @php
                                                            $remark = trim($firstMember->enquiry_remarks ?? '');
                                                        @endphp

                                                        @if($remark !== '' && strtoupper($remark) !== 'N/A')
                                                            <div x-data="{ tooltip: false }" @mouseenter="tooltip = true"
                                                                @mouseleave="tooltip = false" @click.outside="tooltip = false"
                                                                class="relative flex items-center gap-1">

                                                                <span
                                                                    class="text-gray-600 dark:text-gray-300 leading-snug text-[11px] cursor-default">
                                                                    {{ \Illuminate\Support\Str::limit($remark, 20) }}
                                                                </span>

                                                                <button @click="tooltip = !tooltip" type="button"
                                                                    class="text-violet-500 hover:text-violet-700 focus:outline-none shrink-0">
                                                                    <i class="fa-solid fa-circle-info fas fa-info-circle text-[12px]"></i>
                                                                </button>

                                                                {{-- Floating Tooltip --}}
                                                                <div x-show="tooltip" x-transition style="display: none;"
                                                                    class="absolute z-[100] w-56 p-2.5 mt-1 text-[11px] leading-relaxed text-white bg-gray-800 dark:bg-gray-700 rounded-lg shadow-xl whitespace-normal break-words top-full right-0 sm:left-0 border border-gray-600">
                                                                    {{ $remark }}
                                                                </div>
                                                            </div>
                                                        @else
                                                            <p class="text-gray-600 dark:text-gray-300 leading-snug text-[11px]">
                                                                N/A
                                                            </p>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        </td>

                                        {{-- Action — View Form only --}}
                                        <td class="px-4 py-3 text-center whitespace-nowrap align-top">
                                            <a href="{{ route('annapurna-yojana.details', ['family_id' => $firstMember->family_id, 'type' => 'verifier']) }}"
                                                title="View Full Application" x-on:click="$dispatch('showloader')"
                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-[11px] font-semibold
                                                                                                                                                                                                                                                                           rounded-lg border border-violet-300 text-violet-700 hover:bg-violet-50
                                                                                                                                                                                                                                                                           dark:border-violet-700 dark:text-violet-400 dark:hover:bg-violet-950/20 transition-colors">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                        d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                        d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7
                                                                                                                                                                                                                                                                                -1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                </svg>
                                                View Form
                                            </a>
                                        </td>

                                    </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-16 text-center">
                                <div class="flex flex-col items-center gap-3 text-gray-400">
                                    <svg class="w-12 h-12 opacity-40" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1"
                                            d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2
                                                                                                   M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                    </svg>
                                    <p class="text-sm font-semibold text-gray-500">No applications found</p>
                                    <p class="text-xs text-gray-400">Try adjusting your search or filter criteria</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- ── Footer: per-page + pagination ──────────────────────────────── --}}
        <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3
                    border-t border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/30">

            <div class="flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                <label for="verifierPerPage" class="font-medium">Rows per page:</label>
                <select id="verifierPerPage" wire:model.live="perPage" class="border border-gray-200 rounded-md px-2 py-1 text-xs
                           dark:bg-gray-700 dark:border-gray-600 dark:text-white
                           focus:ring-2 focus:ring-violet-500">
                    @foreach ([10, 15, 25, 50, 100] as $n)
                        <option value="{{ $n }}">{{ $n }}</option>
                    @endforeach
                </select>
                <span>
                    Showing
                    <strong>{{ $paginator->firstItem() ?? 0 }}</strong>–<strong>{{ $paginator->lastItem() ?? 0 }}</strong>
                    of <strong>{{ number_format($paginator->total()) }}</strong> families
                </span>
            </div>

            <div class="text-xs">
                {{ $paginator->links('vendor.livewire.simple') }}
            </div>
        </div>

    </div>

</div>
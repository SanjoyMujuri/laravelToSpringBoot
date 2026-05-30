@php
    /**
     * Helpers (available inside this blade only)
     */

    /** Mask Aadhaar — show only last 4 digits */
    $maskAadhaar = fn(?string $no): string =>
        $no ? str_repeat('×', max(0, strlen(trim($no)) - 4)) . substr(trim($no), -4) : '—';

    /** Calculate age from a date string */
    $calcAge = function (?string $dob): string {
        if (!$dob) return '—';
        try {
            return (string) \Carbon\Carbon::parse($dob)->age;
        } catch (\Throwable) {
            return '—';
        }
    };

    /** Build readable address from family row */
    $buildAddress = function ($row): string {
        $parts = [];
        if ($row->area_type === 'Rural') {
            if ($row->district) $parts[] = 'Dist: ' . $row->district;
            if ($row->block)    $parts[] = 'Block: ' . $row->block;
            if ($row->gp)       $parts[] = 'GP: ' . $row->gp;
            if ($row->ward)     $parts[] = 'Ward: ' . $row->ward;
        } else {
            if ($row->district) $parts[] = 'Dist: ' . $row->district;
            if ($row->ulb)      $parts[] = 'ULB: ' . $row->ulb;
            if ($row->ward)     $parts[] = 'Ward: ' . $row->ward;
        }
        return $parts ? implode(' / ', $parts) : '—';
    };

    /** Row-group palette — alternates per family */
    $groupColors = [
        'bg-white',
        'bg-violet-50/40',
    ];
@endphp

<div class="w-full space-y-4" wire:loading.class="opacity-60">

    {{-- Toast/Session messages --}}
    @if (session()->has('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-2xl shadow-sm flex items-center gap-3">
            <svg class="w-5 h-5 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span class="text-sm font-semibold">{{ session('success') }}</span>
        </div>
    @endif

    @if (session()->has('error'))
        <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-2xl shadow-sm flex items-center gap-3">
            <svg class="w-5 h-5 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span class="text-sm font-semibold">{{ session('error') }}</span>
        </div>
    @endif


    {{-- ── Filters ───────────────────────────────────────────────────────── --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-4 space-y-3">

        {{-- Queue Tabs Switcher --}}
        <div class="flex border-b border-gray-100 dark:border-gray-700 mb-2">
            <button wire:click="setQueue('pending')" 
                class="px-5 py-2.5 text-xs font-bold border-b-2 transition duration-150 flex items-center gap-2 {{ $application_queue === 'pending' ? 'border-violet-600 text-violet-600 bg-violet-50/30' : 'border-transparent text-gray-400 hover:text-gray-600' }}">
                <i class="fas fa-hourglass-half"></i>
                Pending Verification Queue ({{ $application_queue === 'pending' ? number_format($paginator->total()) : '...' }})
            </button>
            <button wire:click="setQueue('reverted')" 
                class="px-5 py-2.5 text-xs font-bold border-b-2 transition duration-150 flex items-center gap-2 {{ $application_queue === 'reverted' ? 'border-violet-600 text-violet-600 bg-violet-50/30' : 'border-transparent text-gray-400 hover:text-gray-600' }}">
                <i class="fas fa-undo"></i>
                Reverted by Approver ({{ $application_queue === 'reverted' ? number_format($paginator->total()) : '...' }})
            </button>
        </div>

        {{-- LGD Location Filter (District / Rural-Urban / Block-ULB / GP-Ward) --}}
        <livewire:filter-lgd-master :button_show="1" />

        {{-- Secondary filters: Gender + Free-text Search --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-gray-100 dark:border-gray-700">

            {{-- Gender --}}
            <div>
                <label class="block text-xs font-semibold text-gray-500 mb-1 uppercase tracking-wide">
                    Gender
                </label>
                <select wire:model.live="gender"
                    class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg
                           focus:ring-2 focus:ring-violet-500 focus:border-violet-500
                           dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                    <option value="">All Genders</option>
                    <option value="Male">Male</option>
                    <option value="Female">Female</option>
                    <option value="Other">Other</option>
                </select>
            </div>

            {{-- Search --}}
            <div>
                <label class="block text-xs font-semibold text-gray-500 mb-1 uppercase tracking-wide">
                    Search
                </label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-gray-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M21 21l-4.35-4.35M17 11A6 6 0 1 1 5 11a6 6 0 0 1 12 0z"/>
                        </svg>
                    </span>
                    <input wire:model.live.debounce.500ms="search"
                        type="text"
                        placeholder="App ID / Member Name / Aadhaar / Mobile"
                        class="w-full pl-9 pr-3 py-2 text-sm border border-gray-200 rounded-lg
                               focus:ring-2 focus:ring-violet-500 focus:border-violet-500
                               dark:bg-gray-700 dark:border-gray-600 dark:text-white" />
                </div>
            </div>

        </div>

        {{-- Reset all --}}
        @if ($search || $gender)
            <div class="flex justify-end">
                <button wire:click="resetFilters"
                    class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-medium
                           text-red-600 border border-red-200 rounded-lg hover:bg-red-50 transition">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                    Clear All Filters
                </button>
            </div>
        @endif
    </div>

    {{-- ── Table ─────────────────────────────────────────────────────────── --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">

        {{-- Loading bar --}}
        <div wire:loading.delay
            class="h-1 w-full bg-gradient-to-r from-violet-500 via-indigo-500 to-violet-500
                   animate-pulse rounded-t-2xl">
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead style="background-color: #5b21b6 !important; color: #ffffff !important;" class="text-xs uppercase tracking-wider">
                    <tr style="background-color: #5b21b6 !important; color: #ffffff !important;">
                        <th style="background-color: #5b21b6 !important; color: #ffffff !important; color: white !important;" class="px-4 py-3 text-left whitespace-nowrap">Temp. Application ID</th>
                        <th style="background-color: #5b21b6 !important; color: #ffffff !important; color: white !important;" class="px-4 py-3 text-left whitespace-nowrap">Family Members Name</th>
                        <th style="background-color: #5b21b6 !important; color: #ffffff !important; color: white !important;" class="px-4 py-3 text-left whitespace-nowrap">Mobile No</th>
                        <th style="background-color: #5b21b6 !important; color: #ffffff !important; color: white !important;" class="px-4 py-3 text-left whitespace-nowrap">Aadhaar No</th>
                        <th style="background-color: #5b21b6 !important; color: #ffffff !important; color: white !important;" class="px-4 py-3 text-center whitespace-nowrap">Age</th>
                        <th style="background-color: #5b21b6 !important; color: #ffffff !important; color: white !important;" class="px-4 py-3 text-center whitespace-nowrap">Gender</th>
                        <th style="background-color: #5b21b6 !important; color: #ffffff !important; color: white !important;" class="px-4 py-3 text-left whitespace-nowrap">Address</th>
                        <th style="background-color: #5b21b6 !important; color: #ffffff !important; color: white !important;" class="px-4 py-3 text-center whitespace-nowrap">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y-0">
                    @forelse ($families as $familyId => $members)
                        @php
                            $first       = $members->first();
                            $colorClass  = $groupColors[$loop->index % 2];
                            $memberCount = $members->count();

                            // Determine isEligible: applying=true AND female AND age 25-59
                            $eligibilityCheck = function($m): bool {
                                if (!$m->applying_for_annapurna_bhandar) return false;
                                if (strtolower($m->gender ?? '') !== 'female') return false;
                                if (!$m->date_of_birth) return false;
                                try {
                                    $age = \Carbon\Carbon::parse($m->date_of_birth)->age;
                                    return $age >= 25 && $age < 60;
                                } catch (\Throwable) { return false; }
                            };

                            // Sort: actionable (eligible + pending) first, rest after
                            $sortedMembers = $members->sortBy(function($m) use ($eligibilityCheck) {
                                $roleId   = (int)($m->member_role_id ?? 0);
                                $reverted = (int)($m->member_is_reverted ?? 0);
                                $eligible = $eligibilityCheck($m);
                                // pending for verifier: role=0 and not reverted, OR role=50 reverted=1 (reverted back)
                                $actionable = $eligible && (($roleId === 0 && $reverted === 0) || ($roleId === 50 && $reverted === 1));
                                return $actionable ? 0 : 1;
                            });

                            $isFirstRow      = true;
                            $lastIsActionable = null;
                        @endphp

                        {{-- Top border between families --}}
                        @if (!$loop->first)
                            <tr><td colspan="8" class="h-px bg-gray-200 dark:bg-gray-600 p-0"></td></tr>
                        @endif

                        @foreach ($sortedMembers as $member)
                            @php
                                $roleId   = (int)($member->member_role_id ?? 0);
                                $reverted = (int)($member->member_is_reverted ?? 0);
                                $age      = $member->date_of_birth ? \Carbon\Carbon::parse($member->date_of_birth)->age : null;
                                $isEligible  = $eligibilityCheck($member);
                                // Actionable in verifier queue:
                                //   pending queue  → role=0,  reverted=0
                                //   reverted queue → role=50, reverted=1
                                $isActionable = $isEligible && (
                                    ($roleId === 0 && $reverted === 0) ||
                                    ($roleId === 50 && $reverted === 1)
                                );
                            @endphp

                            {{-- Segmentation subheader --}}
                            @if ($lastIsActionable !== null && $lastIsActionable !== $isActionable)
                                <tr>
                                    <td colspan="8" class="px-4 py-1 text-[10px] font-black text-gray-500 bg-gray-100/60 dark:bg-gray-900/50 uppercase tracking-wide border-t border-b border-gray-200">
                                        <i class="fas fa-users mr-1 text-gray-400"></i> Other Family Members
                                    </td>
                                </tr>
                            @elseif ($lastIsActionable === null && $isActionable)
                                {{-- Only show the "Pending" header if there are also non-actionable members in this family --}}
                                @if ($sortedMembers->contains(fn($m) => !(
                                    $eligibilityCheck($m) && (
                                        ((int)($m->member_role_id ?? 0) === 0 && (int)($m->member_is_reverted ?? 0) === 0) ||
                                        ((int)($m->member_role_id ?? 0) === 50 && (int)($m->member_is_reverted ?? 0) === 1)
                                    )
                                )))
                                    <tr>
                                        <td colspan="8" class="px-4 py-1 text-[10px] font-black text-violet-600 dark:text-violet-400 bg-violet-50/30 uppercase tracking-wide border-b border-violet-100">
                                            <i class="fas fa-hourglass-half mr-1"></i> Pending Verification Action
                                        </td>
                                    </tr>
                                @endif
                            @endif
                            @php $lastIsActionable = $isActionable; @endphp

                            <tr class="{{ $colorClass }} hover:bg-violet-50/60 dark:hover:bg-gray-700 transition-colors duration-100">

                                {{-- Application ID — shown only for first member of group --}}
                                <td class="px-4 py-2.5 align-top whitespace-nowrap">
                                    @if ($isFirstRow)
                                        <div class="flex flex-col gap-1">
                                            <span class="font-mono text-xs font-semibold text-indigo-700 dark:text-indigo-300
                                                         bg-indigo-50 dark:bg-indigo-900/30 px-2 py-0.5 rounded border border-indigo-100">
                                                #{{ substr($first->application_id, 0, 8) }}…
                                            </span>
                                            <span class="text-[10px] text-gray-400">
                                                {{ $memberCount }} member{{ $memberCount > 1 ? 's' : '' }}
                                            </span>
                                        </div>
                                    @endif
                                </td>

                                {{-- Member Name + HoF badge --}}
                                <td class="px-4 py-2.5 align-middle">
                                    <div class="flex items-center gap-2">
                                        {{-- Avatar initial --}}
                                        <div class="flex-shrink-0 w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold
                                            {{ $member->is_hof
                                                ? 'bg-violet-600 text-white'
                                                : 'bg-gray-200 text-gray-600 dark:bg-gray-600 dark:text-gray-300' }}">
                                            {{ strtoupper(substr($member->member_name ?? '?', 0, 1)) }}
                                        </div>
                                        <div>
                                            <p class="font-medium text-gray-800 dark:text-gray-100 leading-tight">
                                                {{ $member->member_name ?? '—' }}
                                            </p>
                                            @if ($member->is_hof)
                                                <span class="text-[10px] font-semibold text-violet-600 dark:text-violet-400">
                                                    ★ Head of Family
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </td>

                                {{-- Mobile (shown only for HoF) --}}
                                <td class="px-4 py-2.5 align-middle whitespace-nowrap text-gray-600 dark:text-gray-300">
                                    @if ($member->is_hof && $member->mobile_no)
                                        <span class="font-mono text-xs">{{ $member->mobile_no }}</span>
                                    @else
                                        <span class="text-gray-300 dark:text-gray-600">—</span>
                                    @endif
                                </td>

                                {{-- Aadhaar (masked) --}}
                                <td class="px-4 py-2.5 align-middle whitespace-nowrap">
                                    <span class="font-mono text-xs tracking-wider text-gray-700 dark:text-gray-300">
                                        {{ $maskAadhaar($member->aadhaar_no) }}
                                    </span>
                                </td>

                                {{-- Age --}}
                                <td class="px-4 py-2.5 align-middle text-center">
                                    <span class="text-sm font-semibold text-gray-700 dark:text-gray-300">
                                        {{ $age !== null ? $age : '—' }}
                                    </span>
                                </td>

                                {{-- Gender --}}
                                <td class="px-4 py-2.5 align-middle text-center">
                                    @if ($member->gender)
                                        <span class="px-2 py-0.5 text-xs rounded-full font-medium
                                            {{ strtolower($member->gender) === 'male'
                                                ? 'bg-sky-100 text-sky-700'
                                                : (strtolower($member->gender) === 'female'
                                                    ? 'bg-pink-100 text-pink-700'
                                                    : 'bg-gray-100 text-gray-600') }}">
                                            {{ $member->gender }}
                                        </span>
                                    @else
                                        <span class="text-gray-300">—</span>
                                    @endif
                                </td>

                                {{-- Address (shown only for first member) --}}
                                <td class="px-4 py-2.5 align-top text-xs text-gray-600 dark:text-gray-400 max-w-[200px]">
                                    @if ($isFirstRow)
                                        <div class="leading-snug">
                                            @if ($first->area_type)
                                                <span class="inline-block px-1.5 py-0.5 text-[10px] rounded
                                                    {{ $first->area_type === 'Rural'
                                                        ? 'bg-emerald-100 text-emerald-700'
                                                        : 'bg-sky-100 text-sky-700' }} mb-1">
                                                    {{ $first->area_type }}
                                                </span>
                                            @endif
                                            <br>
                                            {{ $buildAddress($first) }}
                                        </div>
                                    @endif
                                </td>

                                {{-- Actions --}}
                                <td class="px-4 py-2.5 align-middle text-center whitespace-nowrap">
                                    <div class="flex flex-col items-center gap-1.5">
                                        {{-- View Form always shown --}}
                                        <a href="{{ route('annapurna-yojana-verification.details', ['family_id' => $member->family_id]) }}"
                                            title="View Form Details"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 text-[11px] font-medium
                                                   rounded-md border border-indigo-300 text-indigo-600 hover:bg-indigo-50 dark:border-indigo-700 dark:text-indigo-400 dark:hover:bg-indigo-950/20 transition-colors">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7
                                                        -1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                            </svg>
                                            View Form
                                        </a>

                                        {{-- Process Action: only for actionable members --}}
                                        @if($isActionable)
                                            <button wire:click="openActionModal({{ $member->family_id }}, 'Verify', {{ $member->member_id }})"
                                                title="Process Decision"
                                                class="inline-flex items-center gap-1 px-2.5 py-1 text-[11px] font-medium
                                                       rounded-md border border-emerald-300 text-emerald-700 hover:bg-emerald-50 dark:border-emerald-700 dark:text-emerald-400 dark:hover:bg-emerald-950/20 transition-colors">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                </svg>
                                                Process Action
                                            </button>
                                        @elseif($isEligible && $roleId === 50 && $reverted === 0)
                                            <span class="inline-flex items-center justify-center gap-1 px-2 py-1 text-[10px] font-bold text-blue-700 bg-blue-50 border border-blue-200 rounded">
                                                Forwarded
                                            </span>
                                        @elseif($isEligible && $roleId === 100)
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 text-[10px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 rounded">
                                                <svg class="w-3 h-3 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                </svg>
                                                Approved
                                            </span>
                                        @elseif($isEligible && $roleId === -100)
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 text-[10px] font-bold text-red-700 bg-red-50 border border-red-200 rounded">
                                                Rejected
                                            </span>
                                        @elseif(!$isEligible)
                                            <span class="text-[10px] text-gray-400 italic">—</span>
                                        @endif
                                    </div>
                                </td>

                             </tr>
                             @php $isFirstRow = false; @endphp
                        @endforeach

                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-16 text-center">
                                <div class="flex flex-col items-center gap-3 text-gray-400">
                                    <svg class="w-12 h-12 opacity-40" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1"
                                            d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2
                                               M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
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
                <label for="perPage" class="font-medium">Rows per page:</label>
                <select id="perPage" wire:model.live="perPage"
                    class="border border-gray-200 rounded-md px-2 py-1 text-xs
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
                {{ $paginator->links() }}
            </div>
        </div>
    </div>

    {{-- ── DECISION DIALOG MODAL (ALPINE + STANDARD CONTROLLER FORM) ── --}}
    @if($showActionModal && $selectedFamilyId && isset($families[$selectedFamilyId]))
        @php
            $selectedMembers = $families[$selectedFamilyId];
            $selectedFamily = $selectedMembers->first();
            $hofMember = $selectedMembers->firstWhere('is_hof', true) ?? $selectedFamily;
            $hofName = $hofMember->member_name ?? '—';
        @endphp
        <div class="fixed inset-0 z-50 flex items-center justify-center overflow-x-hidden overflow-y-auto outline-none focus:outline-none bg-slate-900/60 backdrop-blur-sm">
            <div class="relative w-full max-w-lg mx-auto my-6 p-4"
                 x-data="{ opType: '{{ $modalOpType }}', hasFile: false, fileName: '', fileSize: 0 }">
                
                {{-- Standard HTML Action Form --}}
                <form :action="opType === 'Verify' ? '{{ route('annapurna-yojana.verify') }}' : (opType === 'Approve' ? '{{ route('annapurna-yojana.approve') }}' : (opType === 'Reject' ? '{{ route('annapurna-yojana.reject') }}' : '{{ route('annapurna-yojana.revert') }}'))" 
                      method="POST" 
                      enctype="multipart/form-data" 
                      class="relative flex flex-col w-full bg-white dark:bg-gray-800 border-0 rounded-3xl shadow-2xl outline-none focus:outline-none">
                    
                    @csrf
                    <input type="hidden" name="family_id" value="{{ $selectedFamilyId }}">
                    <input type="hidden" name="member_id" value="{{ $selectedMemberId }}">

                    {{-- Modal Header --}}
                    <div class="flex items-center justify-between p-5 border-b border-gray-100 dark:border-gray-700 rounded-t-3xl bg-slate-50 dark:bg-gray-900/20">
                        <h3 class="text-lg font-black text-slate-800 dark:text-white flex items-center gap-2">
                            <i class="fas fa-file-signature text-indigo-500"></i>
                            Action Decision Panel
                        </h3>
                        <button type="button" wire:click="closeActionModal" class="p-1.5 text-gray-400 hover:text-gray-600 rounded-full transition">
                            <i class="fas fa-times text-base"></i>
                        </button>
                    </div>

                    {{-- Modal Body --}}
                    <div class="relative p-6 flex-auto space-y-4 max-h-[70vh] overflow-y-auto">
                        
                        {{-- Jist of Application --}}
                        <div class="bg-indigo-50/30 dark:bg-indigo-950/20 rounded-2xl p-4 border border-indigo-100/50 space-y-2">
                            <h4 class="text-xs font-bold text-indigo-500 uppercase tracking-wide">Application Summary</h4>
                            <div class="grid grid-cols-2 gap-3 text-xs">
                                <div>
                                    <span class="text-gray-400 block font-medium">Family ID</span>
                                    <span class="font-bold text-slate-800 dark:text-slate-200">#{{ $selectedFamilyId }}</span>
                                </div>
                                <div>
                                    <span class="text-gray-400 block font-medium">Applicant Head</span>
                                    <span class="font-bold text-slate-800 dark:text-slate-200 truncate block">
                                        {{ $hofName }}
                                    </span>
                                </div>
                                @if($selectedMemberId)
                                <div class="col-span-2 border-t pt-1 mt-1 border-indigo-100/30">
                                    <span class="text-gray-400 block font-medium">Target Member for Action</span>
                                    <span class="font-bold text-violet-700 dark:text-violet-400 truncate block">
                                        {{ $selectedMembers->firstWhere('member_id', $selectedMemberId)->member_name ?? '—' }}
                                    </span>
                                </div>
                                @endif
                                <div>
                                    <span class="text-gray-400 block font-medium">District</span>
                                    <span class="font-bold text-slate-800 dark:text-slate-200">{{ $selectedFamily->district ?? '—' }}</span>
                                </div>
                                <div>
                                    <span class="text-gray-400 block font-medium">Total Members</span>
                                    <span class="font-bold text-slate-800 dark:text-slate-200">{{ $selectedMembers->count() }} Members</span>
                                </div>
                            </div>
                        </div>

                        {{-- Operation Type Selector --}}
                        <div class="space-y-2">
                            <label class="block text-xs font-bold text-slate-500 uppercase tracking-wide">Operation Decision</label>
                            <div class="grid grid-cols-3 gap-3">
                                <label class="flex items-center gap-2 p-3 rounded-2xl border cursor-pointer hover:bg-slate-50/50 transition duration-150"
                                       :class="opType === 'Verify' ? 'bg-indigo-50/70 border-indigo-500 text-indigo-700 font-bold shadow-sm shadow-indigo-100' : 'border-gray-200 text-gray-400 dark:border-gray-700'">
                                    <input type="radio" x-model="opType" value="Verify" class="text-indigo-600 focus:ring-indigo-500">
                                    <span class="text-xs">Verify</span>
                                </label>
                                <label class="flex items-center gap-2 p-3 rounded-2xl border cursor-pointer hover:bg-slate-50/50 transition duration-150"
                                       :class="opType === 'Revert' ? 'bg-orange-50/70 border-orange-500 text-orange-700 font-bold shadow-sm shadow-orange-100' : 'border-gray-200 text-gray-400 dark:border-gray-700'">
                                    <input type="radio" x-model="opType" value="Revert" class="text-orange-600 focus:ring-orange-500">
                                    <span class="text-xs">Revert</span>
                                </label>
                                <label class="flex items-center gap-2 p-3 rounded-2xl border cursor-pointer hover:bg-slate-50/50 transition duration-150"
                                       :class="opType === 'Reject' ? 'bg-rose-50/70 border-rose-500 text-rose-700 font-bold shadow-sm shadow-rose-100' : 'border-gray-200 text-gray-400 dark:border-gray-700'">
                                    <input type="radio" x-model="opType" value="Reject" class="text-rose-600 focus:ring-rose-500">
                                    <span class="text-xs">Reject</span>
                                </label>
                            </div>
                        </div>

                        {{-- Remarks --}}
                        <div class="space-y-1">
                            <label class="block text-xs font-bold text-slate-500 uppercase tracking-wide">
                                Operational Remarks 
                                <span class="text-rose-500 font-bold lowercase" x-show="opType === 'Revert' || opType === 'Reject'">(required)</span>
                                <span class="text-gray-400 font-normal lowercase" x-show="opType === 'Verify'">(optional)</span>
                            </label>
                            <textarea name="remarks" 
                                      rows="3" 
                                      :required="opType === 'Revert' || opType === 'Reject'"
                                      placeholder="Provide descriptive remarks detailing your verification findings, reversion reasons, or rejection logic..."
                                      class="w-full text-xs p-3.5 border rounded-2xl border-slate-200 focus:ring-indigo-500 focus:border-indigo-500 block shadow-sm"></textarea>
                        </div>

                        {{-- Document Upload --}}
                        <div class="space-y-1">
                            <label class="block text-xs font-bold text-slate-500 uppercase tracking-wide">Optional supporting document</label>
                            <div class="flex items-center justify-center w-full">
                                <label class="flex flex-col items-center justify-center w-full h-28 border-2 border-dashed rounded-2xl cursor-pointer hover:bg-slate-50/50 border-slate-200 transition">
                                    <div class="flex flex-col items-center justify-center pt-5 pb-6 text-center px-4">
                                        <i class="fas fa-cloud-upload-alt text-slate-400 text-2xl mb-1.5"></i>
                                        <p class="text-xs text-slate-500 font-medium"><span class="font-bold text-indigo-600">Click to upload</span> or drag and drop</p>
                                        <p class="text-[10px] text-slate-400">PDF, PNG, JPG up to 2MB</p>
                                    </div>
                                    <input type="file" 
                                           name="document" 
                                           class="hidden" 
                                           @change="hasFile = true; fileName = $event.target.files[0].name; fileSize = Math.round($event.target.files[0].size / 1024)">
                                </label>
                            </div>

                            {{-- Selected file details --}}
                            <div x-show="hasFile" class="mt-2 p-2.5 bg-slate-50 rounded-xl border border-slate-100 flex items-center justify-between text-[10px] font-mono text-slate-500">
                                <span class="truncate max-w-[200px]" x-text="fileName"></span>
                                <span x-text="`(${fileSize} KB)`"></span>
                            </div>
                        </div>

                    </div>

                    {{-- Modal Footer --}}
                    <div class="flex items-center justify-end p-5 border-t border-gray-100 dark:border-gray-700 rounded-b-3xl bg-slate-50/50">
                        <button type="button" wire:click="closeActionModal" class="px-5 py-2 mr-2 text-xs font-semibold text-gray-500 bg-white border rounded-xl hover:bg-gray-100 transition">
                            Cancel
                        </button>
                        <button type="submit" 
                                class="px-6 py-2 text-xs font-bold text-white rounded-xl shadow-md transition"
                                :class="opType === 'Verify' ? 'bg-gradient-to-r from-indigo-500 to-purple-600 shadow-indigo-500/10 hover:from-indigo-600 hover:to-purple-700' : (opType === 'Revert' ? 'bg-gradient-to-r from-orange-500 to-amber-600 shadow-orange-500/10 hover:from-orange-600 hover:to-amber-700' : 'bg-gradient-to-r from-rose-500 to-red-600 shadow-rose-500/10 hover:from-rose-600 hover:to-red-700')">
                            Submit Decision
                        </button>
                    </div>

                </form>
            </div>
        </div>
    @endif
</div>

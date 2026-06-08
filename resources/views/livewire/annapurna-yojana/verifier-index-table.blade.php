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
        if ($row->district ?? null) $parts[] = 'Dist: ' . $row->district;
        if ($row->block ?? null)    $parts[] = 'Block: ' . $row->block;
        if ($row->gp ?? null)       $parts[] = 'GP: ' . $row->gp;
    } else {
        if ($row->district ?? null) $parts[] = 'Dist: ' . $row->district;
        if ($row->ulb ?? null)      $parts[] = 'ULB: ' . $row->ulb;
        if ($row->ward ?? null)     $parts[] = 'Ward: ' . $row->ward;
    }
    return $parts ? implode(' / ', $parts) : '—';
};

$statusBadge = function (?int $roleId, ?string $status, ?int $isReverted): array {
    if ($isReverted && $roleId == 10) return ['bg-orange-100 text-orange-800 border-orange-200', 'Reverted'];
    if ($roleId == 11) return ['bg-amber-100 text-amber-800 border-amber-200', 'Sent for Enquiry'];
    if ($roleId == 15) return ['bg-violet-100 text-violet-800 border-violet-200', 'Enquiry Processed'];
    if ($roleId == 18) return ['bg-blue-100 text-blue-800 border-blue-200', 'Accepted Family'];
    if (strtoupper($status ?? '') === 'ACCEPTED') return ['bg-blue-100 text-blue-800 border-blue-200', 'Accepted'];
    if ($roleId == 10)  return ['bg-amber-100 text-amber-800 border-amber-200', 'Pending Verification'];
    if ($roleId == 20)  return ['bg-blue-100 text-blue-800 border-blue-200', 'Accepted'];
    if ($roleId == -100 || $roleId == -18 || $roleId == -101 || $roleId == -102) return ['bg-red-100 text-red-800 border-red-200', 'Rejected'];
    return ['bg-gray-100 text-gray-700 border-gray-200', $status ?? 'Unknown'];
};
@endphp

<div class="w-full space-y-4" wire:loading.class="opacity-60">

    {{-- Toast/Session messages --}}
    @if (session()->has('success'))
    <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-2xl shadow-sm flex items-center gap-3">
        <svg class="w-5 h-5 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <span class="text-sm font-semibold">{{ session('success') }}</span>
    </div>
    @endif

    @if (session()->has('error'))
    <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-2xl shadow-sm flex items-center gap-3">
        <svg class="w-5 h-5 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <span class="text-sm font-semibold">{{ session('error') }}</span>
    </div>
    @endif

    {{-- ── Filters ─────────────────────────────────────────────────────────── --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-4 space-y-3">

        {{-- LGD Location Filter --}}
        <livewire:filter-lgd-master :button_show="1" />

        {{-- Search & Entry By --}}
        <div class="pt-2 border-t border-gray-100 dark:border-gray-700 flex flex-col md:flex-row gap-4">
            <div class="flex-1">
                <label class="block text-xs font-semibold text-gray-500 mb-1 uppercase tracking-wide">Search</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-gray-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M21 21l-4.35-4.35M17 11A6 6 0 1 1 5 11a6 6 0 0 1 12 0z" />
                        </svg>
                    </span>
                    <input wire:model.live.debounce.500ms="search"
                        type="text"
                        placeholder="App ID / HoF Name / Mobile No"
                        class="w-full pl-9 pr-3 py-2 text-sm border border-gray-200 rounded-lg
                               focus:ring-2 focus:ring-violet-500 focus:border-violet-500
                               dark:bg-gray-700 dark:border-gray-600 dark:text-white" />
                </div>
            </div>

            <div class="w-full md:w-64">
                <label class="block text-xs font-semibold text-gray-500 mb-1 uppercase tracking-wide">Verification Queue</label>
                <select wire:model.live="verifier_filter"
                    class="w-full py-2 pl-3 pr-8 text-sm border border-gray-200 rounded-lg focus:ring-2 focus:ring-violet-500 focus:border-violet-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                    <option value="0">All (Pending, Enquiry, Accepted)</option>
                    <option value="1">Pending for Verification</option>
                    <option value="2">Pending for Verification after Enquiry</option>
                    <option value="3">Pending for Verification after Accepting the Application</option>
                </select>
            </div>

            <div class="w-full md:w-48">
                <label class="block text-xs font-semibold text-gray-500 mb-1 uppercase tracking-wide">Entry By</label>
                <select wire:model.live="entry_by"
                    class="w-full py-2 pl-3 pr-8 text-sm border border-gray-200 rounded-lg focus:ring-2 focus:ring-violet-500 focus:border-violet-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                    <option value="All">All</option>
                    <option value="Office">Office</option>
                    <option value="Citizen">Citizen</option>
                </select>
            </div>
        </div>

        {{-- Reset --}}
        @if ($search)
        <div class="flex justify-end">
            <button wire:click="resetFilters"
                class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-medium
                           text-red-600 border border-red-200 rounded-lg hover:bg-red-50 transition">
                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
                Clear Filters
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
                    <tr style="background-color: #5b21b6 !important;">
                        <th style="color:#fff;" class="px-4 py-3 text-left whitespace-nowrap">#</th>
                        <th style="color:#fff;" class="px-4 py-3 text-left whitespace-nowrap">App Serial / ID</th>
                        <th style="color:#fff;" class="px-4 py-3 text-left whitespace-nowrap">Head of Family</th>
                        <th style="color:#fff;" class="px-4 py-3 text-center whitespace-nowrap">Members</th>
                        <th style="color:#fff;" class="px-4 py-3 text-left whitespace-nowrap">Location</th>
                        <th style="color:#fff;" class="px-4 py-3 text-center whitespace-nowrap">Area</th>
                        <th style="color:#fff;" class="px-4 py-3 text-center whitespace-nowrap">Entry By</th>
                        <th style="color:#fff;" class="px-4 py-3 text-center whitespace-nowrap">Status</th>
                        <th style="color:#fff;" class="px-4 py-3 text-center whitespace-nowrap">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse ($families as $familyId => $members)
                    @php
                    $firstMember = $members->first();
                    $hof = $members->firstWhere('is_hof', true) ?? $firstMember;
                    [$badgeClass, $badgeLabel] = $statusBadge(
                        (int)($firstMember->family_role_id ?? 10),
                        $firstMember->family_status ?? null,
                        (int)($firstMember->family_is_reverted ?? 0)
                    );
                    $rowBg = $loop->even ? 'bg-white dark:bg-gray-800' : 'bg-violet-50/30 dark:bg-gray-750';
                    @endphp
                    <tr class="{{ $rowBg }} hover:bg-violet-50/60 dark:hover:bg-gray-700 transition-colors">

                        {{-- Row # --}}
                        <td class="px-4 py-3 text-xs text-gray-400 font-mono align-top">{{ ($paginator->currentPage() - 1) * $perPage + $loop->iteration }}</td>

                        {{-- App Serial / ID --}}
                        <td class="px-4 py-3 whitespace-nowrap align-top">
                            <div class="flex flex-col gap-0.5">
                                @if($firstMember->app_serial)
                                <span class="font-mono text-xs font-bold text-violet-700 bg-violet-50 px-2 py-0.5 rounded border border-violet-100 w-fit">
                                    #{{ $firstMember->app_serial }}
                                </span>
                                @endif
                                <span class="font-mono text-[10px] text-gray-400">
                                    {{ substr($firstMember->application_id ?? $firstMember->family_id, 0, 12) }}…
                                </span>
                            </div>
                        </td>

                        {{-- Head of Family --}}
                        <td class="px-4 py-3 align-top">
                            <div class="flex items-center gap-2 mb-1">
                                <div class="w-7 h-7 rounded-full bg-violet-600 text-white flex items-center justify-center text-xs font-bold flex-shrink-0">
                                    {{ strtoupper(substr($hof->member_name ?? '?', 0, 1)) }}
                                </div>
                                <div>
                                    <p class="font-semibold text-gray-800 dark:text-gray-100 text-sm leading-tight">
                                        {{ $hof->member_name ?? '—' }} <span class="text-[10px] font-normal text-violet-600 bg-violet-100 px-1 rounded">HoF</span>
                                    </p>
                                    @if($hof->mobile_no)
                                    <span class="font-mono text-[11px] text-gray-500"><i class="fas fa-phone-alt text-[10px]"></i> {{ $hof->mobile_no }}</span>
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
                                        <span class="font-medium text-gray-700 dark:text-gray-200">{{ $m->member_name }}</span>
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

                        {{-- Entry By --}}
                        <td class="px-4 py-3 text-center align-top whitespace-nowrap">
                            @if(isset($firstMember->create_mode))
                                @if(strtoupper($firstMember->create_mode) === 'C')
                                    <span class="px-2.5 py-1 text-[10px] font-bold rounded-full bg-indigo-50 text-indigo-700 border border-indigo-150 dark:bg-indigo-950/40 dark:text-indigo-300 dark:border-indigo-900">
                                        <i class="fas fa-user text-[9px] mr-1"></i>Citizen
                                    </span>
                                @elseif(strtoupper($firstMember->create_mode) === 'O')
                                    <span class="px-2.5 py-1 text-[10px] font-bold rounded-full bg-slate-100 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700">
                                        <i class="fas fa-building text-[9px] mr-1"></i>Office
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 text-[10px] font-bold rounded-full bg-gray-100 text-gray-700 border border-gray-300 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700">
                                        {{ $firstMember->create_mode }}
                                    </span>
                                @endif
                            @else
                                <span class="text-gray-400">—</span>
                            @endif
                        </td>

                        {{-- Status --}}
                        <td class="px-4 py-3 text-center whitespace-nowrap align-top">
                            <span class="px-2 py-0.5 text-[10px] font-extrabold border rounded {{ $badgeClass }}">
                                {{ $badgeLabel }}
                            </span>
                        </td>

                        {{-- Action — View Form only --}}
                        <td class="px-4 py-3 text-center whitespace-nowrap align-top">
                            <a href="{{ route('annapurna-yojana.details', ['family_id' => $firstMember->family_id, 'type' => 'verifier']) }}"
                                title="View Full Application"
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
                        <td colspan="9" class="px-6 py-16 text-center">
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
                <select id="verifierPerPage" wire:model.live="perPage"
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

</div>
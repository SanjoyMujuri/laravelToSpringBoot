<div class="w-full space-y-6 pb-12" 
    x-data="{ showConfirmApprove: false, showConfirmReject: false, showProcessModal: false, selectedMemberToReject: null, rejectType: true }"
    @close-approve-lot-modal.window="showConfirmApprove = false; showProcessModal = false;">

    {{-- Page Header --}}
    <div class="shadow-lg rounded-2xl px-6 py-5 flex items-center justify-between border border-white/10"
         style="background: linear-gradient(135deg, #b34700 0%, #e06b00 50%, #f5a623 100%);">
        <div>
            <h1 class="text-xl font-extrabold text-white tracking-wide">
                {{ config('jblbConf.headLine', 'Annapurna Yojana') }} — Lot Approval
            </h1>
            <p class="text-orange-100 text-xs mt-1">
                Approve or reject finalized lots submitted by Verifiers.
            </p>
        </div>
        <div class="p-3 bg-white/10 rounded-xl backdrop-blur-md">
            <svg class="w-8 h-8 text-white opacity-90" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
            </svg>
        </div>
    </div>


    {{-- Main View: List of Lots waiting for Approval --}}
    @if(empty($selected_lot_no))

    {{-- Filters --}}
    {{-- LGD Filters --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-md border border-gray-100 dark:border-gray-700/50 p-6 mb-6">
        <livewire:filter-lgd-master-lot-gen />
        
        <div class="mt-4 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex-1">
                @error('district_id') <span class="text-red-500 text-xs font-semibold block">{{ $message }}</span> @enderror
                @error('local_body_code') <span class="text-red-500 text-xs font-semibold block">{{ $message }}</span> @enderror
                @error('selected_gp_ward') <span class="text-red-500 text-xs font-semibold block">{{ $message }}</span> @enderror
            </div>
            <div class="flex gap-2">
                <button type="button" wire:click="clearFilters" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold rounded-xl transition-colors">Clear</button>
                <button type="button" wire:click="searchLots" class="px-4 py-2 bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold rounded-xl shadow-md transition-colors">Search</button>
                <button type="button" wire:click="viewAllPendingLots" wire:loading.attr="disabled" wire:target="viewAllPendingLots" class="inline-flex items-center justify-center gap-2 px-4 py-2 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white text-xs font-bold rounded-xl shadow-md transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                    <span wire:loading.remove wire:target="viewAllPendingLots">Pending Lot Approval</span>
                    <svg wire:loading wire:target="viewAllPendingLots" class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path>
                    </svg>
                    <span wire:loading wire:target="viewAllPendingLots">Loading...</span>
                </button>
            </div>
        </div>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-md border border-gray-100 dark:border-gray-700/50 overflow-hidden">
        <div class="px-6 py-5 bg-white dark:bg-gray-800 border-b border-gray-100 dark:border-gray-700/50">
            <h3 class="text-base font-bold text-gray-800 dark:text-gray-200">Pending Lots ({{ count($lots) }})</h3>
            <p class="text-xs text-gray-500 mt-0.5">Below are the payment lots finalized by Verifiers and waiting for approval.</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-orange-100 dark:bg-orange-900/40 border-y border-orange-200 dark:border-orange-800/50 shadow-sm">
                        <th class="py-3.5 px-6 text-[11px] font-extrabold text-orange-900 dark:text-orange-300 uppercase tracking-wider">Lot Number</th>
                        <th class="py-3.5 px-6 text-[11px] font-extrabold text-orange-900 dark:text-orange-300 uppercase tracking-wider">Status</th>
                        <th class="py-3.5 px-6 text-[11px] font-extrabold text-orange-900 dark:text-orange-300 uppercase tracking-wider">Beneficiaries Count</th>
                        <th class="py-3.5 px-6 text-[11px] font-extrabold text-orange-900 dark:text-orange-300 uppercase tracking-wider">Location</th>                       
                        <th class="py-3.5 px-6 text-[11px] font-extrabold text-orange-900 dark:text-orange-300 uppercase tracking-wider">Created At</th>
                        <th class="py-3.5 px-6 text-[11px] font-extrabold text-orange-900 dark:text-orange-300 uppercase tracking-wider text-center">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700/50">
                    @forelse($lots as $lot)
                    <tr class="hover:bg-gray-50/30 dark:hover:bg-gray-900/10">
                        <td class="py-4 px-6 text-sm font-extrabold text-orange-600 dark:text-orange-400">{{ $lot->lot_no }}</td>
                        <td class="py-4 px-6 text-sm font-semibold text-gray-800 dark:text-gray-200">
                            {{ $lot->lot_status == 1 ? 'Pending' : ($lot->lot_status == 2 ? 'Approved' : 'Rejected') }}
                        </td>
                        <td class="py-4 px-6">
                            <span class="inline-flex items-center px-2.5 py-1 rounded bg-orange-50 dark:bg-orange-950/20 text-orange-700 dark:text-orange-400 font-extrabold text-xs">
                                {{ $lot->ben_count }} Applicants
                            </span>
                        </td>
                        <td class="py-4 px-6">
                            <div class="flex flex-col gap-1 text-xs">
                                <span class="font-semibold text-slate-700 dark:text-slate-300">
                                    <span class="text-[10px] font-bold text-slate-400 uppercase">Block/MC:</span>
                                    {{ $lot->lgd_block_mc_name ?? $lot->lgd_block_mc_code }}
                                </span>
                                <span class="font-semibold text-slate-700 dark:text-slate-300">
                                    <span class="text-[10px] font-bold text-slate-400 uppercase">GP/Ward:</span>
                                    {{ $lot->lgd_gp_ward_name ?? $lot->lgd_gp_ward_code }}
                                </span>
                            </div>
                        </td>
                        <td class="py-4 px-6 text-sm text-gray-500 dark:text-gray-400 font-semibold font-mono">
                            {{ date('d-M-Y h:i A', strtotime($lot->created_at)) }}
                        </td>
                        <td class="py-4 px-6 text-center space-x-2">
                            <button type="button" @click="showProcessModal = true; $wire.set('processing_lot_no', '{{ $lot->lot_no }}')" class="inline-flex items-center gap-1 px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-xs shadow-md transition-colors">
                                Processed
                            </button>
                            <button type="button" wire:click="selectLot('{{ $lot->lot_no }}')" wire:loading.attr="disabled" wire:target="selectLot('{{ $lot->lot_no }}')" class="inline-flex items-center gap-1 px-4 py-2 bg-orange-600 hover:bg-orange-700 text-white font-bold rounded-xl text-xs shadow-md shadow-orange-600/10 transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                                <span wire:loading.remove wire:target="selectLot('{{ $lot->lot_no }}')">View Details</span>
                                <svg wire:loading wire:target="selectLot('{{ $lot->lot_no }}')" class="w-3 h-3 animate-spin" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path>
                                </svg>
                                <span wire:loading wire:target="selectLot('{{ $lot->lot_no }}')">Loading...</span>
                            </button>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="py-8 text-center text-gray-500 dark:text-gray-400 font-semibold text-sm">No lots pending approval for your district.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination Links for Lots --}}
        @if(is_object($lots) && method_exists($lots, 'hasPages') && $lots->hasPages())
        <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-700/50">
            {{ $lots->links() }}
        </div>
        @endif
    </div>
    @endif

    {{-- Detail View: Expanded Lot view --}}
    @if(!empty($selected_lot_no))
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-md border border-gray-100 dark:border-gray-700/50 overflow-hidden">
        
        {{-- Header & Stats --}}
        <div class="px-6 py-5 bg-white dark:bg-gray-800 border-b border-gray-100 dark:border-gray-700/50 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <button type="button" wire:click="closeLotDetails" class="p-2 border border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-900 rounded-xl transition-colors" title="Close">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                    </svg>
                </button>
                <div>
                    <h3 class="text-sm font-bold text-gray-800 dark:text-gray-200 flex items-center gap-2">
                        Lot: <span class="text-orange-600 dark:text-orange-400 font-mono">{{ $selected_lot_no }}</span>
                    </h3>
                    <p class="text-xs text-gray-500 mt-0.5">
                        GP/Ward: <span class="font-bold text-slate-700 dark:text-slate-350">{{ $selected_lot_master->lgd_gp_ward_name ?? $selected_lot_master->lgd_gp_ward_code ?? '—' }}</span> (Code: {{ $selected_lot_master->lgd_gp_ward_code ?? '—' }}) | Period: {{ date('F', mktime(0, 0, 0, $selected_lot_master->lot_month ?? 1, 10)) }} / {{ $selected_lot_master->lot_year ?? 2026 }}
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-6">
                <div class="flex flex-wrap items-center gap-3 sm:gap-4">
                    <div class="flex flex-col px-4 py-2 rounded-lg bg-white border border-slate-200/80 shadow-sm min-w-[5.5rem] dark:bg-slate-900 dark:border-slate-700">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1 text-center">Total</span>
                        <span class="text-lg font-black text-slate-800 dark:text-slate-100 leading-none text-center">{{ $totalMembers ?? 0 }}</span>
                    </div>
                    <div class="flex flex-col px-4 py-2 rounded-lg bg-emerald-50 border border-emerald-200/60 shadow-sm min-w-[5.5rem] dark:bg-emerald-950/20 dark:border-emerald-900/50">
                        <span class="text-[10px] font-bold text-emerald-600 uppercase tracking-wider mb-1 text-center">Accepted</span>
                        <span class="text-lg font-black text-emerald-700 dark:text-emerald-400 leading-none text-center">{{ $selected_lot_master ? $selected_lot_master->ben_count : '—' }}</span>
                    </div>
                    <div class="flex flex-col px-4 py-2 rounded-lg bg-rose-50 border border-rose-200/60 shadow-sm min-w-[5.5rem] dark:bg-rose-950/20 dark:border-rose-900/50">
                        <span class="text-[10px] font-bold text-rose-500 uppercase tracking-wider mb-1 text-center">Rejected</span>
                        <span class="text-lg font-black text-rose-700 dark:text-rose-400 leading-none text-center">{{ $selected_lot_master && isset($totalMembers) ? ($totalMembers - $selected_lot_master->ben_count) : '—' }}</span>
                    </div>
                </div>
                <div class="border-l border-gray-200 dark:border-gray-700 pl-6 flex items-center gap-3">
                    <button type="button" wire:click="exportExcel" wire:loading.attr="disabled" wire:target="exportExcel" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-sm shadow-md transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                        <svg wire:loading.remove wire:target="exportExcel" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                        <svg wire:loading wire:target="exportExcel" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path>
                        </svg>
                        <span wire:loading.remove wire:target="exportExcel">Export Excel</span>
                        <span wire:loading wire:target="exportExcel">Exporting...</span>
                    </button>
                    <button type="button" @click="showProcessModal = true; $wire.set('processing_lot_no', '{{ $selected_lot_no }}')" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-orange-600 hover:bg-orange-700 text-white font-bold rounded-xl text-sm shadow-md transition-colors">
                        Process Lot
                    </button>
                </div>
            </div>
        </div>

        {{-- Search --}}
        <div class="px-6 pb-3 flex justify-end mt-4">
            <div class="flex flex-col sm:flex-row items-start sm:items-center gap-3 w-full sm:w-auto">
                <div class="relative w-full sm:w-72">
                    <input type="text" wire:model="searchAadhaar" maxlength="12"
                        class="bg-white border border-slate-200 text-slate-700 text-sm font-bold rounded-xl focus:ring-orange-500 focus:border-orange-500 block w-full px-4 py-2.5 dark:bg-slate-900 dark:border-slate-700 dark:placeholder-slate-400 dark:text-slate-100 shadow-sm"
                        placeholder="Enter 12-digit Aadhaar"
                        oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                        onkeydown="if (event.key === 'Enter') { $wire.searchAadhaarList() }">
                    @error('searchAadhaar')
                    <span class="absolute -bottom-5 left-1 text-[11px] font-bold text-red-500 whitespace-nowrap">{{ $message }}</span>
                    @enderror
                </div>

                <div class="flex items-center gap-2 w-full sm:w-auto">
                    <button type="button" wire:click="searchAadhaarList"
                        class="flex-1 sm:flex-none flex items-center justify-center gap-2 px-5 py-2.5 bg-orange-600 hover:bg-orange-700 text-white font-bold rounded-xl text-sm transition-colors shadow-sm">
                        <svg wire:loading.remove wire:target="searchAadhaarList" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                        <svg wire:loading wire:target="searchAadhaarList" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path>
                        </svg>
                        Search
                    </button>
                    <button type="button" wire:click="resetSearchAadhaar"
                        class="flex-1 sm:flex-none flex items-center justify-center gap-2 px-5 py-2.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-300 font-bold rounded-xl text-sm transition-colors shadow-sm">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 1121.21 6H16"></path>
                        </svg>
                        Reset
                    </button>
                </div>
            </div>
        </div>

        {{-- Members Table --}}
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-orange-100 dark:bg-orange-900/40 border-y border-orange-200 dark:border-orange-800/50 shadow-sm">
                        <th class="py-3.5 px-6 text-[11px] font-extrabold text-orange-900 dark:text-orange-300 uppercase tracking-wider">Sl</th>
                        <th class="py-3.5 px-6 text-[11px] font-extrabold text-orange-900 dark:text-orange-300 uppercase tracking-wider">Applicant Name</th>
                        <th class="py-3.5 px-6 text-[11px] font-extrabold text-orange-900 dark:text-orange-300 uppercase tracking-wider">DOB / Gender</th>
                        <th class="py-3.5 px-6 text-[11px] font-extrabold text-orange-900 dark:text-orange-300 uppercase tracking-wider">Aadhaar No</th>
                        <th class="py-3.5 px-6 text-[11px] font-extrabold text-orange-900 dark:text-orange-300 uppercase tracking-wider">EPIC No</th>
                        <th class="py-3.5 px-6 text-[11px] font-extrabold text-orange-900 dark:text-orange-300 uppercase tracking-wider">Phone No</th>
                        <th class="py-3.5 px-6 text-[11px] font-extrabold text-orange-900 dark:text-orange-300 uppercase tracking-wider">GP/Ward Name (Code)</th>
                        <th class="py-3.5 px-6 text-[11px] font-extrabold text-orange-900 dark:text-orange-300 uppercase tracking-wider text-center">Status</th>
                        <th class="py-3.5 px-6 text-[11px] font-extrabold text-orange-900 dark:text-orange-300 uppercase tracking-wider text-center">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700/50">
                    @forelse($selected_lot_members as $idx => $m)
                    <tr class="hover:bg-gray-50/30 dark:hover:bg-gray-900/10 @if(isset($m->detail_status) && $m->detail_status == -1) bg-red-50/10 dark:bg-red-950/5 opacity-75 @endif">
                        <td class="py-4 px-6 text-sm font-semibold text-slate-400 dark:text-gray-400">{{ $idx + 1 }}</td>
                        <td class="py-4 px-6">
                            <span class="block text-sm font-bold text-slate-800 dark:text-gray-200">{{ $m->member_name }}</span>
                            <!-- <span class="block text-[11px] text-slate-400 font-mono mt-1">FID: {{ $m->family_id }}</span> -->
                        </td>
                        <td class="py-4 px-6">
                            <span class="block text-sm text-slate-700 dark:text-gray-300 font-semibold">{{ $m->date_of_birth ? date('d-M-Y', strtotime($m->date_of_birth)) : '—' }}</span>
                            <span class="block text-xs font-bold uppercase text-slate-400 mt-1">{{ $m->gender }}</span>
                        </td>
                        <td class="py-4 px-6">
                            <span class="text-sm font-bold text-slate-800 dark:text-gray-200 font-mono">{{ '********' . substr($m->aadhaar_no, -4) }}</span>
                        </td>
                        <td class="py-4 px-6">
                            <span class="text-sm font-bold text-slate-800 dark:text-gray-200 font-mono">{{ $m->epic_no ?? 'N/A' }}</span>
                        </td>
                        <td class="py-4 px-6">
                            <span class="text-sm font-bold text-slate-800 dark:text-gray-200 font-mono">{{ $m->mobile_no ?? 'N/A' }}</span>
                        </td>
                        <td class="py-4 px-6">
                            @if(!empty($m->lgd_gp_ward_name))
                                <span class="block text-sm font-semibold text-slate-800 dark:text-gray-200">{{ $m->lgd_gp_ward_name }}</span>
                                <span class="inline-block text-[10px] text-slate-400 font-mono mt-1 bg-slate-50 dark:bg-slate-900 px-1.5 py-0.5 rounded border border-slate-100 dark:border-slate-800">Code: {{ $m->lgd_gp_ward_code }}</span>
                            @else
                                <span class="text-xs font-mono font-bold bg-amber-50 dark:bg-amber-950/20 px-2.5 py-1.5 border border-amber-200/50 rounded-lg text-amber-800 dark:text-amber-300">{{ $m->lgd_gp_ward_code }}</span>
                            @endif
                        </td>
                        <td class="py-4 px-6 text-center">
                            @if(isset($m->detail_status) && $m->detail_status == 1)
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold bg-emerald-50 dark:bg-emerald-950/30 text-emerald-700 dark:text-emerald-400 border border-emerald-200/50">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                Active
                            </span>
                            @else
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold bg-rose-50 dark:bg-rose-950/30 text-rose-700 dark:text-rose-400 border border-rose-200/50">
                                <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                Rejected
                            </span>
                            @endif
                        </td>
                        <td class="py-4 px-6 text-center">
                            <div class="flex items-center justify-center gap-3">
                                {{-- Preview --}}
                                <button type="button" wire:click="preview('{{ $m->family_id ?? '' }}', {{ $m->lgd_district_code ?? 'null' }})" class="h-8 w-8 flex items-center justify-center rounded-full border border-orange-200/60 bg-orange-50 hover:bg-orange-100 text-orange-600 dark:border-orange-900/40 dark:bg-orange-950/20 dark:hover:bg-orange-900/40 dark:text-orange-400 transition-all hover:scale-105 shadow-sm" title="Preview Application">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                </button>

                                {{-- Reject / Restore --}}
                                @if(isset($m->detail_status) && $m->detail_status == -1)
                                <button type="button" @click="selectedMemberToReject = '{{ $m->member_id ?? '' }}'; rejectType = false" class="h-8 w-8 flex items-center justify-center rounded-full border border-emerald-200/60 bg-emerald-50 hover:bg-emerald-100 text-emerald-600 dark:border-emerald-900/40 dark:bg-emerald-950/20 dark:hover:bg-emerald-900/40 dark:text-emerald-400 transition-all hover:scale-105 shadow-sm" title="Restore Member">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 1121.21 6H16" />
                                    </svg>
                                </button>
                                @else
                                <button type="button" @click="selectedMemberToReject = '{{ $m->member_id ?? '' }}'; rejectType = true" class="h-8 w-8 flex items-center justify-center rounded-full border border-rose-200/60 bg-rose-50 hover:bg-rose-100 text-rose-600 dark:border-rose-900/40 dark:bg-rose-950/20 dark:hover:bg-rose-900/40 dark:text-rose-400 transition-all hover:scale-105 shadow-sm" title="Reject Payment">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="py-8 text-center text-gray-500 dark:text-gray-400 font-semibold text-sm">No members found in this lot.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        {{-- Pagination Links --}}
        @if($selected_lot_members && $selected_lot_members->hasPages())
        <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-700/50">
            {{ $selected_lot_members->links() }}
        </div>
        @endif

    </div>
    @endif

    {{-- CONFIRMATION DIALOGS --}}

    {{-- Approve Lot Confirmation --}}
    <div x-show="showConfirmApprove" class="fixed inset-0 z-[999] flex items-center justify-center p-4 bg-gray-950/40 backdrop-blur-sm" x-cloak>
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl border border-gray-100 dark:border-gray-700 max-w-md w-full p-6 space-y-4">
            <div class="flex items-center gap-3 text-emerald-600 dark:text-emerald-400">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <h4 class="text-base font-bold">Confirm Lot Approval?</h4>
            </div>
            <p class="text-sm text-gray-600 dark:text-gray-300">
                Are you sure you want to approve this lot? Approving will register the lot as approved for payment, and finalize the status of all applicants to APPROVED.
            </p>
            <div class="flex justify-end gap-3 pt-2">
                <button type="button" @click="showConfirmApprove = false" class="px-4 py-2 border border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-900 text-gray-600 dark:text-gray-300 font-semibold rounded-xl text-xs transition-colors">
                    No, Cancel
                </button>
                <button type="button" wire:click="approveLot($wire.processing_lot_no)" class="flex items-center justify-center gap-2 px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-xs transition-colors disabled:opacity-50 disabled:cursor-not-allowed" wire:loading.attr="disabled" wire:target="approveLot">
                    <span wire:loading.remove wire:target="approveLot">Yes, Approve</span>
                    <svg wire:loading wire:target="approveLot" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path>
                    </svg>
                    <span wire:loading wire:target="approveLot">Approving...</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Reject Lot Confirmation --}}
    <div x-show="showConfirmReject" @close-reject-lot-modal.window="showConfirmReject = false" class="fixed inset-0 z-[999] flex items-center justify-center p-4 bg-gray-950/40 backdrop-blur-sm" x-cloak>
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl border border-gray-100 dark:border-gray-700 max-w-md w-full p-6 space-y-4">
            <div class="flex items-center gap-3 text-red-600 dark:text-red-400">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                <h4 class="text-base font-bold">Confirm Lot Rejection?</h4>
            </div>
            <p class="text-sm text-gray-600 dark:text-gray-300">
                Are you sure you want to reject this entire lot? Rejecting will clear the lot and reset all member application statuses to pending (role 10) so they can be re-lot-generated.
            </p>

            <div class="mt-3">
                <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-1">Remarks <span class="text-red-500">*</span></label>
                <textarea wire:model.defer="rejectRemarks" class="w-full bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-sm text-gray-700 dark:text-gray-300 focus:ring-orange-500 focus:border-orange-500" rows="3" placeholder="Enter reason for rejecting the entire lot..."></textarea>
                @error('rejectRemarks') <span class="text-red-500 text-xs font-semibold block mt-1">{{ $message }}</span> @enderror
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <button type="button" @click="showConfirmReject = false; $wire.set('rejectRemarks', '')" class="px-4 py-2 border border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-900 text-gray-600 dark:text-gray-300 font-semibold rounded-xl text-xs transition-colors">
                    No, Cancel
                </button>
                <button type="button" wire:click="rejectLot($wire.processing_lot_no)" class="flex items-center justify-center gap-2 px-4 py-2 bg-red-600 hover:bg-red-700 text-white font-bold rounded-xl text-xs transition-colors disabled:opacity-50 disabled:cursor-not-allowed" wire:loading.attr="disabled" wire:target="rejectLot">
                    <span wire:loading.remove wire:target="rejectLot">Yes, Reject Lot</span>
                    <svg wire:loading wire:target="rejectLot" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path>
                    </svg>
                    <span wire:loading wire:target="rejectLot">Rejecting...</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Process Lot Modal --}}
    <div x-show="showProcessModal" class="fixed inset-0 z-[999] flex items-center justify-center p-4 bg-gray-950/40 backdrop-blur-sm" x-cloak>
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl border border-gray-100 dark:border-gray-700 max-w-md w-full p-6 space-y-4">
            <div class="flex items-center gap-3 text-orange-600 dark:text-orange-400">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <h4 class="text-base font-bold">Process Lot</h4>
            </div>
            <p class="text-sm text-gray-600 dark:text-gray-300">
                You are processing lot <span class="font-bold text-gray-800 dark:text-gray-200" x-text="$wire.processing_lot_no"></span>. Do you want to approve this lot?
            </p>
            <div class="flex justify-end gap-3 pt-4">
                <button type="button" @click="showProcessModal = false" class="px-4 py-2 border border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-900 text-gray-600 dark:text-gray-300 font-semibold rounded-xl text-xs transition-colors">
                    Cancel
                </button>
                <!-- <button type="button" @click="showProcessModal = false; showConfirmReject = true;" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white font-bold rounded-xl text-xs transition-colors">
                    Reject Lot
                </button> -->
                <button type="button" @click="showProcessModal = false; showConfirmApprove = true;" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-xs transition-colors">
                    Approve Lot
                </button>
            </div>
        </div>
    </div>

    {{-- Reject Member Confirmation Modal --}}
    <div x-show="selectedMemberToReject !== null" @close-reject-modal.window="selectedMemberToReject = null" class="fixed inset-0 z-[999] flex items-center justify-center p-4 bg-gray-950/40 backdrop-blur-sm" x-cloak>
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl border border-gray-100 dark:border-gray-700 max-w-md w-full p-6 space-y-4">
            <div class="flex items-center gap-3" :class="rejectType ? 'text-red-600' : 'text-emerald-600'">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <h4 class="text-base font-bold" x-text="rejectType ? 'Confirm Rejection?' : 'Confirm Restore?'"></h4>
            </div>
            <p class="text-sm text-gray-600 dark:text-gray-300" x-text="rejectType ? 'Are you sure you want to mark this applicant as REJECTED for this payment lot?' : 'Are you sure you want to restore this applicant and include them in the lot?'"></p>
            
            <div x-show="rejectType" class="mt-3">
                <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-1">Remarks <span class="text-red-500">*</span></label>
                <textarea wire:model.defer="rejectRemarks" class="w-full bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-sm text-gray-700 dark:text-gray-300 focus:ring-orange-500 focus:border-orange-500" rows="3" placeholder="Enter reason for rejection..."></textarea>
                @error('rejectRemarks') <span class="text-red-500 text-xs font-semibold block mt-1">{{ $message }}</span> @enderror
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <button type="button" @click="selectedMemberToReject = null; $wire.set('rejectRemarks', '')" class="px-4 py-2 border border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-900 text-gray-600 dark:text-gray-300 font-semibold rounded-xl text-xs transition-colors">
                    No, Cancel
                </button>
                <button type="button" @click="$wire.toggleRejectMember(selectedMemberToReject, rejectType)" class="px-4 py-2 text-white font-bold rounded-xl text-xs transition-colors" :class="rejectType ? 'bg-red-600 hover:bg-red-700' : 'bg-emerald-600 hover:bg-emerald-700'">
                    Yes, Proceed
                </button>
            </div>
        </div>
    </div>

    {{-- Application Preview and Download Modal --}}
    @include('livewire.process-application.partials.application-preview-modal')

</div>

<div class="w-full space-y-6 pb-12" x-data="{ showConfirmApprove: false, showConfirmReject: false, showProcessModal: false }">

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

    {{-- Messages --}}
    @if (session()->has('success'))
        <div class="p-4 bg-emerald-50 dark:bg-emerald-950/20 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-900/30 rounded-xl text-sm font-medium flex items-center gap-2">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            {{ session('success') }}
        </div>
    @endif
    @if (session()->has('error'))
        <div class="p-4 bg-red-50 dark:bg-red-950/20 text-red-700 dark:text-red-400 border border-red-200 dark:border-red-900/30 rounded-xl text-sm font-medium flex items-center gap-2">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            {{ session('error') }}
        </div>
    @endif

    {{-- Main View: List of Lots waiting for Approval --}}
    @if(empty($selected_lot_no))

    {{-- Filters --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-md border border-gray-100 dark:border-gray-700/50 p-6 mb-6">
        <h3 class="text-sm font-bold text-gray-800 dark:text-gray-200 mb-4">Filter Lots</h3>
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-4">
            <div>
                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">Dist Code</label>
                <input type="text" wire:model.defer="search_dist_code" class="w-full rounded-xl border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">Local Body Code</label>
                <input type="text" wire:model.defer="search_local_body_code" class="w-full rounded-xl border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">LGD District</label>
                <input type="text" wire:model.defer="search_lgd_district_code" class="w-full rounded-xl border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">LGD Block/MC</label>
                <input type="text" wire:model.defer="search_lgd_block_mc_code" class="w-full rounded-xl border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">LGD GP/Ward</label>
                <input type="text" wire:model.defer="search_lgd_gp_ward_code" class="w-full rounded-xl border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-sm">
            </div>
        </div>
        <div class="mt-4 flex justify-end gap-2">
            <button type="button" wire:click="resetFilters" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold rounded-xl transition-colors">Clear</button>
            <button type="button" wire:click="$refresh" class="px-4 py-2 bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold rounded-xl shadow-md transition-colors">Search</button>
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
                    <tr class="border-b border-gray-100 dark:border-gray-700/50 bg-gray-50/20 dark:bg-gray-900/5">
                        <th class="py-3 px-6 text-[11px] font-bold text-slate-400 uppercase tracking-wider">Lot Number</th>
                        <th class="py-3 px-6 text-[11px] font-bold text-slate-400 uppercase tracking-wider">Status</th>
                        <th class="py-3 px-6 text-[11px] font-bold text-slate-400 uppercase tracking-wider">Beneficiaries</th>
                        <th class="py-3 px-6 text-[11px] font-bold text-slate-400 uppercase tracking-wider">Location Codes</th>
                        <th class="py-3 px-6 text-[11px] font-bold text-slate-400 uppercase tracking-wider">Created At</th>
                        <th class="py-3 px-6 text-[11px] font-bold text-slate-400 uppercase tracking-wider text-center">Action</th>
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
                            <div class="flex flex-col gap-1 text-[10px] text-slate-500 font-mono">
                                <span>Dist: {{ $lot->dist_code }} | Local Body: {{ $lot->local_body_code }}</span>
                                <span>LGD Dist: {{ $lot->lgd_district_code }} | Block/MC: {{ $lot->lgd_block_mc_code }}</span>
                                <span>LGD GP/Ward: {{ $lot->lgd_gp_ward_code }}</span>
                            </div>
                        </td>
                        <td class="py-4 px-6 text-sm text-gray-500 dark:text-gray-400 font-semibold font-mono">
                            {{ date('d-M-Y h:i A', strtotime($lot->created_at)) }}
                        </td>
                        <td class="py-4 px-6 text-center space-x-2">
                            <button type="button" @click="showProcessModal = true; $wire.set('processing_lot_no', '{{ $lot->lot_no }}')" class="inline-flex items-center gap-1 px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-xs shadow-md transition-colors">
                                Processed
                            </button>
                            <button type="button" wire:click="selectLot('{{ $lot->lot_no }}')" class="inline-flex items-center gap-1 px-4 py-2 bg-orange-600 hover:bg-orange-700 text-white font-bold rounded-xl text-xs shadow-md shadow-orange-600/10 transition-colors">
                                View Details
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
    </div>
    @endif

    {{-- Detail View: Expanded Lot view --}}
    @if(!empty($selected_lot_no))
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-md border border-gray-100 dark:border-gray-700/50 overflow-hidden">
        
        {{-- Header & Stats --}}
        <div class="px-6 py-5 bg-white dark:bg-gray-800 border-b border-gray-100 dark:border-gray-700/50 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <button type="button" wire:click="closeLotDetails" class="p-2 border border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-900 rounded-xl transition-colors">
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

            <div class="text-center sm:text-right">
                <span class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Total Members</span>
                <span class="block text-2xl font-black text-orange-600 mt-1">{{ $selected_lot_members ? $selected_lot_members->total() : 0 }}</span>
            </div>
        </div>

        {{-- Members Table --}}
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-gray-100 dark:border-gray-700/50 bg-gray-50/20 dark:bg-gray-900/5">
                        <th class="py-3 px-6 text-[11px] font-bold text-slate-400 uppercase tracking-wider">Sl</th>
                        <th class="py-3 px-6 text-[11px] font-bold text-slate-400 uppercase tracking-wider">Applicant Name</th>
                        <th class="py-3 px-6 text-[11px] font-bold text-slate-400 uppercase tracking-wider">DOB / Gender</th>
                        <th class="py-3 px-6 text-[11px] font-bold text-slate-400 uppercase tracking-wider">Aadhaar No</th>
                        <th class="py-3 px-6 text-[11px] font-bold text-slate-400 uppercase tracking-wider">GP/Ward Name (Code)</th>

                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700/50">
                    @forelse($selected_lot_members as $idx => $m)
                    <tr class="hover:bg-gray-50/30 dark:hover:bg-gray-900/10">
                        <td class="py-4 px-6 text-sm font-semibold text-slate-400 dark:text-gray-400">{{ $idx + 1 }}</td>
                        <td class="py-4 px-6">
                            <span class="block text-sm font-bold text-slate-800 dark:text-gray-200">{{ $m->member_name }}</span>
                            <span class="block text-[11px] text-slate-400 font-mono mt-1">FID: {{ $m->family_id }}</span>
                        </td>
                        <td class="py-4 px-6">
                            <span class="block text-sm text-slate-700 dark:text-gray-300 font-semibold">{{ $m->date_of_birth ? date('d-M-Y', strtotime($m->date_of_birth)) : '—' }}</span>
                            <span class="block text-xs font-bold uppercase text-slate-400 mt-1">{{ $m->gender }}</span>
                        </td>
                        <td class="py-4 px-6">
                            <span class="text-sm font-bold text-slate-800 dark:text-gray-200 font-mono">{{ $m->aadhaar_no }}</span>
                        </td>
                        <td class="py-4 px-6">
                            @if(!empty($m->lgd_gp_ward_name))
                                <span class="block text-sm font-semibold text-slate-800 dark:text-gray-200">{{ $m->lgd_gp_ward_name }}</span>
                                <span class="inline-block text-[10px] text-slate-400 font-mono mt-1 bg-slate-50 dark:bg-slate-900 px-1.5 py-0.5 rounded border border-slate-100 dark:border-slate-800">Code: {{ $m->lgd_gp_ward_code }}</span>
                            @else
                                <span class="text-xs font-mono font-bold bg-amber-50 dark:bg-amber-950/20 px-2.5 py-1.5 border border-amber-200/50 rounded-lg text-amber-800 dark:text-amber-300">{{ $m->lgd_gp_ward_code }}</span>
                            @endif
                        </td>

                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="py-8 text-center text-gray-500 dark:text-gray-400 font-semibold text-sm">No members found in this lot.</td>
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
                <button type="button" wire:click="approveLot" @click="showConfirmApprove = false" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-xs transition-colors">
                    Yes, Approve
                </button>
            </div>
        </div>
    </div>

    {{-- Reject Lot Confirmation --}}
    <div x-show="showConfirmReject" class="fixed inset-0 z-[999] flex items-center justify-center p-4 bg-gray-950/40 backdrop-blur-sm" x-cloak>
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
            <div class="flex justify-end gap-3 pt-2">
                <button type="button" @click="showConfirmReject = false" class="px-4 py-2 border border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-900 text-gray-600 dark:text-gray-300 font-semibold rounded-xl text-xs transition-colors">
                    No, Cancel
                </button>
                <button type="button" wire:click="rejectLot" @click="showConfirmReject = false" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white font-bold rounded-xl text-xs transition-colors">
                    Yes, Reject Lot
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
                You are processing lot <span class="font-bold text-gray-800 dark:text-gray-200" x-text="$wire.processing_lot_no"></span>. Do you want to approve or reject this lot?
            </p>
            <div class="flex justify-end gap-3 pt-4">
                <button type="button" @click="showProcessModal = false" class="px-4 py-2 border border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-900 text-gray-600 dark:text-gray-300 font-semibold rounded-xl text-xs transition-colors">
                    Cancel
                </button>
                <button type="button" wire:click="rejectLot($wire.processing_lot_no)" @click="showProcessModal = false" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white font-bold rounded-xl text-xs transition-colors">
                    Reject Lot
                </button>
                <button type="button" wire:click="approveLot($wire.processing_lot_no)" @click="showProcessModal = false" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-xs transition-colors">
                    Approve Lot
                </button>
            </div>
        </div>
    </div>


</div>

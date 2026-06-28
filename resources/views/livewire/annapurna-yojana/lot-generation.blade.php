<div class="w-full space-y-6 pb-12"
    x-data="{ 
         showConfirmFinalize: false,
         showConfirmCancel: false, 
         selectedMemberToReject: null, 
         rejectType: true,
         gpWardError: '',
         lotCountError: ''
     }"
    @close-modal.window="showConfirmFinalize = false; showConfirmCancel = false;"
    x-effect="
         if ($wire.district_id && $wire.selected_block_mc_code && $wire.selected_gp_ward) gpWardError = '';
         if ($wire.lot_count) lotCountError = '';
     }">

    {{-- Page Header --}}
    <div class="shadow-lg rounded-2xl px-6 py-5 flex items-center justify-between border border-white/10"
        style="background: linear-gradient(135deg, #b34700 0%, #e06b00 50%, #f5a623 100%);">
        <div>
            <h1 class="text-xl font-extrabold text-white tracking-wide">
                {{ config('jblbConf.headLine', 'Annapurna Yojana') }} — Lot Generation
            </h1>
            <p class="text-orange-100 text-xs mt-1">
                Generate, review, and finalize application lots for payment processing.
            </p>
        </div>
        <div class="p-3 bg-white/10 rounded-xl backdrop-blur-md">
            <svg class="w-8 h-8 text-white opacity-90" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
            </svg>
        </div>
    </div>

    @if(!$has_generated_draft)
    <div class="space-y-6">
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-md border border-gray-100 dark:border-gray-700/50 p-6 space-y-6">
            {{-- LGD Filters --}}
            <livewire:filter-lgd-master-lot-gen />

            <hr class="border-gray-150 dark:border-gray-700/50" />

            {{-- Lot Selection & Generation Button --}}
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-6">
                {{-- Lot Size (Count) Selection --}}
                <div class="w-full md:w-1/3">
                    <label class="block text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-2">Lot Count Limit</label>
                    <div class="flex gap-4">
                        @foreach([100, 500, 1000] as $count)
                        <label class="flex-1 flex items-center justify-center py-2.5 border rounded-xl cursor-pointer text-sm font-semibold transition-all text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-900/50"
                            :class="$wire.lot_count == {{ $count }} ? 'border-orange-600 bg-orange-50 text-orange-700 dark:bg-orange-950/30 dark:text-orange-400 dark:border-orange-500' : (lotCountError ? 'border-red-500 text-red-500 dark:border-red-500' : 'border-gray-200 dark:border-gray-700')">
                            <input type="radio" wire:model.live="lot_count" value="{{ $count }}" class="sr-only" />
                            {{ $count }}
                        </label>
                        @endforeach
                    </div>

                    <span x-show="lotCountError" x-text="lotCountError" class="text-red-500 text-xs font-semibold mt-1 block" x-cloak></span>
                    @error('lot_count')
                    <span x-show="!lotCountError" class="text-red-500 text-xs font-semibold mt-1 block">{{ $message }}</span>
                    @enderror
                </div>

                <div class="flex flex-col items-end gap-2">
                    @if($pending_count !== null)
                    <div class="px-4 py-2 bg-blue-50 border border-blue-200 rounded-xl mb-1 flex items-center gap-2 w-full sm:w-auto justify-between sm:justify-start shadow-sm">
                        <span class="text-xs font-bold text-blue-700 uppercase tracking-wider">Pending Applicants:</span>
                        <span class="text-lg font-black text-blue-600">{{ $pending_count }}</span>
                    </div>
                    @endif
                    <span x-show="gpWardError" x-text="gpWardError" class="text-red-500 text-xs font-semibold block" x-cloak></span>
                    @error('district_id')
                    <span x-show="!gpWardError" class="text-red-500 text-xs font-semibold block">{{ $message }}</span>
                    @enderror
                    @error('local_body_code')
                    <span x-show="!gpWardError" class="text-red-500 text-xs font-semibold block">{{ $message }}</span>
                    @enderror
                    @error('selected_gp_ward')
                    <span x-show="!gpWardError" class="text-red-500 text-xs font-semibold block">{{ $message }}</span>
                    @enderror
                    <div class="flex flex-col sm:flex-row gap-2">
                        <button type="button" wire:click="viewPendingLots"
                            class="inline-flex items-center justify-center gap-2 px-6 py-3 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-sm shadow-sm transition-colors border border-slate-300">
                            Pending Lot verification
                        </button>
                        <button type="button"
                            wire:loading.attr="disabled"
                            wire:target="generateLot"
                            x-on:click="
                                    gpWardError = (!$wire.district_id || !$wire.selected_block_mc_code || !$wire.selected_gp_ward) ? 'Please complete all LGD selections (District, Block, GP/Ward).' : '';
                                    lotCountError = !$wire.lot_count ? 'Please select Lot Count Limit.' : '';
                                    if (!gpWardError && !lotCountError) {
                                        $wire.generateLot();
                                    }
                                "
                            class="inline-flex items-center justify-center gap-2 px-6 py-3 bg-orange-600 hover:bg-orange-700 text-white font-bold rounded-xl text-sm shadow-md shadow-orange-600/10 transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                            <svg wire:loading.remove wire:target="generateLot" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3m0 0v3m0-3h3m-3 0H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <svg wire:loading wire:target="generateLot" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path>
                            </svg>
                            <span wire:loading.remove wire:target="generateLot">Generate Lot Details</span>
                            <span wire:loading wire:target="generateLot">Generating...</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- Pending Lots List --}}
    @if($show_pending_lots)
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-md border border-gray-100 dark:border-gray-700/50 overflow-hidden mt-6">
        <div class="px-6 py-5 border-b border-gray-100 dark:border-gray-700/50 flex justify-between items-center">
            <h3 class="text-lg font-bold text-gray-800 dark:text-gray-200">Pending Lots for Verification</h3>
            <button wire:click="closePendingLots" class="text-sm font-semibold text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300">Close</button>
        </div>
        <div class="p-6">
            @if(empty($pending_lots_list))
            <div class="text-center text-gray-500 py-8 font-semibold">No pending lots found.</div>
            @else
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-gray-200 dark:border-gray-700">
                            <th class="py-3 text-sm font-bold text-gray-600 dark:text-gray-400">Lot Number</th>
                            <th class="py-3 text-sm font-bold text-gray-600 dark:text-gray-400 text-center">Beneficiary Count</th>
                            <th class="py-3 text-sm font-bold text-gray-600 dark:text-gray-400">Generated On</th>
                            <th class="py-3 text-sm font-bold text-gray-600 dark:text-gray-400 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($pending_lots_list as $pl)
                        <tr class="border-b border-gray-100 dark:border-gray-800 hover:bg-gray-50 dark:hover:bg-gray-900/50">
                            <td class="py-3 font-mono font-bold text-orange-600 dark:text-orange-400">{{ $pl->lot_no }}</td>
                            <td class="py-3 text-center font-bold text-gray-700 dark:text-gray-300">{{ $pl->ben_count }}</td>
                            <td class="py-3 text-sm text-gray-600 dark:text-gray-400">{{ \Carbon\Carbon::parse($pl->created_at)->format('d M Y, h:i A') }}</td>
                            <td class="py-3 text-right">
                                <button wire:click="selectPendingLot('{{ $pl->lot_no }}')" class="px-4 py-2 bg-slate-800 text-white text-xs font-bold rounded-lg hover:bg-slate-700">
                                    View Lot Details
                                </button>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        </div>
    </div>
    @endif


    {{-- Action Panel — shown only when list is NOT open AND lot is NOT yet finalized --}}
    @if($has_generated_draft && !$show_list && !$lot_finalized)
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-md border border-gray-100 dark:border-gray-700/50 overflow-hidden">

        {{-- Lot Summary Header --}}
        <div class="px-6 py-5 border-b border-gray-100 dark:border-gray-700/50">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold
                            @if($lot_finalized) bg-emerald-50 text-emerald-700 border border-emerald-200/50 dark:bg-emerald-950/20 dark:text-emerald-400
                            @else bg-amber-50 text-amber-700 border border-amber-200/50 dark:bg-amber-950/20 dark:text-amber-400 @endif">
                            <span class="w-1.5 h-1.5 rounded-full @if($lot_finalized) bg-emerald-500 @else bg-amber-500 @endif"></span>
                            {{ $lot_finalized ? 'Finalized' : 'Pending Finalization' }}
                        </span>
                    </div>
                    <h3 class="text-base font-bold text-gray-800 dark:text-gray-200 mt-2">Lot Generated Successfully</h3>
                    <div class="flex items-center gap-2 mt-1">
                        <span class="text-xs text-gray-500">Lot No:</span>
                        <span class="text-xs font-mono font-extrabold text-orange-600 dark:text-orange-400 bg-orange-50 dark:bg-orange-950/20 px-2.5 py-1 rounded-lg border border-orange-200/50">
                            {{ $current_lot_no }}
                        </span>
                    </div>
                    @if($lotMaster)
                    <div class="flex items-center gap-6 mt-5 pt-4 border-t border-gray-100 dark:border-gray-700/50">
                        <div class="flex flex-col">
                            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Total Members</span>
                            <span class="text-2xl font-black text-slate-800 dark:text-slate-100 leading-none">{{ $lotMaster->ben_count }}</span>
                        </div>
                        <div class="h-8 w-px bg-slate-200 dark:bg-slate-700"></div>
                        <div class="flex flex-col">
                            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Month / Year</span>
                            <span class="text-sm font-bold text-slate-700 dark:text-slate-300 leading-none">{{ date('F', mktime(0,0,0,$lotMaster->lot_month)) }} / {{ $lotMaster->lot_year }}</span>
                        </div>
                        <div class="h-8 w-px bg-slate-200 dark:bg-slate-700"></div>
                        <div class="flex flex-col">
                            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Status</span>
                            <span class="text-sm font-bold leading-none {{ $lot_finalized ? 'text-emerald-600' : 'text-amber-600' }}">
                                {{ $lot_finalized ? 'Finalized (Status 1)' : 'Draft (Status 0)' }}
                            </span>
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Action Buttons --}}
        <div class="px-6 py-5 flex flex-col sm:flex-row items-stretch sm:items-center gap-4">

            {{-- View Lot Details --}}
            <button type="button" wire:click="viewLotDetails" wire:loading.attr="disabled" wire:target="viewLotDetails"
                class="flex-1 flex items-center justify-center gap-2.5 px-6 py-3.5 bg-slate-800 hover:bg-slate-900 dark:bg-slate-700 dark:hover:bg-slate-600 text-white font-bold rounded-xl text-sm shadow-md transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                <svg wire:loading.remove wire:target="viewLotDetails" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                </svg>
                <svg wire:loading wire:target="viewLotDetails" class="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path>
                </svg>
                <span wire:loading.remove wire:target="viewLotDetails">View Lot Details</span>
                <span wire:loading wire:target="viewLotDetails">Loading...</span>
            </button>

            {{-- Finalize Lot --}}
            @if(!$lot_finalized)
            <button type="button" @click="showConfirmFinalize = true"
                class="flex-1 flex items-center justify-center gap-2.5 px-6 py-3.5 bg-gradient-to-r from-orange-600 to-amber-600 hover:from-orange-700 hover:to-amber-700 text-white font-extrabold rounded-xl text-sm shadow-md shadow-orange-500/20 transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                Finalize Lot
            </button>
            @else
            <div class="flex-1 flex items-center justify-center gap-2.5 px-6 py-3.5 bg-emerald-50 dark:bg-emerald-950/20 text-emerald-700 dark:text-emerald-400 font-extrabold rounded-xl text-sm border border-emerald-200/60">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
                Lot Finalized — Sent to Approver
            </div>
            @endif

            {{-- Cancel Lot --}}
            <!-- <button type="button" @click="showConfirmCancel = true"
                class="sm:w-auto px-5 py-3.5 border border-red-200 dark:border-red-900/50 hover:bg-red-50 dark:hover:bg-red-950/20 text-red-600 dark:text-red-400 font-bold rounded-xl text-sm transition-colors">
                Cancel Lot
            </button> -->
        </div>
    </div>
    @endif

    {{-- Beneficiary List — paginated, shown after View Lot Details click --}}
    @if($has_generated_draft && $show_list)
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-md border border-gray-100 dark:border-gray-700/50 overflow-hidden">

        {{-- Table Header --}}
        <div class="p-6 bg-white dark:bg-gray-800 border-b border-gray-100 dark:border-gray-700/50">

            {{-- Top Row: Title & Buttons --}}
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-5">
                <div class="flex items-center gap-3">
                    <h3 class="text-xl font-black text-slate-800 dark:text-slate-100 tracking-tight">Beneficiary List</h3>
                    @if($lot_finalized)
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/60 dark:bg-emerald-950/20 dark:text-emerald-400">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        Finalized
                    </span>
                    @else
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200/60 dark:bg-amber-950/20 dark:text-amber-400">
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                        Pending Finalization
                    </span>
                    @endif
                </div>

                {{-- Action buttons --}}
                <div class="flex items-center gap-2">
                    {{-- Back to Lot Generation --}}
                    <button type="button" wire:click="backToHome"
                        class="flex items-center justify-center gap-1.5 px-4 py-2.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-600 dark:text-slate-300 font-bold rounded-xl text-sm transition-all hover:shadow-sm"
                        title="Back to Lot Generation">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7" />
                        </svg>
                        Back
                    </button>

                    <button type="button" wire:click="exportExcel"
                        class="flex items-center justify-center gap-1.5 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-sm transition-all shadow-sm"
                        title="Export to Excel">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                        Export Excel
                    </button>

                    @if(!$lot_finalized)
                    <button type="button" @click="showConfirmFinalize = true"
                        class="flex items-center justify-center gap-2 px-5 py-2.5 bg-gradient-to-r from-orange-600 to-amber-600 hover:from-orange-700 hover:to-amber-700 text-white font-bold rounded-xl text-sm shadow-sm shadow-orange-500/20 transition-all hover:shadow-md hover:-translate-y-0.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        Finalize Lot
                    </button>
                    @endif

                    <!-- <button type="button" @click="showConfirmCancel = true"
                        class="flex items-center justify-center gap-2 px-5 py-2.5 bg-white dark:bg-gray-900 border border-red-200 dark:border-red-900/50 hover:bg-red-50 dark:hover:bg-red-950/20 text-red-600 dark:text-red-400 font-bold rounded-xl text-sm transition-all hover:shadow-sm">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                        Cancel Lot
                    </button> -->
                </div>
            </div>

            {{-- Bottom Row: Info & Stats Banner --}}
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-5 p-4 rounded-xl bg-slate-50 border border-slate-100 dark:bg-slate-800/40 dark:border-slate-700/50 mx-6 mb-2 mt-4">

                {{-- Lot Number --}}
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 flex items-center justify-center rounded-lg bg-white border border-slate-200/60 shadow-sm text-slate-500 dark:bg-slate-900 dark:border-slate-700">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14" />
                        </svg>
                    </div>
                    <div>
                        <span class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-0.5">Lot Number</span>
                        <span class="block text-sm font-mono font-extrabold text-slate-700 dark:text-slate-200">{{ $current_lot_no }}</span>
                    </div>
                </div>

                {{-- Stats --}}
                <div class="flex flex-wrap items-center gap-3 sm:gap-4">
                    <div class="flex flex-col px-4 py-2 rounded-lg bg-white border border-slate-200/80 shadow-sm min-w-[5.5rem] dark:bg-slate-900 dark:border-slate-700">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1 text-center">Total</span>
                        <span class="text-lg font-black text-slate-800 dark:text-slate-100 leading-none text-center">{{ $totalMembers }}</span>
                    </div>

                    <div class="flex flex-col px-4 py-2 rounded-lg bg-emerald-50 border border-emerald-200/60 shadow-sm min-w-[5.5rem] dark:bg-emerald-950/20 dark:border-emerald-900/50">
                        <span class="text-[10px] font-bold text-emerald-600 uppercase tracking-wider mb-1 text-center">Accepted</span>
                        <span class="text-lg font-black text-emerald-700 dark:text-emerald-400 leading-none text-center">{{ $lotMaster ? $lotMaster->ben_count : '—' }}</span>
                    </div>

                    <div class="flex flex-col px-4 py-2 rounded-lg bg-rose-50 border border-rose-200/60 shadow-sm min-w-[5.5rem] dark:bg-rose-950/20 dark:border-rose-900/50">
                        <span class="text-[10px] font-bold text-rose-500 uppercase tracking-wider mb-1 text-center">Rejected</span>
                        <span class="text-lg font-black text-rose-700 dark:text-rose-400 leading-none text-center">{{ $lotMaster ? ($totalMembers - $lotMaster->ben_count) : '—' }}</span>
                    </div>
                </div>
            </div>

            {{-- Search --}}
            <div class="px-6 pb-3 flex justify-end">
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
        </div>

        {{-- Table --}}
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
                    @forelse($draftMembers as $idx => $m)
                    <tr class="hover:bg-gray-50/30 dark:hover:bg-gray-900/10 @if($m->detail_status == -1) bg-red-50/10 dark:bg-red-950/5 opacity-75 @endif">
                        <td class="py-4 px-6 text-sm font-semibold text-slate-400 dark:text-gray-400">{{ ($lotPage - 1) * $perPage + $idx + 1 }}</td>
                        <td class="py-4 px-6">
                            <span class="block text-sm font-bold text-slate-800 dark:text-gray-200">{{ $m->member_name }}</span>
                            <!-- <span class="block text-[11px] text-slate-500 font-mono mt-1 font-semibold">FID: {{ $m->member_id ?? 'N/A' }}</span> -->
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
                            @if($m->detail_status == 1)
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
                                <button type="button" wire:click="preview('{{ $m->family_id }}', {{ $m->lgd_district_code }})" class="h-8 w-8 flex items-center justify-center rounded-full border border-orange-200/60 bg-orange-50 hover:bg-orange-100 text-orange-600 dark:border-orange-900/40 dark:bg-orange-950/20 dark:hover:bg-orange-900/40 dark:text-orange-400 transition-all hover:scale-105 shadow-sm" title="Preview Application">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                </button>

                                {{-- Reject / Restore --}}
                                @if($m->detail_status == -1)
                                <button type="button" @click="selectedMemberToReject = '{{ $m->member_id }}'; rejectType = false" class="h-8 w-8 flex items-center justify-center rounded-full border border-emerald-200/60 bg-emerald-50 hover:bg-emerald-100 text-emerald-600 dark:border-emerald-900/40 dark:bg-emerald-950/20 dark:hover:bg-emerald-900/40 dark:text-emerald-400 transition-all hover:scale-105 shadow-sm" title="Restore Member">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 1121.21 6H16" />
                                    </svg>
                                </button>
                                @else
                                <button type="button" @click="selectedMemberToReject = '{{ $m->member_id }}'; rejectType = true" class="h-8 w-8 flex items-center justify-center rounded-full border border-rose-200/60 bg-rose-50 hover:bg-rose-100 text-rose-600 dark:border-rose-900/40 dark:bg-rose-950/20 dark:hover:bg-rose-900/40 dark:text-rose-400 transition-all hover:scale-105 shadow-sm" title="Reject Payment">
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

        {{-- Pagination Footer --}}
        <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-700/50 bg-gray-50/30 dark:bg-gray-900/10">
            <div class="flex flex-col sm:flex-row items-center justify-between gap-4">

                {{-- Left: Per-page selector --}}
                <div class="flex items-center gap-3">

                    {{-- Per-page selector --}}
                    <div class="flex items-center gap-1.5">
                        <span class="text-xs text-slate-400 font-semibold">Rows:</span>
                        @foreach([10, 15] as $opt)
                        <button type="button" wire:click="setPerPage({{ $opt }})"
                            class="px-3 py-1.5 text-xs font-bold rounded-lg border transition-colors
                            {{ $perPage == $opt
                                ? 'bg-orange-600 text-white border-orange-600'
                                : 'border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-800' }}">
                            {{ $opt }}
                        </button>
                        @endforeach
                    </div>
                </div>

                {{-- Centre: Showing X–Y of Z --}}
                @if($totalMembers > 0)
                @php
                $from = ($lotPage - 1) * $perPage + 1;
                $to = min($lotPage * $perPage, $totalMembers);
                @endphp
                <span class="text-xs text-slate-400 font-medium order-first sm:order-none">
                    Showing <strong class="text-slate-600 dark:text-slate-300">{{ $from }}–{{ $to }}</strong> of
                    <strong class="text-slate-600 dark:text-slate-300">{{ $totalMembers }}</strong> members
                </span>
                @endif

                {{-- Right: Prev · page numbers · Next --}}
                @if($lastPage > 1)
                <div class="flex items-center gap-1">

                    {{-- Prev --}}
                    <button type="button" wire:click="prevPage" @if($lotPage <=1) disabled @endif
                        class="h-8 w-8 flex items-center justify-center rounded-lg border text-xs font-bold transition-colors
                        {{ $lotPage <= 1
                            ? 'border-gray-100 dark:border-gray-800 text-gray-300 dark:text-gray-600 cursor-not-allowed'
                            : 'border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-800' }}">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7" />
                        </svg>
                    </button>

                    {{-- Page numbers (show up to 7 with ellipsis) --}}
                    @php
                    $pages = [];
                    if ($lastPage <= 7) {
                        $pages=range(1, $lastPage);
                        } else {
                        $pages=array_unique(array_merge(
                        [1, 2],
                        range(max(3, $lotPage - 1), min($lastPage - 2, $lotPage + 1)),
                        [$lastPage - 1, $lastPage]
                        ));
                        sort($pages);
                        }
                        @endphp

                        @php $prev=null; @endphp
                        @foreach($pages as $p)
                        @if($prev !==null && $p - $prev> 1)
                        <span class="h-8 px-1 flex items-center text-xs text-slate-400">…</span>
                        @endif
                        <button type="button" wire:click="goToPage({{ $p }})"
                            class="h-8 min-w-[2rem] px-2 flex items-center justify-center rounded-lg border text-xs font-bold transition-colors
                            {{ $lotPage == $p
                                ? 'bg-orange-600 text-white border-orange-600 shadow-sm'
                                : 'border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-800' }}">
                            {{ $p }}
                        </button>
                        @php $prev = $p; @endphp
                        @endforeach

                        {{-- Next --}}
                        <button type="button" wire:click="nextPage({{ $lastPage }})" @if($lotPage>= $lastPage) disabled @endif
                            class="h-8 w-8 flex items-center justify-center rounded-lg border text-xs font-bold transition-colors
                            {{ $lotPage >= $lastPage
                            ? 'border-gray-100 dark:border-gray-800 text-gray-300 dark:text-gray-600 cursor-not-allowed'
                            : 'border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-800' }}">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7" />
                            </svg>
                        </button>

                </div>
                @endif

            </div>
        </div>
    </div>
    @endif


    {{-- Finalize Lot Confirmation Modal --}}
    <div x-show="showConfirmFinalize" class="fixed inset-0 z-[999] flex items-center justify-center p-4 bg-gray-950/40 backdrop-blur-sm" x-cloak>
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl border border-gray-100 dark:border-gray-700 max-w-md w-full p-6 space-y-4">
            <div class="flex items-center gap-3 text-orange-600 dark:text-orange-400">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <h4 class="text-base font-bold">Finalize Lot?</h4>
            </div>
            <p class="text-sm text-gray-600 dark:text-gray-300">
                Are you sure you want to finalize this lot? The lot status will be set to <strong>1</strong> and submitted to the Approver. Rejected members will not be counted.
            </p>
            <div class="flex justify-end gap-3 pt-2">
                <button type="button" @click="showConfirmFinalize = false" class="px-4 py-2 border border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-900 text-gray-600 dark:text-gray-300 font-semibold rounded-xl text-xs transition-colors">
                    No, Go Back
                </button>
                <button type="button" wire:click="finalizeLot" class="flex items-center justify-center gap-2 px-4 py-2 bg-orange-600 hover:bg-orange-700 text-white font-bold rounded-xl text-xs transition-colors disabled:opacity-50 disabled:cursor-not-allowed" wire:loading.attr="disabled" wire:target="finalizeLot">
                    <span wire:loading.remove wire:target="finalizeLot">Yes, Finalize</span>
                    <svg wire:loading wire:target="finalizeLot" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path>
                    </svg>
                    <span wire:loading wire:target="finalizeLot">Finalizing...</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Cancel Lot Confirmation Modal --}}
    <div x-show="showConfirmCancel" class="fixed inset-0 z-[999] flex items-center justify-center p-4 bg-gray-950/40 backdrop-blur-sm" x-cloak>
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl border border-gray-100 dark:border-gray-700 max-w-md w-full p-6 space-y-4">
            <!-- <div class="flex items-center gap-3 text-red-600 dark:text-red-400">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                <h4 class="text-base font-bold">Cancel Lot?</h4>
            </div> -->
            <p class="text-sm text-gray-600 dark:text-gray-300">
                Are you sure you want to cancel this lot? This will permanently delete the lot from <strong>ay_lot_master</strong> and <strong>ay_lot_details</strong>, and revert all members back to pending status.
            </p>
            <div class="flex justify-end gap-3 pt-2">
                <button type="button" @click="showConfirmCancel = false" class="px-4 py-2 border border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-900 text-gray-600 dark:text-gray-300 font-semibold rounded-xl text-xs transition-colors">
                    No, Go Back
                </button>
                <button type="button" wire:click="cancelLot" @click="showConfirmCancel = false" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white font-bold rounded-xl text-xs transition-colors">
                    Yes, Cancel Lot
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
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

    $tabNames = [
        1 => 'Verified',
        2 => 'Hold-Up',
        3 => 'Pending For Further Verification',
        4 => 'Recomended for Rejection',
    ];
    $currentTabName = $tabNames[(int) $approver_filter] ?? 'Verified';
@endphp

<div class="w-full space-y-4" wire:loading.class="opacity-60"
    @open-process-modal.window="showProcessModal = true"
    x-data="{
        selected: [],
        showModal: false,
        remarks: '',
        bulkOperation: 'approve_member',
        isSubmitting: false,

        get isBulkConfirmEnabled() {
            if (!this.selected.length) return false;
            if (!this.bulkOperation) return false;
            return true;
        },

        // ── Process Action Modal ──────────────────────────────────────────
        showProcessModal: false,
        processSelectedMemberIds: [],
        processMemberOperations: {},
        processMemberRemarks: {},
        processMemberMeta: {},
        showConfirmModal: false,
        isProcessSubmitting: false,

        formatOpName(op) {
            if (op === 'approve_member') return 'APPROVED';
            return (op || '').replace(/_/g, ' ').toUpperCase();
        },

        get activeProcessMemberOps() {
            const result = {};
            for (const id of this.processSelectedMemberIds) {
                if (this.processMemberOperations[id]) {
                    result[id] = this.processMemberOperations[id];
                }
            }
            return result;
        },

        isMemberRemarksValid(id) {
            return true;
        },

        getMemberRemarksBorderClass(id) {
            return 'border-gray-200 dark:border-gray-600';
        },

        get processConfirmEnabled() {
            const activeIds = Object.keys(this.activeProcessMemberOps);
            return activeIds.length > 0;
        },

        setMemberOperation(id, op, memberLabel, appSerial, memberName) {
            this.processMemberOperations[id] = op;
            if (op && !this.processSelectedMemberIds.includes(id)) {
                this.processSelectedMemberIds.push(id);
            }
            if (memberLabel) {
                this.processMemberMeta[id] = { memberLabel: memberLabel, appSerial: appSerial, memberName: memberName };
            }
        },

        setMemberRemarks(id, text) {
            this.processMemberRemarks[id] = text;
        },

        toggleProcessMember(id, memberLabel, appSerial, memberName) {
            const idx = this.processSelectedMemberIds.indexOf(id);
            if (idx !== -1) {
                this.processSelectedMemberIds.splice(idx, 1);
                delete this.processMemberOperations[id];
                delete this.processMemberRemarks[id];
            } else {
                this.processSelectedMemberIds.push(id);
                this.processMemberOperations[id] = 'approve_member';
                if (memberLabel) {
                    this.processMemberMeta[id] = { memberLabel: memberLabel, appSerial: appSerial, memberName: memberName };
                }
            }
        },

        isProcessMemberChecked(id) {
            return this.processSelectedMemberIds.includes(id);
        },

        toggleAllProcessMembers(ids, metaMap) {
            const self = this;
            const allChecked = ids.every(function(id) { return self.processSelectedMemberIds.includes(id); });
            if (allChecked) {
                this.processSelectedMemberIds = this.processSelectedMemberIds.filter(function(id) { return !ids.includes(id); });
                ids.forEach(function(id) {
                    delete self.processMemberOperations[id];
                    delete self.processMemberRemarks[id];
                });
            } else {
                ids.forEach(function(id) {
                    if (!self.processSelectedMemberIds.includes(id)) self.processSelectedMemberIds.push(id);
                    if (!self.processMemberOperations[id]) self.processMemberOperations[id] = 'approve_member';
                    if (metaMap && metaMap[id]) self.processMemberMeta[id] = metaMap[id];
                });
            }
        },

        closeProcessModal() {
            this.showProcessModal = false;
            this.processSelectedMemberIds = [];
            this.processMemberOperations = {};
            this.processMemberRemarks = {};
            this.processMemberMeta = {};
            this.showConfirmModal = false;
            $wire.closeProcessModal();
        },

        openProcessConfirm() {
            if (!this.processConfirmEnabled) return;
            this.showConfirmModal = true;
        },

        submitProcessAction() {
            const form = document.getElementById('processActionForm');
            if (!form) return;
            const activeIds = Object.keys(this.activeProcessMemberOps);
            form.querySelector('input[name=member_ids_json]').value = JSON.stringify(activeIds);
            form.querySelector('input[name=member_operations_json]').value = JSON.stringify(this.activeProcessMemberOps);
            form.querySelector('input[name=member_remarks_json]').value = JSON.stringify(this.processMemberRemarks);
            this.isProcessSubmitting = true;
            this.$dispatch('showloader');
            form.submit();
        },

        toggle(familyId, memberId, familyLabel, memberLabel, appSerial, familySerial, hofName, memberName) {
            const key = familyId + '::' + memberId;
            const idx = this.selected.findIndex(s => s.key === key);
            if (idx >= 0) {
                this.selected.splice(idx, 1);
            } else {
                this.selected.push({ key, family_id: familyId, member_id: memberId, familyLabel, memberLabel, app_serial: appSerial, family_serial: familySerial, hofName, memberName });
            }
        },

        isChecked(familyId, memberId) {
            return this.selected.some(s => s.key === (familyId + '::' + memberId));
        },

        toggleAll(entries) {
            const allChecked = entries.every(e => this.selected.some(s => s.key === e.key));
            if (allChecked) {
                const pageKeys = new Set(entries.map(e => e.key));
                this.selected = this.selected.filter(s => !pageKeys.has(s.key));
            } else {
                entries.forEach(e => {
                    if (!this.selected.some(s => s.key === e.key)) this.selected.push(e);
                });
            }
        },

        openModal() {
            if (this.selected.length === 0) return;
            this.showModal = true;
        },

        submitBulkApprove() {
            this.isSubmitting = true;
            this.$dispatch('showloader');
            document.getElementById('bulkApproveForm').submit();
        }
    }">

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

    @if ($errors->any())
        <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-2xl shadow-sm space-y-1">
            <div class="flex items-center gap-3">
                <svg class="w-5 h-5 text-rose-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span class="text-sm font-bold">Validation Failed:</span>
            </div>
            <ul class="list-disc list-inside text-xs pl-8 font-semibold">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($viewingFamilyId)
        {{-- ── Application Details View ─────────────────────────────────────── --}}
        <div wire:key="details-wrapper-{{ $viewingFamilyId }}"
            class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-emerald-100 dark:border-gray-700 overflow-hidden">
            <div
                class="px-5 py-3 border-b border-emerald-100 dark:border-gray-700 bg-emerald-50/40 dark:bg-gray-900/30 flex items-center justify-between">
                <button wire:click="closePreview" wire:loading.attr="disabled"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-gray-700 bg-white border border-gray-200 rounded-lg hover:bg-emerald-50 hover:border-emerald-300 hover:text-emerald-800 transition-all shadow-sm disabled:opacity-60 disabled:cursor-not-allowed">
                    <i class="fas fa-arrow-left text-emerald-600"></i>
                    Back to List
                </button>
            </div>
            <div class="p-4">
                <livewire:a-y-application.application-details-v2 :familyId="$viewingFamilyId" :distCode="$viewingDistCode"
                    :isApprover="true" :wire:key="'app-details-'.$viewingFamilyId" />
            </div>
        </div>
    @endif

    {{-- ── Main List Container (Hidden when viewing details to preserve Livewire DOM state) ── --}}
    <div wire:key="main-table-wrapper" class="{{ $viewingFamilyId ? 'hidden' : 'block' }} space-y-4">
        {{-- ── Filters ─────────────────────────────────────────────────────────── --}}
        <div
            class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-4 space-y-3">

            {{-- LGD Location Filter --}}
            <livewire:filter-lgd-master :button_show="1" session_key="apy_approver_lgd_filter" />

            {{-- Search & Reset & Export --}}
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
                                       focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500
                                       dark:bg-gray-700 dark:border-gray-600 dark:text-white" />
                        </div>
                        <button wire:click="$refresh"
                            class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold text-white bg-emerald-600 border border-emerald-600 rounded-lg hover:bg-emerald-700 transition shadow-sm dark:bg-emerald-500 dark:hover:bg-emerald-600">
                            Search
                        </button>
                    </div>
                </div>

                <div class="flex gap-2">
                    @if ($search)
                        <button wire:click="resetFilters"
                            class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-medium
                                                                   text-red-600 border border-red-200 rounded-lg hover:bg-red-50 transition">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M6 18L18 6M6 6l12 12" />
                            </svg>
                            Clear Filters
                        </button>
                    @endif

                    <button wire:click="exportExcel"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-emerald-600 border border-emerald-600 rounded-lg hover:bg-emerald-700 transition shadow-sm dark:bg-emerald-500 dark:hover:bg-emerald-600">
                        <svg wire:loading.remove wire:target="exportExcel" class="w-3.5 h-3.5" fill="none"
                            stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <svg wire:loading wire:target="exportExcel" class="w-3.5 h-3.5 animate-spin"
                            xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4">
                            </circle>
                            <path class="opacity-75" fill="currentColor"
                                d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                            </path>
                        </svg>
                        Export to Excel
                    </button>
                </div>
            </div>
        </div>

        {{-- ── Bulk Approve Toolbar (visible only when members are selected) ──── --}}
        @if($canBulkApprove)
            <div class="flex items-center justify-between gap-3 px-1" x-show="selected.length > 0"
                x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-1"
                x-transition:enter-end="opacity-100 translate-y-0" x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 translate-y-0" x-transition:leave-end="opacity-0 -translate-y-1"
                style="display:none;">
                <div class="flex items-center gap-2 text-sm text-emerald-700 font-semibold">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span x-text="selected.length + ' member(s) selected'"></span>
                </div>
                <div class="flex items-center gap-2">
                    <button @click="selected = []"
                        class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-medium text-gray-600 border border-gray-200 rounded-lg hover:bg-gray-50 transition">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                        Clear
                    </button>
                    <button @click="openModal()"
                        class="inline-flex items-center gap-1.5 px-4 py-1.5 text-xs font-bold text-white bg-gradient-to-r from-emerald-600 to-teal-600 rounded-lg hover:from-emerald-700 hover:to-teal-700 shadow-sm transition">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        Bulk Approve
                    </button>
                </div>
            </div>
        @endif

        {{-- ── Table ─────────────────────────────────────────────────────────── --}}
        <div
            class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">

            <div
                class="p-3 bg-slate-50/70 dark:bg-gray-900/40 border-b border-gray-100 dark:border-gray-700 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2 overflow-x-auto no-scrollbar scroll-smooth py-1 max-w-full">
                    {{-- Tab 1: Verified --}}
                    @if($verified_conn)
                        <button wire:click="$set('approver_filter', 1)"
                            class="flex-shrink-0 px-4 py-2 rounded-xl text-xs font-bold uppercase tracking-wider transition-all duration-200 flex items-center gap-2 border
                                {{ (int) $approver_filter === 1
                                    ? 'bg-gradient-to-r from-emerald-600 to-teal-600 text-white border-emerald-600 shadow-md shadow-emerald-500/25 ring-2 ring-emerald-500/20'
                                    : 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 border-gray-200 dark:border-gray-700 hover:bg-emerald-50/60 hover:text-emerald-700 hover:border-emerald-200 dark:hover:bg-gray-700/60 shadow-sm' }}">
                            <i class="fas fa-check-circle text-[11px] {{ (int) $approver_filter === 1 ? 'text-white' : 'text-emerald-500' }}"></i>
                            <span>Verified</span>
                        </button>
                    @endif

                    {{-- Tab 2: Hold-Up --}}
                    @if($holdup_conn)
                        <button wire:click="$set('approver_filter', 2)"
                            class="flex-shrink-0 px-4 py-2 rounded-xl text-xs font-bold uppercase tracking-wider transition-all duration-200 flex items-center gap-2 border
                                {{ (int) $approver_filter === 2
                                    ? 'bg-gradient-to-r from-amber-500 via-orange-500 to-amber-600 text-white border-amber-500 shadow-md shadow-amber-500/25 ring-2 ring-amber-500/20'
                                    : 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 border-gray-200 dark:border-gray-700 hover:bg-amber-50/60 hover:text-amber-700 hover:border-amber-200 dark:hover:bg-gray-700/60 shadow-sm' }}">
                            <i class="fas fa-pause-circle text-[11px] {{ (int) $approver_filter === 2 ? 'text-white' : 'text-amber-500' }}"></i>
                            <span>Hold-Up</span>
                        </button>
                    @endif

                    {{-- Tab 3: Pending For Further Verification --}}
                    @if($further_verification_conn)
                        <button wire:click="$set('approver_filter', 3)"
                            class="flex-shrink-0 px-4 py-2 rounded-xl text-xs font-bold uppercase tracking-wider transition-all duration-200 flex items-center gap-2 border
                                {{ (int) $approver_filter === 3
                                    ? 'bg-gradient-to-r from-indigo-600 to-blue-600 text-white border-indigo-600 shadow-md shadow-indigo-500/25 ring-2 ring-indigo-500/20'
                                    : 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 border-gray-200 dark:border-gray-700 hover:bg-indigo-50/60 hover:text-indigo-700 hover:border-indigo-200 dark:hover:bg-gray-700/60 shadow-sm' }}">
                            <i class="fas fa-clock text-[11px] {{ (int) $approver_filter === 3 ? 'text-white' : 'text-indigo-500' }}"></i>
                            <span>Pending For Further Verification</span>
                        </button>
                    @endif

                    {{-- Tab 4: Recomended for Rejection --}}
                    @if($recommended_rejection_conn)
                        <button wire:click="$set('approver_filter', 4)"
                            class="flex-shrink-0 px-4 py-2 rounded-xl text-xs font-bold uppercase tracking-wider transition-all duration-200 flex items-center gap-2 border
                                {{ (int) $approver_filter === 4
                                    ? 'bg-gradient-to-r from-rose-600 to-red-600 text-white border-rose-600 shadow-md shadow-rose-500/25 ring-2 ring-rose-500/20'
                                    : 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 border-gray-200 dark:border-gray-700 hover:bg-rose-50/60 hover:text-rose-700 hover:border-rose-200 dark:hover:bg-gray-700/60 shadow-sm' }}">
                            <i class="fas fa-times-circle text-[11px] {{ (int) $approver_filter === 4 ? 'text-white' : 'text-rose-500' }}"></i>
                            <span>Recomended for Rejection</span>
                        </button>
                    @endif
                </div>

                {{-- Export Button Aligned to Right --}}
                <div class="flex-shrink-0">
                    <button wire:click="exportExcel" wire:loading.attr="disabled"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold uppercase tracking-wider text-white bg-gradient-to-r from-emerald-600 to-teal-600 border border-emerald-600 rounded-xl hover:from-emerald-700 hover:to-teal-700 transition-all duration-200 shadow-sm hover:shadow active:scale-95 disabled:opacity-60 disabled:cursor-not-allowed">
                        <svg wire:loading.remove wire:target="exportExcel" class="w-3.5 h-3.5" fill="none"
                            stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <svg wire:loading wire:target="exportExcel" class="w-3.5 h-3.5 animate-spin"
                            xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4">
                            </circle>
                            <path class="opacity-75" fill="currentColor"
                                d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                            </path>
                        </svg>
                        <span>Export to Excel</span>
                    </button>
                </div>
            </div>

            {{-- Loading bar --}}
            <div wire:loading.delay class="h-1 w-full bg-gradient-to-r from-emerald-500 via-teal-500 to-emerald-500 animate-pulse">
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    @php
                        $headerClass = match ((int) $approver_filter) {
                            1 => 'bg-[#047857] text-white',
                            2 => 'bg-[#b45309] text-white',
                            3 => 'bg-[#4338ca] text-white',
                            4 => 'bg-[#be123c] text-white',
                            default => 'bg-[#047857] text-white',
                        };
                        $currentRoleId = match ((int) $approver_filter) {
                            2 => 25,
                            3 => 26,
                            4 => 27,
                            default => 20,
                        };
                        $tabStatusLabel = match ((int) $approver_filter) {
                            2 => 'Hold-Up',
                            3 => 'Further Verif.',
                            4 => 'Rec. Rejection',
                            default => 'Verified',
                        };
                    @endphp
                    <thead class="text-xs uppercase tracking-wider {{ $headerClass }}">
                        @php
                            /* Build page-level entries for Alpine select-all */
                            $pageEntries = [];
                            foreach ($families as $fid => $fMembers) {
                                $fFirst = $fMembers->first();
                                $dCode = str_pad($fFirst->created_by_dist_code ?? '', 3, '0', STR_PAD_LEFT);
                                foreach ($fMembers as $fm) {
                                    if (($fm->member_role_id ?? 0) == $currentRoleId && !empty($fm->applying_for_annapurna_bhandar)) {
                                        $pageEntries[] = [
                                            'key' => $fid . '::' . $fm->member_id,
                                            'family_id' => $fid,
                                            'member_id' => $fm->member_id,
                                            'familyLabel' => $dCode . ($fm->app_serial ?? ''),
                                            'memberLabel' => $dCode . ($fm->family_serial ?? ''),
                                            'app_serial' => (string) ($fm->app_serial ?? ''),
                                            'family_serial' => (string) ($fm->family_serial ?? ''),
                                            'hofName' => (string) ($fFirst->hof_name ?? $fFirst->member_name ?? ''),
                                            'memberName' => (string) ($fm->member_name ?? ''),
                                        ];
                                    }
                                }
                            }
                            $pageEntriesJson = json_encode($pageEntries);
                        @endphp
                        <tr class="{{ $headerClass }}">
                            {{-- Select-all checkbox --}}
                            <th class="px-4 py-3 text-center whitespace-nowrap w-10">
                                @if($canBulkApprove && count($pageEntries) > 0)
                                    <input type="checkbox"
                                        class="w-4 h-4 rounded border-gray-300 accent-emerald-500 cursor-pointer"
                                        :checked="(function(e){ return e.length > 0 && e.every(x => selected.some(s => s.key === x.key)); })({{ $pageEntriesJson }})"
                                        @click="toggleAll({{ $pageEntriesJson }})" title="Select / Deselect All on this page" />
                                @endif
                            </th>
                            <th class="px-4 py-3 text-left whitespace-nowrap">#</th>
                            <th class="px-4 py-3 text-left whitespace-nowrap">App Serial / ID</th>
                            <th class="px-4 py-3 text-left whitespace-nowrap">Head of Family</th>
                            <th class="px-4 py-3 text-center whitespace-nowrap">Members</th>
                            <th class="px-4 py-3 text-center whitespace-nowrap">{{ $tabStatusLabel }}</th>
                            <th class="px-4 py-3 text-left whitespace-nowrap">Location</th>
                            <th class="px-4 py-3 text-center whitespace-nowrap">Area</th>
                            <th class="px-4 py-3 text-center whitespace-nowrap">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @forelse ($families as $familyId => $members)
                            @php
                                $firstMember = $members->first();
                                $hofName = $firstMember->hof_name ?? $firstMember->member_name;
                                $hofMobile = $firstMember->hof_mobile ?? $firstMember->mobile_no;
                                $rowBg = $loop->even ? 'bg-white dark:bg-gray-800' : 'bg-emerald-50/30 dark:bg-gray-750';
                                $totalCount = count($members);
                                $eligibleMembers = $members->filter(fn($m) => ($m->member_role_id ?? 0) == $currentRoleId && !empty($m->applying_for_annapurna_bhandar));
                                $statusCount = $eligibleMembers->count();
                                $distCodePadded = str_pad($firstMember->created_by_dist_code ?? '', 3, '0', STR_PAD_LEFT);
                                $familyLabel = $distCodePadded . ($firstMember->app_serial ?? '');
                            @endphp
                            <tr class="{{ $rowBg }} hover:bg-emerald-50/60 dark:hover:bg-gray-700 transition-colors">

                                {{-- Checkboxes: one per eligible member stacked vertically --}}
                                <td class="px-4 py-3 text-center align-top">
                                    @if($canBulkApprove)
                                        @forelse ($eligibleMembers as $em)
                                            @php $memberLabel = $distCodePadded . ($em->family_serial ?? ''); @endphp
                                            <div class="flex items-center justify-center py-0.5"
                                                title="Family: {{ $familyLabel }} | Member: {{ $memberLabel }}">
                                                <input type="checkbox"
                                                    class="w-4 h-4 rounded border-gray-300 accent-emerald-500 cursor-pointer"
                                                    :checked="isChecked('{{ $familyId }}', '{{ $em->member_id }}')"
                                                    @click="toggle('{{ $familyId }}', '{{ $em->member_id }}', '{{ $familyLabel }}', '{{ $memberLabel }}', '{{ $em->app_serial }}', '{{ $em->family_serial }}', '{{ addslashes($hofName) }}', '{{ addslashes($em->member_name) }}')" />
                                            </div>
                                        @empty
                                            <span class="text-[10px] text-gray-300">&#8212;</span>
                                        @endforelse
                                    @else
                                        <span class="text-[10px] text-gray-300">&#8212;</span>
                                    @endif
                                </td>

                                {{-- Row # --}}
                                <td class="px-4 py-3 text-xs text-gray-400 font-mono align-top">
                                    {{ ($paginator->currentPage() - 1) * $perPage + $loop->iteration }}
                                </td>

                                {{-- App Serial / ID --}}
                                <td class="px-4 py-3 whitespace-nowrap align-top">
                                    <div class="flex flex-col gap-0.5">
                                        @if($firstMember->app_serial)
                                            <span
                                                class="font-mono text-xs font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded border border-emerald-100 w-fit">
                                                {{ $firstMember->created_by_dist_code . $firstMember->app_serial }}
                                            </span>
                                        @endif
                                    </div>
                                </td>

                                {{-- Head of Family --}}
                                <td class="px-4 py-3 align-top">
                                    <div class="flex items-center gap-2 mb-1">
                                        <div
                                            class="w-7 h-7 rounded-full bg-emerald-600 text-white flex items-center justify-center text-xs font-bold flex-shrink-0">
                                            {{ strtoupper(substr($hofName ?? '?', 0, 1)) }}
                                        </div>
                                        <div>
                                            <p class="font-semibold text-gray-800 dark:text-gray-100 text-sm leading-tight">
                                                {{ $hofName ?? '—' }} <span
                                                    class="text-[10px] font-normal text-emerald-600 bg-emerald-100 px-1 rounded">HoF</span>
                                            </p>
                                            @if($hofMobile)
                                                <span class="font-mono text-[11px] text-gray-500"><i
                                                        class="fas fa-phone-alt text-[10px]"></i> {{ $hofMobile }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </td>

                                {{-- Members List with member-id badge for approvable ones --}}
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
                                                    @if(($m->member_role_id ?? 0) == $currentRoleId && !empty($m->applying_for_annapurna_bhandar))
                                                        <span
                                                            class="ml-1 font-mono text-[9px] text-teal-600 bg-teal-50 px-1 rounded border border-teal-100">
                                                            {{ $distCodePadded }}{{ $m->family_serial }}
                                                        </span>
                                                        {{-- "Why Reject?" button for Tab 4: Recommended for Rejection --}}
                                                        @if((int) $approver_filter === 4)
                                                            @php
                                                                $ri          = $remarksMap[(string) $m->member_id] ?? null;
                                                                $riRemarks   = $ri['remarks']    ?? null;
                                                                $riUserName  = $ri['user_name']  ?? null;
                                                                $riDesig     = $ri['designation'] ?? null;
                                                                $riOffice    = $ri['office']      ?? null;
                                                                $riIp        = $ri['ip_address']  ?? null;
                                                                $riCreatedAt = $ri['created_at']  ?? null;
                                                                $riActionAt  = $riCreatedAt
                                                                    ? \Carbon\Carbon::parse($riCreatedAt)->format('d M Y, h:i A')
                                                                    : null;
                                                            @endphp
                                                            <button type="button"
                                                                @click.stop="$dispatch('open-rejection-info', {
                                                                    memberId:    '{{ $distCodePadded }}{{ $m->family_serial }}',
                                                                    remarks:     {{ json_encode($riRemarks) }},
                                                                    userName:    {{ json_encode($riUserName) }},
                                                                    designation: {{ json_encode($riDesig) }},
                                                                    office:      {{ json_encode($riOffice) }},
                                                                    actionAt:    {{ json_encode($riActionAt) }}
                                                                })"
                                                                class="mt-0.5 inline-flex items-center gap-1 px-1.5 py-0.5 text-[9px] font-bold rounded border transition-all
                                                                    {{ $riRemarks ? 'bg-rose-50 text-rose-600 border-rose-200 hover:bg-rose-100' : 'bg-gray-50 text-gray-400 border-gray-200 hover:bg-gray-100' }}"
                                                                title="{{ $riRemarks ? 'View rejection details' : 'No remarks available' }}">
                                                                <i class="fas fa-info-circle"></i> Why Reject?
                                                            </button>
                                                        @endif
                                                    @endif
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </td>

                                {{-- Verified / Status Members --}}
                                <td class="px-4 py-3 text-center align-top">
                                    <div class="flex flex-col items-center gap-1 mt-1">
                                        <span
                                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-bold
                                                {{ $statusCount > 0 ? 'bg-blue-100 text-blue-700' : 'bg-gray-100 text-gray-500' }}">
                                            <i class="fas fa-user-shield text-[9px]"></i>
                                            {{ $statusCount }} / {{ $totalCount }}
                                        </span>
                                    </div>
                                </td>

                                {{-- Location --}}
                                <td class="px-4 py-3 text-xs text-gray-600 dark:text-gray-400 max-w-[180px] align-top">
                                    <div class="leading-snug">{{ $buildAddress($firstMember) }}</div>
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

                                {{-- Action — View Details + Process Action --}}
                                <td class="px-4 py-3 text-center whitespace-nowrap align-top">
                                    <div class="flex flex-col gap-1.5 items-center">
                                        {{-- View Details --}}
                                        <button type="button"
                                            wire:click="openPreview('{{ $firstMember->family_id }}', {{ $firstMember->family_lgd_district_code ?? $district_id }})"
                                            title="View Application Details" wire:loading.attr="disabled"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 text-[11px] font-semibold rounded-lg border border-emerald-300 text-emerald-700 hover:bg-emerald-50 dark:border-emerald-700 dark:text-emerald-400 dark:hover:bg-emerald-950/20 transition-colors">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                            </svg>
                                            View Details
                                        </button>
                                        {{-- Process Action --}}
                                        <button type="button"
                                            wire:click="openProcessModal('{{ $firstMember->family_id }}', {{ $firstMember->family_lgd_district_code ?? $district_id }})"
                                            title="Process Action" wire:loading.attr="disabled"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 text-[11px] font-semibold rounded-lg border border-violet-300 text-violet-700 hover:bg-violet-50 dark:border-violet-700 dark:text-violet-400 dark:hover:bg-violet-950/20 transition-colors">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4" />
                                            </svg>
                                            Process Action
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-6 py-16 text-center">
                                    <div class="flex flex-col items-center gap-3 text-gray-400">
                                        <svg class="w-12 h-12 opacity-40" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1"
                                                d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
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
            <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 border-t border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/30">
                <div class="flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                    <label for="approverPerPage" class="font-medium">Rows per page:</label>
                    <select id="approverPerPage" wire:model.live="perPage" class="border border-gray-200 rounded-md px-2 py-1 text-xs dark:bg-gray-700 dark:border-gray-600 dark:text-white focus:ring-2 focus:ring-violet-500">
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

        {{-- ============================================================
        BULK APPROVE CONFIRMATION MODAL
        ============================================================ --}}
        <div x-show="showModal" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100" x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
            class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none;">

            {{-- Backdrop --}}
            <div class="absolute inset-0 bg-gray-900/60 backdrop-blur-sm" @click="showModal = false"></div>

            {{-- Dialog panel --}}
            <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl w-full max-w-lg mx-auto overflow-hidden"
                x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100" x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95" @click.stop>

                {{-- Modal Header --}}
                <div class="flex items-center justify-between px-6 py-4 bg-gradient-to-r from-emerald-600 to-teal-600">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-full bg-white/20 flex items-center justify-center">
                            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="text-white font-bold text-sm">Bulk Action Confirmation</h3>
                                @if($currentTabName)
                                    <span class="px-2 py-0.5 text-[10px] font-extrabold uppercase tracking-wider bg-white/25 text-white rounded-full border border-white/40 shadow-xs">
                                        {{ $currentTabName }}
                                    </span>
                                @endif
                            </div>
                            <p class="text-emerald-100 text-xs" x-text="'Processing ' + selected.length + ' member(s)'"></p>
                        </div>
                    </div>
                    <button @click="showModal = false" class="text-white/70 hover:text-white transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                {{-- Modal Body --}}
                <div class="px-6 py-4 space-y-4 max-h-[60vh] overflow-y-auto">

                    {{-- Warning --}}
                    <div class="flex items-start gap-3 p-3 bg-amber-50 border border-amber-200 rounded-xl">
                        <svg class="w-4 h-4 text-amber-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                        </svg>
                        <p class="text-xs text-amber-700 font-medium leading-snug">
                            You are about to <strong>approve</strong> the listed member(s). This action cannot be undone.
                            Please review before confirming.
                        </p>
                    </div>

                    {{-- Selected members table --}}
                    <div>
                        <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2">Selected Members</p>
                        <div class="border border-gray-200 dark:border-gray-600 rounded-xl overflow-hidden">
                            <table class="w-full text-xs">
                                <thead class="bg-gray-50 dark:bg-gray-700">
                                    <tr>
                                        <th class="px-3 py-2 text-left font-semibold text-gray-600 dark:text-gray-300">#</th>
                                        <th class="px-3 py-2 text-left font-semibold text-gray-600 dark:text-gray-300">Family ID</th>
                                        <th class="px-3 py-2 text-left font-semibold text-gray-600 dark:text-gray-300">HoF Name</th>
                                        <th class="px-3 py-2 text-left font-semibold text-gray-600 dark:text-gray-300">Member ID</th>
                                        <th class="px-3 py-2 text-left font-semibold text-gray-600 dark:text-gray-300">Member Name</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-gray-600">
                                    <template x-for="(item, idx) in selected" :key="item.key">
                                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                                            <td class="px-3 py-2 text-gray-400 font-mono" x-text="idx + 1"></td>
                                            <td class="px-3 py-2">
                                                <span
                                                    class="font-mono font-bold text-emerald-700 bg-emerald-50 px-1.5 py-0.5 rounded border border-emerald-100"
                                                    x-text="item.familyLabel"></span>
                                            </td>
                                            <td class="px-3 py-2 text-gray-700 dark:text-gray-200" x-text="item.hofName">
                                            </td>
                                            <td class="px-3 py-2">
                                                <span
                                                    class="font-mono font-bold text-teal-700 bg-teal-50 px-1.5 py-0.5 rounded border border-teal-100"
                                                    x-text="item.memberLabel"></span>
                                            </td>
                                            <td class="px-3 py-2 text-gray-700 dark:text-gray-200" x-text="item.memberName">
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- Operation Selection (Dropdown: Currently only approve_member) --}}
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1.5">
                            Operation <span class="text-red-500">*</span>
                        </label>
                        <select x-model="bulkOperation"
                            class="w-full border border-gray-200 dark:border-gray-600 rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 dark:bg-gray-700 dark:text-white transition">
                            <option value="approve_member">Approve Member</option>
                        </select>
                    </div>

                    {{-- Remarks --}}
                    <div>
                        <label for="bulkApproveRemarks"
                            class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1.5">
                            Remarks <span class="text-gray-400 font-normal">(Optional)</span>
                        </label>
                        <textarea id="bulkApproveRemarks" x-model="remarks" rows="3"
                            placeholder="Enter remarks for Bulk Action"
                            class="w-full text-sm border border-gray-200 dark:border-gray-600 rounded-xl px-3 py-2 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 dark:bg-gray-700 dark:text-white resize-none transition"
                            maxlength="1000"></textarea>
                    </div>
                </div>

                {{-- Modal Footer with hidden form --}}
                <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/30">
                    <form id="bulkApproveForm" method="POST" action="{{ route('ay-priority-bulk-approve') }}">
                        @csrf
                        {{-- Alpine injects hidden inputs dynamically from selected[] --}}
                        <template x-for="item in selected" :key="item.key">
                            <span>
                                <input type="hidden" name="family_id[]" :value="item.family_id" />
                                <input type="hidden" name="member_id[]" :value="item.member_id" />
                                <input type="hidden" name="app_serial[]" :value="item.app_serial" />
                                <input type="hidden" name="family_serial[]" :value="item.family_serial" />
                            </span>
                        </template>
                        <input type="hidden" name="remarks" :value="remarks" />
                        <input type="hidden" name="operation" :value="bulkOperation" />
                        <input type="hidden" name="approver_filter" value="{{ $approver_filter }}" />
                        <input type="hidden" name="tab_value" value="{{ $approver_filter }}" />

                        <div class="flex items-center justify-end gap-3">
                            <button type="button" @click="showModal = false"
                                class="px-4 py-2 text-xs font-semibold text-gray-600 bg-white border border-gray-200 rounded-lg hover:bg-gray-50 transition dark:bg-gray-700 dark:text-gray-200 dark:border-gray-600">
                                Cancel
                            </button>
                            <button type="button" @click="submitBulkApprove()" :disabled="isSubmitting || !isBulkConfirmEnabled"
                                class="inline-flex items-center gap-1.5 px-5 py-2 text-xs font-bold text-white bg-gradient-to-r from-emerald-600 to-teal-600 rounded-lg hover:from-emerald-700 hover:to-teal-700 shadow-sm transition disabled:opacity-75 disabled:cursor-not-allowed">
                                <span x-show="!isSubmitting">
                                    <svg class="w-3.5 h-3.5 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                    </svg>
                                    Confirm Bulk Action
                                </span>
                                <span x-show="isSubmitting" x-cloak>Submitting...</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- ============================================================
        PROCESS ACTION MODAL
        ============================================================ --}}
        <div x-show="showProcessModal" x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0" class="fixed inset-0 z-50 flex items-center justify-center p-4"
            style="display:none;">

            {{-- Backdrop --}}
            <div class="absolute inset-0 bg-gray-900/60 backdrop-blur-sm" @click="closeProcessModal()"></div>

            {{-- Dialog panel --}}
            <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl w-full max-w-4xl mx-auto overflow-hidden"
                x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100" x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
                @click.stop>

                {{-- Modal Header --}}
                <div class="flex items-center justify-between px-6 py-4 bg-gradient-to-r from-violet-600 to-purple-600">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-full bg-white/20 flex items-center justify-center">
                            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4" />
                            </svg>
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="text-white font-bold text-sm">Process Action</h3>
                                @if($currentTabName)
                                    <span
                                        class="px-2 py-0.5 text-[10px] font-extrabold uppercase tracking-wider bg-white/25 text-white rounded-full border border-white/40 shadow-xs">
                                        {{ $currentTabName }}
                                    </span>
                                @endif
                            </div>
                            <p class="text-violet-100 text-xs">Select operation and member to proceed</p>
                        </div>
                    </div>
                    <button @click="closeProcessModal()" class="text-white/70 hover:text-white transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                {{-- Modal Body --}}
                <div class="px-6 py-5 space-y-5 max-h-[70vh] overflow-y-auto">

                    {{-- Family Details Summary --}}
                    @if($processModalFamilyId)
                        @php
                            $pmFamily = $families->get($processModalFamilyId);
                            $pmFirst = $pmFamily ? $pmFamily->first() : null;
                            $pmDist = str_pad($pmFirst?->created_by_dist_code ?? '', 3, '0', STR_PAD_LEFT);
                            $pmFamilyLabel = $pmDist . ($pmFirst?->app_serial ?? '');
                            $pmEligibleMembers = $pmFamily
                                ? $pmFamily->filter(fn($m) => ($m->member_role_id ?? 0) == $currentRoleId && !empty($m->applying_for_annapurna_bhandar))
                                : collect();
                        @endphp

                        {{-- Family Info Card --}}
                        <div
                            class="bg-violet-50 dark:bg-violet-950/20 rounded-xl border border-violet-100 dark:border-violet-800 p-4">
                            <p class="text-[10px] uppercase font-bold text-violet-500 tracking-wide mb-3">Family Details</p>
                            <div class="grid grid-cols-2 gap-x-6 gap-y-2 text-xs">
                                <div>
                                    <span class="text-gray-500 font-medium">Application ID:</span>
                                    <span class="ml-1 font-mono font-bold text-violet-700">{{ $pmFamilyLabel }}</span>
                                </div>
                                <div>
                                    <span class="text-gray-500 font-medium">HoF Name:</span>
                                    <span
                                        class="ml-1 font-semibold text-gray-800 dark:text-gray-100">{{ $pmFirst?->hof_name ?? $pmFirst?->member_name ?? '—' }}</span>
                                </div>
                                <div>
                                    <span class="text-gray-500 font-medium">District:</span>
                                    <span
                                        class="ml-1 text-gray-700 dark:text-gray-300">{{ $pmFirst?->district ?? '—' }}</span>
                                </div>
                                <div>
                                    <span class="text-gray-500 font-medium">Tab / Criteria:</span>
                                    <span
                                        class="ml-1 font-semibold text-violet-700 dark:text-violet-300">{{ $currentTabName ?: '—' }}</span>
                                </div>
                                <div>
                                    <span class="text-gray-500 font-medium">Area:</span>
                                    <span class="ml-1">{{ ucfirst(strtolower($pmFirst?->area_type ?? '—')) }}</span>
                                </div>
                                @if($pmFirst?->area_type && strtoupper($pmFirst->area_type) === 'RURAL')
                                    <div>
                                        <span class="text-gray-500 font-medium">Block:</span>
                                        <span class="ml-1 text-gray-700 dark:text-gray-300">{{ $pmFirst?->block ?? '—' }}</span>
                                    </div>
                                    <div>
                                        <span class="text-gray-500 font-medium">GP:</span>
                                        <span class="ml-1 text-gray-700 dark:text-gray-300">{{ $pmFirst?->gp ?? '—' }}</span>
                                    </div>
                                @else
                                    <div>
                                        <span class="text-gray-500 font-medium">ULB:</span>
                                        <span class="ml-1 text-gray-700 dark:text-gray-300">{{ $pmFirst?->ulb ?? '—' }}</span>
                                    </div>
                                    <div>
                                        <span class="text-gray-500 font-medium">Ward:</span>
                                        <span class="ml-1 text-gray-700 dark:text-gray-300">{{ $pmFirst?->ward ?? '—' }}</span>
                                    </div>
                                @endif
                            </div>
                        </div>

                        {{-- Eligible Member Selection --}}
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1.5">
                                Select Member(s), Operation & Remarks <span class="text-red-500">*</span>
                                <span class="ml-1 text-gray-400 font-normal">(Annapurna Yojana Applicant)</span>
                            </label>
                            @if($pmEligibleMembers->isEmpty())
                                <p class="text-xs text-gray-400 italic">No eligible members found for this family in this tab.</p>
                            @else
                                @php
                                    $allMemberIds = $pmEligibleMembers->pluck('member_id')->map(fn($id) => (string) $id)->values()->toArray();
                                    $allMemberIdsJson = json_encode($allMemberIds);

                                    $memberMeta = [];
                                    foreach ($pmEligibleMembers as $em) {
                                        $emId = (string) $em->member_id;
                                        $memberMeta[$emId] = [
                                            'memberLabel' => $pmDist . ($em->family_serial ?? ''),
                                            'appSerial' => $pmDist . ($pmFirst?->app_serial ?? ''),
                                            'memberName' => $em->member_name ?? '',
                                        ];
                                    }
                                    $memberMetaJson = json_encode($memberMeta);
                                @endphp
                                <div x-init="Object.assign(processMemberMeta, {{ $memberMetaJson }})"
                                    class="border border-gray-200 dark:border-gray-600 rounded-xl overflow-hidden shadow-sm">
                                    <table class="w-full text-xs">
                                        <thead class="bg-violet-50 dark:bg-gray-700">
                                            <tr>
                                                <th class="px-3 py-2.5 text-center w-10">
                                                    {{-- Select All --}}
                                                    <input type="checkbox"
                                                        class="w-3.5 h-3.5 rounded accent-violet-600 cursor-pointer"
                                                        title="Select / Deselect All"
                                                        :checked="Boolean({{ $allMemberIdsJson }}.length) && {{ $allMemberIdsJson }}.every(function(id){ return processSelectedMemberIds.includes(id); })"
                                                        @click="toggleAllProcessMembers({{ $allMemberIdsJson }}, {{ $memberMetaJson }})" />
                                                </th>
                                                <th
                                                    class="px-3 py-2.5 text-left font-semibold text-violet-700 dark:text-gray-300">
                                                    Member ID</th>
                                                <th
                                                    class="px-3 py-2.5 text-left font-semibold text-violet-700 dark:text-gray-300">
                                                    Name</th>
                                                <th
                                                    class="px-3 py-2.5 text-left font-semibold text-violet-700 dark:text-gray-300">
                                                    Aadhaar / EPIC</th>
                                                <th
                                                    class="px-3 py-2.5 text-left font-semibold text-violet-700 dark:text-gray-300 w-44">
                                                    Operation <span class="text-red-500">*</span></th>
                                                <th
                                                    class="px-3 py-2.5 text-left font-semibold text-violet-700 dark:text-gray-300 w-64">
                                                    Remarks</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-gray-100 dark:divide-gray-600">
                                            @foreach($pmEligibleMembers as $em)
                                                @php
                                                    $emId = (string) $em->member_id;
                                                    $emLabel = $pmDist . ($em->family_serial ?? '');
                                                    $aadhaarMasked = $em->aadhaar_no ? 'XXXX-XXXX-' . substr($em->aadhaar_no, -4) : '—';
                                                    $epicNo = $em->epic_no ?? '—';
                                                @endphp
                                                <tr class="hover:bg-violet-50/40 dark:hover:bg-gray-700 transition-colors"
                                                    :class="isProcessMemberChecked('{{ $emId }}') ? 'bg-violet-50/60 dark:bg-violet-950/20' : ''"
                                                    x-init="processMemberMeta['{{ $emId }}'] = { memberLabel: '{{ $emLabel }}', appSerial: '{{ $pmFamilyLabel }}', memberName: {{ json_encode($em->member_name ?? '') }} }">
                                                    <td class="px-3 py-3 text-center align-top">
                                                        <input type="checkbox" value="{{ $emId }}"
                                                            :checked="isProcessMemberChecked('{{ $emId }}')"
                                                            @change="toggleProcessMember('{{ $emId }}', '{{ $emLabel }}', '{{ $pmFamilyLabel }}', {{ json_encode($em->member_name ?? '') }})"
                                                            class="w-3.5 h-3.5 rounded accent-violet-600 cursor-pointer mt-1" />
                                                    </td>
                                                    <td class="px-3 py-3 align-top">
                                                        <span
                                                            class="font-mono font-bold text-violet-700 bg-violet-50 px-1.5 py-0.5 rounded border border-violet-100">{{ $emLabel }}</span>
                                                    </td>
                                                    <td class="px-3 py-3 align-top font-medium text-gray-700 dark:text-gray-200">
                                                        {{ $em->member_name }}
                                                    </td>
                                                    <td class="px-3 py-3 align-top">
                                                        <div class="font-mono text-gray-600 dark:text-gray-300">{{ $aadhaarMasked }}</div>
                                                        <div class="font-mono text-[10px] text-gray-400">EPIC: {{ $epicNo }}</div>
                                                    </td>
                                                    <td class="px-3 py-3 align-top">
                                                        <select :value="processMemberOperations['{{ $emId }}'] || ''"
                                                            @change="setMemberOperation('{{ $emId }}', $event.target.value, '{{ $emLabel }}', '{{ $pmFamilyLabel }}', {{ json_encode($em->member_name ?? '') }})"
                                                            class="w-full px-2 py-1.5 text-xs border rounded-lg focus:ring-2 focus:ring-violet-500 dark:bg-gray-700 dark:text-white border-gray-200 dark:border-gray-600 transition">
                                                            <option value="">— Select —</option>
                                                            <option value="approve_member">Approve Member</option>
                                                        </select>
                                                    </td>
                                                    <td class="px-3 py-3 align-top">
                                                        <input type="text" :value="processMemberRemarks['{{ $emId }}'] || ''"
                                                            @input="setMemberRemarks('{{ $emId }}', $event.target.value)"
                                                            placeholder="Enter remarks..."
                                                            class="w-full px-2 py-1.5 text-xs border rounded-lg focus:ring-2 focus:ring-violet-500 dark:bg-gray-700 dark:text-white transition border-gray-200 dark:border-gray-600" />
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                                {{-- Live selection counter --}}
                                <p class="mt-1.5 text-[11px] text-violet-600 font-semibold"
                                    x-show="Boolean(Object.keys(activeProcessMemberOps).length)"
                                    x-text="Object.keys(activeProcessMemberOps).length + ' member(s) with operation selected'">
                                </p>
                            @endif
                        </div>
                    @endif
                </div>

                {{-- Modal Footer --}}
                <div
                    class="px-6 py-4 border-t border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/30 flex items-center justify-end gap-3">
                    <button type="button" @click="closeProcessModal()"
                        class="px-4 py-2 text-xs font-semibold text-gray-600 bg-white border border-gray-200 rounded-lg hover:bg-gray-50 transition dark:bg-gray-700 dark:text-gray-200 dark:border-gray-600">
                        Cancel
                    </button>
                    <button type="button" @click="openProcessConfirm()" :disabled="!processConfirmEnabled"
                        class="inline-flex items-center gap-1.5 px-5 py-2 text-xs font-bold text-white bg-gradient-to-r from-violet-600 to-purple-600 rounded-lg hover:from-violet-700 hover:to-purple-700 shadow-sm transition disabled:opacity-40 disabled:cursor-not-allowed">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        Confirm Action
                    </button>
                </div>
            </div>
        </div>

        {{-- ============================================================
        PROCESS ACTION — CONFIRMATION MODAL
        ============================================================ --}}
        <div x-show="showConfirmModal" x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0" class="fixed inset-0 z-[60] flex items-center justify-center p-4"
            style="display:none;">

            <div class="absolute inset-0 bg-gray-900/70 backdrop-blur-sm" @click="showConfirmModal = false"></div>

            <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl w-full max-w-lg mx-auto overflow-hidden"
                x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100" x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
                @click.stop>

                <div class="flex items-center justify-between px-6 py-4 bg-gradient-to-r from-emerald-600 to-teal-600">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-full bg-white/20 flex items-center justify-center">
                            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M5 13l4 4L19 7" />
                            </svg>
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="text-white font-bold text-sm">Confirm Action</h3>
                                @if($currentTabName)
                                    <span
                                        class="px-2 py-0.5 text-[10px] font-extrabold uppercase tracking-wider bg-white/25 text-white rounded-full border border-white/40 shadow-xs">
                                        {{ $currentTabName }}
                                    </span>
                                @endif
                            </div>
                            <p class="text-emerald-100 text-xs">This action requires your confirmation</p>
                        </div>
                    </div>
                    <button @click="showConfirmModal = false" class="text-white/70 hover:text-white transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="px-6 py-5">
                    <div class="flex items-start gap-3 p-4 bg-emerald-50 border border-emerald-200 rounded-xl mb-4">
                        <svg class="w-5 h-5 text-emerald-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <div class="text-xs text-emerald-900 w-full min-w-0">
                            <p class="font-bold mb-1">Are you sure?</p>
                            <p>You are about to process actions on <strong
                                    x-text="Object.keys(activeProcessMemberOps).length"></strong> member(s):</p>
                            <ul class="mt-3 space-y-2 text-[11px] w-full">
                                <template x-for="(op, mid) in activeProcessMemberOps" :key="mid">
                                    <li
                                        class="bg-emerald-100/70 p-3 rounded-xl border border-emerald-200 shadow-sm space-y-1.5 w-full">
                                        {{-- Top Row: Member ID, App ID, Operation Badge --}}
                                        <div
                                            class="flex items-center justify-between gap-2 border-b border-emerald-200/60 pb-1.5">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span
                                                    class="font-mono text-xs font-bold text-emerald-950 bg-emerald-200/70 px-2 py-0.5 rounded-md border border-emerald-300/60"
                                                    x-text="'Member ID: ' + (processMemberMeta[mid]?.memberLabel || mid)"></span>
                                                <span
                                                    class="font-mono text-xs text-emerald-800 bg-emerald-50 px-2 py-0.5 rounded-md border border-emerald-200"
                                                    x-text="'App ID: ' + (processMemberMeta[mid]?.appSerial || '—')"></span>
                                            </div>
                                            <span x-text="formatOpName(op)"
                                                class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold uppercase tracking-wider shrink-0 bg-emerald-200 text-emerald-900 border border-emerald-300"></span>
                                        </div>
                                        {{-- Member Name --}}
                                        <div class="text-xs font-semibold text-emerald-950 flex items-center gap-1.5">
                                            <span class="text-emerald-700 font-medium">Member:</span>
                                            <span x-text="processMemberMeta[mid]?.memberName || '—'"></span>
                                        </div>
                                        {{-- Remarks --}}
                                        <template x-if="processMemberRemarks[mid]">
                                            <div
                                                class="text-xs text-emerald-800 italic bg-emerald-50/80 px-2.5 py-1 rounded-lg border border-emerald-200/50">
                                                <span class="font-semibold text-emerald-900 not-italic">Remarks:</span>
                                                "<span x-text="processMemberRemarks[mid]"></span>"
                                            </div>
                                        </template>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>

                    {{-- Hidden form for submission --}}
                    @if($processModalFamilyId)
                        <form id="processActionForm" method="POST"
                            action="{{ route('ay-priority-approve') }}">
                            @csrf
                            <input type="hidden" name="lgd_district_code" value="{{ $processModalDistCode }}" />
                            <input type="hidden" name="family_id" value="{{ $processModalFamilyId }}" />
                            <input type="hidden" name="member_ids_json" value="" />
                            <input type="hidden" name="member_operations_json" value="" />
                            <input type="hidden" name="member_remarks_json" value="" />
                            <input type="hidden" name="approver_filter" value="{{ $approver_filter }}" />
                            <input type="hidden" name="tab_value" value="{{ $approver_filter }}" />
                        </form>
                    @endif
                </div>

                <div
                    class="px-6 py-4 border-t border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/30 flex items-center justify-end gap-3">
                    <button type="button" @click="showConfirmModal = false"
                        class="px-4 py-2 text-xs font-semibold text-gray-600 bg-white border border-gray-200 rounded-lg hover:bg-gray-50 transition dark:bg-gray-700 dark:text-gray-200 dark:border-gray-600">
                        Go Back
                    </button>
                    <button type="button" @click="submitProcessAction()" :disabled="isProcessSubmitting"
                        class="inline-flex items-center gap-1.5 px-5 py-2 text-xs font-bold text-white bg-gradient-to-r from-emerald-600 to-teal-600 rounded-lg hover:from-emerald-700 hover:to-teal-700 shadow-sm transition disabled:opacity-75 disabled:cursor-not-allowed">
                        <span x-show="!isProcessSubmitting">
                            <svg class="w-3.5 h-3.5 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M5 13l4 4L19 7" />
                            </svg>
                            Yes, Proceed
                        </span>
                        <span x-show="isProcessSubmitting" x-cloak>Submitting...</span>
                    </button>
                </div>
            </div>
        </div>

    </div>
    {{-- ============================================================
    REJECTION INFO MODAL  (Tab 4: Recommended for Rejection)
    Triggered by: $dispatch('open-rejection-info', { ... })
    ============================================================ --}}
    <div
        x-data="{
            show: false,
            memberId: '',
            remarks: null,
            userName: null,
            designation: null,
            office: null,
            actionAt: null,
        }"
        @open-rejection-info.window="
            memberId    = $event.detail.memberId;
            remarks     = $event.detail.remarks;
            userName    = $event.detail.userName;
            designation = $event.detail.designation;
            office      = $event.detail.office;
            actionAt    = $event.detail.actionAt;
            show = true;
        "
        x-show="show"
        x-cloak
        class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-900/60 backdrop-blur-sm"
        @keydown.escape.window="show = false">

        <div class="relative w-full max-w-md mx-4" @click.outside="show = false">
            <div
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95"
                class="bg-white dark:bg-gray-800 rounded-2xl shadow-2xl overflow-hidden border border-rose-100 dark:border-rose-900">

                {{-- Modal Header --}}
                <div class="flex items-center justify-between px-4 py-3"
                    style="background: linear-gradient(135deg, #9f1239 0%, #be123c 50%, #e11d48 100%);">
                    <div class="flex items-center gap-2.5">
                        <div class="w-7 h-7 rounded-full bg-white/20 flex items-center justify-center flex-shrink-0">
                            <i class="fas fa-info-circle text-white text-xs"></i>
                        </div>
                        <div>
                            <h3 class="text-white font-bold text-xs tracking-tight">Why Recommended for Rejection?</h3>
                            <p class="text-rose-200 text-[10px] leading-tight" x-text="'Member: ' + memberId"></p>
                        </div>
                    </div>
                    <button type="button" @click="show = false"
                        class="p-1 text-white/70 hover:text-white rounded-full transition hover:bg-white/10">
                        <i class="fas fa-times text-sm"></i>
                    </button>
                </div>

                {{-- Modal Body --}}
                <div class="p-4 space-y-3">

                    {{-- Remarks section --}}
                    <div>
                        <p class="text-[9px] font-bold text-rose-600 uppercase tracking-wider mb-1 flex items-center gap-1">
                            <i class="fas fa-flag text-[8px]"></i> Rejection Remarks
                        </p>
                        <div class="bg-rose-50/80 dark:bg-rose-950/20 border border-rose-100 dark:border-rose-900 rounded-lg px-3 py-2">
                            <p class="text-xs text-gray-800 dark:text-gray-200 leading-relaxed whitespace-pre-wrap font-medium"
                               x-text="remarks || 'N/A – No Remarks Available'"
                               :class="!remarks ? 'italic text-gray-400 font-normal text-[11px]' : ''">
                            </p>
                        </div>
                    </div>

                    {{-- Action taken by (only shown if remarks exist) --}}
                    <template x-if="remarks">
                        <div class="space-y-2 pt-1 border-t border-gray-100 dark:border-gray-700/60">
                            <p class="text-[9px] font-bold text-gray-500 uppercase tracking-wider flex items-center gap-1">
                                <i class="fas fa-user-shield text-violet-500 text-[8px]"></i> Action Taken By
                            </p>
                            <div class="grid grid-cols-2 gap-2">
                                <div class="bg-gray-50 dark:bg-gray-700/50 rounded-lg p-2">
                                    <p class="text-[8px] font-bold text-gray-400 uppercase tracking-wider">Officer Name</p>
                                    <p class="text-[11px] font-semibold text-gray-800 dark:text-gray-100 truncate" x-text="userName || '—'"></p>
                                </div>
                                <div class="bg-gray-50 dark:bg-gray-700/50 rounded-lg p-2">
                                    <p class="text-[8px] font-bold text-gray-400 uppercase tracking-wider">Designation</p>
                                    <p class="text-[11px] font-semibold text-gray-800 dark:text-gray-100 truncate" x-text="designation || '—'"></p>
                                </div>
                                <div class="col-span-2 bg-violet-50/80 dark:bg-violet-950/20 border border-violet-100 dark:border-violet-900 rounded-lg p-2">
                                    <p class="text-[8px] font-bold text-violet-400 uppercase tracking-wider flex items-center gap-1">
                                        <i class="fas fa-building text-[8px]"></i> Office
                                    </p>
                                    <p class="text-[11px] font-semibold text-violet-800 dark:text-violet-200" x-text="office || '—'"></p>
                                </div>
                                <div class="col-span-2 bg-amber-50/80 dark:bg-amber-950/20 border border-amber-100 dark:border-amber-900 rounded-lg p-2 flex items-center gap-2">
                                    <i class="fas fa-clock text-amber-500 text-xs flex-shrink-0"></i>
                                    <div class="min-w-0">
                                        <p class="text-[8px] font-bold text-amber-500 uppercase tracking-wider">Action Taken At</p>
                                        <p class="text-[11px] font-semibold text-amber-800 dark:text-amber-200" x-text="actionAt || '—'"></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                {{-- Modal Footer --}}
                <div class="px-4 py-2.5 bg-gray-50/60 dark:bg-gray-900/30 border-t border-gray-100 dark:border-gray-700 flex justify-end">
                    <button type="button" @click="show = false"
                        class="px-4 py-1.5 text-[11px] font-bold text-white rounded-lg shadow-sm transition"
                        style="background: linear-gradient(135deg, #e11d48, #be123c);">
                        <i class="fas fa-times-circle mr-1 text-[10px]"></i> Close
                    </button>
                </div>
            </div>
        </div>
    </div>

</div>
<div class="w-full space-y-4">

    {{-- Global Livewire Loader --}}
    <x-full-page-loader />

    @if ($viewingFamilyId)
    {{-- ── View Details ─────────────────────────────────────────────────── --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-amber-100 dark:border-gray-700 overflow-hidden">
        <div class="px-5 py-3 border-b border-amber-100 dark:border-gray-700 bg-amber-50/40 dark:bg-gray-900/30 flex items-center gap-3">
            <button wire:click="closeForm" wire:loading.attr="disabled"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-gray-700 bg-white border border-gray-200 rounded-lg hover:bg-amber-50 hover:border-amber-300 hover:text-amber-800 transition-all shadow-sm disabled:opacity-60 disabled:cursor-not-allowed">
                <i class="fas fa-arrow-left text-amber-600"></i>
                Back to Search
            </button>
        </div>
        <div class="p-4">
            @livewire('a-y-application.application-details', [
            'familyId' => $viewingFamilyId,
            'distCode' => $district_id,
            'localBody' => $localBodyCode,
            'ApplicationModule' => 'Reject Recommended Beneficiary'
            ], key('app-details-'.$viewingFamilyId))
        </div>
    </div>
    @endif

    {{-- ── Main Search Card ──────────────────────────────────────────────── --}}
    <div class="{{ $viewingFamilyId ? 'hidden' : 'block' }} bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-amber-100 dark:border-gray-700 overflow-hidden">

        {{-- Gradient Header --}}
        <div class="px-6 py-4 flex flex-wrap items-center justify-between gap-3"
            style="background: linear-gradient(135deg, #c2410c 0%, #ea580c 50%, #f97316 100%);">
            <div>
                <h2 class="text-base font-bold text-white flex items-center gap-2">
                    <i class="fas fa-times-circle opacity-80"></i>
                    Reject Recommended Beneficiary
                </h2>
                <p class="text-orange-100 text-xs mt-0.5">
                    Review and reject beneficiaries that have been recommended for rejection.
                </p>
            </div>
        </div>

        {{-- LGD Filter Component --}}
        <div class="p-4">
            <livewire:filter-lgd-master :button_show="1" />
        </div>

        {{-- Toast messages --}}
        @if (session()->has('success'))
        <div class="mx-6 mt-4 bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl shadow-sm flex items-center gap-3">
            <i class="fas fa-check-circle text-emerald-500"></i>
            <span class="text-sm font-semibold">{{ session('success') }}</span>
        </div>
        @endif
        @if (session()->has('error'))
        <div class="mx-6 mt-4 bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-xl shadow-sm flex items-center gap-3">
            <i class="fas fa-exclamation-circle text-rose-500"></i>
            <span class="text-sm font-semibold">{{ session('error') }}</span>
        </div>
        @endif

        {{-- Data Table --}}
        @if ($district_id)
        <div class="overflow-x-auto w-full">
            <table class="w-full text-sm text-left text-gray-600 dark:text-gray-300">
                <thead>
                    <tr style="background: linear-gradient(90deg, #9a3412 0%, #c2410c 100%);"
                        class="text-xs text-white uppercase">
                        <th class="px-6 py-4 font-bold tracking-wider whitespace-nowrap">Application ID</th>
                        <th class="px-6 py-4 font-bold tracking-wider whitespace-nowrap">Member Name</th>
                        <th class="px-6 py-4 font-bold tracking-wider whitespace-nowrap">Mobile No</th>
                        <th class="px-6 py-4 font-bold tracking-wider whitespace-nowrap">Aadhaar No</th>
                        <th class="px-6 py-4 font-bold tracking-wider whitespace-nowrap">Date of Birth</th>
                        <th class="px-6 py-4 font-bold tracking-wider w-1/4 whitespace-nowrap">Address</th>
                        <th class="px-6 py-4 font-bold tracking-wider whitespace-nowrap text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-amber-50 dark:divide-gray-700 bg-white dark:bg-gray-800">
                    @forelse ($members as $res)
                    <tr wire:key="member-row-{{ $res->member_id }}" class="hover:bg-amber-50/40 dark:hover:bg-amber-950/10 transition-colors duration-150">
                        <td class="px-6 py-4 font-mono font-bold text-orange-700 dark:text-orange-400 whitespace-nowrap">
                            {{ $res->full_app_id }}
                        </td>
                        <td class="px-6 py-4 font-semibold text-gray-900 dark:text-gray-100 whitespace-nowrap">
                            <div class="flex flex-col items-start gap-1">
                                <span>{{ $res->member_name }}</span>
                                @php
                                    $distCodePadded = str_pad($res->created_by_dist_code ?? '', 3, '0', STR_PAD_LEFT);
                                    $memberSerialLabel = $distCodePadded . ($res->family_serial ?? '');
                                @endphp
                                <button type="button"
                                    wire:click="openRejectionInfoModal('{{ $res->member_id }}', '{{ $memberSerialLabel }}')"
                                    wire:loading.attr="disabled"
                                    class="inline-flex items-center gap-1 px-2 py-0.5 text-[9px] font-bold rounded border bg-rose-50 text-rose-600 border-rose-200 hover:bg-rose-100 transition-all shadow-xs cursor-pointer disabled:opacity-50"
                                    title="View rejection details">
                                    <span wire:loading.remove wire:target="openRejectionInfoModal('{{ $res->member_id }}', '{{ $memberSerialLabel }}')">
                                        <i class="fas fa-info-circle"></i> Why Reject?
                                    </span>
                                    <span wire:loading wire:target="openRejectionInfoModal('{{ $res->member_id }}', '{{ $memberSerialLabel }}')" class="flex items-center gap-1">
                                        <i class="fas fa-spinner fa-spin"></i> Loading...
                                    </span>
                                </button>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-gray-600 dark:text-gray-300 whitespace-nowrap">
                            {{ $res->mobile_no ?? '—' }}
                        </td>
                        <td class="px-6 py-4 font-mono text-gray-600 dark:text-gray-300 whitespace-nowrap">
                            {{ $res->masked_aadhaar }}
                        </td>
                        <td class="px-6 py-4 text-xs text-gray-500 dark:text-gray-400 whitespace-nowrap">
                            {{ $res->date_of_birth ? \Carbon\Carbon::parse($res->date_of_birth)->format('d M Y') : '—' }}
                        </td>
                        <td class="px-6 py-4 text-xs text-gray-500 dark:text-gray-400">
                            {{ $res->address ?? '—' }}
                        </td>
                        <td class="px-6 py-4 text-right whitespace-nowrap">
                            <div x-data class="flex items-center justify-end gap-2">
                                <button wire:click="viewForm('{{ $res->family_id }}')" wire:loading.attr="disabled"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-amber-700 bg-amber-50 border border-amber-200 rounded-lg hover:bg-amber-100 hover:border-amber-300 transition shadow-sm disabled:opacity-60 disabled:cursor-not-allowed">
                                    <i class="fas fa-eye"></i> View Form
                                </button>

                                @if ($res->applying_for_annapurna_bhandar)
                                <button type="button"
                                    @click="$dispatch('open-reject-modal', { memberId: '{{ $res->member_id }}', familyId: '{{ $res->family_id }}', lgdDistCode: '{{ $res->lgd_district_code }}' })"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-white bg-rose-500 border border-rose-600 rounded-lg hover:bg-rose-600 transition shadow-sm">
                                    <i class="fas fa-times-circle"></i> Confirm Reject Recommendation
                                </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-6 py-14 text-center">
                            <div class="flex flex-col items-center justify-center space-y-3">
                                <div class="w-14 h-14 flex items-center justify-center rounded-full bg-amber-50 border border-amber-100">
                                    <i class="fas fa-search text-amber-300 text-xl"></i>
                                </div>
                                <span class="font-medium text-sm text-gray-400">No members found matching the search criteria.</span>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if ($members->hasPages())
        <div class="px-6 py-4 border-t border-amber-100 dark:border-gray-700 bg-amber-50/20 dark:bg-gray-900/20 flex justify-center">
            {{ $members->links('vendor.livewire.simple') }}
        </div>
        @endif
        @else
        <div class="px-6 py-14 text-center">
            <div class="flex flex-col items-center justify-center space-y-3">
                <div class="w-14 h-14 flex items-center justify-center rounded-full bg-amber-50 border border-amber-100">
                    <i class="fas fa-filter text-amber-300 text-xl"></i>
                </div>
                <span class="font-medium text-sm text-gray-500">Please select filters to search for recommended beneficiaries.</span>
            </div>
        </div>
        @endif

    </div>{{-- /Main Card --}}

    {{-- ── Reject Confirmation Modal ───────────────────────────────────── --}}
    <div wire:ignore x-data="{ showRejectModal: false, memberIdToReject: null, familyIdToReject: null, lgdDistCodeToReject: null, localRemarks: '', isSubmitting: false }"
        x-show="showRejectModal" x-cloak
        @open-reject-modal.window="showRejectModal = true; memberIdToReject = $event.detail.memberId; familyIdToReject = $event.detail.familyId; lgdDistCodeToReject = $event.detail.lgdDistCode; localRemarks = '';"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm">
        <div class="relative w-full max-w-md mx-4" @click.away="if(!isSubmitting) { showRejectModal = false; localRemarks = ''; }">
            <div class="bg-white dark:bg-gray-800 rounded-3xl shadow-2xl overflow-hidden border border-rose-100">
                {{-- Modal Header --}}
                <div class="flex items-center justify-between p-5 border-b border-rose-100 dark:border-gray-700"
                    style="background: linear-gradient(135deg, #be123c 0%, #e11d48 100%);">
                    <h3 class="text-base font-black text-white flex items-center gap-2">
                        <i class="fas fa-exclamation-triangle opacity-80"></i>
                        Confirm Rejection
                    </h3>
                    <button type="button" @click="showRejectModal = false; localRemarks = '';" :disabled="isSubmitting"
                        class="p-1.5 text-white/70 hover:text-white rounded-full transition disabled:opacity-50">
                        <i class="fas fa-times text-base"></i>
                    </button>
                </div>
                {{-- Modal Body --}}
                <div class="p-6 space-y-4">
                    <p class="text-sm text-gray-700 dark:text-gray-300">
                        Are you sure you want to <strong class="text-rose-700">Reject</strong> this recommended beneficiary?
                    </p>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5 uppercase tracking-wide">
                            Remarks <span class="text-rose-500">*</span>
                        </label>
                        <textarea x-model="localRemarks" rows="3"
                            class="w-full text-sm px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white focus:ring-2 focus:ring-rose-400 focus:border-rose-400 resize-none transition"
                            placeholder="Enter reason for rejection..."
                            :disabled="isSubmitting"></textarea>
                        <p class="text-xs text-gray-400 mt-1">This remark will be saved with the rejection record.</p>
                    </div>
                </div>
                {{-- Modal Footer --}}
                <div class="flex items-center justify-end px-5 py-4 border-t border-gray-100 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-800 gap-2">
                    <button type="button" @click="showRejectModal = false; localRemarks = '';" :disabled="isSubmitting"
                        class="px-5 py-2 text-xs font-semibold text-gray-600 bg-white border border-gray-300 rounded-xl hover:bg-gray-50 transition disabled:opacity-50">
                        Cancel
                    </button>
                    <button type="button"
                        @click="if(!localRemarks.trim()) { alert('Please enter remarks before confirming.'); return; } isSubmitting = true; $wire.call('rejectMember', memberIdToReject, familyIdToReject, lgdDistCodeToReject, localRemarks).then(() => { showRejectModal = false; localRemarks = ''; isSubmitting = false; })"
                        :disabled="isSubmitting"
                        class="px-6 py-2 text-xs font-bold text-white rounded-xl shadow-md transition flex items-center gap-2 disabled:opacity-75 disabled:cursor-not-allowed"
                        style="background: linear-gradient(135deg, #e11d48, #be123c);">
                        <i class="fas fa-times-circle"></i> Confirm Rejection
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- ============================================================
    REJECTION INFO MODAL
    Triggered by: $dispatch('open-rejection-info', { ... })
    ============================================================ --}}
    <div
        x-data="{
            show: false,
            memberId: '',
            remarks: null,
            userName: null,
            office: null,
            actionAt: null,
        }"
        @open-rejection-info.window="
            const data = $event.detail?.[0] || $event.detail || {};
            memberId = data.memberId || '';
            remarks  = data.remarks || null;
            userName = data.userName || null;
            office   = data.office || null;
            actionAt = data.actionAt || null;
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
                            <div class="grid grid-cols-1 gap-2">
                                <div class="bg-gray-50 dark:bg-gray-700/50 rounded-lg p-2 flex items-center justify-between">
                                    <div>
                                        <p class="text-[8px] font-bold text-gray-400 uppercase tracking-wider">Officer Name</p>
                                        <p class="text-[11px] font-semibold text-gray-800 dark:text-gray-100" x-text="userName || '—'"></p>
                                    </div>
                                    <i class="fas fa-user-check text-gray-300 dark:text-gray-600 text-sm"></i>
                                </div>
                                <div class="bg-violet-50/80 dark:bg-violet-950/20 border border-violet-100 dark:border-violet-900 rounded-lg p-2">
                                    <p class="text-[8px] font-bold text-violet-400 uppercase tracking-wider flex items-center gap-1">
                                        <i class="fas fa-building text-[8px]"></i> Office
                                    </p>
                                    <p class="text-[11px] font-semibold text-violet-800 dark:text-violet-200" x-text="office || '—'"></p>
                                </div>
                                <div class="col-span-1 bg-amber-50/80 dark:bg-amber-950/20 border border-amber-100 dark:border-amber-900 rounded-lg p-2 flex items-center gap-2">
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
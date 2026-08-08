<div class="w-full space-y-4">

    {{-- Global Livewire Loader --}}
    <x-full-page-loader />

    @if ($viewingFamilyId)
    {{-- ── View Details ─────────────────────────────────────────────────── --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-amber-100 dark:border-gray-700 overflow-hidden">
        <div class="px-5 py-3 border-b border-amber-100 dark:border-gray-700 bg-amber-50/40 dark:bg-gray-900/30 flex items-center gap-3">
            <button wire:click="closePreview" wire:loading.attr="disabled"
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
            'ApplicationModule' => 'Recommend / Reject / Approve Beneficiary'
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
                    <i class="fas fa-check-double opacity-80"></i>
                    Reject/Revert Approved Beneficiary
                </h2>
                <p class="text-orange-100 text-xs mt-0.5">
                    Review and Reject/Revert already approved beneficiaries.
                </p>
            </div>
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

        {{-- Search Form --}}
        <div class="p-6 bg-amber-50/30 dark:bg-gray-800/50 border-b border-amber-100 dark:border-gray-700">
            <form wire:submit.prevent="track" class="flex flex-col md:flex-row gap-4 items-start">
                <div class="w-full md:w-1/3">
                    <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 uppercase tracking-wide mb-1">Search By</label>
                    <select wire:model.live="search_type"
                        class="w-full text-sm p-3 border border-amber-200 rounded-xl focus:ring-2 focus:ring-orange-400 focus:border-orange-400 bg-white dark:bg-gray-700 dark:border-gray-600 dark:text-white shadow-sm transition-all">
                        <option value="aadhaar_no">Aadhaar Number</option>
                        <option value="mobile_no">Mobile Number</option>
                        <option value="application_id">Application ID</option>
                        <option value="epic_no">EPIC No</option>
                    </select>
                </div>
                <div class="w-full md:w-1/2">
                    <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 uppercase tracking-wide mb-1">
                        Search Value <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" wire:model="search_value"
                        @if($search_type==='aadhaar_no')
                            maxlength="12"
                            oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                        @elseif($search_type==='mobile_no')
                            maxlength="10"
                            oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                        @elseif($search_type==='epic_no')
                            maxlength="20"
                            oninput="this.value = this.value.toUpperCase().replace(/[^A-Z0-9\/\-]/g, '')"
                        @elseif($search_type==='application_id')
                            maxlength="12"
                            oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                        @endif
                        class="w-full text-sm p-3 border border-amber-200 rounded-xl focus:ring-2 focus:ring-orange-400 focus:border-orange-400 bg-white dark:bg-gray-700 dark:border-gray-600 dark:text-white shadow-sm transition-all"
                        placeholder="Enter {{ $search_type === 'aadhaar_no' ? '12-digit Aadhaar Number' : ($search_type === 'mobile_no' ? '10-digit Mobile Number' : ($search_type === 'epic_no' ? 'EPIC Number (e.g. WBG0145612)' : 'Application ID')) }}">
                    @error('search_value') <span class="text-xs font-bold text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div class="w-full md:w-auto flex-shrink-0">
                    <label class="block text-xs font-bold text-transparent uppercase tracking-wide mb-1 select-none hidden md:block">&nbsp;</label>
                    <div class="flex gap-2">
                        <button type="submit" wire:loading.attr="disabled"
                            class="w-full md:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 text-sm font-bold text-white rounded-xl shadow-md transition-all duration-200 hover:scale-[1.02] focus:outline-none focus:ring-2 focus:ring-orange-400 focus:ring-offset-2 disabled:opacity-75 disabled:cursor-not-allowed"
                            style="background: linear-gradient(135deg, #ea580c, #c2410c);">
                            <span wire:loading.remove wire:target="track"><i class="fas fa-search"></i> Search</span>
                            <span wire:loading wire:target="track"><i class="fas fa-spinner fa-spin"></i> Searching...</span>
                        </button>
                        <button type="button" wire:click="resetSearch" wire:loading.attr="disabled"
                            class="w-full md:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 text-sm font-bold text-gray-600 bg-white border border-gray-300 rounded-xl hover:bg-gray-50 hover:border-gray-400 transition-all shadow-sm disabled:opacity-75">
                            <i class="fas fa-undo text-gray-500"></i> Reset
                        </button>
                    </div>
                </div>
            </form>
        </div>

        {{-- Loading State --}}
        <div wire:loading.delay wire:target="track" class="px-6 py-3 border-b border-amber-100 dark:border-gray-700 bg-amber-50/20">
            <div class="inline-flex items-center gap-2 text-sm font-semibold text-orange-700 dark:text-orange-300">
                <i class="fas fa-spinner fa-spin text-orange-500"></i> Loading data...
            </div>
        </div>

        {{-- Data Table --}}
        @if ($hasSearched)
        @if (count($selectedMembers) > 0)
        <div class="px-6 py-3 bg-amber-100/70 dark:bg-amber-900/30 border-b border-amber-200 dark:border-amber-700 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2 text-xs font-bold text-amber-900 dark:text-amber-200">
                <i class="fas fa-check-square text-amber-600 text-sm"></i>
                <span>{{ count($selectedMembers) }} member(s) selected</span>
            </div>
            <button type="button"
                x-on:click="$dispatch('open-bulk-holdup-modal')"
                class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-white bg-amber-600 hover:bg-amber-700 rounded-xl transition shadow-md">
                <i class="fas fa-pause-circle"></i> Hold Up Selected ({{ count($selectedMembers) }})
            </button>
        </div>
        @endif
        <div class="overflow-x-auto w-full">
            <table class="w-full text-sm text-left text-gray-600 dark:text-gray-300">
                <thead>
                    <tr style="background: linear-gradient(90deg, #9a3412 0%, #c2410c 100%);"
                        class="text-xs text-white uppercase">
                        <th class="px-4 py-4 w-10 text-center whitespace-nowrap">
                            <input type="checkbox" wire:model.live="selectAll" title="Select All" class="rounded border-amber-300 text-amber-600 focus:ring-amber-500 w-4 h-4 cursor-pointer">
                        </th>
                        <th class="px-6 py-4 font-bold tracking-wider whitespace-nowrap">Application ID</th>
                        <th class="px-6 py-4 font-bold tracking-wider whitespace-nowrap">Member Name</th>
                        <th class="px-6 py-4 font-bold tracking-wider whitespace-nowrap">Mobile No</th>
                        <th class="px-6 py-4 font-bold tracking-wider whitespace-nowrap">Aadhaar No</th>
                        <th class="px-6 py-4 font-bold tracking-wider whitespace-nowrap">EPIC No</th>
                        <th class="px-6 py-4 font-bold tracking-wider whitespace-nowrap">Date of Birth</th>
                        <th class="px-6 py-4 font-bold tracking-wider w-1/4 whitespace-nowrap">Address</th>
                        <th class="px-6 py-4 font-bold tracking-wider whitespace-nowrap text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-amber-50 dark:divide-gray-700 bg-white dark:bg-gray-800">
                    @forelse ($members as $member)
                    <tr wire:key="member-row-{{ $member->member_id }}" class="hover:bg-amber-50/40 dark:hover:bg-amber-950/10 transition-colors duration-150">
                        <td class="px-4 py-4 text-center whitespace-nowrap">
                            <input type="checkbox" value="{{ $member->member_id }}" wire:model.live="selectedMembers" class="rounded border-amber-300 text-amber-600 focus:ring-amber-500 w-4 h-4 cursor-pointer">
                        </td>
                        <td class="px-6 py-4 font-mono font-bold text-orange-700 dark:text-orange-400 whitespace-nowrap">
                            {{ $member->full_app_id }}
                        </td>
                        <td class="px-6 py-4 font-semibold text-gray-900 dark:text-gray-100 whitespace-nowrap">
                            {{ $member->member_name }}
                        </td>
                        <td class="px-6 py-4 text-gray-600 dark:text-gray-300 whitespace-nowrap">
                            {{ $member->mobile_no ?? '—' }}
                        </td>
                        <td class="px-6 py-4 font-mono text-gray-600 dark:text-gray-300 whitespace-nowrap">
                            {{ $member->masked_aadhaar }}
                        </td>
                        <td class="px-6 py-4 font-mono text-gray-600 dark:text-gray-300 whitespace-nowrap">
                            {{ $member->epic_no ?? '—' }}
                        </td>
                        <td class="px-6 py-4 text-xs text-gray-500 dark:text-gray-400 whitespace-nowrap">
                            {{ $member->date_of_birth ? \Carbon\Carbon::parse($member->date_of_birth)->format('d M Y') : '—' }}
                        </td>
                        <td class="px-6 py-4 text-xs text-gray-500 dark:text-gray-400">
                            {{ $member->address ?? '—' }}
                        </td>
                        <td class="px-6 py-4 text-right whitespace-nowrap">
                            <div x-data class="flex items-center justify-end gap-2">
                                <button type="button" wire:click="previewFamily('{{ $member->family_id }}')" wire:loading.attr="disabled"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-amber-700 bg-amber-50 border border-amber-200 rounded-lg hover:bg-amber-100 hover:border-amber-300 transition shadow-sm disabled:opacity-60 disabled:cursor-not-allowed">
                                    <i class="fas fa-eye"></i> View Form
                                </button>
                                <button type="button"
                                    x-on:click="$dispatch('open-holdup-modal', { memberId: '{{ $member->member_id }}', familyId: '{{ $member->family_id }}', lgdDistCode: '{{ $member->lgd_district_code ?? '' }}', memberName: '{{ addslashes($member->member_name) }}' })"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-white bg-amber-500 border border-amber-600 rounded-lg hover:bg-amber-600 transition shadow-sm">
                                    <i class="fas fa-pause-circle"></i> Hold Up
                                </button>
                                @if (\App\Helpers\WorkFlowPermissionHelper::canApproveRejectBeneficiary())
                                <button type="button"
                                    x-on:click="$dispatch('open-reject-modal', { memberId: '{{ $member->member_id }}', familyId: '{{ $member->family_id }}', lgdDistCode: '{{ $member->lgd_district_code ?? '' }}' })"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-white bg-rose-500 border border-rose-600 rounded-lg hover:bg-rose-600 transition shadow-sm">
                                    <i class="fas fa-times-circle"></i> Reject
                                </button>
                                @endif
                                @if (\App\Helpers\WorkFlowPermissionHelper::canApproveRevertBeneficiary())
                                <button type="button"
                                    x-on:click="$dispatch('open-revert-modal', { familyId: '{{ $member->family_id }}', lgdDistCode: '{{ $member->lgd_district_code ?? '' }}', appId: '{{ $member->full_app_id }}' })"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-white bg-indigo-500 border border-indigo-600 rounded-lg hover:bg-indigo-600 transition shadow-sm">
                                    <i class="fas fa-undo-alt"></i> Revert to EO
                                </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="px-6 py-14 text-center">
                            <div class="flex flex-col items-center justify-center space-y-3">
                                <div class="w-14 h-14 flex items-center justify-center rounded-full bg-amber-50 border border-amber-100">
                                    <i class="fas fa-search text-amber-300 text-xl"></i>
                                </div>
                                <span class="font-medium text-sm text-gray-400">No approved members found matching the search criteria.</span>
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
        @endif

    </div>{{-- /Main Card --}}

    {{-- ── Reject Confirmation Modal ────────────────────────────────────────── --}}
    <div wire:ignore.self x-data="{ showRejectModal: false, memberIdToReject: null, familyIdToReject: null, lgdDistCodeToReject: null, localRemarks: '', isSubmitting: false }"
        x-show="showRejectModal" x-cloak
        @open-reject-modal.window="showRejectModal = true; memberIdToReject = $event.detail.memberId; familyIdToReject = $event.detail.familyId; lgdDistCodeToReject = $event.detail.lgdDistCode; localRemarks = '';"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm">
        <div class="relative w-full max-w-md mx-4" @click.away="if(!isSubmitting) showRejectModal = false">
            <div class="bg-white dark:bg-gray-800 rounded-3xl shadow-2xl overflow-hidden border border-rose-100">
                {{-- Modal Header --}}
                <div class="flex items-center justify-between p-5 border-b border-rose-100 dark:border-gray-700"
                    style="background: linear-gradient(135deg, #be123c 0%, #e11d48 100%);">
                    <h3 class="text-base font-black text-white flex items-center gap-2">
                        <i class="fas fa-exclamation-triangle opacity-80"></i>
                        Confirm Rejection
                    </h3>
                    <button type="button" @click="showRejectModal = false" :disabled="isSubmitting"
                        class="p-1.5 text-white/70 hover:text-white rounded-full transition disabled:opacity-50">
                        <i class="fas fa-times text-base"></i>
                    </button>
                </div>
                {{-- Modal Body --}}
                <div class="p-6 space-y-4">
                    <p class="text-sm text-gray-700 dark:text-gray-300">
                        Are you sure you want to <strong class="text-rose-700">Reject</strong> this approved family member?
                    </p>
                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-wider">
                        Remarks <span class="text-rose-600">*</span>
                    </label>
                    <textarea x-model="localRemarks" rows="3"
                        class="w-full text-sm px-4 py-3 rounded-xl border border-gray-300 dark:border-gray-600 focus:ring-2 focus:ring-rose-500/50 focus:border-rose-500 bg-gray-50 dark:bg-gray-800/50 dark:text-gray-200 transition-all placeholder-gray-400"
                        placeholder="Enter mandatory remarks for rejection..."></textarea>
                    @error('remarks') <span class="text-xs text-rose-600 font-semibold">{{ $message }}</span> @enderror
                </div>
                {{-- Modal Footer --}}
                <div class="flex items-center justify-end px-5 py-4 border-t border-gray-100 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-800 gap-2">
                    <button type="button" @click="showRejectModal = false" :disabled="isSubmitting"
                        class="px-5 py-2 text-xs font-semibold text-gray-600 bg-white border border-gray-300 rounded-xl hover:bg-gray-50 transition disabled:opacity-50">
                        Cancel
                    </button>
                    <button type="button"
                        @click="isSubmitting = true; $wire.call('rejectMember', memberIdToReject, familyIdToReject, lgdDistCodeToReject, localRemarks).then((result) => { isSubmitting = false; if (result) { showRejectModal = false; } })"
                        :disabled="isSubmitting"
                        class="px-6 py-2 text-xs font-bold text-white rounded-xl shadow-md transition flex items-center gap-2 disabled:opacity-75 disabled:cursor-not-allowed"
                        style="background: linear-gradient(135deg, #e11d48, #be123c);">
                        <i class="fas fa-times-circle"></i> Confirm Reject
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- ── Revert to Enquiry Officer Confirmation Modal ───────────────────────── --}}
    <div wire:ignore.self x-data="{ showRevertModal: false, familyIdToRevert: null, lgdDistCodeToRevert: null, appIdToRevert: null, localRevertRemarks: '', isReverting: false }"
        x-show="showRevertModal" x-cloak
        @open-revert-modal.window="showRevertModal = true; familyIdToRevert = $event.detail.familyId; lgdDistCodeToRevert = $event.detail.lgdDistCode; appIdToRevert = $event.detail.appId; localRevertRemarks = '';"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm">
        <div class="relative w-full max-w-md mx-4" @click.away="if(!isReverting) showRevertModal = false">
            <div class="bg-white dark:bg-gray-800 rounded-3xl shadow-2xl overflow-hidden border border-indigo-100">
                {{-- Modal Header --}}
                <div class="flex items-center justify-between p-5 border-b border-indigo-100 dark:border-gray-700"
                    style="background: linear-gradient(135deg, #3730a3 0%, #4f46e5 100%);">
                    <h3 class="text-base font-black text-white flex items-center gap-2">
                        <i class="fas fa-undo-alt opacity-80"></i>
                        Revert to Enquiry Officer
                    </h3>
                    <button type="button" @click="showRevertModal = false" :disabled="isReverting"
                        class="p-1.5 text-white/70 hover:text-white rounded-full transition disabled:opacity-50">
                        <i class="fas fa-times text-base"></i>
                    </button>
                </div>
                {{-- Modal Body --}}
                <div class="p-6 space-y-4">
                    <div class="flex items-start gap-3 p-3 bg-indigo-50 dark:bg-indigo-900/20 rounded-xl border border-indigo-100 dark:border-indigo-800">
                        <i class="fas fa-info-circle text-indigo-500 mt-0.5"></i>
                        <p class="text-sm text-gray-700 dark:text-gray-300">
                            This will revert the <strong class="text-indigo-700 dark:text-indigo-400">entire application</strong>
                            <span x-text="appIdToRevert ? '(' + appIdToRevert + ')' : ''" class="font-mono text-indigo-600"></span>
                            back to the <strong class="text-indigo-700 dark:text-indigo-400">Enquiry Officer</strong> for re-processing.
                        </p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1">
                            Remarks <span class="text-rose-600">*</span>
                        </label>
                        <textarea x-model="localRevertRemarks" rows="3"
                            class="w-full text-sm px-4 py-3 rounded-xl border border-gray-300 dark:border-gray-600 focus:ring-2 focus:ring-indigo-500/50 focus:border-indigo-500 bg-gray-50 dark:bg-gray-800/50 dark:text-gray-200 transition-all placeholder-gray-400"
                            placeholder="Enter reason for reverting to Enquiry Officer..."></textarea>
                        @error('revert_remarks') <span class="text-xs text-rose-600 font-semibold">{{ $message }}</span> @enderror
                    </div>
                </div>
                {{-- Modal Footer --}}
                <div class="flex items-center justify-end px-5 py-4 border-t border-gray-100 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-800 gap-2">
                    <button type="button" @click="showRevertModal = false" :disabled="isReverting"
                        class="px-5 py-2 text-xs font-semibold text-gray-600 bg-white border border-gray-300 rounded-xl hover:bg-gray-50 transition disabled:opacity-50">
                        Cancel
                    </button>
                    <button type="button"
                        @click="isReverting = true; $wire.call('revertToEnquiryOfficer', familyIdToRevert, lgdDistCodeToRevert, localRevertRemarks).then((result) => { isReverting = false; if (result) { showRevertModal = false; } })"
                        :disabled="isReverting"
                        class="px-6 py-2 text-xs font-bold text-white rounded-xl shadow-md transition flex items-center gap-2 disabled:opacity-75 disabled:cursor-not-allowed"
                        style="background: linear-gradient(135deg, #4f46e5, #3730a3);">
                        <span x-show="!isReverting"><i class="fas fa-undo-alt"></i> Confirm Revert</span>
                        <span x-show="isReverting"><i class="fas fa-spinner fa-spin"></i> Reverting...</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- ── Hold Up Single Confirmation Modal ────────────────────────────────────── --}}
    <div wire:ignore.self x-data="{ showHoldUpModal: false, memberIdToHold: null, familyIdToHold: null, lgdDistCodeToHold: null, memberName: '', localRemarks: '', isSubmitting: false }"
        x-show="showHoldUpModal" x-cloak
        @open-holdup-modal.window="showHoldUpModal = true; memberIdToHold = $event.detail.memberId; familyIdToHold = $event.detail.familyId; lgdDistCodeToHold = $event.detail.lgdDistCode; memberName = $event.detail.memberName || ''; localRemarks = '';"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm">
        <div class="relative w-full max-w-md mx-4" @click.away="if(!isSubmitting) showHoldUpModal = false">
            <div class="bg-white dark:bg-gray-800 rounded-3xl shadow-2xl overflow-hidden border border-amber-100">
                {{-- Modal Header --}}
                <div class="flex items-center justify-between p-5 border-b border-amber-100 dark:border-gray-700"
                    style="background: linear-gradient(135deg, #d97706 0%, #f59e0b 100%);">
                    <h3 class="text-base font-black text-white flex items-center gap-2">
                        <i class="fas fa-pause-circle opacity-90"></i>
                        Confirm Hold Up
                    </h3>
                    <button type="button" @click="showHoldUpModal = false" :disabled="isSubmitting"
                        class="p-1.5 text-white/70 hover:text-white rounded-full transition disabled:opacity-50">
                        <i class="fas fa-times text-base"></i>
                    </button>
                </div>
                {{-- Modal Body --}}
                <div class="p-6 space-y-4">
                    <p class="text-sm text-gray-700 dark:text-gray-300">
                        Are you sure you want to put <strong class="text-amber-700 dark:text-amber-400" x-text="memberName || 'this member'"></strong> on <strong class="text-amber-700">Hold Up</strong>?
                    </p>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1">
                            Remarks <span class="text-rose-600">*</span>
                        </label>
                        <textarea x-model="localRemarks" rows="3"
                            class="w-full text-sm px-4 py-3 rounded-xl border border-gray-300 dark:border-gray-600 focus:ring-2 focus:ring-amber-500/50 focus:border-amber-500 bg-gray-50 dark:bg-gray-800/50 dark:text-gray-200 transition-all placeholder-gray-400"
                            placeholder="Enter mandatory remarks for holding up beneficiary..."></textarea>
                        @error('holdup_remarks') <span class="text-xs text-rose-600 font-semibold mt-1 block">{{ $message }}</span> @enderror
                    </div>
                </div>
                {{-- Modal Footer --}}
                <div class="flex items-center justify-end px-5 py-4 border-t border-gray-100 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-800 gap-2">
                    <button type="button" @click="showHoldUpModal = false" :disabled="isSubmitting"
                        class="px-5 py-2 text-xs font-semibold text-gray-600 bg-white border border-gray-300 rounded-xl hover:bg-gray-50 transition disabled:opacity-50">
                        Cancel
                    </button>
                    <button type="button"
                        @click="isSubmitting = true; $wire.call('holdUpMember', memberIdToHold, familyIdToHold, lgdDistCodeToHold, localRemarks).then((result) => { isSubmitting = false; if (result) { showHoldUpModal = false; } })"
                        :disabled="isSubmitting"
                        class="px-6 py-2 text-xs font-bold text-white rounded-xl shadow-md transition flex items-center gap-2 disabled:opacity-75 disabled:cursor-not-allowed"
                        style="background: linear-gradient(135deg, #f59e0b, #d97706);">
                        <span x-show="!isSubmitting"><i class="fas fa-pause-circle"></i> Confirm Hold Up</span>
                        <span x-show="isSubmitting"><i class="fas fa-spinner fa-spin"></i> Processing...</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- ── Hold Up Bulk Confirmation Modal ──────────────────────────────────────── --}}
    <div wire:ignore.self x-data="{ showBulkHoldUpModal: false, bulkRemarks: '', isSubmitting: false }"
        x-show="showBulkHoldUpModal" x-cloak
        @open-bulk-holdup-modal.window="showBulkHoldUpModal = true; bulkRemarks = '';"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm">
        <div class="relative w-full max-w-md mx-4" @click.away="if(!isSubmitting) showBulkHoldUpModal = false">
            <div class="bg-white dark:bg-gray-800 rounded-3xl shadow-2xl overflow-hidden border border-amber-100">
                {{-- Modal Header --}}
                <div class="flex items-center justify-between p-5 border-b border-amber-100 dark:border-gray-700"
                    style="background: linear-gradient(135deg, #b45309 0%, #d97706 100%);">
                    <h3 class="text-base font-black text-white flex items-center gap-2">
                        <i class="fas fa-pause-circle opacity-90"></i>
                        Confirm Bulk Hold Up
                    </h3>
                    <button type="button" @click="showBulkHoldUpModal = false" :disabled="isSubmitting"
                        class="p-1.5 text-white/70 hover:text-white rounded-full transition disabled:opacity-50">
                        <i class="fas fa-times text-base"></i>
                    </button>
                </div>
                {{-- Modal Body --}}
                <div class="p-6 space-y-4">
                    <div class="p-3 bg-amber-50 dark:bg-amber-900/20 rounded-xl border border-amber-200 dark:border-amber-800 text-sm text-amber-900 dark:text-amber-200">
                        Are you sure you want to put <strong class="text-amber-700 dark:text-amber-300 font-extrabold">{{ count($selectedMembers) }}</strong> selected beneficiary(ies) on <strong class="text-amber-700 font-extrabold">Hold Up</strong>?
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1">
                            Remarks <span class="text-rose-600">*</span>
                        </label>
                        <textarea x-model="bulkRemarks" rows="3"
                            class="w-full text-sm px-4 py-3 rounded-xl border border-gray-300 dark:border-gray-600 focus:ring-2 focus:ring-amber-500/50 focus:border-amber-500 bg-gray-50 dark:bg-gray-800/50 dark:text-gray-200 transition-all placeholder-gray-400"
                            placeholder="Enter mandatory remarks for holding up selected beneficiaries..."></textarea>
                        @error('holdup_remarks') <span class="text-xs text-rose-600 font-semibold mt-1 block">{{ $message }}</span> @enderror
                    </div>
                </div>
                {{-- Modal Footer --}}
                <div class="flex items-center justify-end px-5 py-4 border-t border-gray-100 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-800 gap-2">
                    <button type="button" @click="showBulkHoldUpModal = false" :disabled="isSubmitting"
                        class="px-5 py-2 text-xs font-semibold text-gray-600 bg-white border border-gray-300 rounded-xl hover:bg-gray-50 transition disabled:opacity-50">
                        Cancel
                    </button>
                    <button type="button"
                        @click="isSubmitting = true; $wire.call('holdUpSelected', bulkRemarks).then((result) => { isSubmitting = false; if (result) { showBulkHoldUpModal = false; } })"
                        :disabled="isSubmitting"
                        class="px-6 py-2 text-xs font-bold text-white rounded-xl shadow-md transition flex items-center gap-2 disabled:opacity-75 disabled:cursor-not-allowed"
                        style="background: linear-gradient(135deg, #d97706, #b45309);">
                        <span x-show="!isSubmitting"><i class="fas fa-pause-circle"></i> Confirm Bulk Hold Up</span>
                        <span x-show="isSubmitting"><i class="fas fa-spinner fa-spin"></i> Processing...</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

</div>
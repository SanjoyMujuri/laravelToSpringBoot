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
            'ApplicationModule' => 'Recomend For Rejection'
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
                    <i class="fas fa-user-times opacity-80"></i>
                    Recommend for Rejection
                </h2>
                <p class="text-orange-100 text-xs mt-0.5">
                    Search and recommend rejection for already approved beneficiaries.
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
            <form wire:submit.prevent="search" class="flex flex-col md:flex-row gap-4 items-end">
                <div class="w-full md:w-1/3">
                    <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 uppercase tracking-wide mb-1">Search By</label>
                    <select wire:model.live="searchType"
                        class="w-full text-sm p-3 border border-amber-200 rounded-xl focus:ring-2 focus:ring-orange-400 focus:border-orange-400 bg-white dark:bg-gray-700 dark:border-gray-600 dark:text-white shadow-sm transition-all">
                        <option value="aadhaar">Aadhaar Number</option>
                        <option value="mobile">Mobile Number</option>
                        <option value="app_id">Application ID</option>
                        <option value="epic_no">EPIC No</option>
                        {{-- <option value="member_id">Member ID</option> --}}
                    </select>
                </div>
                <div class="w-full md:w-1/2">
                    <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 uppercase tracking-wide mb-1">
                        Search Value <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" wire:model="searchValue"
                        @if($searchType==='aadhaar') maxlength="12" @elseif($searchType==='mobile') maxlength="10" @elseif($searchType==='app_id') maxlength="12" @endif
                        class="w-full text-sm p-3 border border-amber-200 rounded-xl focus:ring-2 focus:ring-orange-400 focus:border-orange-400 bg-white dark:bg-gray-700 dark:border-gray-600 dark:text-white shadow-sm transition-all"
                        placeholder="Enter {{ $searchType === 'aadhaar' ? '12-digit Aadhaar Number' : ($searchType === 'mobile' ? '10-digit Mobile Number' : ($searchType === 'app_id' ? '12-character Application ID' : ($searchType === 'epic_no' ? 'EPIC No' : 'Member ID'))) }}"
>
                    @error('search_value') <span class="text-xs font-bold text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div class="w-full md:w-auto flex-shrink-0 flex gap-2">
                    <button type="submit" wire:loading.attr="disabled"
                        class="w-full md:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 text-sm font-bold text-white rounded-xl shadow-md transition-all duration-200 hover:scale-[1.02] focus:outline-none focus:ring-2 focus:ring-orange-400 focus:ring-offset-2 disabled:opacity-75 disabled:cursor-not-allowed"
                        style="background: linear-gradient(135deg, #ea580c, #c2410c);">
                        <span wire:loading.remove wire:target="search"><i class="fas fa-search"></i> Search</span>
                        <span wire:loading wire:target="search"><i class="fas fa-spinner fa-spin"></i> Searching...</span>
                    </button>
                    <button type="button" wire:click="resetSearch" wire:loading.attr="disabled"
                        class="w-full md:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 text-sm font-bold text-gray-600 bg-white border border-gray-300 rounded-xl hover:bg-gray-50 hover:border-gray-400 transition-all shadow-sm disabled:opacity-75">
                        <i class="fas fa-undo text-gray-500"></i> Reset
                    </button>
                </div>
            </form>
        </div>

        {{-- Loading State --}}
        <div wire:loading.delay wire:target="search" class="px-6 py-3 border-b border-amber-100 dark:border-gray-700 bg-amber-50/20">
            <div class="inline-flex items-center gap-2 text-sm font-semibold text-orange-700 dark:text-orange-300">
                <i class="fas fa-spinner fa-spin text-orange-500"></i> Loading data...
            </div>
        </div>

        {{-- Data Table --}}
        @if ($hasSearched)
        <div class="overflow-x-auto w-full">
            <table class="w-full text-sm text-left text-gray-600 dark:text-gray-300">
                <thead>
                    <tr style="background: linear-gradient(90deg, #9a3412 0%, #c2410c 100%);"
                        class="text-xs text-white uppercase">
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
                    @forelse ($members as $res)
                    <tr wire:key="member-row-{{ $res->member_id }}" class="hover:bg-amber-50/40 dark:hover:bg-amber-950/10 transition-colors duration-150">
                        <td class="px-6 py-4 font-mono font-bold text-orange-700 dark:text-orange-400 whitespace-nowrap">
                            {{ $res->full_app_id }}
                        </td>
                        <td class="px-6 py-4 font-semibold text-gray-900 dark:text-gray-100 whitespace-nowrap">
                            {{ $res->member_name }}
                        </td>
                        <td class="px-6 py-4 text-gray-600 dark:text-gray-300 whitespace-nowrap">
                            {{ $res->mobile_no ?? '—' }}
                        </td>
                        <td class="px-6 py-4 font-mono text-gray-600 dark:text-gray-300 whitespace-nowrap">
                            {{ $res->masked_aadhaar }}
                        </td>
                        <td class="px-6 py-4 font-mono text-gray-600 dark:text-gray-300 whitespace-nowrap">
                            {{ $res->epic_no ?? '—' }}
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
                                    @click="$dispatch('open-reject-modal', { memberId: '{{ $res->member_id }}', familyId: '{{ $res->family_id }}' })"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-white bg-rose-500 border border-rose-600 rounded-lg hover:bg-rose-600 transition shadow-sm">
                                    <i class="fas fa-times-circle"></i> Recomend For Rejection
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

    {{-- ── Recommend for Rejection Modal ───────────────────────────────────── --}}
    <div wire:ignore x-data="{ showRejectModal: false, memberIdToReject: null, familyIdToReject: null, isSubmitting: false, localRemarks: '' }"
        x-show="showRejectModal" x-cloak
        @open-reject-modal.window="showRejectModal = true; memberIdToReject = $event.detail.memberId; familyIdToReject = $event.detail.familyId; localRemarks = '';"
        x-on:close-reject-modal.window="showRejectModal = false; isSubmitting = false"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm">
        <div class="relative w-full max-w-md mx-4" @click.away="if(!isSubmitting) showRejectModal = false">
            <div class="bg-white dark:bg-gray-800 rounded-3xl shadow-2xl overflow-hidden border border-rose-100">
                {{-- Modal Header --}}
                <div class="flex items-center justify-between p-5 border-b border-rose-100 dark:border-gray-700"
                    style="background: linear-gradient(135deg, #be123c 0%, #e11d48 100%);">
                    <h3 class="text-base font-black text-white flex items-center gap-2">
                        <i class="fas fa-exclamation-triangle opacity-80"></i>
                        Confirm Recommendation
                    </h3>
                    <button type="button" @click="showRejectModal = false" :disabled="isSubmitting"
                        class="p-1.5 text-white/70 hover:text-white rounded-full transition disabled:opacity-50">
                        <i class="fas fa-times text-base"></i>
                    </button>
                </div>
                {{-- Modal Body --}}
                <div class="p-6 space-y-4">
                    <p class="text-sm text-gray-700 dark:text-gray-300">
                        Are you sure you want to <strong class="text-rose-700">Recommend for Rejection</strong> this approved member?
                    </p>

                    {{-- Remarks Field --}}
                    <div class="space-y-1">
                        <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-wider">
                            Remarks <span class="text-rose-600">*</span>
                        </label>
                        <textarea x-model="localRemarks" rows="3"
                            class="w-full text-sm px-4 py-3 rounded-xl border border-gray-300 dark:border-gray-600 focus:ring-2 focus:ring-rose-500/50 focus:border-rose-500 bg-gray-50 dark:bg-gray-800/50 dark:text-gray-200 transition-all placeholder-gray-400"
                            placeholder="Enter mandatory remarks for recommending rejection..."></textarea>
                        @error('remarks') <span class="text-xs text-rose-600 font-semibold">{{ $message }}</span> @enderror
                    </div>
                </div>
                {{-- Modal Footer --}}
                <div class="flex items-center justify-end px-5 py-4 border-t border-gray-100 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-800 gap-2">
                    <button type="button" @click="showRejectModal = false" :disabled="isSubmitting"
                        class="px-5 py-2 text-xs font-semibold text-gray-600 bg-white border border-gray-300 rounded-xl hover:bg-gray-50 transition disabled:opacity-50">
                        Cancel
                    </button>
                    <button type="button"
                        @click="isSubmitting = true; $wire.call('recommendForReject', memberIdToReject, familyIdToReject, localRemarks).then(() => { isSubmitting = false; showRejectModal = false; localRemarks = ''; })"
                        :disabled="isSubmitting"
                        class="px-6 py-2 text-xs font-bold text-white rounded-xl shadow-md transition flex items-center gap-2 disabled:opacity-75 disabled:cursor-not-allowed"
                        style="background: linear-gradient(135deg, #e11d48, #be123c);">
                        <i class="fas fa-times-circle"></i> Confirm Rejection
                    </button>
                </div>
            </div>
        </div>
    </div>

</div>
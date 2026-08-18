<div
    x-data="{ modalOpen: @entangle('isOpen'), confirmOpen: @entangle('showConfirmationModal'), mismatchData: @entangle('mismatches'), memberAadhaarNum: @entangle('memberAadhaar') }">
    <template x-teleport="body">
        <div x-show="modalOpen && !confirmOpen"
            class="fixed inset-0 z-[999999] overflow-y-auto bg-black/75 backdrop-blur-md flex items-center justify-center p-4"
            x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100" x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95">

            <div
                class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl w-full max-w-md overflow-hidden border border-violet-100 dark:border-gray-700">

                {{-- Modal Header --}}
                <div
                    class="flex items-center justify-between px-5 py-3.5 bg-gradient-to-r from-violet-600 to-indigo-600 text-white">
                    <div class="flex items-center gap-2 font-bold text-sm">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                        <span>Edit Member: <span class="font-extrabold text-amber-300">{{ $memberName }}</span></span>
                    </div>
                    <button type="button" wire:click="closeModal"
                        class="p-1 rounded-lg hover:bg-white/20 text-white transition-colors cursor-pointer">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                @if($errorMsg)
                    <div class="p-3 bg-red-50 text-red-700 text-xs font-semibold border-b border-red-100">
                        {{ $errorMsg }}
                    </div>
                @endif

                {{-- Modal Form Body --}}
                <form wire:submit.prevent="stageEdit" x-data="{
                            gender: @entangle('gender'),
                            dob: @entangle('date_of_birth'),
                            applying: @entangle('applying_for_annapurna_bhandar'),
                            get isEligible() {
                                if (this.gender !== 'F') return false;
                                if (!this.dob) return false;
                                let birth = new Date(this.dob);
                                if (isNaN(birth.getTime())) return false;
                                let today = new Date();
                                let age = today.getFullYear() - birth.getFullYear();
                                let m = today.getMonth() - birth.getMonth();
                                if (m < 0 || (m === 0 && today.getDate() < birth.getDate())) {
                                    age--;
                                }
                                return (age >= 25 && age <= 60);
                            },
                            init() {
                                this.$watch('gender', val => { if (!this.isEligible) this.applying = '0'; });
                                this.$watch('dob', val => { if (!this.isEligible) this.applying = '0'; });
                            }
                        }" class="p-5 space-y-4">

                    {{-- 1. Gender Field --}}
                    <div>
                        <label
                            class="block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300 mb-1">
                            Gender <span class="text-red-500">*</span>
                        </label>
                        <select x-model="gender" wire:model="gender"
                            class="w-full text-xs font-semibold rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white focus:ring-violet-500 focus:border-violet-500 shadow-sm py-2 cursor-pointer">
                            @foreach(config('constants.gender') as $key => $value)
                                <option value="{{ $key }}">{{ $value }}</option>
                            @endforeach
                        </select>
                        @error('gender') <span
                        class="text-[11px] text-red-500 font-semibold mt-0.5 block">{{ $message }}</span> @enderror
                    </div>

                    {{-- 2. DOB Field --}}
                    <div>
                        <label
                            class="block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300 mb-1">
                            Date of Birth (DOB) <span class="text-red-500">*</span>
                        </label>
                        <input type="date" x-model="dob" wire:model="date_of_birth"
                            class="w-full text-xs font-semibold rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white focus:ring-violet-500 focus:border-violet-500 shadow-sm py-2">
                        @error('date_of_birth') <span
                        class="text-[11px] text-red-500 font-semibold mt-0.5 block">{{ $message }}</span> @enderror
                    </div>

                    {{-- 3. Applying for Annapurna Yojana --}}
                    <div>
                        <label
                            class="block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300 mb-1">
                            Applying for Annapurna Yojana <span class="text-red-500">*</span>
                        </label>
                        <select x-model="applying" wire:model="applying_for_annapurna_bhandar" :disabled="!isEligible"
                            class="w-full text-xs font-semibold rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white focus:ring-violet-500 focus:border-violet-500 shadow-sm py-2 disabled:bg-gray-100 dark:disabled:bg-gray-800 disabled:text-gray-400 disabled:cursor-not-allowed cursor-pointer">
                            <option value="1">Yes (Applying)</option>
                            <option value="0">No (Not Applying)</option>
                        </select>
                        <template x-if="!isEligible">
                            <p
                                class="text-[11px] text-amber-700 dark:text-amber-400 font-medium mt-1 flex items-start gap-1.5 bg-amber-50 dark:bg-amber-950/40 p-2 rounded-lg border border-amber-200/60 dark:border-amber-800">
                                <svg class="w-4 h-4 text-amber-600 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span
                                    x-text="gender !== 'F' ? 'Only female applicants can apply for Annapurna Yojona. Status is locked to No.' : 'Only females aged between 25 and 60 years are eligible to apply for Annapurna Yojona. Status is locked to No.'"></span>
                            </p>
                        </template>
                        @error('applying_for_annapurna_bhandar') <span
                        class="text-[11px] text-red-500 font-semibold mt-0.5 block">{{ $message }}</span> @enderror
                    </div>

                    {{-- 4. Remarks Field --}}
                    <div>
                        <label
                            class="block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300 mb-1">
                            Remarks / Reasons for Edit <span class="text-red-500">*</span>
                        </label>
                        <textarea wire:model="remarks" rows="2" placeholder="Enter reason for editing member details..."
                            class="w-full text-xs font-semibold rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white focus:ring-violet-500 focus:border-violet-500 shadow-sm py-2 px-3 resize-none"></textarea>
                        @error('remarks') <span
                        class="text-[11px] text-red-500 font-semibold mt-0.5 block">{{ $message }}</span> @enderror
                    </div>

                    {{-- Tab Location Notification --}}
                    @if(in_array($nextLevelRoleId, [13, 15]))
                        <div
                            class="p-3 bg-blue-50 dark:bg-blue-950/40 rounded-xl border border-blue-200 dark:border-blue-800 text-[11px] text-blue-800 dark:text-blue-200 font-semibold flex items-start gap-1.5 leading-relaxed">
                            <svg class="w-4 h-4 text-blue-600 dark:text-blue-400 flex-shrink-0 mt-0.5" fill="none"
                                viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>Note: This member can be found in the "All" tab.</span>
                        </div>
                    @elseif($nextLevelRoleId === 18)
                        <div
                            class="p-3 bg-emerald-50 dark:bg-emerald-950/40 rounded-xl border border-emerald-200 dark:border-emerald-800 text-[11px] text-emerald-800 dark:text-emerald-200 font-semibold flex items-start gap-1.5 leading-relaxed">
                            <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400 flex-shrink-0 mt-0.5" fill="none"
                                viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>Note: This member can be found in the "Accept" tab.</span>
                        </div>
                    @endif

                    {{-- Action Footer --}}
                    <div
                        class="flex items-center justify-between gap-3 pt-3 border-t border-gray-100 dark:border-gray-700">
                        <button type="button" wire:click="closeModal"
                            class="px-4 py-2 rounded-xl text-xs font-bold text-gray-600 dark:text-gray-300 bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 transition-colors cursor-pointer">
                            Cancel
                        </button>
                        <button type="submit" wire:loading.attr="disabled"
                            class="px-5 py-2.5 rounded-xl text-xs font-black uppercase tracking-wider text-white bg-gradient-to-r from-violet-600 to-indigo-600 hover:from-violet-700 hover:to-indigo-700 shadow-md hover:shadow-lg transition-all flex items-center gap-1.5 cursor-pointer">
                            <span wire:loading.remove wire:target="stageEdit" class="flex items-center gap-1.5">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                        d="M5 13l4 4L19 7" />
                                </svg>
                                Save & Stage
                            </span>
                            <span wire:loading wire:target="stageEdit" class="flex items-center gap-1.5">
                                <svg class="animate-spin w-4 h-4 text-white" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                        stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor"
                                        d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                                    </path>
                                </svg>
                                Saving & Staging…
                            </span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </template>

    {{-- ══ AADHAAR eKYC MISMATCH CONFIRMATION MODAL ════════════════════════ --}}
    <template x-teleport="body">
        <div x-show="confirmOpen"
            class="fixed inset-0 z-[9999999] overflow-y-auto bg-black/80 backdrop-blur-md flex items-center justify-center p-4"
            x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100" x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95">

            <div
                class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl w-full max-w-lg overflow-hidden border border-amber-300 dark:border-amber-700">

                {{-- Warning Header --}}
                <div
                    class="flex items-center gap-3 px-5 py-4 bg-gradient-to-r from-amber-500 via-orange-500 to-red-500 text-white font-bold">
                    <svg class="w-6 h-6 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <div>
                        <h3 class="text-sm font-black tracking-wide uppercase">Aadhaar eKYC Data Mismatch Detected</h3>
                        <p class="text-xs text-amber-100 font-normal">Please review the differences with official eKYC
                            records before proceeding.</p>
                    </div>
                </div>

                {{-- Body --}}
                <div class="p-5 space-y-4">
                    <div
                        class="p-3 bg-amber-50 dark:bg-amber-950/40 rounded-xl border border-amber-200 dark:border-amber-800 text-xs text-amber-900 dark:text-amber-200 leading-relaxed">
                        The entered member details do not match the eKYC data found in Aadhaar for <strong
                            class="font-mono">XXXX–XXXX–<span
                                x-text="memberAadhaarNum ? memberAadhaarNum.slice(-4) : '—'"></span></strong>.
                    </div>

                    {{-- Comparison Table --}}
                    <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-700 shadow-2xs">
                        <table class="min-w-full text-xs text-left">
                            <thead
                                class="bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-200 font-bold uppercase tracking-wider text-[10px]">
                                <tr>
                                    <th class="py-2.5 px-3.5">Field</th>
                                    <th
                                        class="py-2.5 px-3.5 bg-amber-100/60 dark:bg-amber-900/40 text-amber-900 dark:text-amber-200">
                                        Aadhaar eKYC Record</th>
                                    <th
                                        class="py-2.5 px-3.5 bg-rose-100/60 dark:bg-rose-950/40 text-rose-900 dark:text-rose-200">
                                        Your Entered Value</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-700 font-medium">
                                <template x-for="(diff, key) in mismatchData" :key="key">
                                    <tr class="bg-rose-50/40 dark:bg-rose-950/20">
                                        <td class="py-2.5 px-3.5 font-bold text-gray-900 dark:text-gray-100"
                                            x-text="diff.label"></td>
                                        <td class="py-2.5 px-3.5 font-bold text-amber-800 dark:text-amber-300"
                                            x-text="diff.aadhaar"></td>
                                        <td class="py-2.5 px-3.5 font-bold text-rose-600 dark:text-rose-400"
                                            x-text="diff.entered"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    <div
                        class="p-3 bg-gray-50 dark:bg-gray-700/40 rounded-xl text-xs font-semibold text-gray-800 dark:text-gray-200">
                        Are you sure you want to confirm and proceed with these entered values?
                    </div>
                </div>

                {{-- Footer --}}
                <div
                    class="flex items-center justify-end gap-3 px-5 py-3.5 bg-gray-50 dark:bg-gray-800/80 border-t border-gray-100 dark:border-gray-700">
                    <button type="button" wire:click="cancelConfirmation"
                        class="px-4 py-2 rounded-xl text-xs font-bold text-gray-700 dark:text-gray-300 bg-gray-200 hover:bg-gray-300 dark:bg-gray-700 dark:hover:bg-gray-600 transition cursor-pointer">
                        Go Back & Edit
                    </button>
                    <button type="button" wire:click="confirmAndProceed" wire:loading.attr="disabled"
                        class="px-5 py-2 rounded-xl text-xs font-black uppercase tracking-wider text-white bg-gradient-to-r from-amber-600 to-red-600 hover:from-amber-700 hover:to-red-700 shadow-md transition flex items-center gap-1.5 cursor-pointer disabled:opacity-75">
                        <svg wire:loading.remove.delay.none wire:target="confirmAndProceed" class="w-4 h-4" fill="none"
                            viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                d="M5 13l4 4L19 7" />
                        </svg>
                        <svg wire:loading.delay.none wire:target="confirmAndProceed"
                            class="animate-spin w-4 h-4 text-white" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4">
                            </circle>
                            <path class="opacity-75" fill="currentColor"
                                d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                            </path>
                        </svg>
                        Yes, Confirm & Proceed
                    </button>
                </div>

            </div>
        </div>
    </template>
</div>
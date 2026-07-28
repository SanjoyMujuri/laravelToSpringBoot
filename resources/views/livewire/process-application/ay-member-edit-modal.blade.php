<div x-data="{ modalOpen: @entangle('isOpen') }">
    @if($isOpen)
        <template x-teleport="body">
            <div x-show="modalOpen"
                class="fixed inset-0 z-[999999] overflow-y-auto bg-black/75 backdrop-blur-md flex items-center justify-center p-4"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95">
                
                <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl w-full max-w-md overflow-hidden border border-violet-100 dark:border-gray-700">
                    
                    {{-- Modal Header --}}
                    <div class="flex items-center justify-between px-5 py-3.5 bg-gradient-to-r from-violet-600 to-indigo-600 text-white">
                        <div class="flex items-center gap-2 font-bold text-sm">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            <span>Edit Member: <span class="font-extrabold text-amber-300">{{ $memberName }}</span></span>
                        </div>
                        <button type="button" wire:click="closeModal" class="p-1 rounded-lg hover:bg-white/20 text-white transition-colors cursor-pointer">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>

                    @if($errorMsg)
                        <div class="p-3 bg-red-50 text-red-700 text-xs font-semibold border-b border-red-100">
                            {{ $errorMsg }}
                        </div>
                    @endif

                    {{-- Modal Form Body --}}
                    <form wire:submit.prevent="stageEdit" class="p-5 space-y-4">
                        
                        {{-- 1. Gender Field --}}
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300 mb-1">
                                1. Gender <span class="text-red-500">*</span>
                            </label>
                            <select wire:model="gender"
                                class="w-full text-xs font-semibold rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white focus:ring-violet-500 focus:border-violet-500 shadow-sm py-2">
                                <option value="F">Female</option>
                                <option value="M">Male</option>
                                <option value="Others">Others</option>
                            </select>
                            @error('gender') <span class="text-[11px] text-red-500 font-semibold mt-0.5 block">{{ $message }}</span> @enderror
                        </div>

                        {{-- 2. DOB Field --}}
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300 mb-1">
                                2. Date of Birth (DOB) <span class="text-red-500">*</span>
                            </label>
                            <input type="date" wire:model="date_of_birth"
                                class="w-full text-xs font-semibold rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white focus:ring-violet-500 focus:border-violet-500 shadow-sm py-2">
                            @error('date_of_birth') <span class="text-[11px] text-red-500 font-semibold mt-0.5 block">{{ $message }}</span> @enderror
                        </div>

                        {{-- 3. Applying for Annapurna Bhandar --}}
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300 mb-1">
                                3. Applying for Annapurna Bhandar <span class="text-red-500">*</span>
                            </label>
                            <select wire:model="applying_for_annapurna_bhandar"
                                class="w-full text-xs font-semibold rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white focus:ring-violet-500 focus:border-violet-500 shadow-sm py-2">
                                <option value="1">Yes (Applying)</option>
                                <option value="0">No (Not Applying)</option>
                            </select>
                            @error('applying_for_annapurna_bhandar') <span class="text-[11px] text-red-500 font-semibold mt-0.5 block">{{ $message }}</span> @enderror
                        </div>

                        {{-- Action Footer --}}
                        <div class="flex flex-wrap items-center justify-between gap-2.5 pt-3 border-t border-gray-100 dark:border-gray-700">
                            <button type="button" wire:click="closeModal"
                                class="px-3.5 py-2 rounded-xl text-xs font-bold text-gray-600 dark:text-gray-300 bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 transition-colors cursor-pointer">
                                Cancel
                            </button>
                            <div class="flex items-center gap-2">
                                <button type="button" wire:click="stageEdit"
                                    wire:loading.attr="disabled"
                                    class="px-3.5 py-2 rounded-xl text-xs font-bold text-violet-700 dark:text-violet-300 bg-violet-50 hover:bg-violet-100 dark:bg-violet-950/60 dark:hover:bg-violet-900 border border-violet-200 dark:border-violet-800 transition-all cursor-pointer">
                                    <span wire:loading.remove wire:target="stageEdit">Save & Stage</span>
                                    <span wire:loading wire:target="stageEdit">Staging…</span>
                                </button>
                                <button type="button" wire:click="updateNow"
                                    wire:loading.attr="disabled"
                                    class="px-5 py-2 rounded-xl text-xs font-black uppercase tracking-wider text-white bg-gradient-to-r from-violet-600 to-indigo-600 hover:from-violet-700 hover:to-indigo-700 shadow-md hover:shadow-lg transition-all flex items-center gap-1.5 cursor-pointer">
                                    <span wire:loading.remove wire:target="updateNow" class="flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                        Update Now
                                    </span>
                                    <span wire:loading wire:target="updateNow" class="flex items-center gap-1">
                                        <svg class="animate-spin w-3.5 h-3.5 text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                        Updating…
                                    </span>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </template>
    @endif
</div>

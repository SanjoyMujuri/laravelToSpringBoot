<div wire:loading.flex {{ $attributes }} class="fixed inset-0 z-[9999] bg-gray-900/40 dark:bg-gray-900/60 backdrop-blur-sm items-center justify-center transition-all">
    <div class="bg-white dark:bg-gray-800 px-8 py-6 rounded-2xl shadow-2xl flex flex-col items-center gap-4 border border-amber-100 dark:border-gray-700 transform scale-100 animate-pulse-fast">
        <div class="relative flex items-center justify-center">
            <!-- Outer spinning ring -->
            <svg class="animate-spin h-14 w-14 text-amber-500/30" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            </svg>
            <!-- Inner spinning ring -->
            <svg class="animate-spin h-14 w-14 text-amber-600 absolute top-0 left-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
        </div>
        <span class="text-sm font-bold text-gray-700 dark:text-gray-200 tracking-wide">Loading Data...</span>
    </div>
</div>

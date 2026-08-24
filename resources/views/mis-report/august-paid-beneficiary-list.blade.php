<x-layouts.app>
    <div class="w-full space-y-5">

        {{-- Page Header --}}
        <div class="shadow-md rounded-2xl px-6 py-4 flex items-center justify-between border border-white/5"
            style="background: linear-gradient(135deg, #4f46e5 0%, #4338ca 50%, #3730a3 100%);">
            <div>
                <h1 class="text-lg font-bold text-white tracking-wide">
                    August Paid Beneficiary List
                </h1>
                <p class="text-indigo-100 text-xs mt-0.5">
                    View and export August paid beneficiary records filtered by location
                </p>
            </div>
            <div class="p-2 bg-white/10 rounded-xl text-indigo-100">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>

        <livewire:mis-report.august-paid-beneficiary-list />

    </div>
</x-layouts.app>

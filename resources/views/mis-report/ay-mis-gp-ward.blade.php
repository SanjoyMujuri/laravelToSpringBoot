<x-layouts.app>
    <div class="w-full space-y-6 pb-12">

        {{-- Page Header --}}
        <div class="shadow-md rounded-2xl px-6 py-5 flex items-center justify-between border border-white/5"
            style="background: linear-gradient(135deg, #166534 0%, #15803d 50%, #22c55e 100%);">
            <div>
                <h1 class="text-xl font-black text-white tracking-wide uppercase">
                    {{ config('jblbConf.headLine') }} — GP/Ward Applications MIS Report
                </h1>
                <p class="text-green-100 text-xs mt-1">
                    Detailed count of applications & members at GP/Ward levels (Citizen vs Office Portals)
                </p>
            </div>
            <svg class="w-12 h-12 text-white opacity-25" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                    d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
            </svg>
        </div>

        {{-- MIS Report Livewire Component --}}
        <livewire:a-y-mis-gp-ward />

    </div>
</x-layouts.app>

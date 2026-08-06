<x-layouts.app>
    <div class="w-full space-y-5">

        {{-- Page Header --}}
        <div class="shadow-md rounded-2xl px-6 py-4 flex items-center justify-between border border-white/5"
            style="background: linear-gradient(135deg, #b34700 0%, #e06b00 50%, #f5a623 100%);">
            <div>
                <h1 class="text-lg font-bold text-white tracking-wide flex items-center gap-2">
                    <svg class="w-6 h-6 text-white opacity-90" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    {{ config('jblbConf.headLine') }} — Probable Hold-Up Applications MIS Report
                </h1>
                <p class="text-yellow-100 text-xs mt-0.5">
                    District, Block & Gram Panchayat wise status breakdown of Probable Hold-Up Applications
                </p>
            </div>
            <x-icon.mis-report />
        </div>

        {{-- MIS Report Livewire Component --}}
        @livewire('mis-report.ay-asha-worker-status-report')

    </div>
</x-layouts.app>

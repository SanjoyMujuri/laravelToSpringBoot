<x-layouts.app>
    <div class="w-full space-y-5">

        {{-- Page Header --}}
        <div class="shadow-md rounded-2xl px-6 py-4 flex items-center justify-between border border-white/5"
            style="background: linear-gradient(135deg, #b34700 0%, #e06b00 50%, #f5a623 100%);">
            <div>
                <h1 class="text-lg font-bold text-white tracking-wide">
                    {{ config('jblbConf.headLine') }} — Verification MIS Report for Annapurna Beneficiary
                </h1>
                <p class="text-yellow-100 text-xs mt-0.5">
                    Verification Pending · Verification Completed
                </p>
            </div>
            <x-icon.mis-report />
        </div>

        <livewire:a-y-status-m-i-s-report.ay-consolidated-verification-m-i-s />

    </div>
</x-layouts.app>
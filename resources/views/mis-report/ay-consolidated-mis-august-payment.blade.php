<x-layouts.app>
    <div class="w-full space-y-5">

        {{-- Page Header --}}
        <div class="shadow-md rounded-2xl px-6 py-4 flex items-center justify-between border border-white/5"
            style="background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 50%, #60a5fa 100%);">
            <div>
                <h1 class="text-lg font-bold text-white tracking-wide">
                    {{ config('jblbConf.headLine') }} — August Payment Consolidated MIS Report
                </h1>
                <p class="text-blue-100 text-xs mt-0.5">
                    Family Level Data Collection Form August Payment Status
                </p>
            </div>
            <x-icon.mis-report />
        </div>

        {{-- August Payment Consolidated MIS Livewire Component --}}
        <livewire:mis-report.ay-consolidated-mis-august-payment />

    </div>
</x-layouts.app>

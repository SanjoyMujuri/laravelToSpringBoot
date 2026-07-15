<x-layouts.app>
    <div class="w-full space-y-5">

        {{-- Page Header --}}
        <div class="shadow-md rounded-2xl px-6 py-4 flex items-center justify-between border border-white/5"
            style="background: linear-gradient(135deg, #0f766e 0%, #0d9488 50%, #14b8a6 100%);">
            <div>
                <h1 class="text-lg font-bold text-white tracking-wide">
                    {{ config('jblbConf.headLine') }} — Jana Kalyan Sibir / Physical Application Earlier Report
                </h1>
                <p class="text-teal-100 text-xs mt-0.5">
                    Family Level Data Collection Form Status
                </p>
            </div>
            <x-icon.mis-report />
        </div>

        {{-- JKS/PFE Consolidated MIS Livewire Component --}}
        <livewire:a-y-status-m-i-s-report.ay-jks-pfe-consolidated-mis />

    </div>
</x-layouts.app>
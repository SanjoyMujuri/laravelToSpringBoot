<x-layouts.app>
    <div class="w-full space-y-5">

        {{-- Page Header --}}
        <div class="shadow-md rounded-2xl px-6 py-4 flex items-center justify-between border border-white/5"
            style="background: linear-gradient(135deg, #0d9488 0%, #0f766e 50%, #115e59 100%);">
            <div>
                <h1 class="text-lg font-bold text-white tracking-wide">
                    {{ config('jblbConf.headLine') }} — Enquiry Queue GP/Ward Wise Report
                </h1>
                <p class="text-teal-100 text-xs mt-0.5">
                    Generate and download Excel data of pending enquiry queue records
                </p>
            </div>
            <x-icon.mis-report />
        </div>

        <livewire:mis-report.gp-ward-wise-enquiry-queue-report />

    </div>
</x-layouts.app>

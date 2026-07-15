<x-layouts.app>
    <div class="w-full space-y-5">

        {{-- Page Header --}}
        <div class="shadow-md rounded-2xl px-6 py-4 flex items-center justify-between border border-white/5"
            style="background: linear-gradient(135deg, #b34700 0%, #e06b00 50%, #f5a623 100%);">
            <div>
                <h1 class="text-lg font-bold text-white tracking-wide">
                    {{ config('jblbConf.headLine') }} — AY Application Status MIS Report
                </h1>
                <p class="text-yellow-100 text-xs mt-0.5">
                    Submitted · Pending Enquiry · Enquiry Completed · Verification Completed · Approved
                </p>
            </div>
            <x-icon.mis-report />
        </div>

        {{-- AY Application Status MIS Livewire Component --}}
        <livewire:mis-report.ay-app-status-m-i-s />

    </div>
</x-layouts.app>
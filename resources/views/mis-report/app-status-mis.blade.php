<x-layouts.app>
    <div class="w-full space-y-5">

        {{-- Page Header --}}
        <div class="shadow-md rounded-2xl px-6 py-4 flex items-center justify-between border border-white/5"
            style="background: linear-gradient(135deg, #b34700 0%, #e06b00 50%, #f5a623 100%);">
            <div>
                <h1 class="text-lg font-bold text-white tracking-wide">
                    {{ config('jblbConf.headLine') }} — Application Status MIS Report
                </h1>
                <p class="text-yellow-100 text-xs mt-0.5">
                    Enquiry Pending · Enquiry Done / Verification Pending · Verification Done / Approval Pending · Approved
                </p>
            </div>
            <svg class="w-10 h-10 text-white opacity-30" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                    d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            </svg>
        </div>

        {{-- Application Status MIS Livewire Component --}}
        <livewire:mis-report.app-status-m-i-s />

    </div>
</x-layouts.app>

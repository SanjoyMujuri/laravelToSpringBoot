<x-layouts.app>
    <div class="w-full space-y-5">

        {{-- Page Header --}}
        <div class="shadow-md rounded-2xl px-6 py-4 flex items-center justify-between border border-white/5"
            style="background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 50%, #3b82f6 100%);">
            <div>
                <h1 class="text-lg font-bold text-white tracking-wide">
                    {{ config('jblbConf.headLine') }} — Approved Report MIS
                </h1>
                <p class="text-blue-100 text-xs mt-0.5">
                    Total Application · Enquiry Pending · Verification Pending · Final Approval Pending
                </p>
            </div>
            <x-icon.mis-report />
        </div>

        {{-- Approved Report MIS Livewire Component --}}
        <livewire:a-y-status-m-i-s-report.ay-consolidated-approver-m-i-s />

    </div>
</x-layouts.app>

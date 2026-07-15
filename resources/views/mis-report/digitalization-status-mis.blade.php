<x-layouts.app>
    <div class="w-full space-y-5">

        {{-- Page Header --}}
        <div class="shadow-md rounded-2xl px-6 py-4 flex items-center justify-between border border-white/5"
            style="background: linear-gradient(135deg, #0d47a1 0%, #1976d2 50%, #42a5f5 100%);">
            <div>
                <h1 class="text-lg font-bold text-white tracking-wide">
                    {{ config('jblbConf.headLine') }} — Paid on 3rd June MIS Report
                </h1>
                <p class="text-blue-100 text-xs mt-0.5">
                    District wise digitalization status of applications
                </p>
            </div>
            <x-icon.mis-report />
        </div>

        {{-- MIS Report Livewire Component --}}
        <livewire:digitalization-status-mis-district />

    </div>
</x-layouts.app>
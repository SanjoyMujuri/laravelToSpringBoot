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
            <x-icon.mis-report />
        </div>

        {{-- MIS Report Livewire Component --}}
        <livewire:a-y-mis-gp-ward />

    </div>
</x-layouts.app>
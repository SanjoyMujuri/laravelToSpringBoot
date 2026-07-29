<x-layouts.app>
    <div class="w-full space-y-5">

        {{-- Page Header --}}
        <div class="shadow-md rounded-2xl px-6 py-4 flex items-center justify-between border border-white/5"
             style="background: linear-gradient(135deg, #4f46e5 0%, #4338ca 50%, #3730a3 100%);">
            <div>
                <h1 class="text-lg font-bold text-white tracking-wide">
                    {{ config('jblbConf.headLine') }} — Assembly Wise Annapurna Bhandar Report (Filtered)
                </h1>
            </div>
            <x-icon.mis-report />
        </div>

        <livewire:mis-report.assembly-wise-enquiry-report-new />

    </div>
</x-layouts.app>

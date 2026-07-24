<x-layouts.app>
    <div class="w-full space-y-5">

        {{-- Page Header --}}
        <div class="shadow-md rounded-2xl px-6 py-4 flex items-center justify-between border border-white/5"
            style="background: linear-gradient(135deg, #4f46e5 0%, #4338ca 50%, #3730a3 100%);">
            <div>
                <h1 class="text-lg font-bold text-white tracking-wide">
                    {{ config('jblbConf.headLine') }} — Assembly Wise Annapurna Bhandar Report
                </h1>
                <p class="text-indigo-100 text-xs mt-0.5">
                    Select assembly from master data to connect with the corresponding Zone DB and retrieve family records
                </p>
            </div>
            <x-icon.mis-report />
        </div>

        <livewire:mis-report.assembly-wise-enquiry-report />

    </div>
</x-layouts.app>

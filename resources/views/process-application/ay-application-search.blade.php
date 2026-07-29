<x-layouts.app>
    <div class="w-full space-y-5">

        {{-- Page Header --}}
        <div class="shadow-md rounded-2xl px-6 py-4 flex items-center justify-between border border-white/5"
            style="background: linear-gradient(135deg, #4c1d95 0%, #5b21b6 50%, #7c3aed 100%);">
            <div>
                <h1 class="text-lg font-bold text-white tracking-wide">
                    {{ config('jblbConf.headLine') }} — Edit Non Applied Annapurna Application
                </h1>
                <p class="text-violet-200 text-xs mt-0.5">
                    Search and edit non-applied Annapurna applications by Application ID, Mobile Number, or Aadhaar Number
                </p>
            </div>
            <x-icon.mis-report />
        </div>

        {{-- Livewire Component --}}
        <livewire:process-application.a-y-application-search />

    </div>
</x-layouts.app>

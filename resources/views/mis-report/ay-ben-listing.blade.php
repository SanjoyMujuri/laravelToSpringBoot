<x-layouts.app>
    <style>
        /* Add red star to Subdivision and Municipality if Urban (1) is selected */
        body:has(select#rural_urban option[value="1"]:checked) label[for="subdivision_id"]::after,
        body:has(select#rural_urban option[value="1"]:checked) label[for="blockurban"]::after {
            content: " *";
            color: rgb(185 28 28); /* Tailwind text-red-700 */
            font-weight: 700;
        }
        
        /* Add red star to Block if Rural (2) is selected */
        body:has(select#rural_urban option[value="2"]:checked) label[for="blockurban"]::after {
            content: " *";
            color: rgb(185 28 28);
            font-weight: 700;
        }
    </style>
    <div class="w-full space-y-6 pb-12">

        {{-- Page Header --}}
        <div class="shadow-md rounded-2xl px-6 py-5 flex items-center justify-between border border-white/5"
            style="background: linear-gradient(135deg, #b34700 0%, #e06b00 50%, #f5a623 100%);">
            <div>
                <h1 class="text-xl font-black text-white tracking-wide uppercase">
                    {{ config('jblbConf.headLine') }} — Beneficiary Listing Applied in Annapurna Yojana
                </h1>
                <p class="text-orange-100 text-xs mt-1">
                    {{ config('jblbConf.headLine') }}: Beneficiary Listing Applied in Annapurna Yojana.
                </p>
            </div>
            <svg class="w-12 h-12 text-white opacity-25" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                    d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
            </svg>
        </div>

        {{-- MIS Report Livewire Component --}}
        <livewire:mis-report.a-y-ben-listing />

    </div>
</x-layouts.app>
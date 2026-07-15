<x-layouts.app>
    <style>
        /* Add red star to Subdivision and Municipality if Urban (1) is selected */
        body:has(select#rural_urban option[value="1"]:checked) label[for="subdivision_id"]::after,
        body:has(select#rural_urban option[value="1"]:checked) label[for="blockurban"]::after {
            content: " *";
            color: rgb(185 28 28);
            /* Tailwind text-red-700 */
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
            <x-icon.mis-report />
        </div>

        {{-- MIS Report Livewire Component --}}
        <livewire:mis-report.a-y-ben-listing />

    </div>
</x-layouts.app>
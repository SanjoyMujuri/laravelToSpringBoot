<x-layouts.app>

    @push('styles')
    <style>
        .district-portlet-shell {
            width: 100%;
            min-height: calc(100vh - 60px);
        }
    </style>
    @endpush

    {{-- ─────────────────────────────────────────────────────────────────────
         District Portlet — powered by Livewire v3 + Alpine.js
         All data loading and selection state is managed by the Livewire
         component (App\Livewire\VisualDashboard\DistrictPortlet).
    ───────────────────────────────────────────────────────────────────────── --}}
    <div class="district-portlet-shell w-full">
        @livewire('visual-dashboard.district-portlet')
    </div>

</x-layouts.app>

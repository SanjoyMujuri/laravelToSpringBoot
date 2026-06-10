<x-layouts.app>
    <div class="p-6">
        <livewire:bulk-aadhaar-checker />
    </div>

    @push('scripts')
    <script src="{{ asset('js/aadhaar-verhoeff.js') }}"></script>
    @endpush
</x-layouts.app>

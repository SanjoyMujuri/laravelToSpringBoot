<x-layouts.app>
    <div class="bg-gradient-to-br from-slate-50 via-blue-50 to-indigo-50 p-4 rounded-2xl">
        <livewire:bulk-aadhaar-checker />
    </div>
    @push('scripts')
    <script src="{{ asset('js/aadhaar-verhoeff.js') }}"></script>
    @endpush
</x-layouts.app>

<x-layouts.app>
    <livewire:annapurna-yojana-enquiry-form-edit scheme-id="21" schemeName="Annapurna Yojana" grievanceId="''" wire:key="annapurna-yojana-enquiry-form-edit-21" />

    @push('scripts')
    <script>
        window.bankIfscUrl = "{{ asset('js/bank-ifsc-master.json') }}";
        window.pincodeUrl = "{{ asset('js/master-data/pincode.json') }}";
    </script>
    <script src="{{ asset('js/master-data/master-data-v2.js') }}"></script>
    <script src="{{ asset('js/aadhaar-verhoeff.js') }}"></script>
    @endpush
</x-layouts.app>

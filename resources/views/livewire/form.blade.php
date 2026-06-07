<div class="w-full space-y-6">
    @if ($showSchemeDropdown && !$schemeData)
        <div class="max-w-3xl mx-auto bg-white border border-gray-200 rounded-xl shadow-sm p-6">
            <livewire:scheme-dropdown-new :isFinal="true" />
        </div>
    @endif
    @if ($schemeData)
        @if ($schemeId == 21)
            <livewire:annapurna-yojana-form :scheme-id="$schemeId" :schemeName="$schemeName" :grievanceId="$grievanceId"
                :wire:key="'annapurna-yojana-form-'.$schemeId" />
        @else
            <div class="max-w-auto mx-auto bg-white rounded-xl shadow-sm p-6">
                <livewire:dynamic-form :scheme-id="$schemeId" :schemeName="$schemeName" :grievanceId="$grievanceId"
                    :wire:key="'dynamic-form-'.$schemeId" />
            </div>
        @endif
    @endif
    @push('scripts')
        <script>
            window.bankIfscUrl = "{{ asset('js/bank-ifsc-master.json') }}";
            window.pincodeUrl = "{{ asset('js/master-data/pincode.json') }}";
        </script>
        <script src="{{ asset('js/master-data/master-data-v2.js') }}"></script>
        <script src="{{ asset('js/aadhaar-verhoeff.js') }}"></script>
    @endpush
</div>

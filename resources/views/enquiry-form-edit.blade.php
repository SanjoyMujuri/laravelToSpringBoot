<x-layouts.app>
    <livewire:enquiry.enquiry-form-edit scheme-id="21" schemeName="Annapurna Yojana" grievanceId="''" wire:key="annapurna-yojana-enquiry-form-edit-21" />

    @push('scripts')
    @if(app()->environment('production'))
    <script>
        document.addEventListener('contextmenu', event => event.preventDefault());
        document.onkeydown = function(e) {
            if (e.keyCode == 123) { // F12
                return false;
            }
            if (e.ctrlKey && e.shiftKey && e.keyCode == 'I'.charCodeAt(0)) { // Ctrl+Shift+I
                return false;
            }
            if (e.ctrlKey && e.shiftKey && e.keyCode == 'C'.charCodeAt(0)) { // Ctrl+Shift+C
                return false;
            }
            if (e.ctrlKey && e.shiftKey && e.keyCode == 'J'.charCodeAt(0)) { // Ctrl+Shift+J
                return false;
            }
            if (e.ctrlKey && e.keyCode == 'U'.charCodeAt(0)) { // Ctrl+U
                return false;
            }
        };
    </script>
    @endif
    <script>
        window.bankIfscUrl = "{{ asset('js/bank-ifsc-master.json') }}";
        window.pincodeUrl = "{{ asset('js/master-data/pincode.json') }}";
    </script>
    <script src="{{ asset('js/master-data/master-data-v2.js') }}"></script>
    <script src="{{ asset('js/aadhaar-verhoeff.js') }}"></script>
    @endpush
</x-layouts.app>

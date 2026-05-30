@props(['docId', 'docName' => null, 'buttonText' => null])

@php
    if (empty($docName) || empty($buttonText)) {
        $jsonPath = public_path('js/document-master.json');
        if (file_exists($jsonPath)) {
            $docsArray = json_decode(file_get_contents($jsonPath), true) ?: [];
            foreach ($docsArray as $doc) {
                if (isset($doc['doc_type_id']) && $doc['doc_type_id'] == $docId) {
                    if (empty($docName)) {
                        $docName = $doc['doc_name'];
                    }
                    if (empty($buttonText) && isset($doc['button_text'])) {
                        $buttonText = $doc['button_text'];
                    }
                    break;
                }
            }
        }
    }
    $docName = $docName ?? 'Document';
    $buttonText = $buttonText ?? 'Upload Document / ডকুমেন্ট আপলোড করুন';
@endphp

<div class="mt-3 flex flex-col gap-2" x-data>
    <button type="button"
        @click="$dispatch('open-upload-modal', {docId: {{ $docId }}, docName: '{{ addslashes($docName) }}'})"
        class="w-full hover:bg-amber-800 text-white font-bold px-3 py-2 rounded shadow-sm transition flex flex-col items-center justify-center gap-1 uppercase tracking-wider bg-amber-700">
        @if(str_contains($buttonText, ' / '))
            @php $parts = explode(' / ', $buttonText); @endphp
            <span class="text-xs">{{ $parts[0] }}</span>
            <span class="text-[10px] opacity-90">{{ $parts[1] }}</span>
        @else
            <span class="text-xs">{{ $buttonText }}</span>
        @endif
    </button>

    <div x-show="$wire.uploadedDocuments[{{ $docId }}]" style="display: none;" 
        class="flex items-center justify-between bg-green-50/50 px-3 py-2 rounded border border-green-200 shadow-sm">
        <span class="text-xs text-green-700 font-bold flex items-center gap-1">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
            </svg>
            Uploaded
        </span>
        <button type="button" wire:click="downloadDocument($wire.uploadedDocuments[{{ $docId }}])"
            class="text-blue-600 hover:text-blue-800 hover:underline text-xs font-semibold">View File</button>
    </div>
</div>

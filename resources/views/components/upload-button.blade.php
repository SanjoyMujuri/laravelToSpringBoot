@props(['docId', 'docName' => null, 'buttonText' => null])

@php
    $baseDocId = $docId;
    if (is_string($docId) && strpos($docId, '_') !== false) {
        $baseDocId = explode('_', $docId)[0];
    }

    $isKcc = (strpos($docId, '_kcc_') !== false);

    // Dynamic resolution for credit card documents
    if ($isKcc) {
        $parts = explode('_', $docId);
        $cardIndex = (int) end($parts);
        $cardType = '';
        if (strpos($docId, '_member_') !== false) {
            $mIndex = (int) $parts[2];
            $cardType = $this->members[$mIndex]['kcc_cards'][$cardIndex]['type'] ?? '';
        } else {
            $cardType = $this->formData['hof_kcc_cards'][$cardIndex]['type'] ?? '';
        }

        if (!empty($cardType) && $cardType !== 'None') {
            $jsonPath = public_path('js/document-master.json');
            if (file_exists($jsonPath)) {
                $docsArray = json_decode(file_get_contents($jsonPath), true) ?: [];
                foreach ($docsArray as $doc) {
                    if (isset($doc['doc_name']) && strcasecmp($doc['doc_name'], $cardType) === 0) {
                        $docName = $doc['doc_name'];
                        $buttonText = $doc['button_text'] ?? null;
                        break;
                    }
                }
            }
        }

        // Prevent KCC/credit cards from falling back to PVTG Certificate (ID 114) lookup
        if (empty($docName)) {
            $docName = '';
        }
        if (empty($buttonText)) {
            $buttonText = 'Upload Document / ডকুমেন্ট আপলোড করুন';
        }
    } else {
        if (empty($docName) || empty($buttonText)) {
            $jsonPath = public_path('js/document-master.json');
            if (file_exists($jsonPath)) {
                $docsArray = json_decode(file_get_contents($jsonPath), true) ?: [];
                foreach ($docsArray as $doc) {
                    if (isset($doc['doc_type_id']) && $doc['doc_type_id'] == $baseDocId) {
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
    }

    $docName = $docName ?? 'Document';
    $buttonText = $buttonText ?? 'Upload Document / ডকুমেন্ট আপলোড করুন';
@endphp

<div class="mt-3 flex flex-col gap-2" x-data>
    @if (strpos($docId, '_kcc_') !== false && !empty($docName))
        <p class="text-xs font-semibold text-gray-600 mb-1">Upload {{ $docName }} Document (if any):</p>
    @endif
    <button type="button"
        @click="$dispatch('open-upload-modal', {docId: '{{ $docId }}', docName: '{{ addslashes($docName) }}'})"
        class="hover:bg-amber-800 text-white font-bold px-6 py-2.5 rounded shadow transition text-sm flex items-center gap-1 uppercase tracking-wider bg-amber-700">
        {{ $buttonText }}
    </button>

    <div x-show="$wire.uploadedDocuments['{{ $docId }}']" class="flex items-center gap-2">
        <span class="text-xs text-green-600 font-bold">✓ Uploaded</span>
        <button type="button" wire:click="downloadDocument('{{ $docId }}')"
            class="text-blue-600 underline text-xs font-medium">Download</button>
        <button type="button" wire:click="removeDocument('{{ $docId }}')"
            class="text-red-600 underline text-xs font-medium ml-2">Remove</button>
    </div>
</div>

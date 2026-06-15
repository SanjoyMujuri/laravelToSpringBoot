@props(['docId', 'docName' => null, 'buttonText' => null, 'readonly' => false])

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

<div class="mt-3 flex flex-col items-start gap-2" x-data="{
        viewing: false,
        loading: false,
        docUrl: '',
        docType: '',
        errorMessage: '',
        async viewDoc() {
            this.loading = true;
            this.errorMessage = '';
            try {
                const result = await $wire.getSecureDocumentUrl('{{ $docId }}');
                if (result.success) {
                    const response = await fetch(result.data);
                    const blob = await response.blob();
                    this.docUrl = URL.createObjectURL(blob);
                    this.docType = result.type;
                    this.viewing = true;
                } else {
                    this.errorMessage = result.message;
                    window.dispatchEvent(new CustomEvent('toastr', { detail: [{ type: 'error', message: this.errorMessage }] }));
                }
            } catch (error) {
                console.error(error);
                window.dispatchEvent(new CustomEvent('toastr', { detail: [{ type: 'error', message: 'An error occurred while loading the document.' }] }));
            } finally {
                this.loading = false;
            }
        },
        closeView() {
            this.viewing = false;
            if (this.docUrl) {
                URL.revokeObjectURL(this.docUrl);
                this.docUrl = '';
            }
        }
    }">
    @if (strpos($docId, '_kcc_') !== false && !empty($docName) && !$readonly)
    <p class="text-xs font-semibold text-gray-600 mb-1">Upload {{ $docName }} Document (if any):</p>
    @endif
    @if (!$readonly)
    <button type="button"
        @click="$dispatch('open-upload-modal', {docId: '{{ $docId }}', docName: '{{ addslashes($docName) }}'})"
        class="hover:bg-amber-800 text-white font-bold px-6 py-2.5 rounded shadow transition text-sm flex items-center gap-1 uppercase tracking-wider bg-amber-700">
        {{ $buttonText }}
    </button>
    @endif

    {{-- <div x-show="$wire.uploadedDocuments['{{ $docId }}']" class="flex items-center gap-2">
        <span class="text-xs text-green-600 font-bold">✓ Uploaded</span>
        <button type="button" @click="viewDoc"
            class="text-blue-600 underline text-xs font-medium">
            <span x-show="!loading">View</span>
            <span x-show="loading">Loading...</span>
        </button>
        @if (!$readonly)
        <button type="button" wire:click="removeDocument('{{ $docId }}')"
            class="text-red-600 underline text-xs font-medium ml-2">Remove</button>
        @endif
    </div> --}}
    <div x-show="$wire.uploadedDocuments['{{ $docId }}']" class="flex items-center gap-2">
        @if (!$readonly)
        <span class="text-xs text-green-600 font-bold">✓ Uploaded</span>
        <button type="button" wire:click="removeDocument('{{ $docId }}')"
            class="text-red-600 underline text-xs font-medium">Remove</button>
        @endif
        <button type="button" @click="viewDoc"
            class="text-blue-600 underline text-xs font-medium">
            <span x-show="!loading">View</span>
            <span x-show="loading">Loading...</span>
        </button>
        <button type="button" wire:click="downloadDocument('{{ $docId }}')"
            class="text-blue-600 underline text-xs font-medium">Download</button>
    </div>

    <!-- View Modal -->
    <template x-teleport="body">
        <div x-show="viewing" class="fixed inset-0 z-[10000] flex items-center justify-center bg-black/50 bg-opacity-75 p-4" style="display: none;">
            <div @click.away="closeView" class="bg-white rounded-lg shadow-2xl flex flex-col w-full max-w-4xl max-h-full overflow-hidden">
                <div class="flex justify-between items-center p-3 border-b bg-gray-50">
                    <h3 class="font-bold text-gray-800">Document Viewer</h3>
                    <button @click="closeView" class="text-gray-500 hover:text-red-500 font-bold text-xl">&times;</button>
                </div>
                <div class="flex-grow p-4 bg-gray-200 overflow-auto" style="min-height: 60vh;">
                    <template x-if="docType.includes('image')">
                        <img :src="docUrl" class="w-full h-auto object-contain shadow mx-auto" />
                    </template>
                    <template x-if="docType.includes('pdf')">
                        <iframe :src="docUrl" class="w-full h-full border-0 rounded shadow" style="min-height: 70vh;"></iframe>
                    </template>
                    <template x-if="!docType.includes('image') && !docType.includes('pdf')">
                        <div class="text-center p-8">
                            <p class="text-gray-700 mb-4">Preview not available for this file type.</p>
                            <a :href="docUrl" download class="bg-blue-600 text-white px-4 py-2 rounded shadow">Download File</a>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </template>
</div>
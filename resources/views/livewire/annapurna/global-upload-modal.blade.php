    <div x-data="{
        showUploadModal: @entangle('showUploadModal'),
        currentDocId: @entangle('currentDocId'),
        currentDocName: '',
        currentFileName: '',
        currentFilePreview: null,
        errorMessage: '',
        isUploading: false,
        uploadProgress: 0,

        openModal(event) {
            this.currentDocName = event.detail.docName || '';
            this.currentFilePreview = null;
            this.currentFileName = '';
            this.errorMessage = '';
            this.isUploading = false;
            this.uploadProgress = 0;
            if (this.$refs.fileInput) this.$refs.fileInput.value = null;
            this.currentDocId = event.detail.docId;
            this.$wire.call('setCurrentDoc', event.detail.docId);
            this.showUploadModal = true;
        },

        closeModal() {
            this.showUploadModal = false;
            this.currentFilePreview = null;
            this.currentFileName = '';
            this.errorMessage = '';
            this.isUploading = false;
            this.uploadProgress = 0;
            if (this.$refs.fileInput) this.$refs.fileInput.value = null;
            this.$wire.call('resetSingleDocumentErrors');
        },

        handleFileChange(event) {
            this.errorMessage = '';
            const file = event.target.files[0];
            if (!file) return;

            // Client side validation on file selection
            const extensionsStr = this.$wire.currentDocExtensions;
            if (extensionsStr) {
                const allowed = extensionsStr.toLowerCase().split(',').map(s => s.trim());
                const fileExt = file.name.split('.').pop().toLowerCase();
                if (!allowed.includes(fileExt)) {
                    this.errorMessage = `Invalid file type. Allowed types: ${extensionsStr.toUpperCase()}`;
                    if(this.$refs.fileInput) this.$refs.fileInput.value = null;
                    this.currentFileName = '';
                    this.currentFilePreview = null;
                    return;
                }
            }

            const minSizeStr = this.$wire.currentDocMinSize;
            if (minSizeStr) {
                const minKb = parseInt(minSizeStr);
                if (file.size < minKb * 1024) {
                    this.errorMessage = `File size is below minimum limit of ${minSizeStr} KB`;
                    if(this.$refs.fileInput) this.$refs.fileInput.value = null;
                    this.currentFileName = '';
                    this.currentFilePreview = null;
                    return;
                }
            }

            const maxSizeStr = this.$wire.currentDocMaxSize;
            if (maxSizeStr) {
                const maxKb = parseInt(maxSizeStr);
                if (file.size > maxKb * 1024) {
                    this.errorMessage = `File size exceeds maximum limit of ${maxSizeStr} KB`;
                    if(this.$refs.fileInput) this.$refs.fileInput.value = null;
                    this.currentFileName = '';
                    this.currentFilePreview = null;
                    return;
                }
            }

            this.currentFileName = file.name;
            const mime = file.type;

            if (mime.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = e => this.currentFilePreview = e.target.result;
                reader.readAsDataURL(file);
            } else {
                this.currentFilePreview = null;
            }
        },

        uploadFile() {
            if (!this.$refs.fileInput.files.length) {
                this.errorMessage = 'Please select a valid file to upload.';
                return;
            }
            
            const file = this.$refs.fileInput.files[0];

            this.errorMessage = '';
            this.isUploading = true;
            this.uploadProgress = 0;
            
            this.$wire.upload('singleDocument', file, 
                // Success callback
                () => {
                    this.$wire.saveSingleDocument().then(() => {
                        this.isUploading = false;
                        if(this.$refs.fileInput) this.$refs.fileInput.value = null;
                    }).catch(() => {
                        this.isUploading = false;
                        this.errorMessage = 'Something went wrong while saving.';
                    });
                },
                // Error callback
                (error) => {
                    this.isUploading = false;
                    this.errorMessage = 'Something went wrong while uploading.';
                },
                // Progress callback
                (event) => {
                    this.uploadProgress = event.detail.progress;
                }
            );
        }
    }" @open-upload-modal.window="openModal($event)">
    
    <!-- The Upload Modal -->
    <div x-show="showUploadModal" x-cloak x-transition class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center" @click.outside="closeModal()">
        <div class="bg-white rounded shadow-lg p-6 w-full max-w-md" @click.stop>
            <!-- Header -->
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-lg font-semibold text-gray-800" x-text="'Upload ' + currentDocName"></h2>
                <button type="button" @click="closeModal()" class="text-gray-500 hover:text-red-500 text-xl font-bold">&times;</button>
            </div>

            <!-- File Input -->
            <div class="flex w-full border border-gray-300 rounded overflow-hidden">
                <label @click="$refs.fileInput.click()" class="bg-blue-600 text-white px-4 py-2 cursor-pointer hover:bg-blue-700 text-sm flex items-center font-semibold">
                    Choose File
                </label>
                <span class="flex items-center px-4 text-gray-600 text-sm truncate flex-1 bg-gray-50">
                    <span x-text="currentFileName || 'No file chosen'"></span>
                </span>
                <input type="file" class="hidden" x-ref="fileInput" @change="handleFileChange($event)">
            </div>

            <!-- Allowed Info -->
            <div class="mt-3 text-xs text-gray-600 space-y-1">
                <p>Allowed file types: <strong class="text-gray-800">{{ $currentDocExtensions }}</strong></p>
                <p>Min file size: <strong class="text-gray-800">{{ $currentDocMinSize }}</strong></p>
                <p>Max file size: <strong class="text-gray-800">{{ $currentDocMaxSize }}</strong></p>
            </div>

            @error('singleDocument')
                <div class="mt-2 text-sm text-red-600 font-medium">{{ $message }}</div>
            @enderror
            <div x-show="errorMessage" x-text="errorMessage" class="mt-2 text-sm text-red-600 font-medium"></div>

            <!-- Image Preview -->
            <template x-if="currentFilePreview">
                <div class="mt-4">
                    <img :src="currentFilePreview" alt="Preview" class="max-w-full h-40 object-contain rounded border border-gray-200" />
                </div>
            </template>

            <!-- Progress Bar -->
            <div x-show="isUploading" class="mt-4">
                <div class="w-full bg-gray-200 rounded-full h-2.5">
                  <div class="bg-blue-600 h-2.5 rounded-full" :style="`width: ${uploadProgress}%`"></div>
                </div>
                <p class="text-xs text-gray-500 mt-1 text-right" x-text="`${uploadProgress}%`"></p>
            </div>

            <!-- Buttons -->
            <div class="flex justify-end space-x-3 mt-6">
                <button type="button" @click="closeModal()" class="px-4 py-2 bg-gray-100 text-gray-800 rounded hover:bg-gray-200 transition font-semibold text-sm" :disabled="isUploading">
                    Cancel
                </button>

                <button type="button" @click="uploadFile()" class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700 transition font-semibold text-sm flex items-center" :disabled="isUploading">
                    <span x-show="!isUploading">Upload Document</span>
                    <span x-show="isUploading" class="flex items-center" x-cloak>
                        <svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        Uploading...
                    </span>
                </button>
            </div>
        </div>
    </div>
</div>

<div class="w-full space-y-4" wire:loading.class="opacity-60">
    {{-- Loading bar --}}
    <div wire:loading.flex wire:target="track"
        class="h-1 w-full bg-gradient-to-r from-orange-500 via-amber-500 to-yellow-500
               animate-pulse rounded-t-2xl fixed top-0 left-0 z-50">
    </div>

    {{-- Main Search Card --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
        {{-- Card Header --}}
        <div class="px-6 py-4 flex flex-wrap items-center justify-between gap-3"
            style="background: linear-gradient(135deg, #b34700 0%, #e06b00 50%, #f5a623 100%);">
            <div>
                <h2 class="text-base font-bold text-white flex items-center gap-2">
                    <svg class="w-5 h-5 opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    Current Status Check
                </h2>
                <p class="text-orange-100 text-xs mt-0.5">
                    Search and track details of Annapurna Yojana applicants
                </p>
            </div>
        </div>

        {{-- Form Section --}}
        <div class="p-6 bg-gray-50 dark:bg-gray-800/50 border-b border-gray-100 dark:border-gray-700">
            <form onsubmit="return validateTrackForm(event)" wire:submit.prevent="track" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    {{-- District Dropdown --}}
                    <div>
                        <label for="selected_district" class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1 flex items-center gap-1">
                            @if($is_district_disabled)
                            <svg class="w-3.5 h-3.5 text-gray-500" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd" />
                            </svg>
                            @endif
                            District <span class="text-red-500">*</span>
                        </label>
                        <select id="selected_district" wire:model="selected_district"
                            @if($is_district_disabled) disabled @endif
                            onchange="var err = document.getElementById('error-district'); if(err) err.innerText = ''"
                            class="w-full px-4 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-orange-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white shadow-sm transition-all {{ $is_district_disabled ? 'bg-gray-200 dark:bg-gray-600 cursor-not-allowed text-gray-500' : '' }}">
                            <option value="">Select District</option>
                            @foreach($districts as $d)
                            <option value="{{ $d['lgd_code'] }}">{{ strtoupper($d['name']) }}</option>
                            @endforeach
                        </select>
                        <span id="error-district" class="text-red-500 text-xs mt-1 font-semibold block"></span>
                        @error('selected_district') <span class="text-red-500 text-xs mt-1 font-semibold block">{{ $message }}</span> @enderror
                    </div>

                    {{-- Search Type Dropdown --}}
                    <div>
                        <label for="search_type" class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">
                            Search By <span class="text-red-500">*</span>
                        </label>
                        <select id="search_type" wire:model.live="search_type"
                            class="w-full px-4 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-orange-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white shadow-sm transition-all">
                            <option value="aadhaar_no">Aadhaar Number</option>
                            <option value="mobile_no">Mobile Number</option>
                            <option value="application_id">Application ID</option>
                            <option value="epic_no">EPIC No</option>
                        </select>
                    </div>

                    {{-- Search Value Input --}}
                    <div>
                        <label for="search_value" class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">
                            @if($search_type === 'aadhaar_no')
                            Aadhaar Number <span class="text-red-500">*</span>
                            @elseif($search_type === 'mobile_no')
                            Mobile Number <span class="text-red-500">*</span>
                            @elseif($search_type === 'epic_no')
                            EPIC No <span class="text-red-500">*</span>
                            @else
                            Application ID <span class="text-red-500">*</span>
                            @endif
                        </label>
                        <input type="text" id="search_value" wire:model="search_value"
                            @if($search_type==='aadhaar_no' )
                            maxlength="12"
                            oninput="var err = document.getElementById('error-value'); if(err) err.innerText = ''; this.value = this.value.replace(/[^0-9]/g, '')"
                            @elseif($search_type==='mobile_no' )
                            maxlength="10"
                            oninput="var err = document.getElementById('error-value'); if(err) err.innerText = ''; this.value = this.value.replace(/[^0-9]/g, '')"
                            @elseif($search_type==='epic_no' )
                            maxlength="20"
                            oninput="var err = document.getElementById('error-value'); if(err) err.innerText = ''; this.value = this.value.toUpperCase().replace(/[^A-Z0-9]/g, '')"
                            @elseif($search_type==='application_id' )
                            maxlength="12"
                            oninput="var err = document.getElementById('error-value'); if(err) err.innerText = ''; this.value = this.value.replace(/[^0-9]/g, '')"
                            @endif
                            class="w-full px-4 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-orange-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white shadow-sm transition-all"
                            placeholder="Enter {{ $search_type === 'aadhaar_no' ? '12-digit Aadhaar Number' : ($search_type === 'mobile_no' ? '10-digit Mobile Number' : ($search_type === 'epic_no' ? 'EPIC No (e.g. WBG0145612)' : 'Application ID')) }}">
                        <span id="error-value" class="text-red-500 text-xs mt-1 font-semibold block"></span>
                        @error('search_value') <span class="text-red-500 text-xs mt-1 font-semibold block">{{ $message }}</span> @enderror
                    </div>
                </div>

                {{-- Action Buttons --}}
                <div class="flex flex-wrap gap-3 pt-2">
                    <button type="submit" wire:loading.attr="disabled"
                        class="inline-flex items-center gap-2 px-5 py-2
                               bg-orange-600 hover:bg-orange-700 disabled:opacity-75 disabled:cursor-not-allowed text-white text-sm font-bold rounded-lg
                               shadow-sm transition-all duration-200 transform hover:scale-[1.02]
                               focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-2 justify-center">
                        <!-- Loading Spinner -->
                        <svg wire:loading wire:target="track" class="animate-spin w-4 h-4 text-white" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <!-- Normal Icon -->
                        <svg wire:loading.remove wire:target="track" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <span>Search</span>
                    </button>

                    <button type="button" wire:click="resetSearch" wire:loading.attr="disabled"
                        class="inline-flex items-center gap-2 px-5 py-2
                               bg-gray-500 hover:bg-gray-600 disabled:opacity-75 disabled:cursor-not-allowed text-white text-sm font-bold rounded-lg
                               shadow-sm transition-all duration-200 transform hover:scale-[1.02]
                               focus:outline-none focus:ring-2 focus:ring-gray-400 focus:ring-offset-2 justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                        </svg>
                        <span>Reset</span>
                    </button>
                </div>
            </form>
        </div>

        {{-- Results Section --}}
        @if($trackResult !== null)
        @if(count($trackResult) > 0)
        <div>
            {{-- Results heading --}}
            <div class="flex items-center gap-3 px-6 pt-6 pb-4">
                <span class="w-1 h-6 bg-orange-600 rounded-full"></span>
                <h3 class="text-base font-extrabold text-gray-800 dark:text-gray-100 tracking-wide">
                    TRACKING RESULTS
                </h3>
            </div>

            {{-- Scrollable table wrapper --}}
            <div class="overflow-x-auto w-full">
                <div class="inline-block min-w-full align-middle">
                    <div class="overflow-hidden border-t border-gray-100 dark:border-gray-700">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-left text-sm text-gray-700 dark:text-gray-300">
                            <thead class="bg-orange-50/80 dark:bg-gray-700/60 text-xs text-orange-900 dark:text-orange-300 uppercase font-bold tracking-wider border-b-2 border-orange-100 dark:border-gray-700">
                                <tr>
                                    <th scope="col" class="px-6 py-3.5 whitespace-nowrap">Sl. No.</th>
                                    <th scope="col" class="px-6 py-3.5 whitespace-nowrap">Application ID</th>
                                    <th scope="col" class="px-6 py-3.5 whitespace-nowrap">Name</th>
                                    <th scope="col" class="px-6 py-3.5 whitespace-nowrap">Mobile No</th>
                                    <th scope="col" class="px-6 py-3.5 whitespace-nowrap">Aadhaar No</th>
                                    <th scope="col" class="px-6 py-3.5 whitespace-nowrap">Entry Mode</th>
                                    <th scope="col" class="px-6 py-3.5 whitespace-nowrap">Address</th>
                                    <th scope="col" class="px-6 py-3.5 text-center whitespace-nowrap">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                @foreach($trackResult as $index => $result)
                                <tr class="hover:bg-orange-50/20 dark:hover:bg-orange-950/5 transition-colors duration-150">
                                    <td class="px-6 py-4 whitespace-nowrap text-slate-500 dark:text-gray-400 font-mono text-xs">
                                        {{ $index + 1 }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="font-mono text-xs font-bold text-gray-700 dark:text-gray-300 bg-gray-50 dark:bg-gray-900/50 px-2.5 py-1 rounded border border-gray-200/60 dark:border-gray-700/40">
                                            {{ $result['application_id'] }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 font-bold text-gray-900 dark:text-white min-w-[140px]">
                                        {{ $result['member_name'] }}
                                    </td>
                                    <td class="px-6 py-4 font-medium text-gray-600 dark:text-gray-400 whitespace-nowrap">
                                        {{ $result['mobile_no'] }}
                                    </td>
                                    <td class="px-6 py-4 font-mono text-xs text-gray-600 dark:text-gray-400 whitespace-nowrap">
                                        {{ $result['aadhaar_no'] ? \App\Helpers\PdfReceiptHelper::maskAadhaar($result['aadhaar_no']) : 'N/A' }}
                                    </td>
                                    <td class="px-6 py-4 font-medium text-gray-600 dark:text-gray-400 whitespace-nowrap">
                                        @if(($result['entry_mode'] ?? 'N/A') === 'Office')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                            </svg>
                                            Office
                                        </span>
                                        @elseif(($result['entry_mode'] ?? 'N/A') === 'Citizen')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-purple-100 text-purple-800 dark:bg-purple-900/30 dark:text-purple-400">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                            </svg>
                                            Citizen
                                        </span>
                                        @else
                                        <span class="text-gray-500">{{ $result['entry_mode'] ?? 'N/A' }}</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 font-medium text-gray-600 dark:text-gray-400 whitespace-nowrap">
                                        {{ $result['blockMcName'] }}, {{ $result['gpWardName'] }}
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        @php
                                        $statusClass = 'bg-blue-100 text-blue-800 border-blue-200 dark:bg-blue-900/30 dark:text-blue-400 dark:border-blue-800';
                                        $dotClass = 'bg-blue-500';
                                        $label = $result['status_label'] ?? '';

                                        if (str_contains($label, 'Further Verification') || str_contains($label, 'Further verified')) {
                                            $statusClass = 'bg-amber-100 text-amber-800 border-amber-200 dark:bg-amber-900/30 dark:text-amber-400 dark:border-amber-800';
                                            $dotClass = 'bg-amber-500';
                                        } elseif ($label === 'Bank Validation Failed') {
                                            $statusClass = 'bg-rose-100 text-rose-800 border-rose-200 dark:bg-rose-900/30 dark:text-rose-400 dark:border-rose-800';
                                            $dotClass = 'bg-rose-500';
                                        } elseif ($label === 'Approved For Payment') {
                                            $statusClass = 'bg-emerald-100 text-emerald-800 border-emerald-200 dark:bg-emerald-900/30 dark:text-emerald-400 dark:border-emerald-800';
                                            $dotClass = 'bg-emerald-500';
                                        } elseif ($label === 'Under Process') {
                                            $statusClass = 'bg-blue-100 text-blue-800 border-blue-200 dark:bg-blue-900/30 dark:text-blue-400 dark:border-blue-800';
                                            $dotClass = 'bg-blue-500';
                                        } elseif (str_contains($label, 'Rejected')) {
                                            $statusClass = 'bg-rose-100 text-rose-800 border-rose-200 dark:bg-rose-900/30 dark:text-rose-400 dark:border-rose-800';
                                            $dotClass = 'bg-rose-500';
                                        } elseif (str_contains(strtolower($label), 'not applying') || str_contains(strtolower($label), 'not applied')) {
                                            $statusClass = 'bg-slate-100 text-slate-800 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700';
                                            $dotClass = 'bg-slate-400';
                                        }
                                        @endphp
                                        <div class="flex flex-col items-center gap-1.5">
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold border shadow-sm {{ $statusClass }}">
                                                <span class="w-1.5 h-1.5 rounded-full {{ $dotClass }} animate-pulse"></span>
                                                {{ $result['status_label'] }}
                                                @if(!empty($result['status_remarks_desc']))
                                                    <span class="opacity-80">({{ $result['status_remarks_desc'] }})</span>
                                                @endif
                                            </span>
                                            @if($result['show_correction_btn'] ?? false)
                                                <button type="button"
                                                    wire:click="correctBank({{ $index }})"
                                                    wire:loading.attr="disabled"
                                                    class="mt-1 inline-flex items-center gap-1 px-3 py-1 text-xs font-bold rounded-lg text-white bg-red-600 hover:bg-red-700 transition-colors shadow-sm focus:outline-none focus:ring-2 focus:ring-red-500">
                                                    Correct Bank
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        @endif
        @endif
    </div>

    {{-- Confirmation Modal --}}
    @if($showConfirmModal)
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-md overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <!-- Modal panel -->
        <div class="relative transform overflow-hidden rounded-3xl bg-white dark:bg-gray-850 text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-lg border border-gray-100 dark:border-gray-800">
            <!-- Content Header & Body -->
            <div class="px-6 pt-6 pb-5">
                <div class="flex items-start gap-4">
                    <!-- Warning Icon -->
                    <div class="flex h-12 w-12 flex-shrink-0 items-center justify-center rounded-2xl bg-amber-50 dark:bg-amber-950/30 text-amber-600 dark:text-amber-400 border border-amber-200/50 dark:border-amber-900/30">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                        </svg>
                    </div>
                    <div class="flex-1 min-w-0">
                        <h3 class="text-xl font-extrabold text-gray-900 dark:text-white tracking-wide" id="modal-title">
                            Confirm Bank Correction
                        </h3>
                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1 leading-relaxed">
                            Are you sure that the bank details is already corrected?
                        </p>

                        @if($confirmingIndex !== null && isset($trackResult[$confirmingIndex]))
                        @php $item = $trackResult[$confirmingIndex]; @endphp
                        
                        <!-- Grid Layout Details -->
                        <div class="mt-5 grid grid-cols-2 gap-y-4 gap-x-4 p-5 bg-slate-50/70 dark:bg-gray-900/40 rounded-2xl border border-gray-100 dark:border-gray-800 shadow-inner">
                            <div class="col-span-1">
                                <span class="block text-[10px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider">Applicant Name</span>
                                <span class="text-sm font-extrabold text-gray-900 dark:text-white mt-0.5 block truncate">{{ $item['member_name'] }}</span>
                            </div>
                            <div class="col-span-1">
                                <span class="block text-[10px] font-bold text-gray-400 dark:text-gray-550 uppercase tracking-wider">Application ID</span>
                                <span class="font-mono text-xs font-bold text-gray-800 dark:text-gray-200 mt-1 inline-block bg-white dark:bg-gray-800 px-2.5 py-0.5 rounded-lg border border-gray-200/80 dark:border-gray-700 shadow-sm">{{ $item['lgd_district_code'] }}{{ $item['application_id'] }}</span>
                            </div>
                            <div class="col-span-1">
                                <span class="block text-[10px] font-bold text-gray-400 dark:text-gray-550 uppercase tracking-wider">Aadhaar Number</span>
                                <span class="font-mono text-xs font-bold text-gray-700 dark:text-gray-300 mt-0.5 block">{{ $item['aadhaar_no'] ? \App\Helpers\PdfReceiptHelper::maskAadhaar($item['aadhaar_no']) : 'N/A' }}</span>
                            </div>
                            <div class="col-span-1">
                                <span class="block text-[10px] font-bold text-gray-400 dark:text-gray-550 uppercase tracking-wider">Mobile Number</span>
                                <span class="text-sm font-extrabold text-gray-800 dark:text-gray-300 mt-0.5 block">{{ $item['mobile_no'] }}</span>
                            </div>
                            <div class="col-span-2 pt-3 border-t border-gray-200/50 dark:border-gray-700/50">
                                <span class="block text-[10px] font-bold text-red-500 dark:text-red-400 uppercase tracking-wider">Current Status / Error</span>
                                <div class="mt-2 p-3.5 bg-red-50/50 dark:bg-red-950/20 rounded-xl border border-red-100/60 dark:border-red-900/30">
                                    <span class="text-xs font-extrabold text-red-600 dark:text-red-450 block leading-snug">
                                        {{ $item['status_remarks'] ?? $item['status_label'] }}
                                    </span>
                                    @if(!empty($item['status_remarks_desc']))
                                        <span class="text-[11px] font-bold text-gray-500 dark:text-gray-400 block mt-1.5 pt-1.5 border-t border-red-100/50 dark:border-red-900/20">
                                            Description: {{ $item['status_remarks_desc'] }}
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>
                        @endif
                    </div>
                </div>
            </div>
            <!-- Footer Action Bar -->
            <div class="bg-slate-50/70 dark:bg-gray-900/40 px-6 py-4 flex flex-row-reverse gap-3 border-t border-gray-100 dark:border-gray-800/80">
                <button type="button" wire:click="submitBankCorrection" wire:loading.attr="disabled" 
                    class="inline-flex justify-center rounded-xl bg-orange-600 hover:bg-orange-700 px-5 py-2.5 text-sm font-extrabold text-white shadow-sm transition-all duration-150 transform hover:scale-[1.02] active:scale-[0.98] focus:outline-none focus:ring-2 focus:ring-orange-500">
                    Confirm Correction
                </button>
                <button type="button" wire:click="closeConfirmModal" 
                    class="inline-flex justify-center rounded-xl bg-white dark:bg-gray-800 px-5 py-2.5 text-sm font-extrabold text-gray-700 dark:text-gray-300 shadow-sm ring-1 ring-inset ring-gray-300 dark:ring-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700 transition-all duration-150 transform hover:scale-[1.02] active:scale-[0.98]">
                    Cancel
                </button>
            </div>
        </div>
    </div>
    @endif



    <script>
        function validateTrackForm(event) {
            let dist = document.getElementById('selected_district').value;
            let type = document.getElementById('search_type').value;
            let val = document.getElementById('search_value').value.trim();

            let errorDistrict = document.getElementById('error-district');
            let errorValue = document.getElementById('error-value');

            if (errorDistrict) errorDistrict.innerText = '';
            if (errorValue) errorValue.innerText = '';

            let hasError = false;
            if (!dist) {
                if (errorDistrict) errorDistrict.innerText = 'Please select a district.';
                hasError = true;
            }
            if (!val) {
                if (errorValue) errorValue.innerText = 'Please enter a search value.';
                hasError = true;
            } else {
                if (type === 'aadhaar_no' && val.length !== 12) {
                    if (errorValue) errorValue.innerText = 'Aadhaar Number must be a 12-digit number.';
                    hasError = true;
                } else if (type === 'mobile_no' && val.length !== 10) {
                    if (errorValue) errorValue.innerText = 'Mobile Number must be a 10-digit number.';
                    hasError = true;
                } else if (type === 'epic_no') {
                    if (!/[A-Za-z]/.test(val)) {
                        if (errorValue) errorValue.innerText = 'EPIC Number must contain letter prefix (e.g. WBG0145612).';
                        hasError = true;
                    } else if (!/[0-9]/.test(val)) {
                        if (errorValue) errorValue.innerText = 'EPIC Number must contain numbers (e.g. WBG0145612).';
                        hasError = true;
                    } else if (val.length < 8 || val.length > 20) {
                        if (errorValue) errorValue.innerText = 'EPIC Number must be between 8 and 20 characters.';
                        hasError = true;
                    }
                } else if (type === 'application_id' && val.length !== 12) {
                    if (errorValue) errorValue.innerText = 'Application ID must be 12 digits.';
                    hasError = true;
                }
            }

            if (hasError) {
                event.preventDefault();
                event.stopImmediatePropagation();
                return false;
            }
            return true;
        }
    </script>
</div>
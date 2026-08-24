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
            <form wire:submit.prevent="track" class="space-y-4">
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
                            class="w-full px-4 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-orange-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white shadow-sm transition-all {{ $is_district_disabled ? 'bg-gray-200 dark:bg-gray-600 cursor-not-allowed text-gray-500' : '' }}">
                            <option value="">Select District</option>
                            @foreach($districts as $d)
                            <option value="{{ $d['lgd_code'] }}">{{ strtoupper($d['name']) }}</option>
                            @endforeach
                        </select>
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
                                         $lower = strtolower((string)$label);

                                         if (str_contains($lower, 'rejected') || str_contains($lower, 'bank validation faliure') || str_contains($lower, 'bank validation failure') || str_contains($lower, 'held') || str_contains($lower, 'exclusion')) {
                                             $statusClass = 'bg-rose-100 text-rose-800 border-rose-200 dark:bg-rose-900/30 dark:text-rose-400 dark:border-rose-800';
                                             $dotClass = 'bg-rose-500';
                                         } elseif (str_contains($lower, 'approve') || str_contains($lower, 'accepted')) {
                                             $statusClass = 'bg-emerald-100 text-emerald-800 border-emerald-200 dark:bg-emerald-900/30 dark:text-emerald-400 dark:border-emerald-800';
                                             $dotClass = 'bg-emerald-500';
                                         } elseif (str_contains($lower, 'revert') || str_contains($lower, 'further verification') || str_contains($lower, 'further verified') || str_contains($lower, 'enquiry')) {
                                             $statusClass = 'bg-amber-100 text-amber-800 border-amber-200 dark:bg-amber-900/30 dark:text-amber-400 dark:border-amber-800';
                                             $dotClass = 'bg-amber-500';
                                         } elseif (str_contains($lower, 'not applying') || str_contains($lower, 'not applied')) {
                                             $statusClass = 'bg-slate-100 text-slate-800 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700';
                                             $dotClass = 'bg-slate-400';
                                         } elseif (str_contains($lower, 'under process') || str_contains($lower, 'process')) {
                                             $statusClass = 'bg-blue-100 text-blue-800 border-blue-200 dark:bg-blue-900/30 dark:text-blue-400 dark:border-blue-800';
                                             $dotClass = 'bg-blue-500';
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

                                            @if(\App\Helpers\WorkFlowPermissionHelper::canSpecialPermissionAccess())
                                            <button type="button"
                                                wire:click="openPaymentModal({{ $index }})"
                                                wire:loading.attr="disabled"
                                                title="View Payment Details"
                                                class="mt-1 inline-flex items-center justify-center w-6 h-6 rounded-full text-blue-600 bg-blue-50 hover:bg-blue-100 border border-blue-200 dark:bg-blue-900/40 dark:text-blue-300 dark:border-blue-800 transition-all shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                </svg>
                                            </button>
                                            @endif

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
        <div class="relative transform overflow-hidden rounded-3xl bg-white dark:bg-gray-900 text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-lg border border-gray-150 dark:border-gray-850">
            <!-- Header Banner -->
            <div class="relative bg-gradient-to-r from-amber-500 to-orange-600 px-6 py-6 text-white">
                <div class="absolute inset-0 opacity-10" style="background-image: radial-gradient(circle at 100% 150%, #ffffff 24%, transparent 24%), radial-gradient(circle at 0% 0%, #ffffff 24%, transparent 24%); background-size: 20px 20px;"></div>
                <div class="relative z-10 flex items-center gap-4">
                    <div class="p-3 bg-white/15 backdrop-blur-md rounded-2xl border border-white/20">
                        <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-xl font-black tracking-wide leading-none">Confirm Bank Correction</h3>
                        <p class="text-xs text-orange-100 mt-1.5 font-medium">Are you sure that the bank details is already corrected?</p>
                    </div>
                </div>
            </div>

            <!-- Body Content -->
            <div class="p-6 space-y-5">
                @if($confirmingIndex !== null && isset($trackResult[$confirmingIndex]))
                @php $item = $trackResult[$confirmingIndex]; @endphp
                
                <!-- Information Cards Grid -->
                <div class="grid grid-cols-2 gap-4">
                    <!-- Applicant Name -->
                    <div class="col-span-1 p-3.5 bg-gray-50 dark:bg-gray-800/40 rounded-2xl border border-gray-100 dark:border-gray-800 shadow-sm flex items-center gap-3">
                        <div class="p-2 bg-amber-50 dark:bg-amber-900/20 text-amber-600 dark:text-amber-400 rounded-xl flex-shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                        </div>
                        <div class="min-w-0">
                            <span class="block text-[9px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-widest leading-none">Applicant Name</span>
                            <span class="text-sm font-extrabold text-gray-905 dark:text-white truncate block mt-1">{{ $item['member_name'] }}</span>
                        </div>
                    </div>

                    <!-- Application ID -->
                    <div class="col-span-1 p-3.5 bg-gray-50 dark:bg-gray-800/40 rounded-2xl border border-gray-100 dark:border-gray-800 shadow-sm flex items-center gap-3">
                        <div class="p-2 bg-blue-50 dark:bg-blue-900/20 text-blue-600 dark:text-blue-400 rounded-xl flex-shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                        </div>
                        <div class="min-w-0">
                            <span class="block text-[9px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-widest leading-none">Application ID</span>
                            <span class="font-mono text-xs font-black text-blue-600 dark:text-blue-400 block mt-1 truncate">{{ $item['lgd_district_code'] }}{{ $item['application_id'] }}</span>
                        </div>
                    </div>

                    <!-- Aadhaar Number -->
                    <div class="col-span-1 p-3.5 bg-gray-50 dark:bg-gray-800/40 rounded-2xl border border-gray-100 dark:border-gray-800 shadow-sm flex items-center gap-3">
                        <div class="p-2 bg-emerald-50 dark:bg-emerald-900/20 text-emerald-600 dark:text-emerald-400 rounded-xl flex-shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" /></svg>
                        </div>
                        <div class="min-w-0">
                            <span class="block text-[9px] font-bold text-gray-400 dark:text-gray-555 uppercase tracking-widest leading-none">Aadhaar Number</span>
                            <span class="font-mono text-xs font-bold text-gray-800 dark:text-gray-200 mt-1 block">{{ $item['aadhaar_no'] ? \App\Helpers\PdfReceiptHelper::maskAadhaar($item['aadhaar_no']) : 'N/A' }}</span>
                        </div>
                    </div>

                    <!-- Mobile Number -->
                    <div class="col-span-1 p-3.5 bg-gray-50 dark:bg-gray-800/40 rounded-2xl border border-gray-100 dark:border-gray-800 shadow-sm flex items-center gap-3">
                        <div class="p-2 bg-purple-50 dark:bg-purple-900/20 text-purple-600 dark:text-purple-400 rounded-xl flex-shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.94.725l.548 2.2a1 1 0 01-.321.988l-1.305.98a10.582 10.582 0 004.872 4.872l.98-1.305a1 1 0 01.988-.321l2.2.548a1 1 0 01.725.94V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" /></svg>
                        </div>
                        <div class="min-w-0">
                            <span class="block text-[9px] font-bold text-gray-400 dark:text-gray-555 uppercase tracking-widest leading-none">Mobile Number</span>
                            <span class="text-sm font-extrabold text-gray-850 dark:text-gray-300 block mt-1">{{ $item['mobile_no'] }}</span>
                        </div>
                    </div>
                </div>

                <!-- Error & Remarks Callout Box -->
                <div class="p-4 bg-red-50/50 dark:bg-red-950/15 rounded-2xl border border-red-100/70 dark:border-red-900/30 shadow-sm">
                    <span class="block text-[9px] font-bold text-red-550 dark:text-red-400 uppercase tracking-widest leading-none">Current Status / Error Details</span>
                    <span class="text-sm font-extrabold text-red-650 dark:text-red-400 block mt-2.5 leading-relaxed">
                        {{ $item['status_remarks'] ?? $item['status_label'] }}
                    </span>
                    @if(!empty($item['status_remarks_desc']))
                        <div class="mt-3 pt-2.5 border-t border-red-200/40 dark:border-red-900/20 flex gap-2">
                            <div class="text-red-500 font-extrabold text-[11px] uppercase tracking-wider">Reason:</div>
                            <div class="text-xs font-semibold text-gray-600 dark:text-gray-450 leading-relaxed">{{ $item['status_remarks_desc'] }}</div>
                        </div>
                    @endif
                </div>
                @endif
            </div>

            <!-- Footer Action Bar -->
            <div class="bg-gray-50/60 dark:bg-gray-950/20 px-6 py-4 flex flex-row-reverse gap-3 border-t border-gray-100 dark:border-gray-800">
                <button type="button" wire:click="submitBankCorrection" wire:loading.attr="disabled" 
                    class="inline-flex justify-center items-center px-6 py-3 text-sm font-extrabold text-white bg-gradient-to-r from-orange-600 to-amber-600 hover:from-orange-700 hover:to-amber-700 rounded-2xl shadow-md shadow-orange-600/10 hover:shadow-orange-700/20 transition-all duration-150 transform hover:-translate-y-0.5 active:translate-y-0 focus:outline-none">
                    Confirm Correction
                </button>
                <button type="button" wire:click="closeConfirmModal" 
                    class="inline-flex justify-center items-center px-6 py-3 text-sm font-bold text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 border border-gray-250 dark:border-gray-700 rounded-2xl hover:bg-gray-50 dark:hover:bg-gray-700 transition-all duration-150 transform hover:-translate-y-0.5 active:translate-y-0 focus:outline-none">
                    Cancel
                </button>
            </div>
        </div>
    </div>
    @endif

    {{-- Payment Details Modal --}}
    @if($showPaymentModal && $selectedPaymentData)
    <div class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <!-- Backdrop -->
            <div class="fixed inset-0 transition-opacity bg-slate-900/75" wire:click="closePaymentModal"></div>

            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

            <!-- Modal Content Card -->
            <div class="relative z-10 inline-block w-full max-w-sm p-6 my-8 overflow-hidden text-left align-middle transition-all transform bg-white dark:bg-slate-800 rounded-2xl shadow-2xl border-2 border-slate-200 dark:border-slate-700">
                <!-- Header -->
                <div class="flex items-center justify-between pb-4 border-b border-slate-200 dark:border-slate-700">
                    <div class="flex items-center gap-3">
                        <div class="flex items-center justify-center w-10 h-10 rounded-xl bg-blue-600 text-white font-bold shadow-md shadow-blue-500/30">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-base font-extrabold text-slate-900 dark:text-white">Payment Details</h3>
                        </div>
                    </div>
                    <button type="button" wire:click="closePaymentModal" class="p-2 text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-700 transition-colors">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Body: ONLY Payment Status -->
                <div class="mt-6 flex flex-col items-center justify-center py-4">
                    <span class="text-xs font-black uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-3">Payment Status</span>

                    @if(($selectedPaymentData['payment_desc'] ?? '') === 'Success' || ($selectedPaymentData['payment_code'] ?? '') === '00')
                    <span class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full text-sm font-extrabold bg-emerald-100 text-emerald-900 border border-emerald-300 shadow-sm">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-600 animate-pulse"></span>
                        Success
                    </span>
                    @elseif(($selectedPaymentData['payment_desc'] ?? '') === 'Pending' || empty($selectedPaymentData['payment_code']))
                    <span class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full text-sm font-extrabold bg-amber-100 text-amber-900 border border-amber-300 shadow-sm">
                        <span class="w-2.5 h-2.5 rounded-full bg-amber-600 animate-pulse"></span>
                        Pending
                    </span>
                    @else
                    <span class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full text-sm font-extrabold bg-rose-100 text-rose-900 border border-rose-300 shadow-sm">
                        <span class="w-2.5 h-2.5 rounded-full bg-rose-600 animate-pulse"></span>
                        {{ $selectedPaymentData['payment_desc'] ?? 'Discrepancy' }} @if(!empty($selectedPaymentData['payment_code'])) ({{ $selectedPaymentData['payment_code'] }}) @endif
                    </span>
                    @endif
                </div>

                <!-- Footer -->
                <div class="mt-6 flex justify-end">
                    <button type="button" wire:click="closePaymentModal" class="w-full py-2.5 text-xs font-extrabold text-white bg-slate-800 hover:bg-slate-900 dark:bg-slate-700 dark:hover:bg-slate-600 rounded-xl transition-all shadow-md">
                        Close
                    </button>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>
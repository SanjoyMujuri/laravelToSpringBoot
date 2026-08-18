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
                    Applicant Tracking Panel (New)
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
                            onchange="let err = document.getElementById('error-district'); if(err) err.innerText = ''"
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
                            oninput="let err = document.getElementById('error-value'); if(err) err.innerText = ''; this.value = this.value.replace(/[^0-9]/g, '')"
                            @elseif($search_type==='mobile_no' )
                            maxlength="10"
                            oninput="let err = document.getElementById('error-value'); if(err) err.innerText = ''; this.value = this.value.replace(/[^0-9]/g, '')"
                            @elseif($search_type==='epic_no' )
                            maxlength="20"
                            oninput="let err = document.getElementById('error-value'); if(err) err.innerText = ''; this.value = this.value.toUpperCase().replace(/[^A-Z0-9]/g, '')"
                            @elseif($search_type==='application_id' )
                            maxlength="12"
                            oninput="let err = document.getElementById('error-value'); if(err) err.innerText = ''; this.value = this.value.replace(/[^0-9]/g, '')"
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
                                    <th scope="col" class="px-6 py-3.5 whitespace-nowrap">Block/Municipality Name</th>
                                    <th scope="col" class="px-6 py-3.5 whitespace-nowrap">Panchayat/Ward Name</th>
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
                                        {{ $result['blockMcName'] }}
                                    </td>
                                    <td class="px-6 py-4 font-medium text-gray-600 dark:text-gray-400 whitespace-nowrap">
                                        {{ $result['gpWardName'] }}
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        @php
                                        $statusClass = 'bg-gray-100 text-gray-800 border-gray-200 dark:bg-gray-700 dark:text-gray-300 dark:border-gray-600';
                                        $dotClass = 'bg-gray-400';
                                        $label = $result['status_label'] ?? '';

                                        if ($label === 'Approved') {
                                        $statusClass = 'bg-emerald-100 text-emerald-800 border-emerald-200 dark:bg-emerald-900/30 dark:text-emerald-400 dark:border-emerald-800';
                                        $dotClass = 'bg-emerald-500';
                                        } elseif ($label === 'Approved In Lot - Approved') {
                                        $statusClass = 'bg-emerald-100 text-emerald-800 border-emerald-200 dark:bg-emerald-900/30 dark:text-emerald-400 dark:border-emerald-800';
                                        $dotClass = 'bg-emerald-500';
                                        } elseif (str_contains($label, 'Further Verification')) {
                                        $statusClass = 'bg-amber-100 text-amber-800 border-amber-200 dark:bg-amber-900/30 dark:text-amber-400 dark:border-amber-800';
                                        $dotClass = 'bg-amber-500';
                                        } elseif ($label === 'Approved In Lot - Enquiry Pending') {
                                        $statusClass = 'bg-purple-100 text-purple-800 border-purple-200 dark:bg-purple-900/30 dark:text-purple-400 dark:border-purple-800';
                                        $dotClass = 'bg-purple-500';
                                        } elseif ($label === 'Approved In Lot - Verification Pending') {
                                        $statusClass = 'bg-teal-100 text-teal-800 border-teal-200 dark:bg-teal-900/30 dark:text-teal-400 dark:border-teal-800';
                                        $dotClass = 'bg-teal-500';
                                        } elseif ($label === 'Approved In Lot - Final Approval Pending') {
                                        $statusClass = 'bg-indigo-100 text-indigo-800 border-indigo-200 dark:bg-indigo-900/30 dark:text-indigo-400 dark:border-indigo-800';
                                        $dotClass = 'bg-indigo-500';
                                        } elseif ($label === 'Approved In Lot - Reverted for Enquiry') {
                                        $statusClass = 'bg-orange-100 text-orange-800 border-orange-200 dark:bg-orange-900/30 dark:text-orange-400 dark:border-orange-800';
                                        $dotClass = 'bg-orange-500';
                                        } elseif ($label === 'Enquiry Pending') {
                                        $statusClass = 'bg-cyan-100 text-cyan-800 border-cyan-200 dark:bg-cyan-900/30 dark:text-cyan-400 dark:border-cyan-800';
                                        $dotClass = 'bg-cyan-500';
                                        } elseif ($label === 'Verification Pending') {
                                        $statusClass = 'bg-teal-100 text-teal-800 border-teal-200 dark:bg-teal-900/30 dark:text-teal-400 dark:border-teal-800';
                                        $dotClass = 'bg-teal-500';
                                        } elseif ($label === 'Final Approval Pending') {
                                        $statusClass = 'bg-indigo-100 text-indigo-800 border-indigo-200 dark:bg-indigo-900/30 dark:text-indigo-400 dark:border-indigo-800';
                                        $dotClass = 'bg-indigo-500';
                                        } elseif ($label === 'Reverted for Enquiry') {
                                        $statusClass = 'bg-orange-100 text-orange-800 border-orange-200 dark:bg-orange-900/30 dark:text-orange-400 dark:border-orange-800';
                                        $dotClass = 'bg-orange-500';
                                        } elseif ($label === 'In Process') {
                                        $statusClass = 'bg-blue-100 text-blue-800 border-blue-200 dark:bg-blue-900/30 dark:text-blue-400 dark:border-blue-800';
                                        $dotClass = 'bg-blue-500';
                                        } elseif ($label === 'Rejected') {
                                        $statusClass = 'bg-rose-100 text-rose-800 border-rose-200 dark:bg-rose-900/30 dark:text-rose-400 dark:border-rose-800';
                                        $dotClass = 'bg-rose-500';
                                        } elseif ($label === 'Not applied for AY') {
                                        $statusClass = 'bg-slate-100 text-slate-800 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700';
                                        $dotClass = 'bg-slate-400';
                                        } elseif ($label === 'Payment Failed') {
                                        $statusClass = 'bg-rose-100 text-rose-800 border-rose-200 dark:bg-rose-900/30 dark:text-rose-400 dark:border-rose-800';
                                        $dotClass = 'bg-rose-500';
                                        }
                                        @endphp
                                        <div class="flex flex-col items-center gap-1.5">
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold border shadow-sm {{ $statusClass }}">
                                                <span class="w-1.5 h-1.5 rounded-full {{ $dotClass }} animate-pulse"></span>
                                                {{ $result['status_label'] }}
                                            </span>
                                            @if(!empty($result['show_pay_details']))
                                            <button type="button"
                                                wire:click="showPaymentDetails('{{ $result['member_id'] }}', '{{ str_replace("'", "\\'", $result['member_name']) }}')"
                                                class="inline-flex items-center gap-1 px-2.5 py-1 bg-blue-600 hover:bg-blue-700 text-white text-[10px] font-bold rounded shadow transition-all duration-200">
                                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                </svg>
                                                <span>Payment Details</span>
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

    {{-- Payment Details Dialog Modal --}}
    @if($showPaymentModal)
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm overflow-y-auto">
        <div class="relative w-full max-w-lg bg-white dark:bg-gray-800 rounded-2xl shadow-2xl border border-gray-100 dark:border-gray-700 overflow-hidden transform transition-all">
            {{-- Modal Header --}}
            <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700 bg-gradient-to-r from-blue-600 to-indigo-600 flex justify-between items-center text-white">
                <div>
                    <h3 class="text-base font-bold">Cross Check Payment Details</h3>
                    <p class="text-blue-100 text-xs mt-0.5">Member: {{ $selectedMemberName }}</p>
                </div>
                <button type="button" wire:click="closePaymentModal" class="text-blue-100 hover:text-white transition-colors duration-150">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            {{-- Modal Body --}}
            <div class="p-6 space-y-4">
                @if($paymentDetails)
                <div class="space-y-4">
                    <div class="p-4 bg-gray-50 dark:bg-gray-900 rounded-xl border border-gray-100 dark:border-gray-800 space-y-3">
                        @if($paymentDetails['has_payment_status'])
                        <div>
                            <span class="block text-[10px] font-extrabold text-gray-400 dark:text-gray-500 uppercase tracking-wider mb-0.5">Payment Status</span>
                            <span class="text-sm font-bold text-gray-900 dark:text-white">{{ $paymentDetails['payment_status_text'] }}</span>
                        </div>
                        @else
                        <div>
                            <span class="block text-[10px] font-extrabold text-gray-400 dark:text-gray-500 uppercase tracking-wider mb-0.5">Aadhaar Seeding Status</span>
                            <span class="text-sm font-bold text-gray-900 dark:text-white">{{ $paymentDetails['aadhaar_seeding_status_text'] }}</span>
                        </div>
                        <div>
                            <span class="block text-[10px] font-extrabold text-gray-400 dark:text-gray-500 uppercase tracking-wider mb-0.5">Aadhaar Seeding Remarks</span>
                            <span class="text-sm font-bold text-gray-900 dark:text-white">{{ $paymentDetails['aadhaar_seeding_remarks'] }}</span>
                        </div>
                        @endif
                    </div>
                </div>
                @else
                <div class="flex flex-col items-center justify-center py-6">
                    <svg class="animate-spin w-8 h-8 text-blue-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span class="text-xs text-gray-500 mt-2">Loading details...</span>
                </div>
                @endif
            </div>

            {{-- Modal Footer --}}
            <div class="flex items-center justify-end gap-3 px-6 py-4 bg-gray-50 dark:bg-gray-900/50 border-t border-gray-100 dark:border-gray-700">
                <button type="button" wire:click="closePaymentModal"
                    class="px-4 py-2 border border-gray-300 hover:bg-gray-50 text-gray-700 dark:text-gray-300 dark:border-gray-600 dark:hover:bg-gray-700 text-sm font-semibold rounded-lg shadow-sm transition-all duration-150">
                    Close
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

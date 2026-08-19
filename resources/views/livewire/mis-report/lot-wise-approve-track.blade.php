<div class="w-full space-y-4" wire:loading.class="opacity-60">
    {{-- Loading bar --}}
    <div wire:loading.flex wire:target="track"
        class="h-1 w-full bg-gradient-to-r from-[#1e3a5f] via-[#2563eb] to-[#60a5fa]
               animate-pulse rounded-t-2xl fixed top-0 left-0 z-50">
    </div>

    {{-- Main Card --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden mt-4">

        {{-- Card Header --}}
        <div class="px-6 py-4 flex flex-wrap items-center justify-between gap-3"
            style="background: linear-gradient(135deg, #1e3a5f 0%, #2563eb 50%, #60a5fa 100%);">
            <div>
                <h2 class="text-base font-bold text-white flex items-center gap-2">
                    <svg class="w-5 h-5 opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    Lot-Wise Approve Track
                </h2>
                <p class="text-blue-100 text-xs mt-0.5">
                    Track application status using Aadhaar Number
                </p>
            </div>
        </div>

        {{-- Form Section --}}
        <div class="p-6 bg-gray-50 dark:bg-gray-800/50 border-b border-gray-100 dark:border-gray-700">
            <form wire:submit.prevent="track" class="flex flex-col md:flex-row gap-4 items-end">
                <div class="w-full max-w-sm">
                    <label for="month" class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">
                        Month <span class="text-red-500">*</span>
                    </label>
                    <select id="paymentMonth" wire:model.live="paymentMonth"
                        class="w-full px-4 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-orange-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white shadow-sm transition-all" required>
                        @foreach($paymentMonths as $key => $value)
                        <option value="{{ $key }}">{{ $value }}</option>
                        @endforeach
                    </select>
                    @error('paymentMonth') <span class="text-red-500 text-xs mt-1 font-semibold">{{ $message }}</span> @enderror
                </div>
                <div class="w-full max-w-sm">
                    <label for="aadhaar_no" class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">
                        Aadhaar Number <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="aadhaar_no" wire:model="aadhaar_no" maxlength="12"
                        class="w-full px-4 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#2563eb] focus:border-[#2563eb] dark:bg-gray-700 dark:border-gray-600 dark:text-white shadow-sm transition-all"
                        placeholder="Enter 12-digit Aadhaar Number" required>
                    @error('aadhaar_no') <span class="text-red-500 text-xs mt-1 font-semibold">{{ $message }}</span> @enderror
                </div>
                <button type="submit" wire:loading.attr="disabled"
                    class="inline-flex items-center gap-2 px-5 py-2
                               bg-blue-600 hover:bg-blue-700 disabled:opacity-75 disabled:cursor-not-allowed text-white text-sm font-bold rounded-lg
                               shadow-sm transition-all duration-200 transform hover:scale-[1.02]
                               focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 w-full md:w-auto justify-center">
                    <!-- Loading Spinner -->
                    <svg wire:loading wire:target="track" class="animate-spin w-4 h-4 text-white" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <!-- Normal Icon -->
                    <svg wire:loading.remove wire:target="track" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                    <span>Track Status</span>
                </button>
            </form>
        </div>

        {{-- Results Section --}}
        @if($trackResult)
        <div class="p-6">
            <h3 class="text-lg font-bold text-gray-800 dark:text-gray-200 mb-6 flex items-center gap-2">
                <svg class="w-5 h-5 text-[#2563eb]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                Tracking Result
            </h3>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                {{-- Status Timeline --}}
                <div>
                    <h4 class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-4">Status Journey</h4>
                    <div class="relative border-l border-gray-200 dark:border-gray-700 ml-3 space-y-6">

                        {{-- Step 1: Applied --}}
                        <div class="relative pl-6">
                            @if($trackResult['applied'])
                            <span class="absolute -left-3 flex items-center justify-center w-6 h-6 bg-emerald-100 rounded-full ring-4 ring-white dark:ring-gray-800 dark:bg-emerald-900">
                                <svg class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path>
                                </svg>
                            </span>
                            <h5 class="text-sm font-bold text-gray-900 dark:text-white">Applied</h5>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Found in {{ $trackResult['month_name'] ?? '' }} Application List</p>
                            @else
                            <span class="absolute -left-3 flex items-center justify-center w-6 h-6 bg-red-100 rounded-full ring-4 ring-white dark:ring-gray-800 dark:bg-red-900">
                                <svg class="w-3.5 h-3.5 text-red-600 dark:text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M6 18L18 6M6 6l12 12"></path>
                                </svg>
                            </span>
                            <h5 class="text-sm font-bold text-gray-900 dark:text-white">Not Applied</h5>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Not found in any active zone.</p>
                            @endif
                        </div>

                        {{-- Step 2: Eligible --}}
                        <div class="relative pl-6">
                            @if($trackResult['eligible'])
                            <span class="absolute -left-3 flex items-center justify-center w-6 h-6 bg-emerald-100 rounded-full ring-4 ring-white dark:ring-gray-800 dark:bg-emerald-900">
                                <svg class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path>
                                </svg>
                            </span>
                            <h5 class="text-sm font-bold text-gray-900 dark:text-white">Eligible</h5>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Application passed all eligibility criteria</p>
                            @else
                            <span class="absolute -left-3 flex items-center justify-center w-6 h-6 {{ $trackResult['applied'] ? 'bg-red-100 dark:bg-red-900 text-red-600 dark:text-red-400' : 'bg-gray-100 dark:bg-gray-700 text-gray-400' }} rounded-full ring-4 ring-white dark:ring-gray-800">
                                @if($trackResult['applied'])
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M6 18L18 6M6 6l12 12"></path>
                                </svg>
                                @else
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4"></path>
                                </svg>
                                @endif
                            </span>
                            <h5 class="text-sm font-bold text-gray-900 dark:text-white {{ !$trackResult['applied'] ? 'opacity-50' : '' }}">
                                @if(isset($trackResult['bankStatus']) && !in_array($trackResult['bankStatus'], ['0', '00']))
                                    <span class="text-red-600 dark:text-red-400">Bank Validation Failed</span>
                                @else
                                    Eligible
                                @endif
                            </h5>
                            @if(isset($trackResult['bankStatus']) && !in_array($trackResult['bankStatus'], ['0', '00']))
                                <p class="text-xs text-red-500 dark:text-red-400 font-medium mt-0.5">Bank Validation Failed (Status: {{ $trackResult['bankStatus'] ?? 'N/A' }})</p>
                            @endif
                            @endif
                        </div>

                        {{-- Step 3: Lot Created (Month 7 only) --}}
                        @if(($paymentMonth ?? '7') == '7')
                        <div class="relative pl-6">
                            @if($trackResult['lot_created'])
                            <span class="absolute -left-3 flex items-center justify-center w-6 h-6 bg-emerald-100 rounded-full ring-4 ring-white dark:ring-gray-800 dark:bg-emerald-900">
                                <svg class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path>
                                </svg>
                            </span>
                            <h5 class="text-sm font-bold text-gray-900 dark:text-white">Lot Created</h5>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Lot No: <span class="font-semibold text-gray-700 dark:text-gray-300">{{ $trackResult['lot_no'] }}</span></p>
                            @else
                            <span class="absolute -left-3 flex items-center justify-center w-6 h-6 bg-gray-100 rounded-full ring-4 ring-white dark:ring-gray-800 dark:bg-gray-700">
                                <svg class="w-3 h-3 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4"></path>
                                </svg>
                            </span>
                            <h5 class="text-sm font-bold text-gray-500 dark:text-gray-400">Lot Created</h5>
                            @endif
                        </div>
                        @endif

                        {{-- Step 4: Approved --}}
                        <div class="relative pl-6">
                            @if($trackResult['approved'])
                            <span class="absolute -left-3 flex items-center justify-center w-6 h-6 bg-emerald-100 rounded-full ring-4 ring-white dark:ring-gray-800 dark:bg-emerald-900">
                                <svg class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path>
                                </svg>
                            </span>
                            <h5 class="text-sm font-bold text-gray-900 dark:text-white">Approved for Payment</h5>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                                @if(($paymentMonth ?? '7') == '8' && isset($trackResult['is_sent']) && !$trackResult['is_sent'])
                                    <span class="text-amber-600 font-semibold dark:text-amber-400">Still not send for payment</span>
                                @else
                                    Ready for {{ $trackResult['month_name'] ?? '' }} {{ ($paymentMonth ?? '7') == '7' ? 'lot ' : '' }}payment processing
                                @endif
                            </p>
                            @else
                            <span class="absolute -left-3 flex items-center justify-center w-6 h-6 bg-gray-100 rounded-full ring-4 ring-white dark:ring-gray-800 dark:bg-gray-700">
                                <svg class="w-3 h-3 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4"></path>
                                </svg>
                            </span>
                            <h5 class="text-sm font-bold text-gray-500 dark:text-gray-400">Approved for Payment</h5>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Details Panel --}}
                <div>
                    <h4 class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-4">Metadata & Details</h4>
                    <div class="bg-[#f8fafc] dark:bg-gray-800/80 rounded-xl p-5 border border-gray-100 dark:border-gray-700 shadow-inner text-sm text-gray-700 dark:text-gray-300">

                        <div class="grid grid-cols-2 gap-y-3 gap-x-4 mb-4">
                            <div>
                                <span class="block text-[10px] text-gray-500 uppercase font-semibold mb-0.5">Current Status</span>
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold {{ $trackResult['status'] === 'Bank Validation Failed' ? 'bg-red-100 text-red-800 border border-red-200 dark:bg-red-900/30 dark:text-red-400 dark:border-red-800' : 'bg-blue-100 text-blue-800 border border-blue-200' }}">
                                    {{ $trackResult['status'] }}
                                </span>
                            </div>

                            @if(isset($trackResult['bankStatus']) && $trackResult['bankStatus'] !== null)
                            <div>
                                <span class="block text-[10px] text-gray-500 uppercase font-semibold mb-0.5">Bank Validation</span>
                                @if(!in_array($trackResult['bankStatus'], ['0', '00']))
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold bg-red-100 text-red-800 border border-red-200 dark:bg-red-900/30 dark:text-red-400 dark:border-red-800">
                                        Failed (Status: {{ $trackResult['bankStatus'] }})
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200 dark:bg-emerald-900/30 dark:text-emerald-400 dark:border-emerald-800">
                                        Passed (Status: {{ $trackResult['bankStatus'] }})
                                    </span>
                                @endif
                            </div>
                            @endif

                            @if(isset($trackResult['priorityAdd']) && $trackResult['priorityAdd'] !== null)
                            <div>
                                <span class="block text-[10px] text-gray-500 uppercase font-semibold mb-0.5">Priority Add</span>
                                @if($trackResult['priorityAdd'])
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200 dark:bg-emerald-900/30 dark:text-emerald-400 dark:border-emerald-800">
                                        Yes
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-gray-100 text-gray-700 border border-gray-200 dark:bg-gray-700 dark:text-gray-300 dark:border-gray-600">
                                        No
                                    </span>
                                @endif
                            </div>
                            @endif

                            @if(isset($trackResult['priorityDelete']) && $trackResult['priorityDelete'] !== null)
                            <div>
                                <span class="block text-[10px] text-gray-500 uppercase font-semibold mb-0.5">Priority Delete</span>
                                @if($trackResult['priorityDelete'])
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold bg-rose-100 text-rose-800 border border-rose-200 dark:bg-rose-900/30 dark:text-rose-400 dark:border-rose-800">
                                        Yes
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-gray-100 text-gray-700 border border-gray-200 dark:bg-gray-700 dark:text-gray-300 dark:border-gray-600">
                                        No
                                    </span>
                                @endif
                            </div>
                            @endif

                            @if(($paymentMonth ?? '7') == '8')
                            <div>
                                <span class="block text-[10px] text-gray-500 uppercase font-semibold mb-0.5">Send Date</span>
                                @if(!empty($trackResult['sendDate']))
                                    <span class="font-medium text-gray-900 dark:text-white text-xs">
                                        {{ date('d-m-Y H:i', strtotime($trackResult['sendDate'])) !== '01-01-1970 00:00' ? date('d-m-Y h:i A', strtotime($trackResult['sendDate'])) : $trackResult['sendDate'] }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-amber-100 text-amber-800 border border-amber-200 dark:bg-amber-900/30 dark:text-amber-400 dark:border-amber-800">
                                        Still not send for payment
                                    </span>
                                @endif
                            </div>
                            @endif

                            @if(!empty($trackResult['lot_no']) && ($paymentMonth ?? '7') == '7')
                            <div>
                                <span class="block text-[10px] text-gray-500 uppercase font-semibold mb-0.5">Lot Number</span>
                                <span class="font-medium text-gray-900 dark:text-white">{{ $trackResult['lot_no'] }}</span>
                            </div>
                            @endif
                        </div>

                        @if($trackResult['applicant_details'])
                        <div class="mt-4 border-t border-gray-200 dark:border-gray-700 pt-4">
                            <span class="block text-[10px] text-gray-500 uppercase font-semibold mb-3 flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                </svg>
                                Applicant Details
                            </span>

                            <div class="grid grid-cols-2 gap-y-3 gap-x-4">
                                <div class="col-span-2 sm:col-span-1">
                                    <span class="block text-[10px] text-gray-500 font-semibold mb-0.5">Name</span>
                                    <span class="font-medium text-gray-900 dark:text-white">{{ $trackResult['applicant_details']['member_name'] }}</span>
                                </div>
                                <div class="col-span-2 sm:col-span-1">
                                    <span class="block text-[10px] text-gray-500 font-semibold mb-0.5">Family ID</span>
                                    <span class="font-medium text-gray-900 dark:text-white text-xs">{{ $trackResult['applicant_details']['family_id'] }}</span>
                                </div>
                                <div>
                                    <span class="block text-[10px] text-gray-500 font-semibold mb-0.5">Gender</span>
                                    <span class="font-medium text-gray-900 dark:text-white">{{ $trackResult['applicant_details']['gender'] }}</span>
                                </div>
                                <div>
                                    <span class="block text-[10px] text-gray-500 font-semibold mb-0.5">DOB</span>
                                    <span class="font-medium text-gray-900 dark:text-white">{{ $trackResult['applicant_details']['dob'] }}</span>
                                </div>
                                <div>
                                    <span class="block text-[10px] text-gray-500 font-semibold mb-0.5">Mobile</span>
                                    <span class="font-medium text-gray-900 dark:text-white">{{ $trackResult['applicant_details']['mobile_no'] }}</span>
                                </div>
                                <div>
                                    <span class="block text-[10px] text-gray-500 font-semibold mb-0.5">EPIC / Voter ID</span>
                                    <span class="font-medium text-gray-900 dark:text-white">{{ $trackResult['applicant_details']['epic_no'] }}</span>
                                </div>
                                <div class="col-span-2">
                                    <span class="block text-[10px] text-gray-500 font-semibold mb-0.5">eKYC Status</span>
                                    <span class="font-medium text-gray-900 dark:text-white">{{ $trackResult['applicant_details']['ekyc_status'] }}</span>
                                </div>
                            </div>
                        </div>
                        @endif

                        @if($trackResult['master_details'])
                        <div class="mt-4 border-t border-gray-200 dark:border-gray-700 pt-4">
                            <span class="block text-[10px] text-gray-500 uppercase font-semibold mb-2 flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"></path>
                                </svg>
                                Master Lot Payload
                            </span>
                            <div class="bg-gray-900 rounded-lg p-3 overflow-x-auto">
                                <pre class="text-[11px] text-green-400 font-mono leading-relaxed">{{ json_encode($trackResult['master_details'], JSON_PRETTY_PRINT) }}</pre>
                            </div>
                        </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Ineligibility Causes Alert --}}
            @if(count($errorCauses) > 0)
            <div class="mt-8 flex items-start gap-4 p-5 border border-red-200 bg-red-50 dark:bg-red-900/20 dark:border-red-800/30 rounded-xl">
                <div class="flex-shrink-0 mt-0.5">
                    <div class="w-8 h-8 flex items-center justify-center rounded-full bg-red-100 dark:bg-red-900/50">
                        <svg class="w-5 h-5 text-red-600 dark:text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                        </svg>
                    </div>
                </div>
                <div>
                    <h4 class="text-sm font-bold text-red-800 dark:text-red-400 mb-2">Ineligibility Causes</h4>
                    <ul class="list-disc pl-5 text-red-700 dark:text-red-300 text-xs sm:text-sm space-y-1.5 marker:text-red-400">
                        @foreach($errorCauses as $cause)
                        <li>{{ $cause }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
            @endif

            {{-- Not Applied Alert --}}
            @if(!$trackResult['applied'])
            <div class="mt-8 flex items-center gap-3 p-4 border border-yellow-200 bg-yellow-50 dark:bg-yellow-900/20 dark:border-yellow-800/30 rounded-xl text-yellow-800 dark:text-yellow-400 text-sm">
                <svg class="w-5 h-5 flex-shrink-0 text-yellow-600 dark:text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <span class="font-medium">{{ $trackResult['message'] }}</span>
            </div>
            @endif
        </div>
        @endif
    </div>
</div>
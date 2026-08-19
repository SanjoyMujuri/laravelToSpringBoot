<div class="w-full space-y-4" wire:loading.class="opacity-60">
    {{-- Loading bar --}}
    <div wire:loading.flex wire:target="track"
        class="h-1 w-full bg-blue-600 animate-pulse fixed top-0 left-0 z-50">
    </div>

    {{-- Main Card --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden mt-4">

        {{-- Card Header --}}
        <div class="px-6 py-4 bg-gradient-to-r from-slate-800 to-blue-600 text-white flex items-center justify-between">
            <div>
                <h2 class="text-base font-bold flex items-center gap-2">
                    <svg class="w-5 h-5 opacity-90" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    Lot-Wise Approve Track
                </h2>
                <p class="text-blue-100 text-xs mt-0.5">Track application status using Aadhaar Number</p>
            </div>
        </div>

        {{-- Form Section --}}
        <div class="p-6 bg-gray-50 border-b border-gray-200">
            <form wire:submit.prevent="track" class="flex flex-col sm:flex-row gap-4 items-end">
                <div class="w-full sm:w-48">
                    <label for="paymentMonth" class="block text-xs font-semibold text-gray-700 mb-1">
                        Month <span class="text-red-500">*</span>
                    </label>
                    <select id="paymentMonth" wire:model.live="paymentMonth"
                        class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 bg-white" required>
                        @foreach($paymentMonths as $key => $value)
                        <option value="{{ $key }}">{{ $value }}</option>
                        @endforeach
                    </select>
                    @error('paymentMonth') <span class="text-red-500 text-xs mt-1">{{ $message }}</span> @enderror
                </div>

                <div class="w-full sm:w-80">
                    <label for="aadhaar_no" class="block text-xs font-semibold text-gray-700 mb-1">
                        Aadhaar Number <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="aadhaar_no" wire:model="aadhaar_no" maxlength="12"
                        class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 bg-white"
                        placeholder="Enter 12-digit Aadhaar Number" required>
                    @error('aadhaar_no') <span class="text-red-500 text-xs mt-1">{{ $message }}</span> @enderror
                </div>

                <button type="submit" wire:loading.attr="disabled"
                    class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-lg shadow-sm transition-all flex items-center justify-center gap-2">
                    <svg wire:loading wire:target="track" class="animate-spin w-4 h-4 text-white" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span>Track Status</span>
                </button>
            </form>
        </div>

        {{-- Results Section --}}
        @if($trackResult)
        <div class="p-6 space-y-6">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                {{-- Status Journey Timeline --}}
                <div class="bg-gray-50 p-5 rounded-xl border border-gray-200">
                    <h4 class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-4">Status Journey</h4>
                    <div class="relative border-l-2 border-gray-300 ml-3 space-y-5">

                        {{-- Step 1: Applied --}}
                        <div class="relative pl-6">
                            @if($trackResult['applied'])
                                <span class="absolute -left-[13px] top-0 flex items-center justify-center w-6 h-6 bg-emerald-500 text-white rounded-full text-xs font-bold">✓</span>
                                <h5 class="text-sm font-bold text-gray-800">Applied</h5>
                                <p class="text-xs text-gray-500">Found in {{ $trackResult['month_name'] ?? '' }} Application List</p>
                            @else
                                <span class="absolute -left-[13px] top-0 flex items-center justify-center w-6 h-6 bg-red-500 text-white rounded-full text-xs font-bold">✕</span>
                                <h5 class="text-sm font-bold text-gray-800">Not Applied</h5>
                                <p class="text-xs text-gray-500">Not found in applied list.</p>
                            @endif
                        </div>

                        {{-- Step 2: Eligible --}}
                        <div class="relative pl-6">
                            @if($trackResult['status'] === 'Bank Validation Failed')
                                <span class="absolute -left-[13px] top-0 flex items-center justify-center w-6 h-6 bg-red-500 text-white rounded-full text-xs font-bold">✕</span>
                                <h5 class="text-sm font-bold text-red-600">Bank Validation Failed</h5>
                                <p class="text-xs text-red-500">Bank validation check failed</p>
                            @elseif($trackResult['eligible'])
                                <span class="absolute -left-[13px] top-0 flex items-center justify-center w-6 h-6 bg-emerald-500 text-white rounded-full text-xs font-bold">✓</span>
                                <h5 class="text-sm font-bold text-gray-800">Eligible</h5>
                                <p class="text-xs text-gray-500">Passed all eligibility checks</p>
                            @else
                                <span class="absolute -left-[13px] top-0 flex items-center justify-center w-6 h-6 {{ $trackResult['applied'] ? 'bg-red-500 text-white' : 'bg-gray-300 text-gray-600' }} rounded-full text-xs font-bold">
                                    {{ $trackResult['applied'] ? '✕' : '-' }}
                                </span>
                                <h5 class="text-sm font-bold {{ $trackResult['applied'] ? 'text-red-600' : 'text-gray-400' }}">
                                    {{ $trackResult['applied'] ? 'Not Eligible' : 'Eligible' }}
                                </h5>
                            @endif
                        </div>

                        {{-- Step 3: Lot Created (Month 7 only) --}}
                        @if(($paymentMonth ?? '7') == '7')
                        <div class="relative pl-6">
                            @if($trackResult['lot_created'])
                                <span class="absolute -left-[13px] top-0 flex items-center justify-center w-6 h-6 bg-emerald-500 text-white rounded-full text-xs font-bold">✓</span>
                                <h5 class="text-sm font-bold text-gray-800">Lot Created</h5>
                                <p class="text-xs text-gray-500">Lot No: <span class="font-semibold text-gray-700">{{ $trackResult['lot_no'] }}</span></p>
                            @else
                                <span class="absolute -left-[13px] top-0 flex items-center justify-center w-6 h-6 bg-gray-300 text-gray-600 rounded-full text-xs font-bold">-</span>
                                <h5 class="text-sm font-bold text-gray-400">Lot Created</h5>
                            @endif
                        </div>
                        @endif

                        {{-- Step 4: Approved --}}
                        <div class="relative pl-6">
                            @if($trackResult['approved'])
                                <span class="absolute -left-[13px] top-0 flex items-center justify-center w-6 h-6 bg-emerald-500 text-white rounded-full text-xs font-bold">✓</span>
                                <h5 class="text-sm font-bold text-gray-800">Approved for Payment</h5>
                                <p class="text-xs text-gray-500">
                                    @if(($paymentMonth ?? '7') == '8' && isset($trackResult['is_sent']) && !$trackResult['is_sent'])
                                        <span class="text-amber-600 font-medium">Still not sent for payment</span>
                                    @else
                                        Ready for {{ $trackResult['month_name'] ?? '' }} payment processing
                                    @endif
                                </p>
                            @else
                                <span class="absolute -left-[13px] top-0 flex items-center justify-center w-6 h-6 bg-gray-300 text-gray-600 rounded-full text-xs font-bold">-</span>
                                <h5 class="text-sm font-bold text-gray-400">Approved for Payment</h5>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Metadata & Details --}}
                <div class="bg-gray-50 p-5 rounded-xl border border-gray-200 text-xs space-y-4">
                    <h4 class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Metadata & Details</h4>

                    <div class="grid grid-cols-2 gap-3 pb-3 border-b border-gray-200">
                        <div>
                            <span class="block text-gray-500 font-medium">Current Status</span>
                            <span class="inline-block mt-0.5 px-2 py-0.5 rounded text-xs font-bold {{ $trackResult['status'] === 'Bank Validation Failed' || $trackResult['status'] === 'Not Eligible' ? 'bg-red-100 text-red-800' : ($trackResult['eligible'] ? 'bg-emerald-100 text-emerald-800' : 'bg-blue-100 text-blue-800') }}">
                                {{ $trackResult['status'] }}
                            </span>
                        </div>

                        @if(isset($trackResult['bankStatus']) && $trackResult['bankStatus'] !== null)
                        <div>
                            <span class="block text-gray-500 font-medium">Bank Validation</span>
                            @if(!in_array($trackResult['bankStatus'], ['0', '00']))
                                <span class="inline-block mt-0.5 px-2 py-0.5 rounded text-xs font-bold bg-red-100 text-red-800">Failed</span>
                            @else
                                <span class="inline-block mt-0.5 px-2 py-0.5 rounded text-xs font-bold bg-emerald-100 text-emerald-800">Passed</span>
                            @endif
                        </div>
                        @endif

                        @if(isset($trackResult['priorityAdd']) && $trackResult['priorityAdd'] !== null)
                        <div>
                            <span class="block text-gray-500 font-medium">Priority Add</span>
                            <span class="font-semibold {{ $trackResult['priorityAdd'] ? 'text-emerald-700' : 'text-gray-700' }}">
                                {{ $trackResult['priorityAdd'] ? 'Yes' : 'No' }}
                            </span>
                        </div>
                        @endif

                        @if(isset($trackResult['priorityDelete']) && $trackResult['priorityDelete'] !== null)
                        <div>
                            <span class="block text-gray-500 font-medium">Priority Delete</span>
                            <span class="font-semibold {{ $trackResult['priorityDelete'] ? 'text-red-700' : 'text-gray-700' }}">
                                {{ $trackResult['priorityDelete'] ? 'Yes' : 'No' }}
                            </span>
                        </div>
                        @endif

                        @if(($paymentMonth ?? '7') == '8')
                        <div>
                            <span class="block text-gray-500 font-medium">Send Date</span>
                            @if(!empty($trackResult['sendDate']))
                                <span class="font-medium text-gray-800">
                                    {{ date('d-m-Y H:i', strtotime($trackResult['sendDate'])) !== '01-01-1970 00:00' ? date('d-m-Y h:i A', strtotime($trackResult['sendDate'])) : $trackResult['sendDate'] }}
                                </span>
                            @else
                                <span class="text-amber-700 font-medium">Still not sent for payment</span>
                            @endif
                        </div>
                        @endif

                        @if(!empty($trackResult['lot_no']) && ($paymentMonth ?? '7') == '7')
                        <div>
                            <span class="block text-gray-500 font-medium">Lot Number</span>
                            <span class="font-semibold text-gray-800">{{ $trackResult['lot_no'] }}</span>
                        </div>
                        @endif
                    </div>

                    @if($trackResult['applicant_details'])
                    <div>
                        <h5 class="font-bold text-gray-700 mb-2">Applicant Details</h5>
                        <div class="grid grid-cols-2 gap-2 text-gray-700">
                            <div><span class="text-gray-500">Name:</span> <span class="font-semibold">{{ $trackResult['applicant_details']['member_name'] }}</span></div>
                            <div><span class="text-gray-500">Family ID:</span> <span class="font-semibold">{{ $trackResult['applicant_details']['family_id'] }}</span></div>
                            <div><span class="text-gray-500">Gender:</span> <span class="font-semibold">{{ $trackResult['applicant_details']['gender'] }}</span></div>
                            <div><span class="text-gray-500">DOB:</span> <span class="font-semibold">{{ $trackResult['applicant_details']['dob'] }}</span></div>
                            <div><span class="text-gray-500">Mobile:</span> <span class="font-semibold">{{ $trackResult['applicant_details']['mobile_no'] }}</span></div>
                            <div><span class="text-gray-500">EPIC:</span> <span class="font-semibold">{{ $trackResult['applicant_details']['epic_no'] }}</span></div>
                            <div class="col-span-2"><span class="text-gray-500">eKYC:</span> <span class="font-semibold">{{ $trackResult['applicant_details']['ekyc_status'] }}</span></div>
                        </div>
                    </div>
                    @endif

                    @if($trackResult['master_details'])
                    <div class="pt-3 border-t border-gray-200">
                        <h5 class="font-bold text-gray-700 mb-2">Master Lot Payload</h5>
                        <div class="bg-gray-900 rounded-lg p-3 overflow-x-auto">
                            <pre class="text-[11px] text-green-400 font-mono leading-relaxed">{{ json_encode($trackResult['master_details'], JSON_PRETTY_PRINT) }}</pre>
                        </div>
                    </div>
                    @endif
                </div>

            </div>

            {{-- Ineligibility Causes Alert --}}
            @if(count($errorCauses) > 0)
            <div class="p-4 border border-red-200 bg-red-50 rounded-xl text-xs">
                <h4 class="font-bold text-red-800 mb-1">Ineligibility Causes</h4>
                <ul class="list-disc pl-4 text-red-700 space-y-1">
                    @foreach($errorCauses as $cause)
                    <li>{{ $cause }}</li>
                    @endforeach
                </ul>
            </div>
            @endif

            {{-- Not Applied Alert --}}
            @if(!$trackResult['applied'])
            <div class="p-4 border border-yellow-200 bg-yellow-50 rounded-xl text-yellow-800 text-xs">
                <span>{{ $trackResult['message'] }}</span>
            </div>
            @endif

        </div>
        @endif

    </div>
</div>
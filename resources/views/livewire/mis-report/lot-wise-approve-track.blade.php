<div class="w-full space-y-4" wire:loading.class="opacity-60">
    {{-- Loading bar --}}
    <div wire:loading.flex wire:target="track"
        class="h-1 w-full bg-gradient-to-r from-[#1e3a5f] via-[#2563eb] to-[#60a5fa]
               animate-pulse rounded-t-2xl fixed top-0 left-0 z-50">
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden mt-4 p-6">
        <h2 class="text-xl font-bold text-gray-800 dark:text-gray-200 mb-4">Lot-Wise Approve Track</h2>

        <form wire:submit.prevent="track" class="flex gap-4 items-end">
            <div class="w-full max-w-sm">
                <label for="aadhaar_no" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Aadhaar Number <span class="text-red-500">*</span></label>
                <input type="text" id="aadhaar_no" wire:model.defer="aadhaar_no" maxlength="12"
                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                       placeholder="Enter 12-digit Aadhaar Number" required>
                @error('aadhaar_no') <span class="text-red-500 text-xs mt-1">{{ $message }}</span> @enderror
            </div>
            
            <button type="submit"
                    class="px-6 py-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-lg shadow-md transition-colors duration-200">
                Track Status
            </button>
        </form>
    </div>

    @if($trackResult)
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden mt-4 p-6">
            <h3 class="text-lg font-bold text-gray-800 dark:text-gray-200 mb-4 border-b pb-2">Tracking Result</h3>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <h4 class="text-sm font-semibold text-gray-500 uppercase tracking-wider mb-2">Status Overview</h4>
                    <ul class="space-y-3">
                        <li class="flex items-center">
                            @if($trackResult['applied'])
                                <svg class="w-5 h-5 text-green-500 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                            @else
                                <svg class="w-5 h-5 text-red-500 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                            @endif
                            <span class="font-medium text-gray-700 dark:text-gray-300">Applied</span>
                        </li>
                        
                        <li class="flex items-center">
                            @if($trackResult['eligible'])
                                <svg class="w-5 h-5 text-green-500 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                            @else
                                <svg class="w-5 h-5 text-red-500 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                            @endif
                            <span class="font-medium text-gray-700 dark:text-gray-300">Eligible</span>
                        </li>

                        @if($trackResult['eligible'])
                        <li class="flex items-center">
                            @if($trackResult['lot_created'])
                                <svg class="w-5 h-5 text-green-500 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                            @else
                                <svg class="w-5 h-5 text-gray-400 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            @endif
                            <span class="font-medium text-gray-700 dark:text-gray-300">Lot Created</span>
                        </li>
                        
                        <li class="flex items-center">
                            @if($trackResult['approved'])
                                <svg class="w-5 h-5 text-green-500 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                            @else
                                <svg class="w-5 h-5 text-gray-400 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            @endif
                            <span class="font-medium text-gray-700 dark:text-gray-300">Approved for July Lot Payment</span>
                        </li>
                        @endif
                    </ul>
                </div>
                
                <div>
                    <h4 class="text-sm font-semibold text-gray-500 uppercase tracking-wider mb-2">Details</h4>
                    <div class="bg-gray-50 dark:bg-gray-700 rounded-lg p-4 text-sm text-gray-700 dark:text-gray-300">
                        <p class="mb-2"><span class="font-medium">Current Status:</span> <span class="px-2 py-1 bg-blue-100 text-blue-800 rounded font-semibold">{{ $trackResult['status'] }}</span></p>
                        
                        @if($trackResult['zone'])
                            <p class="mb-2"><span class="font-medium">Zone:</span> {{ $trackResult['zone'] }}</p>
                        @endif
                        
                        @if($trackResult['lot_no'])
                            <p class="mb-2"><span class="font-medium">Lot No:</span> {{ $trackResult['lot_no'] }}</p>
                        @endif

                        @if($trackResult['master_details'])
                            <p class="mb-1 mt-3 font-medium border-b border-gray-200 dark:border-gray-600 pb-1">Master Lot Details:</p>
                            <pre class="whitespace-pre-wrap text-xs bg-gray-100 dark:bg-gray-800 p-2 rounded mt-1 max-h-48 overflow-y-auto">{{ json_encode($trackResult['master_details'], JSON_PRETTY_PRINT) }}</pre>
                        @endif
                    </div>
                </div>
            </div>

            @if(count($errorCauses) > 0)
                <div class="mt-6 p-4 border border-red-200 bg-red-50 rounded-lg">
                    <h4 class="text-red-800 font-bold mb-2 flex items-center">
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                        Ineligibility Causes:
                    </h4>
                    <ul class="list-disc pl-5 text-red-700 text-sm space-y-1">
                        @foreach($errorCauses as $cause)
                            <li>{{ $cause }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            
            @if(!$trackResult['applied'])
                <div class="mt-6 p-4 border border-yellow-200 bg-yellow-50 rounded-lg text-yellow-800 text-sm">
                    {{ $trackResult['message'] }}
                </div>
            @endif
        </div>
    @endif
</div>

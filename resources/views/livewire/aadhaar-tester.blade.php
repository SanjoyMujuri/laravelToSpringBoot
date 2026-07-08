<div class="max-w-7xl mx-auto p-4 sm:p-6">
    <div class="bg-white rounded-xl shadow-lg dark:bg-gray-800 border border-gray-100 dark:border-gray-700 overflow-hidden">
        
        <div class="px-6 py-5 border-b border-gray-100 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-800/50">
            <h3 class="text-xl font-bold text-gray-800 dark:text-white flex items-center gap-2">
                <svg class="w-6 h-6 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"></path></svg>
                Aadhaar API Live Tester
            </h3>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Test and inspect the live responses directly from the Aadhaar duplicate checker API.</p>
        </div>

        <div class="p-6">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
                
                <!-- Left Column: Input and Buttons -->
                <div class="lg:col-span-4 space-y-6">
                    <div>
                        <label for="aadhaar" class="block mb-2 text-sm font-semibold text-gray-900 dark:text-gray-300">
                            Aadhaar Number
                        </label>
                        <input type="text" id="aadhaar" wire:model.defer="aadhaar" 
                            class="bg-gray-50 border border-gray-300 text-gray-900 text-lg rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-3 shadow-sm dark:bg-gray-900 dark:border-gray-600 dark:placeholder-gray-400 dark:text-white dark:focus:ring-blue-500 dark:focus:border-blue-500 transition-colors" 
                            placeholder="Enter 12 digit Aadhaar"
                            maxlength="12">
                    </div>

                    <div class="flex flex-col space-y-3 pt-2">
                        <button wire:click="validateAadhaar" type="button" class="group relative flex items-center justify-center w-full text-white bg-gradient-to-r from-blue-500 to-blue-600 hover:from-blue-600 hover:to-blue-700 focus:ring-4 focus:ring-blue-300 font-medium rounded-lg text-sm px-5 py-3 dark:focus:ring-blue-800 transition-all shadow-md hover:shadow-lg">
                            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            Validate Format
                        </button>
                        
                        <button wire:click="checkDuplicate" type="button" class="group relative flex items-center justify-center w-full text-white bg-gradient-to-r from-indigo-500 to-indigo-600 hover:from-indigo-600 hover:to-indigo-700 focus:ring-4 focus:ring-indigo-300 font-medium rounded-lg text-sm px-5 py-3 dark:focus:ring-indigo-800 transition-all shadow-md hover:shadow-lg">
                            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2M8 7H6a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2v-2"></path></svg>
                            Check Duplicate (Helper)
                        </button>
                        
                        <button wire:click="checkRevertedDuplicate" type="button" class="group relative flex items-center justify-center w-full text-white bg-gradient-to-r from-amber-500 to-amber-600 hover:from-amber-600 hover:to-amber-700 focus:ring-4 focus:ring-amber-300 font-medium rounded-lg text-sm px-5 py-3 dark:focus:ring-amber-800 transition-all shadow-md hover:shadow-lg">
                            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                            Check Reverted Duplicate
                        </button>
                        
                        <div class="relative py-2">
                            <div class="absolute inset-0 flex items-center">
                                <div class="w-full border-t border-gray-200 dark:border-gray-700"></div>
                            </div>
                            <div class="relative flex justify-center">
                                <span class="bg-white dark:bg-gray-800 px-3 text-xs uppercase font-medium text-gray-400 tracking-wider">or</span>
                            </div>
                        </div>

                        <button wire:click="checkRawResponse" type="button" class="group relative flex items-center justify-center w-full text-white bg-gradient-to-r from-emerald-500 to-emerald-600 hover:from-emerald-600 hover:to-emerald-700 focus:ring-4 focus:ring-emerald-300 font-medium rounded-lg text-sm px-5 py-3 dark:focus:ring-emerald-800 transition-all shadow-md hover:shadow-lg">
                            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"></path></svg>
                            Get Raw API Response
                        </button>
                    </div>

                    <div wire:loading class="flex items-center justify-center w-full p-4 rounded-lg bg-blue-50 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300 mt-4 border border-blue-100 dark:border-blue-800/50">
                        <svg class="animate-spin -ml-1 mr-3 h-5 w-5 text-blue-600 dark:text-blue-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <span class="font-medium animate-pulse">Processing request...</span>
                    </div>
                </div>

                <!-- Right Column: Result View -->
                <div class="lg:col-span-8">
                    @if($responseType)
                        <div class="h-full border border-gray-200 rounded-xl dark:border-gray-700 bg-gray-50 dark:bg-gray-900 shadow-sm overflow-hidden flex flex-col transition-all">
                            <div class="px-5 py-3 bg-gray-100 border-b border-gray-200 dark:bg-gray-800 dark:border-gray-700 flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <div class="w-3 h-3 rounded-full bg-red-400"></div>
                                    <div class="w-3 h-3 rounded-full bg-amber-400"></div>
                                    <div class="w-3 h-3 rounded-full bg-green-400"></div>
                                    <span class="ml-2 text-sm font-bold text-gray-700 dark:text-gray-300">{{ $responseType }}</span>
                                </div>
                                @if(is_array($response) && isset($response['status']))
                                    <span class="px-3 py-1 text-xs font-bold uppercase tracking-wider rounded-full {{ $response['status'] ? 'bg-green-100 text-green-800 dark:bg-green-900/50 dark:text-green-300 border border-green-200 dark:border-green-800' : 'bg-red-100 text-red-800 dark:bg-red-900/50 dark:text-red-300 border border-red-200 dark:border-red-800' }}">
                                        {{ $response['status'] ? 'Success' : 'Failed' }}
                                    </span>
                                @endif
                            </div>
                            <div class="p-6 flex-1 overflow-auto bg-[#1e1e1e] text-[#d4d4d4] font-mono text-sm leading-relaxed shadow-inner">
                                @if(is_array($response))
                                    <pre class="whitespace-pre-wrap break-words">@json($response, JSON_PRETTY_PRINT)</pre>
                                @else
                                    <pre class="whitespace-pre-wrap break-words">{{ var_export($response, true) }}</pre>
                                @endif
                            </div>
                        </div>
                    @else
                        <div class="h-full border-2 border-dashed border-gray-300 rounded-xl dark:border-gray-700 bg-gray-50/50 dark:bg-gray-800/50 flex flex-col items-center justify-center min-h-[400px] text-center p-8 transition-all hover:bg-gray-50 hover:border-gray-400 dark:hover:bg-gray-800">
                            <div class="p-4 bg-white dark:bg-gray-700 rounded-full shadow-sm mb-4">
                                <svg class="w-12 h-12 text-gray-400 dark:text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"></path>
                                </svg>
                            </div>
                            <h4 class="text-lg font-semibold text-gray-700 dark:text-gray-200 mb-1">Waiting for Request</h4>
                            <p class="text-sm text-gray-500 dark:text-gray-400 max-w-sm">Enter an Aadhaar number and run a test from the menu on the left to see the JSON response output here.</p>
                        </div>
                    @endif
                </div>
                
            </div>
        </div>
    </div>
</div>

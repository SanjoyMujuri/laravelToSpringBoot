<div class="w-full space-y-4" wire:loading.class="opacity-60">
    {{-- Loading bar --}}
    <div wire:loading.flex wire:target="track, submitForm"
        class="h-1 w-full bg-gradient-to-r from-orange-500 via-amber-500 to-yellow-500
               animate-pulse rounded-t-2xl fixed top-0 left-0 z-50">
    </div>

    {{-- Main Search Card --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
        {{-- Card Header --}}
        <div class="px-6 py-4 flex flex-wrap items-center justify-between gap-3"
            style="background-color: #E27918;">
            <div>
                <h2 class="text-base font-bold text-white flex items-center gap-2">
                    <svg class="w-5 h-5 opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    Submit Grievance or Claim
                </h2>
                <p class="text-orange-100 text-xs mt-0.5">
                    Search for an Annapurna Bhandar application to file a grievance or claim
                </p>
            </div>
        </div>

        {{-- Form Section --}}
        <div class="p-6 bg-gray-50 dark:bg-gray-800/50 border-b border-gray-100 dark:border-gray-700">
            @if(session()->has('message'))
                <div class="p-4 mb-4 text-sm text-green-800 rounded-lg bg-green-50 dark:bg-gray-800 dark:text-green-400" role="alert">
                    {{ session('message') }}
                </div>
            @endif
            
            <form onsubmit="return validateGrievanceClaimForm(event)" wire:submit.prevent="track" class="space-y-4">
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
                            onchange="document.getElementById('error-district').innerText = '';"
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
                            <option value="mobile_no">Mobile Number</option>
                            <option value="aadhaar_no">Aadhaar Number</option>
                            <option value="application_id">Application ID</option>
                        </select>
                    </div>

                    {{-- Search Value Input --}}
                    <div>
                        <label for="search_value" class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">
                            @if($search_type === 'mobile_no')
                            Mobile Number <span class="text-red-500">*</span>
                            @elseif($search_type === 'aadhaar_no')
                            Aadhaar Number <span class="text-red-500">*</span>
                            @else
                            Application ID <span class="text-red-500">*</span>
                            @endif
                        </label>
                        <input type="text" id="search_value" wire:model="search_value"
                            maxlength="{{ $search_type === 'mobile_no' ? '10' : '12' }}"
                            oninput="let err = document.getElementById('error-value'); if(err) err.innerText = ''; this.value = this.value.replace(/[^0-9]/g, '');"
                            class="w-full px-4 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-orange-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white shadow-sm transition-all"
                            placeholder="Enter {{ $search_type === 'mobile_no' ? '10-digit Mobile Number' : '12-digit Number' }}">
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
                        <svg wire:loading wire:target="track" class="animate-spin w-4 h-4 text-white" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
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

        {{-- Live Search Query & Connection Trace --}}
        @if($debugTrace !== null)
        <div class="px-6 py-5 bg-slate-900 text-slate-100 border-t border-b border-slate-800 font-mono text-xs space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="relative flex h-2 w-2">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                    </span>
                    <span class="font-bold text-slate-200 uppercase tracking-wider text-[11px]">
                        Live Search Connection Trace (Developer Panel)
                    </span>
                </div>
                <span class="px-2.5 py-0.5 rounded text-[10px] bg-slate-800 border border-slate-700 text-slate-300 font-bold">
                    Strategy: {{ $debugTrace['strategy'] }}
                </span>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                {{-- ELK Trace Column --}}
                <div class="p-4 rounded-xl bg-slate-950/80 border border-slate-800 space-y-3 relative overflow-hidden flex flex-col justify-between">
                    <div class="absolute top-0 left-0 right-0 h-[2px] {{ $debugTrace['elk']['attempted'] ? ($debugTrace['elk']['status'] === 200 ? 'bg-emerald-500' : 'bg-rose-500') : 'bg-slate-700' }}"></div>
                    <div class="space-y-3">
                        <div class="flex justify-between items-center">
                            <span class="font-bold text-slate-200 flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                                1. Elasticsearch Connection
                            </span>
                            @if($debugTrace['elk']['attempted'])
                                @if($debugTrace['elk']['status'] === 200)
                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">STATUS 200</span>
                                @else
                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-rose-500/10 text-rose-400 border border-rose-500/20">STATUS {{ $debugTrace['elk']['status'] ?? 'ERROR' }}</span>
                                @endif
                            @else
                                <span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-slate-800 text-slate-400 border border-slate-700">SKIPPED</span>
                            @endif
                        </div>

                        @if($debugTrace['elk']['attempted'])
                        <div class="space-y-2 text-slate-300 text-[11px] leading-relaxed">
                            <div><span class="text-slate-500">Host / Index:</span> <span class="text-slate-300 select-all">{{ $debugTrace['elk']['index'] }}</span></div>
                            <div><span class="text-slate-500">Endpoint:</span> <span class="text-blue-400 select-all">{{ $debugTrace['elk']['url'] }}</span></div>
                            <div class="space-y-1">
                                <span class="text-slate-500">Query Payload:</span>
                                <pre class="p-2.5 bg-slate-900 border border-slate-800/80 rounded-lg text-[10px] text-slate-400 overflow-x-auto max-h-36 select-all font-mono leading-normal">{{ $debugTrace['elk']['payload'] }}</pre>
                            </div>
                            @if($debugTrace['elk']['error'])
                            <div class="p-2.5 bg-rose-950/20 border border-rose-900/30 rounded-lg text-rose-400 overflow-x-auto select-all leading-normal">
                                <span class="font-bold text-rose-300">Error:</span> {{ $debugTrace['elk']['error'] }}
                            </div>
                            @endif
                        </div>
                        @else
                        <div class="text-slate-500 italic py-6 text-center text-[11px]">
                            ELK query was bypassed under the active search strategy configuration.
                        </div>
                        @endif
                    </div>

                    @if($debugTrace['elk']['attempted'] && !$debugTrace['elk']['error'])
                    <div class="flex justify-between items-center text-[10px] pt-3 border-t border-slate-800 text-slate-400 mt-3">
                        <span>Raw Hits: <strong class="text-amber-400 font-mono font-bold">{{ $debugTrace['elk']['hits_count'] }}</strong></span>
                        <span>Filtered Applied: <strong class="text-amber-400 font-mono font-bold">{{ $debugTrace['elk']['filtered_count'] }}</strong></span>
                        <span>Latency: <strong class="text-blue-400 font-mono font-bold">{{ $debugTrace['elk']['duration_ms'] }}ms</strong></span>
                    </div>
                    @endif
                </div>

                {{-- DB Trace Column --}}
                <div class="p-4 rounded-xl bg-slate-950/80 border border-slate-800 space-y-3 relative overflow-hidden flex flex-col justify-between">
                    <div class="absolute top-0 left-0 right-0 h-[2px] {{ $debugTrace['db']['attempted'] ? ($debugTrace['db']['status'] === 'Success' ? 'bg-emerald-500' : 'bg-rose-500') : 'bg-slate-700' }}"></div>
                    <div class="space-y-3">
                        <div class="flex justify-between items-center">
                            <span class="font-bold text-slate-200 flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"></path></svg>
                                2. Database Connection
                            </span>
                            @if($debugTrace['db']['attempted'])
                                @if($debugTrace['db']['status'] === 'Success')
                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">SUCCESS</span>
                                @else
                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-rose-500/10 text-rose-400 border border-rose-500/20">ERROR</span>
                                @endif
                            @else
                                <span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-slate-800 text-slate-400 border border-slate-700">SKIPPED</span>
                            @endif
                        </div>

                        @if($debugTrace['db']['attempted'])
                        <div class="space-y-2 text-slate-300 text-[11px] leading-relaxed">
                            <div>
                                <span class="text-slate-500">Connection Resolved:</span>
                                <span class="font-bold text-purple-300 bg-purple-950/40 border border-purple-900/30 px-2 py-0.5 rounded-md font-mono select-all">
                                    {{ $debugTrace['db']['connection'] }}
                                </span>
                            </div>
                            <div class="space-y-1">
                                <span class="text-slate-500">Executed Operations:</span>
                                <div class="p-2.5 bg-slate-900 border border-slate-800/80 rounded-lg text-[10px] text-slate-400 select-all font-mono leading-normal break-words">
                                    {{ $debugTrace['db']['query_details'] }}
                                </div>
                            </div>
                            @if($debugTrace['db']['error'])
                            <div class="p-2.5 bg-rose-950/20 border border-rose-900/30 rounded-lg text-rose-400 overflow-x-auto select-all leading-normal">
                                <span class="font-bold text-rose-300">Error:</span> {{ $debugTrace['db']['error'] }}
                            </div>
                            @endif
                        </div>
                        @else
                        <div class="text-slate-500 italic py-6 text-center text-[11px]">
                            Postgres query was skipped because Elasticsearch returned results successfully.
                        </div>
                        @endif
                    </div>

                    @if($debugTrace['db']['attempted'] && !$debugTrace['db']['error'])
                    <div class="flex justify-between items-center text-[10px] pt-3 border-t border-slate-800 text-slate-400 mt-3">
                        <span>Records Found: <strong class="text-amber-400 font-mono font-bold">{{ $debugTrace['db']['results_count'] }}</strong></span>
                        <span>Latency: <strong class="text-blue-400 font-mono font-bold">{{ $debugTrace['db']['duration_ms'] }}ms</strong></span>
                    </div>
                    @endif
                </div>
            </div>

            <div class="flex flex-wrap justify-between items-center text-[10px] border-t border-slate-800 pt-3 text-slate-500 gap-2">
                <div class="flex items-center gap-1.5">
                    <span class="text-slate-400">Final Resolved Data Source:</span>
                    <span class="px-2.5 py-0.5 rounded font-extrabold text-[10px] bg-slate-800 border border-slate-700 text-amber-300 uppercase tracking-wide font-mono">
                        {{ $debugTrace['final_source'] }}
                    </span>
                </div>
                <div class="text-slate-500 italic">
                    * Displays search workflow trace details for the last query.
                </div>
            </div>
        </div>
        @endif

        {{-- Results Section --}}
        @if($trackResult !== null)
        @if(count($trackResult) > 0)
        <div>
            <div class="flex items-center gap-3 px-6 pt-6 pb-4">
                <span class="w-1 h-6 bg-orange-600 rounded-full"></span>
                <h3 class="text-base font-extrabold text-gray-800 dark:text-gray-100 tracking-wide uppercase">
                    APPLICATION SEARCH RESULTS
                </h3>
            </div>

            <div class="overflow-x-auto w-full pb-4 px-6">
                <div class="inline-block min-w-full align-middle border border-gray-200 dark:border-gray-700 rounded-xl overflow-hidden shadow-sm">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-left text-sm text-gray-700 dark:text-gray-300">
                        <thead class="bg-gray-100 dark:bg-gray-700/60 text-xs text-gray-600 dark:text-gray-300 uppercase font-bold tracking-wider">
                            <tr>
                                <th scope="col" class="px-5 py-4 whitespace-nowrap">Beneficiary ID</th>
                                <th scope="col" class="px-5 py-4 whitespace-nowrap">Name</th>
                                <th scope="col" class="px-5 py-4 whitespace-nowrap">Aadhaar No</th>
                                <th scope="col" class="px-5 py-4 whitespace-nowrap">Mobile No</th>
                                <th scope="col" class="px-5 py-4 text-center whitespace-nowrap">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700 bg-white dark:bg-gray-800">
                            @foreach($trackResult as $index => $result)
                            <tr class="hover:bg-orange-50/30 dark:hover:bg-orange-950/10 transition-colors duration-150">
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <span class="font-mono text-sm font-bold text-gray-700 dark:text-gray-300 bg-gray-50 dark:bg-gray-900/50 px-2.5 py-1 rounded border border-gray-200/60 dark:border-gray-700/40">
                                        {{ $result['app_serial'] }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 font-bold text-gray-900 dark:text-white min-w-[140px]">
                                    {{ $result['name'] }}
                                </td>
                                <td class="px-5 py-4 font-medium text-gray-600 dark:text-gray-400 whitespace-nowrap font-mono">
                                    {{ $result['aadhaar_no'] }}
                                </td>
                                <td class="px-5 py-4 font-medium text-gray-600 dark:text-gray-400 whitespace-nowrap font-mono">
                                    {{ $result['mobile_no'] }}
                                </td>
                                <td class="px-5 py-4 text-center whitespace-nowrap">
                                    <div class="flex items-center justify-center gap-2">
                                        <button type="button" wire:click="openModal({{ $index }}, 'grievance')" wire:loading.attr="disabled" wire:target="openModal({{ $index }}, 'grievance')"
                                            class="bg-amber-100 text-amber-800 border border-amber-200 hover:bg-amber-500 hover:text-white hover:border-amber-500 px-3 py-1.5 rounded-lg text-xs font-bold transition-all shadow-sm flex items-center gap-1 min-w-[90px] justify-center disabled:opacity-50">
                                            <svg wire:loading wire:target="openModal({{ $index }}, 'grievance')" class="animate-spin h-3.5 w-3.5" fill="none" viewBox="0 0 24 24">
                                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                            </svg>
                                            <span wire:loading.remove wire:target="openModal({{ $index }}, 'grievance')">Grievance</span>
                                            <span wire:loading wire:target="openModal({{ $index }}, 'grievance')">Loading...</span>
                                        </button>
                                        <button type="button" wire:click="openModal({{ $index }}, 'claim')" wire:loading.attr="disabled" wire:target="openModal({{ $index }}, 'claim')"
                                            class="bg-blue-100 text-blue-800 border border-blue-200 hover:bg-blue-600 hover:text-white hover:border-blue-600 px-3 py-1.5 rounded-lg text-xs font-bold transition-all shadow-sm flex items-center gap-1 min-w-[80px] justify-center disabled:opacity-50">
                                            <svg wire:loading wire:target="openModal({{ $index }}, 'claim')" class="animate-spin h-3.5 w-3.5" fill="none" viewBox="0 0 24 24">
                                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                            </svg>
                                            <span wire:loading.remove wire:target="openModal({{ $index }}, 'claim')">Claim</span>
                                            <span wire:loading wire:target="openModal({{ $index }}, 'claim')">Loading...</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        @endif
        @endif
    </div>

    {{-- Submission Modal --}}
    @if($is_modal_open && $selected_application)
    <div class="fixed inset-0 z-[100] overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        {{-- Background backdrop --}}
        <div class="fixed inset-0 bg-gray-900/70 backdrop-blur-sm transition-opacity" aria-hidden="true" wire:click="closeModal"></div>

        <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
            <div class="relative transform overflow-hidden rounded-2xl bg-white dark:bg-gray-800 text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-2xl border border-gray-100 dark:border-gray-700">
                
                {{-- Modal Header --}}
                <div class="px-6 py-5 bg-gradient-to-r from-orange-600 via-orange-500 to-amber-500 border-b border-orange-500/20 flex items-center justify-between shadow-[0_2px_10px_rgba(226,121,24,0.15)]">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-xl bg-white/10 ring-1 ring-white/30 text-white shadow-inner backdrop-blur-sm">
                            @if($modal_type === 'grievance')
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                            @else
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m3.75 9v6m3-3H9m1.5-12H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                            </svg>
                            @endif
                        </div>
                        <h3 class="text-base md:text-lg font-bold tracking-wider leading-6 text-white uppercase drop-shadow-sm flex items-center gap-2" id="modal-title">
                            Submit {{ ucfirst($modal_type) }}
                        </h3>
                    </div>
                    <button type="button" wire:click="closeModal" class="rounded-full p-1.5 bg-white/10 text-white hover:bg-white/20 transition-colors focus:outline-none focus:ring-2 focus:ring-white">
                        <span class="sr-only">Close panel</span>
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                             <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                {{-- Modal Body --}}
                <div class="px-6 py-6">
                    <div class="bg-gradient-to-br from-orange-50/70 via-orange-50/40 to-amber-50/10 dark:from-orange-950/10 dark:via-orange-950/5 dark:to-transparent rounded-2xl p-5 mb-6 border border-orange-200/40 dark:border-orange-900/30 shadow-sm relative overflow-hidden">
                        <div class="absolute top-0 left-0 w-1.5 h-full bg-gradient-to-b from-orange-500 to-amber-500"></div>
                        <h4 class="text-xs font-bold text-orange-800 dark:text-orange-400 mb-4 uppercase tracking-wider flex items-center gap-2">
                            <span class="p-1 rounded-lg bg-orange-100/80 dark:bg-orange-950/40 text-orange-600 dark:text-orange-400 flex items-center justify-center">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                            </span>
                            Target Application Details
                        </h4>
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                            <div class="bg-white/95 dark:bg-gray-800/90 backdrop-blur-sm p-3.5 rounded-xl border border-orange-100/70 dark:border-gray-700/60 shadow-[0_2px_8px_-3px_rgba(226,121,24,0.08)] hover:shadow-[0_4px_12px_-3px_rgba(226,121,24,0.12)] transition-all flex flex-col justify-between min-h-[70px]">
                                <span class="text-[9px] font-bold text-orange-600/80 dark:text-orange-400/80 uppercase tracking-wider">Beneficiary ID</span>
                                <span class="font-mono text-sm font-extrabold text-gray-950 dark:text-white mt-1.5 leading-none">{{ $selected_application['app_serial'] }}</span>
                            </div>
                            <div class="bg-white/95 dark:bg-gray-800/90 backdrop-blur-sm p-3.5 rounded-xl border border-orange-100/70 dark:border-gray-700/60 shadow-[0_2px_8px_-3px_rgba(226,121,24,0.08)] hover:shadow-[0_4px_12px_-3px_rgba(226,121,24,0.12)] transition-all flex flex-col justify-between min-h-[70px]">
                                <span class="text-[9px] font-bold text-orange-600/80 dark:text-orange-400/80 uppercase tracking-wider">Applicant Name</span>
                                <span class="text-xs font-extrabold text-gray-950 dark:text-white mt-1.5 break-words leading-tight" title="{{ $selected_application['name'] }}">{{ $selected_application['name'] }}</span>
                            </div>
                            <div class="bg-white/95 dark:bg-gray-800/90 backdrop-blur-sm p-3.5 rounded-xl border border-orange-100/70 dark:border-gray-700/60 shadow-[0_2px_8px_-3px_rgba(226,121,24,0.08)] hover:shadow-[0_4px_12px_-3px_rgba(226,121,24,0.12)] transition-all flex flex-col justify-between min-h-[70px]">
                                <span class="text-[9px] font-bold text-orange-600/80 dark:text-orange-400/80 uppercase tracking-wider">Aadhaar No</span>
                                <span class="font-mono text-sm font-extrabold text-gray-950 dark:text-white mt-1.5 leading-none">{{ $selected_application['aadhaar_no'] }}</span>
                            </div>
                            <div class="bg-white/95 dark:bg-gray-800/90 backdrop-blur-sm p-3.5 rounded-xl border border-orange-100/70 dark:border-gray-700/60 shadow-[0_2px_8px_-3px_rgba(226,121,24,0.08)] hover:shadow-[0_4px_12px_-3px_rgba(226,121,24,0.12)] transition-all flex flex-col justify-between min-h-[70px]">
                                <span class="text-[9px] font-bold text-orange-600/80 dark:text-orange-400/80 uppercase tracking-wider">Mobile No</span>
                                <span class="font-mono text-sm font-extrabold text-gray-950 dark:text-white mt-1.5 leading-none">{{ $selected_application['mobile_no'] }}</span>
                            </div>
                        </div>
                    </div>

                    <form id="modal-form" wire:submit.prevent="submitForm" class="space-y-5">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div>
                                <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-1.5">
                                    Submitter Name <span class="text-red-500">*</span>
                                </label>
                                <input type="text" wire:model.defer="objector_name" required maxlength="250"
                                    class="w-full px-4 py-2.5 text-sm bg-white border border-gray-200 dark:border-gray-700 rounded-xl focus:border-orange-500 focus:ring-4 focus:ring-orange-500/10 dark:bg-gray-700 dark:text-white transition-all shadow-[inset_0_1px_2px_rgba(0,0,0,0.02)] hover:border-gray-300 dark:hover:border-gray-600"
                                    placeholder="Enter Name">
                                @error('objector_name') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            @if($modal_type === 'grievance')
                            <div>
                                <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-1.5">
                                    Father's Name <span class="text-red-500">*</span>
                                </label>
                                <input type="text" wire:model.defer="father_name" required maxlength="250"
                                    class="w-full px-4 py-2.5 text-sm bg-white border border-gray-200 dark:border-gray-700 rounded-xl focus:border-orange-500 focus:ring-4 focus:ring-orange-500/10 dark:bg-gray-700 dark:text-white transition-all shadow-[inset_0_1px_2px_rgba(0,0,0,0.02)] hover:border-gray-300 dark:hover:border-gray-600"
                                    placeholder="Enter Father's Name">
                                @error('father_name') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            @endif

                            <div>
                                <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-1.5">
                                    Mobile Number <span class="text-red-500">*</span>
                                </label>
                                <input type="text" wire:model.defer="objector_mobile" required maxlength="10" oninput="this.value = this.value.replace(/[^0-9]/g, '');"
                                    class="w-full px-4 py-2.5 text-sm bg-white border border-gray-200 dark:border-gray-700 rounded-xl focus:border-orange-500 focus:ring-4 focus:ring-orange-500/10 dark:bg-gray-700 dark:text-white transition-all shadow-[inset_0_1px_2px_rgba(0,0,0,0.02)] hover:border-gray-300 dark:hover:border-gray-600"
                                    placeholder="10-digit Mobile No">
                                @error('objector_mobile') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div class="min-w-0">
                                <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-1.5">
                                    Select Reason <span class="text-red-500">*</span>
                                </label>
                                <select wire:model.defer="reason_id" required
                                    class="w-full truncate px-4 py-2.5 text-sm bg-white border border-gray-200 dark:border-gray-700 rounded-xl focus:border-orange-500 focus:ring-4 focus:ring-orange-500/10 dark:bg-gray-700 dark:text-white transition-all shadow-[inset_0_1px_2px_rgba(0,0,0,0.02)] hover:border-gray-300 dark:hover:border-gray-600 cursor-pointer">
                                    <option value="">-- Select Reason --</option>
                                    @foreach($reasons as $reason)
                                    <option value="{{ $reason['id'] }}" title="{{ $reason['name'] }}">{{ $reason['name'] }}</option>
                                    @endforeach
                                </select>
                                @error('reason_id') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            @if($modal_type === 'grievance')
                            <div class="md:col-span-2">
                                <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-1.5">
                                    Full Address (District, Block/Municipality, GP/Ward) <span class="text-red-500">*</span>
                                </label>
                                <textarea wire:model.defer="objector_address" rows="2" maxlength="1000" required
                                    class="w-full px-4 py-2.5 text-sm bg-white border border-gray-200 dark:border-gray-700 rounded-xl focus:border-orange-500 focus:ring-4 focus:ring-orange-500/10 dark:bg-gray-700 dark:text-white transition-all shadow-[inset_0_1px_2px_rgba(0,0,0,0.02)] hover:border-gray-300 dark:hover:border-gray-600 resize-none"
                                    placeholder="E.g. District Name, Block/Municipality Name, GP/Ward Name"></textarea>
                                @error('objector_address') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            @endif

                            <div>
                                <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-1.5">
                                    {{ $documentRules['button_text'] ?? 'Upload Document / দাবি নথি আপলোড করুন' }} (Optional)
                                </label>
                                <div class="flex items-center justify-center w-full">
                                    <label for="dropzone-file" class="flex flex-col items-center justify-center w-full h-24 border-2 border-dashed border-orange-200 dark:border-gray-700 rounded-xl cursor-pointer bg-orange-50/5 hover:bg-orange-50/15 dark:bg-gray-800/10 dark:hover:bg-gray-700/20 hover:border-orange-400 dark:hover:border-orange-500 transition-all duration-200 group relative">
                                        <div class="flex flex-col items-center justify-center text-center">
                                            <div class="p-1.5 rounded-lg bg-orange-100/55 dark:bg-orange-950/30 text-orange-600 dark:text-orange-400 group-hover:scale-110 transition-transform duration-200 mb-1.5">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                                                </svg>
                                            </div>
                                            <p class="text-[11px] text-gray-700 dark:text-gray-300 font-medium">
                                                <span class="text-orange-600 dark:text-orange-400 font-bold hover:underline">Click to upload</span> or drag & drop
                                            </p>
                                            <p class="text-[9px] text-gray-500 dark:text-gray-400 mt-0.5 tracking-wide uppercase">
                                                {{ $documentRules['displayExtensions'] ?? 'PDF, JPG, PNG' }} (Max {{ $documentRules['maxSize'] ?? 400 }}KB)
                                            </p>
                                        </div>
                                        <input id="dropzone-file" type="file" wire:model="document" accept=".{{ str_replace(',', ',.', $documentRules['extensions'] ?? 'pdf,jpg,jpeg,png') }}" class="hidden" />
                                    </label>
                                </div>
                                <div wire:loading wire:target="document" class="text-xs text-orange-500 mt-1 font-bold">Uploading...</div>
                                @if($document)
                                    <div x-data="{ modalOpen: false, modalSrc: '' }" class="mt-2 flex flex-col gap-1">
                                        <div class="flex items-center flex-wrap gap-2.5 p-2 bg-emerald-50/50 dark:bg-emerald-950/15 border border-emerald-100 dark:border-emerald-950/30 rounded-xl">
                                            <span class="text-xs text-emerald-600 dark:text-emerald-400 font-bold flex items-center gap-1 bg-emerald-100 dark:bg-emerald-950/40 px-2 py-0.5 rounded-lg">
                                                <svg class="w-3.5 h-3.5 animate-bounce" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                                                Uploaded
                                            </span>
                                            
                                            @if(str_starts_with($document->getMimeType(), 'image/'))
                                                <button type="button" @click="
                                                    let res = await $wire.getSecureDocumentUrl();
                                                    if(res.success) {
                                                        modalSrc = res.data;
                                                        modalOpen = true;
                                                    }
                                                " class="flex items-center gap-1 text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-300 text-xs font-semibold transition-colors bg-blue-50 dark:bg-blue-950/20 px-2 py-0.5 rounded-lg border border-blue-100/50 dark:border-blue-950/30">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                                    View
                                                </button>
                                            @endif

                                            <button type="button" wire:click="downloadDocument"
                                                class="flex items-center gap-1 text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-300 text-xs font-semibold transition-colors bg-blue-50 dark:bg-blue-950/20 px-2 py-0.5 rounded-lg border border-blue-100/50 dark:border-blue-950/30">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                                                Download
                                            </button>
                                            
                                            <button type="button" wire:click="removeDocument"
                                                class="flex items-center gap-1 text-rose-600 hover:text-rose-800 dark:text-rose-400 dark:hover:text-rose-300 text-xs font-semibold transition-colors bg-rose-50 dark:bg-rose-950/20 px-2 py-0.5 rounded-lg border border-rose-100/50 dark:border-rose-950/30 ml-auto">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                                Remove
                                            </button>
                                        </div>
                                        <div class="text-[10px] text-gray-500 font-medium">File: {{ $document->getClientOriginalName() }}</div>

                                        @if(str_starts_with($document->getMimeType(), 'image/'))
                                            <!-- View Modal -->
                                            <div x-show="modalOpen" x-cloak class="fixed inset-0 z-[100] flex items-center justify-center">
                                                <div class="absolute inset-0 bg-black/60 backdrop-blur-sm" @click="modalOpen = false"></div>
                                                <div class="bg-white p-4 max-w-3xl w-full rounded-xl relative z-10 border shadow-2xl m-4">
                                                    <div class="flex justify-between items-center mb-3">
                                                        <h2 class="text-lg font-bold text-gray-800">{{ $document->getClientOriginalName() }}</h2>
                                                        <button type="button" @click="modalOpen = false" class="text-gray-500 hover:text-red-500 text-3xl font-bold leading-none">&times;</button>
                                                    </div>
                                                    <div class="flex justify-center bg-gray-50 rounded-lg p-2 border border-gray-100">
                                                        <img :src="modalSrc" class="max-w-full max-h-[70vh] object-contain rounded">
                                                    </div>
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                @endif
                                @error('document') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div class="@if($modal_type !== 'grievance') md:col-span-2 @endif">
                                <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-1.5">
                                    Remarks
                                </label>
                                <textarea wire:model.defer="remarks" rows="3" maxlength="1000"
                                    class="w-full px-4 py-2.5 text-sm bg-white border border-gray-200 dark:border-gray-700 rounded-xl focus:border-orange-500 focus:ring-4 focus:ring-orange-500/10 dark:bg-gray-700 dark:border-gray-600 dark:text-white transition-all shadow-[inset_0_1px_2px_rgba(0,0,0,0.02)] hover:border-gray-300 dark:hover:border-gray-600 resize-none h-[96px]"
                                    placeholder="Write your remarks here (optional)"></textarea>
                                @error('remarks') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        </div>
                    </form>
                </div>

                {{-- Modal Footer --}}
                <div class="bg-gray-50/80 dark:bg-gray-800/80 backdrop-blur-md px-6 py-5 border-t border-gray-100 dark:border-gray-700 flex flex-row-reverse gap-3 rounded-b-2xl shadow-inner">
                    <button type="submit" form="modal-form" wire:loading.attr="disabled"
                        class="inline-flex w-full justify-center items-center gap-2 rounded-xl px-6 py-3 text-sm font-extrabold text-white shadow-lg bg-gradient-to-r from-orange-600 to-amber-500 hover:from-orange-500 hover:to-amber-400 shadow-orange-500/20 hover:shadow-orange-500/30 sm:w-auto transition-all duration-200 transform active:scale-95 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500 cursor-pointer disabled:opacity-75 disabled:cursor-not-allowed">
                        <svg wire:loading wire:target="submitForm" class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <svg wire:loading.remove wire:target="submitForm" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                        Submit {{ ucfirst($modal_type) }}
                    </button>
                    <button type="button" wire:click="closeModal" class="mt-3 inline-flex w-full justify-center rounded-xl bg-white dark:bg-gray-700 px-6 py-3 text-sm font-extrabold text-gray-700 dark:text-gray-200 shadow-sm border border-gray-200 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-600 sm:mt-0 sm:w-auto transition-all duration-200 transform active:scale-95 focus:outline-none focus:ring-2 focus:ring-gray-400 cursor-pointer">
                        Cancel
                    </button>
                </div>
            </div>
        </div>
    </div>
    @endif

    <script>
    function validateGrievanceClaimForm(event) {
        let district = document.getElementById('selected_district').value;
        let type = document.getElementById('search_type').value;
        let val = document.getElementById('search_value').value.trim();
        let errorDistrict = document.getElementById('error-district');
        let errorValue = document.getElementById('error-value');
        
        if (errorDistrict) errorDistrict.innerText = '';
        if (errorValue) errorValue.innerText = '';
        
        let hasError = false;

        if (!district) {
            if (errorDistrict) errorDistrict.innerText = 'Please select a district.';
            hasError = true;
        }

        if (!val) {
            if (errorValue) errorValue.innerText = 'Please enter a search value.';
            hasError = true;
        } else {
            if (type === 'mobile_no' && val.length !== 10) {
                if (errorValue) errorValue.innerText = 'Mobile Number must be exactly 10 digits.';
                hasError = true;
            } else if ((type === 'aadhaar_no' || type === 'application_id') && val.length !== 12) {
                if (errorValue) errorValue.innerText = (type === 'aadhaar_no' ? 'Aadhaar Number' : 'Application ID') + ' must be exactly 12 digits.';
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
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
                    Applicant Tracking Panel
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
                        @error('selected_district') <span class="text-red-500 text-xs mt-1 font-semibold">{{ $message }}</span> @enderror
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
                        </select>
                    </div>

                    {{-- Search Value Input --}}
                    <div>
                        <label for="search_value" class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">
                            @if($search_type === 'aadhaar_no')
                                Aadhaar Number <span class="text-red-500">*</span>
                            @elseif($search_type === 'mobile_no')
                                Mobile Number <span class="text-red-500">*</span>
                            @else
                                Application ID <span class="text-red-500">*</span>
                            @endif
                        </label>
                        <input type="text" id="search_value" wire:model="search_value"
                            @if($search_type === 'aadhaar_no') maxlength="12" @elseif($search_type === 'mobile_no') maxlength="10" @endif
                            class="w-full px-4 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-orange-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white shadow-sm transition-all"
                            placeholder="Enter {{ $search_type === 'aadhaar_no' ? '12-digit Aadhaar Number' : ($search_type === 'mobile_no' ? '10-digit Mobile Number' : 'Application ID') }}">
                        @error('search_value') <span class="text-red-500 text-xs mt-1 font-semibold">{{ $message }}</span> @enderror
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
                                            <th scope="col" class="px-6 py-3.5 whitespace-nowrap">Eligibility</th>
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
                                                <td class="px-6 py-4 whitespace-nowrap">
                                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium border shadow-xs {{ $result['is_eligible'] == 1 ? 'bg-green-100 text-green-800 border-green-200 dark:bg-green-900/20 dark:text-green-400 dark:border-green-800' : 'bg-red-100 text-red-800 border-red-200 dark:bg-red-900/20 dark:text-red-400 dark:border-red-800' }}">
                                                        {{ $result['eligibility_label'] }}
                                                    </span>
                                                </td>
                                                <td class="px-6 py-4 text-center whitespace-nowrap">
                                                    @php
                                                        $statusClass = 'bg-gray-100 text-gray-800 border-gray-200 dark:bg-gray-700 dark:text-gray-300 dark:border-gray-600';
                                                        $dotClass = 'bg-gray-400';
                                                        
                                                        if ($result['status_label'] === 'Approved') {
                                                            $statusClass = 'bg-emerald-100 text-emerald-800 border-emerald-200 dark:bg-emerald-900/30 dark:text-emerald-400 dark:border-emerald-800';
                                                            $dotClass = 'bg-emerald-500';
                                                        } elseif ($result['status_label'] === 'Payment Failed') {
                                                            $statusClass = 'bg-rose-100 text-rose-800 border-rose-200 dark:bg-rose-900/30 dark:text-rose-400 dark:border-rose-800';
                                                            $dotClass = 'bg-rose-500';
                                                        } elseif ($result['status_label'] === 'In Process') {
                                                            $statusClass = 'bg-blue-100 text-blue-800 border-blue-200 dark:bg-blue-900/30 dark:text-blue-400 dark:border-blue-800';
                                                            $dotClass = 'bg-blue-500';
                                                        } elseif ($result['status_label'] === 'Rejected') {
                                                            $statusClass = 'bg-amber-100 text-amber-800 border-amber-200 dark:bg-amber-900/30 dark:text-amber-400 dark:border-amber-800';
                                                            $dotClass = 'bg-amber-500';
                                                        } elseif ($result['status_label'] === 'Under Enquiry') {
                                                            $statusClass = 'bg-purple-100 text-purple-800 border-purple-200 dark:bg-purple-900/30 dark:text-purple-400 dark:border-purple-800';
                                                            $dotClass = 'bg-purple-500';
                                                        } elseif ($result['status_label'] === 'Submitted') {
                                                            $statusClass = 'bg-cyan-100 text-cyan-800 border-cyan-200 dark:bg-cyan-900/30 dark:text-cyan-400 dark:border-cyan-800';
                                                            $dotClass = 'bg-cyan-500';
                                                        } elseif ($result['status_label'] === 'Under Verification') {
                                                            $statusClass = 'bg-teal-100 text-teal-800 border-teal-200 dark:bg-teal-900/30 dark:text-teal-400 dark:border-teal-800';
                                                            $dotClass = 'bg-teal-500';
                                                        } elseif ($result['status_label'] === 'Under Approval') {
                                                            $statusClass = 'bg-indigo-100 text-indigo-800 border-indigo-200 dark:bg-indigo-900/30 dark:text-indigo-400 dark:border-indigo-800';
                                                            $dotClass = 'bg-indigo-500';
                                                        } elseif ($result['status_label'] === 'Not applied for AY') {
                                                            $statusClass = 'bg-slate-100 text-slate-800 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700';
                                                            $dotClass = 'bg-slate-400';
                                                        }
                                                    @endphp
                                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold border shadow-sm {{ $statusClass }}">
                                                        <span class="w-1.5 h-1.5 rounded-full {{ $dotClass }} animate-pulse"></span>
                                                        {{ $result['status_label'] }}
                                                    </span>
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
</div>

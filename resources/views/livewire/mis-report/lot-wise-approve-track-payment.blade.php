<div class="w-full space-y-4" wire:loading.class="opacity-60">
    {{-- Loading bar --}}
    <div wire:loading.flex wire:target="track"
        class="h-1 w-full bg-gradient-to-r from-[#b45309] via-[#e28c1c] to-[#fdba74]
               animate-pulse rounded-t-2xl fixed top-0 left-0 z-50">
    </div>

    {{-- Main Card --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden mt-4">

        {{-- Card Header --}}
        <div class="px-6 py-4 flex flex-wrap items-center justify-between gap-3"
            style="background: linear-gradient(135deg, #c2410c 0%, #e28a16 50%, #f97316 100%);">
            <div>
                <h2 class="text-base font-bold text-white flex items-center gap-2">
                    <svg class="w-5 h-5 opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    Lot-Wise Approve Track
                </h2>
                <p class="text-amber-100 text-xs mt-0.5">
                    Track application status using Aadhaar Number
                </p>
            </div>
        </div>

        {{-- Form Section --}}
        <div class="p-6 bg-gray-50 dark:bg-gray-800/50 border-b border-gray-100 dark:border-gray-700">
            <form wire:submit.prevent="track" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    {{-- Search Type Dropdown --}}
                    <div>
                        <label for="search_type" class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">
                            Search By
                        </label>
                        <select id="search_type" wire:model.live="search_type"
                            class="w-full px-4 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#e28a16] focus:border-[#e28a16] dark:bg-gray-700 dark:border-gray-600 dark:text-white shadow-sm transition-all">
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
                            class="w-full px-4 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#e28a16] focus:border-[#e28a16] dark:bg-gray-700 dark:border-gray-600 dark:text-white shadow-sm transition-all"
                            placeholder="Enter {{ $search_type === 'aadhaar_no' ? '12-digit Aadhaar Number' : ($search_type === 'mobile_no' ? '10-digit Mobile Number' : 'Application ID') }}">
                        @error('search_value') <span class="text-red-500 text-xs mt-1 font-semibold">{{ $message }}</span> @enderror
                    </div>
                </div>

                {{-- Action Buttons --}}
                <div class="flex flex-wrap gap-3 pt-2">
                    <button type="submit" wire:loading.attr="disabled"
                        class="inline-flex items-center gap-2 px-5 py-2
                                   bg-[#e28a16] hover:bg-[#c2720d] disabled:opacity-75 disabled:cursor-not-allowed text-white text-sm font-bold rounded-lg
                                   shadow-sm transition-all duration-200 transform hover:scale-[1.02]
                                   focus:outline-none focus:ring-2 focus:ring-[#e28a16] focus:ring-offset-2 justify-center">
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
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 1121.21 10H16.5" />
                        </svg>
                        <span>Reset</span>
                    </button>
                </div>
            </form>
        </div>

        {{-- Results Section --}}
        @if($trackResult && count($trackResult) > 0)
        <div>
            {{-- Results heading --}}
            <div class="flex items-center gap-3 px-6 pt-6 pb-4">
                <span class="w-1 h-6 bg-[#e28a16] rounded-full"></span>
                <h3 class="text-base font-extrabold text-gray-800 dark:text-gray-100 tracking-wide">
                    TRACKING RESULTS
                </h3>
            </div>

            {{-- Scrollable table wrapper — sits flush against card edges so scroll works on all widths --}}
            <div class="overflow-x-auto w-full">
                <div class="inline-block min-w-full align-middle">
                <div class="overflow-hidden border-t border-gray-100 dark:border-gray-700">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-left text-sm text-gray-700 dark:text-gray-300">
                        <thead class="bg-[#eef2f6] dark:bg-gray-700/60 text-xs text-[#1e3a5f] dark:text-blue-300 uppercase font-bold tracking-wider border-b-2 border-gray-200 dark:border-gray-700" style="background-color: #eef2f6 !important;">
                            <tr>
                                <th scope="col" class="px-4 py-3.5 whitespace-nowrap" style="background-color: #eef2f6 !important; color: #1e3a5f !important;">Application ID</th>
                                <th scope="col" class="px-4 py-3.5 whitespace-nowrap" style="background-color: #eef2f6 !important; color: #1e3a5f !important;">Name</th>
                                <th scope="col" class="px-4 py-3.5 whitespace-nowrap" style="background-color: #eef2f6 !important; color: #1e3a5f !important;">Mobile No</th>
                                <th scope="col" class="px-4 py-3.5 whitespace-nowrap" style="background-color: #eef2f6 !important; color: #1e3a5f !important;">Issue</th>
                                <th scope="col" class="px-4 py-3.5 text-center whitespace-nowrap" style="background-color: #eef2f6 !important; color: #1e3a5f !important;">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach($trackResult as $result)
                            <tr class="hover:bg-amber-50/10 dark:hover:bg-amber-950/5 transition-colors duration-150">
                                <td class="px-4 py-4 whitespace-nowrap">
                                    <span class="font-mono text-xs font-bold text-gray-700 dark:text-gray-300 bg-gray-50 dark:bg-gray-900/50 px-2.5 py-1 rounded border border-gray-200/60 dark:border-gray-700/40">
                                        {{ $result['application_id'] }}
                                    </span>
                                </td>
                                <td class="px-4 py-4 font-bold text-gray-900 dark:text-white min-w-[140px]">
                                    {{ $result['member_name'] }}
                                </td>
                                <td class="px-4 py-4 font-medium text-gray-600 dark:text-gray-400 whitespace-nowrap">
                                    {{ $result['mobile_no'] }}
                                </td>
                                <td class="px-4 py-4">
                                    @if(!empty($result['ekyc_issue']))
                                        <div class="flex items-center gap-1.5">
                                            <span class="inline-flex items-center gap-1 text-red-700 dark:text-red-300 font-bold text-xs bg-red-50 dark:bg-red-950/20 px-2.5 py-1 rounded border border-red-100 dark:border-red-900/30 max-w-[160px] truncate" title="{{ $result['ekyc_issue'] }}">
                                                <svg class="w-3.5 h-3.5 text-red-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                                                </svg>
                                                {{ $result['ekyc_issue'] }}
                                            </span>
                                            <button type="button" wire:click="showEkycIssue('{{ addslashes($result['ekyc_issue']) }}')" 
                                                class="inline-flex items-center justify-center p-1 rounded-full text-[#e28a16] hover:bg-amber-100/50 dark:text-amber-400 dark:hover:bg-amber-950/30 focus:outline-none transition-colors flex-shrink-0"
                                                title="View Issue Details">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                </svg>
                                            </button>
                                        </div>
                                    @else
                                        <span class="inline-flex items-center text-gray-400 dark:text-gray-500 font-mono text-xs bg-gray-50 dark:bg-gray-900/30 px-2.5 py-0.5 rounded border border-gray-100/50 dark:border-gray-800">N/A</span>
                                    @endif
                                </td>
                                <td class="px-4 py-4 text-center whitespace-nowrap">
                                    @php
                                        $statusClass = 'bg-gray-100 text-gray-800 border-gray-200 dark:bg-gray-700 dark:text-gray-300 dark:border-gray-600';
                                        $dotClass = 'bg-gray-400';
                                        
                                        if ($result['status_label'] === 'Approved' || $result['status_label'] === 'Approve') {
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
                                        }
                                    @endphp
                                    <div class="flex items-center justify-center gap-2">
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold border shadow-sm {{ $statusClass }}">
                                            <span class="w-1.5 h-1.5 rounded-full {{ $dotClass }} animate-pulse"></span>
                                            {{ $result['status_label'] === 'Rejected' ? 'Under Enquiry' : $result['status_label'] }}
                                        </span>
                                        @if ($result['status_label'] === 'Rejected' && \App\Helpers\WorkFlowPermissionHelper::canClaimRejectedApplication())
                                                <button type="button" wire:click="openClaimModal({{ $loop->index }})"
                                                    class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-bold rounded-lg bg-gradient-to-r from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700 text-white shadow-sm transition-all focus:outline-none focus:ring-2 focus:ring-amber-500"
                                                    title="Claim Application">
                                                    Claim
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
    </div>

    {{-- Modal Overlay for eKYC Issue --}}
    @if($selectedEkycIssue)
    <div class="fixed inset-0 z-50 flex items-center justify-center overflow-x-hidden overflow-y-auto outline-none focus:outline-none">
        <!-- Backdrop -->
        <div class="fixed inset-0 bg-black/50 transition-opacity" wire:click="closeEkycModal"></div>

        <!-- Modal Content -->
        <div class="relative w-full max-w-lg mx-auto my-6 z-10 px-4">
            <div class="relative flex flex-col w-full bg-white dark:bg-gray-800 border-0 rounded-2xl shadow-xl outline-none focus:outline-none overflow-hidden">
                <!-- Header -->
                <div class="flex items-center justify-between p-5 border-b border-gray-100 dark:border-gray-700 bg-gradient-to-r from-[#e28a16] to-[#c2410c]">
                    <h3 class="text-base font-bold text-white flex items-center gap-2">
                        <svg class="w-5 h-5 text-amber-100" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                        Issue Details
                    </h3>
                    <button type="button" wire:click="closeEkycModal" class="text-white hover:text-amber-100 transition-colors focus:outline-none">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
                <!-- Body -->
                <div class="relative p-6 flex-auto text-sm text-gray-700 dark:text-gray-300 space-y-4">
                    <p class="leading-relaxed bg-red-50 dark:bg-red-950/20 text-red-800 dark:text-red-300 p-4 rounded-xl border border-red-100 dark:border-red-900/50">
                        {{ $selectedEkycIssue }}
                    </p>
                </div>
                <!-- Footer -->
                <div class="flex items-center justify-end p-4 border-t border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50 gap-2">
                    <button type="button" wire:click="closeEkycModal"
                        class="px-4 py-2 bg-gray-500 hover:bg-gray-600 text-white text-xs font-bold rounded-lg transition-all focus:outline-none focus:ring-2 focus:ring-gray-400">
                        Close
                    </button>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- Modal Overlay for Claim --}}
    @if($isClaimModalOpen)
    <div class="fixed inset-0 z-50 flex items-center justify-center overflow-x-hidden overflow-y-auto outline-none focus:outline-none">
        <!-- Backdrop -->
        <div class="fixed inset-0 bg-black/50 transition-opacity" wire:click="closeClaimModal"></div>

        <!-- Modal Content -->
        <div class="relative w-full max-w-lg mx-auto my-6 z-10 px-4">
            <div class="relative flex flex-col w-full bg-white dark:bg-gray-800 border-0 rounded-2xl shadow-xl outline-none focus:outline-none overflow-hidden">
                <!-- Header -->
                <div class="flex items-center justify-between p-5 border-b border-gray-100 dark:border-gray-700 bg-gradient-to-r from-amber-500 to-orange-600">
                    <h3 class="text-base font-bold text-white flex items-center gap-2">
                        <svg class="w-5 h-5 text-amber-100" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                        </svg>
                        Claim Rejected Application
                    </h3>
                    <button type="button" wire:click="closeClaimModal" class="text-white hover:text-amber-100 transition-colors focus:outline-none">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
                <!-- Body -->
                <form wire:submit.prevent="submitClaim">
                    <div class="relative p-6 flex-auto text-sm text-gray-700 dark:text-gray-300 space-y-4">
                        @if($claimIndex !== null && isset($trackResult[$claimIndex]))
                            <div class="bg-amber-50 dark:bg-amber-950/20 p-4 rounded-xl border border-amber-100 dark:border-amber-900/50 space-y-1">
                                <p class="text-xs text-amber-800 dark:text-amber-300 font-bold uppercase tracking-wider">Application Details</p>
                                <div class="grid grid-cols-2 gap-2 text-xs font-semibold text-gray-600 dark:text-gray-400">
                                    <div>Applicant Name:</div>
                                    <div class="text-gray-900 dark:text-white">{{ $trackResult[$claimIndex]['member_name'] }}</div>
                                    <div>Application ID:</div>
                                    <div class="text-gray-900 dark:text-white font-mono">{{ $trackResult[$claimIndex]['application_id'] }}</div>
                                    <div>Aadhaar No:</div>
                                    <div class="text-gray-900 dark:text-white font-mono">{{ $trackResult[$claimIndex]['aadhaar_no'] }}</div>
                                </div>
                            </div>
                        @endif

                        @if($isAlreadyClaimed)
                            <div class="p-6 bg-red-50 dark:bg-red-950/20 border border-red-200 dark:border-red-900/40 rounded-xl text-center space-y-2">
                                <div class="inline-flex p-3 bg-red-100 dark:bg-red-900/30 rounded-full text-red-600 dark:text-red-400">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                    </svg>
                                </div>
                                <h4 class="text-sm font-bold text-red-800 dark:text-red-300">Application Already Claimed</h4>
                                <p class="text-xs text-red-600 dark:text-red-400 font-medium">This application record has already been claimed and exists in the enquery queue.</p>
                            </div>
                        @else
                            <div class="space-y-1">
                                <label for="claim_referance_number" class="block text-xs font-bold text-gray-700 dark:text-gray-300">
                                    Claim Ref No <span class="text-gray-400 font-normal">(Optional)</span>
                                </label>
                                <input type="text" id="claim_referance_number" wire:model="claim_referance_number"
                                    class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white shadow-sm transition-all"
                                    placeholder="Enter Claim Reference Number (optional)">
                                @error('claim_referance_number') <span class="text-red-500 text-xs mt-1 font-semibold">{{ $message }}</span> @enderror
                            </div>

                            <div class="space-y-1">
                                <label for="remarks" class="block text-xs font-bold text-gray-700 dark:text-gray-300">
                                    Remarks <span class="text-red-500">*</span>
                                </label>
                                <textarea id="remarks" wire:model="remarks" rows="4"
                                    class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white shadow-sm transition-all"
                                    placeholder="Enter remarks/reason for claiming this application..."></textarea>
                                @error('remarks') <span class="text-red-500 text-xs mt-1 font-semibold">{{ $message }}</span> @enderror
                            </div>
                        @endif
                    </div>
                    <!-- Footer -->
                    <div class="flex items-center justify-end p-4 border-t border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50 gap-2">
                        <button type="button" wire:click="closeClaimModal"
                            class="px-4 py-2 bg-gray-500 hover:bg-gray-600 text-white text-xs font-bold rounded-lg transition-all focus:outline-none focus:ring-2 focus:ring-gray-400">
                            Cancel
                        </button>
                        @if(!$isAlreadyClaimed)
                            <button type="submit"
                                class="px-4 py-2 bg-gradient-to-r from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700 text-white text-xs font-bold rounded-lg shadow-sm transition-all focus:outline-none focus:ring-2 focus:ring-amber-500">
                                Submit Claim
                            </button>
                        @endif
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif
</div>
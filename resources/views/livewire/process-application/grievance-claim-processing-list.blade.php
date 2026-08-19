<div class="w-full space-y-6" wire:loading.class="opacity-70">
    {{-- Loading indicator --}}
    <div wire:loading.flex wire:target="selected_district, activeTab, statusFilter, updateGrievanceStatus, updateClaimStatus"
        class="h-1 w-full bg-gradient-to-r from-orange-500 via-indigo-500 to-emerald-500 animate-pulse rounded-t-2xl fixed top-0 left-0 z-50">
    </div>

    {{-- Main Container Card --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
        {{-- Header Section --}}
        <div class="px-6 py-5 bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 flex flex-wrap items-center justify-between gap-4 shadow-md relative overflow-hidden">
            <div class="absolute -right-6 -bottom-6 w-32 h-32 bg-indigo-500/10 rounded-full blur-xl pointer-events-none"></div>
            <div class="relative z-10 flex items-center gap-3.5">
                <div class="p-2.5 bg-white/10 backdrop-blur-md rounded-xl text-indigo-300 shadow-inner ring-1 ring-white/20">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <div>
                    <h2 class="text-lg font-extrabold text-white tracking-wide flex items-center gap-2 drop-shadow-sm">
                        Grievance & Claim Resolution Portal (Verification Level 1)
                    </h2>
                </div>
            </div>

            {{-- Tab Switcher --}}
            <div class="flex items-center gap-2 bg-slate-800/80 p-1 rounded-xl border border-slate-700">
                <button type="button" wire:click="setTab('grievance')"
                    class="px-4 py-2 text-xs font-bold rounded-lg transition-all flex items-center gap-2 cursor-pointer {{ $activeTab === 'grievance' ? 'bg-amber-500 text-slate-950 shadow-md' : 'text-slate-300 hover:text-white hover:bg-slate-700/60' }}">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                    <span>Grievances List</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $activeTab === 'grievance' ? 'bg-amber-950/30 text-amber-950' : 'bg-slate-700 text-slate-200' }}">
                        {{ count($grievances) }}
                    </span>
                </button>
                <button type="button" wire:click="setTab('claim')"
                    class="px-4 py-2 text-xs font-bold rounded-lg transition-all flex items-center gap-2 cursor-pointer {{ $activeTab === 'claim' ? 'bg-blue-500 text-white shadow-md' : 'text-slate-300 hover:text-white hover:bg-slate-700/60' }}">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>Claims List</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $activeTab === 'claim' ? 'bg-blue-950/40 text-white' : 'bg-slate-700 text-slate-200' }}">
                        {{ count($claims) }}
                    </span>
                </button>
            </div>
        </div>

        {{-- Filter Control Bar --}}
        <div class="p-6 bg-gray-50 dark:bg-gray-800/50 border-b border-gray-100 dark:border-gray-700">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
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
                    <select id="selected_district" wire:model.live="selected_district"
                        @if($is_district_disabled) disabled @endif
                        class="w-full px-4 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white shadow-sm transition-all {{ $is_district_disabled ? 'bg-gray-200 dark:bg-gray-600 cursor-not-allowed text-gray-500' : '' }}">
                        <option value="">Select District</option>
                        @foreach($districts as $d)
                        <option value="{{ $d['lgd_code'] }}">{{ strtoupper($d['name']) }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Status Filter --}}
                <div>
                    <label for="statusFilter" class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">
                        Filter Status
                    </label>
                    <select id="statusFilter" wire:model.live="statusFilter"
                        class="w-full px-4 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white shadow-sm transition-all cursor-pointer">
                        <option value="all">All Statuses</option>
                        <option value="0">Pending Verification (Level 1 - Verifier)</option>
                        <option value="1">Pending Approval (Level 2 - Approver)</option>
                        <option value="2">Final Approved</option>
                        <option value="-1">Rejected</option>
                    </select>
                </div>

                {{-- Search Query Input --}}
                <div>
                    <label for="searchQuery" class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">
                        Search Ref No / Name / Mobile
                    </label>
                    <div class="relative">
                        <input type="text" id="searchQuery" wire:model.live.debounce.300ms="searchQuery"
                            placeholder="Type to search..."
                            class="w-full pl-9 pr-4 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white shadow-sm transition-all">
                        <svg class="w-4 h-4 text-gray-400 absolute left-3 top-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                </div>
            </div>
        </div>

        {{-- Table Content Area --}}
        <div class="p-6">
            @if(empty($selected_district))
            <div class="text-center py-12 bg-amber-50/50 dark:bg-amber-950/20 rounded-2xl border border-dashed border-amber-200 dark:border-amber-900/60">
                <svg class="w-12 h-12 text-amber-500 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <p class="text-sm font-bold text-amber-900 dark:text-amber-300">Please Select a District</p>
                <p class="text-xs text-amber-700 dark:text-amber-400 mt-1">Select a district from the dropdown above to load submitted grievances or claims.</p>
            </div>
            @elseif($activeTab === 'grievance')
            {{-- Grievances Table --}}
            @if(count($grievances) > 0)
            <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-left text-sm">
                    <thead class="bg-slate-900 text-white text-[11px] font-extrabold uppercase tracking-wider">
                        <tr>
                            <th class="px-4 py-3.5">Sl. No.</th>
                            <th class="px-4 py-3.5">Grievance Ref No</th>
                            <th class="px-4 py-3.5">Objector Details</th>
                            <th class="px-4 py-3.5">Target Beneficiary</th>
                            <th class="px-4 py-3.5">Submitted On</th>
                            <th class="px-4 py-3.5 text-center">Status</th>
                            <th class="px-4 py-3.5 text-center">Action (Verifier / Approver)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700 bg-white dark:bg-gray-800">
                        @foreach($grievances as $idx => $g)
                        @php $gRef = $g['grievance_reference_no'] ?? ($g['app_serial'] ?? ''); @endphp
                        <tr class="hover:bg-amber-50/40 dark:hover:bg-amber-950/20 transition-colors">
                            <td class="px-4 py-3 font-mono text-xs text-gray-500">{{ $idx + 1 }}</td>
                            <td class="px-4 py-3">
                                <span class="font-mono text-xs font-bold text-amber-900 dark:text-amber-300 bg-amber-100 dark:bg-amber-950/50 px-2.5 py-1 rounded-lg border border-amber-300/80 shadow-2xs">
                                    {{ $g['grievance_reference_no'] ?? 'N/A' }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-extrabold text-gray-900 dark:text-white text-xs">{{ $g['objector_name'] ?? 'N/A' }}</div>
                                <div class="text-[11px] text-gray-500 dark:text-gray-400">Father: {{ $g['father_name'] ?? 'N/A' }}</div>
                                <div class="text-[11px] font-mono text-gray-600 dark:text-gray-300">Mob: {{ $g['mobile_no'] ?? 'N/A' }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-bold text-gray-900 dark:text-white text-xs">{{ $g['applicant_name'] ?? 'N/A' }}</div>
                                <div class="text-[11px] font-mono text-gray-500">Application ID: {{ isset($g['app_serial']) ? (str_pad($g['lgd_district_code'] ?? $selected_district, 3, '0', STR_PAD_LEFT) . $g['app_serial']) : 'N/A' }}</div>
                            </td>
                            <td class="px-4 py-3 text-xs text-gray-600 dark:text-gray-400 font-mono">
                                {{ isset($g['created_at']) ? date('d-m-Y h:i A', strtotime($g['created_at'])) : 'N/A' }}
                            </td>
                            <td class="px-4 py-3 text-center">
                                @php $st = (int)($g['grievance_status'] ?? 0); @endphp
                                @if($st === 0)
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-300 inline-flex items-center gap-1">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-ping"></span>
                                    Pending Verification (Level 1)
                                </span>
                                @elseif($st === 1)
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-800 border border-blue-300 inline-flex items-center gap-1">
                                    <span class="w-1.5 h-1.5 rounded-full bg-blue-500 animate-ping"></span>
                                    Verified - Pending Approval (Level 2)
                                </span>
                                @elseif($st === 2)
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-300 inline-flex items-center gap-1">
                                    ✓ Final Approved
                                </span>
                                @elseif($st === -1)
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800 border border-rose-300 inline-flex items-center gap-1">
                                    ✕ Rejected
                                </span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center">
                                <div class="flex items-center justify-center gap-2">
                                    @if($st === 0)
                                    <button type="button" wire:click="openActionModal('{{ $gRef }}', 'grievance', 1)"
                                        class="px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-bold shadow-xs hover:shadow transition-all flex items-center gap-1 cursor-pointer">
                                        <span>Verify & Recommend</span>
                                    </button>
                                    <button type="button" wire:click="openActionModal('{{ $gRef }}', 'grievance', -1)"
                                        class="px-3 py-1.5 bg-rose-600 hover:bg-rose-700 text-white rounded-lg text-xs font-bold shadow-xs hover:shadow transition-all flex items-center gap-1 cursor-pointer">
                                        <span>Reject</span>
                                    </button>
                                    @else
                                    <button type="button" wire:click="openViewModal('{{ $gRef }}', 'grievance')"
                                        class="px-3 py-1.5 bg-slate-600 hover:bg-slate-700 text-white rounded-lg text-xs font-bold shadow-xs cursor-pointer">
                                        <span>View Details</span>
                                    </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @else
            <div class="text-center py-12 bg-gray-50 dark:bg-gray-800/50 rounded-xl border border-dashed border-gray-300 dark:border-gray-700">
                <svg class="w-12 h-12 text-gray-400 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <p class="text-sm font-bold text-gray-600 dark:text-gray-300">No Grievance Submissions Found</p>
                <p class="text-xs text-gray-400 mt-1">No submitted grievance records found matching your filter.</p>
            </div>
            @endif
            @else
            {{-- Claims Table --}}
            @if(count($claims) > 0)
            <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-left text-sm">
                    <thead class="bg-slate-900 text-white text-[11px] font-extrabold uppercase tracking-wider">
                        <tr>
                            <th class="px-4 py-3.5">Sl. No.</th>
                            <th class="px-4 py-3.5">Claim Ref No</th>
                            <th class="px-4 py-3.5">Member / Applicant Name</th>
                            <th class="px-4 py-3.5">Mobile & Aadhaar</th>
                            <th class="px-4 py-3.5">Submitted On</th>
                            <th class="px-4 py-3.5 text-center">Status</th>
                            <th class="px-4 py-3.5 text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700 bg-white dark:bg-gray-800">
                        @foreach($claims as $idx => $c)
                        @php $cRef = $c['claim_reference_number'] ?? ($c['app_serial'] ?? ''); @endphp
                        <tr class="hover:bg-blue-50/40 dark:hover:bg-blue-950/20 transition-colors">
                            <td class="px-4 py-3 font-mono text-xs text-gray-500">{{ $idx + 1 }}</td>
                            <td class="px-4 py-3">
                                <span class="font-mono text-xs font-bold text-blue-900 dark:text-blue-300 bg-blue-100 dark:bg-blue-950/50 px-2.5 py-1 rounded-lg border border-blue-300/80 shadow-2xs">
                                    {{ $c['claim_reference_number'] ?? 'N/A' }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-extrabold text-gray-900 dark:text-white text-xs">{{ $c['member_name'] ?? 'N/A' }}</div>
                                <div class="text-[11px] font-mono text-gray-500">Application ID: {{ isset($c['app_serial']) ? (str_pad($c['lgd_district_code'] ?? $selected_district, 3, '0', STR_PAD_LEFT) . $c['app_serial']) : 'N/A' }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="text-xs font-mono text-gray-800 dark:text-gray-200">Mob: {{ $c['mobile_no'] ?? 'N/A' }}</div>
                                <div class="text-[11px] font-mono text-gray-500">Aadhaar: {{ $c['aadhaar_no'] ?? 'N/A' }}</div>
                            </td>
                            <td class="px-4 py-3 text-xs text-gray-600 dark:text-gray-400 font-mono">
                                {{ isset($c['created_at']) ? date('d-m-Y h:i A', strtotime($c['created_at'])) : 'N/A' }}
                            </td>
                            <td class="px-4 py-3 text-center">
                                @php $st = (int)($c['claim_status'] ?? 0); @endphp
                                @if($st === 0)
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-300 inline-flex items-center gap-1">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-ping"></span>
                                    Pending Verification (Level 1)
                                </span>
                                @elseif($st === 1)
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-800 border border-blue-300 inline-flex items-center gap-1">
                                    <span class="w-1.5 h-1.5 rounded-full bg-blue-500 animate-ping"></span>
                                    Verified - Pending Approval (Level 2)
                                </span>
                                @elseif($st === 2)
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-300 inline-flex items-center gap-1">
                                    ✓ Final Approved
                                </span>
                                @elseif($st === -1)
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800 border border-rose-300 inline-flex items-center gap-1">
                                    ✕ Rejected
                                </span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center">
                                <div class="flex items-center justify-center gap-2">
                                    @if($st === 0)
                                    <button type="button" wire:click="openActionModal('{{ $cRef }}', 'claim', 1)"
                                        class="px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-bold shadow-xs hover:shadow transition-all flex items-center gap-1 cursor-pointer">
                                        <span>Verify & Recommend</span>
                                    </button>
                                    <button type="button" wire:click="openActionModal('{{ $cRef }}', 'claim', -1)"
                                        class="px-3 py-1.5 bg-rose-600 hover:bg-rose-700 text-white rounded-lg text-xs font-bold shadow-xs hover:shadow transition-all flex items-center gap-1 cursor-pointer">
                                        <span>Reject</span>
                                    </button>
                                    @else
                                    <button type="button" wire:click="openViewModal('{{ $cRef }}', 'claim')"
                                        class="px-3 py-1.5 bg-slate-600 hover:bg-slate-700 text-white rounded-lg text-xs font-bold shadow-xs cursor-pointer">
                                        <span>View Details</span>
                                    </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @else
            <div class="text-center py-12 bg-gray-50 dark:bg-gray-800/50 rounded-xl border border-dashed border-gray-300 dark:border-gray-700">
                <svg class="w-12 h-12 text-gray-400 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <p class="text-sm font-bold text-gray-600 dark:text-gray-300">No Claim Submissions Found</p>
                <p class="text-xs text-gray-400 mt-1">No submitted claim records found matching your filter.</p>
            </div>
            @endif
            @endif
        </div>
    </div>

    {{-- Action & Review Modal Popup --}}
    @if($is_modal_open && $selected_record)
    <div class="fixed inset-0 z-[100] overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="fixed inset-0 bg-slate-950/70 backdrop-blur-xs transition-opacity" aria-hidden="true" wire:click="closeModal"></div>
        <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
            <div class="relative transform overflow-hidden rounded-2xl bg-white dark:bg-gray-800 text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-2xl border border-gray-100 dark:border-gray-700">
                {{-- Modal Header --}}
                <div class="px-6 py-4 bg-gradient-to-r {{ $target_status === -1 ? 'from-rose-900 to-slate-900' : 'from-indigo-900 to-slate-900' }} text-white flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-extrabold flex items-center gap-2">
                            <span>{{ $action_title }}</span>
                            <span class="text-xs font-mono px-2 py-0.5 rounded bg-white/10 text-indigo-200">
                                {{ $modal_category === 'grievance' ? ($selected_record['grievance_reference_no'] ?? 'Grievance') : ($selected_record['claim_reference_number'] ?? 'Claim') }}
                            </span>
                        </h3>
                    </div>
                    <button type="button" wire:click="closeModal" class="text-gray-300 hover:text-white p-1 rounded-lg">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                {{-- Modal Content Body --}}
                <div class="p-6 space-y-4">
                    @if($modal_category === 'grievance')
                    {{-- Grievance Details Grid --}}
                    <div class="grid grid-cols-2 gap-4 bg-gray-50 dark:bg-gray-700/40 p-4 rounded-xl text-xs border border-gray-200 dark:border-gray-700">
                        <div><span class="text-gray-500 block">Objector Name:</span><strong class="text-gray-900 dark:text-white">{{ $selected_record['objector_name'] ?? 'N/A' }}</strong></div>
                        <div><span class="text-gray-500 block">Mobile No:</span><strong class="text-gray-900 dark:text-white font-mono">{{ $selected_record['mobile_no'] ?? 'N/A' }}</strong></div>
                        <div><span class="text-gray-500 block">Father Name:</span><strong class="text-gray-900 dark:text-white">{{ $selected_record['father_name'] ?? 'N/A' }}</strong></div>
                        <div><span class="text-gray-500 block">Target Beneficiary:</span><strong class="text-gray-900 dark:text-white">{{ $selected_record['applicant_name'] ?? 'N/A' }}</strong></div>
                        <div><span class="text-gray-500 block">Application ID:</span><strong class="text-gray-900 dark:text-white font-mono">{{ isset($selected_record['app_serial']) ? (str_pad($selected_record['lgd_district_code'] ?? $selected_district, 3, '0', STR_PAD_LEFT) . $selected_record['app_serial']) : 'N/A' }}</strong></div>
                        <div><span class="text-gray-500 block">Grievance Type:</span><strong class="text-amber-600 dark:text-amber-400">{{ $selected_record['grievance_type'] ?? 'General' }}</strong></div>
                    </div>
                    @else
                    {{-- Claim Details Grid --}}
                    <div class="grid grid-cols-2 gap-4 bg-gray-50 dark:bg-gray-700/40 p-4 rounded-xl text-xs border border-gray-200 dark:border-gray-700">
                        <div><span class="text-gray-500 block">Member / Applicant:</span><strong class="text-gray-900 dark:text-white">{{ $selected_record['member_name'] ?? 'N/A' }}</strong></div>
                        <div><span class="text-gray-500 block">Mobile No:</span><strong class="text-gray-900 dark:text-white font-mono">{{ $selected_record['mobile_no'] ?? 'N/A' }}</strong></div>
                        <div><span class="text-gray-500 block">Aadhaar No:</span><strong class="text-gray-900 dark:text-white font-mono">{{ $selected_record['aadhaar_no'] ?? 'N/A' }}</strong></div>
                        <div><span class="text-gray-500 block">Application ID:</span><strong class="text-gray-900 dark:text-white font-mono">{{ isset($selected_record['app_serial']) ? (str_pad($selected_record['lgd_district_code'] ?? $selected_district, 3, '0', STR_PAD_LEFT) . $selected_record['app_serial']) : 'N/A' }}</strong></div>
                    </div>
                    @endif

                    {{-- Reason / Description --}}
                    @if(!empty($selected_record['reason']) || !empty($selected_record['remarks']))
                    <div class="p-3 bg-indigo-50/50 dark:bg-indigo-950/30 rounded-xl border border-indigo-100 dark:border-indigo-900/40 text-xs">
                        <span class="text-indigo-900 dark:text-indigo-300 font-bold block mb-1">Details & Remarks:</span>
                        <p class="text-gray-700 dark:text-gray-300 leading-relaxed">{{ $selected_record['reason'] ?? $selected_record['remarks'] ?? 'No additional details provided.' }}</p>
                    </div>
                    @endif

                    {{-- Document View --}}
                    @if(!empty($selected_record['document_id']))
                    <div class="flex items-center justify-between p-3 bg-slate-100 dark:bg-slate-700/60 rounded-xl">
                        <span class="text-xs font-medium text-gray-700 dark:text-gray-300 flex items-center gap-1.5">
                            📄 Uploaded Verification Document
                        </span>
                        <a href="{{ route('annapurna-yojana.document', ['documentId' => $selected_record['document_id'], 'lgd_district_code' => $selected_district]) }}" target="_blank"
                            class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-lg transition-all inline-flex items-center gap-1">
                            <span>View Document</span> ↗
                        </a>
                    </div>
                    @endif

                    @if(!$is_view_only)
                    {{-- Processing Remarks Input --}}
                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">Action Remarks / Recommendation Note (Optional):</label>
                        <textarea wire:model="action_remarks" rows="2" placeholder="Enter processing remarks here..."
                            class="w-full p-2.5 text-xs border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white"></textarea>
                    </div>
                    @endif
                </div>

                {{-- Modal Footer --}}
                <div class="px-6 py-4 bg-gray-50 dark:bg-gray-700/50 flex items-center justify-end gap-3 rounded-b-2xl">
                    <button type="button" wire:click="closeModal" class="px-4 py-2 text-xs font-bold text-gray-600 hover:text-gray-800 dark:text-gray-300 rounded-xl bg-gray-200 dark:bg-gray-600 hover:bg-gray-300 cursor-pointer">
                        Cancel
                    </button>
                    @if(!$is_view_only)
                    <button type="button" wire:click="confirmAction"
                        class="px-5 py-2 text-xs font-bold text-white rounded-xl shadow-md transition-all cursor-pointer {{ $target_status === -1 ? 'bg-rose-600 hover:bg-rose-700' : ($target_status === 2 ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-indigo-600 hover:bg-indigo-700') }}">
                        Confirm {{ $action_title }}
                    </button>
                    @endif
                </div>
            </div>
        </div>
    </div>
    @endif
</div>
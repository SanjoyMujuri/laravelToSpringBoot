<div class="w-full space-y-6" wire:loading.class="opacity-70">
    {{-- Loading indicator --}}
    <div wire:loading.flex wire:target="activeTab, statusFilter, updateGrievanceStatus, updateClaimStatus"
        class="h-1 w-full bg-gradient-to-r from-orange-500 via-indigo-500 to-emerald-500 animate-pulse rounded-t-2xl fixed top-0 left-0 z-50">
    </div>

    {{-- Main Container Card --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
        {{-- Header Section --}}
        <div class="px-6 py-5 bg-gradient-to-r from-orange-600 via-orange-500 to-amber-500 flex flex-wrap items-center justify-between gap-4 shadow-md relative overflow-hidden text-white">
            <div class="absolute -right-6 -bottom-6 w-32 h-32 bg-white/10 rounded-full blur-xl pointer-events-none"></div>
            <div class="relative z-10 flex items-center gap-3.5">
                <div class="p-2.5 bg-white/20 backdrop-blur-md rounded-xl text-white shadow-inner ring-1 ring-white/30">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <div>
                    <h2 class="text-lg font-extrabold text-white tracking-wide flex items-center gap-2 drop-shadow-sm">
                        Grievance & Claim List
                    </h2>
                </div>
            </div>

            {{-- Tab Switcher & Export Excel --}}
            <div class="flex items-center gap-3">
                <button type="button" wire:click="exportExcel" x-on:click="$dispatch('showloader'); setTimeout(() => $dispatch('hideloader'), 2000)"
                    class="px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-md transition-all flex items-center gap-1.5 cursor-pointer border border-emerald-500">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span>Export Excel</span>
                </button>

                <div class="flex items-center gap-2 bg-slate-800/80 p-1 rounded-xl border border-slate-700">
                    <button type="button" wire:click="setTab('grievance')"
                        class="px-4 py-2 text-xs font-bold rounded-lg transition-all flex items-center gap-2 cursor-pointer {{ $activeTab === 'grievance' ? 'bg-orange-500 text-white shadow-md' : 'text-slate-300 hover:text-white hover:bg-slate-700/60' }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                        <span>Grievances List</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $activeTab === 'grievance' ? 'bg-orange-950/40 text-white' : 'bg-slate-700 text-slate-200' }}">
                            {{ isset($grievancesCount) ? $grievancesCount : ($grievances instanceof \Illuminate\Pagination\LengthAwarePaginator ? $grievances->total() : count($grievances)) }}
                        </span>
                    </button>
                    <button type="button" wire:click="setTab('claim')"
                        class="px-4 py-2 text-xs font-bold rounded-lg transition-all flex items-center gap-2 cursor-pointer {{ $activeTab === 'claim' ? 'bg-orange-500 text-white shadow-md' : 'text-slate-300 hover:text-white hover:bg-slate-700/60' }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Claims List</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $activeTab === 'claim' ? 'bg-orange-950/40 text-white' : 'bg-slate-700 text-slate-200' }}">
                            {{ isset($claimsCount) ? $claimsCount : ($claims instanceof \Illuminate\Pagination\LengthAwarePaginator ? $claims->total() : count($claims)) }}
                        </span>
                    </button>
                </div>
            </div>
        </div>

        {{-- Filter Area with LGD Master --}}
        <div class="p-6 bg-gray-50 dark:bg-gray-800/50 border-b border-gray-100 dark:border-gray-700">
            <livewire:filter-lgd-master :button_show="1" />
        </div>

        {{-- Table Content Area --}}
        <div class="p-6">
            <div class="flex flex-wrap items-center justify-between gap-4 pb-4">
                <div class="flex items-center gap-2 text-xs font-semibold text-gray-600 dark:text-gray-300">
                    <span>Rows per page:</span>
                    <select wire:model.live="perPage" class="px-2.5 py-1 text-xs border border-gray-300 rounded-lg dark:bg-gray-700 dark:border-gray-600 cursor-pointer">
                        <option value="10">10</option>
                        <option value="15">15</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                </div>

                {{-- Search Box --}}
                <div class="w-full sm:w-80 relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <svg class="h-4 w-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                    <input type="text" wire:model.live.debounce.300ms="searchQuery"
                        placeholder="Search Ref No / Mobile / Name / App ID..."
                        class="w-full pl-9 pr-8 py-1.5 text-xs border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white shadow-xs transition-all">
                    @if(!empty($searchQuery))
                    <button type="button" wire:click="$set('searchQuery', '')" class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-gray-400 hover:text-gray-600 cursor-pointer">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                    @endif
                </div>
            </div>

            @if(empty($selected_district))
            <div class="text-center py-12 bg-rose-50/50 dark:bg-rose-950/20 rounded-2xl border border-dashed border-rose-200 dark:border-rose-900/60">
                <svg class="w-12 h-12 text-rose-400 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <p class="text-sm font-bold text-rose-900 dark:text-rose-300">District Session Not Found</p>
                <p class="text-xs text-rose-700 dark:text-rose-400 mt-1">Your district could not be resolved from the session. Please log in again.</p>
            </div>
            @elseif($activeTab === 'grievance')
            {{-- Grievances Table --}}
            @if(count($grievances) > 0)
            <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-left text-sm">
                    <thead class="bg-gradient-to-r from-orange-600 via-orange-500 to-amber-500 text-white text-[11px] font-extrabold uppercase tracking-wider shadow-sm">
                        <tr>
                            <th class="px-4 py-3.5">Sl. No.</th>
                            <th class="px-4 py-3.5">Grievance Ref No</th>
                            <th class="px-4 py-3.5">Objector Details</th>
                            <th class="px-4 py-3.5">Target Beneficiary</th>
                            <th class="px-4 py-3.5">Beneficiary Address</th>
                            <th class="px-4 py-3.5">Grievance Submitted On</th>
                            <th class="px-4 py-3.5 text-center">Status</th>
                            <th class="px-4 py-3.5 text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700 bg-white dark:bg-gray-800">
                        @foreach($grievances as $idx => $g)
                        @php $gRef = $g['grievance_reference_no'] ?? ($g['app_serial'] ?? ''); @endphp
                        <tr class="hover:bg-amber-50/40 dark:hover:bg-amber-950/20 transition-colors">
                            <td class="px-4 py-3 font-mono text-xs text-gray-500">{{ (($grievances->currentPage() - 1) * $grievances->perPage()) + $idx + 1 }}</td>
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
                            <td class="px-4 py-3 text-xs leading-snug">
                                @php
                                $distCode = $g['lgd_district_code'] ?? null;
                                $blockCode = $g['lgd_block_mc_code'] ?? null;
                                $gpCode = $g['lgd_gp_ward_code'] ?? null;
                                $rawAddr = $g['address'] ?? $g['objector_address'] ?? null;
                                $lgdNames = \App\Helpers\LocationHelper::resolveLgdNames($distCode, $blockCode, $gpCode);
                                $dName = $lgdNames['district'] ?? ($distCode ? "Dist Code: {$distCode}" : null);
                                $bName = $lgdNames['block'] ?? ($blockCode ? "Block Code: {$blockCode}" : null);
                                $gName = $lgdNames['gp'] ?? ($gpCode ? "GP/Ward Code: {$gpCode}" : null);
                                @endphp
                                <div class="space-y-0.5">
                                    @if($dName)
                                    <div class="text-gray-900 dark:text-white font-medium">
                                        <span class="text-gray-400 text-[10px] font-normal uppercase">Dist:</span> {{ $dName }}
                                    </div>
                                    @endif
                                    @if($bName)
                                    <div class="text-gray-700 dark:text-gray-300">
                                        <span class="text-gray-400 text-[10px] font-normal uppercase">Block/MC:</span> {{ $bName }}
                                    </div>
                                    @endif
                                    @if($gName)
                                    <div class="text-gray-700 dark:text-gray-300">
                                        <span class="text-gray-400 text-[10px] font-normal uppercase">GP/Ward:</span> {{ $gName }}
                                    </div>
                                    @endif
                                    @if(!empty($rawAddr))
                                    <div class="text-indigo-700 dark:text-indigo-300 font-medium truncate max-w-[200px]" title="{{ $rawAddr }}">
                                        <span class="text-gray-400 text-[10px] font-normal uppercase">Addr:</span> {{ $rawAddr }}
                                    </div>
                                    @endif
                                    @if(!$dName && !$bName && !$gName && empty($rawAddr))
                                    <span class="text-gray-400 italic">N/A</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3 text-xs text-gray-600 dark:text-gray-400 font-mono">
                                {{ isset($g['created_at']) ? date('d-m-Y h:i A', strtotime($g['created_at'])) : 'N/A' }}
                            </td>
                            <td class="px-4 py-3 text-center whitespace-nowrap">
                                @php
                                $appSer = $g['app_serial'] ?? '';
                                $famId = $g['family_id'] ?? '';
                                $statusKey = (string)($appSer ?: $famId);
                                $distCode = $g['lgd_district_code'] ?? $selected_district;
                                $label = $fetchedStatuses[$statusKey] ?? null;
                                @endphp

                                @if(!empty($label))
                                    @php
                                    $statusClass = 'bg-blue-100 text-blue-800 border-blue-200 dark:bg-blue-900/30 dark:text-blue-400 dark:border-blue-800';
                                    $dotClass = 'bg-blue-500';

                                    if (str_contains($label, 'Further Verification') || str_contains($label, 'Further verified')) {
                                        $statusClass = 'bg-amber-100 text-amber-800 border-amber-200 dark:bg-amber-900/30 dark:text-amber-400 dark:border-amber-800';
                                        $dotClass = 'bg-amber-500';
                                    } elseif ($label === 'Bank Validation Failed') {
                                        $statusClass = 'bg-rose-100 text-rose-800 border-rose-200 dark:bg-rose-900/30 dark:text-rose-400 dark:border-rose-800';
                                        $dotClass = 'bg-rose-500';
                                    } elseif ($label === 'Approved For Payment') {
                                        $statusClass = 'bg-emerald-100 text-emerald-800 border-emerald-200 dark:bg-emerald-900/30 dark:text-emerald-400 dark:border-emerald-800';
                                        $dotClass = 'bg-emerald-500';
                                    } elseif ($label === 'Under Process') {
                                        $statusClass = 'bg-blue-100 text-blue-800 border-blue-200 dark:bg-blue-900/30 dark:text-blue-400 dark:border-blue-800';
                                        $dotClass = 'bg-blue-500';
                                    } elseif (str_contains(strtolower($label), 'reject') || str_contains(strtolower($label), 'exclude')) {
                                        $statusClass = 'bg-rose-100 text-rose-800 border-rose-200 dark:bg-rose-900/30 dark:text-rose-400 dark:border-rose-800';
                                        $dotClass = 'bg-rose-500';
                                    } elseif (str_contains(strtolower($label), 'not applying') || str_contains(strtolower($label), 'not applied')) {
                                        $statusClass = 'bg-slate-100 text-slate-800 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700';
                                        $dotClass = 'bg-slate-400';
                                    }
                                    @endphp
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold border shadow-2xs {{ $statusClass }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $dotClass }} animate-pulse"></span>
                                        {{ $label }}
                                    </span>
                                @else
                                    <button type="button"
                                        wire:click.stop="loadRowStatus('{{ $appSer }}', '{{ $distCode }}', '{{ $famId }}')"
                                        wire:loading.attr="disabled"
                                        wire:target="loadRowStatus('{{ $appSer }}', '{{ $distCode }}', '{{ $famId }}')"
                                        title="Click to check current status"
                                        class="p-1.5 inline-flex items-center justify-center text-amber-700 dark:text-amber-300 bg-amber-100 hover:bg-amber-200 dark:bg-amber-950/60 dark:hover:bg-amber-900/80 rounded-full border border-amber-300 dark:border-amber-700 shadow-2xs transition-all cursor-pointer">
                                        <svg wire:loading wire:target="loadRowStatus('{{ $appSer }}', '{{ $distCode }}', '{{ $famId }}')" class="animate-spin w-4 h-4 text-amber-600 dark:text-amber-400" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                        </svg>
                                        <svg wire:loading.remove wire:target="loadRowStatus('{{ $appSer }}', '{{ $distCode }}', '{{ $famId }}')" class="w-4 h-4 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                    </button>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center">
                                <div class="flex items-center justify-center gap-2">
                                    @if(\App\Helpers\WorkFlowPermissionHelper::canDownloadApplication())
                                    @if(!empty($g['family_id']) && $g['family_id'] != '0' && $g['family_id'] != 'N/A')
                                    <button type="button"
                                        wire:click.stop="openPreviewModal('{{ $g['family_id'] }}', '{{ $g['lgd_district_code'] ?? $selected_district }}')"
                                        wire:loading.attr="disabled"
                                        wire:target="openPreviewModal('{{ $g['family_id'] }}', '{{ $g['lgd_district_code'] ?? $selected_district }}')"
                                        class="px-3.5 py-1.5 bg-[#b45309] hover:bg-[#92400e] text-white text-xs font-bold rounded-lg shadow-xs hover:shadow transition-all inline-flex items-center gap-1.5 cursor-pointer border border-amber-700 disabled:opacity-75">
                                        <svg wire:loading.remove wire:target="openPreviewModal('{{ $g['family_id'] }}', '{{ $g['lgd_district_code'] ?? $selected_district }}')" class="w-3.5 h-3.5 text-amber-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                        <svg wire:loading wire:target="openPreviewModal('{{ $g['family_id'] }}', '{{ $g['lgd_district_code'] ?? $selected_district }}')" class="animate-spin w-3.5 h-3.5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                        </svg>
                                        <span wire:loading.remove wire:target="openPreviewModal('{{ $g['family_id'] }}', '{{ $g['lgd_district_code'] ?? $selected_district }}')">View</span>
                                        <span wire:loading wire:target="openPreviewModal('{{ $g['family_id'] }}', '{{ $g['lgd_district_code'] ?? $selected_district }}')">Loading...</span>
                                    </button>
                                    @endif
                                    @endif
                                    <button type="button" wire:click="openModal('{{ $gRef }}', 'grievance')"
                                        class="px-3.5 py-1.5 bg-slate-800 hover:bg-slate-900 text-white rounded-lg text-xs font-bold shadow-xs hover:shadow transition-all inline-flex items-center gap-1.5 cursor-pointer border border-slate-700">
                                        <svg class="w-3.5 h-3.5 text-indigo-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                        <span>View Details</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
                @if ($grievances instanceof \Illuminate\Pagination\LengthAwarePaginator && $grievances->hasPages())
                <div class="px-6 py-4 border-t border-gray-150 dark:border-gray-750 bg-gray-50/50 dark:bg-gray-900/30 flex justify-center">
                    <div class="text-xs">
                        {{ $grievances->links('vendor.livewire.simple') }}
                    </div>
                </div>
                @endif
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
                    <thead class="bg-gradient-to-r from-orange-600 via-orange-500 to-amber-500 text-white text-[11px] font-extrabold uppercase tracking-wider shadow-sm">
                        <tr>
                            <th class="px-4 py-3.5">Sl. No.</th>
                            <th class="px-4 py-3.5">Claim Ref No</th>
                            <th class="px-4 py-3.5">Member / Applicant Name</th>
                            <th class="px-4 py-3.5">Mobile & Aadhaar</th>
                            <th class="px-4 py-3.5">Address</th>
                            <th class="px-4 py-3.5">Claim Submitted On</th>
                            <th class="px-4 py-3.5 text-center">Status</th>
                            <th class="px-4 py-3.5 text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700 bg-white dark:bg-gray-800">
                        @foreach($claims as $idx => $c)
                        @php $cRef = $c['claim_reference_number'] ?? ($c['app_serial'] ?? ''); @endphp
                        <tr class="hover:bg-blue-50/40 dark:hover:bg-blue-950/20 transition-colors">
                            <td class="px-4 py-3 font-mono text-xs text-gray-500">{{ (($claims->currentPage() - 1) * $claims->perPage()) + $idx + 1 }}</td>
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
                            <td class="px-4 py-3 text-xs leading-snug">
                                @php
                                $distCode = $c['lgd_district_code'] ?? null;
                                $blockCode = $c['lgd_block_mc_code'] ?? null;
                                $gpCode = $c['lgd_gp_ward_code'] ?? null;
                                $rawAddr = $c['address'] ?? $c['claimant_address'] ?? null;
                                $lgdNames = \App\Helpers\LocationHelper::resolveLgdNames($distCode, $blockCode, $gpCode);
                                $dName = $lgdNames['district'] ?? ($distCode ? "Dist Code: {$distCode}" : null);
                                $bName = $lgdNames['block'] ?? ($blockCode ? "Block Code: {$blockCode}" : null);
                                $gName = $lgdNames['gp'] ?? ($gpCode ? "GP/Ward Code: {$gpCode}" : null);
                                @endphp
                                <div class="space-y-0.5">
                                    @if($dName)
                                    <div class="text-gray-900 dark:text-white font-medium">
                                        <span class="text-gray-400 text-[10px] font-normal uppercase">Dist:</span> {{ $dName }}
                                    </div>
                                    @endif
                                    @if($bName)
                                    <div class="text-gray-700 dark:text-gray-300">
                                        <span class="text-gray-400 text-[10px] font-normal uppercase">Block/MC:</span> {{ $bName }}
                                    </div>
                                    @endif
                                    @if($gName)
                                    <div class="text-gray-700 dark:text-gray-300">
                                        <span class="text-gray-400 text-[10px] font-normal uppercase">GP/Ward:</span> {{ $gName }}
                                    </div>
                                    @endif
                                    @if(!empty($rawAddr))
                                    <div class="text-blue-700 dark:text-blue-300 font-medium truncate max-w-[200px]" title="{{ $rawAddr }}">
                                        <span class="text-gray-400 text-[10px] font-normal uppercase">Addr:</span> {{ $rawAddr }}
                                    </div>
                                    @endif
                                    @if(!$dName && !$bName && !$gName && empty($rawAddr))
                                    <span class="text-gray-400 italic">N/A</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3 text-xs text-gray-600 dark:text-gray-400 font-mono">
                                {{ isset($c['created_at']) ? date('d-m-Y h:i A', strtotime($c['created_at'])) : 'N/A' }}
                            </td>
                            <td class="px-4 py-3 text-center whitespace-nowrap">
                                @php
                                $appSer = $c['app_serial'] ?? '';
                                $famId = $c['family_id'] ?? '';
                                $statusKey = (string)($appSer ?: $famId);
                                $distCode = $c['lgd_district_code'] ?? $selected_district;
                                $label = $fetchedStatuses[$statusKey] ?? null;
                                @endphp

                                @if(!empty($label))
                                    @php
                                    $statusClass = 'bg-blue-100 text-blue-800 border-blue-200 dark:bg-blue-900/30 dark:text-blue-400 dark:border-blue-800';
                                    $dotClass = 'bg-blue-500';

                                    if (str_contains($label, 'Further Verification') || str_contains($label, 'Further verified')) {
                                        $statusClass = 'bg-amber-100 text-amber-800 border-amber-200 dark:bg-amber-900/30 dark:text-amber-400 dark:border-amber-800';
                                        $dotClass = 'bg-amber-500';
                                    } elseif ($label === 'Bank Validation Failed') {
                                        $statusClass = 'bg-rose-100 text-rose-800 border-rose-200 dark:bg-rose-900/30 dark:text-rose-400 dark:border-rose-800';
                                        $dotClass = 'bg-rose-500';
                                    } elseif ($label === 'Approved For Payment') {
                                        $statusClass = 'bg-emerald-100 text-emerald-800 border-emerald-200 dark:bg-emerald-900/30 dark:text-emerald-400 dark:border-emerald-800';
                                        $dotClass = 'bg-emerald-500';
                                    } elseif ($label === 'Under Process') {
                                        $statusClass = 'bg-blue-100 text-blue-800 border-blue-200 dark:bg-blue-900/30 dark:text-blue-400 dark:border-blue-800';
                                        $dotClass = 'bg-blue-500';
                                    } elseif (str_contains(strtolower($label), 'reject') || str_contains(strtolower($label), 'exclude')) {
                                        $statusClass = 'bg-rose-100 text-rose-800 border-rose-200 dark:bg-rose-900/30 dark:text-rose-400 dark:border-rose-800';
                                        $dotClass = 'bg-rose-500';
                                    } elseif (str_contains(strtolower($label), 'not applying') || str_contains(strtolower($label), 'not applied')) {
                                        $statusClass = 'bg-slate-100 text-slate-800 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700';
                                        $dotClass = 'bg-slate-400';
                                    }
                                    @endphp
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold border shadow-2xs {{ $statusClass }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $dotClass }} animate-pulse"></span>
                                        {{ $label }}
                                    </span>
                                @else
                                    <button type="button"
                                        wire:click.stop="loadRowStatus('{{ $appSer }}', '{{ $distCode }}', '{{ $famId }}')"
                                        wire:loading.attr="disabled"
                                        wire:target="loadRowStatus('{{ $appSer }}', '{{ $distCode }}', '{{ $famId }}')"
                                        title="Click to check current status"
                                        class="p-1.5 inline-flex items-center justify-center text-amber-700 dark:text-amber-300 bg-amber-100 hover:bg-amber-200 dark:bg-amber-950/60 dark:hover:bg-amber-900/80 rounded-full border border-amber-300 dark:border-amber-700 shadow-2xs transition-all cursor-pointer">
                                        <svg wire:loading wire:target="loadRowStatus('{{ $appSer }}', '{{ $distCode }}', '{{ $famId }}')" class="animate-spin w-4 h-4 text-amber-600 dark:text-amber-400" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                        </svg>
                                        <svg wire:loading.remove wire:target="loadRowStatus('{{ $appSer }}', '{{ $distCode }}', '{{ $famId }}')" class="w-4 h-4 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                    </button>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center">
                                <div class="flex items-center justify-center gap-2">
                                    @if(\App\Helpers\WorkFlowPermissionHelper::canDownloadApplication())
                                    @if(!empty($c['family_id']) && $c['family_id'] != '0' && $c['family_id'] != 'N/A')
                                    <button type="button"
                                        wire:click.stop="openPreviewModal('{{ $c['family_id'] }}', '{{ $c['lgd_district_code'] ?? $selected_district }}')"
                                        wire:loading.attr="disabled"
                                        wire:target="openPreviewModal('{{ $c['family_id'] }}', '{{ $c['lgd_district_code'] ?? $selected_district }}')"
                                        class="px-3.5 py-1.5 bg-[#b45309] hover:bg-[#92400e] text-white text-xs font-bold rounded-lg shadow-xs hover:shadow transition-all inline-flex items-center gap-1.5 cursor-pointer border border-amber-700 disabled:opacity-75">
                                        <svg wire:loading.remove wire:target="openPreviewModal('{{ $c['family_id'] }}', '{{ $c['lgd_district_code'] ?? $selected_district }}')" class="w-3.5 h-3.5 text-amber-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                        <svg wire:loading wire:target="openPreviewModal('{{ $c['family_id'] }}', '{{ $c['lgd_district_code'] ?? $selected_district }}')" class="animate-spin w-3.5 h-3.5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                        </svg>
                                        <span wire:loading.remove wire:target="openPreviewModal('{{ $c['family_id'] }}', '{{ $c['lgd_district_code'] ?? $selected_district }}')">View</span>
                                        <span wire:loading wire:target="openPreviewModal('{{ $c['family_id'] }}', '{{ $c['lgd_district_code'] ?? $selected_district }}')">Loading...</span>
                                    </button>
                                    @endif
                                    @endif
                                    <button type="button" wire:click="openModal('{{ $cRef }}', 'claim')"
                                        class="px-3.5 py-1.5 bg-slate-800 hover:bg-slate-900 text-white rounded-lg text-xs font-bold shadow-xs hover:shadow transition-all inline-flex items-center gap-1.5 cursor-pointer border border-slate-700">
                                        <svg class="w-3.5 h-3.5 text-blue-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                        <span>View Details</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
                @if ($claims instanceof \Illuminate\Pagination\LengthAwarePaginator && $claims->hasPages())
                <div class="px-6 py-4 border-t border-gray-150 dark:border-gray-750 bg-gray-50/50 dark:bg-gray-900/30 flex justify-center">
                    <div class="text-xs">
                        {{ $claims->links('vendor.livewire.simple') }}
                    </div>
                </div>
                @endif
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
    @php
    $currStatus = (int)($modal_category === 'grievance' ? ($selected_record['grievance_status'] ?? 0) : ($selected_record['claim_status'] ?? 0));
    $docId = $selected_record['document_id'] ?? $selected_record['document_path'] ?? null;
    $mDistCode = $selected_record['lgd_district_code'] ?? $selected_district ?? null;
    $mBlockCode = $selected_record['lgd_block_mc_code'] ?? null;
    $mGpCode = $selected_record['lgd_gp_ward_code'] ?? null;
    $mRawAddr = $selected_record['address'] ?? $selected_record['objector_address'] ?? $selected_record['claimant_address'] ?? null;
    $mLgdNames = \App\Helpers\LocationHelper::resolveLgdNames($mDistCode, $mBlockCode, $mGpCode);
    @endphp
    <div x-data="{ docPreviewOpen: false, docPreviewUrl: '' }" class="fixed inset-0 z-[100] overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="fixed inset-0 bg-slate-950/70 backdrop-blur-xs transition-opacity" aria-hidden="true" wire:click="closeModal"></div>
        <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
            <div class="relative transform overflow-hidden rounded-2xl bg-white dark:bg-gray-800 text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-2xl border border-gray-100 dark:border-gray-700">
                {{-- Modal Header --}}
                <div class="px-6 py-4 bg-gradient-to-r from-indigo-950 via-slate-900 to-indigo-950 text-white flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-extrabold flex items-center gap-2">
                            <span>Record Detail</span>
                            <span class="text-xs font-mono px-2.5 py-0.5 rounded bg-white/10 text-indigo-200 border border-white/10">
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
                        <div><span class="text-gray-500 block">Objector Name:</span><strong class="text-gray-900 dark:text-white text-sm">{{ $selected_record['objector_name'] ?? 'N/A' }}</strong></div>
                        <div><span class="text-gray-500 block">Mobile No:</span><strong class="text-gray-900 dark:text-white font-mono text-sm">{{ $selected_record['mobile_no'] ?? 'N/A' }}</strong></div>
                        <div><span class="text-gray-500 block">Father Name:</span><strong class="text-gray-900 dark:text-white">{{ $selected_record['father_name'] ?? 'N/A' }}</strong></div>
                        <div><span class="text-gray-500 block">Target Beneficiary:</span><strong class="text-gray-900 dark:text-white">{{ $selected_record['applicant_name'] ?? 'N/A' }}</strong></div>
                        <div><span class="text-gray-500 block">Application ID:</span><strong class="text-gray-900 dark:text-white font-mono">{{ isset($selected_record['app_serial']) ? (str_pad($selected_record['lgd_district_code'] ?? $selected_district, 3, '0', STR_PAD_LEFT) . $selected_record['app_serial']) : 'N/A' }}</strong></div>
                        <div><span class="text-gray-500 block">Grievance Reason:</span><strong class="text-amber-600 dark:text-amber-400 font-bold">{{ $selected_record['resolved_reason_name'] ?? 'N/A' }}</strong></div>

                        {{-- Location & Address Section --}}
                        <div class="col-span-2 bg-white dark:bg-gray-800 p-3 rounded-xl border border-gray-200 dark:border-gray-700 space-y-1">
                            <span class="text-gray-500 font-extrabold block text-[11px] uppercase tracking-wide">📍 Location & Address:</span>
                            @if(!empty($mLgdNames['district']) || !empty($mDistCode))
                            <div class="text-gray-800 dark:text-gray-200"><span class="text-gray-400">District:</span> <strong>{{ $mLgdNames['district'] ?? "Code: {$mDistCode}" }}</strong></div>
                            @endif
                            @if(!empty($mLgdNames['block']) || !empty($mBlockCode))
                            <div class="text-gray-800 dark:text-gray-200"><span class="text-gray-400">Block / MC:</span> <strong>{{ $mLgdNames['block'] ?? "Code: {$mBlockCode}" }}</strong></div>
                            @endif
                            @if(!empty($mLgdNames['gp']) || !empty($mGpCode))
                            <div class="text-gray-800 dark:text-gray-200"><span class="text-gray-400">GP / Ward:</span> <strong>{{ $mLgdNames['gp'] ?? "Code: {$mGpCode}" }}</strong></div>
                            @endif
                            @if(!empty($mRawAddr))
                            <div class="text-indigo-600 dark:text-indigo-400"><span class="text-gray-400">Street Address:</span> <strong>{{ $mRawAddr }}</strong></div>
                            @endif
                        </div>
                    </div>
                    @else
                    {{-- Claim Details Grid --}}
                    <div class="grid grid-cols-2 gap-4 bg-gray-50 dark:bg-gray-700/40 p-4 rounded-xl text-xs border border-gray-200 dark:border-gray-700">
                        <div><span class="text-gray-500 block">Member / Applicant:</span><strong class="text-gray-900 dark:text-white text-sm">{{ $selected_record['member_name'] ?? 'N/A' }}</strong></div>
                        <div><span class="text-gray-500 block">Mobile No:</span><strong class="text-gray-900 dark:text-white font-mono text-sm">{{ $selected_record['mobile_no'] ?? 'N/A' }}</strong></div>
                        <div><span class="text-gray-500 block">Aadhaar No:</span><strong class="text-gray-900 dark:text-white font-mono">{{ $selected_record['aadhaar_no'] ?? 'N/A' }}</strong></div>
                        <div><span class="text-gray-500 block">Application ID:</span><strong class="text-gray-900 dark:text-white font-mono">{{ isset($selected_record['app_serial']) ? (str_pad($selected_record['lgd_district_code'] ?? $selected_district, 3, '0', STR_PAD_LEFT) . $selected_record['app_serial']) : 'N/A' }}</strong></div>
                        <div class="col-span-2"><span class="text-gray-500 block">Claim Reason:</span><strong class="text-blue-600 dark:text-blue-400 font-bold">{{ $selected_record['resolved_reason_name'] ?? 'N/A' }}</strong></div>

                        {{-- Location & Address Section --}}
                        <div class="col-span-2 bg-white dark:bg-gray-800 p-3 rounded-xl border border-gray-200 dark:border-gray-700 space-y-1">
                            <span class="text-gray-500 font-extrabold block text-[11px] uppercase tracking-wide">📍 Location & Address:</span>
                            @if(!empty($mLgdNames['district']) || !empty($mDistCode))
                            <div class="text-gray-800 dark:text-gray-200"><span class="text-gray-400">District:</span> <strong>{{ $mLgdNames['district'] ?? "Code: {$mDistCode}" }}</strong></div>
                            @endif
                            @if(!empty($mLgdNames['block']) || !empty($mBlockCode))
                            <div class="text-gray-800 dark:text-gray-200"><span class="text-gray-400">Block / MC:</span> <strong>{{ $mLgdNames['block'] ?? "Code: {$mBlockCode}" }}</strong></div>
                            @endif
                            @if(!empty($mLgdNames['gp']) || !empty($mGpCode))
                            <div class="text-gray-800 dark:text-gray-200"><span class="text-gray-400">GP / Ward:</span> <strong>{{ $mLgdNames['gp'] ?? "Code: {$mGpCode}" }}</strong></div>
                            @endif
                            @if(!empty($mRawAddr))
                            <div class="text-blue-600 dark:text-blue-400"><span class="text-gray-400">Street Address:</span> <strong>{{ $mRawAddr }}</strong></div>
                            @endif
                        </div>
                    </div>
                    @endif

                    {{-- Remarks Box --}}
                    <div class="p-3.5 bg-indigo-50/60 dark:bg-indigo-950/40 rounded-xl border border-indigo-100 dark:border-indigo-900/50 text-xs space-y-1">
                        <span class="text-indigo-950 dark:text-indigo-200 font-extrabold flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z" />
                            </svg>
                            <span>Remarks:</span>
                        </span>
                        <p class="text-gray-800 dark:text-gray-200 leading-relaxed font-medium pl-5">
                            {{ !empty($selected_record['remarks']) ? $selected_record['remarks'] : (!empty($selected_record['disposal_remarks']) ? $selected_record['disposal_remarks'] : 'No remarks entered.') }}
                        </p>
                    </div>

                    {{-- Document View --}}
                    @if(!empty($docId))
                    <div class="flex items-center justify-between p-3.5 bg-indigo-50 dark:bg-indigo-950/40 rounded-xl border border-indigo-100 dark:border-indigo-900/60">
                        <div class="flex items-center gap-2 text-indigo-900 dark:text-indigo-200 font-semibold text-xs">
                            <svg class="w-5 h-5 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                            </svg>
                            <span>Uploaded Verification Document Available</span>
                        </div>
                        <button type="button"
                            @click="docPreviewUrl = '{{ route('grievance-claim.document', ['documentId' => $docId, 'lgd_district_code' => $selected_district]) }}'; docPreviewOpen = true;"
                            class="px-3.5 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-lg transition-all inline-flex items-center gap-1.5 shadow-sm cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                            <span>View Document</span>
                        </button>
                    </div>
                    @else
                    <div class="p-3 bg-gray-100 dark:bg-gray-700/40 rounded-xl text-xs text-gray-500 dark:text-gray-400 italic flex items-center gap-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        No verification document uploaded for this record.
                    </div>
                    @endif

                    {{-- In-Page Document Preview Lightbox Modal --}}
                    <div x-show="docPreviewOpen"
                        x-cloak
                        x-transition:enter="transition ease-out duration-200"
                        x-transition:enter-start="opacity-0 scale-95"
                        x-transition:enter-end="opacity-100 scale-100"
                        x-transition:leave="transition ease-in duration-150"
                        x-transition:leave-start="opacity-100 scale-100"
                        x-transition:leave-end="opacity-0 scale-95"
                        class="fixed inset-0 z-[250] overflow-y-auto"
                        role="dialog"
                        aria-modal="true">
                        <div class="fixed inset-0 bg-slate-950/85 backdrop-blur-sm" @click="docPreviewOpen = false"></div>

                        <div class="flex min-h-full items-center justify-center p-2 sm:p-4">
                            <div class="relative transform overflow-hidden rounded-2xl bg-white dark:bg-gray-800 text-left shadow-2xl transition-all w-[96vw] max-w-6xl border border-gray-200 dark:border-gray-700">
                                {{-- Preview Header --}}
                                <div class="px-6 py-3.5 bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 text-white flex items-center justify-between">
                                    <div class="flex items-center gap-2">
                                        <div class="p-1.5 bg-indigo-500/20 rounded-lg text-indigo-300">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                            </svg>
                                        </div>
                                        <h3 class="text-sm font-extrabold tracking-wide text-white">Verification Document Preview</h3>
                                    </div>
                                    <div class="flex items-center gap-3">
                                        <a :href="docPreviewUrl" target="_blank" class="px-3 py-1 bg-white/10 hover:bg-white/20 text-indigo-200 hover:text-white text-xs font-semibold rounded-lg transition-all inline-flex items-center gap-1 border border-white/15">
                                            <span>Open Full Screen in New Tab</span> ↗
                                        </a>
                                        <button type="button" @click="docPreviewOpen = false" class="p-1.5 rounded-xl text-gray-400 hover:text-white hover:bg-slate-800 transition-colors cursor-pointer">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                            </svg>
                                        </button>
                                    </div>
                                </div>

                                {{-- Preview Content Body --}}
                                <div class="p-2 bg-slate-950/20 dark:bg-slate-950/60">
                                    <template x-if="docPreviewOpen">
                                        <iframe :src="docPreviewUrl + '#view=FitH'" class="w-full h-[82vh] rounded-xl border border-gray-300 dark:border-gray-700 bg-white shadow-inner" frameborder="0"></iframe>
                                    </template>
                                </div>

                                {{-- Preview Footer --}}
                                <div class="px-6 py-3 bg-gray-50 dark:bg-gray-800 border-t border-gray-200 dark:border-gray-700 flex items-center justify-between">
                                    <a :href="docPreviewUrl" target="_blank" class="text-xs font-bold text-indigo-600 hover:text-indigo-800 dark:text-indigo-400 inline-flex items-center gap-1">
                                        <span>Open in New Tab</span> ↗
                                    </a>
                                    <button type="button" @click="docPreviewOpen = false" class="px-4 py-1.5 bg-gray-200 dark:bg-gray-700 hover:bg-gray-300 dark:hover:bg-gray-600 text-gray-800 dark:text-gray-200 text-xs font-bold rounded-xl transition-all cursor-pointer">
                                        Close Preview
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Modal Footer --}}
                <div class="px-6 py-4 bg-gray-50 dark:bg-gray-700/50 flex items-center justify-end gap-3 rounded-b-2xl">
                    <button type="button" wire:click="closeModal" class="px-5 py-2 text-xs font-bold text-gray-700 hover:text-gray-900 dark:text-gray-200 rounded-xl bg-gray-200 dark:bg-gray-600 hover:bg-gray-300 cursor-pointer shadow-xs">
                        Close
                    </button>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- Application Preview Modal --}}
    @include('livewire.process-application.partials.application-preview-modal')
</div>
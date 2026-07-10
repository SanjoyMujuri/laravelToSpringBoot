<div class="w-full space-y-6" wire:loading.class="opacity-75">

    {{-- Loading indicator --}}
    <div wire:loading.flex wire:target="exportExcel"
        class="h-1.5 w-full bg-gradient-to-r from-red-500 via-orange-500 to-yellow-500
               animate-pulse rounded-t-2xl fixed top-0 left-0 z-50">
    </div>

    {{-- Category switch loading bar --}}
    <div wire:loading.flex wire:target="report_category"
        class="h-1 w-full bg-gradient-to-r from-violet-500 via-indigo-500 to-sky-500
               animate-pulse fixed top-0 left-0 z-50">
    </div>

    {{-- LGD Filter --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700/80 p-6">
        <div class="flex items-center gap-3 mb-4">
            <div class="p-2 bg-red-50 dark:bg-red-950/40 text-red-600 dark:text-red-400 rounded-xl">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4" />
                </svg>
            </div>
            <div>
                <h3 class="text-sm font-bold text-gray-800 dark:text-gray-200">Filter Location</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400">Select LGD parameters to filter the records</p>
            </div>
        </div>
        @livewire('filter-lgd-master', ['button_show' => 1])
    </div>

    {{-- Report Results --}}
    @if ($showReport)
        {{-- Summary Cards --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mt-4">
            {{-- Total Count Card --}}
            <div class="bg-gradient-to-br from-red-500 to-red-600 dark:from-red-600 dark:to-red-700 rounded-2xl p-5 text-white shadow-md relative overflow-hidden group hover:scale-[1.01] transition-all duration-300">
                <div class="absolute -right-6 -bottom-6 opacity-10 group-hover:scale-110 transition-transform duration-300">
                    <svg class="w-32 h-32" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5s-3 1.34-3 3 1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/>
                    </svg>
                </div>
                <p class="text-red-100 text-xs font-semibold uppercase tracking-wider">Total Applicants For Annapurna Yojana</p>
                <h3 class="text-3xl font-black mt-2 tracking-tight">
                    {{ number_format($beneficiaries->total()) }}
                </h3>
                <p class="text-red-200 text-xs mt-1">Found in selected GP/Ward</p>
            </div>

            {{-- Location Card --}}
            <div class="bg-white dark:bg-gray-800 rounded-2xl p-5 border border-gray-100 dark:border-gray-700/80 shadow-sm relative overflow-hidden group hover:scale-[1.01] transition-all duration-300">
                <div class="absolute -right-4 -bottom-4 text-slate-100 dark:text-gray-700/30 group-hover:scale-110 transition-transform duration-300">
                    <svg class="w-24 h-24" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </div>
                <p class="text-slate-400 dark:text-gray-400 text-xs font-semibold uppercase tracking-wider">Report Location</p>
                <div class="mt-2.5 space-y-1">
                    <div class="flex items-center gap-1.5 text-slate-700 dark:text-gray-200 text-sm font-bold">
                        <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>
                        {{ $districtsMap[$district_id] ?? $district_id }} (LGD Code:{{ $district_id }})
                    </div>
                    <div class="text-xs text-slate-500 dark:text-gray-400 pl-3">
                        {{ $blocksMap[$block_mc_code] ?? $block_mc_code }} • {{ $gpsMap[$filterGpWard] ?? $filterGpWard }}
                    </div>
                </div>
            </div>

            {{-- Generated At Card --}}
            <div class="bg-white dark:bg-gray-800 rounded-2xl p-5 border border-gray-100 dark:border-gray-700/80 shadow-sm relative overflow-hidden group hover:scale-[1.01] transition-all duration-300">
                <div class="absolute -right-4 -bottom-4 text-slate-100 dark:text-gray-700/30 group-hover:scale-110 transition-transform duration-300">
                    <svg class="w-24 h-24" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                </div>
                <p class="text-slate-400 dark:text-gray-400 text-xs font-semibold uppercase tracking-wider">Generation Timestamp</p>
                <div class="mt-2.5">
                    <div class="text-slate-700 dark:text-gray-200 text-sm font-bold flex items-center gap-1.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        Active Session
                    </div>
                    <div class="text-xs text-slate-500 dark:text-gray-400 pl-3 mt-1">
                        {{ $reportGeneratedAt }}
                    </div>
                </div>
            </div>
        </div>

        {{-- Table Card --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700/80 overflow-hidden mt-6">
            
            {{-- Header of table card --}}
            <div class="px-6 py-5 border-b border-gray-100 dark:border-gray-700 flex flex-wrap items-center justify-between gap-4 bg-slate-50/50 dark:bg-gray-800/50">
                <div class="flex items-center gap-4 flex-wrap">
                    <div class="flex items-center gap-2">
                        <h2 class="text-base font-bold text-slate-800 dark:text-gray-200">
                            Records List
                        </h2>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-red-50 dark:bg-red-950/60 text-red-600 dark:text-red-400 border border-red-100/60 dark:border-red-900/50">
                            Page {{ $beneficiaries->currentPage() }} of {{ $beneficiaries->lastPage() }}
                        </span>
                    </div>

                    {{-- Report Category Toggle --}}
                    <div class="flex items-center gap-2">
                        <div class="relative flex items-center gap-1 p-1 bg-slate-100 dark:bg-gray-700/60 rounded-xl border border-slate-200 dark:border-gray-600 shadow-inner">

                            {{-- Under Enquiry option --}}
                            <button type="button"
                                wire:click="$set('report_category', 'rejected')"
                                class="relative flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold transition-all duration-200
                                    {{ $report_category === 'rejected'
                                        ? 'bg-white dark:bg-gray-800 text-red-600 dark:text-red-400 shadow-sm border border-red-100 dark:border-red-900/50'
                                        : 'text-slate-500 dark:text-gray-400 hover:text-slate-700 dark:hover:text-gray-200' }}">
                                <span class="inline-block w-1.5 h-1.5 rounded-full {{ $report_category === 'rejected' ? 'bg-red-500' : 'bg-slate-400' }} transition-colors"></span>
                                Under Enquiry
                            </button>

                            {{-- Payment Failed option --}}
                            <button type="button"
                                wire:click="$set('report_category', 'payment_failed')"
                                class="relative flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold transition-all duration-200
                                    {{ $report_category === 'payment_failed'
                                        ? 'bg-white dark:bg-gray-800 text-orange-600 dark:text-orange-400 shadow-sm border border-orange-100 dark:border-orange-900/50'
                                        : 'text-slate-500 dark:text-gray-400 hover:text-slate-700 dark:hover:text-gray-200' }}">
                                <span class="inline-block w-1.5 h-1.5 rounded-full {{ $report_category === 'payment_failed' ? 'bg-orange-500' : 'bg-slate-400' }} transition-colors"></span>
                                Payment Failed
                            </button>
                        </div>

                        {{-- Loading spinner shown when report_category is updating --}}
                        <div wire:loading wire:target="report_category"
                            class="flex items-center justify-center">
                            <svg class="animate-spin w-4 h-4 text-indigo-500" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                        </div>
                    </div>
                </div>
                
                <div class="flex items-center gap-4 flex-wrap">
                    {{-- Per Page Selector --}}
                    <div class="flex items-center gap-2">
                        <label for="perPage" class="text-xs font-bold text-slate-500 dark:text-gray-400 uppercase tracking-wider">Show</label>
                        <select id="perPage" wire:model.live="perPage" class="text-xs font-semibold bg-white dark:bg-gray-700 border border-slate-200 dark:border-gray-600 rounded-xl px-3 py-1.5 focus:outline-none focus:ring-2 focus:ring-red-500 text-slate-700 dark:text-gray-200 shadow-sm cursor-pointer hover:border-slate-300 dark:hover:border-gray-500 transition-all duration-150">
                            <option value="10">10 Rows</option>
                            <option value="20">20 Rows</option>
                        </select>
                    </div>

                    <button
                        wire:click="exportExcel"
                        wire:loading.attr="disabled"
                        class="inline-flex items-center gap-2 px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl border border-emerald-500 shadow-sm transition-all duration-200 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed">
                        
                        {{-- Default download icon --}}
                        <svg wire:loading.remove wire:target="exportExcel" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-4 h-4">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                        </svg>

                        {{-- Spinner icon --}}
                        <svg wire:loading wire:target="exportExcel" class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>

                        <span>Export Excel</span>
                    </button>
                </div>
            </div>

            {{-- Table --}}
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm border-collapse">
                    <thead>
                        <tr class="bg-slate-50/70 dark:bg-gray-700/40 text-slate-600 dark:text-gray-300 border-b border-gray-100 dark:border-gray-750">
                            <th class="px-6 py-3.5 text-left font-bold text-xs uppercase tracking-wider">Sl. No.</th>
                            <th class="px-6 py-3.5 text-left font-bold text-xs uppercase tracking-wider">Application Serial</th>
                            <th class="px-6 py-3.5 text-left font-bold text-xs uppercase tracking-wider">Applicant Name</th>
                            <th class="px-6 py-3.5 text-left font-bold text-xs uppercase tracking-wider">Mobile No</th>
                            <th class="px-6 py-3.5 text-left font-bold text-xs uppercase tracking-wider">Aadhaar No</th>
                            <th class="px-6 py-3.5 text-left font-bold text-xs uppercase tracking-wider">EPIC No</th>
                            <th class="px-6 py-3.5 text-left font-bold text-xs uppercase tracking-wider">Address</th>
                            @if($report_category === 'payment_failed')
                                <th class="px-6 py-3.5 text-left font-bold text-xs uppercase tracking-wider whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                                        </svg>
                                        Failed Reason
                                    </span>
                                </th>
                            @endif
                            @if(\App\Helpers\WorkFlowPermissionHelper::canPreviewRejectedApplication())
                                <th class="px-6 py-3.5 text-center font-bold text-xs uppercase tracking-wider">Action</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-750">
                        @forelse($beneficiaries as $index => $row)
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-gray-750/30 transition-colors duration-150">
                                <td class="px-6 py-4.5 whitespace-nowrap text-slate-500 dark:text-gray-400 font-mono text-xs">
                                    {{ ($beneficiaries->currentPage() - 1) * $beneficiaries->perPage() + $index + 1 }}
                                </td>
                                <td class="px-6 py-4.5 whitespace-nowrap text-slate-500 dark:text-gray-400 font-mono text-xs">
                                    {{ $row->lgd_district_code . $row->app_serial }}
                                </td>
                                <td class="px-6 py-4.5 whitespace-nowrap font-bold text-slate-800 dark:text-gray-200">
                                    {{ $row->member_name }}
                                </td>
                                <td class="px-6 py-4.5 whitespace-nowrap text-slate-600 dark:text-gray-300 font-medium">
                                    {{ $row->mobile_no ?? 'N/A' }}
                                </td>
                                <td class="px-6 py-4.5 whitespace-nowrap text-slate-600 dark:text-gray-300 font-mono text-xs">
                                    {{ $row->aadhaar_no }}
                                </td>
                                <td class="px-6 py-4.5 whitespace-nowrap text-slate-600 dark:text-gray-300 font-mono text-xs">
                                    {{ $row->epic_no ?? 'N/A' }}
                                </td>
                                <td class="px-6 py-4.5 text-slate-600 dark:text-gray-300 text-xs min-w-[250px] max-w-sm whitespace-normal break-words">
                                    {{ $row->address ?? 'N/A' }}
                                </td>
                                @if($report_category === 'payment_failed')
                                    <td class="px-6 py-4.5 min-w-[220px] max-w-xs whitespace-normal break-words">
                                        @php
                                            $status  = trim($row->aadhaar_seeding_status ?? '');
                                            $remarks = trim($row->aadhaar_seeding_remarks ?? '');
                                            $reason  = collect([$status, $remarks])->filter()->implode(' - ');
                                        @endphp
                                        @if($reason)
                                            <span class="inline-flex items-start gap-1.5 text-xs font-medium text-orange-700 dark:text-orange-400 bg-orange-50 dark:bg-orange-950/40 border border-orange-100 dark:border-orange-900/40 rounded-lg px-2.5 py-1.5 leading-snug">
                                                <svg class="w-3 h-3 mt-0.5 shrink-0 text-orange-500" fill="currentColor" viewBox="0 0 20 20">
                                                    <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                                                </svg>
                                                {{ $reason }}
                                            </span>
                                        @else
                                            <span class="text-xs text-slate-400 dark:text-gray-500">—</span>
                                        @endif
                                    </td>
                                @endif
                                @if(\App\Helpers\WorkFlowPermissionHelper::canPreviewRejectedApplication())
                                    <td class="px-6 py-4.5 whitespace-nowrap text-center">
                                        @if(!empty($row->family_id))
                                            <button type="button" 
                                                wire:click="openPreviewModal('{{ $row->family_id }}', '{{ $row->lgd_district_code ?? '' }}')"
                                                wire:loading.attr="disabled"
                                                wire:target="openPreviewModal('{{ $row->family_id }}', '{{ $row->lgd_district_code ?? '' }}')"
                                                class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-bold rounded-lg bg-indigo-50 dark:bg-indigo-950/40 hover:bg-indigo-100 dark:hover:bg-indigo-900/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-900/50 shadow-sm transition-all focus:outline-none focus:ring-2 focus:ring-indigo-500 disabled:opacity-50 disabled:cursor-not-allowed"
                                                title="Preview Application">
                                                <!-- Normal Icon -->
                                                <svg wire:loading.remove wire:target="openPreviewModal('{{ $row->family_id }}', '{{ $row->lgd_district_code ?? '' }}')" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                </svg>
                                                <!-- Loading Spinner -->
                                                <svg wire:loading wire:target="openPreviewModal('{{ $row->family_id }}', '{{ $row->lgd_district_code ?? '' }}')" class="animate-spin w-3.5 h-3.5 text-indigo-600 dark:text-indigo-400" fill="none" viewBox="0 0 24 24">
                                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                                </svg>
                                                <span>Preview</span>
                                            </button>
                                        @else
                                            <span class="text-xs text-gray-400">—</span>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ (\App\Helpers\WorkFlowPermissionHelper::canPreviewRejectedApplication() ? 8 : 7) + ($report_category === 'payment_failed' ? 1 : 0) }}" class="px-6 py-12 text-center text-slate-500 dark:text-gray-400">
                                    <div class="flex flex-col items-center justify-center space-y-3 max-w-sm mx-auto">
                                        <div class="p-4 bg-slate-50 dark:bg-gray-700/30 text-slate-400 dark:text-gray-500 rounded-full">
                                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                                    d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
                                            </svg>
                                        </div>
                                        <div>
                                            <h4 class="text-sm font-bold text-slate-700 dark:text-gray-300">No Records Found</h4>
                                            <p class="text-xs text-slate-400 dark:text-gray-500 mt-1">There are no records matching the selected criteria in this GP/Ward.</p>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Pagination Footer --}}
            @if ($beneficiaries->hasPages())
                <div class="px-8 py-6 bg-gray-50/50 dark:bg-gray-800/50 border-t border-gray-100 dark:border-gray-700">
                    {{ $beneficiaries->links() }}
                </div>
            @endif
        </div>
    @else
        <div class="bg-gradient-to-br from-slate-50/60 via-slate-50/40 to-slate-100/30 dark:from-gray-800/40 dark:to-gray-900/30 border border-slate-100 dark:border-gray-700/60 rounded-3xl p-12 text-center mt-6 shadow-sm relative overflow-hidden">
            <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_top_right,_var(--tw-gradient-stops))] from-indigo-100/10 via-transparent to-transparent pointer-events-none"></div>
            
            <div class="flex flex-col items-center justify-center space-y-5 max-w-xl mx-auto relative z-10">
                <div class="p-4 bg-indigo-500/10 dark:bg-indigo-400/10 text-indigo-600 dark:text-indigo-400 rounded-2xl shadow-inner border border-indigo-100/30 dark:border-indigo-900/20 animate-pulse">
                    <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                            d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-lg font-black text-slate-800 dark:text-gray-150 tracking-tight">GP/Ward Wise Search</h3>
                    <p class="text-sm text-slate-500 dark:text-gray-400 mt-2 leading-relaxed">
                        To view list of applicants, please select the <strong class="text-slate-700 dark:text-gray-300 font-semibold">District</strong>, <strong class="text-slate-700 dark:text-gray-300 font-semibold">Block/Municipality</strong>, and <strong class="text-slate-700 dark:text-gray-300 font-semibold">Gram Panchayat/Ward</strong> from the location filters card above, and click the search button.
                    </p>
                </div>
            </div>
        </div>
    @endif

    {{-- Application Preview Modal --}}
    @include('livewire.process-application.partials.application-preview-modal')
</div>

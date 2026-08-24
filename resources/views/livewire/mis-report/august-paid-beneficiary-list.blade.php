<div class="w-full space-y-6" wire:loading.class="opacity-75">

    {{-- Loading indicator --}}
    <div wire:loading.flex wire:target="exportExcel"
        class="h-1.5 w-full bg-gradient-to-r from-indigo-500 via-purple-500 to-pink-500
               animate-pulse rounded-t-2xl fixed top-0 left-0 z-50">
    </div>

    {{-- LGD Filter --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700/80 p-6">
        <div class="flex items-center gap-3 mb-4">
            <div class="p-2 bg-indigo-50 dark:bg-indigo-950/40 text-indigo-600 dark:text-indigo-400 rounded-xl">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4" />
                </svg>
            </div>
            <div>
                <h3 class="text-sm font-bold text-gray-800 dark:text-gray-200">Filter Location</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400">Select LGD parameters to filter the paid beneficiary records</p>
            </div>
        </div>
        @livewire('filter-lgd-master', ['button_show' => 1])
    </div>

    {{-- Report Results --}}
    @if ($showReport)
        {{-- Summary Cards --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mt-4">
            {{-- Total Paid Beneficiaries Card --}}
            <div class="bg-gradient-to-br from-indigo-500 to-indigo-600 dark:from-indigo-600 dark:to-indigo-700 rounded-2xl p-5 text-white shadow-md relative overflow-hidden group hover:scale-[1.01] transition-all duration-300">
                <div class="absolute -right-6 -bottom-6 opacity-10 group-hover:scale-110 transition-transform duration-300">
                    <svg class="w-32 h-32" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 17h-2v-2h2v2zm2.07-7.75l-.9.92C13.45 12.9 13 13.5 13 15h-2v-.5c0-1.1.45-2.1 1.17-2.83l1.24-1.26c.37-.36.59-.86.59-1.41 0-1.1-.9-2-2-2s-2 .9-2 2H7c0-2.76 2.24-5 5-5s5 2.24 5 5c0 1.04-.42 1.99-1.07 2.75z"/>
                    </svg>
                </div>
                <p class="text-indigo-100 text-xs font-semibold uppercase tracking-wider">Total Paid Beneficiaries (August)</p>
                <h3 class="text-3xl font-black mt-2 tracking-tight">
                    {{ number_format($beneficiaries->total()) }}
                </h3>
                <p class="text-indigo-200 text-xs mt-1">Found in selected GP/Ward</p>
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
                        <span class="w-1.5 h-1.5 rounded-full bg-indigo-500"></span>
                        {{ $districtsMap[$district_id] ?? $district_id }}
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
                <div class="flex items-center gap-2">
                    <h2 class="text-base font-bold text-slate-800 dark:text-gray-200">
                        Paid Beneficiary Records
                    </h2>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100/60 dark:border-indigo-900/50">
                        Page {{ $beneficiaries->currentPage() }} of {{ $beneficiaries->lastPage() }}
                    </span>
                </div>
                
                <div class="flex items-center gap-4 flex-wrap">
                    {{-- Per Page Selector --}}
                    <div class="flex items-center gap-2">
                        <label for="perPage" class="text-xs font-bold text-slate-500 dark:text-gray-400 uppercase tracking-wider">Show</label>
                        <select id="perPage" wire:model.live="perPage" class="text-xs font-semibold bg-white dark:bg-gray-700 border border-slate-200 dark:border-gray-600 rounded-xl px-3 py-1.5 focus:outline-none focus:ring-2 focus:ring-indigo-500 text-slate-700 dark:text-gray-200 shadow-sm cursor-pointer hover:border-slate-300 dark:hover:border-gray-500 transition-all duration-150">
                            <option value="10">10 Rows</option>
                            <option value="20">20 Rows</option>
                            <option value="50">50 Rows</option>
                        </select>
                    </div>

                    <button
                        wire:click="exportExcel"
                        wire:loading.attr="disabled"
                        class="inline-flex items-center gap-2 px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl border border-emerald-500 shadow-sm transition-all duration-200 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed">
                        
                        <svg wire:loading.remove wire:target="exportExcel" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-4 h-4">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                        </svg>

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
                            <th class="px-6 py-3.5 text-left font-bold text-xs uppercase tracking-wider">App Serial</th>
                            <th class="px-6 py-3.5 text-left font-bold text-xs uppercase tracking-wider">Beneficiary Name</th>
                            <th class="px-6 py-3.5 text-left font-bold text-xs uppercase tracking-wider">Date of Birth</th>
                            <th class="px-6 py-3.5 text-left font-bold text-xs uppercase tracking-wider">Aadhaar & EPIC</th>
                            <th class="px-6 py-3.5 text-left font-bold text-xs uppercase tracking-wider">Address</th>
                            <th class="px-6 py-3.5 text-left font-bold text-xs uppercase tracking-wider">Location</th>
                            <th class="px-6 py-3.5 text-left font-bold text-xs uppercase tracking-wider">Payment Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-750">
                        @forelse($beneficiaries as $index => $row)
                            @php
                                $dob = $row->date_of_birth ? date('d-M-Y', strtotime($row->date_of_birth)) : 'N/A';
                                $maskedAadhaar = $row->aadhaar_no ? \App\Helpers\PdfReceiptHelper::maskAadhaar($row->aadhaar_no) : 'N/A';
                                $statusDesc = $paymentStatuses[(string)$row->payment_response] ?? $row->payment_response ?? 'N/A';
                                $isSuccess = in_array((string)$row->payment_response, ['0', '00']);
                            @endphp
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-gray-750/30 transition-colors duration-150">
                                <td class="px-6 py-4.5 whitespace-nowrap text-slate-500 dark:text-gray-400 font-mono text-xs">
                                    {{ ($beneficiaries->currentPage() - 1) * $beneficiaries->perPage() + $index + 1 }}
                                </td>
                                <td class="px-6 py-4.5 whitespace-nowrap font-mono text-xs font-bold text-indigo-700 dark:text-indigo-300">
                                    {{ $row->app_serial ?? 'N/A' }}
                                </td>
                                <td class="px-6 py-4.5 whitespace-nowrap">
                                    <div class="font-bold text-slate-800 dark:text-gray-200">{{ $row->member_name }}</div>
                                    <div class="text-xs text-slate-500 dark:text-gray-400 font-mono">Mob: {{ $row->mobile_no ?? 'N/A' }}</div>
                                </td>
                                <td class="px-6 py-4.5 whitespace-nowrap text-xs text-slate-600 dark:text-gray-300 font-mono">
                                    {{ $dob }}
                                </td>
                                <td class="px-6 py-4.5 whitespace-nowrap text-xs text-slate-600 dark:text-gray-300">
                                    <div><span class="font-bold text-[10px] text-slate-400 dark:text-slate-500 uppercase">Aadhaar:</span> <span class="font-mono">{{ $maskedAadhaar }}</span></div>
                                    <div class="mt-0.5"><span class="font-bold text-[10px] text-slate-400 dark:text-slate-500 uppercase">EPIC:</span> <span class="font-mono">{{ $row->epic_no ?? 'N/A' }}</span></div>
                                </td>
                                <td class="px-6 py-4.5 text-xs text-slate-600 dark:text-gray-300 max-w-[200px] truncate" title="{{ $row->address ?? 'N/A' }}">
                                    {{ $row->address ?? 'N/A' }}
                                </td>
                                <td class="px-6 py-4.5 text-xs text-slate-600 dark:text-gray-300">
                                    <div class="font-bold">{{ $districtsMap[$row->lgd_district_code] ?? $row->lgd_district_code }}</div>
                                    <div class="text-[11px] text-slate-500 dark:text-gray-400 mt-0.5">{{ $blocksMap[$row->lgd_block_mc_code] ?? $row->lgd_block_mc_code }} • {{ $gpsMap[$row->lgd_gp_ward_code] ?? $row->lgd_gp_ward_code }}</div>
                                </td>
                                <td class="px-6 py-4.5">
                                    @if($isSuccess)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-xl text-xs font-extrabold bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300 border border-emerald-100 dark:border-emerald-900/30">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            {{ $statusDesc }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-xl text-xs font-bold bg-rose-50 text-rose-700 dark:bg-rose-950/40 dark:text-rose-300 border border-rose-100 dark:border-rose-900/30">
                                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500 animate-pulse"></span>
                                            {{ $statusDesc }}
                                        </span>
                                    @endif
                                    @if(!empty($row->payment_remarks) && $row->payment_remarks !== 'N/A')
                                        <div class="text-[11px] text-slate-500 dark:text-gray-400 mt-1 italic max-w-[200px] truncate" title="{{ $row->payment_remarks }}">
                                            {{ $row->payment_remarks }}
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-12 text-center text-slate-500 dark:text-gray-400">
                                    <div class="flex flex-col items-center justify-center space-y-3 max-w-sm mx-auto">
                                        <div class="p-4 bg-slate-50 dark:bg-gray-700/30 text-slate-400 dark:text-gray-500 rounded-full">
                                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                                    d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
                                            </svg>
                                        </div>
                                        <div>
                                            <h4 class="text-sm font-bold text-slate-700 dark:text-gray-300">No Records Found</h4>
                                            <p class="text-xs text-slate-400 dark:text-gray-500 mt-1">There are no paid beneficiaries matching the selected criteria in this GP/Ward.</p>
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
                <div class="px-6 py-5 border-t border-gray-100 dark:border-gray-750 bg-slate-50/50 dark:bg-gray-800/50">
                    {{ $beneficiaries->links() }}
                </div>
            @endif
        </div>
    @else
        <div class="bg-gradient-to-br from-indigo-50/60 via-slate-50/40 to-blue-50/30 dark:from-gray-800/40 dark:to-gray-900/30 border border-slate-100 dark:border-gray-700/60 rounded-3xl p-12 text-center mt-6 shadow-sm relative overflow-hidden">
            <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_top_right,_var(--tw-gradient-stops))] from-indigo-100/10 via-transparent to-transparent pointer-events-none"></div>
            
            <div class="flex flex-col items-center justify-center space-y-5 max-w-xl mx-auto relative z-10">
                <div class="p-4 bg-indigo-500/10 dark:bg-indigo-400/10 text-indigo-600 dark:text-indigo-400 rounded-2xl shadow-inner border border-indigo-100/30 dark:border-indigo-900/20 animate-pulse">
                    <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                            d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-lg font-black text-slate-800 dark:text-gray-150 tracking-tight">August Paid Beneficiary Search</h3>
                    <p class="text-sm text-slate-500 dark:text-gray-400 mt-2 leading-relaxed">
                        To view the list of paid beneficiaries, please select the <strong class="text-slate-700 dark:text-gray-300 font-semibold">District</strong>, <strong class="text-slate-700 dark:text-gray-300 font-semibold">Block/Municipality</strong>, and <strong class="text-slate-700 dark:text-gray-300 font-semibold">Gram Panchayat/Ward</strong> from the location filters card above, and click the search button.
                    </p>
                </div>
            </div>
        </div>
    @endif
</div>

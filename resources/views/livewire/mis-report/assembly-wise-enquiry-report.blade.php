<div class="w-full space-y-6" wire:loading.class="opacity-75">

    {{-- New Custom Screen Loader for Assembly Selection --}}
    <div x-data="{ show: false }"
         @show-assembly-loader.window="show = true"
         @hide-assembly-loader.window="show = false"
         x-show="show"
         class="fixed inset-0 z-[9999] bg-gray-900/60 dark:bg-gray-900/80 backdrop-blur-md flex items-center justify-center transition-all duration-300"
         style="display: none;">
         
         <div class="bg-white/95 dark:bg-gray-800/95 backdrop-blur-md px-10 py-8 rounded-2xl shadow-2xl flex flex-col items-center gap-5 border border-amber-200/40 dark:border-gray-700/60 transform transition-all duration-300 scale-100 select-none">
             <div class="relative flex items-center justify-center w-16 h-16">
                 <!-- Outer glowing ring -->
                 <div class="absolute inset-0 rounded-full border-4 border-amber-500/10 animate-ping"></div>
                 <!-- Outer spinning ring -->
                 <svg class="animate-spin h-14 w-14 text-amber-500/30" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                     <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                 </svg>
                 <!-- Inner spinning ring -->
                 <svg class="animate-spin h-14 w-14 text-amber-600 absolute top-1 left-1" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                     <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                 </svg>
             </div>
             
             <div class="flex flex-col items-center gap-1 text-center">
                 <span class="text-xs font-semibold text-amber-600 dark:text-amber-400 uppercase tracking-widest animate-pulse">
                     Please Wait
                 </span>
                 <span class="text-sm font-bold text-gray-700 dark:text-gray-200 tracking-wide">
                     {{ auth()->check() ? auth()->user()->name : 'User' }}...
                 </span>
             </div>
         </div>
    </div>

    {{-- Top Loader Bar --}}
    <div wire:loading.flex wire:target="exportExcel, exportCsv, exportPdf, updatedSelectedAssemblyId, search"
        class="h-1.5 w-full bg-gradient-to-r from-indigo-500 via-purple-500 to-pink-500
        animate-pulse rounded-t-2xl fixed top-0 left-0 z-50">
    </div>

    {{-- Assembly Filter Selection Box --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700/80 p-6">
        <div class="flex items-center gap-3 mb-4">
            <div class="p-2.5 bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400 rounded-xl">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                </svg>
            </div>
            <div>
                <h3 class="text-base font-bold text-gray-800 dark:text-gray-200">Select Assembly</h3>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 items-end">
            <div class="lg:col-span-1">
                <label for="assembly_select" class="block text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-2">
                    Assembly Constituency <span class="text-red-500">*</span>
                </label>
                <select id="assembly_select" x-data wire:model.live="selectedAssemblyId"
                    x-on:change="if($el.value) { $dispatch('show-assembly-loader'); }"
                    class="w-full bg-gray-50 dark:bg-gray-700 border border-gray-300 dark:border-gray-600 text-gray-900 dark:text-gray-100 text-sm rounded-xl p-3 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-all">
                    <option value="">-- Choose Assembly --</option>
                    @foreach($assembliesList as $asm)
                    <option value="{{ $asm['district_code'] }}|{{ $asm['id'] }}">
                        {{ $asm['text'] }} (District Code: {{ $asm['district_code'] }})
                    </option>
                    @endforeach
                </select>
            </div>

            @if($showReport)
            <div class="lg:col-span-2 flex flex-wrap items-center gap-3">
                {{-- Download Excel --}}
                <!-- <a href="{{ route('assembly-wise-enquiry-report.excel', ['district_id' => $district_id, 'assembly_id' => $assembly_constituency_no]) }}"
                    title="Download Assembly Report as 2-sheet Excel file (Summary + Data)"
                    class="inline-flex justify-center items-center gap-2 px-4 py-3 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs rounded-xl shadow-sm transition-all hover:scale-[1.01] focus:ring-2 focus:ring-emerald-500">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span>Download Excel</span>
                </a> -->

                {{-- Download Fast CSV --}}
                <button wire:click="exportCsv" wire:loading.attr="disabled"
                    class="inline-flex justify-center items-center gap-2 px-4 py-3 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs rounded-xl shadow-sm transition-all hover:scale-[1.01] focus:ring-2 focus:ring-indigo-500">
                    <svg wire:loading.remove wire:target="exportCsv" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                    </svg>
                    <svg wire:loading wire:target="exportCsv" class="animate-spin w-4 h-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span>Download Fast CSV</span>
                </button>

                {{-- Download PDF --}}
                <!-- <a href="{{ route('assembly-wise-enquiry-report.pdf', ['district_id' => $district_id, 'assembly_id' => $assembly_constituency_no]) }}"
                    target="_blank"
                    title="Download Assembly Report as PDF file directly"
                    class="inline-flex justify-center items-center gap-2 px-4 py-3 bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs rounded-xl shadow-sm transition-all hover:scale-[1.01] focus:ring-2 focus:ring-rose-500">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                    </svg>
                    <span>Download PDF</span>
                </a>

                <a href="{{ route('assembly-wise-enquiry-report.html', ['district_id' => $district_id, 'assembly_id' => $assembly_constituency_no]) }}"
                    title="Download complete formatted HTML report file directly"
                    class="inline-flex justify-center items-center gap-2 px-4 py-3 bg-purple-600 hover:bg-purple-700 text-white font-bold text-xs rounded-xl shadow-sm transition-all hover:scale-[1.01] focus:ring-2 focus:ring-purple-500">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span>Download Full Report (.html)</span>
                </a>

                <a href="{{ route('assembly-wise-enquiry-report.print', ['district_id' => $district_id, 'assembly_id' => $assembly_constituency_no]) }}"
                    target="_blank"
                    title="Print or Save all records as PDF instantly"
                    class="inline-flex justify-center items-center gap-2 px-4 py-3 bg-red-600 hover:bg-red-700 text-white font-bold text-sm rounded-xl shadow-md transition-all hover:scale-[1.01] focus:ring-2 focus:ring-red-500">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                    </svg>
                    <span>Print / Save PDF (All Records)</span>
                </a> -->
            </div>
            @endif
        </div>
    </div>

    @if ($showReport)
    {{-- Report Action Cards --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        {{-- Total Records Card --}}
        <div class="bg-gradient-to-br from-indigo-600 to-purple-700 rounded-2xl p-5 text-white shadow-md relative overflow-hidden group hover:scale-[1.01] transition-all duration-300">
            <div class="absolute -right-6 -bottom-6 opacity-10 group-hover:scale-110 transition-transform duration-300">
                <svg class="w-32 h-32" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5s-3 1.34-3 3 1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z" />
                </svg>
            </div>
            <p class="text-indigo-100 text-xs font-semibold uppercase tracking-wider">Total Records Found</p>
            <h3 class="text-3xl font-black mt-2 tracking-tight">
                {{ number_format($totalRecords) }}
            </h3>
            <p class="text-indigo-200 text-xs mt-1">Annapurna Bhandar applicants</p>
        </div>

        {{-- Location Card --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl p-5 border border-gray-100 dark:border-gray-700/80 shadow-sm relative overflow-hidden group hover:scale-[1.01] transition-all duration-300">
            <p class="text-slate-400 dark:text-gray-400 text-xs font-semibold uppercase tracking-wider">Target District & Zone</p>
            <div class="mt-2.5 space-y-1">
                <div class="flex items-center gap-1.5 text-slate-700 dark:text-gray-200 text-sm font-bold">
                    <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
                    District: {{ $districtsMap[$district_id] ?? $district_id }} (Code: {{ $district_id }})
                </div>
                <div class="text-xs text-slate-500 dark:text-gray-400 pl-3">
                    Assembly: {{ $selectedAssemblyName }} (No: {{ $assembly_constituency_no }})
                </div>
            </div>
        </div>

        {{-- Generation Timestamp Card --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl p-5 border border-gray-100 dark:border-gray-700/80 shadow-sm relative overflow-hidden group hover:scale-[1.01] transition-all duration-300">
            <p class="text-slate-400 dark:text-gray-400 text-xs font-semibold uppercase tracking-wider">Generation Timestamp</p>
            <div class="mt-2.5">
                <div class="text-slate-700 dark:text-gray-200 text-sm font-bold flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    Active Connection
                </div>
                <div class="text-xs text-slate-500 dark:text-gray-400 pl-3 mt-1">
                    {{ $reportGeneratedAt }}
                </div>
            </div>
        </div>
    </div>

    {{-- Table Container --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700/80 overflow-hidden">

        {{-- Table Controls --}}
        <div class="p-4 border-b border-gray-100 dark:border-gray-700 flex justify-end items-center gap-4">
            <div class="flex items-center gap-2">
                <label class="text-xs text-gray-500">Show per page:</label>
                <select wire:model.live="perPage" class="bg-gray-50 dark:bg-gray-700 border border-gray-300 dark:border-gray-600 text-xs rounded-lg p-1.5">
                    <option value="10">10</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                </select>
            </div>
        </div>

        {{-- Records Table --}}
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-gray-600 dark:text-gray-300">
                <thead class="bg-gray-50 dark:bg-gray-700/50 text-gray-700 dark:text-gray-200 uppercase tracking-wider font-semibold">
                    <tr>
                        <th class="px-4 py-3 border-b">Sl No</th>
                        <th class="px-4 py-3 border-b">Application No</th>
                        <th class="px-4 py-3 border-b">Member Name</th>
                        <th class="px-4 py-3 border-b">Mobile No</th>
                        <th class="px-4 py-3 border-b">EPIC No.</th>
                        <th class="px-4 py-3 border-b">Block / MC</th>
                        <th class="px-4 py-3 border-b">GP / Ward</th>
                        <th class="px-4 py-3 border-b">July Payment</th>
                        <th class="px-4 py-3 border-b">Under Enquiry</th>
                        <th class="px-4 py-3 border-b">JKS Status</th>
                        <th class="px-4 py-3 border-b">App Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60">
                    @forelse($records as $index => $row)
                    <tr class="hover:bg-gray-50/80 dark:hover:bg-gray-700/40 transition-colors">
                        <td class="px-4 py-3 font-medium text-gray-900 dark:text-gray-100">
                            {{ $records->firstItem() + $index }}
                        </td>
                        <td class="px-4 py-3 font-semibold text-gray-800 dark:text-gray-200">
                            {{ !empty($row->app_serial) ? (str_starts_with((string)$row->app_serial, (string)$row->lgd_district_code) ? $row->app_serial : ($row->lgd_district_code . $row->app_serial)) : 'N/A' }}
                        </td>
                        <td class="px-4 py-3 font-semibold text-gray-800 dark:text-gray-200">
                            {{ $row->member_name }}
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            {{ $row->mobile_no ?? '—' }}
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            {{ $row->epic_no ?? '—' }}
                        </td>
                        <td class="px-4 py-3">
                            {{ $blocksMap[$row->lgd_block_mc_code] ?? $row->lgd_block_mc_code }}
                        </td>
                        <td class="px-4 py-3">
                            {{ $gpsMap[$row->lgd_gp_ward_code] ?? $row->lgd_gp_ward_code }}
                        </td>
                        <td class="px-4 py-3">
                            @if($row->july_payment)
                            <span class="inline-flex px-2 py-0.5 rounded text-[10px] font-bold bg-green-100 text-green-800 dark:bg-green-950/60 dark:text-green-300">Yes</span>
                            @else
                            <span class="inline-flex px-2 py-0.5 rounded text-[10px] font-bold bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300">No</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @if($row->under_enquiry)
                            <span class="inline-flex px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300">Yes</span>
                            @else
                            <span class="inline-flex px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-800 dark:bg-slate-700 dark:text-slate-300">No</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @php
                            $rawJksId = trim((string) ($row->jks_id ?? ''));
                            @endphp
                            @if(empty($rawJksId) || strtolower($rawJksId) === 'null')
                            <span class="inline-flex px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-800 dark:bg-slate-700 dark:text-slate-300">No</span>
                            @elseif($rawJksId === '0000000000000')
                            <span class="inline-flex px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300">PAE Marking</span>
                            @else
                            <span class="inline-flex px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">Yes</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-50 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300 border border-indigo-200/50">
                                {{ $row->application_status ?? 'Pending' }}
                            </span>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="10" class="text-center py-8 text-gray-500 dark:text-gray-400">
                            No family records found for the selected Assembly.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination Links --}}
        @if($records->hasPages())
        <div class="p-4 border-t border-gray-100 dark:border-gray-700">
            {{ $records->links() }}
        </div>
        @endif

    </div>
    @endif
</div>
<div class="w-full space-y-5" wire:loading.class="opacity-70">
    {{-- Toast Messages --}}
    @if (session()->has('success'))
    <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-2xl shadow-sm flex items-center gap-3">
        <svg class="w-5 h-5 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <span class="text-sm font-semibold">{{ session('success') }}</span>
    </div>
    @endif

    @if (session()->has('error'))
    <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-2xl shadow-sm flex items-center gap-3">
        <svg class="w-5 h-5 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <span class="text-sm font-semibold">{{ session('error') }}</span>
    </div>
    @endif

    {{-- Page Header --}}
    <div class="shadow-md rounded-2xl px-6 py-4 flex items-center justify-between border border-white/5"
        style="background: linear-gradient(135deg, #1e1b4b 0%, #2e1065 50%, #4c1d95 100%);">
        <div>
            <h1 class="text-lg font-bold text-white tracking-wide">
                {{ config('jblbConf.headLine') }} — Other Location Entries Report
            </h1>
            <p class="text-violet-200 text-xs mt-0.5 font-medium">
                Mismatched entries where actual location is outside your verifier jurisdiction (<strong>{{ $localBodyName }}</strong>)
            </p>
        </div>
        <svg class="w-10 h-10 text-white opacity-30" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
        </svg>
    </div>

    {{-- Main Count Table Card --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
        {{-- Header Bar --}}
        <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100 dark:border-gray-700">
            <h2 class="text-sm font-bold text-gray-700 dark:text-gray-200 uppercase tracking-wider">
                Mismatched Locations List
            </h2>
            @if (!empty($otherLocationCounts))
            <button wire:click="exportSummaryExcel"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-emerald-600 border border-emerald-600 rounded-lg hover:bg-emerald-700 transition shadow-sm dark:bg-emerald-500 dark:hover:bg-emerald-600">
                <i class="fas fa-file-excel mr-1"></i>
                Export to Excel
            </button>
            @endif
        </div>

        {{-- Loading Bar --}}
        <div wire:loading.delay class="h-1 w-full bg-gradient-to-r from-violet-500 via-indigo-500 to-violet-500 animate-pulse"></div>

        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead style="background-color: #5b21b6 !important; color: #ffffff !important;" class="text-xs uppercase tracking-wider">
                    <tr style="background-color: #5b21b6 !important;">
                        <th style="color:#fff;" class="px-4 py-3 text-left whitespace-nowrap">#</th>
                        <th style="color:#fff;" class="px-4 py-3 text-left whitespace-nowrap">District</th>
                        <th style="color:#fff;" class="px-4 py-3 text-left whitespace-nowrap">Location Name</th>
                        <th style="color:#fff;" class="px-4 py-3 text-center whitespace-nowrap">LGD Code</th>
                        <th style="color:#fff;" class="px-4 py-3 text-center whitespace-nowrap">Type</th>
                        <th style="color:#fff;" class="px-4 py-3 text-center whitespace-nowrap">Family Application Count</th>
                        <th style="color:#fff;" class="px-4 py-3 text-center whitespace-nowrap">Member Count</th>
                        <th style="color:#fff;" class="px-4 py-3 text-center whitespace-nowrap">AY Member Count</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse ($otherLocationCounts as $item)
                    @php
                    $rowBg = $loop->even ? 'bg-white dark:bg-gray-800' : 'bg-violet-50/30 dark:bg-gray-750';
                    @endphp
                    <tr class="{{ $rowBg }} hover:bg-violet-50/60 dark:hover:bg-gray-700 transition-colors">
                        <td class="px-4 py-3 text-xs text-gray-400 font-mono">{{ $loop->iteration }}</td>
                        <td class="px-4 py-3 font-medium text-gray-800 dark:text-gray-200">{{ $item['district_name'] }}</td>
                        <td class="px-4 py-3 font-semibold text-violet-700 dark:text-violet-400">{{ $item['location_name'] }}</td>
                        <td class="px-4 py-3 text-center font-mono text-xs text-gray-500">{{ $item['lgd_block_mc_code'] }}</td>
                        <td class="px-4 py-3 text-center">
                            <span class="px-2 py-0.5 text-[10px] font-bold rounded
                                    {{ $item['type'] === 'Block' ? 'bg-emerald-100 text-emerald-700' : 'bg-cyan-100 text-cyan-700' }}">
                                {{ $item['type'] }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-center font-bold text-gray-800 dark:text-gray-100">{{ number_format($item['family_count']) }}</td>
                        <td class="px-4 py-3 text-center text-gray-600 dark:text-gray-400">{{ number_format($item['member_count']) }}</td>
                        <td class="px-4 py-3 text-center text-gray-600 dark:text-gray-400">{{ number_format($item['apy_member_count']) }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="px-6 py-16 text-center">
                            <div class="flex flex-col items-center gap-3 text-gray-400">
                                <i class="fas fa-check-circle text-4xl text-emerald-400 opacity-80"></i>
                                <p class="text-sm font-semibold text-gray-500">Perfect alignment! No mismatched entries found.</p>
                                <p class="text-xs text-gray-400">All data entries belong to your authorized jurisdiction.</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
                @if (!empty($otherLocationCounts))
                <tfoot class="bg-violet-100/50 dark:bg-violet-950/20 font-bold border-t-2 border-violet-200 dark:border-violet-900">
                    <tr>
                        <td colspan="5" class="px-4 py-3 text-center text-violet-850 dark:text-violet-400 font-bold">
                            Grand Total (Mismatched Location Entries)
                        </td>
                        <td class="px-4 py-3 text-center text-violet-900 dark:text-violet-200">{{ number_format($summaryStats['other_families']) }}</td>
                        <td class="px-4 py-3 text-center text-violet-900 dark:text-violet-200">{{ number_format($summaryStats['other_members']) }}</td>
                        <td class="px-4 py-3 text-center text-violet-900 dark:text-violet-200">{{ number_format($summaryStats['other_apy_members']) }}</td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>

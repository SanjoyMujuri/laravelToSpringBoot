<div wire:key="district-portlet-root"
    x-data="districtPortlet(@js($districtData), @js($grandTotals), @js($selectedDistrictCode))" x-init="init()"
    class="w-full min-h-screen bg-gradient-to-br from-slate-50 via-indigo-50 to-purple-50 font-sans">

    {{-- ===================================================================
    STAT CARDS — grand totals driven by PHP / Livewire
    =================================================================== --}}
    <div class="w-full px-4 pt-5 pb-0">
        <div class="w-full grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">

            {{-- Total Applications --}}
            <div
                class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-indigo-600 to-violet-700 p-5 text-white shadow-xl shadow-indigo-200/60 group">
                <div
                    class="absolute -right-5 -top-5 w-28 h-28 rounded-full bg-white/10 group-hover:scale-150 transition-transform duration-700">
                </div>
                <div class="flex items-center justify-between">
                    <p class="text-indigo-200 text-[11px] font-bold uppercase tracking-widest">Total Applications</p>
                    <span class="p-2 rounded-xl bg-white/10"><i
                            class="fa-solid fa-layer-group text-indigo-200 text-sm"></i></span>
                </div>
                <h3 class="text-4xl font-black tracking-tight mt-2" x-text="fmt(grandTotals.total)">
                    {{ number_format($grandTotals['total']) }}
                </h3>

            </div>

            {{-- Verified Applications --}}
            <div
                class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-700 p-5 text-white shadow-xl shadow-emerald-200/60 group">
                <div
                    class="absolute -right-5 -top-5 w-28 h-28 rounded-full bg-white/10 group-hover:scale-150 transition-transform duration-700">
                </div>
                <div class="flex items-center justify-between">
                    <p class="text-emerald-100 text-[11px] font-bold uppercase tracking-widest">Verified</p>
                    <span class="p-2 rounded-xl bg-white/10"><i
                            class="fa-solid fa-circle-check text-emerald-200 text-sm"></i></span>
                </div>
                <h3 class="text-4xl font-black tracking-tight mt-2" x-text="fmt(grandTotals.verified)">
                    {{ number_format($grandTotals['verified']) }}
                </h3>
            </div>

            {{-- Approved Applications --}}
            <div
                class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-amber-500 to-orange-700 p-5 text-white shadow-xl shadow-amber-200/60 group">
                <div
                    class="absolute -right-5 -top-5 w-28 h-28 rounded-full bg-white/10 group-hover:scale-150 transition-transform duration-700">
                </div>
                <div class="flex items-center justify-between">
                    <p class="text-amber-100 text-[11px] font-bold uppercase tracking-widest">Approved</p>
                    <span class="p-2 rounded-xl bg-white/10"><i
                            class="fa-solid fa-trophy text-amber-200 text-sm"></i></span>
                </div>
                <h3 class="text-4xl font-black tracking-tight mt-2" x-text="fmt(grandTotals.approved)">
                    {{ number_format($grandTotals['approved']) }}
                </h3>
            </div>

            {{-- Rejected Applications --}}
            <div
                class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-rose-500 to-red-700 p-5 text-white shadow-xl shadow-rose-200/60 group">
                <div
                    class="absolute -right-5 -top-5 w-28 h-28 rounded-full bg-white/10 group-hover:scale-150 transition-transform duration-700">
                </div>
                <div class="flex items-center justify-between">
                    <p class="text-rose-100 text-[11px] font-bold uppercase tracking-widest">Rejected</p>
                    <span class="p-2 rounded-xl bg-white/10"><i
                            class="fa-solid fa-circle-xmark text-rose-200 text-sm"></i></span>
                </div>
                <h3 class="text-4xl font-black tracking-tight mt-2" x-text="fmt(grandTotals.rejected)">
                    {{ number_format($grandTotals['rejected']) }}
                </h3>
            </div>

        </div>
    </div>

    {{-- ===================================================================
         MAIN CONTENT — Map (Left) + Breakdown Panel (Right)
    =================================================================== --}}
    <div class="w-full px-4 pt-4 grid grid-cols-12 gap-6 items-stretch">

        {{-- ================================================================
             LEFT SIDE: SVG MAP PANEL (7 Columns)
        ================================================================ --}}
        <div class="col-span-12 lg:col-span-7 w-full rounded-3xl bg-white/80 backdrop-blur-sm shadow-2xl shadow-indigo-100/70 border border-white/60 overflow-hidden flex flex-col h-[650px]">

                {{-- Map Toolbar --}}
                <div
                    class="flex items-center justify-between px-5 py-3.5 border-b border-gray-100/80 bg-gradient-to-r from-white to-indigo-50/50 shrink-0">
                    <div class="flex items-center gap-2.5">
                        <div class="w-2.5 h-2.5 rounded-full bg-indigo-500 animate-pulse"></div>
                        <h2 class="font-black text-gray-800 text-sm tracking-wide">West Bengal — Interactive Map</h2>
                    </div>
                    <div class="flex items-center gap-2">
                        {{-- Livewire Refresh --}}
                        <button wire:click="refresh" wire:loading.attr="disabled"
                            class="flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold text-indigo-600 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 transition">
                            <i class="fa-solid fa-arrows-rotate text-xs" wire:loading.class="animate-spin"
                                wire:target="refresh"></i>
                            <span>Refresh</span>
                        </button>
                        {{-- Zoom controls --}}
                        <button @click="zoomIn()"
                            class="w-8 h-8 flex items-center justify-center rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-600 transition text-sm font-bold">+</button>
                        <button @click="zoomOut()"
                            class="w-8 h-8 flex items-center justify-center rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-600 transition text-sm font-bold">−</button>
                        <button @click="resetZoom()"
                            class="px-2.5 h-8 flex items-center justify-center rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-500 transition text-xs font-semibold">Reset</button>
                    </div>
                </div>

                {{-- Loading Overlay --}}
                <div wire:loading.flex wire:target="refresh,selectDistrict,clearSelection"
                    class="absolute inset-0 z-30 bg-white/70 backdrop-blur-sm items-center justify-center rounded-3xl">
                    <div class="flex flex-col items-center gap-3">
                        <div
                            class="w-10 h-10 border-4 border-indigo-500 border-t-transparent rounded-full animate-spin">
                        </div>
                        <p class="text-sm font-bold text-indigo-600">Fetching Data…</p>
                    </div>
                </div>

                {{-- SVG Map Wrapper (Alpine zoom/pan + click delegation) --}}
                <div class="relative flex-1 overflow-hidden cursor-grab active:cursor-grabbing bg-gradient-to-b from-indigo-50/20 to-white"
                    x-ref="mapContainer" @wheel.prevent="onWheel($event)" @mousedown="onMouseDown($event)"
                    @mousemove.window="onMouseMove($event)" @mouseup.window="onMouseUp()" @mouseleave="hideTooltip()">
                    <div x-ref="mapInner" class="w-full h-full origin-center transition-none p-2">
                        @include('visualDashboard.west_bengal_map')
                    </div>
                </div>

                {{-- Legend --}}
                <div
                    class="px-5 py-3 border-t border-gray-100 flex flex-wrap items-center gap-x-5 gap-y-1.5 text-[11px] font-semibold text-gray-500 bg-gray-50/60 shrink-0">
                    <span class="flex items-center gap-1.5"><span
                            class="w-3 h-3 rounded-sm bg-indigo-100 border border-indigo-300 inline-block"></span>
                        District</span>
                    <span class="flex items-center gap-1.5"><span
                            class="w-3 h-3 rounded-sm bg-indigo-600 inline-block"></span> Selected</span>
                    <span class="flex items-center gap-1.5"><span
                            class="w-3 h-3 rounded-sm bg-violet-300 border border-violet-400 inline-block"></span>
                        Hovered</span>
                    <span class="ml-auto text-gray-400">Scroll to zoom · Drag to pan · Click district to view
                        breakdown</span>
                </div>
            </div>

            {{-- ================================================================
            RIGHT SIDE: BREAKDOWN PANEL (5 Columns)
            ================================================================ --}}
            <div
                class="col-span-12 lg:col-span-5 w-full rounded-3xl bg-white/80 backdrop-blur-sm shadow-2xl shadow-indigo-100/70 border border-white/60 flex flex-col h-[650px] overflow-hidden">

                {{-- Panel Header --}}
                <div
                    class="px-5 py-3.5 border-b border-gray-100/80 bg-gradient-to-r from-white to-violet-50/50 flex items-center justify-between shrink-0">
                    <div class="flex items-center gap-2.5">
                        <div class="w-2.5 h-2.5 rounded-full bg-violet-500"></div>
                        <h2 class="font-black text-gray-800 text-sm tracking-wide">District Breakdown</h2>
                    </div>
                    @if($selectedDistrictCode)
                        <button wire:click="clearSelection"
                            class="text-xs text-rose-600 hover:text-rose-700 bg-rose-50 px-2.5 py-1 rounded-lg border border-rose-200 font-bold transition flex items-center gap-1">
                            <i class="fa-solid fa-xmark"></i> Clear Selection
                        </button>
                    @endif
                </div>

                <div class="flex-1 overflow-y-auto p-5">

                    @if($selectedDistrictCode && !empty($selectedMetrics))
                        {{-- ── DISTRICT SELECTED ── --}}
                        @php
                            $sm = $selectedMetrics;
                            $tot = max($sm['total'], 1);
                            $vPct = round(($sm['verified'] / $tot) * 100, 1);
                            $aPct = round(($sm['approved'] / $tot) * 100, 1);
                            $rPct = round(($sm['rejected'] / $tot) * 100, 1);
                            $statePct = $grandTotals['total'] > 0
                                ? round(($sm['total'] / $grandTotals['total']) * 100, 2)
                                : 0;
                        @endphp

                        <div>

                            {{-- District Name Badge --}}
                            <div class="mb-5 text-center">
                                <span
                                    class="inline-block bg-indigo-600 text-white text-xs font-black px-5 py-2 rounded-full uppercase tracking-widest shadow-lg shadow-indigo-200">
                                    <i class="fa-solid fa-location-dot mr-1.5"></i>{{ $selectedMetrics['district_name'] }}
                                </span>
                                <p class="text-gray-400 text-xs mt-1.5">LGD Code: <span
                                        class="font-bold text-gray-600">{{ $selectedDistrictCode }}</span></p>
                            </div>

                            {{-- Total hero card --}}
                            <div
                                class="rounded-2xl bg-gradient-to-br from-indigo-600 to-violet-700 p-5 text-white text-center mb-4 shadow-xl shadow-indigo-200 relative overflow-hidden">
                                <div class="absolute -right-6 -top-6 w-24 h-24 rounded-full bg-white/10"></div>
                                <p class="text-indigo-200 text-xs font-bold uppercase tracking-widest mb-1">Total
                                    Applications</p>
                                <p class="text-5xl font-black tracking-tight">{{ number_format($sm['total']) }}</p>
                                <p class="text-indigo-300 text-xs mt-1.5">State Share: <span
                                        class="text-white font-black">{{ $statePct }}%</span></p>
                            </div>

                            {{-- Metric Cards --}}
                            <div class="grid grid-cols-3 gap-3 mb-4">
                                <div class="rounded-xl border-l-4 border-l-emerald-500 bg-emerald-50/70 p-3 text-center">
                                    <p class="text-gray-500 text-[10px] font-black uppercase tracking-wider mb-0.5">Verified
                                    </p>
                                    <p class="text-2xl font-black text-emerald-700">{{ number_format($sm['verified']) }}</p>
                                    <span
                                        class="text-[10px] font-bold text-emerald-700 bg-emerald-100 px-1.5 py-0.5 rounded mt-1 inline-block">{{ $vPct }}%</span>
                                </div>
                                <div class="rounded-xl border-l-4 border-l-amber-500 bg-amber-50/70 p-3 text-center">
                                    <p class="text-gray-500 text-[10px] font-black uppercase tracking-wider mb-0.5">Approved
                                    </p>
                                    <p class="text-2xl font-black text-amber-700">{{ number_format($sm['approved']) }}</p>
                                    <span
                                        class="text-[10px] font-bold text-amber-700 bg-amber-100 px-1.5 py-0.5 rounded mt-1 inline-block">{{ $aPct }}%</span>
                                </div>
                                <div class="rounded-xl border-l-4 border-l-rose-500 bg-rose-50/70 p-3 text-center">
                                    <p class="text-gray-500 text-[10px] font-black uppercase tracking-wider mb-0.5">Rejected
                                    </p>
                                    <p class="text-2xl font-black text-rose-700">{{ number_format($sm['rejected']) }}</p>
                                    <span
                                        class="text-[10px] font-bold text-rose-700 bg-rose-100 px-1.5 py-0.5 rounded mt-1 inline-block">{{ $rPct }}%</span>
                                </div>
                            </div>

                            {{-- Progress Bars --}}
                            <div class="rounded-2xl bg-gray-50 border border-gray-100 p-4 space-y-3.5">
                                <div>
                                    <div class="flex justify-between text-xs font-bold text-gray-600 mb-1.5">
                                        <span class="flex items-center gap-1"><span
                                                class="w-2 h-2 rounded-full bg-emerald-500 inline-block"></span> Verified
                                            Progress</span>
                                        <span class="text-emerald-600">{{ $vPct }}%</span>
                                    </div>
                                    <div class="w-full bg-gray-200 h-2.5 rounded-full overflow-hidden">
                                        <div class="bg-emerald-500 h-2.5 rounded-full shadow-sm transition-all duration-500"
                                            style="width: {{ $vPct }}%"></div>
                                    </div>
                                </div>
                                <div>
                                    <div class="flex justify-between text-xs font-bold text-gray-600 mb-1.5">
                                        <span class="flex items-center gap-1"><span
                                                class="w-2 h-2 rounded-full bg-amber-500 inline-block"></span> Approved
                                            Progress</span>
                                        <span class="text-amber-600">{{ $aPct }}%</span>
                                    </div>
                                    <div class="w-full bg-gray-200 h-2.5 rounded-full overflow-hidden">
                                        <div class="bg-amber-500 h-2.5 rounded-full shadow-sm transition-all duration-500"
                                            style="width: {{ $aPct }}%"></div>
                                    </div>
                                </div>
                                <div>
                                    <div class="flex justify-between text-xs font-bold text-gray-600 mb-1.5">
                                        <span class="flex items-center gap-1"><span
                                                class="w-2 h-2 rounded-full bg-rose-500 inline-block"></span> Rejected
                                            Progress</span>
                                        <span class="text-rose-600">{{ $rPct }}%</span>
                                    </div>
                                    <div class="w-full bg-gray-200 h-2.5 rounded-full overflow-hidden">
                                        <div class="bg-rose-500 h-2.5 rounded-full shadow-sm transition-all duration-500"
                                            style="width: {{ $rPct }}%"></div>
                                    </div>
                                </div>
                            </div>

                        </div>

                    @else
                        {{-- ── NO DISTRICT SELECTED — show mini summary table ── --}}
                        <div class="mb-4">
                            <div class="p-4 rounded-2xl bg-indigo-50/70 border border-indigo-100 text-center mb-5">
                                <p class="text-indigo-900 text-xs font-bold mb-1">
                                    <i class="fa-solid fa-hand-pointer text-indigo-500 mr-1.5"></i> Select a District
                                </p>
                                <p class="text-gray-500 text-[11px]">Click any district path on the map or click a row in
                                    the table below to view detailed breakdown metrics.</p>
                            </div>

                            {{-- State Summary Cards --}}
                            @php
                                $gt = $grandTotals;
                                $tot = max($gt['total'], 1);
                            @endphp
                            <div class="space-y-3">
                                @foreach([
                                        ['label' => 'Total Applications', 'value' => $gt['total'], 'color' => 'indigo', 'pct' => 100],
                                        ['label' => 'Verified', 'value' => $gt['verified'], 'color' => 'emerald', 'pct' => round(($gt['verified'] / $tot) * 100, 1)],
                                        ['label' => 'Approved', 'value' => $gt['approved'], 'color' => 'amber', 'pct' => round(($gt['approved'] / $tot) * 100, 1)],
                                        ['label' => 'Rejected', 'value' => $gt['rejected'], 'color' => 'rose', 'pct' => round(($gt['rejected'] / $tot) * 100, 1)],
                                    ] as $item)
                                    <div
                                        class="flex items-center gap-3 p-3.5 rounded-xl bg-{{ $item['color'] }}-50/60 border border-{{ $item['color'] }}-100">
                                        <div
                                            class="w-10 h-10 rounded-xl bg-{{ $item['color'] }}-100 flex items-center justify-center shrink-0">
                                            <span
                                                class="text-{{ $item['color'] }}-600 font-black text-xs">{{ $item['pct'] }}%</span>
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <p class="text-xs font-bold text-gray-600 mb-1">{{ $item['label'] }}</p>
                                            <div class="w-full bg-gray-200 h-1.5 rounded-full overflow-hidden">
                                                <div class="bg-{{ $item['color'] }}-500 h-1.5 rounded-full"
                                                    style="width: {{ $item['pct'] }}%"></div>
                                            </div>
                                        </div>
                                        <span
                                            class="text-sm font-black text-{{ $item['color'] }}-700 shrink-0">{{ number_format($item['value']) }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                </div>
            </div>
        </div>

        {{-- ===================================================================
        DATA TABLE
        =================================================================== --}}
        <div class="w-full px-4 pt-4 pb-6" x-data="{ search: '', page: 1, perPage: 10 }">
            <div
                class="rounded-3xl bg-white/80 backdrop-blur-sm shadow-2xl shadow-indigo-100 border border-white/60 overflow-hidden">

                {{-- Table Header --}}
                <div
                    class="px-6 py-4 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center gap-3 bg-gradient-to-r from-white to-indigo-50/40">
                    <div class="flex items-center gap-2.5 flex-1">
                        <div class="w-2.5 h-2.5 rounded-full bg-indigo-500"></div>
                        <h2 class="font-black text-gray-800 text-sm">All Districts — Application Summary</h2>
                        <span
                            class="bg-indigo-100 text-indigo-700 text-xs font-bold px-2.5 py-0.5 rounded-full">{{ count($districtData) }}
                            districts</span>
                    </div>
                    <input x-model="search" x-on:input="page = 1" type="text" placeholder="🔍 Search district..."
                        class="w-full sm:w-64 px-4 py-2 rounded-xl border border-gray-200 text-sm font-medium bg-white focus:outline-none focus:ring-2 focus:ring-indigo-400 focus:border-transparent transition shadow-sm">
                </div>

                {{-- Table --}}
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="bg-gradient-to-r from-indigo-900 to-violet-900 text-white text-xs">
                                <th class="py-4 px-5 text-left font-bold uppercase tracking-wider w-10">#</th>
                                <th class="py-4 px-5 text-left font-bold uppercase tracking-wider">District</th>
                                <th class="py-4 px-5 text-center font-bold uppercase tracking-wider">Total</th>
                                <th class="py-4 px-5 text-center font-bold uppercase tracking-wider text-emerald-300">
                                    Verified</th>
                                <th class="py-4 px-5 text-center font-bold uppercase tracking-wider text-amber-300">
                                    Approved</th>
                                <th class="py-4 px-5 text-center font-bold uppercase tracking-wider text-rose-300">
                                    Rejected</th>
                                <th class="py-4 px-5 text-center font-bold uppercase tracking-wider">% Verified</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php $idx = 0; @endphp
                            @foreach($districtData as $code => $d)
                                @php
                                    $tot = max($d['total'], 1);
                                    $vp = round(($d['verified'] / $tot) * 100, 1);
                                    $idx++;
                                @endphp
                                <tr x-show="search === '' || '{{ strtolower($d['district_name']) }}'.includes(search.toLowerCase())"
                                    x-data="{ hover: false }" @mouseenter="hover = true" @mouseleave="hover = false"
                                    :class="hover ? 'bg-indigo-50' : '{{ $selectedDistrictCode === $code ? 'bg-indigo-100' : ($idx % 2 === 0 ? 'bg-gray-50/40' : '') }}'"
                                    wire:click="selectDistrict('{{ $code }}')"
                                    class="border-b border-gray-100/60 cursor-pointer transition-colors duration-150 group">
                                    <td class="py-3 px-5 text-gray-400 font-semibold text-xs">{{ $idx }}</td>
                                    <td class="py-3 px-5">
                                        <div class="flex items-center gap-2">
                                            @if($selectedDistrictCode === $code)
                                                <span class="w-2 h-2 rounded-full bg-indigo-500 shrink-0"></span>
                                            @endif
                                            <span class="font-bold text-gray-800">{{ $d['district_name'] }}</span>
                                        </div>
                                    </td>
                                    <td class="py-3 px-5 text-center font-black text-indigo-700">
                                        {{ number_format($d['total']) }}
                                    </td>
                                    <td class="py-3 px-5 text-center font-bold text-emerald-600">
                                        {{ number_format($d['verified']) }}
                                    </td>
                                    <td class="py-3 px-5 text-center font-bold text-amber-600">
                                        {{ number_format($d['approved']) }}
                                    </td>
                                    <td class="py-3 px-5 text-center font-bold text-rose-600">
                                        {{ number_format($d['rejected']) }}
                                    </td>
                                    <td class="py-3 px-5 text-center">
                                        <div class="flex items-center gap-2 justify-center">
                                            <div class="w-16 bg-gray-200 h-1.5 rounded-full overflow-hidden">
                                                <div class="bg-emerald-500 h-1.5 rounded-full" style="width: {{ $vp }}%">
                                                </div>
                                            </div>
                                            <span
                                                class="bg-emerald-50 text-emerald-700 text-[10px] font-black px-2 py-0.5 rounded-full border border-emerald-200">{{ $vp }}%</span>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach

                            {{-- State Total Footer --}}
                            <tr class="bg-gradient-to-r from-indigo-900 to-violet-900 text-white font-black text-sm">
                                <td colspan="2" class="py-4 px-5 uppercase tracking-wider text-indigo-200 text-xs">West
                                    Bengal Total</td>
                                <td class="py-4 px-5 text-center">{{ number_format($grandTotals['total']) }}</td>
                                <td class="py-4 px-5 text-center text-emerald-300">
                                    {{ number_format($grandTotals['verified']) }}
                                </td>
                                <td class="py-4 px-5 text-center text-amber-300">
                                    {{ number_format($grandTotals['approved']) }}
                                </td>
                                <td class="py-4 px-5 text-center text-rose-300">
                                    {{ number_format($grandTotals['rejected']) }}
                                </td>
                                <td class="py-4 px-5 text-center text-emerald-200">
                                    @php
                                        $gvp = $grandTotals['total'] > 0
                                            ? round(($grandTotals['verified'] / $grandTotals['total']) * 100, 1)
                                            : 0;
                                    @endphp
                                    {{ $gvp }}%
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                {{-- No results message --}}
                <div x-show="search !== '' && document.querySelectorAll('tbody tr[x-show]:not([style*=none])').length === 0"
                    class="py-10 text-center text-gray-400 text-sm font-semibold">
                    <i class="fa-solid fa-search mr-2"></i>No districts match "<span x-text="search"></span>"
                </div>

            </div>
        </div>

        {{-- ===================================================================
        HOVER TOOLTIP (Alpine-only, no Livewire round-trip)
        =================================================================== --}}
        <div x-show="tooltip.visible" x-cloak :style="`top: ${tooltip.y}px; left: ${tooltip.x}px`"
            class="pointer-events-none fixed z-50 min-w-[200px] rounded-2xl bg-gray-900/95 backdrop-blur-sm text-white shadow-2xl shadow-black/40 border border-gray-700/50 p-4 text-sm transition-opacity duration-150">
            <div
                class="font-black border-b border-gray-700/50 pb-2 mb-2.5 text-sm flex items-center justify-between gap-3">
                <span x-text="tooltip.name" class="tracking-wide"></span>
                <i class="fa-solid fa-map-pin text-xs text-indigo-400"></i>
            </div>
            <div class="space-y-1.5 text-xs">
                <div class="flex justify-between gap-5">
                    <span class="text-gray-400">Total:</span>
                    <span class="font-black text-white" x-text="fmt(tooltip.total)"></span>
                </div>
                <div class="flex justify-between gap-5">
                    <span class="text-emerald-400">Verified:</span>
                    <span class="font-bold text-emerald-300" x-text="fmt(tooltip.verified)"></span>
                </div>
                <div class="flex justify-between gap-5">
                    <span class="text-amber-400">Approved:</span>
                    <span class="font-bold text-amber-300" x-text="fmt(tooltip.approved)"></span>
                </div>
                <div class="flex justify-between gap-5">
                    <span class="text-rose-400">Rejected:</span>
                    <span class="font-bold text-rose-300" x-text="fmt(tooltip.rejected)"></span>
                </div>
            </div>
            {{-- ===================================================================
            STYLES
            =================================================================== --}}
            <style>
                .district {
                    fill: rgba(224, 231, 255, 0.85);
                    stroke: rgba(99, 102, 241, 0.4);
                    stroke-width: 0.8;
                    cursor: pointer;
                    transition: fill 0.25s ease, filter 0.25s ease;
                }

                .district:hover {
                    fill: rgba(139, 92, 246, 0.55) !important;
                    stroke: #4f46e5;
                    stroke-width: 1.2;
                    filter: drop-shadow(0 3px 8px rgba(99, 102, 241, 0.5));
                }

                .district.active {
                    fill: rgba(79, 70, 229, 0.75) !important;
                    stroke: #3730a3;
                    stroke-width: 1.5;
                    filter: drop-shadow(0 4px 12px rgba(79, 70, 229, 0.6));
                }

                [x-cloak] {
                    display: none !important;
                }
            </style>

            {{-- ===================================================================
            ALPINE.JS COMPONENT
            =================================================================== --}}
            <script>
                document.addEventListener('alpine:init', () => {

                    Alpine.data('districtPortlet', (districtDataRaw, grandTotals, selectedCode) => ({

                        // ── State ──────────────────────────────────────────────────────────
                        districtData: districtDataRaw || {},
                        grandTotals: grandTotals || { total: 0, verified: 0, approved: 0, rejected: 0 },
                        selectedCode: selectedCode || null,

                        tooltip: { visible: false, x: 0, y: 0, name: '', total: 0, verified: 0, approved: 0, rejected: 0 },

                        // Zoom / Pan
                        scale: 1,
                        translateX: 0,
                        translateY: 0,
                        isDragging: false,
                        dragStart: { x: 0, y: 0 },

                        // ── Lifecycle ──────────────────────────────────────────────────────
                        init() {
                            this.attachMapListeners();

                            if (this.selectedCode) {
                                this.highlightDistrict(this.selectedCode);
                            }

                            // React to Livewire updates: keep Alpine's selectedCode in sync
                            this.$watch('$wire.selectedDistrictCode', code => {
                                this.selectedCode = code;
                                this.highlightDistrict(code);
                            });
                        },

                        attachMapListeners() {
                            const svg = this.$refs.mapInner?.querySelector('svg');
                            if (!svg) return;

                            svg.addEventListener('click', e => {
                                const path = e.target.closest('.district');
                                if (path) {
                                    const code = path.getAttribute('district-code');
                                    this.$wire.selectDistrict(code);   // Livewire round-trip
                                }
                            });

                            svg.addEventListener('mouseover', e => {
                                const path = e.target.closest('.district');
                                if (!path) { this.hideTooltip(); return; }
                                const code = path.getAttribute('district-code');
                                const d = this.districtData[code] || this.districtData[String(code)] || {};
                                this.tooltip = {
                                    visible: true,
                                    x: 0, y: 0,
                                    name: d.district_name || path.getAttribute('district-name') || code,
                                    total: d.total || 0,
                                    verified: d.verified || 0,
                                    approved: d.approved || 0,
                                    rejected: d.rejected || 0,
                                };
                            });

                            svg.addEventListener('mouseleave', () => this.hideTooltip());
                        },

                        highlightDistrict(code) {
                            document.querySelectorAll('.district').forEach(p => {
                                p.classList.toggle('active', p.getAttribute('district-code') == code);
                            });
                        },

                        // ── Tooltip ────────────────────────────────────────────────────────
                        onMouseMove(e) {
                            if (!this.tooltip.visible) return;
                            const offsetX = 18, offsetY = 18;
                            let x = e.clientX + offsetX;
                            let y = e.clientY + offsetY;
                            const w = window.innerWidth, h = window.innerHeight;
                            if (x + 230 > w) x = e.clientX - 230;
                            if (y + 170 > h) y = e.clientY - 170;
                            this.tooltip.x = x;
                            this.tooltip.y = y;
                        },

                        hideTooltip() {
                            this.tooltip.visible = false;
                        },

                        // ── Zoom / Pan ─────────────────────────────────────────────────────
                        applyTransform() {
                            const el = this.$refs.mapInner;
                            if (el) el.style.transform = `translate(${this.translateX}px, ${this.translateY}px) scale(${this.scale})`;
                        },

                        zoomIn() { this.scale = Math.min(this.scale * 1.25, 6); this.applyTransform(); },
                        zoomOut() { this.scale = Math.max(this.scale / 1.25, 0.5); this.applyTransform(); },
                        resetZoom() { this.scale = 1; this.translateX = 0; this.translateY = 0; this.applyTransform(); },

                        onWheel(e) {
                            const delta = e.deltaY > 0 ? 0.85 : 1.15;
                            this.scale = Math.min(Math.max(this.scale * delta, 0.5), 6);
                            this.applyTransform();
                        },

                        onMouseDown(e) {
                            if (e.button !== 0) return;
                            this.isDragging = true;
                            this.dragStart = { x: e.clientX - this.translateX, y: e.clientY - this.translateY };
                        },

                        onMouseMove(e) {
                            // Tooltip
                            if (this.tooltip.visible) {
                                const ox = 18, oy = 18;
                                let x = e.clientX + ox, y = e.clientY + oy;
                                if (x + 230 > window.innerWidth) x = e.clientX - 230;
                                if (y + 170 > window.innerHeight) y = e.clientY - 170;
                                this.tooltip.x = x; this.tooltip.y = y;
                            }
                            // Pan
                            if (this.isDragging) {
                                this.translateX = e.clientX - this.dragStart.x;
                                this.translateY = e.clientY - this.dragStart.y;
                                this.applyTransform();
                            }
                        },

                        onMouseUp() { this.isDragging = false; },

                        // ── Helpers ────────────────────────────────────────────────────────
                        fmt(n) {
                            return (n || 0).toLocaleString('en-IN');
                        },
                    }));
                });
            </script>
        </div>
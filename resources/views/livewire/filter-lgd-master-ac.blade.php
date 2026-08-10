<div
    class="bg-white dark:bg-gray-800 shadow-sm border border-amber-100/60 dark:border-gray-700 rounded-xl p-5 space-y-4">
    <div class="grid gap-6 md:grid-cols-3 items-start">

        {{-- District --}}
        @if ($visible['district_dropdown'])
            <div class="relative">
                <x-form.select name="district_id" label="District" wire:model.live="selectedDistrict">
                    <option value="">--Select District--</option>
                    @foreach ($districts as $district)
                        <option value="{{ $district->id }}">{{ $district->name }}</option>
                    @endforeach
                </x-form.select>
                <div wire:loading wire:target="selectedDistrict" class="absolute right-8 top-9 pointer-events-none">
                    <svg class="animate-spin h-4 w-4 text-amber-600 dark:text-amber-400" xmlns="http://www.w3.org/2000/svg"
                        fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor"
                            d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                        </path>
                    </svg>
                </div>
            </div>
        @endif

        {{-- Rural / Urban --}}
        @if ($visible['rural_urban_dropdown'])
            <div class="relative">
                <x-form.select name="rural_urban" label="Rural / Urban" wire:model.live="selectedRuralurban">
                    <option value="">--Select--</option>
                    @foreach (Config::get('constants.rural_urban') as $key => $val)
                        <option value="{{ $key }}">{{ $val }}</option>
                    @endforeach
                </x-form.select>
                <div wire:loading wire:target="selectedRuralurban" class="absolute right-8 top-9 pointer-events-none">
                    <svg class="animate-spin h-4 w-4 text-amber-600 dark:text-amber-400" xmlns="http://www.w3.org/2000/svg"
                        fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor"
                            d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                        </path>
                    </svg>
                </div>
            </div>
        @endif

        {{-- Subdivisions (Multi-Select for Urban) --}}
        @if ($visible['subdivision_dropdown'] && $selectedRuralurban == 1)
            <div wire:key="subdiv-select-{{ $selectedDistrict }}-{{ count($subdivisions) }}" x-data="{
                    open: false,
                    search: '',
                    selected: @entangle('selectedSubdivisions').live,
                    items: {{ Js::from(collect($subdivisions)->map(fn($s) => ['id' => (string) $s['id'], 'name' => $s['name']])) }},
                    get filteredItems() {
                        if (!this.search.trim()) return this.items;
                        let q = this.search.toLowerCase();
                        return this.items.filter(i => i && i.name && i.name.toLowerCase().includes(q));
                    },
                    toggle(id) {
                        if (!id) return;
                        let strId = String(id);
                        let idx = this.selected.indexOf(strId);
                        if (idx > -1) {
                            this.selected.splice(idx, 1);
                        } else {
                            this.selected.push(strId);
                        }
                    },
                    isSelected(id) {
                        if (!id) return false;
                        return this.selected.includes(String(id));
                    }
                }" class="relative">
                <div class="flex items-center justify-between mb-1">
                    <label class="font-semibold text-sm text-gray-700 dark:text-gray-200">
                        Subdivisions
                    </label>
                    <div class="flex items-center gap-2 text-xs">
                        <button type="button" wire:click="selectAllSubdivisions"
                            class="text-amber-600 hover:underline font-semibold cursor-pointer">Select All</button>
                        <span class="text-gray-300">|</span>
                        <button type="button" wire:click="clearSubdivisions"
                            class="text-red-500 hover:underline font-semibold cursor-pointer">Clear</button>
                    </div>
                </div>

                {{-- Trigger Box --}}
                <div @click="open = !open"
                    class="min-h-[42px] border border-gray-300 dark:border-gray-600 rounded-lg p-2 bg-white dark:bg-gray-700 cursor-pointer flex items-center justify-between">
                    <div class="flex flex-wrap gap-1.5 max-h-24 overflow-y-auto">
                        <template x-if="selected.length === 0">
                            <span class="text-gray-400 text-sm">-- Select Subdivisions --</span>
                        </template>
                        <template x-for="id in selected" :key="id">
                            <span
                                class="inline-flex items-center gap-1 bg-amber-100 dark:bg-amber-900/60 text-amber-900 dark:text-amber-200 text-xs font-semibold px-2 py-0.5 rounded-md">
                                <span x-text="items.find(i => i && String(i.id) === String(id))?.name || id"></span>
                                <button type="button" @click.stop="toggle(id)"
                                    class="hover:text-red-600 font-bold">&times;</button>
                            </span>
                        </template>
                    </div>
                    <div class="flex items-center gap-1 shrink-0 ml-1">
                        <svg wire:loading wire:target="selectedSubdivisions, selectAllSubdivisions, clearSubdivisions"
                            class="animate-spin h-4 w-4 text-amber-600 dark:text-amber-400"
                            xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4">
                            </circle>
                            <path class="opacity-75" fill="currentColor"
                                d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                            </path>
                        </svg>
                        <svg wire:loading.remove
                            wire:target="selectedSubdivisions, selectAllSubdivisions, clearSubdivisions"
                            class="w-4 h-4 text-gray-400 shrink-0 transition-transform" :class="{ 'rotate-180': open }"
                            fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                        </svg>
                    </div>
                </div>

                {{-- Dropdown --}}
                <div x-show="open" @click.outside="open = false" x-transition style="display: none;"
                    class="absolute z-50 mt-1 w-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg shadow-xl max-h-56 overflow-y-auto text-sm">
                    <div class="p-2 sticky top-0 bg-white dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700">
                        <input type="text" x-model="search"
                            class="w-full px-2.5 py-1 text-xs border rounded dark:bg-gray-700 dark:text-white"
                            placeholder="Search subdivision...">
                    </div>
                    <div class="py-1">
                        <template x-for="item in filteredItems" :key="item ? item.id : Math.random()">
                            <div @click="item && toggle(item.id)"
                                class="px-3 py-1.5 cursor-pointer hover:bg-amber-50 dark:hover:bg-gray-700 flex items-center justify-between text-xs"
                                :class="(item && isSelected(item.id)) ? 'bg-amber-100/50 dark:bg-amber-900/30 font-bold' : ''">
                                <span x-text="item ? item.name : ''"></span>
                                <span x-show="item && isSelected(item.id)" class="text-amber-600 font-bold">✓</span>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        @endif

        {{-- Blocks (Multi-Select for Rural) --}}
        @if ($visible['block_dropdown'] && $selectedRuralurban == 2)
            <div wire:key="block-select-{{ $selectedDistrict }}-{{ count($blocks) }}" x-data="{
                    open: false,
                    search: '',
                    selected: @entangle('selectedBlocks').live,
                    items: {{ Js::from(collect($blocks)->map(fn($b) => ['id' => (string) $b['id'], 'name' => $b['name']])) }},
                    get filteredItems() {
                        if (!this.search.trim()) return this.items;
                        let q = this.search.toLowerCase();
                        return this.items.filter(i => i && i.name && i.name.toLowerCase().includes(q));
                    },
                    toggle(id) {
                        if (!id) return;
                        let strId = String(id);
                        let idx = this.selected.indexOf(strId);
                        if (idx > -1) {
                            this.selected.splice(idx, 1);
                        } else {
                            this.selected.push(strId);
                        }
                    },
                    isSelected(id) {
                        if (!id) return false;
                        return this.selected.includes(String(id));
                    }
                }" class="relative">
                <div class="flex items-center justify-between mb-1">
                    <label class="font-semibold text-sm text-gray-700 dark:text-gray-200">
                        Blocks
                    </label>
                    <div class="flex items-center gap-2 text-xs">
                        <button type="button" wire:click="selectAllBlocks"
                            class="text-amber-600 hover:underline font-semibold cursor-pointer">Select All</button>
                        <span class="text-gray-300">|</span>
                        <button type="button" wire:click="clearBlocks"
                            class="text-red-500 hover:underline font-semibold cursor-pointer">Clear</button>
                    </div>
                </div>

                {{-- Trigger Box --}}
                <div @click="open = !open"
                    class="min-h-[42px] border border-gray-300 dark:border-gray-600 rounded-lg p-2 bg-white dark:bg-gray-700 cursor-pointer flex items-center justify-between">
                    <div class="flex flex-wrap gap-1.5 max-h-24 overflow-y-auto">
                        <template x-if="selected.length === 0">
                            <span class="text-gray-400 text-sm">-- Select Blocks --</span>
                        </template>
                        <template x-for="id in selected" :key="id">
                            <span
                                class="inline-flex items-center gap-1 bg-amber-100 dark:bg-amber-900/60 text-amber-900 dark:text-amber-200 text-xs font-semibold px-2 py-0.5 rounded-md">
                                <span x-text="items.find(i => i && String(i.id) === String(id))?.name || id"></span>
                                <button type="button" @click.stop="toggle(id)"
                                    class="hover:text-red-600 font-bold">&times;</button>
                            </span>
                        </template>
                    </div>
                    <div class="flex items-center gap-1 shrink-0 ml-1">
                        <svg wire:loading wire:target="selectedBlocks, selectAllBlocks, clearBlocks"
                            class="animate-spin h-4 w-4 text-amber-600 dark:text-amber-400"
                            xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4">
                            </circle>
                            <path class="opacity-75" fill="currentColor"
                                d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                            </path>
                        </svg>
                        <svg wire:loading.remove wire:target="selectedBlocks, selectAllBlocks, clearBlocks"
                            class="w-4 h-4 text-gray-400 shrink-0 transition-transform" :class="{ 'rotate-180': open }"
                            fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                        </svg>
                    </div>
                </div>

                {{-- Dropdown --}}
                <div x-show="open" @click.outside="open = false" x-transition style="display: none;"
                    class="absolute z-50 mt-1 w-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg shadow-xl max-h-56 overflow-y-auto text-sm">
                    <div class="p-2 sticky top-0 bg-white dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700">
                        <input type="text" x-model="search"
                            class="w-full px-2.5 py-1 text-xs border rounded dark:bg-gray-700 dark:text-white"
                            placeholder="Search block...">
                    </div>
                    <div class="py-1">
                        <template x-for="item in filteredItems" :key="item ? item.id : Math.random()">
                            <div @click="item && toggle(item.id)"
                                class="px-3 py-1.5 cursor-pointer hover:bg-amber-50 dark:hover:bg-gray-700 flex items-center justify-between text-xs"
                                :class="(item && isSelected(item.id)) ? 'bg-amber-100/50 dark:bg-amber-900/30 font-bold' : ''">
                                <span x-text="item ? item.name : ''"></span>
                                <span x-show="item && isSelected(item.id)" class="text-amber-600 font-bold">✓</span>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        @endif

        {{-- Municipalities (Multi-Select for Urban) --}}
        @if ($visible['block_dropdown'] && $selectedRuralurban == 1)
            <div wire:key="muni-select-{{ implode('-', $selectedSubdivisions) }}-{{ count($urbanbodys) }}" x-data="{
                    open: false,
                    search: '',
                    selected: @entangle('selectedMunicipalities').live,
                    items: {{ Js::from(collect($urbanbodys)->map(fn($m) => ['id' => (string) $m['id'], 'name' => $m['name']])) }},
                    get filteredItems() {
                        if (!this.search.trim()) return this.items;
                        let q = this.search.toLowerCase();
                        return this.items.filter(i => i && i.name && i.name.toLowerCase().includes(q));
                    },
                    toggle(id) {
                        if (!id) return;
                        let strId = String(id);
                        let idx = this.selected.indexOf(strId);
                        if (idx > -1) {
                            this.selected.splice(idx, 1);
                        } else {
                            this.selected.push(strId);
                        }
                    },
                    isSelected(id) {
                        if (!id) return false;
                        return this.selected.includes(String(id));
                    }
                }" class="relative">
                <div class="flex items-center justify-between mb-1">
                    <label class="font-semibold text-sm text-gray-700 dark:text-gray-200">
                        Municipalities
                    </label>
                    <div class="flex items-center gap-2 text-xs">
                        <button type="button" wire:click="selectAllMunicipalities"
                            class="text-amber-600 hover:underline font-semibold cursor-pointer">Select All</button>
                        <span class="text-gray-300">|</span>
                        <button type="button" wire:click="clearMunicipalities"
                            class="text-red-500 hover:underline font-semibold cursor-pointer">Clear</button>
                    </div>
                </div>

                {{-- Trigger Box --}}
                <div @click="open = !open"
                    class="min-h-[42px] border border-gray-300 dark:border-gray-600 rounded-lg p-2 bg-white dark:bg-gray-700 cursor-pointer flex items-center justify-between">
                    <div class="flex flex-wrap gap-1.5 max-h-24 overflow-y-auto">
                        <template x-if="selected.length === 0">
                            <span class="text-gray-400 text-sm">-- Select Municipalities --</span>
                        </template>
                        <template x-for="id in selected" :key="id">
                            <span
                                class="inline-flex items-center gap-1 bg-amber-100 dark:bg-amber-900/60 text-amber-900 dark:text-amber-200 text-xs font-semibold px-2 py-0.5 rounded-md">
                                <span x-text="items.find(i => i && String(i.id) === String(id))?.name || id"></span>
                                <button type="button" @click.stop="toggle(id)"
                                    class="hover:text-red-600 font-bold">&times;</button>
                            </span>
                        </template>
                    </div>
                    <div class="flex items-center gap-1 shrink-0 ml-1">
                        <svg wire:loading wire:target="selectedMunicipalities, selectAllMunicipalities, clearMunicipalities"
                            class="animate-spin h-4 w-4 text-amber-600 dark:text-amber-400"
                            xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4">
                            </circle>
                            <path class="opacity-75" fill="currentColor"
                                d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                            </path>
                        </svg>
                        <svg wire:loading.remove
                            wire:target="selectedMunicipalities, selectAllMunicipalities, clearMunicipalities"
                            class="w-4 h-4 text-gray-400 shrink-0 transition-transform" :class="{ 'rotate-180': open }"
                            fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                        </svg>
                    </div>
                </div>

                {{-- Dropdown --}}
                <div x-show="open" @click.outside="open = false" x-transition style="display: none;"
                    class="absolute z-50 mt-1 w-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg shadow-xl max-h-56 overflow-y-auto text-sm">
                    <div class="p-2 sticky top-0 bg-white dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700">
                        <input type="text" x-model="search"
                            class="w-full px-2.5 py-1 text-xs border rounded dark:bg-gray-700 dark:text-white"
                            placeholder="Search municipality...">
                    </div>
                    <div class="py-1">
                        <template x-for="item in filteredItems" :key="item ? item.id : Math.random()">
                            <div @click="item && toggle(item.id)"
                                class="px-3 py-1.5 cursor-pointer hover:bg-amber-50 dark:hover:bg-gray-700 flex items-center justify-between text-xs"
                                :class="(item && isSelected(item.id)) ? 'bg-amber-100/50 dark:bg-amber-900/30 font-bold' : ''">
                                <span x-text="item ? item.name : ''"></span>
                                <span x-show="item && isSelected(item.id)" class="text-amber-600 font-bold">✓</span>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        @endif

        {{-- Gram Panchayats (Multi-Select for Rural) --}}
        @if ($visible['gp_ward_dropdown'] && $selectedRuralurban == 2)
            <div wire:key="gp-select-{{ implode('-', $selectedBlocks) }}-{{ count($gps) }}" x-data="{
                    open: false,
                    search: '',
                    selected: @entangle('selectedGps').live,
                    items: {{ Js::from(collect($gps)->map(fn($gp) => ['id' => (string) $gp['lgd_code'], 'name' => $gp['name']])) }},
                    get filteredItems() {
                        if (!this.search.trim()) return this.items;
                        let q = this.search.toLowerCase();
                        return this.items.filter(i => i && i.name && i.name.toLowerCase().includes(q));
                    },
                    toggle(id) {
                        if (!id) return;
                        let strId = String(id);
                        let idx = this.selected.indexOf(strId);
                        if (idx > -1) {
                            this.selected.splice(idx, 1);
                        } else {
                            this.selected.push(strId);
                        }
                    },
                    isSelected(id) {
                        if (!id) return false;
                        return this.selected.includes(String(id));
                    }
                }" class="relative">
                <div class="flex items-center justify-between mb-1">
                    <label class="font-semibold text-sm text-gray-700 dark:text-gray-200">
                        Gram Panchayats
                    </label>
                    <div class="flex items-center gap-2 text-xs">
                        <button type="button" wire:click="selectAllGps"
                            class="text-amber-600 hover:underline font-semibold cursor-pointer">Select All</button>
                        <span class="text-gray-300">|</span>
                        <button type="button" wire:click="clearGps"
                            class="text-red-500 hover:underline font-semibold cursor-pointer">Clear</button>
                    </div>
                </div>

                {{-- Trigger Box --}}
                <div @click="open = !open"
                    class="min-h-[42px] border border-gray-300 dark:border-gray-600 rounded-lg p-2 bg-white dark:bg-gray-700 cursor-pointer flex items-center justify-between">
                    <div class="flex flex-wrap gap-1.5 max-h-24 overflow-y-auto">
                        <template x-if="selected.length === 0">
                            <span class="text-gray-400 text-sm">-- Select Gram Panchayats --</span>
                        </template>
                        <template x-for="id in selected" :key="id">
                            <span
                                class="inline-flex items-center gap-1 bg-amber-100 dark:bg-amber-900/60 text-amber-900 dark:text-amber-200 text-xs font-semibold px-2 py-0.5 rounded-md">
                                <span x-text="items.find(i => i && String(i.id) === String(id))?.name || id"></span>
                                <button type="button" @click.stop="toggle(id)"
                                    class="hover:text-red-600 font-bold">&times;</button>
                            </span>
                        </template>
                    </div>
                    <div class="flex items-center gap-1 shrink-0 ml-1">
                        <svg wire:loading wire:target="selectedGps, selectAllGps, clearGps"
                            class="animate-spin h-4 w-4 text-amber-600 dark:text-amber-400"
                            xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4">
                            </circle>
                            <path class="opacity-75" fill="currentColor"
                                d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                            </path>
                        </svg>
                        <svg wire:loading.remove wire:target="selectedGps, selectAllGps, clearGps"
                            class="w-4 h-4 text-gray-400 shrink-0 transition-transform" :class="{ 'rotate-180': open }"
                            fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                        </svg>
                    </div>
                </div>

                {{-- Dropdown --}}
                <div x-show="open" @click.outside="open = false" x-transition style="display: none;"
                    class="absolute z-50 mt-1 w-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg shadow-xl max-h-56 overflow-y-auto text-sm">
                    <div class="p-2 sticky top-0 bg-white dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700">
                        <input type="text" x-model="search"
                            class="w-full px-2.5 py-1 text-xs border rounded dark:bg-gray-700 dark:text-white"
                            placeholder="Search GP...">
                    </div>
                    <div class="py-1">
                        <template x-for="item in filteredItems" :key="item ? item.id : Math.random()">
                            <div @click="item && toggle(item.id)"
                                class="px-3 py-1.5 cursor-pointer hover:bg-amber-50 dark:hover:bg-gray-700 flex items-center justify-between text-xs"
                                :class="(item && isSelected(item.id)) ? 'bg-amber-100/50 dark:bg-amber-900/30 font-bold' : ''">
                                <span x-text="item ? item.name : ''"></span>
                                <span x-show="item && isSelected(item.id)" class="text-amber-600 font-bold">✓</span>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        @endif

        {{-- Wards (Multi-Select for Urban) --}}
        @if ($visible['gp_ward_dropdown'] && $selectedRuralurban == 1)
            <div wire:key="ward-select-{{ implode('-', $selectedMunicipalities) }}-{{ count($wards) }}" x-data="{
                    open: false,
                    search: '',
                    selected: @entangle('selectedWards').live,
                    items: {{ Js::from(collect($wards)->map(fn($w) => ['id' => (string) $w['id'], 'name' => $w['name']])) }},
                    get filteredItems() {
                        if (!this.search.trim()) return this.items;
                        let q = this.search.toLowerCase();
                        return this.items.filter(i => i && i.name && i.name.toLowerCase().includes(q));
                    },
                    toggle(id) {
                        if (!id) return;
                        let strId = String(id);
                        let idx = this.selected.indexOf(strId);
                        if (idx > -1) {
                            this.selected.splice(idx, 1);
                        } else {
                            this.selected.push(strId);
                        }
                    },
                    isSelected(id) {
                        if (!id) return false;
                        return this.selected.includes(String(id));
                    }
                }" class="relative">
                <div class="flex items-center justify-between mb-1">
                    <label class="font-semibold text-sm text-gray-700 dark:text-gray-200">
                        Wards
                    </label>
                    <div class="flex items-center gap-2 text-xs">
                        <button type="button" wire:click="selectAllWards"
                            class="text-amber-600 hover:underline font-semibold cursor-pointer">Select All</button>
                        <span class="text-gray-300">|</span>
                        <button type="button" wire:click="clearWards"
                            class="text-red-500 hover:underline font-semibold cursor-pointer">Clear</button>
                    </div>
                </div>

                {{-- Trigger Box --}}
                <div @click="open = !open"
                    class="min-h-[42px] border border-gray-300 dark:border-gray-600 rounded-lg p-2 bg-white dark:bg-gray-700 cursor-pointer flex items-center justify-between">
                    <div class="flex flex-wrap gap-1.5 max-h-24 overflow-y-auto">
                        <template x-if="selected.length === 0">
                            <span class="text-gray-400 text-sm">-- Select Wards --</span>
                        </template>
                        <template x-for="id in selected" :key="id">
                            <span
                                class="inline-flex items-center gap-1 bg-amber-100 dark:bg-amber-900/60 text-amber-900 dark:text-amber-200 text-xs font-semibold px-2 py-0.5 rounded-md">
                                <span x-text="items.find(i => i && String(i.id) === String(id))?.name || id"></span>
                                <button type="button" @click.stop="toggle(id)"
                                    class="hover:text-red-600 font-bold">&times;</button>
                            </span>
                        </template>
                    </div>
                    <div class="flex items-center gap-1 shrink-0 ml-1">
                        <svg wire:loading wire:target="selectedWards, selectAllWards, clearWards"
                            class="animate-spin h-4 w-4 text-amber-600 dark:text-amber-400"
                            xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4">
                            </circle>
                            <path class="opacity-75" fill="currentColor"
                                d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                            </path>
                        </svg>
                        <svg wire:loading.remove wire:target="selectedWards, selectAllWards, clearWards"
                            class="w-4 h-4 text-gray-400 shrink-0 transition-transform" :class="{ 'rotate-180': open }"
                            fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                        </svg>
                    </div>
                </div>

                {{-- Dropdown --}}
                <div x-show="open" @click.outside="open = false" x-transition style="display: none;"
                    class="absolute z-50 mt-1 w-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg shadow-xl max-h-56 overflow-y-auto text-sm">
                    <div class="p-2 sticky top-0 bg-white dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700">
                        <input type="text" x-model="search"
                            class="w-full px-2.5 py-1 text-xs border rounded dark:bg-gray-700 dark:text-white"
                            placeholder="Search ward...">
                    </div>
                    <div class="py-1">
                        <template x-for="item in filteredItems" :key="item ? item.id : Math.random()">
                            <div @click="item && toggle(item.id)"
                                class="px-3 py-1.5 cursor-pointer hover:bg-amber-50 dark:hover:bg-gray-700 flex items-center justify-between text-xs"
                                :class="(item && isSelected(item.id)) ? 'bg-amber-100/50 dark:bg-amber-900/30 font-bold' : ''">
                                <span x-text="item ? item.name : ''"></span>
                                <span x-show="item && isSelected(item.id)" class="text-amber-600 font-bold">✓</span>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        @endif

        {{-- Action Buttons --}}
        @if ($button_show == 1)
            <div class="flex items-center gap-3 pt-6">
                <x-button.primary wire:click="applyFilters" wire:loading.attr="disabled"
                    class="bg-amber-600 hover:bg-amber-700 text-white shadow-sm whitespace-nowrap cursor-pointer transition-colors focus:ring-2 focus:ring-amber-500 focus:outline-none border-none py-2 px-4 font-semibold flex items-center gap-2 disabled:opacity-75">
                    <svg wire:loading wire:target="applyFilters" class="animate-spin h-4 w-4 text-white" fill="none"
                        viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor"
                            d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                        </path>
                    </svg>
                    <span wire:loading.remove wire:target="applyFilters">Search Filter</span>
                    <span wire:loading wire:target="applyFilters">Filtering...</span>
                </x-button.primary>
                <x-button.primary wire:click="resetFilters" wire:loading.attr="disabled"
                    class="bg-orange-500 hover:bg-orange-600 text-white shadow-sm whitespace-nowrap cursor-pointer transition-colors focus:ring-2 focus:ring-orange-500 focus:outline-none border-none py-2 px-4 font-semibold flex items-center gap-2 disabled:opacity-75">
                    <svg wire:loading wire:target="resetFilters" class="animate-spin h-4 w-4 text-white" fill="none"
                        viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor"
                            d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                        </path>
                    </svg>
                    <span wire:loading.remove wire:target="resetFilters">Reset</span>
                    <span wire:loading wire:target="resetFilters">Resetting...</span>
                </x-button.primary>
            </div>
        @endif

    </div>
</div>
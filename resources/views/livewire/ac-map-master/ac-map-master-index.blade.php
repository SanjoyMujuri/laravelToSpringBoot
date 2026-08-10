<div class="space-y-6">

    {{-- Page Header --}}
    <div
        class="bg-white dark:bg-gray-800 shadow-md rounded-2xl p-5 border border-amber-100 dark:border-gray-700 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-gray-100 flex items-center gap-2">
                <svg class="w-7 h-7 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                    xmlns="http://www.w3.org/2000/svg">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                </svg>
                Assembly Constituency (AC) LGD Mapping Master
            </h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                Map LGD District, Subdivision, Block, Gram Panchayat, Municipality, and Ward to Assembly Constituencies.
            </p>
        </div>
    </div>

    {{-- FilterLgdMaster Section --}}
    <div class="space-y-2">
        <div class="flex items-center justify-between">
            <h2 class="text-base font-semibold text-gray-700 dark:text-gray-300 flex items-center gap-2">
                <svg class="w-5 h-5 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z">
                    </path>
                </svg>
                Select LGD Location Boundary
            </h2>
        </div>
        <livewire:filter-lgd-master-a-c :button_show="1" />
    </div>

    {{-- AC Selection & Save Action Card --}}
    <div
        class="bg-white dark:bg-gray-800 shadow-md rounded-xl p-5 border border-amber-200 dark:border-gray-700 space-y-4">
        <h2 class="text-lg font-semibold text-gray-800 dark:text-gray-200 flex items-center gap-2">
            <svg class="w-5 h-5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6">
                </path>
            </svg>
            Map to Assembly Constituency
        </h2>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
            {{-- Selected Boundary Summary --}}
            <div
                class="md:col-span-1 bg-amber-50 dark:bg-gray-700/50 p-3 rounded-lg border border-amber-100 dark:border-gray-600 text-sm space-y-1">
                <span class="font-semibold text-amber-800 dark:text-amber-300 block">Selected Boundary Context:</span>
                <div class="text-gray-700 dark:text-gray-300 space-y-1 text-xs">
                    <div><strong>District:</strong> <span
                            class="font-semibold text-amber-900 dark:text-amber-200">{{ $this->selectedDistrictName ?? 'Not Selected' }}</span>
                    </div>
                    <div><strong>Area Type:</strong> <span
                            class="font-semibold text-amber-900 dark:text-amber-200">{{ $rural_urban == 1 ? 'Urban' : ($rural_urban == 2 ? 'Rural' : 'Not Selected') }}</span>
                    </div>
                </div>
            </div>

            {{-- Assembly Constituency Searchable Dropdown --}}
            <div class="md:col-span-1" x-data="{
                open: false,
                search: '',
                selected: @entangle('selected_ac_id').live,
                assemblies: {{ Js::from($assemblies) }},
                get selectedText() {
                    if (!this.selected) return '-- Select Assembly Constituency --';
                    let item = this.assemblies.find(a => String(a.id) === String(this.selected));
                    return item ? (item.id + ' - ' + item.text) : '-- Select Assembly Constituency --';
                },
                get filteredAssemblies() {
                    if (!this.search.trim()) return this.assemblies;
                    let q = this.search.toLowerCase();
                    return this.assemblies.filter(a =>
                        String(a.id).toLowerCase().includes(q) ||
                        String(a.text).toLowerCase().includes(q)
                    );
                },
                selectItem(id) {
                    this.selected = id;
                    this.open = false;
                    this.search = '';
                }
            }">
                <label class="font-semibold mb-1 block text-sm text-gray-700 dark:text-gray-200">
                    Assembly Constituency <span class="text-red-600 font-bold">*</span>
                </label>

                <div class="relative">
                    {{-- Trigger Button --}}
                    <button type="button" @click="open = !open"
                        class="w-full bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 hover:border-amber-500 focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 text-left px-3 py-2 rounded-lg text-sm flex items-center justify-between shadow-sm cursor-pointer transition-colors">
                        <span x-text="selectedText"
                            class="truncate font-medium text-gray-800 dark:text-gray-100"></span>
                        <div class="flex items-center gap-1 shrink-0 ml-2">
                            <svg wire:loading wire:target="selected_ac_id"
                                class="animate-spin h-4 w-4 text-amber-600 dark:text-amber-400"
                                xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                    stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor"
                                    d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                                </path>
                            </svg>
                            <svg wire:loading.remove wire:target="selected_ac_id"
                                class="w-4 h-4 text-gray-400 shrink-0 transition-transform"
                                :class="{ 'rotate-180': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M19 9l-7 7-7-7"></path>
                            </svg>
                        </div>
                    </button>

                    {{-- Dropdown Menu --}}
                    <div x-show="open" @click.outside="open = false" x-transition style="display: none;"
                        class="absolute z-50 mt-1 w-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg shadow-xl max-h-60 overflow-y-auto text-sm text-gray-800 dark:text-gray-200">

                        <div
                            class="p-2 sticky top-0 bg-white dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700 z-10">
                            <div class="relative">
                                <input type="text" x-model="search" x-ref="searchInput"
                                    x-init="$watch('open', value => { if(value) $nextTick(() => $refs.searchInput.focus()); })"
                                    class="w-full pl-8 pr-3 py-1.5 text-xs border border-gray-300 dark:border-gray-600 rounded-md dark:bg-gray-700 dark:text-white focus:outline-none focus:ring-2 focus:ring-amber-500"
                                    placeholder="Search by AC name or ID...">
                                <svg class="w-3.5 h-3.5 text-gray-400 absolute left-2.5 top-2.5" fill="none"
                                    stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                                </svg>
                            </div>
                        </div>

                        <div class="py-1">
                            <template x-for="item in filteredAssemblies" :key="item.id">
                                <div @click="selectItem(item.id)"
                                    class="px-3 py-2 cursor-pointer hover:bg-amber-50 dark:hover:bg-gray-700 flex items-center justify-between transition-colors border-b border-gray-50 dark:border-gray-700/50 last:border-0"
                                    :class="{ 'bg-amber-100/60 dark:bg-amber-900/40 font-bold text-amber-900 dark:text-amber-200': String(selected) === String(item.id) }">
                                    <span x-text="item.id + ' - ' + item.text"></span>
                                    <svg x-show="String(selected) === String(item.id)" class="w-4 h-4 text-amber-600"
                                        fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M5 13l4 4L19 7"></path>
                                    </svg>
                                </div>
                            </template>

                            <div x-show="filteredAssemblies.length === 0"
                                class="px-3 py-4 text-center text-xs text-gray-500 dark:text-gray-400">
                                No Assembly Constituency found
                            </div>
                        </div>
                    </div>
                </div>
                @error('selected_ac_id') <span
                class="text-xs text-red-500 font-semibold block mt-1">{{ $message }}</span> @enderror
            </div>

            {{-- Save Mapping Button --}}
            <div class="md:col-span-1 flex gap-2">
                <x-button.primary wire:click="saveMapping" wire:loading.attr="disabled"
                    class="w-full bg-amber-600 hover:bg-amber-700 text-white shadow-md cursor-pointer transition-colors border-none py-2.5 flex items-center justify-center gap-2 font-semibold disabled:opacity-75">
                    <svg wire:loading wire:target="saveMapping" class="animate-spin h-5 w-5 text-white"
                        xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4">
                        </circle>
                        <path class="opacity-75" fill="currentColor"
                            d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                        </path>
                    </svg>
                    <svg wire:loading.remove wire:target="saveMapping" class="w-5 h-5" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                    </svg>
                    <span wire:loading.remove wire:target="saveMapping">Save AC Mapping</span>
                    <span wire:loading wire:target="saveMapping">Saving...</span>
                </x-button.primary>
            </div>
        </div>
    </div>

    {{-- Mappings Data Table --}}
    <div
        class="relative bg-white dark:bg-gray-800 shadow-lg rounded-xl p-5 border border-gray-200 dark:border-gray-700 space-y-4">
        {{-- Spinner Loader Overlay for Table --}}
        <div wire:loading.flex
            class="absolute inset-0 bg-white/70 dark:bg-gray-800/70 backdrop-blur-xs flex flex-col items-center justify-center z-30 rounded-xl transition-all"
            style="display: none;">
            <div
                class="flex items-center gap-3 bg-white dark:bg-gray-700 px-5 py-3 rounded-full shadow-lg border border-amber-200 dark:border-gray-600">
                <svg class="animate-spin h-6 w-6 text-amber-600 dark:text-amber-400" xmlns="http://www.w3.org/2000/svg"
                    fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor"
                        d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                    </path>
                </svg>
                <span class="text-sm font-semibold text-gray-700 dark:text-gray-200">Loading mappings...</span>
            </div>
        </div>
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <h2 class="text-lg font-bold text-gray-800 dark:text-gray-200">
                Mapped AC Records
            </h2>

            <div class="flex flex-wrap items-center gap-3">
                {{-- AC Filter --}}
                <div class="w-64">
                    <select wire:model.live="filter_ac_id"
                        class="w-full text-xs font-medium rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white focus:ring-amber-500 focus:border-amber-500">
                        <option value="">-- All Assembly Constituencies --</option>
                        @foreach ($assemblies as $ac)
                            <option value="{{ $ac['id'] }}">{{ $ac['id'] }} - {{ $ac['text'] }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Search Box --}}
                <div class="relative w-64">
                    <input type="text" wire:model.live.debounce.300ms="search"
                        placeholder="Search District, Block, GP..."
                        class="w-full text-xs rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white pl-8 pr-3 py-2 focus:ring-amber-500 focus:border-amber-500" />
                    <svg class="w-4 h-4 text-gray-400 absolute left-2.5 top-2.5" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                </div>

                {{-- Per Page --}}
                <div>
                    <select wire:model.live="perPage"
                        class="text-xs rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white py-2 focus:ring-amber-500 focus:border-amber-500">
                        <option value="10">10 / page</option>
                        <option value="15">15 / page</option>
                        <option value="25">25 / page</option>
                        <option value="50">50 / page</option>
                    </select>
                </div>
            </div>
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
            <table class="w-full text-sm text-left text-gray-600 dark:text-gray-300">
                <thead
                    class="text-xs uppercase bg-amber-50 dark:bg-gray-700 text-amber-900 dark:text-amber-200 font-bold border-b border-gray-200 dark:border-gray-600">
                    <tr>
                        <th class="px-4 py-3">Sl. No.</th>
                        <th class="px-4 py-3">District</th>
                        <th class="px-4 py-3">Area Type</th>
                        <th class="px-4 py-3">Subdivision / Block</th>
                        <th class="px-4 py-3">GP / Muni / Ward</th>
                        <th class="px-4 py-3">Assembly Constituency </th>
                        <th class="px-4 py-3 text-center">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @forelse ($mappings as $index => $row)
                        <tr class="hover:bg-amber-50/50 dark:hover:bg-gray-700/50 transition-colors">
                            <td class="px-4 py-3 font-semibold text-gray-900 dark:text-white">
                                {{ $mappings->firstItem() + $index }}
                            </td>
                            <td class="px-4 py-3">
                                {{ $row->district->name ?? '—' }}
                            </td>
                            <td class="px-4 py-3">
                                @if($row->rural_urban == 2)
                                    <span
                                        class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800 dark:bg-emerald-900/60 dark:text-emerald-300">
                                        Rural
                                    </span>
                                @elseif($row->rural_urban == 1)
                                    <span
                                        class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-100 text-indigo-800 dark:bg-indigo-900/60 dark:text-indigo-300">
                                        Urban
                                    </span>
                                @else
                                    <span class="text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if($row->rural_urban == 2)
                                    <span class="font-medium">Block:</span> {{ $row->block->name ?? '—' }}
                                @elseif($row->rural_urban == 1)
                                    <div><span class="font-medium">Subdiv:</span> {{ $row->subdivision->name ?? '—' }}</div>
                                    <div><span class="font-medium">Muni:</span> {{ $row->municipality->name ?? '—' }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if($row->rural_urban == 2)
                                    {{ $row->panchayat->name ?? 'All GPs in Block' }}
                                @elseif($row->rural_urban == 1)
                                    {{ $row->ward->name ?? 'All Wards in Muni' }}
                                @endif
                            </td>
                            <td class="px-4 py-3 font-semibold text-amber-700 dark:text-amber-400">
                                <span
                                    class="bg-amber-100 dark:bg-amber-900/50 px-2.5 py-1 rounded-md text-amber-900 dark:text-amber-200">
                                    {{ $row->ac_id }} - {{ $assembliesMap[$row->ac_id] ?? 'Assembly #' . $row->ac_id }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <div class="flex items-center justify-center gap-2">
                                    <button wire:click="openEditModal({{ $row->id }})"
                                        class="text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-300 font-semibold text-xs flex items-center gap-1 cursor-pointer">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z">
                                            </path>
                                        </svg>
                                        Edit
                                    </button>
                                    <button wire:click="deleteMapping({{ $row->id }})"
                                        wire:confirm="Are you sure you want to delete this AC mapping?"
                                        class="text-red-600 hover:text-red-800 dark:text-red-400 dark:hover:text-red-300 font-semibold text-xs flex items-center gap-1 cursor-pointer">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16">
                                            </path>
                                        </svg>
                                        Delete
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">
                                No AC mapping records found matching your selection. Select LGD filters above and map to an
                                Assembly Constituency.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div class="pt-2">
            {{ $mappings->links() }}
        </div>
    </div>

    {{-- Edit Modal --}}
    @if ($showEditModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div
                class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl max-w-md w-full p-6 space-y-4 border border-gray-200 dark:border-gray-700">
                <div class="flex items-center justify-between border-b border-gray-200 dark:border-gray-700 pb-3">
                    <h3 class="text-lg font-bold text-gray-800 dark:text-gray-200">
                        Update Assembly Constituency
                    </h3>
                    <button wire:click="$set('showEditModal', false)"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 cursor-pointer text-xl">
                        &times;
                    </button>
                </div>

                <div x-data="{
                            open: false,
                            search: '',
                            selected: @entangle('edit_ac_id').live,
                            assemblies: {{ Js::from($assemblies) }},
                            get selectedText() {
                                if (!this.selected) return '-- Select Assembly Constituency --';
                                let item = this.assemblies.find(a => String(a.id) === String(this.selected));
                                return item ? (item.id + ' - ' + item.text) : '-- Select Assembly Constituency --';
                            },
                            get filteredAssemblies() {
                                if (!this.search.trim()) return this.assemblies;
                                let q = this.search.toLowerCase();
                                return this.assemblies.filter(a =>
                                    String(a.id).toLowerCase().includes(q) ||
                                    String(a.text).toLowerCase().includes(q)
                                );
                            },
                            selectItem(id) {
                                this.selected = id;
                                this.open = false;
                                this.search = '';
                            }
                        }">
                    <label class="font-semibold mb-1 block text-sm text-gray-700 dark:text-gray-200">
                        Assembly Constituency <span class="text-red-600 font-bold">*</span>
                    </label>

                    <div class="relative">
                        <button type="button" @click="open = !open"
                            class="w-full bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 hover:border-amber-500 focus:border-amber-500 text-left px-3 py-2 rounded-lg text-sm flex items-center justify-between shadow-sm cursor-pointer transition-colors">
                            <span x-text="selectedText"
                                class="truncate font-medium text-gray-800 dark:text-gray-100"></span>
                            <svg class="w-4 h-4 text-gray-400 shrink-0 ml-2 transition-transform"
                                :class="{ 'rotate-180': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7">
                                </path>
                            </svg>
                        </button>

                        <div x-show="open" @click.outside="open = false" x-transition style="display: none;"
                            class="absolute z-50 mt-1 w-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg shadow-xl max-h-52 overflow-y-auto text-sm text-gray-800 dark:text-gray-200">

                            <div
                                class="p-2 sticky top-0 bg-white dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700 z-10">
                                <div class="relative">
                                    <input type="text" x-model="search" x-ref="modalSearchInput"
                                        x-init="$watch('open', value => { if(value) $nextTick(() => $refs.modalSearchInput.focus()); })"
                                        class="w-full pl-8 pr-3 py-1.5 text-xs border border-gray-300 dark:border-gray-600 rounded-md dark:bg-gray-700 dark:text-white focus:outline-none focus:ring-2 focus:ring-amber-500"
                                        placeholder="Search by AC name or ID...">
                                    <svg class="w-3.5 h-3.5 text-gray-400 absolute left-2.5 top-2.5" fill="none"
                                        stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                                    </svg>
                                </div>
                            </div>

                            <div class="py-1">
                                <template x-for="item in filteredAssemblies" :key="item.id">
                                    <div @click="selectItem(item.id)"
                                        class="px-3 py-2 cursor-pointer hover:bg-amber-50 dark:hover:bg-gray-700 flex items-center justify-between transition-colors border-b border-gray-50 dark:border-gray-700/50 last:border-0"
                                        :class="{ 'bg-amber-100/60 dark:bg-amber-900/40 font-bold text-amber-900 dark:text-amber-200': String(selected) === String(item.id) }">
                                        <span x-text="item.id + ' - ' + item.text"></span>
                                        <svg x-show="String(selected) === String(item.id)" class="w-4 h-4 text-amber-600"
                                            fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M5 13l4 4L19 7"></path>
                                        </svg>
                                    </div>
                                </template>

                                <div x-show="filteredAssemblies.length === 0"
                                    class="px-3 py-4 text-center text-xs text-gray-500 dark:text-gray-400">
                                    No Assembly Constituency found
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end gap-3 pt-3 border-t border-gray-200 dark:border-gray-700">
                    <button wire:click="$set('showEditModal', false)"
                        class="px-4 py-2 text-sm font-semibold text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg cursor-pointer transition-colors">
                        Cancel
                    </button>
                    <button wire:click="updateMapping"
                        class="px-4 py-2 text-sm font-semibold bg-amber-600 hover:bg-amber-700 text-white rounded-lg cursor-pointer transition-colors shadow-md">
                        Update Mapping
                    </button>
                </div>
            </div>
        </div>
    @endif

</div>
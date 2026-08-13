@props([
    'title' => 'Edit Permissions',
    'badgeLabel' => 'Matrix',
    'entityLabel' => 'Name',
    'entityName' => '',
    'permissions' => [],
    'saveAction' => 'updateRolePermission',
    'footerNote' => 'Permissions assigned here apply to the selected entity.'
])

<div 
    x-data="{ 
        search: '',
        activeTab: 'all',
        filterState: 'all',
        
        getCategory(name) {
            const lower = name.toLowerCase();
            if (lower.includes('mis') || lower.includes('report') || lower.includes('listing')) return 'mis';
            if (lower.includes('verify') || lower.includes('approve') || lower.includes('reject') || lower.includes('revert') || lower.includes('lot') || lower.includes('process')) return 'process';
            if (lower.includes('form') || lower.includes('draft') || lower.includes('submitted') || lower.includes('enquiry') || lower.includes('held-up') || lower.includes('lb-')) return 'form';
            if (lower.includes('user') || lower.includes('office') || lower.includes('role') || lower.includes('permission') || lower.includes('sql') || lower.includes('ac-map') || lower.includes('aadhaar')) return 'admin';
            return 'other';
        },

        isMatch(id, name) {
            const idStr = String(id);
            const isSel = ($wire.selectedPermissions || []).map(String).includes(idStr);
            if (this.filterState === 'selected' && !isSel) return false;
            if (this.filterState === 'unselected' && isSel) return false;

            const cat = this.getCategory(name);
            if (this.activeTab !== 'all' && cat !== this.activeTab) return false;

            if (this.search.trim() && !name.toLowerCase().includes(this.search.toLowerCase().trim())) return false;

            return true;
        },

        get visibleIds() {
            const perms = @js($permissions);
            return Object.keys(perms).filter(id => this.isMatch(id, perms[id]));
        },

        selectAllVisible() {
            let selectedSet = new Set(($wire.selectedPermissions || []).map(String));
            this.visibleIds.forEach(id => selectedSet.add(String(id)));
            $wire.selectedPermissions = Array.from(selectedSet).map(Number);
        },

        deselectAllVisible() {
            let visibleSet = new Set(this.visibleIds.map(String));
            $wire.selectedPermissions = ($wire.selectedPermissions || []).filter(id => !visibleSet.has(String(id))).map(Number);
        }
    }"
    x-cloak
    class="fixed inset-0 bg-slate-950/70 backdrop-blur-md flex items-center justify-center z-50 p-3 sm:p-6 transition-all duration-300"
>
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-5xl max-h-[94vh] flex flex-col overflow-hidden border border-orange-200/80">
        
        {{-- Header --}}
        <div class="bg-gradient-to-r from-[#993d00] via-[#d95d00] to-[#f5a623] px-6 py-4 text-white flex items-center justify-between shadow-lg relative shrink-0">
            <div class="flex items-center space-x-3.5">
                <div class="p-2.5 bg-white/20 backdrop-blur-md rounded-2xl ring-1 ring-white/30 shadow-inner">
                    <svg class="w-6 h-6 text-yellow-200" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                </div>
                <div>
                    <div class="flex items-center space-x-2">
                        <h2 class="text-lg font-black text-white tracking-wide">{{ $title }}</h2>
                        <span class="px-2.5 py-0.5 text-[11px] font-extrabold bg-yellow-300/30 text-yellow-100 rounded-full border border-yellow-300/40 uppercase tracking-wider">{{ $badgeLabel }}</span>
                    </div>
                    <p class="text-xs text-orange-100 font-medium mt-0.5">{{ $entityLabel }}: <span class="text-yellow-200 font-extrabold underline decoration-yellow-300 decoration-2 underline-offset-2">{{ $entityName }}</span></p>
                </div>
            </div>

            {{-- Close Button --}}
            <button type="button" wire:click="close" class="text-white/80 hover:text-white p-2 rounded-full hover:bg-white/20 transition-all focus:outline-none">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        {{-- Category Filter Tabs --}}
        <div class="bg-orange-900/5 px-6 pt-3 pb-1 border-b border-orange-100/90 flex items-center space-x-1 overflow-x-auto scrollbar-none shrink-0">
            <button 
                type="button" 
                @click="activeTab = 'all'" 
                class="px-3.5 py-2 text-xs font-bold rounded-xl transition-all whitespace-nowrap flex items-center space-x-1.5"
                :class="activeTab === 'all' ? 'bg-gradient-to-r from-[#b34700] to-[#e06b00] text-white shadow-md shadow-orange-500/20' : 'text-slate-600 hover:bg-orange-100/60 hover:text-orange-900'"
            >
                <span>⚡ All Permissions</span>
                <span class="px-1.5 py-0.5 text-[10px] rounded-full" :class="activeTab === 'all' ? 'bg-white/25 text-white' : 'bg-slate-200 text-slate-700'">{{ count($permissions) }}</span>
            </button>

            <button 
                type="button" 
                @click="activeTab = 'mis'" 
                class="px-3.5 py-2 text-xs font-bold rounded-xl transition-all whitespace-nowrap flex items-center space-x-1.5"
                :class="activeTab === 'mis' ? 'bg-gradient-to-r from-[#b34700] to-[#e06b00] text-white shadow-md shadow-orange-500/20' : 'text-slate-600 hover:bg-orange-100/60 hover:text-orange-900'"
            >
                <span>📊 MIS Reports</span>
            </button>

            <button 
                type="button" 
                @click="activeTab = 'process'" 
                class="px-3.5 py-2 text-xs font-bold rounded-xl transition-all whitespace-nowrap flex items-center space-x-1.5"
                :class="activeTab === 'process' ? 'bg-gradient-to-r from-[#b34700] to-[#e06b00] text-white shadow-md shadow-orange-500/20' : 'text-slate-600 hover:bg-orange-100/60 hover:text-orange-900'"
            >
                <span>⚙️ Application Process</span>
            </button>

            <button 
                type="button" 
                @click="activeTab = 'form'" 
                class="px-3.5 py-2 text-xs font-bold rounded-xl transition-all whitespace-nowrap flex items-center space-x-1.5"
                :class="activeTab === 'form' ? 'bg-gradient-to-r from-[#b34700] to-[#e06b00] text-white shadow-md shadow-orange-500/20' : 'text-slate-600 hover:bg-orange-100/60 hover:text-orange-900'"
            >
                <span>📝 Form & Entries</span>
            </button>

            <button 
                type="button" 
                @click="activeTab = 'admin'" 
                class="px-3.5 py-2 text-xs font-bold rounded-xl transition-all whitespace-nowrap flex items-center space-x-1.5"
                :class="activeTab === 'admin' ? 'bg-gradient-to-r from-[#b34700] to-[#e06b00] text-white shadow-md shadow-orange-500/20' : 'text-slate-600 hover:bg-orange-100/60 hover:text-orange-900'"
            >
                <span>🔒 Admin & Duty</span>
            </button>
        </div>

        {{-- Secondary Toolbar --}}
        <div class="px-6 py-3 bg-gradient-to-r from-orange-50/80 via-amber-50/50 to-orange-50/80 border-b border-orange-100 flex flex-col sm:flex-row items-center justify-between gap-3 shrink-0">
            
            {{-- Instant Search --}}
            <div class="relative w-full sm:w-72">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-orange-500">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
                <input 
                    type="text" 
                    x-model="search" 
                    placeholder="Search permissions..." 
                    class="w-full pl-9 pr-8 py-1.5 text-xs bg-white border border-orange-200 rounded-xl shadow-xs focus:ring-2 focus:ring-orange-500 focus:border-orange-500 transition-all outline-none text-slate-800 placeholder-slate-400 font-semibold"
                />
                <button x-show="search.length > 0" @click="search = ''" type="button" class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-slate-400 hover:text-slate-600">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>

            {{-- Status Filter Pills & Quick Actions --}}
            <div class="flex items-center space-x-3 w-full sm:w-auto justify-between sm:justify-end">
                
                {{-- Status Pills --}}
                <div class="inline-flex p-0.5 bg-orange-100/70 rounded-xl border border-orange-200/80">
                    <button 
                        type="button" 
                        @click="filterState = 'all'" 
                        class="px-2.5 py-1 text-[11px] font-bold rounded-lg transition-all"
                        :class="filterState === 'all' ? 'bg-white text-orange-950 shadow-2xs' : 'text-slate-600 hover:text-orange-900'"
                    >
                        All
                    </button>
                    <button 
                        type="button" 
                        @click="filterState = 'selected'" 
                        class="px-2.5 py-1 text-[11px] font-bold rounded-lg transition-all"
                        :class="filterState === 'selected' ? 'bg-white text-orange-950 shadow-2xs' : 'text-slate-600 hover:text-orange-900'"
                    >
                        Active (<span x-text="($wire.selectedPermissions || []).length"></span>)
                    </button>
                    <button 
                        type="button" 
                        @click="filterState = 'unselected'" 
                        class="px-2.5 py-1 text-[11px] font-bold rounded-lg transition-all"
                        :class="filterState === 'unselected' ? 'bg-white text-orange-950 shadow-2xs' : 'text-slate-600 hover:text-orange-900'"
                    >
                        Inactive
                    </button>
                </div>

                {{-- Bulk Actions --}}
                <div class="flex items-center space-x-1.5">
                    <button 
                        type="button" 
                        @click="selectAllVisible()" 
                        class="px-2.5 py-1.5 text-[11px] font-bold text-orange-900 bg-white hover:bg-orange-100 border border-orange-300 rounded-xl shadow-2xs transition-all active:scale-95 flex items-center space-x-1"
                    >
                        <svg class="w-3.5 h-3.5 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                        <span>Select Visible</span>
                    </button>

                    <button 
                        type="button" 
                        @click="deselectAllVisible()" 
                        class="px-2.5 py-1.5 text-[11px] font-bold text-rose-700 bg-white hover:bg-rose-50 border border-rose-200 rounded-xl shadow-2xs transition-all active:scale-95 flex items-center space-x-1"
                    >
                        <svg class="w-3.5 h-3.5 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        <span>Clear</span>
                    </button>
                </div>

            </div>

        </div>

        {{-- Modal Body: Grid of Interactive Permission Cards with Toggle Switches --}}
        <div class="flex-1 overflow-y-auto p-6 bg-slate-50/60">
            <form wire:submit.prevent="{{ $saveAction }}" id="permission-modal-form" class="h-full">
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3.5">
                    @foreach($permissions as $id => $name)
                    @php
                        $idStr = (string)$id;
                    @endphp
                    <div 
                        x-show="isMatch('{{ $idStr }}', '{{ addslashes($name) }}')"
                        @click="
                            let arr = ($wire.selectedPermissions || []).map(Number);
                            if (arr.includes({{ $id }})) {
                                $wire.selectedPermissions = arr.filter(x => x !== {{ $id }});
                            } else {
                                arr.push({{ $id }});
                                $wire.selectedPermissions = arr;
                            }
                        "
                        class="relative flex items-center justify-between p-3.5 rounded-2xl border transition-all cursor-pointer select-none group"
                        :class="($wire.selectedPermissions || []).map(String).includes('{{ $idStr }}') 
                            ? 'bg-gradient-to-r from-orange-500/10 via-amber-500/10 to-orange-500/5 border-orange-400/90 shadow-sm ring-1 ring-orange-400/50' 
                            : 'bg-white border-slate-200/90 hover:border-orange-300 hover:bg-orange-50/30 hover:shadow-sm'"
                    >
                        <div class="flex flex-col min-w-0 mr-3">
                            <div class="flex items-center space-x-1.5 mb-1">
                                <span 
                                    class="px-1.5 py-0.5 text-[9px] font-extrabold uppercase rounded tracking-wider shrink-0"
                                    :class="getCategory('{{ addslashes($name) }}') === 'mis' ? 'bg-purple-100 text-purple-700' :
                                            getCategory('{{ addslashes($name) }}') === 'process' ? 'bg-blue-100 text-blue-700' :
                                            getCategory('{{ addslashes($name) }}') === 'form' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800'"
                                    x-text="getCategory('{{ addslashes($name) }}')"
                                ></span>
                            </div>
                            <span 
                                class="text-xs font-bold leading-snug truncate"
                                :class="($wire.selectedPermissions || []).map(String).includes('{{ $idStr }}') ? 'text-orange-950 font-black' : 'text-slate-700 group-hover:text-orange-900'"
                                title="{{ $name }}"
                            >
                                {{ $name }}
                            </span>
                        </div>

                        {{-- Custom iOS-Style Toggle Switch --}}
                        <div class="relative shrink-0">
                            <div 
                                class="w-10 h-6 rounded-full transition-colors duration-200 ease-in-out flex items-center p-0.5 shadow-inner"
                                :class="($wire.selectedPermissions || []).map(String).includes('{{ $idStr }}') ? 'bg-gradient-to-r from-[#b34700] to-[#e06b00]' : 'bg-slate-300'"
                            >
                                <div 
                                    class="w-5 h-5 bg-white rounded-full shadow-md transform transition-transform duration-200 ease-in-out flex items-center justify-center text-[10px] font-black"
                                    :class="($wire.selectedPermissions || []).map(String).includes('{{ $idStr }}') ? 'translate-x-4 text-orange-600' : 'translate-x-0 text-slate-400'"
                                >
                                    <span x-show="($wire.selectedPermissions || []).map(String).includes('{{ $idStr }}')">✓</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>

                {{-- Empty Results State --}}
                <div x-show="visibleIds.length === 0" class="py-16 text-center">
                    <div class="w-14 h-14 rounded-2xl bg-orange-100 text-orange-600 mx-auto flex items-center justify-center mb-3 shadow-inner">
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <h3 class="text-sm font-bold text-slate-800">No permissions found</h3>
                    <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto">No permissions match the current tab filter or search query.</p>
                    <div class="mt-4 flex items-center justify-center space-x-2">
                        <button type="button" @click="search = ''; activeTab = 'all'; filterState = 'all'" class="px-4 py-1.5 text-xs font-bold text-orange-800 bg-orange-100 hover:bg-orange-200 rounded-xl transition-colors">
                            Reset All Filters
                        </button>
                    </div>
                </div>
            </form>
        </div>

        {{-- Footer --}}
        <div class="px-6 py-4 bg-white border-t border-slate-100 flex items-center justify-between shrink-0 shadow-xl">
            <div class="hidden sm:flex items-center text-xs text-slate-500 font-medium space-x-2">
                <div class="w-2 h-2 rounded-full bg-emerald-500 animate-ping"></div>
                <span class="text-slate-600 font-semibold">{{ $footerNote }}</span>
            </div>
            <div class="flex items-center space-x-3 w-full sm:w-auto justify-end">
                <button 
                    type="button" 
                    wire:click="close"
                    class="px-5 py-2.5 text-xs font-bold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl transition-all active:scale-95"
                >
                    Cancel
                </button>
                <button 
                    type="button"
                    wire:click="{{ $saveAction }}"
                    class="px-7 py-2.5 text-xs font-black tracking-wide text-white bg-gradient-to-r from-[#b34700] via-[#e06b00] to-[#f5a623] hover:from-[#993d00] hover:to-[#d95d00] rounded-xl shadow-lg shadow-orange-500/30 transition-all transform active:scale-95 flex items-center space-x-2"
                >
                    <svg class="w-4 h-4 text-yellow-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                    </svg>
                    <span>Save Permissions</span>
                </button>
            </div>
        </div>

    </div>
</div>

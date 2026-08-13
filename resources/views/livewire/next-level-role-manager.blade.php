<div class="py-6 px-4 sm:px-6 lg:px-8 bg-slate-50 min-h-screen">
    {{-- Header Banner --}}
    <div class="mb-6 bg-gradient-to-r from-blue-700 via-indigo-700 to-purple-800 rounded-2xl p-6 text-white shadow-xl">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight flex items-center gap-3">
                    <svg class="w-8 h-8 text-blue-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    Next Level Role ID Manager
                </h1>
                <p class="mt-1 text-sm text-blue-100 font-medium">
                    Add & manage role status mappings saved directly to <code class="bg-blue-950/40 text-blue-200 px-2 py-0.5 rounded border border-blue-400/30">ay_status_roles.txt</code>.
                </p>
            </div>
            <div class="flex items-center gap-3">
                <button type="button" wire:click="exportExcel" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-500 hover:bg-emerald-600 active:bg-emerald-700 text-white shadow-sm transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                    Export Excel
                </button>
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-emerald-500/20 border border-emerald-400/30 text-emerald-200 shadow-sm">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 mr-2 animate-pulse"></span>
                    Auto-Sync Active
                </span>
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-white/10 text-white border border-white/20">
                    Total: {{ count($roles) }} Roles
                </span>
            </div>
        </div>
    </div>

    {{-- Main Grid: Form + Table --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

        {{-- Add / Edit Form Card --}}
        <div class="lg:col-span-4">
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 sticky top-6">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-4">
                    <h2 class="text-base font-bold text-slate-800 flex items-center gap-2">
                        @if($editing_id !== null)
                            <svg class="w-5 h-5 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                            Edit Role ID ({{ $editing_id }})
                        @else
                            <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg>
                            Add Next Level Role ID
                        @endif
                    </h2>
                    @if($editing_id !== null)
                        <button type="button" wire:click="resetForm" class="text-xs text-slate-500 hover:text-slate-700 underline font-medium">Cancel Edit</button>
                    @endif
                </div>

                <form wire:submit.prevent="saveRole" class="space-y-4">
                    {{-- Role ID Input --}}
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">
                            Role ID <span class="text-rose-500">*</span>
                        </label>
                        <input type="number" wire:model.defer="role_id" placeholder="e.g. 35 or -105" 
                            class="w-full text-sm font-semibold rounded-lg border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 @error('role_id') border-rose-500 focus:border-rose-500 focus:ring-rose-500 @enderror">
                        @error('role_id')
                            <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Stage / Note Text Input --}}
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">
                            Stage / Category Note <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" wire:model.defer="stage_note" placeholder="Type stage or category note here..." 
                            class="w-full text-sm rounded-lg border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 @error('stage_note') border-rose-500 focus:border-rose-500 focus:ring-rose-500 @enderror">
                        @error('stage_note')
                            <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Status Description Input --}}
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">
                            Status / Description <span class="text-rose-500">*</span>
                        </label>
                        <textarea wire:model.defer="status_description" rows="3" placeholder="e.g. Revert Application / Family (Citizen Entry) - Supervisor" 
                            class="w-full text-sm rounded-lg border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 @error('status_description') border-rose-500 focus:border-rose-500 focus:ring-rose-500 @enderror"></textarea>
                        @error('status_description')
                            <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Submit Buttons --}}
                    <div class="pt-2 flex items-center gap-2">
                        <button type="submit" class="w-full inline-flex justify-center items-center px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 active:bg-indigo-800 text-white text-xs font-bold uppercase tracking-wider rounded-lg shadow transition duration-150">
                            @if($editing_id !== null)
                                Save Changes
                            @else
                                Add Role ID
                            @endif
                        </button>
                        <button type="button" wire:click="resetForm" class="px-3 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg transition">
                            Reset
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Table View Card --}}
        <div class="lg:col-span-8">
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                {{-- Search & Controls --}}
                <div class="p-4 bg-slate-50 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div class="relative flex-1">
                        <svg class="w-4 h-4 text-slate-400 absolute left-3 top-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                        <input type="text" wire:model.live="search" placeholder="Search by ID, Status Description, or Stage..." 
                            class="w-full pl-9 pr-4 py-1.5 text-sm rounded-lg border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                    <div>
                        <button type="button" wire:click="exportExcel" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 py-2 bg-emerald-600 hover:bg-emerald-700 active:bg-emerald-800 text-white text-xs font-bold rounded-lg shadow-sm transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                            Export Excel (.csv)
                        </button>
                    </div>
                </div>

                {{-- Styled ASCII Column Match Table --}}
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-100/80 text-xs font-bold uppercase tracking-wider text-slate-600">
                            <tr>
                                <th scope="col" class="py-3 px-4 w-24">ID</th>
                                <th scope="col" class="py-3 px-4">Status / Description</th>
                                <th scope="col" class="py-3 px-4">Stage / Note</th>
                                <th scope="col" class="py-3 px-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse($roles as $role)
                                <tr class="hover:bg-slate-50/80 transition-colors">
                                    {{-- Column 1: ID --}}
                                    <td class="py-3 px-4 font-mono font-bold text-slate-900 whitespace-nowrap">
                                        @if((int)$role['id'] < 0)
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-100 text-rose-800">
                                                {{ $role['id'] }}
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                                {{ $role['id'] }}
                                            </span>
                                        @endif
                                    </td>

                                    {{-- Column 2: Status / Description --}}
                                    <td class="py-3 px-4 font-medium text-slate-800">
                                        {{ $role['description'] }}
                                    </td>

                                    {{-- Column 3: Stage / Note --}}
                                    <td class="py-3 px-4 text-xs font-medium text-slate-600 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded bg-slate-100 text-slate-700 font-sans border border-slate-200">
                                            {{ $role['stage'] }}
                                        </span>
                                    </td>

                                    {{-- Column 4: Actions --}}
                                    <td class="py-3 px-4 text-right whitespace-nowrap">
                                        <button type="button" wire:click="editRole('{{ $role['id'] }}')" 
                                            class="inline-flex items-center px-2.5 py-1 text-xs font-semibold text-indigo-600 hover:text-indigo-800 bg-indigo-50 hover:bg-indigo-100 rounded transition mr-1">
                                            Edit
                                        </button>
                                        <button type="button" wire:click="deleteRole('{{ $role['id'] }}')" 
                                            wire:confirm="Are you sure you want to delete Role ID {{ $role['id'] }}?"
                                            class="inline-flex items-center px-2.5 py-1 text-xs font-semibold text-rose-600 hover:text-rose-800 bg-rose-50 hover:bg-rose-100 rounded transition">
                                            Delete
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-8 text-center text-slate-500 font-medium">
                                        No role IDs found matching search query.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Table Footer Summary --}}
                <div class="px-4 py-3 bg-slate-50 border-t border-slate-200 text-xs text-slate-500 flex justify-between items-center">
                    <span>Formatting layout: <strong class="font-mono text-slate-700">ID | Status / Description | Stage / Note</strong></span>
                    <span>Showing {{ count($roles) }} entries</span>
                </div>
            </div>
        </div>

    </div>
</div>

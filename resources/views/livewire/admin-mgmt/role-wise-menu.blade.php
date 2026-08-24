<div class="space-y-6" x-data="{ copySuccess: false }">
    <!-- Header Section -->
    <div class="bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 text-white rounded-2xl p-6 shadow-xl border border-indigo-900/40 relative overflow-hidden">
        <div class="absolute -right-10 -bottom-10 w-64 h-64 bg-indigo-500/10 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute -left-10 -top-10 w-64 h-64 bg-purple-500/10 rounded-full blur-3xl pointer-events-none"></div>

        <div class="relative z-10 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 text-xs font-semibold text-indigo-300 uppercase tracking-wider mb-2">
                    <a href="{{ route('role-permission-management') }}" class="hover:text-white transition flex items-center gap-1">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                        </svg>
                        Role Permissions
                    </a>
                    <span>/</span>
                    <span class="text-indigo-200">Role & User Menu Explorer</span>
                </div>
                <h1 class="text-2xl lg:text-3xl font-extrabold tracking-tight bg-gradient-to-r from-white via-indigo-100 to-indigo-300 bg-clip-text text-transparent">
                    Role & User Active Menu Explorer
                </h1>
                <p class="text-slate-300 text-sm mt-1 max-w-2xl">
                    Inspect currently active and available menus in tree format for any Role or specific User based strictly on granted permissions.
                </p>
            </div>

            <div class="flex items-center gap-3 self-start md:self-auto shrink-0">
                <a href="{{ route('role-permission-management') }}"
                   class="inline-flex items-center gap-2 px-4 py-2 bg-white/10 hover:bg-white/20 text-white rounded-xl text-sm font-medium backdrop-blur-sm transition border border-white/10 shadow-sm">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 15l-3-3m0 0l3-3m-3 3h8M3 12a9 9 0 1118 0 9 9 0 01-18 0z" />
                    </svg>
                    <span>Back to Roles</span>
                </a>
            </div>
        </div>

        <!-- Mode Switcher Tabs -->
        <div class="relative z-10 mt-6 flex flex-wrap gap-2 border-b border-indigo-800/40 pb-4">
            <button
                wire:click="setMode('role')"
                class="px-5 py-2.5 rounded-xl font-semibold text-sm transition-all duration-200 flex items-center gap-2.5 {{ $mode === 'role' ? 'bg-gradient-to-r from-indigo-600 to-purple-600 text-white shadow-lg shadow-indigo-500/25 ring-2 ring-indigo-400/40' : 'bg-slate-800/80 text-slate-300 hover:bg-slate-800 hover:text-white border border-slate-700/60' }}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                </svg>
                <span>Role Wise Menu</span>
                @if($selectedRole)
                    <span class="px-2 py-0.5 text-xs bg-white/20 text-white rounded-full font-bold">{{ $selectedRole->name }}</span>
                @endif
            </button>

            <button
                wire:click="setMode('user')"
                class="px-5 py-2.5 rounded-xl font-semibold text-sm transition-all duration-200 flex items-center gap-2.5 {{ $mode === 'user' ? 'bg-gradient-to-r from-indigo-600 to-purple-600 text-white shadow-lg shadow-indigo-500/25 ring-2 ring-indigo-400/40' : 'bg-slate-800/80 text-slate-300 hover:bg-slate-800 hover:text-white border border-slate-700/60' }}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                </svg>
                <span>User Wise Menu</span>
                @if($selectedUser)
                    <span class="px-2 py-0.5 text-xs bg-white/20 text-white rounded-full font-bold">{{ $selectedUser->name }}</span>
                @endif
            </button>
        </div>
    </div>

    <!-- Selection & Filter Bar -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <!-- Selector Panel (Left) -->
        <div class="lg:col-span-5 space-y-4">
            @if ($mode === 'role')
                <!-- Role Selector -->
                <div class="bg-white dark:bg-gray-800 rounded-2xl p-5 shadow-sm border border-slate-200 dark:border-gray-700">
                    <div class="flex items-center justify-between mb-3">
                        <label class="text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-gray-300 flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 002-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                            </svg>
                            Select Role to Inspect
                        </label>
                        <span class="text-xs font-semibold px-2 py-0.5 bg-indigo-50 text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-300 rounded-full">
                            {{ count($roles) }} Roles Available
                        </span>
                    </div>

                    <!-- Search within roles -->
                    <div class="relative mb-3">
                        <input
                            type="text"
                            wire:model.live.debounce.250ms="roleSearch"
                            placeholder="Search roles..."
                            class="w-full text-xs pl-8 pr-3 py-2 bg-slate-50 dark:bg-gray-700 border border-slate-200 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:outline-none dark:text-white"
                        />
                        <svg class="w-4 h-4 text-slate-400 absolute left-2.5 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>

                    <!-- Role Options List -->
                    <div class="max-h-72 overflow-y-auto space-y-1.5 pr-1 divide-y divide-slate-100 dark:divide-gray-700/50">
                        @forelse($roles as $role)
                            @php
                                $isSelected = $selectedRoleId === $role->id;
                            @endphp
                            <button
                                type="button"
                                wire:click="selectRole({{ $role->id }})"
                                class="w-full text-left px-3.5 py-2.5 rounded-xl transition-all duration-150 flex items-center justify-between group {{ $isSelected ? 'bg-indigo-600 text-white font-semibold shadow-md shadow-indigo-500/20' : 'hover:bg-slate-50 dark:hover:bg-gray-700/60 text-slate-700 dark:text-gray-200' }}">
                                <div class="flex items-center gap-2.5 truncate">
                                    <div class="w-2 h-2 rounded-full {{ $isSelected ? 'bg-white ring-4 ring-white/30' : 'bg-slate-300 dark:bg-gray-500 group-hover:bg-indigo-500' }}"></div>
                                    <span class="truncate text-sm">{{ $role->name }}</span>
                                </div>
                                <div class="flex items-center gap-1.5 shrink-0 ml-2">
                                    <span class="text-[11px] px-2 py-0.5 rounded-full font-medium {{ $isSelected ? 'bg-white/20 text-white' : 'bg-slate-100 dark:bg-gray-700 text-slate-600 dark:text-gray-300' }}" title="Assigned Permissions">
                                        {{ $role->mapped_permissions_count ?? $role->permissions()->count() }} perms
                                    </span>
                                </div>
                            </button>
                        @empty
                            <div class="text-center py-6 text-slate-400 text-xs">
                                No roles found matching "{{ $roleSearch }}"
                            </div>
                        @endforelse
                    </div>
                </div>
            @else
                <!-- User Selector -->
                <div class="bg-white dark:bg-gray-800 rounded-2xl p-5 shadow-sm border border-slate-200 dark:border-gray-700">
                    <div class="flex items-center justify-between mb-3">
                        <label class="text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-gray-300 flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                            Search & Select User
                        </label>
                    </div>

                    <!-- Search Input -->
                    <div class="relative mb-3">
                        <input
                            type="text"
                            wire:model.live.debounce.300ms="userSearch"
                            placeholder="Type user name, email, mobile, or designation..."
                            class="w-full text-xs pl-8 pr-3 py-2 bg-slate-50 dark:bg-gray-700 border border-slate-200 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:outline-none dark:text-white"
                        />
                        <svg class="w-4 h-4 text-slate-400 absolute left-2.5 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>

                    <!-- User Options List -->
                    <div class="max-h-72 overflow-y-auto space-y-1.5 pr-1 divide-y divide-slate-100 dark:divide-gray-700/50">
                        @forelse($users as $user)
                            @php
                                $isSelected = $selectedUserId === $user->id;
                                $userRoles = $user->mappedRoles->pluck('name')->implode(', ');
                            @endphp
                            <button
                                type="button"
                                wire:click="selectUser({{ $user->id }})"
                                class="w-full text-left px-3.5 py-2.5 rounded-xl transition-all duration-150 group {{ $isSelected ? 'bg-indigo-600 text-white shadow-md shadow-indigo-500/20' : 'hover:bg-slate-50 dark:hover:bg-gray-700/60 text-slate-700 dark:text-gray-200' }}">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="truncate">
                                        <div class="font-semibold text-sm truncate {{ $isSelected ? 'text-white' : 'text-slate-900 dark:text-white' }}">
                                            {{ $user->name }}
                                        </div>
                                        <div class="text-xs truncate {{ $isSelected ? 'text-indigo-100' : 'text-slate-500 dark:text-gray-400' }}">
                                            {{ $user->email ?? $user->mobile_no ?? 'No email/phone' }}
                                            @if($user->designation)
                                                • {{ $user->designation }}
                                            @endif
                                        </div>
                                    </div>
                                    @if($userRoles)
                                        <span class="text-[10px] px-2 py-0.5 rounded-md shrink-0 font-medium {{ $isSelected ? 'bg-white/20 text-white' : 'bg-purple-100 dark:bg-purple-900/40 text-purple-700 dark:text-purple-300' }}">
                                            {{ Str::limit($userRoles, 18) }}
                                        </span>
                                    @endif
                                </div>
                            </button>
                        @empty
                            <div class="text-center py-6 text-slate-400 text-xs">
                                No active users found matching search criteria.
                            </div>
                        @endforelse
                    </div>
                </div>
            @endif

            <!-- Selected Entity Info Box -->
            <div class="bg-gradient-to-br from-indigo-50 via-white to-purple-50 dark:from-gray-800 dark:via-gray-800 dark:to-indigo-950/40 rounded-2xl p-5 border border-indigo-100 dark:border-gray-700 shadow-sm space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-indigo-700 dark:text-indigo-300">
                        {{ $mode === 'role' ? 'Selected Role Overview' : 'Selected User Overview' }}
                    </span>
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                </div>

                @if ($mode === 'role' && $selectedRole)
                    <div>
                        <h3 class="text-lg font-bold text-slate-900 dark:text-white">{{ $selectedRole->name }}</h3>
                        <p class="text-xs text-slate-500 dark:text-gray-400">Role ID: #{{ $selectedRole->id }} • Guard: {{ $selectedRole->guard_name ?? 'web' }}</p>
                    </div>

                    <!-- Role Assigned Permissions List -->
                    <div x-data="{ showPerms: false }">
                        <div class="flex items-center justify-between text-xs text-slate-600 dark:text-gray-300 mb-1.5">
                            <span class="font-semibold">Role Permissions ({{ count($grantedPermissions) }})</span>
                            @if(count($grantedPermissions) > 4)
                                <button @click="showPerms = !showPerms" type="button" class="text-indigo-600 dark:text-indigo-400 hover:underline text-[11px] font-semibold">
                                    <span x-text="showPerms ? 'Show Less' : 'View All (' + {{ count($grantedPermissions) }} + ')'"></span>
                                </button>
                            @endif
                        </div>

                        <div class="flex flex-wrap gap-1">
                            @forelse(array_slice($grantedPermissions, 0, 4) as $perm)
                                <span class="px-2 py-0.5 text-[11px] font-mono bg-indigo-100 text-indigo-800 dark:bg-indigo-900/50 dark:text-indigo-200 rounded-md border border-indigo-200 dark:border-indigo-800">
                                    {{ $perm }}
                                </span>
                            @empty
                                <span class="text-xs text-amber-600 dark:text-amber-400 italic">No permissions directly mapped to this role.</span>
                            @endforelse

                            <template x-if="showPerms">
                                <div class="flex flex-wrap gap-1 mt-1">
                                    @foreach(array_slice($grantedPermissions, 4) as $perm)
                                        <span class="px-2 py-0.5 text-[11px] font-mono bg-indigo-100 text-indigo-800 dark:bg-indigo-900/50 dark:text-indigo-200 rounded-md border border-indigo-200 dark:border-indigo-800">
                                            {{ $perm }}
                                        </span>
                                    @endforeach
                                </div>
                            </template>
                        </div>
                    </div>
                @elseif ($mode === 'user' && $selectedUser)
                    <div>
                        <h3 class="text-lg font-bold text-slate-900 dark:text-white">{{ $selectedUser->name }}</h3>
                        <p class="text-xs text-slate-500 dark:text-gray-400">
                            Email: {{ $selectedUser->email ?? 'N/A' }} • Mobile: {{ $selectedUser->mobile_no ?? 'N/A' }}
                        </p>
                    </div>

                    @if($userMappings->count())
                        <div class="space-y-1.5 pt-1">
                            <span class="text-xs font-semibold text-slate-600 dark:text-gray-300 block">Assigned Role & Office Mapping:</span>
                            <div class="space-y-1">
                                @foreach($userMappings as $mapping)
                                    <div class="p-2 rounded-lg bg-white dark:bg-gray-800 border border-slate-200 dark:border-gray-700 text-xs">
                                        <div class="flex items-center justify-between font-semibold text-slate-800 dark:text-gray-100">
                                            <span>Role: {{ $mapping->Role->name ?? 'N/A' }}</span>
                                            @if($mapping->Scheme)
                                                <span class="px-1.5 py-0.5 bg-indigo-50 text-indigo-700 dark:bg-indigo-900/50 dark:text-indigo-300 rounded text-[10px]">
                                                    {{ $mapping->Scheme->name ?? $mapping->Scheme->short_name }}
                                                </span>
                                            @endif
                                        </div>
                                        @if($mapping->Office)
                                            <div class="text-[11px] text-slate-500 dark:text-gray-400 mt-0.5">
                                                Office: {{ $mapping->Office->name ?? 'N/A' }}
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if($userSchemes->count() > 1)
                        <!-- Scheme Filter Selector for User -->
                        <div class="pt-1">
                            <label class="text-xs font-semibold text-slate-600 dark:text-gray-300 block mb-1">Filter by Mapped Scheme:</label>
                            <select
                                wire:model.live="selectedSchemeId"
                                class="w-full text-xs py-1.5 px-2.5 bg-white dark:bg-gray-700 border border-slate-200 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:outline-none dark:text-white">
                                <option value="">All User Schemes Combined</option>
                                @foreach($userSchemes as $sch)
                                    <option value="{{ $sch->id }}">{{ $sch->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <!-- User Active Direct Permissions -->
                    <div x-data="{ showUserPerms: false }">
                        <div class="flex items-center justify-between text-xs text-slate-600 dark:text-gray-300 mb-1.5">
                            <span class="font-semibold text-emerald-700 dark:text-emerald-300 flex items-center gap-1">
                                <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                User Active Permissions ({{ count($grantedPermissions) }})
                            </span>
                            @if(count($grantedPermissions) > 4)
                                <button @click="showUserPerms = !showUserPerms" type="button" class="text-indigo-600 dark:text-indigo-400 hover:underline text-[11px] font-semibold">
                                    <span x-text="showUserPerms ? 'Show Less' : 'View All (' + {{ count($grantedPermissions) }} + ')'"></span>
                                </button>
                            @endif
                        </div>

                        <div class="flex flex-wrap gap-1">
                            @forelse(array_slice($grantedPermissions, 0, 4) as $perm)
                                <span class="px-2 py-0.5 text-[11px] font-mono bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-200 rounded-md border border-emerald-200 dark:border-emerald-800">
                                    {{ $perm }}
                                </span>
                            @empty
                                <div class="p-2.5 rounded-lg bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-900/50 text-xs text-amber-800 dark:text-amber-200">
                                    <strong>Notice:</strong> No active direct permissions are currently assigned to this user in <code>model_has_permissions</code>. Menus requiring permissions will remain inactive for this user.
                                </div>
                            @endforelse

                            <template x-if="showUserPerms">
                                <div class="flex flex-wrap gap-1 mt-1">
                                    @foreach(array_slice($grantedPermissions, 4) as $perm)
                                        <span class="px-2 py-0.5 text-[11px] font-mono bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-200 rounded-md border border-emerald-200 dark:border-emerald-800">
                                            {{ $perm }}
                                        </span>
                                    @endforeach
                                </div>
                            </template>
                        </div>
                    </div>
                @else
                    <div class="text-xs text-slate-400 italic py-2">
                        Please select a {{ $mode }} from the list above to view menu permissions.
                    </div>
                @endif
            </div>
        </div>

        <!-- Metrics & Menu Explorer Main Area (Right) -->
        <div class="lg:col-span-7 space-y-4">
            <!-- Stats Counters -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <!-- Total Menus -->
                <div class="bg-white dark:bg-gray-800 p-4 rounded-2xl shadow-sm border border-slate-200 dark:border-gray-700 flex flex-col">
                    <span class="text-xs font-semibold text-slate-500 dark:text-gray-400 uppercase tracking-wide">Total Menus</span>
                    <span class="text-2xl font-black text-slate-900 dark:text-white mt-1">{{ $stats['total_system_menus'] }}</span>
                    <span class="text-[11px] text-slate-400 mt-auto">All system endpoints</span>
                </div>

                <!-- Active Menus -->
                <div class="bg-emerald-50/70 dark:bg-emerald-950/30 p-4 rounded-2xl shadow-sm border border-emerald-200/80 dark:border-emerald-800/50 flex flex-col">
                    <span class="text-xs font-semibold text-emerald-700 dark:text-emerald-300 uppercase tracking-wide flex items-center gap-1">
                        <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                        </svg>
                        Active Menus
                    </span>
                    <div class="flex items-baseline gap-2 mt-1">
                        <span class="text-2xl font-black text-emerald-700 dark:text-emerald-400">{{ $stats['total_active_menus'] }}</span>
                        <span class="text-xs font-bold text-emerald-600 bg-emerald-100 dark:bg-emerald-900 px-1.5 py-0.5 rounded">
                            {{ $stats['active_percentage'] }}%
                        </span>
                    </div>
                    <span class="text-[11px] text-emerald-600 dark:text-emerald-400 mt-auto">Accessible</span>
                </div>

                <!-- Denied Menus -->
                <div class="bg-rose-50/70 dark:bg-rose-950/30 p-4 rounded-2xl shadow-sm border border-rose-200/80 dark:border-rose-800/50 flex flex-col">
                    <span class="text-xs font-semibold text-rose-700 dark:text-rose-300 uppercase tracking-wide flex items-center gap-1">
                        <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" />
                        </svg>
                        Inactive
                    </span>
                    <span class="text-2xl font-black text-rose-700 dark:text-rose-400 mt-1">{{ $stats['total_inactive_menus'] }}</span>
                    <span class="text-[11px] text-rose-500 dark:text-rose-400 mt-auto">Restricted / Missing Perm</span>
                </div>

                <!-- Total Perms -->
                <div class="bg-indigo-50/70 dark:bg-indigo-950/30 p-4 rounded-2xl shadow-sm border border-indigo-200/80 dark:border-indigo-800/50 flex flex-col">
                    <span class="text-xs font-semibold text-indigo-700 dark:text-indigo-300 uppercase tracking-wide">
                        {{ $mode === 'user' ? 'Active Perms' : 'Role Perms' }}
                    </span>
                    <span class="text-2xl font-black text-indigo-700 dark:text-indigo-400 mt-1">{{ $stats['assigned_permissions_count'] }}</span>
                    <span class="text-[11px] text-indigo-500 dark:text-indigo-400 mt-auto">Granted keys</span>
                </div>
            </div>

            <!-- Main Menu Container -->
            <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-slate-200 dark:border-gray-700 overflow-hidden">
                <!-- Toolbar -->
                <div class="p-4 border-b border-slate-100 dark:border-gray-700 flex flex-wrap items-center justify-between gap-3 bg-slate-50/50 dark:bg-gray-800/50">
                    <!-- Search Input -->
                    <div class="relative flex-1 min-w-[220px]">
                        <input
                            type="text"
                            wire:model.live.debounce.250ms="menuSearch"
                            placeholder="Filter menus by name, route, permission..."
                            class="w-full text-xs pl-8 pr-3 py-2 bg-white dark:bg-gray-700 border border-slate-200 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:outline-none dark:text-white"
                        />
                        <svg class="w-4 h-4 text-slate-400 absolute left-2.5 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>

                    <div class="flex items-center gap-2 flex-wrap">
                        <!-- Show Active Only Toggle -->
                        <button
                            type="button"
                            wire:click="$toggle('showOnlyActive')"
                            class="px-3 py-1.5 rounded-lg text-xs font-semibold flex items-center gap-1.5 transition {{ $showOnlyActive ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/60 dark:text-emerald-200 border border-emerald-200 dark:border-emerald-800' : 'bg-slate-100 text-slate-700 dark:bg-gray-700 dark:text-gray-300 border border-slate-200 dark:border-gray-600' }}">
                            <span class="w-2 h-2 rounded-full {{ $showOnlyActive ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                            <span>{{ $showOnlyActive ? 'Active Only' : 'Show All' }}</span>
                        </button>

                        <!-- View Mode Switcher -->
                        <div class="inline-flex bg-slate-100 dark:bg-gray-700 p-0.5 rounded-lg border border-slate-200 dark:border-gray-600">
                            <button
                                wire:click="$set('viewMode', 'tree')"
                                class="px-2.5 py-1 text-xs font-semibold rounded-md transition flex items-center gap-1 {{ $viewMode === 'tree' ? 'bg-white dark:bg-gray-600 text-indigo-600 dark:text-white shadow-sm' : 'text-slate-500 dark:text-gray-300 hover:text-slate-900' }}"
                                title="Tree View">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h8m-8 6h16" />
                                </svg>
                                <span>Tree</span>
                            </button>
                            <button
                                wire:click="$set('viewMode', 'card')"
                                class="px-2.5 py-1 text-xs font-semibold rounded-md transition flex items-center gap-1 {{ $viewMode === 'card' ? 'bg-white dark:bg-gray-600 text-indigo-600 dark:text-white shadow-sm' : 'text-slate-500 dark:text-gray-300 hover:text-slate-900' }}"
                                title="Card Grid View">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                                </svg>
                                <span>Cards</span>
                            </button>
                            <button
                                wire:click="$set('viewMode', 'table')"
                                class="px-2.5 py-1 text-xs font-semibold rounded-md transition flex items-center gap-1 {{ $viewMode === 'table' ? 'bg-white dark:bg-gray-600 text-indigo-600 dark:text-white shadow-sm' : 'text-slate-500 dark:text-gray-300 hover:text-slate-900' }}"
                                title="Table View">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                </svg>
                                <span>Table</span>
                            </button>
                        </div>

                        <!-- Tree Expand/Collapse Buttons -->
                        @if($viewMode === 'tree')
                            <div class="flex items-center gap-1">
                                <button
                                    wire:click="expandAll"
                                    type="button"
                                    class="p-1.5 rounded-lg bg-slate-100 dark:bg-gray-700 hover:bg-slate-200 text-slate-600 dark:text-gray-300 transition text-xs font-medium"
                                    title="Expand All Nodes">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4" />
                                    </svg>
                                </button>
                                <button
                                    wire:click="collapseAll"
                                    type="button"
                                    class="p-1.5 rounded-lg bg-slate-100 dark:bg-gray-700 hover:bg-slate-200 text-slate-600 dark:text-gray-300 transition text-xs font-medium"
                                    title="Collapse All Nodes">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- View Content Container -->
                <div class="p-4 sm:p-6 max-h-[700px] overflow-y-auto">
                    @if (empty($menuTree))
                        <!-- Empty State -->
                        <div class="text-center py-16 px-4">
                            <div class="w-16 h-16 bg-slate-100 dark:bg-gray-700 text-slate-400 rounded-full flex items-center justify-center mx-auto mb-3">
                                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <h4 class="text-base font-bold text-slate-800 dark:text-white">No Active Menus Available</h4>
                            <p class="text-xs text-slate-500 dark:text-gray-400 max-w-sm mx-auto mt-1">
                                @if($showOnlyActive)
                                    No menus are accessible with the current assigned permissions. Try switching to "Show All" to inspect all menus and see missing permissions.
                                @else
                                    No menu items matched your filter query "{{ $menuSearch }}".
                                @endif
                            </p>
                            @if($showOnlyActive)
                                <button
                                    type="button"
                                    wire:click="$set('showOnlyActive', false)"
                                    class="mt-4 px-4 py-2 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-300 rounded-lg text-xs font-semibold transition">
                                    Show All System Menus (With Active / Inactive Status)
                                </button>
                            @endif
                        </div>
                    @elseif ($viewMode === 'tree')
                        <!-- TREE VIEW -->
                        <div class="space-y-3 font-sans">
                            @foreach ($menuTree as $node)
                                @if ($node['is_group'])
                                    @php
                                        $isExpanded = in_array($node['key'], $expandedGroups);
                                    @endphp
                                    <!-- Parent Group Node -->
                                    <div class="border border-slate-200 dark:border-gray-700 rounded-xl overflow-hidden shadow-sm transition-all duration-200 {{ $node['is_active'] ? 'bg-white dark:bg-gray-800' : 'bg-slate-50/50 dark:bg-gray-900/40 opacity-75' }}">
                                        <!-- Parent Header -->
                                        <div
                                            wire:click="toggleGroup('{{ $node['key'] }}')"
                                            class="px-4 py-3 cursor-pointer flex items-center justify-between select-none hover:bg-slate-50 dark:hover:bg-gray-700/50 transition">
                                            <div class="flex items-center gap-3">
                                                <!-- Toggle Chevron -->
                                                <svg class="w-4 h-4 text-slate-400 transition-transform duration-200 {{ $isExpanded ? 'rotate-90 text-indigo-600' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                                </svg>

                                                <!-- Group Icon -->
                                                <div class="w-7 h-7 rounded-lg {{ $node['is_active'] ? 'bg-indigo-100 text-indigo-700 dark:bg-indigo-900/60 dark:text-indigo-300' : 'bg-slate-200 text-slate-500 dark:bg-gray-700' }} flex items-center justify-center shrink-0">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z" />
                                                    </svg>
                                                </div>

                                                <!-- Label & Badges -->
                                                <div>
                                                    <div class="font-bold text-sm text-slate-900 dark:text-white flex items-center gap-2">
                                                        <span>{{ $node['label'] }}</span>
                                                        @if($node['is_active'])
                                                            <span class="px-2 py-0.5 text-[10px] font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-900/60 dark:text-emerald-200 rounded-full">
                                                                {{ $node['active_children_count'] }} Active
                                                            </span>
                                                        @else
                                                            <span class="px-2 py-0.5 text-[10px] font-bold bg-rose-100 text-rose-800 dark:bg-rose-900/60 dark:text-rose-200 rounded-full">
                                                                Inactive
                                                            </span>
                                                        @endif
                                                    </div>
                                                    @if($node['permission'])
                                                        <div class="text-[11px] text-slate-400 font-mono flex items-center gap-1 mt-0.5">
                                                            <span>perm check:</span>
                                                            <span class="text-indigo-600 dark:text-indigo-400 font-semibold">{{ $node['permission'] }}</span>
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>

                                            <div class="text-xs text-slate-400">
                                                <span>{{ count($node['children']) }} sub-items</span>
                                            </div>
                                        </div>

                                        <!-- Children Branch (Nested Tree) -->
                                        @if($isExpanded)
                                            <div class="px-4 pb-3 pt-1 border-t border-slate-100 dark:border-gray-700/50 bg-slate-50/40 dark:bg-gray-900/30">
                                                <div class="pl-6 space-y-2 relative before:content-[''] before:absolute before:left-3 before:top-2 before:bottom-3 before:w-0.5 before:bg-indigo-200 dark:before:bg-gray-700">
                                                    @foreach ($node['children'] as $child)
                                                        <div class="relative flex items-center justify-between p-2.5 rounded-lg border transition-all duration-150 {{ $child['is_active'] ? 'bg-white dark:bg-gray-800 border-slate-200 dark:border-gray-700 shadow-sm' : 'bg-slate-100/60 dark:bg-gray-800/40 border-slate-200 dark:border-gray-700/60 opacity-60' }} before:content-[''] before:absolute before:-left-3 before:top-1/2 before:w-3 before:h-0.5 before:bg-indigo-200 dark:before:bg-gray-700">
                                                            <div class="flex items-center gap-3">
                                                                <div class="w-6 h-6 rounded-md {{ $child['is_active'] ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-950/50 dark:text-emerald-400' : 'bg-rose-50 text-rose-500 dark:bg-rose-950/50' }} flex items-center justify-center shrink-0">
                                                                    @if($child['is_active'])
                                                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                                                        </svg>
                                                                    @else
                                                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
                                                                        </svg>
                                                                    @endif
                                                                </div>

                                                                <div>
                                                                    <div class="text-sm font-semibold text-slate-900 dark:text-white flex items-center gap-2">
                                                                        <span>{{ $child['label'] }}</span>
                                                                        @if($child['level_code'])
                                                                            <span class="px-1.5 py-0.2 text-[10px] font-bold bg-amber-100 text-amber-800 dark:bg-amber-900/60 dark:text-amber-200 rounded">
                                                                                L: {{ $child['level_code'] }}
                                                                            </span>
                                                                        @endif
                                                                    </div>
                                                                    <div class="flex items-center gap-2 text-[11px] text-slate-500 dark:text-gray-400 mt-0.5">
                                                                        @if($child['route'])
                                                                            <span class="font-mono text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-gray-700 px-1.5 py-0.5 rounded text-[10px]">
                                                                                route: {{ $child['route'] }}
                                                                            </span>
                                                                        @endif
                                                                        @if($child['permission'])
                                                                            <span class="font-mono text-indigo-600 dark:text-indigo-400 text-[10px]">
                                                                                perm: {{ $child['permission'] }}
                                                                            </span>
                                                                        @endif
                                                                    </div>
                                                                </div>
                                                            </div>

                                                            <div class="shrink-0 ml-2">
                                                                @if($child['is_active'])
                                                                    <span class="px-2 py-0.5 text-xs font-bold text-emerald-700 bg-emerald-100 dark:bg-emerald-900/50 dark:text-emerald-300 rounded-md">
                                                                        Active
                                                                    </span>
                                                                @else
                                                                    <span class="px-2 py-0.5 text-xs font-bold text-rose-700 bg-rose-100 dark:bg-rose-900/50 dark:text-rose-300 rounded-md" title="Missing required permission">
                                                                        Inactive
                                                                    </span>
                                                                @endif
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                @else
                                    <!-- Standalone Top-Level Menu Node -->
                                    <div class="flex items-center justify-between p-3.5 rounded-xl border {{ $node['is_active'] ? 'bg-white dark:bg-gray-800 border-slate-200 dark:border-gray-700 shadow-sm' : 'bg-slate-50/50 dark:bg-gray-900/40 border-slate-200 dark:border-gray-700 opacity-75' }}">
                                        <div class="flex items-center gap-3">
                                            <div class="w-7 h-7 rounded-lg {{ $node['is_active'] ? 'bg-indigo-100 text-indigo-700 dark:bg-indigo-900/60 dark:text-indigo-300' : 'bg-slate-200 text-slate-500' }} flex items-center justify-center shrink-0">
                                                @if($node['is_active'])
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                                    </svg>
                                                @else
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                                    </svg>
                                                @endif
                                            </div>

                                            <div>
                                                <div class="font-bold text-sm text-slate-900 dark:text-white flex items-center gap-2">
                                                    <span>{{ $node['label'] }}</span>
                                                    @if($node['level_code'])
                                                        <span class="px-1.5 py-0.2 text-[10px] font-bold bg-amber-100 text-amber-800 dark:bg-amber-900/60 dark:text-amber-200 rounded">
                                                            L: {{ $node['level_code'] }}
                                                        </span>
                                                    @endif
                                                </div>
                                                <div class="flex items-center gap-2 text-[11px] text-slate-500 dark:text-gray-400 mt-0.5">
                                                    @if($node['route'])
                                                        <span class="font-mono text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-gray-700 px-1.5 py-0.5 rounded text-[10px]">
                                                            route: {{ $node['route'] }}
                                                        </span>
                                                    @endif
                                                    @if($node['permission'])
                                                        <span class="font-mono text-indigo-600 dark:text-indigo-400 text-[10px]">
                                                            perm: {{ $node['permission'] }}
                                                        </span>
                                                    @else
                                                        <span class="text-slate-400 text-[10px]">Unrestricted (public / dashboard)</span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>

                                        <div class="shrink-0 ml-2">
                                            @if($node['is_active'])
                                                <span class="px-2.5 py-1 text-xs font-bold text-emerald-700 bg-emerald-100 dark:bg-emerald-900/50 dark:text-emerald-300 rounded-md">
                                                    Active
                                                </span>
                                            @else
                                                <span class="px-2.5 py-1 text-xs font-bold text-rose-700 bg-rose-100 dark:bg-rose-900/50 dark:text-rose-300 rounded-md">
                                                    Inactive
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    @elseif ($viewMode === 'card')
                        <!-- CARD GRID VIEW -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            @foreach ($menuTree as $node)
                                <div class="bg-white dark:bg-gray-800 rounded-xl p-4 border border-slate-200 dark:border-gray-700 shadow-sm flex flex-col justify-between">
                                    <div>
                                        <div class="flex items-center justify-between mb-2">
                                            <h4 class="font-bold text-sm text-slate-900 dark:text-white flex items-center gap-2">
                                                <span class="w-2.5 h-2.5 rounded-full {{ $node['is_active'] ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                                                {{ $node['label'] }}
                                            </h4>
                                            @if($node['is_group'])
                                                <span class="text-[11px] px-2 py-0.5 rounded-full bg-slate-100 dark:bg-gray-700 text-slate-600 dark:text-gray-300 font-medium">
                                                    {{ $node['active_children_count'] }}/{{ count($node['children']) }} active
                                                </span>
                                            @endif
                                        </div>

                                        @if($node['is_group'] && !empty($node['children']))
                                            <div class="space-y-1.5 mt-3">
                                                @foreach($node['children'] as $child)
                                                    <div class="flex items-center justify-between text-xs p-2 rounded-lg {{ $child['is_active'] ? 'bg-emerald-50/60 dark:bg-emerald-950/20 text-emerald-900 dark:text-emerald-200 border border-emerald-100 dark:border-emerald-900/30' : 'bg-slate-50 dark:bg-gray-700/50 text-slate-500 dark:text-gray-400 opacity-60' }}">
                                                        <span class="font-medium truncate mr-2">{{ $child['label'] }}</span>
                                                        <span class="font-mono text-[10px] px-1.5 py-0.5 rounded {{ $child['is_active'] ? 'bg-emerald-200/60 dark:bg-emerald-900 text-emerald-900 dark:text-emerald-200 font-bold' : 'bg-slate-200 dark:bg-gray-600 text-slate-600 dark:text-gray-300' }}">
                                                            {{ $child['route'] ?? 'view' }}
                                                        </span>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @elseif(!$node['is_group'])
                                            <div class="mt-2 text-xs text-slate-500">
                                                <span class="font-mono bg-slate-100 dark:bg-gray-700 px-2 py-1 rounded text-[11px]">
                                                    {{ $node['route'] }}
                                                </span>
                                            </div>
                                        @endif
                                    </div>

                                    <div class="mt-4 pt-2 border-t border-slate-100 dark:border-gray-700 flex items-center justify-between text-[11px] text-slate-400">
                                        <span>Perm: {{ $node['permission'] ?? 'None' }}</span>
                                        <span class="font-bold {{ $node['is_active'] ? 'text-emerald-600' : 'text-rose-500' }}">
                                            {{ $node['is_active'] ? 'Access Granted' : 'Access Denied' }}
                                        </span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @elseif ($viewMode === 'table')
                        <!-- TABLE VIEW -->
                        <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-gray-700">
                            <table class="w-full text-left text-xs text-slate-700 dark:text-gray-200">
                                <thead class="bg-slate-50 dark:bg-gray-700/60 uppercase text-[11px] font-bold text-slate-500 dark:text-gray-300 border-b border-slate-200 dark:border-gray-700">
                                    <tr>
                                        <th class="px-4 py-3">Menu Label</th>
                                        <th class="px-4 py-3">Parent Module</th>
                                        <th class="px-4 py-3">Route Name</th>
                                        <th class="px-4 py-3">Required Permission</th>
                                        <th class="px-4 py-3 text-center">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-gray-700">
                                    @foreach ($menuTree as $node)
                                        @if ($node['is_group'])
                                            @foreach ($node['children'] as $child)
                                                <tr class="hover:bg-slate-50 dark:hover:bg-gray-700/40 transition">
                                                    <td class="px-4 py-2.5 font-semibold text-slate-900 dark:text-white">
                                                        {{ $child['label'] }}
                                                    </td>
                                                    <td class="px-4 py-2.5 text-slate-500 dark:text-gray-400">
                                                        📁 {{ $node['label'] }}
                                                    </td>
                                                    <td class="px-4 py-2.5 font-mono text-indigo-600 dark:text-indigo-400 text-[11px]">
                                                        {{ $child['route'] ?? '-' }}
                                                    </td>
                                                    <td class="px-4 py-2.5 font-mono text-slate-500 dark:text-gray-400 text-[11px]">
                                                        {{ $child['permission'] ?? 'None' }}
                                                    </td>
                                                    <td class="px-4 py-2.5 text-center">
                                                        @if($child['is_active'])
                                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-900/60 dark:text-emerald-200">
                                                                Active
                                                            </span>
                                                        @else
                                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800 dark:bg-rose-900/60 dark:text-rose-200">
                                                                Inactive
                                                            </span>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                        @else
                                            <tr class="hover:bg-slate-50 dark:hover:bg-gray-700/40 transition">
                                                <td class="px-4 py-2.5 font-semibold text-slate-900 dark:text-white">
                                                    {{ $node['label'] }}
                                                </td>
                                                <td class="px-4 py-2.5 text-slate-400">
                                                    - (Top Level)
                                                </td>
                                                <td class="px-4 py-2.5 font-mono text-indigo-600 dark:text-indigo-400 text-[11px]">
                                                    {{ $node['route'] ?? '-' }}
                                                </td>
                                                <td class="px-4 py-2.5 font-mono text-slate-500 dark:text-gray-400 text-[11px]">
                                                    {{ $node['permission'] ?? 'None' }}
                                                </td>
                                                <td class="px-4 py-2.5 text-center">
                                                    @if($node['is_active'])
                                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-900/60 dark:text-emerald-200">
                                                            Active
                                                        </span>
                                                    @else
                                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800 dark:bg-rose-900/60 dark:text-rose-200">
                                                            Inactive
                                                        </span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endif
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

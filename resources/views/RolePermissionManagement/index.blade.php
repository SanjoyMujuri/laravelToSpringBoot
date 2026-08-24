<x-layouts.app>
    <div class="bg-white dark:bg-gray-800 shadow-md rounded p-4 space-y-4">

        <div class="flex justify-between items-center ">
            <h1 class="text-xl font-bold">Assigned Role Permissions Details</h1>
            <div class="flex items-center gap-3">
                <a href="{{ route('role-wise-menu') }}"
                    class="inline-flex items-center gap-2 bg-gradient-to-r from-purple-600 to-indigo-600 hover:from-purple-700 hover:to-indigo-700 text-white font-medium px-4 py-2 rounded-lg shadow-sm transition-all duration-200 transform hover:scale-[1.02]">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7" />
                    </svg>
                    <span>Role Menu</span>
                </a>
                <button
                    class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 cursor-pointer"
                    x-data
                    @click="$dispatch('open-modal')">
                    Create Role
                </button>
            </div>
        </div>
    </div>
    <div class="bg-white dark:bg-gray-800 shadow-md rounded p-4 space-y-4">
        <livewire:role-permission-management-details-table />
        <livewire:role-permission-management.role-permission-management-edit-modal/>
        <livewire:role-permission-management.role-create-modal />
        
    </div>
</x-layouts.app>

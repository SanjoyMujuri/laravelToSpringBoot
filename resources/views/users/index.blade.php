<x-layouts.app>
    <div class="bg-white dark:bg-gray-800 shadow-md rounded-2xl p-4">
        <div class="flex items-center justify-between">
            <h2 class="text-xl font-semibold text-gray-700">
                Users
            </h2>
          
            <div class="flex gap-2">
                @if(\App\Helpers\WorkFlowPermissionHelper::canCreateUsers() || \App\Helpers\WorkFlowPermissionHelper::canUpdateUser())
                    <a href="{{ route('users.enable-list') }}"
                        class="bg-green-600 text-white px-4 py-2 rounded-2xl shadow-md hover:bg-green-700 whitespace-nowrap cursor-pointer">
                        Enable Users
                    </a>
                @endif
                <a href="{{ route('users') }}"
                    class="bg-blue-500 text-white px-4 py-2 rounded-2xl shadow-md hover:bg-blue-600 whitespace-nowrap cursor-pointer">
                    New Users
                </a>
            </div>
                
        </div>
    </div>
    <livewire:user-permission-filter.filter-user-permission />
    <div class="bg-white shadow-xl rounded-2xl mt-4 p-4">
        <div>
            <livewire:Users />
        </div>
    </div>
</x-layouts.app>

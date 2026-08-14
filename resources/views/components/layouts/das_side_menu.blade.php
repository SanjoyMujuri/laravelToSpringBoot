@php
$user = auth()->user();
$stage = request()->route('stage');

// Load Icons and Menu Structure from the Helper to ensure speed and consistency
$icons = \App\Helpers\MenuHelper::getIcons();
$menuItems = \App\Helpers\MenuHelper::getMenuItems();

// Helper to check if any child is active
$getActiveGroup = function ($item) {
if (!isset($item['children'])) {
return null;
}
foreach ($item['children'] as $child) {
$routes = [$child['route']];
if (request()->routeIs(...$routes)) {
if (isset($child['params'])) {
if (request()->fullUrl() == route($child['route'], $child['params'])) {
return $item['key'];
}
} else {
return $item['key'];
}
}
}
return null;
};

$activeMenu = null;
foreach ($menuItems as $item) {
$found = $getActiveGroup($item);
if ($found) {
$activeMenu = $found;
break;
}
}
@endphp
<!-- Mobile Backdrop -->
<div x-show="$store.app.sidebar" @click="$store.app.toggleSidebar()" class="fixed inset-0 bg-black/50 z-40 lg:hidden"
    style="display: none;" x-transition:enter="transition-opacity ease-linear duration-300"
    x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
    x-transition:leave="transition-opacity ease-linear duration-300" x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0">
</div>

<aside :class="$store.app.sidebar ? 'w-60 translate-x-0' : '-translate-x-full w-60 lg:w-16 lg:translate-x-0'"
    class="-translate-x-full lg:translate-x-0 w-60 fixed lg:static inset-y-0 left-0 z-50 transition-all duration-300 bg-gradient-to-b from-[#b34700] via-[#e06b00] to-[#f5a623] shadow-2xl flex flex-col h-screen border-r border-orange-900/30"
    x-data="{ activeMenu: '{{ $activeMenu }}' }">
    <!-- Logo -->
    <div
        class="relative flex items-center gap-2.5 h-14 px-3 border-b border-orange-900/30 dark:border-gray-800 bg-white dark:bg-gray-900 shrink-0 overflow-hidden">
        <div class="flex-shrink-0 w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-gradient-to-br from-orange-600 via-amber-500 to-yellow-500 p-1.5 shadow-sm flex items-center justify-center text-white ring-1 ring-orange-500/20 dark:ring-amber-400/30">
            <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
            </svg>
        </div>
        @if (config('jblbConf.is_ay'))
        <template x-if="$store.app.sidebar">
            <div class="text-left font-extrabold text-[11px] leading-[13px] text-orange-700 dark:text-orange-400 whitespace-normal flex-1">
                {{ config('jblbConf.headLine') }}
            </div>
        </template>
        @endif

        <!-- Close Button for Mobile -->
        <button @click="$store.app.toggleSidebar()"
            class="lg:hidden absolute top-3 right-2 p-1 text-gray-500 hover:text-red-500 rounded-full hover:bg-gray-100 transition-colors">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>
    <!-- Menu -->
    <nav class="flex-1 overflow-y-auto mt-2 space-y-1 text-sm">

        @foreach ($menuItems as $item)
        @php
        $canShow =
        !isset($item['permission']) || \App\Helpers\WorkFlowPermissionHelper::{$item['permission']}();
        $isGroup = isset($item['children']);
        $isActive = !$isGroup && request()->routeIs($item['route']);
        $isGroupActive = $isGroup && $activeMenu === $item['key'];
        @endphp

        @if ($canShow)
        <div>
            @if ($isGroup)
            <button
                x-data="{ tip: false, y: 0, x: 0 }"
                @mouseenter="tip = true; y = $el.getBoundingClientRect().top + ($el.getBoundingClientRect().height / 2); x = $el.getBoundingClientRect().right"
                @mouseleave="tip = false"
                @click="activeMenu === '{{ $item['key'] }}' ? activeMenu = null : activeMenu = '{{ $item['key'] }}'"
                class="relative flex items-center w-full px-4 py-2.5 text-left transition-all duration-200 hover:bg-black/15 hover:text-white rounded-lg {{ $isGroupActive ? 'bg-black/20 border-l-4 border-yellow-300 text-white font-semibold' : 'text-yellow-50' }}">
                <svg class="w-5 h-5 mr-2 flex-shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none"
                    viewBox="0 0 24 24" stroke="currentColor">
                    {!! $item['icon'] !!}
                </svg>
                <span x-show="$store.app.sidebar" class="mr-2 truncate">{{ $item['label'] }}</span>
                <svg class="mr-2 w-3 h-3 transition-transform duration-200"
                    :class="activeMenu === '{{ $item['key'] }}' ? 'rotate-180' : ''" aria-hidden="true"
                    xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 10 6">
                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                        stroke-width="2" d="m1 1 4 4 4-4" />
                </svg>

                <!-- Custom Tooltip -->
                <template x-teleport="body">
                    <div x-show="tip" x-transition
                        class="fixed px-4 py-2 bg-gradient-to-r from-[#993d00] to-[#e66a00] text-white text-sm font-bold rounded-lg shadow-2xl z-[9999] whitespace-nowrap ring-1 ring-white/20 before:content-[''] before:absolute before:top-1/2 before:-left-2 before:-translate-y-1/2 before:border-[6px] before:border-transparent before:border-r-[#993d00] pointer-events-none"
                        :style="`top: ${y}px; left: ${x + 10}px; transform: translateY(-50%)`">
                        {{ $item['label'] }}
                    </div>
                </template>
            </button>

            <div x-show="activeMenu === '{{ $item['key'] }}'" x-collapse x-transition class="pl-4">
                <ul>
                    @foreach ($item['children'] as $child)
                    @php
                    $canShowChild =
                    !isset($child['permission']) ||
                    \App\Helpers\WorkFlowPermissionHelper::{$child['permission']}();
                    $childUrl = isset($child['params'])
                    ? route($child['route'], $child['params'])
                    : route($child['route']);

                    $isChildActive = isset($child['params'])
                    ? request()->fullUrl() == $childUrl
                    : request()->routeIs($child['route']);
                    @endphp
                    @if ($canShowChild)
                    <li>
                        <a href="{{ $childUrl }}" x-on:click="$dispatch('showloader')"
                            x-data="{ tip: false, y: 0, x: 0 }"
                            @mouseenter="tip = true; y = $el.getBoundingClientRect().top + ($el.getBoundingClientRect().height / 2); x = $el.getBoundingClientRect().right"
                            @mouseleave="tip = false"
                            class="relative flex items-center px-3 py-1.5 text-left rounded-md transition-all duration-200 hover:bg-black/15 hover:text-white {{ $isChildActive ? 'bg-black/20 text-yellow-200 font-semibold border-l-2 border-yellow-300' : 'text-yellow-100' }}">
                            <svg class="w-5 h-5 mr-2 flex-shrink-0"
                                xmlns="http://www.w3.org/2000/svg" fill="none"
                                viewBox="0 0 24 24" stroke="currentColor">
                                {!! $child['icon'] ?? $icons['child'] !!}
                            </svg>
                            <span x-show="$store.app.sidebar" class="flex-1 truncate">{{ $child['label'] }}</span>
                            @if(isset($child['level_code']))
                            <span x-show="$store.app.sidebar" class="ml-2 px-1.5 py-0.5 text-[10px] font-bold bg-white/20 text-white rounded select-none shrink-0" title="Applicable Level Code">{{ $child['level_code'] }}</span>
                            @endif

                            <!-- Custom Tooltip -->
                            <template x-teleport="body">
                                <div x-show="tip" x-transition
                                    class="fixed px-4 py-2 bg-gradient-to-r from-[#993d00] to-[#e66a00] text-white text-sm font-bold rounded-lg shadow-2xl z-[9999] whitespace-nowrap ring-1 ring-white/20 before:content-[''] before:absolute before:top-1/2 before:-left-2 before:-translate-y-1/2 before:border-[6px] before:border-transparent before:border-r-[#993d00] pointer-events-none"
                                    :style="`top: ${y}px; left: ${x + 10}px; transform: translateY(-50%)`">
                                    {{ $child['label'] }}
                                </div>
                            </template>
                        </a>
                    </li>
                    @endif
                    @endforeach
                </ul>
            </div>
            @else
            <a href="{{ route($item['route']) }}" x-on:click="$dispatch('showloader')"
                x-data="{ tip: false, y: 0, x: 0 }"
                @mouseenter="tip = true; y = $el.getBoundingClientRect().top + ($el.getBoundingClientRect().height / 2); x = $el.getBoundingClientRect().right"
                @mouseleave="tip = false"
                class="relative flex items-center w-full px-4 py-2.5 text-left transition-all duration-200 hover:bg-black/15 hover:text-white rounded-lg {{ $isActive ? 'bg-black/20 border-l-4 border-yellow-300 text-white font-semibold' : 'text-yellow-50' }}">
                <svg class="w-5 h-5 mr-2 flex-shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none"
                    viewBox="0 0 24 24" stroke="currentColor">
                    {!! $item['icon'] !!}
                </svg>
                <span x-show="$store.app.sidebar" class="flex-1 mr-2 truncate">{{ $item['label'] }}</span>
                @if(isset($item['level_code']))
                <span x-show="$store.app.sidebar" class="ml-2 px-1.5 py-0.5 text-[10px] font-bold bg-white/20 text-white rounded select-none shrink-0" title="Applicable Level Code">{{ $item['level_code'] }}</span>
                @endif

                <!-- Custom Tooltip -->
                <template x-teleport="body">
                    <div x-show="tip" x-transition
                        class="fixed px-4 py-2 bg-gradient-to-r from-[#993d00] to-[#e66a00] text-white text-sm font-bold rounded-lg shadow-2xl z-[9999] whitespace-nowrap ring-1 ring-white/20 before:content-[''] before:absolute before:top-1/2 before:-left-2 before:-translate-y-1/2 before:border-[6px] before:border-transparent before:border-r-[#993d00] pointer-events-none"
                        :style="`top: ${y}px; left: ${x + 10}px; transform: translateY(-50%)`">
                        {{ $item['label'] }}
                    </div>
                </template>
            </a>
            @endif
        </div>
        @endif
        @endforeach

    </nav>
</aside>
@props(['levelCode' => null])

@php
    if (!$levelCode) {
        $currentRoute = request()->route()?->getName();
        if ($currentRoute) {
            $menuItems = \App\Helpers\MenuHelper::getMenuItems();
            $findLevelCode = function($items) use (&$findLevelCode, $currentRoute) {
                foreach($items as $item) {
                    if(isset($item['route']) && $item['route'] === $currentRoute && isset($item['level_code'])) {
                        return $item['level_code'];
                    }
                    if(isset($item['children'])) {
                        $found = $findLevelCode($item['children']);
                        if($found) return $found;
                    }
                }
                return null;
            };
            $levelCode = $findLevelCode($menuItems);
        }
    }
@endphp

<div class="flex flex-col items-center">
    <svg {{ $attributes->merge(['class' => 'w-10 h-10 text-white opacity-30']) }} fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
            d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
    </svg>
    @if($levelCode)
        <span class="text-white opacity-50 text-xs mt-1 font-semibold tracking-wider">Report - {{ $levelCode }}</span>
    @endif
</div>

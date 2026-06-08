<div
    x-data="{ show: @entangle('loaderShow') }"
    @showloader.window="show = true"
    @hideloader.window="show = false"
    @show-loader.window="show = true"
    @hide-loader.window="show = false"
    x-show="show"
    class="fixed inset-0 z-[9999] bg-gray-900/40 dark:bg-gray-900/60 backdrop-blur-sm flex items-center justify-center transition-all"
    style="display: none;">
    
    <x-loader-ui />
</div>
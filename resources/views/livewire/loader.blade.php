<div
    x-data="{ show: @entangle('loaderShow') }"
    @showloader.window="show = true"
    @hideloader.window="show = false"
    @show-loader.window="show = true"
    @hide-loader.window="show = false"
    x-show="show"
    class="fixed inset-0 bg-opacity-80 flex items-center justify-center z-[9999]"
    style="display: none; background-color: rgba(0, 0, 0, 0.5);">
    <img src="{{ asset('images/loader.gif') }}" alt="Loading..." class="w-16 h-16">
</div>
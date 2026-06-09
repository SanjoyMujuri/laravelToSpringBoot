<div wire:loading.flex 
     x-data="{ hideLivewire: false }" 
     @showloader.window="hideLivewire = true" 
     @hideloader.window="hideLivewire = false"
     :class="{ '!hidden': hideLivewire }"
     {{ $attributes }} 
     class="fixed inset-0 z-[9999] bg-gray-900/40 dark:bg-gray-900/60 backdrop-blur-sm items-center justify-center transition-all">
    <x-loader-ui />
</div>

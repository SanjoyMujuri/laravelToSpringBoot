@props(['id', 'maxWidth'])

@php
$id = $id ?? md5($attributes->wire('model'));

$maxWidth = [
    'sm' => 'sm:max-w-sm',
    'md' => 'sm:max-w-md',
    'lg' => 'sm:max-w-lg',
    'xl' => 'sm:max-w-xl',
    '2xl' => 'sm:max-w-2xl',
    '3xl' => 'sm:max-w-3xl',
    '4xl' => 'sm:max-w-4xl',
    '5xl' => 'sm:max-w-5xl',
    '6xl' => 'sm:max-w-6xl',
    '7xl' => 'sm:max-w-7xl',
][$maxWidth ?? '2xl'];
@endphp

<div
    id="{{ $id }}"
    class="fixed z-50 inset-0 overflow-y-auto"
    x-data="{ show: @entangle($attributes->wire('model')).live }"
    x-on:close.stop="show = false"
    x-on:keydown.escape.window="show = false"
    x-show="show"
    x-init="$watch('show', value => document.body.classList.toggle('overflow-hidden', value))"
    style="display: none;"
    aria-labelledby="modal-title" role="dialog" aria-modal="true"
>
    <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <!-- Background Overlay -->
        <div x-show="show" class="fixed inset-0 transition-opacity" aria-hidden="true" x-on:click="show = false"
            x-transition:enter="ease-out duration-300"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="ease-in duration-200"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0">
            <div class="absolute inset-0 bg-black/50"></div>
        </div>

        <!-- This element is to trick the browser into centering the modal contents. -->
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

        <!-- Modal Dialog -->
        <div class="relative inline-flex flex-col align-bottom bg-white rounded-lg text-left shadow-xl transition-all sm:my-8 md:mx-40 sm:align-middle w-full lg:w-1/2 max-h-[90vh] z-10"
            x-show="show"
            x-transition:enter="ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave="ease-in duration-200"
            x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95">
            
            @if(isset($title))
                <div class="bg-white rounded-t-lg overflow-hidden shrink-0">
                    {{ $title }}
                </div>
            @endif

            <div class="bg-white px-4 pt-5 pb-4 sm:p-6 overflow-y-auto flex-1 {{ isset($title) ? '' : 'rounded-t-lg' }}">
                <div class="sm:block">
                    {{ $icon ?? '' }}
                    <div class="mt-3 text-center sm:mt-0 sm:text-left">
                        <div class="mt-2">
                            {{ $body ?? '' }}
                        </div>
                    </div>
                </div>
            </div>

            @if(isset($actions))
            <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse rounded-b-lg shrink-0">
                {{ $actions }}
            </div>
            @endif
        </div>
    </div>
</div>

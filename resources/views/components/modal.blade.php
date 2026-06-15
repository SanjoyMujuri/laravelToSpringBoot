<div class="fixed z-50 inset-0" x-data="{ show: @entangle($attributes->wire('model')) }" x-show="show"
    x-init="$watch('show', value => document.body.classList.toggle('overflow-hidden', value))"
    x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100" x-transition:leave="transition ease-in duration-200"
    x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" style="display: none"
    aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <!-- Background Overlay -->
        <div class="fixed inset-0 bg-black/50 transition-opacity" aria-hidden="true" x-on:click="show = false"></div>

        <!-- This element is to trick the browser into centering the modal contents. -->
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

        <!-- Modal Dialog -->
        <div class="relative inline-flex flex-col align-bottom bg-white rounded-lg text-left shadow-xl transform transition-all sm:my-8 md:mx-40 sm:align-middle w-full lg:w-1/2 max-h-[90vh]"
            x-show="show"
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" style="display: none">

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
                <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse rounded-b-lg shrink-0">
                    {{ $actions }}
                </div>
            </div>
        </div>
    </div>

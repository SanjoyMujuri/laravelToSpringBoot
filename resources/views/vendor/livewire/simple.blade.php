@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination Navigation" class="flex justify-center my-2">
        <ul class="flex space-x-1.5 items-center text-xs font-semibold">
            <!-- Previous Arrow -->
            @if (!$paginator->onFirstPage())
                <li>
                    <a href="#" wire:click.prevent="previousPage" 
                        class="inline-flex items-center px-3 py-1.5 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700/60 transition-colors duration-150 shadow-sm">
                        <svg class="w-3.5 h-3.5 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7" />
                        </svg>
                        Prev
                    </a>
                </li>
            @else
                <li>
                    <span class="inline-flex items-center px-3 py-1.5 bg-gray-50 dark:bg-gray-800/40 border border-gray-25 dark:border-gray-750 text-gray-400 dark:text-gray-600 rounded-lg cursor-not-allowed shadow-none">
                        <svg class="w-3.5 h-3.5 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7" />
                        </svg>
                        Prev
                    </span>
                </li>
            @endif

            <!-- Page Numbers -->
            @foreach ($elements as $element)
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <li>
                                <span class="inline-flex items-center justify-center min-w-[32px] h-8 px-2 bg-amber-600 text-white rounded-lg shadow-sm border border-amber-600">
                                    {{ $page }}
                                </span>
                            </li>
                        @else
                            <li>
                                <a href="#" wire:click.prevent="gotoPage({{ $page }})" 
                                    class="inline-flex items-center justify-center min-w-[32px] h-8 px-2 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700/60 transition-colors duration-150 shadow-sm">
                                    {{ $page }}
                                </a>
                            </li>
                        @endif
                    @endforeach
                @endif
            @endforeach

            <!-- Next Arrow -->
            @if ($paginator->hasMorePages())
                <li>
                    <a href="#" wire:click.prevent="nextPage" 
                        class="inline-flex items-center px-3 py-1.5 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700/60 transition-colors duration-150 shadow-sm">
                        Next
                        <svg class="w-3.5 h-3.5 ml-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7" />
                        </svg>
                    </a>
                </li>
            @else
                <li>
                    <span class="inline-flex items-center px-3 py-1.5 bg-gray-50 dark:bg-gray-800/40 border border-gray-25 dark:border-gray-750 text-gray-400 dark:text-gray-600 rounded-lg cursor-not-allowed shadow-none">
                        Next
                        <svg class="w-3.5 h-3.5 ml-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7" />
                        </svg>
                    </span>
                </li>
            @endif
        </ul>
    </nav>
@endif
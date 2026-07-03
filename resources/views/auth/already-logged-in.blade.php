<x-layouts.guest>
    {{-- Warning Box --}}
    <div class="mt-6 space-y-4">
        <div class="rounded-xl p-5 bg-amber-50 border border-amber-300 shadow-sm">
            <div class="flex items-center gap-3 mb-3">
                <div class="flex-shrink-0 w-10 h-10 rounded-full bg-amber-100 flex items-center justify-center">
                    <svg class="w-6 h-6 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z" />
                    </svg>
                </div>
                <h2 class="text-lg font-bold text-amber-800">Active Session Detected</h2>
            </div>
            <p class="text-amber-700 text-sm font-medium leading-relaxed">
                {{ __('messages.alreadyLoggedIn') }}
            </p>
        </div>

        {{-- User Info Card --}}
        <div class="rounded-xl p-4 bg-gray-50 border border-gray-200">
            <div class="space-y-2">
                <div class="flex items-center gap-2">
                    <svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                    <span class="text-sm text-gray-500 font-medium">Name:</span>
                    <span class="text-sm text-gray-800 font-semibold">{{ $user_name }}</span>
                </div>
                <div class="flex items-center gap-2">
                    <svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                    </svg>
                    <span class="text-sm text-gray-500 font-medium">Role:</span>
                    <span class="text-sm text-gray-800 font-semibold">{{ $user_role }}</span>
                </div>
            </div>
        </div>

        {{-- Action Buttons --}}
        <div class="space-y-3" x-data="{ continuing: false, cancelling: false }">
            {{-- Continue: Kill other sessions and login --}}
            <form action="{{ route('continueLogin') }}" method="POST" x-on:submit="continuing = true">
                @csrf
                <input type="hidden" name="token_id" value="{{ $token_id }}">
                <button type="submit"
                    x-bind:disabled="continuing || cancelling"
                    class="w-full h-12 bg-green-600 text-white text-lg font-semibold rounded-xl shadow-md hover:bg-green-700 flex justify-center items-center gap-2 transition-colors duration-200 disabled:opacity-50 disabled:cursor-not-allowed">
                    <template x-if="continuing">
                        <svg class="animate-spin h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </template>
                    <template x-if="!continuing">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </template>
                    <span x-text="continuing ? 'Please wait...' : 'Continue'"></span>
                </button>
            </form>

            {{-- Logout: Cancel and go back to login --}}
            <form action="{{ route('cancelLogin') }}" method="POST" x-on:submit="cancelling = true">
                @csrf
                <button type="submit"
                    x-bind:disabled="continuing || cancelling"
                    class="w-full h-12 bg-red-600 text-white text-lg font-semibold rounded-xl shadow-md hover:bg-red-700 flex justify-center items-center gap-2 transition-colors duration-200 disabled:opacity-50 disabled:cursor-not-allowed">
                    <template x-if="cancelling">
                        <svg class="animate-spin h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </template>
                    <template x-if="!cancelling">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                        </svg>
                    </template>
                    <span x-text="cancelling ? 'Logging out...' : 'Logout'"></span>
                </button>
            </form>
        </div>
    </div>
</x-layouts.guest>

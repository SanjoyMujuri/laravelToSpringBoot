    <header class="flex items-center justify-between p-3 bg-gray-200 dark:bg-gray-800 shadow">
        <button @click="toggleSidebar" class="p-2 rounded hover:bg-gray-200 dark:hover:bg-gray-700">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path d="M4 6h16M4 12h16M4 18h16" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
        </button>

        <div class="flex items-center space-x-4">
            <div
                class="hidden sm:flex items-center gap-2 text-sm font-medium text-gray-700 dark:text-gray-200 bg-white/50 dark:bg-gray-700/50 px-3 py-1.5 rounded-full border border-gray-200 dark:border-gray-600">
                <svg class="w-4 h-4 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                </svg>
                <span>{{ Auth::user()->name }}</span>
            </div>
            <!-- Live Clock -->
            <div x-data="headerClock()" x-init="startClock()"
                class="hidden sm:flex items-center gap-2 text-sm font-medium text-gray-700 dark:text-gray-200 bg-white/50 dark:bg-gray-700/50 px-3 py-1.5 rounded-full border border-gray-200 dark:border-gray-600">
                <svg class="w-4 h-4 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span x-text="date"></span>
                <span class="mx-1 text-gray-400 dark:text-gray-500">|</span>
                <span x-text="time" class="font-mono font-bold tracking-wider text-blue-600 dark:text-blue-400"></span>
            </div>

            <!-- Dark mode toggle -->
            <button @click="toggleMode(mode === 'dark' ? 'light' : 'dark')"
                class="p-2 rounded-full transition-colors duration-200 text-gray-500 hover:text-amber-600 hover:bg-gray-100 dark:text-gray-400 dark:hover:text-amber-400 dark:hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-amber-500" 
                aria-label="Toggle Dark Mode"
                title="Toggle Dark Mode">
                <!-- Sun Icon for Light Mode -->
                <svg x-cloak x-show="mode !== 'dark'" xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 transition-transform duration-300 transform hover:rotate-90" fill="none"
                    viewBox="0 0 24 24" stroke="currentColor">
                    <path
                        d="M12 3v1M12 20v1M4.22 4.22l.7.7M17.66 17.66l.7.7M1 12h1M20 12h1M4.22 19.78l.7-.7M17.66 6.34l.7-.7M12 5a7 7 0 0 0 0 14a7 7 0 0 0 0-14z"
                        stroke-linecap="round" stroke-linejoin="round" stroke-width="2" />
                </svg>
                <!-- Moon Icon for Dark Mode -->
                <svg x-cloak x-show="mode === 'dark'" xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 transition-transform duration-300 transform hover:-rotate-12" fill="none"
                    viewBox="0 0 24 24" stroke="currentColor">
                    <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z" stroke-linecap="round"
                        stroke-linejoin="round" stroke-width="2" />
                </svg>
            </button>

            <!-- Profile dropdown -->
            <div class="relative" x-data="{ open: false }">
                <button @click="open = !open"
                    class="flex items-center space-x-2 p-2 rounded hover:bg-gray-200 dark:hover:bg-gray-700">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor">
                        <circle opacity="0.3" cx="12" cy="6" r="4" fill="currentColor"></circle>
                        <ellipse cx="12" cy="17" rx="7" ry="4" fill="currentColor">
                        </ellipse>
                    </svg>
                    <span x-show="$store.app.sidebar">Profile</span>
                </button>
                <div x-show="open" @click.outside="open = false"
                    class="absolute right-0 mt-2 w-48 bg-white dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded shadow-lg z-50">
                    <a href="#" class="block px-4 py-2 hover:bg-gray-100 dark:hover:bg-gray-600">Profile
                        Details</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf

                        <x-dropdown-link :href="route('logout')"
                            onclick="event.preventDefault();
                                                this.closest('form').submit();">
                            {{ __('Sign Out') }}
                        </x-dropdown-link>
                    </form>

                </div>
            </div>
        </div>
    </header>

    @push('scripts')
        <script>
            function headerClock() {
                return {
                    time: '',
                    date: '',
                    startClock() {
                        this.updateClock();
                        setInterval(() => this.updateClock(), 1000);
                    },
                    updateClock() {
                        const now = new Date();
                        this.time = now.toLocaleTimeString('en-US', {
                            hour: '2-digit',
                            minute: '2-digit',
                            second: '2-digit'
                        });
                        this.date = now.toLocaleDateString('en-US', {
                            weekday: 'short',
                            year: 'numeric',
                            month: 'short',
                            day: 'numeric'
                        });
                    }
                }
            }
        </script>
    @endpush

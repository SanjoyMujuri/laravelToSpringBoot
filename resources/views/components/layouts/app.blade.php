<!DOCTYPE html>
<html lang="en" x-data
    x-init="$watch('$store.app.mode', mode => document.documentElement.classList.toggle('dark', mode === 'dark'))">

<head>
    <meta charset="UTF-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="description" content="Government of West Bengal - Annapurna Yojana Portal" />

    <!-- Site Title -->
    <title>{{ config('jblbConf.title') }}</title>

    <!-- Favicon Icon -->
    <link rel="shortcut icon" href="{{ asset('images/' . config('jblbConf.headerlogo')) }}">

    <!-- CSRF Token — dynamically generated per session, used by Livewire & JS -->
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <!-- Styles -->
    @livewireStyles
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="{{ asset('js/chart.js') }}"></script>
    {{-- assetBaseUrl removed — unused and exposes server path --}}
    <!-- PWA -->
    <meta name="theme-color" content="#e67e22"/>
    <link rel="apple-touch-icon" href="{{ asset('images/default-icon-192x192.png') }}"> 
</head>

<body x-data="$store.app" class="bg-[#def0f4] dark:bg-gray-900 text-black dark:text-white">
    <!-- Main Layout -->
    <div class="flex h-screen overflow-hidden">
        <!-- Main Container -->
        <div class="flex flex-1 min-w-0 bg-[#def0f4] dark:bg-dark text-dark dark:text-white">

            <!-- Sidebar -->
            <x-layouts.das_side_menu />

            <!-- Content Area -->
            <div class="flex-1 flex flex-col min-w-0">
                <!-- Top Bar -->
                <x-layouts.das_top_bar />
                <livewire:loader />
                <!-- Content -->
                <div class="flex-1 p-2 overflow-auto">
                    <!-- Main Content -->
                    <main class="p-2 space-y-2">
                        <x-flash-message position="top-right" width="w-80" />

                        {{ $slot }}
                    </main>
                </div>

                <!-- Footer -->
                <x-layouts.das_footer />
                
            </div>
        </div>
    </div>
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.store('app', {
                sidebar: window.innerWidth >= 1024,
                init() {
                    window.addEventListener('resize', () => {
                        if (window.innerWidth < 1024) {
                            if (this.sidebar) this.sidebar = false;
                        } else {
                            if (!this.sidebar) this.sidebar = true;
                        }
                    });
                },
                toggleSidebar() {
                    this.sidebar = !this.sidebar;
                    this.activeMenu = null;
                },
                mode: 'light',
                toggleMode(mode) {
                    this.mode = mode;
                }
            });
        });
    </script>
    @livewireScripts
    @if (session()->has('toastr'))
        <script>
            document.addEventListener("DOMContentLoaded", function () {
                window.dispatchEvent(new CustomEvent('toastr', {
                    detail: [@json(session('toastr'))]
                }));
            });
        </script>
    @endif
    @stack('scripts')
    {{-- <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function() {
                navigator.serviceWorker.register("{{ asset('serviceworker.js') }}").then(function(registration) {
                    console.log('ServiceWorker registration successful with scope: ', registration.scope);
                }, function(err) {
                    console.log('ServiceWorker registration failed: ', err);
                });
            });
        }
    </script> --}}

     <script>
        let sessionTimeout;
        const sessionLifetimeMs = {{ config('session.lifetime') * 60000 }};
        
        function resetSessionTimer() {
            clearTimeout(sessionTimeout);
            
            sessionTimeout = setTimeout(() => {
                alert('Your Session Has been expired');
                window.location.href = '{{ route('login') }}';
            }, sessionLifetimeMs);
        }
        
        window.onload = resetSessionTimer;
        document.onmousemove = resetSessionTimer;
        document.onkeypress = resetSessionTimer;
        document.ontouchstart = resetSessionTimer; 
        document.onclick = resetSessionTimer;
        document.onscroll = resetSessionTimer;
    </script>
</body>

</html>
@props(['title' => null, 'icon' => null])
@php
    $routeName = request()->route() ? request()->route()->getName() : '';
    $pageTitle = $title;
    $pageIcon = $icon;

    if (!$pageTitle) {
        if (str_contains($routeName, 'disclaimer') || request()->is('*disclaimer*')) {
            $pageTitle = 'Disclaimer';
            $pageIcon = 'fas fa-exclamation-circle';
        } elseif (str_contains($routeName, 'privacy') || request()->is('*privacy*')) {
            $pageTitle = 'Privacy Policy';
            $pageIcon = 'fas fa-user-lock';
        } elseif (str_contains($routeName, 'copyright') || request()->is('*copyright*')) {
            $pageTitle = 'Copyright Policy';
            $pageIcon = 'fas fa-copyright';
        } elseif (str_contains($routeName, 'hyperlink') || request()->is('*hyperlink*')) {
            $pageTitle = 'Hyperlink Policy';
            $pageIcon = 'fas fa-external-link-alt';
        } elseif (str_contains($routeName, 'terms') || request()->is('*terms*')) {
            $pageTitle = 'Terms & Conditions';
            $pageIcon = 'fas fa-file-signature';
        } else {
            $pageTitle = 'Policy Info';
            $pageIcon = 'fas fa-file-alt';
        }
    }
    if (!$pageIcon) {
        $pageIcon = 'fas fa-file-alt';
    }
@endphp
<!DOCTYPE html>
<html lang="en" x-data x-init="$watch('$store.app.mode', mode => document.documentElement.classList.toggle('dark', mode === 'dark'))">

<head>
    <meta charset="UTF-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="description" content="Premium Tailwind CSS Admin & Dashboard Template" />
    <meta name="author" content="Webonzer" />

    <!-- Site Title -->
    <title>{{ config('constants.site_title') }} | Government of West Bengal</title>

    <!-- Favicon Icon -->
    <link rel="shortcut icon" href="{{ asset('images/' . config('jblbConf.headerlogo')) }}">

    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css?family=Open+Sans:400,600&display=swap" rel="stylesheet" />

    <!-- Bootstrap & FontAwesome CDNs -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css" />

    <!-- Styles -->
    @livewireStyles
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="{{ asset('js/chart.js') }}"></script>
    @stack('styles')

    <!-- Custom Styles -->
    <style>
        html,
        body {
            height: 100%;
            margin: 0;
            display: flex;
            flex-direction: column;
            transition: background-color 0.3s ease, color 0.3s ease;
        }

        /* main expands to push footer down */
        main {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: flex-start;
        }

        body {
            font-family: 'Open Sans', sans-serif;
            background-image: linear-gradient(rgba(240, 244, 248, 0.88), rgba(240, 244, 248, 0.88)), url("{{ asset('images/background-cover.jpg') }}");
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            background-attachment: fixed;
            background-color: #f0f4f8;
            color: #212529;
        }

        .header-section {
            background-color: #fff5ea;
            border-bottom: 3.5px solid #A0522D;
            padding: 12px 0;
            box-shadow: 0 4px 12px rgba(160, 82, 45, 0.15);
            transition: background-color 0.3s ease, border-color 0.3s ease;
        }

        .title-bar {
            background: linear-gradient(90deg, #A0522D 0%, #e8d398 100%);
            color: white;
        }

        .bangla-emblem {
            height: 70px;
            object-fit: contain;
            transition: transform 0.3s ease;
        }

        .bangla-emblem:hover {
            transform: scale(1.05);
        }

        .paschimbanga_sarkar h2 {
            color: #ff8c00;
            font-size: 32px;
            font-weight: 800;
            margin: 0;
            line-height: 1.2;
        }

        .paschimbanga_sarkar h3 {
            letter-spacing: 2px;
            text-transform: uppercase;
            font-weight: 700;
            color: #A0522D;
            margin: 2px 0 0 0;
            font-size: 18px;
            line-height: 1.2;
        }

        .bg_blue {
            background-color: #A0522D;
            padding: 10px 24px;
            border-radius: 12px;
            width: fit-content;
            text-align: center;
            margin: 0;
            box-shadow: 0 4px 6px rgba(160, 82, 45, 0.2);
            transition: background-color 0.3s ease, transform 0.3s ease;
        }

        .bg_blue:hover {
            transform: translateY(-2px);
        }

        .bg_blue h2 {
            color: #fff;
            font-weight: 700;
            margin: 0;
            font-size: 20px;
        }

        .pb_wb h4 {
            font-size: 15px;
            margin-top: 10px;
        }

        .pb_wb h3 {
            margin-top: -8px;
            font-size: 17px;
            letter-spacing: 4px;
            text-transform: uppercase;
            font-weight: 600;
            color: #341c90;
        }

        .nic {
            color: #ffd700;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.2s ease;
        }

        .nic:hover {
            color: #fff;
            text-decoration: underline;
        }

        header {
            position: sticky;
            top: 0;
            z-index: 1020;
        }

        footer {
            background-color: #8b4513;
            color: #fff;
            text-align: center;
            padding: 15px 0;
            font-size: 13px;
            width: 100%;
            border-top: 3px solid #ff8c00;
            box-shadow: 0 -4px 10px rgba(0, 0, 0, 0.05);
            z-index: 1020;
        }

        #p_text {
            max-height: 70vh;
            overflow-y: auto;
            overflow-x: hidden;
            padding: 40px;
            background-color: #ffffff;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.05);
            border: 1px solid rgba(0, 0, 0, 0.05);
        }

        #p_text::-webkit-scrollbar {
            width: 6px;
        }

        #p_text::-webkit-scrollbar-thumb {
            background-color: #A0522D;
            border-radius: 4px;
        }

        #p_text::-webkit-scrollbar-track {
            background: #f1f1f1;
        }

        #p_text_1 {
            font-weight: 500;
            font-size: 15px;
            line-height: 1.8;
            text-align: justify;
            color: #4a5568;
        }

        .theme-toggle-btn {
            background-color: rgba(160, 82, 45, 0.1);
            color: #A0522D;
            border: 1.5px solid rgba(160, 82, 45, 0.2);
            transition: all 0.3s ease;
        }

        .theme-toggle-btn:hover {
            background-color: #A0522D;
            color: #fff;
        }

        /* Dark Mode Classes (matching html.dark class) */
        .dark body {
            background-image: none !important;
            background-color: #0f172a;
            color: #e2e8f0;
        }

        .dark .header-section {
            background-color: #1e293b;
            border-bottom: 3.5px solid #fbbf24;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
        }

        .dark .paschimbanga_sarkar h2 {
            color: #fbbf24;
        }

        .dark .paschimbanga_sarkar h3 {
            color: #e2e8f0;
        }

        .dark .bg_blue {
            background-color: #334155;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.2);
            border: 1px solid #475569;
        }

        .dark .bg_blue h2 {
            color: #fbbf24;
        }

        .dark footer {
            background-color: #0f172a;
            color: #94a3b8;
            border-top: 3px solid #fbbf24;
        }

        .dark .nic {
            color: #fbbf24;
        }

        .dark .nic:hover {
            color: #fef08a;
        }

        .dark #p_text {
            background-color: #1e293b;
            border-color: #334155;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3);
        }

        .dark #p_text_1 {
            color: #cbd5e1;
        }

        .dark .theme-toggle-btn {
            background-color: rgba(251, 191, 36, 0.1);
            color: #fbbf24;
            border-color: rgba(251, 191, 36, 0.2);
        }

        .dark .theme-toggle-btn:hover {
            background-color: #fbbf24;
            color: #0f172a;
        }

        /* Responsive Adjustments */
        @media (max-width: 767px) {
            .paschimbanga_sarkar h2 {
                font-size: 22px;
            }

            .paschimbanga_sarkar h3 {
                font-size: 13px;
                letter-spacing: 1px;
            }

            .bg_blue {
                padding: 8px 16px;
            }

            .bg_blue h2 {
                font-size: 16px;
            }

            .bangla-emblem {
                height: 55px;
                margin-top: 5px;
            }

            #p_text {
                padding: 20px;
            }
        }

        /* Policy Page Styling */
        .policy-card-content {
            padding: 10px;
        }
        
        .policy-title {
            color: #A0522D;
            font-weight: 800;
            font-size: 28px;
            margin-bottom: 8px;
        }

        .policy-divider {
            height: 4px;
            width: 80px;
            background-color: #ff8c00;
            margin: 12px auto;
            border-radius: 2px;
        }

        .icon-wrapper {
            background-color: #fff5ea;
            width: 70px;
            height: 70px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            margin: 0 auto;
            border: 2px solid #A0522D;
            transition: transform 0.3s ease;
        }
        
        .icon-wrapper:hover {
            transform: scale(1.1);
        }

        .section-title {
            color: #A0522D;
            font-weight: 700;
            font-size: 18px;
            border-left: 4px solid #ff8c00;
            padding-left: 12px;
            margin-bottom: 12px;
        }
        
        .text-justify {
            text-align: justify;
        }

        .text-sienna {
            color: #A0522D;
        }

        /* Dark mode overrides */
        .dark .policy-title {
            color: #fbbf24;
        }
        
        .dark .section-title {
            color: #fbbf24;
            border-left-color: #f59e0b;
        }

        .dark .icon-wrapper {
            background-color: #1e293b;
            border-color: #fbbf24;
        }
        
        .dark .icon-wrapper i {
            color: #fbbf24 !important;
        }
    </style>
</head>

<body x-data="$store.app">

    <header class="header-section">
        <div class="container">
            <div class="row align-items-center">
                <!-- Left Logo -->
                <div class="col-md-2 col-sm-3 col-4 text-center">
                    <img src="{{ asset('images/' . config('jblbConf.headerlogo')) }}" alt="Government Emblem" class="img-fluid bangla-emblem">
                </div>
                <!-- Right Title/Badge Area -->
                <div class="col-md-10 col-sm-9 col-8">
                    <div class="row align-items-center">
                        <div class="col-md-7 mt-2 mt-md-0">
                            <div class="paschimbanga_sarkar">
                                <h2>পশ্চিমবঙ্গ সরকার</h2>
                                <h3>Government Of West Bengal</h3>
                            </div>
                        </div>
                        <div class="col-md-5 text-center text-md-end mt-2 mt-md-0 d-flex align-items-center justify-content-center justify-content-md-end gap-3 flex-wrap">
                            <div class="bg_blue">
                                <h2>{{ config('jblbConf.headLine') }}</h2>
                            </div>
                            <!-- Home / Back to Login Button -->
                            <a href="{{ route('/') }}" class="btn theme-toggle-btn border rounded-circle p-0 d-flex align-items-center justify-content-center" title="Back to Login" style="width: 40px; height: 40px;">
                                <i class="fas fa-home fs-5"></i>
                            </a>
                            <!-- Theme Toggle Button -->
                            <button @click="$store.app.toggleMode($store.app.mode === 'light' ? 'dark' : 'light')" class="btn theme-toggle-btn border rounded-circle p-0 d-flex align-items-center justify-content-center" aria-label="Toggle theme" style="width: 40px; height: 40px;">
                                <!-- Sun Icon (dark mode) -->
                                <i x-show="$store.app.mode === 'dark'" class="fas fa-sun text-warning fs-5"></i>
                                <!-- Moon Icon (light mode) -->
                                <i x-show="$store.app.mode === 'light'" class="fas fa-moon fs-5"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <main class="container my-5">
        <div id="p_text">
            <div class="policy-card-content">
                <div class="text-center mb-4">
                    <div class="icon-wrapper mb-3">
                        <i class="{{ $pageIcon }} text-sienna fa-3x"></i>
                    </div>
                    <h2 class="policy-title">{{ $pageTitle }}</h2>
                    <div class="policy-divider"></div>
                </div>
                <div id="p_text_1" class="text-justify">
                    @if(isset($slot))
                    {{ $slot }}
                    @else
                    @yield('content')
                    @endif
                </div>
            </div>
        </div>
    </main>

    <footer>
        <div class="container text-center">
            <span>This site is architected and designed by </span>
            <a href="http://www.nic.in/" target="_blank" class="nic">National Informatics Centre (NIC).</a> Content,
            DATA, Process and Operation owned and maintained by Government of West Bengal.
        </div>
    </footer>

    <!-- Bootstrap & jQuery Scripts -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.store('app', {
                sidebar: true,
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
        document.addEventListener("DOMContentLoaded", function() {
            window.dispatchEvent(new CustomEvent('toastr', {
                detail: [@json(session('toastr'))]
            }));
        });
    </script>
    @endif
    @stack('scripts')
</body>

</html>
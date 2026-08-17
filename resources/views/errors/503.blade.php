<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Service Temporarily Unavailable | {{ config('jblbConf.headLine', 'Annapurna Yojana') }}</title>

    <style>
        :root {
            --saffron: #FF9933;
            --saffron-dark: #E07A1A;
            --navy: #043049;
            --navy-mid: #1A3A5C;
            --navy-light: #1E4976;
            --white: #FFFFFF;
            --off-white: #F8F6F2;
            --ink: #1A1612;
            --ink-secondary: #4A4440;
            --ink-muted: #8A837C;
            --border: #E8E3DC;
            --border-strong: #C8C0B4;
            --font-display: 'Noto Serif', Georgia, serif;
            --font-body: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }

        *, *::before, *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: var(--font-body);
            color: var(--ink);
            background-color: var(--off-white);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* TRICOLOR BAR */
        .tricolor-bar {
            display: flex;
            height: 6px;
            width: 100%;
        }

        .tricolor-bar span:nth-child(1) { flex: 1; background: var(--saffron); }
        .tricolor-bar span:nth-child(2) { flex: 1; background: #fff; border-top: 0.5px solid #ddd; border-bottom: 0.5px solid #ddd; }
        .tricolor-bar span:nth-child(3) { flex: 1; background: #138808; }

        /* EXACT PROJECT SITE HEADER */
        .site-header {
            background: var(--white);
            border-bottom: 1.5px solid var(--border);
            position: relative;
            z-index: 100;
            padding: 0.875rem 0;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        }

        .header-inner {
            max-width: 1280px;
            margin: 0 auto;
            padding: 0 2rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1.5rem;
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }

        .emblem-wrap {
            width: 70px;
            height: 85px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .emblem-wrap img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .emblem-fallback {
            width: 70px;
            height: 85px;
            background: var(--navy);
            border-radius: 50% 50% 45% 45%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--saffron);
            font-size: 2rem;
        }

        .header-identity .dept-label {
            font-size: 1.15rem;
            font-weight: 700;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: var(--saffron-dark);
            margin-bottom: 0.15rem;
        }

        .header-identity h1 {
            font-family: var(--font-display);
            font-size: 1.35rem;
            font-weight: 700;
            color: var(--navy);
            line-height: 1.25;
        }

        .header-identity .sub-dept {
            font-size: 0.95rem;
            color: var(--ink-secondary);
            margin-top: 0.15rem;
        }

        .portal-badge {
            background: var(--navy);
            color: var(--white);
            padding: 0.45rem 1.1rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 0.55rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            box-shadow: 0 4px 12px rgba(4, 48, 73, 0.2);
            border: 1px solid var(--saffron);
        }

        .live-dot {
            width: 8px;
            height: 8px;
            background-color: var(--saffron);
            border-radius: 50%;
            box-shadow: 0 0 8px var(--saffron);
            animation: pulseGlow 1.6s infinite ease-in-out;
        }

        @keyframes pulseGlow {
            0%, 100% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.4); opacity: 0.4; }
        }

        /* MAIN CONTENT */
        .main-wrapper {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 3rem 1.5rem;
        }

        .notice-card {
            background: var(--white);
            border: 1.5px solid var(--border);
            border-radius: 1.25rem;
            box-shadow: 0 20px 40px -10px rgba(4, 48, 73, 0.08);
            max-width: 720px;
            width: 100%;
            overflow: hidden;
        }

        .notice-banner {
            background: linear-gradient(135deg, #fff7ed 0%, #ffedd5 100%);
            border-bottom: 1.5px solid #fed7aa;
            padding: 1rem 1.75rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .notice-banner-title {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            color: #c2410c;
            font-weight: 700;
            font-size: 0.95rem;
        }

        .notice-banner-tag {
            background: #c2410c;
            color: #ffffff;
            font-size: 0.725rem;
            font-weight: 700;
            padding: 0.25rem 0.65rem;
            border-radius: 9999px;
            text-transform: uppercase;
        }

        .card-body {
            padding: 2.75rem 2.25rem;
        }

        .hero-illustration {
            width: 84px;
            height: 84px;
            margin: 0 auto 1.5rem;
            background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);
            border: 2px solid #93c5fd;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #2563eb;
            box-shadow: 0 12px 25px -5px rgba(37, 99, 235, 0.25);
            animation: floatHero 3.5s ease-in-out infinite alternate;
        }

        @keyframes floatHero {
            0% { transform: translateY(0); }
            100% { transform: translateY(-6px); }
        }

        .main-heading {
            font-size: 1.65rem;
            font-weight: 700;
            color: var(--navy);
            text-align: center;
            margin-bottom: 1.5rem;
            font-family: var(--font-display);
        }

        .notice-box-primary {
            background: linear-gradient(135deg, #f0f7ff 0%, #e0f2fe 100%);
            border: 1px solid #bfdbfe;
            border-left: 5px solid #2563eb;
            border-radius: 0.85rem;
            padding: 1.35rem 1.5rem;
            margin-bottom: 1.25rem;
            text-align: left;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.06);
        }

        .notice-box-primary h3 {
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #1d4ed8;
            margin-bottom: 0.4rem;
            font-weight: 700;
        }

        .notice-box-primary p {
            font-size: 0.98rem;
            line-height: 1.65;
            color: #1e293b;
        }

        .notice-box-secondary {
            background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%);
            border: 1px solid #fed7aa;
            border-left: 5px solid #ea580c;
            border-radius: 0.85rem;
            padding: 1.25rem 1.5rem;
            margin-bottom: 2rem;
            text-align: left;
            box-shadow: 0 4px 12px rgba(234, 88, 12, 0.06);
        }

        .notice-box-secondary h3 {
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #c2410c;
            margin-bottom: 0.4rem;
            font-weight: 700;
        }

        .notice-box-secondary p {
            font-size: 0.925rem;
            line-height: 1.6;
            color: #7c2d12;
        }

        .action-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.65rem;
            padding: 0.95rem 1.85rem;
            border-radius: 0.85rem;
            font-size: 0.95rem;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
            border: none;
            outline: none;
        }

        .btn-primary {
            background: linear-gradient(135deg, #1e3a5f 0%, #2563eb 100%);
            color: #ffffff;
            box-shadow: 0 6px 18px rgba(37, 99, 235, 0.35);
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #1d4ed8 0%, #1e40af 100%);
            transform: translateY(-2px);
            box-shadow: 0 10px 22px rgba(37, 99, 235, 0.45);
        }

        .btn-secondary {
            background: linear-gradient(135deg, #ea580c 0%, #e28a16 100%);
            color: #ffffff;
            box-shadow: 0 6px 18px rgba(226, 138, 22, 0.35);
        }

        .btn-secondary:hover {
            background: linear-gradient(135deg, #c2410c 0%, #d97706 100%);
            transform: translateY(-2px);
            box-shadow: 0 10px 22px rgba(226, 138, 22, 0.45);
        }

        .helpdesk-box {
            margin-top: 2rem;
            padding-top: 1.5rem;
            border-top: 1.5px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-around;
            flex-wrap: wrap;
            gap: 1rem;
            font-size: 0.825rem;
            color: var(--ink-secondary);
        }

        .help-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .help-item strong {
            color: var(--navy);
        }

        /* EXACT PROJECT FOOTER BAR STYLING */
        .site-footer {
            background: #042840;
            color: #ffffff;
            padding: 0.65rem 1.5rem;
            font-size: 0.75rem;
            width: 100%;
            border-top: 1px solid #06395b;
        }

        .footer-inner {
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: relative;
        }

        .footer-text {
            flex: 1;
            text-align: center;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }

        .owner-line {
            font-size: 0.725rem;
            color: #ffffff;
            margin-bottom: 0.25rem;
            letter-spacing: 0.2px;
        }

        .policy-line {
            font-size: 0.7rem;
            color: #ffffff;
            font-weight: 500;
        }

        .policy-line a {
            text-decoration: none;
            font-weight: 600;
            margin: 0 0.15rem;
        }

        .policy-line a:hover {
            text-decoration: underline;
        }

        .link-disclaimer { color: #facc15 !important; }
        .link-copyright  { color: #f472b6 !important; }
        .link-privacy    { color: #22c55e !important; }
        .link-hyperlink  { color: #e879f9 !important; }
        .link-terms      { color: #a3e635 !important; }

        .nic-brand-box {
            flex-shrink: 0;
            margin-left: 1rem;
        }

        .nic-logo-badge {
            display: flex;
            align-items: center;
            gap: 0.4rem;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
        }

        .nic-text-bold {
            font-size: 1.1rem;
            font-weight: 900;
            color: #ffffff;
            letter-spacing: 0.5px;
            font-family: Arial, sans-serif;
            border-right: 1px solid rgba(255, 255, 255, 0.3);
            padding-right: 0.4rem;
            line-height: 1;
        }

        .nic-sub-text {
            font-size: 0.48rem;
            font-weight: 800;
            color: #93c5fd;
            line-height: 1.05;
            letter-spacing: 0.2px;
        }

        @media (max-width: 768px) {
            .footer-inner { flex-direction: column; text-align: center; gap: 0.5rem; }
            .nic-brand-box { margin-left: 0; }
        }


        @media (max-width: 640px) {
            .header-inner { flex-direction: column; text-align: center; }
            .header-left { flex-direction: column; }
            .card-body { padding: 1.75rem 1.25rem; }
            .action-buttons { flex-direction: column; }
            .helpdesk-box { flex-direction: column; align-items: center; }
        }
    </style>
</head>
<body>

    <!-- TRICOLOR BAR -->
    <div class="tricolor-bar" aria-hidden="true"><span></span><span></span><span></span></div>

    <!-- EXACT PROJECT SITE HEADER -->
    <header class="site-header">
        <div class="header-inner">
            <div class="header-left">
                <div class="emblem-wrap">
                    <img src="{{ asset('images/Emblem_of_India.png') }}" alt="State Emblem of India"
                        onerror="this.outerHTML='<div class=&quot;emblem-fallback&quot; aria-hidden=&quot;true&quot;>⚖️</div>'" />
                </div>
                <div class="header-identity">
                    <div class="dept-label">Government of West Bengal</div>
                    <h1>Family Level Data Collection Portal</h1>
                    <p class="sub-dept">Women and Child Development & Social Welfare Department</p>
                </div>
            </div>

            <div class="portal-badge">
                <span class="live-dot"></span>
                <span>Maintenance Mode</span>
            </div>
        </div>
    </header>

    <!-- MAIN CONTENT -->
    <main class="main-wrapper">
        <div class="notice-card">
            
            <div class="notice-banner">
                <div class="notice-banner-title">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" 
                            d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                    <span>Official System Notice</span>
                </div>
                <span class="notice-banner-tag">System Upgrade</span>
            </div>

            <div class="card-body">
                
                <div class="hero-illustration">
                    <svg width="40" height="40" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" 
                            d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </div>

                <h2 class="main-heading">Service Temporarily Unavailable</h2>

                <div class="notice-box-primary">
                    <h3>Scheduled System Maintenance</h3>
                    <p>
                        The Family Level Data Collection Portal is currently undergoing routine server maintenance and performance optimization to enhance system speed and security.
                    </p>
                </div>

                <div class="notice-box-secondary">
                    <h3>Service Restoration Notice</h3>
                    <p>
                        Normal portal operations and services will be fully restored shortly. We sincerely appreciate your patience and cooperation during this maintenance period.
                    </p>
                </div>

                <div class="action-buttons">
                    <button type="button" class="btn btn-primary" onclick="refreshPage()">
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" id="spinIcon">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 1121.21 10H16.5" />
                        </svg>
                        <span>Retry Connection</span>
                    </button>

                    <a href="{{ url('/') }}" class="btn btn-secondary">
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                        </svg>
                        <span>Return to Home Dashboard</span>
                    </a>
                </div>

                <div class="helpdesk-box">
                    <div class="help-item">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h32a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V5z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7l9 6 9-6"/></svg>
                        <span>Support Email: <strong>sr.helpdesk2026@gmail.com</strong></span>
                    </div>
                    <div class="help-item">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                        <span>Contact: <strong>+91-6289452694</strong></span>
                    </div>
                </div>

            </div>
        </div>
    </main>

    <!-- OFFICIAL EXACT PROJECT FOOTER -->
    <footer class="site-footer">
        <div class="footer-inner">
            <div class="footer-text">
                <p class="owner-line">
                    This site is designed by National Informatics Centre (NIC). Content, DATA, Process and Operation owned and maintained by Finance Department, Government of West Bengal
                </p>
                <p class="policy-line">
                    Best Viewed in Google Chrome | 
                    <a href="javascript:void(0)" class="link-disclaimer">Legal Disclaimer</a> | 
                    <a href="javascript:void(0)" class="link-copyright">Copyright Policy</a> | 
                    <a href="javascript:void(0)" class="link-privacy">Privacy Policy</a> | 
                    <a href="javascript:void(0)" class="link-hyperlink">Hyperlink Policy</a> | 
                    <a href="javascript:void(0)" class="link-terms">Terms &amp; Condition</a>
                </p>
            </div>

            <div class="nic-brand-box">
                <div class="nic-logo-badge">
                    <span class="nic-text-bold">NIC</span>
                    <span class="nic-sub-text">NATIONAL<br>INFORMATICS<br>CENTRE</span>
                </div>
            </div>
        </div>
    </footer>

    <script>

        function refreshPage() {
            const icon = document.getElementById('spinIcon');
            if (icon) {
                icon.style.transition = 'transform 0.5s ease';
                icon.style.transform = 'rotate(360deg)';
            }
            setTimeout(() => {
                window.location.reload();
            }, 300);
        }
    </script>

</body>
</html>

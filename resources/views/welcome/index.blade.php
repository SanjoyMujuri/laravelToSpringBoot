<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Family Level Data Collection Portal – Govt. of West Bengal</title>

    <style>
        /* ════ LOCAL FONT HOSTING ════════════════════════════════════ */
        /* Make sure you download these .woff2 files and put them in a 'fonts' folder */

        @font-face {
            font-family: 'DM Sans';
            font-style: normal;
            font-weight: 400;
            src: url('./fonts/dm-sans-v11-latin-regular.woff2') format('woff2');
        }

        @font-face {
            font-family: 'DM Sans';
            font-style: normal;
            font-weight: 500;
            src: url('./fonts/dm-sans-v11-latin-500.woff2') format('woff2');
        }

        @font-face {
            font-family: 'DM Sans';
            font-style: normal;
            font-weight: 600;
            src: url('./fonts/dm-sans-v11-latin-600.woff2') format('woff2');
        }

        @font-face {
            font-family: 'DM Mono';
            font-style: normal;
            font-weight: 400;
            src: url('./fonts/dm-mono-v13-latin-regular.woff2') format('woff2');
        }

        @font-face {
            font-family: 'Noto Serif';
            font-style: normal;
            font-weight: 400;
            src: url('./fonts/noto-serif-v21-latin-regular.woff2') format('woff2');
        }

        @font-face {
            font-family: 'Noto Serif';
            font-style: normal;
            font-weight: 600;
            src: url('./fonts/noto-serif-v21-latin-600.woff2') format('woff2');
        }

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
            --red-danger: #C0392B;
            --red-bg: #FDF3F2;
            --success: #1B6B3A;

            /* Fallback to secure system fonts if local .woff2 files are missing */
            --font-display: 'Noto Serif', Georgia, "Times New Roman", serif;
            --font-body: 'DM Sans', system-ui, -apple-system, sans-serif;
            --font-mono: 'DM Mono', ui-monospace, monospace;

            --ease-out: cubic-bezier(0.16, 1, 0.3, 1);
            --ease-spring: cubic-bezier(0.34, 1.56, 0.64, 1);
        }

        *,
        *::before,
        *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            font-family: var(--font-body);
            color: var(--ink);
            background-image: url("{{ asset('images/bg.webp') }}");
            background-repeat: no-repeat;
            background-position: center center;
            background-attachment: fixed;
            background-size: cover;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            overflow-x: hidden;
        }

        /* SKIP LINK */
        .skip-link {
            position: absolute;
            top: -100px;
            left: 1rem;
            background: var(--navy);
            color: #fff;
            padding: 0.5rem 1rem;
            border-radius: 0 0 8px 8px;
            font-size: 0.875rem;
            z-index: 999;
            transition: top 0.2s;
        }

        .skip-link:focus {
            top: 0;
            outline: 3px solid var(--saffron);
        }

        /* TRICOLOR */
        .tricolor-bar {
            display: flex;
            height: 6px;
            width: 100%;
        }

        .tricolor-bar span:nth-child(1) {
            flex: 1;
            background: var(--saffron);
        }

        .tricolor-bar span:nth-child(2) {
            flex: 1;
            background: #fff;
            border-top: 0.5px solid #ddd;
            border-bottom: 0.5px solid #ddd;
        }

        .tricolor-bar span:nth-child(3) {
            flex: 1;
            background: #138808;
        }

        /* HEADER */
        .site-header {
            background: var(--white);
            border-bottom: 1.5px solid var(--border);
            position: relative;
            z-index: 100;
            padding: 0.875rem 0;
        }

        .header-inner {
            max-width: 1280px;
            margin: 0 auto;
            padding: 0 2rem;
            display: grid;
            grid-template-columns: auto 1fr auto;
            align-items: center;
            gap: 1.5rem;
        }

        /* Updated Emblem Size */
        .emblem-wrap {
            width: 90px;
            height: 108px;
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

        /* Updated Fallback Size */
        .emblem-fallback {
            width: 86px;
            height: 104px;
            background: var(--navy);
            border-radius: 50% 50% 45% 45%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--saffron);
            font-size: 2.5rem;
        }

        .header-identity .dept-label {
            font-size: 1.5rem;
            font-weight: 600;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: var(--saffron-dark);
            margin-bottom: 0.2rem;
        }

        .header-identity h1 {
            font-family: var(--font-display);
            font-size: 1.15rem;
            font-weight: 600;
            color: var(--navy);
            line-height: 1.25;
        }

        .header-identity .sub-dept {
            font-size: 1.1rem;
            color: var(--ink-secondary);
            margin-top: 0.2rem;
        }

        .header-meta {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 0.5rem;
        }

        .portal-badge {
            background: var(--navy);
            color: var(--white);
            padding: 0.375rem 1rem;
            border-radius: 6px;
            font-family: var(--font-display);
            font-size: 0.8rem;
            font-style: italic;
        }

        .scheme-tag {
            font-size: 0.75rem;
            font-weight: 500;
            color: var(--saffron-dark);
            letter-spacing: 0.04em;
        }

        /* HERO CAROUSEL */
        .hero {
            position: relative;
            width: 100%;
            overflow: hidden;
            background: #FFF5E6;
        }

        .hero-track {
            display: flex;
            transition: transform 0.75s cubic-bezier(0.77, 0, 0.175, 1);
            will-change: transform;
        }

        .hero-slide {
            min-width: 100%;
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }

        .slide-img {
            display: block;
            width: 100%;
            height: auto;
            object-fit: contain;
            object-position: center top;
            transform: scale(1.015);
            transition: transform 8s ease-out;
        }

        .hero-slide.active .slide-img {
            transform: scale(1.0);
        }

        .slide-stats-bar {
            display: flex;
            justify-content: center;
            gap: 0;
            background: #3B1A06;
            border-top: 3px solid var(--saffron);
        }

        .stat-cell {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem 2rem;
            border-right: 1px solid rgba(255, 255, 255, 0.1);
            text-align: left;
        }

        .stat-cell:last-child {
            border-right: none;
        }

        .stat-icon {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: rgba(255, 153, 51, 0.18);
            border: 1.5px solid rgba(255, 153, 51, 0.35);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            color: var(--saffron);
            font-size: 1rem;
        }

        .stat-num {
            font-family: var(--font-display);
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--saffron);
            line-height: 1;
            display: block;
        }

        .stat-label {
            font-size: 0.68rem;
            color: rgba(255, 255, 255, 0.55);
            font-weight: 500;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            display: block;
            margin-top: 0.2rem;
        }

        .carousel-nav {
            position: absolute;
            top: 40%;
            transform: translateY(-50%);
            z-index: 10;
            width: 44px;
            height: 44px;
            background: rgba(255, 255, 255, 0.85);
            border: 1px solid rgba(0, 0, 0, 0.12);
            border-radius: 50%;
            cursor: pointer;
            color: #3B1A06;
            font-size: 1.1rem;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.15);
        }

        .carousel-nav:hover {
            background: var(--saffron);
            color: white;
            border-color: var(--saffron);
        }

        .carousel-nav.prev {
            left: 1rem;
        }

        .carousel-nav.next {
            right: 1rem;
        }

        .carousel-dots {
            position: absolute;
            bottom: 3.5rem;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            gap: 0.5rem;
            z-index: 10;
            align-items: center;
        }

        .dot {
            height: 3px;
            background: rgba(0, 0, 0, 0.2);
            border-radius: 2px;
            cursor: pointer;
            transition: all 0.4s var(--ease-out);
            width: 20px;
        }

        .dot.active {
            background: var(--saffron);
            width: 44px;
        }

        .slide-progress {
            position: absolute;
            bottom: 0;
            left: 0;
            height: 3px;
            background: var(--saffron);
            z-index: 10;
            width: 0%;
        }

        .slide-progress.run {
            transition: width 5.2s linear;
            width: 100%;
        }

        .slide-counter {
            position: absolute;
            bottom: 1.5rem;
            right: 1.5rem;
            z-index: 3;
            font-family: var(--font-mono);
            font-size: 0.72rem;
            color: rgba(0, 0, 0, 0.3);
            letter-spacing: 0.05em;
            background: rgba(255, 255, 255, 0.6);
            padding: 0.2rem 0.5rem;
            border-radius: 4px;
        }

        .slide-counter span {
            color: rgba(0, 0, 0, 0.6);
        }

        /* MAIN CONTENT */
        #main-content {
            flex: 1;
            background: rgba(255, 221, 183, 0.25);
            backdrop-filter: blur(2px);
            -webkit-backdrop-filter: blur(2px);
            background-size: cover;
        }

        .section-intro {
            text-align: center;
            padding: 4rem 2rem 2.5rem;
            max-width: 580px;
            margin: 0 auto;
        }

        .section-intro .eyebrow {
            font-size: 0.7rem;
            font-weight: 600;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: var(--saffron-dark);
            margin-bottom: 0.75rem;
        }

        .section-intro h2 {
            font-family: var(--font-display);
            font-size: 1.6rem;
            font-weight: 600;
            color: var(--navy);
            margin-bottom: 0.75rem;
            line-height: 1.3;
        }

        .section-intro p {
            font-size: 0.9rem;
            color: var(--ink-secondary);
            line-height: 1.75;
        }

        .cards-section {
            max-width: 960px;
            margin: 0 auto;
            padding: 0 2rem 3rem;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
        }

        @media (max-width: 680px) {
            .cards-section {
                grid-template-columns: 1fr;
            }

            .header-inner {
                grid-template-columns: auto 1fr;
            }

            .header-meta {
                display: none;
            }

            .stat-cell:nth-child(3),
            .stat-cell:nth-child(4) {
                display: none;
            }
        }

        .portal-card {
            background: rgba(255, 255, 255, 0.6);
            backdrop-filter: blur(32px) saturate(150%);
            -webkit-backdrop-filter: blur(32px) saturate(150%);
            border-radius: 24px;
            border: 1px solid rgba(255, 255, 255, 0.4);
            overflow: hidden;
            transition: transform 0.3s var(--ease-out), box-shadow 0.3s;
            display: flex;
            flex-direction: column;
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.08), inset 0 1px 0 rgba(255, 255, 255, 0.6);
        }

        .portal-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 40px rgba(33, 89, 158, 0.1);
        }

        .portal-card.citizen:hover {
            border-color: var(--saffron);
        }

        .portal-card.officer:hover {
            border-color: var(--navy);
        }

        .card-header {
            padding: 1.75rem 2rem 1.5rem;
            position: relative;
            overflow: hidden;
        }

        .citizen .card-header {
            background: transparent;
            border-bottom: 1px solid rgba(255, 224, 178, 0.3);
        }

        .officer .card-header {
            background: transparent;
            border-bottom: 1px solid rgba(191, 207, 224, 0.3);
        }

        .card-header-deco {
            position: absolute;
            top: -20px;
            right: -20px;
            width: 100px;
            height: 100px;
            border-radius: 50%;
            opacity: 0.08;
        }

        .citizen .card-header-deco {
            background: var(--saffron);
        }

        .officer .card-header-deco {
            background: var(--navy);
        }

        .card-icon {
            width: 52px;
            height: 52px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1rem;
        }

        .citizen .card-icon {
            background: rgba(255, 153, 51, 0.12);
            color: var(--saffron-dark);
            border: 1.5px solid rgba(255, 153, 51, 0.2);
        }

        .officer .card-icon {
            background: rgba(15, 39, 68, 0.07);
            color: var(--navy);
            border: 1.5px solid rgba(15, 39, 68, 0.12);
        }

        .card-label {
            font-size: 0.67rem;
            font-weight: 600;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            margin-bottom: 0.4rem;
        }

        .citizen .card-label {
            color: var(--saffron-dark);
        }

        .officer .card-label {
            color: var(--navy-light);
        }

        .card-title {
            font-family: var(--font-display);
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--ink);
        }

        .card-body {
            padding: 1.5rem 2rem;
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .card-desc {
            font-size: 0.875rem;
            color: var(--ink-secondary);
            line-height: 1.7;
        }

        .card-features {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .card-features li {
            display: flex;
            align-items: center;
            gap: 0.625rem;
            font-size: 0.82rem;
            color: var(--ink-secondary);
        }

        .feature-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            flex-shrink: 0;
        }

        .citizen .feature-dot {
            background: var(--saffron);
        }

        .officer .feature-dot {
            background: var(--navy-light);
        }

        .card-footer {
            padding: 1.25rem 2rem 1.75rem;
            border-top: 1px solid rgba(255, 255, 255, 0.5);
        }

        .portal-btn {
            width: 100%;
            padding: 0.75rem 1.25rem;
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.4);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            font-family: var(--font-body);
            font-size: 0.875rem;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            transition: all 0.25s var(--ease-out);
            letter-spacing: 0.01em;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            position: relative;
            overflow: hidden;
        }

        .portal-btn::after {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 50%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.5), transparent);
            transform: skewX(-20deg);
            animation: shine 4s infinite;
        }

        @keyframes shine {
            0% {
                left: -100%;
            }

            20% {
                left: 200%;
            }

            100% {
                left: 200%;
            }
        }

        .citizen .portal-btn {
            background: rgba(255, 255, 255, 0.2);
            color: var(--saffron-dark);
        }

        .citizen .portal-btn:hover {
            background: rgba(255, 255, 255, 0.35);
            transform: scale(1.01);
            border-color: rgba(255, 255, 255, 0.6);
        }

        .officer .portal-btn {
            background: rgba(255, 255, 255, 0.2);
            color: var(--navy);
        }

        .officer .portal-btn:hover {
            background: rgba(255, 255, 255, 0.35);
            transform: scale(1.01);
            border-color: rgba(255, 255, 255, 0.6);
        }

        .btn-arrow {
            transition: transform 0.2s var(--ease-spring);
        }

        .portal-btn:hover .btn-arrow {
            transform: translateX(4px);
        }

        /* Notice */
        .notice-section {
            max-width: 960px;
            margin: 0 auto;
            padding: 0 2rem 4rem;
        }

        .notice-box {
            border: 1.5px solid #F5C6C2;
            border-radius: 12px;
            background: var(--red-bg);
            overflow: hidden;
        }

        .notice-header {
            background: #F5E8E7;
            border-bottom: 1px solid #F5C6C2;
            padding: 0.75rem 1.25rem;
            display: flex;
            align-items: center;
            gap: 0.625rem;
        }

        .notice-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: var(--red-danger);
            animation: pulse-red 2s ease-in-out infinite;
        }

        @keyframes pulse-red {

            0%,
            100% {
                opacity: 1
            }

            50% {
                opacity: 0.3
            }
        }

        .notice-heading {
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: var(--red-danger);
        }

        .notice-body {
            padding: 1.25rem;
            display: flex;
            gap: 1rem;
        }

        .notice-text {
            font-size: 0.845rem;
            color: #7B1A1A;
            line-height: 1.7;
        }

        .notice-text strong {
            font-weight: 600;
        }

        .ip-display {
            font-family: var(--font-mono);
            font-size: 0.8rem;
            background: rgba(192, 57, 43, 0.1);
            border: 1px solid rgba(192, 57, 43, 0.2);
            border-radius: 4px;
            padding: 0.1rem 0.4rem;
            color: var(--red-danger);
        }

        /* FOOTER */
        .site-footer {
            background: var(--navy);
            color: #ffffff;
            padding: 0.75rem 1rem;
            text-align: center;
            font-family: var(--font-body), sans-serif;
        }

        .footer-content {
            max-width: 1280px;
            margin: 0 auto;
            font-size: 0.85rem;
            line-height: 1.2;
        }

        .footer-links-row {
            margin-top: 0.4rem;
        }

        .footer-links-row a {
            text-decoration: none;
        }

        .footer-links-row a:hover {
            text-decoration: underline;
        }

        .link-disclaimer {
            color: #FFFF00;
        }

        .link-copyright {
            color: #FFB6C1;
        }

        .link-privacy {
            color: #00FF00;
        }

        .link-hyperlink {
            color: #FF69B4;
        }

        .link-terms {
            color: #ADFF2F;
        }

        /* MODAL */
        .modal-wrap {
            position: fixed;
            inset: 0;
            background: rgba(10, 20, 40, 0.65);
            backdrop-filter: blur(6px);
            z-index: 200;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.3s;
        }

        .modal-wrap.open {
            opacity: 1;
            pointer-events: auto;
        }

        .modal-box {
            background: var(--white);
            border-radius: 20px;
            width: 100%;
            max-width: 420px;
            overflow: hidden;
            transform: scale(0.95) translateY(16px);
            transition: transform 0.3s var(--ease-out);
            box-shadow: 0 40px 80px rgba(10, 20, 40, 0.3);
        }

        .modal-wrap.open .modal-box {
            transform: scale(1) translateY(0);
        }

        .modal-head {
            padding: 1.5rem 1.5rem 1.25rem;
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 1rem;
            border-bottom: 1px solid var(--border);
        }

        .modal-head-label {
            font-size: 0.68rem;
            font-weight: 700;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: var(--ink-muted);
            margin-bottom: 0.3rem;
        }

        .modal-title {
            font-family: var(--font-display);
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--ink);
        }

        .modal-close {
            background: var(--border);
            border: none;
            border-radius: 50%;
            width: 32px;
            height: 32px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            color: var(--ink-secondary);
            flex-shrink: 0;
            transition: background 0.2s;
        }

        .modal-close:hover {
            background: #DDD;
        }

        .modal-body {
            padding: 1.5rem;
        }

        .form-field {
            margin-bottom: 1.125rem;
        }

        .form-field label {
            display: block;
            font-size: 0.8rem;
            font-weight: 500;
            color: var(--ink-secondary);
            margin-bottom: 0.4rem;
        }

        .form-field input {
            width: 100%;
            padding: 0.625rem 0.875rem;
            border: 1.5px solid var(--border-strong);
            border-radius: 8px;
            font-family: var(--font-body);
            font-size: 0.9rem;
            color: var(--ink);
            outline: none;
            transition: border-color 0.2s;
        }

        .form-field input:focus {
            border-color: var(--saffron);
            box-shadow: 0 0 0 3px rgba(255, 153, 51, 0.15);
        }

        .form-submit {
            width: 100%;
            padding: 0.75rem;
            border-radius: 10px;
            border: none;
            font-family: var(--font-body);
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            color: var(--white);
            margin-top: 0.5rem;
            transition: all 0.2s;
        }

        .form-submit:hover {
            filter: brightness(1.08);
        }

        .citizen-submit {
            background: var(--saffron);
        }

        .officer-submit {
            background: var(--navy);
        }

        .modal-security-note {
            display: flex;
            align-items: center;
            gap: 0.4rem;
            font-size: 0.72rem;
            color: var(--success);
            margin-top: 0.875rem;
            padding-top: 0.875rem;
            border-top: 1px solid var(--border);
        }
    </style>
    @include('partials.anti_inspect')
</head>

<body>

    <a href="#main-content" class="skip-link">Skip to main content</a>
    <div class="tricolor-bar" aria-hidden="true"><span></span><span></span><span></span></div>

    <header class="site-header">
        <div class="header-inner">
            <div class="emblem-wrap">
                <img src="{{ asset('images/Emblem_of_India.png') }}" alt="State Emblem of India"
                    onerror="this.outerHTML='<div class=&quot;emblem-fallback&quot; aria-hidden=&quot;true&quot;>⚖️</div>'" />
            </div>
            <div class="header-identity">
                <div class="dept-label">Government of West Bengal</div>
                <p class="sub-dept">Family Level Data Collection &nbsp;·&nbsp; <b>Family Level Data Collection
                        Form</b></p>
            </div>
            <div class="header-meta">
            </div>
        </div>
    </header>

    <main id="main-content">
        <div style="height: 5rem;">
        </div>

        <div class="cards-section">
            <div class="portal-card citizen" role="article" tabindex="0"
                onkeydown="if(event.key==='Enter')openModal('citizen')">
                <div class="card-header">
                    <div class="card-header-deco" aria-hidden="true"></div>
                    <div class="card-icon" aria-hidden="true">
                        <svg width="26" height="26" fill="currentColor" viewBox="0 0 24 24">
                            <path
                                d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 3c1.66 0 3 1.34 3 3s-1.34 3-3 3-3-1.34-3-3 1.34-3 3-3zm0 14.2c-2.5 0-4.71-1.28-6-3.22.03-1.99 4-3.08 6-3.08 1.99 0 5.97 1.09 6 3.08-1.29 1.94-3.5 3.22-6 3.22z" />
                        </svg>
                    </div>
                    <div class="card-label">Public Access</div>
                    <h3 class="card-title">Citizen / Family Login</h3>
                </div>
                <div class="card-body">
                    <p style="text-align: justify;">For citizen applying for themselves and family members. Login and
                        register with mobile number and
                        OTP.</p>
                </div>
                <div class="card-footer">
                    <button class="portal-btn" onclick="window.location.href='https://socialregistry.wb.gov.in/citizen'"
                        aria-label="Access Citizen Portal">
                        Access Citizen Portal
                        <svg class="btn-arrow" width="16" height="16" fill="currentColor" viewBox="0 0 24 24"
                            aria-hidden="true">
                            <path
                                d="M5 13h11.17l-4.88 4.88c-.39.39-.39 1.03 0 1.42.39.39 1.02.39 1.41 0l6.59-6.59c.39-.39.39-1.02 0-1.41l-6.58-6.6a.996.996 0 10-1.41 1.41l4.88 4.88H5c-.55 0-1 .45-1 1s.45 1 1 1z" />
                        </svg>
                    </button>
                </div>
            </div>

            <div class="portal-card officer" role="article" tabindex="0"
                onkeydown="if(event.key==='Enter')openModal('officer')">
                <div class="card-header">
                    <div class="card-header-deco" aria-hidden="true"></div>
                    <div class="card-icon" aria-hidden="true">
                        <svg width="26" height="26" fill="currentColor" viewBox="0 0 24 24">
                            <path
                                d="M11 9v2H5v4h2v-2h10v2h2v-4H13V9h-2zm-2-6h6v6H9V3zM2 15h6v6H2v-6zm14 0h6v6h-6v-6z" />
                        </svg>
                    </div>
                    <div class="card-label">Restricted — Authorised Personnel Only</div>
                    <h3 class="card-title">Department Officer Login</h3>
                </div>
                <div class="card-body">
                    <p style="text-align: justify;">For authorised department officials. Login using registered
                        credentials.</p>

                </div>
                <div class="card-footer">
                    <button class="portal-btn"
                        onclick="window.location.href='https://socialregistry.wb.gov.in/admintest/login'"
                        aria-label="Access Citizen Portal">
                        Access Department Officer
                        <svg class="btn-arrow" width="16" height="16" fill="currentColor" viewBox="0 0 24 24"
                            aria-hidden="true">
                            <path
                                d="M5 13h11.17l-4.88 4.88c-.39.39-.39 1.03 0 1.42.39.39 1.02.39 1.41 0l6.59-6.59c.39-.39.39-1.02 0-1.41l-6.58-6.6a.996.996 0 10-1.41 1.41l4.88 4.88H5c-.55 0-1 .45-1 1s.45 1 1 1z" />
                        </svg>
                    </button>
                </div>
            </div>

        </div>
    </main>

    <footer class="site-footer">
        <div class="footer-content">
            <div>This website is designed and developed by NIC. Website Content and data is maintained by Government of
                West Bengal.</div>
            <!-- <div class="footer-links-row">
                Best Viewed in Google Chrome |
                <a href="#" class="link-disclaimer">Legal Disclaimer</a> |
                <a href="#" class="link-copyright">Copyright Policy</a> |
                <a href="#" class="link-privacy">Privacy Policy</a> |
                <a href="#" class="link-hyperlink">Hyperlink Policy</a> |
                <a href="#" class="link-terms">Terms &amp; Condition</a>
            </div> -->
        </div>
    </footer>

    <div class="modal-wrap" id="modalWrap" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
        <div class="modal-box">
            <div class="modal-head">
                <div>
                    <div class="modal-head-label" id="modalLabel">Secure Authentication</div>
                    <div class="modal-title" id="modalTitle">Portal Login</div>
                </div>
                <button class="modal-close" onclick="closeModal()" aria-label="Close">&#10005;</button>
            </div>
            <div class="modal-body">
                <div class="form-field">
                    <label for="loginId">Username / Government ID</label>
                    <input type="text" id="loginId" placeholder="Enter your ID" autocomplete="username">
                </div>
                <div class="form-field">
                    <label for="loginPass">Password</label>
                    <input type="password" id="loginPass" placeholder="••••••••" autocomplete="current-password">
                </div>
                <button class="form-submit" id="modalSubmit" onclick="handleLogin()">Proceed to Secure Portal</button>
                <div class="modal-security-note">
                    <svg width="14" height="14" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path
                            d="M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zm-6 9c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zm3.1-9H8.9V6c0-1.71 1.39-3.1 3.1-3.1 1.71 0 3.1 1.39 3.1 3.1v2z" />
                    </svg>
                    Secured with 256-bit TLS encryption &nbsp;·&nbsp; NIC hosted infrastructure
                </div>
            </div>
        </div>
        <div style="position: absolute; bottom: 2rem; left: 0; width: 100%; text-align: center; pointer-events: none;">
            <p style="display: inline-flex; align-items: center; justify-content: center; background: rgba(10, 20, 40, 0.4); padding: 0.4rem 1rem; border-radius: 20px; border: 1px solid rgba(255, 255, 255, 0.1); font-family: var(--font-mono, monospace); font-size: 0.7rem; color: rgba(255, 255, 255, 0.7); letter-spacing: 0.1em; text-transform: uppercase; backdrop-filter: blur(8px); -webkit-backdrop-filter: blur(8px); box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);">
                <span style="display: inline-block; width: 6px; height: 6px; background: #2ecc71; border-radius: 50%; margin-right: 8px; box-shadow: 0 0 8px #2ecc71;"></span>
                NODE: {{ env('APP_SERVER', 'LOCAL') }}
            </p>
        </div>
    </div>

    <script>
        // ── CAROUSEL ──────────────────────────────────────────────
        const slides = document.querySelectorAll('.hero-slide');
        const dots = document.querySelectorAll('.dot');
        const track = document.getElementById('heroTrack');
        const progressEl = document.getElementById('slideProgress');
        const TOTAL = 3;
        let cur = 0,
            autoTimer, progResetTimer;

        function updateCarousel(instant) {
            track.style.transition = instant ?
                'none' :
                'transform 0.75s cubic-bezier(0.77, 0, 0.175, 1)';
            track.style.transform = `translateX(-${cur * 100}%)`;

            slides.forEach((s, i) => s.classList.toggle('active', i === cur));
            dots.forEach((d, i) => {
                d.classList.toggle('active', i === cur);
                d.setAttribute('aria-selected', i === cur);
            });

            ['cNum', 'cNum2', 'cNum3'].forEach(id => {
                const el = document.getElementById(id);
                if (el) el.textContent = String(cur + 1).padStart(2, '0');
            });

            startProgress();
        }

        function startProgress() {
            if (!progressEl) return;
            progressEl.classList.remove('run');
            progressEl.style.transition = 'none';
            progressEl.style.width = '0%';
            clearTimeout(progResetTimer);
            progResetTimer = setTimeout(() => progressEl.classList.add('run'), 60);
        }

        function slide(dir) {
            cur = (cur + dir + TOTAL) % TOTAL;
            updateCarousel();
            resetAuto();
        }

        function goTo(n) {
            cur = n;
            updateCarousel();
            resetAuto();
        }

        function resetAuto() {
            clearInterval(autoTimer);
            autoTimer = setInterval(() => {
                cur = (cur + 1) % TOTAL;
                updateCarousel();
            }, 5200);
        }

        if (track) {
            resetAuto();
            updateCarousel(true);
        }

        // Keyboard
        document.querySelectorAll('.dot').forEach((d, i) =>
            d.addEventListener('keydown', e => {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    goTo(i);
                }
            })
        );
        document.addEventListener('keydown', e => {
            if (e.key === 'ArrowLeft') slide(-1);
            if (e.key === 'ArrowRight') slide(1);
        });

        // Touch/swipe
        let touchX = null;
        const hero = document.querySelector('.hero');
        if (hero) {
            hero.addEventListener('touchstart', e => {
                touchX = e.touches[0].clientX;
            }, {
                passive: true
            });
            hero.addEventListener('touchend', e => {
                if (touchX === null) return;
                const dx = e.changedTouches[0].clientX - touchX;
                if (Math.abs(dx) > 40) slide(dx < 0 ? 1 : -1);
                touchX = null;
            }, {
                passive: true
            });
        }

        // ── IP DISPLAY ────────────────────────────────────────────
        setTimeout(() => {
            const el = document.getElementById('ipDisplay');
            if (el) el.textContent = [
                Math.floor(Math.random() * 223) + 1,
                Math.floor(Math.random() * 254) + 1,
                Math.floor(Math.random() * 254) + 1,
                Math.floor(Math.random() * 254) + 1
            ].join('.');
        }, 1400);

        // ── MODAL ─────────────────────────────────────────────────
        function openModal(type) {
            const label = document.getElementById('modalLabel');
            const title = document.getElementById('modalTitle');
            const submit = document.getElementById('modalSubmit');
            if (type === 'citizen') {
                label.textContent = 'Public Access Portal';
                title.textContent = 'Citizen / Family Login';
                submit.className = 'form-submit citizen-submit';
            } else {
                label.textContent = 'Restricted — Authorised Personnel Only';
                title.textContent = 'Department Officer Login';
                submit.className = 'form-submit officer-submit';
            }
            document.getElementById('modalWrap').classList.add('open');
            setTimeout(() => document.getElementById('loginId').focus(), 100);
        }

        function closeModal() {
            document.getElementById('modalWrap').classList.remove('open');
        }

        function handleLogin() {
            alert('Login connects to NIC State SSO / Government Identity Provider backend.');
        }

        document.getElementById('modalWrap').addEventListener('click', function(e) {
            if (e.target === this) closeModal();
        });
        document.addEventListener('keydown', e => {
            if (e.key === 'Escape') closeModal();
        });
    </script>

</body>

</html>
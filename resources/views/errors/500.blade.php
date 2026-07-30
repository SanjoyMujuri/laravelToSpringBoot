<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Under Development / Maintenance</title>
    <style>
        :root {
            --c1: #4338ca;
            /* Indigo */
            --c2: #db2777;
            /* Pink */
            --c3: #0284c7;
            /* Light Blue */
            --c4: #7e22ce;
            /* Purple */
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
        }

        body {
            background-color: #f1f5f9;
            /* Slate 100 */
            color: #0f172a;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            position: relative;
        }

        /* Animated Mesh Gradient Background */
        .mesh-bg {
            position: absolute;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            overflow: hidden;
            z-index: 0;
            background: #f8fafc;
        }

        .blob {
            position: absolute;
            filter: blur(100px);
            border-radius: 50%;
            opacity: 0.5;
            animation: moveBlob 20s infinite alternate ease-in-out;
        }

        .blob-1 {
            width: 60vw;
            height: 60vw;
            background: var(--c1);
            top: -20%;
            left: -10%;
            animation-duration: 25s;
        }

        .blob-2 {
            width: 50vw;
            height: 50vw;
            background: var(--c2);
            bottom: -20%;
            right: -10%;
            animation-duration: 22s;
            animation-delay: -5s;
        }

        .blob-3 {
            width: 45vw;
            height: 45vw;
            background: var(--c3);
            top: 30%;
            left: 40%;
            animation-duration: 28s;
            animation-delay: -10s;
        }

        @keyframes moveBlob {
            0% {
                transform: translate(0, 0) scale(1);
            }

            33% {
                transform: translate(10vw, 5vh) scale(1.1);
            }

            66% {
                transform: translate(-5vw, 10vh) scale(0.9);
            }

            100% {
                transform: translate(0, 0) scale(1);
            }
        }

        /* White Noise Overlay for texture */
        .noise {
            position: absolute;
            inset: 0;
            z-index: 1;
            opacity: 0.35;
            background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 200 200' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='noiseFilter'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.7' numOctaves='3' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23noiseFilter)'/%3E%3C/svg%3E");
            mix-blend-mode: overlay;
            pointer-events: none;
        }

        /* Glass Card */
        .glass-card {
            position: relative;
            z-index: 10;
            background: rgba(255, 255, 255, 0.6);
            backdrop-filter: blur(24px);
            -webkit-backdrop-filter: blur(24px);
            border: 1px solid rgba(255, 255, 255, 0.8);
            border-radius: 2.5rem;
            padding: 4.5rem 3.5rem;
            text-align: center;
            max-width: 550px;
            width: 90%;
            box-shadow:
                0 30px 60px -12px rgba(0, 0, 0, 0.15),
                inset 0 0 0 1px rgba(255, 255, 255, 0.6);
            animation: slideUp 0.8s cubic-bezier(0.16, 1, 0.3, 1) forwards;
            opacity: 0;
            transform: translateY(40px);
        }

        @keyframes slideUp {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Animated Lock Icon */
        .icon-container {
            width: 100px;
            height: 100px;
            margin: 0 auto 2.5rem;
            background: linear-gradient(135deg, #ffffff, #f1f5f9);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow:
                0 15px 35px rgba(0, 0, 0, 0.1),
                inset 0 -3px 8px rgba(0, 0, 0, 0.05),
                inset 0 3px 8px rgba(255, 255, 255, 1);
            position: relative;
            z-index: 2;
        }

        /* Pulsing rings around icon */
        .icon-container::before,
        .icon-container::after {
            content: '';
            position: absolute;
            inset: -15px;
            border-radius: 50%;
            border: 2px solid rgba(255, 255, 255, 0.6);
            animation: pulseRings 3s cubic-bezier(0.4, 0, 0.6, 1) infinite;
            z-index: -1;
        }

        .icon-container::after {
            inset: -30px;
            animation-delay: 1.5s;
        }

        @keyframes pulseRings {
            0% {
                transform: scale(0.8);
                opacity: 1;
            }

            100% {
                transform: scale(1.5);
                opacity: 0;
            }
        }

        .icon-container svg {
            width: 45px;
            height: 45px;
            fill: none;
            stroke: var(--c1);
            stroke-width: 2;
            stroke-linecap: round;
            stroke-linejoin: round;
            animation: floatingLock 4s ease-in-out infinite;
        }

        @keyframes floatingLock {

            0%,
            100% {
                transform: translateY(0);
            }

            50% {
                transform: translateY(-6px);
            }
        }

        .tag {
            display: inline-block;
            background: rgba(67, 56, 202, 0.1);
            color: var(--c1);
            padding: 0.6rem 1.8rem;
            border-radius: 100px;
            font-size: 0.95rem;
            font-weight: 700;
            letter-spacing: 3px;
            text-transform: uppercase;
            margin-bottom: 1.5rem;
            box-shadow: 0 4px 15px rgba(67, 56, 202, 0.1);
        }

        h1 {
            font-size: 2.8rem;
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 1.2rem;
            line-height: 1.1;
            letter-spacing: -1px;
        }

        p {
            font-size: 1.15rem;
            color: #475569;
            line-height: 1.7;
            margin-bottom: 3rem;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            background: #0f172a;
            color: #fff;
            padding: 1.2rem 2.8rem;
            border-radius: 100px;
            font-size: 1.1rem;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 10px 20px -5px rgba(15, 23, 42, 0.3);
            position: relative;
            overflow: hidden;
        }

        .btn::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transform: translateX(-100%);
            transition: transform 0.5s ease;
        }

        .btn:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 30px -5px rgba(15, 23, 42, 0.4);
            background: #1e293b;
        }

        .btn:hover::before {
            transform: translateX(100%);
        }

        .btn svg {
            width: 22px;
            height: 22px;
            transition: transform 0.3s;
        }

        .btn:hover svg {
            transform: translateX(-6px);
        }

        @media (max-width: 640px) {
            .glass-card {
                padding: 3rem 1.5rem;
            }

            h1 {
                font-size: 2.2rem;
            }

            p {
                font-size: 1.05rem;
            }

            .icon-container {
                width: 85px;
                height: 85px;
                margin-bottom: 2rem;
            }

            .icon-container svg {
                width: 38px;
                height: 38px;
            }
        }
    </style>
</head>

<body>

    <div class="mesh-bg">
        <div class="blob blob-1"></div>
        <div class="blob blob-2"></div>
        <div class="blob blob-3"></div>
    </div>

    <!-- White noise overlay for a premium frosted texture -->
    <div class="noise"></div>

    <div class="glass-card">
        <div class="icon-container">
            <svg viewBox="0 0 24 24">
                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                <path d="M7 11V7a5 5 0 0110 0v4"></path>
                <circle cx="12" cy="16" r="1.5" fill="currentColor"></circle>
            </svg>
        </div>


        <h1>Under Development</h1>
        <p>The system is currently undergoing updates or maintenance. Please wait some time and try again later.<br><span style="font-size: 0.95rem; color: #64748b; margin-top: 6px; display: inline-block;">সিস্টেমের কিছু কাজ বা আপডেট চলছে। অনুগ্রহ করে কিছুক্ষণ পর আবার চেষ্টা করুন।</span></p>

        <a href="{{ url('/') }}" class="btn">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <path d="M19 12H5M12 19l-7-7 7-7" />
            </svg>
            Return to Dashboard
        </a>
    </div>

</body>

</html>
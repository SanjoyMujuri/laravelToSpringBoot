<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>419 - Page Expired</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Outfit', ui-sans-serif, system-ui, -apple-system, sans-serif;
            background: #0f172a;
            /* slate-900 */
            color: #f8fafc;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow-x: hidden;
            overflow-y: auto;
            padding: 2rem 1rem;
            position: relative;
        }

        /* Ambient animated backgrounds */
        .gradient-bg {
            position: absolute;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            overflow-x: hidden;
            overflow-y: auto;
            padding: 2rem 1rem;
            z-index: 0;
            background: #0f172a;
        }

        .gradient-circle-1 {
            position: absolute;
            top: -20%;
            left: -10%;
            width: 60vw;
            height: 60vw;
            background: radial-gradient(circle, rgba(99, 102, 241, 0.15) 0%, rgba(0, 0, 0, 0) 60%);
            /* indigo */
            border-radius: 50%;
            animation: float-1 12s ease-in-out infinite alternate;
            filter: blur(60px);
        }

        .gradient-circle-2 {
            position: absolute;
            bottom: -20%;
            right: -10%;
            width: 70vw;
            height: 70vw;
            background: radial-gradient(circle, rgba(236, 72, 153, 0.12) 0%, rgba(0, 0, 0, 0) 60%);
            /* pink */
            border-radius: 50%;
            animation: float-2 15s ease-in-out infinite alternate;
            filter: blur(60px);
        }

        @keyframes float-1 {
            0% {
                transform: translate(0, 0) scale(1);
            }

            100% {
                transform: translate(10%, 10%) scale(1.1);
            }
        }

        @keyframes float-2 {
            0% {
                transform: translate(0, 0) scale(1);
            }

            100% {
                transform: translate(-10%, -10%) scale(1.2);
            }
        }

        .container {
            position: relative;
            z-index: 10;
            text-align: center;
            padding: 3.5rem 2.5rem;
            background: rgba(30, 41, 59, 0.4);
            /* slate-800 with opacity */
            backdrop-filter: blur(24px);
            -webkit-backdrop-filter: blur(24px);
            border-radius: 1.5rem;
            border: 1px solid rgba(255, 255, 255, 0.08);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.6);
            max-width: 480px;
            width: 90%;
            animation: fadeInUp 0.8s cubic-bezier(0.2, 0.8, 0.2, 1) forwards;
            opacity: 0;
            transform: translateY(30px);
        }

        @keyframes fadeInUp {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .icon-container {
            width: 96px;
            height: 96px;
            margin: 0 auto 1.5rem;
            background: linear-gradient(135deg, #6366f1, #a855f7, #ec4899);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 10px 25px -5px rgba(168, 85, 247, 0.5);
            animation: pulse-shadow 3s infinite alternate;
        }

        @keyframes pulse-shadow {
            0% {
                box-shadow: 0 10px 25px -5px rgba(168, 85, 247, 0.4);
            }

            100% {
                box-shadow: 0 15px 35px 5px rgba(236, 72, 153, 0.5);
            }
        }

        .icon-container svg {
            width: 48px;
            height: 48px;
            color: white;
            animation: rotate-sand 5s cubic-bezier(0.68, -0.55, 0.265, 1.55) infinite;
        }

        @keyframes rotate-sand {

            0%,
            20% {
                transform: rotate(0deg);
            }

            40%,
            60% {
                transform: rotate(180deg);
            }

            80%,
            100% {
                transform: rotate(360deg);
            }
        }

        h1 {
            font-size: 2.75rem;
            font-weight: 800;
            margin-bottom: 0.5rem;
            background: linear-gradient(to right, #e2e8f0, #f8fafc);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            letter-spacing: -0.025em;
        }

        h2 {
            font-size: 1.25rem;
            font-weight: 500;
            color: #a78bfa;
            /* violet-400 */
            margin-bottom: 1.5rem;
            letter-spacing: 0.05em;
            text-transform: uppercase;
        }

        p {
            font-size: 1.05rem;
            color: #94a3b8;
            /* slate-400 */
            margin-bottom: 2.5rem;
            line-height: 1.6;
            font-weight: 300;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.75rem;
            padding: 0.875rem 2.25rem;
            font-size: 1.05rem;
            font-weight: 600;
            color: #ffffff;
            background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);
            border-radius: 9999px;
            text-decoration: none;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 4px 14px 0 rgba(99, 102, 241, 0.39);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(99, 102, 241, 0.5);
            background: linear-gradient(135deg, #818cf8 0%, #6366f1 100%);
        }

        .btn:active {
            transform: translateY(0);
        }

        .btn svg {
            width: 20px;
            height: 20px;
            transition: transform 0.3s ease;
        }

        .btn:hover svg {
            transform: translateX(4px);
        }

                @media (max-width: 1024px) {
            .container { padding: 3.5rem 2rem; max-width: 85%; }
            h1 { font-size: 2.5rem; }
            h2 { font-size: 1.15rem; }
        }

        @media (max-width: 768px) {
            .container { padding: 3rem 1.5rem; max-width: 90%; }
            h1 { font-size: 2.25rem; }
            h2 { font-size: 1.1rem; }
            p { font-size: 1rem; margin-bottom: 2.5rem; }
        }

        @media (max-width: 480px) {
            .container { padding: 2rem 1rem; width: 95%; max-width: 100%; border-radius: 1.5rem; }
            .icon-container { width: 70px; height: 70px; margin-bottom: 1rem; }
            .icon-container svg { width: 35px; height: 35px; }
            h1 { font-size: 2rem; margin-bottom: 0.25rem; }
            h2 { font-size: 1rem; margin-bottom: 1rem; }
            p { font-size: 0.95rem; margin-bottom: 2rem; }
            .btn { padding: 0.8rem 1.5rem; font-size: 1rem; width: 100%; display: flex; justify-content: center; }
        }

        @media (max-height: 650px) {
            .icon-container { width: 60px; height: 60px; margin-bottom: 0.5rem; }
            .icon-container svg { width: 30px; height: 30px; }
            h1 { font-size: 1.8rem; margin-bottom: 0.25rem; }
            h2 { font-size: 1rem; margin-bottom: 0.5rem; }
            p { margin-bottom: 1.5rem; }
            .container { padding: 1.5rem 1rem; }
        }
    </style>
</head>

<body>
    <div class="gradient-bg">
        <div class="gradient-circle-1"></div>
        <div class="gradient-circle-2"></div>
    </div>

    <div class="container">
        <div class="icon-container">
            <!-- Hourglass SVG -->
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M4 4h16v2a6 6 0 01-6 6 6 6 0 016 6v2H4v-2a6 6 0 016-6 6 6 0 01-6-6V4z" />
            </svg>
        </div>

        <h1>419</h1>
        <h2>Session Expired</h2>
        <p>Your session has timed out due to inactivity. Don't worry, your data is safe. Please log in again to pick up
            right where you left off.</p>

        <a href="{{ route('login') ?? '/' }}" class="btn">
            <span>Back to Login</span>
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
            </svg>
        </a>
    </div>
</body>

</html>

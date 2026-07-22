<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 - Access Denied</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: #0c0a09;
            /* Very dark background */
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

        /* Ambient glow in background */
        .ambient-glow {
            position: absolute;
            width: 70vw;
            height: 70vw;
            background: radial-gradient(circle, rgba(234, 88, 12, 0.12) 0%, rgba(0, 0, 0, 0) 70%);
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            z-index: 0;
            pointer-events: none;
            animation: pulse-glow 6s ease-in-out infinite alternate;
        }

        @keyframes pulse-glow {
            0% {
                transform: translate(-50%, -50%) scale(1);
                opacity: 0.8;
            }

            100% {
                transform: translate(-50%, -50%) scale(1.1);
                opacity: 1;
            }
        }

        .particle {
            position: absolute;
            border-radius: 50%;
            background: rgba(251, 191, 36, 0.4);
            /* amber-400 */
            box-shadow: 0 0 12px rgba(251, 191, 36, 0.4);
            animation: float-up 15s infinite linear;
        }

        @keyframes float-up {
            0% {
                transform: translateY(100vh) scale(0);
                opacity: 0;
            }

            10% {
                opacity: 1;
            }

            90% {
                opacity: 1;
            }

            100% {
                transform: translateY(-20vh) scale(1.5);
                opacity: 0;
            }
        }

        .container {
            position: relative;
            z-index: 10;
            text-align: center;
            padding: 4rem 2.5rem;
            background: rgba(28, 25, 23, 0.65);
            /* stone-900 */
            backdrop-filter: blur(24px);
            -webkit-backdrop-filter: blur(24px);
            border-radius: 2.5rem;
            border: 1px solid rgba(245, 158, 11, 0.25);
            /* amber-500 */
            border-top: 1px solid rgba(245, 158, 11, 0.45);
            box-shadow: 0 30px 60px -15px rgba(0, 0, 0, 0.8),
                0 0 45px rgba(234, 88, 12, 0.15);
            /* Orange glow */
            max-width: 580px;
            width: 92%;
            animation: popIn 0.8s cubic-bezier(0.2, 0.8, 0.2, 1) forwards;
            opacity: 0;
            transform: scale(0.9) translateY(30px);
        }

        @keyframes popIn {
            to {
                opacity: 1;
                transform: scale(1) translateY(0);
            }
        }

        .emoji-wrapper {
            font-size: 10rem;
            line-height: 1;
            margin-bottom: 1.5rem;
            display: inline-block;
            animation: float-emoji 4s ease-in-out infinite;
            filter: drop-shadow(0 15px 25px rgba(0, 0, 0, 0.6));
        }

        @keyframes float-emoji {

            0%,
            100% {
                transform: translateY(0) rotate(-6deg) scale(1);
            }

            50% {
                transform: translateY(-18px) rotate(6deg) scale(1.05);
            }
        }

        h2 {
            font-size: 2rem;
            font-weight: 800;
            margin-bottom: 1.25rem;
            color: #fffbeb;
            /* amber-50 */
            letter-spacing: -0.5px;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.5);
        }

        p {
            font-size: 1.15rem;
            color: #fed7aa;
            /* orange-200 */
            margin-bottom: 3rem;
            line-height: 1.7;
            max-width: 90%;
            margin-left: auto;
            margin-right: auto;
            opacity: 0.95;
        }

        .btn-home {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.75rem;
            padding: 1.1rem 2.5rem;
            font-size: 1.15rem;
            font-weight: 700;
            color: #ffffff;
            background: linear-gradient(135deg, #f59e0b 0%, #ea580c 100%);
            border-radius: 9999px;
            text-decoration: none;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 10px 25px -5px rgba(234, 88, 12, 0.6),
                inset 0 2px 1px rgba(255, 255, 255, 0.3);
            position: relative;
            overflow-x: hidden;
            overflow-y: auto;
            padding: 2rem 1rem;
        }

        .btn-home::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, #fbbf24 0%, #d97706 100%);
            opacity: 0;
            transition: opacity 0.3s ease;
            z-index: 1;
            /* behind text */
        }

        .btn-content {
            position: relative;
            z-index: 2;
            /* above the gradient layer */
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .btn-home:hover {
            transform: translateY(-4px) scale(1.02);
            box-shadow: 0 15px 30px -5px rgba(234, 88, 12, 0.8),
                inset 0 2px 1px rgba(255, 255, 255, 0.4);
        }

        .btn-home:hover::before {
            opacity: 1;
        }

        .btn-home:active {
            transform: translateY(1px);
            box-shadow: 0 5px 10px -5px rgba(234, 88, 12, 0.6);
        }

        .icon-arrow {
            animation: bounce-horizontal 2s infinite;
        }

        @keyframes bounce-horizontal {

            0%,
            100% {
                transform: translateX(0);
            }

            50% {
                transform: translateX(-5px);
            }
        }

        @media (max-width: 1024px) {
            .container {
                padding: 3.5rem 2rem;
                max-width: 85%;
            }

            .emoji-wrapper {
                font-size: 8rem;
            }

            h2 {
                font-size: 2rem;
            }
        }

        @media (max-width: 768px) {
            .container {
                padding: 3rem 1.5rem;
                max-width: 90%;
            }

            .emoji-wrapper {
                font-size: 7rem;
            }

            h2 {
                font-size: 1.8rem;
            }

            p {
                font-size: 1.05rem;
                margin-bottom: 2.5rem;
            }
        }

        @media (max-width: 480px) {
            .container {
                padding: 2rem 1rem;
                width: 95%;
                max-width: 100%;
                border-radius: 1.5rem;
            }

            .emoji-wrapper {
                font-size: 5rem;
                margin-bottom: 1rem;
            }

            h2 {
                font-size: 1.5rem;
                margin-bottom: 1rem;
            }

            p {
                font-size: 0.95rem;
                margin-bottom: 2rem;
            }

            .btn-home {
                padding: 0.8rem 1.5rem;
                font-size: 1rem;
                width: 100%;
                display: flex;
                justify-content: center;
            }
        }

        @media (max-height: 650px) {
            .emoji-wrapper {
                font-size: 4rem;
                margin-bottom: 0.5rem;
            }

            h2 {
                font-size: 1.4rem;
                margin-bottom: 0.5rem;
            }

            p {
                margin-bottom: 1.5rem;
            }

            .container {
                padding: 1.5rem 1rem;
            }
        }
    </style>
</head>

<body>
    <div class="ambient-glow"></div>
    <div id="particles"></div>

    <div class="container">
        <!-- Floating Lock Emoji -->
        <div class="emoji-wrapper">🔒</div>
        <h2>Access Denied</h2>
        <p>You do not have the required permissions to view this page. If you believe this is a mistake, please contact
            your administrator.</p>

        <a href="{{ url('/') }}" class="btn-home">
            <div class="btn-content">
                <svg class="icon-arrow" width="22" height="22" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M19 12H5M12 19l-7-7 7-7" />
                </svg>
                Return to Dashboard
            </div>
        </a>
    </div>

    <script>
        // Generate floating fireflies/particles
        const particlesContainer = document.getElementById('particles');
        const particleCount = 35;

        for (let i = 0; i < particleCount; i++) {
            const particle = document.createElement('div');
            particle.className = 'particle';

            // Random properties
            const size = Math.random() * 5 + 3; // 3px to 8px
            const left = Math.random() * 100;
            const duration = Math.random() * 12 + 10;
            const delay = Math.random() * -25; // Pre-animate

            particle.style.width = `${size}px`;
            particle.style.height = `${size}px`;
            particle.style.left = `${left}vw`;
            particle.style.animationDuration = `${duration}s`;
            particle.style.animationDelay = `${delay}s`;

            particlesContainer.appendChild(particle);
        }
    </script>
</body>

</html>
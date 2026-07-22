<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>429 - Too Many Requests</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: #0c0a09;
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

        .ambient-glow {
            position: absolute;
            width: 70vw;
            height: 70vw;
            background: radial-gradient(circle, rgba(234, 179, 8, 0.12) 0%, rgba(0, 0, 0, 0) 70%);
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
            background: rgba(250, 204, 21, 0.4);
            box-shadow: 0 0 12px rgba(250, 204, 21, 0.4);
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
            backdrop-filter: blur(24px);
            -webkit-backdrop-filter: blur(24px);
            border-radius: 2.5rem;
            border: 1px solid rgba(250, 204, 21, 0.25);
            border-top: 1px solid rgba(250, 204, 21, 0.45);
            box-shadow: 0 30px 60px -15px rgba(0, 0, 0, 0.8), 0 0 45px rgba(234, 179, 8, 0.15);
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
            font-size: 2.2rem;
            font-weight: 800;
            margin-bottom: 1.25rem;
            color: #fefce8;
            letter-spacing: -0.5px;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.5);
        }

        p {
            font-size: 1.15rem;
            color: #fef08a;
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
            background: linear-gradient(135deg, #eab308 0%, #ca8a04 100%);
            border-radius: 9999px;
            text-decoration: none;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 10px 25px -5px rgba(234, 179, 8, 0.6), inset 0 2px 1px rgba(255, 255, 255, 0.3);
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
            background: linear-gradient(135deg, #facc15 0%, #eab308 100%);
            opacity: 0;
            transition: opacity 0.3s ease;
            z-index: 1;
        }

        .btn-content {
            position: relative;
            z-index: 2;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .btn-home:hover {
            transform: translateY(-4px) scale(1.02);
            box-shadow: 0 15px 30px -5px rgba(234, 179, 8, 0.8), inset 0 2px 1px rgba(255, 255, 255, 0.4);
        }

        .btn-home:hover::before {
            opacity: 1;
        }

        .btn-home:active {
            transform: translateY(1px);
            box-shadow: 0 5px 10px -5px rgba(234, 179, 8, 0.6);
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

        /* Countdown Styles */
        .countdown-wrapper {
            display: flex;
            justify-content: center;
            margin: 0.5rem 0 2.5rem 0;
            position: relative;
            z-index: 10;
        }

        .countdown-circle {
            position: relative;
            width: 140px;
            height: 140px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(0, 0, 0, 0.4);
            border-radius: 50%;
            box-shadow: inset 0 0 20px rgba(0, 0, 0, 0.6), 0 0 30px rgba(234, 179, 8, 0.15);
            animation: pulse-ring 2s infinite;
        }

        @keyframes pulse-ring {
            0% {
                box-shadow: inset 0 0 20px rgba(0, 0, 0, 0.6), 0 0 30px rgba(234, 179, 8, 0.15);
            }

            50% {
                box-shadow: inset 0 0 20px rgba(0, 0, 0, 0.6), 0 0 45px rgba(250, 204, 21, 0.5);
            }

            100% {
                box-shadow: inset 0 0 20px rgba(0, 0, 0, 0.6), 0 0 30px rgba(234, 179, 8, 0.15);
            }
        }

        .countdown-circle svg {
            position: absolute;
            width: 140px;
            height: 140px;
            transform: rotate(-90deg);
        }

        .countdown-circle circle {
            fill: none;
            stroke-width: 8;
            stroke-linecap: round;
        }

        .countdown-circle .bg {
            stroke: rgba(255, 255, 255, 0.08);
        }

        .countdown-circle .progress {
            stroke: url(#gradient);
            stroke-dasharray: 389.5;
            stroke-dashoffset: 0;
            transition: stroke-dashoffset 1s linear;
            filter: drop-shadow(0 0 10px rgba(250, 204, 21, 0.7));
        }

        .countdown-text {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            z-index: 2;
        }

        #countdown-number {
            font-size: 3.2rem;
            font-weight: 900;
            color: #ffffff;
            line-height: 1;
            text-shadow: 0 0 15px rgba(250, 204, 21, 0.8);
            font-variant-numeric: tabular-nums;
            letter-spacing: -2px;
            font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
        }

        .countdown-label {
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 3px;
            color: #fef08a;
            margin-top: 4px;
            font-weight: 800;
        }
    </style>
</head>

<body>
    <div class="ambient-glow"></div>
    <div id="particles"></div>
    <div class="container">
        <?php
        $retryAfter = 120;
        if (isset($exception) && method_exists($exception, 'getHeaders')) {
            $headers = $exception->getHeaders();
            if (isset($headers['Retry-After'])) {
                $retryAfter = (int) $headers['Retry-After'];
            }
        }
        ?>
        <div class="emoji-wrapper" style="font-size: 6rem; margin-bottom: 0.5rem;">⏳</div>
        <h2>Hold On a Moment</h2>
        <p style="margin-bottom: 1.5rem;">{{ (isset($exception) && $exception->getMessage() && !in_array($exception->getMessage(), ['Too Many Attempts.', 'Too Many Requests.'])) ? $exception->getMessage() : "You've hit the rate limit. Please wait for the cooldown before trying again." }}</p>

        <div class="countdown-wrapper" id="countdown-wrapper" data-retry-after="{{ $retryAfter }}">
            <div class="countdown-circle">
                <svg>
                    <defs>
                        <linearGradient id="gradient" x1="0%" y1="0%" x2="100%" y2="100%">
                            <stop offset="0%" stop-color="#fef08a" />
                            <stop offset="50%" stop-color="#eab308" />
                            <stop offset="100%" stop-color="#ea580c" />
                        </linearGradient>
                    </defs>
                    <circle class="bg" cx="70" cy="70" r="62"></circle>
                    <circle class="progress" cx="70" cy="70" r="62" id="countdown-progress"></circle>
                </svg>
                <div class="countdown-text">
                    <span id="countdown-number">{{ $retryAfter }}</span>
                    <span class="countdown-label">Seconds</span>
                </div>
            </div>
        </div>

        <a href="{{ url('/') }}" class="btn-home" id="btn-home" style="opacity: 0.5; pointer-events: none;">
            <div class="btn-content">
                <svg class="icon-arrow" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M19 12H5M12 19l-7-7 7-7" />
                </svg>
                Return to Home
            </div>
        </a>
    </div>
    <script>
        const particlesContainer = document.getElementById('particles');
        const particleCount = 35;
        for (let i = 0; i < particleCount; i++) {
            const particle = document.createElement('div');
            particle.className = 'particle';
            const size = Math.random() * 5 + 3;
            const left = Math.random() * 100;
            const duration = Math.random() * 12 + 10;
            const delay = Math.random() * -25;
            particle.style.width = `${size}px`;
            particle.style.height = `${size}px`;
            particle.style.left = `${left}vw`;
            particle.style.animationDuration = `${duration}s`;
            particle.style.animationDelay = `${delay}s`;
            particlesContainer.appendChild(particle);
        }

        // Countdown Logic
        const wrapperEl = document.getElementById('countdown-wrapper');
        const retryAfterSeconds = parseInt(wrapperEl.getAttribute('data-retry-after'), 10) || 60;
        
        let storedExpireTime = localStorage.getItem('global429Cooldown');
        let storedTotal = localStorage.getItem('global429Total');
        let expireTime, totalSeconds;

        if (storedExpireTime && Date.now() < parseInt(storedExpireTime)) {
            expireTime = parseInt(storedExpireTime);
            totalSeconds = parseInt(storedTotal) || retryAfterSeconds;
        } else {
            expireTime = Date.now() + (retryAfterSeconds * 1000);
            totalSeconds = retryAfterSeconds;
            localStorage.setItem('global429Cooldown', expireTime);
            localStorage.setItem('global429Total', totalSeconds);
        }

        let secondsLeft = Math.ceil((expireTime - Date.now()) / 1000);
        if (secondsLeft < 0) secondsLeft = 0;

        const numberEl = document.getElementById('countdown-number');
        const progressEl = document.getElementById('countdown-progress');
        const btnHome = document.getElementById('btn-home');
        const circumference = 389.5;

        progressEl.style.strokeDasharray = circumference;

        // Initial setup
        const initialOffset = circumference - (secondsLeft / totalSeconds) * circumference;
        progressEl.style.strokeDashoffset = initialOffset;
        numberEl.innerText = secondsLeft;

        const countdownInterval = setInterval(() => {
            let currentRemainingMs = expireTime - Date.now();
            secondsLeft = Math.ceil(currentRemainingMs / 1000);
            if (secondsLeft < 0) secondsLeft = 0;

            numberEl.innerText = secondsLeft;

            const offset = circumference - (secondsLeft / totalSeconds) * circumference;
            progressEl.style.strokeDashoffset = offset;

            if (secondsLeft <= 0) {
                clearInterval(countdownInterval);
                localStorage.removeItem('global429Cooldown');
                localStorage.removeItem('global429Total');
                
                numberEl.innerText = "0";
                document.querySelector('.countdown-label').innerText = "Ready!";

                // Enable button
                btnHome.style.opacity = '1';
                btnHome.style.pointerEvents = 'auto';

                // Redirect to Home instead of reloading
                setTimeout(() => {
                    window.location.href = "{{ url('/') }}";
                }, 2000);
            }
        }, 1000);
    </script>
</body>

</html>
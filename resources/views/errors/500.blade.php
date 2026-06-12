<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>500 - Server Error</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Outfit:wght@300;500;700;900&display=swap');

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Outfit', sans-serif;
            background: #1c1917; /* stone-900 */
            color: #f8fafc;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            position: relative;
        }

        /* Subtle background animation */
        .bg-animation {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 0;
            overflow: hidden;
            background: radial-gradient(circle at 50% 50%, #431407 0%, #1c1917 100%); /* orange-950 to stone-900 */
        }

        .particle {
            position: absolute;
            border-radius: 50%;
            background: rgba(245, 158, 11, 0.15); /* amber-500 */
            animation: float 15s infinite linear;
        }

        @keyframes float {
            0% { transform: translateY(100vh) scale(0); opacity: 1; }
            100% { transform: translateY(-10vh) scale(1.5); opacity: 0; }
        }

        .container {
            position: relative;
            z-index: 10;
            text-align: center;
            padding: 4rem 3rem;
            background: rgba(41, 37, 36, 0.6); /* stone-800 */
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-radius: 32px;
            border: 1px solid rgba(251, 191, 36, 0.15); /* amber-400 */
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5), inset 0 0 20px rgba(245, 158, 11, 0.05);
            max-width: 650px;
            width: 90%;
            animation: slideUp 0.8s cubic-bezier(0.16, 1, 0.3, 1);
        }

        @keyframes slideUp {
            0% { opacity: 0; transform: translateY(40px) scale(0.95); }
            100% { opacity: 1; transform: translateY(0) scale(1); }
        }

        .error-code {
            font-size: 9rem;
            font-weight: 900;
            line-height: 1;
            margin-bottom: 0.5rem;
            background: linear-gradient(135deg, #fcd34d 0%, #f59e0b 50%, #ea580c 100%); /* amber-300 to amber-500 to orange-600 */
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            position: relative;
            display: inline-block;
            letter-spacing: -5px;
        }

        .error-code::before,
        .error-code::after {
            content: '500';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: inherit;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            opacity: 0.6;
        }

        .error-code::before {
            animation: glitch-anim-1 2.5s infinite linear alternate-reverse;
            left: 3px;
            text-shadow: -2px 0 #fbbf24; /* amber-400 */
        }

        .error-code::after {
            animation: glitch-anim-2 3s infinite linear alternate-reverse;
            left: -3px;
            text-shadow: -2px 0 #ea580c; /* orange-600 */
        }

        @keyframes glitch-anim-1 {
            0% { clip-path: inset(20% 0 80% 0); }
            20% { clip-path: inset(60% 0 10% 0); }
            40% { clip-path: inset(40% 0 50% 0); }
            60% { clip-path: inset(80% 0 5% 0); }
            80% { clip-path: inset(10% 0 70% 0); }
            100% { clip-path: inset(30% 0 40% 0); }
        }

        @keyframes glitch-anim-2 {
            0% { clip-path: inset(10% 0 60% 0); }
            20% { clip-path: inset(30% 0 20% 0); }
            40% { clip-path: inset(70% 0 10% 0); }
            60% { clip-path: inset(50% 0 30% 0); }
            80% { clip-path: inset(5% 0 80% 0); }
            100% { clip-path: inset(40% 0 50% 0); }
        }

        h2 {
            font-size: 2.25rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            color: #ffedd5; /* orange-50 */
            letter-spacing: -0.5px;
        }

        p {
            font-size: 1.15rem;
            color: #fdba74; /* orange-300 */
            margin-bottom: 3rem;
            line-height: 1.7;
            max-width: 80%;
            margin-left: auto;
            margin-right: auto;
        }

        .btn-home {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 1rem 2.5rem;
            font-size: 1.125rem;
            font-weight: 600;
            color: #ffffff;
            background: linear-gradient(135deg, #f59e0b 0%, #ea580c 50%, #c2410c 100%); /* amber-500 to orange-600 to orange-700 */
            background-size: 200% auto;
            border-radius: 9999px;
            text-decoration: none;
            transition: all 0.4s ease;
            box-shadow: 0 10px 25px -5px rgba(234, 88, 12, 0.4); /* orange-600 */
            position: relative;
            overflow: hidden;
            z-index: 1;
        }

        .btn-home:hover {
            transform: translateY(-3px);
            background-position: right center;
            box-shadow: 0 15px 30px -5px rgba(234, 88, 12, 0.6);
        }
        
        .btn-home:active {
            transform: translateY(1px);
        }

        .icon-pulse {
            margin-right: 0.75rem;
            animation: pulse-icon 2s infinite;
        }

        @keyframes pulse-icon {
            0% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.1); opacity: 0.7; }
            100% { transform: scale(1); opacity: 1; }
        }

        @media (max-width: 640px) {
            .error-code { font-size: 6rem; }
            h2 { font-size: 1.75rem; }
            p { font-size: 1rem; max-width: 100%; }
            .container { padding: 3rem 1.5rem; }
        }
    </style>
</head>
<body>
    <div class="bg-animation" id="bg-animation"></div>
    
    <div class="container">
        <div class="error-code">500</div>
        <h2>Server Error</h2>
        <p>Oops! Something went wrong on our end. Our servers are having a little hiccup, but our team is already on it.</p>
        <a href="{{ url('/') }}" class="btn-home">
            <svg class="icon-pulse" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                <polyline points="9 22 9 12 15 12 15 22"></polyline>
            </svg>
            Back to Home
        </a>
    </div>

    <script>
        // Generate floating particles for the background
        const bgAnimation = document.getElementById('bg-animation');
        const particleCount = 25;

        for (let i = 0; i < particleCount; i++) {
            const particle = document.createElement('div');
            particle.classList.add('particle');
            
            // Random size, position, and animation duration
            const size = Math.random() * 120 + 20;
            const left = Math.random() * 100;
            const duration = Math.random() * 15 + 10;
            const delay = Math.random() * -20; // Negative delay so they are already on screen
            
            particle.style.width = `${size}px`;
            particle.style.height = `${size}px`;
            particle.style.left = `${left}%`;
            particle.style.animationDuration = `${duration}s`;
            particle.style.animationDelay = `${delay}s`;
            
            // Randomize opacity slightly for depth
            particle.style.opacity = (Math.random() * 0.5 + 0.1).toString();
            
            bgAnimation.appendChild(particle);
        }
    </script>
</body>
</html>

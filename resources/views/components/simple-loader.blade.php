<div wire:loading.flex
    {{ $attributes }}
    class="fixed inset-0 z-[9999] bg-gray-900/60 dark:bg-gray-900/80 backdrop-blur-md items-center justify-center transition-all duration-500">

    <style>
        .world-first-loader {
            position: relative;
            width: 120px;
            height: 120px;
            perspective: 800px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* The Core */
        .liquid-core {
            position: absolute;
            width: 44px;
            height: 44px;
            background: linear-gradient(135deg, #fbbf24, #ea580c);
            border-radius: 50%;
            animation: core-pulse 1.5s ease-in-out infinite alternate, core-spin 4s linear infinite;
            box-shadow: 0 0 30px rgba(245, 158, 11, 1), inset 0 0 15px rgba(255, 255, 255, 0.8);
            z-index: 10;
            will-change: transform;
        }

        @keyframes core-pulse {
            0% {
                transform: scale(0.85);
            }

            100% {
                transform: scale(1.15);
            }
        }

        @keyframes core-spin {
            to {
                transform: rotate(360deg);
            }
        }

        /* 3D Quantum Orbits */
        .q-orbit {
            position: absolute;
            width: 100%;
            height: 100%;
            border-radius: 50%;
            border: 4px solid rgba(245, 158, 11, 0.7);
            box-shadow: 0 0 20px rgba(245, 158, 11, 0.6), inset 0 0 20px rgba(245, 158, 11, 0.6);
            transform-style: preserve-3d;
            will-change: transform;
        }

        .q-orbit-1 {
            animation: orbit-1 4s linear infinite;
            border-color: #f59e0b rgba(245, 158, 11, 0.3) rgba(245, 158, 11, 0.3) rgba(245, 158, 11, 0.3);
        }

        .q-orbit-2 {
            animation: orbit-2 5s linear infinite;
            border-color: rgba(234, 88, 12, 0.3) #ea580c rgba(234, 88, 12, 0.3) rgba(234, 88, 12, 0.3);
        }

        .q-orbit-3 {
            animation: orbit-3 6s linear infinite;
            border-color: rgba(180, 83, 9, 0.3) rgba(180, 83, 9, 0.3) #b45309 rgba(180, 83, 9, 0.3);
        }

        @keyframes orbit-1 {
            0% {
                transform: rotateX(65deg) rotateY(0deg) rotateZ(0deg);
            }

            100% {
                transform: rotateX(65deg) rotateY(0deg) rotateZ(360deg);
            }
        }

        @keyframes orbit-2 {
            0% {
                transform: rotateX(65deg) rotateY(60deg) rotateZ(0deg);
            }

            100% {
                transform: rotateX(65deg) rotateY(60deg) rotateZ(360deg);
            }
        }

        @keyframes orbit-3 {
            0% {
                transform: rotateX(65deg) rotateY(-60deg) rotateZ(0deg);
            }

            100% {
                transform: rotateX(65deg) rotateY(-60deg) rotateZ(360deg);
            }
        }

        /* Orbiting Electrons */
        .q-electron {
            position: absolute;
            top: -8px;
            left: 50%;
            width: 16px;
            height: 16px;
            margin-left: -8px;
            background: #fff;
            border-radius: 50%;
            box-shadow: 0 0 20px #fff, 0 0 40px #fbbf24;
            transform: rotateX(90deg);
            /* Keeps the electron spherical in 3D space */
            will-change: transform;
        }

        /* Text Animation */
        .holo-text {
            background: linear-gradient(to right, #ea580c, #f59e0b, #b45309, #ea580c);
            background-size: 200% auto;
            color: transparent;
            -webkit-background-clip: text;
            background-clip: text;
            animation: holo-shine 2.5s linear infinite;
            letter-spacing: 0.15em;
        }

        @keyframes holo-shine {
            to {
                background-position: 200% center;
            }
        }

        .glass-panel {
            background: rgba(255, 255, 255, 0.98);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15), inset 0 0 0 1px rgba(255, 255, 255, 1);
        }

        .dark .glass-panel {
            background: rgba(17, 24, 39, 0.98);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.5), inset 0 0 0 1px rgba(255, 255, 255, 0.1);
        }
    </style>

    <div class="glass-panel relative flex flex-col items-center justify-center p-12 rounded-[2.5rem]">

        <div class="world-first-loader mb-8">
            <div class="liquid-core"></div>

            <div class="q-orbit q-orbit-1">
                <div class="q-electron"></div>
            </div>

            <div class="q-orbit q-orbit-2">
                <div class="q-electron" style="background:#fde68a; box-shadow: 0 0 10px #fde68a, 0 0 20px #f59e0b;"></div>
            </div>

            <div class="q-orbit q-orbit-3">
                <div class="q-electron" style="background:#fef3c7; box-shadow: 0 0 10px #fef3c7, 0 0 20px #d97706;"></div>
            </div>
        </div>
    </div>
</div>
@once
<style>
    .lotus-container {
        position: relative;
        width: 140px;
        height: 140px;
        display: flex;
        align-items: center;
        justify-content: center;
        animation: lotus-spin 15s linear infinite;
        contain: layout paint;
    }

    @keyframes lotus-spin {
        0% {
            transform: rotate(0deg);
        }

        100% {
            transform: rotate(360deg);
        }
    }

    .lotus-petal {
        position: absolute;
        transform-origin: 100% 100%;
        top: 50%;
        left: 50%;
        border-radius: 0 50% 50% 50%;
        will-change: transform;
    }

    .lotus-petal-outer {
        width: 46px;
        height: 46px;
        margin-top: -46px;
        margin-left: -46px;
        background: linear-gradient(135deg, rgba(244, 114, 182, 0.85), rgba(190, 24, 93, 0.85));
        box-shadow: inset 0 0 10px rgba(255, 255, 255, 0.4), 0 0 15px rgba(219, 39, 119, 0.3);
        animation: bloom-outer 3s ease-in-out infinite alternate;
    }

    .lotus-petal-inner {
        width: 32px;
        height: 32px;
        margin-top: -32px;
        margin-left: -32px;
        background: linear-gradient(135deg, rgba(251, 207, 232, 0.9), rgba(219, 39, 119, 0.85));
        box-shadow: inset 0 0 8px rgba(255, 255, 255, 0.5), 0 0 12px rgba(219, 39, 119, 0.4);
        animation: bloom-inner 3s ease-in-out infinite alternate;
        animation-delay: 0.5s;
    }

    .lotus-petal-center-layer {
        width: 18px;
        height: 18px;
        margin-top: -18px;
        margin-left: -18px;
        background: linear-gradient(135deg, rgba(254, 240, 138, 0.95), rgba(234, 179, 8, 0.9));
        box-shadow: inset 0 0 5px rgba(255, 255, 255, 0.7), 0 0 10px rgba(234, 179, 8, 0.5);
        animation: bloom-center 3s ease-in-out infinite alternate;
        animation-delay: 1s;
    }

    .lotus-core {
        position: absolute;
        width: 16px;
        height: 16px;
        background: radial-gradient(circle, #fef08a, #ca8a04);
        border-radius: 50%;
        box-shadow: 0 0 15px #facc15, 0 0 30px #eab308;
        z-index: 10;
        animation: core-glow 1.5s ease-in-out infinite alternate;
    }

    @keyframes bloom-outer {
        0% {
            transform: rotate(calc(var(--angle) + 45deg)) scale(0.6) translateZ(0);
            border-radius: 0 50% 50% 50%;
        }

        100% {
            transform: rotate(calc(var(--angle) + 45deg)) scale(1.15) translateZ(0);
            border-radius: 0 42% 50% 42%;
        }
    }

    @keyframes bloom-inner {
        0% {
            transform: rotate(calc(var(--angle) + 45deg)) scale(0.45) translateZ(0);
        }

        100% {
            transform: rotate(calc(var(--angle) + 45deg)) scale(1.05) translateZ(0);
        }
    }

    @keyframes bloom-center {
        0% {
            transform: rotate(calc(var(--angle) + 45deg)) scale(0.3) translateZ(0);
        }

        100% {
            transform: rotate(calc(var(--angle) + 45deg)) scale(1) translateZ(0);
        }
    }

    @keyframes core-glow {
        0% {
            transform: scale(0.8) translateZ(0);
            box-shadow: 0 0 10px #facc15;
        }

        100% {
            transform: scale(1.2) translateZ(0);
            box-shadow: 0 0 25px #fde047, 0 0 40px #eab308;
        }
    }

    .lotus-glass-panel {
        background: rgba(255, 255, 255, 0.98);
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1), inset 0 0 0 1px rgba(255, 255, 255, 1);
        contain: layout paint;
    }

    .dark .lotus-glass-panel {
        background: rgba(17, 24, 39, 0.95);
        box-shadow: 0 10px 40px rgba(0, 0, 0, 0.5), inset 0 0 0 1px rgba(255, 255, 255, 0.05);
    }

    /* Floating magical particles */
    .lotus-particle {
        position: absolute;
        width: 6px;
        height: 6px;
        background: #fbcfe8;
        border-radius: 50%;
        box-shadow: 0 0 12px #f472b6, 0 0 20px #be185d;
        opacity: 0;
        animation: float-particle 4s ease-in-out infinite;
    }

    .lotus-p-1 {
        top: 15%;
        left: 25%;
        animation-delay: 0s;
    }

    .lotus-p-2 {
        top: 85%;
        left: 75%;
        animation-delay: 1.2s;
    }

    .lotus-p-3 {
        top: 25%;
        left: 85%;
        animation-delay: 2.4s;
    }

    .lotus-p-4 {
        top: 80%;
        left: 20%;
        animation-delay: 3.6s;
    }

    @keyframes float-particle {
        0% {
            transform: translateY(0) scale(0.5);
            opacity: 0;
        }

        50% {
            transform: translateY(-30px) scale(1.2);
            opacity: 0.9;
        }

        100% {
            transform: translateY(-60px) scale(0.5);
            opacity: 0;
        }
    }
</style>
@endonce

<div wire:loading.flex
    {{ $attributes }}
    style="contain: layout paint;"
    class="fixed inset-0 z-[9999] bg-gray-900/60 dark:bg-gray-900/80 backdrop-blur-md items-center justify-center transition-all duration-500">

    <div class="lotus-glass-panel relative flex flex-col items-center justify-center px-16 py-12 rounded-[2.5rem]">

        <!-- Floating Particles -->
        <div class="lotus-particle lotus-p-1"></div>
        <div class="lotus-particle lotus-p-2"></div>
        <div class="lotus-particle lotus-p-3"></div>
        <div class="lotus-particle lotus-p-4"></div>

        <div class="lotus-container mb-6 mt-2">
            <!-- Outer Petals (8) -->
            <div class="lotus-petal lotus-petal-outer" style="--angle: 0deg;"></div>
            <div class="lotus-petal lotus-petal-outer" style="--angle: 45deg;"></div>
            <div class="lotus-petal lotus-petal-outer" style="--angle: 90deg;"></div>
            <div class="lotus-petal lotus-petal-outer" style="--angle: 135deg;"></div>
            <div class="lotus-petal lotus-petal-outer" style="--angle: 180deg;"></div>
            <div class="lotus-petal lotus-petal-outer" style="--angle: 225deg;"></div>
            <div class="lotus-petal lotus-petal-outer" style="--angle: 270deg;"></div>
            <div class="lotus-petal lotus-petal-outer" style="--angle: 315deg;"></div>

            <!-- Inner Petals (8) -->
            <div class="lotus-petal lotus-petal-inner" style="--angle: 22.5deg;"></div>
            <div class="lotus-petal lotus-petal-inner" style="--angle: 67.5deg;"></div>
            <div class="lotus-petal lotus-petal-inner" style="--angle: 112.5deg;"></div>
            <div class="lotus-petal lotus-petal-inner" style="--angle: 157.5deg;"></div>
            <div class="lotus-petal lotus-petal-inner" style="--angle: 202.5deg;"></div>
            <div class="lotus-petal lotus-petal-inner" style="--angle: 247.5deg;"></div>
            <div class="lotus-petal lotus-petal-inner" style="--angle: 292.5deg;"></div>
            <div class="lotus-petal lotus-petal-inner" style="--angle: 337.5deg;"></div>

            <!-- Center Petals (8) -->
            <div class="lotus-petal lotus-petal-center-layer" style="--angle: 0deg;"></div>
            <div class="lotus-petal lotus-petal-center-layer" style="--angle: 45deg;"></div>
            <div class="lotus-petal lotus-petal-center-layer" style="--angle: 90deg;"></div>
            <div class="lotus-petal lotus-petal-center-layer" style="--angle: 135deg;"></div>
            <div class="lotus-petal lotus-petal-center-layer" style="--angle: 180deg;"></div>
            <div class="lotus-petal lotus-petal-center-layer" style="--angle: 225deg;"></div>
            <div class="lotus-petal lotus-petal-center-layer" style="--angle: 270deg;"></div>
            <div class="lotus-petal lotus-petal-center-layer" style="--angle: 315deg;"></div>

            <!-- Glowing Core -->
            <div class="lotus-core"></div>
        </div>
    </div>
</div>
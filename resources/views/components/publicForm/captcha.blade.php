<!-- <div class="flex w-full sm:w-[45%] h-14 border border-gray-300 rounded-xl overflow-hidden"> -->
<div id="captcha-container"
    class="h-12 flex-1 sm:flex-none overflow-hidden border border-gray-300 rounded-xl flex items-center justify-center bg-slate-100 shadow-sm p-1.5">
    <img src="{{ config('app.url') }}/captcha/flat?{{ \Illuminate\Support\Str::random(8) }}" alt="captcha" class="h-full w-auto object-contain rounded-lg">
</div>
<button type="button" onclick="refreshCaptcha(this)"
    {{ $attributes->merge([
        'class' =>
            'h-12 w-12 bg-white hover:bg-slate-100 text-slate-600 hover:text-blue-600 flex items-center justify-center rounded-xl border border-gray-300 shadow-sm shrink-0 transition-all duration-200 active:scale-95',
    ]) }}>
    <svg class="w-5 h-5 transition-transform duration-500 ease-in-out" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
        <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
    </svg>
</button>
<!-- </div> -->

<script>
    document.addEventListener("DOMContentLoaded", function() {
        checkCaptchaCooldown();
    });

    function startCaptchaCooldown(seconds, btnElement, svgElement) {
        let expireTime = Date.now() + (seconds * 1000);
        localStorage.setItem('captchaCooldown', expireTime);
        localStorage.setItem('captchaTotal', seconds);
        renderCaptchaCooldown(btnElement, svgElement);
    }

    function checkCaptchaCooldown() {
        let expireTime = localStorage.getItem('captchaCooldown');
        if (expireTime && Date.now() < parseInt(expireTime)) {
            // Find button to disable
            let btn = document.querySelector('button[onclick="refreshCaptcha(this)"]');
            let svg = btn ? btn.querySelector('svg') : null;
            renderCaptchaCooldown(btn, svg);
        } else if (expireTime) {
            localStorage.removeItem('captchaCooldown');
            localStorage.removeItem('captchaTotal');
        }
    }

    function renderCaptchaCooldown(btn, svg) {
        let container = document.getElementById('captcha-container');
        if (!container) return;

        if (btn) btn.disabled = true;
        if (svg) svg.classList.remove('animate-spin');

        let expireTime = parseInt(localStorage.getItem('captchaCooldown'));
        let totalSecs = parseInt(localStorage.getItem('captchaTotal')) || 60;
        let remainingSec = Math.ceil((expireTime - Date.now()) / 1000);
        if (remainingSec < 0) remainingSec = 0;
        let circumference = 81.68; // 2 * Math.PI * 13
        let initialOffset = circumference - ((remainingSec / totalSecs) * circumference);

        container.innerHTML = `
            <div class="flex items-center justify-center gap-2 h-full w-full bg-slate-100 rounded-lg">
                <div class="relative flex items-center justify-center w-8 h-8 rounded-full bg-black/80 shadow-[inset_0_0_4px_rgba(0,0,0,0.8),0_0_8px_rgba(234,179,8,0.4)]">
                    <svg class="absolute w-8 h-8 -rotate-90">
                        <circle cx="16" cy="16" r="13" fill="none" stroke="rgba(255,255,255,0.1)" stroke-width="2.5"></circle>
                        <circle id="mini-progress" cx="16" cy="16" r="13" fill="none" stroke="#facc15" stroke-width="2.5" stroke-dasharray="81.7" stroke-dashoffset="${initialOffset}" style="transition: stroke-dashoffset 1s linear; filter: drop-shadow(0 0 2px #eab308);"></circle>
                    </svg>
                    <span id="mini-count" class="text-[10px] font-bold text-white tabular-nums z-10">${remainingSec}</span>
                </div>
                <span class="text-[9px] font-bold text-red-600 leading-[1.1] uppercase tracking-wider text-left">Too Many<br>Requests</span>
            </div>
        `;

        let progress = document.getElementById('mini-progress');
        let countText = document.getElementById('mini-count');
        
        let interval = setInterval(() => {
            let expireTime = parseInt(localStorage.getItem('captchaCooldown'));
            let totalSecs = parseInt(localStorage.getItem('captchaTotal')) || 60;
            
            if (!expireTime) {
                clearInterval(interval);
                return;
            }

            let remainingMs = expireTime - Date.now();
            let remainingSec = Math.ceil(remainingMs / 1000);

            if (remainingSec <= 0) {
                clearInterval(interval);
                localStorage.removeItem('captchaCooldown');
                localStorage.removeItem('captchaTotal');
                if (btn) btn.disabled = false;
                
                // Auto refresh
                refreshCaptcha(btn);
            } else {
                if (countText) countText.innerText = remainingSec;
                if (progress) {
                    let offset = circumference - ((remainingSec / totalSecs) * circumference);
                    progress.style.strokeDashoffset = offset;
                }
            }
        }, 1000);
        
        // Initial state is already rendered accurately above
    }

    function refreshCaptcha(btn) {
        // If cooldown is active, prevent manual refresh
        if (localStorage.getItem('captchaCooldown') && Date.now() < parseInt(localStorage.getItem('captchaCooldown'))) {
            return;
        }

        let button = btn || (event && event.currentTarget);
        let svg = button ? button.querySelector('svg') : null;
        let container = document.getElementById('captcha-container');

        if (button) button.disabled = true;
        if (svg) svg.classList.add('animate-spin');

        function stopSpinner() {
            if (button && (!localStorage.getItem('captchaCooldown'))) button.disabled = false;
            if (svg) svg.classList.remove('animate-spin');
        }

        fetch("{{ route('refresh-captcha') }}")
            .then(response => {
                if (response.status === 429) {
                    startCaptchaCooldown(60, button, svg);
                    return null;
                }
                if (!response.ok) {
                    throw new Error("HTTP error " + response.status);
                }
                return response.text();
            })
            .then(data => {
                if (!data) return;
                if (container) {
                    container.innerHTML = data;
                    let img = container.querySelector('img');
                    if (img) {
                        let tempImg = new Image();
                        tempImg.onload = stopSpinner;
                        tempImg.onerror = function() {
                            startCaptchaCooldown(60, button, svg);
                        };
                        tempImg.src = img.src;
                    } else {
                        stopSpinner();
                    }
                } else {
                    stopSpinner();
                }
            })
            .catch(err => {
                stopSpinner();
            });
    }
</script>

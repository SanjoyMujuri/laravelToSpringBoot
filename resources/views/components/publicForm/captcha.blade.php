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
    function refreshCaptcha(btn) {
        let button = btn || (event && event.currentTarget);
        let svg = button ? button.querySelector('svg') : null;
        let container = document.getElementById('captcha-container');

        if (button) button.disabled = true;
        if (svg) svg.classList.add('animate-spin');

        function stopSpinner() {
            if (button) button.disabled = false;
            if (svg) svg.classList.remove('animate-spin');
        }

        fetch("{{ route('refresh-captcha') }}")
            .then(response => {
                if (response.status === 429) {
                    if (container) {
                        container.innerHTML = '<span class="text-xs text-red-600 font-semibold px-2 text-center">Too Many Requests.<br>Please wait 1 min.</span>';
                    }
                    stopSpinner();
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
                            stopSpinner();
                            container.innerHTML = '<span class="text-xs text-red-600 font-semibold px-2 text-center">Too Many Requests.<br>Please wait 1 min.</span>';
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

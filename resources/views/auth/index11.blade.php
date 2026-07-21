<x-layouts.guest>
    <!-- Session Status -->
   
    <p class="text-3xl font-semibold">Log In</p>
    <x-errors class="mt-6"  />
    <x-success class="mt-6"  />
    <form class="mt-[60px] space-y-5" action="{{ route('loginPost') }}" method="POST">
        @csrf
        <div class="relative">
            
            <x-text-input id="mobile" class="form-input h-[66px] bg-transparent dark:bg-transparent text-base rounded-[10px] ps-5 pe-14" type="text" name="mobile_no" :value="old('mobile_no')" 
                autofocus autocomplete="off" placeholder="Mobile Number" maxlength="10"/>
                
               

        </div>
     
        <div class="relative">
            <x-text-input id="password" class="form-input h-[66px] bg-transparent dark:bg-transparent text-base rounded-[10px] ps-5 pe-14" type="password" name="password" :value="old('password')" 
            autofocus autocomplete="off" placeholder="Password"/>
           
        </div>
        <div class="flex items-center gap-2.5 mt-4">
            <div id="captcha-container" class="h-[56px] overflow-hidden rounded-[10px] border border-gray-300 flex items-center justify-center bg-slate-100 shrink-0 shadow-sm p-1.5">
                {!! captcha_img('flat') !!}
            </div>
            <button type="button" onclick="refreshCaptcha(this)" class="h-[56px] w-[56px] bg-white hover:bg-slate-100 text-slate-600 hover:text-blue-600 flex items-center justify-center rounded-[10px] border border-gray-300 shadow-sm shrink-0 transition-all duration-200 active:scale-95">
                <svg class="w-6 h-6 transition-transform duration-500 ease-in-out" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                </svg>
            </button>
        </div>
        <div class="relative ">
            <x-text-input id="captcha" class="form-input h-[66px] bg-transparent dark:bg-transparent text-base rounded-[10px] ps-5 pe-14 " type="text" name="captcha" :value="old('captcha')" 
            autofocus autocomplete="off" placeholder="Captcha" maxlength="6"/>
           
        </div>
        <div class="text-center">
            <a href="{{route('forget-password')}}" class="hover:text-primary duration-300">Forgot Password?</a>
        </div>
        <div class="!mt-[50px]">
            <button type="submit" class="btn">
                Send OTP
            </button>
        </div>
    </form>
    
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
                .then(response => response.text())
                .then(data => {
                    if (container) {
                        container.innerHTML = data;
                        let img = container.querySelector('img');
                        if (img) {
                            let tempImg = new Image();
                            tempImg.onload = tempImg.onerror = stopSpinner;
                            tempImg.src = img.src;
                        } else {
                            stopSpinner();
                        }
                    } else {
                        stopSpinner();
                    }
                })
                .catch(err => stopSpinner());
        }
        function encryptPasswordsforLoginForm() {
            encryptPasswords(
                document.getElementById('password'),
            );
        }
    </script>
</x-layouts.guest>
<x-layouts.guest>
    <!-- Session Status -->
    <p class="text-3xl font-semibold">OTP Validate</p>
    <x-errors class="mt-6"  />
    <x-success class="mt-6"  />
    <form class="mt-[60px] space-y-5" action="{{ route('otp-validate-post') }}" method="POST">
        @csrf
        <input type="hidden" name="token_id" value="{{Crypt::encrypt($user_id)}}">
        <input type="hidden" name="source_type" value="{{Crypt::encrypt($source_type)}}">
        <div class="relative">
            
            <x-text-input id="otp" class="form-input h-[66px] bg-transparent dark:bg-transparent text-base rounded-[10px] ps-5 pe-14" type="text" name="otp" :value="old('otp')" 
                autofocus autocomplete="off" placeholder="Enter OTP" maxlength="6"/>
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
        <div class="text-center mt-[30px]">
            <a href="javascript:;" onclick="resendOtp()">Resend code</a>
          
        </div>
        <a href="{{route('login')}}" class="rounded-lg capitalize flex items-center gap-2.5 text-success">
            <svg width="24" height="24" class="inline-block" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path opacity="0.5" fill-rule="evenodd" clip-rule="evenodd" d="M20.75 12C20.75 11.5858 20.4142 11.25 20 11.25H10.75V12.75H20C20.4142 12.75 20.75 12.4142 20.75 12Z" fill="currentColor" />
                <path d="M10.75 18C10.75 18.3034 10.5673 18.5768 10.287 18.6929C10.0068 18.809 9.68417 18.7449 9.46967 18.5304L3.46967 12.5304C3.32902 12.3897 3.25 12.1989 3.25 12C3.25 11.8011 3.32902 11.6103 3.46967 11.4697L9.46967 5.46969C9.68417 5.25519 10.0068 5.19103 10.287 5.30711C10.5673 5.4232 10.75 5.69668 10.75 6.00002V18Z" fill="currentColor" />
            </svg>
            Back To Login
        </a>
        <div class="!mt-[50px]">
            <button type="submit" class="" value="submit1">
                Validate OTP
            </button>
        </div>
    </form>
    <form  action="{{ route('resendOtp') }}" method="POST" id="resendForm">
        @csrf
        <input type="hidden" name="token_id" value="{{Crypt::encrypt($user_id)}}">
        <input type="hidden" name="source_type" value="{{Crypt::encrypt($source_type)}}">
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
        function resendOtp() {
            document.getElementById("resendForm").submit();
        }
    </script>
</x-layouts.guest>
<x-layouts.guest>
    <!-- Session Status -->
    <x-errors class="mt-4" />
    <form class="mt-4 space-y-5" action="{{ route('resetPasswordPost') }}" method="POST" onsubmit="return encryptPasswords()">
        @csrf
        <input type="hidden" name="token_id" value="{{Crypt::encrypt($user_id)}}">
        <input type="hidden" name="source_type" value="{{Crypt::encrypt($source_type)}}">

        <div>
            <x-publicForm.password-input
                id="password"
                name="user_password"
                type="password"
                :value="old('user_password')"
                autofocus autocomplete="off"
                placeholder="Enter New Password"
                class="w-full px-5 h-12 border border-gray-300 rounded-2xl focus:outline-none focus:ring-2 focus:ring-blue-500 text-lg" />
        </div>
        <div>
            <x-publicForm.password-input
                id="password"
                type="password"
                name="confirm_user_password"
                :value="old('confirm_user_password')"
                autofocus autocomplete="off"
                placeholder="Confirm Password"
                class="w-full px-5 h-12 border border-gray-300 rounded-2xl focus:outline-none focus:ring-2 focus:ring-blue-500 text-lg" />
        </div>

        <div class="flex flex-col sm:flex-row items-center gap-3">
            <x-publicForm.text-input id="captcha" class="w-full sm:w-[55%] h-12 px-5 text-lg border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500" type="text" name="captcha" :value="old('captcha')" maxlength="6"
                autofocus autocomplete="off" placeholder="Captcha" />
            <x-publicForm.captcha />
        </div>

         <x-publicForm.button type="submit" class="w-full h-12 bg-blue-600 hover:bg-blue-700 text-white text-lg font-semibold rounded-xl shadow-md transition-colors duration-200">
               Reset Password
            </x-publicForm.button>

       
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

        function encryptPasswords() {
            let key = CryptoJS.enc.Utf8.parse('{{ config('app.encryption_key') }}');
            let iv = CryptoJS.enc.Utf8.parse('{{ config('app.encryption_iv') }}');
            let pwdInput = document.getElementsByName('user_password')[0];
            let confPwdInput = document.getElementsByName('confirm_user_password')[0];

            if (pwdInput && pwdInput.value) {
                pwdInput.value = CryptoJS.AES.encrypt(pwdInput.value, key, { iv: iv, mode: CryptoJS.mode.CBC, padding: CryptoJS.pad.Pkcs7 }).toString();
            }
            if (confPwdInput && confPwdInput.value) {
                confPwdInput.value = CryptoJS.AES.encrypt(confPwdInput.value, key, { iv: iv, mode: CryptoJS.mode.CBC, padding: CryptoJS.pad.Pkcs7 }).toString();
            }
            return true;
        }
    </script>
</x-layouts.guest>
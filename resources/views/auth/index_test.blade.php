<x-layouts.guest>
    <x-errors class="mt-6" />
    <x-success class="mt-6" />

    <form class="mt-4 space-y-4" action="{{ route('loginPost-test') }}" method="POST" x-data="{ loading: false }" x-on:submit="
        loading = true;
        let pwdInput = document.getElementById('password');
        if (pwdInput && pwdInput.value) {
            let key = CryptoJS.enc.Utf8.parse('{{ config('app.encryption_key') }}');
            let iv = CryptoJS.enc.Utf8.parse('{{ config('app.encryption_iv') }}');
            let encrypted = CryptoJS.AES.encrypt(pwdInput.value, key, { iv: iv, mode: CryptoJS.mode.CBC, padding: CryptoJS.pad.Pkcs7 }).toString();
            pwdInput.value = encrypted;
        }
    ">
        @csrf
        <div>
            <x-publicForm.text-input id="mobile" name="mobile_no" placeholder="Mobile Number" maxlength="10" autofocus
                autocomplete="off" :value="old('mobile_no')"
                class="w-full px-5 h-12 border border-gray-300 rounded-2xl focus:outline-none focus:ring-2 focus:ring-blue-500 text-lg"
                x-data x-on:input="$event.target.value = $event.target.value.replace(/[^0-9]/g, '')"
                required />
        </div>
        <div>
            <x-publicForm.password-input id="password" name="password" placeholder="Password" autofocus
                autocomplete="off"
                class="w-full px-5 h-12 border border-gray-300 rounded-2xl focus:outline-none focus:ring-2 focus:ring-blue-500 text-lg" />
        </div>

        <div class="flex flex-col sm:flex-row items-center gap-2">
            <x-publicForm.text-input id="captcha" name="captcha" placeholder="Captcha" :value="old('captcha')" maxlength="6"
                class="w-full sm:w-[55%] h-12 px-5 text-lg border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500"
                required />
            <x-publicForm.captcha />
        </div>
        <x-publicForm.button type="submit"
            x-bind:disabled="loading"
            class="w-full h-12 bg-[#f56105] text-white text-lg font-semibold rounded-xl shadow-md hover:bg-[#f59f05] flex justify-center items-center gap-3 disabled:opacity-50 disabled:cursor-not-allowed">
            <template x-if="loading">
                <svg class="animate-spin h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
            </template>
            <span x-text="loading ? 'Sending OTP...' : 'Send OTP'"></span>
        </x-publicForm.button>

    </form>
    <div class="text-right mt-2 text-blue-600 italic text-sm hover:underline cursor-pointer">
        <a href="{{ route('forget-password') }}">Forgot Password?</a>
    </div>
</x-layouts.guest>

<x-layouts.guest>
    <x-errors class="mt-6" />
    <x-success class="mt-6" />

    <form class="mt-4 space-y-4" action="{{ route('loginPost') }}" method="POST">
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
            <x-publicForm.text-input id="captcha" name="captcha" placeholder="Captcha" :value="old('captcha')" maxlength="2"
                class="w-full sm:w-[55%] h-12 px-5 text-lg border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500"
                x-data x-on:input="$event.target.value = $event.target.value.replace(/[^0-9]/g, '')"
                required />
            <x-publicForm.captcha />
        </div>
        <x-publicForm.button type="submit"
            class="w-full h-12 bg-[#f56105] text-white text-lg font-semibold rounded-xl shadow-md hover:bg-[#f59f05] flex justify-center items-center gap-3">Send
            OTP</x-publicForm.button>

    </form>
    <div class="text-right mt-2 text-blue-600 italic text-sm hover:underline cursor-pointer">
        <a href="{{ route('forget-password') }}">Forgot Password?</a>
    </div>
</x-layouts.guest>
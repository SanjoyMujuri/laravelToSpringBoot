<x-layouts.guest>
    <x-errors class="mt-6" />
    <x-success class="mt-6" />

    <p class="text-lg font-semibold text-center text-gray-700 mb-2">Dev Login</p>
    <p class="text-sm text-center text-gray-500 mb-4">Mobile number only — no password or OTP</p>

    <form class="mt-4 space-y-4" action="{{ route('dev-login.post') }}" method="POST">
        @csrf
        <div>
            <x-publicForm.text-input id="mobile" name="mobile_no" placeholder="Mobile Number" maxlength="10" autofocus
                autocomplete="off" :value="old('mobile_no')"
                class="w-full px-5 h-12 border border-gray-300 rounded-2xl focus:outline-none focus:ring-2 focus:ring-blue-500 text-lg"
                x-data x-on:input="$event.target.value = $event.target.value.replace(/[^0-9]/g, '')"
                required />
        </div>

        <x-publicForm.button type="submit"
            class="w-full h-12 bg-[#f56105] text-white text-lg font-semibold rounded-xl shadow-md hover:bg-[#f59f05] flex justify-center items-center gap-3">
            Login to Dashboard
        </x-publicForm.button>
    </form>

    <div class="text-center mt-4 text-blue-600 italic text-sm hover:underline cursor-pointer">
        <a href="{{ route('login') }}">Back to normal login</a>
    </div>
</x-layouts.guest>

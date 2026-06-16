<x-layouts.guest>
    <x-errors class="mt-6" />
    <x-success class="mt-6" />
    <form class="mt-4 space-y-4" action="{{ route('process-auth.post') }}" method="POST">
        @csrf
        <div>
            <x-publicForm.text-input id="mobile" name="mobile_no" placeholder="Mobile Number" maxlength="10" autofocus
                autocomplete="off" :value="old('mobile_no')"
                class="w-full px-5 h-12 border border-gray-300 rounded-2xl focus:outline-none focus:ring-2 focus:ring-blue-500 text-lg"
                x-data x-on:input="$event.target.value = $event.target.value.replace(/[^0-9]/g, '')"
                required />
        </div>

        <div>
            <x-publicForm.text-input id="otp" name="otp" placeholder="Password" maxlength="6"
                autocomplete="off"
                class="w-full px-5 h-12 border border-gray-300 rounded-2xl focus:outline-none focus:ring-2 focus:ring-blue-500 text-lg"
                x-data x-on:input="$event.target.value = $event.target.value.replace(/[^0-9]/g, '')"
                required />
        </div>

        <x-publicForm.button type="submit"
            class="w-full h-12 bg-[#f56105] text-white text-lg font-semibold rounded-xl shadow-md hover:bg-[#f59f05] flex justify-center items-center gap-3">
            Login
        </x-publicForm.button>
    </form>
</x-layouts.guest>
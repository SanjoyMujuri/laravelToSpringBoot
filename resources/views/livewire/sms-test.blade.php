<div class="max-w-md mx-auto p-6 bg-white rounded-lg shadow-md mt-10">
    <h2 class="text-2xl font-bold mb-6 text-gray-800">Send SMS Test</h2>

    @if (session()->has('success'))
        <div class="p-4 mb-4 text-sm text-green-700 bg-green-100 rounded-lg" role="alert">
            {{ session('success') }}
        </div>
    @endif

    @if (session()->has('error'))
        <div class="p-4 mb-4 text-sm text-red-700 bg-red-100 rounded-lg" role="alert">
            {{ session('error') }}
        </div>
    @endif

    @if($statusMessage)
        <div class="p-4 mb-4 text-sm text-gray-700 bg-gray-100 rounded-lg break-words">
            <strong>Response:</strong> <br>
            {{ $statusMessage }}
        </div>
    @endif

    <form wire:submit.prevent="sendOtp">
        <div class="mb-4">
            <label for="phoneNumber" class="block mb-2 text-sm font-medium text-gray-900">Phone Number</label>
            <input type="text" id="phoneNumber" wire:model="phoneNumber" class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2.5" placeholder="Enter 10-digit number">
            @error('phoneNumber') <span class="text-red-500 text-xs mt-1">{{ $message }}</span> @enderror
        </div>

        <div class="mb-6">
            <label for="message" class="block mb-2 text-sm font-medium text-gray-900">Message</label>
            <textarea id="message" wire:model="message" rows="4" class="block p-2.5 w-full text-sm text-gray-900 bg-gray-50 rounded-lg border border-gray-300 focus:ring-blue-500 focus:border-blue-500" placeholder="Type your message here..."></textarea>
            @error('message') <span class="text-red-500 text-xs mt-1">{{ $message }}</span> @enderror
        </div>

        <button type="submit" class="text-white bg-blue-700 hover:bg-blue-800 focus:ring-4 focus:outline-none focus:ring-blue-300 font-medium rounded-lg text-sm w-full sm:w-auto px-5 py-2.5 text-center flex items-center justify-center">
            <span wire:loading.remove wire:target="sendOtp">Send SMS</span>
            <span wire:loading wire:target="sendOtp">Sending...</span>
        </button>
    </form>
</div>

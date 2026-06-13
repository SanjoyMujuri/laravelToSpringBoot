<div class="space-y-6">
    @if ($activeMemberIndex === 0)
    {{-- HOF Other Docs --}}
    <div class="bg-gray-50 border border-gray-200 rounded-lg p-5">
        <div class="border-b-2 border-indigo-900 pb-2 mb-4">
            <h3 class="text-lg font-bold text-indigo-950 flex items-center gap-2">
                <span
                    class="text-white rounded-full w-6 h-6 flex items-center justify-center text-xs"
                    style="background-color: #78350f;">E</span>
                Other Documents | অন্যান্য নথিপত্র
            </h3>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            {{-- Q1: CAA Applied --}}
            <div class="flex flex-col h-full">
                <label class="block text-sm font-semibold text-gray-700 mb-1 flex-grow">
                    1. Have you applied under CAA ? *
                    <br><span class="text-xs text-gray-500 font-normal">আপনি কি সিএএ-র অধীনে আবেদন করেছেন?</span>
                </label>
                <select wire:model.live="formData.hof_caa_applied" disabled
                    class="mt-auto w-full border border-gray-300 rounded p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500 @error('formData.hof_caa_applied') border-red-500 @enderror">
                    <option value="">-- Select / নির্বাচন করুন --</option>
                    <option value="Yes">Yes / হ্যাঁ</option>
                    <option value="No">No / না</option>
                </select>
                @error('formData.hof_caa_applied')
                <span class="text-red-600 text-xs mt-1 block">{{ $message }}</span>
                @enderror
            </div>

            {{-- Q2: SIR 2026 Tribunal Pending --}}
            <div class="flex flex-col h-full">
                <label class="block text-sm font-semibold text-gray-700 mb-1 flex-grow">
                    2. If Deleted in SIR 2026, whether case pending in Tribunal ? *
                    <br><span class="text-xs text-gray-500 font-normal">এসআইআর ২০২৬-এ বাতিল হলে ট্রাইব্যুনালে মামলা বিচারাধীন আছে কি?</span>
                </label>
                <select wire:model.live="formData.hof_sir_tribunal_pending" disabled
                    class="mt-auto w-full border border-gray-300 rounded p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500 @error('formData.hof_sir_tribunal_pending') border-red-500 @enderror">
                    <option value="">-- Select / নির্বাচন করুন --</option>
                    <option value="Not Applicable">Not applicable / প্রযোজ্য নয়</option>
                    <option value="Yes">Yes / হ্যাঁ</option>
                    <option value="No">No / না</option>
                </select>
                @error('formData.hof_sir_tribunal_pending')
                <span class="text-red-600 text-xs mt-1 block">{{ $message }}</span>
                @enderror
            </div>
        </div>
    </div>
    @else
    {{-- Member Specific Other Docs --}}
    @php
    $index = $activeMemberIndex - 1;
    @endphp
    @if (($members[$index]['member_type'] ?? 'adult') === 'adult')
    <div class="bg-gray-50 border border-gray-200 rounded-lg p-5"
        wire:key="member-otherdocs-{{ $index }}">
        <div class="border-b-2 border-indigo-900 pb-2 mb-4">
            <h3 class="text-lg font-bold text-indigo-950 flex items-center gap-2">
                <span
                    class="text-white rounded-full w-6 h-6 flex items-center justify-center text-xs"
                    style="background-color: #78350f;">E</span>
                Member #{{ $activeMemberIndex }} Other Documents | সদস্যের অন্যান্য নথিপত্র
            </h3>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            {{-- Q1: CAA Applied --}}
            <div class="flex flex-col h-full">
                <label class="block text-sm font-semibold text-gray-700 mb-1 flex-grow">
                    1. Have you applied under CAA ? *
                    <br><span class="text-xs text-gray-500 font-normal">আপনি কি সিএএ-র অধীনে আবেদন করেছেন?</span>
                </label>
                <select wire:model.live="members.{{ $index }}.caa_applied" disabled
                    class="mt-auto w-full border border-gray-300 rounded p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500 @error("members.{$index}.caa_applied") border-red-500 @enderror">
                    <option value="">-- Select / নির্বাচন করুন --</option>
                    <option value="Yes">Yes / হ্যাঁ</option>
                    <option value="No">No / না</option>
                </select>
                @error("members.{$index}.caa_applied")
                <span class="text-red-600 text-xs mt-1 block">{{ $message }}</span>
                @enderror
            </div>

            {{-- Q2: SIR 2026 Tribunal Pending --}}
            <div class="flex flex-col h-full">
                <label class="block text-sm font-semibold text-gray-700 mb-1 flex-grow">
                    2. If Deleted in SIR 2026, whether case pending in Tribunal ? *
                    <br><span class="text-xs text-gray-500 font-normal">এসআইআর ২০২৬-এ বাতিল হলে ট্রাইব্যুনালে মামলা বিচারাধীন আছে কি?</span>
                </label>
                <select wire:model.live="members.{{ $index }}.sir_tribunal_pending" disabled
                    class="mt-auto w-full border border-gray-300 rounded p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500 @error("members.{$index}.sir_tribunal_pending") border-red-500 @enderror">
                    <option value="">-- Select / নির্বাচন করুন --</option>
                    <option value="Not Applicable">Not applicable / প্রযোজ্য নয়</option>
                    <option value="Yes">Yes / হ্যাঁ</option>
                    <option value="No">No / না</option>
                </select>
                @error("members.{$index}.sir_tribunal_pending")
                <span class="text-red-600 text-xs mt-1 block">{{ $message }}</span>
                @enderror
            </div>
        </div>
    </div>
    @endif
    @endif
</div>

<div class="space-y-6">
    @if ($activeMemberIndex === 0)
    {{-- Family Assets for HOF --}}
    <div class="bg-gray-50 border border-gray-200 rounded-lg p-5">
        <div class="border-b-2 border-indigo-900 pb-2 mb-4">
            <h3 class="text-lg font-bold text-indigo-950 flex items-center gap-2">
                <span
                    class="text-white rounded-full w-6 h-6 flex items-center justify-center text-xs"
                    style="background-color: #78350f;">C1</span>
                Assets | সম্পত্তির বিবরণ
            </h3>
        </div>

        {{-- Land & house --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1 responsive-label-height">House size: &ge;
                    3 Pucca Rooms? * <br><span class="text-xs text-gray-500 font-normal">৩ বা
                        তার বেশি পাকা ঘর আছে কি?</span></label>
                <select wire:model="formData.has_pucca_rooms" disabled
                    class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500">
                    <option value="">-- Select --</option>
                    <option value="Yes">Yes / হ্যাঁ</option>
                    <option value="No">No / না</option>
                </select>
                @error('formData.has_pucca_rooms')
                <span class="text-red-600 text-xs">{{ $message }}</span>
                @enderror
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1 responsive-label-height">Owns land? *
                    <br><span class="text-xs text-gray-500 font-normal">জমি আছে
                        কি?</span></label>
                <select wire:model.live="formData.owns_land" disabled
                    class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500">
                    <option value="">-- Select --</option>
                    <option value="Yes">Yes / হ্যাঁ</option>
                    <option value="No">No / না</option>
                </select>
                @error('formData.owns_land')
                <span class="text-red-600 text-xs">{{ $message }}</span>
                @enderror
            </div>
            @if (($formData['owns_land'] ?? '') === 'Yes')
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1 responsive-label-height">Size of Land (in
                    Decimals) * <br><span class="text-xs text-gray-500 font-normal">জমির মোট
                        পরিমাণ (ডেসিমেলে)</span></label>
                <input type="text" inputmode="decimal" maxlength="10" wire:model="formData.land_size_decimals" disabled
                    @input="
                        let v = $event.target.value.replace(/[^0-9.]/g, '');
                        let p = v.split('.');
                        if(p.length > 2) v = p[0] + '.' + p.slice(1).join('');
                        $event.target.value = v;
                        $wire.set('formData.land_size_decimals', v);
                    "
                    class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500">
                @error('formData.land_size_decimals')
                <span class="text-red-600 text-xs">{{ $message }}</span>
                @enderror

                {{-- <x-upload-button doc-id="108_hof" /> --}}
            </div>
            @endif
        </div>

        {{-- 4-Wheeler + Vehicle Count --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-4">
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1 responsive-label-height">Owns 4-Wheeler? *
                    <br><span class="text-xs text-gray-500 font-normal">৪-চাকার গাড়ি আছে
                        কি?</span></label>
                <select wire:model.live="formData.owns_4_wheeler" disabled
                    class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500">
                    <option value="">-- Select --</option>
                    <option value="Yes">Yes / হ্যাঁ</option>
                    <option value="No">No / না</option>
                </select>
                @error('formData.owns_4_wheeler')
                <span class="text-red-600 text-xs">{{ $message }}</span>
                @enderror
            </div>
            @if (($formData['owns_4_wheeler'] ?? '') === 'Yes')
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1 responsive-label-height">No. of Vehicles *
                    <br><span class="text-xs text-gray-500 font-normal">গাড়ির
                        সংখ্যা</span></label>
                <input type="number" min="1" max="10" wire:model.live="formData.num_vehicles" disabled
                    oninput="if(this.value > 10) this.value = 10;"
                    class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500">
                @error('formData.num_vehicles')
                <span class="text-red-600 text-xs">{{ $message }}</span>
                @enderror
            </div>
            @endif
        </div>

        {{-- Dynamic vehicle detail rows — one row per vehicle --}}
        @if (!empty($formData['vehicles']) && count($formData['vehicles']) > 0)
        <div class="mt-4 space-y-3">
            <p class="text-sm font-semibold text-gray-700 mb-1.5">Vehicle Details / গাড়ির বিবরণ</p>
            @foreach ($formData['vehicles'] as $vi => $vehicle)
            <div wire:key="hof-vehicle-{{ $vi }}"
                class="flex flex-col md:flex-row md:items-start gap-4 p-4 border border-amber-200 rounded-xl bg-amber-50/40 shadow-sm transition-all duration-200">

                {{-- Badge and label aligned vertically with inputs --}}
                <div class="flex items-center gap-3 md:w-32 flex-shrink-0 md:mt-8">
                    <span class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-amber-700 text-white text-xs font-bold shadow-sm">
                        {{ $vi + 1 }}
                    </span>
                    <span class="text-sm font-semibold text-amber-900">Vehicle {{ $vi + 1 }}</span>
                </div>

                <div class="grid grid-cols-1 gap-4 flex-grow">
                    {{-- Registration No --}}
                    <div>
                        <label class="block text-xs font-bold text-amber-900 uppercase tracking-wider mb-1.5">
                            Vehicle Registration No. * <span class="text-gray-500 font-normal">/ গাড়ির রেজিস্ট্রেশন নম্বর</span>
                        </label>
                        <div x-data="{
                                        val: @entangle('formData.vehicles.' . $vi . '.reg_no'),
                                        error: '',
                                        valid: false,
                                        check() {
                                            if (!this.val) {
                                                this.valid = false;
                                                this.error = '';
                                                return;
                                            }
                                            this.valid = this.val.length >= 6 && this.val.length <= 11;
                                            this.error = this.val.length > 0 && !this.valid ? 'Must be between 6 to 11 characters' : '';
                                        }
                                    }" x-init="check(); $watch('val', () => check())">
                            <input type="text"
                                x-model="val" maxlength="11" disabled
                                @input="val = $event.target.value.replace(/[^A-Za-z0-9]/g, ''); $event.target.value = val"
                                placeholder="e.g. WB12345678"
                                class="w-full border border-gray-300 rounded-lg p-2.5 text-sm focus:ring-amber-500 focus:border-amber-500 focus:outline-none uppercase font-mono shadow-sm bg-white">
                            <div class="flex items-center gap-1.5 mt-1" style="min-height: 1.25rem;">
                                <span x-show="valid" class="text-xs text-green-600 font-bold flex items-center gap-0.5">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" />
                                    </svg>
                                    Valid
                                </span>
                                <span x-show="error" x-text="error" class="text-red-500 text-xs font-semibold"></span>
                            </div>
                            @error("formData.vehicles.{$vi}.reg_no")
                            <span class="text-red-600 text-xs block mt-1 font-semibold">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    {{-- Vehicle Model commented out --}}
                    {{--
                    <div>
                        <label class="block text-xs font-bold text-amber-900 uppercase tracking-wider mb-1.5">
                            Vehicle Model * <span class="text-gray-500 font-normal">/ মডেল নাম</span>
                        </label>
                        <input type="text"
                            wire:model="formData.vehicles.{{ $vi }}.model" disabled
                    placeholder="e.g. Maruti Swift"
                    class="w-full border border-gray-300 rounded-lg p-2.5 text-sm focus:ring-amber-500 focus:border-amber-500 focus:outline-none shadow-sm bg-white">
                    <div class="mt-1" style="min-height: 1.25rem;"></div>
                    @error("formData.vehicles.{$vi}.model")
                    <span class="text-red-600 text-xs block mt-1 font-semibold">{{ $message }}</span>
                    @enderror
                </div>
                --}}
            </div>

        </div>
        @endforeach
    </div>
    @endif
    {{-- Total Annual Family Income --}}
    <div class="border-t border-gray-200 pt-4 mt-4">
        <div class="grid grid-cols-1 gap-6">
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1 responsive-label-height">Total Annual
                    Family Income (INR) * <br><span
                        class="text-xs text-gray-500 font-normal">বার্ষিক মোট পারিবারিক
                        আয়</span></label>
                <input type="number" wire:model="formData.total_annual_income" disabled
                    @input="if ($event.target.value.length > 8) $event.target.value = $event.target.value.slice(0, 8); $wire.set('formData.total_annual_income', $event.target.value)"
                    class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500">
                @error('formData.total_annual_income')
                <span class="text-red-600 text-xs">{{ $message }}</span>
                @enderror
            </div>
        </div>
    </div>

</div>

{{-- Health Insurance for HOF --}}
<div class="bg-gray-50 border border-gray-200 rounded-lg p-5">
    <div class="border-b-2 border-indigo-900 pb-2 mb-4">
        <h3 class="text-lg font-bold text-indigo-950 flex items-center gap-2">
            <span
                class="text-white rounded-full w-6 h-6 flex items-center justify-center text-xs"
                style="background-color: #78350f;">C2</span>
            Health Insurance Coverage (HOF) | পরিবার প্রধানের স্বাস্থ্য বীমা বিবরণী
        </h3>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1 responsive-label-height">Has Health Insurance? *
                <br><span class="text-xs text-gray-500 font-normal">স্বাস্থ্য বীমা আছে কি?</span></label>
            <select wire:model.live="formData.has_health_insurance" disabled
                class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500">
                <option value="">-- Select --</option>
                <option value="Yes">Yes / হ্যাঁ</option>
                <option value="No">No / না</option>
            </select>
            @error('formData.has_health_insurance')
            <span class="text-red-600 text-xs">{{ $message }}</span>
            @enderror
        </div>

        @if (($formData['has_health_insurance'] ?? '') === 'Yes')
        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1 responsive-label-height">Health Insurance
                Type * <br><span class="text-xs text-gray-500 font-normal">বীমার
                    প্রকার</span></label>
            <select wire:model.live="formData.health_insurance_type" disabled
                class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500">
                <option value="">-- Select Type --</option>
                <option value="Government">Government / সরকারি (যেমন স্বাস্থ্যসাথী)</option>
                <option value="Private">Private / ব্যক্তিগত</option>
            </select>
            @error('formData.health_insurance_type')
            <span class="text-red-600 text-xs">{{ $message }}</span>
            @enderror

            {{-- <x-upload-button doc-id="107_hof" /> --}}
        </div>
        @if (($formData['health_insurance_type'] ?? '') === 'Government')
        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1 responsive-label-height">Swasthya Sathi URN No.
                <br><span class="text-xs text-gray-500 font-normal">স্বাস্থ্য সাথী ইউ.আর.এন নম্বর</span></label>
            <input type="text" wire:model="formData.swasthya_sathi_urn" disabled
                maxlength="17"
                class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500">
            @error('formData.swasthya_sathi_urn')
            <span class="text-red-600 text-xs">{{ $message }}</span>
            @enderror
        </div>
        @endif
        @endif
    </div>
</div>
@else
{{-- Health Insurance for Adult Member --}}
@php
$index = $activeMemberIndex - 1;
@endphp
@if (($members[$index]['member_type'] ?? 'adult') === 'adult')
<div class="bg-gray-50 border border-gray-200 rounded-lg p-5"
    wire:key="member-insurance-{{ $index }}">
    <div class="border-b-2 border-indigo-900 pb-2 mb-4">
        <h3 class="text-lg font-bold text-indigo-950 flex items-center gap-2">
            <span
                class="text-white rounded-full w-6 h-6 flex items-center justify-center text-xs"
                style="background-color: #78350f;">C</span>
            Health Insurance Coverage (Member #{{ $activeMemberIndex }}) | সদস্যের
            স্বাস্থ্য বীমা বিবরণী
        </h3>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1 responsive-label-height">Has Health Insurance? *
                <br><span class="text-xs text-gray-500 font-normal">স্বাস্থ্য বীমা আছে কি?</span></label>
            <select wire:model.live="members.{{ $index }}.has_health_insurance" disabled
                class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500">
                <option value="">-- Select --</option>
                <option value="Yes">Yes / হ্যাঁ</option>
                <option value="No">No / না</option>
            </select>
            @error("members.{$index}.has_health_insurance")
            <span class="text-red-600 text-xs">{{ $message }}</span>
            @enderror
        </div>

        @if (($members[$index]['has_health_insurance'] ?? '') === 'Yes')
        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1 responsive-label-height">Health
                Insurance Type * <br><span
                    class="text-xs text-gray-500 font-normal">বীমার
                    প্রকার</span></label>
            <select wire:model.live="members.{{ $index }}.health_insurance_type" disabled
                class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500">
                <option value="">-- Select Type --</option>
                <option value="Government">Government / সরকারি (যেমন স্বাস্থ্যসাথী)</option>
                <option value="Private">Private / ব্যক্তিগত</option>
            </select>
            @error("members.{$index}.health_insurance_type")
            <span class="text-red-600 text-xs">{{ $message }}</span>
            @enderror

            {{-- <x-upload-button doc-id="107_member_{{ $index }}" /> --}}
        </div>
        @if (($members[$index]['health_insurance_type'] ?? '') === 'Government')
        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1 responsive-label-height">Swasthya Sathi URN No.
                <br><span class="text-xs text-gray-500 font-normal">স্বাস্থ্য সাথী ইউ.আর.এন নম্বর</span></label>
            <input type="text" wire:model="members.{{ $index }}.swasthya_sathi_urn" disabled
                maxlength="17"
                class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500">
            @error("members.{$index}.swasthya_sathi_urn")
            <span class="text-red-600 text-xs">{{ $message }}</span>
            @enderror
        </div>
        @endif
        @endif
    </div>
</div>
@endif
@endif
</div>

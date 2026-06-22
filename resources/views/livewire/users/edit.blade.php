<div class="bg-gray-100 p-4 rounded shadow mb-4">
    @if (session()->has('success'))
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
            {{ session('success') }}
        </div>
    @endif
    @if (session()->has('error'))
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
            {{ session('error') }}
        </div>
    @endif
    <form wire:submit.prevent="submit">
        <div class="bg-white shadow-md rounded-2xl p-4 flex justify-between items-center">
            <h2 class="text-xl font-semibold text-gray-700">Edit User</h2>
            <x-form.back-button :url="route('user-managements')" />
        </div>

        <div class="bg-white shadow-md rounded p-4 space-y-8">
            <fieldset class="border border-gray-200 rounded-xl p-4">
                <div class="grid gap-6 mt-3 md:grid-cols-3">
                    <x-form.input id="name" name="name" label="Name" required wire:model="name"
                        x-on:input="$el.value = $el.value.replace(/[^A-Za-z\s]/g, '')" />

                    <x-form.input id="mobile" name="mobile" label="Mobile number" required wire:model.defer="mobile"
                        x-on:input="
        $el.value = $el.value.replace(/[^0-9]/g, '').slice(0,10);
        $wire.set('mobile', $el.value);
    " />
                    <x-form.input id="email" name="email" type="email" label="Email address" required
                        wire:model="email" />
                    <x-form.input id="password" name="password" type="password" label="Password (Leave blank to keep unchanged)" 
                        wire:model="password" />
                </div>
            </fieldset>

            <fieldset class="border border-gray-200 rounded-xl p-4">
                <div class="grid gap-6 mt-3 md:grid-cols-3">

                    <x-form.multiselect name="scheme" label="Scheme" wire:model="scheme" :options="$schemes" required :disabled="!$canUpdateRoleScheme" />


                    <x-form.select name="role" id="role" label="Role" required wire:model.live="role" :disabled="!$canUpdateRoleScheme">
                        <option value="">----Select Role----</option>
                        @foreach ($roles as $role)
                            <option value="{{ $role->id }}">{{ $role->name }}</option>
                        @endforeach
                    </x-form.select>

                    @if ($isEnquiryOfficer)
                        <x-form.input id="designation" name="designation" label="Designation" required wire:model="designation" />
                    @endif

                    <x-form.select name="mapping_level" label="Office Type" required
                        wire:model.live="selectedMappingLevel" required :disabled="!$canUpdateRoleScheme">
                        <option value="">-- Select Office Type --</option>
                        @foreach ($mapping_levels as $mapping_level)
                            <option value="{{ $mapping_level->office_type_id }}">{{ $mapping_level->officeType?->name }}
                            </option>
                        @endforeach
                    </x-form.select>

                    <x-form.select name="state" label="State" wire:model.live="selectedState" required :disabled="!$canUpdateRoleScheme || count($states) == 1">
                        @if(count($states) != 1)
                            <option value="">-- Select State --</option>
                        @endif
                        @foreach ($states as $state)
                            <option value="{{ $state->id }}">{{ $state->name }}</option>
                        @endforeach
                    </x-form.select>

                    @if (in_array($selectedMappingLevel, [153, 154, 156, 159]))
                        <x-form.select name="district" label="District" wire:model.live="selectedDistrict" required :disabled="!$canUpdateRoleScheme || count($districts) == 1">
                            @if(count($districts) != 1)
                                <option value="">-- Select District --</option>
                            @endif
                            @foreach ($districts as $district)
                                <option value="{{ $district->id }}">{{ $district->name }}</option>
                            @endforeach
                        </x-form.select>
                    @endif

                    <x-form.select name="office" id="office" label="Offices" required wire:model="office" :disabled="!$canUpdateRoleScheme">
                        <option value="">-- Select Office --</option>
                        @forelse ($offices as $office)
                            <option value="{{ $office->id }}">{{ $office->name }}</option>
                        @empty
                            <option disabled>No offices found for this selection</option>
                        @endforelse
                    </x-form.select>
                </div>
            </fieldset>
            <div class="flex items-center mt-6 gap-3">
                <x-button.primary type="submit" class="bg-blue-500 text-white whitespace-nowrap cursor-pointer">
                    Update
                </x-button.primary>
                <a href="{{ route('user-managements') }}" class="px-4 py-2 bg-gray-500 text-white rounded shadow cursor-pointer hover:bg-gray-600 transition">
                    Cancel
                </a>
            </div>
        </div>
    </form>
</div>

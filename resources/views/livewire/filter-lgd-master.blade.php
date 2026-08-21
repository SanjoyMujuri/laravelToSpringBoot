<div class="bg-white dark:bg-gray-800 shadow-sm border border-amber-100/60 dark:border-gray-700 rounded-xl p-5 space-y-4">
    <div class="grid gap-6 mb-2 md:grid-cols-3">

        @if ($visible['district_dropdown'])
            <x-form.select name="district_id" label="District" wire:model.live="selectedDistrict">
                <option value="">--Select District--</option>
                @foreach ($districts as $district)
                    <option value="{{ $district->id }}">{{ $district->name }}</option>
                @endforeach
            </x-form.select>
        @endif

        @if ($visible['rural_urban_dropdown'])
            <x-form.select name="rural_urban" label="Rural / Urban" wire:model.live="selectedRuralurban">
                <option value="">--Select--</option>
                @foreach (Config::get('constants.rural_urban') as $key => $val)
                    <option value="{{ $key }}">{{ $val }}</option>
                @endforeach
            </x-form.select>
        @endif

        @if ($visible['subdivision_dropdown'])
            <x-form.select name="subdivision_id" label="Subdivision" wire:model.live="selectedSubdivision">
                <option value="">--Select--</option>
                @foreach ($subdivisions as $subdivision)
                    <option value="{{ $subdivision->id }}">{{ $subdivision->name }}</option>
                @endforeach
            </x-form.select>
        @endif

        @if ($visible['block_dropdown'])
            <x-form.select name="blockurban"
                label="{{ $selectedRuralurban == 2 ? 'Block' : ($selectedRuralurban == 1 ? 'Municipality' : 'Block / Municipality') }}"
                wire:model.live="selectedBlockurban">
                <option value="">--Select--</option>
                @if ($selectedRuralurban == 2)
                    @foreach ($blocks as $block)
                        <option value="{{ $block->id }}">{{ $block->name }}</option>
                    @endforeach
                @elseif ($selectedRuralurban == 1)
                    @foreach ($urbanbodys as $urban)
                        <option value="{{ $urban->id }}">{{ $urban->name }}</option>
                    @endforeach
                @endif
            </x-form.select>
        @endif

        @if ($visible['gp_ward_dropdown'])
            <x-form.select name="gpWard"
                label="{{ $selectedRuralurban == 2 ? 'Gram Panchayat' : ($selectedRuralurban == 1 ? 'Ward No' : 'GP / Ward No') }}"
                wire:model.live="selectedGpWard">
                <option value="">--Select--</option>
                @foreach ($gps as $gp)
                    <option value="{{ $gp->lgd_code }}">{{ $gp->name }}</option>
                @endforeach
                @foreach ($wards as $ward)
                    <option value="{{ $ward->id }}">{{ $ward->name }}</option>
                @endforeach
            </x-form.select>
        @endif
        
        @if ($entry_by_filter)
            <x-form.select name="entry_by" label="Entry By" wire:model="entry_by">
                <option value="All">All</option>
                <option value="Office">Office</option>
                <option value="Citizen">Citizen</option>
            </x-form.select>
        @endif

        @if ($show_date_range == 1 || $show_date_range === true || $show_date_range == '1')
            <div class="col-span-1 md:col-span-2 grid grid-cols-1 md:grid-cols-2 gap-6">
                <x-form.select name="date_type" label="Date Condition" wire:model="date_type">
                    <option value="">--Select Condition--</option>
                    <option value="after">After Date</option>
                    <option value="before">Before Date</option>
                </x-form.select>

                <x-form.input type="date" name="filter_date" label="Select Date (Optional)" wire:model="filter_date" min="{{ $min_date }}" max="{{ $max_date }}" onkeydown="return false;" onclick="this.showPicker ? this.showPicker() : null" />
            </div>
        @endif

        @if ($show_approval_at == 1 || $show_approval_at === true || $show_approval_at == '1')
            <div class="col-span-1 md:col-span-2 grid grid-cols-1 md:grid-cols-2 gap-6">
                <x-form.select name="approval_date_type" label="Approval Date Condition" wire:model="approval_date_type">
                    <option value="">--Select Condition--</option>
                    <option value="after">After Date</option>
                    <option value="before">Before Date</option>
                </x-form.select>

                <x-form.input type="date" name="approval_filter_date" label="Select Approval Date (Optional)" wire:model="approval_filter_date" min="{{ $min_date }}" max="{{ $max_date }}" onkeydown="return false;" onclick="this.showPicker ? this.showPicker() : null" />
            </div>
        @endif
        
        @if ($button_show == 1)
            <div class="flex items-center mt-6 gap-3">
                <x-button.primary
                    x-on:click="
        Livewire.dispatch('showLoader');
        $wire.applyFilters();
    "
                    class="!bg-orange-600 hover:!bg-orange-700 text-white shadow-sm whitespace-nowrap cursor-pointer transition-colors focus:ring-2 focus:ring-orange-500 focus:outline-none border-none">
                    Search
                </x-button.primary>
                 <x-button.primary wire:click="resetFilters"
                    class="!bg-amber-600 hover:!bg-amber-700 text-white shadow-sm whitespace-nowrap cursor-pointer transition-colors focus:ring-2 focus:ring-amber-500 focus:outline-none border-none">
                    Reset
                </x-button.primary>
            </div>
        @endif
    </div>
</div>

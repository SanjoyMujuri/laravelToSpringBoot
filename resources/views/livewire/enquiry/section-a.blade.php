<div class="space-y-6">
    @if ($activeMemberIndex === 0)
    {{-- HOF Basic Identity --}}
    <div class="bg-gray-50 border border-gray-200 rounded-lg p-5">
        <div class="border-b-2 border-indigo-900 pb-2 mb-4">
            <h3 class="text-lg font-bold text-indigo-950 flex items-center gap-2">
                <span class="text-white rounded-full w-6 h-6 flex items-center justify-center text-xs"
                    style="background-color: #78350f;">A1</span>
                Family Head Identity | পরিবার প্রধানের পরিচয়
            </h3>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <div class="md:col-span-2 lg:col-span-1">
                <label class="block text-sm font-semibold text-gray-700 mb-1 responsive-label-height">Name of Head of
                    Family (HOF) * <br><span class="text-xs text-gray-500 font-normal">পরিবার
                        প্রধানের নাম</span></label>
                <div x-data="{
                        val: @entangle('formData.hof_name'),
                        error: '',
                        valid: false,
                        check() {
                            if (!this.val) {
                                this.valid = false;
                                this.error = '';
                                return;
                            }
                            let cleaned = window.cleanInput.lettersOnly(this.val);
                            if (this.val !== cleaned) { this.val = cleaned; }
                            this.valid = window.checkValid.name(this.val);
                            this.error = this.val.length > 0 && !this.valid ? 'Letters/dots/spaces only' : '';
                        }
                    }" x-init="check();
                    $watch('val', () => check())">
                    <input type="text" x-model="val"
                        class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500">
                    <div class="flex items-center gap-2 mt-0.5" style="min-height: 1.25rem;">
                        <span x-show="valid" class="text-xs text-green-600 font-semibold">✓
                            Valid</span>
                        <span x-show="error" x-text="error" class="text-red-500 text-xs font-semibold"></span>
                    </div>
                </div>
                @error('formData.hof_name')
                <span class="text-red-600 text-xs">{{ $message }}</span>
                @enderror
            </div>
            
            <div class="md:col-span-1 lg:col-span-1">
                <label class="block text-sm font-semibold text-gray-700 mb-1 responsive-label-height">Date of Birth of
                    HOF * <br><span class="text-xs text-gray-500 font-normal">জন্ম
                        তারিখ</span></label>
                <input type="date" wire:model.blur="formData.hof_dob" disabled
                    max="{{ date('Y-m-d', strtotime('-18 years')) }}"
                    @input="if ($event.target.value) {
                        let parts = $event.target.value.split('-');
                        if (parts[0] && parts[0].length > 4) {
                            parts[0] = parts[0].slice(0, 4);
                            $event.target.value = parts.join('-');
                        }
                    }"
                    @change="if ($event.target.value) {
                        let parts = $event.target.value.split('-');
                        let year = parts[0] ? parseInt(parts[0]) : 0;
                        if (year >= 1000) {
                            if ($event.target.max && $event.target.value > $event.target.max) {
                                $event.target.value = $event.target.max;
                                $dispatch('input', $event.target.value);
                            }
                        }
                    }"
                    class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500">
                @error('formData.hof_dob')
                <span class="text-red-600 text-xs">{{ $message }}</span>
                @enderror
            </div>
            
            <div class="md:col-span-1 lg:col-span-1">
                <label class="block text-sm font-semibold text-gray-700 mb-1 responsive-label-height">Gender of HOF *
                    <br><span class="text-xs text-gray-500 font-normal">লিঙ্গ</span></label>
                <select wire:model.live="formData.hof_gender" disabled
                    class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500">
                    <option value="">-- Select --</option>
                    @foreach ($genders as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
                @error('formData.hof_gender')
                <span class="text-red-600 text-xs">{{ $message }}</span>
                @enderror
            </div>
            
            @if ($this->isHofFemale25to60())
            <div class="md:col-span-2 lg:col-span-1">
                <label class="block text-sm font-semibold text-gray-700 mb-1 responsive-label-height">Applying for
                    Annapurna Yojana? <br><span class="text-xs text-gray-500 font-normal">অন্নপূর্ণা যোজনার জন্য আবেদন করছেন?</span></label>
                <select wire:model.live="formData.hof_applying_for_ay" disabled
                    class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500">
                    <option value="">Please select</option>
                    <option value="Yes">Yes / হ্যাঁ</option>
                    <option value="No">No / না</option>
                </select>
                @error('formData.hof_applying_for_ay')
                <span class="text-red-600 text-xs">{{ $message }}</span>
                @enderror
            </div>
            @endif

            <div class="md:col-span-2 lg:col-span-2">
                <label class="block text-sm font-semibold text-gray-700 mb-1 responsive-label-height">Aadhaar of HOF *
                    <br><span class="text-xs text-gray-500 font-normal">আধার নম্বর</span></label>
                <div x-data="{
                        val: @entangle('formData.hof_aadhaar'),
                        error: '',
                        valid: false,
                        check() {
                            if (!this.val) {
                                this.valid = false;
                                this.error = '';
                                return;
                            }
                            let cleaned = window.cleanInput.numeric(this.val, 12);
                            if (this.val !== cleaned) { this.val = cleaned; }
                            this.valid = window.checkValid.aadhaar(this.val);
                            this.error = this.val.length > 0 && !this.valid ? 'Invalid checksum' : '';
                        }
                    }" x-init="check();
                    $watch('val', () => check())">
                    <input type="text" x-model="val" maxlength="12" disabled
                        class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500 font-mono">
                    <div class="flex items-center gap-2 mt-0.5" style="min-height: 1.25rem;">
                        <span x-show="valid" class="text-xs text-green-600 font-semibold">✓
                            Valid Aadhaar</span>
                        <span x-show="error" x-text="error" class="text-red-500 text-xs font-semibold"></span>
                    </div>
                </div>
                @error('formData.hof_aadhaar')
                <span class="text-red-600 text-xs">{{ $message }}</span>
                @enderror

                <div class="mt-2">
                    <x-upload-button doc-id="1050_hof" />
                </div>
                @error('uploadedDocuments.1050_hof')
                <span class="text-red-600 text-xs">{{ $message }}</span>
                @enderror
            </div>
            
            <div class="md:col-span-1 lg:col-span-1">
                <label class="block text-sm font-semibold text-gray-700 mb-1 responsive-label-height">Contact No *
                    <br><span class="text-xs text-gray-500 font-normal">যোগাযোগ নম্বর (মোবাইল)</span></label>
                <div x-data="{
                        val: @entangle('formData.contact_no'),
                        error: '',
                        valid: false,
                        check() {
                            if (!this.val) {
                                this.valid = false;
                                this.error = '';
                                return;
                            }
                            let cleaned = window.cleanInput.numeric(this.val, 10);
                            if (this.val !== cleaned) { this.val = cleaned; }
                            this.valid = window.checkValid.contact_no(this.val);
                            this.error = this.val.length > 0 && !this.valid ? 'Must be 10 digits' : '';
                        }
                    }" x-init="check();
                    $watch('val', () => check())">
                    <input type="text" x-model="val" maxlength="10"
                        class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500">
                    <div class="flex items-center gap-2 mt-0.5" style="min-height: 1.25rem;">
                        <span x-show="valid" class="text-xs text-green-600 font-semibold">✓
                            Valid</span>
                        <span x-show="error" x-text="error" class="text-red-500 text-xs font-semibold"></span>
                    </div>
                </div>
                @error('formData.contact_no')
                <span class="text-red-600 text-xs">{{ $message }}</span>
                @enderror
            </div>
            
            <div class="md:col-span-1 lg:col-span-1">
                <label class="block text-sm font-semibold text-gray-700 mb-1 responsive-label-height">Category *
                    <br><span class="text-xs text-gray-500 font-normal">শ্রেণী</span></label>
                <select wire:model.live="formData.category" disabled
                    class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500">
                    <option value="">-- Select --</option>
                    @foreach ($categories as $cat)
                    @php
                    $val = $cat === 'EWS' ? 'UR-EWS' : $cat;
                    @endphp
                    <option value="{{ $val }}">
                        {{ $val }}
                        @if ($val === 'UR')
                        / সাধারণ
                        @elseif($val === 'UR-EWS')
                        / সাধারণ (অর্থনৈতিকভাবে অনগ্রসর)
                        @elseif($val === 'SC')
                        / তফসিলি জাতি
                        @elseif($val === 'ST')
                        / তফসিলি উপজাতি
                        @elseif($val === 'OBC')
                        / অন্যান্য অনগ্রসর শ্রেণী
                        @endif
                    </option>
                    @endforeach
                    @if (!in_array('PVTG', $categories))
                    <option value="PVTG">PVTG / বিশেষ দুর্বল উপজাতি শ্রেণী</option>
                    @endif
                </select>
                @error('formData.category')
                <span class="text-red-600 text-xs">{{ $message }}</span>
                @enderror
            </div>

            <div class="md:col-span-1 lg:col-span-2">
                <label class="block text-sm font-semibold text-gray-700 mb-1 responsive-label-height">Religion *
                    <br><span class="text-xs text-gray-500 font-normal">ধর্ম</span></label>
                <select wire:model.live="formData.religion" disabled
                    class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500">
                    <option value="">-- Select --</option>
                    @foreach ($religions as $val => $label)
                    <option value="{{ $val }}">{{ $label }}</option>
                    @endforeach
                </select>
                @error('formData.religion')
                <span class="text-red-600 text-xs">{{ $message }}</span>
                @enderror
            </div>

            @if (in_array($formData['category'] ?? '', ['SC', 'ST', 'OBC']))
            <div class="md:col-span-1 lg:col-span-2">
                <label class="block text-sm font-semibold text-gray-700 mb-1 responsive-label-height">Caste Certificate No. <br><span class="text-xs text-gray-500 font-normal">জাতিগত সংশাপত্র নং</span></label>
                <input type="text" wire:model="formData.caste_certificate_no" @if(!in_array('formData.caste_certificate_no', $originalBlankFields)) disabled @endif
                    placeholder="Enter Caste Certificate Number"
                    class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500">
                @error('formData.caste_certificate_no')
                <span class="text-red-600 text-xs">{{ $message }}</span>
                @enderror
            </div>
            @elseif (($formData['category'] ?? '') == 'UR-EWS')
            <div class="md:col-span-1 lg:col-span-2">
                <label class="block text-sm font-semibold text-gray-700 mb-1 responsive-label-height">EWS Certificate No. <br><span class="text-xs text-gray-500 font-normal">ইডব্লিউএস সংশাপত্র নং</span></label>
                <input type="text" wire:model="formData.ews_certificate_no" @if(!in_array('formData.ews_certificate_no', $originalBlankFields)) disabled @endif
                    placeholder="Enter EWS Certificate Number"
                    class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500">
                @error('formData.ews_certificate_no')
                <span class="text-red-600 text-xs">{{ $message }}</span>
                @enderror
            </div>
            @elseif (($formData['category'] ?? '') == 'PVTG')
            <div class="md:col-span-1 lg:col-span-2">
                <label class="block text-sm font-semibold text-gray-700 mb-1 responsive-label-height">PVTG Certificate/Declaration No. <br><span class="text-xs text-gray-500 font-normal">পিভিটিজি সংশাপত্র নং</span></label>
                <input type="text" wire:model="formData.pvtg_certificate_no" @if(!in_array('formData.pvtg_certificate_no', $originalBlankFields)) disabled @endif
                    placeholder="Enter PVTG ID/Declaration No"
                    class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500">
                @error('formData.pvtg_certificate_no')
                <span class="text-red-600 text-xs">{{ $message }}</span>
                @enderror
            </div>
            @endif

            <div class="md:col-span-1 lg:col-span-2">
                <label class="block text-sm font-semibold text-gray-700 mb-1 responsive-label-height">No. of Family Members (number only)<br><span class="text-xs text-gray-500 font-normal">পরিবারের মোট সদস্য সংখ্যা</span></label>
                <input type="number" min="1" max="20" wire:model.live="formData.num_family_members" disabled readonly
                    x-data="{ num: @entangle('formData.num_family_members') }"
                    x-init="$watch('num', val => { if(val > 20) window.location.reload(); })"
                    class="w-full border border-gray-300 rounded p-2 text-sm font-semibold text-gray-700 bg-gray-100 cursor-not-allowed">
            </div>
        </div>
    </div>

    {{-- HOF Address --}}
    <div class="bg-gray-50 border border-gray-200 rounded-lg p-5">
        <div class="border-b-2 border-indigo-900 pb-2 mb-4">
            <h3 class="text-lg font-bold text-indigo-950 flex items-center gap-2">
                <span class="text-white rounded-full w-6 h-6 flex items-center justify-center text-xs"
                    style="background-color: #78350f;">A2</span>
                Address (Permanent Address) | স্থায়ী ঠিকানা
            </h3>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1 responsive-label-height">State * <br><span
                        class="text-xs text-gray-500 font-normal">রাজ্য</span></label>
                <input type="text" wire:model="formData.state" disabled readonly
                    class="w-full bg-gray-100 border border-gray-300 rounded p-2 text-sm font-semibold">
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1 responsive-label-height">District *
                    <br><span class="text-xs text-gray-500 font-normal">জেলা</span></label>
                @php
                    $lockedDistrict = collect($districts)->firstWhere('id', $formData['district_id'] ?? '');
                @endphp
                <input type="text"
                    value="{{ $lockedDistrict ? strtoupper($lockedDistrict->name) : '' }}"
                    readonly
                    class="w-full bg-gray-100 border border-gray-300 rounded p-2 text-sm font-semibold cursor-not-allowed text-gray-700">
                {{-- Hidden input to keep the wire:model binding active --}}
                <input type="hidden" wire:model="formData.district_id" disabled>
                @error('formData.district_id')
                <span class="text-red-600 text-xs">{{ $message }}</span>
                @enderror
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1 responsive-label-height">Rural / Urban *
                    <br><span class="text-xs text-gray-500 font-normal">গ্রামীণ / শহর
                        এলাকা</span></label>
                <select wire:model.live="formData.rural_urban" disabled
                    class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500">
                    <option value="">-- Select Rural/Urban --</option>
                    <option value="2">Rural (Block) / গ্রামীণ</option>
                    <option value="1">Urban (Municipality/Corporation) / শহর</option>
                </select>
                @error('formData.rural_urban')
                <span class="text-red-600 text-xs">{{ $message }}</span>
                @enderror
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mt-4">
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1 responsive-label-height">Block /
                    Municipality * <br><span class="text-xs text-gray-500 font-normal">ব্লক /
                        পৌরসভা</span></label>
                <select wire:model.live="formData.blockurban" disabled
                    class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500"
                    {{ empty($blocks) ? 'disabled' : '' }}>
                    <option value="">-- Select --</option>
                    @foreach ($blocks as $b)
                    <option value="{{ $b->id }}">{{ strtoupper($b->name) }}
                    </option>
                    @endforeach
                </select>
                @error('formData.blockurban')
                <span class="text-red-600 text-xs">{{ $message }}</span>
                @enderror
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1 responsive-label-height">GP / Ward *
                    <br><span class="text-xs text-gray-500 font-normal">গ্রাম পঞ্চায়েত /
                        ওয়ার্ড</span></label>
                <select wire:model="formData.gpward" disabled
                    class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500"
                    {{ empty($gps) ? 'disabled' : '' }}>
                    <option value="">-- Select --</option>
                    @foreach ($gps as $g)
                    <option value="{{ $g->id }}">{{ strtoupper($g->name) }}
                    </option>
                    @endforeach
                </select>
                @error('formData.gpward')
                <span class="text-red-600 text-xs">{{ $message }}</span>
                @enderror
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1 responsive-label-height">
                    @if(in_array($formData['create_mode'] ?? 'O', ['o', 'C', 'c']))
                        Address * <br><span class="text-xs text-gray-500 font-normal">সম্পূর্ণ ঠিকানা</span>
                    @else
                        Village / Town / City * <br><span class="text-xs text-gray-500 font-normal">গ্রাম / শহর</span>
                    @endif
                </label>
                @if(in_array($formData['create_mode'] ?? 'O', ['o', 'C', 'c']))
                    <textarea wire:model="formData.village_town" rows="3"
                        oninput="this.value = this.value.replace(/[^a-zA-Z0-9\s\/\-,.]/g, '')"
                        class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500"></textarea>
                @else
                    <input type="text" wire:model="formData.village_town"
                        oninput="this.value = this.value.replace(/[^a-zA-Z0-9\s\/\-,.]/g, '')"
                        class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500">
                @endif
                @error('formData.village_town')
                <span class="text-red-600 text-xs">{{ $message }}</span>
                @enderror
            </div>
        </div>

        @if(!in_array($formData['create_mode'] ?? 'O', ['o', 'C', 'c']))
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mt-4">
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1 responsive-label-height">House / Premise
                    No <br><span class="text-xs text-gray-500 font-normal">বাড়ির
                        নম্বর</span></label>
                <input type="text" wire:model="formData.house_no"
                    oninput="this.value = this.value.replace(/[^a-zA-Z0-9\s\/\-,.]/g, '')"
                    class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500">
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1 responsive-label-height">Police Station *
                    <br><span class="text-xs text-gray-500 font-normal">থানা</span></label>
                <select wire:model="formData.police_station"
                    class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500"
                    {{ empty($police_stations) ? 'disabled' : '' }}>
                    <option value="">-- Select --</option>
                    @foreach ($police_stations as $ps)
                    <option value="{{ $ps->id }}">{{ strtoupper($ps->name) }}</option>
                    @endforeach
                </select>
                @error('formData.police_station')
                <span class="text-red-600 text-xs">{{ $message }}</span>
                @enderror
            </div>
            <div x-data="{
                    val: @entangle('formData.post_office'),
                    districtId: @entangle('formData.district_id'),
                    pincodeVal: @entangle('formData.pincode'),
                    pincodesList: [],
                    suggestions: [],
                    isOpen: false,
                    highlightedIndex: -1,
                    isLoading: false,
                    async loadPincodes() {
                        if (window.globalPincodesList) {
                            this.pincodesList = window.globalPincodesList;
                            return;
                        }
                        this.isLoading = true;
                        try {
                            let response = await fetch(window.pincodeUrl);
                            if (response.ok) {
                                window.globalPincodesList = await response.json();
                                this.pincodesList = window.globalPincodesList;
                            }
                        } catch (e) {
                            console.error('Error loading pincodes:', e);
                        } finally {
                            this.isLoading = false;
                        }
                    },
                    async updateSuggestions() {
                        if (!this.districtId) {
                            this.suggestions = [];
                            return;
                        }
                        if (this.pincodesList.length === 0) {
                            await this.loadPincodes();
                        }
                        let searchVal = (this.val || '').trim().toLowerCase();
                        let filtered = this.pincodesList.filter(b => b.district_id == this.districtId);
                        if (searchVal) {
                            filtered = filtered.filter(b => b.officename.toLowerCase().includes(searchVal));
                        }
                        let seen = new Set();
                        this.suggestions = filtered.filter(b => {
                            let key = `${b.officename.toLowerCase()}-${b.pincode}`;
                            if (seen.has(key)) return false;
                            seen.add(key);
                            return true;
                        }).slice(0, 50);
                    },
                    selectItem(item) {
                        this.val = item.officename;
                        this.pincodeVal = item.pincode.toString();
                        this.isOpen = false;
                        this.highlightedIndex = -1;
                        this.$wire.set('formData.post_office', this.val);
                        this.$wire.set('formData.pincode', this.pincodeVal);
                    }
                }" x-init="
                    $watch('districtId', () => {
                        val = '';
                        pincodeVal = '';
                        suggestions = [];
                    });
                    $watch('val', () => {
                        updateSuggestions();
                    });
                " @click.away="isOpen = false" class="relative">
                <label class="block text-sm font-semibold text-gray-700 mb-1 responsive-label-height">Post Office *
                    <br><span class="text-xs text-gray-500 font-normal">ডাকঘর</span></label>
                <input type="text"
                    x-model="val"
                    @focus="isOpen = true; updateSuggestions();"
                    @keydown.arrow-down.prevent="isOpen = true; highlightedIndex = Math.min(highlightedIndex + 1, suggestions.length - 1)"
                    @keydown.arrow-up.prevent="isOpen = true; highlightedIndex = Math.max(highlightedIndex - 1, 0)"
                    @keydown.enter.prevent="if (isOpen && highlightedIndex > -1) { selectItem(suggestions[highlightedIndex]); }"
                    @keydown.escape="isOpen = false"
                    class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500"
                    placeholder="Type to search post office / ডাকঘর খুঁজতে টাইপ করুন...">

                <div x-show="isOpen && (suggestions.length > 0 || isLoading || !districtId)"
                    class="absolute z-50 w-full mt-1 bg-white border border-gray-200 rounded shadow-lg max-h-60 overflow-y-auto"
                    style="display: none;">
                    <template x-if="isLoading">
                        <div class="p-3 text-sm text-gray-500 flex items-center gap-2">
                            <svg class="animate-spin h-4 w-4 text-indigo-500" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            Loading post offices...
                        </div>
                    </template>
                    <template x-if="!isLoading && !districtId">
                        <div class="p-3 text-sm text-amber-600 font-semibold bg-amber-50">
                            Please select a district first / প্রথমে জেলা নির্বাচন করুন
                        </div>
                    </template>
                    <template x-if="!isLoading && districtId && suggestions.length === 0 && val">
                        <div class="p-3 text-sm text-gray-500">
                            No post offices found / কোন ডাকঘর পাওয়া যায়নি
                        </div>
                    </template>
                    <template x-if="!isLoading && districtId">
                        <template x-for="(item, index) in suggestions" :key="item.officename + '-' + item.pincode">
                            <div @click="selectItem(item)"
                                @mouseenter="highlightedIndex = index"
                                :class="{ 'bg-indigo-600 text-white': highlightedIndex === index, 'text-gray-900 hover:bg-gray-100': highlightedIndex !== index }"
                                class="cursor-pointer select-none p-2.5 text-sm transition-colors duration-100 flex justify-between items-center">
                                <span x-text="item.officename" class="font-medium"></span>
                                <span class="text-xs" :class="{ 'text-indigo-200': highlightedIndex === index, 'text-gray-500': highlightedIndex !== index }" x-text="'Pin: ' + item.pincode"></span>
                            </div>
                        </template>
                    </template>
                </div>
                @error('formData.post_office')
                <span class="text-red-600 text-xs">{{ $message }}</span>
                @enderror
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1 responsive-label-height">Pincode *
                    <br><span class="text-xs text-gray-500 font-normal">পিন কোড</span></label>
                <div x-data="{
                        val: @entangle('formData.pincode'),
                        error: '',
                        valid: false,
                        check() {
                            if (!this.val) {
                                this.valid = false;
                                this.error = '';
                                return;
                            }
                            let cleaned = window.cleanInput.numeric(this.val, 6);
                            if (this.val !== cleaned) { this.val = cleaned; }
                            this.valid = window.checkValid.pincode(this.val);
                            this.error = this.val.length > 0 && !this.valid ? 'Must be 6 digits' : '';
                        }
                    }" x-init="check();
                    $watch('val', () => check())">
                    <input type="text" x-model="val" maxlength="6" readonly
                        class="w-full bg-gray-100 border border-gray-300 rounded p-2 text-sm cursor-not-allowed font-mono text-gray-600 focus:outline-none"
                        placeholder="PIN CODE">
                    <div class="flex items-center gap-2 mt-0.5" style="min-height: 1.25rem;">
                        <span x-show="valid" class="text-xs text-green-600 font-semibold">✓
                            Valid</span>
                        <span x-show="error" x-text="error" class="text-red-500 text-xs font-semibold"></span>
                    </div>
                </div>
                @error('formData.pincode')
                <span class="text-red-600 text-xs">{{ $message }}</span>
                @enderror
            </div>
        </div>
        @endif
    </div>


    {{-- HOF EPIC / Voter Details --}}
    <div class="bg-gray-50 border border-gray-200 rounded-lg p-5">
        <div class="border-b-2 border-indigo-900 pb-2 mb-4">
            <h3 class="text-lg font-bold text-indigo-950 flex items-center gap-2">
                <span class="text-white rounded-full w-6 h-6 flex items-center justify-center text-xs"
                    style="background-color: #78350f;">A4</span>
                HOF EPIC/Voter Card Details | ভোটার কার্ড বিবরণী
            </h3>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">HOF EPIC/Voter
                    No. @if ($this->getAgeFromDob($formData['hof_dob'] ?? '') >= 18)
                    *
                    @endif <br><span class="text-xs text-gray-500 font-normal">ভোটার কার্ড
                        নম্বর</span></label>
                <div x-data="{
                        val: @entangle('formData.hof_epic_no'),
                        error: '',
                        valid: false,
                        check() {
                            if (!this.val) {
                                this.valid = false;
                                this.error = '';
                                return;
                            }
                            let cleaned = window.cleanInput.epic(this.val, 25);
                            if (this.val !== cleaned) { this.val = cleaned; }
                            this.valid = window.checkValid.epic(this.val);
                            this.error = this.val.length > 0 && !this.valid ? 'Enter Proper Format' : '';
                        }
                    }" x-init="check();
                    $watch('val', () => check())">
                    <input type="text" x-model="val" maxlength="25" disabled
                        @keypress="if ($event.key.length === 1 && !/[A-Za-z0-9\/]/.test($event.key)) $event.preventDefault();"
                        @input="val = window.cleanInput.epic($event.target.value, 25); $event.target.value = val;"
                        class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500 uppercase font-mono">
                    <div class="flex items-center gap-2 mt-0.5" style="min-height: 1.25rem;">
                        <span x-show="valid" class="text-xs text-green-600 font-semibold">✓
                            Valid EPIC</span>
                        <span x-show="error" x-text="error" class="text-red-500 text-xs font-semibold"></span>
                    </div>
                </div>
                @error('formData.hof_epic_no')
                <span class="text-red-600 text-xs">{{ $message }}</span>
                @enderror
                <x-upload-button doc-id="102_hof" />
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Assembly Constituency No.
                    @if ($this->getAgeFromDob($formData['hof_dob'] ?? '') >= 18)
                    *
                    @endif <br><span class="text-xs text-gray-500 font-normal">বিধানসভা
                        নং</span>
                </label>
                <select wire:model.live="formData.hof_assembly_constituency" disabled
                    class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500">
                    <option value="">-- Select AC --</option>
                    @foreach ($this->getFilteredAssemblies() as $assembly)
                    <option value="{{ $assembly['id'] }}">{{ $assembly['id'] }} - {{ $assembly['text'] }}
                    </option>
                    @endforeach
                </select>
                @error('formData.hof_assembly_constituency')
                <span class="text-red-600 text-xs">{{ $message }}</span>
                @enderror
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Part No. of Electoral Roll
                    @if ($this->getAgeFromDob($formData['hof_dob'] ?? '') >= 18)
                    *
                    @endif <br><span class="text-xs text-gray-500 font-normal">পার্ট
                        নং</span>
                </label>
                <input type="text" wire:model.live="formData.hof_part_no" disabled
                    maxlength="10" oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                    class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500">
                @error('formData.hof_part_no')
                <span class="text-red-600 text-xs">{{ $message }}</span>
                @enderror
            </div>
        </div>
    </div>

    {{-- HOF Physical Disability --}}
    <div class="bg-gray-50 border border-gray-200 rounded-lg p-5 mt-6">
        <div class="border-b-2 border-indigo-900 pb-2 mb-4">
            <h3 class="text-lg font-bold text-indigo-950 flex items-center gap-2">
                <span class="text-white rounded-full w-6 h-6 flex items-center justify-center text-xs"
                    style="background-color: #78350f;">A5</span>
                A.11. Disability | শারীরিক প্রতিবন্ধকতা
            </h3>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1 responsive-label-height">Disability Yes/No *
                    <br><span class="text-xs text-gray-500 font-normal">শারীরিক প্রতিবন্ধকতা হ্যাঁ/না</span></label>
                <select wire:model.live="formData.hof_physical_disability" disabled
                    class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500">
                    <option value="">-- Select --</option>
                    <option value="Yes">Yes / হ্যাঁ</option>
                    <option value="No">No / না</option>
                </select>
                @error('formData.hof_physical_disability')
                <span class="text-red-600 text-xs">{{ $message }}</span>
                @enderror
            </div>

            @if (($formData['hof_physical_disability'] ?? '') === 'Yes')
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1 responsive-label-height">% of Disability
                    <br><span class="text-xs text-gray-500 font-normal">প্রতিবন্ধকতার শতাংশ</span></label>
                <input type="number" wire:model.live="formData.hof_physical_disability_percentage" @if(!in_array('formData.hof_physical_disability_percentage', $originalBlankFields)) disabled @endif
                    @input="if ($event.target.value > 100) $event.target.value = 100;"
                    class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500" min="1" max="100">
                @error('formData.hof_physical_disability_percentage')
                <span class="text-red-600 text-xs">{{ $message }}</span>
                @enderror
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1 responsive-label-height">Certificate Number (Non Mandatory)
                    <br><span class="text-xs text-gray-500 font-normal">সংশাপত্র নম্বর</span></label>
                <input type="text" wire:model.live="formData.hof_physical_disability_cert_no" @if(!in_array('formData.hof_physical_disability_cert_no', $originalBlankFields)) disabled @endif
                    class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500">
                @error('formData.hof_physical_disability_cert_no')
                <span class="text-red-600 text-xs">{{ $message }}</span>
                @enderror
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1 responsive-label-height">Upload Certificate (Mandatory)
                    <br><span class="text-xs text-gray-500 font-normal">সংশাপত্র আপলোড করুন</span></label>
                <div class="mt-2">
                    <x-upload-button doc-id="123_hof" />
                </div>
            </div>
            @endif
        </div>
    </div>
    @else
    {{-- Member Basic Identity --}}
    @php
    $index = $activeMemberIndex - 1;
    @endphp
    <div class="bg-gray-50 border border-gray-200 rounded-lg p-5" wire:key="member-identity-{{ $index }}">
        <div class="border-b-2 border-indigo-900 pb-2 mb-4">
            <h3 class="text-lg font-bold text-indigo-950 flex items-center gap-2">
                <span class="text-white rounded-full w-6 h-6 flex items-center justify-center text-xs"
                    style="background-color: #78350f;">M1</span>
                Member #{{ $activeMemberIndex }} Basic Identity | সদস্যের পরিচয় ও সম্পর্ক
            </h3>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-4 pb-4 border-b border-gray-200">
            <div class="md:col-span-4">
                <label class="block text-sm font-semibold text-gray-700 mb-2">Member Category *
                    <br><span class="text-xs text-gray-500 font-normal">সদস্যের
                        বিভাগ</span></label>
                <div class="flex items-center gap-6">
                    <label class="inline-flex items-center cursor-pointer">
                        <input type="radio" wire:model.live="members.{{ $index }}.member_type" disabled
                            value="adult" class="h-4 w-4 text-amber-700 border-gray-300 focus:ring-amber-500">
                        <span class="ml-2 text-sm font-medium text-gray-900">Adult /
                            প্রাপ্তবয়স্ক</span>
                    </label>
                    <label class="inline-flex items-center cursor-pointer">
                        <input type="radio" wire:model.live="members.{{ $index }}.member_type" disabled
                            value="child" class="h-4 w-4 text-amber-700 border-gray-300 focus:ring-amber-500">
                        <span class="ml-2 text-sm font-medium text-gray-900">Child /
                            শিশু</span>
                    </label>
                </div>
                @error("members.{$index}.member_type")
                <span class="text-red-600 text-xs">{{ $message }}</span>
                @enderror
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1 responsive-label-height">Full Name *
                    <br><span class="text-xs text-gray-500 font-normal">সদস্যের
                        নাম</span></label>
                <div x-data="{
                        val: @entangle('members.' . $index . '.name'),
                        error: '',
                        valid: false,
                        check() {
                            if (!this.val) {
                                this.valid = false;
                                this.error = '';
                                return;
                            }
                            let cleaned = window.cleanInput.lettersOnly(this.val);
                            if (this.val !== cleaned) { this.val = cleaned; }
                            this.valid = window.checkValid.name(this.val);
                            this.error = this.val.length > 0 && !this.valid ? 'Letters/dots/spaces' : '';
                        }
                    }" x-init="check();
                    $watch('val', () => check())">
                    <input type="text" x-model="val"
                        class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500">
                    <div class="flex items-center gap-2 mt-0.5" style="min-height: 1.25rem;">
                        <span x-show="valid" class="text-xs text-green-600 font-semibold">✓
                            Valid</span>
                        <span x-show="error" x-text="error" class="text-red-500 text-xs font-semibold"></span>
                    </div>
                </div>
                @error("members.{$index}.name")
                <span class="text-red-600 text-xs">{{ $message }}</span>
                @enderror
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1 responsive-label-height">Date of Birth *
                    <br><span class="text-xs text-gray-500 font-normal">জন্ম
                        তারিখ</span></label>
                <input type="date" wire:model.blur="members.{{ $index }}.dob" disabled
                    max="{{ $this->getMemberMaxDob($index) }}"
                    @if ($minDob=$this->getMemberMinDob($index)) min="{{ $minDob }}" @endif
                @input="if ($event.target.value) {
                let parts = $event.target.value.split('-');
                if (parts[0] && parts[0].length > 4) {
                parts[0] = parts[0].slice(0, 4);
                $event.target.value = parts.join('-');
                }
                }"
                @change="
                if ($event.target.value) {
                let parts = $event.target.value.split('-');
                let year = parts[0] ? parseInt(parts[0]) : 0;
                if (year >= 1000) {
                if ($event.target.max && $event.target.value > $event.target.max) {
                $event.target.value = $event.target.max;
                $dispatch('input', $event.target.value);
                }
                if ($event.target.min && $event.target.value < $event.target.min) {
                    $event.target.value=$event.target.min;
                    $dispatch('input', $event.target.value);
                    }
                    }
                    } "
                        class=" w-full border border-gray-300 rounded p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500">
                    @error("members.{$index}.dob")
                    <span class="text-red-600 text-xs">{{ $message }}</span>
                    @enderror
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mt-4">
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1 responsive-label-height">Gender *
                    <br><span class="text-xs text-gray-500 font-normal">লিঙ্গ</span></label>
                <select wire:model.live="members.{{ $index }}.gender" disabled
                    class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500">
                    <option value="">-- Select --</option>
                    @foreach ($genders as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
                @error("members.{$index}.gender")
                <span class="text-red-600 text-xs">{{ $message }}</span>
                @enderror
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1 responsive-label-height">Relation to HOF *
                    <br><span class="text-xs text-gray-500 font-normal">পরিবার প্রধানের সাথে
                        সম্পর্ক</span></label>
                <div x-data="{
                        realVal: @entangle('members.' . $index . '.relation'),
                        selectVal: '',
                        customVal: '',
                        standards: {{ json_encode(array_values(array_filter($relations, fn($r) => $r !== 'Others'))) }},
                    
                        init() {
                            this.updateFromReal();
                            this.$watch('realVal', value => {
                                this.updateFromReal();
                            });
                        },
                        updateFromReal() {
                            if (!this.realVal) {
                                this.selectVal = '';
                                this.customVal = '';
                            } else if (this.standards.includes(this.realVal)) {
                                this.selectVal = this.realVal;
                                this.customVal = '';
                            } else {
                                this.selectVal = 'Others';
                                this.customVal = this.realVal;
                            }
                        },
                        onSelectChange() {
                            if (this.selectVal === 'Others') {
                                this.realVal = this.customVal || 'Others';
                            } else {
                                this.realVal = this.selectVal;
                            }
                        },
                        onCustomChange() {
                            this.realVal = this.customVal || 'Others';
                        }
                    }" x-init="init()">
                    <select x-model="selectVal" @change="onSelectChange()"
                        class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500 ">
                        <option value="">-- Select --</option>
                        @foreach ($relations as $rel)
                        <option value="{{ $rel }}">
                            {{ $rel }}
                            @if ($rel === 'Spouse')
                            / স্ত্রী/স্বামী
                            @elseif($rel === 'Son')
                            / পুত্র
                            @elseif($rel === 'Daughter')
                            / কন্যা
                            @elseif($rel === 'Father')
                            / পিতা
                            @elseif($rel === 'Mother')
                            / মাতা
                            @elseif($rel === 'Brother')
                            / ভাই
                            @elseif($rel === 'Sister')
                            / বোন
                            @elseif($rel === 'Father-in-law')
                            / শ্বশুর
                            @elseif($rel === 'Mother-in-law')
                            / শাশুড়ি
                            @elseif($rel === 'Son-in-law')
                            / জামাতা
                            @elseif($rel === 'Daughter-in-law')
                            / পুত্রবধূ
                            @elseif($rel === 'Grandson')
                            / নাতি
                            @elseif($rel === 'Granddaughter')
                            / নাতনি
                            @elseif($rel === 'Grandfather')
                            / ঠাকুরদা/দাদু
                            @elseif($rel === 'Grandmother')
                            / ঠাকুমা/দিদিমা
                            @elseif($rel === 'Uncle')
                            / কাকা/জ্যাঠা/মামা
                            @elseif($rel === 'Aunt')
                            / কাকিমা/জেঠিমা/মাসি/পিসি
                            @elseif($rel === 'Nephew')
                            / ভাইপো/ভাগ্নে
                            @elseif($rel === 'Niece')
                            / ভাইঝি/ভাগ্নি
                            @elseif($rel === 'Others')
                            / অন্যান্য
                            @endif
                        </option>
                        @endforeach
                    </select>

                    <div x-show="selectVal === 'Others'" class="mt-2" style="display: none;">
                        <input type="text" x-model="customVal" @input="onCustomChange()"
                            placeholder="Specify Relationship / সম্পর্ক উল্লেখ করুন"
                            class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500">
                    </div>
                </div>
                @error("members.{$index}.relation")
                <span class="text-red-600 text-xs">{{ $message }}</span>
                @enderror
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Religion *
                    <br><span class="text-xs text-gray-500 font-normal">ধর্ম</span></label>
                <select wire:model.live="members.{{ $index }}.religion" disabled
                    class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500">
                    <option value="">-- Select --</option>
                    @foreach ($religions as $val => $label)
                    <option value="{{ $val }}">{{ $label }}</option>
                    @endforeach
                </select>
                @error("members.{$index}.religion")
                <span class="text-red-600 text-xs">{{ $message }}</span>
                @enderror
            </div>
            @php
                $memberAge = $this->getAgeFromDob($members[$index]['dob'] ?? '');
                $isAadhaarRequired = ($members[$index]['member_type'] ?? 'adult') === 'adult' || $memberAge > 5;
            @endphp
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Aadhaar Number @if($isAadhaarRequired) * @else <span class="font-normal text-xs text-gray-600">(Optional for child &lt;=5 years)</span> @endif
                    <br><span class="text-xs text-gray-500 font-normal">আধার
                        নম্বর</span></label>
                <div x-data="{
                        val: @entangle('members.' . $index . '.aadhaar'),
                        error: '',
                        valid: false,
                        check() {
                            if (!this.val) {
                                this.valid = false;
                                this.error = '';
                                return;
                            }
                            let cleaned = window.cleanInput.numeric(this.val, 12);
                            if (this.val !== cleaned) { this.val = cleaned; }
                            this.valid = window.checkValid.aadhaar(this.val);
                            this.error = this.val.length > 0 && !this.valid ? 'Invalid checksum' : '';
                        }
                    }" x-init="check();
                    $watch('val', () => check())">
                    <input type="text" x-model="val" maxlength="12" disabled
                        class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500 font-mono">
                    <div class="flex items-center gap-2 mt-0.5" style="min-height: 1.25rem;">
                        <span x-show="valid" class="text-xs text-green-600 font-semibold">✓
                            Valid Aadhaar</span>
                        <span x-show="error" x-text="error" class="text-red-500 text-xs font-semibold"></span>
                    </div>
                    @error("members.{$index}.aadhaar")
                    <span class="text-red-600 text-xs">{{ $message }}</span>
                    @enderror

                    <x-upload-button doc-id="1050_member_{{ $index }}" />
                </div>
                @error("members.{$index}.aadhaar")
                <span class="text-red-600 text-xs">{{ $message }}</span>
                @enderror
                @error("uploadedDocuments.1050_member_{$index}")
                <span class="text-red-600 text-xs">{{ $message }}</span>
                @enderror
            </div>
        </div>

        @if (($members[$index]['member_type'] ?? 'adult') === 'adult')
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-4 pt-4 border-t border-gray-200">
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Contact No. (Mobile) *
                    <br><span class="text-xs text-gray-500 font-normal">যোগাযোগ নম্বর (মোবাইল)</span></label>
                <div x-data="{
                        val: @entangle('members.' . $index . '.contact_no'),
                        error: '',
                        valid: false,
                        check() {
                            if (!this.val) {
                                this.valid = false;
                                this.error = '';
                                return;
                            }
                            let cleaned = window.cleanInput.numeric(this.val, 10);
                            if (this.val !== cleaned) { this.val = cleaned; }
                            this.valid = window.checkValid.contact_no(this.val);
                            this.error = this.val.length > 0 && !this.valid ? 'Must be 10 digits' : '';
                        }
                    }" x-init="check();
                    $watch('val', () => check())">
                    <input type="text" x-model="val" wire:model.blur="members.{{ $index }}.contact_no" maxlength="10"
                        class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500">
                    <div class="flex items-center gap-2 mt-0.5" style="min-height: 1.25rem;">
                        <span x-show="valid" class="text-xs text-green-600 font-semibold">✓
                            Valid</span>
                        <span x-show="error" x-text="error" class="text-red-500 text-xs font-semibold"></span>
                    </div>
                </div>
                @error('members.' . $index . '.contact_no')
                <span class="text-red-600 text-xs">{{ $message }}</span>
                @enderror
            </div>
            @if ($this->isMemberFemale25to60($index))
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Apply Annapurna Yojana?
                    <br><span class="text-xs text-gray-500 font-normal">অন্নপূর্ণা যোজনায় আবেদন?</span></label>
                <select wire:model.live="members.{{ $index }}.applying_for_ay" disabled
                    class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500">
                    <option value="">Please select</option>
                    <option value="Yes">Yes / হ্যাঁ</option>
                    <option value="No">No / না</option>
                </select>
                @error("members.{$index}.applying_for_ay")
                <span class="text-red-600 text-xs">{{ $message }}</span>
                @enderror
            </div>
            @endif
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mt-4 pt-4 border-t border-gray-200">
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Member
                    EPIC/Voter No. @if ($this->getAgeFromDob($members[$index]['dob'] ?? '') >= 20)
                    *
                    @endif <br><span class="text-xs text-gray-500 font-normal">ভোটার কার্ড
                        নম্বর</span></label>
                <div x-data="{
                            val: @entangle('members.' . $index . '.epic_no'),
                            error: '',
                            valid: false,
                            check() {
                                if (!this.val) {
                                    this.valid = false;
                                    this.error = '';
                                    return;
                                }
                                let cleaned = window.cleanInput.epic(this.val, 25);
                                if (this.val !== cleaned) { this.val = cleaned; }
                                this.valid = window.checkValid.epic(this.val);
                                this.error = this.val.length > 0 && !this.valid ? 'Enter Proper Format' : '';
                            }
                        }" x-init="check();
                        $watch('val', () => check())">
                    <input type="text" x-model="val" maxlength="25" disabled
                        @keypress="if ($event.key.length === 1 && !/[A-Za-z0-9\/]/.test($event.key)) $event.preventDefault();"
                        @input="val = window.cleanInput.epic($event.target.value, 25); $event.target.value = val;"
                        class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500 uppercase font-mono">
                    <div class="flex items-center gap-2 mt-0.5" style="min-height: 1.25rem;">
                        <span x-show="valid" class="text-xs text-green-600 font-semibold">✓ Valid
                            EPIC</span>
                        <span x-show="error" x-text="error"
                            class="text-red-500 text-xs font-semibold"></span>
                    </div>
                </div>
                @error("members.{$index}.epic_no")
                <span class="text-red-600 text-xs">{{ $message }}</span>
                @enderror

                <x-upload-button doc-id="102_member_{{ $index }}" />
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Assembly Constituency No.
                    <br><span class="text-xs text-gray-500 font-normal">বিধানসভা নং</span></label>
                <select wire:model.live="members.{{ $index }}.assembly_constituency" disabled
                    class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500">
                    <option value="">-- Select AC --</option>
                    @foreach ($this->getFilteredAssemblies() as $assembly)
                    <option value="{{ $assembly['id'] }}">{{ $assembly['id'] }} -
                        {{ $assembly['text'] }}
                    </option>
                    @endforeach
                </select>
                @error("members.{$index}.assembly_constituency")
                <span class="text-red-600 text-xs">{{ $message }}</span>
                @enderror
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Part No. of Electoral Roll
                    <br><span class="text-xs text-gray-500 font-normal">পার্ট নং</span></label>
                <input type="text" wire:model.live="members.{{ $index }}.part_no" disabled
                    maxlength="10" oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                    class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500">
                @error("members.{$index}.part_no")
                <span class="text-red-600 text-xs">{{ $message }}</span>
                @enderror
            </div>
        </div>
        @error("members.{$index}.epic_no")
        <span class="text-red-600 text-xs">{{ $message }}</span>
        @enderror
        @endif
    </div>

    {{-- Member Physical Disability --}}
    <div class="bg-gray-50 border border-gray-200 rounded-lg p-5 mt-6" wire:key="member-physical-disability-{{ $index }}">
        <div class="border-b-2 border-indigo-900 pb-2 mb-4">
            <h3 class="text-lg font-bold text-indigo-950 flex items-center gap-2">
                <span class="text-white rounded-full w-6 h-6 flex items-center justify-center text-xs"
                    style="background-color: #78350f;">M4</span>
                Disability (Member #{{ $activeMemberIndex }}) | সদস্যের শারীরিক প্রতিবন্ধকতা
            </h3>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1 responsive-label-height">Disability Yes/No *
                    <br><span class="text-xs text-gray-500 font-normal">শারীরিক প্রতিবন্ধকতা হ্যাঁ/না</span></label>
                <select wire:model.live="members.{{ $index }}.physical_disability" disabled
                    class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500">
                    <option value="">-- Select --</option>
                    <option value="Yes">Yes / হ্যাঁ</option>
                    <option value="No">No / না</option>
                </select>
                @error("members.{$index}.physical_disability")
                <span class="text-red-600 text-xs">{{ $message }}</span>
                @enderror
            </div>

            @if (($members[$index]['physical_disability'] ?? '') === 'Yes')
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1 responsive-label-height">% of Disability
                    <br><span class="text-xs text-gray-500 font-normal">প্রতিবন্ধকতার শতাংশ</span></label>
                <input type="number" wire:model.live="members.{{ $index }}.physical_disability_percentage" @if(!in_array('members.'.$index.'.physical_disability_percentage', $originalBlankFields)) disabled @endif
                    @input="if ($event.target.value > 100) $event.target.value = 100;"
                    class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500" min="1" max="100">
                @error("members.{$index}.physical_disability_percentage")
                <span class="text-red-600 text-xs">{{ $message }}</span>
                @enderror
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1 responsive-label-height">Certificate Number (Non Mandatory)
                    <br><span class="text-xs text-gray-500 font-normal">সংশাপত্র নম্বর</span></label>
                <input type="text" wire:model.live="members.{{ $index }}.physical_disability_cert_no" @if(!in_array('members.'.$index.'.physical_disability_cert_no', $originalBlankFields)) disabled @endif
                    class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-indigo-500 focus:border-indigo-500">
                @error("members.{$index}.physical_disability_cert_no")
                <span class="text-red-600 text-xs">{{ $message }}</span>
                @enderror
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1 responsive-label-height">Upload Certificate (Mandatory)
                    <br><span class="text-xs text-gray-500 font-normal">সংশাপত্র আপলোড করুন</span></label>
                <div class="mt-2">
                    <x-upload-button doc-id="123_member_{{ $index }}" />
                </div>
            </div>
            @endif
        </div>
    </div>

    @endif
</div>

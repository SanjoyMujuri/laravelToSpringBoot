<div>
    @if ($show)
    {{-- Backdrop --}}
    <div class="fixed inset-0 z-[9998]" style="background:rgba(0,0,0,0.65);backdrop-filter:blur(3px);"
        wire:click="close" x-on:click="$dispatch('hideloader')"></div>

    {{-- Modal panel --}}
    <div class="fixed inset-0 z-[9999] flex items-center justify-center p-4">
        <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-4xl flex flex-col max-h-[90vh]"
            style="border-top:5px solid #b45309;">

            {{-- Header --}}
            <div class="flex items-center justify-between px-6 py-4 rounded-t-2xl"
                style="background:linear-gradient(135deg,#78350f,#b45309);">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 bg-white rounded-full flex items-center justify-center shadow">
                        <svg class="w-5 h-5" style="color:#b45309;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-white leading-tight">Form Preview / ফর্ম প্রিভিউ</h2>
                        <p class="text-xs" style="color:#fed7aa;">Family Data Collection</p>
                    </div>
                </div>
                <button type="button" wire:click="close" x-on:click="$dispatch('hideloader')"
                    class="text-white hover:text-amber-200 transition-colors focus:outline-none">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            {{-- Body --}}
            <div class="p-6 space-y-6 text-sm text-gray-800 overflow-y-auto flex-1 custom-scrollbar">

                {{-- ══════════════ HOF DETAILS ══════════════ --}}
                <section x-data="{ expanded: true }" class="border border-amber-200 rounded-lg overflow-hidden">
                    <button type="button" @click="expanded = !expanded" class="w-full flex items-center justify-between px-4 py-3 bg-amber-50 hover:bg-amber-100 transition-colors focus:outline-none">
                        <div class="flex items-center gap-3">
                            <span class="inline-flex items-center justify-center w-6 h-6 rounded-full text-white text-xs font-bold shadow-sm"
                                style="background:#b45309;">H</span>
                            <h3 class="text-sm font-bold uppercase tracking-widest text-amber-900 m-0">
                                HOF Details / প্রধানের তথ্য – {{ $formData['hof_name'] ?? 'N/A' }}
                            </h3>
                        </div>
                        <svg class="w-5 h-5 text-amber-600 transform transition-transform duration-200" :class="{'rotate-180': expanded}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>

                    <div x-show="expanded" style="display: none;" x-transition.opacity class="p-4 border-t border-amber-100 bg-white">
                        <div class="grid grid-cols-2 md:grid-cols-3 gap-x-8 gap-y-8">
                            @php
                            $districtLabel = collect($districts)->firstWhere('id', $formData['district_id'] ?? null)['name'] ?? ($formData['district_id'] ?? '—');
                            $blockLabel = collect($blocks)->firstWhere('id', $formData['blockurban'] ?? null)['name'] ?? ($formData['blockurban'] ?? '—');
                            $gpLabel = collect($gps)->firstWhere('id', $formData['gpward'] ?? null)['name'] ?? ($formData['gpward'] ?? '—');

                            $hofEmployment = is_array($formData['hof_employment_nature'] ?? null)
                            ? implode(', ', $formData['hof_employment_nature'])
                            : ($formData['hof_employment_nature'] ?? '—');

                            $genderMap = [
                            'M' => 'Male',
                            'F' => 'Female',
                            'O' => 'Other'
                            ];
                            @endphp
                            @include('livewire.partials.preview-row', ['label'=>'Name', 'value'=>$formData['hof_name'] ?? '—'])
                            @include('livewire.partials.preview-row', ['label'=>'Date of Birth', 'value'=>$formData['hof_dob'] ?? '—'])
                            @include('livewire.partials.preview-row', ['label'=>'Gender', 'value'=>$genderMap[$formData['hof_gender'] ?? ''] ?? ($formData['hof_gender'] ?? '—')])
                            @include('livewire.partials.preview-row', ['label'=>'Aadhaar', 'value'=>$formData['hof_aadhaar'] ?? '—'])
                            @include('livewire.partials.preview-row', ['label'=>'Contact No.', 'value'=>$formData['contact_no'] ?? '—'])
                            @include('livewire.partials.preview-row', ['label'=>'Category', 'value'=>$formData['category'] ?? '—'])
                            @include('livewire.partials.preview-row', ['label'=>'Religion', 'value'=>$formData['religion'] ?? '—'])

                            @include('livewire.partials.preview-row', ['label'=>'District', 'value'=>$districtLabel])
                            @include('livewire.partials.preview-row', ['label'=>'Block/ULB', 'value'=>$blockLabel])
                            @include('livewire.partials.preview-row', ['label'=>'GP/Ward', 'value'=>$gpLabel])
                            @include('livewire.partials.preview-row', ['label'=>'Village/Town', 'value'=>$formData['village_town'] ?? '—'])
                            @include('livewire.partials.preview-row', ['label'=>'Post Office', 'value'=>$formData['post_office'] ?? '—'])
                            @include('livewire.partials.preview-row', ['label'=>'PIN Code', 'value'=>$formData['pincode'] ?? '—'])
                            @include('livewire.partials.preview-row', ['label'=>'Police Station', 'value'=>$formData['police_station'] ?? '—'])

                            @include('livewire.partials.preview-row', ['label'=>'Applying for AY?', 'value'=>$formData['hof_applying_for_ay'] ?? '—'])
                            @include('livewire.partials.preview-row', ['label'=>'EPIC / Voter ID', 'value'=>$formData['hof_epic_no'] ?? '—'])
                            @include('livewire.partials.preview-row', ['label'=>'Assembly Const.', 'value'=>$formData['hof_assembly_constituency'] ?? '—'])
                            @include('livewire.partials.preview-row', ['label'=>'Part No.', 'value'=>$formData['hof_part_no'] ?? '—'])

                            @include('livewire.partials.preview-row', ['label'=>'Digital Ration Card?', 'value'=>$formData['has_digital_ration_card'] ?? '—'])
                            @include('livewire.partials.preview-row', ['label'=>'Ration Card Type', 'value'=>$formData['ration_card_type'] ?? '—'])

                            @include('livewire.partials.preview-row', ['label'=>'Pucca Rooms?', 'value'=>$formData['has_pucca_rooms'] ?? '—'])
                            @include('livewire.partials.preview-row', ['label'=>'Owns Land?', 'value'=>$formData['owns_land'] ?? '—'])
                            @include('livewire.partials.preview-row', ['label'=>'Owns 4-Wheeler?', 'value'=>$formData['owns_4_wheeler'] ?? '—'])

                            @include('livewire.partials.preview-row', ['label'=>'Health Insurance?', 'value'=>$formData['has_health_insurance'] ?? '—'])
                            @include('livewire.partials.preview-row', ['label'=>'Swasthya Sathi URN', 'value'=>$formData['swasthya_sathi_urn'] ?? '—'])

                            @include('livewire.partials.preview-row', ['label'=>'Literacy Status', 'value'=>$formData['hof_literate_status'] ?? '—'])
                            @include('livewire.partials.preview-row', ['label'=>'Employment Nature','value'=>$hofEmployment])
                            @include('livewire.partials.preview-row', ['label'=>'Pays Tax?', 'value'=>$formData['pays_tax'] ?? '—'])
                            @include('livewire.partials.preview-row', ['label'=>'Annual Income', 'value'=>$formData['total_annual_income'] ?? '—'])

                            @include('livewire.partials.preview-row', ['label'=>'Has PAN?', 'value'=>$formData['has_pan_card'] ?? '—'])
                            @include('livewire.partials.preview-row', ['label'=>'PAN No.', 'value'=>$formData['hof_pan_no'] ?? '—'])

                            @include('livewire.partials.preview-row', ['label'=>'CAA Applied?', 'value'=>$formData['hof_caa_applied'] ?? '—'])
                            @include('livewire.partials.preview-row', ['label'=>'SIR Tribunal?', 'value'=>$formData['hof_sir_tribunal_pending'] ?? '—'])
                            @include('livewire.partials.preview-row', ['label'=>'Govt Benefits?', 'value'=>$formData['hof_has_dbt_benefits'] ?? '—'])
                        </div>
                    </div>
                </section>

                {{-- ══════════════ MEMBERS ══════════════ --}}
                @foreach ($members as $idx => $member)
                <section x-data="{ expanded: false }" class="border border-blue-200 rounded-lg overflow-hidden">
                    <button type="button" @click="expanded = !expanded" class="w-full flex items-center justify-between px-4 py-3 bg-blue-50 hover:bg-blue-100 transition-colors focus:outline-none">
                        <div class="flex items-center gap-3">
                            <span class="inline-flex items-center justify-center w-6 h-6 rounded-full text-white text-xs font-bold shadow-sm"
                                style="background:#3b82f6;">{{ $idx + 1 }}</span>
                            <h3 class="text-sm font-bold uppercase tracking-widest text-blue-900 m-0">
                                Member {{ $idx + 1 }} – {{ $member['name'] ?? 'N/A' }}
                            </h3>
                            <span class="text-[10px] px-2 py-0.5 rounded-full font-semibold uppercase tracking-wide
                            {{ ($member['member_type'] ?? 'adult') === 'child' ? 'bg-pink-100 text-pink-700' : 'bg-blue-100 text-blue-700' }}">
                                {{ ucfirst($member['member_type'] ?? 'adult') }}
                            </span>
                        </div>
                        <svg class="w-5 h-5 text-blue-600 transform transition-transform duration-200" :class="{'rotate-180': expanded}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                    <div x-show="expanded" style="display: none;" x-transition.opacity class="p-4 border-t border-blue-100 bg-white">
                        <div class="grid grid-cols-2 md:grid-cols-3 gap-x-8 gap-y-8">
                            @include('livewire.partials.preview-row', ['label'=>'Name', 'value'=>$member['name'] ?? '—'])
                            @include('livewire.partials.preview-row', ['label'=>'Date of Birth', 'value'=>$member['dob'] ?? '—'])
                            @include('livewire.partials.preview-row', ['label'=>'Gender', 'value'=>$genderMap[$member['gender'] ?? ''] ?? ($member['gender'] ?? '—')])
                            @include('livewire.partials.preview-row', ['label'=>'Relation to HOF', 'value'=>$member['relation'] ?? '—'])
                            @include('livewire.partials.preview-row', ['label'=>'Religion', 'value'=>$member['religion'] ?? '—'])
                            @include('livewire.partials.preview-row', ['label'=>'Aadhaar', 'value'=>$member['aadhaar'] ?? '—'])
                            @include('livewire.partials.preview-row', ['label'=>'Contact No.', 'value'=>$member['contact_no'] ?? '—'])

                            @include('livewire.partials.preview-row', ['label'=>'Applying for AY?', 'value'=>$member['applying_for_ay'] ?? '—'])
                            @include('livewire.partials.preview-row', ['label'=>'EPIC / Voter ID', 'value'=>$member['epic_no'] ?? '—'])
                            @include('livewire.partials.preview-row', ['label'=>'Assembly Const.', 'value'=>$member['assembly_constituency'] ?? '—'])
                            @include('livewire.partials.preview-row', ['label'=>'Part No.', 'value'=>$member['part_no'] ?? '—'])

                            @include('livewire.partials.preview-row', ['label'=>'Digital Ration Card?', 'value'=>$member['has_digital_ration_card'] ?? '—'])
                            @include('livewire.partials.preview-row', ['label'=>'Ration Card Type', 'value'=>$member['ration_card_type'] ?? '—'])

                            @include('livewire.partials.preview-row', ['label'=>'Health Insurance?', 'value'=>$member['has_health_insurance'] ?? '—'])
                            @include('livewire.partials.preview-row', ['label'=>'Swasthya Sathi URN', 'value'=>$member['swasthya_sathi_urn'] ?? '—'])

                            @if (($member['member_type'] ?? 'adult') === 'adult')
                            @include('livewire.partials.preview-row', ['label'=>'Literacy Status', 'value'=>$member['literate_status'] ?? '—'])
                            @include('livewire.partials.preview-row', ['label'=>'Employment Nature', 'value'=>$member['employment_nature'] ?? '—'])
                            @include('livewire.partials.preview-row', ['label'=>'Has PAN?', 'value'=>$member['has_pan_card'] ?? '—'])
                            @include('livewire.partials.preview-row', ['label'=>'PAN No.', 'value'=>$member['pan_no'] ?? '—'])

                            @include('livewire.partials.preview-row', ['label'=>'CAA Applied?', 'value'=>$member['caa_applied'] ?? '—'])
                            @include('livewire.partials.preview-row', ['label'=>'SIR Tribunal?', 'value'=>$member['sir_tribunal_pending'] ?? '—'])
                            @include('livewire.partials.preview-row', ['label'=>'Govt Benefits?', 'value'=>$member['has_dbt_benefits'] ?? '—'])
                            @else
                            @include('livewire.partials.preview-row', ['label'=>'School Grade', 'value'=>$member['school_grade'] ?? '—'])
                            @include('livewire.partials.preview-row', ['label'=>'School Name', 'value'=>$member['school_name'] ?? '—'])
                            @include('livewire.partials.preview-row', ['label'=>'School Type', 'value'=>$member['school_type'] ?? '—'])
                            @include('livewire.partials.preview-row', ['label'=>'Vaccination Status', 'value'=>$member['vaccination_status'] ?? '—'])
                            @endif
                        </div>
                    </div>
                </section>
                @endforeach

            </div>

            {{-- Footer --}}
            <div class="flex flex-col sm:flex-row justify-end gap-3 px-6 py-4 rounded-b-2xl" style="background:#fff7ed;border-top:1px solid #fed7aa;">
                <button type="button" wire:click="close" x-on:click="$dispatch('hideloader')"
                    class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-lg text-sm font-semibold text-gray-700 bg-white border border-gray-300 shadow-sm hover:bg-gray-50 transition-all focus:outline-none">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                    Close Preview / বন্ধ করুন
                </button>
                <button type="submit" x-on:click="$dispatch('showloader'); @this.close()"
                    class="inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-lg text-sm font-bold text-white shadow-md hover:shadow-lg transition-all uppercase tracking-wider"
                    style="background-color: #b45309;"
                    onmouseover="this.style.opacity='0.9'" onmouseout="this.style.opacity='1'">
                    <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>Submit Application / আবেদন জমা দিন</span>
                </button>
            </div>

        </div>
    </div>
    @endif
</div>
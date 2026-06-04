<div>
@if ($show)
{{-- Backdrop --}}
<div class="fixed inset-0 z-[9998]" style="background:rgba(0,0,0,0.65);backdrop-filter:blur(3px);"
     wire:click="close"></div>

{{-- Modal panel --}}
<div class="fixed inset-0 z-[9999] flex items-start justify-center p-4 overflow-y-auto">
    <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-4xl my-6"
         style="border-top:5px solid #b45309;">

        {{-- Header --}}
        <div class="flex items-center justify-between px-6 py-4 rounded-t-2xl"
             style="background:linear-gradient(135deg,#78350f,#b45309);">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-white rounded-full flex items-center justify-center shadow">
                    <svg class="w-5 h-5" style="color:#b45309;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-white leading-tight">Form Preview / ফর্ম প্রিভিউ</h2>
                    <p class="text-xs" style="color:#fed7aa;">Annapurna Yojana – Family Data Collection</p>
                </div>
            </div>
            <button type="button" wire:click="close"
                    class="text-white hover:text-amber-200 transition-colors focus:outline-none">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        {{-- Body --}}
        <div class="p-6 space-y-6 text-sm text-gray-800">

            {{-- ══════════════ HOF FULL DETAILS ══════════════ --}}
            <section>
                <h3 class="text-xs font-bold uppercase tracking-widest mb-3 px-2 py-1 rounded"
                    style="background:#fff7ed;color:#92400e;border-left:4px solid #b45309;">
                    HOF Details / প্রধানের তথ্য
                </h3>
                <div class="grid grid-cols-2 md:grid-cols-3 gap-x-6 gap-y-2">
                    @php
                        $districtLabel = collect($districts)->firstWhere('id', $formData['district_id'] ?? null)['name'] ?? ($formData['district_id'] ?? '—');
                        $blockLabel    = collect($blocks)->firstWhere('id', $formData['blockurban'] ?? null)['name'] ?? ($formData['blockurban'] ?? '—');
                        $gpLabel       = collect($gps)->firstWhere('id', $formData['gpward'] ?? null)['name'] ?? ($formData['gpward'] ?? '—');
                    @endphp
                    @include('livewire.partials.preview-row', ['label'=>'Name / নাম',            'value'=>$formData['hof_name'] ?? '—'])
                    @include('livewire.partials.preview-row', ['label'=>'Date of Birth / জন্মতারিখ', 'value'=>$formData['hof_dob'] ?? '—'])
                    @include('livewire.partials.preview-row', ['label'=>'Gender / লিঙ্গ',          'value'=>$formData['hof_gender'] ?? '—'])
                    @include('livewire.partials.preview-row', ['label'=>'Aadhaar / আধার',         'value'=>$formData['hof_aadhaar'] ?? '—'])
                    @include('livewire.partials.preview-row', ['label'=>'Contact / যোগাযোগ',      'value'=>$formData['contact_no'] ?? '—'])
                    @include('livewire.partials.preview-row', ['label'=>'Category / শ্রেণী',       'value'=>$formData['category'] ?? '—'])
                    @include('livewire.partials.preview-row', ['label'=>'District / জেলা',        'value'=>$districtLabel])
                    @include('livewire.partials.preview-row', ['label'=>'Block/ULB',              'value'=>$blockLabel])
                    @include('livewire.partials.preview-row', ['label'=>'GP/Ward',               'value'=>$gpLabel])
                    @include('livewire.partials.preview-row', ['label'=>'Village/Town',           'value'=>$formData['village_town'] ?? '—'])
                    @include('livewire.partials.preview-row', ['label'=>'Post Office',            'value'=>$formData['post_office'] ?? '—'])
                    @include('livewire.partials.preview-row', ['label'=>'PIN Code',               'value'=>$formData['pincode'] ?? '—'])
                    @include('livewire.partials.preview-row', ['label'=>'Police Station',         'value'=>$formData['police_station'] ?? '—'])
                    @include('livewire.partials.preview-row', ['label'=>'Applying for AY?',       'value'=>$formData['hof_applying_for_ay'] ?? '—'])
                    
                    @include('livewire.partials.preview-row', ['label'=>'Digital Ration Card?',  'value'=>$formData['has_digital_ration_card'] ?? '—'])
                    @include('livewire.partials.preview-row', ['label'=>'Ration Card No.',       'value'=>$formData['ration_card_no'] ?? '—'])
                    @include('livewire.partials.preview-row', ['label'=>'Ration Card Type',      'value'=>$formData['ration_card_type'] ?? '—'])
                    @include('livewire.partials.preview-row', ['label'=>'Lifting Ration?',       'value'=>$formData['is_lifting_ration'] ?? '—'])
                    @include('livewire.partials.preview-row', ['label'=>'Swasthya Sathi URN',    'value'=>$formData['swasthya_sathi_urn'] ?? '—'])
                    @include('livewire.partials.preview-row', ['label'=>'Literacy Status',       'value'=>$formData['hof_literate_status'] ?? '—'])
                    @include('livewire.partials.preview-row', ['label'=>'Total Annual Income',   'value'=>$formData['total_annual_income'] ?? '—'])
                    @include('livewire.partials.preview-row', ['label'=>'Has PAN Card?',         'value'=>$formData['has_pan_card'] ?? '—'])
                    
                    @include('livewire.partials.preview-row', ['label'=>'EPIC / Voter ID',       'value'=>$formData['hof_epic_no'] ?? '—'])
                    @include('livewire.partials.preview-row', ['label'=>'Assembly Constituency', 'value'=>$formData['hof_assembly_constituency'] ?? '—'])
                    @include('livewire.partials.preview-row', ['label'=>'Part No.',              'value'=>$formData['hof_part_no'] ?? '—'])
                    @include('livewire.partials.preview-row', ['label'=>'CAA Applied?',          'value'=>$formData['hof_caa_applied'] ?? '—'])
                    @include('livewire.partials.preview-row', ['label'=>'CAA App No.',           'value'=>$formData['hof_caa_app_no'] ?? '—'])
                    @include('livewire.partials.preview-row', ['label'=>'SIR Status',            'value'=>$formData['hof_sir_status'] ?? '—'])
                    
                    @include('livewire.partials.preview-row', ['label'=>'Bank Name',     'value'=>$formData['hof_bank_name'] ?? '—'])
                    @include('livewire.partials.preview-row', ['label'=>'Account No.',   'value'=>$formData['hof_acc_no'] ?? '—'])
                    @include('livewire.partials.preview-row', ['label'=>'IFSC Code',     'value'=>$formData['hof_ifsc'] ?? '—'])
                </div>
            </section>

            {{-- ══════════════ MEMBERS ══════════════ --}}
            @foreach ($members as $idx => $member)
            <section>
                <h3 class="text-xs font-bold uppercase tracking-widest mb-3 px-2 py-1 rounded flex items-center gap-2"
                    style="background:#eff6ff;color:#1e40af;border-left:4px solid #3b82f6;">
                    <span class="inline-flex items-center justify-center w-5 h-5 rounded-full text-white text-[10px]"
                          style="background:#3b82f6;">{{ $idx + 1 }}</span>
                    Member {{ $idx + 1 }} – {{ $member['name'] ?? 'N/A' }}
                    <span class="ml-auto text-[10px] px-2 py-0.5 rounded-full font-normal
                        {{ ($member['member_type'] ?? 'adult') === 'child' ? 'bg-pink-100 text-pink-700' : 'bg-blue-100 text-blue-700' }}">
                        {{ ucfirst($member['member_type'] ?? 'adult') }}
                    </span>
                </h3>
                <div class="grid grid-cols-2 md:grid-cols-3 gap-x-6 gap-y-2">
                    @include('livewire.partials.preview-row', ['label'=>'Name / নাম',            'value'=>$member['name'] ?? '—'])
                    @include('livewire.partials.preview-row', ['label'=>'Date of Birth',          'value'=>$member['dob'] ?? '—'])
                    @include('livewire.partials.preview-row', ['label'=>'Gender',                 'value'=>$member['gender'] ?? '—'])
                    @include('livewire.partials.preview-row', ['label'=>'Relation with HOF',      'value'=>$member['relation'] ?? '—'])
                    @include('livewire.partials.preview-row', ['label'=>'Aadhaar',                'value'=>$member['aadhaar'] ?? '—'])
                    
                    @include('livewire.partials.preview-row', ['label'=>'Digital Ration Card?',  'value'=>$member['has_digital_ration_card'] ?? '—'])
                    @include('livewire.partials.preview-row', ['label'=>'Ration Card No.',       'value'=>$member['ration_card_no'] ?? '—'])
                    @include('livewire.partials.preview-row', ['label'=>'Ration Card Type',      'value'=>$member['ration_card_type'] ?? '—'])
                    @include('livewire.partials.preview-row', ['label'=>'Lifting Ration?',       'value'=>$member['is_lifting_ration'] ?? '—'])
                    @include('livewire.partials.preview-row', ['label'=>'Swasthya Sathi URN',    'value'=>$member['swasthya_sathi_urn'] ?? '—'])
                    @include('livewire.partials.preview-row', ['label'=>'Has Health Insurance?', 'value'=>$member['has_health_insurance'] ?? '—'])
                    @include('livewire.partials.preview-row', ['label'=>'Health Insurance Type', 'value'=>$member['health_insurance_type'] ?? '—'])

                    @if (($member['member_type'] ?? 'adult') === 'child')
                        @include('livewire.partials.preview-row', ['label'=>'School Grade', 'value'=>$member['school_grade'] ?? '—'])
                        @include('livewire.partials.preview-row', ['label'=>'School Name', 'value'=>$member['school_name'] ?? '—'])
                        @include('livewire.partials.preview-row', ['label'=>'School Type', 'value'=>$member['school_type'] ?? '—'])
                        @include('livewire.partials.preview-row', ['label'=>'Vaccination Status', 'value'=>$member['vaccination_status'] ?? '—'])
                    @else
                        @include('livewire.partials.preview-row', ['label'=>'Literacy Status',       'value'=>$member['literate_status'] ?? '—'])
                        @include('livewire.partials.preview-row', ['label'=>'Employment Nature',     'value'=>$member['employment_nature'] ?? '—'])
                        @include('livewire.partials.preview-row', ['label'=>'Has PAN Card?',         'value'=>$member['has_pan_card'] ?? '—'])
                        @include('livewire.partials.preview-row', ['label'=>'EPIC / Voter ID', 'value'=>$member['epic_no'] ?? '—'])
                        @include('livewire.partials.preview-row', ['label'=>'Assembly Constituency', 'value'=>$member['assembly_constituency'] ?? '—'])
                        @include('livewire.partials.preview-row', ['label'=>'Part No.',         'value'=>$member['part_no'] ?? '—'])
                        @include('livewire.partials.preview-row', ['label'=>'CAA Applied?',     'value'=>$member['caa_applied'] ?? '—'])
                        @include('livewire.partials.preview-row', ['label'=>'SIR Status',       'value'=>$member['sir_status'] ?? '—'])
                        
                        @include('livewire.partials.preview-row', ['label'=>'Bank Name',        'value'=>$member['bank_name'] ?? '—'])
                        @include('livewire.partials.preview-row', ['label'=>'Account No.',      'value'=>$member['acc_no'] ?? '—'])
                        @include('livewire.partials.preview-row', ['label'=>'IFSC Code',        'value'=>$member['ifsc'] ?? '—'])
                        @include('livewire.partials.preview-row', ['label'=>'Applying for AY?', 'value'=>$member['applying_for_ay'] ?? '—'])
                    @endif
                </div>
            </section>
            @endforeach


        </div>

        {{-- Footer --}}
        <div class="flex justify-end gap-3 px-6 py-4 rounded-b-2xl" style="background:#fff7ed;border-top:1px solid #fed7aa;">
            <button type="button" wire:click="close"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg text-sm font-semibold text-white shadow transition-all"
                    style="background:linear-gradient(135deg,#b45309,#92400e);"
                    onmouseover="this.style.opacity='0.9'" onmouseout="this.style.opacity='1'">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
                Close Preview / বন্ধ করুন
            </button>
        </div>

    </div>
</div>
@endif
</div>

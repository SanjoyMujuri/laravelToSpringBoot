<!-- Preview & Download Modal -->
<x-modal wire:model="previewModalOpen" maxWidth="4xl">
    <x-slot name="title">
        <div class="px-4 py-4 sm:px-6 sm:py-4 flex flex-col sm:flex-row justify-between items-start sm:items-center w-full gap-4 sm:gap-0"
            style="background: linear-gradient(135deg, #9a3412, #b45309);">
            <div class="flex items-center gap-3 sm:gap-4">
                <div
                    class="w-10 h-10 bg-white/20 rounded-lg shrink-0 flex items-center justify-center border border-white/30 backdrop-blur-sm">
                    <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-lg sm:text-xl font-bold text-white tracking-tight leading-tight">Application Preview
                    </h3>
                    <p class="text-amber-100 text-[11px] sm:text-xs font-medium mt-1">ID: <span
                            class="text-white font-bold">{{ $previewAppSerialDisplay }}</span> &nbsp;|&nbsp; Date:
                        {{ $previewDate }}</p>
                </div>
            </div>
             <button
                wire:click="downloadApplication('{{ $previewFamilyId }}', '{{ $previewFormData['lgd_district_code'] ?? '' }}')"
                wire:loading.attr="disabled"
                wire:target="downloadApplication"
                class="inline-flex justify-center items-center gap-2 w-full sm:w-auto px-5 py-2.5 bg-white hover:bg-amber-50 text-amber-800 text-sm font-bold rounded-lg shadow hover:shadow-md transition-all disabled:opacity-75 focus:ring-2 focus:ring-white focus:ring-offset-2 focus:ring-offset-amber-800">
                <svg wire:loading.remove
                    wire:target="downloadApplication"
                    class="w-5 h-5 text-amber-700" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                </svg>
                <svg wire:loading
                    wire:target="downloadApplication"
                    class="animate-spin w-5 h-5 text-amber-700" xmlns="http://www.w3.org/2000/svg" fill="none"
                    viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                        stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor"
                        d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                    </path>
                </svg>
                <span wire:loading.remove
                    wire:target="downloadApplication">Download
                    PDF</span>
                <span wire:loading
                    wire:target="downloadApplication">Downloading...</span>
            </button>
        </div>
    </x-slot>
    <x-slot name="body">
        <div class="p-4 sm:p-6 bg-white dark:bg-slate-900 space-y-8 sm:space-y-10">

            @if (!empty($previewFormData))
                {{-- HOF Details --}}
                <section x-data="{ expanded: true }" class="bg-white dark:bg-slate-800">
                    <button type="button" @click="expanded = !expanded"
                        class="w-full flex items-center justify-between pb-3 bg-white dark:bg-slate-800 transition-colors focus:outline-none border-b-2 border-amber-200 dark:border-amber-700/50">
                        <div class="flex items-start sm:items-center gap-3 w-full pr-2 text-left">
                            <span
                                class="inline-flex items-center justify-center w-8 h-8 rounded-md text-white bg-[#d97706] text-sm font-bold shrink-0 mt-0.5 sm:mt-0">H</span>
                            <div class="flex flex-col sm:flex-row sm:items-center gap-1.5 sm:gap-3 flex-1">
                                <h3
                                    class="text-sm font-bold uppercase tracking-wider text-[#b45309] dark:text-amber-500 m-0 leading-tight">
                                    HOF Details / প্রধানের তথ্য – {{ $previewFormData['hof_name'] ?? 'N/A' }}
                                </h3>
                                @if (($previewFormData['hof_applying_for_ay'] ?? '') === 'Yes')
                                    <span
                                        class="inline-block w-max text-[10px] px-2 py-0.5 rounded-md font-bold uppercase tracking-wide bg-green-100 text-green-800 border border-green-300">
                                        Applying for AY
                                    </span>
                                @endif
                            </div>
                        </div>
                        <svg class="w-5 h-5 text-[#b45309] transform transition-transform duration-200"
                            :class="{ 'rotate-180': expanded }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>

                    <div x-show="expanded" x-transition.opacity class="pt-6 pb-2 bg-white dark:bg-gray-800">
                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-x-8 gap-y-8">
                            @php
                                $genderMap = ['M' => 'Male', 'F' => 'Female', 'O' => 'Other'];
                                $vehiclesText = '—';
                                if (!empty($previewFormData['vehicles']) && is_array($previewFormData['vehicles'])) {
                                    $regNos = array_filter(array_column($previewFormData['vehicles'], 'reg_no'));
                                    if (!empty($regNos)) {
                                        $vehiclesText = implode(', ', $regNos);
                                    }
                                }
                            @endphp

                            {{-- HOF Details --}}
                            @if (
                                !empty($previewFormData['name_as_aadhar']) ||
                                    !empty($previewFormData['gender_as_aadhar']) ||
                                    !empty($previewFormData['dob_as_aadhar']))
                                <div
                                    class="col-span-full bg-amber-50/70 dark:bg-amber-950/20 border border-amber-200/80 dark:border-amber-900/40 rounded-xl p-4 mt-2 shadow-sm">
                                    <div
                                        class="flex items-center gap-2 mb-3 pb-1 border-b border-amber-200/50 dark:border-amber-900/20">
                                        <svg class="w-4 h-4 text-amber-600" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.952 11.952 0 01-7.618 3.013C5.4 5 5 5.52 5 6c0 5.25 4.25 9.5 9.5 9.5a9.47 9.47 0 005.118-1.516l3.5 3.5a1 1 0 001.414-1.414l-3.5-3.5A9.47 9.47 0 0021.5 6c0-.48-.4-.93-.882-1.016z" />
                                        </svg>
                                        <span
                                            class="text-xs font-bold text-amber-800 dark:text-amber-400 uppercase tracking-wider">
                                            Aadhar {{ $previewFormData['ekyc_data_status'] ?? '' }} Details</span>
                                    </div>
                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                        <div>
                                            <span
                                                class="block text-[10px] uppercase font-bold text-amber-600 dark:text-amber-500">Name
                                                as per Aadhar</span>
                                            <span
                                                class="text-sm font-bold text-slate-800 dark:text-slate-200">{{ $previewFormData['name_as_aadhar'] ?? '—' }}</span>
                                        </div>
                                        <div>
                                            <span
                                                class="block text-[10px] uppercase font-bold text-amber-600 dark:text-amber-500">Gender
                                                as per Aadhar</span>
                                            <span class="text-sm font-bold text-slate-800 dark:text-slate-200">
                                                @php
                                                    $genderMap = ['M' => 'Male', 'F' => 'Female', 'O' => 'Other'];
                                                    $genderVal = $previewFormData['gender_as_aadhar'] ?? '';
                                                    $genderText = $genderMap[strtoupper($genderVal)] ?? $genderVal;
                                                @endphp
                                                {{ $genderText ?: '—' }}
                                            </span>
                                        </div>
                                        <div>
                                            <span
                                                class="block text-[10px] uppercase font-bold text-amber-600 dark:text-amber-500">DOB
                                                as per Aadhaar</span>
                                            <span class="text-sm font-bold text-slate-800 dark:text-slate-200">
                                                @php
                                                    $dobVal = $previewFormData['dob_as_aadhar'] ?? '';
                                                    if (!empty($dobVal)) {
                                                        try {
                                                            $dobVal = \Carbon\Carbon::parse($dobVal)->format('d-M-Y');
                                                        } catch (\Exception $e) {
                                                        }
                                                    }
                                                @endphp
                                                {{ $dobVal ?: '—' }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            @endif

                            @include('livewire.partials.preview-row', [
                                'label' => 'Name',
                                'value' => $previewFormData['hof_name'] ?? '—',
                            ])
                            @include('livewire.partials.preview-row', [
                                'label' => 'Date of Birth',
                                'value' => $previewFormData['hof_dob'] ?? '—',
                            ])
                            @include('livewire.partials.preview-row', [
                                'label' => 'Gender',
                                'value' =>
                                    $genderMap[$previewFormData['hof_gender'] ?? ''] ??
                                    ($previewFormData['hof_gender'] ?? '—'),
                            ])
                            <div class="flex flex-col gap-1 pl-3 border-l-[3px] border-amber-200/70 hover:border-amber-400 transition-colors" x-data="{ masked: true }">
                                <span class="text-[11px] font-bold text-gray-500 uppercase tracking-wider">Aadhaar Number</span>
                                <div class="flex items-center gap-2">
                                    <span class="text-sm font-bold text-gray-900 break-words" x-text="masked ? '{{ \App\Helpers\PdfReceiptHelper::maskAadhaar($previewFormData['hof_aadhaar'] ?? '') }}' : '{{ $previewFormData['hof_aadhaar'] ?? '—' }}'"></span>
                                    @if(!empty($previewFormData['hof_aadhaar']))
                                        <button type="button" @click="masked = !masked" class="inline-flex items-center justify-center w-7 h-7 rounded-full text-slate-400 hover:text-amber-600 hover:bg-slate-100 dark:text-slate-500 dark:hover:text-amber-400 dark:hover:bg-slate-850 transition-all duration-150 focus:outline-none focus:ring-2 focus:ring-amber-500" title="Show/Hide Aadhaar">
                                            <svg x-show="masked" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                            </svg>
                                            <svg x-show="!masked" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="display: none;">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
                                            </svg>
                                        </button>
                                    @endif
                                </div>
                            </div>
                            @include('livewire.partials.preview-row', [
                                'label' => 'Contact No. (Mobile)',
                                'value' => $previewFormData['contact_no'] ?? '—',
                            ])
                            @include('livewire.partials.preview-row', [
                                'label' => 'Category',
                                'value' => $previewFormData['category'] ?? '—',
                            ])
                            @include('livewire.partials.preview-row', [
                                'label' => 'Religion',
                                'value' => $previewFormData['religion'] ?? '—',
                            ])
                            @include('livewire.partials.preview-row', [
                                'label' => 'Disability Yes/No',
                                'value' => $previewFormData['hof_physical_disability'] ?? '—',
                            ])
                            @include('livewire.partials.preview-row', [
                                'label' => '% of Disability',
                                'value' => $previewFormData['hof_physical_disability_percentage'] ?? '—',
                            ])
                            @include('livewire.partials.preview-row', [
                                'label' => 'Certificate Number',
                                'value' => $previewFormData['hof_physical_disability_cert_no'] ?? '—',
                            ])

                            {{-- Address Details --}}
                            <div class="mt-8 mb-2 flex items-center" style="grid-column: 1 / -1;">
                                <h4
                                    class="text-[11px] font-bold text-amber-700 bg-amber-50 px-4 py-1.5 rounded-full uppercase tracking-widest border border-amber-200 shadow-sm flex items-center gap-2">
                                    <svg class="w-3.5 h-3.5 text-amber-500" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.243-4.243a8 8 0 1111.314 0z">
                                        </path>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                    </svg>
                                    Address Details
                                </h4>
                                <div class="flex-1 h-px bg-gradient-to-r from-amber-200 to-transparent ml-4"></div>
                            </div>
                            @php $isCMode = strtolower($previewFormData['create_mode'] ?? 'o') === 'c'; @endphp
                            @include('livewire.partials.preview-row', [
                                'label' => 'District',
                                'value' => $previewFormData['district_id'] ?? '—',
                            ])
                            @include('livewire.partials.preview-row', [
                                'label' => 'Block / ULB',
                                'value' => $previewFormData['blockurban'] ?? '—',
                            ])
                            @include('livewire.partials.preview-row', [
                                'label' => 'GP / Ward',
                                'value' => $previewFormData['gpward'] ?? '—',
                            ])

                            @if ($isCMode)
                                <div class="col-span-full">
                                    <span class="block text-[10px] uppercase font-bold text-gray-500">Address</span>
                                    <span
                                        class="text-sm font-bold text-slate-800 dark:text-slate-200">{{ $previewFormData['address'] ?? '—' }}</span>
                                </div>
                            @else
                                @include('livewire.partials.preview-row', [
                                    'label' => 'Village / Town / City',
                                    'value' => $previewFormData['village_town'] ?? '—',
                                ])
                                @include('livewire.partials.preview-row', [
                                    'label' => 'House / Premise No',
                                    'value' => $previewFormData['house_no'] ?? '—',
                                ])
                                @include('livewire.partials.preview-row', [
                                    'label' => 'Post Office',
                                    'value' => $previewFormData['post_office'] ?? '—',
                                ])
                                @include('livewire.partials.preview-row', [
                                    'label' => 'Pincode',
                                    'value' => $previewFormData['pincode'] ?? '—',
                                ])
                                @include('livewire.partials.preview-row', [
                                    'label' => 'Police Station',
                                    'value' => $previewFormData['police_station'] ?? '—',
                                ])
                            @endif

                            {{-- Family Details --}}
                            <div class="mt-8 mb-2 flex items-center" style="grid-column: 1 / -1;">
                                <h4
                                    class="text-[11px] font-bold text-amber-700 bg-amber-50 px-4 py-1.5 rounded-full uppercase tracking-widest border border-amber-200 shadow-sm flex items-center gap-2">
                                    <svg class="w-3.5 h-3.5 text-amber-500" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z">
                                        </path>
                                    </svg>
                                    Family Details
                                </h4>
                                <div class="flex-1 h-px bg-gradient-to-r from-amber-200 to-transparent ml-4"></div>
                            </div>
                            @include('livewire.partials.preview-row', [
                                'label' => 'House size: ≥ 3 Pucca rooms?',
                                'value' => $previewFormData['has_pucca_rooms'] ?? '—',
                            ])
                            @include('livewire.partials.preview-row', [
                                'label' => 'Owns land?',
                                'value' => $previewFormData['owns_land'] ?? '—',
                            ])
                            @include('livewire.partials.preview-row', [
                                'label' => 'Size of Land (in Decimals)',
                                'value' => $previewFormData['land_size_decimals'] ?? '—',
                            ])
                            @include('livewire.partials.preview-row', [
                                'label' => ' Do any member own a motorized non-commercial 4wheeler?',
                                'value' => $previewFormData['owns_4_wheeler'] ?? '—',
                            ])
                            @include('livewire.partials.preview-row', [
                                'label' => 'No. of Vehicles',
                                'value' => $previewFormData['num_vehicles'] ?? '—',
                            ])
                            @include('livewire.partials.preview-row', [
                                'label' => 'Vehicle Registration No.',
                                'value' => $vehiclesText ?? '—',
                            ])
                            @include('livewire.partials.preview-row', [
                                'label' => 'Total annual family income (in Rs.)',
                                'value' => $previewFormData['total_annual_income'] ?? '—',
                            ])

                            {{-- Other Details --}}
                            <div class="mt-8 mb-2 flex items-center" style="grid-column: 1 / -1;">
                                <h4
                                    class="text-[11px] font-bold text-amber-700 bg-amber-50 px-4 py-1.5 rounded-full uppercase tracking-widest border border-amber-200 shadow-sm flex items-center gap-2">
                                    <svg class="w-3.5 h-3.5 text-amber-500" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z">
                                        </path>
                                    </svg>
                                    Other Details
                                </h4>
                                <div class="flex-1 h-px bg-gradient-to-r from-amber-200 to-transparent ml-4"></div>
                            </div>
                            @include('livewire.partials.preview-row', [
                                'label' => 'Apply Annapurna Yojana?',
                                'value' => $previewFormData['hof_applying_for_ay'] ?? '—',
                            ])
                            @include('livewire.partials.preview-row', [
                                'label' => 'EPIC/Voter ID No.',
                                'value' => $previewFormData['hof_epic_no'] ?? '—',
                            ])
                            @include('livewire.partials.preview-row', [
                                'label' => 'Assembly Constituency No.',
                                'value' => $previewFormData['hof_assembly_constituency'] ?? '—',
                            ])
                            @include('livewire.partials.preview-row', [
                                'label' => 'Part No. of Electoral Roll',
                                'value' => $previewFormData['hof_part_no'] ?? '—',
                            ])
                            @include('livewire.partials.preview-row', [
                                'label' => 'Has Digital Ration Card?',
                                'value' => $previewFormData['has_digital_ration_card'] ?? '—',
                            ])
                            @include('livewire.partials.preview-row', [
                                'label' => 'Ration Card Number',
                                'value' => $previewFormData['hof_ration_card_id'] ?? '—',
                            ])
                            @include('livewire.partials.preview-row', [
                                'label' => 'Type of Digital Ration Card',
                                'value' => $previewFormData['ration_card_type'] ?? '—',
                            ])
                            @include('livewire.partials.preview-row', [
                                'label' => 'Health Insurance covered?',
                                'value' => $previewFormData['has_health_insurance'] ?? '—',
                            ])
                            @include('livewire.partials.preview-row', [
                                'label' => 'Health Insurance Type',
                                'value' => $previewFormData['health_insurance_type'] ?? '—',
                            ])
                            @include('livewire.partials.preview-row', [
                                'label' => 'Swasthya Sathi URN',
                                'value' => $previewFormData['swasthya_sathi_urn'] ?? '—',
                            ])
                            @include('livewire.partials.preview-row', [
                                'label' => 'Literacy Status',
                                'value' => $previewFormData['hof_literate_status'] ?? '—',
                            ])
                            @include('livewire.partials.preview-row', [
                                'label' => 'Nature of Employment',
                                'value' => $previewFormData['hof_employment_nature'] ?? '—',
                            ])
                            @include('livewire.partials.preview-row', [
                                'label' => 'Are you a former/current holder of any constitutional posts?',
                                'value' => $previewFormData['has_constitutional_post'] ?? '—',
                            ])
                            @include('livewire.partials.preview-row', [
                                'label' => 'Pays Income or Professional Tax?',
                                'value' => $previewFormData['pays_tax'] ?? '—',
                            ])
                            @include('livewire.partials.preview-row', [
                                'label' => 'Has PAN card?',
                                'value' => $previewFormData['has_pan_card'] ?? '—',
                            ])
                            @include('livewire.partials.preview-row', [
                                'label' => 'PAN Number',
                                'value' => $previewFormData['hof_pan_no'] ?? '—',
                            ])
                            @include('livewire.partials.preview-row', [
                                'label' => 'Registered under GST?',
                                'value' => $previewFormData['has_gst_reg'] ?? '—',
                            ])
                            @include('livewire.partials.preview-row', [
                                'label' => 'GSTIN',
                                'value' => $previewFormData['gstin'] ?? '—',
                            ])
                            @include('livewire.partials.preview-row', [
                                'label' => 'Have you applied under CAA ?',
                                'value' => $previewFormData['hof_caa_applied'] ?? '—',
                            ])
                            @include('livewire.partials.preview-row', [
                                'label' => 'If Deleted in SIR 2026, whether case pending in Tribunal ?',
                                'value' => $previewFormData['hof_sir_tribunal_pending'] ?? '—',
                            ])
                            @if (!empty($previewFormData['aadhaar_doc']) || !empty($previewFormData['epic_doc']) || !empty($previewFormData['disability_doc']))
                            <div
                                class="col-span-full bg-blue-50/70 dark:bg-blue-900/20 border border-blue-200/80 dark:border-blue-800/40 rounded-xl p-4 mt-2 shadow-sm">
                                <span
                                    class="block text-xs uppercase font-bold text-blue-800 dark:text-blue-400 mb-2">Uploaded
                                    Documents</span>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    @if (!empty($previewFormData['aadhaar_doc']))
                                    <div
                                        class="bg-white dark:bg-slate-800 rounded p-3 border border-blue-100 dark:border-blue-800">
                                        <span class="text-xs font-semibold text-gray-600 block mb-1">Aadhaar
                                            Document</span>
                                        <div class="mt-3 flex flex-col items-start gap-2">
                                            <div class="flex items-center gap-4">
                                                <a href="{{ route('annapurna-yojana.document', [$previewFormData['aadhaar_doc'], $previewFormData['lgd_district_code']]) }}" target="_blank"
                                                    class="text-blue-600 underline hover:text-blue-700 text-xs font-medium flex items-center gap-1">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                                    </svg>
                                                    View
                                                </a>
                                                <a href="{{ route('annapurna-yojana.document', [$previewFormData['aadhaar_doc'], $previewFormData['lgd_district_code']]) }}" download
                                                    class="text-blue-600 underline hover:text-blue-700 text-xs font-medium flex items-center gap-1">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                                                    </svg>
                                                    Download
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                    @endif
                                    @if (!empty($previewFormData['epic_doc']))
                                    <div
                                        class="bg-white dark:bg-slate-800 rounded p-3 border border-blue-100 dark:border-blue-800">
                                        <span class="text-xs font-semibold text-gray-600 block mb-1">Voter ID (EPIC)
                                            Document</span>
                                        <div class="mt-3 flex flex-col items-start gap-2">
                                            <div class="flex items-center gap-4">
                                                <a href="{{ route('annapurna-yojana.document', [$previewFormData['epic_doc'], $previewFormData['lgd_district_code']]) }}" target="_blank"
                                                    class="text-blue-600 underline hover:text-blue-700 text-xs font-medium flex items-center gap-1">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                                    </svg>
                                                    View
                                                </a>
                                                <a href="{{ route('annapurna-yojana.document', [$previewFormData['epic_doc'], $previewFormData['lgd_district_code']]) }}" download
                                                    class="text-blue-600 underline hover:text-blue-700 text-xs font-medium flex items-center gap-1">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                                                    </svg>
                                                    Download
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                    @endif
                                    @if (!empty($previewFormData['disability_doc']))
                                    <div
                                        class="bg-white dark:bg-slate-800 rounded p-3 border border-blue-100 dark:border-blue-800">
                                        <span class="text-xs font-semibold text-gray-600 block mb-1">Disability
                                            Document</span>
                                        <div class="mt-3 flex flex-col items-start gap-2">
                                            <div class="flex items-center gap-4">
                                                <a href="{{ route('annapurna-yojana.document', [$previewFormData['disability_doc'], $previewFormData['lgd_district_code']]) }}" target="_blank"
                                                    class="text-blue-600 underline hover:text-blue-700 text-xs font-medium flex items-center gap-1">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                                    </svg>
                                                    View
                                                </a>
                                                <a href="{{ route('annapurna-yojana.document', [$previewFormData['disability_doc'], $previewFormData['lgd_district_code']]) }}" download
                                                    class="text-blue-600 underline hover:text-blue-700 text-xs font-medium flex items-center gap-1">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                                                    </svg>
                                                    Download
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                    @endif
                                </div>
                            </div>
                            @endif
                            @php
                                $hofDbtBenefits = $previewFormData['hof_has_dbt_benefits'] ?? null;
                                if (is_array($previewFormData['hof_dbt_benefits'] ?? null)) {
                                    $schemes = [];
                                    foreach ($previewFormData['hof_dbt_benefits'] as $idx => $benefit) {
                                        if (!empty($benefit['scheme_name'])) {
                                            $optOutStr =
                                                filter_var($benefit['opt_out'] ?? false, FILTER_VALIDATE_BOOLEAN) ||
                                                strtolower(trim($benefit['opt_out'] ?? '')) === 'yes'
                                                    ? 'Yes'
                                                    : 'No';
                                            $schemes[] =
                                                $idx +
                                                1 .
                                                '. ' .
                                                $benefit['scheme_name'] .
                                                ' (Opt-out: ' .
                                                $optOutStr .
                                                ')';
                                        }
                                    }
                                    if (!empty($schemes)) {
                                        $schemesStr = implode("\n", $schemes);
                                        $hofDbtBenefits = $hofDbtBenefits === 'Yes' ? "Yes\n$schemesStr" : $schemesStr;
                                    }
                                } elseif (
                                    is_string($previewFormData['hof_dbt_benefits'] ?? null) &&
                                    !empty($previewFormData['hof_dbt_benefits'])
                                ) {
                                    $hofDbtBenefits = $previewFormData['hof_dbt_benefits'];
                                }
                            @endphp
                            @include('livewire.partials.preview-row', [
                                'label' => 'Receiving DBT Benefits?',
                                'value' => $hofDbtBenefits ?? '—',
                            ])
                        </div>
                    </div>
                </section>
            @endif

            @if (!empty($previewMembers))
                {{-- Other Members Details --}}
                @foreach ($previewMembers as $idx => $member)
                    <section x-data="{ expanded: false }" class="bg-white dark:bg-slate-800 mt-6">
                        <button type="button" @click="expanded = !expanded"
                            class="w-full flex items-center justify-between pb-3 bg-white dark:bg-slate-800 transition-colors focus:outline-none border-b-2 border-blue-200 dark:border-blue-700/50">
                            <div class="flex items-start sm:items-center gap-3 w-full pr-2 text-left">
                                <span
                                    class="inline-flex items-center justify-center w-8 h-8 rounded-md text-white bg-blue-600 text-sm font-bold shrink-0 mt-0.5 sm:mt-0">{{ $idx + 1 }}</span>
                                <div class="flex flex-col sm:flex-row sm:items-center gap-1.5 sm:gap-3 flex-1">
                                    <h3
                                        class="text-sm font-bold uppercase tracking-wider text-blue-800 dark:text-blue-400 m-0 leading-tight">
                                        Member {{ $idx + 1 }} – {{ $member['name'] ?? 'N/A' }}
                                    </h3>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span
                                            class="text-[10px] px-2 py-0.5 rounded-md font-bold uppercase tracking-wide shrink-0
                                {{ ($member['member_type'] ?? 'adult') === 'child' ? 'bg-pink-50 text-pink-700 border border-pink-200' : 'bg-blue-50 text-blue-800 border border-blue-200' }}">
                                            {{ ucfirst($member['member_type'] ?? 'adult') }}
                                        </span>
                                        @if (($member['applying_for_ay'] ?? '') === 'Yes')
                                            <span
                                                class="text-[10px] px-2 py-0.5 rounded-md font-bold uppercase tracking-wide bg-green-100 text-green-800 border border-green-300 shrink-0">
                                                Applying for AY
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <svg class="w-5 h-5 text-blue-700 transform transition-transform duration-200"
                                :class="{ 'rotate-180': expanded }" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div x-show="expanded" style="display: none;" x-transition.opacity
                            class="pt-6 pb-2 bg-white dark:bg-gray-800">
                            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-x-8 gap-y-8">
                                @if (!empty($member['name_as_aadhar']) || !empty($member['gender_as_aadhar']) || !empty($member['dob_as_aadhar']))
                                    <div
                                        class="col-span-full bg-amber-50/70 dark:bg-amber-950/20 border border-amber-200/80 dark:border-amber-900/40 rounded-xl p-4 mt-2 shadow-sm">
                                        <div
                                            class="flex items-center gap-2 mb-3 pb-1 border-b border-amber-200/50 dark:border-amber-900/20">
                                            <svg class="w-4 h-4 text-amber-600" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.952 11.952 0 01-7.618 3.013C5.4 5 5 5.52 5 6c0 5.25 4.25 9.5 9.5 9.5a9.47 9.47 0 005.118-1.516l3.5 3.5a1 1 0 001.414-1.414l-3.5-3.5A9.47 9.47 0 0021.5 6c0-.48-.4-.93-.882-1.016z" />
                                            </svg>
                                            <span
                                                class="text-xs font-bold text-amber-800 dark:text-amber-400 uppercase tracking-wider">{{ $member['ekyc_data_status'] ?? 'Aadhaar E-KYC Details' }}</span>
                                        </div>
                                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                            <div>
                                                <span
                                                    class="block text-[10px] uppercase font-bold text-amber-600 dark:text-amber-500">Name
                                                    as per Aadhaar</span>
                                                <span
                                                    class="text-sm font-bold text-slate-800 dark:text-slate-200">{{ $member['name_as_aadhar'] ?? '—' }}</span>
                                            </div>
                                            <div>
                                                <span
                                                    class="block text-[10px] uppercase font-bold text-amber-600 dark:text-amber-500">Gender
                                                    as per Aadhaar</span>
                                                <span class="text-sm font-bold text-slate-800 dark:text-slate-200">
                                                    @php
                                                        $genderVal = $member['gender_as_aadhar'] ?? '';
                                                        $genderText = $genderMap[strtoupper($genderVal)] ?? $genderVal;
                                                    @endphp
                                                    {{ $genderText ?: '—' }}
                                                </span>
                                            </div>
                                            <div>
                                                <span
                                                    class="block text-[10px] uppercase font-bold text-amber-600 dark:text-amber-500">DOB
                                                    as per Aadhaar</span>
                                                <span class="text-sm font-bold text-slate-800 dark:text-slate-200">
                                                    @php
                                                        $dobVal = $member['dob_as_aadhar'] ?? '';
                                                        if (!empty($dobVal)) {
                                                            try {
                                                                $dobVal = \Carbon\Carbon::parse($dobVal)->format(
                                                                    'd-M-Y',
                                                                );
                                                            } catch (\Exception $e) {
                                                            }
                                                        }
                                                    @endphp
                                                    {{ $dobVal ?: '—' }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                @endif


                                @include('livewire.partials.preview-row', [
                                    'label' => 'Name',
                                    'value' => $member['name'] ?? '—',
                                ])
                                @include('livewire.partials.preview-row', [
                                    'label' => 'Date of Birth',
                                    'value' => $member['dob'] ?? '—',
                                ])
                                @include('livewire.partials.preview-row', [
                                    'label' => 'Gender',
                                    'value' => $genderMap[$member['gender'] ?? ''] ?? ($member['gender'] ?? '—'),
                                ])
                                @include('livewire.partials.preview-row', [
                                    'label' => 'Relation to HOF',
                                    'value' => $member['relation'] ?? '—',
                                ])
                                @include('livewire.partials.preview-row', [
                                    'label' => 'Religion',
                                    'value' => $member['religion'] ?? '—',
                                ])
                                <div class="flex flex-col gap-1 pl-3 border-l-[3px] border-amber-200/70 hover:border-amber-400 transition-colors" x-data="{ masked: true }">
                                    <span class="text-[11px] font-bold text-gray-500 uppercase tracking-wider">Aadhaar Number</span>
                                    <div class="flex items-center gap-2">
                                        <span class="text-sm font-bold text-gray-900 break-words" x-text="masked ? '{{ \App\Helpers\PdfReceiptHelper::maskAadhaar($member['aadhaar'] ?? '') }}' : '{{ $member['aadhaar'] ?? '—' }}'"></span>
                                        @if(!empty($member['aadhaar']))
                                            <button type="button" @click="masked = !masked" class="inline-flex items-center justify-center w-7 h-7 rounded-full text-slate-400 hover:text-amber-600 hover:bg-slate-100 dark:text-slate-500 dark:hover:text-amber-400 dark:hover:bg-slate-850 transition-all duration-150 focus:outline-none focus:ring-2 focus:ring-amber-500" title="Show/Hide Aadhaar">
                                                <svg x-show="masked" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                </svg>
                                                <svg x-show="!masked" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="display: none;">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
                                                </svg>
                                            </button>
                                        @endif
                                    </div>
                                </div>
                                @include('livewire.partials.preview-row', [
                                    'label' => 'Contact No. (Mobile)',
                                    'value' => $member['contact_no'] ?? '—',
                                ])

                                @include('livewire.partials.preview-row', [
                                    'label' => 'Apply Annapurna Yojana?',
                                    'value' => $member['applying_for_ay'] ?? '—',
                                ])
                                @include('livewire.partials.preview-row', [
                                    'label' => 'Member Type',
                                    'value' => ucfirst($member['member_type'] ?? 'adult'),
                                ])
                                @include('livewire.partials.preview-row', [
                                    'label' => 'EPIC/Voter ID No.',
                                    'value' => $member['epic_no'] ?? '—',
                                ])
                                @include('livewire.partials.preview-row', [
                                    'label' => 'Disability Yes/No',
                                    'value' => $member['physical_disability'] ?? '—',
                                ])
                                @include('livewire.partials.preview-row', [
                                    'label' => '% of Disability',
                                    'value' => $member['physical_disability_percentage'] ?? '—',
                                ])
                                @include('livewire.partials.preview-row', [
                                    'label' => 'Certificate Number',
                                    'value' => $member['physical_disability_cert_no'] ?? '—',
                                ])

                                @include('livewire.partials.preview-row', [
                                    'label' => 'Has Digital Ration Card?',
                                    'value' => $member['has_digital_ration_card'] ?? '—',
                                ])
                                @include('livewire.partials.preview-row', [
                                    'label' => 'Ration Card Number',
                                    'value' => $member['ration_card_no'] ?? '—',
                                ])
                                @include('livewire.partials.preview-row', [
                                    'label' => 'Type of Digital Ration Card',
                                    'value' => $member['ration_card_type'] ?? '—',
                                ])

                                @include('livewire.partials.preview-row', [
                                    'label' => 'Health Insurance covered?',
                                    'value' => $member['has_health_insurance'] ?? '—',
                                ])
                                @include('livewire.partials.preview-row', [
                                    'label' => 'Health Insurance Type',
                                    'value' => $member['health_insurance_type'] ?? '—',
                                ])
                                @include('livewire.partials.preview-row', [
                                    'label' => 'Swasthya Sathi URN',
                                    'value' => $member['swasthya_sathi_urn'] ?? '—',
                                ])

                                @include('livewire.partials.preview-row', [
                                    'label' => 'Literacy Status',
                                    'value' => $member['literate_status'] ?? '—',
                                ])

                                @if (($member['member_type'] ?? 'adult') === 'adult')
                                    @include('livewire.partials.preview-row', [
                                        'label' => 'Nature of Employment',
                                        'value' => $member['employment_nature'] ?? '—',
                                    ])
                                    @include('livewire.partials.preview-row', [
                                        'label' => 'Has PAN card?',
                                        'value' => $member['has_pan_card'] ?? '—',
                                    ])
                                    @include('livewire.partials.preview-row', [
                                        'label' => 'PAN Number',
                                        'value' => $member['pan_no'] ?? '—',
                                    ])
                                    @include('livewire.partials.preview-row', [
                                        'label' => 'Have you applied under CAA ?',
                                        'value' => $member['caa_applied'] ?? '—',
                                    ])
                                    @include('livewire.partials.preview-row', [
                                        'label' => 'If Deleted in SIR 2026, whether case pending in Tribunal ?',
                                        'value' => $member['sir_tribunal_pending'] ?? '—',
                                    ])
                                    @php
                                        $memberDbt = $member['has_dbt_benefits'] ?? null;
                                        if (is_array($member['dbt_benefits'] ?? null)) {
                                            $schemes = [];
                                            foreach ($member['dbt_benefits'] as $mIdx => $benefit) {
                                                if (!empty($benefit['scheme_name'])) {
                                                    $optOutStr = (filter_var($benefit['opt_out'] ?? false, FILTER_VALIDATE_BOOLEAN) || strtolower(trim($benefit['opt_out'] ?? '')) === 'yes') ? 'Yes' : 'No';
                                                    $schemes[] = ($mIdx + 1) . '. ' . $benefit['scheme_name'] . " (Opt-out: " . $optOutStr . ")";
                                                }
                                            }
                                            if (! empty($schemes)) {
                                                $schemesStr = implode("\n", $schemes);
                                                $memberDbt = ($memberDbt === 'Yes') ? "Yes\n$schemesStr" : $schemesStr;
                                            }
                                        } elseif (is_string($member['dbt_benefits'] ?? null) && ! empty($member['dbt_benefits'])) {
                                            $memberDbt = $member['dbt_benefits'];
                                        }
                                    @endphp
                                    @include('livewire.partials.preview-row', [
                                        'label' => 'Receiving DBT Benefits?',
                                        'value' => $memberDbt ?? '—',
                                    ])
                                @else
                                    @include('livewire.partials.preview-row', [
                                        'label' => 'Vaccination status',
                                        'value' => $member['vaccination_status'] ?? '—',
                                    ])
                                    @include('livewire.partials.preview-row', [
                                        'label' => 'School Name',
                                        'value' => $member['school_name'] ?? '—',
                                    ])
                                    @include('livewire.partials.preview-row', [
                                        'label' => 'School Type',
                                        'value' => $member['school_type'] ?? '—',
                                    ])
                                    @include('livewire.partials.preview-row', [
                                        'label' => 'School Grade',
                                        'value' => $member['school_grade'] ?? '—',
                                    ])
                                @endif
                                @if (!empty($member['aadhaar_doc']) || !empty($member['epic_doc']) || !empty($member['disability_doc']))
                                <div
                                    class="col-span-full bg-blue-50/70 dark:bg-blue-900/20 border border-blue-200/80 dark:border-blue-800/40 rounded-xl p-4 mt-2 shadow-sm">
                                    <span
                                        class="block text-xs uppercase font-bold text-blue-800 dark:text-blue-400 mb-2">Uploaded
                                        Documents</span>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                        @if (!empty($member['aadhaar_doc']))
                                        <div
                                            class="bg-white dark:bg-slate-800 rounded p-3 border border-blue-100 dark:border-blue-800">
                                            <span class="text-xs font-semibold text-gray-600 block mb-1">Aadhaar
                                                Document</span>
                                            <div class="mt-3 flex flex-col items-start gap-2">
                                                <div class="flex items-center gap-4">
                                                    <a href="{{ route('annapurna-yojana.document', [$member['aadhaar_doc'], $previewFormData['lgd_district_code']]) }}" target="_blank"
                                                        class="text-blue-600 underline hover:text-blue-700 text-xs font-medium flex items-center gap-1">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                                        </svg>
                                                        View
                                                    </a>
                                                    <a href="{{ route('annapurna-yojana.document', [$member['aadhaar_doc'], $previewFormData['lgd_district_code']]) }}" download
                                                        class="text-blue-600 underline hover:text-blue-700 text-xs font-medium flex items-center gap-1">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                                                        </svg>
                                                        Download
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                        @endif
                                        @if (!empty($member['epic_doc']))
                                        <div
                                            class="bg-white dark:bg-slate-800 rounded p-3 border border-blue-100 dark:border-blue-800">
                                            <span class="text-xs font-semibold text-gray-600 block mb-1">Voter ID
                                                (EPIC) Document</span>
                                            <div class="mt-3 flex flex-col items-start gap-2">
                                                <div class="flex items-center gap-4">
                                                    <a href="{{ route('annapurna-yojana.document', [$member['epic_doc'], $previewFormData['lgd_district_code']]) }}" target="_blank"
                                                        class="text-blue-600 underline hover:text-blue-700 text-xs font-medium flex items-center gap-1">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                                        </svg>
                                                        View
                                                    </a>
                                                    <a href="{{ route('annapurna-yojana.document', [$member['epic_doc'], $previewFormData['lgd_district_code']]) }}" download
                                                        class="text-blue-600 underline hover:text-blue-700 text-xs font-medium flex items-center gap-1">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                                                        </svg>
                                                        Download
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                        @endif
                                        @if (!empty($member['disability_doc']))
                                        <div
                                            class="bg-white dark:bg-slate-800 rounded p-3 border border-blue-100 dark:border-blue-800">
                                            <span class="text-xs font-semibold text-gray-600 block mb-1">Disability
                                                Document</span>
                                            <div class="mt-3 flex flex-col items-start gap-2">
                                                <div class="flex items-center gap-4">
                                                    <a href="{{ route('annapurna-yojana.document', [$member['disability_doc'], $previewFormData['lgd_district_code']]) }}" target="_blank"
                                                        class="text-blue-600 underline hover:text-blue-700 text-xs font-medium flex items-center gap-1">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                                        </svg>
                                                        View
                                                    </a>
                                                    <a href="{{ route('annapurna-yojana.document', [$member['disability_doc'], $previewFormData['lgd_district_code']]) }}" download
                                                        class="text-blue-600 underline hover:text-blue-700 text-xs font-medium flex items-center gap-1">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                                                        </svg>
                                                        Download
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                        @endif
                                    </div>
                                </div>
                                @endif
                            </div>
                        </div>
                    </section>
                @endforeach
            @endif

        </div>
    </x-slot>
    <x-slot name="actions">
        <div class="flex justify-end w-full border-t border-amber-200 dark:border-slate-800 pt-4 px-2 sm:px-4">
            <button wire:click="$set('previewModalOpen', false)" type="button"
                class="px-6 py-2.5 bg-white dark:bg-slate-800 border border-gray-300 dark:border-slate-600 text-gray-700 dark:text-slate-300 hover:bg-gray-50 dark:hover:bg-slate-700 font-semibold rounded-lg shadow-sm transition-all focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-200">
                Close Preview
            </button>
        </div>
    </x-slot>
</x-modal>

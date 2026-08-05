<div>
    @if(isset($error))
        <div class="p-8 text-center bg-gray-50 rounded-2xl border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
            <div class="inline-flex items-center justify-center w-16 h-16 bg-gray-100 rounded-full mb-4 dark:bg-gray-700">
                <i class="fas fa-exclamation-triangle text-2xl text-amber-500"></i>
            </div>
            <h3 class="text-xl font-bold text-gray-700 dark:text-gray-200">Notice</h3>
            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                {{ $error }}
            </p>
        </div>
    @else
        <div class="w-full space-y-6 pb-12" @member-edit-modal-opened.window="loadingEdit = null" x-data="{
                        activeMemberTab: {},
                        aadhaarVisible: {},
                        loadingEdit: null,
                        viewDocModal: false,
                        docUrlToView: '',
                        docTypeToView: '',
                        isLoadingDoc: false,
                        openDocViewer(url) {
                            this.isLoadingDoc = true;
                            this.viewDocModal = true;
                            this.docTypeToView = '';
                            fetch(url)
                                .then(res => {
                                    const contentType = res.headers.get('Content-Type') || '';
                                    this.docTypeToView = contentType.toLowerCase();
                                    return res.blob();
                                })
                                .then(blob => {
                                    this.docUrlToView = URL.createObjectURL(blob);
                                    this.isLoadingDoc = false;
                                })
                                .catch(err => {
                                    console.error('Error fetching document:', err);
                                    alert('Failed to load document.');
                                    this.closeDocViewer();
                                });
                        },
                        closeDocViewer() {
                            this.viewDocModal = false;
                            if (this.docUrlToView) {
                                URL.revokeObjectURL(this.docUrlToView);
                                this.docUrlToView = '';
                            }
                        }
                    }">
            {{-- ── WORKFLOW STATUS CARD (COMPACT) ── --}}
            <div
                class="bg-white dark:bg-gray-900 shadow-sm border border-gray-200 dark:border-gray-700 rounded-xl p-4 relative overflow-hidden">

                <!-- Top Row: Title, Badges, and Action Button -->
                <div
                    class="flex flex-wrap items-center justify-between gap-3 mb-3 border-b border-gray-100 dark:border-gray-800 pb-3">
                    <div class="flex items-center gap-3 flex-wrap">
                        <h2 class="text-xl font-black text-gray-900 dark:text-white flex items-center gap-1.5">
                            <i class="fas fa-hashtag text-gray-400 text-lg"></i> Family ID : {{ $cons_Family_id }}
                        </h2>
                        <div class="h-4 w-px bg-gray-300 dark:bg-gray-700 hidden sm:block"></div>
                        <div class="flex items-center gap-1.5">
                            <span
                                class="px-2 py-0.5 text-[10px] font-extrabold tracking-widest uppercase bg-indigo-50 text-indigo-700 rounded border border-indigo-200">
                                {{ $ApplicationModule ?? 'Family Level Data Collection' }}
                            </span>
                            <span
                                class="px-2 py-0.5 text-[10px] font-extrabold uppercase tracking-widest border rounded-full {{ $statusColor($verificationStatus) }}">
                                {{ $verificationStatus }}
                            </span>
                            @if (isset($family->next_level_role_id) && $family->next_level_role_id == 13)
                                <span
                                    class="px-2.5 py-0.5 text-[10px] font-extrabold tracking-widest uppercase rounded bg-rose-100 text-rose-700 border border-rose-200 animate-pulse shadow-sm flex items-center gap-1">
                                    <i class="fas fa-exclamation-triangle"></i> Recommended for Rejection
                                </span>
                            @endif
                        </div>
                    </div>

                </div>

                <!-- Middle Row: Family Metadata -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-x-4 gap-y-2 mb-3 text-[11px]">
                    <div class="flex items-center gap-1.5 text-gray-600 dark:text-gray-300">
                        <i class="fas fa-map-marker-alt text-rose-500 w-3 text-center"></i>
                        <span class="text-gray-400 font-semibold uppercase tracking-wider">Dist:</span>
                        <span class="font-bold text-gray-800 dark:text-gray-200">{{ $family->district ?? '—' }}</span>
                    </div>

                    <div class="flex items-center gap-1.5 text-gray-600 dark:text-gray-300">
                        <i class="fas fa-building text-blue-500 w-3 text-center"></i>
                        <span
                            class="text-gray-400 font-semibold uppercase tracking-wider">{{ ($family->rural_urban_id ?? 1) == 1 ? 'Block:' : 'Muni:' }}</span>
                        <span
                            class="font-bold text-gray-800 dark:text-gray-200">{{ ($family->rural_urban_id ?? 1) == 1 ? $family->block ?? '—' : $family->ulb ?? '—' }}</span>
                    </div>

                    <div class="flex items-center gap-1.5 text-gray-600 dark:text-gray-300">
                        <i class="fas fa-home text-emerald-500 w-3 text-center"></i>
                        <span
                            class="text-gray-400 font-semibold uppercase tracking-wider">{{ ($family->rural_urban_id ?? 1) == 1 ? 'GP:' : 'Ward:' }}</span>
                        <span
                            class="font-bold text-gray-800 dark:text-gray-200">{{ ($family->rural_urban_id ?? 1) == 1 ? $family->gp ?? '—' : $family->ward ?? '—' }}</span>
                    </div>

                    <div class="flex items-center gap-1.5 text-gray-600 dark:text-gray-300">
                        <i class="fas fa-users text-teal-500 w-3 text-center"></i>
                        <span class="text-gray-400 font-semibold uppercase tracking-wider">Total Members:</span>
                        <span
                            class="font-bold text-gray-800 dark:text-gray-200">{{ $family->total_family_members ?? '—' }}</span>
                    </div>

                    <div class="flex items-center gap-1.5 text-gray-600 dark:text-gray-300 lg:col-span-3">
                        <i class="fas fa-map text-amber-500 w-3 text-center"></i>
                        <span class="text-gray-400 font-semibold uppercase tracking-wider">Address:</span>
                        <span
                            class="font-bold text-gray-800 dark:text-gray-200 truncate">{{ $family->address ?? '—' }}</span>
                    </div>

                    <div class="flex items-center gap-1.5 text-gray-600 dark:text-gray-300">
                        <i class="fas fa-keyboard text-violet-500 w-3 text-center"></i>
                        <span class="text-gray-400 font-semibold uppercase tracking-wider">Entry By:</span>
                        @if(isset($family->create_mode))
                            @if(strtoupper($family->create_mode) === 'C')
                                <span class="text-indigo-600 dark:text-indigo-400 font-bold">Citizen</span>
                            @elseif(strtoupper($family->create_mode) === 'O')
                                <span class="text-slate-600 dark:text-slate-400 font-bold">Office</span>
                            @else
                                <span class="text-gray-800 dark:text-gray-200 font-bold">{{ $family->create_mode }}</span>
                            @endif
                        @else
                            <span class="text-gray-800 dark:text-gray-200 font-bold">—</span>
                        @endif
                    </div>
                </div>

                @if($isEnquiryDetails)
                    {{-- Bottom Row: Enquiry Details --}}
                    <div
                        class="bg-gray-50/80 dark:bg-gray-800/80 rounded-lg p-3 border border-gray-100 dark:border-gray-700 flex flex-col sm:flex-row items-start gap-x-4 gap-y-3 text-[11px]">
                        <div
                            class="flex items-center gap-1.5 shrink-0 border-b sm:border-b-0 sm:border-r border-gray-200 dark:border-gray-700 pb-2 sm:pb-0 sm:pr-4 w-full sm:w-auto mt-1">
                            <i class="fas fa-clipboard-check text-violet-500"></i>
                            <span class="text-gray-500 uppercase font-bold tracking-wider">Enquiry Details</span>
                        </div>

                        <div class="flex flex-col gap-2.5 flex-1 w-full">
                            {{-- Line 1: Metadata --}}
                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5">
                                <div class="flex items-center gap-1">
                                    <span class="text-gray-400 uppercase tracking-wider">Officer:</span>
                                    <span
                                        class="font-bold text-gray-800 dark:text-gray-200">{{ $enquiry_offier_name ?? 'N/A' }}</span>
                                </div>
                                <span class="text-gray-300 dark:text-gray-600 hidden sm:inline">•</span>
                                <div class="flex items-center gap-1">
                                    <span class="text-gray-400 uppercase tracking-wider">Designation:</span>
                                    <span
                                        class="font-bold text-gray-800 dark:text-gray-200">{{ $enquiry_offier_designation ?? 'N/A' }}</span>
                                </div>
                                <span class="text-gray-300 dark:text-gray-600 hidden sm:inline">•</span>
                                <div class="flex items-center gap-1">
                                    <span class="text-gray-400 uppercase tracking-wider">Conducted On:</span>
                                    <span
                                        class="font-bold text-gray-800 dark:text-gray-200">{{ $family->enquiry_datetime ? \Carbon\Carbon::parse($family->enquiry_datetime)->format('d M Y, h:i A') : 'N/A' }}</span>
                                </div>
                            </div>

                            {{-- Line 2: Prominent Remarks --}}
                            <div
                                class="flex items-start gap-2 bg-yellow-50 dark:bg-yellow-900/20 p-2.5 rounded border border-yellow-200 dark:border-yellow-700 w-full shadow-sm">
                                <span
                                    class="text-yellow-700 dark:text-yellow-500 uppercase font-extrabold tracking-wider mt-0.5 whitespace-nowrap">Remarks:</span>
                                <div class="flex-1 min-w-0">
                                    <span
                                        class="font-extrabold text-gray-900 dark:text-gray-100 text-[12px] break-words leading-relaxed">
                                        "{{ $family->enquiry_remarks ?? 'N/A' }}"
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Enquiry Attachment --}}
                    @if(!empty($enquiryAttachmentUrl))
                        <div class="mt-2 flex items-center gap-2 px-1">
                            <i class="fas fa-paperclip text-violet-500 text-xs"></i>
                            <span class="text-[11px] text-gray-500 uppercase font-bold tracking-wider">Enquiry Attachment:</span>
                            <button type="button" @click.prevent="openDocViewer('{{ $enquiryAttachmentUrl }}')"
                                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-semibold
                                                                          bg-violet-50 text-violet-700 border border-violet-200
                                                                          hover:bg-violet-100 hover:text-violet-900 transition-colors duration-150 shadow-sm focus:outline-none">
                                <i class="fas fa-file-alt text-[10px]"></i>
                                View Attachment
                                <i class="fas fa-external-link-alt text-[10px] ml-0.5 opacity-70"></i>
                            </button>
                        </div>
                    @endif
                @endif
            </div>


            {{-- Family demographics & Income details --}}
            <div class="rounded-xl py-2 px-3 text-white flex flex-row items-center justify-between gap-1 shadow-sm overflow-hidden whitespace-nowrap"
                @if($isApprover ?? false)
                    style="background: linear-gradient(135deg, #022c22 0%, #064e3b 50%, #0f766e 100%); border: 1px solid rgba(255,255,255,0.08);"
                @else
                    style="background: linear-gradient(135deg, #1e1b4b 0%, #2e1065 50%, #4c1d95 100%); border: 1px solid rgba(255,255,255,0.08);"
                @endif>

                <div class="flex items-center gap-1">
                    <span
                        class="{{ $isApprover ? 'text-teal-200' : 'text-violet-200' }} text-[9px] font-semibold uppercase tracking-wider">Pays
                        Tax(Any Member):</span>
                    <span class="font-extrabold text-sm">{{ !empty($family->pays_tax) ? 'Yes' : 'No' }}</span>
                </div>

                <div class="hidden md:block w-px h-3 {{ $isApprover ? 'bg-teal-700/50' : 'bg-violet-700/50' }}"></div>

                <div class="flex items-center gap-1">
                    <span
                        class="{{ $isApprover ? 'text-teal-200' : 'text-violet-200' }} text-[9px] font-semibold uppercase tracking-wider">GSTIN(Any
                        Member):</span>
                    <span class="font-extrabold text-sm">{{ !empty($family->has_gstin) ? 'Yes' : 'No' }}</span>
                </div>

                <div class="hidden md:block w-px h-3 {{ $isApprover ? 'bg-teal-700/50' : 'bg-violet-700/50' }}"></div>

                <div class="flex items-center gap-1">
                    <span
                        class="{{ $isApprover ? 'text-teal-200' : 'text-violet-200' }} text-[9px] font-semibold uppercase tracking-wider">Land
                        Hold > 50:</span>
                    <span class="font-extrabold text-sm">{{ !empty($family->land_holding_gt_50) ? 'Yes' : 'No' }}</span>
                </div>

                <div class="hidden md:block w-px h-3 {{ $isApprover ? 'bg-teal-700/50' : 'bg-violet-700/50' }}"></div>

                <div class="flex items-center gap-1">
                    <span
                        class="{{ $isApprover ? 'text-teal-200' : 'text-violet-200' }} text-[9px] font-semibold uppercase tracking-wider">≥3
                        Pucca Rooms:</span>
                    <span class="font-extrabold text-sm">{{ !empty($family->has_three_pucca_rooms) ? 'Yes' : 'No' }}</span>
                </div>

                <div class="hidden md:block w-px h-3 {{ $isApprover ? 'bg-teal-700/50' : 'bg-violet-700/50' }}"></div>

                <div class="flex items-center gap-1">
                    <span
                        class="{{ $isApprover ? 'text-teal-200' : 'text-violet-200' }} text-[9px] font-semibold uppercase tracking-wider">Own
                        4-Wheeler(Any)?:</span>
                    <span class="font-extrabold text-sm">{{ !empty($family->has_four_wheeler) ? 'Yes' : 'No' }}</span>
                </div>

                <div class="hidden md:block w-px h-3 {{ $isApprover ? 'bg-teal-700/50' : 'bg-violet-700/50' }}"></div>

                <div class="flex items-center gap-1">
                    <span
                        class="{{ $isApprover ? 'text-teal-200' : 'text-violet-200' }} text-[9px] font-semibold uppercase tracking-wider">Annual
                        Income:</span>
                    <span
                        class="font-extrabold text-sm text-emerald-300">₹{{ number_format($family->total_annual_family_income ?? 0) }}</span>
                </div>

                <div class="hidden md:block w-px h-3 {{ $isApprover ? 'bg-teal-700/50' : 'bg-violet-700/50' }}"></div>

                <div class="flex items-center gap-1">
                    <span
                        class="{{ $isApprover ? 'text-teal-200' : 'text-violet-200' }} text-[9px] font-semibold uppercase tracking-wider">Applied
                        For Annapurna:</span>
                    <span class="font-extrabold text-sm">{{ $appliedCount }}</span>
                </div>
            </div>

            {{-- Family Members List --}}
            <div class="space-y-4">
                <h3
                    class="text-md font-extrabold text-gray-800 dark:text-white uppercase tracking-wider flex items-center gap-2">
                    <i class="fas fa-users {{ $isApprover ? 'text-emerald-600' : 'text-violet-600' }}"></i>
                    Family Members Profile & Verification Tabs
                </h3>

                @foreach ($members as $index => $m)

                    <div class="bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-2xl shadow-sm overflow-hidden"
                        x-init="activeMemberTab['{{ $m->memberIdKey }}'] = 'family_identity';
                                                    aadhaarVisible['{{ $m->memberIdKey }}'] = false">

                        {{-- Profile Summary Header --}}
                        <div
                            class="p-5 flex flex-wrap items-center justify-between gap-6 bg-gray-50/50 dark:bg-gray-900/10 border-b border-gray-50 dark:border-gray-700/50">
                            <div class="flex items-center gap-3">
                                <div
                                    class="w-10 h-10 rounded-full {{ $isApprover ? 'bg-emerald-600' : 'bg-violet-600' }} text-white flex items-center justify-center font-bold text-sm shadow-sm">
                                    {{ strtoupper(substr($m->member_name ?? '?', 0, 1)) }}
                                </div>
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h4 class="font-bold text-gray-800 dark:text-white text-base leading-tight">
                                            {{ $m->member_name ?? '—' }}
                                        </h4>
                                        @if ($m->is_hof)
                                            <span
                                                class="px-2 py-0.5 text-[9px] font-extrabold uppercase rounded bg-violet-100 text-violet-700 border border-violet-200">
                                                ★ Head of Family
                                            </span>
                                        @endif
                                        <span
                                            class="px-2 py-0.5 text-[9px] font-extrabold uppercase rounded bg-blue-100 text-blue-700 border border-blue-200">
                                            Member ID : {{ $m->family_serial }}
                                        </span>
                                        @if ($m->mEligible)
                                            <span
                                                class="px-2 py-0.5 text-[9px] font-extrabold uppercase rounded bg-pink-100 text-pink-700 border border-pink-200 animate-pulse">
                                                Annapurna Yojona Applicant
                                            </span>
                                            @if (isset($m->next_level_role_id) && $m->next_level_role_id == 13)
                                                <span
                                                    class="px-2 py-0.5 text-[9px] font-extrabold uppercase rounded bg-red-100 text-red-700 border border-red-200">
                                                    Recommended for Rejection
                                                </span>
                                            @endif
                                        @endif
                                    </div>
                                    <div class="flex flex-wrap items-center gap-3 text-xs text-gray-400 mt-1 font-mono">
                                        <span>Relation: <strong
                                                class="text-gray-700 dark:text-gray-300">{{ $m->is_hof ? 'Self' : $m->relation_with_head_of_family ?? '—' }}</strong></span>
                                        <span>•</span>
                                        {{-- Aadhaar with toggle --}}
                                        <span>Aadhaar:
                                            <strong class="text-gray-700 dark:text-gray-300"
                                                x-text="aadhaarVisible['{{ $m->memberIdKey }}'] ? '{{ $m->full_aadhaar }}' : '{{ $m->masked_aadhaar }}'">
                                            </strong>
                                            <button type="button"
                                                @click="aadhaarVisible['{{ $m->memberIdKey }}'] = !aadhaarVisible['{{ $m->memberIdKey }}']"
                                                class="ml-1 text-[9px] px-1.5 py-0.5 rounded bg-gray-100 hover:bg-gray-200 text-gray-500 font-semibold transition"
                                                :title="aadhaarVisible['{{ $m->memberIdKey }}'] ? 'Hide Aadhaar' : 'Show Aadhaar'">
                                                <span x-show="!aadhaarVisible['{{ $m->memberIdKey }}']"><i
                                                        class="fas fa-eye"></i> Show</span>
                                                <span x-show="aadhaarVisible['{{ $m->memberIdKey }}']"><i
                                                        class="fas fa-eye-slash"></i> Hide</span>
                                            </button>
                                        </span>
                                        <span>•</span>
                                        <span>Mobile: <strong
                                                class="text-gray-700 dark:text-gray-300">{{ $m->mobile_no ?? '—' }}</strong></span>
                                    </div>
                                </div>
                            </div>

                            <div class="flex items-center gap-4 text-xs font-semibold flex-wrap">
                                <div class="text-left">
                                    <span class="text-gray-400 block text-[9px] uppercase font-medium">DOB</span>
                                    <span
                                        class="text-gray-800 dark:text-gray-200 font-bold">{{ $m->date_of_birth ? \Carbon\Carbon::parse($m->date_of_birth)->format('d M Y') : '—' }}</span>
                                </div>
                                <div class="text-left">
                                    <span class="text-gray-400 block text-[9px] uppercase font-medium">Gender</span>

                                    <span class="px-2 py-0.5 rounded font-bold {{ $m->genderClass }}">
                                        {{ $m->genderLabel }}
                                    </span>
                                </div>
                                <div class="text-left">
                                    <span class="text-gray-400 block text-[9px] uppercase font-medium">Age</span>
                                    <span class="text-gray-800 dark:text-gray-200 font-bold">{{ $m->age }} Yrs</span>
                                </div>
                                <div class="text-left">
                                    <span class="text-gray-400 block text-[9px] uppercase font-medium">Caste</span>
                                    <span
                                        class="text-gray-800 dark:text-gray-200 font-bold px-2 py-0.5 rounded bg-gray-100 dark:bg-gray-700">{{ $m->social_category ?? 'General' }}</span>
                                </div>

                                @if($m->canEditMember ?? false)
                                    @if($m->isAlreadyStaged ?? false)
                                        <button type="button" disabled
                                            class="inline-flex items-center gap-1.5 px-3 py-1 bg-gray-400 dark:bg-gray-600 text-white text-xs font-bold rounded-lg shadow-sm transition cursor-not-allowed ml-2 opacity-75">
                                            <i class="fas fa-check text-xs"></i>
                                            <span>Staged</span>
                                        </button>
                                    @else
                                        <button type="button"
                                            @click="loadingEdit = '{{ $m->id }}'; $dispatch('openMemberEditModal', { memberId: '{{ $m->id }}', familyId: '{{ $family->id }}', lgdDistrictCode: {{ $m->lgd_district_code ?? $family->lgd_district_code }} })"
                                            :disabled="loadingEdit === '{{ $m->id }}'"
                                            class="inline-flex items-center gap-1.5 px-3 py-1 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-lg shadow-sm transition cursor-pointer ml-2 disabled:opacity-75">
                                            <i x-show="loadingEdit !== '{{ $m->id }}'" class="fas fa-edit text-xs"></i>
                                            <svg x-show="loadingEdit === '{{ $m->id }}'" class="animate-spin h-3.5 w-3.5 text-white"
                                                fill="none" viewBox="0 0 24 24">
                                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                                    stroke-width="4"></circle>
                                                <path class="opacity-75" fill="currentColor"
                                                    d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                                                </path>
                                            </svg>
                                            <span>Edit</span>
                                        </button>
                                    @endif
                                @endif
                            </div>

                            {{-- Verifier: Process Member Action (only if family accepted & member eligible & pending) --}}


                            {{-- Approver: Process Member Action (only if member verified & eligible) --}}


                            {{-- Reverted member info for approver --}}
                            @if ($isApprover && $m->mEligible && $m->mRoleId === 20 && $m->mReverted === 1)
                                <div class="w-full border-t border-orange-100 pt-3 mt-2">
                                    <span
                                        class="inline-flex items-center gap-2 px-3 py-1.5 text-xs font-bold text-orange-700 bg-orange-50 border border-orange-200 rounded-xl">
                                        <i class="fas fa-undo"></i> This member has been reverted — awaiting re-verification
                                    </span>
                                </div>
                            @endif

                            {{-- Already approved/rejected badge for approver --}}
                            @if ($isApprover && $m->mEligible && ($m->mRoleId === 30 || $m->mRoleId === -30))
                                <div class="w-full border-t border-gray-100 pt-3 mt-2">
                                    <span
                                        class="inline-flex items-center gap-2 px-3 py-1.5 text-xs font-bold {{ $m->mRoleId === 30 ? 'text-emerald-700 bg-emerald-50 border-emerald-200' : 'text-red-700 bg-red-50 border-red-200' }} border rounded-xl">
                                        <i class="fas {{ $m->mRoleId === 30 ? 'fa-check-double' : 'fa-ban' }}"></i>
                                        {{ $m->mBadgeLabel }}
                                    </span>
                                </div>
                            @endif
                        </div>

                        {{-- Interactive Tabs Selector --}}
                        <div
                            class="flex flex-wrap border-b border-gray-100 dark:border-gray-700 bg-gray-50/20 px-4 text-xs font-medium text-gray-500">
                            @php
                                $memberTabs = [
                                    'family_identity' => 'A. Family Identity',
                                    'ration_card' => 'B. Ration Card/ Food Subsidy',
                                    'assets' => 'C. Assets',
                                    'income_profession' => 'D. Income/Profession',
                                    'other_identity' => 'E. Other Identity Documents',
                                ];
                                if ($m->is_child ?? false) {
                                    $memberTabs['social_status'] = 'F. Social Status and Dependents';
                                }
                                $memberTabs['benefits'] = 'G. Benefits';
                                $memberTabs['documents'] = 'Uploaded Documents';
                            @endphp
                            @foreach ($memberTabs as $tabKey => $tabLabel)
                                <button @click="activeMemberTab['{{ $m->memberIdKey }}'] = '{{ $tabKey }}'"
                                    :class="activeMemberTab['{{ $m->memberIdKey }}'] === '{{ $tabKey }}' ?
                                                                                    'border-{{ $isApprover ? 'emerald' : 'violet' }}-600 text-{{ $isApprover ? 'emerald' : 'violet' }}-600 font-bold border-b-2' :
                                                                                    'border-transparent hover:text-gray-700 hover:border-gray-300'" class="px-4 py-3 transition duration-150">
                                    {{ $tabLabel }}
                                </button>
                            @endforeach
                        </div>

                        {{-- Tab Contents --}}
                        <div class="p-6">

                            {{-- A. Family Identity --}}
                            <div x-show="activeMemberTab['{{ $m->memberIdKey }}'] === 'family_identity'"
                                class="grid grid-cols-1 md:grid-cols-4 gap-6 text-xs">
                                <div class="space-y-4">
                                    <h5
                                        class="text-[11px] font-extrabold text-gray-500 uppercase tracking-wider border-b border-gray-200 dark:border-gray-700 pb-2 flex items-center gap-2">
                                        <i class="fas fa-user text-gray-400"></i> Basic
                                        Details
                                    </h5>
                                    <div
                                        class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-100 dark:border-gray-700 shadow-sm hover:shadow-md transition-all group">
                                        <span
                                            class="text-gray-400 block mb-1 text-[10px] font-bold uppercase tracking-wider group-hover:text-violet-500 transition-colors">Name</span>
                                        <span
                                            class="font-extrabold text-gray-800 dark:text-gray-200 block text-sm">{{ $m->member_name ?? '—' }}</span>
                                    </div>
                                    <div
                                        class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-100 dark:border-gray-700 shadow-sm hover:shadow-md transition-all group">
                                        <span
                                            class="text-gray-400 block mb-1 text-[10px] font-bold uppercase tracking-wider group-hover:text-violet-500 transition-colors">Date
                                            of Birth & Age</span>
                                        <span
                                            class="font-extrabold text-gray-800 dark:text-gray-200 block text-sm">{{ $m->date_of_birth ? \Carbon\Carbon::parse($m->date_of_birth)->format('d M Y') : '—' }}
                                            <span class="text-xs text-gray-500 font-medium">({{ $m->age }} Yrs)</span></span>
                                    </div>
                                    <div
                                        class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-100 dark:border-gray-700 shadow-sm hover:shadow-md transition-all group">
                                        <span
                                            class="text-gray-400 block mb-1 text-[10px] font-bold uppercase tracking-wider group-hover:text-violet-500 transition-colors">Gender</span>
                                        <span
                                            class="font-extrabold text-gray-800 dark:text-gray-200 block text-sm">{{ $m->genderLabel }}</span>
                                    </div>
                                </div>
                                <div class="space-y-4">
                                    <h5
                                        class="text-[11px] font-extrabold text-gray-500 uppercase tracking-wider border-b border-gray-200 dark:border-gray-700 pb-2 flex items-center gap-2">
                                        <i class="fas fa-address-book text-gray-400"></i> Contact &
                                        Relation
                                    </h5>
                                    <div
                                        class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-100 dark:border-gray-700 shadow-sm hover:shadow-md transition-all group">
                                        <span
                                            class="text-gray-400 block mb-1 text-[10px] font-bold uppercase tracking-wider group-hover:text-violet-500 transition-colors">Mobile
                                            Number</span>
                                        <span
                                            class="font-extrabold text-gray-800 dark:text-gray-200 block text-sm">{{ $m->mobile_no ?? '—' }}</span>
                                    </div>
                                    <div
                                        class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-100 dark:border-gray-700 shadow-sm hover:shadow-md transition-all group">
                                        <span
                                            class="text-gray-400 block mb-1 text-[10px] font-bold uppercase tracking-wider group-hover:text-violet-500 transition-colors">Relation
                                            with Head of Family</span>
                                        <span
                                            class="font-extrabold text-gray-800 dark:text-gray-200 block text-sm">{{ $m->is_hof ? 'Self' : $m->relation_with_head_of_family ?? '—' }}</span>
                                    </div>
                                    <div
                                        class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-100 dark:border-gray-700 shadow-sm hover:shadow-md transition-all group">
                                        <span
                                            class="text-gray-400 block mb-1 text-[10px] font-bold uppercase tracking-wider group-hover:text-violet-500 transition-colors">Category</span>
                                        <span
                                            class="font-extrabold text-gray-800 dark:text-gray-200 block text-sm">{{ $m->social_category ?? '—' }}</span>
                                    </div>
                                    <div
                                        class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-100 dark:border-gray-700 shadow-sm hover:shadow-md transition-all group">
                                        <span
                                            class="text-gray-400 block mb-1 text-[10px] font-bold uppercase tracking-wider group-hover:text-violet-500 transition-colors">Religion</span>
                                        <span
                                            class="font-extrabold text-gray-800 dark:text-gray-200 block text-sm">{{ $m->religion ?? '—' }}</span>
                                    </div>
                                    <div
                                        class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-100 dark:border-gray-700 shadow-sm hover:shadow-md transition-all group">
                                        <span
                                            class="text-gray-400 block mb-1 text-[10px] font-bold uppercase tracking-wider group-hover:text-violet-500 transition-colors">Physical
                                            Disability</span>
                                        <span class="font-extrabold text-gray-800 dark:text-gray-200 block text-sm">
                                            @if ($m->is_disabled)
                                                <span class="text-amber-600">Yes ({{ $m->disability_percentage ?? '0' }}%)</span>
                                                <span class="text-xs text-gray-500 block mt-0.5 font-medium">Certificate No.:
                                                    {{ $m->disability_cert_no ?? 'N/A' }}</span>
                                            @else
                                                No
                                            @endif
                                        </span>
                                    </div>
                                </div>
                                <div class="space-y-4 md:col-span-2">
                                    <h5
                                        class="text-[11px] font-extrabold text-gray-500 uppercase tracking-wider border-b border-gray-200 dark:border-gray-700 pb-2 flex items-center gap-2">
                                        <i class="fas fa-id-card text-gray-400"></i> Identity
                                        Details
                                    </h5>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div
                                            class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-100 dark:border-gray-700 shadow-sm hover:shadow-md transition-all group">
                                            <span
                                                class="text-gray-400 block mb-1 text-[10px] font-bold uppercase tracking-wider group-hover:text-violet-500 transition-colors">Aadhaar
                                                Number</span>
                                            <div class="flex items-center gap-3">
                                                <span
                                                    class="font-mono text-sm font-extrabold text-indigo-700 dark:text-indigo-400 tracking-widest"
                                                    x-text="aadhaarVisible['{{ $m->memberIdKey }}'] ? '{{ $m->full_aadhaar }}' : '{{ $m->masked_aadhaar }}'">
                                                </span>
                                                <button type="button"
                                                    @click="aadhaarVisible['{{ $m->memberIdKey }}'] = !aadhaarVisible['{{ $m->memberIdKey }}']"
                                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 text-[10px] font-bold uppercase rounded-lg bg-gray-50 text-gray-600 hover:bg-gray-100 hover:text-indigo-600 transition-colors shadow-sm border border-gray-200"
                                                    :title="aadhaarVisible['{{ $m->memberIdKey }}'] ? 'Hide Aadhaar' : 'Unmask Aadhaar'">
                                                    <i
                                                        :class="aadhaarVisible['{{ $m->memberIdKey }}'] ? 'fas fa-eye-slash' : 'fas fa-eye'"></i>
                                                    <span
                                                        x-text="aadhaarVisible['{{ $m->memberIdKey }}'] ? 'Hide' : 'Show'"></span>
                                                </button>
                                            </div>
                                        </div>
                                        <div
                                            class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-100 dark:border-gray-700 shadow-sm hover:shadow-md transition-all group">
                                            <span
                                                class="text-gray-400 block mb-1 text-[10px] font-bold uppercase tracking-wider group-hover:text-violet-500 transition-colors">EPIC
                                                (Voter Card) No</span>
                                            <span
                                                class="font-mono font-extrabold text-gray-800 dark:text-gray-200 block text-sm tracking-wider">{{ $m->epic_no ?? '—' }}</span>
                                        </div>


                                        <div
                                            class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-100 dark:border-gray-700 shadow-sm hover:shadow-md transition-all group md:col-span-2">
                                            <span
                                                class="text-gray-400 block mb-1 text-[10px] font-bold uppercase tracking-wider group-hover:text-violet-500 transition-colors">Name
                                                as in Aadhaar</span>
                                            <span
                                                class="font-extrabold text-gray-800 dark:text-gray-200 block text-sm">{{ $m->name_as_per_aadhaar ?? '—' }}</span>
                                        </div>

                                        <div
                                            class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-100 dark:border-gray-700 shadow-sm hover:shadow-md transition-all group">
                                            <span
                                                class="text-gray-400 block mb-1 text-[10px] font-bold uppercase tracking-wider group-hover:text-violet-500 transition-colors">Date
                                                of Birth as in Aadhaar</span>
                                            <span
                                                class="font-extrabold text-gray-800 dark:text-gray-200 block text-sm">{{ $m->date_of_birth_as_per_aadhaar ?? '—' }}</span>
                                        </div>

                                        <div
                                            class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-100 dark:border-gray-700 shadow-sm hover:shadow-md transition-all group">
                                            <span
                                                class="text-gray-400 block mb-1 text-[10px] font-bold uppercase tracking-wider group-hover:text-violet-500 transition-colors">Gender
                                                as in Aadhaar</span>
                                            <span class="font-extrabold text-gray-800 dark:text-gray-200 block text-sm">
                                                @php $genderAadhar = $m->gender_as_per_aadhaar ?? null; @endphp
                                                @if($genderAadhar === 'M')
                                                    Male
                                                @elseif($genderAadhar === 'F')
                                                    Female
                                                @elseif($genderAadhar === 'T')
                                                    Others
                                                @else
                                                    {{ $genderAadhar ?? '—' }}
                                                @endif
                                            </span>
                                        </div>
                                        <div
                                            class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-100 dark:border-gray-700 shadow-sm hover:shadow-md transition-all group">
                                            <span
                                                class="text-gray-400 block mb-1 text-[10px] font-bold uppercase tracking-wider group-hover:text-violet-500 transition-colors">EKYC
                                                Status</span>
                                            <span class="font-extrabold text-sm block">
                                                @php $ekycStatus = $m->data_status ?? null; @endphp
                                                @if($ekycStatus === 'EKYC')
                                                    <span class="inline-flex items-center gap-1.5 text-emerald-500">
                                                        <i class="fas fa-check-circle"></i> {{ $m->data_status }}
                                                    </span>
                                                @else
                                                    <span class="inline-flex items-center gap-1.5 text-rose-500">
                                                        <i class="fas fa-times-circle"></i> N/A
                                                    </span>
                                                @endif
                                            </span>
                                        </div>
                                        <div
                                            class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-100 dark:border-gray-700 shadow-sm hover:shadow-md transition-all group md:col-span-2">
                                            <span
                                                class="text-gray-400 block mb-1 text-[10px] font-bold uppercase tracking-wider group-hover:text-violet-500 transition-colors">Assembly
                                                & Part No</span>
                                            <span
                                                class="font-extrabold text-gray-800 dark:text-gray-200 block text-sm">{{ $m->assembly_name }}
                                                <span class="text-gray-500 font-medium text-xs ml-1">(Part:
                                                    {{ $m->part_no ?? '—' }})</span></span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- B. Ration Card/ Food Subsidy --}}
                            <div x-show="activeMemberTab['{{ $m->memberIdKey }}'] === 'ration_card'"
                                class="grid grid-cols-1 md:grid-cols-2 gap-6 text-xs">
                                <div class="space-y-4">
                                    <h5
                                        class="text-[11px] font-extrabold text-gray-500 uppercase tracking-wider border-b border-gray-200 dark:border-gray-700 pb-2 flex items-center gap-2">
                                        <i class="fas fa-receipt text-gray-400"></i> Ration Card Details
                                    </h5>
                                    <div
                                        class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-100 dark:border-gray-700 shadow-sm hover:shadow-md transition-all group">
                                        <span
                                            class="text-gray-400 block mb-1 text-[10px] font-bold uppercase tracking-wider group-hover:text-violet-500 transition-colors">Has
                                            Digital Ration Card?</span>
                                        <span class="inline-flex items-center gap-1.5 font-extrabold text-sm">
                                            @if ($m->has_digital_ration_card ?? false)
                                                <i class="fas fa-check-circle text-emerald-500"></i> <span
                                                    class="text-gray-800 dark:text-gray-200">Yes</span>
                                            @else
                                                <i class="fas fa-times-circle text-gray-300"></i> <span
                                                    class="text-gray-600 dark:text-gray-400">No</span>
                                            @endif
                                        </span>
                                    </div>
                                    @if ($m->has_digital_ration_card ?? false)
                                        <div
                                            class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-100 dark:border-gray-700 shadow-sm hover:shadow-md transition-all group">
                                            <span
                                                class="text-gray-400 block mb-1 text-[10px] font-bold uppercase tracking-wider group-hover:text-violet-500 transition-colors">Ration
                                                Card Type</span>
                                            <span
                                                class="font-extrabold text-gray-800 dark:text-gray-200 block text-sm">{{ $m->ration_card_type ?? '—' }}</span>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            {{-- C. Assets --}}
                            <div x-show="activeMemberTab['{{ $m->memberIdKey }}'] === 'assets'"
                                class="grid grid-cols-1 md:grid-cols-3 gap-6 text-xs">
                                <div class="space-y-4">
                                    <h5
                                        class="text-[11px] font-extrabold text-gray-500 uppercase tracking-wider border-b border-gray-200 dark:border-gray-700 pb-2 flex items-center gap-2">
                                        <i class="fas fa-building text-gray-400"></i> Real Estate / Pucca Rooms
                                    </h5>
                                    <div
                                        class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-100 dark:border-gray-700 shadow-sm hover:shadow-md transition-all group">
                                        <span
                                            class="text-gray-400 block mb-1 text-[10px] font-bold uppercase tracking-wider group-hover:text-violet-500 transition-colors">Has
                                            3 or More Pucca Rooms?</span>
                                        <span class="inline-flex items-center gap-1.5 font-extrabold text-sm">
                                            @if ($m->has_three_pucca_rooms)
                                                <span
                                                    class="w-2.5 h-2.5 rounded-full bg-amber-500 shadow-sm shadow-amber-500/50"></span>
                                                <span class="text-amber-700 dark:text-amber-500">Yes</span>
                                            @else
                                                <span
                                                    class="w-2.5 h-2.5 rounded-full bg-emerald-500 shadow-sm shadow-emerald-500/50"></span>
                                                <span class="text-emerald-700 dark:text-emerald-500">No</span>
                                            @endif
                                        </span>
                                    </div>
                                </div>
                                <div class="space-y-4">
                                    <h5
                                        class="text-[11px] font-extrabold text-gray-500 uppercase tracking-wider border-b border-gray-200 dark:border-gray-700 pb-2 flex items-center gap-2">
                                        <i class="fas fa-seedling text-gray-400"></i> Land & Agriculture
                                    </h5>
                                    <div
                                        class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-100 dark:border-gray-700 shadow-sm hover:shadow-md transition-all group">
                                        <span
                                            class="text-gray-400 block mb-1 text-[10px] font-bold uppercase tracking-wider group-hover:text-violet-500 transition-colors">Owns
                                            Agricultural / Residential Land?</span>
                                        <span class="inline-flex items-center gap-1.5 font-extrabold text-sm">
                                            @if ($m->owns_land ?? false)
                                                <span
                                                    class="w-2.5 h-2.5 rounded-full bg-amber-500 shadow-sm shadow-amber-500/50"></span>
                                                <span class="text-amber-700 dark:text-amber-500">Yes</span>
                                            @else
                                                <span
                                                    class="w-2.5 h-2.5 rounded-full bg-emerald-500 shadow-sm shadow-emerald-500/50"></span>
                                                <span class="text-emerald-700 dark:text-emerald-500">No</span>
                                            @endif
                                        </span>
                                    </div>
                                    @if (($m->owns_land ?? false) && !empty($m->landholding_size_decimals))
                                        <div
                                            class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-100 dark:border-gray-700 shadow-sm hover:shadow-md transition-all group">
                                            <span
                                                class="text-gray-400 block mb-1 text-[10px] font-bold uppercase tracking-wider group-hover:text-violet-500 transition-colors">Landholding
                                                Size (in Decimals)</span>
                                            <span
                                                class="font-extrabold text-gray-800 dark:text-gray-200 text-sm">{{ $m->landholding_size_decimals }}
                                                <span class="text-xs text-gray-500 font-medium">Decimals</span></span>
                                        </div>
                                    @endif
                                </div>
                                <div class="space-y-4">
                                    <h5
                                        class="text-[11px] font-extrabold text-gray-500 uppercase tracking-wider border-b border-gray-200 dark:border-gray-700 pb-2 flex items-center gap-2">
                                        <i class="fas fa-car text-gray-400"></i> Automobile Ownership
                                    </h5>
                                    <div
                                        class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-100 dark:border-gray-700 shadow-sm hover:shadow-md transition-all group">
                                        <span
                                            class="text-gray-400 block mb-1 text-[10px] font-bold uppercase tracking-wider group-hover:text-violet-500 transition-colors">Owns
                                            a non-commercial 4-Wheeler?</span>
                                        <span class="inline-flex items-center gap-1.5 font-extrabold text-sm">
                                            @if ($m->has_four_wheeler ?? false)
                                                <span
                                                    class="w-2.5 h-2.5 rounded-full bg-amber-500 shadow-sm shadow-amber-500/50"></span>
                                                <span class="text-amber-700 dark:text-amber-500">Yes </span>
                                            @else
                                                <span
                                                    class="w-2.5 h-2.5 rounded-full bg-emerald-500 shadow-sm shadow-emerald-500/50"></span>
                                                <span class="text-emerald-700 dark:text-emerald-500">No</span>
                                            @endif
                                        </span>
                                    </div>
                                    @if ($m->has_four_wheeler ?? false)
                                        <div class="grid grid-cols-2 gap-4 mt-4">
                                            <div
                                                class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-100 dark:border-gray-700 shadow-sm hover:shadow-md transition-all group col-span-2">
                                                <span
                                                    class="text-gray-400 block mb-1 text-[10px] font-bold uppercase tracking-wider group-hover:text-violet-500 transition-colors">Registration
                                                    Number</span>
                                                <span
                                                    class="font-mono font-extrabold text-indigo-700 dark:text-indigo-400 tracking-wider text-sm">{{ $m->vehicle_registration_no ?? '—' }}</span>
                                            </div>
                                            <div
                                                class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-100 dark:border-gray-700 shadow-sm hover:shadow-md transition-all group col-span-2">
                                                <span
                                                    class="text-gray-400 block mb-1 text-[10px] font-bold uppercase tracking-wider group-hover:text-violet-500 transition-colors">Vehicle
                                                    Count</span>
                                                <span
                                                    class="font-extrabold text-gray-800 dark:text-gray-200 text-sm">{{ $m->vehicle_count ?? 1 }}</span>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                                <div class="space-y-4">
                                    <h5
                                        class="text-[11px] font-extrabold text-gray-500 uppercase tracking-wider border-b border-gray-200 dark:border-gray-700 pb-2 flex items-center gap-2">
                                        <i class="fas fa-heartbeat text-gray-400"></i> Health
                                        Insurance
                                    </h5>
                                    <div
                                        class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-100 dark:border-gray-700 shadow-sm hover:shadow-md transition-all group">
                                        <span
                                            class="text-gray-400 block mb-1 text-[10px] font-bold uppercase tracking-wider group-hover:text-violet-500 transition-colors">Status
                                            of Health Insurance coverage</span>
                                        <span class="inline-flex items-center gap-1.5 font-extrabold text-sm">
                                            @if ($m->has_health_insurance ?? false)
                                                <span
                                                    class="w-2.5 h-2.5 bg-emerald-500 rounded-full shadow-sm shadow-emerald-500/50"></span>
                                                <span class="text-emerald-700 dark:text-emerald-500">Covered</span>
                                            @else
                                                <span class="w-2.5 h-2.5 bg-gray-300 rounded-full"></span>
                                                <span class="text-gray-500 dark:text-gray-400">Not Covered</span>
                                            @endif
                                        </span>
                                    </div>
                                    @if ($m->has_health_insurance ?? false)
                                        <div
                                            class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-100 dark:border-gray-700 shadow-sm hover:shadow-md transition-all group mt-4">
                                            <span
                                                class="text-gray-400 block mb-1 text-[10px] font-bold uppercase tracking-wider group-hover:text-violet-500 transition-colors">Insurance
                                                Type</span>
                                            <span
                                                class="font-extrabold text-gray-800 dark:text-gray-200 text-sm">{{ $m->health_insurance_type ?? '—' }}</span>
                                            @if (($m->health_insurance_type ?? '') === 'Government' || isset($m->swasthya_sathi_urn))
                                                <div class="mt-3 border-t border-gray-100 dark:border-gray-700 pt-3">
                                                    <span
                                                        class="text-gray-400 block mb-1 text-[10px] font-bold uppercase tracking-wider group-hover:text-violet-500 transition-colors">Swasthya
                                                        Sathi URN No.</span>
                                                    <span
                                                        class="font-mono font-extrabold text-indigo-700 dark:text-indigo-400 tracking-wider text-sm">{{ $m->swasthya_sathi_urn ?? '—' }}</span>
                                                </div>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            </div>

                            {{-- D. Income/Profession --}}
                            <div x-show="activeMemberTab['{{ $m->memberIdKey }}'] === 'income_profession'"
                                class="grid grid-cols-1 md:grid-cols-3 gap-6 text-xs">
                                <div class="space-y-4">
                                    <h5
                                        class="text-[11px] font-extrabold text-gray-500 uppercase tracking-wider border-b border-gray-200 dark:border-gray-700 pb-2 flex items-center gap-2">
                                        <i class="fas fa-file-invoice-dollar text-gray-400"></i> Income &
                                        Tax
                                    </h5>
                                    <div
                                        class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-100 dark:border-gray-700 shadow-sm hover:shadow-md transition-all group">
                                        <span
                                            class="text-gray-400 block mb-1 text-[10px] font-bold uppercase tracking-wider group-hover:text-violet-500 transition-colors">Pay
                                            Income Tax or Professional Tax?</span>
                                        <span
                                            class="inline-flex items-center gap-1.5 font-extrabold text-sm {{ $m->pays_income_or_professional_tax ?? false ? 'text-amber-600 dark:text-amber-500' : 'text-gray-500 dark:text-gray-400' }}">
                                            @if ($m->pays_income_or_professional_tax ?? false)
                                                <i class="fas fa-check-circle text-amber-500"></i> Yes
                                            @else
                                                <i class="fas fa-times-circle text-gray-300"></i> No
                                            @endif
                                        </span>
                                    </div>
                                    <div
                                        class="bg-gradient-to-r from-emerald-50 to-white dark:from-emerald-900/20 dark:to-gray-800 p-3.5 rounded-xl border border-emerald-100 dark:border-emerald-800/50 shadow-sm hover:shadow-md transition-all group">
                                        <span
                                            class="text-emerald-600/70 dark:text-emerald-400/70 block mb-1 text-[10px] font-bold uppercase tracking-wider group-hover:text-emerald-600 transition-colors">Total
                                            Annual Family Income (INR)</span>
                                        <span
                                            class="font-extrabold text-lg text-emerald-600 dark:text-emerald-400">₹{{ number_format($family->total_annual_family_income ?? 0) }}</span>
                                    </div>
                                    <div
                                        class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-100 dark:border-gray-700 shadow-sm hover:shadow-md transition-all group">
                                        <span
                                            class="text-gray-400 block mb-1 text-[10px] font-bold uppercase tracking-wider group-hover:text-violet-500 transition-colors">PAN
                                            Card</span>
                                        @if ($m->pan_no)
                                            <span
                                                class="font-mono font-extrabold text-indigo-600 dark:text-indigo-400 block uppercase tracking-wider text-sm">
                                                {{ $m->pan_no }}
                                            </span>
                                        @else
                                            <span class="font-bold text-gray-500 text-sm">No PAN Available</span>
                                        @endif
                                    </div>
                                </div>
                                <div class="space-y-4">
                                    <h5
                                        class="text-[11px] font-extrabold text-gray-500 uppercase tracking-wider border-b border-gray-200 dark:border-gray-700 pb-2 flex items-center gap-2">
                                        <i class="fas fa-briefcase text-gray-400"></i>
                                        Employment Details
                                    </h5>
                                    <div
                                        class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-100 dark:border-gray-700 shadow-sm hover:shadow-md transition-all group">
                                        <span
                                            class="text-gray-400 block mb-1 text-[10px] font-bold uppercase tracking-wider group-hover:text-violet-500 transition-colors">Nature
                                            of employment</span>
                                        <span
                                            class="font-extrabold text-gray-800 dark:text-gray-200 block text-sm">{{ $m->govt_employment_type ?? 'None / Unemployed' }}</span>
                                    </div>
                                    <div
                                        class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-100 dark:border-gray-700 shadow-sm hover:shadow-md transition-all group">
                                        <span
                                            class="text-gray-400 block mb-1 text-[10px] font-bold uppercase tracking-wider group-hover:text-violet-500 transition-colors">Educational
                                            Qualification</span>
                                        <span
                                            class="font-extrabold text-gray-800 dark:text-gray-200 block text-sm">{{ $m->highest_qualification ?? '—' }}</span>
                                    </div>
                                    <div
                                        class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-100 dark:border-gray-700 shadow-sm hover:shadow-md transition-all group">
                                        <span
                                            class="text-gray-400 block mb-1 text-[10px] font-bold uppercase tracking-wider group-hover:text-violet-500 transition-colors">Registered
                                            under GST?</span>
                                        <span
                                            class="inline-flex items-center gap-1.5 font-extrabold text-sm {{ $m->is_registered_gst ?? false ? 'text-amber-600 dark:text-amber-500' : 'text-gray-500 dark:text-gray-400' }}">
                                            @if ($m->is_registered_gst ?? false)
                                                <i class="fas fa-check-circle text-amber-500"></i> Yes (GSTIN: <span
                                                    class="font-mono">{{ $m->gstin ?? '—' }}</span>)
                                            @else
                                                <i class="fas fa-times-circle text-gray-300"></i> No
                                            @endif
                                        </span>
                                    </div>
                                </div>
                                <div class="space-y-4">
                                    <h5
                                        class="text-[11px] font-extrabold text-gray-500 uppercase tracking-wider border-b border-gray-200 dark:border-gray-700 pb-2 flex items-center gap-2">
                                        <i class="fas fa-landmark text-gray-400"></i> Posts &
                                        Pensions
                                    </h5>
                                    <div
                                        class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-100 dark:border-gray-700 shadow-sm hover:shadow-md transition-all group">
                                        <span
                                            class="text-gray-400 block mb-1 text-[10px] font-bold uppercase tracking-wider group-hover:text-violet-500 transition-colors">Constitutional
                                            Posts (Ministers, MPs, MLAs, Local bodies)?</span>
                                        <span class="inline-flex items-center gap-1.5 font-extrabold text-sm">
                                            @if ($m->holds_constitutional_post ?? false)
                                                <span
                                                    class="w-2.5 h-2.5 rounded-full bg-amber-500 shadow-sm shadow-amber-500/50 animate-pulse"></span>
                                                <span class="text-amber-700 dark:text-amber-500 font-extrabold">Yes </span>
                                            @else
                                                <span
                                                    class="w-2.5 h-2.5 rounded-full bg-emerald-500 shadow-sm shadow-emerald-500/50"></span>
                                                <span class="text-emerald-700 dark:text-emerald-500">No</span>
                                            @endif
                                        </span>
                                    </div>
                                    <div
                                        class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-100 dark:border-gray-700 shadow-sm hover:shadow-md transition-all group">
                                        <span
                                            class="text-gray-400 block mb-1 text-[10px] font-bold uppercase tracking-wider group-hover:text-violet-500 transition-colors">Are
                                            you a government pensioner?</span>
                                        <span class="inline-flex items-center gap-1.5 font-extrabold text-sm">
                                            @if ($m->is_govt_pensioner ?? false)
                                                <span
                                                    class="w-2.5 h-2.5 rounded-full bg-amber-500 shadow-sm shadow-amber-500/50"></span>
                                                <span class="text-amber-700 dark:text-amber-500 font-extrabold">Yes </span>
                                            @else
                                                <span
                                                    class="w-2.5 h-2.5 rounded-full bg-emerald-500 shadow-sm shadow-emerald-500/50"></span>
                                                <span class="text-emerald-700 dark:text-emerald-500">No</span>
                                            @endif
                                        </span>
                                    </div>
                                </div>
                            </div>

                            {{-- E. Other Identity Documents --}}
                            <div x-show="activeMemberTab['{{ $m->memberIdKey }}'] === 'other_identity'"
                                class="grid grid-cols-1 md:grid-cols-2 gap-6 text-xs">
                                <div class="space-y-4">
                                    <h5
                                        class="text-[11px] font-extrabold text-gray-500 uppercase tracking-wider border-b border-gray-200 dark:border-gray-700 pb-2 flex items-center gap-2">
                                        <i class="fas fa-file-signature text-gray-400"></i>
                                        Additional Declarations
                                    </h5>
                                    <div
                                        class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-100 dark:border-gray-700 shadow-sm hover:shadow-md transition-all group">
                                        <span
                                            class="text-gray-400 block mb-1 text-[10px] font-bold uppercase tracking-wider group-hover:text-violet-500 transition-colors">Have
                                            you applied under CAA?</span>
                                        <span
                                            class="font-extrabold text-gray-800 dark:text-gray-200 block text-sm">{{ $m->caa_applied ?? ($m->caa_status ?? 'No') }}</span>
                                        @if (!empty($m->caa_application_no) || !empty($m->caa_certificate_no))
                                            <div class="mt-3 border-t border-gray-100 dark:border-gray-700 pt-3">
                                                @if (!empty($m->caa_application_no))
                                                    <span class="text-gray-400 block text-[10px] font-bold uppercase tracking-wider">App
                                                        No:</span>
                                                    <span
                                                        class="font-mono font-extrabold text-indigo-700 dark:text-indigo-400 tracking-wider text-sm block mb-2">{{ $m->caa_application_no }}</span>
                                                @endif
                                                @if (!empty($m->caa_certificate_no))
                                                    <span
                                                        class="text-gray-400 block text-[10px] font-bold uppercase tracking-wider">Cert
                                                        No:</span>
                                                    <span
                                                        class="font-mono font-extrabold text-indigo-700 dark:text-indigo-400 tracking-wider text-sm block">{{ $m->caa_certificate_no }}</span>
                                                @endif
                                            </div>
                                        @endif
                                    </div>
                                    <div
                                        class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-100 dark:border-gray-700 shadow-sm hover:shadow-md transition-all group">
                                        <span
                                            class="text-gray-400 block mb-1 text-[10px] font-bold uppercase tracking-wider group-hover:text-violet-500 transition-colors">If
                                            Deleted in SIR 2026, whether case pending in Tribunal?</span>
                                        <span
                                            class="font-extrabold text-gray-800 dark:text-gray-200 block text-sm">{{ $m->sir_tribunal_pending ?? ($m->sir_status ?? 'No') }}</span>
                                        @if (!empty($m->sir2026case_details))
                                            <div class="mt-3 border-t border-gray-100 dark:border-gray-700 pt-3">
                                                <span
                                                    class="text-gray-400 block text-[10px] font-bold uppercase tracking-wider">Case
                                                    Details:</span>
                                                <span
                                                    class="font-bold text-gray-700 dark:text-gray-300 text-xs">{{ $m->sir2026case_details }}</span>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                                <div class="space-y-4">
                                    <h5
                                        class="text-[11px] font-extrabold text-gray-500 uppercase tracking-wider border-b border-gray-200 dark:border-gray-700 pb-2 flex items-center gap-2">
                                        <i class="fas fa-id-badge text-gray-400"></i>
                                        Other Certificates & IDs
                                    </h5>
                                    @if (!empty($m->other_ids) && count($m->other_ids) > 0)
                                        <div class="space-y-3">
                                            @foreach ($m->other_ids as $otherId)
                                                <div
                                                    class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-100 dark:border-gray-700 shadow-sm hover:shadow-md transition-all group">
                                                    <span
                                                        class="text-gray-400 block mb-1 text-[10px] font-bold uppercase tracking-wider group-hover:text-violet-500 transition-colors">{{ $otherId['id_type'] }}</span>
                                                    <span
                                                        class="font-mono font-extrabold text-indigo-700 dark:text-indigo-400 tracking-wider text-sm block">{{ $otherId['id_no'] ?? '—' }}</span>
                                                    @if (!empty($otherId['issue_date']) || !empty($otherId['issuing_authority']))
                                                        <div
                                                            class="mt-3 border-t border-gray-100 dark:border-gray-700 pt-3 grid grid-cols-2 gap-3 text-[10px]">
                                                            @if (!empty($otherId['issue_date']))
                                                                <div>
                                                                    <span
                                                                        class="text-gray-400 font-bold uppercase tracking-wider block">Issued:</span>
                                                                    <span
                                                                        class="font-extrabold text-gray-700 dark:text-gray-300">{{ \Carbon\Carbon::parse($otherId['issue_date'])->format('d M Y') }}</span>
                                                                </div>
                                                            @endif
                                                            @if (!empty($otherId['issuing_authority']))
                                                                <div>
                                                                    <span
                                                                        class="text-gray-400 font-bold uppercase tracking-wider block">Auth:</span>
                                                                    <span
                                                                        class="font-extrabold text-gray-700 dark:text-gray-300">{{ $otherId['issuing_authority'] }}</span>
                                                                </div>
                                                            @endif
                                                        </div>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    @else
                                        <div
                                            class="bg-gray-50 dark:bg-gray-800/50 p-4 rounded-xl border border-gray-100 dark:border-gray-700 text-center">
                                            <i class="fas fa-folder-open text-gray-300 text-2xl mb-2"></i>
                                            <span class="font-bold text-gray-500 block text-xs">No other certificates
                                                provided</span>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            {{-- F. Social Status and Dependents --}}
                            @if ($m->is_child ?? false)
                                <div x-show="activeMemberTab['{{ $m->memberIdKey }}'] === 'social_status'"
                                    class="grid grid-cols-1 md:grid-cols-2 gap-6 text-xs">
                                    <div class="space-y-4">
                                        <h5
                                            class="text-[11px] font-extrabold text-gray-500 uppercase tracking-wider border-b border-gray-200 dark:border-gray-700 pb-2 flex items-center gap-2">
                                            <i class="fas fa-child text-gray-400"></i>
                                            Children's Details
                                        </h5>
                                        <div
                                            class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-100 dark:border-gray-700 shadow-sm hover:shadow-md transition-all group">
                                            <span
                                                class="text-gray-400 block mb-2 text-[10px] font-bold uppercase tracking-wider group-hover:text-violet-500 transition-colors">Attending
                                                School Details:</span>
                                            @if (!empty($m->school_name))
                                                <div
                                                    class="bg-gray-50 dark:bg-gray-900/30 p-3 rounded-lg border border-gray-100 dark:border-gray-700/50">
                                                    <div class="grid grid-cols-2 gap-3">
                                                        <div>
                                                            <span
                                                                class="text-gray-400 block text-[9px] uppercase font-bold tracking-wider mb-0.5">Grade:</span>
                                                            <span
                                                                class="font-extrabold text-gray-800 dark:text-gray-200 text-xs">{{ $m->school_grade ?? '—' }}</span>
                                                        </div>
                                                        <div>
                                                            <span
                                                                class="text-gray-400 block text-[9px] uppercase font-bold tracking-wider mb-0.5">Type:</span>
                                                            <span
                                                                class="font-extrabold text-gray-800 dark:text-gray-200 text-xs">{{ $m->school_type ?? '—' }}</span>
                                                        </div>
                                                        <div class="col-span-2 pt-2 border-t border-gray-100 dark:border-gray-700">
                                                            <span
                                                                class="text-gray-400 block text-[9px] uppercase font-bold tracking-wider mb-0.5">School
                                                                Name:</span>
                                                            <span
                                                                class="font-extrabold text-gray-800 dark:text-gray-200 text-xs">{{ $m->school_name }}</span>
                                                        </div>
                                                    </div>
                                                </div>
                                            @else
                                                <div class="flex items-center gap-2 text-gray-400 dark:text-gray-500">
                                                    <i class="fas fa-minus-circle"></i>
                                                    <span class="font-bold text-sm">Not Applicable / Not Provided</span>
                                                </div>
                                            @endif
                                        </div>
                                        <div
                                            class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-100 dark:border-gray-700 shadow-sm hover:shadow-md transition-all group mt-4">
                                            <span
                                                class="text-gray-400 block mb-1 text-[10px] font-bold uppercase tracking-wider group-hover:text-violet-500 transition-colors">Child's
                                                vaccination status:</span>
                                            @if (
                                                    isset($m->vaccination_status) &&
                                                    $m->vaccination_status !== 'Not applicable' &&
                                                    $m->vaccination_status !== '' &&
                                                    $m->vaccination_status !== null
                                                )
                                                <span
                                                    class="font-extrabold text-gray-800 dark:text-gray-200 block text-sm">{{ $m->vaccination_status }}</span>
                                                @if (!empty($m->vaccination_card_id))
                                                    <div class="mt-2 pt-2 border-t border-gray-100 dark:border-gray-700">
                                                        <span
                                                            class="text-gray-400 block text-[9px] uppercase font-bold tracking-wider mb-0.5">Card
                                                            ID:</span>
                                                        <span
                                                            class="font-mono font-extrabold text-indigo-700 dark:text-indigo-400">{{ $m->vaccination_card_id }}</span>
                                                    </div>
                                                @endif
                                            @else
                                                <div class="flex items-center gap-2 text-gray-400 dark:text-gray-500">
                                                    <i class="fas fa-minus-circle"></i>
                                                    <span class="font-bold text-sm">Not Applicable / Not Provided</span>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @endif

                            {{-- G. Benefits --}}
                            <div x-show="activeMemberTab['{{ $m->memberIdKey }}'] === 'benefits'"
                                class="grid grid-cols-1 md:grid-cols-2 gap-6 text-xs">
                                <div class="space-y-4 md:col-span-2">
                                    <h5
                                        class="text-[11px] font-extrabold text-gray-500 uppercase tracking-wider border-b border-gray-200 dark:border-gray-700 pb-2 flex items-center gap-2">
                                        <i class="fas fa-hand-holding-usd text-gray-400"></i>
                                        Government Schemes
                                    </h5>
                                    <div
                                        class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-100 dark:border-gray-700 shadow-sm hover:shadow-md transition-all group">
                                        <span
                                            class="text-gray-400 block mb-1 text-[10px] font-bold uppercase tracking-wider group-hover:text-violet-500 transition-colors">Receiving
                                            any benefits under Government Schemes through DBT?</span>
                                        <span class="inline-flex items-center gap-1.5 font-extrabold text-sm">
                                            @if ($m->has_dbt_benefits ?? false)
                                                <span
                                                    class="w-2.5 h-2.5 bg-emerald-500 rounded-full shadow-sm shadow-emerald-500/50"></span>
                                                <span class="text-emerald-700 dark:text-emerald-500">Yes</span>
                                            @else
                                                <span class="w-2.5 h-2.5 bg-gray-300 rounded-full"></span>
                                                <span class="text-gray-600 dark:text-gray-400">No</span>
                                            @endif
                                        </span>
                                    </div>
                                    @if (($m->has_dbt_benefits ?? false) && !empty($m->dbt_benefits))
                                        <div
                                            class="bg-emerald-50/50 dark:bg-emerald-900/10 p-4 rounded-xl border border-emerald-100 dark:border-emerald-800/30 mt-4 shadow-sm">
                                            <span
                                                class="text-emerald-700 dark:text-emerald-500 block mb-3 text-[10px] font-bold uppercase tracking-wider flex items-center gap-1.5"><i
                                                    class="fas fa-list-ul"></i> Enrolled Schemes:</span>
                                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                                @if (is_array($m->dbt_benefits) && count($m->dbt_benefits) > 0)
                                                    @foreach ($m->dbt_benefits as $benefit)
                                                        @if (is_array($benefit) && isset($benefit['scheme_name']))
                                                            <div
                                                                class="bg-white dark:bg-gray-800 px-3 py-2.5 rounded-lg border border-emerald-100 dark:border-emerald-800 shadow-sm flex items-start gap-2.5">
                                                                <i class="fas fa-check-circle text-emerald-500 mt-0.5"></i>
                                                                <div>
                                                                    <span
                                                                        class="font-extrabold text-gray-800 dark:text-gray-200 block text-xs">{{ $benefit['scheme_name'] }}</span>
                                                                    @if (isset($benefit['scheme_amount']))
                                                                        <span
                                                                            class="text-emerald-600 dark:text-emerald-400 font-bold text-[10px] block mt-0.5">₹{{ number_format((float) $benefit['scheme_amount']) }}</span>
                                                                    @endif
                                                                </div>
                                                            </div>
                                                        @endif
                                                    @endforeach
                                                @else
                                                    <div class="col-span-2 text-center text-gray-500 py-2">
                                                        No specific schemes listed
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    @endif
                                </div>
                                <div class="space-y-4">
                                    <h5
                                        class="text-[11px] font-extrabold text-gray-500 uppercase tracking-wider border-b border-gray-200 dark:border-gray-700 pb-2 flex items-center gap-2">
                                        <i class="fas fa-leaf text-gray-400"></i> Annapurna
                                        Yojana
                                    </h5>
                                    <div
                                        class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-100 dark:border-gray-700 shadow-sm hover:shadow-md transition-all group">
                                        <span
                                            class="text-gray-400 block mb-1 text-[10px] font-bold uppercase tracking-wider group-hover:text-violet-500 transition-colors">Are
                                            you applying for Annapurna Yojana?</span>
                                        <span class="inline-flex items-center gap-1.5 font-extrabold text-sm">
                                            @if ($m->applying_for_annapurna_bhandar ?? false)
                                                <span
                                                    class="w-2.5 h-2.5 bg-emerald-500 rounded-full shadow-sm shadow-emerald-500/50"></span>
                                                <span class="text-emerald-700 dark:text-emerald-500">Yes</span>
                                            @else
                                                <span class="w-2.5 h-2.5 bg-gray-300 rounded-full"></span>
                                                <span class="text-gray-600 dark:text-gray-400">No</span>
                                            @endif
                                        </span>
                                    </div>
                                </div>
                            </div>

                            {{-- H. Uploaded Documents --}}
                            <div x-show="activeMemberTab['{{ $m->memberIdKey }}'] === 'documents'"
                                class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 text-xs">
                                @if (empty($m->documents))
                                    <div
                                        class="col-span-full py-8 flex flex-col items-center justify-center text-gray-400 bg-gray-50 dark:bg-gray-800 rounded-xl border border-dashed border-gray-200 dark:border-gray-700">
                                        <i class="fas fa-folder-open text-3xl mb-2"></i>
                                        <span class="font-medium">No documents uploaded for this member.</span>
                                    </div>
                                @else
                                    @foreach ($m->documents as $doc)
                                        <div
                                            class="bg-white dark:bg-gray-800 p-4 rounded-xl border border-gray-100 dark:border-gray-700 shadow-sm hover:shadow-md transition-all flex flex-col justify-between space-y-3 group">
                                            <h5
                                                class="text-[10px] font-bold text-gray-500 uppercase tracking-wide border-b border-gray-100 dark:border-gray-700 pb-2 flex items-center group-hover:text-violet-500 transition-colors">
                                                <i class="fas fa-file-alt mr-2 text-gray-400 group-hover:text-violet-400"></i>
                                                {{ $doc['name'] }}
                                            </h5>
                                            <div class="flex items-center justify-between mt-2 pt-1">
                                                <span
                                                    class="text-[10px] text-emerald-600 dark:text-emerald-500 font-extrabold uppercase tracking-wider bg-emerald-50 dark:bg-emerald-900/30 px-2 py-0.5 rounded-md flex items-center gap-1">
                                                    <i class="fas fa-check-circle"></i> Uploaded
                                                </span>
                                                <div class="flex items-center gap-3">
                                                    <button type="button" @click.prevent="openDocViewer('{{ $doc['view_url'] }}')"
                                                        class="text-indigo-600 dark:text-indigo-400 text-xs font-bold hover:text-indigo-800 dark:hover:text-indigo-300 transition-colors flex items-center gap-1">
                                                        <i class="fas fa-eye"></i> View
                                                    </button>
                                                    <a href="{{ $doc['view_url'] }}" download
                                                        class="text-gray-500 hover:text-gray-700 dark:hover:text-gray-300 text-xs font-bold transition-colors flex items-center gap-1">
                                                        <i class="fas fa-download"></i> DL
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                @endif
                            </div>

                        </div>
                @endforeach
                </div>


                {{-- Document Viewer Modal --}}
                <div x-show="viewDocModal" style="display: none;"
                    class="fixed inset-0 z-[100] flex items-center justify-center bg-black/80 backdrop-blur-sm p-4">
                    <div
                        class="relative w-full max-w-5xl bg-white dark:bg-gray-800 rounded-2xl shadow-2xl overflow-hidden flex flex-col h-[90vh]">
                        <div
                            class="flex items-center justify-between px-6 py-4 border-b border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-900">
                            <h3 class="text-lg font-bold text-gray-800 dark:text-white flex items-center gap-2">
                                <i class="fas fa-file-alt text-indigo-500"></i> Document Viewer
                            </h3>
                            <button type="button" @click="closeDocViewer"
                                class="p-2 text-gray-400 hover:text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-900/30 rounded-full transition-colors">
                                <i class="fas fa-times text-xl"></i>
                            </button>
                        </div>
                        <div
                            class="flex-1 p-6 overflow-auto bg-gray-100 dark:bg-gray-900 flex items-center justify-center relative">
                            <div x-show="isLoadingDoc"
                                class="absolute inset-0 flex flex-col items-center justify-center bg-white/50 dark:bg-gray-800/50 backdrop-blur-sm z-10">
                                <i class="fas fa-circle-notch fa-spin text-4xl text-indigo-500 mb-3"></i>
                                <p class="text-sm font-bold text-gray-600 dark:text-gray-300">Loading Document...</p>
                            </div>
                            <template x-if="docUrlToView">
                                <div class="w-full h-full flex items-center justify-center">
                                    <template x-if="docTypeToView.includes('pdf')">
                                        <iframe :src="docUrlToView"
                                            class="w-full h-full rounded-xl shadow-sm border border-gray-200 dark:border-gray-700"></iframe>
                                    </template>
                                    <template x-if="docTypeToView.includes('image')">
                                        <img :src="docUrlToView"
                                            class="max-w-full max-h-full object-contain rounded-xl shadow-sm"
                                            alt="Document">
                                    </template>
                                    <template x-if="!docTypeToView.includes('pdf') && !docTypeToView.includes('image')">
                                        <div
                                            class="text-center bg-white dark:bg-gray-800 p-8 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700">
                                            <i class="fas fa-file-download text-6xl text-indigo-300 mb-4"></i>
                                            <p class="text-gray-600 dark:text-gray-300 font-medium">This file type cannot be
                                                previewed.</p>
                                            <a :href="docUrlToView" download
                                                class="mt-4 inline-block px-6 py-2 bg-indigo-600 text-white font-bold rounded-lg hover:bg-indigo-700 transition">Download
                                                File</a>
                                        </div>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
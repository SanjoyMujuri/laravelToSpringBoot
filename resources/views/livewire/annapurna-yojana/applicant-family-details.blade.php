<div class="w-full space-y-6 pb-12" x-data="(function(){
    // pdfDoc and pdfBuffer are kept OUTSIDE Alpine reactive state intentionally.
    // PDF.js v6+ uses ES private class fields internally. Alpine wraps x-data in a
    // JavaScript Proxy for reactivity, and private fields cannot be read through a
    // Proxy — causing 'TypeError: Cannot read from private field'. Storing them in
    // a plain closure object bypasses this issue entirely.
    const _pdfState = { doc: null, buffer: null };
    return {
    activeMemberTab: {},
    aadhaarVisible: {},
    showAcceptModal: false,
    showHeldUpFamilyModal: false,
    showRejectFamilyModal: false,
    showRevertFamilyModal: false,
    showRecommendEnquiryModal: false,
    showMemberActionModal: false,
    actionMemberId: '',
    actionMemberName: '',
    actionMemberSerial: '',
    actionLgdDistrictCode: '',
    actionRole: '',
    actionOpType: '',
    actionUrl: '',
    reject_revert_cause_id: '',
    remarksRequired: false,
    remarks: '',
    notInASDDChecked: false,
    appealTribunalValue: '',
    revertFamilyCause: '',
    rejectFamilyCause: '',
    memberDecisions: {},
    eligibleMembers: {{ json_encode($eligibleMembersMap) }},
    eligibleMemberIds: {{ json_encode(array_keys($eligibleMembersMap)) }},
    showConfirmVerificationModal: false,
    showWarningToast: false,
    viewDocModal: false,
    docUrlToView: '',
    docTypeToView: '',
    isLoadingDoc: false,
    pdfCurrentPage: 1,
    pdfTotalPages: 0,
    openDocViewer(url) {
        this.isLoadingDoc = true;
        this.viewDocModal = true;
        this.docTypeToView = '';
        _pdfState.doc = null;
        _pdfState.buffer = null;
        this.pdfCurrentPage = 1;
        this.pdfTotalPages = 0;
        if (this.docUrlToView) {
            URL.revokeObjectURL(this.docUrlToView);
            this.docUrlToView = '';
        }

        fetch(url)
            .then(res => {
                const contentType = res.headers.get('Content-Type') || '';
                this.docTypeToView = contentType.toLowerCase();
                return res.arrayBuffer();
            })
            .then(buffer => {
                if (this.docTypeToView.includes('pdf') || url.toLowerCase().includes('.pdf')) {
                    this.docTypeToView = 'application/pdf';
                    _pdfState.buffer = buffer;
                    this.isLoadingDoc = false;
                    this.$nextTick(() => this.renderPdf(buffer));
                } else {
                    const blob = new Blob([buffer]);
                    this.docUrlToView = URL.createObjectURL(blob);
                    this.isLoadingDoc = false;
                }
            })
            .catch(err => {
                console.error('Error fetching document:', err);
                alert('Failed to load document.');
                this.closeDocViewer();
            });
    },
    renderPdf(buffer) {
        if (typeof pdfjsLib === 'undefined') {
            alert('PDF viewer library not loaded. Please refresh the page.');
            return;
        }
        // workerSrc is already set globally in resources/js/app.js via npm pdfjs-dist
        // NOTE: pdf (PDFDocumentProxy) is stored in _pdfState.doc — NOT in Alpine reactive
        // data — because PDF.js v6+ uses ES private class fields which cannot be accessed
        // through an Alpine/JavaScript Proxy (causes 'Cannot read from private field').
        const self = this;
        pdfjsLib.getDocument({ data: buffer }).promise.then(function(pdf) {
            _pdfState.doc = pdf;
            self.pdfTotalPages = pdf.numPages;
            self.renderPage(1);
        }).catch(function(err) {
            console.error('PDF.js error:', err);
            alert('Failed to render PDF.');
            self.closeDocViewer();
        });
    },
    renderPage(pageNum) {
        if (!_pdfState.doc) return;
        if (pageNum < 1 || pageNum > this.pdfTotalPages) return;
        const self = this;
        _pdfState.doc.getPage(pageNum).then(function(page) {
            const canvas = document.getElementById('pdfjs-canvas');
            if (!canvas) return;
            const ctx = canvas.getContext('2d');
            const viewport = page.getViewport({ scale: 1.5 });
            canvas.width = viewport.width;
            canvas.height = viewport.height;
            page.render({ canvasContext: ctx, viewport: viewport }).promise.then(function() {
                self.pdfCurrentPage = pageNum;
            });
        });
    },
    closeDocViewer() {
        this.viewDocModal = false;
        _pdfState.doc = null;
        _pdfState.buffer = null;
        this.pdfCurrentPage = 1;
        this.pdfTotalPages = 0;
        if (this.docUrlToView) {
            URL.revokeObjectURL(this.docUrlToView);
            this.docUrlToView = '';
        }
    },

    openMemberActionModal(id, name, serial, distCode, role) {
        this.actionMemberId = id;
        this.actionMemberName = name;
        this.actionMemberSerial = serial;
        this.actionLgdDistrictCode = distCode;
        this.actionRole = role;

        if (role === 'verifier') {
            if (this.memberDecisions[id]) {
                this.actionOpType = this.memberDecisions[id].op_type;
                this.remarks = this.memberDecisions[id].remarks || '';
                this.reject_revert_cause_id = this.memberDecisions[id].reject_revert_cause_id || '';
            } else {
                this.actionOpType = '';
                this.remarks = '';
                this.reject_revert_cause_id = '';
            }
        } else {
            this.actionOpType = '';
            this.remarks = '';
            this.reject_revert_cause_id = '';
        }

        this.notInASDDChecked = false;
        this.appealTribunalValue = '';
        this.onActionChanged(this.actionOpType);
        this.showMemberActionModal = true;
    },

    saveMemberDecision() {
        this.memberDecisions[this.actionMemberId] = {
            op_type: this.actionOpType,
            reject_revert_cause_id: this.reject_revert_cause_id,
            remarks: this.remarks,
            not_in_asdd: this.notInASDDChecked ? '1' : '',
            appeal_tribunal: this.appealTribunalValue,
        };
        this.memberDecisions = { ...this.memberDecisions };
        this.showMemberActionModal = false;
    },

    tryConfirmVerification() {
        let eligibleCount = this.eligibleMemberIds.length;
        let decisionsCount = Object.keys(this.memberDecisions).length;
        if (decisionsCount < eligibleCount) {
            this.showWarningToast = true;
            setTimeout(() => { this.showWarningToast = false; }, 5000);
        } else {
            this.showConfirmVerificationModal = true;
        }
    },

    hasRevert() {
        return Object.values(this.memberDecisions).some(d => d.op_type === 'Revert');
    },

    hasMixedRevert() {
        let decisions = Object.values(this.memberDecisions);
        let hasRevert = decisions.some(d => d.op_type === 'Revert');
        let hasOther = decisions.some(d => d.op_type === 'Verify' || d.op_type === 'Reject');
        return this.eligibleMemberIds.length > 1 && hasRevert && hasOther;
    },

    onActionChanged(val) {
        this.actionOpType = val;
        this.reject_revert_cause_id = '';
        this.remarks = '';
        this.notInASDDChecked = false;
        this.appealTribunalValue = '';
        if (this.actionRole === 'verifier') {
            if (val === 'Verify') {
                this.actionUrl = '{{ route('annapurna-yojana.verify') }}';
                this.remarksRequired = false;
            } else if (val === 'Revert') {
                this.actionUrl = '{{ route('annapurna-yojana.revert') }}';
                this.remarksRequired = true;
            } else if (val === 'Reject') {
                this.actionUrl = '{{ route('annapurna-yojana.reject') }}';
                this.remarksRequired = true;
            } else {
                this.actionUrl = '';
            }
        } else if (this.actionRole === 'approver') {
            if (val === 'Approve') {
                this.actionUrl = '{{ route('annapurna-yojana.approve') }}';
                this.remarksRequired = false;
            } else if (val === 'HeldUp') {
                this.actionUrl = '{{ route('annapurna-yojana.heldup') }}';
                this.remarksRequired = true;
            } else if (val === 'Revert') {
                this.actionUrl = '{{ route('annapurna-yojana.revert') }}';
                this.remarksRequired = true;
            } else if (val === 'Reject') {
                this.actionUrl = '{{ route('annapurna-yojana.reject') }}';
                this.remarksRequired = true;
            } else {
                this.actionUrl = '';
            }
        }
    }
}; })()">
    {{-- Toast messages --}}
    @if (session()->has('success'))
        <div
            class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-2xl shadow-sm flex items-center gap-3 animate-pulse">
            <i class="fas fa-check-circle text-emerald-500 text-lg"></i>
            <span class="text-sm font-semibold">{{ session('success') }}</span>
        </div>
    @endif

    @if (session()->has('error'))
        <div
            class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-2xl shadow-sm flex items-center gap-3">
            <i class="fas fa-exclamation-circle text-rose-500 text-lg"></i>
            <span class="text-sm font-semibold">{{ session('error') }}</span>
        </div>
    @endif

    {{-- Dynamic warning toast --}}
    <div x-show="showWarningToast" x-cloak x-transition
        class="fixed top-4 right-4 z-50 max-w-md bg-amber-50 border border-amber-200 text-amber-800 px-4 py-3 rounded-2xl shadow-xl flex items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <i class="fas fa-exclamation-circle text-amber-500 text-lg"></i>
            <span class="text-sm font-semibold">Take Action on all eligible members to Complete verification
                Process</span>
        </div>
        <button type="button" @click="showWarningToast = false"
            class="text-amber-500 hover:text-amber-700 font-bold ml-2">
            <i class="fas fa-times"></i>
        </button>
    </div>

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
                        Process Application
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
            <a href="{{ $isApprover ? route('annapurna-yojana-approval') : route('annapurna-yojana-verification') }}"
                class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 text-xs font-bold text-gray-700 bg-white border border-gray-200 rounded-lg hover:bg-gray-50 hover:text-gray-900 transition-all shadow-sm focus:ring-2 focus:ring-offset-2 focus:ring-gray-200">
                <i class="fas fa-arrow-left"></i>
                Back to List
            </a>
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
                <span class="font-bold text-gray-800 dark:text-gray-200 truncate">{{ $family->address ?? '—' }}</span>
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
    </div>

    {{-- ── DRAFT EDIT BANNER – Family-level changes ── --}}
    @if(!empty($draftComparison['found']) && ($showEditChanges ?? false))
        @php
            $dcOld = $draftComparison['old_data'] ?? [];
            $dcNew = $draftComparison['new_data'] ?? [];
            $dcMeta = $draftComparison['draft_meta'];

            // Fields to compare at the family level
            $familyDiffFields = [
                'address' => 'Address',
                'areaType' => 'Area Type',
                'noOfLiterateAdults' => 'No. of Literate Adults',
                'noOfIlliterateAdults' => 'No. of Illiterate Adults',
                'totalFamilyMembers' => 'Total Family Members',
                'totalAnnualFamilyIncome' => 'Total Annual Family Income',
                'liftingMonthlyRation' => 'Lifting Monthly Ration',
                'rationCardHouseholdId' => 'Ration Card Household ID',
                'hasDigitalRationCard' => 'Has Digital Ration Card',
            ];

            $familyChanges = [];
            foreach ($familyDiffFields as $key => $label) {
                $oldVal = $dcOld[$key] ?? null;
                $newVal = $dcNew[$key] ?? null;
                // Normalize booleans for comparison
                $oldNorm = is_bool($oldVal) ? ($oldVal ? 'Yes' : 'No') : $oldVal;
                $newNorm = is_bool($newVal) ? ($newVal ? 'Yes' : 'No') : $newVal;
                if ((string) $oldNorm !== (string) $newNorm) {
                    $familyChanges[] = [
                        'label' => $label,
                        'old' => $oldNorm ?? '—',
                        'new' => $newNorm ?? '—',
                    ];
                }
            }
        @endphp
        <div class="bg-amber-50 border border-amber-200 rounded-xl overflow-hidden shadow-sm"
            x-data="{ showDraftChanges: true }">
            {{-- Header --}}
            <div class="flex items-center justify-between px-4 py-3 bg-amber-100 border-b border-amber-200">
                <div class="flex items-center gap-2">
                    <i class="fas fa-edit text-amber-600"></i>
                    <span class="text-xs font-extrabold text-amber-800 uppercase tracking-wider">Application Edit
                        Detected</span>
                    <span class="text-[10px] font-semibold text-amber-600 bg-amber-200 px-2 py-0.5 rounded-full">
                        Edited by: {{ $dcMeta->editor_username ?? $dcMeta->created_by ?? 'N/A' }}
                        {{ !empty($dcMeta->editor_designation) ? '(' . $dcMeta->editor_designation . ')' : '' }}
                        &mdash;
                        {{ $dcMeta->created_at ? \Carbon\Carbon::parse($dcMeta->created_at)->format('d M Y, h:i A') : '' }}
                    </span>
                </div>
                <button type="button" @click="showDraftChanges = !showDraftChanges"
                    class="text-amber-600 hover:text-amber-800 text-xs font-bold transition">
                    <span x-text="showDraftChanges ? 'Hide' : 'Show Changes'"></span>
                    <i :class="showDraftChanges ? 'fas fa-chevron-up ml-1' : 'fas fa-chevron-down ml-1'"></i>
                </button>
            </div>

            {{-- Remarks --}}
            @if(!empty($dcMeta->remarks))
                <div class="px-4 py-2 bg-amber-50 border-b border-amber-200 text-xs text-amber-800">
                    <i class="fas fa-comment-alt mr-1"></i>
                    <span class="font-semibold">Remarks:</span> {{ $dcMeta->remarks }}
                </div>
            @endif

            {{-- Family-level diff table --}}
            <div x-show="showDraftChanges" x-collapse>
                @if(count($familyChanges) > 0)
                    <div class="px-4 py-3">
                        <p class="text-[10px] font-bold text-amber-700 uppercase tracking-wider mb-2 flex items-center gap-1">
                            <i class="fas fa-home"></i> Family-Level Changes
                        </p>
                        <table class="w-full text-xs border-collapse">
                            <thead>
                                <tr class="text-[10px] uppercase tracking-wider text-gray-500">
                                    <th class="text-left py-1.5 px-2 font-bold w-1/4">Field</th>
                                    <th class="text-left py-1.5 px-2 font-bold w-[37.5%] text-red-700"><i
                                            class="fas fa-arrow-left mr-1"></i>Before (Old)</th>
                                    <th class="text-left py-1.5 px-2 font-bold w-[37.5%] text-emerald-700"><i
                                            class="fas fa-arrow-right mr-1"></i>After (New)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-amber-100">
                                @foreach($familyChanges as $change)
                                    <tr class="hover:bg-amber-50/80">
                                        <td class="py-1.5 px-2 font-semibold text-gray-700">{{ $change['label'] }}</td>
                                        <td class="py-1.5 px-2">
                                            <span
                                                class="inline-block bg-red-50 text-red-700 border border-red-200 px-2 py-0.5 rounded font-mono">{{ $change['old'] }}</span>
                                        </td>
                                        <td class="py-1.5 px-2">
                                            <span
                                                class="inline-block bg-emerald-50 text-emerald-700 border border-emerald-200 px-2 py-0.5 rounded font-mono font-bold">{{ $change['new'] }}</span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="px-4 py-3 text-xs text-amber-700 italic">No family-level field changes detected.</div>
                @endif

                {{-- Quick member change summary --}}
                @php
                    $oldMembers = collect($dcOld['members'] ?? []);
                    $newMembers = collect($dcNew['members'] ?? []);
                    $memberChangeSummary = [];
                    foreach ($newMembers as $nm) {
                        $om = $oldMembers->firstWhere('memberId', $nm['memberId'] ?? null);
                        if (!$om)
                            continue;
                        $changedCount = 0;
                        foreach ($nm as $k => $nv) {
                            if (in_array($k, ['otherSpecificIds', 'govtSchemeBenefits', 'natureOfEmployment']))
                                continue;
                            $ov = $om[$k] ?? null;
                            $ovN = is_bool($ov) ? ($ov ? 'Yes' : 'No') : (string) ($ov ?? '');
                            $nvN = is_bool($nv) ? ($nv ? 'Yes' : 'No') : (string) ($nv ?? '');
                            if ($ovN !== $nvN)
                                $changedCount++;
                        }

                        $hasOtherIdsDiff = json_encode($om['otherSpecificIds'] ?? []) !== json_encode($nm['otherSpecificIds'] ?? []);
                        $hasGovtSchemesDiff = json_encode($om['govtSchemeBenefits'] ?? []) !== json_encode($nm['govtSchemeBenefits'] ?? []);
                        $hasEmploymentDiff = json_encode($om['natureOfEmployment'] ?? []) !== json_encode($nm['natureOfEmployment'] ?? []);

                        if ($hasOtherIdsDiff)
                            $changedCount++;
                        if ($hasGovtSchemesDiff)
                            $changedCount++;
                        if ($hasEmploymentDiff)
                            $changedCount++;

                        if ($changedCount > 0) {
                            $memberChangeSummary[$nm['memberId']] = $changedCount;
                        }
                    }
                @endphp
                @if(count($memberChangeSummary) > 0)
                    <div class="px-4 pb-3">
                        <p class="text-[10px] font-bold text-amber-700 uppercase tracking-wider mb-2 flex items-center gap-1">
                            <i class="fas fa-users"></i> Member-Level Changes
                        </p>
                        <div class="flex flex-wrap gap-2">
                            @foreach($memberChangeSummary as $mId => $cnt)
                                @php
                                    $mName = $newMembers->firstWhere('memberId', $mId)['memberName'] ?? ('Member #' . $mId);
                                @endphp
                                <span
                                    class="text-[10px] px-2 py-1 bg-orange-100 text-orange-800 border border-orange-200 rounded-full font-semibold">
                                    {{ $mName }}: {{ $cnt }} field(s) changed
                                </span>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>
    @endif


    {{-- Family demographics & Income details --}}
    @php
        $familyDemoBg = $isApprover
            ? 'linear-gradient(135deg, #022c22 0%, #064e3b 50%, #0f766e 100%)'
            : 'linear-gradient(135deg, #1e1b4b 0%, #2e1065 50%, #4c1d95 100%)';
        $familyDemoBgStyle = 'background: ' . $familyDemoBg . '; border: 1px solid rgba(255,255,255,0.08);';
    @endphp
    <div class="rounded-xl py-2 px-3 text-white flex flex-row items-center justify-between gap-1 shadow-sm overflow-hidden whitespace-nowrap"
        style="{!! $familyDemoBgStyle !!}">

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
                    class="p-5 flex flex-wrap items-center justify-start gap-8 bg-gray-50/50 dark:bg-gray-900/10 border-b border-gray-50 dark:border-gray-700/50">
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
                                    <template x-if="memberDecisions['{{ $m->id }}']">
                                        <span
                                            class="px-2 py-0.5 text-[9px] font-extrabold uppercase rounded border animate-pulse"
                                            :class="memberDecisions['{{ $m->id }}'].op_type === 'Verify' ?
                                                                                                        'bg-blue-50 text-blue-700 border-blue-200' :
                                                                                                        (memberDecisions['{{ $m->id }}'].op_type === 'Revert' ?
                                                                                                            'bg-orange-50 text-orange-700 border-orange-200' :
                                                                                                            'bg-red-50 text-red-700 border-red-200')">
                                            <span
                                                x-text="memberDecisions['{{ $m->id }}'].op_type === 'Verify' ? 'To be Verified' :
                                                                                                              (memberDecisions['{{ $m->id }}'].op_type === 'Revert' ? 'To be Reverted' : 'To be Rejected')"></span>
                                            (Draft)
                                        </span>
                                    </template>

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
                                        <span x-show="!aadhaarVisible['{{ $m->memberIdKey }}']"><i class="fas fa-eye"></i>
                                            Show</span>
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

                    <div class="flex items-center gap-4 text-xs font-semibold">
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
                    </div>

                    {{-- Verifier: Process Member Action (only if family accepted & member eligible & pending) --}}
                    @if ($m->canVerifierProcessMember)
                        <div
                            class="w-full border-t border-gray-100 dark:border-gray-700/50 pt-3 mt-2 flex items-center justify-between">
                            <div class="text-xs text-gray-500">
                                <span class="font-bold text-violet-600 uppercase flex items-center gap-1">
                                    <i class="fas fa-user-shield"></i>
                                    <span
                                        x-text="memberDecisions['{{ $m->id }}'] ? 'Action Chosen: ' + memberDecisions['{{ $m->id }}'].op_type : 'Action Required'"></span>
                                </span>
                                <span
                                    x-text="memberDecisions['{{ $m->id }}'] ? 'Remarks: ' + (memberDecisions['{{ $m->id }}'].remarks || 'None') : 'This eligible member is pending verification.'"></span>
                            </div>
                            <button type="button"
                                @click="openMemberActionModal('{{ $m->id }}', '{{ addslashes($m->member_name) }}', '{{ $m->family_serial }}', '{{ $m->lgd_district_code ?? $family->lgd_district_code }}', 'verifier')"
                                class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-white bg-gradient-to-r from-violet-500 to-indigo-600 rounded-xl hover:from-violet-600 hover:to-indigo-700 shadow-md shadow-violet-500/10 transition">
                                <i class="fas fa-cog"></i>
                                <span x-text="memberDecisions['{{ $m->id }}'] ? 'Edit Action' : 'Process Action'"></span>
                            </button>
                        </div>
                    @endif

                    {{-- Approver: Process Member Action (only if member verified & eligible) --}}
                    @if ($m->canApproverProcessMember)
                        <div
                            class="w-full border-t border-gray-100 dark:border-gray-700/50 pt-3 mt-2 flex items-center justify-between">
                            <div class="text-xs text-gray-500">
                                <span class="font-bold text-emerald-600 uppercase flex items-center gap-1">
                                    <i class="fas fa-stamp"></i> Action Required
                                </span>
                                This verified member is pending approval.
                            </div>
                            <button type="button"
                                @click="openMemberActionModal('{{ $m->id }}', '{{ addslashes($m->member_name) }}', '{{ $m->family_serial }}', '{{ $m->lgd_district_code ?? $family->lgd_district_code }}', 'approver')"
                                class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-white bg-gradient-to-r from-emerald-500 to-teal-600 rounded-xl hover:from-emerald-600 hover:to-teal-700 shadow-md shadow-emerald-500/10 transition">
                                <i class="fas fa-cog"></i> Process Action
                            </button>
                        </div>
                    @endif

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
                        // Add Data Changes tab only when a draft edit record exists for this application and member has changes
                        if (!empty($draftComparison['found']) && ($showEditChanges ?? false) && isset($memberChangeSummary[$m->id])) {
                            $memberTabs['data_changes'] = 'Data Changes';
                        }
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
                                            <span x-text="aadhaarVisible['{{ $m->memberIdKey }}'] ? 'Hide' : 'Show'"></span>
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
                                    @if ($m->has_digital_ration_card ?? false || !empty($m->digital_ration_card_no) || !empty($m->digital_ration_card_type))
                                        <i class="fas fa-check-circle text-emerald-500"></i> <span
                                            class="text-gray-800 dark:text-gray-200">Yes</span>
                                    @else
                                        <i class="fas fa-times-circle text-gray-300"></i> <span
                                            class="text-gray-600 dark:text-gray-400">No</span>
                                    @endif
                                </span>
                            </div>

                            {{-- Digital Ration Card No (text field) --}}
                            <div
                                class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-100 dark:border-gray-700 shadow-sm hover:shadow-md transition-all group">
                                <span
                                    class="text-gray-400 block mb-1 text-[10px] font-bold uppercase tracking-wider group-hover:text-violet-500 transition-colors">Digital
                                    Ration Card No</span>
                                <span class="font-extrabold text-gray-800 dark:text-gray-200 block text-sm">
                                    {{ !empty($m->digital_ration_card_no) ? $m->digital_ration_card_no : '—' }}
                                </span>
                            </div>

                            {{-- Digital Ration Card Type (text field) --}}
                            <div
                                class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-100 dark:border-gray-700 shadow-sm hover:shadow-md transition-all group">
                                <span
                                    class="text-gray-400 block mb-1 text-[10px] font-bold uppercase tracking-wider group-hover:text-violet-500 transition-colors">Digital
                                    Ration Card Type</span>
                                <span class="font-extrabold text-gray-800 dark:text-gray-200 block text-sm">
                                    {{ !empty($m->digital_ration_card_type) ? $m->digital_ration_card_type : '—' }}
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
                                            <span class="text-gray-400 block text-[10px] font-bold uppercase tracking-wider">Cert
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
                                        <span class="text-gray-400 block text-[10px] font-bold uppercase tracking-wider">Case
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
                                    <span class="font-bold text-gray-500 block text-xs">No other certificates provided</span>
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

                    {{-- DATA CHANGES TAB --}}
                    @if(!empty($draftComparison['found']) && ($showEditChanges ?? false) && isset($memberChangeSummary[$m->id]))
                        <div x-show="activeMemberTab['{{ $m->memberIdKey }}'] === 'data_changes'" x-cloak
                            class="space-y-4 text-xs">
                            @php
                                $dcOldMembers = collect($draftComparison['old_data']['members'] ?? []);
                                $dcNewMembers = collect($draftComparison['new_data']['members'] ?? []);

                                // Match by memberId (UUID from families table)
                                $oldMember = $dcOldMembers->firstWhere('memberId', $m->id);
                                $newMember = $dcNewMembers->firstWhere('memberId', $m->id);

                                // Human-readable labels for member fields
                                $memberFieldLabels = [
                                    'memberName' => 'Member Name',
                                    'gender' => 'Gender',
                                    'dateOfBirth' => 'Date of Birth',
                                    'aadhaarNo' => 'Aadhaar No',
                                    'nameAsInAadhar' => 'Name as in Aadhaar',
                                    'genderAsInAadhar' => 'Gender as in Aadhaar',
                                    'dobAsInAadhar' => 'DOB as in Aadhaar',
                                    'mobileNo' => 'Mobile No',
                                    'epicNo' => 'EPIC (Voter ID) No',
                                    'panNo' => 'PAN No',
                                    'panName' => 'PAN Name',
                                    'bankName' => 'Bank Name',
                                    'bankAccountNo' => 'Bank Account No',
                                    'ifscCode' => 'IFSC Code',
                                    'relationWithHeadOfFamily' => 'Relation with HoF',
                                    'socialCategory' => 'Social Category',
                                    'religion' => 'Religion',
                                    'literacyStatus' => 'Literacy Status',
                                    'highestEducationalQualifications' => 'Highest Education',
                                    'isDisabled' => 'Is Disabled',
                                    'disabilityPercentage' => 'Disability %',
                                    'disabilityIdNo' => 'Disability Cert No',
                                    'hasPanCard' => 'Has PAN Card',
                                    'isHoF' => 'Is HoF',
                                    'isChild' => 'Is Child',
                                    'ownsLand' => 'Owns Land',
                                    'landholdingSizeDecimals' => 'Landholding (Decimals)',
                                    'hasFourWheeler' => 'Has 4-Wheeler',
                                    'vehicleCount' => 'Vehicle Count',
                                    'vehicleModel' => 'Vehicle Model',
                                    'vehicleRegistrationNo' => 'Vehicle Reg. No',
                                    'paysIncomeOrProfessionalTax' => 'Pays Income/Prof. Tax',
                                    'professionalTaxProfession' => 'Professional Tax Profession',
                                    'isRegisteredGst' => 'Is Registered GST',
                                    'gstin' => 'GSTIN',
                                    'hasThreePuccaRooms' => 'Has 3 Pucca Rooms',
                                    'holdsConstitutionalPost' => 'Holds Constitutional Post',
                                    'constitutionalPostMemberNo' => 'Constitutional Post Member No',
                                    'isGovtPensioner' => 'Is Govt Pensioner',
                                    'govtPensionerMemberNo' => 'Govt Pensioner Member No',
                                    'hasHealthInsurance' => 'Has Health Insurance',
                                    'healthInsuranceType' => 'Health Insurance Type',
                                    'healthInsuranceSumAssured' => 'Health Insurance Sum Assured',
                                    'healthInsuranceAnnualPremium' => 'Health Insurance Premium (Annual)',
                                    'healthInsuranceUrn' => 'Health Insurance URN',
                                    'digitalRationCardNo' => 'Digital Ration Card No',
                                    'digitalRationCardType' => 'Digital Ration Card Type',
                                    'applyingForAnnapurnaBhandar' => 'Applying for Annapurna Bhandar',
                                    'assemblyConstituencyNo' => 'Assembly Constituency No',
                                    'partNo' => 'Part No',
                                    'schoolName' => 'School Name',
                                    'schoolType' => 'School Type',
                                    'schoolGrade' => 'School Grade',
                                    'vaccinationStatus' => 'Vaccination Status',
                                    'vaccinationCardId' => 'Vaccination Card ID',
                                    'vaccinationSkipReasonOrDate' => 'Vaccination Skip Reason/Date',
                                    'caaApplicationNo' => 'CAA Application No',
                                    'caaCertificateNo' => 'CAA Certificate No',
                                    'caaApplicationStatus' => 'CAA Application Status',
                                    'sir2026TribunalStatus' => 'SIR 2026 Tribunal Status',
                                    'sir2026CaseDetails' => 'SIR 2026 Case Details',
                                ];

                                // Scalar diffs
                                $memberFieldDiffs = [];
                                if ($oldMember && $newMember) {
                                    foreach ($memberFieldLabels as $key => $label) {
                                        $ov = $oldMember[$key] ?? null;
                                        $nv = $newMember[$key] ?? null;
                                        $ovN = is_bool($ov) ? ($ov ? 'Yes' : 'No') : (string) ($ov ?? '');
                                        $nvN = is_bool($nv) ? ($nv ? 'Yes' : 'No') : (string) ($nv ?? '');
                                        if ($ovN !== $nvN) {
                                            $memberFieldDiffs[] = ['label' => $label, 'old' => $ovN ?: '—', 'new' => $nvN ?: '—'];
                                        }
                                    }
                                }

                                // Other Specific IDs diff
                                $oldOtherIds = $oldMember['otherSpecificIds'] ?? [];
                                $newOtherIds = $newMember['otherSpecificIds'] ?? [];
                                $otherIdChanged = json_encode($oldOtherIds) !== json_encode($newOtherIds);

                                // Govt Scheme Benefits diff
                                $oldSchemes = $oldMember['govtSchemeBenefits'] ?? [];
                                $newSchemes = $newMember['govtSchemeBenefits'] ?? [];
                                $schemesChanged = json_encode($oldSchemes) !== json_encode($newSchemes);

                                // Nature of Employment diff
                                $oldEmp = $oldMember['natureOfEmployment'] ?? [];
                                $newEmp = $newMember['natureOfEmployment'] ?? [];
                                $empChanged = json_encode(sort($oldEmp)) !== json_encode(sort($newEmp));
                            @endphp

                            @if(!$oldMember || !$newMember)
                                <div
                                    class="flex items-center gap-2 p-4 bg-gray-50 rounded-xl border border-gray-200 text-gray-500 italic">
                                    <i class="fas fa-info-circle text-gray-400"></i>
                                    No draft data found for this member in the edit record.
                                </div>
                            @elseif(count($memberFieldDiffs) === 0 && !$otherIdChanged && !$schemesChanged && !$empChanged)
                                <div
                                    class="flex items-center gap-2 p-4 bg-emerald-50 rounded-xl border border-emerald-200 text-emerald-700">
                                    <i class="fas fa-check-circle"></i>
                                    <span class="font-semibold">No changes detected for this member.</span>
                                </div>
                            @else
                                {{-- Header summary --}}
                                <div class="flex items-center gap-2 p-3 bg-amber-50 border border-amber-200 rounded-xl">
                                    <i class="fas fa-exchange-alt text-amber-600"></i>
                                    <span class="font-extrabold text-amber-800 text-xs uppercase tracking-wider">Changes
                                        Detected</span>
                                    <span class="text-[10px] px-2 py-0.5 bg-amber-200 text-amber-900 rounded-full font-bold">
                                        {{ count($memberFieldDiffs) }} field(s)
                                        @if($otherIdChanged) + Other IDs @endif
                                        @if($schemesChanged) + Govt Schemes @endif
                                        @if($empChanged) + Employment @endif
                                    </span>
                                </div>

                                {{-- Scalar diff table --}}
                                @if(count($memberFieldDiffs) > 0)
                                    <div class="rounded-xl border border-gray-200 overflow-hidden">
                                        <table class="w-full text-xs">
                                            <thead class="bg-gray-100">
                                                <tr class="text-[10px] uppercase tracking-wider text-gray-500">
                                                    <th class="text-left py-2 px-3 font-bold">Field</th>
                                                    <th class="text-left py-2 px-3 font-bold text-red-700 w-[38%]">
                                                        <i class="fas fa-arrow-left mr-1"></i>Old Value
                                                    </th>
                                                    <th class="text-left py-2 px-3 font-bold text-emerald-700 w-[38%]">
                                                        <i class="fas fa-arrow-right mr-1"></i>New Value
                                                    </th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-gray-100">
                                                @foreach($memberFieldDiffs as $diff)
                                                    <tr class="hover:bg-amber-50/50 transition">
                                                        <td class="py-2 px-3 font-semibold text-gray-700 whitespace-nowrap">
                                                            {{ $diff['label'] }}
                                                        </td>
                                                        <td class="py-2 px-3">
                                                            <span
                                                                class="inline-block bg-red-50 text-red-700 border border-red-200 px-2 py-0.5 rounded font-mono break-all">
                                                                {{ $diff['old'] }}
                                                            </span>
                                                        </td>
                                                        <td class="py-2 px-3">
                                                            <span
                                                                class="inline-block bg-emerald-50 text-emerald-700 border border-emerald-200 px-2 py-0.5 rounded font-mono font-bold break-all">
                                                                {{ $diff['new'] }}
                                                            </span>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @endif

                                {{-- Other Specific IDs --}}
                                @if($otherIdChanged)
                                    <div class="rounded-xl border border-blue-200 overflow-hidden">
                                        <div class="bg-blue-50 px-3 py-2 border-b border-blue-200">
                                            <span class="text-[10px] font-extrabold text-blue-700 uppercase tracking-wider"><i
                                                    class="fas fa-id-badge mr-1"></i>Other Specific IDs Changed</span>
                                        </div>
                                        <div class="grid grid-cols-2 gap-4 p-3">
                                            <div>
                                                <p class="text-[10px] font-bold text-red-600 uppercase mb-1"><i
                                                        class="fas fa-arrow-left mr-1"></i>Old</p>
                                                @forelse($oldOtherIds as $oid)
                                                    <div class="text-[11px] bg-red-50 border border-red-100 rounded px-2 py-1 mb-1">
                                                        <span class="font-bold">{{ $oid['idType'] ?? '' }}</span>: {{ $oid['idNo'] ?? '' }}
                                                        @if(!empty($oid['issueDate'])) <span
                                                        class="text-gray-500">({{ $oid['issueDate'] }})</span>@endif
                                                    </div>
                                                @empty
                                                    <span class="text-gray-400 italic">None</span>
                                                @endforelse
                                            </div>
                                            <div>
                                                <p class="text-[10px] font-bold text-emerald-600 uppercase mb-1"><i
                                                        class="fas fa-arrow-right mr-1"></i>New</p>
                                                @forelse($newOtherIds as $oid)
                                                    <div class="text-[11px] bg-emerald-50 border border-emerald-100 rounded px-2 py-1 mb-1">
                                                        <span class="font-bold">{{ $oid['idType'] ?? '' }}</span>: {{ $oid['idNo'] ?? '' }}
                                                        @if(!empty($oid['issueDate'])) <span
                                                        class="text-gray-500">({{ $oid['issueDate'] }})</span>@endif
                                                    </div>
                                                @empty
                                                    <span class="text-gray-400 italic">None</span>
                                                @endforelse
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                {{-- Govt Scheme Benefits --}}
                                @if($schemesChanged)
                                    <div class="rounded-xl border border-violet-200 overflow-hidden">
                                        <div class="bg-violet-50 px-3 py-2 border-b border-violet-200">
                                            <span class="text-[10px] font-extrabold text-violet-700 uppercase tracking-wider"><i
                                                    class="fas fa-hand-holding-usd mr-1"></i>Govt Scheme Benefits Changed</span>
                                        </div>
                                        <div class="grid grid-cols-2 gap-4 p-3">
                                            <div>
                                                <p class="text-[10px] font-bold text-red-600 uppercase mb-1">Old</p>
                                                @forelse($oldSchemes as $s)
                                                    <div class="text-[11px] bg-red-50 border border-red-100 rounded px-2 py-1 mb-1">
                                                        {{ $s['schemeName'] ?? '' }} &mdash; Opt Out:
                                                        {{ ($s['optOut'] ?? false) ? 'Yes' : 'No' }}
                                                    </div>
                                                @empty
                                                    <span class="text-gray-400 italic">None</span>
                                                @endforelse
                                            </div>
                                            <div>
                                                <p class="text-[10px] font-bold text-emerald-600 uppercase mb-1">New</p>
                                                @forelse($newSchemes as $s)
                                                    <div class="text-[11px] bg-emerald-50 border border-emerald-100 rounded px-2 py-1 mb-1">
                                                        {{ $s['schemeName'] ?? '' }} &mdash; Opt Out:
                                                        {{ ($s['optOut'] ?? false) ? 'Yes' : 'No' }}
                                                    </div>
                                                @empty
                                                    <span class="text-gray-400 italic">None</span>
                                                @endforelse
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                {{-- Nature of Employment --}}
                                @if($empChanged)
                                    <div class="rounded-xl border border-teal-200 overflow-hidden">
                                        <div class="bg-teal-50 px-3 py-2 border-b border-teal-200">
                                            <span class="text-[10px] font-extrabold text-teal-700 uppercase tracking-wider"><i
                                                    class="fas fa-briefcase mr-1"></i>Nature of Employment Changed</span>
                                        </div>
                                        <div class="grid grid-cols-2 gap-4 p-3">
                                            <div>
                                                <p class="text-[10px] font-bold text-red-600 uppercase mb-1">Old</p>
                                                @if(count($oldEmp))
                                                    <div class="flex flex-wrap gap-1">
                                                        @foreach($oldEmp as $e)
                                                            <span
                                                                class="bg-red-50 border border-red-200 text-red-700 text-[10px] px-2 py-0.5 rounded-full">{{ str_replace('_', ' ', $e) }}</span>
                                                        @endforeach
                                                    </div>
                                                @else
                                                    <span class="text-gray-400 italic">None</span>
                                                @endif
                                            </div>
                                            <div>
                                                <p class="text-[10px] font-bold text-emerald-600 uppercase mb-1">New</p>
                                                @if(count($newEmp))
                                                    <div class="flex flex-wrap gap-1">
                                                        @foreach($newEmp as $e)
                                                            <span
                                                                class="bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10px] px-2 py-0.5 rounded-full">{{ str_replace('_', ' ', $e) }}</span>
                                                        @endforeach
                                                    </div>
                                                @else
                                                    <span class="text-gray-400 italic">None</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                @endif

                            @endif {{-- end has changes --}}
                        </div>
                    @endif {{-- end draftComparison found --}}

                </div>
        @endforeach
        </div>

        {{-- ── BOTTOM ACTION BAR — Verifier Family-Level Actions ─────────────── --}}
        @if ($canAcceptRejectFamily || (!$isApprover && ($familyAccepted || $familyRejected || $familyIsReverted)))
            <div class="bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-2xl shadow-sm p-6">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h3
                            class="text-sm font-extrabold text-gray-800 dark:text-white uppercase tracking-wider flex items-center gap-2">
                            <i class="fas fa-tasks text-violet-600"></i>
                            Family Application Decision
                        </h3>
                        <p class="text-xs text-gray-400 mt-1">
                            Family #{{ $cons_Family_id }} &mdash;
                            <span class="font-semibold">
                                @if ($familyAccepted)
                                    Application has been Accepted. Process individual members above.
                                @elseif($familyRejected)
                                    Application has been Rejected.
                                @elseif($familyIsReverted)
                                    Application has been Reverted to Operator.
                                @else
                                    Pending review. Accept, Revert, or Reject this family application.
                                @endif
                            </span>
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        @if ($canAcceptRejectFamily)
                            {{-- Held-Up Family --}}
                            <button @click="showHeldUpFamilyModal = true"
                                class="inline-flex items-center gap-2 px-6 py-2.5 text-sm font-bold text-white
                                                                                       bg-gradient-to-r from-fuchsia-500 to-pink-600 rounded-xl
                                                                                       hover:from-fuchsia-600 hover:to-pink-700 shadow-lg shadow-fuchsia-500/20 transition">
                                <i class="fas fa-pause-circle text-base"></i>
                                Further verification required
                            </button>

                            {{-- Accept --}}
                            <button @click="showAcceptModal = true"
                                class="inline-flex items-center gap-2 px-6 py-2.5 text-sm font-bold text-white
                                                                                       bg-gradient-to-r from-blue-500 to-indigo-600 rounded-xl
                                                                                       hover:from-blue-600 hover:to-indigo-700 shadow-lg shadow-blue-500/20 transition">
                                <i class="fas fa-check-circle text-base"></i>
                                Accept the Application
                            </button>

                            <!-- {{-- Recommend for Enquiry --}}
                                                                            <button @click="showRecommendEnquiryModal = true"
                                                                                class="inline-flex items-center gap-2 px-6 py-2.5 text-sm font-bold text-white
                                                                                       bg-gradient-to-r from-violet-500 to-purple-600 rounded-xl
                                                                                       hover:from-violet-600 hover:to-purple-700 shadow-lg shadow-violet-500/20 transition">
                                                                                <i class="fas fa-search-plus text-base"></i>
                                                                                Recommend for Enquiry
                                                                            </button> -->

                            @if ($canRevertFamily)
                                {{-- Revert (only for Office create_mode O/o) --}}
                                <button @click="showRevertFamilyModal = true"
                                    class="inline-flex items-center gap-2 px-6 py-2.5 text-sm font-bold text-white
                                                                                                                   bg-gradient-to-r from-amber-500 to-orange-600 rounded-xl
                                                                                                                   hover:from-amber-600 hover:to-orange-700 shadow-lg shadow-amber-500/20 transition">
                                    <i class="fas fa-undo text-base"></i>
                                    Revert the Application
                                </button>
                            @endif

                            {{-- Reject --}}
                            <button @click="showRejectFamilyModal = true"
                                class="inline-flex items-center gap-2 px-6 py-2.5 text-sm font-bold text-white
                                                                                       bg-gradient-to-r from-red-500 to-rose-600 rounded-xl
                                                                                       hover:from-red-600 hover:to-rose-700 shadow-lg shadow-rose-500/20 transition">
                                <i class="fas fa-times-circle text-base"></i>
                                Reject the Application
                            </button>
                        @elseif($familyAccepted)
                            @if (!$isApprover)
                                @if ($familyRoleId === 18)
                                    <div class="flex items-center gap-3">
                                        <span
                                            class="inline-flex items-center gap-2 px-4 py-2 text-sm font-bold text-blue-700 bg-blue-50 border border-blue-200 rounded-xl">
                                            <i class="fas fa-info-circle"></i> Take Action on all eligible members
                                        </span>
                                        <button type="button" @click="tryConfirmVerification()"
                                            :class="Object.keys(memberDecisions).length === eligibleMemberIds.length ?
                                                                                                                                                            'bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 shadow-lg shadow-emerald-500/20 text-white cursor-pointer' :
                                                                                                                                                            'bg-gray-200 dark:bg-gray-700 text-gray-400 dark:text-gray-500 cursor-not-allowed opacity-60'"
                                            class="inline-flex items-center gap-2 px-6 py-2.5 text-sm font-bold rounded-xl transition">
                                            <i class="fas fa-check-double text-base"></i>
                                            Confirm Verification
                                        </button>
                                    </div>
                                @else
                                    <span
                                        class="inline-flex items-center gap-2 px-4 py-2 text-sm font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-xl">
                                        <i class="fas fa-check-double"></i> Verification Confirmed
                                    </span>
                                @endif
                            @else
                                <span
                                    class="inline-flex items-center gap-2 px-4 py-2 text-sm font-bold text-blue-700 bg-blue-50 border border-blue-200 rounded-xl">
                                    <i class="fas fa-check-circle"></i> Family Accepted — Members Processing in Progress
                                </span>
                            @endif
                        @elseif($familyRejected)
                            <span
                                class="inline-flex items-center gap-2 px-4 py-2 text-sm font-bold text-red-700 bg-red-50 border border-red-200 rounded-xl">
                                <i class="fas fa-ban"></i> Family Application Rejected
                            </span>
                        @elseif($familyIsReverted)
                            <span
                                class="inline-flex items-center gap-2 px-4 py-2 text-sm font-bold text-orange-700 bg-orange-50 border border-orange-200 rounded-xl">
                                <i class="fas fa-undo"></i> Family Reverted to Operator
                            </span>
                        @endif
                    </div>
                </div>
            </div>
        @endif

        {{-- ── RECOMMEND FOR ENQUIRY MODAL ── --}}
        <div x-show="showRecommendEnquiryModal" x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm">
            <div class="relative w-full max-w-md mx-4">
                <form action="{{ route('annapurna-yojana.recommend-enquiry') }}" method="POST"
                    class="bg-white dark:bg-gray-800 rounded-3xl shadow-2xl overflow-hidden"
                    x-data="{ isSubmitting: false }"
                    @submit="if(confirm('Are you sure you want to recommend this application for Enquiry?')) { isSubmitting = true; $dispatch('showloader'); } else { $event.preventDefault(); }">
                    @csrf
                    <input type="hidden" name="family_id" value="{{ $family_id }}">
                    <input type="hidden" name="lgd_district_code" value="{{ $family->lgd_district_code ?? '' }}">
                    {{-- Header --}}
                    <div
                        class="flex items-center justify-between p-5 border-b border-gray-100 dark:border-gray-700 bg-violet-50 dark:bg-violet-900/20">
                        <h3 class="text-base font-black text-violet-800 dark:text-violet-300 flex items-center gap-2">
                            <i class="fas fa-search-plus text-violet-500"></i>
                            Recommend for Enquiry
                        </h3>
                        <button type="button" @click="showRecommendEnquiryModal = false"
                            class="p-1.5 text-gray-400 hover:text-gray-600 rounded-full transition">
                            <i class="fas fa-times text-base"></i>
                        </button>
                    </div>
                    {{-- Body --}}
                    <div class="p-6 space-y-4">
                        <div class="bg-violet-50/50 rounded-xl p-4 text-sm text-violet-800 border border-violet-100">
                            <p class="font-semibold flex items-center gap-1">
                                <i class="fas fa-info-circle text-violet-500"></i>
                                Recommend for Enquiry
                            </p>
                            <p class="text-xs mt-1 text-violet-700">
                                This will send the application to the Enquiry Officer for further verification.
                                Applicable for both Citizen and Office entries.
                            </p>
                            <p class="font-mono text-base font-bold mt-2">Family #{{ $cons_Family_id }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-violet-600 uppercase tracking-wide mb-1">
                                Reason for Enquiry <span class="text-rose-500">*</span>
                            </label>
                            <textarea name="remarks" rows="3" required
                                placeholder="Provide a reason for recommending this application for enquiry (required)..."
                                class="w-full text-xs p-3.5 border border-violet-200 rounded-2xl focus:ring-violet-500 focus:border-violet-500 block shadow-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white"></textarea>
                        </div>
                    </div>
                    {{-- Footer --}}
                    <div
                        class="flex items-center justify-end p-5 border-t border-gray-100 dark:border-gray-700 bg-slate-50/50 gap-2">
                        <button type="button" @click="showRecommendEnquiryModal = false"
                            class="px-5 py-2 text-xs font-semibold text-gray-500 bg-white border rounded-xl hover:bg-gray-100 transition">
                            Cancel
                        </button>
                        <button type="submit" :disabled="isSubmitting"
                            class="px-6 py-2 text-xs font-bold text-white rounded-xl shadow-md transition bg-gradient-to-r from-violet-500 to-purple-600 hover:from-violet-600 hover:to-purple-700 disabled:opacity-75 disabled:cursor-not-allowed">
                            <span x-show="!isSubmitting">Confirm & Send to Enquiry</span>
                            <span x-show="isSubmitting" x-cloak>Submitting...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- ── HELD-UP FAMILY MODAL (Verifier) ── --}}
        <div x-show="showHeldUpFamilyModal" x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm">
            <div class="relative w-full max-w-md mx-4">
                <form action="{{ route('annapurna-yojana.heldup-family') }}" method="POST"
                    class="bg-white dark:bg-gray-800 rounded-3xl shadow-2xl overflow-hidden"
                    x-data="{ isSubmitting: false }" @submit="isSubmitting = true; $dispatch('showloader')">
                    @csrf
                    <input type="hidden" name="family_id" value="{{ $family_id }}">
                    <input type="hidden" name="lgd_district_code" value="{{ $family->lgd_district_code ?? '' }}">
                    {{-- Header --}}
                    <div
                        class="flex items-center justify-between p-5 border-b border-gray-100 dark:border-gray-700 bg-fuchsia-50 dark:bg-fuchsia-900/20">
                        <h3 class="text-base font-black text-fuchsia-800 dark:text-fuchsia-300 flex items-center gap-2">
                            <i class="fas fa-pause-circle text-fuchsia-500"></i>
                            Further verification required Application
                        </h3>
                        <button type="button" @click="showHeldUpFamilyModal = false"
                            class="p-1.5 text-gray-400 hover:text-gray-600 rounded-full transition">
                            <i class="fas fa-times text-base"></i>
                        </button>
                    </div>
                    {{-- Body --}}
                    <div class="p-6 space-y-4">
                        <div class="bg-fuchsia-50/60 rounded-xl p-4 text-sm text-fuchsia-800 border border-fuchsia-100">
                            <p class="font-semibold flex items-center gap-1">
                                <i class="fas fa-info-circle text-fuchsia-500"></i>
                                Mark this family application as further verification required?
                            </p>
                            <p class="text-xs mt-1 text-fuchsia-700">The family and all its members will be
                                marked as <strong>Further Verification Required</strong>. Remarks are mandatory.
                            </p>
                            <p class="font-mono text-base font-bold mt-2">Family #{{ $cons_Family_id }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-fuchsia-700 uppercase tracking-wide mb-1">
                                Remarks <span class="text-rose-500">*</span>
                            </label>
                            <textarea name="remarks" rows="3" required minlength="15"
                                placeholder="Provide a reason for further verification (minimum 15 characters)..."
                                class="w-full text-xs p-3.5 border border-fuchsia-200 rounded-2xl focus:ring-fuchsia-500 focus:border-fuchsia-500 block shadow-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white"></textarea>
                            <p class="text-rose-500 text-xs font-semibold mt-1">Enter Valid Remarks. Minimum 15
                                Characters</p>
                        </div>
                    </div>
                    {{-- Footer --}}
                    <div
                        class="flex items-center justify-end p-5 border-t border-gray-100 dark:border-gray-700 bg-slate-50/50 gap-2">
                        <button type="button" @click="showHeldUpFamilyModal = false"
                            class="px-5 py-2 text-xs font-semibold text-gray-500 bg-white border rounded-xl hover:bg-gray-100 transition">
                            Cancel
                        </button>
                        <button type="submit" :disabled="isSubmitting"
                            class="px-6 py-2 text-xs font-bold text-white rounded-xl shadow-md transition bg-gradient-to-r from-fuchsia-500 to-pink-600 hover:from-fuchsia-600 hover:to-pink-700 disabled:opacity-75 disabled:cursor-not-allowed">
                            <span x-show="!isSubmitting">Confirm Further Verification Required</span>
                            <span x-show="isSubmitting" x-cloak>Submitting...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- ── ACCEPT FAMILY MODAL ── --}}

        <div x-show="showAcceptModal" x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm">
            <div class="relative w-full max-w-md mx-4">
                <form action="{{ route('annapurna-yojana.accept-family') }}" method="POST"
                    class="bg-white dark:bg-gray-800 rounded-3xl shadow-2xl overflow-hidden"
                    x-data="{ isSubmitting: false }" @submit="isSubmitting = true; $dispatch('showloader')">
                    @csrf
                    <input type="hidden" name="family_id" value="{{ $family_id }}">
                    <input type="hidden" name="lgd_district_code" value="{{ $family->lgd_district_code ?? '' }}">
                    {{-- Header --}}
                    <div
                        class="flex items-center justify-between p-5 border-b border-gray-100 dark:border-gray-700 bg-blue-50 dark:bg-blue-900/20">
                        <h3 class="text-base font-black text-blue-800 dark:text-blue-300 flex items-center gap-2">
                            <i class="fas fa-check-circle text-blue-500"></i>
                            Accept the Application
                        </h3>
                        <button type="button" @click="showAcceptModal = false"
                            class="p-1.5 text-gray-400 hover:text-gray-600 rounded-full transition">
                            <i class="fas fa-times text-base"></i>
                        </button>
                    </div>
                    {{-- Body --}}
                    <div class="p-6 space-y-4">
                        <div class="bg-blue-50/50 rounded-xl p-4 text-sm text-blue-800 border border-blue-100">
                            <p class="font-semibold">You are accepting the application for:</p>
                            <p class="font-mono text-base font-bold mt-1">Family #{{ $cons_Family_id }}</p>
                            <p class="text-xs mt-1 text-blue-600">This will allow individual member processing to begin.
                            </p>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-500 uppercase tracking-wide mb-1">Remarks
                                (Optional)</label>
                            <textarea name="remarks" rows="3"
                                placeholder="Add any remarks about the family application acceptance..."
                                class="w-full text-xs p-3.5 border rounded-2xl border-slate-200 focus:ring-indigo-500 focus:border-indigo-500 block shadow-sm"></textarea>
                        </div>
                    </div>
                    {{-- Footer --}}
                    <div
                        class="flex items-center justify-end p-5 border-t border-gray-100 dark:border-gray-700 bg-slate-50/50 gap-2">
                        <button type="button" @click="showAcceptModal = false"
                            class="px-5 py-2 text-xs font-semibold text-gray-500 bg-white border rounded-xl hover:bg-gray-100 transition">
                            Cancel
                        </button>
                        <button type="submit" :disabled="isSubmitting"
                            class="px-6 py-2 text-xs font-bold text-white rounded-xl shadow-md transition bg-gradient-to-r from-blue-500 to-indigo-600 hover:from-blue-600 hover:to-indigo-700 disabled:opacity-75 disabled:cursor-not-allowed">
                            <span x-show="!isSubmitting">Confirm Accept</span>
                            <span x-show="isSubmitting" x-cloak>Submitting...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- ── REJECT FAMILY MODAL ── --}}
        <div x-show="showRejectFamilyModal" x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm">
            <div class="relative w-full max-w-md mx-4">
                <form action="{{ route('annapurna-yojana.reject-family') }}" method="POST"
                    class="bg-white dark:bg-gray-800 rounded-3xl shadow-2xl overflow-hidden"
                    x-data="{ isSubmitting: false }"
                    @submit="if(confirm('Are you SURE you want to REJECT this entire family application?')) { isSubmitting = true; $dispatch('showloader'); } else { $event.preventDefault(); }">
                    @csrf
                    <input type="hidden" name="family_id" value="{{ $family_id }}">
                    <input type="hidden" name="lgd_district_code" value="{{ $family->lgd_district_code ?? '' }}">
                    {{-- Header --}}
                    <div
                        class="flex items-center justify-between p-5 border-b border-gray-100 dark:border-gray-700 bg-rose-50 dark:bg-rose-900/20">
                        <h3 class="text-base font-black text-rose-800 dark:text-rose-300 flex items-center gap-2">
                            <i class="fas fa-times-circle text-rose-500"></i>
                            Reject the Application
                        </h3>
                        <button type="button" @click="showRejectFamilyModal = false"
                            class="p-1.5 text-gray-400 hover:text-gray-600 rounded-full transition">
                            <i class="fas fa-times text-base"></i>
                        </button>
                    </div>
                    {{-- Body --}}
                    <div class="p-6 space-y-4">
                        <div class="bg-rose-50/50 rounded-xl p-4 text-sm text-rose-800 border border-rose-100">
                            <p class="font-semibold flex items-center gap-1"><i
                                    class="fas fa-exclamation-triangle text-rose-500"></i> Warning: This action is
                                irreversible.</p>
                            <p class="text-xs mt-1 text-rose-700">Rejecting will mark the entire family application and
                                all
                                members as REJECTED. You cannot undo this.</p>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-rose-600 uppercase tracking-wide mb-1">
                                Rejection Reason <span class="text-rose-500">*</span>
                            </label>
                            <select name="reject_revert_cause_id" x-model="rejectFamilyCause" required
                                class="w-full text-xs p-3.5 border border-rose-200 rounded-2xl focus:ring-rose-500 focus:border-rose-500 block shadow-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white mb-3">
                                <option value="">-- Select Reason --</option>
                                @foreach(config('enquiry_reasons.reject') as $key => $value)
                                    <option value="{{ $key }}">{{ $value }}</option>
                                @endforeach
                            </select>
                            <textarea name="remarks" rows="3" x-show="rejectFamilyCause === 'RJO'"
                                :required="rejectFamilyCause === 'RJO'"
                                placeholder="Provide a clear, detailed reason for rejection (required)..."
                                class="w-full text-xs p-3.5 border border-rose-200 rounded-2xl focus:ring-rose-500 focus:border-rose-500 block shadow-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white"></textarea>
                        </div>
                    </div>
                    {{-- Footer --}}
                    <div
                        class="flex items-center justify-end p-5 border-t border-gray-100 dark:border-gray-700 bg-slate-50/50 gap-2">
                        <button type="button" @click="showRejectFamilyModal = false"
                            class="px-5 py-2 text-xs font-semibold text-gray-500 bg-white border rounded-xl hover:bg-gray-100 transition">
                            Cancel
                        </button>
                        <button type="submit" :disabled="isSubmitting"
                            class="px-6 py-2 text-xs font-bold text-white rounded-xl shadow-md transition bg-gradient-to-r from-rose-500 to-red-600 hover:from-rose-600 hover:to-red-700 disabled:opacity-75 disabled:cursor-not-allowed">
                            <span x-show="!isSubmitting">Confirm Reject</span>
                            <span x-show="isSubmitting" x-cloak>Submitting...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- ── REVERT FAMILY MODAL ── --}}
        <div x-show="showRevertFamilyModal" x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm">
            <div class="relative w-full max-w-md mx-4">
                <form action="{{ route('annapurna-yojana.revert-family') }}" method="POST"
                    class="bg-white dark:bg-gray-800 rounded-3xl shadow-2xl overflow-hidden"
                    x-data="{ isSubmitting: false }" @submit="isSubmitting = true; $dispatch('showloader')">
                    @csrf
                    <input type="hidden" name="family_id" value="{{ $family_id }}">
                    <input type="hidden" name="lgd_district_code" value="{{ $family->lgd_district_code ?? '' }}">
                    {{-- Header --}}
                    <div
                        class="flex items-center justify-between p-5 border-b border-gray-100 dark:border-gray-700 bg-amber-50 dark:bg-amber-900/20">
                        <h3 class="text-base font-black text-amber-800 dark:text-amber-300 flex items-center gap-2">
                            <i class="fas fa-undo text-amber-500"></i>
                            Revert the Application
                        </h3>
                        <button type="button" @click="showRevertFamilyModal = false"
                            class="p-1.5 text-gray-400 hover:text-gray-600 rounded-full transition">
                            <i class="fas fa-times text-base"></i>
                        </button>
                    </div>
                    {{-- Body --}}
                    <div class="p-6 space-y-4">
                        <div class="bg-amber-50/50 rounded-xl p-4 text-sm text-amber-800 border border-amber-100">
                            <p class="font-semibold flex items-center gap-1"><i
                                    class="fas fa-exclamation-triangle text-amber-500"></i> Revert Application</p>
                            <p class="text-xs mt-1 text-amber-700">Reverting will send the entire family application
                                back
                                to the Operator for editing. You must provide a reversion reason.</p>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-amber-600 uppercase tracking-wide mb-1">
                                Reversion Reason <span class="text-rose-500">*</span>
                            </label>
                            <select name="reject_revert_cause_id" x-model="revertFamilyCause" required
                                class="w-full text-xs p-3.5 border border-amber-200 rounded-2xl focus:ring-amber-500 focus:border-amber-500 block shadow-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white mb-3">
                                <option value="">-- Select Reason --</option>
                                @foreach(config('enquiry_reasons.revert') as $key => $value)
                                    <option value="{{ $key }}">{{ $value }}</option>
                                @endforeach
                            </select>
                            <textarea name="remarks" rows="3" x-show="revertFamilyCause === 'REO'"
                                :required="revertFamilyCause === 'REO'"
                                placeholder="Provide a clear reason for reverting back to operator (required)..."
                                class="w-full text-xs p-3.5 border border-amber-200 rounded-2xl focus:ring-amber-500 focus:border-amber-500 block shadow-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white"></textarea>
                        </div>
                    </div>
                    {{-- Footer --}}
                    <div
                        class="flex items-center justify-end p-5 border-t border-gray-100 dark:border-gray-700 bg-slate-50/50 gap-2">
                        <button type="button" @click="showRevertFamilyModal = false"
                            class="px-5 py-2 text-xs font-semibold text-gray-500 bg-white border rounded-xl hover:bg-gray-100 transition">
                            Cancel
                        </button>
                        <button type="submit" :disabled="isSubmitting"
                            class="px-6 py-2 text-xs font-bold text-white rounded-xl shadow-md transition bg-gradient-to-r from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700 disabled:opacity-75 disabled:cursor-not-allowed">
                            <span x-show="!isSubmitting">Confirm Revert</span>
                            <span x-show="isSubmitting" x-cloak>Submitting...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>


        {{-- ── MEMBER PROCESS ACTION MODAL ── --}}
        <div x-show="showMemberActionModal" x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm">
            <div class="relative w-full max-w-md mx-4">
                <form :action="actionUrl" method="POST"
                    @submit="if (actionRole === 'verifier') { $event.preventDefault(); saveMemberDecision(); } else if (actionRole === 'approver' && actionOpType === 'Revert') { if (!confirm('You Cannot Revert a single member, on Revert whole application (with all members) will be reverted')) { $event.preventDefault(); } } else if (actionRole === 'approver' && actionOpType === 'HeldUp') { if (!confirm('You cannot mark a single member for further verification. The whole application (with all members) will be marked for further verification.')) { $event.preventDefault(); } }"
                    class="bg-white dark:bg-gray-800 rounded-3xl shadow-2xl overflow-hidden">
                    @csrf
                    <input type="hidden" name="family_id" value="{{ $family_id }}">
                    <input type="hidden" name="member_id" :value="actionMemberId">
                    <input type="hidden" name="lgd_district_code" :value="actionLgdDistrictCode">

                    {{-- Header --}}
                    <div
                        class="flex items-center justify-between p-5 border-b border-gray-100 dark:border-gray-700 bg-slate-50 dark:bg-gray-800">
                        <h3 class="text-base font-black text-gray-800 dark:text-white flex items-center gap-2">
                            <i class="fas fa-user-cog"
                                :class="actionRole === 'verifier' ? 'text-violet-500' : 'text-emerald-500'"></i>
                            Process Member Action
                        </h3>
                        <button type="button" @click="showMemberActionModal = false"
                            class="p-1.5 text-gray-400 hover:text-gray-600 rounded-full transition">
                            <i class="fas fa-times text-base"></i>
                        </button>
                    </div>

                    {{-- Body --}}
                    <div class="p-6 space-y-4">
                        {{-- Member Summary --}}
                        <div
                            class="bg-gray-50 dark:bg-gray-900 p-4 rounded-xl text-xs space-y-1.5 border border-gray-100 dark:border-gray-700">
                            <div class="flex justify-between">
                                <span class="text-gray-400">Name:</span>
                                <span class="font-bold text-gray-800 dark:text-white" x-text="actionMemberName"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-400">Member Serial:</span>
                                <span class="font-mono font-bold text-gray-800 dark:text-white"
                                    x-text="actionMemberSerial"></span>
                            </div>
                        </div>

                        {{-- Action Dropdown (Verifier) --}}
                        <div x-show="actionRole === 'verifier'">
                            <label class="block text-xs font-bold text-gray-500 uppercase tracking-wide mb-1">Select
                                Action
                                <span class="text-rose-500">*</span></label>
                            <select :disabled="actionRole !== 'verifier'" x-model="actionOpType"
                                @change="onActionChanged(actionOpType)" :required="actionRole === 'verifier'"
                                class="w-full text-xs p-3 border rounded-xl border-slate-200 focus:ring-indigo-500 focus:border-indigo-500 block shadow-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                <option value="">-- Select Process Action --</option>
                                <option value="Verify">Verify Member</option>
                                <option value="Revert">Revert Member</option>
                                <option value="Reject">Reject Member</option>
                            </select>
                        </div>

                        {{-- Action Dropdown (Approver) --}}
                        <div x-show="actionRole === 'approver'">
                            <label class="block text-xs font-bold text-gray-500 uppercase tracking-wide mb-1">Select
                                Action
                                <span class="text-rose-500">*</span></label>
                            <select :disabled="actionRole !== 'approver'" x-model="actionOpType"
                                @change="onActionChanged(actionOpType)" :required="actionRole === 'approver'"
                                class="w-full text-xs p-3 border rounded-xl border-slate-200 focus:ring-indigo-500 focus:border-indigo-500 block shadow-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                <option value="">-- Select Process Action --</option>
                                <option value="Approve">Approve Member</option>
                                <option value="HeldUp">Further verification required</option>
                                <option value="Revert">Revert Member</option>
                                <option value="Reject">Reject Member</option>
                            </select>
                        </div>

                        {{-- Reject/Revert Cause --}}
                        <div x-show="actionOpType === 'Reject' || actionOpType === 'Revert'">
                            <label class="block text-xs font-bold text-gray-500 uppercase tracking-wide mb-1">
                                <span
                                    x-text="actionOpType === 'Reject' ? 'Rejection Reason' : 'Reversion Reason'"></span>
                                <span class="text-rose-500">*</span>
                            </label>
                            <input type="hidden" name="reject_revert_cause_id" :value="reject_revert_cause_id"
                                :disabled="actionOpType !== 'Reject' && actionOpType !== 'Revert'">

                            <select x-show="actionOpType === 'Reject'" x-model="reject_revert_cause_id"
                                :required="actionOpType === 'Reject'"
                                class="w-full text-xs p-3 border rounded-xl border-slate-200 focus:ring-indigo-500 focus:border-indigo-500 block shadow-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white mb-3">
                                <option value="">-- Select Reason --</option>
                                @foreach(config('enquiry_reasons.reject') as $key => $value)
                                    <option value="{{ $key }}">{{ $value }}</option>
                                @endforeach
                            </select>

                            <select x-show="actionOpType === 'Revert'" x-model="reject_revert_cause_id"
                                :required="actionOpType === 'Revert'"
                                class="w-full text-xs p-3 border rounded-xl border-slate-200 focus:ring-indigo-500 focus:border-indigo-500 block shadow-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white mb-3">
                                <option value="">-- Select Reason --</option>
                                @foreach(config('enquiry_reasons.revert') as $key => $value)
                                    <option value="{{ $key }}">{{ $value }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Verify Member Confirmation Fields (only for verifier + Verify action) --}}
                        <div x-show="actionRole === 'verifier' && actionOpType === 'Verify'"
                            class="space-y-3 bg-violet-50/50 dark:bg-violet-900/10 border border-violet-100 dark:border-violet-800/30 rounded-xl p-4">
                            <p
                                class="text-xs font-bold text-violet-700 dark:text-violet-300 uppercase tracking-wide flex items-center gap-1.5">
                                <i class="fas fa-clipboard-check"></i> Verification Confirmation
                            </p>

                            {{-- (a) ASDD Checkbox --}}
                            <label class="flex items-start gap-3 cursor-pointer group">
                                <input type="checkbox" x-model="notInASDDChecked" name="not_in_asdd"
                                    :value="notInASDDChecked ? '1' : ''"
                                    class="mt-0.5 h-4 w-4 rounded border-violet-300 text-violet-600 focus:ring-violet-500 shrink-0">
                                <span
                                    class="text-xs text-gray-700 dark:text-gray-300 leading-snug group-hover:text-violet-700 transition-colors">
                                    I have verified the applicant's status in the Electoral Roll and found that she is
                                    not an ASDD beneficiary.
                                </span>
                            </label>

                            {{-- (b) Appeal Tribunal Radio --}}
                            <div class="space-y-1.5">
                                <p class="text-xs font-semibold text-gray-600 dark:text-gray-300">Whether any appeal is
                                    pending before the Tribunal: <span class="text-rose-500">*</span></p>
                                <div class="flex items-center gap-6">
                                    <label class="flex items-center gap-2 cursor-pointer">
                                        <input type="radio" name="appeal_tribunal" value="Yes"
                                            x-model="appealTribunalValue"
                                            class="h-4 w-4 border-violet-300 text-violet-600 focus:ring-violet-500">
                                        <span class="text-xs font-semibold text-gray-700 dark:text-gray-300">Yes</span>
                                    </label>
                                    <label class="flex items-center gap-2 cursor-pointer">
                                        <input type="radio" name="appeal_tribunal" value="No"
                                            x-model="appealTribunalValue"
                                            class="h-4 w-4 border-violet-300 text-violet-600 focus:ring-violet-500">
                                        <span class="text-xs font-semibold text-gray-700 dark:text-gray-300">No</span>
                                    </label>
                                </div>
                                <p x-show="appealTribunalValue === ''" class="text-rose-500 text-[10px] font-medium">
                                    Please select an option.</p>
                            </div>
                        </div>

                        {{-- Remarks Field --}}
                        <div
                            x-show="(actionOpType === 'Verify' || actionOpType === 'Approve') || actionOpType === 'HeldUp' || (actionOpType === 'Reject' && reject_revert_cause_id === 'RJO') || (actionOpType === 'Revert' && reject_revert_cause_id === 'REO')">
                            <label class="block text-xs font-bold text-gray-500 uppercase tracking-wide mb-1">
                                Remarks <span
                                    x-show="actionOpType === 'HeldUp' || (actionOpType === 'Reject' && reject_revert_cause_id === 'RJO') || (actionOpType === 'Revert' && reject_revert_cause_id === 'REO')"
                                    class="text-rose-500">*</span>
                            </label>
                            <textarea name="remarks" rows="3"
                                :required="actionOpType === 'HeldUp' || (actionOpType === 'Reject' && reject_revert_cause_id === 'RJO') || (actionOpType === 'Revert' && reject_revert_cause_id === 'REO')"
                                :minlength="actionOpType === 'HeldUp' ? 15 : null" x-model="remarks"
                                placeholder="Add remarks explaining your decision..."
                                class="w-full text-xs p-3 border rounded-xl border-slate-200 focus:ring-indigo-500 focus:border-indigo-500 block shadow-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white"></textarea>
                            <p x-show="actionOpType === 'HeldUp'" class="text-rose-500 text-xs font-semibold mt-1">Enter
                                Valid Remarks. Minimum 15 Characters</p>
                        </div>

                        {{-- Warning for Approver Revert --}}
                        <div x-show="actionRole === 'approver' && actionOpType === 'Revert'"
                            class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-900 rounded-2xl p-4 text-xs text-amber-800 dark:text-amber-300">
                            <p class="font-bold flex items-center gap-1.5">
                                <i class="fas fa-exclamation-triangle text-amber-500"></i>
                                Warning
                            </p>
                            <p class="mt-1">You Cannot Revert a single member, on Revert whole application (with all
                                members) will be reverted</p>
                        </div>

                        {{-- Warning for Approver Held-Up --}}
                        <div x-show="actionRole === 'approver' && actionOpType === 'HeldUp'"
                            class="bg-fuchsia-50 dark:bg-fuchsia-950/10 border border-fuchsia-200 dark:border-fuchsia-900 rounded-2xl p-4 text-xs text-fuchsia-800 dark:text-fuchsia-300">
                            <p class="font-bold flex items-center gap-1.5">
                                <i class="fas fa-exclamation-circle text-fuchsia-500"></i>
                                Caution
                            </p>
                            <p class="mt-1">You cannot mark a single member for further verification. The whole
                                application (with all members) will be marked for further verification.</p>
                        </div>
                    </div>

                    {{-- Footer --}}
                    <div
                        class="flex items-center justify-end p-5 border-t border-gray-100 dark:border-gray-700 bg-slate-50/50 gap-2">
                        <button type="button" @click="showMemberActionModal = false"
                            class="px-5 py-2 text-xs font-semibold text-gray-500 bg-white border rounded-xl hover:bg-gray-100 transition">
                            Cancel
                        </button>
                        <button type="submit"
                            :disabled="actionUrl === '' || (actionRole === 'verifier' && actionOpType === 'Verify' && (!notInASDDChecked || appealTribunalValue === ''))"
                            class="px-6 py-2 text-xs font-bold text-white rounded-xl shadow-md transition disabled:opacity-50 disabled:cursor-not-allowed"
                            :class="actionOpType === 'Verify' || actionOpType === 'Approve' ?
                            'bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 shadow-emerald-500/10' :
                            (actionOpType === 'HeldUp' ?
                                'bg-gradient-to-r from-fuchsia-500 to-pink-600 hover:from-fuchsia-600 hover:to-pink-700 shadow-fuchsia-500/10' :
                                (actionOpType === 'Revert' ?
                                    'bg-gradient-to-r from-orange-500 to-amber-600 hover:from-orange-600 hover:to-amber-700 shadow-orange-500/10' :
                                    'bg-gradient-to-r from-rose-500 to-red-600 hover:from-rose-600 hover:to-red-700 shadow-rose-500/10'
                                    ))">
                            Submit Decision
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- ── CONFIRM VERIFICATION MODAL ── --}}
        <div x-show="showConfirmVerificationModal" x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm">
            <div class="relative w-full max-w-lg mx-4">
                <form action="{{ route('annapurna-yojana.confirm-verification') }}" method="POST"
                    class="bg-white dark:bg-gray-800 rounded-3xl shadow-2xl overflow-hidden"
                    x-data="{ isSubmitting: false }" @submit="isSubmitting = true; $dispatch('showloader')">
                    @csrf
                    <input type="hidden" name="family_id" value="{{ $family_id }}">
                    <input type="hidden" name="decisions" :value="JSON.stringify(memberDecisions)">

                    {{-- Header --}}
                    <div
                        class="flex items-center justify-between p-5 border-b border-gray-100 dark:border-gray-700 bg-emerald-50 dark:bg-emerald-900/20">
                        <h3 class="text-base font-black text-emerald-800 dark:text-emerald-300 flex items-center gap-2">
                            <i class="fas fa-check-double text-emerald-500"></i>
                            Confirm Verification Process
                        </h3>
                        <button type="button" @click="showConfirmVerificationModal = false"
                            class="p-1.5 text-gray-400 hover:text-gray-600 rounded-full transition">
                            <i class="fas fa-times text-base"></i>
                        </button>
                    </div>

                    {{-- Body --}}
                    <div class="p-6 space-y-4 max-h-[60vh] overflow-y-auto">
                        <div x-show="!hasRevert()"
                            class="bg-emerald-50/50 dark:bg-emerald-900/10 rounded-xl p-4 text-xs text-emerald-800 dark:text-emerald-300 border border-emerald-100 dark:border-emerald-800/30">
                            <p class="font-semibold">You are completing the verification for Family
                                #{{ $cons_Family_id }}.</p>
                            <p class="mt-1">Please review the actions selected for all eligible members below before
                                confirming. Once confirmed, this family will be forwarded to the approver level.</p>
                        </div>

                        <div x-show="hasRevert()"
                            class="bg-orange-50 dark:bg-orange-950/20 text-orange-800 dark:text-orange-300 border border-orange-200 dark:border-orange-900/50 rounded-xl p-4 text-xs font-semibold">
                            <p class="font-bold flex items-center gap-1.5"><i class="fas fa-undo text-orange-500"></i>
                                Revert Application</p>
                            <p class="mt-1">You are reverting the application. Once confirmed, the whole application
                                (with all members) will be reverted to the Operator.</p>
                            <template x-if="hasMixedRevert()">
                                <p
                                    class="mt-2 text-rose-600 dark:text-rose-400 font-bold border-t border-orange-200/50 pt-2 flex items-center gap-1.5">
                                    <i class="fas fa-exclamation-triangle text-rose-500"></i>
                                    You Cannot Revert a single application, on Confrimation whole application (with)
                                    will be reverted
                                </p>
                            </template>
                        </div>

                        <div class="space-y-3">
                            <h4 class="text-xs font-bold text-gray-400 uppercase tracking-wide border-b pb-2">Member
                                Decisions Summary</h4>
                            <template x-for="id in eligibleMemberIds" :key="id">
                                <div
                                    class="flex items-start justify-between border-b border-gray-50 dark:border-gray-700 pb-3 text-xs">
                                    <div class="space-y-0.5">
                                        <span class="font-bold text-gray-800 dark:text-white"
                                            x-text="eligibleMembers[id].name"></span>
                                        <span class="text-gray-400 block font-mono text-[10px]"
                                            x-text="'Member ID: ' + eligibleMembers[id].serial"></span>
                                    </div>
                                    <div class="text-right space-y-1">
                                        <span class="px-2.5 py-0.5 text-[9px] font-extrabold uppercase rounded border"
                                            :class="memberDecisions[id]?.op_type === 'Verify' ?
                                            'bg-blue-50 text-blue-700 border-blue-200' :
                                            (memberDecisions[id]?.op_type === 'Revert' ?
                                                'bg-orange-50 text-orange-700 border-orange-200' :
                                                'bg-red-50 text-red-700 border-red-200')">
                                            <span
                                                x-text="memberDecisions[id]?.op_type === 'Verify' ? 'Verify' : (memberDecisions[id]?.op_type === 'Revert' ? 'Revert' : 'Reject')"></span>
                                        </span>
                                        <span class="text-gray-400 block text-[10px] italic"
                                            x-text="memberDecisions[id]?.remarks ? '“' + memberDecisions[id]?.remarks + '”' : 'No remarks'"></span>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- Footer --}}
                    <div
                        class="flex items-center justify-end p-5 border-t border-gray-100 dark:border-gray-700 bg-slate-50/50 gap-2">
                        <button type="button" @click="showConfirmVerificationModal = false"
                            class="px-5 py-2 text-xs font-semibold text-gray-500 bg-white border rounded-xl hover:bg-gray-100 transition">
                            Cancel
                        </button>
                        <button type="submit" :disabled="isSubmitting"
                            class="px-6 py-2 text-xs font-bold text-white rounded-xl shadow-md transition bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 disabled:opacity-75 disabled:cursor-not-allowed">
                            <span x-show="!isSubmitting">Confirm and Submit</span>
                            <span x-show="isSubmitting" x-cloak>Submitting...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- ── DOCUMENT VIEWER MODAL ── --}}
        <div x-show="viewDocModal" x-cloak
            class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-900/80 backdrop-blur-sm p-4">
            <div class="relative w-full max-w-4xl h-[90vh] bg-white dark:bg-gray-800 rounded-3xl shadow-2xl flex flex-col overflow-hidden"
                @click.away="closeDocViewer()">
                {{-- Header --}}
                <div
                    class="flex items-center justify-between p-4 border-b border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-800">
                    <h3 class="text-base font-black text-gray-800 dark:text-gray-200 flex items-center gap-2">
                        <i class="fas fa-file-alt text-blue-500"></i> Document Viewer
                    </h3>
                    <button type="button" @click="closeDocViewer()"
                        class="p-1.5 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 rounded-full transition">
                        <i class="fas fa-times text-lg"></i>
                    </button>
                </div>

                {{-- Body --}}
                <div class="flex-1 overflow-auto bg-gray-100 dark:bg-gray-900 relative">
                    {{-- Loader --}}
                    <div x-show="isLoadingDoc"
                        class="absolute inset-0 flex flex-col items-center justify-center bg-gray-100/80 dark:bg-gray-900/80 z-10">
                        <i class="fas fa-circle-notch fa-spin text-4xl text-blue-500 mb-4"></i>
                        <span class="text-sm font-semibold text-gray-600 dark:text-gray-400">Loading document...</span>
                    </div>

                    {{-- PDF.js Canvas Viewer (no iframe, no direct URL) --}}
                    <template x-if="docTypeToView.includes('pdf')">
                        <div class="w-full h-full flex flex-col items-center overflow-auto bg-gray-200 dark:bg-gray-900">
                            {{-- Page Navigation Bar --}}
                            <div class="sticky top-0 z-10 w-full flex items-center justify-center gap-4 bg-white dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700 px-4 py-2 shadow-sm">
                                <button type="button"
                                    @click="renderPage(pdfCurrentPage - 1)"
                                    :disabled="pdfCurrentPage <= 1"
                                    class="px-3 py-1.5 text-xs font-bold bg-indigo-600 text-white rounded-lg disabled:opacity-30 hover:bg-indigo-700 transition flex items-center gap-1">
                                    <i class="fas fa-chevron-left"></i> Prev
                                </button>
                                <span class="text-xs font-bold text-gray-600 dark:text-gray-300">
                                    Page <span x-text="pdfCurrentPage" class="text-indigo-600 dark:text-indigo-400"></span>
                                    &nbsp;/&nbsp;
                                    <span x-text="pdfTotalPages"></span>
                                </span>
                                <button type="button"
                                    @click="renderPage(pdfCurrentPage + 1)"
                                    :disabled="pdfCurrentPage >= pdfTotalPages"
                                    class="px-3 py-1.5 text-xs font-bold bg-indigo-600 text-white rounded-lg disabled:opacity-30 hover:bg-indigo-700 transition flex items-center gap-1">
                                    Next <i class="fas fa-chevron-right"></i>
                                </button>
                            </div>
                            {{-- Canvas --}}
                            <div class="flex-1 flex items-start justify-center p-4 w-full overflow-auto">
                                <canvas id="pdfjs-canvas"
                                    class="rounded-xl shadow-lg max-w-full select-none"
                                    style="-webkit-user-select:none; user-select:none;"
                                    oncontextmenu="return false;">
                                </canvas>
                            </div>
                        </div>
                    </template>

                    {{-- Image Viewer --}}
                    <template x-if="docUrlToView && docTypeToView.includes('image')">
                        <div class="w-full h-full flex items-center justify-center p-2">
                            <img :src="docUrlToView" class="max-w-full max-h-full object-contain rounded-xl shadow-sm" alt="Document">
                        </div>
                    </template>

                    {{-- Other file types --}}
                    <template x-if="docUrlToView && !docTypeToView.includes('image') && !docTypeToView.includes('pdf')">
                        <div class="w-full h-full flex items-center justify-center p-2">
                            <div class="text-center bg-white dark:bg-gray-800 p-8 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700">
                                <i class="fas fa-file-download text-6xl text-gray-400 mb-4"></i>
                                <p class="text-gray-600 dark:text-gray-400 font-medium">Preview not available for this file type.</p>
                                <a :href="docUrlToView" download
                                    class="mt-4 inline-block px-6 py-2 bg-blue-600 text-white font-bold rounded-lg hover:bg-blue-700 transition shadow">
                                    Download File
                                </a>
                            </div>
                        </div>
                    </template>
                </div>

                {{-- Footer / Close Button --}}
                <div
                    class="p-4 border-t border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 flex justify-end">
                    <button type="button" @click="closeDocViewer()"
                        class="px-6 py-2.5 text-sm font-bold text-white bg-rose-500 hover:bg-rose-600 rounded-xl shadow-md transition flex items-center gap-2">
                        <i class="fas fa-times-circle"></i> Close
                    </button>
                </div>
            </div>
        </div>

    </div>
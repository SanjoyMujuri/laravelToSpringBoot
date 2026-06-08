@php
/**
* Helpers (available inside this blade only)
*/

/** Mask Aadhaar — show only last 4 digits */
$maskAadhaar = fn(?string $no): string => $no
? str_repeat('×', max(0, strlen(trim($no)) - 4)) . substr(trim($no), -4)
: '—';

/** Full Aadhaar — formatted with spaces (####-####-####) */
$fullAadhaar = function (?string $no): string {
if (!$no) {
return '—';
}
$clean = trim($no);
return strlen($clean) === 12
? substr($clean, 0, 4) . '-' . substr($clean, 4, 4) . '-' . substr($clean, 8, 4)
: $clean;
};

/** Calculate age from a date string */
$calcAge = function (?string $dob): string {
if (!$dob) {
return '—';
}
try {
return (string) \Carbon\Carbon::parse($dob)->age;
} catch (\Throwable) {
return '—';
}
};

/** Status colour map */
$statusColor = fn(?string $s): string => match (strtolower((string) $s)) {
'submitted' => 'bg-amber-50 text-amber-700 border-amber-200',
'pending' => 'bg-amber-50 text-amber-700 border-amber-200',
'accepted' => 'bg-blue-50 text-blue-700 border-blue-200',
'verified' => 'bg-blue-50 text-blue-700 border-blue-200',
'approved' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
'rejected' => 'bg-red-50 text-red-700 border-red-200',
'reverted' => 'bg-orange-50 text-orange-700 border-orange-200',
default => 'bg-gray-50 text-gray-600 border-gray-200',
};

$familyRoleId = isset($family->next_level_role_id) ? (int) $family->next_level_role_id : 18;
$familyAccepted = $family->next_level_role_id === 18;
$familyRejected = $familyRoleId < 0;
    $familyIsReverted=(int) ($family->is_reverted ?? 0);

    // For verifier: can Accept/Revert/Reject family (only if role=10 or 15, not yet accepted/rejected/reverted)
    $canAcceptRejectFamily =
    !$isApprover && in_array($familyRoleId, [10, 15]) && !$familyRejected && !$familyIsReverted && !$familyAccepted;
    // For verifier: show Process Action for eligible members only if the family has been accepted and verification has not been confirmed
    $canProcessMembersVerifier = !$isApprover && $familyAccepted ;
    // For approver: can process members that have next_level_role_id=20
    $canProcessMembersApprover = $isApprover;

    $eligibleMembersMap = collect($members)
    ->where('applying_for_annapurna_bhandar', true)
    ->mapWithKeys(
    fn($m) => [
    $m->id => [
    'name' => $m->member_name,
    'serial' => $m->family_serial,
    'district_code' => $m->lgd_district_code ?? $family->lgd_district_code,
    ],
    ],
    )
    ->toArray();

    $areaTypeUpper = strtoupper($family->area_type ?? '');

    $getAssemblyName = function ($id) {
    if (!$id) {
    return '—';
    }
    static $assembliesMap = null;
    if ($assembliesMap === null) {
    $assembliesMap = [];
    $path = public_path('js/master-data/assemblies.js');
    if (file_exists($path)) {
    $str = file_get_contents($path);
    if (preg_match('/\[\s*\{.*\}\s*\]/s', $str, $matches)) {
    $arr = json_decode($matches[0], true);
    if (is_array($arr)) {
    foreach ($arr as $a) {
    if (isset($a['id'], $a['text'])) {
    $assembliesMap[$a['id']] = $a['text'];
    }
    }
    }
    }
    }
    }
    return isset($assembliesMap[$id]) ? $assembliesMap[$id] . ' - ' . $id : $id;
    };

    // ── Load Document Master & Uploaded Documents ──
    $documentMasterPath = public_path('js/document-master.json');
    $documentMaster = [];
    if (file_exists($documentMasterPath)) {
    $documentMaster = json_decode(file_get_contents($documentMasterPath), true) ?? [];
    }

    $memberIds = collect($members)->pluck('id')->toArray();
    $memberDocuments = [];
    if (!empty($memberIds)) {
    $dbDocs = \Illuminate\Support\Facades\DB::connection(\App\Facades\ZoneDB::getReadConnection())
    ->table('dbt_apy.family_member_documents')
    ->whereIn('family_member_id', $memberIds)
    ->where('is_deleted', 0)
    ->get();
    foreach ($dbDocs as $doc) {
    $memberDocuments[$doc->family_member_id][$doc->doc_type_id] = $doc->response_id;
    }
    }
    @endphp

    <div class="w-full space-y-6 pb-12" x-data="{
    activeMemberTab: {},
    aadhaarVisible: {},
    showAcceptModal: false,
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
    remarksRequired: false,
    remarks: '',
    memberDecisions: {},
    eligibleMembers: {{ json_encode($eligibleMembersMap) }},
    eligibleMemberIds: {{ json_encode(array_keys($eligibleMembersMap)) }},
    showConfirmVerificationModal: false,
    showWarningToast: false,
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
            } else {
                this.actionOpType = '';
                this.remarks = '';
            }
        } else {
            this.actionOpType = '';
            this.remarks = '';
        }

        this.onActionChanged(this.actionOpType);
        this.showMemberActionModal = true;
    },

    saveMemberDecision() {
        this.memberDecisions[this.actionMemberId] = {
            op_type: this.actionOpType,
            remarks: this.remarks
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

    onActionChanged(val) {
        this.actionOpType = val;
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
}">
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

        {{-- ── WORKFLOW STATUS CARD ── --}}
        <div
            class="bg-gradient-to-r from-gray-50 to-white dark:from-gray-800 dark:to-gray-900 shadow-sm border border-gray-200 dark:border-gray-700 rounded-2xl p-6 relative overflow-hidden">
            <!-- decorative background element -->
            <div class="absolute top-0 right-0 p-12 opacity-5 pointer-events-none">
                <i class="fas fa-file-signature text-9xl"></i>
            </div>

            <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-6 relative z-10">
                <div class="w-full md:w-auto flex-1">
                    <div class="flex items-center gap-3 mb-1">
                        <span
                            class="px-2.5 py-1 text-[10px] font-extrabold tracking-widest uppercase bg-indigo-100 text-indigo-700 rounded border border-indigo-200">
                            Process Application
                        </span>
                        <span
                            class="px-3 py-1 text-[10px] font-extrabold uppercase tracking-widest border rounded-full {{ $statusColor($verificationStatus) }}">
                            {{ $verificationStatus }}
                        </span>

                    </div>

                    <h2 class="text-3xl font-black text-gray-900 dark:text-white flex items-center gap-2 mt-2">
                        <i class="fas fa-hashtag text-gray-300 text-xl"></i> Family ID: {{ $cons_Family_id }}
                    </h2>

                    <div
                        class="flex flex-wrap items-center gap-4 mt-4 text-xs font-semibold text-gray-600 dark:text-gray-300">
                        <div
                            class="flex items-center gap-1.5 bg-white dark:bg-gray-800 px-3 py-1.5 rounded-lg border border-gray-100 dark:border-gray-700 shadow-sm">
                            <i class="fas fa-map-marker-alt text-rose-500"></i>
                            <span class="text-gray-400 uppercase text-[9px] tracking-wider">District:</span>
                            <span class="text-gray-800 dark:text-gray-200">{{ $family->district ?? '—' }}</span>
                        </div>

                        <div
                            class="flex items-center gap-1.5 bg-white dark:bg-gray-800 px-3 py-1.5 rounded-lg border border-gray-100 dark:border-gray-700 shadow-sm">
                            <i class="fas fa-building text-blue-500"></i>
                            <span
                                class="text-gray-400 uppercase text-[9px] tracking-wider">{{ ($family->rural_urban_id ?? 1) == 1 ? 'Block:' : 'Municipality:' }}</span>
                            <span
                                class="text-gray-800 dark:text-gray-200">{{ ($family->rural_urban_id ?? 1) == 1 ? $family->block ?? '—' : $family->ulb ?? '—' }}</span>
                        </div>

                        <div
                            class="flex items-center gap-1.5 bg-white dark:bg-gray-800 px-3 py-1.5 rounded-lg border border-gray-100 dark:border-gray-700 shadow-sm">
                            <i class="fas fa-home text-emerald-500"></i>
                            <span
                                class="text-gray-400 uppercase text-[9px] tracking-wider">{{ ($family->rural_urban_id ?? 1) == 1 ? 'GP:' : 'Ward:' }}</span>
                            <span
                                class="text-gray-800 dark:text-gray-200">{{ ($family->rural_urban_id ?? 1) == 1 ? $family->gp ?? '—' : $family->ward ?? '—' }}</span>
                        </div>

                        <div
                            class="flex items-center gap-1.5 bg-white dark:bg-gray-800 px-3 py-1.5 rounded-lg border border-gray-100 dark:border-gray-700 shadow-sm">
                            <i class="fas fa-keyboard text-violet-500"></i>
                            <span class="text-gray-400 uppercase text-[9px] tracking-wider">Entry By:</span>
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
                </div>

                <div class="shrink-0">
                    <a href="{{ $isApprover ? route('annapurna-yojana-approval') : route('annapurna-yojana-verification') }}"
                        class="inline-flex items-center justify-center gap-2 px-5 py-2.5 text-sm font-bold text-gray-700 bg-white border-2 border-gray-200 rounded-xl hover:bg-gray-50 hover:border-gray-300 transition-all shadow-sm focus:ring-2 focus:ring-offset-2 focus:ring-gray-200">
                        <i class="fas fa-arrow-left"></i>
                        Back to List
                    </a>
                </div>
            </div>
        </div>


        {{-- Family demographics & Income details --}}
        <div class="rounded-xl py-3 px-5 text-white flex flex-wrap items-center justify-between gap-4 text-sm shadow-sm"
            style="background: {{ $isApprover
            ? 'linear-gradient(135deg, #022c22 0%, #064e3b 50%, #0f766e 100%)'
            : 'linear-gradient(135deg, #1e1b4b 0%, #2e1065 50%, #4c1d95 100%)' }}; border: 1px solid rgba(255,255,255,0.08);">

            <div class="flex items-center gap-2">
                <span
                    class="{{ $isApprover ? 'text-teal-200' : 'text-violet-200' }} text-[10px] font-semibold uppercase tracking-wider">Total
                    Members:</span>
                <span class="font-extrabold text-base">{{ $family->total_family_members ?? count($members) }}</span>
            </div>

            <div class="hidden md:block w-px h-4 {{ $isApprover ? 'bg-teal-700/50' : 'bg-violet-700/50' }}"></div>

            <div class="flex items-center gap-2">
                <span
                    class="{{ $isApprover ? 'text-teal-200' : 'text-violet-200' }} text-[10px] font-semibold uppercase tracking-wider">≥3
                    Pucca Rooms:</span>
                <span
                    class="font-extrabold text-base">{{ $family->has_three_pucca_rooms ?? false ? 'Yes' : 'No' }}</span>
            </div>

            <div class="hidden md:block w-px h-4 {{ $isApprover ? 'bg-teal-700/50' : 'bg-violet-700/50' }}"></div>

            <div class="flex items-center gap-2">
                <span
                    class="{{ $isApprover ? 'text-teal-200' : 'text-violet-200' }} text-[10px] font-semibold uppercase tracking-wider">Own
                    4-Wheeler:</span>
                <span class="font-extrabold text-base">
                    {{ $family->has_four_wheeler ?? false ? 'Yes' : 'No' }}
                </span>
            </div>

            <div class="hidden md:block w-px h-4 {{ $isApprover ? 'bg-teal-700/50' : 'bg-violet-700/50' }}"></div>

            <div class="flex items-center gap-2">
                <span
                    class="{{ $isApprover ? 'text-teal-200' : 'text-violet-200' }} text-[10px] font-semibold uppercase tracking-wider">Annual
                    Income:</span>
                <span
                    class="font-extrabold text-base text-emerald-300">₹{{ number_format($family->total_annual_family_income ?? 0) }}</span>
            </div>

            <div class="hidden md:block w-px h-4 {{ $isApprover ? 'bg-teal-700/50' : 'bg-violet-700/50' }}"></div>

            <div class="flex items-center gap-2">
                @php
                $appliedCount = collect($members)->where('applying_for_annapurna_bhandar', true)->count();
                @endphp
                <span
                    class="{{ $isApprover ? 'text-teal-200' : 'text-violet-200' }} text-[10px] font-semibold uppercase tracking-wider">Applied
                    For Annapurna Yojona:</span>
                <span class="font-extrabold text-base">{{ $appliedCount }}</span>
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
            @php
            $memberIdKey = 'm_' . $m->id;
            $mRoleId = isset($m->next_level_role_id) ? (int) $m->next_level_role_id : 10;
            $mReverted = isset($m->is_reverted) ? (int) $m->is_reverted : 0;
            $mStatus = $m->application_status ?? null;
            $mEligible = (bool) ($m->applying_for_annapurna_bhandar ?? false);

            // Member workflow badge
            if ($mRoleId === -20) {
            $mBadgeLabel = 'Rejected (Verifier)';
            $mBadgeColor = 'bg-red-100 text-red-800 border-red-200';
            } elseif ($mRoleId === -30) {
            $mBadgeLabel = 'Rejected (Approver)';
            $mBadgeColor = 'bg-red-100 text-red-800 border-red-200';
            } elseif ($mRoleId < 0) {
                $mBadgeLabel='Rejected' ;
                $mBadgeColor='bg-red-100 text-red-800 border-red-200' ;
                } elseif ($mReverted===1) {
                $mBadgeLabel='Reverted' ;
                $mBadgeColor='bg-orange-100 text-orange-800 border-orange-200' ;
                } elseif ($mRoleId===10) {
                $mBadgeLabel='Pending' ;
                $mBadgeColor='bg-amber-100 text-amber-800 border-amber-200' ;
                } elseif ($mRoleId===20) {
                $mBadgeLabel='Verified' ;
                $mBadgeColor='bg-blue-100 text-blue-800 border-blue-200' ;
                } elseif ($mRoleId===30) {
                $mBadgeLabel='Approved' ;
                $mBadgeColor='bg-emerald-100 text-emerald-800 border-emerald-200' ;
                } else {
                $mBadgeLabel=$mStatus ?? 'Unknown' ;
                $mBadgeColor='bg-gray-100 text-gray-700 border-gray-200' ;
                }

                // Can verifier process this member?
                $canVerifierProcessMember=$canProcessMembersVerifier &&
                $mEligible &&
                (($mRoleId===18 && $mReverted===0));
                // Can approver process this member?
                $canApproverProcessMember=$canProcessMembersApprover && $mEligible && $mRoleId===20 && $mReverted===0;
                @endphp
                <div class="bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-2xl shadow-sm overflow-hidden"
                x-init="activeMemberTab['{{ $memberIdKey }}'] = 'family_identity';
                aadhaarVisible['{{ $memberIdKey }}'] = false">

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
                                @if ($mEligible)
                                <span
                                    class="px-2 py-0.5 text-[9px] font-extrabold uppercase rounded bg-pink-100 text-pink-700 border border-pink-200 animate-pulse">
                                    Annapurna Bhandar Applicant
                                </span>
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
                                <template x-if="!memberDecisions['{{ $m->id }}']">
                                    <span
                                        class="px-2 py-0.5 text-[9px] font-extrabold uppercase rounded border {{ $mBadgeColor }}">
                                        {{ $mBadgeLabel }}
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
                                        x-text="aadhaarVisible['{{ $memberIdKey }}'] ? '{{ $fullAadhaar($m->aadhaar_no) }}' : '{{ $maskAadhaar($m->aadhaar_no) }}'">
                                    </strong>
                                    <button type="button"
                                        @click="aadhaarVisible['{{ $memberIdKey }}'] = !aadhaarVisible['{{ $memberIdKey }}']"
                                        class="ml-1 text-[9px] px-1.5 py-0.5 rounded bg-gray-100 hover:bg-gray-200 text-gray-500 font-semibold transition"
                                        :title="aadhaarVisible['{{ $memberIdKey }}'] ? 'Hide Aadhaar' : 'Show Aadhaar'">
                                        <span x-show="!aadhaarVisible['{{ $memberIdKey }}']"><i
                                                class="fas fa-eye"></i> Show</span>
                                        <span x-show="aadhaarVisible['{{ $memberIdKey }}']"><i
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
                            <span
                                class="px-2 py-0.5 rounded font-bold
                                {{ strtolower($m->gender ?? '') === 'male' ? 'bg-sky-50 text-sky-700' : (strtolower($m->gender ?? '') === 'female' ? 'bg-pink-50 text-pink-700' : 'bg-gray-50 text-gray-600') }}">
                                {{ $m->gender ?? '—' }}
                            </span>
                        </div>
                        <div class="text-left">
                            <span class="text-gray-400 block text-[9px] uppercase font-medium">Age</span>
                            <span class="text-gray-800 dark:text-gray-200 font-bold">{{ $calcAge($m->date_of_birth) }}
                                Yrs</span>
                        </div>
                        <div class="text-left">
                            <span class="text-gray-400 block text-[9px] uppercase font-medium">Caste</span>
                            <span
                                class="text-gray-800 dark:text-gray-200 font-bold px-2 py-0.5 rounded bg-gray-100 dark:bg-gray-700">{{ $m->social_category ?? 'General' }}</span>
                        </div>
                    </div>

                    {{-- Verifier: Process Member Action (only if family accepted & member eligible & pending) --}}
                    @if ($canVerifierProcessMember)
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
                            <span
                                x-text="memberDecisions['{{ $m->id }}'] ? 'Edit Action' : 'Process Action'"></span>
                        </button>
                    </div>
                    @endif

                    {{-- Approver: Process Member Action (only if member verified & eligible) --}}
                    @if ($canApproverProcessMember)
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
                    @if ($isApprover && $mEligible && $mRoleId === 20 && $mReverted === 1)
                    <div class="w-full border-t border-orange-100 pt-3 mt-2">
                        <span
                            class="inline-flex items-center gap-2 px-3 py-1.5 text-xs font-bold text-orange-700 bg-orange-50 border border-orange-200 rounded-xl">
                            <i class="fas fa-undo"></i> This member has been reverted — awaiting re-verification
                        </span>
                    </div>
                    @endif

                    {{-- Already approved/rejected badge for approver --}}
                    @if ($isApprover && $mEligible && ($mRoleId === 30 || $mRoleId === -30))
                    <div class="w-full border-t border-gray-100 pt-3 mt-2">
                        <span
                            class="inline-flex items-center gap-2 px-3 py-1.5 text-xs font-bold {{ $mRoleId === 30 ? 'text-emerald-700 bg-emerald-50 border-emerald-200' : 'text-red-700 bg-red-50 border-red-200' }} border rounded-xl">
                            <i class="fas {{ $mRoleId === 30 ? 'fa-check-double' : 'fa-ban' }}"></i>
                            {{ $mBadgeLabel }}
                        </span>
                    </div>
                    @endif
                </div>

                {{-- Interactive Tabs Selector --}}
                <div
                    class="flex flex-wrap border-b border-gray-100 dark:border-gray-700 bg-gray-50/20 px-4 text-xs font-medium text-gray-500">
                    @foreach ([
                    'family_identity' => 'A. Family Identity',
                    'ration_card' => 'B. Ration Card/ Food Subsidy',
                    'assets' => 'C. Assets',
                    'income_profession' => 'D. Income/Profession',
                    'other_identity' => 'E. Other Identity Documents',
                    'social_status' => 'F. Social Status and Dependents',
                    'benefits' => 'G. Benefits',
                    'documents' => 'H. Uploaded Documents',
                    ] as $tabKey => $tabLabel)
                    <button @click="activeMemberTab['{{ $memberIdKey }}'] = '{{ $tabKey }}'"
                        :class="activeMemberTab['{{ $memberIdKey }}'] === '{{ $tabKey }}' ?
                                'border-{{ $isApprover ? 'emerald' : 'violet' }}-600 text-{{ $isApprover ? 'emerald' : 'violet' }}-600 font-bold border-b-2' :
                                'border-transparent hover:text-gray-700 hover:border-gray-300'"
                        class="px-4 py-3 transition duration-150">
                        {{ $tabLabel }}
                    </button>
                    @endforeach
                </div>

                {{-- Tab Contents --}}
                <div class="p-6">

                    {{-- A. Family Identity --}}
                    <div x-show="activeMemberTab['{{ $memberIdKey }}'] === 'family_identity'"
                        class="grid grid-cols-1 md:grid-cols-3 gap-6 text-xs">
                        <div class="space-y-4">
                            <h5 class="text-xs font-bold text-gray-400 uppercase tracking-wide border-b pb-2">Basic
                                Details</h5>
                            <div>
                                <span class="text-gray-400 block mb-0.5">Name</span>
                                <span
                                    class="font-bold text-gray-800 dark:text-gray-200 block">{{ $m->member_name ?? '—' }}</span>
                            </div>
                            <div>
                                <span class="text-gray-400 block mb-0.5">Date of Birth & Age</span>
                                <span
                                    class="font-bold text-gray-800 dark:text-gray-200 block">{{ $m->date_of_birth ? \Carbon\Carbon::parse($m->date_of_birth)->format('d M Y') : '—' }}
                                    ({{ $calcAge($m->date_of_birth) }} Yrs)</span>
                            </div>
                            <div>
                                <span class="text-gray-400 block mb-0.5">Gender</span>
                                <span
                                    class="font-bold text-gray-800 dark:text-gray-200 block">{{ $m->gender ?? '—' }}</span>
                            </div>
                        </div>
                        <div class="space-y-4">
                            <h5 class="text-xs font-bold text-gray-400 uppercase tracking-wide border-b pb-2">Contact &
                                Relation</h5>
                            <div>
                                <span class="text-gray-400 block mb-0.5">Mobile Number</span>
                                <span
                                    class="font-bold text-gray-800 dark:text-gray-200 block">{{ $m->mobile_no ?? '—' }}</span>
                            </div>
                            <div>
                                <span class="text-gray-400 block mb-0.5">Relation with Head of Family</span>
                                <span
                                    class="font-bold text-gray-800 dark:text-gray-200 block">{{ $m->is_hof ? 'Self' : $m->relation_with_head_of_family ?? '—' }}</span>
                            </div>
                            <div>
                                <span class="text-gray-400 block mb-0.5">Category</span>
                                <span
                                    class="font-bold text-gray-800 dark:text-gray-200 block">{{ $m->social_category ?? '—' }}</span>
                            </div>
                        </div>
                        <div class="space-y-4">
                            <h5 class="text-xs font-bold text-gray-400 uppercase tracking-wide border-b pb-2">Identity
                                Details</h5>
                            <div>
                                <span class="text-gray-400 block mb-0.5">Aadhaar Number</span>
                                <div class="flex items-center gap-2">
                                    <span class="font-mono text-sm font-bold text-gray-800 dark:text-gray-200"
                                        x-text="aadhaarVisible['{{ $memberIdKey }}'] ? '{{ $fullAadhaar($m->aadhaar_no) }}' : '{{ $maskAadhaar($m->aadhaar_no) }}'">
                                    </span>
                                    <button type="button"
                                        @click="aadhaarVisible['{{ $memberIdKey }}'] = !aadhaarVisible['{{ $memberIdKey }}']"
                                        class="inline-flex items-center gap-1 px-2 py-1 text-[10px] font-semibold rounded-lg border border-gray-300 text-gray-600 hover:bg-gray-50 transition"
                                        :title="aadhaarVisible['{{ $memberIdKey }}'] ? 'Hide Aadhaar' : 'Unmask Aadhaar'">
                                        <i
                                            :class="aadhaarVisible['{{ $memberIdKey }}'] ? 'fas fa-eye-slash' : 'fas fa-eye'"></i>
                                        <span
                                            x-text="aadhaarVisible['{{ $memberIdKey }}'] ? 'Hide' : 'Unmask'"></span>
                                    </button>
                                </div>
                            </div>
                            <div>
                                <span class="text-gray-400 block mb-0.5">EPIC (Voter Card) No</span>
                                <span
                                    class="font-mono font-bold text-gray-800 dark:text-gray-200 block">{{ $m->epic_no ?? '—' }}</span>
                            </div>
                            <div>
                                <span class="text-gray-400 block mb-0.5">Assembly & Part No</span>
                                <span
                                    class="font-bold text-gray-800 dark:text-gray-200 block">{{ $getAssemblyName($m->assembly_constituency_no) }}
                                    (Part: {{ $m->part_no ?? '—' }})</span>
                            </div>
                        </div>
                    </div>

                    {{-- B. Ration Card/ Food Subsidy --}}
                    <div x-show="activeMemberTab['{{ $memberIdKey }}'] === 'ration_card'"
                        class="grid grid-cols-1 md:grid-cols-2 gap-6 text-xs">
                        <div class="space-y-4">
                            <h5 class="text-xs font-bold text-gray-400 uppercase tracking-wide border-b pb-2">Ration
                                Card Details</h5>
                            <div>
                                <span class="text-gray-400 block mb-0.5">Has Digital Ration Card?</span>
                                <span class="inline-flex items-center gap-1 font-bold">
                                    @if ($m->has_digital_ration_card ?? false)
                                    <i class="fas fa-check-circle text-emerald-500"></i> Yes
                                    @else
                                    <i class="fas fa-times-circle text-gray-400"></i> No
                                    @endif
                                </span>
                            </div>
                            @if ($m->has_digital_ration_card ?? false)
                            <div>
                                <span class="text-gray-400 block mb-0.5">Digital Ration Card No</span>
                                <span
                                    class="font-mono font-bold text-gray-800 dark:text-gray-200 block">{{ $m->ration_card_no ?? '—' }}</span>
                            </div>
                            <div>
                                <span class="text-gray-400 block mb-0.5">Type of Card</span>
                                <span
                                    class="font-bold text-gray-800 dark:text-gray-200 block">{{ $m->ration_card_type ?? '—' }}</span>
                            </div>
                            @endif
                        </div>
                    </div>

                    {{-- C. Assets --}}
                    <div x-show="activeMemberTab['{{ $memberIdKey }}'] === 'assets'"
                        class="grid grid-cols-1 md:grid-cols-3 gap-6 text-xs">
                        <div class="space-y-4">
                            <h5 class="text-xs font-bold text-gray-400 uppercase tracking-wide border-b pb-2">Real
                                Estate / Pucca Rooms</h5>
                            <div>
                                <span class="text-gray-400 block mb-0.5">Has 3 or More Pucca Rooms?</span>
                                <span class="inline-flex items-center gap-1.5 font-bold">
                                    @if ($m->has_three_pucca_rooms)
                                    <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
                                    <span class="text-amber-700">YES (Exclusion Trigger)</span>
                                    @else
                                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                                    <span class="text-emerald-700">NO (Eligible)</span>
                                    @endif
                                </span>
                            </div>
                            <h5 class="text-xs font-bold text-gray-400 uppercase tracking-wide border-b pb-2 mt-4">Land
                                & Agriculture</h5>
                            <div>
                                <span class="text-gray-400 block mb-0.5">Owns Agricultural / Residential Land?</span>
                                <span class="inline-flex items-center gap-1.5 font-bold">
                                    @if ($m->owns_land ?? false)
                                    <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
                                    <span class="text-amber-700">YES</span>
                                    @else
                                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                                    <span class="text-emerald-700">NO</span>
                                    @endif
                                </span>
                            </div>
                            @if (($m->owns_land ?? false) && !empty($m->landholding_size_decimals))
                            <div>
                                <span class="text-gray-400 block mb-0.5">Landholding Size (in Decimals)</span>
                                <span
                                    class="font-bold text-gray-800 dark:text-gray-200">{{ $m->landholding_size_decimals }}
                                    Decimals</span>
                            </div>
                            @endif
                        </div>
                        <div class="space-y-4">
                            <h5 class="text-xs font-bold text-gray-400 uppercase tracking-wide border-b pb-2">
                                Automobile Ownership</h5>
                            <div>
                                <span class="text-gray-400 block mb-0.5">Owns a motorized non-commercial
                                    4-Wheeler?</span>
                                <span class="inline-flex items-center gap-1.5 font-bold">
                                    @if ($m->has_four_wheeler ?? false)
                                    <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
                                    <span class="text-amber-700">YES (Exclusion)</span>
                                    @else
                                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                                    <span class="text-emerald-700">NO</span>
                                    @endif
                                </span>
                            </div>
                            @if ($m->has_four_wheeler ?? false)
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <span class="text-gray-400 block mb-0.5">Vehicle Count</span>
                                    <span
                                        class="font-bold text-gray-800 dark:text-gray-200">{{ $m->vehicle_count ?? 1 }}</span>
                                </div>
                                <div>
                                    <span class="text-gray-400 block mb-0.5">Vehicle Model</span>
                                    <span
                                        class="font-semibold text-gray-800 dark:text-gray-200">{{ $m->vehicle_model ?? '—' }}</span>
                                </div>
                                <div class="col-span-2">
                                    <span class="text-gray-400 block mb-0.5">Registration Number</span>
                                    <span
                                        class="font-mono font-bold text-gray-800 dark:text-gray-200 uppercase bg-gray-50 px-2 py-0.5 rounded">{{ $m->vehicle_registration_no ?? '—' }}</span>
                                </div>
                            </div>
                            @endif
                        </div>
                        <div class="space-y-4">
                            <h5 class="text-xs font-bold text-gray-400 uppercase tracking-wide border-b pb-2">Health
                                Insurance</h5>
                            <div>
                                <span class="text-gray-400 block mb-0.5">Status of Health Insurance coverage</span>
                                <span class="inline-flex items-center gap-1.5 font-bold">
                                    @if ($m->has_health_insurance ?? false)
                                    <span class="w-2.5 h-2.5 bg-emerald-500 rounded-full"></span>
                                    <span class="text-emerald-700 font-bold">Covered</span>
                                    @else
                                    <span class="w-2.5 h-2.5 bg-gray-300 rounded-full"></span>
                                    <span class="text-gray-500 font-medium">Not Covered</span>
                                    @endif
                                </span>
                            </div>
                            @if ($m->has_health_insurance ?? false)
                            <div class="border-t pt-2 mt-2">
                                <div>
                                    <span class="text-gray-400 block mb-0.5">Insurance Type</span>
                                    <span
                                        class="font-bold text-gray-800 dark:text-gray-200">{{ $m->health_insurance_type ?? '—' }}</span>
                                </div>
                                @if (($m->health_insurance_type ?? '') === 'Government' || isset($m->swasthya_sathi_urn))
                                <div class="mt-2">
                                    <span class="text-gray-400 block mb-0.5">Swasthya Sathi URN No.</span>
                                    <span
                                        class="font-mono font-bold text-gray-800 dark:text-gray-200">{{ $m->swasthya_sathi_urn ?? '—' }}</span>
                                </div>
                                @endif
                            </div>
                            @endif
                        </div>
                    </div>

                    {{-- D. Income/Profession --}}
                    <div x-show="activeMemberTab['{{ $memberIdKey }}'] === 'income_profession'"
                        class="grid grid-cols-1 md:grid-cols-3 gap-6 text-xs">
                        <div class="space-y-4">
                            <h5 class="text-xs font-bold text-gray-400 uppercase tracking-wide border-b pb-2">Income &
                                Tax</h5>
                            <div>
                                <span class="text-gray-400 block mb-0.5">Pay Income Tax or Professional Tax?</span>
                                <span
                                    class="inline-flex items-center gap-1 font-bold {{ $m->pays_income_or_professional_tax ?? false ? 'text-amber-600' : 'text-gray-500' }}">
                                    @if ($m->pays_income_or_professional_tax ?? false)
                                    <i class="fas fa-check-circle text-amber-500"></i> Yes
                                    @else
                                    No
                                    @endif
                                </span>
                            </div>
                            <div>
                                <span class="text-gray-400 block mb-0.5">Total Annual Family Income (INR)</span>
                                <span
                                    class="font-extrabold text-sm text-emerald-600 dark:text-emerald-400">₹{{ number_format($m->gross_annual_income ?? 0) }}</span>
                            </div>
                            <div class="border-t pt-2 mt-2">
                                <span class="text-gray-400 block mb-0.5">PAN Card</span>
                                @if ($m->pan_no)
                                <span class="font-mono font-bold text-indigo-600 block uppercase">
                                    {{ $m->pan_no }}
                                </span>
                                @else
                                <span class="font-bold text-gray-500">No PAN Available</span>
                                @endif
                            </div>
                        </div>
                        <div class="space-y-4">
                            <h5 class="text-xs font-bold text-gray-400 uppercase tracking-wide border-b pb-2">
                                Employment Details</h5>
                            <div>
                                <span class="text-gray-400 block mb-0.5">Nature of employment</span>
                                <span
                                    class="font-semibold text-gray-800 dark:text-gray-200 block">{{ $m->govt_employment_type ?? 'None / Unemployed' }}</span>
                            </div>
                            <div>
                                <span class="text-gray-400 block mb-0.5">Educational Qualification</span>
                                <span
                                    class="font-semibold text-gray-800 dark:text-gray-200 block">{{ $m->highest_qualification ?? '—' }}</span>
                            </div>
                            <div class="border-t pt-2 mt-2">
                                <span class="text-gray-400 block mb-0.5">Registered under GST?</span>
                                <span
                                    class="inline-flex items-center gap-1 font-bold {{ $m->is_registered_gst ?? false ? 'text-amber-600' : 'text-gray-500' }}">
                                    @if ($m->is_registered_gst ?? false)
                                    <i class="fas fa-check-circle text-amber-500"></i> Yes (GSTIN: <span
                                        class="font-mono">{{ $m->gstin ?? '—' }}</span>)
                                    @else
                                    No
                                    @endif
                                </span>
                            </div>
                        </div>
                        <div class="space-y-4">
                            <h5 class="text-xs font-bold text-gray-400 uppercase tracking-wide border-b pb-2">Posts &
                                Pensions</h5>
                            <div>
                                <span class="text-gray-400 block mb-0.5">Constitutional Posts (Ministers, MPs, MLAs,
                                    Local bodies)?</span>
                                <span class="inline-flex items-center gap-1.5 font-bold">
                                    @if ($m->holds_constitutional_post ?? false)
                                    <span class="w-2.5 h-2.5 rounded-full bg-amber-500 animate-ping"></span>
                                    <span class="text-amber-700 font-extrabold">YES (Exclusion)</span>
                                    @else
                                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                                    <span class="text-emerald-700">NO</span>
                                    @endif
                                </span>
                            </div>
                            <div>
                                <span class="text-gray-400 block mb-0.5">Are you a government pensioner?</span>
                                <span class="inline-flex items-center gap-1.5 font-bold">
                                    @if ($m->is_govt_pensioner ?? false)
                                    <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
                                    <span class="text-amber-700 font-extrabold">YES (Exclusion)</span>
                                    @else
                                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                                    <span class="text-emerald-700">NO</span>
                                    @endif
                                </span>
                            </div>
                        </div>
                    </div>

                    {{-- E. Other Identity Documents --}}
                    <div x-show="activeMemberTab['{{ $memberIdKey }}'] === 'other_identity'"
                        class="grid grid-cols-1 md:grid-cols-2 gap-6 text-xs">
                        <div class="space-y-4">
                            <h5 class="text-xs font-bold text-gray-400 uppercase tracking-wide border-b pb-2">
                                Additional Declarations</h5>
                            <div>
                                <span class="text-gray-400 block mb-0.5">Have you applied under CAA?</span>
                                <span
                                    class="font-bold text-gray-800 dark:text-gray-200 block">{{ $m->caa_applied ?? ($m->caa_status ?? 'No') }}</span>
                            </div>
                            <div>
                                <span class="text-gray-400 block mb-0.5">If Deleted in SIR 2026, whether case pending
                                    in Tribunal?</span>
                                <span
                                    class="font-bold text-gray-800 dark:text-gray-200 block">{{ $m->sir_tribunal_pending ?? ($m->sir_status ?? 'No') }}</span>
                            </div>
                        </div>
                    </div>

                    {{-- F. Social Status and Dependents --}}
                    <div x-show="activeMemberTab['{{ $memberIdKey }}'] === 'social_status'"
                        class="grid grid-cols-1 md:grid-cols-2 gap-6 text-xs">
                        <div class="space-y-4">
                            <h5 class="text-xs font-bold text-gray-400 uppercase tracking-wide border-b pb-2">
                                Children's Details</h5>
                            <div>
                                <span class="text-gray-400 block mb-0.5">Attending School Details:</span>
                                @if (!empty($m->school_name))
                                <div class="bg-gray-50 p-2 rounded border">
                                    <div class="grid grid-cols-2 gap-2">
                                        <div><span class="text-gray-500">Grade:</span> <span
                                                class="font-bold">{{ $m->school_grade ?? '—' }}</span></div>
                                        <div><span class="text-gray-500">Type:</span> <span
                                                class="font-bold">{{ $m->school_type ?? '—' }}</span></div>
                                        <div class="col-span-2"><span class="text-gray-500">School Name:</span>
                                            <span class="font-bold">{{ $m->school_name }}</span>
                                        </div>
                                    </div>
                                </div>
                                @else
                                <span class="font-bold text-gray-500 block">Not Applicable / Not Provided</span>
                                @endif
                            </div>
                            <div class="mt-4">
                                <span class="text-gray-400 block mb-0.5">Child's vaccination status:</span>
                                @if (isset($m->vaccination_status) &&
                                $m->vaccination_status !== 'Not applicable' &&
                                $m->vaccination_status !== '' &&
                                $m->vaccination_status !== null)
                                <span class="font-bold text-gray-800 block">{{ $m->vaccination_status }}</span>
                                @if (!empty($m->vaccination_card_id))
                                <span class="text-gray-500 mt-1 block">Card ID: <span
                                        class="font-bold">{{ $m->vaccination_card_id }}</span></span>
                                @endif
                                @else
                                <span class="font-bold text-gray-500 block">Not Applicable / Not Provided</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- G. Benefits --}}
                    <div x-show="activeMemberTab['{{ $memberIdKey }}'] === 'benefits'"
                        class="grid grid-cols-1 md:grid-cols-2 gap-6 text-xs">
                        <div class="space-y-4">
                            <h5 class="text-xs font-bold text-gray-400 uppercase tracking-wide border-b pb-2">
                                Government Schemes</h5>
                            <div>
                                <span class="text-gray-400 block mb-0.5">Receiving any benefits under Government
                                    Schemes through DBT?</span>
                                <span class="inline-flex items-center gap-1 font-bold">
                                    @if ($m->has_dbt_benefits ?? false)
                                    <i class="fas fa-check-circle text-emerald-500"></i> Yes
                                    @else
                                    <i class="fas fa-times-circle text-gray-400"></i> No
                                    @endif
                                </span>
                            </div>
                            @if (($m->has_dbt_benefits ?? false) && !empty($m->dbt_benefits))
                            <div class="bg-gray-50 p-2 rounded border mt-2">
                                <span class="text-gray-500 block mb-1">Schemes:</span>
                                <ul class="list-disc list-inside">
                                    @php
                                    $benefits = is_string($m->dbt_benefits)
                                    ? json_decode($m->dbt_benefits, true)
                                    : (is_array($m->dbt_benefits)
                                    ? $m->dbt_benefits
                                    : []);
                                    @endphp
                                    @if (is_array($benefits) && count($benefits) > 0)
                                    @foreach ($benefits as $benefit)
                                    @if (is_array($benefit) && isset($benefit['scheme_name']))
                                    <li class="font-bold text-gray-700">{{ $benefit['scheme_name'] }}
                                    </li>
                                    @elseif(is_string($benefit))
                                    <li class="font-bold text-gray-700">{{ $benefit }}</li>
                                    @endif
                                    @endforeach
                                    @else
                                    <li class="text-gray-400">No schemes listed</li>
                                    @endif
                                </ul>
                            </div>
                            @endif
                        </div>
                        <div class="space-y-4">
                            <h5 class="text-xs font-bold text-gray-400 uppercase tracking-wide border-b pb-2">Annapurna
                                Yojana</h5>
                            <div>
                                <span class="text-gray-400 block mb-0.5">Are you applying for Annapurna Yojana?</span>
                                <span class="inline-flex items-center gap-1 font-bold">
                                    @if ($m->applying_for_annapurna_bhandar ?? false)
                                    <i class="fas fa-check-circle text-emerald-500"></i> Yes
                                    @else
                                    <i class="fas fa-times-circle text-gray-400"></i> No
                                    @endif
                                </span>
                            </div>
                        </div>
                    </div>

                    {{-- H. Uploaded Documents --}}
                    <div x-show="activeMemberTab['{{ $memberIdKey }}'] === 'documents'"
                        class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 text-xs">
                        @php
                        $mDocs = $memberDocuments[$m->id] ?? [];
                        @endphp
                        @if (empty($mDocs))
                        <div
                            class="col-span-full text-center text-gray-500 font-bold py-8 bg-gray-50 rounded-xl border border-dashed border-gray-200">
                            <i class="fas fa-folder-open text-3xl mb-2 text-gray-300"></i><br>
                            No Documents Uploaded
                        </div>
                        @else
                        @foreach ($mDocs as $docTypeId => $responseId)
                        @php
                        $docName =
                        collect($documentMaster)->firstWhere('doc_type_id', $docTypeId)['doc_name'] ??
                        'Document (' . $docTypeId . ')';
                        $viewUrl = route('annapurna-yojana.document', ['documentId' => $responseId]);
                        @endphp
                        <div
                            class="bg-gray-50 dark:bg-gray-800 p-4 rounded-xl border border-gray-100 dark:border-gray-700 flex flex-col justify-between space-y-3">
                            <h5
                                class="text-[10px] font-bold text-gray-500 uppercase tracking-wide border-b border-gray-200 dark:border-gray-600 pb-2">
                                <i class="fas fa-file-alt mr-1"></i> {{ $docName }}
                            </h5>
                            <div class="flex items-center gap-3">
                                <span class="text-xs text-green-600 font-bold"><i
                                        class="fas fa-check-circle"></i> Uploaded</span>
                                <button type="button" @click.prevent="openDocViewer('{{ $viewUrl }}')"
                                    class="text-blue-600 underline text-xs font-medium hover:text-blue-800 transition">
                                    <i class="fas fa-eye"></i> View
                                </button>
                                <a href="{{ $viewUrl }}" download
                                    class="text-blue-600 underline text-xs font-medium hover:text-blue-800 transition">
                                    <i class="fas fa-download"></i> Download
                                </a>
                            </div>
                        </div>
                        @endforeach
                        @endif
                    </div>

                </div>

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
                {{-- Accept --}}
                <button @click="showAcceptModal = true"
                    class="inline-flex items-center gap-2 px-6 py-2.5 text-sm font-bold text-white
                               bg-gradient-to-r from-blue-500 to-indigo-600 rounded-xl
                               hover:from-blue-600 hover:to-indigo-700 shadow-lg shadow-blue-500/20 transition">
                    <i class="fas fa-check-circle text-base"></i>
                    Accept the Application
                </button>

                {{-- Revert --}}
                <button @click="showRevertFamilyModal = true"
                    class="inline-flex items-center gap-2 px-6 py-2.5 text-sm font-bold text-white
                               bg-gradient-to-r from-amber-500 to-orange-600 rounded-xl
                               hover:from-amber-600 hover:to-orange-700 shadow-lg shadow-amber-500/20 transition">
                    <i class="fas fa-undo text-base"></i>
                    Revert the Application
                </button>

                {{-- Recommend for Enquiry --}}
                <button @click="showRecommendEnquiryModal = true"
                    class="inline-flex items-center gap-2 px-6 py-2.5 text-sm font-bold text-white
                               bg-gradient-to-r from-purple-500 to-violet-600 rounded-xl
                               hover:from-purple-600 hover:to-violet-700 shadow-lg shadow-purple-500/20 transition">
                    <i class="fas fa-search text-base"></i>
                    Recommend for Enquiry
                </button>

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

    {{-- ── ACCEPT FAMILY MODAL ── --}}

    <div x-show="showAcceptModal" x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm">
        <div class="relative w-full max-w-md mx-4">
            <form action="{{ route('annapurna-yojana.accept-family') }}" method="POST"
                class="bg-white dark:bg-gray-800 rounded-3xl shadow-2xl overflow-hidden">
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
                        <textarea name="remarks" rows="3" placeholder="Add any remarks about the family application acceptance..."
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
                    <button type="submit"
                        class="px-6 py-2 text-xs font-bold text-white rounded-xl shadow-md transition bg-gradient-to-r from-blue-500 to-indigo-600 hover:from-blue-600 hover:to-indigo-700">
                        Confirm Accept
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
                class="bg-white dark:bg-gray-800 rounded-3xl shadow-2xl overflow-hidden">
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
                        <p class="text-xs mt-1 text-rose-700">Rejecting will mark the entire family application and all
                            members as REJECTED. You cannot undo this.</p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-rose-600 uppercase tracking-wide mb-1">
                            Rejection Reason <span class="text-rose-500">*</span>
                        </label>
                        <textarea name="remarks" rows="3" required
                            placeholder="Provide a clear, detailed reason for rejection (required)..."
                            class="w-full text-xs p-3.5 border border-rose-200 rounded-2xl focus:ring-rose-500 focus:border-rose-500 block shadow-sm"></textarea>
                    </div>
                </div>
                {{-- Footer --}}
                <div
                    class="flex items-center justify-end p-5 border-t border-gray-100 dark:border-gray-700 bg-slate-50/50 gap-2">
                    <button type="button" @click="showRejectFamilyModal = false"
                        class="px-5 py-2 text-xs font-semibold text-gray-500 bg-white border rounded-xl hover:bg-gray-100 transition">
                        Cancel
                    </button>
                    <button type="submit"
                        class="px-6 py-2 text-xs font-bold text-white rounded-xl shadow-md transition bg-gradient-to-r from-rose-500 to-red-600 hover:from-rose-600 hover:to-red-700"
                        onclick="return confirm('Are you SURE you want to REJECT this entire family application?')">
                        Confirm Reject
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
                class="bg-white dark:bg-gray-800 rounded-3xl shadow-2xl overflow-hidden">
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
                        <p class="text-xs mt-1 text-amber-700">Reverting will send the entire family application back
                            to the Operator for editing. You must provide a reversion reason.</p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-amber-600 uppercase tracking-wide mb-1">
                            Reversion Reason <span class="text-rose-500">*</span>
                        </label>
                        <textarea name="remarks" rows="3" required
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
                    <button type="submit"
                        class="px-6 py-2 text-xs font-bold text-white rounded-xl shadow-md transition bg-gradient-to-r from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700">
                        Confirm Revert
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- ── RECOMMEND FOR ENQUIRY MODAL ── --}}
    <div x-show="showRecommendEnquiryModal" x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm">
        <div class="relative w-full max-w-md mx-4">
            <form action="{{ route('annapurna-yojana.recommend-enquiry') }}" method="POST"
                class="bg-white dark:bg-gray-800 rounded-3xl shadow-2xl overflow-hidden">
                @csrf
                <input type="hidden" name="family_id" value="{{ $family_id }}">
                <input type="hidden" name="lgd_district_code" value="{{ $family->lgd_district_code ?? '' }}">
                {{-- Header --}}
                <div
                    class="flex items-center justify-between p-5 border-b border-gray-100 dark:border-gray-700 bg-purple-50 dark:bg-purple-900/20">
                    <h3 class="text-base font-black text-purple-800 dark:text-purple-300 flex items-center gap-2">
                        <i class="fas fa-search text-purple-500"></i>
                        Recommend for Enquiry
                    </h3>
                    <button type="button" @click="showRecommendEnquiryModal = false"
                        class="p-1.5 text-gray-400 hover:text-gray-600 rounded-full transition">
                        <i class="fas fa-times text-base"></i>
                    </button>
                </div>
                {{-- Body --}}
                <div class="p-6 space-y-4">
                    <div class="bg-purple-50/50 rounded-xl p-4 text-sm text-purple-800 border border-purple-100">
                        <p class="font-semibold flex items-center gap-1"><i
                                class="fas fa-info-circle text-purple-500"></i> Recommend for Enquiry</p>
                        <p class="text-xs mt-1 text-purple-700">This will send the application to the Enquiry Officer.
                            You must provide a reason.</p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-purple-600 uppercase tracking-wide mb-1">
                            Reason <span class="text-rose-500">*</span>
                        </label>
                        <textarea name="remarks" rows="3" required
                            placeholder="Provide a clear reason (required)..."
                            class="w-full text-xs p-3.5 border border-purple-200 rounded-2xl focus:ring-purple-500 focus:border-purple-500 block shadow-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white"></textarea>
                    </div>
                </div>
                {{-- Footer --}}
                <div
                    class="flex items-center justify-end p-5 border-t border-gray-100 dark:border-gray-700 bg-slate-50/50 gap-2">
                    <button type="button" @click="showRecommendEnquiryModal = false"
                        class="px-5 py-2 text-xs font-semibold text-gray-500 bg-white border rounded-xl hover:bg-gray-100 transition">
                        Cancel
                    </button>
                    <button type="submit"
                        class="px-6 py-2 text-xs font-bold text-white rounded-xl shadow-md transition bg-gradient-to-r from-purple-500 to-violet-600 hover:from-purple-600 hover:to-violet-700">
                        Confirm Recommend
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
                @submit="if (actionRole === 'verifier') { $event.preventDefault(); saveMemberDecision(); }"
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
                        <label class="block text-xs font-bold text-gray-500 uppercase tracking-wide mb-1">Select Action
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
                        <label class="block text-xs font-bold text-gray-500 uppercase tracking-wide mb-1">Select Action
                            <span class="text-rose-500">*</span></label>
                        <select :disabled="actionRole !== 'approver'" x-model="actionOpType"
                            @change="onActionChanged(actionOpType)" :required="actionRole === 'approver'"
                            class="w-full text-xs p-3 border rounded-xl border-slate-200 focus:ring-indigo-500 focus:border-indigo-500 block shadow-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                            <option value="">-- Select Process Action --</option>
                            <option value="Approve">Approve Member</option>
                            <option value="Revert">Revert Member</option>
                            <option value="Reject">Reject Member</option>
                        </select>
                    </div>

                    {{-- Remarks Field --}}
                    <div x-show="actionOpType !== ''">
                        <label class="block text-xs font-bold text-gray-500 uppercase tracking-wide mb-1">
                            Remarks <span x-show="remarksRequired" class="text-rose-500">*</span>
                        </label>
                        <textarea name="remarks" rows="3" :required="remarksRequired" x-model="remarks"
                            placeholder="Add remarks explaining your decision..."
                            class="w-full text-xs p-3 border rounded-xl border-slate-200 focus:ring-indigo-500 focus:border-indigo-500 block shadow-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white"></textarea>
                    </div>
                </div>

                {{-- Footer --}}
                <div
                    class="flex items-center justify-end p-5 border-t border-gray-100 dark:border-gray-700 bg-slate-50/50 gap-2">
                    <button type="button" @click="showMemberActionModal = false"
                        class="px-5 py-2 text-xs font-semibold text-gray-500 bg-white border rounded-xl hover:bg-gray-100 transition">
                        Cancel
                    </button>
                    <button type="submit" :disabled="actionUrl === ''"
                        class="px-6 py-2 text-xs font-bold text-white rounded-xl shadow-md transition disabled:opacity-50"
                        :class="actionOpType === 'Verify' || actionOpType === 'Approve' ?
                            'bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 shadow-emerald-500/10' :
                            (actionOpType === 'Revert' ?
                                'bg-gradient-to-r from-orange-500 to-amber-600 hover:from-orange-600 hover:to-amber-700 shadow-orange-500/10' :
                                'bg-gradient-to-r from-rose-500 to-red-600 hover:from-rose-600 hover:to-red-700 shadow-rose-500/10'
                                )">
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
                class="bg-white dark:bg-gray-800 rounded-3xl shadow-2xl overflow-hidden">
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
                    <div
                        class="bg-emerald-50/50 dark:bg-emerald-900/10 rounded-xl p-4 text-xs text-emerald-800 dark:text-emerald-300 border border-emerald-100 dark:border-emerald-800/30">
                        <p class="font-semibold">You are completing the verification for Family
                            #{{ $cons_Family_id }}.</p>
                        <p class="mt-1">Please review the actions selected for all eligible members below before
                            confirming. Once confirmed, this family will be forwarded to the approver level.</p>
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
                    <button type="submit"
                        class="px-6 py-2 text-xs font-bold text-white rounded-xl shadow-md transition bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700">
                        Confirm and Submit
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- ── DOCUMENT VIEWER MODAL ── --}}
    <div x-show="viewDocModal" x-cloak
        class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-900/80 backdrop-blur-sm p-4">
        <div class="relative w-full max-w-4xl h-[90vh] bg-white dark:bg-gray-800 rounded-3xl shadow-2xl flex flex-col overflow-hidden" @click.away="closeDocViewer()">
            {{-- Header --}}
            <div class="flex items-center justify-between p-4 border-b border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-800">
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
                <div x-show="isLoadingDoc" class="absolute inset-0 flex flex-col items-center justify-center bg-gray-100/80 dark:bg-gray-900/80 z-10">
                    <i class="fas fa-circle-notch fa-spin text-4xl text-blue-500 mb-4"></i>
                    <span class="text-sm font-semibold text-gray-600 dark:text-gray-400">Loading document...</span>
                </div>

                <template x-if="docUrlToView">
                    <div class="w-full h-full flex items-center justify-center p-4">
                        <template x-if="docTypeToView.includes('image')">
                            <img :src="docUrlToView" class="max-w-full max-h-full object-contain shadow-md rounded">
                        </template>
                        <template x-if="docTypeToView.includes('pdf')">
                            <iframe :src="docUrlToView" class="w-full h-full border-0 rounded shadow-md"></iframe>
                        </template>
                        <template x-if="!docTypeToView.includes('image') && !docTypeToView.includes('pdf')">
                            <div class="text-center flex flex-col items-center justify-center h-full">
                                <i class="fas fa-file-download text-6xl text-gray-400 mb-4"></i>
                                <p class="text-gray-600 dark:text-gray-400">Preview not available for this file type.</p>
                                <a :href="docUrlToView" download class="mt-4 inline-block px-4 py-2 bg-blue-600 text-white rounded shadow hover:bg-blue-700">
                                    Download File
                                </a>
                            </div>
                        </template>
                    </div>
                </template>
            </div>

            {{-- Footer / Close Button --}}
            <div class="p-4 border-t border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 flex justify-end">
                <button type="button" @click="closeDocViewer()"
                    class="px-6 py-2.5 text-sm font-bold text-white bg-rose-500 hover:bg-rose-600 rounded-xl shadow-md transition flex items-center gap-2">
                    <i class="fas fa-times-circle"></i> Close
                </button>
            </div>
        </div>
    </div>

    </div>
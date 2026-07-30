<div class="w-full space-y-4">
    {{-- Global Livewire Loader --}}
    <x-simple-loader wire:target="searchFamily, processAction" />

    {{-- ── Main Search Card ──────────────────────────────────────────────── --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-orange-100 dark:border-gray-700 overflow-hidden">

        {{-- Gradient Header --}}
        <div class="px-6 py-4 flex flex-wrap items-center justify-between gap-3"
            style="background: linear-gradient(135deg, #ea580c 0%, #f97316 50%, #fb923c 100%);">
            <div class="flex items-center gap-4">
                <i class="fas fa-user-check text-4xl opacity-90 drop-shadow-md text-white"></i>
                <div>
                    <h2 class="text-2xl font-black text-white drop-shadow-md tracking-tight">
                        Approve Rejected Beneficiary
                    </h2>
                    <p class="text-orange-100 text-xs mt-0.5">
                        Search for rejected families and members to approve them or revert their rejection status.
                    </p>
                </div>
            </div>
        </div>

        {{-- Toast messages --}}
        @if (session()->has('success'))
        <div class="mx-6 mt-4 bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl shadow-sm flex items-center gap-3">
            <i class="fas fa-check-circle text-emerald-500"></i>
            <span class="text-sm font-semibold">{{ session('success') }}</span>
        </div>
        @endif
        @if (session()->has('error'))
        <div class="mx-6 mt-4 bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-xl shadow-sm flex items-center gap-3">
            <i class="fas fa-exclamation-circle text-rose-500"></i>
            <span class="text-sm font-semibold">{{ session('error') }}</span>
        </div>
        @endif

        {{-- Search Form --}}
        <div class="p-6">
            <form wire:submit.prevent="searchFamily" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5 uppercase tracking-wide">
                        District <span class="text-rose-500">*</span>
                    </label>
                    <select wire:model.live="district_id" class="w-full text-sm px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white focus:ring-2 focus:ring-orange-400 focus:border-orange-400 transition disabled:bg-gray-100 disabled:text-gray-500 disabled:cursor-not-allowed dark:disabled:bg-gray-800" required @disabled($hasSearched || $isDistrictLocked)>
                        <option value="">-- Select District --</option>
                        @foreach ($districts as $dist)
                        <option value="{{ $dist->lgd_code }}">{{ $dist->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5 uppercase tracking-wide">
                        Search By <span class="text-rose-500">*</span>
                    </label>
                    <select wire:model.live="search_type" class="w-full text-sm px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white focus:ring-2 focus:ring-orange-400 focus:border-orange-400 transition disabled:bg-gray-100 disabled:text-gray-500 disabled:cursor-not-allowed dark:disabled:bg-gray-800" required @disabled($hasSearched)>
                        <option value="">-- Select Type --</option>
                        <option value="aadhaar">Aadhaar No</option>
                        <option value="mobile">Mobile No</option>
                        <option value="app_id">Application ID</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5 uppercase tracking-wide">
                        @if($search_type === 'aadhaar')
                        Aadhaar No
                        @elseif($search_type === 'mobile')
                        Mobile No
                        @elseif($search_type === 'app_id')
                        Application ID
                        @else
                        Search Value
                        @endif
                        <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" wire:model="search_value" class="w-full text-sm px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white focus:ring-2 focus:ring-orange-400 focus:border-orange-400 transition disabled:bg-gray-100 disabled:text-gray-500 disabled:cursor-not-allowed dark:disabled:bg-gray-800"
                        placeholder="Enter @if($search_type === 'aadhaar') Aadhaar @elseif($search_type === 'mobile') Mobile @elseif($search_type === 'app_id') Application ID @else value @endif..."
                        required @disabled($hasSearched)>
                </div>

                <div class="flex gap-2">
                    <button type="submit" @disabled($hasSearched) class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 text-sm font-bold text-white rounded-xl shadow-md transition disabled:opacity-75 disabled:cursor-not-allowed" style="background: linear-gradient(135deg, #ea580c, #c2410c);">
                        <i class="fas fa-search"></i> {{ $hasSearched ? 'Searched' : 'Search Family' }}
                    </button>
                    @if($hasSearched)
                    <button type="button" wire:click="resetSearch(true)" class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 text-sm font-bold text-gray-700 bg-gray-100 border border-gray-300 rounded-xl shadow-sm hover:bg-gray-200 transition">
                        <i class="fas fa-undo"></i> Reset
                    </button>
                    @endif
                </div>
            </form>
        </div>

        {{-- Data Table --}}
        @if ($hasSearched && $district_id)
        <div class="border-t border-orange-100 dark:border-gray-700">
            <div class="px-6 py-4 bg-orange-50/40 dark:bg-gray-900/40 border-b border-orange-100 dark:border-gray-700 flex justify-between items-center">
                <h3 class="font-bold text-orange-800 dark:text-orange-400">
                    <i class="fas fa-users mr-2"></i> Family Members
                </h3>
                <div class="flex items-center gap-3">
                    @if($applicantData)
                    <span class="text-sm font-semibold text-gray-600 bg-white px-3 py-1 rounded-full shadow-sm border border-gray-200">
                        App ID: {{ str_pad($applicantData->created_by_dist_code, 3, '0', STR_PAD_LEFT) }}{{ $applicantData->app_serial }}
                    </span>
                    @endif
                </div>
            </div>

            <div class="overflow-x-auto w-full">
                <table class="w-full text-sm text-left text-gray-600 dark:text-gray-300">
                    <thead>
                        <tr class="bg-orange-500 dark:bg-orange-600 text-xs text-white uppercase tracking-wider border-b border-orange-600 dark:border-orange-700">
                            <th class="px-6 py-4 font-bold whitespace-nowrap">Member Name</th>
                            <th class="px-6 py-4 font-bold whitespace-nowrap">Mobile No</th>
                            <th class="px-6 py-4 font-bold whitespace-nowrap">Aadhaar No</th>
                            <th class="px-6 py-4 font-bold whitespace-nowrap">Current Role / Status</th>
                            <th class="px-6 py-4 font-bold whitespace-nowrap text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700 bg-white dark:bg-gray-800">
                        @forelse ($familyMembers as $member)
                        <tr wire:key="member-{{ $member->id }}" class="hover:bg-orange-50/40 dark:hover:bg-orange-900/10 transition-colors duration-150">
                            <td class="px-6 py-4 font-semibold text-gray-900 dark:text-gray-100 whitespace-nowrap">
                                {{ $member->member_name }}
                            </td>
                            <td class="px-6 py-4 text-gray-600 dark:text-gray-300 whitespace-nowrap">
                                {{ $member->mobile_no ?? '—' }}
                            </td>
                            <td class="px-6 py-4 font-mono text-gray-600 dark:text-gray-300 whitespace-nowrap">
                                {{ $member->aadhaar_no ?? '—' }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium 
                                    @if(in_array($member->next_level_role_id, [-100, -101, -102, -103])) bg-rose-100 text-rose-800 
                                    @elseif($member->next_level_role_id == 30) bg-emerald-100 text-emerald-800
                                    @else bg-gray-100 text-gray-800 @endif">
                                    {{ $member->application_status }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right whitespace-nowrap">
                                @if (in_array($member->next_level_role_id, [-100, -101, -102, -103]))
                                    @php
                                        $isMemberHof = $member->is_hof || strcasecmp(trim($member->relation_with_head_of_family ?? ''), 'self') === 0;
                                        $hofExists = false;
                                        foreach ($familyMembers as $m) {
                                            $mIsHof = $m->is_hof || strcasecmp(trim($m->relation_with_head_of_family ?? ''), 'self') === 0;
                                            if ($mIsHof) {
                                                $hofExists = true;
                                                break;
                                            }
                                        }
                                        $showButton = !$isWholeFamilyRejected || ($hofExists ? $isMemberHof : $loop->first);
                                    @endphp
                                    @if ($showButton)
                                        @if(App\Helpers\WorkFlowPermissionHelper::canAyModifyStatus())
                                        <button type="button"
                                            wire:click="openModal('{{ $member->id }}')"
                                            wire:loading.attr="disabled"
                                            wire:target="openModal('{{ $member->id }}')"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-white bg-orange-500 border border-orange-600 rounded-lg hover:bg-orange-600 transition shadow-sm disabled:opacity-75 disabled:cursor-not-allowed">
                                            <i class="fas fa-edit" wire:loading.class="fa-spinner fa-spin" wire:loading.class.remove="fa-edit" wire:target="openModal('{{ $member->id }}')"></i>
                                            Modify Status
                                        </button>
                                        @else
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-bold text-rose-600 bg-rose-50 border border-rose-200 rounded-md shadow-sm">
                                            <i class="fas fa-lock"></i> No Permission
                                        </span>
                                        @endif
                                    @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-bold text-orange-600 bg-orange-50 border border-orange-200 rounded-md shadow-sm">
                                        <i class="fas fa-users"></i> Under Family Action
                                    </span>
                                    @endif
                                @else
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-bold text-blue-600 bg-blue-50 border border-blue-200 rounded-md shadow-sm">
                                    <i class="fas fa-info-circle"></i> No Action Needed
                                </span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="px-6 py-14 text-center">
                                <div class="flex flex-col items-center justify-center space-y-3">
                                    <div class="w-14 h-14 flex items-center justify-center rounded-full bg-gray-50 border border-gray-100">
                                        <i class="fas fa-folder-open text-gray-300 text-xl"></i>
                                    </div>
                                    <span class="font-medium text-sm text-gray-400">No family members found for this application.</span>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
                @if(count($familyMembers) > 0)
                @php
                $hasRejected = collect($familyMembers)->contains(function($m) {
                return in_array($m->next_level_role_id ?? null, [-100, -101, -102, -103]);
                });
                @endphp
                @if(!$hasRejected)
                <div class="px-6 py-4 bg-rose-50 border-t border-rose-100 flex items-center justify-center gap-3">
                    <i class="fas fa-exclamation-circle text-rose-500 text-lg"></i>
                    <span class="text-rose-800 text-sm font-semibold">No rejected beneficiary found in this family.</span>
                </div>
                @endif
                @endif
            </div>
        </div>
        @endif
    </div>

    {{-- ── Action Modal ───────────────────────────────────── --}}
    <div x-data="{ showActionModal: @entangle('showActionModal') }"
        x-show="showActionModal" x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm">
        <div class="relative w-full max-w-md mx-4" @click.away="showActionModal = false">
            <div class="bg-white dark:bg-gray-800 rounded-3xl shadow-2xl overflow-hidden border border-orange-100">

                {{-- Modal Header --}}
                <div class="flex items-center justify-between p-5 border-b border-orange-100 dark:border-gray-700"
                    style="background: linear-gradient(135deg, #ea580c 0%, #c2410c 100%);">
                    <h3 class="text-base font-black text-white flex items-center gap-2">
                        <i class="fas fa-tools opacity-80"></i>
                        Modify Member Status
                    </h3>
                    <button type="button" @click="showActionModal = false;"
                        class="p-1.5 text-white/70 hover:text-white rounded-full transition">
                        <i class="fas fa-times text-base"></i>
                    </button>
                </div>

                {{-- Modal Body --}}
                <div class="p-6 space-y-4">
                    <p class="text-sm text-gray-700 dark:text-gray-300">
                        Please select an action and provide remarks.
                    </p>

                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5 uppercase tracking-wide">
                            Action Type <span class="text-rose-500">*</span>
                        </label>
                        <select wire:model.live="modalActionType" class="w-full text-sm px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white focus:ring-2 focus:ring-orange-400 focus:border-orange-400 transition">
                            <option value="approve">Approve (Reject to Approve)</option>
                            <option value="enquiry">Send to Enquiry (Reject to Enquiry)</option>
                        </select>
                        @error('modalActionType') <span class="text-xs text-rose-500">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5 uppercase tracking-wide">
                            Remarks <span class="text-rose-500">*</span>
                        </label>
                        <textarea wire:model="remarks" rows="3" class="w-full text-sm px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white focus:ring-2 focus:ring-orange-400 focus:border-orange-400 transition" placeholder="Enter remarks here..." required></textarea>
                        @error('remarks') <span class="text-xs text-rose-500">{{ $message }}</span> @enderror
                    </div>

                </div>

                {{-- Modal Footer --}}
                <div class="flex items-center justify-end px-5 py-4 border-t border-gray-100 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-800 gap-2">
                    <button type="button" @click="showActionModal = false;"
                        class="px-5 py-2 text-xs font-semibold text-gray-600 bg-white border border-gray-300 rounded-xl hover:bg-gray-50 transition">
                        Cancel
                    </button>
                    <button type="button"
                        wire:click="processAction"
                        wire:loading.attr="disabled"
                        class="px-6 py-2 text-xs font-bold text-white rounded-xl shadow-md transition flex items-center gap-2 disabled:opacity-75 disabled:cursor-not-allowed"
                        style="background: linear-gradient(135deg, #ea580c, #c2410c);">
                        <i class="fas fa-check-circle" wire:loading.remove wire:target="processAction"></i>
                        <i class="fas fa-spinner fa-spin" wire:loading wire:target="processAction"></i>
                        Confirm
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
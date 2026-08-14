<div class="w-full space-y-6">
    <!-- Header Section -->
    <div class="bg-gradient-to-r from-blue-700 via-indigo-700 to-purple-800 text-white rounded-xl shadow-lg p-6 mb-6">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
            <div>
                <h1 class="text-2xl md:text-3xl font-bold tracking-tight">Priority Application Processing</h1>
                <p class="text-blue-100 text-sm mt-1">Manage and process Annapurna Bhandar applications by verification stage and location</p>
            </div>
            <div class="flex items-center space-x-2 bg-white/10 backdrop-blur-md px-4 py-2 rounded-lg border border-white/20">
                <span class="text-xs uppercase tracking-wider font-semibold text-blue-200">Active Tab:</span>
                <span class="font-bold text-amber-300 text-sm">{{ $tabMap[$activeTab]['name'] ?? 'Processing' }}</span>
            </div>
        </div>
    </div>

    <!-- Top LGD Master Filter Component -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5">
        <h2 class="text-sm font-semibold text-slate-700 uppercase tracking-wider mb-4 flex items-center gap-2">
            <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
            </svg>
            Location Filter Criteria
        </h2>
        @livewire('filter-lgd-master', ['button_show' => true])
    </div>

    <!-- Navigation Tabs -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="border-b border-slate-200 bg-slate-50/50 p-2 overflow-x-auto">
            <nav class="flex space-x-2 min-w-max" aria-label="Tabs">
                @foreach ($tabMap as $key => $tab)
                    @php
                        $isActive = $activeTab === $key;
                        $count = $tabCounts[$key] ?? 0;
                    @endphp
                    <button
                        type="button"
                        wire:click="switchTab('{{ $key }}')"
                        class="px-4 py-3 font-medium text-sm rounded-lg transition-all duration-150 flex items-center space-x-2.5 {{ $isActive ? 'bg-blue-600 text-white shadow-md shadow-blue-500/20' : 'text-slate-600 hover:text-blue-600 hover:bg-slate-100' }}"
                    >
                        <span>{{ $tab['name'] }}</span>
                        <span class="px-2 py-0.5 text-xs font-semibold rounded-full {{ $isActive ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-700' }}">
                            {{ number_format($count) }}
                        </span>
                    </button>
                @endforeach
            </nav>
        </div>

        <!-- Toolbar & Controls -->
        <div class="p-4 sm:p-5 border-b border-slate-200 bg-white">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <!-- Left Summary Info -->
                <div class="text-xs text-slate-600 font-medium flex items-center space-x-1.5">
                    <span>Showing <strong class="text-slate-900 font-semibold">{{ $applications->firstItem() ?? 0 }}</strong> to <strong class="text-slate-900 font-semibold">{{ $applications->lastItem() ?? 0 }}</strong> of <strong class="text-slate-900 font-semibold">{{ number_format($applications->total()) }}</strong> applications</span>
                </div>

                <!-- Right Side Actions & Per Page -->
                <div class="flex flex-wrap items-center gap-3">
                    @if (count($selectedFamilyIds) > 0)
                        <button
                            type="button"
                            wire:click="openActionModal"
                            class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-medium text-xs rounded-lg shadow-sm hover:shadow transition-all flex items-center space-x-2"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <span>Action Selected ({{ count($selectedFamilyIds) }})</span>
                        </button>
                    @endif

                    <div class="flex items-center space-x-2">
                        <label for="perPageSelect" class="text-xs text-slate-500 font-medium">Show:</label>
                        <select id="perPageSelect" wire:model.live="perPage" class="py-1.5 px-3 text-xs bg-slate-50 border border-slate-300 rounded-lg font-medium text-slate-700 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
                            <option value="10">10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <!-- Data Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600">
                <thead class="bg-slate-50 text-xs text-slate-700 uppercase font-semibold border-b border-slate-200">
                    <tr>
                        <th scope="col" class="p-4 w-10">
                            <input
                                type="checkbox"
                                wire:model.live="selectAll"
                                class="w-4 h-4 text-blue-600 bg-slate-100 border-slate-300 rounded focus:ring-blue-500 focus:ring-2"
                            />
                        </th>
                        <th scope="col" class="py-3 px-4">Application ID</th>
                        <th scope="col" class="py-3 px-4">Applicant Name</th>
                        <th scope="col" class="py-3 px-4">Mobile No</th>
                        <th scope="col" class="py-3 px-4">Aadhaar No</th>
                        <th scope="col" class="py-3 px-4">EPIC No</th>
                        <th scope="col" class="py-3 px-4 w-64 max-w-[260px]">Address</th>
                        <th scope="col" class="py-3 px-4">Status</th>
                        <th scope="col" class="py-3 px-4 text-center">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($applications as $app)
                        @php
                            $familyIdStr = (string) $app->family_id;
                            $isSelected = in_array($familyIdStr, $selectedFamilyIds);
                            $appSerialNo = str_pad($app->created_by_dist_code ?? '00', 3, '0', STR_PAD_LEFT) . ($app->app_serial ?? '—');
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition-colors {{ $isSelected ? 'bg-blue-50/50' : '' }}">
                            <td class="p-4 w-10">
                                <input
                                    type="checkbox"
                                    value="{{ $familyIdStr }}"
                                    wire:model.live="selectedFamilyIds"
                                    class="w-4 h-4 text-blue-600 bg-slate-100 border-slate-300 rounded focus:ring-blue-500 focus:ring-2"
                                />
                            </td>
                            <td class="py-3 px-4 font-mono font-semibold text-blue-700">
                                {{ $appSerialNo }}
                            </td>
                            <td class="py-3 px-4">
                                <div class="font-medium text-slate-900">{{ $app->member_name ?? 'N/A' }}</div>
                                @if ($app->is_hof)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-medium bg-amber-100 text-amber-800 border border-amber-200 mt-0.5">
                                        HOF
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 px-4 font-mono text-xs text-slate-700">
                                {{ $app->mobile_no ?? '—' }}
                            </td>
                            <td class="py-3 px-4 font-mono text-xs text-slate-700">
                                {{ $app->aadhaar_no ? 'xxxx-xxxx-' . substr($app->aadhaar_no, -4) : '—' }}
                            </td>
                            <td class="py-3 px-4 font-mono text-xs text-slate-700">
                                {{ $app->epic_no ?? '—' }}
                            </td>
                            <td class="py-3 px-4 w-64 max-w-[260px]">
                                <div class="text-xs font-medium text-slate-800 line-clamp-2 leading-relaxed" title="{{ $app->address ?? '—' }}">
                                    {{ $app->address ?? '—' }}
                                </div>
                                <div class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider mt-0.5">{{ $app->area_type ?? '—' }}</div>
                            </td>
                            <td class="py-3 px-4">
                                @php
                                    $roleId = (int) ($app->next_level_role_id ?? 0);
                                    $badgeStyle = match (true) {
                                        $roleId < 0 => 'bg-red-100 text-red-800 border-red-200',
                                        in_array($roleId, [4, 5, 6, 7, 8, 9]) => 'bg-orange-100 text-orange-800 border-orange-200',
                                        $roleId === 10 => 'bg-blue-100 text-blue-800 border-blue-200',
                                        in_array($roleId, [13, 15]) => 'bg-indigo-100 text-indigo-800 border-indigo-200',
                                        in_array($roleId, [11, 17, 18]) => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                                        default => 'bg-slate-100 text-slate-700 border-slate-200',
                                    };
                                @endphp
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold border {{ $badgeStyle }}">
                                   ({{ $app->application_status ?? 'STATUS' }})
                                </span>
                            </td>
                            <td class="py-3 px-4 text-center">
                                <div class="flex items-center justify-center space-x-2">
                                    <button
                                        type="button"
                                        wire:click="openActionModal('{{ $familyIdStr }}')"
                                        class="px-3 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 rounded-lg text-xs font-medium transition-all shadow-xs"
                                    >
                                        Action
                                    </button>

                                    <button
                                        type="button"
                                        wire:click="viewDetails('{{ $familyIdStr }}', {{ $app->lgd_district_code ?? 'null' }})"
                                        class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-300 rounded-lg text-xs font-medium transition-all flex items-center space-x-1 shadow-xs"
                                    >
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                        <span>View Details</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-12 text-center text-slate-500 bg-slate-50/50">
                                <div class="flex flex-col items-center justify-center space-y-3">
                                    <svg class="w-12 h-12 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    <span class="text-base font-medium text-slate-600">No applications found under <strong>{{ $tabMap[$activeTab]['name'] ?? '' }}</strong> tab</span>
                                    <p class="text-xs text-slate-400">Try adjusting your location filters or search criteria.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination Footer -->
        <div class="px-6 py-4 border-t border-slate-200 bg-slate-50/50 flex flex-col sm:flex-row items-center justify-between gap-4">
            <div class="text-xs text-slate-600 font-medium">
                Showing <span class="font-bold text-slate-900">{{ $applications->firstItem() ?? 0 }}</span> to <span class="font-bold text-slate-900">{{ $applications->lastItem() ?? 0 }}</span> of <span class="font-bold text-slate-900">{{ number_format($applications->total()) }}</span> results
            </div>
            <div class="flex-1 flex justify-end">
                {{ $applications->links() }}
            </div>
        </div>
    </div>

    <!-- Action Modal -->
    @if ($showActionModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4 overflow-y-auto">
            <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 max-w-lg w-full overflow-hidden transform transition-all">
                <!-- Modal Header -->
                <div class="bg-gradient-to-r from-blue-700 to-indigo-700 px-6 py-4 text-white flex justify-between items-center">
                    <div>
                        <h3 class="text-lg font-bold">Process Application Action</h3>
                        <p class="text-xs text-blue-100 mt-0.5">Active Tab: <span class="font-semibold text-amber-300">{{ $tabMap[$activeTab]['name'] ?? '' }}</span></p>
                    </div>
                    <button type="button" wire:click="$set('showActionModal', false)" class="text-blue-100 hover:text-white text-2xl font-bold focus:outline-none">&times;</button>
                </div>

                <!-- Modal Form Body -->
                <div class="p-6 space-y-5">
                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-3 text-xs text-blue-800">
                        Selected Applications: <strong class="text-blue-900">{{ count($selectedFamilyIds) }}</strong> application(s)
                    </div>

                    <!-- Action Dropdown -->
                    <div>
                        <label for="actionTypeSelect" class="block text-sm font-medium text-slate-700 mb-1.5">Action Status <span class="text-red-500">*</span></label>
                        <select
                            id="actionTypeSelect"
                            wire:model="actionType"
                            class="w-full py-2.5 px-3 bg-white border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                        >
                            <option value="Verified">Verified</option>
                            <option value="Rejected">Rejected</option>
                        </select>
                        @error('actionType') <span class="text-xs text-red-600 mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <!-- Remarks Textarea -->
                    <div>
                        <label for="actionRemarks" class="block text-sm font-medium text-slate-700 mb-1.5">Remarks / Reason <span class="text-red-500">*</span></label>
                        <textarea
                            id="actionRemarks"
                            wire:model="remarks"
                            rows="4"
                            placeholder="Enter detailed verification or rejection remarks..."
                            class="w-full p-3 bg-white border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                        ></textarea>
                        @error('remarks') <span class="text-xs text-red-600 mt-1 block">{{ $message }}</span> @enderror
                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="bg-slate-50 px-6 py-4 border-t border-slate-200 flex justify-end space-x-3">
                    <button
                        type="button"
                        wire:click="$set('showActionModal', false)"
                        class="px-4 py-2 bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 font-medium text-sm rounded-lg transition-all"
                    >
                        Cancel
                    </button>
                    <button
                        type="button"
                        wire:click="submitAction"
                        class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white font-medium text-sm rounded-lg shadow-sm transition-all flex items-center space-x-2"
                    >
                        <span>Submit Action</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- Preview Modal -->
    @if ($showPreviewModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4 overflow-y-auto">
            <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 max-w-4xl w-full overflow-hidden max-h-[90vh] flex flex-col">
                <!-- Modal Header -->
                <div class="bg-slate-900 text-white px-6 py-4 flex justify-between items-center shrink-0">
                    <div>
                        <h3 class="text-lg font-bold">Application Details Preview</h3>
                        <p class="text-xs text-slate-400">View complete family profile & member information</p>
                    </div>
                    <button type="button" wire:click="$set('showPreviewModal', false)" class="text-slate-400 hover:text-white text-2xl font-bold focus:outline-none">&times;</button>
                </div>

                <!-- Modal Body -->
                <div class="p-6 overflow-y-auto space-y-6 flex-1">
                    @if ($loadingPreview)
                        <div class="py-12 flex flex-col items-center justify-center space-y-3">
                            <svg class="w-8 h-8 text-blue-600 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <span class="text-sm font-medium text-slate-600">Loading application details...</span>
                        </div>
                    @elseif (!empty($previewData['family']))
                        @php
                            $fam = $previewData['family'];
                            $mems = $previewData['members'] ?? [];
                            $serialNo = str_pad($fam->created_by_dist_code ?? '00', 3, '0', STR_PAD_LEFT) . ($fam->app_serial ?? '');
                        @endphp

                        <!-- Basic Information Card -->
                        <div class="bg-slate-50 rounded-xl p-4 border border-slate-200 space-y-3">
                            <h4 class="text-sm font-bold text-slate-800 uppercase tracking-wider border-b border-slate-200 pb-2">Application Metadata</h4>
                            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4 text-xs">
                                <div>
                                    <span class="text-slate-500 block">Application Serial:</span>
                                    <strong class="text-blue-700 font-mono text-sm">{{ $serialNo }}</strong>
                                </div>
                                <div>
                                    <span class="text-slate-500 block">Current Status:</span>
                                    <strong class="text-slate-800">{{ $fam->application_status ?? 'N/A' }} (Role ID: {{ $fam->next_level_role_id }})</strong>
                                </div>
                                <div>
                                    <span class="text-slate-500 block">Area Type:</span>
                                    <strong class="text-slate-800 uppercase">{{ $fam->area_type ?? 'N/A' }}</strong>
                                </div>
                                <div>
                                    <span class="text-slate-500 block">District Name:</span>
                                    <strong class="text-slate-800">{{ $previewData['district_name'] }}</strong>
                                </div>
                                <div>
                                    <span class="text-slate-500 block">Block / Municipality:</span>
                                    <strong class="text-slate-800">{{ $previewData['block_name'] ?? $previewData['ulb_name'] }}</strong>
                                </div>
                                <div>
                                    <span class="text-slate-500 block">GP / Ward:</span>
                                    <strong class="text-slate-800">{{ $previewData['gp_name'] ?? $previewData['ward_name'] }}</strong>
                                </div>
                            </div>
                        </div>

                        <!-- Family Members Table -->
                        <div class="space-y-3">
                            <h4 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Family Members ({{ count($mems) }})</h4>
                            <div class="overflow-x-auto border border-slate-200 rounded-xl">
                                <table class="w-full text-left text-xs text-slate-600">
                                    <thead class="bg-slate-100 text-slate-700 uppercase font-semibold">
                                        <tr>
                                            <th class="py-2.5 px-3">Member Name</th>
                                            <th class="py-2.5 px-3">Relation / HOF</th>
                                            <th class="py-2.5 px-3">Gender / DOB</th>
                                            <th class="py-2.5 px-3">Aadhaar No</th>
                                            <th class="py-2.5 px-3">Mobile No</th>
                                            <th class="py-2.5 px-3">Applying Annapurna</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-200 bg-white">
                                        @foreach ($mems as $m)
                                            <tr>
                                                <td class="py-2.5 px-3 font-medium text-slate-900">{{ $m->member_name }}</td>
                                                <td class="py-2.5 px-3">
                                                    {{ $m->relation_with_head_of_family ?? '—' }}
                                                    @if ($m->is_hof)
                                                        <span class="ml-1 px-1.5 py-0.5 text-[10px] font-bold bg-amber-100 text-amber-800 rounded">HOF</span>
                                                    @endif
                                                </td>
                                                <td class="py-2.5 px-3">{{ $m->gender ?? '—' }} / {{ $m->date_of_birth ?? '—' }}</td>
                                                <td class="py-2.5 px-3 font-mono">{{ $m->aadhaar_no ?? '—' }}</td>
                                                <td class="py-2.5 px-3">{{ $m->mobile_no ?? '—' }}</td>
                                                <td class="py-2.5 px-3">
                                                    @if ($m->applying_for_annapurna_bhandar)
                                                        <span class="px-2 py-0.5 text-[10px] font-bold bg-emerald-100 text-emerald-800 rounded">YES</span>
                                                    @else
                                                        <span class="px-2 py-0.5 text-[10px] font-bold bg-slate-100 text-slate-600 rounded">NO</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @else
                        <div class="py-12 text-center text-slate-500">
                            Failed to load details or application record does not exist.
                        </div>
                    @endif
                </div>

                <!-- Modal Footer -->
                <div class="bg-slate-50 px-6 py-4 border-t border-slate-200 flex justify-end shrink-0">
                    <button
                        type="button"
                        wire:click="$set('showPreviewModal', false)"
                        class="px-5 py-2 bg-slate-800 hover:bg-slate-900 text-white font-medium text-sm rounded-lg transition-all"
                    >
                        Close Preview
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>

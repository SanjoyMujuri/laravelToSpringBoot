<div class="w-full relative">
    @if ($type === 'SELECT')
        <div class="w-full max-w-5xl mx-auto py-4 px-4">
            {{-- Page Header --}}
            <div class="rounded-2xl px-8 py-6 mb-8 shadow-lg"
                style="background: linear-gradient(135deg, #b34700 0%, #e06b00 55%, #f5a623 100%);">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 rounded-xl bg-white/20 flex items-center justify-center flex-shrink-0">
                        <svg class="w-7 h-7 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                    </div>
                    <div>
                        <h1 class="text-2xl font-black text-white tracking-wide uppercase leading-tight">
                            {{ config('jblbConf.headLine') }} — Beneficiary List Reports
                        </h1>
                        <p class="text-orange-100 text-sm mt-0.5">
                            Select a report type below to view the beneficiary listing with LGD filters.
                        </p>
                    </div>
                </div>
            </div>

            {{-- Report Type Cards --}}

            <div class="grid grid-cols-1 sm:grid-cols-2 {{ $gridCols }} gap-5">

                @if(\App\Helpers\WorkFlowPermissionHelper::canAyBenListingSubmitted())
                    {{-- Type S: Submitted --}}
                    <button type="button" wire:click="setReportType('S')" x-data x-on:click="$dispatch('showloader')"
                        class="group relative bg-white dark:bg-gray-800 rounded-2xl shadow-md hover:shadow-xl border border-gray-100 dark:border-gray-700 overflow-hidden transition-all duration-300 hover:-translate-y-1 text-left w-full">
                        <div class="h-1.5 w-full" style="background: linear-gradient(90deg, #1e40af, #3b82f6);"></div>
                        <div class="p-6">
                            <div class="flex items-start justify-between mb-4">
                                <div
                                    class="w-11 h-11 rounded-xl flex items-center justify-center bg-blue-100 dark:bg-blue-900/40">
                                    <svg class="w-6 h-6 text-blue-600 dark:text-blue-400" fill="none" viewBox="0 0 24 24"
                                        stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                </div>
                            </div>
                            <h3
                                class="text-base font-bold text-gray-800 dark:text-gray-100 mb-1 group-hover:text-blue-600 dark:group-hover:text-blue-400 transition-colors">
                                Submitted Beneficiaries
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                Applications submitted and pending processing.
                            </p>
                            <div class="mt-4 flex items-center text-xs text-blue-500 dark:text-blue-400 font-semibold">
                                View List <svg class="w-4 h-4 ml-1 group-hover:translate-x-1 transition-transform" fill="none"
                                    viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                </svg>
                            </div>
                        </div>
                    </button>
                @endif

                @if(\App\Helpers\WorkFlowPermissionHelper::canAyBenListingEnquiry())
                    {{-- Type E: Enquiry Processed --}}
                    <button type="button" wire:click="setReportType('E')" x-data x-on:click="$dispatch('showloader')"
                        class="group relative bg-white dark:bg-gray-800 rounded-2xl shadow-md hover:shadow-xl border border-gray-100 dark:border-gray-700 overflow-hidden transition-all duration-300 hover:-translate-y-1 text-left w-full">
                        <div class="h-1.5 w-full" style="background: linear-gradient(90deg, #7c3aed, #a78bfa);"></div>
                        <div class="p-6">
                            <div class="flex items-start justify-between mb-4">
                                <div
                                    class="w-11 h-11 rounded-xl flex items-center justify-center bg-purple-100 dark:bg-purple-900/40">
                                    <svg class="w-6 h-6 text-purple-600 dark:text-purple-400" fill="none" viewBox="0 0 24 24"
                                        stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                    </svg>
                                </div>
                            </div>
                            <h3
                                class="text-base font-bold text-gray-800 dark:text-gray-100 mb-1 group-hover:text-purple-600 dark:group-hover:text-purple-400 transition-colors">
                                Enquiry Processed Beneficiaries
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                Applications with enquiry processed status.
                            </p>
                            <div class="mt-4 flex items-center text-xs text-purple-500 dark:text-purple-400 font-semibold">
                                View List <svg class="w-4 h-4 ml-1 group-hover:translate-x-1 transition-transform" fill="none"
                                    viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                </svg>
                            </div>
                        </div>
                    </button>
                @endif

                @if(\App\Helpers\WorkFlowPermissionHelper::canAyBenListingVerified())
                    {{-- Type V: Verified --}}
                    <button type="button" wire:click="setReportType('V')" x-data x-on:click="$dispatch('showloader')"
                        class="group relative bg-white dark:bg-gray-800 rounded-2xl shadow-md hover:shadow-xl border border-gray-100 dark:border-gray-700 overflow-hidden transition-all duration-300 hover:-translate-y-1 text-left w-full">
                        <div class="h-1.5 w-full" style="background: linear-gradient(90deg, #065f46, #10b981);"></div>
                        <div class="p-6">
                            <div class="flex items-start justify-between mb-4">
                                <div
                                    class="w-11 h-11 rounded-xl flex items-center justify-center bg-emerald-100 dark:bg-emerald-900/40">
                                    <svg class="w-6 h-6 text-emerald-600 dark:text-emerald-400" fill="none" viewBox="0 0 24 24"
                                        stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                </div>
                            </div>
                            <h3
                                class="text-base font-bold text-gray-800 dark:text-gray-100 mb-1 group-hover:text-emerald-600 dark:group-hover:text-emerald-400 transition-colors">
                                Verified Beneficiaries
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                Applications verified by the Verifier role.
                            </p>
                            <div class="mt-4 flex items-center text-xs text-emerald-500 dark:text-emerald-400 font-semibold">
                                View List <svg class="w-4 h-4 ml-1 group-hover:translate-x-1 transition-transform" fill="none"
                                    viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                </svg>
                            </div>
                        </div>
                    </button>
                @endif

                @if(\App\Helpers\WorkFlowPermissionHelper::canAyBenListingApproved())
                    {{-- Type A: Approved --}}
                    <button type="button" wire:click="setReportType('A')" x-data x-on:click="$dispatch('showloader')"
                        class="group relative bg-white dark:bg-gray-800 rounded-2xl shadow-md hover:shadow-xl border border-gray-100 dark:border-gray-700 overflow-hidden transition-all duration-300 hover:-translate-y-1 text-left w-full">
                        <div class="h-1.5 w-full" style="background: linear-gradient(90deg, #b45309, #f59e0b);"></div>
                        <div class="p-6">
                            <div class="flex items-start justify-between mb-4">
                                <div
                                    class="w-11 h-11 rounded-xl flex items-center justify-center bg-amber-100 dark:bg-amber-900/40">
                                    <svg class="w-6 h-6 text-amber-600 dark:text-amber-400" fill="none" viewBox="0 0 24 24"
                                        stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M5 13l4 4L19 7" />
                                    </svg>
                                </div>
                            </div>
                            <h3
                                class="text-base font-bold text-gray-800 dark:text-gray-100 mb-1 group-hover:text-amber-600 dark:group-hover:text-amber-400 transition-colors">
                                Approved Beneficiaries
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                Applications approved by the Approver role.
                            </p>
                            <div class="mt-4 flex items-center text-xs text-amber-500 dark:text-amber-400 font-semibold">
                                View List <svg class="w-4 h-4 ml-1 group-hover:translate-x-1 transition-transform" fill="none"
                                    viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                </svg>
                            </div>
                        </div>
                    </button>
                @endif

                @if(\App\Helpers\WorkFlowPermissionHelper::canAyBenListingReverted())
                    {{-- Type RE: Reverted Beneficiaries --}}
                    <button type="button" wire:click="setReportType('RE')" x-data x-on:click="$dispatch('showloader')"
                        class="group relative bg-white dark:bg-gray-800 rounded-2xl shadow-md hover:shadow-xl border border-gray-100 dark:border-gray-700 overflow-hidden transition-all duration-300 hover:-translate-y-1 text-left w-full">
                        <div class="h-1.5 w-full" style="background: linear-gradient(90deg, #c2410c, #f97316);"></div>
                        <div class="p-6">
                            <div class="flex items-start justify-between mb-4">
                                <div
                                    class="w-11 h-11 rounded-xl flex items-center justify-center bg-orange-100 dark:bg-orange-900/40">
                                    <svg class="w-6 h-6 text-orange-600 dark:text-orange-400" fill="none" viewBox="0 0 24 24"
                                        stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                    </svg>
                                </div>
                            </div>
                            <h3
                                class="text-base font-bold text-gray-800 dark:text-gray-100 mb-1 group-hover:text-orange-600 dark:group-hover:text-orange-400 transition-colors">
                                Reverted Beneficiaries
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                Applications reverted back for correction.
                            </p>
                            <div class="mt-4 flex items-center text-xs text-orange-500 dark:text-orange-400 font-semibold">
                                View List <svg class="w-4 h-4 ml-1 group-hover:translate-x-1 transition-transform" fill="none"
                                    viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                </svg>
                            </div>
                        </div>
                    </button>
                @endif

                @if(\App\Helpers\WorkFlowPermissionHelper::canAyBenListingRejected())
                    {{-- Type RJ: Rejected Beneficiaries --}}
                    <button type="button" wire:click="setReportType('RJ')" x-data x-on:click="$dispatch('showloader')"
                        class="group relative bg-white dark:bg-gray-800 rounded-2xl shadow-md hover:shadow-xl border border-gray-100 dark:border-gray-700 overflow-hidden transition-all duration-300 hover:-translate-y-1 text-left w-full">
                        <div class="h-1.5 w-full" style="background: linear-gradient(90deg, #991b1b, #ef4444);"></div>
                        <div class="p-6">
                            <div class="flex items-start justify-between mb-4">
                                <div
                                    class="w-11 h-11 rounded-xl flex items-center justify-center bg-red-100 dark:bg-red-900/40">
                                    <svg class="w-6 h-6 text-red-600 dark:text-red-400" fill="none" viewBox="0 0 24 24"
                                        stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                </div>
                            </div>
                            <h3
                                class="text-base font-bold text-gray-800 dark:text-gray-100 mb-1 group-hover:text-red-600 dark:group-hover:text-red-400 transition-colors">
                                Rejected Beneficiaries
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                Applications permanently rejected.
                            </p>
                            <div class="mt-4 flex items-center text-xs text-red-500 dark:text-red-400 font-semibold">
                                View List <svg class="w-4 h-4 ml-1 group-hover:translate-x-1 transition-transform" fill="none"
                                    viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                </svg>
                            </div>
                        </div>
                    </button>
                @endif

            </div>
        </div>
    @else
        @if($selectedFamilyId)
            <div class="space-y-6 pb-12 w-full">
                {{-- Detail View Header with Back button --}}
                <div class="shadow-md rounded-2xl px-6 py-5 flex items-center justify-between border border-white/5"
                    style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #334155 100%);">
                    <div>
                        <h1 class="text-xl font-black text-white tracking-wide uppercase">
                            Beneficiary Details
                        </h1>
                        <p class="text-slate-300 text-xs mt-1">
                            Reviewing details for selected beneficiary.
                        </p>
                    </div>
                    <div class="flex items-center gap-3">
                        <button type="button" wire:click="closeDetails" x-data x-on:click="$dispatch('showloader')"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white/10 hover:bg-white/20 text-white text-xs font-bold rounded-lg transition duration-150">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                            </svg>
                            Back to List
                        </button>
                    </div>
                </div>

                @php
                    $isApprover = \App\Helpers\WorkFlowPermissionHelper::canProcessApproveApplication();
                @endphp
                <livewire:a-y-application.application-details wire:key="app-details-{{ $selectedFamilyId }}"
                    :familyId="$selectedFamilyId" :distCode="$selectedDistCode" :isApprover="false" />
            </div>
        @else
            <div class="space-y-6 pb-12 w-full">
                {{-- Page Header --}}
                <div class="shadow-md rounded-2xl px-6 py-5 flex items-center justify-between border border-white/5"
                    style="background: linear-gradient(135deg, #b34700 0%, #e06b00 50%, #f5a623 100%);">
                    <div>
                        <h1 class="text-xl font-black text-white tracking-wide uppercase">
                            {{ config('jblbConf.headLine') }} — {{ $reportDetails['title'] }}
                        </h1>
                        <p class="text-orange-100 text-xs mt-1">
                            {{ $reportDetails['subtitle'] }}
                        </p>
                    </div>
                    <div class="flex items-center gap-3">
                        {{-- Back to Selection --}}
                        <button type="button" wire:click="setReportType('SELECT')" x-data x-on:click="$dispatch('showloader')"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white/20 hover:bg-white/30 text-white text-xs font-bold rounded-lg transition duration-150">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                            </svg>
                            All Reports
                        </button>
                        <x-icon.mis-report />
                    </div>
                </div>

                <div class="mb-4">
                    <livewire:filter-lgd-master :button_show="1" session_key="ay_ben_listing_filters" />
                </div>

                @if(empty($filterDistrict))
                    <div class="bg-amber-50 border-l-4 border-amber-400 p-4 rounded-md shadow-sm mt-6">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <svg class="h-5 w-5 text-amber-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"
                                    fill="currentColor">
                                    <path fill-rule="evenodd"
                                        d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z"
                                        clip-rule="evenodd" />
                                </svg>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm text-amber-700 font-medium">
                                    Please select a district to view the beneficiary list.
                                </p>
                            </div>
                        </div>
                    </div>
                @else
                    <!-- Table Card -->
                    <div
                        class="bg-white dark:bg-gray-800 shadow-sm border border-amber-100/60 dark:border-gray-700 rounded-xl overflow-hidden mt-6">
                        <!-- Integrated Header & Toolbar -->
                        <div class="px-6 py-4 border-b border-gray-150 dark:border-gray-750 bg-amber-50/20 dark:bg-gray-900/20">
                            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                                <!-- Search Input -->
                                <div class="group/search flex items-center w-full md:w-96 rounded-full border border-orange-200 bg-white dark:bg-gray-900 shadow-sm hover:shadow-md hover:border-amber-300 dark:hover:border-amber-700 focus-within:border-amber-400 dark:focus-within:border-amber-500 focus-within:shadow-md outline-none transition-all duration-300"
                                    x-data="{
                                        localSearch: '{{ str_replace('\'', '\\\\\'', $search) }}',
                                        checkSearch() {
                                            let input = this.localSearch.trim();
                                            if (input === '') {
                                                $dispatch('showloader');
                                                $wire.call('doSearch', input);
                                            } else if (isNaN(input)) {
                                                if (input.length >= 3) {
                                                    $dispatch('showloader');
                                                    $wire.call('doSearch', input);
                                                }
                                            } else {
                                                if (input.length === 9 || input.length === 10 || input.length === 12) {
                                                    $dispatch('showloader');
                                                    $wire.call('doSearch', input);
                                                }
                                            }
                                        }
                                    }">
                                    {{-- Left Icon --}}
                                    <div class="pl-4 flex items-center pointer-events-none shrink-0">
                                        <svg class="h-4 w-4 text-amber-400 dark:text-amber-500 group-focus-within/search:text-amber-500 transition-colors duration-300"
                                            fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                        </svg>
                                    </div>
                                    {{-- Input --}}
                                    <input x-model="localSearch" @keydown.enter="checkSearch" type="text"
                                        class="flex-grow min-w-0 px-3 py-2 text-sm bg-transparent text-gray-800 dark:text-white placeholder-gray-400 border-0 focus:ring-0 focus:outline-none outline-none"
                                        placeholder="Search App ID, Name, Aadhaar, Mobile..." />
                                    {{-- Search Button --}}
                                    <div class="pr-1.5 shrink-0">
                                        <button @click="checkSearch"
                                            class="relative overflow-hidden flex items-center gap-1.5 px-4 py-1.5 bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-400 hover:to-orange-400 text-white text-xs font-bold tracking-wide rounded-full shadow-md hover:shadow-amber-400/40 active:scale-95 focus:outline-none transition-all duration-300 whitespace-nowrap">
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                                stroke-width="2.5">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                            </svg>
                                            <span class="relative z-10">Search</span>
                                            {{-- Shimmer --}}
                                            <span
                                                class="absolute inset-0 -translate-x-full bg-gradient-to-r from-transparent via-white/30 to-transparent group-hover/search:translate-x-full transition-transform duration-700 ease-in-out rounded-full"></span>
                                        </button>
                                    </div>
                                </div>

                                <!-- Export Excel / Message -->
                                <div class="flex items-center gap-2">
                                    @if(empty($filterGpWard))
                                        <div
                                            class="text-[11px] text-amber-700 dark:text-amber-400 font-medium bg-amber-100/50 dark:bg-amber-900/30 px-3 py-1.5 rounded-lg border border-amber-200/50 dark:border-amber-800 flex items-center gap-1.5">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                            Please select Ward / Panchayat to download Excel
                                        </div>
                                    @else
                                        <button type="button" wire:click="exportExcel" x-data x-on:click="$dispatch('showloader')"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-green-600 hover:bg-green-700 text-white text-xs font-bold rounded-lg transition duration-150 shadow-sm focus:ring-2 focus:ring-green-500 focus:outline-none">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                            </svg>
                                            Export Excel
                                        </button>
                                    @endif
                                </div>

                                <!-- Rows Per Page & Showing Counts -->
                                <div class="flex flex-wrap items-center gap-4 text-sm text-gray-600 dark:text-gray-300">
                                    <div class="flex items-center gap-2">
                                        <span class="font-medium text-gray-500 dark:text-gray-400 text-xs">Rows per page:</span>
                                        <div class="relative inline-block">
                                            <select wire:model.live="perPage"
                                                class="appearance-none pl-3 pr-8 py-1.5 text-xs font-semibold bg-white dark:bg-gray-900 border border-orange-200 dark:border-gray-700 rounded-lg text-gray-700 dark:text-gray-200 focus:ring-2 focus:ring-amber-500 focus:border-amber-500 focus:outline-none transition duration-150 cursor-pointer shadow-sm">
                                                @foreach ([10, 20, 30, 50, 100] as $limit)
                                                    <option value="{{ $limit }}">{{ $limit }}</option>
                                                @endforeach
                                            </select>
                                            <div
                                                class="absolute inset-y-0 right-0 flex items-center pr-2.5 pointer-events-none text-amber-600 dark:text-amber-500">
                                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                                        d="M19 9l-7 7-7-7" />
                                                </svg>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="h-4 w-[1px] bg-orange-200 dark:bg-gray-700 hidden sm:block"></div>

                                    <div
                                        class="bg-amber-50/80 dark:bg-amber-950/40 text-amber-800 dark:text-amber-300 px-3 py-1.5 rounded-lg text-xs font-semibold border border-orange-200/50 dark:border-orange-900/50 shadow-sm flex items-center gap-1.5">
                                        <span class="w-1.5 h-1.5 bg-amber-500 dark:bg-amber-400 rounded-full"></span>
                                        Showing
                                        <span>{{ $beneficiaries->firstItem() ?? 0 }}</span>–<span>{{ $beneficiaries->lastItem() ?? 0 }}</span>
                                        of <span
                                            class="text-amber-900 dark:text-amber-200 font-bold">{{ number_format($beneficiaries->total()) }}</span>
                                        results
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="overflow-x-auto w-full">
                            <table class="min-w-full text-sm divide-y divide-orange-100 dark:divide-gray-750 mobile-card-table">
                                <thead class="text-white uppercase text-[10px] tracking-wider font-bold">
                                    <tr class="bg-[#9a3412] dark:bg-amber-900">
                                        <th scope="col"
                                            class="px-4 py-3 text-left text-white font-bold uppercase tracking-wider text-xs">
                                            Application / Member ID</th>
                                        <th scope="col"
                                            class="px-4 py-3 text-left text-white font-bold uppercase tracking-wider text-xs">Member
                                            Name</th>
                                        <th scope="col"
                                            class="px-4 py-3 text-left text-white font-bold uppercase tracking-wider text-xs">HOF
                                            Details</th>
                                        <th scope="col"
                                            class="px-4 py-3 text-left text-white font-bold uppercase tracking-wider text-xs">DOB
                                        </th>
                                        <th scope="col"
                                            class="px-4 py-3 text-left text-white font-bold uppercase tracking-wider text-xs">
                                            Aadhaar No</th>
                                        <th scope="col"
                                            class="px-4 py-3 text-left text-white font-bold uppercase tracking-wider text-xs">
                                            EPIC No</th>
                                        <th scope="col"
                                            class="px-4 py-3 text-left text-white font-bold uppercase tracking-wider text-xs">Mobile
                                            No</th>
                                        <th scope="col"
                                            class="px-4 py-3 text-left text-white font-bold uppercase tracking-wider text-xs">Entry
                                            Mode</th>

                                        <th scope="col"
                                            class="px-4 py-3 text-left text-white font-bold uppercase tracking-wider text-xs">
                                            Address</th>
                                        <th scope="col"
                                            class="px-4 py-3 text-center text-white font-bold uppercase tracking-wider text-xs">
                                            Action</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-orange-100/60 dark:divide-gray-750 bg-white dark:bg-gray-800">
                                    @forelse ($beneficiaries as $ben)
                                        @php
                                            // Format Application ID and Member ID
                                            $appId = ($ben->lgd_district_code ?? '') . ($ben->app_serial ?? '');
                                            $memberId = ($ben->lgd_district_code ?? '') . ($ben->family_serial ?? '');

                                            // Address mapping resolution
                                            $distName = $districtsMap[$ben->lgd_district_code] ?? $ben->lgd_district_code;
                                            $blockName = $blocksMap[$ben->lgd_block_mc_code] ?? $ben->lgd_block_mc_code;
                                            $gpWardName = $gpsMap[$ben->lgd_gp_ward_code] ?? $ben->lgd_gp_ward_code;
                                            $fullAddress = implode(', ', array_filter([$distName, $blockName, $gpWardName, $ben->address, $ben->area_type]));



                                            // Entry mode formatting
                                            $mode = strtolower($ben->create_mode ?? '');
                                            $entryMode = 'N/A';
                                            if ($mode === 'o') {
                                                $entryMode = 'Office';
                                            } elseif ($mode === 'c') {
                                                $entryMode = 'Citizen';
                                            }


                                        @endphp
                                        <tr class="hover:bg-amber-50/30 dark:hover:bg-gray-750/30 transition-colors duration-150">
                                            <!-- IDs -->
                                            <td class="px-4 py-3 text-gray-800 dark:text-gray-200">
                                                <div class="text-xs font-semibold">App ID: <span
                                                        class="font-mono text-amber-800 dark:text-amber-400">{{ $appId ?: '—' }}</span>
                                                </div>
                                                <div class="text-[10px] text-gray-500 dark:text-gray-400 mt-0.5">Mem ID: <span
                                                        class="font-mono">{{ $memberId ?: '—' }}</span></div>
                                            </td>
                                            <!-- Member Name -->
                                            <td class="px-4 py-3 text-gray-800 dark:text-gray-200 font-medium">
                                                <div class="font-bold text-xs">{{ $ben->member_name ?? 'N/A' }}</div>
                                            </td>
                                            <!-- HOF Name & Relation -->
                                            <td class="px-4 py-3 text-gray-750 dark:text-gray-300">
                                                <div class="text-xs font-semibold text-gray-800 dark:text-gray-200">
                                                    {{ $ben->hof_name ?? '—' }}
                                                </div>
                                                <div class="text-[10px] text-amber-600 dark:text-amber-400 font-medium mt-0.5">Relation:
                                                    {{ $ben->relation_with_head_of_family ?? '—' }}
                                                </div>
                                            </td>
                                            <!-- DOB -->
                                            <td class="px-4 py-3 text-gray-650 dark:text-gray-400 text-xs font-mono">
                                                {{ $ben->date_of_birth ? \Carbon\Carbon::parse($ben->date_of_birth)->format('d-M-Y') : '—' }}
                                            </td>
                                            <!-- Aadhaar (Masked with alpine show/hide support) -->
                                            <td class="px-4 py-3 text-gray-750 dark:text-gray-300 font-mono text-xs">
                                                @if(!empty($ben->aadhaar_no))
                                                    @php
                                                        $aadhaar = trim($ben->aadhaar_no);
                                                        $masked = 'XXXX-XXXX-' . substr($aadhaar, -4);
                                                    @endphp
                                                    <div class="flex items-center gap-1.5">
                                                        <span>{{ $masked }}</span>
                                                    </div>
                                                @else
                                                    —
                                                @endif
                                            </td>
                                            <!-- EPIC No -->
                                            <td class="px-4 py-3 text-gray-750 dark:text-gray-300 font-mono text-xs">
                                                {{ $ben->epic_no ?? '—' }}
                                            </td>
                                            <!-- Mobile -->
                                            <td class="px-4 py-3 text-gray-750 dark:text-gray-300 font-mono text-xs">
                                                {{ $ben->mobile_no ?? '—' }}
                                            </td>
                                            <!-- Entry Mode -->
                                            <td class="px-4 py-3">
                                                @if($mode === 'c')
                                                    <span
                                                        class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-blue-50 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300 border border-blue-200 dark:border-blue-800/50 shadow-sm">
                                                        Citizen
                                                    </span>
                                                @elseif($mode === 'o')
                                                    <span
                                                        class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-purple-50 text-purple-700 dark:bg-purple-900/30 dark:text-purple-300 border border-purple-200 dark:border-purple-800/50 shadow-sm">
                                                        Office
                                                    </span>
                                                @else
                                                    <span class="text-xs text-gray-500">—</span>
                                                @endif
                                            </td>

                                            <!-- Address -->
                                            <td class="px-4 py-3 text-gray-600 dark:text-gray-400 text-xs max-w-xs truncate"
                                                title="{{ $fullAddress }}">
                                                {{ $fullAddress ?: '—' }}
                                            </td>
                                            <!-- Action -->
                                            <td class="px-4 py-3 text-center">
                                                <button type="button" wire:click="viewDetails('{{ $ben->family_id }}', '{{ $ben->lgd_district_code }}')" x-data
                                                    x-on:click="$dispatch('showloader')"
                                                    class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold rounded-lg shadow-sm transition-colors focus:ring-2 focus:ring-amber-500 focus:outline-none">
                                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                                            d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4"
                                                            d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                    </svg>
                                                    <span>View Details</span>
                                                </button>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="10" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
                                                <div class="flex flex-col items-center justify-center space-y-2">
                                                    <svg class="h-12 w-12 text-gray-300 dark:text-gray-600" fill="none"
                                                        viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                                            d="M9 13h6m-3-3v6m-9 1V4a2 2 0 012-2h6l2 2h6a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z" />
                                                    </svg>
                                                    <span class="font-medium text-sm text-gray-400">No beneficiaries found matching the
                                                        criteria.</span>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        @if ($beneficiaries->hasPages())
                            <div
                                class="px-6 py-4 border-t border-gray-150 dark:border-gray-750 bg-gray-50/50 dark:bg-gray-900/30 flex justify-center">
                                <div class="text-xs">
                                    {{ $beneficiaries->links('vendor.livewire.simple') }}
                                </div>
                            </div>
                        @endif
                    </div>
                @endif
        @endif
    @endif
    </div>
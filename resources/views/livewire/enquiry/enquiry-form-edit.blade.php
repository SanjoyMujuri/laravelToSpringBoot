<form wire:submit.prevent="showConfirmation" class="w-full my-4 bg-white border-2 rounded-lg shadow-xl overflow-hidden"
    style="border-color: #b45309;">
    {{-- Custom Theme Color Overrides for Government brand style --}}
    <style>
        @media (min-width: 768px) {
            .responsive-label-height {
                min-height: 85px;
            }
        }

        @media (min-width: 1024px) {
            .responsive-label-height {
                min-height: 80px;
            }
        }

        @media (min-width: 1280px) {
            .responsive-label-height {
                min-height: auto;
            }
        }

        @media(min-width:1440px) {
            .responsive-label-height {
                min-height: auto;
            }
        }

        .active-tab {
            background-color: #b45309 !important;
            color: #ffffff !important;
            border-color: #b45309 !important;
        }

        .inactive-tab {
            background-color: #fff7ed !important;
            color: #b45309 !important;
            border-color: #fed7aa !important;
        }

        .active-sidebar {
            background-color: #b45309 !important;
            color: #ffffff !important;
        }

        .active-sidebar-badge {
            background-color: #78350f !important;
            color: #ffffff !important;
        }

        .inactive-sidebar-badge {
            background-color: #f3f4f6 !important;
            color: #6b7280 !important;
        }

        .inactive-sidebar {
            color: #78350f !important;
        }

        .inactive-sidebar:hover {
            background-color: #ffedd5 !important;
        }

        .form-container-flex {
            display: flex;
            flex-direction: row;
            gap: 24px;
            padding: 24px;
            align-items: flex-start;
        }

        .form-sidebar-left {
            width: 280px;
            flex-shrink: 0;
        }

        .form-content-right {
            flex-grow: 1;
            min-width: 0;
        }

        @media (max-width: 1024px) {
            .form-container-flex {
                flex-direction: column;
                gap: 16px;
                padding: 16px;
            }

            .form-sidebar-left {
                width: 100%;
            }

            .form-content-right {
                width: 100%;
            }
        }

        .border-indigo-900 {
            border-color: #b45309 !important;
        }

        .text-indigo-950 {
            color: #78350f !important;
        }

        .bg-indigo-50 {
            background-color: #fff7ed !important;
        }

        .border-indigo-200 {
            border-color: #ffedd5 !important;
        }

        .text-indigo-900 {
            color: #b45309 !important;
        }

        input[type="checkbox"]:checked {
            background-color: #b45309 !important;
            border-color: #b45309 !important;
        }

        /* Normal inputs were previously white, now we only style them explicitly based on disabled or not */

        /* Distinct and beautiful styling for EDITABLE fields to stand out clearly */
        input[type="text"]:not([disabled]):not([readonly]),
        select:not([disabled]):not([readonly]),
        input[type="number"]:not([disabled]):not([readonly]),
        input[type="date"]:not([disabled]):not([readonly]),
        textarea:not([disabled]):not([readonly]) {
            background-color: #fffbeb !important;
            /* Light amber background */
            border: 2px solid #f59e0b !important;
            /* Vibrant amber border */
            box-shadow: 0 2px 5px rgba(245, 158, 11, 0.15) !important;
            /* Soft amber shadow */
            color: #78350f !important;
            /* Dark amber/brown text for readability */
            font-weight: 600 !important;
            /* Bolder text to draw attention */
            transition: all 0.2s ease-in-out;
        }

        /* Focus state for EDITABLE fields */
        input[type="text"]:not([disabled]):not([readonly]):focus,
        select:not([disabled]):not([readonly]):focus,
        input[type="number"]:not([disabled]):not([readonly]):focus,
        input[type="date"]:not([disabled]):not([readonly]):focus,
        textarea:not([disabled]):not([readonly]):focus {
            background-color: #ffffff !important;
            border-color: #d97706 !important;
            --tw-ring-color: #d97706 !important;
            box-shadow: 0 0 0 4px rgba(217, 119, 6, 0.25) !important;
            outline: none !important;
        }

        /* Custom styles to replace cold grays with warm amber theme colors */
        .bg-gray-50 {
            background-color: #fffcf9 !important;
        }

        .border-gray-200 {
            border-color: #fed7aa !important;
        }

        .border-gray-300 {
            border-color: #fdba74 !important;
        }

        .bg-white.border.border-gray-200 {
            border-color: #fed7aa !important;
        }

        /* Custom overrides to fix indigo/navy circles and outline colors */
        span[style*="background-color: #1e1b4b"] {
            background-color: #78350f !important;
        }

        button:focus,
        button:active,
        input:focus,
        select:focus {
            outline: none !important;
            box-shadow: none !important;
        }

        .enquiry-disabled-field,
        input[disabled],
        select[disabled],
        textarea[disabled],
        input[readonly],
        select[readonly],
        textarea[readonly] {
            background-color: #e5e7eb !important;
            /* light gray */
            color: #6b7280 !important;
            /* darker gray text */
            cursor: not-allowed !important;
            border-color: #d1d5db !important;
        }
    </style>

    {{-- Government Style Header --}}
    <div class="p-6 border-b-4 border-amber-500" style="background-color: #9a3412; color: #ffffff;">
        <div class="flex flex-col md:flex-row items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="w-16 h-16 bg-white rounded-full flex items-center justify-center shadow-inner">
                    <span class="font-bold text-2xl font-serif" style="color: #9a3412;">FLDC</span>
                </div>
                <div>
                    <h2 class="text-xs md:text-sm font-semibold uppercase tracking-wider" style="color: #fed7aa;">
                        GOVERNMENT OF WEST BENGAL</h2>
                    <h1 class="text-xl md:text-2xl font-bold font-serif text-amber-400">FAMILY LEVEL DATA COLLECTION
                        FORM</h1>
                </div>
            </div>
            <div class="text-center md:text-right">
                <span class="font-bold text-xs uppercase px-3 py-1 rounded shadow"
                    style="background-color: #f59e0b; color: #78350f;">
                    Enquiry Officer Editing
                </span>
                <p class="text-xs mt-2" style="color: #ffedd5;">পারিবারিক স্তরের তথ্য সংগ্রহপত্র</p>
            </div>
        </div>
    </div>

    {{-- Alert Messages --}}
    <div class="p-6 pb-0">

        @if ($errorMessage)
            <div class="bg-red-50 border-l-4 border-red-500 p-4 rounded shadow-sm mb-4">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <svg class="h-5 w-5 text-red-500" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd"
                                d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z"
                                clip-rule="evenodd" />
                        </svg>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm font-medium text-red-800">{{ $errorMessage }}</p>
                    </div>
                </div>
            </div>
        @endif

        @if (session()->has('member_limit'))
            <div class="bg-amber-50 border-l-4 border-amber-500 p-4 rounded shadow-sm mb-4">
                <p class="text-sm font-medium text-amber-800">{{ session('member_limit') }}</p>
            </div>
        @endif
    </div>

    {{-- Main Layout Flexbox --}}
    <div class="form-container-flex">

        {{-- Left Sidebar: Vertical Navigation Menu --}}
        @if ($activeSection !== 'declaration')
            @include('livewire.enquiry.sidebar')
        @endif

        {{-- Right Section: Tabs and Contents --}}
        <div class="form-content-right space-y-6">

            {{-- Horizontal Member Navigation Tabs --}}
            @include('livewire.enquiry.member-tabs')

            {{-- Form Active Section Contents Container --}}
            <div class="bg-white border border-gray-200 rounded-b-lg rounded-tr-lg p-6 shadow-sm min-h-[400px]">

                @if ($activeSection === 'family_identity')
                    @include('livewire.enquiry.section-a')
                @endif

                @if ($activeSection === 'ration_subsidy')
                    @include('livewire.enquiry.section-b')
                @endif

                @if ($activeSection === 'assets')
                    @include('livewire.enquiry.section-c')
                @endif

                @if ($activeSection === 'income_profession')
                    @include('livewire.enquiry.section-d')
                @endif

                @if ($activeSection === 'other_docs')
                    @include('livewire.enquiry.section-e')
                @endif

                @if ($activeSection === 'social_dependents')
                    @include('livewire.enquiry.section-f')
                @endif

                @if ($activeSection === 'gov_benefits')
                    @include('livewire.enquiry.section-g')
                @endif

                @if ($activeSection === 'declaration')
                    @include('livewire.enquiry.section-h')
                @endif

            </div>

            {{-- Bottom Navigation Control Bar --}}
            <div class="flex flex-wrap justify-between items-center pt-4 border-t border-gray-200 mt-6 gap-4">

                {{-- Back button --}}
                <div class="w-full sm:w-auto">
                    @if ($activeSection !== 'family_identity')
                        <button type="button" wire:click="previousSection"
                            class="w-full sm:w-auto hover:bg-gray-300 text-gray-800 font-bold px-6 py-3 rounded-md shadow transition text-sm flex items-center justify-center gap-2 uppercase tracking-wider bg-gray-200 text-center">
                            <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M15 19l-7-7 7-7" />
                            </svg>
                            <span>Back / পিছনে</span>
                        </button>
                    @endif
                </div>

                {{-- Add Member button removed for Enquiry Officer --}}
                <div class="w-full sm:w-auto">
                </div>

                {{-- Next / Submit buttons --}}
                @php
                    $sectionsKeys = array_keys($this->getSections());
                    $inputSections = array_filter($sectionsKeys, function ($s) {
                        return $s !== 'declaration';
                    });
                    $lastInputSection = end($inputSections);
                    $isLastInputSection = $activeSection === $lastInputSection;
                @endphp
                <div class="w-full sm:w-auto flex flex-wrap sm:flex-nowrap items-center gap-2">
                    @if ($activeSection === 'declaration')
                        {{-- Preview Form Button --}}
                        <button type="button" wire:click="openPreview" id="preview-form-btn"
                            x-on:click="$dispatch('showloader')"
                            class="w-full sm:w-auto hover:bg-opacity-90 text-white font-bold px-6 py-3 rounded-md shadow hover:shadow-lg transition flex items-center justify-center gap-2 text-sm uppercase tracking-wider bg-amber-700 text-center"
                            style="background-color: #b45309;">
                            <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                            <span>Preview Application / প্রিভিউ দেখুন</span>
                        </button>
                    @elseif ($activeMemberIndex > 0)
                        {{-- Member tab flow --}}
                        @if ($isLastInputSection)
                            @if ($activeMemberIndex < count($members))
                                {{-- Next member tab --}}
                                <button type="button" wire:click="saveAndSelectMember({{ $activeMemberIndex + 1 }})"
                                    x-on:click="$dispatch('showloader')"
                                    class="w-full sm:w-auto hover:bg-emerald-700 text-white font-bold px-6 py-3 rounded-md shadow transition text-sm flex items-center justify-center gap-2 uppercase tracking-wider bg-emerald-600 text-center">
                                    <span>Next Member / পরবর্তী সদস্য</span>
                                    <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M9 5l7 7-7 7" />
                                    </svg>
                                </button>
                            @else
                                {{-- Last member: guide to common Declaration tab --}}
                                <button type="button" wire:click="saveAndSelectSection('declaration')"
                                    x-on:click="$dispatch('showloader')"
                                    class="w-full sm:w-auto hover:bg-amber-800 text-white font-bold px-6 py-3 rounded-md shadow transition text-sm flex items-center justify-center gap-2 uppercase tracking-wider bg-amber-700 text-center">
                                    <span>Go to Declaration / ঘোষণা ও সম্মতি</span>
                                    <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M9 5l7 7-7 7" />
                                    </svg>
                                </button>
                            @endif
                        @else
                            {{-- Normal next section inside member tab --}}
                            <button type="button" wire:click="nextSection" x-on:click="$dispatch('showloader')"
                                class="w-full sm:w-auto hover:bg-amber-800 text-white font-bold px-6 py-3 rounded-md shadow transition text-sm flex items-center justify-center gap-2 uppercase tracking-wider bg-amber-700 text-center">
                                <span>Next / এগিয়ে চলুন</span>
                                <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 5l7 7-7 7" />
                                </svg>
                            </button>
                        @endif
                    @else
                        {{-- HOF tab flow --}}
                        @if ($isLastInputSection)
                            @if (count($members) > 0)
                                {{-- Next member tab --}}
                                <button type="button" wire:click="saveAndSelectMember(1)"
                                    x-on:click="$dispatch('showloader')"
                                    class="w-full sm:w-auto hover:bg-emerald-700 text-white font-bold px-6 py-3 rounded-md shadow transition text-sm flex items-center justify-center gap-2 uppercase tracking-wider bg-emerald-600 text-center">
                                    <span>Next Member / পরবর্তী সদস্য</span>
                                    <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M9 5l7 7-7 7" />
                                    </svg>
                                </button>
                            @else
                                {{-- Go to Declaration tab --}}
                                <button type="button" wire:click="saveAndSelectSection('declaration')"
                                    x-on:click="$dispatch('showloader')"
                                    class="w-full sm:w-auto hover:bg-amber-800 text-white font-bold px-6 py-3 rounded-md shadow transition text-sm flex items-center justify-center gap-2 uppercase tracking-wider bg-amber-700 text-center">
                                    <span>Go to Declaration / ঘোষণা ও সম্মতি</span>
                                    <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M9 5l7 7-7 7" />
                                    </svg>
                                </button>
                            @endif
                        @else
                            {{-- Normal next section inside HOF --}}
                            <button type="button" wire:click="nextSection" x-on:click="$dispatch('showloader')"
                                class="w-full sm:w-auto hover:bg-amber-800 text-white font-bold px-6 py-3 rounded-md shadow transition text-sm flex items-center justify-center gap-2 uppercase tracking-wider bg-amber-700 text-center">
                                <span>Next / এগিয়ে চলুন</span>
                                <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 5l7 7-7 7" />
                                </svg>
                            </button>
                        @endif
                    @endif
                </div>

            </div>

        </div>

    </div>

    {{-- Confirmation Modal --}}
    @if ($showSubmitModal)
        <!-- Backdrop -->
        <div class="fixed inset-0 transition-opacity backdrop-blur-sm"
            style="background-color: rgba(0,0,0,0.55); z-index: 40;" wire:click="closeSubmitModal"></div>

        <!-- Modal Wrapper -->
        <div class="fixed inset-0 flex items-center justify-center p-4 overflow-y-auto" style="z-index: 50;">
            <!-- Modal Panel -->
            <div
                class="relative bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all max-w-lg w-full border-2 border-amber-600">
                <div class="bg-amber-700 px-4 py-3 sm:px-6 flex items-center justify-between">
                    <h3 class="text-lg font-bold leading-6 text-white flex items-center gap-2" id="modal-title">
                        <svg class="w-6 h-6 text-amber-200" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        Confirm Submission | নিশ্চিতকরণ
                    </h3>
                    {{-- Close Button --}}
                    <button type="button" wire:click="closeSubmitModal"
                        class="text-white hover:text-amber-200 focus:outline-none">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
                <div class="bg-white px-4 pt-5 pb-4 sm:p-6">
                    <div class="sm:flex sm:items-start">
                        <div class="mt-3 text-center sm:mt-0 sm:text-left w-full">
                            <p class="text-sm text-gray-700 font-semibold mb-3">
                                Are you sure you want to submit this Family Data collection Form?
                            </p>
                            <p class="text-xs text-gray-500 leading-relaxed mb-4">
                                আপনি কি নিশ্চিত যে আপনি এই ফ্যামিলি ডেটা কালেকশন ফর্মটি জমা দিতে চান? একবার জমা দিলে আর
                                কোনো পরিবর্তন করা যাবে না।
                            </p>

                            <div
                                class="bg-amber-50 border border-amber-200 rounded p-3 text-xs text-amber-900 space-y-1.5">
                                <div><strong>Head of Family:</strong> {{ $formData['hof_name'] ?? 'N/A' }}</div>
                                <div><strong>Contact Number:</strong> {{ $formData['contact_no'] ?? 'N/A' }}</div>
                                <div><strong>Total Family Members:</strong> {{ count($members) + 1 }}</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="bg-amber-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse gap-2">
                    <button type="button" wire:click="save" x-on:click="$dispatch('showloader'); window.isSubmitting = true;"
                        class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-emerald-600 text-base font-medium text-white hover:bg-emerald-700 focus:outline-none sm:ml-3 sm:w-auto sm:text-sm transition duration-150">
                        Yes, Submit / হ্যাঁ, জমা দিন
                    </button>
                    <button type="button" wire:click="closeSubmitModal"
                        class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none sm:mt-0 sm:w-auto sm:text-sm transition duration-150">
                        Cancel / বাতিল করুন
                    </button>
                </div>
            </div>
        </div>
    @endif
    {{-- Global Upload Modal for the entire form --}}
    @include('livewire.enquiry.global-upload-modal')

    {{-- Form Preview Modal (separate Livewire component) --}}
    @livewire('form-preview-modal')

    {{-- ✅ Application Submission Success Modal --}}
    @if ($showSuccessModal)
        <div class="fixed inset-0 z-[9999] flex items-center justify-center"
            style="background: rgba(0,0,0,0.6); backdrop-filter: blur(4px);">
            <div class="relative bg-white rounded-2xl shadow-2xl max-w-md w-full mx-4 overflow-hidden"
                style="border-top: 6px solid #16a34a;">

                {{-- Header ribbon --}}
                <div class="px-6 pt-8 pb-4 text-center"
                    style="background: linear-gradient(135deg, #f0fdf4, #dcfce7);">
                    {{-- Animated checkmark --}}
                    <div class="inline-flex items-center justify-center w-20 h-20 rounded-full mb-4 shadow-lg"
                        style="background: linear-gradient(135deg, #16a34a, #15803d);">
                        <svg class="w-10 h-10 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                d="M5 13l4 4L19 7" />
                        </svg>
                    </div>
                    <h2 class="text-2xl font-bold text-green-800">Application Submitted!</h2>
                    <p class="text-green-700 text-sm mt-1 font-medium">আবেদন সফলভাবে জমা হয়েছে</p>
                </div>

                {{-- Body --}}
                <div class="px-6 py-5 space-y-4">

                    {{-- Application ID highlighted box --}}
                    <div class="rounded-xl p-4 text-center"
                        style="background: linear-gradient(135deg, #78350f, #92400e); color: white;">
                        <p class="text-xs font-semibold uppercase tracking-widest mb-1" style="color: #fde68a;">Your
                            Temporary Application ID / আবেদন নম্বর</p>
                        <p class="text-xl font-mono font-bold tracking-wider break-all" style="color: #fef3c7;">
                            {{ $submittedAppId }}</p>
                    </div>

                    {{-- Details --}}
                    <div class="divide-y divide-gray-100 rounded-xl border border-gray-200 overflow-hidden">
                        <div class="flex items-center gap-3 px-4 py-3 bg-gray-50">
                            <svg class="w-5 h-5 flex-shrink-0" style="color: #b45309;" fill="none"
                                stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                            <div>
                                <p class="text-xs text-gray-500 uppercase tracking-wide font-semibold">Head of Family
                                    (HOF)</p>
                                <p class="text-sm font-semibold text-gray-800">{{ $submittedHofName ?: '—' }}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-3 px-4 py-3 bg-white">
                            <svg class="w-5 h-5 flex-shrink-0" style="color: #b45309;" fill="none"
                                stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                            <div>
                                <p class="text-xs text-gray-500 uppercase tracking-wide font-semibold">Submission Date
                                    &amp; Time</p>
                                <p class="text-sm font-semibold text-gray-800">{{ $submittedDate }}</p>
                            </div>
                        </div>
                    </div>

                    {{-- Instruction note --}}
                    <div class="flex items-start gap-2 rounded-lg px-3 py-2"
                        style="background: #fffbeb; border: 1px solid #fde68a;">
                        <svg class="w-4 h-4 flex-shrink-0 mt-0.5" style="color: #b45309;" fill="currentColor"
                            viewBox="0 0 20 20">
                            <path fill-rule="evenodd"
                                d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z"
                                clip-rule="evenodd" />
                        </svg>
                        <p class="text-xs text-amber-800">Please note your Application ID for future reference. আবেদন
                            নম্বরটি ভবিষ্যতের জন্য সংরক্ষণ করুন।</p>
                    </div>
                </div>

                {{-- Footer button --}}
                <div class="px-6 pb-6 flex flex-col gap-3">
                    {{-- Primary Action: Download PDF --}}
                    <button type="button" wire:click="downloadPdf"
                        class="w-full flex justify-center items-center px-4 py-3.5 rounded-xl font-bold text-white shadow-md hover:shadow-lg transition-all duration-200"
                        style="background: #b45309;" wire:loading.attr="disabled"
                        wire:loading.class="opacity-75 cursor-wait">

                        <div wire:loading.remove wire:target="downloadPdf"
                            class="flex items-center justify-center gap-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                            </svg>
                            <span class="text-[15px] tracking-wide">Download PDF / ডাউনলোড</span>
                        </div>

                        <div wire:loading wire:target="downloadPdf" class="flex items-center justify-center gap-2"
                            style="display: none;">
                            <svg class="animate-spin w-5 h-5 text-white" xmlns="http://www.w3.org/2000/svg"
                                fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10"
                                    stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor"
                                    d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                                </path>
                            </svg>
                            <span class="text-[15px] tracking-wide">Generating... / তৈরি হচ্ছে...</span>
                        </div>
                    </button>

                    {{-- Secondary Action: OK, Done --}}
                    <button type="button" wire:click="closeSuccessModal" id="close-success-modal-btn"
                        class="w-full flex justify-center items-center px-4 py-3.5 rounded-xl font-semibold text-gray-700 bg-gray-100 hover:bg-gray-200 transition-all duration-200 border border-transparent"
                        wire:loading.attr="disabled" wire:loading.class="opacity-75 cursor-wait">

                        <div wire:loading.remove wire:target="closeSuccessModal, downloadPdf"
                            class="flex items-center justify-center gap-2">
                            <svg class="w-5 h-5 text-gray-600" fill="none" stroke="currentColor" stroke-width="2"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                            <span class="text-[15px] tracking-wide">OK, Done / ঠিক আছে</span>
                        </div>

                        <div wire:loading wire:target="closeSuccessModal"
                            class="flex items-center justify-center gap-2" style="display: none;">
                            <svg class="animate-spin w-5 h-5 text-gray-500" xmlns="http://www.w3.org/2000/svg"
                                fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10"
                                    stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor"
                                    d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                                </path>
                            </svg>
                            <span class="text-[15px] tracking-wide">Closing... / বন্ধ হচ্ছে...</span>
                        </div>
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- Anti-Tamper Toast & Script --}}
    <div wire:ignore id="tamper-toast"
        class="fixed top-6 right-6 z-[9999] transform translate-x-full opacity-0 transition-all duration-500 flex flex-col"
        style="pointer-events: none;">
        <div
            class="bg-white border-l-4 border-red-500 rounded-lg shadow-[0_10px_40px_-10px_rgba(239,68,68,0.4)] p-4 flex items-start gap-4 w-80 overflow-hidden relative">

            {{-- Warning Icon with gentle pulse --}}
            <div class="flex-shrink-0 bg-red-100 rounded-full p-2 animate-pulse">
                <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                        d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
            </div>

            {{-- Text Content --}}
            <div class="flex-1 pt-1">
                <p class="font-bold text-red-800 text-base leading-tight font-sans">Security Alert!</p>
                <p class="text-xs text-red-600/80 font-semibold mt-0.5 tracking-wider">নিরাপত্তা সতর্কতা</p>
                <p class="text-sm text-gray-600 mt-2 leading-relaxed">
                    You are not allowed to edit this field.<br>
                    <span class="text-xs text-gray-500">এই ফিল্ড পরিবর্তন করার অনুমতি নেই।</span>
                </p>
            </div>

            {{-- Animated Progress Bar --}}
            <div class="absolute bottom-0 left-0 h-1 bg-red-500 w-full" id="tamper-toast-progress"
                style="transform-origin: left; transform: scaleX(1);"></div>
        </div>
    </div>

    <script wire:ignore>
        setTimeout(() => {
            const toast = document.getElementById('tamper-toast');
            const progress = document.getElementById('tamper-toast-progress');
            let toastTimeout;
            let isLivewireUpdating = false;

            const setupLivewireHooks = () => {
                Livewire.hook('commit', ({ succeed, fail }) => {
                    isLivewireUpdating = true;
                    succeed(() => { setTimeout(() => isLivewireUpdating = false, 500); });
                    fail(() => { setTimeout(() => isLivewireUpdating = false, 500); });
                });
            };

            if (typeof Livewire !== 'undefined') {
                setupLivewireHooks();
            } else {
                document.addEventListener('livewire:init', setupLivewireHooks);
            }

            function showTamperToast() {
                if (toast) {
                    // Reset animation states
                    toast.classList.remove('translate-x-full', 'opacity-0');
                    toast.classList.add('translate-x-0', 'opacity-100');

                    if (progress) {
                        progress.style.transition = 'none';
                        progress.style.transform = 'scaleX(1)';
                        // Force a reflow
                        void progress.offsetWidth;
                        // Start animation
                        progress.style.transition = 'transform 4s linear';
                        progress.style.transform = 'scaleX(0)';
                    }

                    clearTimeout(toastTimeout);
                    toastTimeout = setTimeout(() => {
                        toast.classList.remove('translate-x-0', 'opacity-100');
                        toast.classList.add('translate-x-full', 'opacity-0');
                    }, 4000);
                }
            }

            const observer = new MutationObserver((mutations) => {
                let tampered = false;
                mutations.forEach((mutation) => {
                    if (mutation.type === 'attributes') {
                        const attrName = mutation.attributeName;
                        if (attrName === 'disabled' || attrName === 'readonly') {
                            const target = mutation.target;
                            const tagName = target.tagName.toLowerCase();

                            // Only care about inputs, selects, and textareas
                            if (['input', 'select', 'textarea'].includes(tagName)) {
                                if (!target.hasAttribute(attrName)) {
                                    // It was removed! Re-apply it immediately.
                                    target.setAttribute(attrName, attrName === 'disabled' ?
                                        'disabled' : 'readonly');
                                    tampered = true;
                                }
                            }
                        }
                    }
                });

                if (tampered && !window.isSubmitting && !isLivewireUpdating) {
                    showTamperToast();
                }
            });

            // Observe the parent form
            const form = toast ? toast.closest('form') : document.querySelector('form');
            if (form) {
                observer.observe(form, {
                    subtree: true,
                    attributes: true,
                    attributeFilter: ['disabled', 'readonly']
                });
            }
        }, 500);
    </script>

</form>

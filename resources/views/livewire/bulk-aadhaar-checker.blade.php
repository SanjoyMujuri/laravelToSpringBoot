<div class="min-h-screen bg-gradient-to-br from-slate-50 via-blue-50 to-indigo-50 p-4 rounded-2xl">

    @php
        $unchecked = collect($entries)->where('status', null)->count();
        $available = collect($entries)->where('status', 'available')->count();
        $duplicate = collect($entries)->where('status', 'duplicate')->count();
        $errors    = collect($entries)->where('status', 'error')->count();
        $total     = count($entries);
    @endphp
    <div class="mb-6">
        <div class="flex items-center gap-3 mb-1">
            <div class="w-10 h-10 rounded-xl flex items-center justify-center shadow-md" style="background: linear-gradient(135deg, #4338ca, #6366f1);">
                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                </svg>
            </div>
            <div>
                <h1 class="text-xl font-bold text-slate-800">Aadhaar Availability Checker for Annapurna Yojana</h1>
                <p class="text-sm text-slate-500">আধার নম্বর পোর্টালে নিবন্ধিত কিনা যাচাই করুন</p>
            </div>
        </div>
    </div>
    @if ($total > 0)
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
        {{-- Total --}}
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 px-5 py-4 flex items-center gap-3">
            <div class="w-9 h-9 rounded-lg bg-indigo-50 flex items-center justify-center flex-shrink-0">
                <svg class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                </svg>
            </div>
            <div>
                <p class="text-2xl font-bold text-slate-800">{{ $total }}</p>
                <p class="text-xs text-slate-500 font-medium">Total Added</p>
            </div>
        </div>
        {{-- Available --}}
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 px-5 py-4 flex items-center gap-3">
            <div class="w-9 h-9 rounded-lg bg-emerald-50 flex items-center justify-center flex-shrink-0">
                <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
            </div>
            <div>
                <p class="text-2xl font-bold text-emerald-700">{{ $available }}</p>
                <p class="text-xs text-slate-500 font-medium">Available</p>
            </div>
        </div>
        {{-- Duplicate --}}
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 px-5 py-4 flex items-center gap-3">
            <div class="w-9 h-9 rounded-lg bg-red-50 flex items-center justify-center flex-shrink-0">
                <svg class="w-4 h-4 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                </svg>
            </div>
            <div>
                <p class="text-2xl font-bold text-red-700">{{ $duplicate }}</p>
                <p class="text-xs text-slate-500 font-medium">Duplicate</p>
            </div>
        </div>
        {{-- Pending / Error --}}
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 px-5 py-4 flex items-center gap-3">
            <div class="w-9 h-9 rounded-lg bg-amber-50 flex items-center justify-center flex-shrink-0">
                <svg class="w-4 h-4 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <div>
                <p class="text-2xl font-bold text-amber-700">{{ $unchecked + $errors }}</p>
                <p class="text-xs text-slate-500 font-medium">Pending / Error</p>
            </div>
        </div>
    </div>
    @endif

    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        {{-- ── INPUT SECTION ── --}}
        <div class="p-6 border-b border-slate-100">
            <p class="text-xs font-semibold text-slate-400 uppercase tracking-widest mb-4">Step 1 — Add Aadhaar Numbers</p>

            <div x-data="{
                val: @entangle('currentAadhaar'),
                error: '',
                valid: false,
                check() {
                    if (!this.val || this.val.length === 0) {
                        this.valid = false;
                        this.error = '';
                        return;
                    }
                    let cleaned = window.cleanInput.numeric(this.val, 12);
                    if (this.val !== cleaned) { this.val = cleaned; }
                    if (this.val.length < 12) {
                        this.valid = false;
                        this.error = this.val.length > 0 ? 'Enter all 12 digits' : '';
                        return;
                    }
                    this.valid = window.checkValid.aadhaar(this.val);
                    this.error = !this.valid ? 'Invalid Aadhaar (checksum error)' : '';
                }
            }" x-init="check(); $watch('val', () => check())" class="flex flex-col gap-2">

                <div class="flex flex-col sm:flex-row gap-4 items-start">
                    
                    {{-- Input Field Container --}}
                    <div class="flex-1 w-full">
                        <div class="relative flex items-center bg-white rounded-xl border border-slate-300 shadow-sm transition-all duration-200 overflow-hidden"
                            :class="val && val.length === 12
                                ? (valid ? 'border-emerald-500 ring-1 ring-emerald-500' : 'border-red-500 ring-1 ring-red-500')
                                : 'focus-within:border-indigo-500 focus-within:ring-1 focus-within:ring-indigo-500'">
                            
                            {{-- Icon --}}
                            <div class="pl-4 pr-3 flex items-center justify-center">
                                <svg class="w-5 h-5 transition-colors duration-200"
                                    :class="val && val.length === 12 ? (valid ? 'text-emerald-500' : 'text-red-500') : 'text-slate-400'"
                                    fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2"/>
                                </svg>
                            </div>

                            {{-- Input --}}
                            <input
                                type="text"
                                x-model="val"
                                wire:keydown.enter="addAadhaar"
                                maxlength="12"
                                inputmode="numeric"
                                placeholder="Enter 12-digit Aadhaar number (আধার নম্বর লিখুন)..."
                                class="w-full py-3.5 pr-4 text-slate-700 font-mono tracking-[0.2em] text-base bg-transparent border-none focus:ring-0 placeholder:font-sans placeholder:tracking-normal placeholder:text-slate-400 placeholder:text-sm">
                        </div>

                        {{-- Validation Feedback Messages --}}
                        <div class="mt-2 pl-1 h-5 flex items-center">
                            <template x-if="valid">
                                <span class="inline-flex items-center gap-1.5 text-xs font-bold text-emerald-600 tracking-wide uppercase">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/>
                                    </svg>
                                    Valid Aadhaar
                                </span>
                            </template>
                            <template x-if="!valid && error">
                                <span class="inline-flex items-center gap-1.5 text-xs font-bold text-red-500 tracking-wide uppercase" x-text="error"></span>
                            </template>
                            
                            {{-- Server-side Error --}}
                            @if(is_object($errors) && method_exists($errors, 'has') && $errors->has('currentAadhaar'))
                                <span class="inline-flex items-center gap-1.5 text-xs font-bold text-red-600 tracking-wide uppercase" x-show="!error && valid">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                    {{ $errors->first('currentAadhaar') }}
                                </span>
                            @endif
                        </div>
                    </div>

                    {{-- Add Button --}}
                    <button
                        type="button"
                        wire:click="addAadhaar"
                        :disabled="!valid"
                        :class="valid
                            ? 'bg-indigo-600 hover:bg-indigo-700 hover:shadow-md text-white cursor-pointer active:scale-95'
                            : 'bg-slate-100 text-slate-400 cursor-not-allowed border border-slate-200'"
                        class="inline-flex items-center justify-center gap-2 px-8 py-3.5 rounded-xl font-semibold transition-all duration-200 whitespace-nowrap shadow-sm h-[54px] w-full sm:w-auto">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                        </svg>
                        Add to List
                    </button>
                </div>
            </div>
        </div>
        {{-- ── LIST SECTION ── --}}
        @if ($total > 0)
        {{-- Action toolbar --}}
        <div class="px-6 py-4 bg-slate-50 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <p class="text-xs font-semibold text-slate-400 uppercase tracking-widest">Step 2 — Verify</p>
            <div class="flex items-center gap-2">
                @if ($unchecked > 0)
                <button
                    type="button"
                    wire:click="checkAll"
                    wire:loading.attr="disabled"
                    wire:target="checkAll"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-sm font-semibold text-white
                           disabled:opacity-50 shadow-sm hover:shadow-md active:scale-95 transition-all duration-150"
                    style="background: linear-gradient(135deg, #059669, #10b981);">
                    <span wire:loading.remove wire:target="checkAll" class="flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        Check All
                        <span class="bg-white/25 text-white text-xs font-bold px-2 py-0.5 rounded-full">{{ $unchecked }}</span>
                    </span>
                    <span wire:loading wire:target="checkAll" class="flex items-center gap-2">
                        <svg class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                        </svg>
                        Checking…
                    </span>
                </button>
                @endif
                <button
                    type="button"
                    wire:click="clearAll"
                    wire:confirm="Clear all entries? This cannot be undone."
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold
                           bg-white border border-slate-200 text-slate-600
                           hover:bg-red-50 hover:border-red-200 hover:text-red-600
                           shadow-sm transition-all duration-150 active:scale-95">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                    Clear All
                </button>
            </div>
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-slate-100">
                        <th class="px-6 py-3 text-left text-xs font-bold text-slate-400 uppercase tracking-wider w-12">#</th>
                        <th class="px-6 py-3 text-left text-xs font-bold text-slate-400 uppercase tracking-wider">Aadhaar Number</th>
                        <th class="px-6 py-3 text-left text-xs font-bold text-slate-400 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-bold text-slate-400 uppercase tracking-wider">Result</th>
                        <th class="px-6 py-3 text-center text-xs font-bold text-slate-400 uppercase tracking-wider w-24">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @foreach ($entries as $i => $entry)
                    <tr class="group hover:bg-slate-50/70 transition-colors duration-100" wire:key="entry-{{ $i }}">

                        {{-- Index --}}
                        <td class="px-6 py-4 text-slate-300 text-xs font-mono font-bold">
                            {{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}
                        </td>

                        {{-- Aadhaar number --}}
                        <td class="px-6 py-4">
                            <span class="font-mono font-semibold text-slate-700 tracking-widest text-sm">
                                {{ substr($entry['aadhaar'], 0, 4) }}
                                <span class="text-slate-300 mx-0.5">·</span>
                                {{ substr($entry['aadhaar'], 4, 4) }}
                                <span class="text-slate-300 mx-0.5">·</span>
                                {{ substr($entry['aadhaar'], 8, 4) }}
                            </span>
                        </td>

                        {{-- Status badge --}}
                        <td class="px-6 py-4">
                            @if ($entry['status'] === null)
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-500">
                                    <span class="w-1.5 h-1.5 rounded-full bg-slate-400 animate-pulse"></span>
                                    Pending
                                </span>
                            @elseif ($entry['status'] === 'available')
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    Available
                                </span>
                            @elseif ($entry['status'] === 'duplicate')
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-700">
                                    <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>
                                    Duplicate
                                </span>
                            @elseif ($entry['status'] === 'error')
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-700">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                    Server Error
                                </span>
                            @endif
                        </td>

                        {{-- Result message --}}
                        <td class="px-6 py-4">
                            @if ($entry['status'] === null)
                                <span class="text-slate-300 text-xs italic">Not checked yet</span>
                            @elseif ($entry['status'] === 'available')
                                <span class="inline-flex items-center gap-1.5 text-emerald-700 text-xs font-semibold">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                    </svg>
                                    Not registered in portal — can be used
                                </span>
                            @elseif ($entry['status'] === 'duplicate')
                                <span class="inline-flex items-start gap-1.5 text-red-700 text-xs font-medium">
                                    <svg class="w-3.5 h-3.5 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                                    </svg>
                                    {{ $entry['message'] }}
                                </span>
                            @elseif ($entry['status'] === 'error')
                                <span class="text-amber-700 text-xs">{{ Str::limit($entry['message'], 80) }}</span>
                            @endif
                        </td>
                        {{-- Actions --}}
                        <td class="px-6 py-4 text-center">
                            <div class="inline-flex items-center gap-1">
                                {{-- Retry (error only) --}}
                                @if ($entry['status'] === 'error')
                                <button
                                    type="button"
                                    wire:click="recheckEntry({{ $i }})"
                                    wire:loading.attr="disabled"
                                    wire:target="recheckEntry({{ $i }})"
                                    title="Retry check"
                                    class="p-1.5 rounded-lg text-amber-500 hover:bg-amber-50 hover:text-amber-700 transition-colors">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                    </svg>
                                </button>
                                @endif

                                {{-- Remove --}}
                                <button
                                    type="button"
                                    wire:click="removeEntry({{ $i }})"
                                    title="Remove"
                                    class="p-1.5 rounded-lg text-slate-400 hover:bg-red-50 hover:text-red-500 transition-colors">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                    </svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @else
        {{-- ── EMPTY STATE ── --}}
        <div class="py-16 text-center">
            <div class="w-16 h-16 rounded-2xl bg-indigo-50 flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8 text-indigo-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                        d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                </svg>
            </div>
            <p class="text-slate-500 font-semibold text-sm">No Aadhaar numbers added yet</p>
            <p class="text-slate-400 text-xs mt-1">Enter a 12-digit number above and press <strong>Add to List</strong> to begin.</p>
        </div>
        @endif

    </div>{{-- /main card --}}
</div>

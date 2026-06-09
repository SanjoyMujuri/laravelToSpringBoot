<div>
    <!-- Top Header Card -->
    <div class="bg-[#fdfefe] border border-gray-100 shadow-sm rounded-lg mb-6">
        <div class="flex justify-between items-center p-4 px-6">
            <div class="flex items-center">
                <div class="flex justify-center items-center mr-4 w-11 h-11 bg-orange-50 text-orange-600 border border-orange-100 rounded-md">
                    <i class="fa fa-file-text-o text-xl"></i>
                </div>
                <div>
                    <h5 class="mb-0 font-bold text-slate-800 text-lg">Office Wise Role Limits</h5>
                    <div class="text-gray-500 text-xs mt-0.5">Manage operator and verifier limits for Block & Subdivision offices</div>
                </div>
            </div>
            <a href="{{ route('dashboard') }}" class="text-white px-5 py-2 rounded-full flex items-center transition hover:bg-cyan-600 bg-[#0aa5b6] text-sm font-medium shadow-sm">
                <i class="fa fa-arrow-left mr-2"></i> Back
            </a>
        </div>
    </div>

    <!-- Main Content Card -->
    <div class="bg-white border border-gray-100 shadow-sm rounded-xl overflow-hidden">
        <div class="p-6">
            @if (session()->has('message'))
            <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg mb-6 flex items-center shadow-sm" role="alert">
                <i class="fa fa-check-circle mr-3 text-lg"></i>
                <span class="block sm:inline font-medium">{{ session('message') }}</span>
            </div>
            @endif

            <!-- Filter Row -->
            <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center mb-6 gap-4">
                <!-- Search Input -->
                <div class="relative w-full lg:w-auto flex-grow max-w-md">
                    <i class="fa fa-search absolute text-orange-600 left-4 top-1/2 -translate-y-1/2"></i>
                    <input type="text" class="w-full border border-orange-200 text-slate-700 pl-11 pr-4 py-2.5 rounded-full focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent shadow-sm text-sm" placeholder="Search by office or district name..." wire:model.live.debounce.300ms="search">
                </div>

                <div class="flex items-center flex-wrap gap-4 lg:gap-6">
                    <!-- District Select -->
                    <div class="flex items-center">
                        <span class="text-slate-500 mr-2 text-sm font-semibold">District:</span>
                        <select class="border border-orange-200 text-slate-700 bg-white rounded-md py-1.5 pl-3 pr-8 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent shadow-sm" wire:model.live="selectedDistrict">
                            <option value="">All Districts</option>
                            @foreach($districts as $district)
                            <option value="{{ $district->id }}">{{ $district->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Office Type Select -->
                    <div class="flex items-center">
                        <span class="text-slate-500 mr-2 text-sm font-semibold">Office Type:</span>
                        <select class="border border-orange-200 text-slate-700 bg-white rounded-md py-1.5 pl-3 pr-8 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent shadow-sm" wire:model.live="selectedOfficeType">
                            <option value="">All Types</option>
                            @foreach($officeTypes as $type)
                            <option value="{{ $type->code }}">{{ $type->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Rows per page -->
                    <div class="flex items-center">
                        <span class="text-slate-500 mr-2 text-sm font-semibold">Rows per page:</span>
                        <select class="border border-orange-200 text-slate-700 bg-white rounded-md py-1.5 pl-3 pr-8 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent shadow-sm" wire:model.live="perPage">
                            <option value="10">10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                        </select>
                    </div>

                    <!-- Showing count -->
                    <div class="flex items-center px-4 py-1.5 bg-orange-50 border border-orange-100 rounded-full shadow-sm">
                        <span class="text-orange-500 text-[8px] mr-2"><i class="fa fa-circle"></i></span>
                        <span class="text-sm font-bold text-orange-800">Showing {{ $offices->firstItem() ?? 0 }} - {{ $offices->lastItem() ?? 0 }} of {{ $offices->total() }} offices</span>
                    </div>
                </div>
            </div>

            <!-- Table -->
            <div class="overflow-x-auto rounded-lg shadow-sm border border-slate-200">
                <table class="w-full text-left border-collapse bg-white">
                    <thead class="bg-[#a03c17] text-white">
                        <tr class="text-xs uppercase tracking-wider">
                            <th class="py-4 px-6 font-semibold w-[40%]">OFFICE DETAILS</th>
                            <th class="py-4 px-6 font-semibold w-[25%]">LOCATION</th>
                            <th class="py-4 px-6 font-semibold text-center w-[17.5%]">MAX OPERATORS</th>
                            <th class="py-4 px-6 font-semibold text-center w-[17.5%]">MAX VERIFIERS</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($offices as $office)
                        <tr class="hover:bg-slate-50 transition duration-150 ease-in-out">
                            <td class="py-4 px-6">
                                <div class="flex items-center">
                                    <div class="flex justify-center items-center mr-4 w-8 h-8 border border-orange-200 bg-orange-50 text-orange-600 rounded-full shrink-0 shadow-sm">
                                        <i class="fa fa-chevron-right text-[10px]"></i>
                                    </div>
                                    <div>
                                        <div class="font-bold text-slate-800 text-sm">{{ $office->name }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="py-4 px-6">
                                <div class="font-bold text-slate-700 uppercase text-[13px] tracking-wide">{{ $office->district->name ?? 'N/A' }}</div>
                                <div class="text-slate-500 uppercase text-xs mt-1 tracking-wide">{{ $office->officeType->name ?? 'N/A' }}</div>
                            </td>
                            <td class="py-4 px-6">
                                <div class="flex items-center mx-auto border border-orange-200 rounded-md overflow-hidden bg-white max-w-[120px] shadow-sm focus-within:ring-2 focus-within:ring-orange-500 focus-within:border-transparent transition">
                                    <span class="bg-slate-50 text-slate-600 px-3 py-2 text-xs font-medium border-r border-orange-200 whitespace-nowrap" title="Existing / Limit">{{ $userCounts[$office->id]['operator'] }} /</span>
                                    <input type="number" min="1" class="w-full border-0 text-center font-bold text-slate-800 py-2 px-2 text-sm focus:outline-none focus:ring-0 bg-transparent" wire:model.defer="limits.{{ $office->id }}.max_operator">
                                </div>
                                @error('limits.'.$office->id.'.max_operator') <div class="text-red-500 text-[11px] mt-1.5 text-center font-medium">{{ $message }}</div> @enderror
                            </td>
                            <td class="py-4 px-6">
                                <div class="flex items-center mx-auto border border-orange-200 rounded-md overflow-hidden bg-white max-w-[120px] shadow-sm focus-within:ring-2 focus-within:ring-orange-500 focus-within:border-transparent transition">
                                    <span class="bg-slate-50 text-slate-600 px-3 py-2 text-xs font-medium border-r border-orange-200 whitespace-nowrap" title="Existing / Limit">{{ $userCounts[$office->id]['verifier'] }} /</span>
                                    <input type="number" min="1" class="w-full border-0 text-center font-bold text-slate-800 py-2 px-2 text-sm focus:outline-none focus:ring-0 bg-transparent" wire:model.defer="limits.{{ $office->id }}.max_verifier">
                                </div>
                                @error('limits.'.$office->id.'.max_verifier') <div class="text-red-500 text-[11px] mt-1.5 text-center font-medium">{{ $message }}</div> @enderror
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="text-center py-12">
                                <div class="mb-4"><i class="fa fa-folder-open-o text-5xl text-slate-300"></i></div>
                                <div class="text-slate-500 font-medium text-sm">No offices found matching your criteria.</div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-6 flex justify-between items-center pt-2">
                <div class="w-full md:w-auto overflow-x-auto">
                    {{ $offices->links() }}
                </div>
                <button wire:click="save" class="text-white px-6 py-2.5 shadow-md flex items-center bg-[#a03c17] hover:bg-[#853010] transition-colors rounded-full font-medium text-sm ml-4 shrink-0">
                    <i class="fa fa-save mr-2"></i> Save Changes
                </button>
            </div>
        </div>
    </div>
</div>
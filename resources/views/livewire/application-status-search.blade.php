<div class="min-h-screen bg-gray-50">
    <!-- Premium Header Area -->
    <div class="bg-gradient-to-br from-[#b34700] via-[#e06b00] to-[#f5a623] px-4 sm:px-6 lg:px-8 text-center relative overflow-hidden pt-10 pb-24 sm:pt-16 sm:pb-32">
        <!-- Abstract Background Shapes -->
        <div class="absolute top-0 left-0 w-full h-full overflow-hidden z-0 pointer-events-none">
            <div class="absolute -top-24 -left-24 w-72 h-72 sm:w-96 sm:h-96 rounded-full bg-white opacity-10 mix-blend-overlay filter blur-3xl"></div>
            <div class="absolute bottom-0 right-0 w-48 h-48 sm:w-64 sm:h-64 rounded-full bg-white opacity-10 mix-blend-overlay filter blur-2xl"></div>
        </div>
        
        <div class="relative z-10 max-w-3xl mx-auto flex flex-col items-center justify-center">
            <span class="inline-flex items-center gap-2 py-1.5 px-3.5 sm:px-4 rounded-full bg-white/20 border border-white/30 backdrop-blur-md text-xs sm:text-sm font-bold text-white mb-4 sm:mb-5 shadow-sm">
                <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                Annapurna Yojana Portal
            </span>
            <h1 class="text-3xl sm:text-5xl lg:text-6xl font-extrabold text-white tracking-tight drop-shadow-lg leading-tight">
                Application <span class="text-[#ffe0b2]">Status Tracker</span>
            </h1>
            <p class="mt-3 sm:mt-5 text-base sm:text-xl text-white/90 font-medium max-w-2xl mx-auto leading-relaxed drop-shadow">
                Track the complete journey and current status of your application instantly.
            </p>
        </div>
    </div>

    <!-- Search Form Card (Overlapping) -->
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 relative z-20 -mt-16 sm:-mt-20">
        <div class="bg-white rounded-2xl sm:rounded-3xl shadow-2xl p-4 sm:p-6 md:p-8 border border-gray-100 backdrop-blur-xl bg-white/95">
            <form wire:submit.prevent="search" class="flex flex-col md:flex-row items-stretch md:items-end gap-4" x-data>
                
                <!-- District -->
                <div class="w-full md:w-64 flex-shrink-0">
                    <label for="selectedDistrict" class="block text-xs sm:text-sm font-bold text-gray-700 mb-1.5 sm:mb-2 ml-1">District</label>
                    <div class="relative group">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                            <svg class="h-5 w-5 text-[#e06b00]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            </svg>
                        </div>
                        <select id="selectedDistrict" wire:model="selectedDistrict" class="block w-full pl-10 pr-8 py-3 sm:py-3.5 text-sm sm:text-base text-gray-900 border-2 border-gray-200 focus:outline-none focus:ring-0 focus:border-[#e06b00] rounded-xl sm:rounded-2xl transition duration-200 bg-gray-50 shadow-inner hover:border-[#e06b00]/50 font-semibold cursor-pointer">
                            <option value="">Select District</option>
                            @foreach($districts as $dist)
                                <option value="{{ $dist['id'] }}">{{ $dist['text'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    @error('selectedDistrict') <span class="text-red-500 text-xs sm:text-sm mt-1.5 ml-1 block font-bold">{{ $message }}</span> @enderror
                </div>

                <!-- Search By -->
                <div class="w-full md:w-48 flex-shrink-0">
                    <label for="searchType" class="block text-xs sm:text-sm font-bold text-gray-700 mb-1.5 sm:mb-2 ml-1">Search By</label>
                    <div class="relative group">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                            <svg class="h-5 w-5 text-[#e06b00]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                        </div>
                        <select id="searchType" wire:model="searchType" x-model="$wire.searchType" class="block w-full pl-10 pr-8 py-3 sm:py-3.5 text-sm sm:text-base text-gray-900 border-2 border-gray-200 focus:outline-none focus:ring-0 focus:border-[#e06b00] rounded-xl sm:rounded-2xl transition duration-200 bg-gray-50 shadow-inner hover:border-[#e06b00]/50 font-semibold cursor-pointer">
                            <option value="aadhaar">Aadhaar</option>
                            <option value="phone">Phone</option>
                            <option value="app_id">Application ID</option>
                        </select>
                    </div>
                    @error('searchType') <span class="text-red-500 text-xs sm:text-sm mt-1.5 ml-1 block font-bold">{{ $message }}</span> @enderror
                </div>

                <!-- Aadhaar/Phone/App ID Input -->
                <div class="w-full flex-1">
                    <label for="searchValue" x-text="$wire.searchType === 'aadhaar' ? 'Aadhaar Number' : ($wire.searchType === 'phone' ? 'Phone Number' : 'Application ID')" class="block text-xs sm:text-sm font-bold text-gray-700 mb-1.5 sm:mb-2 ml-1">Aadhaar Number</label>
                    <div class="relative group">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                            <svg class="h-5 w-5 text-[#e06b00]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path></svg>
                        </div>
                        <input type="text" id="searchValue" wire:model="searchValue" :maxlength="$wire.searchType === 'aadhaar' ? 12 : ($wire.searchType === 'phone' ? 10 : 20)" oninput="this.value = this.value.replace(/[^0-9]/g, '')" :placeholder="$wire.searchType === 'aadhaar' ? 'Enter Aadhaar' : ($wire.searchType === 'phone' ? 'Enter Phone' : 'Enter Application ID')" class="block w-full pl-10 pr-3 py-3 sm:py-3.5 text-sm sm:text-base text-gray-900 font-bold tracking-wider border-2 border-gray-200 rounded-xl sm:rounded-2xl bg-gray-50 shadow-inner placeholder-gray-400 focus:outline-none focus:ring-0 focus:border-[#e06b00] transition duration-200 hover:border-[#e06b00]/50">
                    </div>
                    @error('searchValue') <span class="text-red-500 text-xs sm:text-sm mt-1.5 ml-1 block font-bold">{{ $message }}</span> @enderror
                </div>

                <!-- Action Buttons -->
                <div class="w-full md:w-auto flex-shrink-0 flex flex-col sm:flex-row gap-2">
                    <button type="submit" class="w-full sm:w-auto px-6 py-3 sm:py-3.5 inline-flex items-center justify-center border border-transparent text-sm sm:text-base font-bold rounded-xl text-white bg-gradient-to-r from-[#e06b00] to-[#b34700] hover:from-[#f5a623] hover:to-[#e06b00] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#e06b00] shadow-xl hover:shadow-2xl transition-all duration-300 ease-in-out transform hover:-translate-y-0.5">
                        <svg wire:loading.remove wire:target="search" class="w-5 h-5 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                        <svg wire:loading wire:target="search" class="animate-spin -ml-1 mr-2 h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                        Search
                    </button>
                    <button type="button" wire:click="clearSearch" class="w-full sm:w-auto px-6 py-3 sm:py-3.5 border-2 border-gray-200 text-sm sm:text-base font-bold rounded-xl text-gray-700 bg-gray-50 hover:bg-gray-100 hover:border-gray-300 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-400 transition-all duration-200">
                        Clear
                    </button>
                </div>
            </form>
        </div>

        <!-- Results Section -->
        @if($searched)
            <div wire:loading.remove wire:target="search" class="mt-6 sm:mt-8">
                @if($searchTime)
                    <div class="mb-3 sm:mb-4 text-xs sm:text-sm text-gray-500 font-semibold flex items-center gap-1.5 justify-end">
                        <svg class="w-4 h-4 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                        Search completed in <span class="text-gray-900 font-black">{{ $searchTime }}</span> seconds.
                    </div>
                @endif
                @if(empty($results))
                    <div class="bg-white rounded-2xl shadow-sm p-8 sm:p-12 text-center border border-gray-100">
                        <svg class="mx-auto h-10 w-10 sm:h-12 sm:w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <h3 class="mt-2 text-sm font-medium text-gray-900">No applications found</h3>
                        <p class="mt-1 text-xs sm:text-sm text-gray-500">We couldn't find any 'O' or 'C' applications matching that number.</p>
                    </div>
                @else
                    <div x-data="{ activeTab: 0 }" wire:key="results-tab-container-{{ count($results) }}" class="flex flex-col lg:flex-row gap-6 sm:gap-8 items-start">
                        
                        <!-- Sidebar / Member Selector -->
                        <div class="w-full lg:w-1/3 bg-white rounded-2xl shadow-lg border border-gray-100 p-4 sm:p-5 lg:sticky lg:top-6">
                            <h3 class="text-lg sm:text-xl font-black text-gray-800 mb-3 sm:mb-4 pb-2.5 sm:pb-3 border-b border-gray-100 flex items-center">
                                <svg class="w-5 h-5 text-[#e06b00] mr-2 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                                Family Members
                            </h3>
                            <div class="space-y-3 sm:space-y-4">
                                @foreach(collect($results)->groupBy('app_id_display') as $appId => $familyMembers)
                                    <div class="bg-gray-50/70 p-2.5 sm:p-3 rounded-2xl border border-gray-100/80 shadow-sm">
                                        <div class="mb-1.5 sm:mb-2 px-1 flex flex-col">
                                            <span class="text-[10px] font-black text-gray-400 tracking-wider uppercase">Family / Application ID</span>
                                            <span class="text-xs sm:text-sm font-extrabold text-[#e06b00] break-all">{{ $appId }}</span>
                                        </div>
                                        <div class="space-y-2">
                                            @foreach($familyMembers as $sidebarRes)
                                                <div @click="activeTab = {{ $sidebarRes['index'] }}" 
                                                     :class="activeTab === {{ $sidebarRes['index'] }} ? 'border-orange-500 bg-orange-50 shadow-md ring-1 ring-orange-500 scale-[1.01]' : 'border-gray-100 bg-white hover:border-orange-200 hover:shadow-sm opacity-80 hover:opacity-100'"
                                                     class="cursor-pointer p-2.5 sm:p-3 rounded-xl border-2 transition-all duration-300 ease-out">
                                                    <div class="flex items-center space-x-2.5 sm:space-x-3">
                                                        <div :class="activeTab === {{ $sidebarRes['index'] }} ? 'bg-orange-500 text-white shadow-lg' : 'bg-orange-100 text-orange-600'"
                                                             class="w-8 h-8 sm:w-9 sm:h-9 rounded-full flex items-center justify-center flex-shrink-0 transition-all duration-300">
                                                            <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                                                        </div>
                                                        <div class="overflow-hidden w-full">
                                                            <h4 :class="activeTab === {{ $sidebarRes['index'] }} ? 'text-gray-900 font-black' : 'text-gray-700 font-bold'" class="truncate text-xs sm:text-sm transition-colors duration-300" title="{{ $sidebarRes['name'] }}">{{ $sidebarRes['name'] }}</h4>
                                                            <div class="flex items-center justify-between text-[10px] mt-0.5">
                                                                <span class="font-bold {{ strtolower($sidebarRes['status']) == 'approved' ? 'text-green-600' : 'text-orange-500' }}">{{ $sidebarRes['status'] }}</span>
                                                                <span class="text-gray-400 font-bold">{{ $sidebarRes['relation'] }}</span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <!-- Main Content -->
                        <div class="w-full lg:w-2/3">
                            @foreach($results as $index => $res)
                                <div x-show="activeTab === {{ $res['index'] }}" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 transform translate-x-4" x-transition:enter-end="opacity-100 transform translate-x-0" style="display: none;">
                                    <div class="bg-white rounded-2xl shadow-lg border border-gray-100 overflow-hidden">
                                        
                                        <!-- Premium Application Header Card -->
                                        <div class="bg-gradient-to-br from-[#b34700] via-[#e06b00] to-[#f5a623] px-4 py-6 sm:px-8 sm:py-8 relative overflow-hidden text-white shadow-inner">
                                            <!-- Decorative abstract circles -->
                                            <div class="absolute -right-16 -top-16 w-64 h-64 border-4 border-white opacity-10 rounded-full pointer-events-none"></div>
                                            <div class="absolute right-10 -bottom-20 w-48 h-48 bg-white opacity-10 rounded-full blur-2xl pointer-events-none"></div>
                                            <div class="absolute -left-10 top-1/2 w-32 h-32 bg-yellow-400 opacity-20 rounded-full mix-blend-overlay filter blur-xl pointer-events-none"></div>
                                            
                                            <div class="relative z-10 flex flex-col md:flex-row md:justify-between items-start md:items-center gap-4 sm:gap-6">
                                                <div class="flex items-start sm:items-center space-x-3 sm:space-x-5 w-full md:w-auto">
                                                    <div class="h-14 w-14 sm:h-20 sm:w-20 rounded-2xl bg-white/20 backdrop-blur-md flex items-center justify-center border border-white/30 shadow-lg flex-shrink-0 transform rotate-3 hover:rotate-0 transition-transform duration-300">
                                                        <svg class="w-7 h-7 sm:w-10 sm:h-10 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                                                    </div>
                                                    <div class="min-w-0 flex-1">
                                                        <h3 class="text-xl sm:text-3xl font-black tracking-tight drop-shadow-md truncate">{{ $res['name'] }}</h3>
                                                        <div class="mt-2 flex flex-wrap items-center gap-1.5 sm:gap-3 text-white/90 text-xs sm:text-sm font-medium">
                                                            @if($res['app_id_display'] !== 'N/A')
                                                            <span class="flex items-center bg-black/10 px-2.5 py-1 rounded-full max-w-full truncate"><svg class="w-3.5 h-3.5 mr-1 opacity-70 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6M9 16h6M7 7h10a2 2 0 012 2v10a2 2 0 01-2 2H7a2 2 0 01-2-2V9a2 2 0 012-2z"></path></svg> App ID: {{ $res['app_id_display'] }}</span>
                                                            @endif
                                                            <span class="flex items-center bg-black/10 px-2.5 py-1 rounded-full max-w-full truncate"><svg class="w-3.5 h-3.5 mr-1 opacity-70 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"></path></svg> {{ $res['aadhaar'] ?: 'N/A' }}</span>
                                                            <span class="flex items-center bg-black/10 px-2.5 py-1 rounded-full max-w-full truncate"><svg class="w-3.5 h-3.5 mr-1 opacity-70 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"></path></svg> {{ $res['mobile'] ?: 'N/A' }}</span>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="text-left md:text-right w-full md:w-auto pt-1 md:pt-0">
                                                    <span class="inline-flex items-center px-4 py-2 sm:px-6 sm:py-2.5 rounded-full text-xs sm:text-sm font-extrabold shadow-xl tracking-wider uppercase
                                                        {{ strtolower($res['status']) == 'approved' ? 'bg-green-400 text-green-900 border-2 border-green-300' : 
                                                           (strtolower($res['status']) == 'rejected' ? 'bg-red-400 text-red-900 border-2 border-red-300' : 
                                                           (strtolower($res['status']) == 'verified' ? 'bg-blue-400 text-blue-900 border-2 border-blue-300' : 'bg-yellow-300 text-yellow-900 border-2 border-yellow-200')) }} transform hover:scale-105 transition-transform">
                                                        <span class="animate-pulse w-2 h-2 rounded-full mr-2 {{ strtolower($res['status']) == 'approved' ? 'bg-green-900' : 'bg-yellow-900' }}"></span>
                                                        {{ $res['status'] }}
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <!-- Sleek Info Grid -->
                                        <div class="px-4 py-6 sm:px-6 sm:py-8 bg-gray-50 border-b border-gray-100">
                                            <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                                                <div class="bg-white p-3.5 sm:p-4 rounded-xl shadow-sm border border-gray-100 hover:shadow-md transition-shadow">
                                                    <p class="text-[10px] font-bold tracking-widest text-[#e06b00] uppercase mb-1">Source / Origin</p>
                                                    <p class="text-xs sm:text-sm text-gray-800 font-bold truncate" title="{{ $res['source'] }}">{{ $res['source'] }}</p>
                                                </div>
                                                <div class="bg-white p-3.5 sm:p-4 rounded-xl shadow-sm border border-gray-100 hover:shadow-md transition-shadow">
                                                    <p class="text-[10px] font-bold tracking-widest text-[#e06b00] uppercase mb-1">Block / Municipality</p>
                                                    <p class="text-xs sm:text-sm text-gray-800 font-bold truncate" title="{{ $res['block'] }}">{{ $res['block'] }}</p>
                                                </div>
                                                <div class="bg-white p-3.5 sm:p-4 rounded-xl shadow-sm border border-gray-100 hover:shadow-md transition-shadow">
                                                    <p class="text-[10px] font-bold tracking-widest text-[#e06b00] uppercase mb-1">District</p>
                                                    <p class="text-xs sm:text-sm text-gray-800 font-bold truncate" title="{{ $res['district'] }}">{{ $res['district'] }}</p>
                                                </div>
                                                <div class="bg-white p-3.5 sm:p-4 rounded-xl shadow-sm border border-gray-100 hover:shadow-md transition-shadow">
                                                    <p class="text-[10px] font-bold tracking-widest text-[#e06b00] uppercase mb-1">Submission Date</p>
                                                    <p class="text-xs sm:text-sm text-gray-800 font-bold truncate" title="{{ $res['created_at'] }}">{{ $res['created_at'] }}</p>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Modern Application Data Widget -->
                                        <div class="px-4 py-6 sm:px-8 sm:py-8 bg-white border-b border-gray-100 relative">
                                            <div class="absolute right-0 top-0 w-24 h-24 bg-orange-50 rounded-bl-full opacity-50 pointer-events-none"></div>
                                            
                                            <h4 class="text-base sm:text-lg font-black text-gray-900 mb-4 sm:mb-6 flex items-center relative z-10">
                                                <span class="w-7 h-7 sm:w-8 sm:h-8 rounded-full bg-[#f5a623]/20 flex items-center justify-center mr-2.5 sm:mr-3 flex-shrink-0">
                                                    <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-[#b34700]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                                </span>
                                                Application Profile Data
                                            </h4>
                                            
                                            <div class="bg-gradient-to-r from-gray-50 to-white rounded-2xl p-4 sm:p-6 border border-gray-100 shadow-sm relative z-10">
                                                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-y-4 sm:gap-y-6 gap-x-3 sm:gap-x-4">
                                                    <div>
                                                        <p class="text-[10px] sm:text-xs text-gray-400 font-semibold uppercase mb-0.5">Application ID</p>
                                                        <p class="text-xs sm:text-sm font-bold text-gray-800 truncate" title="{{ $res['app_id_display'] }}">{{ $res['app_id_display'] }}</p>
                                                    </div>
                                                    <div>
                                                        <p class="text-[10px] sm:text-xs text-gray-400 font-semibold uppercase mb-0.5">Application Serial</p>
                                                        <p class="text-xs sm:text-sm font-bold text-gray-800 truncate">{{ $res['app_serial'] ?: 'N/A' }}</p>
                                                    </div>
                                                    <div>
                                                        <p class="text-[10px] sm:text-xs text-gray-400 font-semibold uppercase mb-0.5">Date of Birth</p>
                                                        <p class="text-xs sm:text-sm font-bold text-gray-800 truncate">{{ $res['dob'] }}</p>
                                                    </div>
                                                    <div>
                                                        <p class="text-[10px] sm:text-xs text-gray-400 font-semibold uppercase mb-0.5">Gender</p>
                                                        <p class="text-xs sm:text-sm font-bold text-gray-800 truncate">{{ $res['gender'] }}</p>
                                                    </div>
                                                    <div>
                                                        <p class="text-[10px] sm:text-xs text-gray-400 font-semibold uppercase mb-0.5">Relation with HOF</p>
                                                        <p class="text-xs sm:text-sm font-bold text-gray-800 truncate">{{ $res['relation'] }}</p>
                                                    </div>
                                                    @if(strtoupper(substr($res['gender'] ?? '', 0, 1)) === 'F')
                                                    <div>
                                                        <p class="text-[10px] sm:text-xs text-gray-400 font-semibold uppercase mb-0.5">Annapurna Yojana</p>
                                                        <p class="text-xs sm:text-sm font-bold {{ filter_var($res['applying_for_annapurna'], FILTER_VALIDATE_BOOLEAN) ? 'text-green-600' : 'text-red-600' }} truncate">{{ filter_var($res['applying_for_annapurna'], FILTER_VALIDATE_BOOLEAN) ? 'Applied' : 'Not Applied' }}</p>
                                                    </div>
                                                    @endif
                                                    <div>
                                                        <p class="text-[10px] sm:text-xs text-gray-400 font-semibold uppercase mb-0.5">Voter ID (EPIC)</p>
                                                        <p class="text-xs sm:text-sm font-bold text-gray-800 truncate">{{ $res['epic_no'] }}</p>
                                                    </div>
                                                    <div>
                                                        <p class="text-[10px] sm:text-xs text-gray-400 font-semibold uppercase mb-0.5">Ration Card</p>
                                                        <p class="text-xs sm:text-sm font-bold text-gray-800 truncate">{{ $res['ration_card'] }}</p>
                                                    </div>
                                                    <div>
                                                        <p class="text-[10px] sm:text-xs text-gray-400 font-semibold uppercase mb-0.5">PAN No</p>
                                                        <p class="text-xs sm:text-sm font-bold text-gray-800 truncate">{{ $res['pan_no'] }}</p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Workflow Timeline -->
                                        <div class="px-4 py-6 sm:px-8 sm:py-10 bg-white">
                                            <h4 class="text-base sm:text-lg font-black text-gray-900 mb-6 sm:mb-8 flex items-center">
                                                <span class="w-7 h-7 sm:w-8 sm:h-8 rounded-full bg-[#f5a623]/20 flex items-center justify-center mr-2.5 sm:mr-3 flex-shrink-0">
                                                    <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-[#b34700]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                                </span>
                                                Journey Timeline
                                            </h4>
                                            
                                            <div class="relative max-w-3xl">
                                                <!-- Vertical line -->
                                                <div class="absolute inset-0 left-3.5 sm:left-5 w-0.5 bg-gray-200 h-full" aria-hidden="true"></div>
                                                
                                                <ul role="list" class="space-y-6 sm:space-y-8">
                                                    @foreach($res['timeline'] as $index => $step)
                                                    <li class="relative pl-9 sm:pl-12">
                                                        <!-- Icon Node -->
                                                        <div class="absolute left-0 sm:left-1 top-0.5 sm:top-1 w-7 h-7 sm:w-8 sm:h-8 rounded-full flex items-center justify-center ring-4 ring-white
                                                            {{ $step['icon'] == 'submit' ? 'bg-blue-500 text-white' : 
                                                               ($step['icon'] == 'verify' ? 'bg-indigo-500 text-white' : 
                                                               ($step['icon'] == 'approve' ? 'bg-green-500 text-white' : 
                                                               ($step['icon'] == 'enquiry' ? 'bg-yellow-500 text-white' : 'bg-red-500 text-white'))) }}">
                                                            @if($step['icon'] == 'submit')
                                                                <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                                                            @elseif($step['icon'] == 'verify')
                                                                <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                                            @elseif($step['icon'] == 'approve')
                                                                <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"></path></svg>
                                                            @elseif($step['icon'] == 'enquiry')
                                                                <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                                            @else
                                                                <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                                            @endif
                                                        </div>

                                                        <!-- Step Content -->
                                                        <div class="bg-gray-50 rounded-xl p-3.5 sm:p-4 border border-gray-100 hover:shadow-md transition-shadow">
                                                            <div class="flex justify-between items-start">
                                                                <div>
                                                                    <h5 class="text-xs sm:text-sm font-bold text-gray-900">{{ $step['title'] }}</h5>
                                                                    <p class="text-[11px] sm:text-xs text-gray-500 mt-1 flex items-center">
                                                                        <svg class="w-3.5 h-3.5 mr-1 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                                                        {{ $step['datetime'] }}
                                                                    </p>
                                                                </div>
                                                            </div>
                                                            
                                                            <div class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-2 sm:gap-3 text-xs sm:text-sm">
                                                                <div>
                                                                    <span class="text-gray-500 font-medium">Actor:</span> 
                                                                    <span class="text-gray-900">{{ $step['actor'] }}</span>
                                                                </div>
                                                                @if($step['user'])
                                                                <div>
                                                                    <span class="text-gray-500 font-medium">Performed By:</span> 
                                                                    <span class="text-gray-900 font-bold ml-1">{{ $step['user'] }}</span>
                                                                </div>
                                                                @endif
                                                                <div class="sm:col-span-2">
                                                                    <span class="text-gray-500 font-medium">Location:</span> 
                                                                    <span class="text-gray-900">{{ $step['location'] }}</span>
                                                                </div>
                                                            </div>
                                                            
                                                            @if(!empty($step['remarks']))
                                                                <div class="mt-3 bg-white p-2.5 sm:p-3 rounded-lg border border-gray-100 text-xs sm:text-sm">
                                                                    <span class="font-semibold text-gray-700 block mb-1">Remarks:</span>
                                                                    <span class="text-gray-600 italic">"{{ $step['remarks'] }}"</span>
                                                                </div>
                                                            @endif
                                                        </div>
                                                    </li>
                                                    @endforeach
                                                </ul>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        @endif
    </div>
    
    <!-- Spacing at bottom -->
    <div class="pb-16 sm:pb-24"></div>
</div>

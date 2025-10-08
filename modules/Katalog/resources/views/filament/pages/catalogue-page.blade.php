<x-filament-panels::page>
    <div class="space-y-6 md:space-y-8">
        {{-- Search and Filter Bar --}}
        <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
            <div class="flex-1 max-w-2xl">
                <x-filament::input.wrapper>
                    <x-filament::input
                        type="search"
                        placeholder="Search tasks and programs..."
                        wire:model.live.debounce.300ms="search"
                        class="w-full"
                    />
                </x-filament::input.wrapper>
            </div>
            
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                <x-filament::button
                    icon="heroicon-o-funnel"
                    color="gray"
                    size="md"
                >
                    Filters
                </x-filament::button>
                
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model.live="sortBy">
                        <option value="relevance">Relevance</option>
                        <option value="rating_high">Rating (High to Low)</option>
                        <option value="rating_low">Rating (Low to High)</option>
                        <option value="most_completed">Most Completed</option>
                        <option value="duration_short">Duration (Shortest First)</option>
                        <option value="duration_long">Duration (Longest First)</option>
                        <option value="alphabetical">Alphabetical (A-Z)</option>
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>
        </div>

        {{-- Tier 1: Programs (Featured) --}}
        <section class="space-y-4 md:space-y-6">
            <div class="flex items-center justify-between border-b pb-4 dark:border-gray-700">
                <h2 class="text-xl font-bold text-gray-900 dark:text-white md:text-2xl">
                    Learning Paths
                </h2>
                <span class="text-sm text-gray-500 dark:text-gray-400 md:text-base">
                    Featured Programs
                </span>
            </div>
            
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 md:gap-6 lg:grid-cols-3">
                {{-- Program Card Example (will be dynamic) --}}
                <div class="group relative overflow-hidden rounded-lg border border-gray-200 bg-white p-4 shadow-sm transition-all hover:shadow-lg dark:border-gray-700 dark:bg-gray-800 md:p-6">
                    <div class="absolute right-3 top-3 md:right-4 md:top-4">
                        <button class="text-gray-400 transition-colors hover:text-yellow-400">
                            <svg class="h-5 w-5 md:h-6 md:w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z" />
                            </svg>
                        </button>
                    </div>
                    
                    <div class="mb-3 flex h-12 w-12 items-center justify-center rounded-lg bg-indigo-100 dark:bg-indigo-900 md:mb-4 md:h-16 md:w-16">
                        <svg class="h-6 w-6 text-indigo-600 dark:text-indigo-400 md:h-8 md:w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                        </svg>
                    </div>
                    
                    <h3 class="mb-2 text-base font-bold text-gray-900 dark:text-white md:text-lg">
                        Example Program Name
                    </h3>
                    
                    <p class="mb-3 line-clamp-2 text-xs text-gray-600 dark:text-gray-300 md:mb-4 md:text-sm">
                        A comprehensive learning path for mastering essential development skills.
                    </p>
                    
                    <div class="mb-3 space-y-2 md:mb-4">
                        <x-katalog::star-rating :rating="4.5" :total="127" size="sm" />
                        
                        <div class="flex flex-wrap gap-2 text-xs text-gray-600 dark:text-gray-400 md:text-sm">
                            <span class="flex items-center">
                                <svg class="mr-1 h-3 w-3 md:h-4 md:w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                4-6 weeks
                            </span>
                            <span>•</span>
                            <span>15 tasks</span>
                            <span>•</span>
                            <span class="text-green-600 dark:text-green-400">127 completions</span>
                        </div>
                    </div>
                    
                    <div class="flex flex-col gap-2 sm:flex-row">
                        <x-filament::button
                            size="sm"
                            class="flex-1"
                        >
                            Open
                        </x-filament::button>
                        <x-filament::button
                            size="sm"
                            color="success"
                            icon="heroicon-o-play"
                            class="flex-1"
                        >
                            Play
                        </x-filament::button>
                    </div>
                </div>
                
                {{-- More program cards will be added dynamically --}}
            </div>
        </section>

        {{-- Tier 2: High-Convergence Tasks --}}
        <section class="space-y-4 md:space-y-6">
            <div class="flex items-center justify-between border-b pb-4 dark:border-gray-700">
                <h2 class="text-xl font-bold text-gray-900 dark:text-white md:text-2xl">
                    Most Referenced Tasks
                </h2>
                <span class="text-sm text-gray-500 dark:text-gray-400 md:text-base">
                    Frequently Reused
                </span>
            </div>
            
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:gap-6 lg:grid-cols-3 xl:grid-cols-4">
                {{-- Task Card Example (will be dynamic) --}}
                <div class="group relative overflow-hidden rounded-lg border border-gray-200 bg-white p-3 shadow-sm transition-all hover:shadow-md dark:border-gray-700 dark:bg-gray-800 md:p-4">
                    <div class="absolute right-2 top-2 md:right-3 md:top-3">
                        <button class="text-gray-400 transition-colors hover:text-yellow-400">
                            <svg class="h-4 w-4 md:h-5 md:w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z" />
                            </svg>
                        </button>
                    </div>
                    
                    <div class="mb-2 pr-6">
                        <span class="inline-flex items-center rounded-full bg-orange-100 px-2 py-0.5 text-xs font-medium text-orange-800 dark:bg-orange-900 dark:text-orange-200 md:text-sm">
                            🔥 ×47
                        </span>
                    </div>
                    
                    <h3 class="mb-2 text-sm font-semibold text-gray-900 dark:text-white md:text-base">
                        Example Task Title
                    </h3>
                    
                    <p class="mb-2 line-clamp-2 text-xs text-gray-600 dark:text-gray-300">
                        Brief description of the task context...
                    </p>
                    
                    <div class="mb-3 space-y-1 md:mb-4">
                        <x-katalog::star-rating :rating="4.2" :total="85" size="sm" />
                        
                        <div class="flex flex-wrap gap-1 text-xs text-gray-600 dark:text-gray-400">
                            <span>2-4 hours</span>
                            <span>•</span>
                            <span class="text-green-600 dark:text-green-400">85 runs</span>
                        </div>
                    </div>
                    
                    <div class="flex flex-col gap-2">
                        <x-filament::button
                            size="xs"
                            class="w-full"
                        >
                            Open
                        </x-filament::button>
                        <x-filament::button
                            size="xs"
                            color="success"
                            icon="heroicon-o-play"
                            class="w-full"
                        >
                            Play
                        </x-filament::button>
                    </div>
                </div>
                
                {{-- More task cards will be added dynamically --}}
            </div>
        </section>

        {{-- Tier 3: All Tasks --}}
        <section class="space-y-4 md:space-y-6">
            <div class="flex items-center justify-between border-b pb-4 dark:border-gray-700">
                <h2 class="text-xl font-bold text-gray-900 dark:text-white md:text-2xl">
                    All Tasks
                </h2>
                <span class="text-sm text-gray-500 dark:text-gray-400 md:text-base">
                    Complete Catalogue
                </span>
            </div>
            
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 md:gap-4 lg:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5">
                {{-- Compact Task Card Example (will be dynamic) --}}
                <div class="group relative overflow-hidden rounded border border-gray-200 bg-white p-3 shadow-sm transition-all hover:shadow-md dark:border-gray-700 dark:bg-gray-800">
                    <div class="absolute right-2 top-2">
                        <button class="text-gray-400 transition-colors hover:text-yellow-400">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z" />
                            </svg>
                        </button>
                    </div>
                    
                    <h3 class="mb-2 pr-6 text-sm font-medium text-gray-900 dark:text-white">
                        Compact Task Name
                    </h3>
                    
                    <p class="mb-2 line-clamp-1 text-xs text-gray-600 dark:text-gray-300">
                        Brief context...
                    </p>
                    
                    <div class="mb-3 space-y-1">
                        <x-katalog::star-rating :rating="3.8" :total="23" size="sm" :showCount="false" />
                        
                        <div class="text-xs text-gray-600 dark:text-gray-400">
                            <div>1-2 hours</div>
                            <div class="text-green-600 dark:text-green-400">23 runs</div>
                        </div>
                    </div>
                    
                    <div class="flex gap-2">
                        <x-filament::button
                            size="xs"
                            class="flex-1"
                        >
                            Open
                        </x-filament::button>
                        <x-filament::button
                            size="xs"
                            color="success"
                            icon="heroicon-o-play"
                            icon-size="sm"
                        >
                        </x-filament::button>
                    </div>
                </div>
                
                {{-- More compact task cards will be added dynamically --}}
            </div>
        </section>
    </div>
</x-filament-panels::page>

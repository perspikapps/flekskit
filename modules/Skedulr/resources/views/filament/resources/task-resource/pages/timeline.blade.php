<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Filter Section --}}
        <div class="bg-white rounded-xl shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <div class="p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                        Filters
                    </h3>
                    <x-filament::button
                        wire:click="clearFilters"
                        color="gray"
                        size="sm"
                    >
                        Clear All
                    </x-filament::button>
                </div>
                
                <form wire:submit="applyFilters">
                    {{ $this->form }}
                    
                    <div class="mt-4">
                        <x-filament::button
                            type="submit"
                            size="sm"
                        >
                            Apply Filters
                        </x-filament::button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Timeline Section --}}
        <div class="bg-white rounded-xl shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <div class="p-6">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">
                    Task Timeline
                </h3>

                @if($groupedTasks->isEmpty())
                    <div class="text-center py-12">
                        <x-heroicon-o-calendar-days class="w-12 h-12 text-gray-400 mx-auto mb-4" />
                        <p class="text-gray-500 dark:text-gray-400">No tasks found matching your criteria.</p>
                    </div>
                @else
                    <div class="relative">
                        {{-- Timeline line --}}
                        <div class="absolute left-8 top-0 bottom-0 w-0.5 bg-gray-200 dark:bg-gray-700"></div>

                        <div class="space-y-8">
                            @foreach($groupedTasks as $dateKey => $group)
                                <div class="relative">
                                    {{-- Date marker --}}
                                    <div class="flex items-center mb-4">
                                        <div class="relative z-10 flex items-center justify-center w-4 h-4 bg-primary-600 rounded-full ring-4 ring-white dark:ring-gray-900">
                                        </div>
                                        <div class="ml-6">
                                            <h4 class="text-lg font-semibold text-gray-900 dark:text-white">
                                                @if($group['date'])
                                                    {{ $group['date']->format('l, F j, Y') }}
                                                @else
                                                    Tasks without start dates
                                                @endif
                                            </h4>
                                            <p class="text-sm text-gray-500 dark:text-gray-400">
                                                {{ $group['tasks']->count() }} {{ Str::plural('task', $group['tasks']->count()) }}
                                            </p>
                                        </div>
                                    </div>

                                    {{-- Tasks for this date --}}
                                    <div class="ml-10 space-y-4">
                                        @foreach($group['tasks'] as $task)
                                            <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-4 border border-gray-200 dark:border-gray-700">
                                                <div class="flex items-start justify-between">
                                                    <div class="flex-1">
                                                        {{-- Task header --}}
                                                        <div class="flex items-center space-x-3 mb-2">
                                                            <h5 class="font-semibold text-gray-900 dark:text-white">
                                                                {{ $task->title }}
                                                            </h5>
                                                            
                                                            {{-- Status badge --}}
                                                            <x-filament::badge
                                                                :color="$this->getStatusColor($task)"
                                                                size="sm"
                                                            >
                                                                {{ $task->getStatuses()[$task->status] ?? $task->status }}
                                                            </x-filament::badge>
                                                            
                                                            {{-- Priority badge --}}
                                                            <x-filament::badge
                                                                :color="getPriorityColor($task)"
                                                                size="sm"
                                                            >
                                                                {{ $task->getPriorities()[$task->priority] ?? $task->priority }}
                                                            </x-filament::badge>
                                                        </div>

                                                        {{-- Task description --}}
                                                        @if($task->notes)
                                                            <p class="text-sm text-gray-600 dark:text-gray-300 mb-3">
                                                                {{ Str::limit($task->notes, 150) }}
                                                            </p>
                                                        @endif

                                                        {{-- Task details --}}
                                                        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
                                                            <div>
                                                                <span class="font-medium text-gray-700 dark:text-gray-300">Owner:</span>
                                                                <p class="text-gray-600 dark:text-gray-400">
                                                                    {{ $task->owner?->name ?? 'Unassigned' }}
                                                                </p>
                                                            </div>
                                                            
                                                            <div>
                                                                <span class="font-medium text-gray-700 dark:text-gray-300">Assignee:</span>
                                                                <p class="text-gray-600 dark:text-gray-400">
                                                                    {{ $task->assignedUser?->name ?? 'Unassigned' }}
                                                                </p>
                                                            </div>
                                                            
                                                            <div>
                                                                <span class="font-medium text-gray-700 dark:text-gray-300">Progress:</span>
                                                                <p class="text-gray-600 dark:text-gray-400">
                                                                    {{ $task->progress_percentage }}%
                                                                </p>
                                                            </div>
                                                            
                                                            @if($task->end_date)
                                                                <div>
                                                                    <span class="font-medium text-gray-700 dark:text-gray-300">Due:</span>
                                                                    <p class="text-gray-600 dark:text-gray-400">
                                                                        {{ $task->end_date->format('M j, Y') }}
                                                                        @if($task->end_date->isPast() && $task->status !== 'completed')
                                                                            <span class="text-red-600 dark:text-red-400 font-medium">(Overdue)</span>
                                                                        @endif
                                                                    </p>
                                                                </div>
                                                            @endif
                                                        </div>

                                                        {{-- Dependencies --}}
                                                        @if($task->dependsOnTask)
                                                            <div class="mt-3 p-2 bg-yellow-50 dark:bg-yellow-900/20 rounded border-l-4 border-yellow-400">
                                                                <p class="text-sm text-yellow-800 dark:text-yellow-200">
                                                                    <x-heroicon-o-link class="w-4 h-4 inline mr-1" />
                                                                    Depends on: {{ $task->dependsOnTask->title }}
                                                                </p>
                                                            </div>
                                                        @endif
                                                    </div>

                                                    {{-- Actions --}}
                                                    <div class="flex space-x-2 ml-4">
                                                        <x-filament::icon-button
                                                            icon="heroicon-o-eye"
                                                            :href="TaskResource::getUrl('view', ['record' => $task])"
                                                            color="gray"
                                                            size="sm"
                                                            tooltip="View Task"
                                                        />
                                                        
                                                        <x-filament::icon-button
                                                            icon="heroicon-o-pencil"
                                                            :href="TaskResource::getUrl('edit', ['record' => $task])"
                                                            color="gray"
                                                            size="sm"
                                                            tooltip="Edit Task"
                                                        />
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-filament-panels::page>
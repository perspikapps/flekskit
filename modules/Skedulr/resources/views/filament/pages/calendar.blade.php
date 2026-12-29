@php
    use Modules\Skedulr\Filament\Resources\TaskResource;
    use Modules\Skedulr\Models\Task;
@endphp

<x-filament-panels::page>
    @include('skedulr::filament.pages.month-navigation')

    <div>
        <div
            aria-hidden="true"
            class="hidden grid-cols-7 pb-2 text-sm font-medium text-gray-600 md:grid dark:text-gray-400"
        >
            @foreach (range(0, 6) as $weekday)
                <span class="px-2">{{ $first->startOfWeek()->addDays($weekday)->translatedFormat('D') }}</span>
            @endforeach
        </div>

        {{-- On a phone the grid is a list, without the days that have no task --}}
        <ol class="space-y-3 md:grid md:grid-cols-7 md:gap-px md:space-y-0 md:overflow-hidden md:rounded-xl md:bg-gray-200 md:ring-1 md:ring-gray-200 dark:md:bg-white/10 dark:md:ring-white/10">
            @foreach ($first->daysUntil($last) as $day)
                @php($dayTasks = $tasks->filter(fn (Task $task): bool => ($task->start_date ?? $task->end_date)->lte($day->endOfDay()) && ($task->end_date ?? $task->start_date)->gte($day->startOfDay())))
                <li
                    @class([
                        'min-w-0 rounded-xl bg-white p-3 ring-1 ring-gray-950/5 md:min-h-28 md:rounded-none md:p-1 md:ring-0 dark:bg-gray-900 dark:ring-white/10',
                        'hidden md:block' => $dayTasks->isEmpty(),
                    ])
                    @if ($loop->first) style="grid-column-start: {{ $day->dayOfWeekIso }}" @endif
                >
                    <time
                        datetime="{{ $day->toDateString() }}"
                        @if ($day->isToday()) aria-current="date" @endif
                        @class([
                            'inline-block rounded-md px-1.5 text-sm font-medium',
                            'bg-primary-600 text-white' => $day->isToday(),
                            'text-gray-700 dark:text-gray-300' => ! $day->isToday(),
                        ])
                    >
                        <span class="md:hidden">{{ $day->translatedFormat('l j F') }}</span>
                        <span class="hidden md:inline">{{ $day->day }}</span>
                    </time>

                    @if ($dayTasks->isNotEmpty())
                        <ul class="mt-1 space-y-1">
                            @foreach ($dayTasks as $task)
                                <li>
                                    <a
                                        href="{{ TaskResource::getUrl('view', ['record' => $task]) }}"
                                        title="{{ $task->title }} ({{ $this->taskStatus($task) }})"
                                        class="flex min-h-11 items-center gap-2 rounded-md px-1.5 text-sm text-gray-950 hover:bg-gray-100 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary-600 dark:text-white dark:hover:bg-white/5"
                                    >
                                        <span
                                            aria-hidden="true"
                                            class="{{ $this->taskColor($task) }} size-2.5 shrink-0 rounded-full"
                                        ></span>
                                        <span class="sr-only">{{ $this->taskStatus($task) }}:</span>
                                        <span class="min-w-0 break-words md:line-clamp-2 md:text-xs">{{ $task->title }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </li>
            @endforeach
        </ol>
    </div>

    @include('skedulr::filament.pages.month-notes')
</x-filament-panels::page>

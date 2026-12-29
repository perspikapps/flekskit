@php
    use Modules\Skedulr\Filament\Resources\TaskResource;

    $length = $first->diffInSeconds($last);
    $position = fn ($date): float => round(max(0, min(100, $first->diffInSeconds($date) / $length * 100)), 2);
@endphp

<x-filament-panels::page>
    @include('skedulr::filament.pages.month-navigation')

    @if ($tasks->isNotEmpty())
        <div class="rounded-xl bg-white ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <div aria-hidden="true" class="px-4 pt-3 md:grid md:grid-cols-[16rem_1fr] md:gap-4">
                <div class="relative h-5 text-xs text-gray-600 md:col-start-2 dark:text-gray-400">
                    @foreach ([1, 8, 15, 22] as $day)
                        <span
                            class="absolute"
                            style="left: {{ $position($first->setDay($day)) }}%"
                        >{{ $first->setDay($day)->translatedFormat('j M') }}</span>
                    @endforeach
                </div>
            </div>

            <ul class="divide-y divide-gray-200 dark:divide-white/10">
                @foreach ($tasks as $task)
                    @php
                        $start = $task->start_date ?? $task->end_date;
                        $end = $task->end_date ?? $task->start_date;
                    @endphp
                    <li>
                        <a
                            href="{{ TaskResource::getUrl('view', ['record' => $task]) }}"
                            class="block min-h-11 px-4 py-3 hover:bg-gray-50 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary-600 md:grid md:grid-cols-[16rem_1fr] md:items-center md:gap-4 dark:hover:bg-white/5"
                        >
                            <span class="block min-w-0">
                                <span class="flex items-center gap-2 text-sm font-medium text-gray-950 dark:text-white">
                                    <span
                                        aria-hidden="true"
                                        class="{{ $this->taskColor($task) }} size-2.5 shrink-0 rounded-full"
                                    ></span>
                                    <span class="min-w-0 break-words">{{ $task->title }}</span>
                                </span>
                                <span class="block text-xs text-gray-600 dark:text-gray-400">
                                    {{ $this->taskStatus($task) }} · {{ $start->translatedFormat('j M') }}
                                    @if (! $start->isSameDay($end)) to{{ $end->translatedFormat('j M') }}@endif
                                    @if ($task->assignedUser) ·{{ $task->assignedUser->name }}@endif
                                    @if ($task->dependsOnTask) · after{{ $task->dependsOnTask->title }}@endif
                                </span>
                            </span>

                            <span
                                aria-hidden="true"
                                class="relative mt-2 block h-4 rounded bg-gray-100 md:mt-0 dark:bg-white/5"
                            >
                                <span
                                    class="{{ $this->taskColor($task) }} absolute inset-y-0 min-w-2 rounded"
                                    style="left: min({{ $position($start) }}%, 100% - 0.5rem); width: {{ $position($end) - $position($start) }}%"
                                ></span>
                                @if (now()->between($first, $last))
                                    <span
                                        class="absolute -inset-y-1 w-0.5 bg-primary-600 dark:bg-primary-400"
                                        style="left: {{ $position(now()) }}%"
                                    ></span>
                                @endif
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    @include('skedulr::filament.pages.month-notes')
</x-filament-panels::page>

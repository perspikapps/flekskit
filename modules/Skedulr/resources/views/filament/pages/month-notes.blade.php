@if ($tasks->isEmpty())
    <p class="text-sm text-gray-600 dark:text-gray-400">No task is planned in {{ $first->translatedFormat('F Y') }}.</p>
@endif

@if ($undated)
    <p class="text-sm text-gray-600 dark:text-gray-400">
        {{ $undated }} {{ Str::plural('task', $undated) }} without a date {{ $undated === 1 ? 'is' : 'are' }} not shown
        here.
    </p>
@endif

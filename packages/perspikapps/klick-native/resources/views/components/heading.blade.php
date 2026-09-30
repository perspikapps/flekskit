@props(['title', 'subtitle' => null])

<header class="flex flex-col gap-1">
    <h1 class="text-2xl font-bold tracking-tight">{{ $title }}</h1>
    @if ($subtitle)
        <p class="text-sm text-gray-600 dark:text-gray-400">{{ $subtitle }}</p>
    @endif
</header>

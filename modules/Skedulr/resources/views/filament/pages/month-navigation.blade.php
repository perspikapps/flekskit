<nav aria-label="Month" class="flex flex-wrap gap-2">
    @foreach (['Previous month' => $first->subMonth(), 'This month' => now(), 'Next month' => $first->addMonth()] as $label => $month)
        <x-filament::button
            tag="a"
            color="gray"
            class="min-h-11"
            :href="static::getUrl(['month' => $month->format('Y-m')])"
        >
            {{ $label }}
        </x-filament::button>
    @endforeach
</nav>

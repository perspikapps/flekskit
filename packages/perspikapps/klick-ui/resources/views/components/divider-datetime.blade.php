@props(['reactive' => null,
        'datetime', 
        'class'])

@php
    // Now
    $now = new DateTime();
    
    // Calculate the difference in days from now to the given datetime
    $days = ($now->format('z') - $datetime->format('z')) % 365;
@endphp

<x-klick::divider :class="$class" :reactive="$reactive">
    @switch($days)
        @case(0)
            @lang('Today')
        @break

        @case(1)
            @lang('Yesterday')
        @break

        @default
            {{ $datetime->format('j M y') }}
    @endswitch
</x-klick::divider>

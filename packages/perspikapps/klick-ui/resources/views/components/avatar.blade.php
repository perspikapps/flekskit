@props([
    'size' => null,
    'name' => null,
    'email' => null,
    'src' => null,
    'class' => null,
])

@php
    $sizeClasses = [
        'xs' => 'h-6 w-6',
        'sm' => 'h-8 w-8',
        'base' => 'h-10 w-10',
        'lg' => 'h-12 w-12',
        'xl' => 'h-16 w-16',
    ];
    
@endphp

@if ($src)
    <img
        src="{{ $src }}"
        alt="Avatar"
        @class(['inline-block', $sizeClasses[$size] ?? $size, $class])
    >
@elseif ($name || $email)
    <div @class([
        'inline-block flex items-center justify-center',
        $sizeClasses[$size] ?? $size,
        $class,
    ])>
        @php
            $nameWords = explode(' ', $name ?? str_replace('.', ' ', explode('@', $email)[0]));
            $initials = strtoupper(substr($nameWords[0], 0, 1) . (count($nameWords) > 1 ? substr($nameWords[1], 0, 1) : ''));
        @endphp
        {{ $initials }}
    </div>
@else
    <x-klick::icon
        :size="$size"
        name="user"
        @class(['inline-block', $class])
    />
@endif

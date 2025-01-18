<!-- This file was created by tomgrv | Status: Ok -->

@props([
    // determines which icon to display.
    // Name must match the exact name defined on blade icons
    'name' => 'heroicon-o-puzzle-piece',
    // css classes to append to the svg file
    'class' => null,
    // size of the icon: xs, sm, base, lg
    'size' => null,
])

@php
    $sizeClasses = [
        'xs' => 'h-2 w-2',
        'sm' => 'h-4 w-4',
        'base' => 'h-5 w-5',
        'lg' => 'h-6 w-6',
        'xl' => 'h-8 w-8',
        '2xl' => 'h-10 w-10',
    ];
@endphp

@if (!empty($name))
    <div @class([$sizeClasses[$size] ?? '', $class])>
        @svg($name)
    </div>
@endif

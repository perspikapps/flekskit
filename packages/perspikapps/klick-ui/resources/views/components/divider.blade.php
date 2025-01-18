<!-- This file was created by tomgrv | Status: Ok -->

@props(['reactive' => null, 'class' => ''])

@php
    $reactiveClasses = [
        '2xl' => '2xl:mx-4 2xl:my-0 2xl:h-auto 2xl:flex-col 2xl:before:m-0 2xl:before:border-0 2xl:before:h-full 2xl:before:w-0.5 2xl:before:bg-gray-200 2xl:after:m-0 2xl:after:border-0 2xl:after:h-full 2xl:after:w-0.5 2xl:after:bg-gray-200',
        'xl' => 'xl:mx-4 xl:my-0 xl:h-auto xl:flex-col xl:before:m-0 xl:before:border-0 xl:before:h-full xl:before:w-0.5 xl:before:bg-gray-200 xl:after:m-0 xl:after:border-0 xl:after:h-full xl:after:w-0.5 xl:after:bg-gray-200',
        'lg' => 'lg:mx-4 lg:my-0 lg:h-auto lg:flex-col lg:before:m-0 lg:before:border-0 lg:before:h-full lg:before:w-0.5 lg:before:bg-gray-200 lg:after:m-0 lg:after:border-0 lg:after:h-full lg:after:w-0.5 lg:after:bg-gray-200',
        'md' => 'md:mx-4 md:my-0 md:h-auto md:flex-col md:before:m-0 md:before:border-0 md:before:h-full md:before:w-0.5 md:before:bg-gray-200 md:after:m-0 md:after:border-0 md:after:h-full md:after:w-0.5 md:after:bg-gray-200',
        'sm' => 'sm:mx-4 sm:my-0 sm:h-auto sm:flex-col sm:before:m-0 sm:before:border-0 sm:before:h-full sm:before:w-0.5 sm:before:bg-gray-200 sm:after:m-0 sm:after:border-0 sm:after:h-full sm:after:w-0.5 sm:after:bg-gray-200',
    ];
@endphp

<div @class([
    $class,
    'flex flex-row flex-grow items-center',
    'before:mr-4 empty:before:mr-0 before:flex-1 before:border-b-2 before:m-auto',
    'after:ml-4 empty:after:ml-0 after:flex-1 after:border-b-2 after:m-auto',
    $reactiveClasses[$reactive] ?? null,
])>
    {{ $slot }}
</div>

@props(['class' => 'bg-white hover:text-gray-700 focus:bg-gray-50 active:bg-gray-50 ', 'align' => 'right', 'contentClass' => 'text-gray-500 bg-white w-48 '])

@php
    switch ($align) {
        case 'left':
            $alignmentClasses = 'origin-top-left left-0';
            break;
        case 'top':
            $alignmentClasses = 'origin-top';
            break;
        case 'none':
        case 'false':
            $alignmentClasses = '';
            break;
        case 'bottom':
            $alignmentClasses = 'bottom-full mb-2';
            break;
        case 'right':
        default:
            $alignmentClasses = 'origin-top-right right-0';
            break;
    }
    
@endphp

<div class="relative" x-data="{ open: false }" @click.away="open = false" @close.stop="open = false">
    <div @click="open = ! open">
        <span class="inline-flex rounded-md">
            <button type="button" @class([
                'inline-flex items-center px-3 py-2 text-sm font-medium leading-4 text-gray-500 transition focus:outline-none duration-150 ease-in-out border border-transparent rounded-md',
                $class,
            ])>
                {{ $trigger }}
                <x-heroicon-s-chevron-up-down class="w-5 h-5 ml-2 -mr-1 text-gray-400" />
            </button>
        </span>

    </div>

    <div x-show="open" x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="transform opacity-0 scale-95" x-transition:enter-end="transform opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-75" x-transition:leave-start="transform opacity-100 scale-100"
        x-transition:leave-end="transform opacity-0 scale-95"
        class="{{ $contentClass }} {{ $alignmentClasses }} absolute z-50 mt-2 rounded-md shadow-lg"
        style="display: none;" @click="open = false">
        <div class="rounded-md ring-1 ring-black ring-opacity-5">
            {{ $slot }}
        </div>
    </div>
</div>

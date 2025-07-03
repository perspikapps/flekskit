@props([
'items' => [],
'orientation' => 'horizontal', // horizontal or vertical
'class' => '',
'buttonClass' => '',
])

{{--
KlickUi Menu Component
@package perspikapps/klick-ui
@description: A flexible menu component for navigation, supporting horizontal and vertical orientation.
@props array $items Menu items (label, route, items[] for dropdown)
@props string $orientation Menu orientation (horizontal|vertical)
@props string $class Additional classes
@used-by SynoPkgHub
--}}

@php
$isVertical = $orientation === 'vertical';

@endphp

<nav @class([$isVertical ? 'flex flex-col gap-2' : 'flex space-x-4' ,$class])>
    @foreach ($items as $item)
    @if (isset($item['items']))
    <div class="relative" x-data="{ open: false }" @mouseover="open = true" @mouseleave="open = false">
        <button type="button" @class(['px-2 py-2 inline-flex items-center gap-1 font-medium hover:text-primary-300
            focus:outline-none transition-colors duration-150',$buttonClass])">
            {{ $item['label'] }}
            <div class="w-full flex justify-end md:justify-start">
                <template x-if="!open">
                    <x-klick::icon name="heroicon-o-chevron-down" class="w-4 h-4" />
                </template>
                <template x-if="open">
                    <x-klick::icon name="heroicon-o-chevron-up" class="w-4 h-4" />
                </template>
            </div>
        </button>
        <!-- fixed full-width submenu panel -->
        <div x-show="open" x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 -translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 -translate-y-2"
            class="fixed left-0 top-[64px] w-screen z-50 bg-white text-gray-900 shadow-2xl border-t border-primary-200"
            style="min-height: 120px;" @mouseover="open = true" @mouseleave="open = false">
            <div class="max-w-screen-xl mx-auto flex flex-row flex-wrap gap-6 py-8 px-10">
                @foreach ($item['items'] as $subitem)
                <a href="{{\Route::has($subitem['route'])? route($subitem['route']) : ' #' }}"
                    class="block px-8 py-4 rounded hover:bg-primary-100 hover:text-primary-700 transition text-lg font-semibold min-w-[200px]">
                    {{ $subitem['label'] }}
                </a>
                @endforeach
            </div>
        </div>
    </div>
    @else
    <a href="{{ \Route::has($item['route'])? route($item['route']) : ' #'}}" @class(['font-medium hover:text-primary-300
        transition px-2 py-2', $buttonClass])>
        {{ $item['label'] }}
    </a>
    @endif
    @endforeach
</nav>
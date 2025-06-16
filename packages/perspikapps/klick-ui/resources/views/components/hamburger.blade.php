@props([
'open' => false,
'class' => '',
'iconClass' => 'w-5 h-5',
'ariaControls' => null,
])

<!-- Used in: -->

<button type="button" {{ $attributes->merge([
    'class' => "inline-flex items-center p-2 w-10 h-10 justify-center text-sm
    transition-colors " . $class,
    'aria-controls' => $ariaControls,
    'aria-expanded' => $open ? 'true' : 'false',
    '@click' => 'open = !open',
    ]) }}
    >
    <span class="sr-only">Open main menu</span>
    <svg x-show="!open" class="{{ $iconClass }}" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none"
        viewBox="0 0 17 14">
        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
            d="M1 1h15M1 7h15M1 13h15" />
    </svg>
    <svg x-show="open" x-cloak class="{{ $iconClass }}" aria-hidden="true" xmlns="http://www.w3.org/2000/svg"
        fill="none" viewBox="0 0 20 20">
        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
            d="M6 6l8 8M6 14L14 6" />
    </svg>
</button>
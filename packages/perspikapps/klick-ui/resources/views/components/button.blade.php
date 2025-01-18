@php
    $tag = empty($href) ? 'button' : 'a';
@endphp

<{{ $tag }}
    {{ $attributes->merge([
            'type' => $canSubmit ? 'submit' : 'button',
            'href' => $href,
            'role' => 'button',
            'aria-disabled' => $disabled ? 'true' : 'false',
            'aria-label' => $alt,
        ])->class(['inline-flex items-center', $class]) }}
    @disabled($disabled)>

    @if (!empty($icon))
        <x-klick::icon :name="$icon" :color="$iconColor" class="w-1/3" />
    @endif

    @if (Str::length($slot))
        <span @class(['align-middle', 'ml-2' => !empty($icon)])>{{ $slot }}</span>
    @endif

    @if (!empty($right_icon) && !$hasSpinner)
        <x-klick::icon @class(['ml-2']) :name="$rightIcon" :color="$rightIconColor" />
    @endif

    @if ($hasSpinner)
        <x-klick::spinner class="{{ $spinner_css }}"></x-klick::spinner>
    @endif

    </{{ $tag }}>

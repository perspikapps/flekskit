<!-- This file was inspired bladewind and modified to suit our needs | Status: Ok -->

@props([
    // name of the input field for use in forms
    'name' => 'input-' . uniqid(),
    // what type of input box are you displaying
    // available options are text, password, email, search, tel
    'type' => 'text',
    // label to display on the input box
    'label' => '',
    // should the input accept numbers only. Default is false
    'numeric' => false,
    // is this a required field. Default is false
    'required' => false,
    // placeholder text
    'placeholder' => '',
    // value to set when in edit mode or if you want to load the input with default text
    'value' => '',
    // should the placeholder always be visible even if a label is set
    // by default the label overwrites the placeholder
    // useful if you don't want this overwriting
    'show_placeholder_always' => false,
    // message to display when validation fails for this field
    // this is just attached to the input field as a data attribute
    'error_message' => '',
    // color of the input box: primary, secondary, success, danger, warning, info, light, dark
    'color' => 'primary',
    // left icon name
    'icon' => '',
    // left icon type (solid or outline)
    'icon_type' => 'solid',
    // left icon color
    'icon_color' => 'gray',
    // right icon name
    'right_icon' => '',
    // right icon type (solid or outline)
    'right_icon_type' => 'solid',
    // right icon color
    'right_icon_color' => 'gray',
    // rounded corners: none, xs, sm, md, lg, xl, full
    'rounded' => 'full',
    // custom css classes
    'class' => '',
])

@php
    $roundedClasses = [
        'none' => '',
        'xs' => 'rounded-xs',
        'sm' => 'rounded-sm',
        'md' => 'rounded-md',
        'lg' => 'rounded-lg',
        'xl' => 'rounded-xl',
        'full' => 'rounded-full',
    ];
    
    $colorClasses = [
        'primary' => 'border-primary-500 focus:ring-primary-500 focus:border-primary-500',
        'secondary' => 'border-secondary-500 focus:ring-secondary-500 focus:border-secondary-500',
        'success' => 'border-success-500 focus:ring-success-500 focus:border-success-500',
        'danger' => 'border-danger-500 focus:ring-danger-500 focus:border-danger-500',
        'warning' => 'border-warning-500 focus:ring-warning-500 focus:border-warning-500',
        'info' => 'border-info-500 focus:ring-info-500 focus:border-info-500',
        'light' => 'border-light-500 focus:ring-light-500 focus:border-light-500',
        'dark' => 'border-dark-500 focus:ring-dark-500 focus:border-dark-500',
    ];
    
@endphp

<div @class(['relative', $class])>
    @if ($label)
        <label class="block text-sm font-medium text-gray-700" for="{{ $name }}">{{ $label }}</label>
    @endif

    <div class="absolute left-4 top-3 text-gray-400">
        <x-klick::icon size="base" :name="$icon" :type="$icon_type" :color="$icon_color" />
    </div>
    <div class="absolute right-4 top-3">
        {{ $slot }}
    </div>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ $value }}"
        @class([
            'w-full border p-2 pl-10 focus:outline-0',
            $roundedClasses[$rounded] ?? $roundedClasses['full'],
            $colorClasses[$color] => !$error_message,
            'border-danger-500 focus:ring-danger-500 focus:border-danger-500' => $error_message,
        ]) type="text" placeholder="{{ $placeholder }}" {{ $required ? 'required' : '' }}>

    <p @class([
        'pl-10 text-sm text-danger-600',
        'invisible' => !$error_message,
    ]) id="{{ $name }}-error">{{ $error_message }}</p>

</div>

@props([
    'value' => 'value',
    'label' => 'label',
    'selected' => 'false',
    'flag' => '',
    'image' => '',
])
@aware(['onselect' => ''])

@php $selected = filter_var($selected, FILTER_VALIDATE_BOOLEAN); @endphp
<div class="hover:bg-slate-100/90 dark:hover:bg-slate-900 dar:hover:text-slate-200 bw-select-item flex cursor-pointer items-center py-3 pl-4 pr-3 text-base"
    data-label="{{ $label }}" data-value="{{ $value }}"
    @if ($selected) data-selected="true" @endif
    @if ($onselect !== '') data-user-function="{{ $onselect }}" @endif>
    @if ($flag !== '' && $image == '')
        <i class="{{ $flag }} flag"></i>
    @endif
    @if ($image !== '')
        <x-klick::avatar size="sm" class="!mr-4 !mt-0" image="{{ $image }}" />
    @endif
    <span class="grow text-left">{!! $label !!}</span>
    <x-klick::icon name="check-circle" class="text-slate-400 svg-{{ $value }} hidden h-5 w-5" />
</div>

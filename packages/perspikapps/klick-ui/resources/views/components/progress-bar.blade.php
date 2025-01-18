@props([
    'percentage' => 0,
    'color' => 'primary',
    'shade' => 'default',
    'showPercentageLabel' => false,
    'percentageLabelPosition' => 'center',
    'percentageLabelOpacity' => 100,
    'cssOverride' => '',
    'barClass' => '',
])

<div class="my-2 h-4 rounded-lg bg-gray-300" aria-valuenow="{{ $percentage }}" aria-valuemin="0" aria-valuemax="100"
    role="progressbar">
    <div style="width:{{ $percentage }}%" @class([
        'relative h-4 rounded-l-lg',
        'bg-primary-500' => $color == 'primary',
        'bg-secondary-500' => $color == 'secondary',
        'bg-success-500' => $color == 'success',
        'bg-info-500' => $color == 'info',
        'bg-warning-500' => $color == 'warning',
        'bg-danger-500' => $color == 'danger',
        'bg-light-500' => $color == 'light',
        'bg-dark-500' => $color == 'dark',
    ])>

        <div class="{{ $barClass }} {{ $cssOverride }} absolute left-0 top-0 h-full w-full rounded-lg"
            style="opacity: {{ $percentageLabelOpacity }}%;">
            @if ($showPercentageLabel)
                <div @class([
                    'absolute text-xs font-semibold ',
                    'text-primary-contrasted' => $color == 'primary',
                    'text-secondary-contrasted' => $color == 'secondary',
                    'text-success-contrasted' => $color == 'success',
                    'text-info-contrasted' => $color == 'info',
                    'text-warning-contrasted' => $color == 'warning',
                    'text-danger-contrasted' => $color == 'danger',
                    'text-light-contrasted' => $color == 'light',
                    'text-dark-contrasted' => $color == 'dark',
                    'left-2' => $percentageLabelPosition == 'before',
                    'right-2' => $percentageLabelPosition == 'after',
                    'inset-0 flex justify-center ' => $percentageLabelPosition == 'center',
                ])>{{ $percentage }}%</div>
            @endisset

            @isset($slot)
                <div @class([
                    'absolute text-xs font-semibold inset-0 flex justify-center items-center',
                ])>
                    {{ $slot }}
                </div>
            @endisset

    </div>

</div>
</div>

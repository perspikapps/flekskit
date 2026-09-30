@props(['padding' => null, 
        'shadow'=> null, 
        'rounded'=> null, 
        'color'=> null, 
        'title'=> null, 
        'action'=> null, 
        'header'=> null, 
        'footer'=>null,
        'cardClasses' => '',
        'headerClasses'=> '',
        'footerClasses'=> ''
])

@php
    // Main css classes
    $cardClasses = Str::of('w-full flex flex-col')
            ->append(" {$shadow}")
            ->append(" {$rounded}")
            ->append(" {$color}")
            ->append(" {$cardClasses}");

    // Header css classes
    $headerClasses = Str::of('px-4 py-2.5 flex justify-between items-center border-b dark:border-0')
            ->append(" {$headerClasses}");

    // Footer css classes
    $footerClasses= Str::of('px-4 py-4 sm:px-6 bg-secondary-50 rounded-t-none border-t dark:bg-secondary-800 dark:border-secondary-600')
            ->append(" {$rounded}")
            ->append(" {$footerClasses}");

@endphp

<div class="{{ $cardClasses }}">
    @if ($header)
    {{ $header }}
    @elseif ($title || $action)
    <div class="{{ $headerClasses }}">
        <h3 class="font-medium whitespace-normal text-md text-secondary-700 dark:text-secondary-400">{{ $title }}</h3>

        @if ($action)
        {{ $action }}
        @endif
    </div>
    @endif

    <div {{ $attributes->merge(['class' => "{$padding} text-secondary-700 rounded-b-xl grow dark:text-secondary-400"])
        }}>
        {{ $slot }}
    </div>

    @if ($footer)
    <div class="{{ $footerClasses }}">
        {{ $footer }}
    </div>
    @endif
</div>
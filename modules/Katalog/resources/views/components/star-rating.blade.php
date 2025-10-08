@props(['rating' => 0, 'total' => 0, 'size' => 'md', 'showCount' => true])

@php
    $sizeClasses = [
        'sm' => 'w-3 h-3 md:w-4 md:h-4',
        'md' => 'w-4 h-4 md:w-5 md:h-5',
        'lg' => 'w-5 h-5 md:w-6 md:h-6',
    ];
    $textSizeClasses = [
        'sm' => 'text-xs md:text-sm',
        'md' => 'text-sm md:text-base',
        'lg' => 'text-base md:text-lg',
    ];
    
    $starSize = $sizeClasses[$size] ?? $sizeClasses['md'];
    $textSize = $textSizeClasses[$size] ?? $textSizeClasses['md'];
    
    $fullStars = floor($rating);
    $hasHalfStar = ($rating - $fullStars) >= 0.5;
    $emptyStars = 5 - $fullStars - ($hasHalfStar ? 1 : 0);
@endphp

<div class="flex items-center gap-1 md:gap-2">
    <div class="flex items-center gap-0.5 md:gap-1" aria-label="{{ $rating }} out of 5 stars">
        {{-- Full stars --}}
        @for ($i = 0; $i < $fullStars; $i++)
            <svg class="{{ $starSize }} text-yellow-400 fill-current" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
            </svg>
        @endfor
        
        {{-- Half star --}}
        @if ($hasHalfStar)
            <svg class="{{ $starSize }} text-yellow-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                <defs>
                    <linearGradient id="half-fill-{{ $rating }}">
                        <stop offset="50%" stop-color="currentColor"/>
                        <stop offset="50%" stop-color="#d1d5db" stop-opacity="1"/>
                    </linearGradient>
                </defs>
                <path fill="url(#half-fill-{{ $rating }})" d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
            </svg>
        @endif
        
        {{-- Empty stars --}}
        @for ($i = 0; $i < $emptyStars; $i++)
            <svg class="{{ $starSize }} text-gray-300 fill-current" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
            </svg>
        @endfor
    </div>
    
    @if ($showCount && $total > 0)
        <span class="{{ $textSize }} text-gray-600 dark:text-gray-400">
            {{ number_format($rating, 1) }} ({{ $total }})
        </span>
    @endif
</div>

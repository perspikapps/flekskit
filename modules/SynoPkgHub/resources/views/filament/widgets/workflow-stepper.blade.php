<x-filament-widgets::widget>
    <nav aria-label="SynoPkgHub workflow" class="-mx-1 overflow-x-auto px-1 pb-2">
        <ol class="flex min-w-max items-center gap-2 sm:min-w-0 sm:justify-between">
            @foreach ($this->getSteps() as $number => $step)
                @php
                    $isCurrent = $number === $this->getCurrentStep();
                    $isComplete = $number < $this->getCurrentStep();
                @endphp

                <li class="flex flex-1 items-center gap-2">
                    <a
                        href="{{ $step['url'] }}"
                        title="{{ $step['description'] }}"
                        @class([
                            'flex min-h-11 items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium whitespace-nowrap transition-colors',
                            'bg-primary-600 text-white' => $isCurrent,
                            'bg-primary-50 text-primary-700 hover:bg-primary-100 dark:bg-primary-500/10 dark:text-primary-400' => $isComplete,
                            'bg-gray-50 text-gray-600 hover:bg-gray-100 dark:bg-white/5 dark:text-gray-400' => ! $isCurrent && ! $isComplete,
                        ])
                        @if ($isCurrent) aria-current="step" @endif
                    >
                        <span
                            @class([
                                'flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-xs font-semibold',
                                'bg-white/20 text-white' => $isCurrent,
                                'bg-primary-600 text-white' => $isComplete,
                                'bg-gray-200 text-gray-600 dark:bg-white/10 dark:text-gray-400' => ! $isCurrent && ! $isComplete,
                            ])
                        >
                            @if ($isComplete)
                                @svg('heroicon-o-check', 'h-3.5 w-3.5')
                            @else
                                {{ $number }}
                            @endif
                        </span>

                        <span>{{ $step['label'] }}</span>
                    </a>

                    @unless ($loop->last)
                        <span class="hidden h-px flex-1 bg-gray-200 sm:block dark:bg-white/10"></span>
                    @endunless
                </li>
            @endforeach
        </ol>
    </nav>
</x-filament-widgets::widget>

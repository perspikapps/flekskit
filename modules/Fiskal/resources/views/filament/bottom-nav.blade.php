{{-- @format --}}
@php
    use Modules\Fiskal\Filament\Clusters\Fiskal\Pages\Breakdown;
    use Modules\Fiskal\Filament\Clusters\Fiskal\Pages\Calendar;
    use Modules\Fiskal\Filament\Clusters\Fiskal\Pages\Settings;
    use Modules\Fiskal\Filament\Clusters\Fiskal\Resources\CountryResource;

    $tabs = [
        ['label' => 'Calendar', 'icon' => 'heroicon-o-calendar-days', 'url' => Calendar::getUrl()],
        ['label' => 'Breakdown', 'icon' => 'heroicon-o-chart-bar', 'url' => Breakdown::getUrl()],
        ['label' => 'Countries', 'icon' => 'heroicon-o-flag', 'url' => CountryResource::getUrl('index')],
        ['label' => 'Settings', 'icon' => 'heroicon-o-cog-6-tooth', 'url' => Settings::getUrl()],
    ];
@endphp

{{-- Thumb-reachable navigation: the four screens Fiskal is made of. Hidden on
     wider screens, where the cluster's own navigation is already visible. --}}
<nav
    class="fixed inset-x-0 bottom-0 z-30 border-t border-gray-200 bg-white/95 backdrop-blur md:hidden dark:border-white/10 dark:bg-gray-900/95"
    style="padding-bottom: env(safe-area-inset-bottom);"
    aria-label="Fiskal"
>
    <ul class="mx-auto flex max-w-lg">
        @foreach ($tabs as $tab)
            @php $isActive = request()->url() === $tab['url']; @endphp
            <li class="flex-1">
                <a
                    href="{{ $tab['url'] }}"
                    @class([
                        'flex min-h-14 flex-col items-center justify-center gap-0.5 py-2 text-xs font-medium',
                        'text-primary-600 dark:text-primary-400' => $isActive,
                        'text-gray-500 dark:text-gray-400' => ! $isActive,
                    ])
                    @if ($isActive) aria-current="page" @endif
                >
                    <x-filament::icon :icon="$tab['icon']" class="h-6 w-6" />
                    {{ $tab['label'] }}
                </a>
            </li>
        @endforeach
    </ul>
</nav>

{{-- Keep the last rows of a page clear of the bar. --}}
<div class="h-16 md:hidden"></div>

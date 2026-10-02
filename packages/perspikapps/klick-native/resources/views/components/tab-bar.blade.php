{{-- Bottom tab bar built from the tabs every mobile surface declares. --}}
@php($tabs = app(\Perspikapps\KlickNative\Surfaces\SurfaceRegistry::class)->tabs())

@if ($tabs !== [])
    <nav aria-label="{{ __('Main') }}" class="sticky bottom-0 border-t border-gray-200 bg-white/95 pb-[env(safe-area-inset-bottom)] backdrop-blur dark:border-gray-800 dark:bg-gray-950/95">
        <ul class="mx-auto flex max-w-md">
            @foreach ($tabs as $tab)
                @php($active = request()->routeIs($tab->route.'*'))
                <li class="flex-1">
                    <a href="{{ route($tab->route) }}" @if ($active) aria-current="page" @endif
                        @class(['flex min-h-14 flex-col items-center justify-center gap-0.5 text-xs font-medium', 'text-indigo-600 dark:text-indigo-400' => $active, 'text-gray-500 dark:text-gray-400' => ! $active])>
                        <x-dynamic-component :component="'heroicon-o-'.$tab->icon" class="size-6" aria-hidden="true" />
                        <span>{{ __($tab->label) }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>
@endif

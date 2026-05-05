<x-filament-panels::page>
    {{-- ================================================================ --}}
    {{-- CONNECT buttons — one per active GitHub App                       --}}
    {{-- ================================================================ --}}
    @if($apps->isNotEmpty())
        <x-filament::section>
            <x-slot name="heading">Connect a GitHub App</x-slot>
            <x-slot name="description">
                Click a button below to authorise a GitHub App for your team.
                A popup window will open; close it once you have completed the authorisation.
            </x-slot>

            <div class="flex flex-wrap gap-3">
                @foreach($apps as $app)
                    <a
                        href="{{ $this->getConnectUrl($app) }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="fi-btn fi-btn-size-md fi-btn-color-primary fi-btn-outlined inline-flex items-center gap-1.5 font-semibold"
                    >
                        <x-filament::icon icon="heroicon-o-link" class="h-5 w-5" />
                        {{ __('Connect :name', ['name' => $app->name]) }}
                    </a>
                @endforeach
            </div>
        </x-filament::section>
    @endif

    {{-- ================================================================ --}}
    {{-- CONNECTED apps — collapsible, with repositories inside           --}}
    {{-- ================================================================ --}}
    @if($connections->isNotEmpty())
        <div class="space-y-4">
            @foreach($connections as $target)
                <x-filament::section
                    :collapsible="true"
                    :collapsed="false"
                >
                    <x-slot name="heading">
                        <span class="flex items-center gap-2">
                            <x-filament::icon icon="heroicon-o-check-circle" class="h-5 w-5 text-success-500" />

                            @if($target->github_target_login)
                                <a
                                    href="https://github.com/{{ rawurlencode($target->github_target_login) }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="text-primary-600 hover:underline"
                                    wire:ignore
                                >
                                    {{ $target->github_target_login }}
                                </a>
                            @else
                                {{ __('Target #:id', ['id' => $target->id]) }}
                            @endif

                            @if($target->app)
                                <span class="text-sm text-gray-500 font-normal">
                                    — {{ $target->app->name }}
                                </span>
                            @endif

                            <x-filament::badge color="{{ $target->github_target_type === 'organization' ? 'warning' : 'info' }}">
                                {{ ucfirst($target->github_target_type ?? 'user') }}
                            </x-filament::badge>
                        </span>
                    </x-slot>

                    @php
                        // Collect all repos across all installations for this target
                        $repos = $target->installations->flatMap(fn($install) => $install->repositories);
                    @endphp

                    @if($repos->isNotEmpty())
                        <ul class="divide-y divide-gray-100 dark:divide-gray-700">
                            @foreach($repos as $repo)
                                <li class="flex items-center gap-3 py-2 text-sm">
                                    <x-filament::icon
                                        icon="heroicon-o-code-bracket-square"
                                        class="h-4 w-4 text-gray-400 shrink-0"
                                    />
                                    <a
                                        href="{{ $repo->url ?: ('https://github.com/'.rawurlencode(explode('/', $repo->full_name)[0] ?? '').'/'.rawurlencode(explode('/', $repo->full_name)[1] ?? '')) }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="text-primary-600 hover:underline font-mono"
                                    >
                                        {{ $repo->full_name }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="text-sm text-gray-500 italic">
                            {{ __('No repositories found for this connection.') }}
                        </p>
                    @endif
                </x-filament::section>
            @endforeach
        </div>
    @else
        <x-filament::section>
            <p class="text-sm text-gray-500">
                {{ __('No GitHub Apps connected yet. Use the buttons above to connect one.') }}
            </p>
        </x-filament::section>
    @endif
</x-filament-panels::page>

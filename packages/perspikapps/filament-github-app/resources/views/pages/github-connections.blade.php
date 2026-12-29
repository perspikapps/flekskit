{{-- Inline styles, because the panel's stylesheet holds Filament's own classes only, not Tailwind's utilities. --}}
<x-filament-panels::page>
    @if ($apps->isEmpty())
        <x-filament::section>
            {{ __('No GitHub App is available here. Ask an administrator to open one to you.') }}
        </x-filament::section>
    @else
        <x-filament::section>
            <x-slot name="heading">{{ __('Connect a GitHub account') }}</x-slot>
            <x-slot name="description">{{ $this->getAudienceNotice() }}</x-slot>

            <div style="display: flex; flex-wrap: wrap; gap: 0.75rem">
                @foreach ($apps as $app)
                    <x-filament::button
                        tag="a"
                        :href="$this->getConnectUrl($app)"
                        target="_blank"
                        rel="noopener noreferrer"
                        icon="heroicon-o-link"
                        style="min-height: 44px"
                    >
                        {{ __('Connect :name', ['name' => $app->name]) }}
                    </x-filament::button>
                @endforeach
            </div>
        </x-filament::section>

        @forelse ($targets as $target)
            <x-filament::section collapsible icon="heroicon-o-check-circle" icon-color="success">
                <x-slot name="heading">
                    {{ $target->github_target_login ?? __('Account #:id', ['id' => $target->id]) }}
                </x-slot>
                <x-slot name="description">{{ $target->app?->name }}</x-slot>
                <x-slot name="afterHeader">
                    <x-filament::badge :color="$target->github_target_type === 'organization' ? 'warning' : 'info'">
                        {{ ucfirst($target->github_target_type ?? 'user') }}
                    </x-filament::badge>
                </x-slot>

                @forelse ($target->repositories as $repo)
                    <div>
                        <x-filament::link
                            :href="$this->getRepositoryUrl($repo)"
                            target="_blank"
                            rel="noopener noreferrer"
                            icon="heroicon-o-code-bracket-square"
                            style="padding-block: 12px; overflow-wrap: anywhere"
                        >
                            {{ $repo->full_name }}
                        </x-filament::link>
                    </div>
                @empty
                    {{ __('No repositories found for this connection.') }}
                @endforelse
            </x-filament::section>
        @empty
            <x-filament::section>
                {{ __('No GitHub account connected yet. Use a button above to connect one.') }}
            </x-filament::section>
        @endforelse
    @endif
</x-filament-panels::page>

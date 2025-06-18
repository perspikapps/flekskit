<?php

namespace Perspikapps\LaravelGithubApp\Filament\Actions;

use Illuminate\Support\Str;
use Livewire\Component;

class RegisterGitHubAppAction extends Component
{
    public ?string $appIndex = null;

    public ?string $name = null;

    public ?string $webhookSecret = null;

    public ?array $permissions = null;

    public ?array $events = null;

    public function mount(
        ?string $appIndex = null,
        ?string $name = null,
        ?string $webhookSecret = null,
        ?array $permissions = null,
        ?array $events = null
    ): void {
        $this->appIndex = $appIndex;

        // Use parameters or fall back to config values
        $config = config($appIndex, []);

        $this->name = $name ?? $config['name'] ?? (Str::title(config('app.name')).' GitHub App');
        $this->webhookSecret = $webhookSecret ?? $config['webhook_secret'] ?? Str::random(32);
        $this->permissions = $permissions ?? $config['permissions'] ?? [
            'contents' => 'write',
            'issues' => 'write',
            'pull_requests' => 'write',
        ];
        $this->events = $events ?? $config['events'] ?? [
            'push',
            'pull_request',
            'issues',
        ];
    }

    public function register(): void
    {
        // Create GitHub App manifest
        $manifest = [
            'name' => $this->name,
            'url' => config('app.url'),
            'hook_attributes' => [
                'url' => route('github-app.webhook', ['appId' => $this->appIndex]),
                'secret' => $this->webhookSecret,
            ],
            'redirect_url' => route('github-app.callback'),
            'public' => false,
            'default_permissions' => $this->permissions,
            'default_events' => $this->events,
        ];

        // Store manifest and app index temporarily
        session([
            'github_app_manifest' => $manifest,
            'github_app_index' => $this->appIndex,
        ]);

        // Redirect to GitHub
        redirect()->away(
            'https://github.com/settings/apps/new?manifest='.urlencode(json_encode($manifest))
        );
    }

    public function render()
    {
        return <<<'HTML'
        <x-filament::button
            wire:click="register"
            color="primary"
            icon="heroicon-o-plus"
        >
            Register GitHub App
        </x-filament::button>
        HTML;
    }
}

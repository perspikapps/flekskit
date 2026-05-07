<?php

namespace Perspikapps\FilamentGithubApp;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Perspikapps\FilamentGithubApp\Pages\GithubConnectionsPage;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppInstallationResource;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppResource;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppVisibilityResource;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubRepositoryResource;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubTargetResource;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubWebhookLogResource;

/**
 * Filament GitHub App Plugin
 *
 * @description A Filament panel plugin for GitHub App management with multi-tenant support.
 *
 *              Admin panel registers all five GitHub Integration resources:
 *                  Apps / Targets / Installations / Repositories / Webhook Events
 *
 *              All other panels (user / tenant) get a single "GitHub Connections" page
 *              that lets users connect GitHub Apps and see their accessible repositories.
 */
class FilamentGithubAppPlugin implements Plugin
{
    public function getId(): string
    {
        return FilamentGithubAppServiceProvider::$name;
    }

    public function register(Panel $panel): void
    {
        if ($panel->getId() === 'admin') {
            $panel->resources([
                GithubAppResource::class,
                GithubTargetResource::class,
                GithubAppInstallationResource::class,
                GithubRepositoryResource::class,
                GithubWebhookLogResource::class,
                GithubAppVisibilityResource::class,
            ]);
        } else {
            // Non-admin panels get a lightweight "Connections" page only.
            $panel->pages([GithubConnectionsPage::class]);
        }
    }

    public function boot(Panel $panel): void
    {
        // Plugin boot logic if needed
    }

    public static function make(): static
    {
        return app(static::class);
    }

    public static function get(): static
    {
        return filament(app(static::class)->getId());
    }
}

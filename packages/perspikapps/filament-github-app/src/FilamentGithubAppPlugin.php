<?php

namespace Perspikapps\FilamentGithubApp;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppInstallResource;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppResource;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubRepositoryResource;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubTargetResource;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubWebhookLogResource;
use Perspikapps\FilamentGithubApp\Resources\User\GithubAppInstallResource as UserGithubAppInstallResource;
use Perspikapps\FilamentGithubApp\Resources\User\GithubAppResource as UserGithubAppResource;
use Perspikapps\FilamentGithubApp\Resources\User\GithubRepositoryResource as UserGithubRepositoryResource;
use Perspikapps\FilamentGithubApp\Resources\User\GithubTargetResource as UserGithubTargetResource;
use Perspikapps\FilamentGithubApp\Resources\User\GithubWebhookLogResource as UserGithubWebhookLogResource;

/**
 * Filament GitHub App Plugin
 *
 * @description A Filament panel plugin for GitHub App management with multi-tenant support.
 * This plugin provides resources for managing GitHub Apps and installations across
 * both admin and tenant panels with proper visibility controls.
 */
class FilamentGithubAppPlugin implements Plugin
{
    public function getId(): string
    {
        return FilamentGithubAppServiceProvider::$name;
    }

    public function register(Panel $panel): void
    {
        $panelId = $panel->getId();

        switch ($panelId) {
            case 'admin':
                $panel->resources(
                    [
                        GithubAppResource::class,
                        GithubAppInstallResource::class,
                        GithubTargetResource::class,
                        GithubWebhookLogResource::class,
                        GithubRepositoryResource::class,
                    ]
                );
                break;
            default:
                $panel->resources(
                    [
                        UserGithubAppResource::class,
                        UserGithubAppInstallResource::class,
                        UserGithubTargetResource::class,
                        UserGithubWebhookLogResource::class,
                        UserGithubRepositoryResource::class,
                    ]
                );
                break;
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

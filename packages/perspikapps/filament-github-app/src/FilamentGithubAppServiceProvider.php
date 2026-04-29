<?php

declare(strict_types=1);

namespace Perspikapps\FilamentGithubApp;

use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppInstallResource;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppResource;
use Perspikapps\FilamentGithubApp\Resources\User\GithubAppInstallResource as UserGithubAppInstallResource;
use Perspikapps\FilamentGithubApp\Resources\User\GithubAppResource as UserGithubAppResource;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

/**
 * Filament GitHub App Service Provider
 *
 * @description Service provider for Filament GitHub App package
 */
class FilamentGithubAppServiceProvider extends PackageServiceProvider
{
    public static string $name = 'filament-github-app';

    protected array $resources = [
        GithubAppResource::class,
        GithubAppInstallResource::class,
        UserGithubAppResource::class,
        UserGithubAppInstallResource::class,
    ];

    public function configurePackage(Package $package): void
    {
        $package
            ->name(static::$name)
            ->hasConfigFile();
    }

    public function packageRegistered(): void
    {
        parent::packageRegistered();

        $this->app->scoped('filament-github-app', static function (): FilamentGithubApp {
            return new FilamentGithubApp();
        });
    }

    public function packageBooted(): void
    {
        parent::packageBooted();
    }
}

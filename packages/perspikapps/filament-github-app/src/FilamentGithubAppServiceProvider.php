<?php

namespace Perspikapps\FilamentGithubApp;

use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

/**
 * Filament GitHub App Service Provider
 *
 * @description Service provider for Filament GitHub App package.
 *              Resources are registered dynamically per panel via FilamentGithubAppPlugin.
 *              Admin panels get all five resources; all other panels get GithubConnectionsPage.
 */
class FilamentGithubAppServiceProvider extends PackageServiceProvider
{
    public static string $name = 'filament-github-app';

    public function configurePackage(Package $package): void
    {
        $package
            ->name(static::$name)
            ->hasConfigFile()
            ->hasViews();
    }

    public function packageRegistered(): void
    {
        parent::packageRegistered();

        $this->app->scoped('filament-github-app', function (): FilamentGithubApp {
            return new FilamentGithubApp;
        });
    }

    public function packageBooted(): void
    {
        parent::packageBooted();
    }
}

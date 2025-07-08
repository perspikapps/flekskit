<?php

/**
 * GithubAppServiceProvider
 *
 * @description Service provider for the Laravel GitHub App package using Spatie's Laravel Package Tools.
 */

namespace Perspikapps\LaravelGithubApp;

use Perspikapps\LaravelGithubApp\Services\VisibilityManagerService;
use Spatie\LaravelPackageTools\Commands\InstallCommand;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class GithubAppServiceProvider extends PackageServiceProvider
{
    /**
     * Configure the Laravel GitHub App package.
     */
    public function configurePackage(Package $package): void
    {
        $package
            ->name('laravel-github-app')
            ->hasConfigFile('github-app')
            ->discoversMigrations()->runsMigrations()
            ->hasRoute('web')
            ->hasViews()
            ->hasCommand(Console\Commands\SetupGithubAppCommand::class)
            ->hasInstallCommand(
                function (InstallCommand $command) {
                    $command
                        ->publishConfigFile()
                        ->publishAssets()
                        ->publishMigrations()
                        ->copyAndRegisterServiceProviderInApp();
                }
            );
    }

    /**
     * Register any package services.
     */
    public function packageRegistered(): void
    {
        // Register the GithubApp singleton
        $this->app->singleton('github-app', function ($app) {
            return new GithubApp($app);
        });

        // Register the EventHandlerService
        $this->app->singleton(Services\EventHandlerService::class);

        // Register the ModuleAppInterestManager
        $this->app->singleton(VisibilityManagerService::class);
    }

    /**
     * Bootstrap any package services.
     */
    public function packageBooted(): void
    {
        // Register policies if discovery is enabled
        if (config('filament-github-app.discovery.discover_policies', true)) {
            $this->registerPolicies();
        }
    }

    /**
     * Register the package policies.
     */
    protected function registerPolicies(): void
    {
        if (class_exists(\Illuminate\Support\Facades\Gate::class)) {
            $policies = [
                Models\GithubApp::class => Policies\GithubAppPolicy::class,
                Models\GithubAppInstall::class => Policies\GithubAppInstallPolicy::class,
                Models\GithubAppVisibility::class => Policies\GithubAppVisibilityPolicy::class,
            ];

            foreach ($policies as $model => $policy) {
                if (class_exists($model) && class_exists($policy)) {
                    \Illuminate\Support\Facades\Gate::policy($model, $policy);
                }
            }
        }
    }
}

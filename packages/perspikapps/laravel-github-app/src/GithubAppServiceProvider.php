<?php

/**
 * GithubAppServiceProvider
 *
 * @description Service provider for the Laravel GitHub App package using Spatie's Laravel Package Tools.
 */

namespace Perspikapps\LaravelGithubApp;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Perspikapps\LaravelGithubApp\Events\InstallEvent;
use Perspikapps\LaravelGithubApp\Events\InstallationRepositoriesEvent;
use Perspikapps\LaravelGithubApp\Events\WebhookReceivedEvent;
use Perspikapps\LaravelGithubApp\Listeners\InstallationEventListener;
use Perspikapps\LaravelGithubApp\Listeners\InstallationRepositoriesListener;
use Perspikapps\LaravelGithubApp\Listeners\WebhookLogListener;
use Perspikapps\LaravelGithubApp\Services\EventHandlerService;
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
            ->hasViewComponents(
                'github-apps',
                'Perspikapps\\LaravelGithubApp\\Filament\\Actions\\RegisterGithubAppAction',
            )
            ->hasCommands([
                'Perspikapps\\LaravelGithubApp\\Console\\Commands\\SetupGithubAppCommand',
            ])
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
        $this->app->singleton(EventHandlerService::class);
    }

    /**
     * Bootstrap any package services.
     */
    public function packageBooted(): void
    {
        // Define Rate Limiting for GitHub Webhooks
        RateLimiter::for('github-webhooks', function () {
            return Limit::perMinute(60)->by(request()->ip());
        });

        // Register dedicated listeners for GitHub webhook events
        Event::listen(WebhookReceivedEvent::class, WebhookLogListener::class);
        Event::listen(InstallEvent::class, InstallationEventListener::class);
        Event::listen(InstallationRepositoriesEvent::class, InstallationRepositoriesListener::class);
    }
}

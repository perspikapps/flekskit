<?php

/**
 * GithubAppServiceProvider
 *
 * @description Service provider for the Laravel GitHub App package using Spatie's Laravel Package Tools.
 */

namespace Perspikapps\LaravelGithubApp;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Perspikapps\LaravelGithubApp\Events\GithubAppInstallationEvent;
use Perspikapps\LaravelGithubApp\Events\GithubAppInstallationUpdatedEvent;
use Perspikapps\LaravelGithubApp\Events\GithubRepositoriesEvent;
use Perspikapps\LaravelGithubApp\Events\GithubTargetUpdatedEvent;
use Perspikapps\LaravelGithubApp\Events\GithubWebhookReceivedEvent;
use Perspikapps\LaravelGithubApp\Listeners\GithubAppInstallationListener;
use Perspikapps\LaravelGithubApp\Listeners\GithubAppInstallationUpdatedListener;
use Perspikapps\LaravelGithubApp\Listeners\GithubRepositoriesListener;
use Perspikapps\LaravelGithubApp\Listeners\GithubTargetUpdatedListener;
use Perspikapps\LaravelGithubApp\Listeners\GithubWebhookLogListener;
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
                'Perspikapps\\LaravelGithubApp\\Console\\Commands\\SetupGithubAppConfigCommand',
                'Perspikapps\\LaravelGithubApp\\Console\\Commands\\SetupGithubAppVisibilityCommand',
                'Perspikapps\\LaravelGithubApp\\Console\\Commands\\SetGithubAppVisibilityCommand',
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

        // Who may manage GitHub Apps. An application redefines this gate to use its own roles.
        Gate::define('manage-github-apps', fn ($user): bool => (bool) ($user->is_admin ?? false));

        // Register dedicated listeners for GitHub webhook events
        Event::listen(GithubWebhookReceivedEvent::class, GithubWebhookLogListener::class);
        Event::listen(GithubAppInstallationUpdatedEvent::class, GithubAppInstallationUpdatedListener::class);
        Event::listen(GithubTargetUpdatedEvent::class, GithubTargetUpdatedListener::class);
        Event::listen(GithubAppInstallationEvent::class, GithubAppInstallationListener::class);
        Event::listen(GithubRepositoriesEvent::class, GithubRepositoriesListener::class);
    }
}

<?php

namespace Perspikapps\LaravelFlyio;

use Illuminate\Support\Facades\Gate;
use Perspikapps\LaravelFlyio\Models\FlyAccount;
use Perspikapps\LaravelFlyio\Policies\FlyAccountPolicy;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class FlyioServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('laravel-flyio')
            ->hasConfigFile('flyio')
            ->discoversMigrations()
            ->runsMigrations();
    }

    public function packageRegistered(): void
    {
        $this->app->singleton('flyio', fn () => new Flyio);
    }

    public function packageBooted(): void
    {
        Gate::policy(FlyAccount::class, FlyAccountPolicy::class);
    }
}

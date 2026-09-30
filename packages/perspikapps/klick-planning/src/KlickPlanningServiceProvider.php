<?php

namespace Perspikapps\KlickPlanning;

use Perspikapps\KlickPlanning\Contracts\Planner;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class KlickPlanningServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('klick-planning')
            ->hasConfigFile();
    }

    public function packageRegistered(): void
    {
        $this->app->singleton(PlanningManager::class, fn ($app) => new PlanningManager($app));

        // Resolved lazily so module providers can register planners in any order.
        $this->app->bind(Planner::class, fn ($app) => $app->make(PlanningManager::class)->driver());
    }
}

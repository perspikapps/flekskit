<?php

namespace Perspikapps\LaravelWorkflow;

use Illuminate\Support\Facades\Gate;
use Perspikapps\LaravelWorkflow\Models\Workflow;
use Perspikapps\LaravelWorkflow\Models\WorkflowRun;
use Perspikapps\LaravelWorkflow\Policies\WorkflowPolicy;
use Perspikapps\LaravelWorkflow\Policies\WorkflowRunPolicy;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class WorkflowServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('laravel-workflow')
            ->discoversMigrations()->runsMigrations();
    }

    public function packageBooted(): void
    {
        Gate::policy(Workflow::class, WorkflowPolicy::class);
        Gate::policy(WorkflowRun::class, WorkflowRunPolicy::class);
    }
}

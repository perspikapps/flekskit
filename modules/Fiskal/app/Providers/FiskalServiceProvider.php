<?php

namespace Modules\Fiskal\Providers;

use Config;
use Illuminate\Support\Facades\Blade;
use Modules\Fiskal\Models\DayEntry;
use Modules\Fiskal\Observers\DayEntryObserver;
use Nwidart\Modules\Facades\Module;
use Nwidart\Modules\Traits\PathNamespace;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class FiskalServiceProvider extends PackageServiceProvider
{
    use PathNamespace;

    protected string $moduleName = 'Fiskal';

    protected string $moduleNameLower = 'fiskal';

    public function configurePackage(Package $package): void
    {
        $package
            ->name($this->moduleNameLower)
            ->hasConfigFile()
            ->hasViews($this->moduleNameLower)
            ->setBasePath(Module::getModulePath($this->moduleNameLower).'app');
    }

    public function bootingPackage(): void
    {
        $ns = Config::get('modules.namespace');
        Blade::componentNamespace($ns.'\\'.$this->moduleName.'\\View\\Components', $this->moduleNameLower);
    }

    public function packageBooted(): void
    {
        $this->loadMigrationsFrom(module_path($this->moduleName, 'database/migrations'));

        // Closed fiscal periods are enforced in three places on purpose: the UI
        // refuses the gesture, this observer refuses the write, and database
        // triggers refuse anything that reaches the table another way.
        DayEntry::observe(DayEntryObserver::class);
    }

    public function packageRegistered(): void
    {
        $this->app->register(EventServiceProvider::class);
        $this->app->register(RouteServiceProvider::class);
    }
}

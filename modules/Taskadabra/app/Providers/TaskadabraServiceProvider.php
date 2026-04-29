<?php

declare(strict_types=1);

namespace Modules\Taskadabra\Providers;

use Config;
use Filament\Support\Colors\Color;
use Filament\Support\Facades\FilamentColor;
use Illuminate\Support\Facades\Blade;
use Nwidart\Modules\Facades\Module;
use Nwidart\Modules\Traits\PathNamespace;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

/**
 * Class TaskadabraServiceProvider
 */
class TaskadabraServiceProvider extends PackageServiceProvider
{
    use PathNamespace;

    protected string $moduleName = 'Taskadabra';

    protected string $moduleNameLower = 'taskadabra';

    /**
     * Configure the package name and resources.
     * This applies the Open/Closed principle by allowing extension
     * without modifying core functionalities.
     */
    public function configurePackage(Package $package): void
    {
        $package
            ->name($this->moduleNameLower)
            ->hasConfigFile('config')
            ->hasViews($this->moduleNameLower)
            ->setBasePath(Module::getModulePath($this->moduleNameLower).'app');
    }

    public function bootingPackage(): void
    {
        // Define Blade Component Namespace
        $ns = Config::get('modules.namespace');
        Blade::componentNamespace($ns.'\\'.$this->moduleName.'\\View\\Components', $this->moduleNameLower);
    }

    /**
     * Register additional service providers and Filament colors.
     * This follows Laravel best practices by organizing service
     * registration logic in a dedicated method and ensures the
     * Single Responsibility principle.
     */
    public function packageRegistered(): void
    {
        $this->app->register(EventServiceProvider::class);
        $this->app->register(RouteServiceProvider::class);

        // If module is enabled, register Filament colors
        if (Module::isEnabled($this->moduleName)) {
            FilamentColor::register([
                'danger' => Color::Red,
                'gray' => Color::Zinc,
                'info' => Color::Blue,
                'primary' => Color::Indigo,
                'success' => Color::Green,
                'warning' => Color::Amber,
            ]);
        }
    }
}

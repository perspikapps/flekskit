<?php

namespace Modules\Taskadabra\Providers;

use Filament\Support\Colors\Color;
use Filament\Support\Facades\FilamentColor;
use Illuminate\Support\Facades\Blade;
use Nwidart\Modules\Facades\Module;
use Nwidart\Modules\Traits\PathNamespace;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

/**
 * Class TaskadabraServiceProvider
 *
 * @package Modules\Taskadabra\Providers
 * This service provider uses Spatie Laravel Package Tools to simplify
 * package configuration while applying SOLID and Laravel Best Practices.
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
     *
     * @param Package $package
     */
    public function configurePackage(Package $package): void
    {
        $package
            ->name($this->moduleNameLower)
            ->hasConfigFile('config')
            ->hasViews($this->moduleNameLower)
            ->setBasePath(Module::getModulePath($this->moduleNameLower) . 'app');
    }

    public function bootingPackage()
    {
        // Define Blade Component Namespace
        $ns = \Config::get('modules.namespace');
        Blade::componentNamespace($ns . '\\' . $this->moduleName . '\\View\\Components', $this->moduleNameLower);
    }

    /**
     * Register additional service providers and Filament colors.
     * This follows Laravel best practices by organizing service
     * registration logic in a dedicated method and ensures the
     * Single Responsibility principle.
     */
    public function packageRegistered()
    {
        $this->app->register(EventServiceProvider::class);
        $this->app->register(RouteServiceProvider::class);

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

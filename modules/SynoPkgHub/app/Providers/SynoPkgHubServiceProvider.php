<?php

namespace Modules\SynoPkgHub\Providers;

use App\Models\Team;
use Config;
use Filament\Support\Colors\Color;
use Filament\Support\Facades\FilamentColor;
use Illuminate\Support\Facades\Blade;
use Modules\SynoPkgHub\Actions\SeedGithubAppConfig;
use Modules\SynoPkgHub\Console\AppVisibilityCommand;
use Modules\SynoPkgHub\Console\GenerateTokenCommand;
use Modules\SynoPkgHub\Console\ImportPackageCommand;
use Modules\SynoPkgHub\Console\InstallCommand;
use Modules\SynoPkgHub\Models\PackageGitRepository;
use Nwidart\Modules\Facades\Module;
use Nwidart\Modules\Traits\PathNamespace;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class SynoPkgHubServiceProvider extends PackageServiceProvider
{
    use PathNamespace;

    protected string $moduleName = 'SynoPkgHub';

    protected string $moduleNameLower = 'synopkghub';

    /**
     * Configure the package name and resources.
     * This applies the Open/Closed principle by allowing extension
     * without modifying core functionalities.
     */
    public function configurePackage(Package $package): void
    {
        $package
            ->name($this->moduleNameLower)
            ->hasConfigFile()
            ->hasViews($this->moduleNameLower)
            ->setBasePath(Module::getModulePath($this->moduleNameLower).'app')
            ->HasCommands([
                ImportPackageCommand::class,
                InstallCommand::class,
                AppVisibilityCommand::class,
                GenerateTokenCommand::class,
            ]);
    }

    /**
     * Boot the package and register Blade components.
     * This method adheres to the Single Responsibility Principle
     * by focusing solely on bootstrapping the package.
     */
    public function bootingPackage()
    {
        // Define Blade Component Namespace
        $ns = Config::get('modules.namespace');
        Blade::componentNamespace($ns.'\\'.$this->moduleName.'\\View\\Components', $this->moduleNameLower);
    }

    /**
     * This method is called after the package has been booted.
     * It can be used to perform any additional setup or configuration
     * that requires the package to be fully loaded.
     */
    public function packageBooted()
    {
        // Register the githubRepositories relationship on Team without coupling
        // the core Team model to this module directly.
        Team::resolveRelationUsing('githubRepositories', function (Team $team) {
            return $team->hasMany(PackageGitRepository::class);
        });
    }

    /**
     * Register additional service providers and Filament colors.
     * This follows Laravel best practices by organizing service
     * registration logic in a dedicated method and ensures the
     * Single Responsibility principle.
     */
    public function packageRegistered()
    {
        // Publish the module's GitHub App credentials into the github-app package config.
        (new SeedGithubAppConfig)->handle();

        $this->app->register(EventServiceProvider::class);
        $this->app->register(RouteServiceProvider::class);
        $this->app->register(AuthServiceProvider::class); // Register policies
        $this->app->register(ConsoleServiceProvider::class); // Register console commands

        // If module is enabled, register Filament colors
        if (Module::isEnabled($this->moduleName)) {
            FilamentColor::register([
                'danger' => Color::Red,
                'gray' => Color::Zinc,
                'info' => Color::Blue,
                'primary' => Color::Blue,
                'success' => Color::Green,
                'warning' => Color::Amber,
            ]);
        }
    }
}

<?php

namespace Modules\SynoPkgHub\Providers;

use App\Models\Team;
use Config;
use Filament\Support\Colors\Color;
use Filament\Support\Facades\FilamentColor;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Blade;
use Modules\SynoPkgHub\Models\PackageGitRepository;
use Nwidart\Modules\Facades\Module;
use Nwidart\Modules\Traits\PathNamespace;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class SynoPkgHubServiceProvider extends PackageServiceProvider
{
    use PathNamespace;

    /**
     * The SynoPkgHub GitHub App credential keys managed by the module config.
     *
     * @var array<int, string>
     */
    private const GITHUB_APP_CREDENTIAL_KEYS = [
        'app_id',
        'client_id',
        'client_secret',
        'enabled_domain',
        'webhook_secret',
        'private_key',
    ];

    protected $defer = true;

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
            ->setBasePath(Module::getModulePath($this->moduleNameLower).'app');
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
        $this->app->register(EventServiceProvider::class);
        $this->app->register(RouteServiceProvider::class);
        $this->app->register(AuthServiceProvider::class); // Register policies
        $this->app->register(ConsoleServiceProvider::class); // Register console commands

        $this->registerGithubAppConfig();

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

    /**
     * Overlay module-specific GitHub App credential fields onto the shared package config.
     *
     * This keeps package defaults such as the app name, permissions, and events
     * while replacing the scalar credential values required by laravel-github-app.
     */
    private function registerGithubAppConfig(): void
    {
        $githubAppCredentials = Arr::only(
            Config::get("{$this->moduleNameLower}.github-app", []),
            self::GITHUB_APP_CREDENTIAL_KEYS
        );

        Config::set(
            "github-app.app.{$this->moduleNameLower}",
            array_replace(
                Config::get("github-app.app.{$this->moduleNameLower}", []),
                $githubAppCredentials
            )
        );
    }
}

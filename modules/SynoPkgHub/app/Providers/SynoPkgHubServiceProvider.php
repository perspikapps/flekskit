<?php

namespace Modules\SynoPkgHub\Providers;

use App\Models\Team;
use Config;
use Filament\Facades\Filament;
use Filament\Support\Colors\Color;
use Filament\Support\Facades\FilamentColor;
use Illuminate\Support\Facades\Blade;
use Modules\SynoPkgHub\Actions\SeedGithubAppConfig;
use Modules\SynoPkgHub\Console\AppVisibilityCommand;
use Modules\SynoPkgHub\Console\GenerateTokenCommand;
use Modules\SynoPkgHub\Console\ImportPackageCommand;
use Modules\SynoPkgHub\Console\InstallCommand;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\PackageGitRepositoryResource;
use Modules\SynoPkgHub\Models\PackageGitRepository;
use Nwidart\Modules\Facades\Module;
use Nwidart\Modules\Traits\PathNamespace;
use Perspikapps\LaravelGithubApp\Models\GithubRepository as GithubAppRepository;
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

        // Make each repository listed on the filament-github-app package's
        // Connections page link into this module: to the existing
        // PackageGitRepository if the current tenant already declared it,
        // otherwise to the "declare it" create page, pre-filled. This keeps
        // the package itself free of any dependency on this module.
        if ($this->app->bound('filament-github-app')) {
            $this->app->make('filament-github-app')->resolveRepositoryLinkUsing(
                function (GithubAppRepository $repo): ?string {
                    $tenant = Filament::getTenant();

                    if (! $tenant) {
                        return null;
                    }

                    try {
                        $declared = PackageGitRepository::query()
                            ->where('team_id', $tenant->id)
                            ->where('github_repository_id', $repo->id)
                            ->first();

                        return $declared
                            ? PackageGitRepositoryResource::getUrl('view', ['record' => $declared])
                            : PackageGitRepositoryResource::getUrl('create', ['github_repository_id' => $repo->id]);
                    } catch (\Throwable) {
                        // The resource may not be registered on the current panel.
                        return null;
                    }
                }
            );
        }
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

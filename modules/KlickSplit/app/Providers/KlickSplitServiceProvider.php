<?php

namespace Modules\KlickSplit\Providers;

use App\Models\Team;
use Illuminate\Support\Facades\Config;
use Modules\KlickSplit\Models\Monorepo;
use Nwidart\Modules\Facades\Module;
use Nwidart\Modules\Traits\PathNamespace;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class KlickSplitServiceProvider extends PackageServiceProvider
{
    use PathNamespace;

    protected string $moduleName = 'KlickSplit';

    protected string $moduleNameLower = 'klicksplit';

    /**
     * Configure the package name and resources.
     */
    public function configurePackage(Package $package): void
    {
        $package
            ->name($this->moduleNameLower)
            ->hasConfigFile()
            ->setBasePath(Module::getModulePath($this->moduleNameLower).'app');
    }

    /**
     * Register the module's event listeners and GitHub App configuration.
     */
    public function packageRegistered(): void
    {
        $this->seedGithubAppConfig();

        $this->app->register(EventServiceProvider::class);
    }

    /**
     * Register the monorepos relationship on Team without coupling the core
     * Team model to this module.
     */
    public function packageBooted(): void
    {
        Team::resolveRelationUsing('klicksplitMonorepos', function (Team $team) {
            return $team->hasMany(Monorepo::class);
        });
    }

    /**
     * Inject the module's GitHub App settings, declared under
     * `config('klicksplit.github-app')`, into the github-app package config.
     */
    protected function seedGithubAppConfig(): void
    {
        $moduleConfig = Config::get($this->moduleNameLower.'.github-app', []);

        if ($moduleConfig === []) {
            return;
        }

        Config::set(
            'github-app.app.'.$this->moduleNameLower,
            array_merge(Config::get('github-app.app.'.$this->moduleNameLower, []), $moduleConfig)
        );
    }
}

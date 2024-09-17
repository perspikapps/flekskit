<?php

namespace Modules;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Nwidart\Modules\Traits\PathNamespace;

abstract class AbstractModuleServiceProvider extends ServiceProvider
{
    use PathNamespace;


    /* @var string */
    static $migrationPath = 'database/migrations';


    /* @var string */
    static $viewPath = 'resources/views';

    /* @var string */
    static $langPath = 'resources/lang';

    /* @var string */
    static $configPath = 'config';

    /**
     * @var string
     */
    protected string $moduleName;

    /**
     * @var string
     */
    protected string $moduleNameLower;

    /**
     * @var array
     */
    protected $commands = [];

    /**
     * The policy mappings for the application.
     *
     * @var array
     */
    protected $policies = [];

    /**
     * Boot the application events.
     *
     * @return void
     */
    public function boot()
    {
        // if empty moduleName lower, set it to moduleName
        if (empty($this->moduleNameLower)) {
            $this->moduleNameLower = strtolower($this->moduleName);
        }

        // Register all elements
        $this->registerConfig();
        $this->registerViews();
        $this->registerCommands();
        $this->registerTranslations();
        $this->registerPolicies();

        // Register Migrations
        $this->loadMigrationsFrom(module_path($this->moduleName, self::$migrationPath));
    }

    /**
     * Register views.
     *
     * @return void
     */
    public function registerViews()
    {
        // Set views target path
        $viewPath = resource_path('views/modules/' . $this->moduleNameLower);

        // Set views source path
        $sourcePath = module_path($this->moduleName, self::$viewPath);

        // Publish Views
        $this->publishes([
            $sourcePath => $viewPath,
        ], ['views', $this->moduleNameLower . '-module-views']);

        // Load Blade Views
        $this->loadViewsFrom(array_merge($this->getPublishableViewPaths(), [$sourcePath]), $this->moduleNameLower);

        // Define Blade Component Namespace
        $ns = \Config::get('modules.namespace');
        Blade::componentNamespace($ns . '\\' . $this->moduleName . '\\View\\Components', $this->moduleNameLower);

        // Load Volt Components
        //Volt::mount([$sourcePath . '\\livewire']);
    }

    /**
     * Register translations.
     *
     * @return void
     */
    public function registerTranslations()
    {
        // Set translation target path
        $langPath = resource_path(self::$langPath . $this->moduleNameLower);

        // Load translations
        if (is_dir($langPath)) {
            $this->loadTranslationsFrom($langPath, $this->moduleNameLower);
        } else {
            $this->loadTranslationsFrom(module_path($this->moduleName, self::$langPath), $this->moduleNameLower);
        }
    }

    /**
     * Register Policies.
     *
     * @return void
     */
    public function registerPolicies()
    {
        // Register policies from module config
        foreach ($this->policies as $key => $value) {
            Gate::policy($key, $value);
        }
    }

    /**
     * Get the services provided by the provider.
     *
     * @return array
     */
    public function provides()
    {
        return [];
    }

    /**
     * Register commands.
     *
     * @return void
     */
    protected function registerCommands()
    {
        // if running in console, register commands
        if ($this->app->runningInConsole()) {
            // register commands defined in module config
            $this->commands($this->commands);

            // if Action module is installed, register commands
            if (class_exists(\Lorisleiva\Actions\Facades\Actions::class)) {
                \Lorisleiva\Actions\Facades\Actions::registerCommands(module_path($this->moduleName, 'Actions'));
            }
        }
    }

    /**
     * Register config.
     *
     * @return void
     */
    protected function registerConfig()
    {
        // Publish config
        $this->publishes([
            module_path($this->moduleName, self::$configPath . '/config.php') => config_path($this->moduleNameLower . '.php'),
        ], 'config');

        // Merge published config with module config
        $this->mergeConfigFrom(
            module_path($this->moduleName, self::$configPath . '/config.php'),
            $this->moduleNameLower
        );
    }

    /**
     * Get the publishable view paths for the module.
     *
     * @return array An array of publishable view paths
     */
    private function getPublishableViewPaths(): array
    {
        $paths = [];
        foreach (\Config::get('view.paths') as $path) {
            if (is_dir($path . '/modules/' . $this->moduleNameLower)) {
                $paths[] = $path . '/modules/' . $this->moduleNameLower;
            }
        }

        return $paths;
    }
}
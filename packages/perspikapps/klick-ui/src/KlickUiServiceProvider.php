<?php

declare(strict_types=1);

namespace KlickUi;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use KlickUi\Commands\ImportBladeComponent;
use Livewire\Livewire;
use Livewire\Volt\Volt;

class KlickUiServiceProvider extends ServiceProvider
{
    public const CONFIG_PATH = __DIR__.'/../config/klick-ui.php';

    public const RESOURCES_PATH = __DIR__.DIRECTORY_SEPARATOR.'..'.DIRECTORY_SEPARATOR.'resources'.DIRECTORY_SEPARATOR;

    /**
     * Register any package services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(self::CONFIG_PATH, 'klick-ui');
    }

    /**
     * Perform post-registration booting of services.
     */
    public function boot(): void
    {
        $prefix = config('klick-ui.prefix');

        Volt::mount([
            self::RESOURCES_PATH.'views/livewire',
        ]);

        $this->loadTranslationsFrom(__DIR__.'/../lang', $prefix);

        $this->loadViewsFrom(self::RESOURCES_PATH.'views', $prefix);

        Blade::componentNamespace('KlickUi\\Components', $prefix);

        // Publishing is only necessary when using the CLI.
        if ($this->app->runningInConsole()) {
            $this->bootForConsole();
        }

        $this->bootLivewireComponents();
    }

    /**
     * Get the services provided by the provider.
     */
    public function provides(): array
    {
        return [
            KlickUi::class,
        ];
    }

    /**
     * Console-specific booting.
     */
    protected function bootForConsole(): void
    {
        // Publishing the configuration file.
        $this->publishes([
            self::CONFIG_PATH => config_path('klick-ui.php'),
        ], 'klick-ui.config');

        // Publishing the views.
        $this->publishes([
            __DIR__.'/../resources/views' => base_path('resources/views/vendor/perspikapps'),
        ], 'klick-ui.views');

        // Publishing assets.
        /*$this->publishes([
            __DIR__.'/../resources/assets' => public_path('vendor/perspikapps'),
        ], 'klick-ui.views');*/

        // Publishing the translation files.
        /*$this->publishes([
            __DIR__.'/../resources/lang' => resource_path('lang/vendor/perspikapps'),
        ], 'klick-ui.views');*/

        // Registering package commands.
        $this->commands([
            ImportBladeComponent::class,
        ]);
    }

    /**
     * Register the package's Livewire components.
     */
    private function bootLivewireComponents(): void
    {
        // Skip if Livewire isn't installed.
        if (! class_exists(Livewire::class)) {
            return;
        }
    }
}

<?php

namespace Modules\Fiskal\Providers;

use Config;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Facades\Blade;
use Modules\Fiskal\Filament\Clusters\Fiskal\Pages\Breakdown;
use Modules\Fiskal\Filament\Clusters\Fiskal\Pages\Calendar;
use Modules\Fiskal\Filament\Clusters\Fiskal\Pages\FiscalPeriods;
use Modules\Fiskal\Filament\Clusters\Fiskal\Pages\Settings;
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

        $this->registerBottomNavigation();
    }

    /**
     * Fiskal is used one-handed, on a phone, standing in an airport. Its four
     * screens get a thumb-reachable bar, scoped to this module's pages so the
     * rest of the panel is untouched.
     */
    private function registerBottomNavigation(): void
    {
        FilamentView::registerRenderHook(
            PanelsRenderHook::CONTENT_END,
            fn (): string => Blade::render('@include(\'fiskal::filament.bottom-nav\')'),
            scopes: [
                Calendar::class,
                Breakdown::class,
                FiscalPeriods::class,
                Settings::class,
            ],
        );
    }

    public function packageRegistered(): void
    {
        $this->app->register(EventServiceProvider::class);
        $this->app->register(RouteServiceProvider::class);
    }
}

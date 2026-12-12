<?php

namespace Modules\Klicksplit\Providers;

use Illuminate\Support\ServiceProvider;

class KlicksplitServiceProvider extends ServiceProvider
{
    protected string $name = 'Klicksplit';

    public function boot(): void
    {
        $this->mergeConfigFrom(module_path($this->name, 'config/config.php'), 'klicksplit');
    }

    public function register(): void
    {
        $this->app->register(RouteServiceProvider::class);
    }
}

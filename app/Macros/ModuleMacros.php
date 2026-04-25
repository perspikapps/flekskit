<?php

namespace App\Macros;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Nwidart\Modules\Facades\Module;

/**
 * Class ModuleMacros
 *
 * @description Provides macros for the nWidart/laravel-modules package.
 */
class ModuleMacros
{
    /**
     * Register macros for the Module facade.
     */
    public static function register(): void
    {
        // Macro to get the highest priority module with a welcome route
        Module::macro(
            'getHighestPriorityModule', function () {
                return Cache::remember(
                    'welcomeModuleName', 1800, function () {
                        return optional(
                            Arr::first(
                                Module::getOrdered('desc'), function ($value, $key) {
                                    return Route::getRoutes()->hasNamedRoute(strtolower($key).'.welcome');
                                }
                            )
                        )->getLowerName();
                    }
                );
            }
        );
    }
}

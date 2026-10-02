<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Fortify;
use Laravel\Jetstream\Jetstream;

/**
 * Registered only on the mobile surface (FLEKSKIT_SURFACE=mobile), in place
 * of the Filament panel, Fortify and Jetstream providers.
 */
class NativeAppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Web sign-in lives on the server; devices use klick-native's device API.
        Fortify::ignoreRoutes();
        Jetstream::ignoreRoutes();
    }

    /**
     * NativePHP plugins to compile into the app (none: v4 core covers
     * geolocation, secure storage, biometrics, push and network).
     *
     * @return list<class-string>
     */
    public function plugins(): array
    {
        return [];
    }
}

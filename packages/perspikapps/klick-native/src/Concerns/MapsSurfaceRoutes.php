<?php

namespace Perspikapps\KlickNative\Concerns;

use Illuminate\Support\Facades\Route;
use Perspikapps\KlickNative\Surface;

/**
 * For module RouteServiceProviders: load each route file on the surface it
 * belongs to. Expects the provider's `$name` property (module name).
 *
 * | file                | server surface                         | mobile surface                    |
 * |---------------------|----------------------------------------|-----------------------------------|
 * | routes/api.php      | api, prefix "api", name "api."         | –                                 |
 * | routes/web.php      | web, prefix "{module}", name "{module}."| –                                |
 * | routes/driver.php   | web+auth, prefix "{module}/driver"     | web+unlocked, same prefix & names |
 * | routes/mobile.php   | –                                      | web+unlocked, name "{module}.mobile." |
 *
 * The name of the driver.php group ("driver") can be changed with $surfaceRoutesAudience.
 */
trait MapsSurfaceRoutes
{
    protected function mapSurfaceRoutes(): void
    {
        $prefix = strtolower($this->name);
        $audience = property_exists($this, 'surfaceRoutesAudience') ? $this->surfaceRoutesAudience : 'driver';

        if (Surface::isServer()) {
            $this->loadSurfaceRouteFile('routes/api.php', ['api'], 'api', 'api.');
            $this->loadSurfaceRouteFile('routes/web.php', ['web'], $prefix, "{$prefix}.");
            $this->loadSurfaceRouteFile("routes/{$audience}.php", config('klick-native.routes.server_middleware', ['web', 'auth']), "{$prefix}/{$audience}", "{$prefix}.{$audience}.");

            return;
        }

        $this->loadSurfaceRouteFile("routes/{$audience}.php", ['web', 'klick-native.locale', 'klick-native.unlocked'], "{$prefix}/{$audience}", "{$prefix}.{$audience}.");
        $this->loadSurfaceRouteFile('routes/mobile.php', ['web', 'klick-native.locale', 'klick-native.unlocked'], $prefix, "{$prefix}.mobile.");
    }

    /**
     * @param  list<string>  $middleware
     */
    protected function loadSurfaceRouteFile(string $file, array $middleware, string $prefix, string $name): void
    {
        $path = module_path($this->name, $file);

        if (! is_file($path)) {
            return;
        }

        Route::middleware($middleware)->prefix($prefix)->name($name)->group($path);
    }
}

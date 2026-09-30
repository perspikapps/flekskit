<?php

namespace Perspikapps\KlickNative\Support;

use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use Perspikapps\KlickNative\Native\NativeScreenFallback;

/**
 * Declare a SuperNative screen together with its web equivalent.
 *
 * On a device the screen is a NativePHP native route. Anywhere else (desktop
 * emulation, browser tests, a shared link opened in a browser) the kit's
 * NativeRouteFallback renders the web equivalent: a route name to redirect
 * to, or a Blade view.
 */
final class NativeRoute
{
    /**
     * @param  class-string  $component  NativePHP component (Native\Mobile\Edge\NativeComponent)
     * @param  string|null  $web  route name or view rendered outside the native runtime
     */
    public static function screen(string $uri, string $component, string $name, ?string $web = null): RoutingRoute
    {
        NativeScreenFallback::map($component, $web);

        $route = Route::hasMacro('native')
            ? Route::native($uri, $component)
            : Route::get($uri, fn () => app(NativeScreenFallback::class)->handle($component));

        return $route->name($name);
    }
}

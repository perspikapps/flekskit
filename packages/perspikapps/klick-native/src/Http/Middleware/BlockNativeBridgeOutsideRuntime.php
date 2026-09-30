<?php

namespace Perspikapps\KlickNative\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Perspikapps\KlickNative\Support\NativeRuntime;
use Symfony\Component\HttpFoundation\Response;

/**
 * NativePHP registers its WebView bridge endpoints (/_native/api/events,
 * /_native/api/call) in every application. /_native/api/events instantiates
 * any class named in the request body, unauthenticated and without CSRF —
 * harmless inside the app sandbox, dangerous on a public server. Outside
 * the native runtime these endpoints answer 404.
 */
class BlockNativeBridgeOutsideRuntime
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('_native/api/*') && ! NativeRuntime::isRunning()) {
            abort(404);
        }

        return $next($request);
    }
}

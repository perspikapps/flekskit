<?php

namespace Perspikapps\KlickNative\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Speak the phone's language: the WebView sends the OS language in
 * Accept-Language; fall back to the app locale.
 */
class SetLocaleFromDevice
{
    public function handle(Request $request, Closure $next): Response
    {
        $locales = (array) config('klick-native.locales', ['en', 'fr']);
        $preferred = $request->getPreferredLanguage($locales);

        if ($preferred !== null && $request->headers->has('Accept-Language')) {
            app()->setLocale($preferred);
        }

        return $next($request);
    }
}

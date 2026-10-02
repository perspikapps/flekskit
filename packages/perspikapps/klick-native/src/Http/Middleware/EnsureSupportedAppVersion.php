<?php

namespace Perspikapps\KlickNative\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Perspikapps\KlickNative\Enums\ErrorCode;
use Perspikapps\KlickNative\Http\DeviceApiException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Refuse app versions older than klick-native.api.min_app_version (426),
 * pointing at the store of the device platform.
 */
class EnsureSupportedAppVersion
{
    public function handle(Request $request, Closure $next): Response
    {
        $minimum = (string) config('klick-native.api.min_app_version', '1.0.0');
        $version = (string) $request->header('X-KN-App-Version', '0.0.0');

        if (version_compare($version, $minimum, '<')) {
            $platform = (string) $request->header('X-KN-Platform');

            throw DeviceApiException::make(ErrorCode::UpgradeRequired, 426, __('Please update the app to continue.'), [
                'min_version' => $minimum,
                'store_url' => config("klick-native.api.store_urls.{$platform}"),
            ]);
        }

        return $next($request);
    }
}

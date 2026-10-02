<?php

namespace Perspikapps\KlickNative\Capabilities\Drivers;

use Illuminate\Contracts\Cache\Repository;
use Illuminate\Http\Client\Factory;
use Perspikapps\KlickNative\Capabilities\Contracts\Connectivity;
use Throwable;

/**
 * Connectivity inferred from a cheap request to the server ping endpoint,
 * cached for a few seconds. Without a configured API every probe succeeds.
 */
class HttpProbeConnectivity implements Connectivity
{
    public function __construct(
        protected Factory $http,
        protected Repository $cache,
    ) {}

    public static function name(): string
    {
        return 'http';
    }

    public static function isSupported(): bool
    {
        return true;
    }

    public function degradedReason(): ?string
    {
        return null;
    }

    public function isOnline(): bool
    {
        $base = config('klick-native.api.base_url');

        if (blank($base)) {
            return true;
        }

        return $this->cache->remember('klick-native:online', 10, function () use ($base) {
            try {
                return $this->http->timeout(3)->connectTimeout(2)
                    ->get(rtrim($base, '/').'/api/'.config('klick-native.api.version', 'v1').'/native/ping')
                    ->successful();
            } catch (Throwable) {
                return false;
            }
        });
    }

    public function isExpensive(): bool
    {
        return false;
    }
}

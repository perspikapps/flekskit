<?php

namespace Perspikapps\KlickNative\Capabilities\Drivers;

use Illuminate\Contracts\Cache\Repository;
use Perspikapps\KlickNative\Support\NativeRuntime;
use Perspikapps\KlickNative\Surface;

/**
 * Mobile surface outside the native runtime (desktop emulation, browser
 * tests): fixes come from navigator.geolocation through the kit's browser
 * bridge endpoint and are buffered in the cache.
 */
class BrowserLocationProvider extends BufferedLocationProvider
{
    public function __construct(protected Repository $cache) {}

    public static function name(): string
    {
        return 'browser';
    }

    public static function isSupported(): bool
    {
        return Surface::isMobile() && ! NativeRuntime::isRunning();
    }

    public function degradedReason(): ?string
    {
        return 'Browser geolocation pauses when the page is hidden.';
    }

    public function supportsBackground(): bool
    {
        return false;
    }

    protected function readActive(): ?string
    {
        return $this->cache->get('klick-native:location:active');
    }

    protected function writeActive(?string $id): void
    {
        $id === null
            ? $this->cache->forget('klick-native:location:active')
            : $this->cache->forever('klick-native:location:active', $id);
    }

    protected function readBuffer(string $id): ?array
    {
        return $this->cache->get("klick-native:location:buffer:{$id}");
    }

    protected function writeBuffer(string $id, ?array $buffer): void
    {
        $buffer === null
            ? $this->cache->forget("klick-native:location:buffer:{$id}")
            : $this->cache->forever("klick-native:location:buffer:{$id}", $buffer);
    }
}

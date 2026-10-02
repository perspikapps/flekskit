<?php

namespace Perspikapps\KlickNative\Capabilities\Drivers;

use Perspikapps\KlickNative\Capabilities\Contracts\PushTokenProvider;

/**
 * No push: the app polls the server for updates instead.
 */
class NullPushTokenProvider implements PushTokenProvider
{
    public static function name(): string
    {
        return 'null';
    }

    public static function isSupported(): bool
    {
        return true;
    }

    public function degradedReason(): ?string
    {
        return 'Push notifications unavailable; the app polls for updates.';
    }

    public function token(): ?string
    {
        return null;
    }

    public function requestPermission(): void {}
}

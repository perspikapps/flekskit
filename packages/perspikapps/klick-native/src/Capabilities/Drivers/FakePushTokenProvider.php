<?php

namespace Perspikapps\KlickNative\Capabilities\Drivers;

use Perspikapps\KlickNative\Capabilities\Contracts\PushTokenProvider;

class FakePushTokenProvider implements PushTokenProvider
{
    public ?string $token = 'fake-push-token';

    public bool $permissionRequested = false;

    public static function name(): string
    {
        return 'fake';
    }

    public static function isSupported(): bool
    {
        return true;
    }

    public function degradedReason(): ?string
    {
        return null;
    }

    public function token(): ?string
    {
        return $this->token;
    }

    public function requestPermission(): void
    {
        $this->permissionRequested = true;
    }
}

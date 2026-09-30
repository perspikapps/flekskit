<?php

namespace Perspikapps\KlickNative\Capabilities\Drivers;

use Perspikapps\KlickNative\Capabilities\Contracts\Connectivity;

class FakeConnectivity implements Connectivity
{
    public bool $online = true;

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

    public function isOnline(): bool
    {
        return $this->online;
    }

    public function isExpensive(): bool
    {
        return false;
    }

    public function goOffline(): static
    {
        $this->online = false;

        return $this;
    }

    public function goOnline(): static
    {
        $this->online = true;

        return $this;
    }
}

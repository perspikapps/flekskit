<?php

namespace Perspikapps\KlickNative\Capabilities\Drivers;

use Native\Mobile\Network;
use Perspikapps\KlickNative\Capabilities\Contracts\Connectivity;
use Perspikapps\KlickNative\Support\NativeRuntime;

class NativeConnectivity implements Connectivity
{
    public function __construct(protected Network $network) {}

    public static function name(): string
    {
        return 'native';
    }

    public static function isSupported(): bool
    {
        return class_exists(Network::class) && NativeRuntime::isRunning();
    }

    public function degradedReason(): ?string
    {
        return null;
    }

    public function isOnline(): bool
    {
        return (bool) ($this->network->status()?->connected ?? false);
    }

    public function isExpensive(): bool
    {
        return (bool) ($this->network->status()?->isExpensive ?? false);
    }
}

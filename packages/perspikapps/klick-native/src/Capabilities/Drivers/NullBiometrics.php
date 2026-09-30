<?php

namespace Perspikapps\KlickNative\Capabilities\Drivers;

use Perspikapps\KlickNative\Capabilities\Contracts\Biometrics;

/**
 * No biometrics: the unlock screen falls back to the PIN.
 */
class NullBiometrics implements Biometrics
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
        return 'Biometrics unavailable; PIN unlock only.';
    }

    public function isAvailable(): bool
    {
        return false;
    }

    public function prompt(?string $id = null): ?string
    {
        return null;
    }
}

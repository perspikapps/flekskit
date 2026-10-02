<?php

namespace Perspikapps\KlickNative\Capabilities\Drivers;

use Perspikapps\KlickNative\Capabilities\Contracts\DeviceIntegrity;
use Perspikapps\KlickNative\Enums\IntegrityStatus;

/**
 * No attestation available yet (App Attest / Play Integrity are deferred).
 */
class NullDeviceIntegrity implements DeviceIntegrity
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
        return 'Device attestation not available.';
    }

    public function status(): IntegrityStatus
    {
        return IntegrityStatus::Unknown;
    }
}

<?php

namespace Perspikapps\KlickNative\Actions;

use Perspikapps\KlickNative\Enums\RevocationReason;
use Perspikapps\KlickNative\Events\NativeDeviceRevoked;
use Perspikapps\KlickNative\Models\NativeDevice;

/**
 * Cut a device off: every token is deleted, refresh is disabled. Idempotent.
 */
class RevokeNativeDevice
{
    public function handle(NativeDevice $device, RevocationReason $reason): NativeDevice
    {
        $device->tokens()->delete();

        if ($device->isRevoked()) {
            return $device;
        }

        $device->forceFill([
            'revoked_at' => now(),
            'revoked_reason' => $reason,
            'refresh_token_hash' => null,
            'refresh_expires_at' => null,
            'push_token' => null,
        ])->save();

        NativeDeviceRevoked::dispatch($device, $reason);

        return $device;
    }
}

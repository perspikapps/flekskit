<?php

namespace Perspikapps\KlickNative\Actions;

use Perspikapps\KlickNative\Models\NativeDevice;

/**
 * Store (or clear) the FCM/APNs token a device reported.
 */
class UpdateDevicePushToken
{
    public function handle(NativeDevice $device, ?string $token): NativeDevice
    {
        $device->forceFill(['push_token' => blank($token) ? null : $token])->save();

        return $device;
    }
}

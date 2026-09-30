<?php

namespace Perspikapps\KlickNative\Capabilities\Drivers;

use Illuminate\Support\Str;
use Perspikapps\KlickNative\Capabilities\Contracts\SecureStore;

/**
 * Installation identifier: a random UUID generated on first launch and
 * kept in the secure store. Never derived from hardware identifiers.
 */
trait DeviceUuid
{
    protected function installationUuid(SecureStore $store): string
    {
        $uuid = $store->get('klick-native.device_uuid');

        if ($uuid === null) {
            $uuid = (string) Str::uuid();
            $store->put('klick-native.device_uuid', $uuid);
        }

        return $uuid;
    }
}

<?php

namespace Perspikapps\KlickNative\Actions;

use Perspikapps\KlickNative\Client\ApiClient;
use Throwable;

/**
 * Revoke this device on the server (best effort) and wipe it locally.
 */
class SignOutThisDevice
{
    public function __construct(
        protected ApiClient $client,
        protected ClearDeviceCredentials $clear,
    ) {}

    public function handle(): void
    {
        try {
            $this->client->send('DELETE', '/native/devices/current');
        } catch (Throwable) {
            // Offline or already revoked: the local wipe below is what matters.
        }

        $this->clear->handle();
    }
}

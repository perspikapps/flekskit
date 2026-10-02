<?php

namespace Perspikapps\KlickNative\Actions;

use Perspikapps\KlickNative\Client\DeviceCredentials;

/**
 * Keep the credentials the server issued in the secure store.
 */
class StoreDeviceCredentials
{
    public function __construct(protected DeviceCredentials $credentials) {}

    /**
     * @param  array<string, mixed>  $issued  body of an enroll / login / refresh response
     */
    public function handle(array $issued): void
    {
        $this->credentials->store($issued);
    }
}

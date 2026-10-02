<?php

namespace Perspikapps\KlickNative;

use Perspikapps\KlickNative\Capabilities\CapabilityManager;
use Perspikapps\KlickNative\Capabilities\Contracts\Biometrics;
use Perspikapps\KlickNative\Capabilities\Contracts\Connectivity;
use Perspikapps\KlickNative\Capabilities\Contracts\DeviceInfoProvider;
use Perspikapps\KlickNative\Capabilities\Contracts\LocationProvider;
use Perspikapps\KlickNative\Capabilities\Contracts\PushTokenProvider;
use Perspikapps\KlickNative\Capabilities\Contracts\SecureStore;
use Perspikapps\KlickNative\Surfaces\SurfaceRegistry;

/**
 * Entry point behind the KlickNative facade.
 */
class KlickNative
{
    public function __construct(
        protected CapabilityManager $capabilities,
        protected SurfaceRegistry $surfaces,
    ) {}

    public function capabilities(): CapabilityManager
    {
        return $this->capabilities;
    }

    public function surfaces(): SurfaceRegistry
    {
        return $this->surfaces;
    }

    public function location(): LocationProvider
    {
        return $this->capabilities->location();
    }

    public function secureStore(): SecureStore
    {
        return $this->capabilities->secureStore();
    }

    public function biometrics(): Biometrics
    {
        return $this->capabilities->biometrics();
    }

    public function push(): PushTokenProvider
    {
        return $this->capabilities->push();
    }

    public function connectivity(): Connectivity
    {
        return $this->capabilities->connectivity();
    }

    public function deviceInfo(): DeviceInfoProvider
    {
        return $this->capabilities->deviceInfo();
    }

    /**
     * Swap every device capability for its in-memory fake.
     */
    public function fake(): CapabilityManager
    {
        return $this->capabilities->fake();
    }
}

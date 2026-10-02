<?php

namespace Perspikapps\KlickNative\Capabilities\Contracts;

use Perspikapps\KlickNative\Support\DeviceInfo;

interface DeviceInfoProvider extends CapabilityDriver
{
    /**
     * Stable description of this installation (uuid is generated once and
     * kept in the secure store, never the hardware identifier).
     */
    public function info(): DeviceInfo;
}

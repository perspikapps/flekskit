<?php

namespace Perspikapps\KlickNative\Capabilities\Contracts;

use Perspikapps\KlickNative\Enums\IntegrityStatus;

interface DeviceIntegrity extends CapabilityDriver
{
    public function status(): IntegrityStatus;
}

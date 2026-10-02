<?php

namespace Perspikapps\KlickNative\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Perspikapps\KlickNative\Models\NativeDevice;

/**
 * A device was paired (enrollment code or login). Modules listen to create
 * their own device records.
 */
class NativeDeviceRegistered
{
    use Dispatchable;

    public function __construct(public NativeDevice $device) {}
}

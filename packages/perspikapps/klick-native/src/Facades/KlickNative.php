<?php

namespace Perspikapps\KlickNative\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static \Perspikapps\KlickNative\Capabilities\CapabilityManager capabilities()
 * @method static \Perspikapps\KlickNative\Surfaces\SurfaceRegistry surfaces()
 * @method static \Perspikapps\KlickNative\Capabilities\Contracts\LocationProvider location()
 * @method static \Perspikapps\KlickNative\Capabilities\Contracts\SecureStore secureStore()
 * @method static \Perspikapps\KlickNative\Capabilities\Contracts\Biometrics biometrics()
 * @method static \Perspikapps\KlickNative\Capabilities\Contracts\PushTokenProvider push()
 * @method static \Perspikapps\KlickNative\Capabilities\Contracts\Connectivity connectivity()
 * @method static \Perspikapps\KlickNative\Capabilities\Contracts\DeviceInfoProvider deviceInfo()
 * @method static \Perspikapps\KlickNative\Capabilities\CapabilityManager fake()
 *
 * @see \Perspikapps\KlickNative\KlickNative
 */
class KlickNative extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Perspikapps\KlickNative\KlickNative::class;
    }
}

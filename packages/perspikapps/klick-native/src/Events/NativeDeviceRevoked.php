<?php

namespace Perspikapps\KlickNative\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Perspikapps\KlickNative\Enums\RevocationReason;
use Perspikapps\KlickNative\Models\NativeDevice;

/**
 * A device lost access. `RefreshReuse` hints at a stolen refresh token.
 */
class NativeDeviceRevoked
{
    use Dispatchable;

    public function __construct(
        public NativeDevice $device,
        public RevocationReason $reason,
    ) {}
}

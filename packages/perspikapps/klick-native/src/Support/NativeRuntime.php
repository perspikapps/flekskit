<?php

namespace Perspikapps\KlickNative\Support;

use Native\Mobile\Testing\FakeBridge;

/**
 * Whether PHP currently talks to a NativePHP device bridge: on the phone,
 * under `native:jump`, or inside a test that enabled NativePHP's FakeBridge.
 */
final class NativeRuntime
{
    public static function isRunning(): bool
    {
        return (bool) config('nativephp-internal.running')
            || getenv('JUMP_BRIDGE_PORT') !== false
            || (class_exists(FakeBridge::class) && FakeBridge::current() !== null);
    }
}

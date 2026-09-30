<?php

namespace Perspikapps\KlickNative\Capabilities\Drivers;

use Native\Mobile\Biometrics as NativePhpBiometrics;
use Perspikapps\KlickNative\Capabilities\Contracts\Biometrics;
use Perspikapps\KlickNative\Support\NativeRuntime;

/**
 * Face ID / Touch ID / BiometricPrompt through NativePHP. The result arrives
 * as a Native\Mobile\Events\Biometric\Completed event with the same id.
 */
class NativeBiometrics implements Biometrics
{
    public function __construct(protected NativePhpBiometrics $biometrics) {}

    public static function name(): string
    {
        return 'native';
    }

    public static function isSupported(): bool
    {
        return class_exists(NativePhpBiometrics::class) && NativeRuntime::isRunning();
    }

    public function degradedReason(): ?string
    {
        return null;
    }

    public function isAvailable(): bool
    {
        return true;
    }

    public function prompt(?string $id = null): ?string
    {
        $pending = $this->biometrics->prompt();

        if ($id !== null) {
            $pending->id($id);
        }

        return $pending->getId();
    }
}

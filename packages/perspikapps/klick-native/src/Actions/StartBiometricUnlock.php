<?php

namespace Perspikapps\KlickNative\Actions;

use Illuminate\Support\Str;
use Perspikapps\KlickNative\Capabilities\CapabilityManager;

/**
 * Show the biometric prompt. The native result is recorded by the
 * RecordBiometricResult listener and picked up by CompleteBiometricUnlock.
 */
class StartBiometricUnlock
{
    public function __construct(protected CapabilityManager $capabilities) {}

    public function handle(): ?string
    {
        $biometrics = $this->capabilities->biometrics();

        if (! $biometrics->isAvailable()) {
            return null;
        }

        $id = 'klick-native-unlock-'.Str::random(24);
        session()->put('klick-native.biometric_prompt', $id);

        return $biometrics->prompt($id);
    }
}

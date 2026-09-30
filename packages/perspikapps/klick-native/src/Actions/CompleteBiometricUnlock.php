<?php

namespace Perspikapps\KlickNative\Actions;

use Illuminate\Support\Facades\Cache;
use Perspikapps\KlickNative\Support\DeviceSession;

/**
 * Unlock once the biometric prompt started by this session succeeded.
 *
 * @return bool|null true unlocked, false refused, null still waiting
 */
class CompleteBiometricUnlock
{
    public function __construct(protected DeviceSession $session) {}

    public function handle(string $promptId): ?bool
    {
        if (! hash_equals((string) session('klick-native.biometric_prompt'), $promptId)) {
            return false;
        }

        $result = Cache::pull("klick-native:biometric:{$promptId}");

        if ($result === null) {
            return null;
        }

        session()->forget('klick-native.biometric_prompt');

        if ($result === true) {
            $this->session->unlock();
        }

        return $result === true;
    }
}

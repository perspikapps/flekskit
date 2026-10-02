<?php

namespace Perspikapps\KlickNative\Actions;

use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Perspikapps\KlickNative\Capabilities\CapabilityManager;
use Perspikapps\KlickNative\Support\DeviceSession;

/**
 * Unlock the app with the PIN. Too many failures wipe the device
 * credentials: the phone must be paired again.
 */
class UnlockWithPin
{
    public function __construct(
        protected CapabilityManager $capabilities,
        protected DeviceSession $session,
        protected ClearDeviceCredentials $clear,
    ) {}

    /**
     * @return bool whether the app is unlocked
     */
    public function handle(string $pin): bool
    {
        $store = $this->capabilities->secureStore();
        $hash = $store->get('klick-native.pin_hash');

        if ($hash !== null && Hash::check($pin, $hash)) {
            $store->put('klick-native.pin_failures', '0');
            $this->session->unlock();

            return true;
        }

        $failures = (int) $store->get('klick-native.pin_failures') + 1;
        $max = (int) config('klick-native.auth.pin_max_attempts', 5);

        if ($failures >= $max) {
            $this->clear->handle();

            throw ValidationException::withMessages(['pin' => __('Too many attempts. This phone has been signed out.')]);
        }

        $store->put('klick-native.pin_failures', (string) $failures);

        throw ValidationException::withMessages(['pin' => trans_choice('Wrong PIN. :count attempt left.|Wrong PIN. :count attempts left.', $max - $failures)]);
    }
}

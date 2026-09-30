<?php

namespace Perspikapps\KlickNative\Actions;

use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Perspikapps\KlickNative\Capabilities\CapabilityManager;

/**
 * Choose the PIN that unlocks the app (fallback when biometrics are
 * unavailable). Stored hashed in the secure store.
 */
class SetDevicePin
{
    public function __construct(protected CapabilityManager $capabilities) {}

    public function handle(string $pin): void
    {
        $min = (int) config('klick-native.auth.pin_min_length', 6);

        if (! preg_match('/^\d{'.$min.',12}$/', $pin) || count(array_unique(str_split($pin))) < 3) {
            throw ValidationException::withMessages(['pin' => __('Choose :min to 12 digits, not too repetitive.', ['min' => $min])]);
        }

        $store = $this->capabilities->secureStore();
        $store->put('klick-native.pin_hash', Hash::make($pin));
        $store->put('klick-native.pin_failures', '0');
    }
}

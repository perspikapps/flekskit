<?php

namespace Perspikapps\KlickNative\Http\Controllers\Screens;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Perspikapps\KlickNative\Actions\SetDevicePin;
use Perspikapps\KlickNative\Capabilities\CapabilityManager;
use Perspikapps\KlickNative\Support\DeviceSession;

/**
 * Choose the unlock PIN right after pairing.
 */
class PinController
{
    public function show(CapabilityManager $capabilities): View|RedirectResponse
    {
        if ($capabilities->secureStore()->get('klick-native.pin_hash') !== null) {
            return redirect()->route('klick-native.home');
        }

        return view('klick-native::screens.pin');
    }

    public function store(Request $request, SetDevicePin $setPin, DeviceSession $session): RedirectResponse
    {
        $request->validate(['pin' => ['required', 'string', 'confirmed']]);

        $setPin->handle($request->string('pin'));
        $session->unlock();

        return redirect()->route('klick-native.home');
    }
}

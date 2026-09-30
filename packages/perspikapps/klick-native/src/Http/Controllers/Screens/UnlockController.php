<?php

namespace Perspikapps\KlickNative\Http\Controllers\Screens;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Perspikapps\KlickNative\Actions\CompleteBiometricUnlock;
use Perspikapps\KlickNative\Actions\StartBiometricUnlock;
use Perspikapps\KlickNative\Actions\UnlockWithPin;
use Perspikapps\KlickNative\Capabilities\CapabilityManager;
use Perspikapps\KlickNative\Client\DeviceCredentials;

/**
 * Unlock the app with biometrics (when available) or the PIN.
 */
class UnlockController
{
    public function show(CapabilityManager $capabilities, DeviceCredentials $credentials): View|RedirectResponse
    {
        if (! $credentials->exists()) {
            return redirect()->route('klick-native.enroll');
        }

        return view('klick-native::screens.unlock', [
            'biometrics' => $capabilities->biometrics()->isAvailable(),
        ]);
    }

    public function pin(Request $request, UnlockWithPin $unlock): RedirectResponse
    {
        $request->validate(['pin' => ['required', 'string', 'max:12']]);

        $unlock->handle($request->string('pin'));

        return redirect()->intended(route('klick-native.home'));
    }

    public function startBiometric(StartBiometricUnlock $start): JsonResponse
    {
        return response()->json(['id' => $start->handle()]);
    }

    public function biometricStatus(string $id, CompleteBiometricUnlock $complete): JsonResponse
    {
        $result = $complete->handle($id);

        return response()->json([
            'status' => match ($result) {
                true => 'unlocked',
                false => 'refused',
                null => 'waiting',
            },
            'redirect' => $result === true ? redirect()->intended(route('klick-native.home'))->getTargetUrl() : null,
        ]);
    }
}

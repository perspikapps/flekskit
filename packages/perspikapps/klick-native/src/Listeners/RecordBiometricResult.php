<?php

namespace Perspikapps\KlickNative\Listeners;

use Illuminate\Support\Facades\Cache;
use Native\Mobile\Events\Biometric\Completed;

/**
 * The biometric result reaches PHP through NativePHP's event bridge, outside
 * the WebView session: park it in the cache for CompleteBiometricUnlock.
 */
class RecordBiometricResult
{
    public function handle(Completed $event): void
    {
        if ($event->id !== null && str_starts_with($event->id, 'klick-native-unlock-')) {
            Cache::put("klick-native:biometric:{$event->id}", $event->success, 120);
        }
    }
}

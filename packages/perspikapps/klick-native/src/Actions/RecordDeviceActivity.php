<?php

namespace Perspikapps\KlickNative\Actions;

use Perspikapps\KlickNative\Models\NativeDevice;

/**
 * Keep last_seen / app version fresh, writing at most once a minute.
 */
class RecordDeviceActivity
{
    public function handle(NativeDevice $device, ?string $ip, ?string $appVersion = null): void
    {
        $stale = $device->last_seen_at === null || $device->last_seen_at->lt(now()->subMinute());
        $changed = $appVersion !== null && $appVersion !== $device->app_version;

        if (! $stale && ! $changed) {
            return;
        }

        $device->forceFill([
            'last_seen_at' => now(),
            'last_ip' => $ip,
            'app_version' => $appVersion ?? $device->app_version,
        ])->saveQuietly();
    }
}

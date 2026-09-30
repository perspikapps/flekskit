<?php

namespace Perspikapps\KlickNative\Actions;

use Illuminate\Support\Facades\Schema;
use Perspikapps\KlickNative\Capabilities\CapabilityManager;
use Perspikapps\KlickNative\Client\DeviceCredentials;
use Perspikapps\KlickNative\Models\KvEntry;
use Perspikapps\KlickNative\Models\OutboxItem;

/**
 * Forget everything that ties the phone to its account: credentials, PIN,
 * cached responses and unsent requests (an untrusted device must not
 * replay data after being revoked or signed out).
 */
class ClearDeviceCredentials
{
    public function __construct(
        protected DeviceCredentials $credentials,
        protected CapabilityManager $capabilities,
    ) {}

    public function handle(): void
    {
        $this->credentials->clear();
        $this->capabilities->secureStore()->forget('klick-native.pin_hash');
        $this->capabilities->secureStore()->forget('klick-native.pin_failures');

        foreach ([KvEntry::class, OutboxItem::class] as $model) {
            if (Schema::hasTable((new $model)->getTable())) {
                $model::query()->delete();
            }
        }

        if (app()->bound('session.store')) {
            session()->forget(['klick-native.unlocked', 'klick-native.last_activity']);
        }
    }
}

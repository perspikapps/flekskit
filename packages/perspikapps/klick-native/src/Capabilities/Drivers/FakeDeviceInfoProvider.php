<?php

namespace Perspikapps\KlickNative\Capabilities\Drivers;

use Perspikapps\KlickNative\Capabilities\Contracts\DeviceInfoProvider;
use Perspikapps\KlickNative\Enums\Platform;
use Perspikapps\KlickNative\Support\DeviceInfo;

class FakeDeviceInfoProvider implements DeviceInfoProvider
{
    public DeviceInfo $info;

    public function __construct()
    {
        $this->info = new DeviceInfo(
            uuid: '00000000-0000-4000-8000-000000000001',
            platform: Platform::Android,
            osVersion: '15',
            appVersion: '1.0.0',
            model: 'Pixel 7',
            name: 'Test phone',
            locale: 'en',
        );
    }

    public static function name(): string
    {
        return 'fake';
    }

    public static function isSupported(): bool
    {
        return true;
    }

    public function degradedReason(): ?string
    {
        return null;
    }

    public function info(): DeviceInfo
    {
        return $this->info;
    }
}

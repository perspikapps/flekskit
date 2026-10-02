<?php

namespace Perspikapps\KlickNative\Capabilities\Drivers;

use Native\Mobile\Device;
use Perspikapps\KlickNative\Capabilities\CapabilityManager;
use Perspikapps\KlickNative\Capabilities\Contracts\DeviceInfoProvider;
use Perspikapps\KlickNative\Enums\Platform;
use Perspikapps\KlickNative\Support\DeviceInfo;
use Perspikapps\KlickNative\Support\NativeRuntime;

class NativeDeviceInfoProvider implements DeviceInfoProvider
{
    use DeviceUuid;

    public function __construct(
        protected Device $device,
        protected CapabilityManager $capabilities,
    ) {}

    public static function name(): string
    {
        return 'native';
    }

    public static function isSupported(): bool
    {
        return class_exists(Device::class) && NativeRuntime::isRunning();
    }

    public function degradedReason(): ?string
    {
        return null;
    }

    public function info(): DeviceInfo
    {
        $info = json_decode((string) $this->device->getInfo(), true) ?: [];

        return new DeviceInfo(
            uuid: $this->installationUuid($this->capabilities->secureStore()),
            platform: Platform::tryFrom((string) ($info['platform'] ?? '')) ?? Platform::Android,
            osVersion: $info['osVersion'] ?? $info['os_version'] ?? null,
            appVersion: (string) config('nativephp.version', config('app.version', '1.0.0')),
            model: $info['model'] ?? null,
            name: $info['name'] ?? null,
            locale: app()->getLocale(),
        );
    }
}

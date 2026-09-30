<?php

namespace Perspikapps\KlickNative\Capabilities\Drivers;

use Perspikapps\KlickNative\Capabilities\CapabilityManager;
use Perspikapps\KlickNative\Capabilities\Contracts\DeviceInfoProvider;
use Perspikapps\KlickNative\Enums\Platform;
use Perspikapps\KlickNative\Support\DeviceInfo;

class BrowserDeviceInfoProvider implements DeviceInfoProvider
{
    use DeviceUuid;

    public function __construct(protected CapabilityManager $capabilities) {}

    public static function name(): string
    {
        return 'browser';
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
        $agent = request()?->userAgent();

        return new DeviceInfo(
            uuid: $this->installationUuid($this->capabilities->secureStore()),
            platform: Platform::Web,
            appVersion: (string) config('nativephp.version', '1.0.0'),
            model: $agent ? mb_substr($agent, 0, 120) : null,
            locale: app()->getLocale(),
        );
    }
}

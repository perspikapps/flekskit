<?php

namespace Perspikapps\KlickNative\Capabilities\Drivers;

use Native\Mobile\PushNotifications;
use Perspikapps\KlickNative\Capabilities\Contracts\PushTokenProvider;
use Perspikapps\KlickNative\Support\NativeRuntime;

class NativePushTokenProvider implements PushTokenProvider
{
    public function __construct(protected PushNotifications $push) {}

    public static function name(): string
    {
        return 'native';
    }

    public static function isSupported(): bool
    {
        return class_exists(PushNotifications::class) && NativeRuntime::isRunning();
    }

    public function degradedReason(): ?string
    {
        return null;
    }

    public function token(): ?string
    {
        return $this->push->getToken();
    }

    public function requestPermission(): void
    {
        $this->push->enroll()->enroll();
    }
}

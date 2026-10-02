<?php

namespace Perspikapps\KlickNative\Capabilities\Contracts;

interface PushTokenProvider extends CapabilityDriver
{
    /**
     * FCM (Android) / APNs (iOS) token, if the user granted notifications.
     */
    public function token(): ?string;

    /**
     * Ask for notification permission (result arrives asynchronously).
     */
    public function requestPermission(): void;
}

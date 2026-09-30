<?php

namespace Perspikapps\KlickNative\Capabilities\Contracts;

/**
 * Secret storage (Keychain / Android Keystore on device).
 */
interface SecureStore extends CapabilityDriver
{
    public function get(string $key): ?string;

    public function put(string $key, string $value): bool;

    public function forget(string $key): bool;
}

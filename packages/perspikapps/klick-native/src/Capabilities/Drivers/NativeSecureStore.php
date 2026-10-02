<?php

namespace Perspikapps\KlickNative\Capabilities\Drivers;

use Native\Mobile\SecureStorage;
use Perspikapps\KlickNative\Capabilities\Contracts\SecureStore;
use Perspikapps\KlickNative\Support\NativeRuntime;

/**
 * iOS Keychain / Android Keystore through NativePHP.
 */
class NativeSecureStore implements SecureStore
{
    public function __construct(protected SecureStorage $storage) {}

    public static function name(): string
    {
        return 'native';
    }

    public static function isSupported(): bool
    {
        return class_exists(SecureStorage::class) && NativeRuntime::isRunning();
    }

    public function degradedReason(): ?string
    {
        return null;
    }

    public function get(string $key): ?string
    {
        return $this->storage->get($key);
    }

    public function put(string $key, string $value): bool
    {
        return $this->storage->set($key, $value);
    }

    public function forget(string $key): bool
    {
        return $this->storage->delete($key);
    }
}

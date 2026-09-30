<?php

namespace Perspikapps\KlickNative\Capabilities\Drivers;

use Perspikapps\KlickNative\Capabilities\Contracts\SecureStore;
use PHPUnit\Framework\Assert;

/**
 * In-memory secure store for tests.
 */
class ArraySecureStore implements SecureStore
{
    /** @var array<string, string> */
    protected array $values = [];

    public static function name(): string
    {
        return 'array';
    }

    public static function isSupported(): bool
    {
        return true;
    }

    public function degradedReason(): ?string
    {
        return 'In-memory secure store.';
    }

    public function get(string $key): ?string
    {
        return $this->values[$key] ?? null;
    }

    public function put(string $key, string $value): bool
    {
        $this->values[$key] = $value;

        return true;
    }

    public function forget(string $key): bool
    {
        unset($this->values[$key]);

        return true;
    }

    public function assertHas(string $key): void
    {
        Assert::assertArrayHasKey($key, $this->values, "Secure store has no [{$key}].");
    }

    public function assertMissing(string $key): void
    {
        Assert::assertArrayNotHasKey($key, $this->values, "Secure store still has [{$key}].");
    }
}

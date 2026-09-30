<?php

namespace Perspikapps\KlickNative\Client;

use Carbon\CarbonImmutable;
use Perspikapps\KlickNative\Capabilities\CapabilityManager;
use Perspikapps\KlickNative\Capabilities\Contracts\SecureStore;

/**
 * The device's credentials, kept in the secure store (never in SQLite).
 */
class DeviceCredentials
{
    public const KEYS = [
        'access_token', 'access_expires_at', 'refresh_token', 'refresh_expires_at',
        'device_secret', 'team_id', 'abilities',
    ];

    public function __construct(protected CapabilityManager $capabilities) {}

    public function exists(): bool
    {
        return $this->accessToken() !== null && $this->secret() !== null;
    }

    public function accessToken(): ?string
    {
        return $this->get('access_token');
    }

    public function accessExpiresAt(): ?CarbonImmutable
    {
        $value = $this->get('access_expires_at');

        return $value ? CarbonImmutable::parse($value) : null;
    }

    public function refreshToken(): ?string
    {
        return $this->get('refresh_token');
    }

    public function secret(): ?string
    {
        return $this->get('device_secret');
    }

    public function teamId(): ?int
    {
        $value = $this->get('team_id');

        return $value === null ? null : (int) $value;
    }

    /**
     * @return list<string>
     */
    public function abilities(): array
    {
        return json_decode((string) $this->get('abilities'), true) ?: [];
    }

    public function deviceUuid(): string
    {
        return $this->capabilities->deviceInfo()->info()->uuid;
    }

    /**
     * Persist what the server issued (enrollment, login or refresh).
     *
     * @param  array<string, mixed>  $issued
     */
    public function store(array $issued): void
    {
        foreach (self::KEYS as $key) {
            if (! array_key_exists($key, $issued)) {
                continue;
            }

            $value = $issued[$key];
            $this->secureStore()->put("klick-native.{$key}", is_array($value) ? json_encode($value) : (string) $value);
        }
    }

    public function clear(): void
    {
        foreach (self::KEYS as $key) {
            $this->secureStore()->forget("klick-native.{$key}");
        }
    }

    protected function get(string $key): ?string
    {
        return $this->secureStore()->get("klick-native.{$key}");
    }

    protected function secureStore(): SecureStore
    {
        return $this->capabilities->secureStore();
    }
}

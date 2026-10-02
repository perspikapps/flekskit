<?php

namespace Perspikapps\KlickNative\Support;

use Carbon\CarbonInterface;
use Perspikapps\KlickNative\Models\NativeDevice;

/**
 * Credentials handed to a device (once) after enrollment, login or refresh.
 */
final readonly class IssuedDeviceCredentials
{
    /**
     * @param  list<string>  $abilities
     */
    public function __construct(
        public NativeDevice $device,
        public string $accessToken,
        public CarbonInterface $accessExpiresAt,
        public string $refreshToken,
        public CarbonInterface $refreshExpiresAt,
        public ?string $secret,
        public array $abilities,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'device_uuid' => $this->device->uuid,
            'access_token' => $this->accessToken,
            'access_expires_at' => $this->accessExpiresAt->toIso8601ZuluString(),
            'refresh_token' => $this->refreshToken,
            'refresh_expires_at' => $this->refreshExpiresAt->toIso8601ZuluString(),
            'device_secret' => $this->secret,
            'abilities' => $this->abilities,
            'team_id' => $this->device->team_id,
            'server_time' => now()->toIso8601ZuluString(),
        ], fn ($value) => $value !== null);
    }
}

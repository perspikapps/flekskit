<?php

namespace Perspikapps\KlickNative\Actions;

use Illuminate\Support\Str;
use Perspikapps\KlickNative\Models\NativeDevice;
use Perspikapps\KlickNative\Support\IssuedDeviceCredentials;

/**
 * Replace a device's access and refresh tokens. The previous refresh token
 * hash is kept so its reuse can be detected (see RotateDeviceTokens).
 */
class IssueDeviceTokens
{
    public function handle(NativeDevice $device, ?string $secret = null): IssuedDeviceCredentials
    {
        $abilities = $device->abilities ?? [];
        $accessExpiresAt = now()->addMinutes((int) config('klick-native.auth.access_ttl_minutes', 1440));
        $refreshExpiresAt = now()->addDays((int) config('klick-native.auth.refresh_ttl_days', 90));
        $refreshToken = Str::random(64);

        $device->tokens()->delete();
        $accessToken = $device->createToken('klick-native', $abilities, $accessExpiresAt);

        $device->forceFill([
            'previous_refresh_token_hash' => $device->refresh_token_hash,
            'refresh_token_hash' => hash('sha256', $refreshToken),
            'refresh_expires_at' => $refreshExpiresAt,
        ])->save();

        return new IssuedDeviceCredentials(
            device: $device,
            accessToken: $accessToken->plainTextToken,
            accessExpiresAt: $accessExpiresAt,
            refreshToken: $refreshToken,
            refreshExpiresAt: $refreshExpiresAt,
            secret: $secret,
            abilities: $abilities,
        );
    }
}

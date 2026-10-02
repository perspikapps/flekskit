<?php

namespace Perspikapps\KlickNative\Actions;

use Illuminate\Support\Facades\DB;
use Perspikapps\KlickNative\Enums\ErrorCode;
use Perspikapps\KlickNative\Enums\RevocationReason;
use Perspikapps\KlickNative\Http\DeviceApiException;
use Perspikapps\KlickNative\Models\NativeDevice;
use Perspikapps\KlickNative\Support\IssuedDeviceCredentials;

/**
 * Exchange a refresh token for new tokens. Refresh tokens are single use:
 * presenting the one that was just replaced means two parties hold it, so
 * the device is revoked (refresh token reuse detection).
 */
class RotateDeviceTokens
{
    public function __construct(
        protected IssueDeviceTokens $issueTokens,
        protected RevokeNativeDevice $revoke,
    ) {}

    public function handle(NativeDevice $device, string $refreshToken): IssuedDeviceCredentials
    {
        $hash = hash('sha256', $refreshToken);

        $result = DB::transaction(function () use ($device, $hash) {
            $device = NativeDevice::query()->whereKey($device->getKey())->lockForUpdate()->firstOrFail();

            if ($device->isRevoked()) {
                return DeviceApiException::make(ErrorCode::DeviceRevoked, 401, 'This device has been signed out.');
            }

            if ($device->previous_refresh_token_hash !== null && hash_equals($device->previous_refresh_token_hash, $hash)) {
                return $device;
            }

            if ($device->refresh_token_hash === null
                || ! hash_equals($device->refresh_token_hash, $hash)
                || $device->refresh_expires_at?->isPast()) {
                return DeviceApiException::make(ErrorCode::RefreshInvalid, 401, 'Please sign in again.');
            }

            return $this->issueTokens->handle($device);
        });

        // Outcomes are decided inside the transaction but acted on after it
        // commits, so a revocation can never be rolled back by the exception.
        if ($result instanceof NativeDevice) {
            $this->revoke->handle($result, RevocationReason::RefreshReuse);

            throw DeviceApiException::make(ErrorCode::RefreshReuseDetected, 401, 'This device has been signed out for security reasons.');
        }

        if ($result instanceof DeviceApiException) {
            throw $result;
        }

        return $result;
    }
}

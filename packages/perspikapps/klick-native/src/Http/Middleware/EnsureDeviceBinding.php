<?php

namespace Perspikapps\KlickNative\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Perspikapps\KlickNative\Actions\RecordDeviceActivity;
use Perspikapps\KlickNative\Enums\ErrorCode;
use Perspikapps\KlickNative\Http\DeviceApiException;
use Perspikapps\KlickNative\Models\NativeDevice;
use Symfony\Component\HttpFoundation\Response;

/**
 * The authenticated principal must be a non-revoked device whose uuid
 * matches the X-KN-Device header (a token only works from its device).
 */
class EnsureDeviceBinding
{
    public function __construct(protected RecordDeviceActivity $recordActivity) {}

    public function handle(Request $request, Closure $next): Response
    {
        $device = $request->user();

        if (! $device instanceof NativeDevice) {
            throw DeviceApiException::make(ErrorCode::DeviceMismatch, 401, 'A device token is required.');
        }

        if ($device->isRevoked()) {
            throw DeviceApiException::make(ErrorCode::DeviceRevoked, 401, 'This device has been signed out.', [
                'reason' => $device->revoked_reason?->value,
            ]);
        }

        if (! hash_equals($device->uuid, (string) $request->header('X-KN-Device'))) {
            throw DeviceApiException::make(ErrorCode::DeviceMismatch, 401, 'This token belongs to another device.');
        }

        $ip = $request->ip();
        $version = $request->header('X-KN-App-Version');
        defer(fn () => $this->recordActivity->handle($device, $ip, $version));

        return $next($request);
    }
}

<?php

namespace Perspikapps\KlickNative\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Perspikapps\KlickNative\Enums\ErrorCode;
use Perspikapps\KlickNative\Http\DeviceApiException;
use Perspikapps\KlickNative\Models\NativeDevice;
use Perspikapps\KlickNative\Support\RequestSignature;
use Symfony\Component\HttpFoundation\Response;

/**
 * Every write must be signed with the device secret (see RequestSignature),
 * within the clock tolerance and with a never-seen nonce. A stolen bearer
 * token alone therefore cannot write data.
 */
class VerifyDeviceSignature
{
    public function handle(Request $request, Closure $next): Response
    {
        $device = $this->device($request);
        $timestamp = (string) $request->header('X-KN-Timestamp');
        $nonce = (string) $request->header('X-KN-Nonce');
        $signature = (string) $request->header('X-KN-Signature');

        if ($device === null || $device->isRevoked() || ! ctype_digit($timestamp) || ! preg_match('/^[A-Za-z0-9_-]{16,64}$/', $nonce) || $signature === '') {
            throw DeviceApiException::make(ErrorCode::SignatureInvalid, 401, 'Request signature missing or invalid.');
        }

        $tolerance = (int) config('klick-native.auth.signature_tolerance_seconds', 300);

        if (abs(now()->getTimestamp() - (int) $timestamp) > $tolerance) {
            throw DeviceApiException::make(ErrorCode::ClockSkew, 401, 'The device clock is out of sync.', [
                'server_time' => now()->getTimestamp(),
            ]);
        }

        $canonical = RequestSignature::canonical(
            $request->method(),
            $request->getPathInfo(),
            (string) $request->getQueryString(),
            $timestamp,
            $nonce,
            $request->getContent(),
        );

        if (! RequestSignature::verify($device->secret, $canonical, $signature)) {
            throw DeviceApiException::make(ErrorCode::SignatureInvalid, 401, 'Request signature missing or invalid.');
        }

        $ttl = (int) config('klick-native.auth.nonce_ttl_seconds', 600);

        if (! Cache::add("klick-native:nonce:{$device->uuid}:{$nonce}", 1, $ttl)) {
            throw DeviceApiException::make(ErrorCode::Replayed, 409, 'This request was already received.');
        }

        return $next($request);
    }

    /**
     * The authenticated device, or (for token refresh) the one named by X-KN-Device.
     */
    protected function device(Request $request): ?NativeDevice
    {
        $user = $request->user();

        if ($user instanceof NativeDevice) {
            return $user;
        }

        $uuid = (string) $request->header('X-KN-Device');

        return $uuid === '' ? null : NativeDevice::query()->where('uuid', $uuid)->first();
    }
}

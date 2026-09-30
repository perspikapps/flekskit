<?php

namespace Perspikapps\KlickNative\Testing;

use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Perspikapps\KlickNative\Models\NativeDevice;
use Perspikapps\KlickNative\Support\IssuedDeviceCredentials;
use Perspikapps\KlickNative\Support\RequestSignature;

/**
 * Call the server API exactly like a paired phone: bearer token, device
 * binding header and request signature.
 */
trait SignsDeviceRequests
{
    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, string>  $headers
     */
    protected function deviceJson(string $method, string $uri, IssuedDeviceCredentials $credentials, array $payload = [], array $headers = [], bool $sign = true): TestResponse
    {
        $body = $payload === [] ? '' : json_encode($payload, JSON_UNESCAPED_SLASHES);

        return $this->call($method, $uri, [], [], [], $this->transformHeadersToServerVars([
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            ...$this->deviceHeaders($credentials->device, $credentials->accessToken, $sign ? (string) $credentials->secret : null, $method, $uri, $body),
            ...$headers,
        ]), $body);
    }

    /**
     * @return array<string, string>
     */
    protected function deviceHeaders(NativeDevice $device, ?string $token, ?string $secret, string $method, string $uri, string $body = ''): array
    {
        $headers = array_filter([
            'Authorization' => $token ? "Bearer {$token}" : null,
            'X-KN-Device' => $device->uuid,
            'X-KN-App-Version' => '9.9.9',
            'X-KN-Platform' => $device->platform->value,
        ]);

        if ($secret === null) {
            return $headers;
        }

        $url = parse_url($uri);
        $timestamp = now()->getTimestamp();
        $nonce = (string) Str::ulid();
        $canonical = RequestSignature::canonical($method, $url['path'] ?? '/', $url['query'] ?? '', $timestamp, $nonce, $body);

        return [
            ...$headers,
            'X-KN-Timestamp' => (string) $timestamp,
            'X-KN-Nonce' => $nonce,
            'X-KN-Signature' => RequestSignature::sign($secret, $canonical),
        ];
    }
}

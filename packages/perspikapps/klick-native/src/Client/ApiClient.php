<?php

namespace Perspikapps\KlickNative\Client;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Perspikapps\KlickNative\Actions\ClearDeviceCredentials;
use Perspikapps\KlickNative\Capabilities\CapabilityManager;
use Perspikapps\KlickNative\Client\Exceptions\ApiException;
use Perspikapps\KlickNative\Client\Exceptions\DeviceRevokedException;
use Perspikapps\KlickNative\Client\Exceptions\OfflineException;
use Perspikapps\KlickNative\Client\Exceptions\UpgradeRequiredException;
use Perspikapps\KlickNative\Models\KvEntry;
use Perspikapps\KlickNative\Support\RequestSignature;

/**
 * Device → server HTTP client of the mobile surface.
 *
 * - bearer token + X-KN-Device binding on every call;
 * - every write signed with the device secret (RequestSignature) and sent
 *   with an Idempotency-Key, so retries are safe;
 * - GETs cached in klick_native_kv with ETags and served stale when offline;
 * - one transparent token refresh on 401; revoked devices are wiped.
 *
 * It never retries on its own: the outbox owns retries.
 */
class ApiClient
{
    public function __construct(
        protected Factory $http,
        protected DeviceCredentials $credentials,
        protected CapabilityManager $capabilities,
    ) {}

    /**
     * GET with offline cache. $cacheKey defaults to the path + query.
     *
     * @param  array<string, scalar>  $query
     */
    public function get(string $path, array $query = [], ?string $cacheKey = null): ApiResponse
    {
        $cacheKey ??= 'api:'.$path.($query ? '?'.http_build_query($query) : '');
        $cached = KvEntry::query()->find($cacheKey);

        try {
            $response = $this->withAuthRetry(fn () => $this->request()
                ->withHeaders(array_filter(['If-None-Match' => $cached?->etag]))
                ->get($this->url($path), $query));
        } catch (OfflineException $e) {
            if ($cached !== null) {
                return new ApiResponse(200, $cached->value['v'] ?? [], fromCache: true, stale: true);
            }

            throw $e;
        }

        if ($response->status() === 304 && $cached !== null) {
            $cached->forceFill(['fetched_at' => now()])->save();

            return new ApiResponse(200, $cached->value['v'] ?? [], fromCache: true);
        }

        $this->throwUnlessSuccessful($response);
        $data = (array) $response->json();
        KvEntry::write($cacheKey, $data, $response->header('ETag') ?: null);

        return new ApiResponse($response->status(), $data);
    }

    /**
     * Signed write. Pass the same idempotency key when retrying.
     *
     * @param  array<string, mixed>  $payload
     */
    public function send(string $method, string $path, array $payload = [], ?string $idempotencyKey = null): ApiResponse
    {
        $idempotencyKey ??= (string) Str::ulid();
        $body = $payload === [] ? '' : json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);

        $response = $this->withAuthRetry(fn () => $this->signed($this->request(), $method, $path, $body)
            ->withHeaders(['Idempotency-Key' => $idempotencyKey])
            ->withBody($body, 'application/json')
            ->send($method, $this->url($path)));

        $this->throwUnlessSuccessful($response);

        return new ApiResponse(
            $response->status(),
            (array) $response->json(),
            replayed: $response->header('Idempotent-Replayed') === 'true',
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function post(string $path, array $payload = [], ?string $idempotencyKey = null): ApiResponse
    {
        return $this->send('POST', $path, $payload, $idempotencyKey);
    }

    /**
     * Unauthenticated call (enrollment, login): no token, no signature.
     *
     * @param  array<string, mixed>  $payload
     */
    public function public(string $method, string $path, array $payload = []): Response
    {
        try {
            return $this->baseRequest()->send($method, $this->url($path), ['json' => $payload]);
        } catch (ConnectionException $e) {
            throw new OfflineException($e->getMessage(), previous: $e);
        }
    }

    /**
     * Exchange the refresh token for new credentials (single flight).
     */
    public function refresh(): void
    {
        $lock = Cache::lock('klick-native:refresh', 15);

        $lock->block(10, function () {
            $refreshToken = (string) $this->credentials->refreshToken();
            $body = json_encode(['refresh_token' => $refreshToken], JSON_THROW_ON_ERROR);

            try {
                // Keyed on the token being spent: retrying after a lost response
                // replays the server's answer instead of tripping reuse detection.
                $response = $this->signed($this->baseRequest(), 'POST', '/native/devices/refresh', $body)
                    ->withHeaders(['Idempotency-Key' => hash('sha256', $refreshToken)])
                    ->withBody($body, 'application/json')
                    ->post($this->url('/native/devices/refresh'));
            } catch (ConnectionException $e) {
                throw new OfflineException($e->getMessage(), previous: $e);
            }

            if ($response->status() === 401 || $response->status() === 403) {
                $this->wipe();

                throw $this->exceptionFor($response, DeviceRevokedException::class);
            }

            $this->throwUnlessSuccessful($response);
            $this->credentials->store((array) $response->json());
        });
    }

    /**
     * @param  callable(): Response  $call
     */
    protected function withAuthRetry(callable $call): Response
    {
        try {
            $response = $call();

            if ($response->status() === 401 && $this->credentials->refreshToken() !== null) {
                $code = $response->json('error.code');

                if (in_array($code, ['device_revoked', 'device_mismatch'], true)) {
                    $this->wipe();

                    throw $this->exceptionFor($response, DeviceRevokedException::class);
                }

                $this->refresh();
                $response = $call();
            }
        } catch (ConnectionException $e) {
            throw new OfflineException($e->getMessage(), previous: $e);
        }

        $this->learnClockOffset($response);

        return $response;
    }

    protected function baseRequest(): PendingRequest
    {
        $info = $this->capabilities->deviceInfo()->info();

        $request = $this->http
            ->acceptJson()
            ->timeout((int) config('klick-native.api.timeout', 10))
            ->connectTimeout((int) config('klick-native.api.connect_timeout', 5))
            ->withUserAgent(sprintf('FleksKit/%s (%s %s; %s)', $info->appVersion, $info->platform->value, $info->osVersion, $info->model))
            ->withHeaders([
                'X-KN-Device' => $info->uuid,
                'X-KN-App-Version' => (string) $info->appVersion,
                'X-KN-Platform' => $info->platform->value,
                'Accept-Language' => app()->getLocale(),
            ]);

        $pins = (array) config('klick-native.api.pins', []);

        return $pins === [] ? $request : $request->withOptions(['curl' => [
            CURLOPT_PINNEDPUBLICKEY => implode(';', array_map(fn ($pin) => 'sha256//'.$pin, $pins)),
        ]]);
    }

    protected function request(): PendingRequest
    {
        return $this->baseRequest()->withToken((string) $this->credentials->accessToken());
    }

    protected function signed(PendingRequest $request, string $method, string $path, string $body): PendingRequest
    {
        $timestamp = now()->getTimestamp() + (int) KvEntry::read('klick-native.clock_offset');
        $nonce = (string) Str::ulid();
        $url = parse_url($this->url($path));

        $canonical = RequestSignature::canonical($method, $url['path'] ?? '/', $url['query'] ?? '', $timestamp, $nonce, $body);

        return $request->withHeaders([
            'X-KN-Timestamp' => (string) $timestamp,
            'X-KN-Nonce' => $nonce,
            'X-KN-Signature' => RequestSignature::sign((string) $this->credentials->secret(), $canonical),
        ]);
    }

    protected function url(string $path): string
    {
        $base = rtrim((string) config('klick-native.api.base_url', config('app.url')), '/');

        return $base.'/api/'.config('klick-native.api.version', 'v1').'/'.ltrim($path, '/');
    }

    /**
     * Remember the server/device clock difference so signatures stay valid.
     */
    protected function learnClockOffset(Response $response): void
    {
        $date = $response->header('Date');

        if ($date === '') {
            return;
        }

        $offset = Carbon::parse($date)->getTimestamp() - now()->getTimestamp();

        if (abs($offset) > 5) {
            KvEntry::write('klick-native.clock_offset', $offset);
        }
    }

    protected function throwUnlessSuccessful(Response $response): void
    {
        if ($response->successful()) {
            return;
        }

        throw match ($response->status()) {
            426 => $this->exceptionFor($response, UpgradeRequiredException::class),
            default => $this->exceptionFor($response, ApiException::class),
        };
    }

    /**
     * @param  class-string<ApiException>  $class
     */
    protected function exceptionFor(Response $response, string $class): ApiException
    {
        $retryAfter = $response->header('Retry-After');

        return new $class(
            status: $response->status(),
            errorCode: $response->json('error.code'),
            message: (string) ($response->json('error.message') ?? $response->json('message') ?? ''),
            body: (array) $response->json(),
            retryAfter: is_numeric($retryAfter) ? (int) $retryAfter : null,
        );
    }

    /**
     * Forget everything tied to a device the server no longer trusts.
     */
    protected function wipe(): void
    {
        app(ClearDeviceCredentials::class)->handle();
    }
}

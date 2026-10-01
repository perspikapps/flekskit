<?php

namespace Perspikapps\KlickNative\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Perspikapps\KlickNative\Enums\ErrorCode;
use Perspikapps\KlickNative\Http\DeviceApiException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Replays the first response for a given Idempotency-Key (per device,
 * 24 h by default, "kn.idempotent:300" for 5 minutes), so a retry after a
 * lost response never applies a write twice. A concurrent duplicate gets
 * 409 in_progress.
 */
class IdempotentRequest
{
    public const TTL_SECONDS = 86400;

    public function handle(Request $request, Closure $next, int|string|null $ttl = null): Response
    {
        $ttl = (int) ($ttl ?? self::TTL_SECONDS);
        $key = (string) $request->header('Idempotency-Key');

        if ($key === '') {
            return $next($request);
        }

        if (! preg_match('/^[A-Za-z0-9_-]{16,64}$/', $key)) {
            throw DeviceApiException::make(ErrorCode::ValidationFailed, 422, 'Invalid Idempotency-Key.');
        }

        $scope = $request->user()?->getAuthIdentifier() ?? $request->header('X-KN-Device') ?? $request->ip();
        $cacheKey = "klick-native:idempotency:{$scope}:{$key}";

        if ($stored = Cache::get($cacheKey)) {
            return $this->replay($stored);
        }

        $lock = Cache::lock("{$cacheKey}:lock", 30);

        if (! $lock->get()) {
            throw DeviceApiException::make(ErrorCode::InProgress, 409, 'The same request is still being processed.');
        }

        try {
            if ($stored = Cache::get($cacheKey)) {
                return $this->replay($stored);
            }

            $response = $next($request);

            if ($response->getStatusCode() < 500) {
                Cache::put($cacheKey, [
                    'status' => $response->getStatusCode(),
                    'content' => $response->getContent(),
                    'type' => $response->headers->get('Content-Type'),
                ], $ttl);
            }

            return $response;
        } finally {
            $lock->release();
        }
    }

    /**
     * @param  array{status: int, content: string|false, type: ?string}  $stored
     */
    protected function replay(array $stored): Response
    {
        return response((string) $stored['content'], $stored['status'], array_filter([
            'Content-Type' => $stored['type'],
            'Idempotent-Replayed' => 'true',
        ]));
    }
}

<?php

namespace Modules\Kontext\Actions\Gateway;

use Illuminate\Support\Facades\RateLimiter;
use Modules\Kontext\Exceptions\RateLimitExceededException;
use Modules\Kontext\Models\RequestLog;
use Modules\Kontext\Support\McpContext;

/**
 * Apply the per-minute rate limit of the server and the monthly quota of the API key.
 */
class EnforceRateLimit
{
    public function handle(McpContext $context): void
    {
        $limit = $context->server->rate_limit_per_minute ?? (int) config('kontext.rate_limit_per_minute');
        $key = 'kontext:'.$context->server->id.':'.$context->rateLimitKey();

        if ($limit > 0) {
            if (RateLimiter::tooManyAttempts($key, $limit)) {
                throw new RateLimitExceededException('Rate limit exceeded.', RateLimiter::availableIn($key));
            }

            RateLimiter::hit($key, 60);
        }

        $quota = $context->apiKey?->monthly_quota;

        if ($quota !== null) {
            $used = RequestLog::where('api_key_id', $context->apiKey->id)
                ->where('created_at', '>=', now()->startOfMonth())
                ->count();

            if ($used >= $quota) {
                throw new RateLimitExceededException('Monthly quota exhausted.', (int) now()->diffInSeconds(now()->endOfMonth()));
            }
        }
    }
}

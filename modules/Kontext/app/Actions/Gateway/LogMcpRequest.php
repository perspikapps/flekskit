<?php

namespace Modules\Kontext\Actions\Gateway;

use Modules\Kontext\Enums\RequestStatus;
use Modules\Kontext\Models\RequestLog;
use Modules\Kontext\Support\McpContext;

/**
 * Record one handled JSON-RPC message for metering and analytics.
 */
class LogMcpRequest
{
    public function handle(
        McpContext $context,
        string $method,
        ?string $target,
        RequestStatus $status,
        ?int $errorCode,
        int $durationMs,
    ): RequestLog {
        return RequestLog::create([
            'server_id' => $context->server->id,
            'api_key_id' => $context->apiKey?->id,
            'oauth_token_id' => $context->oauthToken?->id,
            'method' => substr($method, 0, 255),
            'target' => $target !== null ? substr($target, 0, 255) : null,
            'status' => $status,
            'error_code' => $errorCode,
            'duration_ms' => max(0, $durationMs),
            'ip' => $context->ip,
            'created_at' => now(),
        ]);
    }
}

<?php

namespace Modules\Kontext\Support;

use Modules\Kontext\Models\ApiKey;
use Modules\Kontext\Models\McpServer;
use Modules\Kontext\Models\OAuthToken;

/**
 * Who is calling which server: the resolved credential of an MCP request.
 */
final class McpContext
{
    public function __construct(
        public readonly McpServer $server,
        public readonly ?ApiKey $apiKey = null,
        public readonly ?OAuthToken $oauthToken = null,
        public readonly ?string $ip = null,
    ) {}

    /**
     * Stable identifier used for rate limiting.
     */
    public function rateLimitKey(): string
    {
        return match (true) {
            $this->apiKey !== null => 'key:'.$this->apiKey->id,
            $this->oauthToken !== null => 'user:'.$this->oauthToken->user_id,
            default => 'ip:'.($this->ip ?? 'unknown'),
        };
    }
}

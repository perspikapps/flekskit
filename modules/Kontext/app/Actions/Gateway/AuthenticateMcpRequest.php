<?php

namespace Modules\Kontext\Actions\Gateway;

use Modules\Kontext\Enums\AuthMode;
use Modules\Kontext\Exceptions\McpAuthenticationException;
use Modules\Kontext\Models\ApiKey;
use Modules\Kontext\Models\McpServer;
use Modules\Kontext\Models\OAuthToken;
use Modules\Kontext\Support\McpContext;

/**
 * Resolve the bearer credential of an MCP request against the server's auth mode.
 *
 * API keys (`kx_…`) and OAuth access tokens are both looked up by SHA-256
 * hash. OAuth tokens are audience-bound to a single server (RFC 8707).
 */
class AuthenticateMcpRequest
{
    public function handle(McpServer $server, ?string $bearer, ?string $ip = null): McpContext
    {
        if ($server->auth_mode === AuthMode::None) {
            return new McpContext($server, ip: $ip);
        }

        if (! $bearer) {
            throw $this->unauthenticated($server, 'Missing bearer token.');
        }

        $hash = hash('sha256', $bearer);

        if ($server->auth_mode->acceptsApiKey() && str_starts_with($bearer, ApiKey::PREFIX)) {
            $apiKey = ApiKey::where('token_hash', $hash)->first();

            if ($apiKey && $apiKey->isUsable() && $apiKey->canAccess($server)) {
                $this->touch($apiKey);

                return new McpContext($server, apiKey: $apiKey, ip: $ip);
            }
        }

        if ($server->auth_mode->acceptsOAuth()) {
            $token = OAuthToken::where('access_hash', $hash)->first();

            if ($token && $token->isAccessUsable() && $token->server_id === $server->id) {
                $this->touch($token);

                return new McpContext($server, oauthToken: $token, ip: $ip);
            }
        }

        throw $this->unauthenticated($server, 'Invalid, expired or revoked token.');
    }

    /**
     * Record usage at most once a minute to avoid a write per request.
     */
    protected function touch(ApiKey|OAuthToken $credential): void
    {
        if ($credential->last_used_at === null || $credential->last_used_at->lt(now()->subMinute())) {
            $credential->forceFill(['last_used_at' => now()])->saveQuietly();
        }
    }

    protected function unauthenticated(McpServer $server, string $message): McpAuthenticationException
    {
        $challenge = $server->auth_mode->acceptsOAuth()
            ? sprintf('Bearer resource_metadata="%s"', route('kontext.oauth.protected-resource', $server))
            : 'Bearer realm="kontext"';

        return new McpAuthenticationException($message, $challenge);
    }
}

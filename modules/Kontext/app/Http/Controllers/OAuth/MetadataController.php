<?php

namespace Modules\Kontext\Http\Controllers\OAuth;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Modules\Kontext\Models\McpServer;

/**
 * OAuth discovery documents used by MCP clients.
 */
class MetadataController extends Controller
{
    /**
     * RFC 9728 protected resource metadata for one MCP endpoint.
     */
    public function protectedResource(McpServer $server): JsonResponse
    {
        abort_unless($server->is_active && $server->auth_mode->acceptsOAuth(), 404);

        return response()->json([
            'resource' => $server->endpointUrl(),
            'authorization_servers' => [url('/')],
            'bearer_methods_supported' => ['header'],
            'resource_name' => $server->name,
        ], options: JSON_UNESCAPED_SLASHES);
    }

    /**
     * RFC 8414 authorization server metadata.
     */
    public function authorizationServer(): JsonResponse
    {
        return response()->json([
            'issuer' => url('/'),
            'authorization_endpoint' => route('kontext.oauth.authorize'),
            'token_endpoint' => route('kontext.oauth.token'),
            'registration_endpoint' => route('kontext.oauth.register'),
            'revocation_endpoint' => route('kontext.oauth.revoke'),
            'response_types_supported' => ['code'],
            'grant_types_supported' => ['authorization_code', 'refresh_token'],
            'code_challenge_methods_supported' => ['S256'],
            'token_endpoint_auth_methods_supported' => ['none', 'client_secret_post'],
            'scopes_supported' => ['mcp'],
        ], options: JSON_UNESCAPED_SLASHES);
    }
}

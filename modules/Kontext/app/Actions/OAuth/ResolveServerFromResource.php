<?php

namespace Modules\Kontext\Actions\OAuth;

use Modules\Kontext\Exceptions\OAuthException;
use Modules\Kontext\Models\McpServer;

/**
 * Map an RFC 8707 `resource` indicator (the MCP endpoint URL) to its server.
 */
class ResolveServerFromResource
{
    public function handle(?string $resource): McpServer
    {
        $path = $resource ? parse_url($resource, PHP_URL_PATH) : null;
        $prefix = rtrim((string) parse_url(url('/'), PHP_URL_PATH), '/').'/mcp/';

        if (! is_string($path) || ! str_starts_with($path, $prefix)) {
            throw new OAuthException('invalid_target', 'The resource parameter must be a Kontext MCP endpoint URL.');
        }

        $server = McpServer::where('slug', rtrim(substr($path, strlen($prefix)), '/'))->first();

        if (! $server || ! $server->is_active) {
            throw new OAuthException('invalid_target', 'Unknown MCP server.');
        }

        return $server;
    }
}

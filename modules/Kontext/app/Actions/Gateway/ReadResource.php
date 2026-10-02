<?php

namespace Modules\Kontext\Actions\Gateway;

use Modules\Kontext\Exceptions\JsonRpcException;
use Modules\Kontext\Models\McpServer;

/**
 * Handle `resources/read` for a built-in server.
 */
class ReadResource
{
    /**
     * @return array<string, mixed>
     */
    public function handle(McpServer $server, string $uri): array
    {
        $resource = $server->resources()->where('uri', $uri)->first();

        if (! $resource) {
            throw new JsonRpcException(JsonRpcException::RESOURCE_NOT_FOUND, 'Resource not found', ['uri' => $uri]);
        }

        return [
            'contents' => [[
                'uri' => $resource->uri,
                'mimeType' => $resource->mime_type,
                'text' => (string) $resource->content,
            ]],
        ];
    }
}

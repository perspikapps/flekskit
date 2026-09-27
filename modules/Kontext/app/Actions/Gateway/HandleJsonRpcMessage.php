<?php

namespace Modules\Kontext\Actions\Gateway;

use Modules\Kontext\Exceptions\JsonRpcException;
use Modules\Kontext\Models\McpServer;

/**
 * Answer one JSON-RPC message addressed to a built-in server.
 *
 * Returns the `result` member for requests and null for notifications;
 * protocol errors are thrown as JsonRpcException.
 */
class HandleJsonRpcMessage
{
    /**
     * @param  array<string, mixed>  $message
     * @return array<string, mixed>|null
     */
    public function handle(McpServer $server, array $message): ?array
    {
        if (($message['jsonrpc'] ?? null) !== '2.0' || ! is_string($message['method'] ?? null)) {
            throw new JsonRpcException(JsonRpcException::INVALID_REQUEST, 'Invalid JSON-RPC 2.0 message.');
        }

        $method = $message['method'];
        $params = is_array($message['params'] ?? null) ? $message['params'] : [];

        if (str_starts_with($method, 'notifications/')) {
            return null;
        }

        return match ($method) {
            'initialize' => $this->initialize($server, $params),
            'ping' => [],
            'tools/list' => [
                'tools' => $server->tools()->where('is_enabled', true)->orderBy('name')->get()
                    ->map->toMcp()->values()->all(),
            ],
            'tools/call' => (new CallTool)->handle(
                $server,
                (string) ($params['name'] ?? ''),
                is_array($params['arguments'] ?? null) ? $params['arguments'] : [],
            ),
            'resources/list' => [
                'resources' => $server->resources()->orderBy('name')->get()->map->toMcp()->values()->all(),
            ],
            'resources/templates/list' => ['resourceTemplates' => []],
            'resources/read' => (new ReadResource)->handle($server, (string) ($params['uri'] ?? '')),
            'prompts/list' => [
                'prompts' => $server->prompts()->orderBy('name')->get()->map->toMcp()->values()->all(),
            ],
            'prompts/get' => (new GetPrompt)->handle(
                $server,
                (string) ($params['name'] ?? ''),
                is_array($params['arguments'] ?? null) ? $params['arguments'] : [],
            ),
            default => throw new JsonRpcException(JsonRpcException::METHOD_NOT_FOUND, "Method not found: {$method}"),
        };
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    protected function initialize(McpServer $server, array $params): array
    {
        $supported = (array) config('kontext.protocol_versions');
        $requested = $params['protocolVersion'] ?? null;

        return array_filter([
            'protocolVersion' => in_array($requested, $supported, true) ? $requested : $supported[0],
            'capabilities' => [
                'tools' => ['listChanged' => false],
                'resources' => ['listChanged' => false, 'subscribe' => false],
                'prompts' => ['listChanged' => false],
            ],
            'serverInfo' => [
                'name' => $server->slug,
                'title' => $server->name,
                'version' => $server->version,
            ],
            'instructions' => $server->instructions,
        ], fn ($value) => $value !== null);
    }

    /**
     * The tool / resource / prompt a message targets, for request logs.
     *
     * @param  array<string, mixed>  $message
     */
    public static function targetOf(array $message): ?string
    {
        $params = is_array($message['params'] ?? null) ? $message['params'] : [];

        return match ($message['method'] ?? null) {
            'tools/call', 'prompts/get' => isset($params['name']) ? (string) $params['name'] : null,
            'resources/read' => isset($params['uri']) ? (string) $params['uri'] : null,
            default => null,
        };
    }
}

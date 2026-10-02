<?php

namespace Modules\Kontext\Actions\Gateway;

use Modules\Kontext\Enums\ToolHandler;
use Modules\Kontext\Exceptions\JsonRpcException;
use Modules\Kontext\Exceptions\ToolExecutionException;
use Modules\Kontext\Models\McpServer;

/**
 * Handle `tools/call` for a built-in server.
 */
class CallTool
{
    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    public function handle(McpServer $server, string $name, array $arguments = []): array
    {
        $tool = $server->tools()->where('name', $name)->where('is_enabled', true)->first();

        if (! $tool) {
            throw new JsonRpcException(JsonRpcException::INVALID_PARAMS, "Unknown tool: {$name}");
        }

        (new ValidateToolArguments)->handle($tool->input_schema, $arguments);

        $config = $tool->handler_config ?? [];

        try {
            return match ($tool->handler_type) {
                ToolHandler::Static => [
                    'content' => [[
                        'type' => 'text',
                        'text' => (new RenderTemplate)->handle((string) ($config['template'] ?? ''), $arguments),
                    ]],
                    'isError' => false,
                ],
                ToolHandler::Http => (new ExecuteHttpTool)->handle($config, $arguments),
                ToolHandler::Upstream => throw new JsonRpcException(JsonRpcException::INTERNAL_ERROR, 'Upstream tools are served by the container.'),
            };
        } catch (ToolExecutionException $e) {
            return [
                'content' => [['type' => 'text', 'text' => $e->getMessage()]],
                'isError' => true,
            ];
        }
    }
}

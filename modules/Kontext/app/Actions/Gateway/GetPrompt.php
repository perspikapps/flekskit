<?php

namespace Modules\Kontext\Actions\Gateway;

use Modules\Kontext\Exceptions\JsonRpcException;
use Modules\Kontext\Models\McpServer;

/**
 * Handle `prompts/get` for a built-in server: render the template as a single user message.
 */
class GetPrompt
{
    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    public function handle(McpServer $server, string $name, array $arguments = []): array
    {
        $prompt = $server->prompts()->where('name', $name)->first();

        if (! $prompt) {
            throw new JsonRpcException(JsonRpcException::INVALID_PARAMS, "Unknown prompt: {$name}");
        }

        foreach ($prompt->arguments ?? [] as $argument) {
            if (($argument['required'] ?? false) && ! array_key_exists($argument['name'], $arguments)) {
                throw new JsonRpcException(JsonRpcException::INVALID_PARAMS, "Missing required argument: {$argument['name']}");
            }
        }

        return array_filter([
            'description' => $prompt->description,
            'messages' => [[
                'role' => 'user',
                'content' => [
                    'type' => 'text',
                    'text' => (new RenderTemplate)->handle((string) $prompt->template, $arguments),
                ],
            ]],
        ], fn ($value) => $value !== null);
    }
}

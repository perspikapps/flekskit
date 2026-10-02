<?php

namespace Modules\Kontext\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Kontext\Enums\ToolHandler;
use Modules\Kontext\Models\McpServer;
use Modules\Kontext\Models\Tool;

/**
 * @extends Factory<Tool>
 */
class ToolFactory extends Factory
{
    protected $model = Tool::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'server_id' => McpServer::factory(),
            'name' => $this->faker->unique()->slug(2),
            'title' => null,
            'description' => $this->faker->sentence(),
            'input_schema' => [
                'type' => 'object',
                'properties' => ['name' => ['type' => 'string']],
                'required' => ['name'],
            ],
            'handler_type' => ToolHandler::Static,
            'handler_config' => ['template' => 'Hello {{name}}!'],
            'annotations' => null,
            'is_enabled' => true,
        ];
    }

    public function http(string $url = 'https://api.example.com/items/{{name}}', string $method = 'GET'): static
    {
        return $this->state([
            'handler_type' => ToolHandler::Http,
            'handler_config' => ['method' => $method, 'url' => $url, 'headers' => [], 'body' => null],
        ]);
    }
}

<?php

namespace Modules\Kontext\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Kontext\Models\McpResource;
use Modules\Kontext\Models\McpServer;

/**
 * @extends Factory<McpResource>
 */
class McpResourceFactory extends Factory
{
    protected $model = McpResource::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'server_id' => McpServer::factory(),
            'uri' => 'kontext://docs/'.$this->faker->unique()->slug(2),
            'name' => $this->faker->words(2, true),
            'description' => null,
            'mime_type' => 'text/markdown',
            'content' => '# '.$this->faker->sentence(),
            'is_upstream' => false,
        ];
    }
}

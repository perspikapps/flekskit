<?php

namespace Modules\Kontext\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Kontext\Models\McpServer;
use Modules\Kontext\Models\Prompt;

/**
 * @extends Factory<Prompt>
 */
class PromptFactory extends Factory
{
    protected $model = Prompt::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'server_id' => McpServer::factory(),
            'name' => $this->faker->unique()->slug(2),
            'description' => $this->faker->sentence(),
            'arguments' => [['name' => 'topic', 'description' => 'Topic', 'required' => true]],
            'template' => 'Write a short summary about {{topic}}.',
            'is_upstream' => false,
        ];
    }
}

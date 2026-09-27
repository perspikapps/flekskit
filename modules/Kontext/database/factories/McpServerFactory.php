<?php

namespace Modules\Kontext\Database\Factories;

use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Modules\Kontext\Enums\AuthMode;
use Modules\Kontext\Enums\Runtime;
use Modules\Kontext\Enums\Visibility;
use Modules\Kontext\Models\McpServer;

/**
 * @extends Factory<McpServer>
 */
class McpServerFactory extends Factory
{
    protected $model = McpServer::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'name' => $name = $this->faker->unique()->words(2, true),
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(5)),
            'description' => $this->faker->sentence(),
            'instructions' => null,
            'version' => '1.0.0',
            'visibility' => Visibility::Private,
            'auth_mode' => AuthMode::ApiKey,
            'runtime' => Runtime::Builtin,
            'rate_limit_per_minute' => null,
            'is_active' => true,
        ];
    }

    public function public(): static
    {
        return $this->state(['visibility' => Visibility::Public]);
    }

    public function open(): static
    {
        return $this->state(['auth_mode' => AuthMode::None]);
    }

    public function container(): static
    {
        return $this->state(['runtime' => Runtime::Container]);
    }
}

<?php

namespace Modules\Kontext\Database\Factories;

use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Kontext\Models\ApiKey;

/**
 * @extends Factory<ApiKey>
 */
class ApiKeyFactory extends Factory
{
    protected $model = ApiKey::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'server_id' => null,
            'user_id' => null,
            'name' => $this->faker->words(2, true),
            'prefix' => substr($token = ApiKey::generateToken(), 0, 10),
            'token_hash' => ApiKey::hashToken($token),
            'monthly_quota' => null,
        ];
    }

    public function withPlainToken(string $token): static
    {
        return $this->state([
            'prefix' => substr($token, 0, 10),
            'token_hash' => ApiKey::hashToken($token),
        ]);
    }
}

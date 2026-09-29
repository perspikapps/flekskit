<?php

namespace Perspikapps\LaravelFlyio\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Perspikapps\LaravelFlyio\Models\FlyAccount;

/**
 * @extends Factory<FlyAccount>
 */
class FlyAccountFactory extends Factory
{
    protected $model = FlyAccount::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'owner_type' => null,
            'owner_id' => null,
            'name' => $this->faker->unique()->words(2, true),
            'org_slug' => 'kontext-test',
            'api_token' => 'fly-test-token',
            'region' => 'cdg',
            'network' => null,
            'is_active' => true,
        ];
    }

    public function ownedBy(Model $owner): static
    {
        return $this->state(['owner_type' => $owner->getMorphClass(), 'owner_id' => $owner->getKey()]);
    }

    public function private(): static
    {
        return $this->state(['network' => 'flycast']);
    }
}

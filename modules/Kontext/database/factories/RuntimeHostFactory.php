<?php

namespace Modules\Kontext\Database\Factories;

use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Kontext\Enums\DriverType;
use Modules\Kontext\Models\RuntimeHost;
use Perspikapps\LaravelFlyio\Models\FlyAccount;

/**
 * @extends Factory<RuntimeHost>
 */
class RuntimeHostFactory extends Factory
{
    protected $model = RuntimeHost::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => $this->faker->unique()->domainWord(),
            'driver' => DriverType::Fake,
            'endpoint' => null,
            'credentials' => [],
            'region' => null,
            'network' => null,
            'public_host' => null,
            'max_containers' => 50,
            'is_builder' => true,
            'is_active' => true,
        ];
    }

    public function forTeam(int $teamId): static
    {
        return $this->state(['team_id' => $teamId]);
    }

    public function docker(string $endpoint = 'unix:///var/run/docker.sock'): static
    {
        return $this->state(['driver' => DriverType::Docker, 'endpoint' => $endpoint, 'network' => 'kontext']);
    }

    public function fly(string $org = 'kontext-test'): static
    {
        return $this->state([
            'driver' => DriverType::Fly,
            'endpoint' => 'https://api.machines.dev/v1',
            'credentials' => [],
            'region' => 'cdg',
            'is_builder' => false,
            // Without events: the Kontext observer would otherwise create a second host for it.
            'fly_account_id' => fn (array $attributes) => FlyAccount::withoutEvents(fn () => FlyAccount::factory()->create(array_filter([
                'org_slug' => $org,
                'network' => $attributes['network'] ?? null,
                'owner_type' => isset($attributes['team_id']) ? (new Team)->getMorphClass() : null,
                'owner_id' => $attributes['team_id'] ?? null,
            ])))->id,
        ]);
    }
}

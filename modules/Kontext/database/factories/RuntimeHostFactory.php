<?php

namespace Modules\Kontext\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Kontext\Enums\DriverType;
use Modules\Kontext\Models\RuntimeHost;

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
            'credentials' => ['api_token' => 'fly-test-token', 'org_slug' => $org],
            'region' => 'cdg',
            'is_builder' => false,
        ]);
    }
}

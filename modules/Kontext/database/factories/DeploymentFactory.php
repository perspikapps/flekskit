<?php

namespace Modules\Kontext\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Modules\Kontext\Enums\DeploymentStatus;
use Modules\Kontext\Enums\TriggeredBy;
use Modules\Kontext\Models\Deployment;
use Modules\Kontext\Models\McpServer;
use Modules\Kontext\Models\RuntimeHost;

/**
 * @extends Factory<Deployment>
 */
class DeploymentFactory extends Factory
{
    protected $model = Deployment::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'server_id' => McpServer::factory()->container(),
            'host_id' => RuntimeHost::factory(),
            'source_snapshot' => [],
            'image_ref' => 'ghcr.io/perspikapps/kontext-runtime-node:latest',
            'status' => DeploymentStatus::Pending,
            'upstream_token' => Str::random(40),
            'triggered_by' => TriggeredBy::User,
            'is_current' => false,
        ];
    }

    public function healthy(string $url = 'http://kontext-upstream.test/mcp'): static
    {
        return $this->state([
            'status' => DeploymentStatus::Healthy,
            'internal_url' => $url,
            'external_id' => 'ctr-'.Str::random(8),
            'is_current' => true,
            'started_at' => now(),
            'finished_at' => now(),
        ]);
    }
}

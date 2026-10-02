<?php

namespace Modules\Kontext\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Kontext\Enums\SourceType;
use Modules\Kontext\Enums\Transport;
use Modules\Kontext\Models\McpServer;
use Modules\Kontext\Models\ServerSource;

/**
 * @extends Factory<ServerSource>
 */
class ServerSourceFactory extends Factory
{
    protected $model = ServerSource::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'server_id' => McpServer::factory()->container(),
            'type' => SourceType::Npm,
            'package' => '@modelcontextprotocol/server-everything',
            'version' => 'latest',
            'args' => [],
            'transport' => Transport::Stdio,
            'size' => 'small',
        ];
    }

    public function pypi(string $package = 'mcp-server-time'): static
    {
        return $this->state(['type' => SourceType::PyPI, 'package' => $package]);
    }
}

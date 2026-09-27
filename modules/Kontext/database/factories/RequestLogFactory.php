<?php

namespace Modules\Kontext\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Kontext\Enums\RequestStatus;
use Modules\Kontext\Models\McpServer;
use Modules\Kontext\Models\RequestLog;

/**
 * @extends Factory<RequestLog>
 */
class RequestLogFactory extends Factory
{
    protected $model = RequestLog::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'server_id' => McpServer::factory(),
            'method' => 'tools/call',
            'target' => 'echo',
            'status' => RequestStatus::Success,
            'error_code' => null,
            'duration_ms' => $this->faker->numberBetween(5, 500),
            'ip' => '127.0.0.1',
            'created_at' => now(),
        ];
    }
}

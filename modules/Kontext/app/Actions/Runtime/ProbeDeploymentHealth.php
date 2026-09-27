<?php

namespace Modules\Kontext\Actions\Runtime;

use Illuminate\Support\Sleep;
use Modules\Kontext\Models\Deployment;
use Modules\Kontext\Support\UpstreamClient;
use Throwable;

/**
 * Check that a deployment answers an MCP `initialize` handshake, retrying
 * while the container boots. Returns the upstream's InitializeResult.
 *
 * @throws Throwable the last probe error when every attempt fails
 */
class ProbeDeploymentHealth
{
    /**
     * @return array<string, mixed>
     */
    public function handle(Deployment $deployment, ?int $attempts = null): array
    {
        $attempts ??= (int) config('kontext.runtime.health_check.attempts', 10);
        $sleepMs = (int) config('kontext.runtime.health_check.sleep_ms', 1500);
        $lastError = null;

        for ($attempt = 1; $attempt <= max(1, $attempts); $attempt++) {
            $client = new UpstreamClient((string) $deployment->internal_url, (string) $deployment->upstream_token);

            try {
                $result = $client->initialize();
                $client->close();

                return $result;
            } catch (Throwable $e) {
                $lastError = $e;

                if ($attempt < $attempts) {
                    Sleep::for($sleepMs)->milliseconds();
                }
            }
        }

        throw $lastError;
    }
}

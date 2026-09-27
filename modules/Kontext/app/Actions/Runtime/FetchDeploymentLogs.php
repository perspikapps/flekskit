<?php

namespace Modules\Kontext\Actions\Runtime;

use Modules\Kontext\Models\Deployment;
use Throwable;

/**
 * Tail the runtime logs of a deployment's container, with secrets redacted.
 */
class FetchDeploymentLogs
{
    public function handle(Deployment $deployment, int $tail = 200): string
    {
        if (! $deployment->host || ! $deployment->external_id) {
            return '';
        }

        try {
            $logs = (new ResolveContainerDriver)->handle($deployment->host)->logs($deployment, $tail);
        } catch (Throwable $e) {
            return 'Could not fetch logs: '.$e->getMessage();
        }

        $secrets = $deployment->server->envVars()->where('is_secret', true)->get()
            ->map(fn ($env) => (string) $env->value)
            ->push((string) $deployment->upstream_token)
            ->filter(fn (string $secret) => strlen($secret) >= 4);

        return str_replace($secrets->all(), '********', $logs);
    }
}

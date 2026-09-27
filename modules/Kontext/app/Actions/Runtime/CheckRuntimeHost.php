<?php

namespace Modules\Kontext\Actions\Runtime;

use Modules\Kontext\Models\RuntimeHost;
use Throwable;

/**
 * Ping a runtime host and record the outcome on it.
 */
class CheckRuntimeHost
{
    public function handle(RuntimeHost $host): bool
    {
        try {
            $reachable = (new ResolveContainerDriver)->handle($host)->ping();
            $error = $reachable ? null : 'Host did not answer the health check.';
        } catch (Throwable $e) {
            $reachable = false;
            $error = $e->getMessage();
        }

        $host->forceFill([
            'last_seen_at' => $reachable ? now() : $host->last_seen_at,
            'last_error' => $error,
        ])->save();

        return $reachable;
    }
}

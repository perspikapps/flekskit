<?php

namespace Modules\Kontext\Actions\Runtime;

use Modules\Kontext\Enums\DeploymentStatus;
use Modules\Kontext\Exceptions\DeploymentException;
use Modules\Kontext\Models\RuntimeHost;

/**
 * Delete a runtime host, refusing while containers still run on it (their
 * deployments would otherwise be orphaned and keep running unmanaged).
 */
class RemoveRuntimeHost
{
    public function handle(RuntimeHost $host): void
    {
        $active = $host->deployments()->whereIn('status', [
            DeploymentStatus::Pending,
            DeploymentStatus::Building,
            DeploymentStatus::Pushing,
            DeploymentStatus::Starting,
            DeploymentStatus::Healthy,
            DeploymentStatus::Unhealthy,
        ])->count();

        if ($active > 0) {
            throw new DeploymentException("{$host->name} still runs {$active} deployment(s). Stop or destroy them first.");
        }

        $host->delete();
    }
}

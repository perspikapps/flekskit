<?php

namespace Modules\Kontext\Actions\Runtime;

use Modules\Kontext\Enums\DeploymentStatus;
use Modules\Kontext\Exceptions\DeploymentException;
use Modules\Kontext\Models\RuntimeHost;
use Modules\Kontext\Models\ServerSource;

/**
 * Choose where a server's next deployment runs: its preferred host when set
 * and active, otherwise the least-loaded active host of the default driver
 * that still has capacity.
 */
class SelectRuntimeHost
{
    public function handle(ServerSource $source): RuntimeHost
    {
        $preferred = $source->preferredHost;

        if ($preferred && $preferred->is_active) {
            return $preferred;
        }

        $host = RuntimeHost::query()
            ->where('is_active', true)
            ->where('driver', config('kontext.runtime.default_driver'))
            ->withCount(['deployments as active_deployments_count' => fn ($query) => $query->whereIn('status', [
                DeploymentStatus::Starting,
                DeploymentStatus::Healthy,
                DeploymentStatus::Unhealthy,
            ])])
            ->get()
            ->filter(fn (RuntimeHost $host) => $host->active_deployments_count < $host->max_containers)
            ->sortBy('active_deployments_count')
            ->first();

        return $host ?? throw new DeploymentException('No runtime host with free capacity is available.');
    }
}

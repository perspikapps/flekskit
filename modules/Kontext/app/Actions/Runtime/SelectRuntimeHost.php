<?php

namespace Modules\Kontext\Actions\Runtime;

use Illuminate\Database\Eloquent\Builder;
use Modules\Kontext\Enums\DeploymentStatus;
use Modules\Kontext\Exceptions\DeploymentException;
use Modules\Kontext\Models\McpServer;
use Modules\Kontext\Models\RuntimeHost;

/**
 * Choose where a server's next deployment runs:
 *
 * 1. its preferred host, when active and available to the server's team;
 * 2. otherwise the team's own hosts (bring-your-own Fly.io account), least loaded first;
 * 3. otherwise platform hosts of the default driver, when
 *    `kontext.runtime.allow_platform_hosts` permits it.
 *
 * Hosts of other teams are never considered.
 */
class SelectRuntimeHost
{
    public function handle(McpServer $server): RuntimeHost
    {
        $preferred = $server->source?->preferredHost;

        if ($preferred && $preferred->is_active && $preferred->isAvailableTo($server->team_id)) {
            return $preferred;
        }

        $host = $this->leastLoaded(RuntimeHost::query()->where('team_id', $server->team_id));

        if (! $host && config('kontext.runtime.allow_platform_hosts', true)) {
            $host = $this->leastLoaded(RuntimeHost::query()
                ->whereNull('team_id')
                ->where('driver', config('kontext.runtime.default_driver')));
        }

        return $host ?? throw new DeploymentException(config('kontext.runtime.allow_platform_hosts', true)
            ? 'No runtime host with free capacity is available.'
            : 'Connect a Fly.io account (MCP Hosting → Fly.io accounts) to deploy container servers.');
    }

    /**
     * @param  Builder<RuntimeHost>  $query
     */
    protected function leastLoaded(Builder $query): ?RuntimeHost
    {
        return $query
            ->where('is_active', true)
            ->withCount(['deployments as active_deployments_count' => fn ($query) => $query->whereIn('status', [
                DeploymentStatus::Starting,
                DeploymentStatus::Healthy,
                DeploymentStatus::Unhealthy,
            ])])
            ->get()
            ->filter(fn (RuntimeHost $host) => $host->active_deployments_count < $host->max_containers)
            ->sortBy('active_deployments_count')
            ->first();
    }
}

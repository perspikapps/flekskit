<?php

namespace Modules\Kontext\Actions\Runtime;

use Modules\Kontext\Enums\DeploymentStatus;
use Modules\Kontext\Models\Deployment;
use Throwable;

/**
 * Compare current deployments with what the backends report and heal drift:
 * a container that stopped serving is restarted and re-probed, up to
 * `kontext.runtime.max_restarts` times, after which the deployment fails.
 */
class ReconcileDeployments
{
    /**
     * @return array{checked: int, restarted: int, failed: int}
     */
    public function handle(): array
    {
        $summary = ['checked' => 0, 'restarted' => 0, 'failed' => 0];

        Deployment::query()
            ->where('is_current', true)
            ->whereIn('status', [DeploymentStatus::Healthy, DeploymentStatus::Unhealthy])
            ->with(['host', 'server'])
            ->each(function (Deployment $deployment) use (&$summary) {
                $summary['checked']++;

                try {
                    $driver = (new ResolveContainerDriver)->handle($deployment->host);
                    $state = $driver->inspect($deployment);

                    if ($state->serviceable) {
                        if ($deployment->status === DeploymentStatus::Unhealthy) {
                            (new ProbeDeploymentHealth)->handle($deployment, 1);
                            $deployment->transitionTo(DeploymentStatus::Healthy);
                        }

                        return;
                    }

                    if ($deployment->restart_count >= (int) config('kontext.runtime.max_restarts', 3) || ! $state->exists) {
                        $deployment->transitionTo(DeploymentStatus::Failed, "Container {$state->status}; giving up after {$deployment->restart_count} restarts.");
                        $summary['failed']++;

                        return;
                    }

                    $deployment->increment('restart_count');
                    $driver->start($deployment);
                    $deployment->transitionTo(DeploymentStatus::Unhealthy, "Container was {$state->status}; restarted.");
                    $summary['restarted']++;
                } catch (Throwable $e) {
                    $deployment->transitionTo(DeploymentStatus::Unhealthy, $e->getMessage());
                }
            });

        return $summary;
    }
}

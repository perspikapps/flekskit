<?php

namespace Modules\Kontext\Actions\Runtime;

use Modules\Kontext\Enums\DeploymentStatus;
use Modules\Kontext\Exceptions\DeploymentException;
use Modules\Kontext\Models\Deployment;
use Throwable;

/**
 * Restart a stopped (or crashed) deployment's container and re-check its health.
 */
class StartDeployment
{
    public function handle(Deployment $deployment): Deployment
    {
        if (! in_array($deployment->status, [DeploymentStatus::Stopped, DeploymentStatus::Unhealthy], true)) {
            throw new DeploymentException("Cannot start a {$deployment->status->value} deployment.");
        }

        (new ResolveContainerDriver)->handle($deployment->host)->start($deployment);

        try {
            (new ProbeDeploymentHealth)->handle($deployment);
            $deployment->transitionTo(DeploymentStatus::Healthy);
        } catch (Throwable $e) {
            $deployment->transitionTo(DeploymentStatus::Unhealthy, $e->getMessage());
        }

        return $deployment;
    }
}

<?php

namespace Modules\Kontext\Actions\Runtime;

use Modules\Kontext\Enums\DeploymentStatus;
use Modules\Kontext\Models\Deployment;

/**
 * Stop a deployment's container; the gateway answers 503 until it is started again.
 */
class StopDeployment
{
    public function handle(Deployment $deployment): Deployment
    {
        (new ResolveContainerDriver)->handle($deployment->host)->stop($deployment);
        $deployment->transitionTo(DeploymentStatus::Stopped);

        return $deployment;
    }
}

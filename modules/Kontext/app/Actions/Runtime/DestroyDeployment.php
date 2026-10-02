<?php

namespace Modules\Kontext\Actions\Runtime;

use Modules\Kontext\Enums\DeploymentStatus;
use Modules\Kontext\Models\Deployment;

/**
 * Remove a deployment's container. The row is kept as history (and as a
 * rollback target, since its image reference survives).
 */
class DestroyDeployment
{
    public function handle(Deployment $deployment): Deployment
    {
        if ($deployment->host && $deployment->external_id) {
            (new ResolveContainerDriver)->handle($deployment->host)->destroy($deployment);
        }

        $deployment->forceFill(['is_current' => false])->save();
        $deployment->transitionTo(DeploymentStatus::Destroyed);

        return $deployment;
    }
}

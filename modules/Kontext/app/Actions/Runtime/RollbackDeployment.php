<?php

namespace Modules\Kontext\Actions\Runtime;

use Modules\Kontext\Enums\TriggeredBy;
use Modules\Kontext\Exceptions\DeploymentException;
use Modules\Kontext\Models\Deployment;

/**
 * Redeploy the image of an earlier deployment (no rebuild).
 */
class RollbackDeployment
{
    public function handle(Deployment $target, ?int $userId = null): Deployment
    {
        if (! $target->image_ref) {
            throw new DeploymentException('This deployment never produced an image.');
        }

        return (new CreateDeployment)->handle(
            $target->server,
            TriggeredBy::Rollback,
            $userId,
            $target->source_snapshot['ref'] ?? null,
            $target->image_ref,
        );
    }
}

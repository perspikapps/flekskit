<?php

namespace Modules\Kontext\Actions\Runtime;

use Modules\Kontext\Enums\DeploymentStatus;
use Modules\Kontext\Models\Deployment;
use Throwable;

/**
 * Build → start → health-check → promote → introspect a pending deployment.
 * Any failure marks the deployment failed and removes its container; the
 * previous current deployment keeps serving traffic.
 */
class RunDeploymentPipeline
{
    public function handle(Deployment $deployment): Deployment
    {
        if ($deployment->status !== DeploymentStatus::Pending) {
            return $deployment;
        }

        try {
            (new BuildDeploymentImage)->handle($deployment);
            (new StartDeploymentContainer)->handle($deployment);

            $initialize = (new ProbeDeploymentHealth)->handle($deployment);
            $deployment->appendLog('Health check passed ('.($initialize['serverInfo']['name'] ?? 'upstream').').');

            (new PromoteDeployment)->handle($deployment);
        } catch (Throwable $e) {
            $deployment->appendLog('Deployment failed: '.$e->getMessage(), [(string) $deployment->upstream_token]);
            $deployment->transitionTo(DeploymentStatus::Failed, $e->getMessage());

            try {
                (new ResolveContainerDriver)->handle($deployment->host)->destroy($deployment);
            } catch (Throwable $cleanup) {
                report($cleanup);
            }

            return $deployment;
        }

        try {
            $counts = (new IntrospectUpstream)->handle($deployment);
            $deployment->appendLog("Discovered {$counts['tools']} tools, {$counts['resources']} resources, {$counts['prompts']} prompts.");
        } catch (Throwable $e) {
            $deployment->appendLog('Introspection failed: '.$e->getMessage());
        }

        return $deployment;
    }
}

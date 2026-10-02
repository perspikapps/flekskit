<?php

namespace Modules\Kontext\Actions\Runtime;

use Modules\Kontext\Enums\DeploymentStatus;
use Modules\Kontext\Models\Deployment;
use Modules\Kontext\Runtime\Data\DeploymentSpec;

/**
 * Start the deployment's container with the server's environment, the
 * bridge command and the upstream token.
 */
class StartDeploymentContainer
{
    public function handle(Deployment $deployment): Deployment
    {
        $server = $deployment->server;
        $source = (array) $deployment->source_snapshot;
        $port = (int) ($source['container_port'] ?? 0) ?: (int) config('kontext.runtime.container_port', 8080);
        $size = (array) config('kontext.runtime.sizes.'.($source['size'] ?? 'small'), config('kontext.runtime.sizes.small'));
        $command = (new BuildRuntimeCommand)->handle($source);
        $driver = (new ResolveContainerDriver)->handle($deployment->host);

        $variables = $server->envVars()->get()->toBase();

        // Reserved KONTEXT_* / PORT values always win over team-defined ones.
        $env = $variables->where('is_secret', false)
            ->mapWithKeys(fn ($env) => [$env->key => (string) $env->value])
            ->merge(array_filter([
                'PORT' => (string) $port,
                'KONTEXT_PORT' => (string) $port,
                'KONTEXT_UPSTREAM_TOKEN' => (string) $deployment->upstream_token,
                'KONTEXT_COMMAND' => $command,
                'KONTEXT_SERVER' => $server->slug,
            ]))
            ->all();

        $secretEnv = $variables->where('is_secret', true)
            ->mapWithKeys(fn ($env) => [$env->key => (string) $env->value])
            ->except(array_keys($env))
            ->all();

        $deployment->transitionTo(DeploymentStatus::Starting);
        $deployment->appendLog("Starting {$deployment->image_ref} on {$deployment->host->name}");

        $container = $driver->deploy(new DeploymentSpec(
            deployment: $deployment,
            name: 'kontext-'.$server->slug.'-'.$deployment->id,
            image: (string) $deployment->image_ref,
            env: $env,
            port: $port,
            cpus: (float) ($size['cpus'] ?? 0.25),
            memoryMb: (int) ($size['memory_mb'] ?? 256),
            hardened: $command !== null,
            region: $source['region'] ?? null,
            registry: $driver->registryFor($deployment),
            secretEnv: $secretEnv,
            alwaysOn: (bool) ($source['always_on'] ?? false),
        ));

        $deployment->forceFill([
            'external_id' => $container->externalId,
            'internal_url' => $container->internalUrl,
            'fly_app' => $container->flyApp,
            'started_at' => now(),
        ])->save();

        return $deployment;
    }
}

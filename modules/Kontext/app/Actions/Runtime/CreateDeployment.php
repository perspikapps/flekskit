<?php

namespace Modules\Kontext\Actions\Runtime;

use Illuminate\Support\Str;
use Modules\Kontext\Enums\DeploymentStatus;
use Modules\Kontext\Enums\DriverType;
use Modules\Kontext\Enums\TriggeredBy;
use Modules\Kontext\Exceptions\DeploymentException;
use Modules\Kontext\Jobs\RunDeploymentJob;
use Modules\Kontext\Models\Deployment;
use Modules\Kontext\Models\McpServer;
use Modules\Kontext\Models\RuntimeHost;

/**
 * Start a new deployment of a container server: pick a host, snapshot the
 * source, mint the upstream token and queue the build / run pipeline.
 */
class CreateDeployment
{
    public function handle(
        McpServer $server,
        TriggeredBy $triggeredBy = TriggeredBy::User,
        ?int $userId = null,
        ?string $ref = null,
        ?string $imageRef = null,
    ): Deployment {
        $source = $server->source;

        if (! $server->isContainer() || ! $source) {
            throw new DeploymentException('Only container servers with a configured source can be deployed.');
        }

        if ($server->deployments()->whereIn('status', [
            DeploymentStatus::Pending, DeploymentStatus::Building, DeploymentStatus::Pushing, DeploymentStatus::Starting,
        ])->exists()) {
            throw new DeploymentException('A deployment is already in progress for this server.');
        }

        $host = (new SelectRuntimeHost)->handle($server);

        if (! $source->usesBridge() && ! $this->isPrivateNetwork($host)) {
            throw new DeploymentException(
                'Images serving HTTP themselves can only run on a private network (local Docker host or Fly with network=flycast). '
                .'Use the stdio transport so the Kontext bridge enforces authentication.'
            );
        }

        $snapshot = $source->only([
            'type', 'package', 'version', 'args', 'github_repository_id', 'ref', 'build_strategy',
            'dockerfile_path', 'command', 'transport', 'container_port', 'size', 'region', 'always_on',
        ]);
        $snapshot = array_map(fn ($value) => $value instanceof \BackedEnum ? $value->value : $value, $snapshot);

        if ($ref !== null) {
            $snapshot['ref'] = $ref;
        }

        $deployment = $server->deployments()->create([
            'host_id' => $host->id,
            'user_id' => $userId,
            'source_snapshot' => $snapshot,
            'image_ref' => $imageRef,
            'status' => DeploymentStatus::Pending,
            'upstream_token' => Str::random(48),
            'triggered_by' => $triggeredBy,
            'release_tag' => $triggeredBy === TriggeredBy::Release ? $ref : null,
        ]);

        RunDeploymentJob::dispatch($deployment->id);

        return $deployment->refresh();
    }

    protected function isPrivateNetwork(RuntimeHost $host): bool
    {
        return match ($host->driver) {
            DriverType::Docker => $host->public_host === null,
            DriverType::Fly => $host->network === 'flycast',
            DriverType::Fake => true,
        };
    }
}

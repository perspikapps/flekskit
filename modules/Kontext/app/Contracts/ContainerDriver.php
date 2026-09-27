<?php

namespace Modules\Kontext\Contracts;

use Modules\Kontext\Models\Deployment;
use Modules\Kontext\Runtime\Data\ContainerState;
use Modules\Kontext\Runtime\Data\DeployedContainer;
use Modules\Kontext\Runtime\Data\DeploymentSpec;
use Modules\Kontext\Runtime\Data\RegistryTarget;

/**
 * An orchestration backend able to run one MCP server container per deployment.
 */
interface ContainerDriver
{
    /**
     * Verify the backend is reachable with the host's credentials.
     */
    public function ping(): bool;

    /**
     * Where images built for this deployment must be pushed, or null when the
     * backend can run images from the builder's local image store.
     */
    public function registryFor(Deployment $deployment): ?RegistryTarget;

    /**
     * Create and start the container described by the spec.
     */
    public function deploy(DeploymentSpec $spec): DeployedContainer;

    public function start(Deployment $deployment): void;

    public function stop(Deployment $deployment): void;

    /**
     * Remove the container; must be idempotent.
     */
    public function destroy(Deployment $deployment): void;

    public function inspect(Deployment $deployment): ContainerState;

    public function logs(Deployment $deployment, int $tail = 200): string;
}

<?php

namespace Modules\Kontext\Runtime\Data;

use Modules\Kontext\Models\Deployment;

/**
 * Everything a driver needs to start a deployment's container.
 */
final class DeploymentSpec
{
    /**
     * @param  array<string, string>  $env
     */
    public function __construct(
        public readonly Deployment $deployment,
        public readonly string $name,
        public readonly string $image,
        public readonly array $env,
        public readonly int $port,
        public readonly float $cpus,
        public readonly int $memoryMb,
        public readonly bool $hardened,
        public readonly ?string $region = null,
        public readonly ?RegistryTarget $registry = null,
    ) {}
}

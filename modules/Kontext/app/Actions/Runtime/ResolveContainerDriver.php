<?php

namespace Modules\Kontext\Actions\Runtime;

use Modules\Kontext\Contracts\ContainerDriver;
use Modules\Kontext\Enums\DriverType;
use Modules\Kontext\Models\RuntimeHost;
use Modules\Kontext\Runtime\Docker\DockerClient;
use Modules\Kontext\Runtime\Docker\DockerDriver;
use Modules\Kontext\Runtime\Fake\FakeDriver;
use Modules\Kontext\Runtime\Fly\FlyClient;
use Modules\Kontext\Runtime\Fly\FlyMachinesDriver;

/**
 * Instantiate the container driver of a runtime host.
 */
class ResolveContainerDriver
{
    public function handle(RuntimeHost $host): ContainerDriver
    {
        return match ($host->driver) {
            DriverType::Docker => new DockerDriver($host, new DockerClient($host)),
            DriverType::Fly => new FlyMachinesDriver($host, new FlyClient($host)),
            DriverType::Fake => new FakeDriver,
        };
    }
}

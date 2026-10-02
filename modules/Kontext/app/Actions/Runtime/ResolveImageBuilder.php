<?php

namespace Modules\Kontext\Actions\Runtime;

use Modules\Kontext\Contracts\ImageBuilder;
use Modules\Kontext\Enums\DriverType;
use Modules\Kontext\Exceptions\DeploymentException;
use Modules\Kontext\Models\RuntimeHost;
use Modules\Kontext\Runtime\Docker\DockerClient;
use Modules\Kontext\Runtime\Docker\DockerImageBuilder;
use Modules\Kontext\Runtime\Fake\FakeImageBuilder;

/**
 * Pick the Docker builder host (an active runtime host flagged `is_builder`,
 * preferring the target host itself, never another team's host) and return
 * its image builder.
 */
class ResolveImageBuilder
{
    /**
     * @return array{0: RuntimeHost, 1: ImageBuilder}
     */
    public function handle(RuntimeHost $target): array
    {
        $host = $target->is_builder && $target->driver !== DriverType::Fly
            ? $target
            : RuntimeHost::where('is_active', true)
                ->where('is_builder', true)
                ->when($target->team_id !== null, fn ($query) => $query->availableTo($target->team_id), fn ($query) => $query->whereNull('team_id'))
                ->whereIn('driver', [DriverType::Docker, DriverType::Fake])
                ->orderByRaw('driver = ? desc', [$target->driver->value])
                ->first();

        if (! $host) {
            throw new DeploymentException('No active image builder host is configured.');
        }

        return [$host, match ($host->driver) {
            DriverType::Docker => new DockerImageBuilder(new DockerClient($host)),
            default => new FakeImageBuilder,
        }];
    }
}

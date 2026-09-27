<?php

namespace Modules\Kontext\Runtime\Fake;

use Illuminate\Support\Facades\Cache;
use Modules\Kontext\Contracts\ContainerDriver;
use Modules\Kontext\Models\Deployment;
use Modules\Kontext\Runtime\Data\ContainerState;
use Modules\Kontext\Runtime\Data\DeployedContainer;
use Modules\Kontext\Runtime\Data\DeploymentSpec;
use Modules\Kontext\Runtime\Data\RegistryTarget;

/**
 * In-memory driver for tests and local development without Docker.
 *
 * Container state lives in the cache so it survives across driver
 * instances; the upstream URL is a fake host to pair with Http::fake().
 */
class FakeDriver implements ContainerDriver
{
    public const UPSTREAM_URL = 'http://kontext-fake-upstream.test/mcp';

    /**
     * @var array<int, DeploymentSpec>
     */
    public static array $deployed = [];

    public function ping(): bool
    {
        return true;
    }

    public function registryFor(Deployment $deployment): ?RegistryTarget
    {
        return null;
    }

    public function deploy(DeploymentSpec $spec): DeployedContainer
    {
        static::$deployed[] = $spec;
        $id = 'fake-'.$spec->deployment->id;
        $this->setStatus($id, 'running');

        return new DeployedContainer($id, self::UPSTREAM_URL);
    }

    public function start(Deployment $deployment): void
    {
        $this->setStatus((string) $deployment->external_id, 'running');
    }

    public function stop(Deployment $deployment): void
    {
        $this->setStatus((string) $deployment->external_id, 'exited');
    }

    public function destroy(Deployment $deployment): void
    {
        Cache::forget($this->key((string) $deployment->external_id));
    }

    public function inspect(Deployment $deployment): ContainerState
    {
        $status = Cache::get($this->key((string) $deployment->external_id));

        return $status === null
            ? ContainerState::missing()
            : new ContainerState(true, $status === 'running', $status);
    }

    public function logs(Deployment $deployment, int $tail = 200): string
    {
        return "fake log for {$deployment->external_id}";
    }

    public function setStatus(string $externalId, string $status): void
    {
        Cache::forever($this->key($externalId), $status);
    }

    protected function key(string $externalId): string
    {
        return 'kontext:fake-container:'.$externalId;
    }
}

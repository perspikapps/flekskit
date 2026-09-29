<?php

namespace Modules\Kontext\Runtime\Docker;

use Modules\Kontext\Contracts\ContainerDriver;
use Modules\Kontext\Exceptions\DeploymentException;
use Modules\Kontext\Models\Deployment;
use Modules\Kontext\Models\RuntimeHost;
use Modules\Kontext\Runtime\Data\ContainerState;
use Modules\Kontext\Runtime\Data\DeployedContainer;
use Modules\Kontext\Runtime\Data\DeploymentSpec;
use Modules\Kontext\Runtime\Data\RegistryTarget;

/**
 * Runs MCP server containers on a Docker daemon.
 *
 * On a local daemon (no `public_host`) containers join the `kontext` bridge
 * network and are reached by container name, never publishing a port. On a
 * remote daemon the container port is published on a random host port of
 * `public_host`; only bridge-wrapped images (which enforce the upstream
 * token) may be deployed there.
 */
class DockerDriver implements ContainerDriver
{
    public function __construct(
        protected RuntimeHost $host,
        protected DockerClient $client,
    ) {}

    public function ping(): bool
    {
        return $this->client->ping();
    }

    public function registryFor(Deployment $deployment): ?RegistryTarget
    {
        $registry = config('kontext.runtime.registry');

        if (empty($registry['url'])) {
            return null;
        }

        return new RegistryTarget(
            rtrim($registry['url'], '/').'/kontext-'.$deployment->server->slug,
            $registry['username'] ?? null,
            $registry['password'] ?? null,
        );
    }

    public function deploy(DeploymentSpec $spec): DeployedContainer
    {
        $network = $this->host->network ?: config('kontext.runtime.docker_network', 'kontext');
        $this->client->ensureNetwork($network);

        try {
            $this->client->pullImage($spec->image, $spec->registry?->dockerAuthHeader());
        } catch (DeploymentException $e) {
            // Images built on this daemon without a registry only exist locally.
            if (! $this->client->imageExists($spec->image)) {
                throw $e;
            }
        }

        $portKey = "{$spec->port}/tcp";

        $hostConfig = [
            'NetworkMode' => $network,
            'Memory' => $spec->memoryMb * 1024 * 1024,
            'NanoCpus' => (int) round($spec->cpus * 1_000_000_000),
            'PidsLimit' => 256,
            'CapDrop' => ['ALL'],
            'SecurityOpt' => ['no-new-privileges'],
            'RestartPolicy' => ['Name' => 'on-failure', 'MaximumRetryCount' => (int) config('kontext.runtime.max_restarts', 3)],
        ];

        if ($spec->hardened) {
            $hostConfig['ReadonlyRootfs'] = true;
            $hostConfig['Tmpfs'] = [
                '/tmp' => 'rw,noexec,nosuid,size=256m',
                '/home/kontext' => 'rw,nosuid,size=1024m,uid=1000,gid=1000',
            ];
        }

        if ($this->host->public_host) {
            $hostConfig['PortBindings'] = [$portKey => [['HostIp' => '0.0.0.0', 'HostPort' => '']]];
        }

        $id = $this->client->createContainer($spec->name, [
            'Image' => $spec->image,
            'Env' => collect($spec->allEnv())->map(fn ($value, $key) => "{$key}={$value}")->values()->all(),
            'ExposedPorts' => [$portKey => new \stdClass],
            'Labels' => [
                'kontext.managed' => 'true',
                'kontext.server' => (string) $spec->deployment->server_id,
                'kontext.deployment' => (string) $spec->deployment->id,
            ],
            'HostConfig' => $hostConfig,
        ]);

        $this->client->startContainer($id);

        return new DeployedContainer($id, $this->internalUrl($id, $spec->name, $spec->port));
    }

    public function start(Deployment $deployment): void
    {
        $this->client->startContainer($this->containerId($deployment));
    }

    public function stop(Deployment $deployment): void
    {
        $this->client->stopContainer($this->containerId($deployment));
    }

    public function destroy(Deployment $deployment): void
    {
        if ($deployment->external_id) {
            $this->client->removeContainer($deployment->external_id);
        }
    }

    public function inspect(Deployment $deployment): ContainerState
    {
        $data = $deployment->external_id ? $this->client->inspectContainer($deployment->external_id) : null;

        if ($data === null) {
            return ContainerState::missing();
        }

        $state = $data['State'] ?? [];

        return new ContainerState(
            exists: true,
            serviceable: (bool) ($state['Running'] ?? false) || ($state['Restarting'] ?? false),
            status: (string) ($state['Status'] ?? 'unknown'),
            exitCode: isset($state['ExitCode']) ? (int) $state['ExitCode'] : null,
        );
    }

    public function logs(Deployment $deployment, int $tail = 200): string
    {
        return $deployment->external_id ? $this->client->logs($deployment->external_id, $tail) : '';
    }

    protected function internalUrl(string $id, string $name, int $port): string
    {
        if (! $this->host->public_host) {
            return "http://{$name}:{$port}/mcp";
        }

        $binding = $this->client->inspectContainer($id)['NetworkSettings']['Ports']["{$port}/tcp"][0]['HostPort'] ?? null;

        if (! $binding) {
            throw new DeploymentException('Docker did not publish the container port.');
        }

        return "http://{$this->host->public_host}:{$binding}/mcp";
    }

    protected function containerId(Deployment $deployment): string
    {
        return $deployment->external_id ?? throw new DeploymentException('Deployment has no container.');
    }
}

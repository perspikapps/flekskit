<?php

namespace Modules\Kontext\Runtime\Fly;

use Modules\Kontext\Contracts\ContainerDriver;
use Modules\Kontext\Exceptions\DeploymentException;
use Modules\Kontext\Models\Deployment;
use Modules\Kontext\Models\RuntimeHost;
use Modules\Kontext\Runtime\Data\ContainerState;
use Modules\Kontext\Runtime\Data\DeployedContainer;
use Modules\Kontext\Runtime\Data\DeploymentSpec;
use Modules\Kontext\Runtime\Data\RegistryTarget;
use Perspikapps\LaravelFlyio\Client\FlyClient;
use Perspikapps\LaravelFlyio\Support\FlyRegistry;
use Perspikapps\LaravelFlyio\Support\MachineConfig;

/**
 * Kontext's container driver for Fly.io Machines, on top of laravel-flyio.
 *
 * One Fly app per server (`kontext-{slug}`), one machine per deployment,
 * autostop / autostart for scale-to-zero (or always-on). Hosts on a Flycast
 * account keep apps on a private network reached at `http://{app}.flycast`;
 * otherwise apps are public at `https://{app}.fly.dev`.
 */
class FlyMachinesDriver implements ContainerDriver
{
    public function __construct(
        protected RuntimeHost $host,
        protected FlyClient $client,
    ) {}

    public static function appName(Deployment $deployment): string
    {
        return 'kontext-'.$deployment->server->slug;
    }

    public function ping(): bool
    {
        return $this->client->ping();
    }

    public function registryFor(Deployment $deployment): ?RegistryTarget
    {
        $registry = $this->registry(self::appName($deployment));

        return new RegistryTarget($registry->repository, $registry->username, $registry->password);
    }

    /**
     * The Fly registry repository of an app, creating the app when needed.
     */
    public function registry(string $app): FlyRegistry
    {
        $this->ensureApp($app);

        return FlyRegistry::forApp($this->client, $app);
    }

    public function deploy(DeploymentSpec $spec): DeployedContainer
    {
        $app = self::appName($spec->deployment);
        $this->ensureApp($app);
        $this->syncSecrets($app, $spec->secretEnv);

        $config = MachineConfig::make($spec->image)
            ->env($spec->env)
            ->guest((int) ceil($spec->cpus), $spec->memoryMb)
            // The bridge exposes an unauthenticated /healthz; images serving HTTP themselves may not.
            ->httpService($spec->port, private: $this->isPrivate(), alwaysOn: $spec->alwaysOn, healthCheckPath: $spec->hardened ? '/healthz' : null)
            ->restart('on-failure', (int) config('kontext.runtime.max_restarts', 3))
            ->metadata([
                'kontext_server' => (string) $spec->deployment->server_id,
                'kontext_deployment' => (string) $spec->deployment->id,
            ]);

        $machine = $this->client->createMachine($app, [
            'name' => "{$app}-{$spec->deployment->id}",
            'region' => $spec->region ?? $this->host->region,
            'config' => $config->toArray(),
        ]);

        $id = (string) ($machine['id'] ?? throw new DeploymentException('Fly did not return a machine id.'));
        $this->client->waitForState($app, $id);

        return new DeployedContainer($id, $this->baseUrl($app).'/mcp', $app);
    }

    /**
     * Make the app's secrets match the team's secret env vars. Secrets are
     * injected into machines at boot, so they never appear in machine config.
     *
     * @param  array<string, string>  $secrets
     */
    public function syncSecrets(string $app, array $secrets): void
    {
        $stale = array_values(array_filter(
            array_diff($this->client->listSecrets($app), array_keys($secrets)),
            fn (string $key) => ! str_starts_with($key, 'KONTEXT_'),
        ));

        $this->client->unsetSecrets($app, $stale);
        $this->client->setSecrets($app, $secrets);
    }

    /**
     * Header routing a request to one specific machine through the Fly proxy,
     * so a health probe hits the new machine rather than the one being replaced.
     *
     * @return array<string, string>
     */
    public static function targetMachineHeaders(Deployment $deployment): array
    {
        return $deployment->external_id ? ['fly-force-instance-id' => $deployment->external_id] : [];
    }

    public function start(Deployment $deployment): void
    {
        $this->client->startMachine($this->app($deployment), $this->machineId($deployment));
    }

    public function stop(Deployment $deployment): void
    {
        $this->client->stopMachine($this->app($deployment), $this->machineId($deployment));
    }

    public function destroy(Deployment $deployment): void
    {
        if ($deployment->external_id) {
            $this->client->destroyMachine($this->app($deployment), $deployment->external_id);
        }
    }

    public function inspect(Deployment $deployment): ContainerState
    {
        $machine = $deployment->external_id ? $this->client->getMachine($this->app($deployment), $deployment->external_id) : null;

        if ($machine === null) {
            return ContainerState::missing();
        }

        $state = (string) ($machine['state'] ?? 'unknown');

        return new ContainerState(
            exists: ! in_array($state, ['destroyed', 'destroying'], true),
            // Stopped / suspended machines are woken by the Fly proxy (autostart).
            serviceable: in_array($state, ['started', 'starting', 'stopped', 'stopping', 'suspended', 'replacing'], true),
            status: $state,
        );
    }

    public function logs(Deployment $deployment, int $tail = 200): string
    {
        if (! $deployment->external_id) {
            return '';
        }

        $lines = explode("\n", $this->client->logs($this->app($deployment), $deployment->external_id));

        return implode("\n", array_slice($lines, -$tail));
    }

    /**
     * Delete the whole Fly app of a server (all its machines and IPs).
     */
    public function destroyApp(string $app): void
    {
        $this->client->deleteApp($app);
    }

    public function client(): FlyClient
    {
        return $this->client;
    }

    protected function ensureApp(string $app): void
    {
        if ($this->client->appExists($app)) {
            return;
        }

        $this->client->createApp($app, $this->isPrivate() ? 'kontext' : null);
        $this->client->allocateIp($app, $this->isPrivate() ? 'private_v6' : 'shared_v4');
    }

    protected function isPrivate(): bool
    {
        return $this->host->network === 'flycast';
    }

    protected function baseUrl(string $app): string
    {
        return $this->isPrivate() ? "http://{$app}.flycast" : "https://{$app}.fly.dev";
    }

    protected function app(Deployment $deployment): string
    {
        return $deployment->fly_app ?: self::appName($deployment);
    }

    protected function machineId(Deployment $deployment): string
    {
        return $deployment->external_id ?? throw new DeploymentException('Deployment has no machine.');
    }
}

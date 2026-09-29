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

/**
 * Runs MCP servers as Fly Machines: one Fly app per server (`kontext-{slug}`),
 * one machine per deployment, with autostop / autostart for scale-to-zero.
 *
 * Hosts with `network = flycast` keep apps on a private network reached at
 * `http://{app}.flycast` (Kontext must run inside that Fly organisation or be
 * WireGuard-peered to it); otherwise apps are public at `https://{app}.fly.dev`.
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
        return $this->client->listApps()->successful();
    }

    public function registryFor(Deployment $deployment): ?RegistryTarget
    {
        $this->ensureApp(self::appName($deployment));

        return new RegistryTarget('registry.fly.io/'.self::appName($deployment), 'x', $this->client->token());
    }

    public function deploy(DeploymentSpec $spec): DeployedContainer
    {
        $app = self::appName($spec->deployment);
        $this->ensureApp($app);
        $this->syncSecrets($app, $spec->secretEnv);

        $concurrency = (array) config('kontext.runtime.fly.concurrency');

        $service = array_filter([
            'protocol' => 'tcp',
            'internal_port' => $spec->port,
            'autostop' => $spec->alwaysOn ? 'off' : 'stop',
            'autostart' => true,
            'min_machines_running' => $spec->alwaysOn ? 1 : 0,
            'concurrency' => [
                'type' => 'requests',
                'soft_limit' => (int) ($concurrency['soft_limit'] ?? 50),
                'hard_limit' => (int) ($concurrency['hard_limit'] ?? 100),
            ],
            'ports' => $this->isPrivate()
                ? [['port' => 80, 'handlers' => ['http']]]
                : [['port' => 443, 'handlers' => ['tls', 'http']], ['port' => 80, 'handlers' => ['http'], 'force_https' => true]],
            // The bridge exposes an unauthenticated /healthz; images serving HTTP themselves may not.
            'checks' => $spec->hardened ? [[
                'type' => 'http',
                'protocol' => 'http',
                'method' => 'get',
                'path' => '/healthz',
                'interval' => '15s',
                'timeout' => '5s',
                'grace_period' => '20s',
            ]] : null,
        ], fn ($value) => $value !== null);

        $machine = $this->client->createMachine($app, [
            'name' => "{$app}-{$spec->deployment->id}",
            'region' => $spec->region ?? $this->host->region,
            'config' => [
                'image' => $spec->image,
                'env' => $spec->env,
                'guest' => [
                    'cpu_kind' => 'shared',
                    'cpus' => max(1, (int) ceil($spec->cpus)),
                    'memory_mb' => max(256, $spec->memoryMb),
                ],
                'services' => [$service],
                'restart' => ['policy' => 'on-failure', 'max_retries' => (int) config('kontext.runtime.max_restarts', 3)],
                'metadata' => [
                    'kontext_server' => (string) $spec->deployment->server_id,
                    'kontext_deployment' => (string) $spec->deployment->id,
                ],
            ],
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

    protected function ensureApp(string $app): void
    {
        if (! $this->client->appExists($app)) {
            $this->client->createApp($app, $this->isPrivate());
        }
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

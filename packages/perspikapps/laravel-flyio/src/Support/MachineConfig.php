<?php

namespace Perspikapps\LaravelFlyio\Support;

/**
 * Fluent builder for the `config` object of a Fly Machine.
 *
 *     MachineConfig::make('registry.fly.io/app:1')
 *         ->env(['PORT' => '8080'])
 *         ->guest(cpus: 1, memoryMb: 512)
 *         ->httpService(8080, healthCheckPath: '/healthz')
 *         ->toArray();
 */
class MachineConfig
{
    /**
     * @var array<string, mixed>
     */
    protected array $config;

    public function __construct(string $image)
    {
        $this->config = ['image' => $image];
    }

    public static function make(string $image): static
    {
        return new static($image);
    }

    /**
     * @param  array<string, string>  $env
     */
    public function env(array $env): static
    {
        $this->config['env'] = $env;

        return $this;
    }

    public function guest(int $cpus = 1, int $memoryMb = 256, string $cpuKind = 'shared'): static
    {
        $this->config['guest'] = ['cpu_kind' => $cpuKind, 'cpus' => max(1, $cpus), 'memory_mb' => max(256, $memoryMb)];

        return $this;
    }

    /**
     * @param  array<string, mixed>  $guest  Raw guest block (cpu_kind, cpus, memory_mb)
     */
    public function rawGuest(array $guest): static
    {
        $this->config['guest'] = $guest;

        return $this;
    }

    /**
     * An HTTP service routed by the Fly proxy.
     *
     * @param  bool  $private  Plain HTTP on :80 (Flycast) instead of HTTPS on :443
     * @param  bool  $alwaysOn  Keep one machine running instead of scaling to zero
     * @param  string|null  $healthCheckPath  Unauthenticated HTTP health check path
     * @param  array<string, mixed>|null  $concurrency  Defaults to `flyio.defaults.concurrency`
     */
    public function httpService(
        int $internalPort,
        bool $private = false,
        bool $alwaysOn = false,
        ?string $healthCheckPath = null,
        ?array $concurrency = null,
    ): static {
        $service = [
            'protocol' => 'tcp',
            'internal_port' => $internalPort,
            'autostop' => $alwaysOn ? 'off' : 'stop',
            'autostart' => true,
            'min_machines_running' => $alwaysOn ? 1 : 0,
            'concurrency' => $concurrency ?? (array) config('flyio.defaults.concurrency', ['type' => 'requests', 'soft_limit' => 50, 'hard_limit' => 100]),
            'ports' => $private
                ? [['port' => 80, 'handlers' => ['http']]]
                : [['port' => 443, 'handlers' => ['tls', 'http']], ['port' => 80, 'handlers' => ['http'], 'force_https' => true]],
        ];

        if ($healthCheckPath !== null) {
            $service['checks'] = [[
                'type' => 'http',
                'protocol' => 'http',
                'method' => 'get',
                'path' => $healthCheckPath,
                'interval' => '15s',
                'timeout' => '5s',
                'grace_period' => '20s',
            ]];
        }

        $this->config['services'][] = $service;

        return $this;
    }

    public function restart(string $policy = 'on-failure', ?int $maxRetries = null): static
    {
        $this->config['restart'] = array_filter(['policy' => $policy, 'max_retries' => $maxRetries], fn ($value) => $value !== null);

        return $this;
    }

    /**
     * @param  array<string, string>  $metadata
     */
    public function metadata(array $metadata): static
    {
        $this->config['metadata'] = $metadata;

        return $this;
    }

    /**
     * Files written into the machine before it starts.
     *
     * @param  array<string, string>  $files  guest path => raw contents
     */
    public function files(array $files): static
    {
        $this->config['files'] = collect($files)
            ->map(fn (string $contents, string $path) => ['guest_path' => $path, 'raw_value' => base64_encode($contents)])
            ->values()
            ->all();

        return $this;
    }

    /**
     * @param  array<int, string>  $entrypoint
     * @param  array<int, string>  $cmd
     */
    public function init(array $entrypoint = [], array $cmd = []): static
    {
        $this->config['init'] = array_filter(['entrypoint' => $entrypoint, 'cmd' => $cmd]);

        return $this;
    }

    public function autoDestroy(bool $autoDestroy = true): static
    {
        $this->config['auto_destroy'] = $autoDestroy;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->config;
    }
}

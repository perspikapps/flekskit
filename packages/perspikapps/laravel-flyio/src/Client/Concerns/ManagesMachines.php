<?php

namespace Perspikapps\LaravelFlyio\Client\Concerns;

use Perspikapps\LaravelFlyio\Client\FlyClient;

/**
 * @mixin FlyClient
 */
trait ManagesMachines
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function listMachines(string $app): array
    {
        return (array) $this->expect($this->machines()->get("/apps/{$app}/machines"), 'list machines')->json();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getMachine(string $app, string $id): ?array
    {
        $response = $this->expect($this->machines()->get("/apps/{$app}/machines/{$id}"), 'get machine', [404]);

        return $response->status() === 404 ? null : $response->json();
    }

    /**
     * @param  array<string, mixed>  $body  `name`, `region` and `config` (see MachineConfig)
     * @return array<string, mixed>
     */
    public function createMachine(string $app, array $body): array
    {
        return (array) $this->expect($this->machines(60)->post("/apps/{$app}/machines", $body), 'create machine')->json();
    }

    public function startMachine(string $app, string $id): void
    {
        $this->expect($this->machines()->post("/apps/{$app}/machines/{$id}/start"), 'start machine');
    }

    public function stopMachine(string $app, string $id): void
    {
        $this->expect($this->machines()->post("/apps/{$app}/machines/{$id}/stop"), 'stop machine', [404]);
    }

    public function restartMachine(string $app, string $id): void
    {
        $this->expect($this->machines()->post("/apps/{$app}/machines/{$id}/restart"), 'restart machine');
    }

    public function destroyMachine(string $app, string $id): void
    {
        $this->expect($this->machines()->delete("/apps/{$app}/machines/{$id}", ['force' => 'true']), 'destroy machine', [404]);
    }

    /**
     * Block until the machine reaches a state; false on timeout (Fly caps a
     * single wait at 60 seconds).
     */
    public function waitForState(string $app, string $id, string $state = 'started', int $timeout = 60): bool
    {
        return $this->machines($timeout + 5)
            ->get("/apps/{$app}/machines/{$id}/wait", ['state' => $state, 'timeout' => min(60, $timeout)])
            ->successful();
    }

    /**
     * Exit code of the machine's last run, from its event log.
     */
    public function exitCode(string $app, string $id): ?int
    {
        foreach ((array) ($this->getMachine($app, $id)['events'] ?? []) as $event) {
            if (($event['type'] ?? null) === 'exit' && isset($event['request']['exit_event']['exit_code'])) {
                return (int) $event['request']['exit_event']['exit_code'];
            }
        }

        return null;
    }
}

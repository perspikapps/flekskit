<?php

namespace Modules\Kontext\Runtime\Fly;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Modules\Kontext\Exceptions\DeploymentException;
use Modules\Kontext\Models\RuntimeHost;

/**
 * Fly.io Machines REST API client (plus the GraphQL API for IP allocation).
 */
class FlyClient
{
    public const GRAPHQL_URL = 'https://api.fly.io/graphql';

    public const LOGS_URL = 'https://api.fly.io/api/v1';

    public function __construct(protected RuntimeHost $host) {}

    public function request(int $timeout = 30): PendingRequest
    {
        return Http::baseUrl(rtrim($this->host->endpoint ?: 'https://api.machines.dev/v1', '/'))
            ->withToken($this->token())
            ->acceptJson()
            ->timeout($timeout);
    }

    public function token(): string
    {
        return (string) ($this->host->credential('api_token') ?? throw new DeploymentException('Fly host has no API token.'));
    }

    public function org(): string
    {
        return (string) ($this->host->credential('org_slug') ?: 'personal');
    }

    public function listApps(): Response
    {
        return $this->request(10)->get('/apps', ['org_slug' => $this->org()]);
    }

    public function appExists(string $app): bool
    {
        return $this->request()->get("/apps/{$app}")->successful();
    }

    public function createApp(string $app, bool $private): void
    {
        $this->expect($this->request()->post('/apps', array_filter([
            'app_name' => $app,
            'org_slug' => $this->org(),
            'network' => $private ? 'kontext' : null,
        ])), 'create app');

        $this->allocateIp($app, $private ? 'private_v6' : 'shared_v4');
    }

    public function deleteApp(string $app): void
    {
        $response = $this->request()->delete("/apps/{$app}");

        if ($response->status() !== 404) {
            $this->expect($response, 'delete app');
        }
    }

    /**
     * Give the app an address so the Fly proxy routes to it: a shared IPv4
     * for public apps, a Flycast private IPv6 for private-network apps.
     */
    public function allocateIp(string $app, string $type): void
    {
        $response = Http::withToken($this->token())->timeout(30)->post(self::GRAPHQL_URL, [
            'query' => 'mutation($input: AllocateIPAddressInput!) { allocateIpAddress(input: $input) { ipAddress { address } } }',
            'variables' => ['input' => ['appId' => $app, 'type' => $type]],
        ]);

        if ($response->failed() || $response->json('errors')) {
            throw new DeploymentException('Fly IP allocation failed: '.($response->json('errors.0.message') ?? $response->status()));
        }
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    public function createMachine(string $app, array $body): array
    {
        return $this->expect($this->request(60)->post("/apps/{$app}/machines", $body), 'create machine')->json();
    }

    public function startMachine(string $app, string $id): void
    {
        $this->expect($this->request()->post("/apps/{$app}/machines/{$id}/start"), 'start machine');
    }

    public function stopMachine(string $app, string $id): void
    {
        $response = $this->request()->post("/apps/{$app}/machines/{$id}/stop");

        if ($response->status() !== 404) {
            $this->expect($response, 'stop machine');
        }
    }

    public function destroyMachine(string $app, string $id): void
    {
        $response = $this->request()->delete("/apps/{$app}/machines/{$id}", ['force' => 'true']);

        if ($response->status() !== 404) {
            $this->expect($response, 'destroy machine');
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getMachine(string $app, string $id): ?array
    {
        $response = $this->request()->get("/apps/{$app}/machines/{$id}");

        return $response->status() === 404 ? null : $this->expect($response, 'get machine')->json();
    }

    public function waitForState(string $app, string $id, string $state = 'started', int $timeout = 60): void
    {
        $this->request($timeout + 5)->get("/apps/{$app}/machines/{$id}/wait", ['state' => $state, 'timeout' => $timeout]);
    }

    public function logs(string $app, string $machineId): string
    {
        $response = Http::withToken($this->token())->acceptJson()->timeout(15)
            ->get(self::LOGS_URL."/apps/{$app}/logs", ['instance' => $machineId]);

        if ($response->failed()) {
            return '';
        }

        return collect($response->json('data') ?? [])
            ->map(fn (array $entry) => trim(($entry['attributes']['timestamp'] ?? '').' '.($entry['attributes']['message'] ?? '')))
            ->implode("\n");
    }

    protected function expect(Response $response, string $operation): Response
    {
        if ($response->failed()) {
            throw new DeploymentException(sprintf(
                'Fly %s failed (HTTP %d): %s',
                $operation,
                $response->status(),
                $response->json('error') ?? substr($response->body(), 0, 500),
            ));
        }

        return $response;
    }
}

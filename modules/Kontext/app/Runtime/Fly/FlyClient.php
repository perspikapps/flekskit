<?php

namespace Modules\Kontext\Runtime\Fly;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Modules\Kontext\Exceptions\DeploymentException;
use Modules\Kontext\Models\RuntimeHost;

/**
 * Fly.io API client: the Machines REST API, plus the GraphQL API for what
 * the Machines API does not cover (IP allocation, app secrets) and the logs API.
 *
 * Works with classic personal tokens (`Bearer …`) and with macaroon deploy /
 * org tokens, which already carry their `FlyV1 …` scheme.
 */
class FlyClient
{
    public const GRAPHQL_URL = 'https://api.fly.io/graphql';

    public const LOGS_URL = 'https://api.fly.io/api/v1';

    public function __construct(protected RuntimeHost $host) {}

    public function request(int $timeout = 30): PendingRequest
    {
        return $this->authorized(Http::baseUrl(rtrim($this->host->endpoint ?: 'https://api.machines.dev/v1', '/')))
            ->acceptJson()
            ->timeout($timeout);
    }

    public function token(): string
    {
        return trim((string) ($this->host->credential('api_token') ?? throw new DeploymentException('Fly host has no API token.')));
    }

    /**
     * Value of the Authorization header for the host's token.
     */
    public function authHeader(): string
    {
        $token = $this->token();

        return str_starts_with($token, 'FlyV1 ') ? $token : "Bearer {$token}";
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
        $this->graphql(
            'mutation($input: AllocateIPAddressInput!) { allocateIpAddress(input: $input) { ipAddress { address } } }',
            ['input' => ['appId' => $app, 'type' => $type]],
            'IP allocation',
        );
    }

    /**
     * Names of the app's secrets (values are never readable).
     *
     * @return array<int, string>
     */
    public function listSecrets(string $app): array
    {
        $data = $this->graphql('query($appName: String!) { app(name: $appName) { secrets { name } } }', ['appName' => $app], 'list secrets');

        return array_column((array) ($data['app']['secrets'] ?? []), 'name');
    }

    /**
     * @param  array<string, string>  $secrets
     */
    public function setSecrets(string $app, array $secrets): void
    {
        if ($secrets === []) {
            return;
        }

        $this->graphql(
            'mutation($input: SetSecretsInput!) { setSecrets(input: $input) { app { name } } }',
            ['input' => [
                'appId' => $app,
                'secrets' => collect($secrets)->map(fn ($value, $key) => ['key' => $key, 'value' => (string) $value])->values()->all(),
                'replaceAll' => false,
            ]],
            'set secrets',
        );
    }

    /**
     * @param  array<int, string>  $keys
     */
    public function unsetSecrets(string $app, array $keys): void
    {
        if ($keys === []) {
            return;
        }

        $this->graphql(
            'mutation($input: UnsetSecretsInput!) { unsetSecrets(input: $input) { app { name } } }',
            ['input' => ['appId' => $app, 'keys' => array_values($keys)]],
            'unset secrets',
        );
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

    /**
     * Block until the machine reaches a state; false on timeout (Fly caps a
     * single wait at 60 seconds).
     */
    public function waitForState(string $app, string $id, string $state = 'started', int $timeout = 60): bool
    {
        return $this->request($timeout + 5)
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

    public function logs(string $app, string $machineId): string
    {
        $response = $this->authorized(Http::acceptJson()->timeout(15))
            ->get(self::LOGS_URL."/apps/{$app}/logs", ['instance' => $machineId]);

        if ($response->failed()) {
            return '';
        }

        return collect($response->json('data') ?? [])
            ->map(fn (array $entry) => trim(($entry['attributes']['timestamp'] ?? '').' '.($entry['attributes']['message'] ?? '')))
            ->implode("\n");
    }

    /**
     * @param  array<string, mixed>  $variables
     * @return array<string, mixed>
     */
    protected function graphql(string $query, array $variables, string $operation): array
    {
        $response = $this->authorized(Http::timeout(30))->post(self::GRAPHQL_URL, [
            'query' => $query,
            'variables' => $variables,
        ]);

        if ($response->failed() || $response->json('errors')) {
            throw new DeploymentException("Fly {$operation} failed: ".($response->json('errors.0.message') ?? 'HTTP '.$response->status()));
        }

        return (array) $response->json('data');
    }

    protected function authorized(PendingRequest $request): PendingRequest
    {
        return $request->withHeaders(['Authorization' => $this->authHeader()]);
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

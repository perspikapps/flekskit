<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Modules\Kontext\Actions\Runtime\ResolveContainerDriver;
use Modules\Kontext\Models\Deployment;
use Modules\Kontext\Models\McpServer;
use Modules\Kontext\Models\RuntimeHost;
use Modules\Kontext\Runtime\Data\DeploymentSpec;
use Modules\Kontext\Runtime\Fly\FlyClient;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

/**
 * Fake the Fly GraphQL API: `secrets` lists existing app secret names.
 *
 * @param  array<int, string>  $secrets
 */
function fakeFlyGraphql(array $secrets = []): Closure
{
    return fn (Request $request) => Http::response(['data' => str_contains($request['query'], 'secrets { name }')
        ? ['app' => ['secrets' => array_map(fn ($name) => ['name' => $name], $secrets)]]
        : []]);
}

/**
 * GraphQL requests whose query contains the given operation.
 *
 * @return array<int, Request>
 */
function flyGraphqlCalls(string $operation): array
{
    return Http::recorded(fn (Request $request) => $request->url() === FlyClient::GRAPHQL_URL && str_contains($request['query'], $operation))
        ->map(fn ($pair) => $pair[0])
        ->values()
        ->all();
}

function flySpec(Deployment $deployment, array $overrides = []): DeploymentSpec
{
    return new DeploymentSpec(...array_merge([
        'deployment' => $deployment,
        'name' => 'kontext-x',
        'image' => 'registry.fly.io/kontext-weather:1',
        'env' => ['KONTEXT_UPSTREAM_TOKEN' => 'up-tok', 'LOG_LEVEL' => 'info'],
        'port' => 8080,
        'cpus' => 0.25,
        'memoryMb' => 256,
        'hardened' => true,
        'region' => 'ams',
    ], $overrides));
}

it('creates the app, allocates an IP and starts a scale-to-zero machine', function () {
    $host = RuntimeHost::factory()->fly()->create();
    $server = McpServer::factory()->container()->create(['slug' => 'weather']);
    $deployment = Deployment::factory()->create(['server_id' => $server->id, 'host_id' => $host->id]);

    Http::fake([
        'api.machines.dev/v1/apps/kontext-weather' => Http::response(['error' => 'not found'], 404),
        'api.machines.dev/v1/apps' => Http::response([], 201),
        FlyClient::GRAPHQL_URL => fakeFlyGraphql(),
        'api.machines.dev/v1/apps/kontext-weather/machines' => Http::response(['id' => 'm-123', 'state' => 'created']),
        'api.machines.dev/v1/apps/kontext-weather/machines/m-123/wait*' => Http::response(['ok' => true]),
    ]);

    $container = (new ResolveContainerDriver)->handle($host)->deploy(flySpec($deployment));

    expect($container->externalId)->toBe('m-123')
        ->and($container->flyApp)->toBe('kontext-weather')
        ->and($container->internalUrl)->toBe('https://kontext-weather.fly.dev/mcp');

    Http::assertSent(fn (Request $request) => $request->url() === 'https://api.machines.dev/v1/apps'
        && $request['app_name'] === 'kontext-weather'
        && $request['org_slug'] === 'kontext-test'
        && $request->hasHeader('Authorization', 'Bearer fly-test-token'));

    expect(flyGraphqlCalls('allocateIpAddress')[0]['variables']['input'])->toBe(['appId' => 'kontext-weather', 'type' => 'shared_v4']);

    Http::assertSent(function (Request $request) {
        if ($request->url() !== 'https://api.machines.dev/v1/apps/kontext-weather/machines') {
            return false;
        }

        $config = $request['config'];
        $service = $config['services'][0];

        return $request['region'] === 'ams'
            && $config['image'] === 'registry.fly.io/kontext-weather:1'
            && $config['env'] === ['KONTEXT_UPSTREAM_TOKEN' => 'up-tok', 'LOG_LEVEL' => 'info']
            && $config['guest'] === ['cpu_kind' => 'shared', 'cpus' => 1, 'memory_mb' => 256]
            && $service['internal_port'] === 8080
            && $service['autostop'] === 'stop'
            && $service['autostart'] === true
            && $service['min_machines_running'] === 0
            && $service['concurrency'] === ['type' => 'requests', 'soft_limit' => 50, 'hard_limit' => 100]
            && $service['checks'][0]['path'] === '/healthz';
    });
});

it('keeps apps private on flycast hosts', function () {
    $host = RuntimeHost::factory()->fly()->create(['network' => 'flycast']);
    $deployment = Deployment::factory()->create(['host_id' => $host->id]);
    $app = 'kontext-'.$deployment->server->slug;

    Http::fake([
        "api.machines.dev/v1/apps/{$app}" => Http::response([], 404),
        'api.machines.dev/v1/apps' => Http::response([], 201),
        FlyClient::GRAPHQL_URL => fakeFlyGraphql(),
        "api.machines.dev/v1/apps/{$app}/machines" => Http::response(['id' => 'm-1']),
        "api.machines.dev/v1/apps/{$app}/machines/m-1/wait*" => Http::response([]),
    ]);

    $container = (new ResolveContainerDriver)->handle($host)->deploy(flySpec($deployment));

    expect($container->internalUrl)->toBe("http://{$app}.flycast/mcp")
        ->and(flyGraphqlCalls('allocateIpAddress')[0]['variables']['input']['type'])->toBe('private_v6');
    Http::assertSent(fn (Request $request) => $request->url() === 'https://api.machines.dev/v1/apps' && $request['network'] === 'kontext');
});

it('stores team secrets as Fly app secrets, never in the machine config', function () {
    $host = RuntimeHost::factory()->fly()->create();
    $deployment = Deployment::factory()->create(['host_id' => $host->id]);
    $app = 'kontext-'.$deployment->server->slug;

    Http::fake([
        "api.machines.dev/v1/apps/{$app}" => Http::response(['name' => $app]),
        FlyClient::GRAPHQL_URL => fakeFlyGraphql(['OLD_KEY', 'API_TOKEN', 'KONTEXT_INTERNAL']),
        "api.machines.dev/v1/apps/{$app}/machines" => Http::response(['id' => 'm-1']),
        "api.machines.dev/v1/apps/{$app}/machines/m-1/wait*" => Http::response([]),
    ]);

    (new ResolveContainerDriver)->handle($host)->deploy(flySpec($deployment, ['secretEnv' => ['API_TOKEN' => 'shh']]));

    expect(flyGraphqlCalls('{ setSecrets(')[0]['variables']['input'])->toBe([
        'appId' => $app,
        'secrets' => [['key' => 'API_TOKEN', 'value' => 'shh']],
        'replaceAll' => false,
    ])->and(flyGraphqlCalls('unsetSecrets')[0]['variables']['input']['keys'])->toBe(['OLD_KEY']);

    Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/machines')
        && ! str_contains(json_encode($request['config']), 'shh'));
    Http::assertNotSent(fn (Request $request) => $request->url() === 'https://api.machines.dev/v1/apps');
});

it('keeps always-on servers warm and skips health checks for non-bridge images', function () {
    $host = RuntimeHost::factory()->fly()->create();
    $deployment = Deployment::factory()->create(['host_id' => $host->id]);
    $app = 'kontext-'.$deployment->server->slug;

    Http::fake([
        "api.machines.dev/v1/apps/{$app}" => Http::response(['name' => $app]),
        FlyClient::GRAPHQL_URL => fakeFlyGraphql(),
        "api.machines.dev/v1/apps/{$app}/machines" => Http::response(['id' => 'm-1']),
        "api.machines.dev/v1/apps/{$app}/machines/m-1/wait*" => Http::response([]),
    ]);

    (new ResolveContainerDriver)->handle($host)->deploy(flySpec($deployment, ['alwaysOn' => true, 'hardened' => false]));

    Http::assertSent(function (Request $request) {
        if (! str_ends_with($request->url(), '/machines')) {
            return false;
        }

        $service = $request['config']['services'][0];

        return $service['autostop'] === 'off' && $service['min_machines_running'] === 1 && ! isset($service['checks']);
    });
});

it('sends macaroon tokens with their own FlyV1 scheme', function () {
    $host = RuntimeHost::factory()->fly()->create(['credentials' => ['api_token' => 'FlyV1 fm2_abc,fm2_def', 'org_slug' => 'acme']]);
    Http::fake(['api.machines.dev/*' => Http::response([]), FlyClient::GRAPHQL_URL => fakeFlyGraphql()]);

    $client = new FlyClient($host);
    $client->listApps();
    $client->listSecrets('kontext-x');

    Http::assertSent(fn (Request $request) => str_contains($request->url(), 'api.machines.dev')
        && $request->header('Authorization') === ['FlyV1 fm2_abc,fm2_def']);
    Http::assertSent(fn (Request $request) => $request->url() === FlyClient::GRAPHQL_URL
        && $request->header('Authorization') === ['FlyV1 fm2_abc,fm2_def']);
});

it('treats autostopped machines as serviceable and destroyed ones as missing', function () {
    $host = RuntimeHost::factory()->fly()->create();
    $stopped = Deployment::factory()->create(['host_id' => $host->id, 'fly_app' => 'kontext-a', 'external_id' => 'm-stopped']);
    $destroyed = Deployment::factory()->create(['host_id' => $host->id, 'fly_app' => 'kontext-a', 'external_id' => 'm-gone']);

    Http::fake([
        'api.machines.dev/v1/apps/kontext-a/machines/m-stopped' => Http::response(['state' => 'stopped']),
        'api.machines.dev/v1/apps/kontext-a/machines/m-gone' => Http::response(['state' => 'destroyed']),
    ]);

    $driver = (new ResolveContainerDriver)->handle($host);

    expect($driver->inspect($stopped)->serviceable)->toBeTrue()
        ->and($driver->inspect($destroyed)->exists)->toBeFalse();
});

it('pushes built images to the Fly registry of the app', function () {
    $host = RuntimeHost::factory()->fly()->create();
    $deployment = Deployment::factory()->create(['host_id' => $host->id]);
    Http::fake(['api.machines.dev/*' => Http::response([], 200)]);

    $registry = (new ResolveContainerDriver)->handle($host)->registryFor($deployment);

    expect($registry->repository)->toBe('registry.fly.io/kontext-'.$deployment->server->slug)
        ->and($registry->username)->toBe('x')
        ->and($registry->password)->toBe('fly-test-token');
});

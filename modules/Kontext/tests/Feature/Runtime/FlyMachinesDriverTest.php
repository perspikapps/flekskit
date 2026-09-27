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

it('creates the app, allocates an IP and starts a scale-to-zero machine', function () {
    $host = RuntimeHost::factory()->fly()->create();
    $server = McpServer::factory()->container()->create(['slug' => 'weather']);
    $deployment = Deployment::factory()->create(['server_id' => $server->id, 'host_id' => $host->id]);

    Http::fake([
        'api.machines.dev/v1/apps/kontext-weather' => Http::response(['error' => 'not found'], 404),
        'api.machines.dev/v1/apps' => Http::response([], 201),
        FlyClient::GRAPHQL_URL => Http::response(['data' => ['allocateIpAddress' => ['ipAddress' => ['address' => '1.2.3.4']]]]),
        'api.machines.dev/v1/apps/kontext-weather/machines' => Http::response(['id' => 'm-123', 'state' => 'created']),
        'api.machines.dev/v1/apps/kontext-weather/machines/m-123/wait*' => Http::response(['ok' => true]),
    ]);

    $container = (new ResolveContainerDriver)->handle($host)->deploy(
        new DeploymentSpec($deployment, 'kontext-weather-1', 'registry.fly.io/kontext-weather:1', ['A' => 'b'], 8080, 0.25, 256, true, 'ams')
    );

    expect($container->externalId)->toBe('m-123')
        ->and($container->flyApp)->toBe('kontext-weather')
        ->and($container->internalUrl)->toBe('https://kontext-weather.fly.dev/mcp');

    Http::assertSent(fn (Request $request) => $request->url() === 'https://api.machines.dev/v1/apps'
        && $request['app_name'] === 'kontext-weather'
        && $request['org_slug'] === 'kontext-test'
        && $request->hasHeader('Authorization', 'Bearer fly-test-token'));

    Http::assertSent(fn (Request $request) => $request->url() === FlyClient::GRAPHQL_URL
        && $request['variables']['input'] === ['appId' => 'kontext-weather', 'type' => 'shared_v4']);

    Http::assertSent(function (Request $request) {
        if ($request->url() !== 'https://api.machines.dev/v1/apps/kontext-weather/machines') {
            return false;
        }

        $config = $request['config'];
        $service = $config['services'][0];

        return $request['region'] === 'ams'
            && $config['image'] === 'registry.fly.io/kontext-weather:1'
            && $config['env'] === ['A' => 'b']
            && $config['guest'] === ['cpu_kind' => 'shared', 'cpus' => 1, 'memory_mb' => 256]
            && $service['internal_port'] === 8080
            && $service['autostop'] === 'stop'
            && $service['autostart'] === true
            && $service['min_machines_running'] === 0;
    });
});

it('keeps apps private on flycast hosts', function () {
    $host = RuntimeHost::factory()->fly()->create(['network' => 'flycast']);
    $deployment = Deployment::factory()->create(['host_id' => $host->id]);
    $app = 'kontext-'.$deployment->server->slug;

    Http::fake([
        "api.machines.dev/v1/apps/{$app}" => Http::response([], 404),
        'api.machines.dev/v1/apps' => Http::response([], 201),
        FlyClient::GRAPHQL_URL => Http::response(['data' => []]),
        "api.machines.dev/v1/apps/{$app}/machines" => Http::response(['id' => 'm-1']),
        "api.machines.dev/v1/apps/{$app}/machines/m-1/wait*" => Http::response([]),
    ]);

    $container = (new ResolveContainerDriver)->handle($host)->deploy(
        new DeploymentSpec($deployment, 'x', 'img:1', [], 8080, 1, 512, true)
    );

    expect($container->internalUrl)->toBe("http://{$app}.flycast/mcp");
    Http::assertSent(fn (Request $request) => $request->url() === FlyClient::GRAPHQL_URL
        && $request['variables']['input']['type'] === 'private_v6');
    Http::assertSent(fn (Request $request) => $request->url() === 'https://api.machines.dev/v1/apps' && $request['network'] === 'kontext');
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

<?php

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Perspikapps\LaravelFlyio\Client\FlyClient;
use Perspikapps\LaravelFlyio\Client\FlyCredentials;
use Perspikapps\LaravelFlyio\Exceptions\FlyException;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    $this->fly = new FlyClient(new FlyCredentials('fly-token', 'acme'));
});

/**
 * GraphQL requests whose query contains the given text.
 *
 * @return array<int, Request>
 */
function graphqlCalls(string $needle): array
{
    return Http::recorded(fn (Request $request) => $request->url() === FlyClient::GRAPHQL_URL && str_contains($request['query'], $needle))
        ->map(fn ($pair) => $pair[0])
        ->values()
        ->all();
}

it('uses the Bearer scheme for classic tokens and FlyV1 macaroons as-is', function () {
    Http::fake(['*' => Http::response(['apps' => []])]);

    $this->fly->ping();
    (new FlyClient(new FlyCredentials('FlyV1 fm2_abc,fm2_def', 'acme')))->ping();

    Http::assertSent(fn (Request $request) => $request->header('Authorization') === ['Bearer fly-token']);
    Http::assertSent(fn (Request $request) => $request->header('Authorization') === ['FlyV1 fm2_abc,fm2_def']);
});

it('refuses empty tokens', function () {
    new FlyCredentials('  ');
})->throws(FlyException::class);

it('manages apps', function () {
    Http::fake([
        'api.machines.dev/v1/apps?org_slug=acme' => Http::response(['apps' => [['name' => 'a', 'machine_count' => 2]]]),
        'api.machines.dev/v1/apps/a' => Http::response(['name' => 'a']),
        'api.machines.dev/v1/apps/missing' => Http::response([], 404),
        'api.machines.dev/v1/apps' => Http::response([], 201),
    ]);

    expect($this->fly->listApps())->toBe([['name' => 'a', 'machine_count' => 2]])
        ->and($this->fly->getApp('a'))->toBe(['name' => 'a'])
        ->and($this->fly->getApp('missing'))->toBeNull()
        ->and($this->fly->appExists('missing'))->toBeFalse();

    $this->fly->createApp('b', 'kontext');
    $this->fly->deleteApp('missing');

    Http::assertSent(fn (Request $request) => $request->method() === 'POST' && $request['app_name'] === 'b' && $request['org_slug'] === 'acme' && $request['network'] === 'kontext');
});

it('manages machines and reads exit codes', function () {
    Http::fake([
        'api.machines.dev/v1/apps/a/machines' => Http::response([['id' => 'm1', 'state' => 'started']]),
        'api.machines.dev/v1/apps/a/machines/m1' => Http::response(['id' => 'm1', 'events' => [['type' => 'exit', 'request' => ['exit_event' => ['exit_code' => 3]]]]]),
        'api.machines.dev/v1/apps/a/machines/m1/*' => Http::response([]),
    ]);

    expect($this->fly->listMachines('a'))->toHaveCount(1)
        ->and($this->fly->exitCode('a', 'm1'))->toBe(3)
        ->and($this->fly->waitForState('a', 'm1', 'stopped', 30))->toBeTrue();

    $this->fly->startMachine('a', 'm1');
    $this->fly->stopMachine('a', 'm1');
    $this->fly->restartMachine('a', 'm1');

    Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/machines/m1/restart') && $request->method() === 'POST');
    Http::assertSent(fn (Request $request) => str_contains($request->url(), '/wait') && str_contains($request->url(), 'state=stopped') && str_contains($request->url(), 'timeout=30'));
});

it('raises FlyException with the status on API errors', function () {
    Http::fake(['*' => Http::response(['error' => 'unauthorized'], 401)]);

    try {
        $this->fly->listApps();
        $this->fail('Expected a FlyException.');
    } catch (FlyException $e) {
        expect($e->status)->toBe(401)->and($e->getMessage())->toContain('unauthorized');
    }
});

it('manages secrets through GraphQL', function () {
    Http::fake([FlyClient::GRAPHQL_URL => Http::response(['data' => ['app' => ['secrets' => [['name' => 'A', 'createdAt' => 'x'], ['name' => 'B']]]]])]);

    expect($this->fly->listSecrets('a'))->toBe(['A', 'B']);

    $this->fly->setSecrets('a', ['A' => 'v']);
    $this->fly->unsetSecrets('a', ['B']);
    $this->fly->setSecrets('a', []);

    expect(graphqlCalls('{ setSecrets(')[0]['variables']['input'])->toBe(['appId' => 'a', 'secrets' => [['key' => 'A', 'value' => 'v']], 'replaceAll' => false])
        ->and(graphqlCalls('unsetSecrets')[0]['variables']['input'])->toBe(['appId' => 'a', 'keys' => ['B']])
        ->and(graphqlCalls('{ setSecrets('))->toHaveCount(1);
});

it('lists, allocates and releases IP addresses', function () {
    Http::fake([FlyClient::GRAPHQL_URL => Http::response(['data' => ['app' => [
        'ipAddresses' => ['nodes' => [['id' => 'ip1', 'address' => 'fdaa::3', 'type' => 'PRIVATE_V6', 'region' => 'cdg', 'createdAt' => 't']]],
        'sharedIpAddress' => '66.241.1.1',
    ]]])]);

    expect($this->fly->listIps('a'))->toBe([
        ['id' => 'ip1', 'address' => 'fdaa::3', 'type' => 'private_v6', 'region' => 'cdg', 'createdAt' => 't'],
        ['id' => 'shared', 'address' => '66.241.1.1', 'type' => 'shared_v4', 'region' => null, 'createdAt' => null],
    ]);

    $this->fly->allocateIp('a', 'v6');
    $this->fly->releaseIp('a', 'fdaa::3');

    expect(graphqlCalls('allocateIpAddress')[0]['variables']['input'])->toBe(['appId' => 'a', 'type' => 'v6'])
        ->and(graphqlCalls('releaseIpAddress')[0]['variables']['input'])->toBe(['appId' => 'a', 'ip' => 'fdaa::3']);
});

it('lists volumes and certificates', function () {
    Http::fake([
        'api.machines.dev/v1/apps/a/volumes' => Http::response([['id' => 'vol_1', 'name' => 'data', 'size_gb' => 1]]),
        FlyClient::GRAPHQL_URL => Http::response(['data' => ['app' => ['certificates' => ['nodes' => [['hostname' => 'mcp.acme.dev', 'clientStatus' => 'Ready']]]]]]),
    ]);

    expect($this->fly->listVolumes('a')[0]['name'])->toBe('data')
        ->and($this->fly->listCertificates('a'))->toBe([['hostname' => 'mcp.acme.dev', 'clientStatus' => 'Ready', 'createdAt' => null]]);
});

it('reads machine logs and tolerates failures', function () {
    Http::fake(['api.fly.io/api/v1/apps/a/logs*' => Http::sequence()
        ->push(['data' => [['attributes' => ['timestamp' => 't1', 'message' => 'hello']]]])
        ->push([], 500)]);

    expect($this->fly->logs('a', 'm1'))->toBe('t1 hello')
        ->and($this->fly->logs('a', 'm1'))->toBe('');

    Http::assertSent(fn (Request $request) => str_contains($request->url(), 'instance=m1'));
});

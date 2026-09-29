<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Modules\Kontext\Exceptions\DeploymentException;
use Modules\Kontext\Models\RuntimeHost;
use Modules\Kontext\Runtime\Data\BuildSpec;
use Modules\Kontext\Runtime\Data\RegistryTarget;
use Modules\Kontext\Runtime\Fly\FlyClient;
use Modules\Kontext\Runtime\Fly\FlyImageBuilder;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->host = RuntimeHost::factory()->fly()->create();
    $this->builder = new FlyImageBuilder($this->host, new FlyClient($this->host), 'kontext-weather');
    $this->registry = new RegistryTarget('registry.fly.io/kontext-weather', 'x', 'fly-test-token');
});

function fakeFlyBuild(int $exitCode, bool $stops = true): void
{
    Http::fake([
        'api.machines.dev/v1/apps/kontext-weather/machines' => Http::response(['id' => 'b-1']),
        'api.machines.dev/v1/apps/kontext-weather/machines/b-1/wait*' => Http::response([], $stops ? 200 : 408),
        'api.machines.dev/v1/apps/kontext-weather/machines/b-1' => fn (Request $request) => $request->method() === 'DELETE'
            ? Http::response([])
            : Http::response(['state' => 'stopped', 'events' => [
                ['type' => 'exit', 'request' => ['exit_event' => ['exit_code' => $exitCode]]],
                ['type' => 'start'],
            ]]),
        FlyClient::LOGS_URL.'/apps/kontext-weather/logs*' => Http::response(['data' => [
            ['attributes' => ['timestamp' => 't1', 'message' => '#1 [internal] load git source']],
            ['attributes' => ['timestamp' => 't2', 'message' => $exitCode === 0 ? '#9 pushing layers done' : 'ERROR: npm ci failed']],
        ]]),
    ]);
}

it('builds generated-Dockerfile sources in a one-shot BuildKit machine and destroys it', function () {
    fakeFlyBuild(0);
    $lines = [];

    $image = $this->builder->build(new BuildSpec(
        contextPath: null,
        dockerfile: 'Dockerfile',
        tag: 'registry.fly.io/kontext-weather:42',
        push: $this->registry,
        gitUrl: 'https://github.com/acme/weather-mcp.git',
        gitRef: 'v1.2.0',
        gitToken: 'ghs_secret',
        dockerfileContents: "FROM node\nCOPY . /app",
    ), function (string $line) use (&$lines) {
        $lines[] = $line;
    });

    expect($image)->toBe('registry.fly.io/kontext-weather:42')
        ->and($lines)->toContain('t2 #9 pushing layers done');

    Http::assertSent(function (Request $request) {
        if ($request->url() !== 'https://api.machines.dev/v1/apps/kontext-weather/machines') {
            return false;
        }

        $config = $request['config'];
        $cmd = implode(' ', $config['init']['cmd']);
        $files = collect($config['files'])->pluck('raw_value', 'guest_path');
        $dockerConfig = json_decode(base64_decode($files['/root/.docker/config.json']), true);

        return $config['init']['entrypoint'] === ['buildctl-daemonless.sh']
            && str_contains($cmd, 'context=https://github.com/acme/weather-mcp.git#v1.2.0')
            && str_contains($cmd, '--local dockerfile=/workspace')
            && str_contains($cmd, 'id=GIT_AUTH_TOKEN.github.com,env=GIT_AUTH_TOKEN')
            && str_contains($cmd, 'type=image,name=registry.fly.io/kontext-weather:42,push=true')
            && ! str_contains($cmd, 'ghs_secret')
            && $config['env']['GIT_AUTH_TOKEN'] === 'ghs_secret'
            && base64_decode($files['/workspace/Dockerfile']) === "FROM node\nCOPY . /app"
            && $dockerConfig['auths']['registry.fly.io']['auth'] === base64_encode('x:fly-test-token')
            && $config['restart'] === ['policy' => 'no']
            && ! isset($config['services']);
    });

    Http::assertSent(fn (Request $request) => $request->method() === 'DELETE' && str_ends_with(parse_url($request->url(), PHP_URL_PATH), '/machines/b-1'));
});

it('uses the repository Dockerfile for the dockerfile strategy', function () {
    fakeFlyBuild(0);

    $this->builder->build(new BuildSpec(null, 'docker/Dockerfile', 'registry.fly.io/kontext-weather:1', $this->registry, 'https://github.com/acme/weather-mcp.git'), fn () => null);

    Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/machines')
        && in_array('filename=docker/Dockerfile', $request['config']['init']['cmd'], true)
        && ! in_array('--local', $request['config']['init']['cmd'], true)
        && str_contains(implode(' ', $request['config']['init']['cmd']), 'context=https://github.com/acme/weather-mcp.git '));
});

it('fails with the log tail on a non-zero exit and still destroys the builder', function () {
    fakeFlyBuild(1);

    expect(fn () => $this->builder->build(new BuildSpec(null, 'Dockerfile', 'registry.fly.io/kontext-weather:1', $this->registry, 'https://github.com/acme/weather-mcp.git'), fn () => null))
        ->toThrow(DeploymentException::class, 'npm ci failed');

    Http::assertSent(fn (Request $request) => $request->method() === 'DELETE');
});

it('times out when the builder never stops and still destroys it', function () {
    config(['kontext.runtime.fly.build_timeout' => 120]);
    fakeFlyBuild(0, stops: false);

    expect(fn () => $this->builder->build(new BuildSpec(null, 'Dockerfile', 'registry.fly.io/kontext-weather:1', $this->registry, 'https://github.com/acme/weather-mcp.git'), fn () => null))
        ->toThrow(DeploymentException::class, 'timed out');

    expect(Http::recorded(fn (Request $request) => str_contains($request->url(), '/wait')))->toHaveCount(2);
    Http::assertSent(fn (Request $request) => $request->method() === 'DELETE');
});

it('refuses specs without a git source or registry', function () {
    $this->builder->build(new BuildSpec('/tmp/ctx.tar', 'Dockerfile', 'x:1'), fn () => null);
})->throws(DeploymentException::class, 'git source');

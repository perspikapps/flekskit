<?php

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Perspikapps\LaravelFlyio\Builds\BuildKitBuilder;
use Perspikapps\LaravelFlyio\Builds\RemoteBuild;
use Perspikapps\LaravelFlyio\Client\FlyClient;
use Perspikapps\LaravelFlyio\Client\FlyCredentials;
use Perspikapps\LaravelFlyio\Exceptions\FlyException;
use Perspikapps\LaravelFlyio\Support\FlyRegistry;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    $this->builder = new BuildKitBuilder(new FlyClient(new FlyCredentials('fly-test-token', 'acme')), 'weather', 'cdg');
    $this->registry = new FlyRegistry('registry.fly.io/weather', 'x', 'fly-test-token');
});

function fakeBuildKit(int $exitCode, bool $stops = true): void
{
    Http::fake([
        'api.machines.dev/v1/apps/weather/machines' => Http::response(['id' => 'b-1']),
        'api.machines.dev/v1/apps/weather/machines/b-1/wait*' => Http::response([], $stops ? 200 : 408),
        'api.machines.dev/v1/apps/weather/machines/b-1' => fn (Request $request) => $request->method() === 'DELETE'
            ? Http::response([])
            : Http::response(['events' => [['type' => 'exit', 'request' => ['exit_event' => ['exit_code' => $exitCode]]]]]),
        'api.fly.io/api/v1/apps/weather/logs*' => Http::response(['data' => [
            ['attributes' => ['timestamp' => 't1', 'message' => '#1 load git source']],
            ['attributes' => ['timestamp' => 't2', 'message' => $exitCode === 0 ? '#9 pushing layers done' : 'ERROR: npm ci failed']],
        ]]),
    ]);
}

it('builds from a remote git context in a one-shot BuildKit machine and destroys it', function () {
    fakeBuildKit(0);
    $lines = [];

    $result = $this->builder->build(new RemoteBuild(
        gitUrl: 'https://github.com/acme/weather.git',
        tag: 'registry.fly.io/weather:42',
        registry: $this->registry,
        gitRef: 'v1.2.0',
        gitToken: 'ghs_secret',
        dockerfileContents: "FROM node\nCOPY . /app",
    ), function (string $line) use (&$lines) {
        $lines[] = $line;
    });

    expect($result->image)->toBe('registry.fly.io/weather:42')
        ->and($result->exitCode)->toBe(0)
        ->and($lines)->toContain('t2 #9 pushing layers done');

    Http::assertSent(function (Request $request) {
        if ($request->url() !== 'https://api.machines.dev/v1/apps/weather/machines') {
            return false;
        }

        $config = $request['config'];
        $cmd = implode(' ', $config['init']['cmd']);
        $files = collect($config['files'])->pluck('raw_value', 'guest_path');

        return $request['region'] === 'cdg'
            && $config['init']['entrypoint'] === ['buildctl-daemonless.sh']
            && str_contains($cmd, 'context=https://github.com/acme/weather.git#v1.2.0')
            && str_contains($cmd, '--local dockerfile=/workspace')
            && str_contains($cmd, 'id=GIT_AUTH_TOKEN.github.com,env=GIT_AUTH_TOKEN')
            && str_contains($cmd, 'type=image,name=registry.fly.io/weather:42,push=true')
            && ! str_contains($cmd, 'ghs_secret')
            && $config['env']['GIT_AUTH_TOKEN'] === 'ghs_secret'
            && base64_decode($files['/workspace/Dockerfile']) === "FROM node\nCOPY . /app"
            && json_decode(base64_decode($files['/root/.docker/config.json']), true)['auths']['registry.fly.io']['auth'] === base64_encode('x:fly-test-token')
            && $config['restart'] === ['policy' => 'no']
            && ! isset($config['services']);
    });

    Http::assertSent(fn (Request $request) => $request->method() === 'DELETE' && str_contains($request->url(), '/machines/b-1'));
});

it('uses the repository Dockerfile when none is supplied', function () {
    fakeBuildKit(0);

    $this->builder->build(new RemoteBuild('https://github.com/acme/weather.git', 'registry.fly.io/weather:1', $this->registry, dockerfile: 'docker/Dockerfile'));

    Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/machines')
        && in_array('filename=docker/Dockerfile', $request['config']['init']['cmd'], true)
        && ! in_array('--local', $request['config']['init']['cmd'], true)
        && ! in_array('--secret', $request['config']['init']['cmd'], true));
});

it('fails with the log tail on a non-zero exit and still destroys the builder', function () {
    fakeBuildKit(1);

    expect(fn () => $this->builder->build(new RemoteBuild('https://github.com/acme/weather.git', 'registry.fly.io/weather:1', $this->registry)))
        ->toThrow(FlyException::class, 'npm ci failed');

    Http::assertSent(fn (Request $request) => $request->method() === 'DELETE');
});

it('times out when the builder never stops and still destroys it', function () {
    config(['flyio.builder.timeout' => 120]);
    fakeBuildKit(0, stops: false);

    expect(fn () => $this->builder->build(new RemoteBuild('https://github.com/acme/weather.git', 'registry.fly.io/weather:1', $this->registry)))
        ->toThrow(FlyException::class, 'timed out');

    expect(Http::recorded(fn (Request $request) => str_contains($request->url(), '/wait')))->toHaveCount(2);
    Http::assertSent(fn (Request $request) => $request->method() === 'DELETE');
});

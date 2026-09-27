<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Modules\Kontext\Actions\Runtime\ResolveContainerDriver;
use Modules\Kontext\Exceptions\DeploymentException;
use Modules\Kontext\Models\Deployment;
use Modules\Kontext\Models\RuntimeHost;
use Modules\Kontext\Runtime\Data\BuildSpec;
use Modules\Kontext\Runtime\Data\DeploymentSpec;
use Modules\Kontext\Runtime\Data\RegistryTarget;
use Modules\Kontext\Runtime\Docker\DockerClient;
use Modules\Kontext\Runtime\Docker\DockerDriver;
use Modules\Kontext\Runtime\Docker\DockerImageBuilder;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function dockerSpec(Deployment $deployment, bool $hardened = true): DeploymentSpec
{
    return new DeploymentSpec($deployment, 'kontext-demo-1', 'ghcr.io/perspikapps/kontext-runtime-node:latest', ['KONTEXT_UPSTREAM_TOKEN' => 'tok'], 8080, 0.5, 512, $hardened);
}

it('creates a hardened container on the kontext network of a local daemon', function () {
    $host = RuntimeHost::factory()->docker()->create();
    $deployment = Deployment::factory()->create(['host_id' => $host->id]);

    Http::fake([
        'localhost/v1.45/networks/kontext' => Http::response([], 200),
        'localhost/v1.45/images/create*' => Http::response('{"status":"ok"}', 200),
        'localhost/v1.45/containers/create*' => Http::response(['Id' => 'abc123'], 201),
        'localhost/v1.45/containers/abc123/start' => Http::response('', 204),
    ]);

    $driver = (new ResolveContainerDriver)->handle($host);
    $container = $driver->deploy(dockerSpec($deployment));

    expect($driver)->toBeInstanceOf(DockerDriver::class)
        ->and($container->externalId)->toBe('abc123')
        ->and($container->internalUrl)->toBe('http://kontext-demo-1:8080/mcp');

    Http::assertSent(function (Request $request) use ($deployment) {
        if (! str_contains($request->url(), '/containers/create')) {
            return false;
        }

        $body = $request->data();

        return str_contains($request->url(), 'name=kontext-demo-1')
            && $body['Env'] === ['KONTEXT_UPSTREAM_TOKEN=tok']
            && $body['Labels']['kontext.deployment'] === (string) $deployment->id
            && $body['HostConfig']['CapDrop'] === ['ALL']
            && $body['HostConfig']['SecurityOpt'] === ['no-new-privileges']
            && $body['HostConfig']['ReadonlyRootfs'] === true
            && $body['HostConfig']['Memory'] === 512 * 1024 * 1024
            && $body['HostConfig']['NanoCpus'] === 500_000_000
            && $body['HostConfig']['NetworkMode'] === 'kontext'
            && ! isset($body['HostConfig']['PortBindings']);
    });
});

it('publishes the port and addresses the public host on a remote daemon', function () {
    $host = RuntimeHost::factory()->docker('https://docker-1.internal:2376')->create(['public_host' => 'docker-1.internal']);
    $deployment = Deployment::factory()->create(['host_id' => $host->id]);

    Http::fake([
        'docker-1.internal:2376/v1.45/networks/*' => Http::response([], 200),
        'docker-1.internal:2376/v1.45/images/*' => Http::response('', 200),
        'docker-1.internal:2376/v1.45/containers/create*' => Http::response(['Id' => 'r1'], 201),
        'docker-1.internal:2376/v1.45/containers/r1/start' => Http::response('', 204),
        'docker-1.internal:2376/v1.45/containers/r1/json' => Http::response(['NetworkSettings' => ['Ports' => ['8080/tcp' => [['HostPort' => '49153']]]]]),
    ]);

    $container = (new ResolveContainerDriver)->handle($host)->deploy(dockerSpec($deployment));

    expect($container->internalUrl)->toBe('http://docker-1.internal:49153/mcp');
    Http::assertSent(fn (Request $request) => str_contains($request->url(), '/containers/create')
        && isset($request->data()['HostConfig']['PortBindings']['8080/tcp']));
});

it('maps container state and treats missing containers as missing', function () {
    $host = RuntimeHost::factory()->docker()->create();
    $running = Deployment::factory()->create(['host_id' => $host->id, 'external_id' => 'up']);
    $gone = Deployment::factory()->create(['host_id' => $host->id, 'external_id' => 'gone']);

    Http::fake([
        'localhost/v1.45/containers/up/json' => Http::response(['State' => ['Running' => true, 'Status' => 'running', 'ExitCode' => 0]]),
        'localhost/v1.45/containers/gone/json' => Http::response(['message' => 'No such container'], 404),
    ]);

    $driver = (new ResolveContainerDriver)->handle($host);

    expect($driver->inspect($running))->serviceable->toBeTrue()->status->toBe('running')
        ->and($driver->inspect($gone))->exists->toBeFalse();
});

it('demultiplexes docker log frames', function () {
    $frame = fn (int $stream, string $text) => chr($stream)."\0\0\0".pack('N', strlen($text)).$text;

    expect(DockerClient::demultiplex($frame(1, "out\n").$frame(2, "err\n")))->toBe("out\nerr\n")
        ->and(DockerClient::demultiplex("plain tty output\n"))->toBe("plain tty output\n");
});

it('builds from a tar context, pushes with registry auth and surfaces build errors', function () {
    $host = RuntimeHost::factory()->docker()->create();
    $context = tempnam(sys_get_temp_dir(), 'ctx');
    file_put_contents($context, 'tar-bytes');
    $registry = new RegistryTarget('registry.example.com/kontext-demo', 'bot', 'pw');

    Http::fake([
        'localhost/v1.45/build*' => Http::response("{\"stream\":\"Step 1/2 : FROM node\"}\n{\"stream\":\"Successfully built\"}\n"),
        'localhost/v1.45/images/registry.example.com/kontext-demo/push*' => Http::response("{\"status\":\"Pushed\"}\n"),
    ]);

    $lines = [];
    $image = (new DockerImageBuilder(new DockerClient($host)))->build(
        new BuildSpec($context, 'Dockerfile.kontext', 'registry.example.com/kontext-demo:7', $registry),
        function (string $line) use (&$lines) {
            $lines[] = $line;
        },
    );

    expect($image)->toBe('registry.example.com/kontext-demo:7')
        ->and($lines)->toContain('Step 1/2 : FROM node', 'Pushed');

    Http::assertSent(fn (Request $request) => str_contains($request->url(), '/build?')
        && str_contains($request->url(), 'dockerfile=Dockerfile.kontext')
        && $request->hasHeader('Content-Type', 'application/x-tar'));
    Http::assertSent(fn (Request $request) => str_contains($request->url(), '/push?tag=7')
        && $request->hasHeader('X-Registry-Auth', $registry->dockerAuthHeader()));

    expect(fn () => DockerClient::streamLines("{\"error\":\"npm ERR! missing script\"}\n"))
        ->toThrow(DeploymentException::class, 'npm ERR! missing script');
});

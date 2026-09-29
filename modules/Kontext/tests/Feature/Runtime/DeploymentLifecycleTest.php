<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Modules\Kontext\Actions\Runtime\BuildRuntimeCommand;
use Modules\Kontext\Actions\Runtime\CheckRuntimeHost;
use Modules\Kontext\Actions\Runtime\CreateDeployment;
use Modules\Kontext\Actions\Runtime\DestroyDeployment;
use Modules\Kontext\Actions\Runtime\DestroyServerRuntime;
use Modules\Kontext\Actions\Runtime\FetchDeploymentLogs;
use Modules\Kontext\Actions\Runtime\ReconcileDeployments;
use Modules\Kontext\Actions\Runtime\RollbackDeployment;
use Modules\Kontext\Actions\Runtime\SelectRuntimeHost;
use Modules\Kontext\Actions\Runtime\StartDeployment;
use Modules\Kontext\Actions\Runtime\StopDeployment;
use Modules\Kontext\Enums\BuildStrategy;
use Modules\Kontext\Enums\DeploymentStatus;
use Modules\Kontext\Enums\SourceType;
use Modules\Kontext\Enums\ToolHandler;
use Modules\Kontext\Enums\Transport;
use Modules\Kontext\Enums\TriggeredBy;
use Modules\Kontext\Exceptions\DeploymentException;
use Modules\Kontext\Models\Deployment;
use Modules\Kontext\Models\McpServer;
use Modules\Kontext\Models\RuntimeHost;
use Modules\Kontext\Models\ServerEnv;
use Modules\Kontext\Models\ServerSource;
use Modules\Kontext\Runtime\Fake\FakeDriver;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    config(['kontext.runtime.default_driver' => 'fake']);
    Sleep::fake();
    FakeDriver::$deployed = [];
    $this->host = RuntimeHost::factory()->create();
});

/**
 * Fake a healthy upstream MCP server behind the fake driver.
 */
function fakeUpstream(bool $healthy = true): void
{
    // Http::fake() stubs stack (first match wins), so health is a switchable flag.
    app()->instance('kontext.test.upstream-healthy', $healthy);

    if (app()->bound('kontext.test.upstream-faked')) {
        return;
    }

    app()->instance('kontext.test.upstream-faked', true);

    Http::fake([FakeDriver::UPSTREAM_URL => function (Request $request) {
        if (! app('kontext.test.upstream-healthy')) {
            return Http::response('down', 502);
        }

        $id = $request['id'] ?? null;

        return match ($request['method']) {
            'initialize' => Http::response(['jsonrpc' => '2.0', 'id' => $id, 'result' => [
                'protocolVersion' => '2025-06-18',
                'capabilities' => ['tools' => new stdClass, 'prompts' => new stdClass],
                'serverInfo' => ['name' => 'everything', 'version' => '1.0.0'],
            ]], 200, ['Mcp-Session-Id' => 's1']),
            'tools/list' => Http::response("event: message\ndata: ".json_encode(['jsonrpc' => '2.0', 'id' => $id, 'result' => [
                'tools' => [['name' => 'echo', 'description' => 'Echo', 'inputSchema' => ['type' => 'object']]],
            ]])."\n\n", 200, ['Content-Type' => 'text/event-stream']),
            'prompts/list' => Http::response(['jsonrpc' => '2.0', 'id' => $id, 'result' => ['prompts' => [['name' => 'simple']]]]),
            default => Http::response('', 202),
        };
    }]);
}

it('builds the runtime command for npm and PyPI packages safely', function () {
    expect((new BuildRuntimeCommand)->handle(['type' => 'npm', 'package' => '@modelcontextprotocol/server-everything', 'version' => 'latest', 'args' => ['--dir', "/data it's"]]))
        ->toBe("npx -y '@modelcontextprotocol/server-everything@latest' '--dir' '/data it'\\''s'")
        ->and((new BuildRuntimeCommand)->handle(['type' => 'pypi', 'package' => 'mcp-server-time', 'version' => '0.6.2']))
        ->toBe("uvx 'mcp-server-time==0.6.2'")
        ->and((new BuildRuntimeCommand)->handle(['type' => 'github', 'build_strategy' => 'node', 'command' => null]))
        ->toBe('npm start --silent')
        ->and((new BuildRuntimeCommand)->handle(['type' => 'github', 'build_strategy' => 'dockerfile', 'transport' => 'http']))
        ->toBeNull();

    expect(fn () => (new BuildRuntimeCommand)->handle(['type' => 'npm', 'package' => 'x; rm -rf /']))
        ->toThrow(DeploymentException::class, 'Invalid package name');
});

it('selects the preferred host, else the least loaded one with capacity', function () {
    $busy = RuntimeHost::factory()->create(['max_containers' => 1]);
    Deployment::factory()->create(['host_id' => $busy->id, 'status' => DeploymentStatus::Healthy]);
    Deployment::factory()->count(2)->create(['host_id' => $this->host->id, 'status' => DeploymentStatus::Healthy]);
    $idle = RuntimeHost::factory()->create();
    $source = ServerSource::factory()->create();

    expect((new SelectRuntimeHost)->handle($source->server)->is($idle))->toBeTrue();

    $source->update(['preferred_host_id' => $busy->id]);
    expect((new SelectRuntimeHost)->handle($source->server->fresh())->is($busy))->toBeTrue();

    RuntimeHost::query()->update(['is_active' => false]);
    expect(fn () => (new SelectRuntimeHost)->handle($source->server->fresh()))->toThrow(DeploymentException::class);
});

it('deploys an npm server end to end: start, probe, promote, introspect', function () {
    fakeUpstream();
    $source = ServerSource::factory()->create(['args' => ['--verbose']]);
    $server = $source->server;
    ServerEnv::create(['server_id' => $server->id, 'key' => 'API_TOKEN', 'value' => 's3cret']);
    ServerEnv::create(['server_id' => $server->id, 'key' => 'LOG_LEVEL', 'value' => 'debug', 'is_secret' => false]);

    $deployment = (new CreateDeployment)->handle($server, userId: null);

    expect($deployment->status)->toBe(DeploymentStatus::Healthy)
        ->and($deployment->is_current)->toBeTrue()
        ->and($deployment->image_ref)->toBe(config('kontext.runtime.images.node'))
        ->and($deployment->internal_url)->toBe(FakeDriver::UPSTREAM_URL)
        ->and($deployment->build_log)->toContain('Health check passed (everything)')
        ->and($deployment->build_log)->toContain('Discovered 1 tools');

    $spec = FakeDriver::$deployed[0];
    expect($spec->secretEnv)->toBe(['API_TOKEN' => 's3cret'])
        ->and($spec->env)->not->toHaveKey('API_TOKEN');
    expect($spec->env)->toMatchArray([
        'LOG_LEVEL' => 'debug',
        'KONTEXT_COMMAND' => "npx -y '@modelcontextprotocol/server-everything@latest' '--verbose'",
        'KONTEXT_UPSTREAM_TOKEN' => $deployment->upstream_token,
        'PORT' => '8080',
    ])->and($spec->hardened)->toBeTrue();

    expect($server->tools()->first())->name->toBe('echo')->handler_type->toBe(ToolHandler::Upstream)
        ->and($server->prompts()->first()->name)->toBe('simple');

    Http::assertSent(fn (Request $request) => $request->hasHeader('Authorization', 'Bearer '.$deployment->upstream_token)
        && ($request['method'] !== 'tools/list' || $request->hasHeader('Mcp-Session-Id', 's1')));
});

it('cuts over to a new deployment and destroys the previous one', function () {
    fakeUpstream();
    $server = ServerSource::factory()->create()->server;

    $first = (new CreateDeployment)->handle($server);
    $second = (new CreateDeployment)->handle($server);

    expect($second->is_current)->toBeTrue()
        ->and($first->fresh()->is_current)->toBeFalse()
        ->and($first->fresh()->status)->toBe(DeploymentStatus::Destroyed)
        ->and($server->fresh()->servingDeployment()->is($second))->toBeTrue();
});

it('marks a deployment failed and keeps the current one serving when the probe fails', function () {
    fakeUpstream();
    $server = ServerSource::factory()->create()->server;
    $good = (new CreateDeployment)->handle($server);

    fakeUpstream(healthy: false);
    config(['kontext.runtime.health_check.attempts' => 2]);
    $bad = (new CreateDeployment)->handle($server);

    expect($bad->status)->toBe(DeploymentStatus::Failed)
        ->and($bad->is_current)->toBeFalse()
        ->and($bad->error)->not->toBeEmpty()
        ->and($good->fresh()->is_current)->toBeTrue()
        ->and($good->fresh()->status)->toBe(DeploymentStatus::Healthy);
});

it('refuses to deploy builtin servers, concurrent deployments and unauthenticated images on public hosts', function () {
    $builtin = McpServer::factory()->create();
    expect(fn () => (new CreateDeployment)->handle($builtin))->toThrow(DeploymentException::class, 'Only container servers');

    $source = ServerSource::factory()->create();
    Deployment::factory()->create(['server_id' => $source->server_id, 'status' => DeploymentStatus::Building]);
    expect(fn () => (new CreateDeployment)->handle($source->server))->toThrow(DeploymentException::class, 'already in progress');

    $http = ServerSource::factory()->create([
        'type' => SourceType::GitHub,
        'build_strategy' => BuildStrategy::Dockerfile,
        'transport' => Transport::Http,
        'preferred_host_id' => RuntimeHost::factory()->fly()->create()->id,
    ]);
    expect(fn () => (new CreateDeployment)->handle($http->server))->toThrow(DeploymentException::class, 'private network');
});

it('rolls back by redeploying an earlier image without rebuilding', function () {
    fakeUpstream();
    $server = ServerSource::factory()->create()->server;
    $first = (new CreateDeployment)->handle($server);
    $first->update(['image_ref' => 'ghcr.io/acme/old:1']);
    (new CreateDeployment)->handle($server);

    $rollback = (new RollbackDeployment)->handle($first->fresh());

    expect($rollback->triggered_by)->toBe(TriggeredBy::Rollback)
        ->and($rollback->image_ref)->toBe('ghcr.io/acme/old:1')
        ->and($rollback->is_current)->toBeTrue()
        ->and(end(FakeDriver::$deployed)->image)->toBe('ghcr.io/acme/old:1');
});

it('stops, starts, fetches redacted logs and destroys a deployment', function () {
    fakeUpstream();
    $server = ServerSource::factory()->create()->server;
    ServerEnv::create(['server_id' => $server->id, 'key' => 'SECRET', 'value' => 'log for']);
    $deployment = (new CreateDeployment)->handle($server);

    expect((new StopDeployment)->handle($deployment)->status)->toBe(DeploymentStatus::Stopped)
        ->and($server->fresh()->servingDeployment())->toBeNull()
        ->and((new StartDeployment)->handle($deployment)->status)->toBe(DeploymentStatus::Healthy)
        ->and((new FetchDeploymentLogs)->handle($deployment))->toBe('fake ******** '.$deployment->external_id);

    (new DestroyDeployment)->handle($deployment);
    expect($deployment->fresh())->status->toBe(DeploymentStatus::Destroyed)->is_current->toBeFalse();
});

it('reconciles crashed containers: restart, then fail after the restart budget', function () {
    fakeUpstream();
    config(['kontext.runtime.max_restarts' => 1]);
    $server = ServerSource::factory()->create()->server;
    $deployment = (new CreateDeployment)->handle($server);
    $driver = new FakeDriver;

    $driver->setStatus($deployment->external_id, 'exited');
    expect((new ReconcileDeployments)->handle())->toBe(['checked' => 1, 'restarted' => 1, 'failed' => 0])
        ->and($deployment->fresh()->status)->toBe(DeploymentStatus::Unhealthy);

    // Running again: the next pass re-probes and marks it healthy.
    (new ReconcileDeployments)->handle();
    expect($deployment->fresh()->status)->toBe(DeploymentStatus::Healthy);

    $driver->setStatus($deployment->external_id, 'exited');
    expect((new ReconcileDeployments)->handle()['failed'])->toBe(1)
        ->and($deployment->fresh()->status)->toBe(DeploymentStatus::Failed);
});

it('tears down all deployments of a server', function () {
    fakeUpstream();
    $server = ServerSource::factory()->create()->server;
    (new CreateDeployment)->handle($server);

    expect((new DestroyServerRuntime)->handle($server))->toBe(1)
        ->and($server->deployments()->where('status', '!=', DeploymentStatus::Destroyed)->count())->toBe(0);
});

it('records the reachability of a runtime host', function () {
    expect((new CheckRuntimeHost)->handle($this->host))->toBeTrue()
        ->and($this->host->fresh()->last_seen_at)->not->toBeNull();

    $docker = RuntimeHost::factory()->docker()->create();
    Http::fake(['localhost/*' => Http::response('', 500)]);

    expect((new CheckRuntimeHost)->handle($docker))->toBeFalse()
        ->and($docker->fresh()->last_error)->not->toBeNull();
});

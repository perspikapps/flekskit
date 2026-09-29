<?php

use App\Models\Team;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Modules\Kontext\Actions\Runtime\ProbeDeploymentHealth;
use Modules\Kontext\Actions\Runtime\RemoveRuntimeHost;
use Modules\Kontext\Actions\Runtime\SelectRuntimeHost;
use Modules\Kontext\Enums\DeploymentStatus;
use Modules\Kontext\Exceptions\DeploymentException;
use Modules\Kontext\Models\Deployment;
use Modules\Kontext\Models\RuntimeHost;
use Modules\Kontext\Models\ServerSource;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    config(['kontext.runtime.default_driver' => 'fake']);
    $this->source = ServerSource::factory()->create();
    $this->server = $this->source->server;
    $this->platform = RuntimeHost::factory()->create();
});

it('prefers the team\'s own Fly account over platform hosts', function () {
    $own = RuntimeHost::factory()->fly()->forTeam($this->server->team_id)->create();

    expect((new SelectRuntimeHost)->handle($this->server)->is($own))->toBeTrue();
});

it('never places a server on another team\'s host, even when preferred', function () {
    $foreign = RuntimeHost::factory()->fly()->forTeam(Team::factory()->create()->id)->create();
    $this->source->update(['preferred_host_id' => $foreign->id]);

    expect((new SelectRuntimeHost)->handle($this->server->fresh())->is($this->platform))->toBeTrue();

    $this->platform->update(['is_active' => false]);
    expect(fn () => (new SelectRuntimeHost)->handle($this->server->fresh()))->toThrow(DeploymentException::class);
});

it('honours a preferred host owned by the team', function () {
    RuntimeHost::factory()->fly()->forTeam($this->server->team_id)->create();
    $preferred = RuntimeHost::factory()->fly()->forTeam($this->server->team_id)->create();
    $this->source->update(['preferred_host_id' => $preferred->id]);

    expect((new SelectRuntimeHost)->handle($this->server->fresh())->is($preferred))->toBeTrue();
});

it('falls back to platform hosts when the team account is full', function () {
    $own = RuntimeHost::factory()->fly()->forTeam($this->server->team_id)->create(['max_containers' => 1]);
    Deployment::factory()->create(['host_id' => $own->id, 'status' => DeploymentStatus::Healthy]);

    expect((new SelectRuntimeHost)->handle($this->server)->is($this->platform))->toBeTrue();
});

it('requires a team account when platform hosts are disallowed', function () {
    config(['kontext.runtime.allow_platform_hosts' => false]);

    expect(fn () => (new SelectRuntimeHost)->handle($this->server))->toThrow(DeploymentException::class, 'Connect a Fly.io account');

    $own = RuntimeHost::factory()->fly()->forTeam($this->server->team_id)->create();
    expect((new SelectRuntimeHost)->handle($this->server)->is($own))->toBeTrue();
});

it('scopes available hosts to the platform and the team', function () {
    $own = RuntimeHost::factory()->forTeam($this->server->team_id)->create();
    RuntimeHost::factory()->forTeam(Team::factory()->create()->id)->create();

    expect(RuntimeHost::availableTo($this->server->team_id)->pluck('id')->sort()->values()->all())
        ->toBe([$this->platform->id, $own->id]);
});

it('refuses to remove a host that still runs deployments', function () {
    $host = RuntimeHost::factory()->create();
    $deployment = Deployment::factory()->create(['host_id' => $host->id, 'status' => DeploymentStatus::Healthy]);

    expect(fn () => (new RemoveRuntimeHost)->handle($host))->toThrow(DeploymentException::class, 'still runs 1 deployment');

    $deployment->update(['status' => DeploymentStatus::Destroyed]);
    (new RemoveRuntimeHost)->handle($host);

    expect(RuntimeHost::find($host->id))->toBeNull();
});

it('pins health probes to the new Fly machine', function () {
    $host = RuntimeHost::factory()->fly()->create();
    $deployment = Deployment::factory()->create([
        'host_id' => $host->id,
        'external_id' => 'm-new',
        'internal_url' => 'https://kontext-x.fly.dev/mcp',
    ]);
    Http::fake(['kontext-x.fly.dev/*' => Http::response(['jsonrpc' => '2.0', 'id' => 1, 'result' => ['serverInfo' => ['name' => 'x']]], 200, ['Mcp-Session-Id' => 's'])]);

    (new ProbeDeploymentHealth)->handle($deployment, 1);

    Http::assertSent(fn (Request $request) => ($request->data()['method'] ?? null) === 'initialize' && $request->hasHeader('fly-force-instance-id', 'm-new'));
    Http::assertSent(fn (Request $request) => $request->method() === 'DELETE' && $request->hasHeader('fly-force-instance-id', 'm-new'));
});

<?php

use App\Models\Team;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Kontext\Actions\Gateway\CreateMcpServer;
use Modules\Kontext\Actions\Gateway\IssueApiKey;
use Modules\Kontext\Actions\Gateway\RevokeApiKey;
use Modules\Kontext\Enums\AuthMode;
use Modules\Kontext\Enums\Runtime;
use Modules\Kontext\Models\ApiKey;
use Modules\Kontext\Models\McpServer;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('creates a server with a slug derived from its name', function () {
    $team = Team::factory()->create();

    $server = (new CreateMcpServer)->handle($team->id, ['name' => 'Weather Tools']);

    expect($server->slug)->toBe('weather-tools')
        ->and($server->team_id)->toBe($team->id)
        ->and($server->auth_mode)->toBe(AuthMode::ApiKey)
        ->and($server->runtime)->toBe(Runtime::Builtin);
});

it('keeps slugs globally unique', function () {
    McpServer::factory()->create(['slug' => 'weather-tools']);

    $server = (new CreateMcpServer)->handle(Team::factory()->create()->id, ['name' => 'Weather tools']);

    expect($server->slug)->toBe('weather-tools-2');
});

it('issues an api key whose plaintext is only returned once', function () {
    $server = McpServer::factory()->create();

    ['apiKey' => $key, 'plainToken' => $token] = (new IssueApiKey)->handle($server->team_id, 'Claude', $server, monthlyQuota: 100);

    expect($token)->toStartWith('kx_')
        ->and($key->token_hash)->toBe(hash('sha256', $token))
        ->and($key->prefix)->toBe(substr($token, 0, 10))
        ->and($key->monthly_quota)->toBe(100)
        ->and(ApiKey::where('token_hash', $token)->exists())->toBeFalse();
});

it('refuses to scope a key to another team\'s server', function () {
    $server = McpServer::factory()->create();

    (new IssueApiKey)->handle(Team::factory()->create()->id, 'Nope', $server);
})->throws(InvalidArgumentException::class);

it('revokes an api key idempotently', function () {
    $key = ApiKey::factory()->create();

    (new RevokeApiKey)->handle($key);
    $revokedAt = $key->fresh()->revoked_at;
    $this->travel(5)->minutes();
    (new RevokeApiKey)->handle($key->fresh());

    expect($revokedAt)->not->toBeNull()
        ->and($key->fresh()->revoked_at->equalTo($revokedAt))->toBeTrue()
        ->and($key->fresh()->isUsable())->toBeFalse();
});

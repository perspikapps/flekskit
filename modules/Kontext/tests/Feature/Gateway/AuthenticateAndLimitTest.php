<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Modules\Kontext\Actions\Gateway\AuthenticateMcpRequest;
use Modules\Kontext\Actions\Gateway\EnforceRateLimit;
use Modules\Kontext\Enums\AuthMode;
use Modules\Kontext\Exceptions\McpAuthenticationException;
use Modules\Kontext\Exceptions\RateLimitExceededException;
use Modules\Kontext\Models\ApiKey;
use Modules\Kontext\Models\McpServer;
use Modules\Kontext\Models\OAuthClient;
use Modules\Kontext\Models\OAuthToken;
use Modules\Kontext\Models\RequestLog;
use Modules\Kontext\Support\McpContext;
use Tests\TestCase;

use function Modules\Kontext\Tests\serverWithKey;

require_once __DIR__.'/../../Helpers.php';

uses(TestCase::class, RefreshDatabase::class);

it('lets anyone in when the server is open', function () {
    $server = McpServer::factory()->open()->create();

    $context = (new AuthenticateMcpRequest)->handle($server, null, '10.0.0.1');

    expect($context->apiKey)->toBeNull()->and($context->rateLimitKey())->toBe('ip:10.0.0.1');
});

it('authenticates a valid api key and records its use', function () {
    [$server, $token] = serverWithKey();

    $context = (new AuthenticateMcpRequest)->handle($server, $token);

    expect($context->apiKey)->not->toBeNull()
        ->and($context->apiKey->fresh()->last_used_at)->not->toBeNull();
});

it('accepts team-wide keys for every server of the team', function () {
    $server = McpServer::factory()->create();
    $token = 'kx_'.str_repeat('t', 40);
    ApiKey::factory()->withPlainToken($token)->create(['team_id' => $server->team_id, 'server_id' => null]);

    expect((new AuthenticateMcpRequest)->handle($server, $token)->apiKey)->not->toBeNull();
});

it('rejects missing, revoked, expired and foreign keys', function (Closure $mutate) {
    [$server, $token] = serverWithKey();
    $token = $mutate($server, $token);

    (new AuthenticateMcpRequest)->handle($server, $token);
})->with([
    'missing' => [fn ($server, $token) => null],
    'unknown' => [fn ($server, $token) => 'kx_unknown'],
    'revoked' => [function ($server, $token) {
        ApiKey::query()->update(['revoked_at' => now()]);

        return $token;
    }],
    'expired' => [function ($server, $token) {
        ApiKey::query()->update(['expires_at' => now()->subMinute()]);

        return $token;
    }],
    'other server' => [function ($server, $token) {
        ApiKey::query()->update(['server_id' => McpServer::factory()->create(['team_id' => $server->team_id])->id]);

        return $token;
    }],
])->throws(McpAuthenticationException::class);

it('advertises OAuth resource metadata in the challenge of OAuth servers', function () {
    $server = McpServer::factory()->create(['auth_mode' => AuthMode::OAuth]);

    try {
        (new AuthenticateMcpRequest)->handle($server, null);
    } catch (McpAuthenticationException $e) {
        expect($e->challenge)->toContain('resource_metadata="')
            ->toContain('/.well-known/oauth-protected-resource/mcp/'.$server->slug);

        return;
    }

    $this->fail('Expected an authentication exception.');
});

it('only accepts OAuth tokens issued for the same server', function () {
    $server = McpServer::factory()->create(['auth_mode' => AuthMode::OAuth]);
    $other = McpServer::factory()->create(['auth_mode' => AuthMode::OAuth]);
    $client = OAuthClient::factory()->create();

    foreach ([$server, $other] as $target) {
        OAuthToken::create([
            'access_hash' => hash('sha256', 'kxa_'.$target->id),
            'client_id' => $client->id,
            'user_id' => $server->team->user_id,
            'server_id' => $target->id,
            'expires_at' => now()->addHour(),
        ]);
    }

    expect((new AuthenticateMcpRequest)->handle($server, 'kxa_'.$server->id)->oauthToken)->not->toBeNull();

    expect(fn () => (new AuthenticateMcpRequest)->handle($server, 'kxa_'.$other->id))
        ->toThrow(McpAuthenticationException::class);
});

it('does not accept api keys on OAuth-only servers', function () {
    [$server, $token] = serverWithKey(['auth_mode' => AuthMode::OAuth]);

    (new AuthenticateMcpRequest)->handle($server, $token);
})->throws(McpAuthenticationException::class);

it('enforces the per-minute rate limit of the server', function () {
    $server = McpServer::factory()->open()->create(['rate_limit_per_minute' => 2]);
    $context = new McpContext($server, ip: '10.1.1.1');
    RateLimiter::clear('kontext:'.$server->id.':ip:10.1.1.1');

    (new EnforceRateLimit)->handle($context);
    (new EnforceRateLimit)->handle($context);

    expect(fn () => (new EnforceRateLimit)->handle($context))->toThrow(RateLimitExceededException::class);
});

it('enforces the monthly quota of an api key', function () {
    [$server, $token] = serverWithKey();
    $key = ApiKey::first();
    $key->update(['monthly_quota' => 2]);
    RequestLog::factory()->count(2)->create(['server_id' => $server->id, 'api_key_id' => $key->id]);

    (new EnforceRateLimit)->handle(new McpContext($server, apiKey: $key->fresh()));
})->throws(RateLimitExceededException::class, 'Monthly quota exhausted.');

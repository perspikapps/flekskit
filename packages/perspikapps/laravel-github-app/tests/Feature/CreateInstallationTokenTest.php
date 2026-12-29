<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Perspikapps\LaravelGithubApp\Actions\CreateInstallationToken;
use Perspikapps\LaravelGithubApp\Events\GithubAppInstallationUpdatedEvent;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubAppInstallation;
use Perspikapps\LaravelGithubApp\Models\GithubTarget;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function tokenTestInstallation(?string $privateKey): GithubAppInstallation
{
    Event::fake([GithubAppInstallationUpdatedEvent::class]);

    $app = GithubApp::create([
        'id' => 71001,
        'name' => 'Token App',
        'client_id' => 'client-71001',
        'client_secret' => 'secret',
        'private_key' => $privateKey,
    ]);

    $target = GithubTarget::create([
        'id' => 71001,
        'app_id' => $app->id,
        'github_target_type' => 'organization',
        'github_target_login' => 'acme',
    ]);

    return GithubAppInstallation::create([
        'id' => 71001,
        'target_id' => $target->id,
        'status' => 'active',
    ]);
}

function tokenTestPrivateKey(): string
{
    openssl_pkey_export(openssl_pkey_new(['private_key_bits' => 2048]), $pem);

    return $pem;
}

it('mints a scoped installation token with a signed app JWT', function () {
    $installation = tokenTestInstallation(tokenTestPrivateKey());

    Http::fake([
        'api.github.com/app/installations/71001/access_tokens' => Http::response([
            'token' => 'ghs_scoped',
            'expires_at' => now()->addHour()->toIso8601String(),
        ], 201),
    ]);

    $token = app(CreateInstallationToken::class)->handle($installation, ['repo-b', 'repo-a']);

    expect($token)->toBe('ghs_scoped');

    Http::assertSent(fn (Request $request) => $request->method() === 'POST'
        && $request['repositories'] === ['repo-a', 'repo-b']
        && substr_count(str_replace('Bearer ', '', $request->header('Authorization')[0]), '.') === 2);
});

it('reuses the cached token until it nears expiry', function () {
    $installation = tokenTestInstallation(tokenTestPrivateKey());

    Http::fake([
        'api.github.com/*' => Http::sequence()
            ->push(['token' => 'ghs_first', 'expires_at' => now()->addHour()->toIso8601String()], 201)
            ->push(['token' => 'ghs_second', 'expires_at' => now()->addHour()->toIso8601String()], 201),
    ]);

    $action = app(CreateInstallationToken::class);

    expect($action->handle($installation))->toBe('ghs_first')
        ->and($action->handle($installation))->toBe('ghs_first')
        ->and($action->handle($installation, ['other']))->toBe('ghs_second');

    Http::assertSentCount(2);

    expect(Cache::get('github-app:installation-token:71001:'.sha1('')))
        ->not->toBeNull()
        ->not->toContain('ghs_first');
});

it('fails when the app has no private key', function () {
    $installation = tokenTestInstallation(null);

    app(CreateInstallationToken::class)->handle($installation);
})->throws(RuntimeException::class, 'no app private key');

it('fails when GitHub rejects the token request', function () {
    $installation = tokenTestInstallation(tokenTestPrivateKey());

    Http::fake(['api.github.com/*' => Http::response(['message' => 'Bad credentials'], 401)]);

    app(CreateInstallationToken::class)->handle($installation);
})->throws(RuntimeException::class, 'HTTP 401');

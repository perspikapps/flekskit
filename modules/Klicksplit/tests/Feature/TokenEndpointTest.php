<?php

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

uses(TestCase::class);

function b64u(string $s): string
{
    return rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
}

/** @return array{0: resource, 1: array<string, mixed>} */
function actionsKey(): array
{
    $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    $rsa = openssl_pkey_get_details($key)['rsa'];

    return [$key, ['kty' => 'RSA', 'kid' => 'k1', 'n' => b64u($rsa['n']), 'e' => b64u($rsa['e'])]];
}

function oidcJwt($key, array $claims = []): string
{
    $head = b64u(json_encode(['alg' => 'RS256', 'kid' => 'k1']));
    $body = b64u(json_encode($claims + [
        'iss' => 'https://token.actions.githubusercontent.com',
        'aud' => 'klicksplit',
        'exp' => time() + 300,
        'repository_owner' => 'tomgrv',
    ]));
    openssl_sign("$head.$body", $sig, $key, OPENSSL_ALGO_SHA256);

    return "$head.$body.".b64u($sig);
}

beforeEach(function () {
    Cache::flush();
    [$this->key, $jwk] = actionsKey();
    $app = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    openssl_pkey_export($app, $pem);
    config([
        'klicksplit.app_id' => 123,
        'klicksplit.private_key' => $pem,
        'klicksplit.allowed_callers' => ['tomgrv'],
        'klicksplit.allowed_targets' => ['tomgrv'],
    ]);
    Http::fake([
        'token.actions.githubusercontent.com/*' => Http::response(['keys' => [$jwk]]),
        'api.github.com/app' => Http::response(['slug' => 'klicksplit']),
        'api.github.com/users/tomgrv/installation' => Http::response(['id' => 77]),
        'api.github.com/app/installations/77/access_tokens' => Http::response(['token' => 'ghs_x', 'expires_at' => '2026-01-01T00:00:00Z']),
    ]);
});

it('mints a token for a trusted workflow', function () {
    $this->postJson('/api/klicksplit/token', ['owner' => 'tomgrv', 'repositories' => ['r']], ['Authorization' => 'Bearer '.oidcJwt($this->key)])
        ->assertOk()
        ->assertJson(['token' => 'ghs_x', 'slug' => 'klicksplit']);

    Http::assertSent(fn ($r) => str_ends_with($r->url(), '/access_tokens') && $r['repositories'] === ['r']);
});

it('rejects a missing or forged token', function () {
    $this->postJson('/api/klicksplit/token', ['owner' => 'tomgrv'])->assertUnauthorized();

    [$other] = actionsKey();
    $this->postJson('/api/klicksplit/token', ['owner' => 'tomgrv'], ['Authorization' => 'Bearer '.oidcJwt($other)])->assertUnauthorized();
});

it('rejects the wrong audience and expired tokens', function () {
    foreach ([['aud' => 'other'], ['exp' => time() - 10]] as $claims) {
        $this->postJson('/api/klicksplit/token', ['owner' => 'tomgrv'], ['Authorization' => 'Bearer '.oidcJwt($this->key, $claims)])->assertUnauthorized();
    }
});

it('forbids unknown callers and targets', function () {
    $this->postJson('/api/klicksplit/token', ['owner' => 'tomgrv'], ['Authorization' => 'Bearer '.oidcJwt($this->key, ['repository_owner' => 'evil'])])->assertForbidden();
    $this->postJson('/api/klicksplit/token', ['owner' => 'evil'], ['Authorization' => 'Bearer '.oidcJwt($this->key)])->assertForbidden();
});

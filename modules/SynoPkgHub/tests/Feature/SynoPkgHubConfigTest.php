<?php

use Tests\TestCase;

uses(TestCase::class);

function setSynoPkgHubEnv(string $key, string $value): void
{
    putenv("{$key}={$value}");
    $_ENV[$key] = $value;
    $_SERVER[$key] = $value;
}

function clearSynoPkgHubEnv(string $key): void
{
    putenv($key);
    unset($_ENV[$key], $_SERVER[$key]);
}

beforeEach(function () {
    setSynoPkgHubEnv('SYNOPKGHUB_APP_ID', '123456');
    setSynoPkgHubEnv('SYNOPKGHUB_CLIENT_ID', 'Iv1.synopkghub-client-id');
    setSynoPkgHubEnv('SYNOPKGHUB_CLIENT_SECRET', 'synopkghub-client-secret');
    setSynoPkgHubEnv('SYNOPKGHUB_ENABLED_DOMAIN', 'packages.example.com');
    setSynoPkgHubEnv('SYNOPKGHUB_WEBHOOK_SECRET', 'synopkghub-webhook-secret');
    setSynoPkgHubEnv('SYNOPKGHUB_PRIVATE_KEY', "-----BEGIN RSA PRIVATE KEY-----\nprivate-key\n-----END RSA PRIVATE KEY-----");

    $this->refreshApplication();
});

afterEach(function () {
    clearSynoPkgHubEnv('SYNOPKGHUB_APP_ID');
    clearSynoPkgHubEnv('SYNOPKGHUB_CLIENT_ID');
    clearSynoPkgHubEnv('SYNOPKGHUB_CLIENT_SECRET');
    clearSynoPkgHubEnv('SYNOPKGHUB_ENABLED_DOMAIN');
    clearSynoPkgHubEnv('SYNOPKGHUB_WEBHOOK_SECRET');
    clearSynoPkgHubEnv('SYNOPKGHUB_PRIVATE_KEY');
});

it('loads synopkghub github app config from environment variables', function () {
    expect(config('synopkghub.github-app'))->toMatchArray([
        'app_id' => '123456',
        'client_id' => 'Iv1.synopkghub-client-id',
        'client_secret' => 'synopkghub-client-secret',
        'enabled_domain' => 'packages.example.com',
        'webhook_secret' => 'synopkghub-webhook-secret',
        'private_key' => "-----BEGIN RSA PRIVATE KEY-----\nprivate-key\n-----END RSA PRIVATE KEY-----",
    ]);
});

it('seeds laravel github app config from the synopkghub config', function () {
    expect(config('github-app.app.synopkghub'))->toMatchArray([
        'app_id' => '123456',
        'client_id' => 'Iv1.synopkghub-client-id',
        'client_secret' => 'synopkghub-client-secret',
        'enabled_domain' => 'packages.example.com',
        'webhook_secret' => 'synopkghub-webhook-secret',
        'private_key' => "-----BEGIN RSA PRIVATE KEY-----\nprivate-key\n-----END RSA PRIVATE KEY-----",
    ]);
});

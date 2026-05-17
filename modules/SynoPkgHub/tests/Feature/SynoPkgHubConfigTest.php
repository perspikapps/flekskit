<?php

use Tests\TestCase;

/**
 * SynoPkgHub GitHub App configuration tests.
 */
uses(TestCase::class);

beforeEach(function () {
    collect([
        'SYNOPKGHUB_APP_ID' => '123456',
        'SYNOPKGHUB_CLIENT_ID' => 'Iv1.synopkghub-client-id',
        'SYNOPKGHUB_CLIENT_SECRET' => 'synopkghub-client-secret',
        'SYNOPKGHUB_ENABLED_DOMAIN' => 'packages.example.com',
        'SYNOPKGHUB_WEBHOOK_SECRET' => 'synopkghub-webhook-secret',
        'SYNOPKGHUB_PRIVATE_KEY' => "-----BEGIN RSA PRIVATE KEY-----\nprivate-key\n-----END RSA PRIVATE KEY-----",
    ])->each(function (string $value, string $key): void {
        putenv("{$key}={$value}");
        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
    });

    // Rebuild the application so config values are reloaded from the env vars above.
    $this->refreshApplication();
});

afterEach(function () {
    collect([
        'SYNOPKGHUB_APP_ID',
        'SYNOPKGHUB_CLIENT_ID',
        'SYNOPKGHUB_CLIENT_SECRET',
        'SYNOPKGHUB_ENABLED_DOMAIN',
        'SYNOPKGHUB_WEBHOOK_SECRET',
        'SYNOPKGHUB_PRIVATE_KEY',
    ])->each(function (string $key): void {
        putenv($key);
        unset($_ENV[$key], $_SERVER[$key]);
    });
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

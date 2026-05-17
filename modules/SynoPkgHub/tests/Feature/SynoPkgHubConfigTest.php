<?php

use Tests\TestCase;

/**
 * SynoPkgHub GitHub App configuration tests.
 */
uses(TestCase::class);

const SYNOPKGHUB_TEST_CONFIG = [
    'app_id' => '123456',
    'client_id' => 'Iv1.synopkghub-client-id',
    'client_secret' => 'synopkghub-client-secret',
    'enabled_domain' => 'packages.example.com',
    'webhook_secret' => 'synopkghub-webhook-secret',
    'private_key' => "-----BEGIN RSA PRIVATE KEY-----\nprivate-key\n-----END RSA PRIVATE KEY-----",
];

beforeEach(function () {
    collect([
        'SYNOPKGHUB_APP_ID' => SYNOPKGHUB_TEST_CONFIG['app_id'],
        'SYNOPKGHUB_CLIENT_ID' => SYNOPKGHUB_TEST_CONFIG['client_id'],
        'SYNOPKGHUB_CLIENT_SECRET' => SYNOPKGHUB_TEST_CONFIG['client_secret'],
        'SYNOPKGHUB_ENABLED_DOMAIN' => SYNOPKGHUB_TEST_CONFIG['enabled_domain'],
        'SYNOPKGHUB_WEBHOOK_SECRET' => SYNOPKGHUB_TEST_CONFIG['webhook_secret'],
        'SYNOPKGHUB_PRIVATE_KEY' => SYNOPKGHUB_TEST_CONFIG['private_key'],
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
    expect(config('synopkghub.github-app'))->toMatchArray(SYNOPKGHUB_TEST_CONFIG);
});

it('seeds laravel github app config from the synopkghub config', function () {
    expect(config('github-app.app.synopkghub'))->toMatchArray(SYNOPKGHUB_TEST_CONFIG);
});

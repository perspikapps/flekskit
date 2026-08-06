<?php

use Modules\SynoPkgHub\Actions\SeedGithubAppConfig;
use Tests\TestCase;

/**
 * SynoPkgHub GitHub App configuration tests.
 */
uses(TestCase::class);

beforeEach(function () {
    $this->synoPkgHubGithubAppConfig = [
        'app_id' => '123456',
        'client_id' => 'Iv1.synopkghub-client-id',
        'client_secret' => 'synopkghub-client-secret',
        'enabled_domain' => 'packages.example.com',
        'webhook_secret' => 'synopkghub-webhook-secret',
        'private_key' => "-----BEGIN RSA PRIVATE KEY-----\nprivate-key\n-----END RSA PRIVATE KEY-----",
    ];

    collect([
        'SYNOPKGHUB_APP_ID' => $this->synoPkgHubGithubAppConfig['app_id'],
        'SYNOPKGHUB_APP_CLIENT_ID' => $this->synoPkgHubGithubAppConfig['client_id'],
        'SYNOPKGHUB_APP_CLIENT_SECRET' => $this->synoPkgHubGithubAppConfig['client_secret'],
        'SYNOPKGHUB_APP_ENABLED_DOMAIN' => $this->synoPkgHubGithubAppConfig['enabled_domain'],
        'SYNOPKGHUB_APP_WEBHOOK_SECRET' => $this->synoPkgHubGithubAppConfig['webhook_secret'],
        'SYNOPKGHUB_APP_PRIVATE_KEY' => $this->synoPkgHubGithubAppConfig['private_key'],
    ])->each(function (string $value, string $key): void {
        putenv("{$key}={$value}");
        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
    });

    // Re-evaluate the module config file against the env vars set above.
    // refreshApplication() would reload the project .env on top of them —
    // Dotenv rewrites variables it has already loaded once — so the config
    // file is required directly instead.
    config(['synopkghub' => require __DIR__.'/../../config/synopkghub.php']);

    (new SeedGithubAppConfig)->handle();
});

afterEach(function () {
    collect([
        'SYNOPKGHUB_APP_ID',
        'SYNOPKGHUB_APP_CLIENT_ID',
        'SYNOPKGHUB_APP_CLIENT_SECRET',
        'SYNOPKGHUB_APP_ENABLED_DOMAIN',
        'SYNOPKGHUB_APP_WEBHOOK_SECRET',
        'SYNOPKGHUB_APP_PRIVATE_KEY',
    ])->each(function (string $key): void {
        putenv($key);
        unset($_ENV[$key], $_SERVER[$key]);
    });
});

it('loads synopkghub github app config from environment variables', function () {
    expect(config('synopkghub.github-app'))->toMatchArray($this->synoPkgHubGithubAppConfig);
});

it('seeds laravel github app config from the synopkghub config', function () {
    expect(config('github-app.app.synopkghub'))->toMatchArray($this->synoPkgHubGithubAppConfig);
});

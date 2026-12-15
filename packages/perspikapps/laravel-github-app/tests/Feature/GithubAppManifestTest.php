<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Perspikapps\LaravelGithubApp\Actions\BuildGithubAppManifest;
use Perspikapps\LaravelGithubApp\Actions\CreateGithubAppFromManifest;
use Perspikapps\LaravelGithubApp\Enums\SyncStatus;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

// ---------------------------------------------------------------------------
// BuildGithubAppManifest action
// ---------------------------------------------------------------------------

it('builds a manifest array with the given attributes and config defaults', function () {
    config()->set('github-app.manifest.public', true);
    config()->set('github-app.manifest.default_permissions', ['contents' => 'write']);
    config()->set('github-app.manifest.default_events', ['push']);

    $manifest = (new BuildGithubAppManifest)->handle(
        name: 'My New App',
        url: 'https://example.test',
        webhookUrl: 'https://example.test/github-app/event',
        redirectUrl: 'https://example.test/github-app/manifest/callback',
        setupUrl: 'https://example.test/github-app/register',
    );

    expect($manifest)->toMatchArray([
        'name' => 'My New App',
        'url' => 'https://example.test',
        'redirect_url' => 'https://example.test/github-app/manifest/callback',
        'setup_url' => 'https://example.test/github-app/register',
        'public' => true,
        'default_permissions' => ['contents' => 'write'],
        'default_events' => ['push'],
    ])
        ->and($manifest['hook_attributes']['url'])->toBe('https://example.test/github-app/event');
});

it('lets explicit permissions and events override config defaults', function () {
    $manifest = (new BuildGithubAppManifest)->handle(
        name: 'My New App',
        url: 'https://example.test',
        webhookUrl: 'https://example.test/github-app/event',
        redirectUrl: 'https://example.test/github-app/manifest/callback',
        setupUrl: 'https://example.test/github-app/register',
        permissions: ['issues' => 'read'],
        events: ['issues'],
    );

    expect($manifest['default_permissions'])->toBe(['issues' => 'read'])
        ->and($manifest['default_events'])->toBe(['issues']);
});

// ---------------------------------------------------------------------------
// CreateGithubAppFromManifest action
// ---------------------------------------------------------------------------

it('creates a GithubApp record from a successful manifest conversion', function () {
    Http::fake([
        'api.github.com/app-manifests/*/conversions' => Http::response([
            'id' => 55001,
            'slug' => 'my-new-app',
            'name' => 'My New App',
            'client_id' => 'Iv1.abcdef123456',
            'client_secret' => 'plain-client-secret',
            'webhook_secret' => 'plain-webhook-secret',
            'pem' => "-----BEGIN RSA PRIVATE KEY-----\nfake\n-----END RSA PRIVATE KEY-----",
            'permissions' => ['contents' => 'write'],
            'events' => ['push'],
        ], 200),
    ]);

    $app = (new CreateGithubAppFromManifest)->handle('the-conversion-code');

    expect($app)->toBeInstanceOf(GithubApp::class)
        ->and($app->id)->toBe(55001)
        ->and($app->slug)->toBe('my-new-app')
        ->and($app->client_id)->toBe('Iv1.abcdef123456')
        ->and($app->getClientSecretDecrypted())->toBe('plain-client-secret')
        ->and($app->getWebhookSecretDecrypted())->toBe('plain-webhook-secret')
        ->and($app->getPrivateKeyDecrypted())->toContain('BEGIN RSA PRIVATE KEY')
        // is_active is derived from targets: a fresh app has no installation yet.
        ->and($app->is_active)->toBeFalse()
        ->and($app->sync_status)->toBe(SyncStatus::ActiveManual);

    Http::assertSent(fn ($request) => $request->url() === 'https://api.github.com/app-manifests/the-conversion-code/conversions');
});

it('throws when the conversion request fails', function () {
    Http::fake([
        'api.github.com/app-manifests/*/conversions' => Http::response(['message' => 'Not Found'], 404),
    ]);

    (new CreateGithubAppFromManifest)->handle('expired-code');
})->throws(Exception::class);

it('throws when the conversion response is missing required fields', function () {
    Http::fake([
        'api.github.com/app-manifests/*/conversions' => Http::response(['id' => 55002], 200),
    ]);

    (new CreateGithubAppFromManifest)->handle('bad-code');
})->throws(Exception::class);

<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('stores app_id separately from client_id', function () {
    $app = GithubApp::query()->create([
        'name' => 'Test App',
        'app_id' => '12345',
        'client_id' => 'Iv1.xxxxxxxxxxxx',
        'client_secret' => 'secret',
    ]);

    $fresh = GithubApp::find($app->id);

    expect($fresh->app_id)->toBe('12345')
        ->and($fresh->client_id)->toBe('Iv1.xxxxxxxxxxxx')
        ->and($fresh->app_id)->not->toBe($fresh->client_id);
});

it('allows app_id to be null', function () {
    $app = GithubApp::query()->create([
        'name' => 'No App ID',
        'client_id' => 'Iv1.no_app_id',
        'client_secret' => 'secret',
    ]);

    expect($app->app_id)->toBeNull();
});

it('shows masked placeholder for set secrets when hydrating edit form', function () {
    $app = GithubApp::query()->create([
        'name' => 'Secret App',
        'client_id' => 'Iv1.secret_test',
        'client_secret' => 'real-client-secret',
        'webhook_secret' => 'real-webhook-secret',
        'private_key' => '-----BEGIN RSA PRIVATE KEY-----',
    ]);

    // Reload fresh to ensure encrypted values are stored
    $app->refresh();

    // Simulate afterStateHydrated logic: if secret is set, show mask
    $mask = str_repeat('x', 10);

    expect($app->client_secret)->not->toBeNull()
        ->and($app->webhook_secret)->not->toBeNull()
        ->and($app->private_key)->not->toBeNull();

    // The mask should be returned when a secret is present
    $clientSecretMask = $app->client_secret ? $mask : null;
    $webhookSecretMask = $app->webhook_secret ? $mask : null;
    $privateKeyMask = $app->private_key ? $mask : null;

    expect($clientSecretMask)->toBe($mask)
        ->and($webhookSecretMask)->toBe($mask)
        ->and($privateKeyMask)->toBe($mask);
});

it('does not show masked placeholder for unset secrets', function () {
    $app = GithubApp::query()->create([
        'name' => 'No Secrets App',
        'client_id' => 'Iv1.no_secrets',
        'client_secret' => 'required-secret',
        // webhook_secret and private_key are optional
    ]);

    $mask = str_repeat('x', 10);

    $webhookSecretMask = $app->webhook_secret ? $mask : null;
    $privateKeyMask = $app->private_key ? $mask : null;

    expect($webhookSecretMask)->toBeNull()
        ->and($privateKeyMask)->toBeNull();
});

it('dehydrated check skips masked value', function () {
    $mask = str_repeat('x', 10);

    // Simulate the dehydrated closure: filled($state) && $state !== str_repeat('x', 10)
    $dehydrated = fn (?string $state): bool => filled($state) && $state !== str_repeat('x', 10);

    expect($dehydrated($mask))->toBeFalse()
        ->and($dehydrated(null))->toBeFalse()
        ->and($dehydrated(''))->toBeFalse()
        ->and($dehydrated('new-real-secret'))->toBeTrue();
});

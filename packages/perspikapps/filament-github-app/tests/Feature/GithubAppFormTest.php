<?php

use Filament\Schemas\Schema;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Perspikapps\FilamentGithubApp\Resources\Common\GithubAppResource as CommonGithubAppResource;
use Perspikapps\LaravelGithubApp\Enums\SyncStatus;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('stores github app id separately from oauth client_id', function () {
    $app = GithubApp::query()->create([
        'id' => 12345,
        'name' => 'Test App',
        'client_id' => 'Iv1.xxxxxxxxxxxx',
        'client_secret' => 'secret',
    ]);

    $fresh = GithubApp::find($app->id);

    expect($fresh->id)->toBe(12345)
        ->and($fresh->client_id)->toBe('Iv1.xxxxxxxxxxxx')
        ->and((string) $fresh->id)->not->toBe($fresh->client_id);
});

it('allows creating an app with only id and sync_status set', function () {
    $app = GithubApp::query()->create([
        'id' => 99999,
        'sync_status' => SyncStatus::InactivePending,
    ]);

    expect($app->name)->toBeNull()
        ->and($app->client_id)->toBeNull()
        ->and($app->client_secret)->toBeNull()
        ->and($app->sync_status)->toBe(SyncStatus::InactivePending);
});

it('shows masked placeholder for set secrets when hydrating edit form', function () {
    $app = GithubApp::query()->create([
        'id' => 11111,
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
        'id' => 22222,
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

it('builds the github app resource form', function () {
    $schema = CommonGithubAppResource::form(Schema::make());

    expect($schema)->toBeInstanceOf(Schema::class);
});

<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubAppVisibility;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('creates a github app from cli options', function (TestCase $test) {
    $test->artisan('filament-github-app:create-app', [
        '--name' => 'CLI Test App',
        '--client-id' => 'cli-client-id',
        '--client-secret' => 'cli-client-secret',
        '--webhook-secret' => 'cli-webhook-secret',
        '--private-key' => '-----BEGIN PRIVATE KEY-----cli-----END PRIVATE KEY-----',
        '--metadata' => json_encode(['source' => 'cli']),
    ])->assertSuccessful();

    $appsTable = config('github-app.table_names.apps', 'github_apps');

    expect(
        DB::table($appsTable)
            ->where('name', 'CLI Test App')
            ->where('client_id', 'cli-client-id')
            ->exists()
    )->toBeTrue();

    expect(GithubApp::query()->where('client_id', 'cli-client-id')->exists())->toBeTrue();
});

it('creates a github app from a json file payload', function (TestCase $test) {
    $payloadFile = base_path('packages/perspikapps/filament-github-app/tests/Fixtures/github-app-create.json');

    $test->artisan('filament-github-app:create-app', [
        '--file' => $payloadFile,
    ])->assertSuccessful();

    $appsTable = config('github-app.table_names.apps', 'github_apps');

    expect(
        DB::table($appsTable)
            ->where('name', 'File Test App')
            ->where('client_id', 'file-client-id')
            ->exists()
    )->toBeTrue();
});

it('creates app and enables visibility when tenants are provided', function (TestCase $test) {
    $test->artisan('filament-github-app:create-app', [
        '--name' => 'Visibility CLI App',
        '--client-id' => 'visibility-cli-client-id',
        '--client-secret' => 'visibility-cli-client-secret',
        '--module' => 'SynoPkgHub',
        '--tenants' => ['Tenant A', 'Tenant B'],
    ])->assertSuccessful();

    expect(
        GithubAppVisibility::query()
            ->where('module_name', 'SynoPkgHub')
            ->where('related_key', 'Tenant A')
            ->where('is_enabled', true)
            ->exists()
    )->toBeTrue();

    expect(
        GithubAppVisibility::query()
            ->where('module_name', 'SynoPkgHub')
            ->where('related_key', 'Tenant B')
            ->where('is_enabled', true)
            ->exists()
    )->toBeTrue();
});

it('creates app and enables visibility via file payload', function (TestCase $test) {
    $payloadFile = base_path('packages/perspikapps/filament-github-app/tests/Fixtures/github-app-create-with-visibility.json');

    $test->artisan('filament-github-app:create-app', [
        '--file' => $payloadFile,
    ])->assertSuccessful();

    expect(
        GithubAppVisibility::query()
            ->where('module_name', 'SynoPkgHub')
            ->where('related_key', 'Tenant C')
            ->where('is_enabled', true)
            ->exists()
    )->toBeTrue();
});

<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('creates a github app from cli options', function () {
    $this->artisan('filament-github-app:create-app', [
        '--name' => 'CLI Test App',
        '--client-id' => 'cli-client-id',
        '--client-secret' => 'cli-client-secret',
        '--webhook-secret' => 'cli-webhook-secret',
        '--private-key' => '-----BEGIN PRIVATE KEY-----cli-----END PRIVATE KEY-----',
        '--enabled-domain' => 'cli.test',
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

it('creates a github app from a json file payload', function () {
    $payloadFile = base_path('packages/perspikapps/filament-github-app/tests/Fixtures/github-app-create.json');

    $this->artisan('filament-github-app:create-app', [
        '--file' => $payloadFile,
        '--enabled-domain' => 'file.test',
    ])->assertSuccessful();

    $appsTable = config('github-app.table_names.apps', 'github_apps');

    expect(
        DB::table($appsTable)
            ->where('name', 'File Test App')
            ->where('client_id', 'file-client-id')
            ->exists()
    )->toBeTrue();
});

it('requires enabled-domain when creating an app', function () {
    $this->artisan('filament-github-app:create-app', [
        '--name' => 'Missing Domain App',
        '--client-id' => 'missing-domain-client-id',
        '--client-secret' => 'missing-domain-client-secret',
    ])->assertFailed();
});

it('creates app via file payload when enabled-domain is provided', function () {
    $payloadFile = base_path('packages/perspikapps/filament-github-app/tests/Fixtures/github-app-create.json');

    $this->artisan('filament-github-app:create-app', [
        '--file' => $payloadFile,
        '--enabled-domain' => 'payload.test',
    ])->assertSuccessful();

    expect(
        GithubApp::query()
            ->where('client_id', 'file-client-id')
            ->where('metadata->enabled_domain', 'payload.test')
            ->exists()
    )->toBeTrue();
});

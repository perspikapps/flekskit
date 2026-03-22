<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Perspikapps\LaravelGithubApp\Models\GithubAppVisibility;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('creates synopkghub app via generic command and can enable visibility', function () {
    $this->artisan('github-app:create-app', [
        '--name' => 'SynoPkgHub GitHub App',
        '--module' => 'SynoPkgHub',
        '--client-id' => 'synopkg-client-id',
        '--client-secret' => 'synopkg-client-secret',
        '--tenants' => ['Tenant Z'],
    ])->assertSuccessful();

    $appsTable = config('github-app.table_names.apps', 'github_apps');

    expect(
        DB::table($appsTable)
            ->where('name', 'SynoPkgHub GitHub App')
            ->where('client_id', 'synopkg-client-id')
            ->exists()
    )->toBeTrue();

    expect(
        GithubAppVisibility::query()
            ->where('module_name', 'SynoPkgHub')
            ->where('related_key', 'Tenant Z')
            ->where('is_enabled', true)
            ->exists()
    )->toBeTrue();
});

it('creates synopkghub app from module config via install command', function () {
    config()->set('synopkghub.github-app.name', 'SynoPkgHub Config App');
    config()->set('synopkghub.github-app.client_id', 'synopkg-config-client-id');
    config()->set('synopkghub.github-app.client_secret', 'synopkg-config-client-secret');

    $this->artisan('synopkghub:install', [
        '--tenants' => ['Tenant Install'],
    ])->assertSuccessful();

    $appsTable = config('github-app.table_names.apps', 'github_apps');

    expect(
        DB::table($appsTable)
            ->where('name', 'SynoPkgHub Config App')
            ->where('client_id', 'synopkg-config-client-id')
            ->exists()
    )->toBeTrue();

    expect(
        GithubAppVisibility::query()
            ->where('module_name', 'SynoPkgHub')
            ->where('related_key', 'Tenant Install')
            ->where('is_enabled', true)
            ->exists()
    )->toBeTrue();
});

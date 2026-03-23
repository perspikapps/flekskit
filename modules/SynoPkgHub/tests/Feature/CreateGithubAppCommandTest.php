<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('creates synopkghub app via generic command with enabled domain', function () {
    $this->artisan('github-app:create-app', [
        '--name' => 'SynoPkgHub GitHub App',
        '--client-id' => 'synopkg-client-id',
        '--client-secret' => 'synopkg-client-secret',
        '--enabled-domain' => 'synopkghub.test',
    ])->assertSuccessful();

    $appsTable = config('github-app.table_names.apps', 'github_apps');

    expect(
        DB::table($appsTable)
            ->where('name', 'SynoPkgHub GitHub App')
            ->where('client_id', 'synopkg-client-id')
            ->exists()
    )->toBeTrue();

    expect(
        DB::table($appsTable)
            ->where('client_id', 'synopkg-client-id')
            ->where('metadata', 'like', '%"enabled_domain":"synopkghub.test"%')
            ->exists()
    )->toBeTrue();
});

it('creates synopkghub app from module config via install command', function () {
    config()->set('synopkghub.github-app.name', 'SynoPkgHub Config App');
    config()->set('synopkghub.github-app.client_id', 'synopkg-config-client-id');
    config()->set('synopkghub.github-app.client_secret', 'synopkg-config-client-secret');
    config()->set('synopkghub.github-app.enabled_domain', 'config.synopkghub.test');

    $this->artisan('synopkghub:install')->assertSuccessful();

    $appsTable = config('github-app.table_names.apps', 'github_apps');

    expect(
        DB::table($appsTable)
            ->where('name', 'SynoPkgHub Config App')
            ->where('client_id', 'synopkg-config-client-id')
            ->exists()
    )->toBeTrue();

    expect(
        DB::table($appsTable)
            ->where('client_id', 'synopkg-config-client-id')
            ->where('metadata', 'like', '%"enabled_domain":"config.synopkghub.test"%')
            ->exists()
    )->toBeTrue();
});

<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppResource as AdminGithubAppResource;
use Perspikapps\FilamentGithubApp\Resources\User\GithubAppResource;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('lists only apps visible for current domain in user panel', function () {
    config()->set('app.url', 'https://user-panel.test');

    $visibleForCurrentDomain = GithubApp::query()->create([
        'name' => 'Visible App',
        'client_id' => 'visible-app-id',
        'client_secret' => 'visible-secret',
        'metadata' => ['enabled_domain' => 'user-panel.test'],
    ]);

    $visibleForOtherDomain = GithubApp::query()->create([
        'name' => 'Other Domain App',
        'client_id' => 'other-domain-app-id',
        'client_secret' => 'other-domain-secret',
        'metadata' => ['enabled_domain' => 'other-domain.test'],
    ]);

    $missingDomain = GithubApp::query()->create([
        'name' => 'Missing Domain App',
        'client_id' => 'missing-domain-app-id',
        'client_secret' => 'missing-domain-secret',
        'metadata' => [],
    ]);

    $this->app['request']->server->set('HTTP_HOST', 'user-panel.test');

    $resultIds = GithubAppResource::getEloquentQuery()->pluck('id')->all();

    expect($resultIds)->toContain($visibleForCurrentDomain->id);
    expect($resultIds)->not->toContain($visibleForOtherDomain->id);
    expect($resultIds)->not->toContain($missingDomain->id);
});

it('lists all apps in admin panel even when not visible for current domain', function () {
    config()->set('app.url', 'https://admin.test');

    $appForCurrentDomain = GithubApp::query()->create([
        'name' => 'Current Domain App',
        'client_id' => 'admin-current-domain-app-id',
        'client_secret' => 'admin-current-domain-secret',
        'metadata' => ['enabled_domain' => 'admin.test'],
    ]);

    $appForOtherDomain = GithubApp::query()->create([
        'name' => 'Other Domain App',
        'client_id' => 'admin-other-domain-app-id',
        'client_secret' => 'admin-other-domain-secret',
        'metadata' => ['enabled_domain' => 'other-admin-domain.test'],
    ]);

    $this->app['request']->server->set('HTTP_HOST', 'admin.test');

    $resultIds = AdminGithubAppResource::getEloquentQuery()->pluck('id')->all();

    expect($resultIds)->toContain($appForCurrentDomain->id);
    expect($resultIds)->toContain($appForOtherDomain->id);
});

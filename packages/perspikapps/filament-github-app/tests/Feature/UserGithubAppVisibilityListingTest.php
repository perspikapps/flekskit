<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppResource as AdminGithubAppResource;
use Perspikapps\FilamentGithubApp\Resources\User\GithubAppResource;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('lists all apps in user panel', function () {
    $appA = GithubApp::query()->create([
        'id' => 1001,
        'name' => 'App A',
        'client_id' => 'app-a-id',
        'client_secret' => 'app-a-secret',
    ]);

    $appB = GithubApp::query()->create([
        'id' => 1002,
        'name' => 'App B',
        'client_id' => 'app-b-id',
        'client_secret' => 'app-b-secret',
    ]);

    $resultIds = GithubAppResource::getEloquentQuery()->pluck('id')->all();

    expect($resultIds)->toContain($appA->id);
    expect($resultIds)->toContain($appB->id);
});

it('lists all apps in admin panel', function () {
    $appA = GithubApp::query()->create([
        'id' => 2001,
        'name' => 'App A',
        'client_id' => 'admin-app-a-id',
        'client_secret' => 'admin-app-a-secret',
    ]);

    $appB = GithubApp::query()->create([
        'id' => 2002,
        'name' => 'App B',
        'client_id' => 'admin-app-b-id',
        'client_secret' => 'admin-app-b-secret',
    ]);

    $resultIds = AdminGithubAppResource::getEloquentQuery()->pluck('id')->all();

    expect($resultIds)->toContain($appA->id);
    expect($resultIds)->toContain($appB->id);
});

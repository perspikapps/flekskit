<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppResource as AdminGithubAppResource;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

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

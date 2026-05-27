<?php

use App\Models\Team;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppResource as AdminGithubAppResource;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppVisibilityResource as AdminGithubAppVisibilityResource;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubAppVisibility;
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

it('admin visibility resource returns all visibility records', function () {
    $app = GithubApp::query()->create([
        'id' => 2010,
        'name' => 'Vis App',
        'client_id' => 'vis-app-id',
        'client_secret' => 'vis-app-secret',
    ]);

    $teamA = Team::factory()->create(['name' => 'Team A']);
    $teamB = Team::factory()->create(['name' => 'Team B']);

    GithubAppVisibility::create([
        'github_app_id' => $app->id,
        'tenant_type' => (new Team)->getMorphClass(),
        'tenant_id' => $teamA->id,
        'enabled' => true,
    ]);

    GithubAppVisibility::create([
        'github_app_id' => $app->id,
        'tenant_type' => (new Team)->getMorphClass(),
        'tenant_id' => $teamB->id,
        'enabled' => false,
    ]);

    $query = AdminGithubAppVisibilityResource::getEloquentQuery();
    $tenantIds = $query->pluck('tenant_id')->all();

    expect($tenantIds)->toContain($teamA->id)
        ->and($tenantIds)->toContain($teamB->id);
});

it('admin visibility resource model is GithubAppVisibility', function () {
    expect(AdminGithubAppVisibilityResource::getModel())->toBe(GithubAppVisibility::class);
});

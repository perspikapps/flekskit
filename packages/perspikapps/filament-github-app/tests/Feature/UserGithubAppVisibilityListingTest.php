<?php

use App\Models\Team;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Perspikapps\FilamentGithubApp\Resources\User\GithubAppResource;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubAppVisibility;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('lists only enabled apps visible to current tenant', function () {
    config()->set('github-app.visibility.related_key_field', 'name');

    $tenantA = Team::factory()->create(['name' => 'Tenant A']);
    $tenantB = Team::factory()->create(['name' => 'Tenant B']);

    $visibleForTenantA = GithubApp::query()->create([
        'name' => 'Visible App',
        'client_id' => 'visible-app-id',
        'client_secret' => 'visible-secret',
    ]);

    $visibleForTenantB = GithubApp::query()->create([
        'name' => 'Other Tenant App',
        'client_id' => 'other-tenant-app-id',
        'client_secret' => 'other-tenant-secret',
    ]);

    $disabledForTenantA = GithubApp::query()->create([
        'name' => 'Disabled App',
        'client_id' => 'disabled-app-id',
        'client_secret' => 'disabled-secret',
    ]);

    GithubAppVisibility::query()->create([
        'github_app_id' => $visibleForTenantA->id,
        'module_name' => 'SynoPkgHub',
        'related_key' => $tenantA->name,
        'is_enabled' => true,
    ]);

    GithubAppVisibility::query()->create([
        'github_app_id' => $visibleForTenantB->id,
        'module_name' => 'SynoPkgHub',
        'related_key' => $tenantB->name,
        'is_enabled' => true,
    ]);

    GithubAppVisibility::query()->create([
        'github_app_id' => $disabledForTenantA->id,
        'module_name' => 'SynoPkgHub',
        'related_key' => $tenantA->name,
        'is_enabled' => false,
    ]);

    Filament::shouldReceive('getTenant')
        ->once()
        ->andReturn($tenantA);

    $resultIds = GithubAppResource::getEloquentQuery()->pluck('id')->all();

    expect($resultIds)->toContain($visibleForTenantA->id);
    expect($resultIds)->not->toContain($visibleForTenantB->id);
    expect($resultIds)->not->toContain($disabledForTenantA->id);
});

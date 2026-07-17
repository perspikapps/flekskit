<?php

use Filament\Panel;
use Perspikapps\FilamentGithubApp\FilamentGithubAppPlugin;
use Perspikapps\FilamentGithubApp\Pages\GithubConnectionsPage;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppInstallationResource;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppResource;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppVisibilityResource;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubRepositoryResource;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubTargetResource;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubWebhookLogResource;
use Tests\TestCase;

uses(TestCase::class);

it('registers admin resources', function () {
    $plugin = new FilamentGithubAppPlugin;

    $panel = Mockery::mock(Panel::class);
    $panel->shouldReceive('getId')->once()->andReturn('admin');
    $panel->shouldReceive('resources')
        ->once()
        ->with([
            GithubAppResource::class,
            GithubTargetResource::class,
            GithubAppInstallationResource::class,
            GithubRepositoryResource::class,
            GithubWebhookLogResource::class,
            GithubAppVisibilityResource::class,
        ])
        ->andReturnSelf();

    $plugin->register($panel);
});

it('registers connections page on non-admin panels', function () {
    $plugin = new FilamentGithubAppPlugin;

    $panel = Mockery::mock(Panel::class);
    $panel->shouldReceive('getId')->once()->andReturn('app');
    $panel->shouldReceive('pages')
        ->once()
        ->with([GithubConnectionsPage::class])
        ->andReturnSelf();

    $plugin->register($panel);
});

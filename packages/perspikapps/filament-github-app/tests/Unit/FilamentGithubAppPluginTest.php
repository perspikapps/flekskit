<?php

use Filament\Panel;
use Perspikapps\FilamentGithubApp\FilamentGithubAppPlugin;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppInstallResource;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppResource;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubWebhookLogResource;
use Perspikapps\FilamentGithubApp\Resources\User\GithubAppInstallResource as UserGithubAppInstallResource;
use Perspikapps\FilamentGithubApp\Resources\User\GithubAppResource as UserGithubAppResource;
use Perspikapps\FilamentGithubApp\Resources\User\GithubWebhookLogResource as UserGithubWebhookLogResource;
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
            GithubAppInstallResource::class,
            GithubWebhookLogResource::class,
        ])
        ->andReturnSelf();

    $plugin->register($panel);
});

it('registers user resources on non admin panels', function () {
    $plugin = new FilamentGithubAppPlugin;

    $panel = Mockery::mock(Panel::class);
    $panel->shouldReceive('getId')->once()->andReturn('app');
    $panel->shouldReceive('resources')
        ->once()
        ->with([
            UserGithubAppResource::class,
            UserGithubAppInstallResource::class,
            UserGithubWebhookLogResource::class,
        ])
        ->andReturnSelf();

    $plugin->register($panel);
});

<?php

namespace Modules\Kontext\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Modules\Kontext\Listeners\DeployOnGithubRelease;
use Perspikapps\LaravelGithubApp\Events\GithubReleaseEvent;

class EventServiceProvider extends ServiceProvider
{
    /**
     * @var array<string, array<int, string>>
     */
    protected $listen = [
        GithubReleaseEvent::class => [
            DeployOnGithubRelease::class,
        ],
    ];

    /**
     * @var bool
     */
    protected static $shouldDiscoverEvents = false;

    protected function configureEmailVerification(): void
    {
        //
    }
}

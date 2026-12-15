<?php

namespace Modules\KlickSplit\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Modules\KlickSplit\Listeners\HandlePullRequest;
use Modules\KlickSplit\Listeners\HandlePush;
use Perspikapps\LaravelGithubApp\Events\GithubPullRequestEvent;
use Perspikapps\LaravelGithubApp\Events\GithubPushEvent;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event handler mappings for the module.
     *
     * @var array<string, array<int, string>>
     */
    protected $listen = [
        GithubPushEvent::class => [
            HandlePush::class,
        ],
        GithubPullRequestEvent::class => [
            HandlePullRequest::class,
        ],
    ];

    /**
     * Indicates if events should be discovered.
     *
     * @var bool
     */
    protected static $shouldDiscoverEvents = false;

    /**
     * Configure the proper event listeners for email verification.
     */
    protected function configureEmailVerification(): void
    {
        //
    }
}

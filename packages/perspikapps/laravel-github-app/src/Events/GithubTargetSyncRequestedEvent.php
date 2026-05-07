<?php

/**
 * GithubTargetSyncRequested
 *
 * @description Fired whenever a GitHub App record is saved (via the admin UI or the
 *              CLI sync command), signalling that the app's OAuth targets should be
 *              re-synced from GitHub.
 */

namespace Perspikapps\LaravelGithubApp\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Perspikapps\LaravelGithubApp\Models\GithubApp;

class GithubTargetSyncRequestedEvent
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * The GitHub App whose targets should be synced.
     */
    public GithubApp $app;

    /**
     * Create a new event instance.
     */
    public function __construct(GithubApp $app)
    {
        $this->app = $app;
    }
}

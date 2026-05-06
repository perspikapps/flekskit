<?php

/**
 * AppInstallationSyncRequested
 *
 * @description Fired whenever a GitHub App record is saved via the admin edit page,
 *              signalling that installation data should be re-synced.
 */

namespace Perspikapps\LaravelGithubApp\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Perspikapps\LaravelGithubApp\Models\GithubApp;

class AppInstallationSyncRequested
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * The GitHub App whose installations should be synced.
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

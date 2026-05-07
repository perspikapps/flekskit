<?php

/**
 * GithubRepositorySyncRequested
 *
 * @description Fired whenever a GitHub Installation record is saved via the admin UI,
 *              signalling that the installation's repositories should be re-synced
 *              from GitHub.
 */

namespace Perspikapps\LaravelGithubApp\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Perspikapps\LaravelGithubApp\Models\GithubAppInstallation;

class GithubRepositorySyncRequestedEvent
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * The GitHub Installation whose repositories should be synced.
     */
    public GithubAppInstallation $installation;

    /**
     * Create a new event instance.
     */
    public function __construct(GithubAppInstallation $installation)
    {
        $this->installation = $installation;
    }
}

<?php

/**
 * GithubAppInstallationUpdatedEvent
 *
 * @description Fired whenever a GitHub App installation record is updated (via the admin UI or the
 *              CLI sync command), signalling that the app's OAuth targets should be
 *              re-synced from GitHub.
 */

namespace Perspikapps\LaravelGithubApp\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Perspikapps\LaravelGithubApp\Models\GithubAppInstallation;

class GithubAppInstallationUpdatedEvent
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * The GitHub App installation whose targets should be synced.
     */
    public GithubAppInstallation $appInstallation;

    /**
     * Create a new event instance.
     */
    public function __construct(GithubAppInstallation $appInstallation)
    {
        $this->appInstallation = $appInstallation;
    }
}

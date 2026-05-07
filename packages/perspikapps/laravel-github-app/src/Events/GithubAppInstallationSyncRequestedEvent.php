<?php

/**
 * GithubAppInstallationSyncRequested
 *
 * @description Fired whenever a GitHub Target record is saved via the admin UI,
 *              signalling that the target's GitHub App installations should be
 *              re-synced from GitHub.
 */

namespace Perspikapps\LaravelGithubApp\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Perspikapps\LaravelGithubApp\Models\GithubTarget;

class GithubAppInstallationSyncRequestedEvent
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * The GitHub Target whose installations should be synced.
     */
    public GithubTarget $target;

    /**
     * Create a new event instance.
     */
    public function __construct(GithubTarget $target)
    {
        $this->target = $target;
    }
}

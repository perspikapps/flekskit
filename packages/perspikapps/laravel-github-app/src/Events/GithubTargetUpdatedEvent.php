<?php

/**
 * GithubTargetUpdatedEvent
 *
 * @description Fired whenever a GitHub target record is updated (via the admin UI or the
 *              CLI sync command), signalling that the target's data should be
 *              re-synced from GitHub.
 */

namespace Perspikapps\LaravelGithubApp\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Perspikapps\LaravelGithubApp\Models\GithubTarget;

class GithubTargetUpdatedEvent
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * The GitHub target whose data should be refreshed.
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

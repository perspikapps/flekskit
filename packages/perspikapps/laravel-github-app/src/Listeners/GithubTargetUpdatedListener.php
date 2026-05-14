<?php

/**
 * TargetUpdatedEventListener
 *
 * @description Listener that synchronises GitHub App targets when
 *              `target` webhook events arrive.  Delegates to the
 *              RefreshTargetInstallations action which contains the core logic.
 *
 *              Supported actions (via RefreshTargetInstallations):
 *                - created   : create or restore a GithubAppInstallation.
 *                - deleted   : soft-delete the GithubAppInstallation and its repos.
 *                - edited    : update installation metadata / permissions.
 *                - suspend   : mark status=suspended.
 *                - unsuspend : mark status=active.
 */

namespace Perspikapps\LaravelGithubApp\Listeners;

use Perspikapps\LaravelGithubApp\Actions\RefreshTargetInstallations;
use Perspikapps\LaravelGithubApp\Events\GithubTargetUpdatedEvent;

class GithubTargetUpdatedListener
{
    private RefreshTargetInstallations $handler;

    /**
     * @param  RefreshTargetInstallations  $handler  Action containing the installation logic.
     */
    public function __construct(RefreshTargetInstallations $handler)
    {
        $this->handler = $handler;
    }

    /**
     * Handle the target updated event.
     */
    public function handle(GithubTargetUpdatedEvent $event): void
    {
        $this->handler->handle($event->target);
    }
}

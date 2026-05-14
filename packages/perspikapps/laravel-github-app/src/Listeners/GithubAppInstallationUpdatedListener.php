<?php

/**
 * InstallationEventListener
 *
 * @description Listener that synchronises GitHub App installations when
 *              `installation` webhook events arrive.  Delegates to the
 *              HandleInstallation action which contains the core logic.
 *
 *              Supported actions (via HandleInstallation):
 *                - created   : create or restore a GithubAppInstallation.
 *                - deleted   : soft-delete the GithubAppInstallation and its repos.
 *                - edited    : update installation metadata / permissions.
 *                - suspend   : mark status=suspended.
 *                - unsuspend : mark status=active.
 */

namespace Perspikapps\LaravelGithubApp\Listeners;

use Perspikapps\LaravelGithubApp\Actions\RefreshAppInstallationRepositories;
use Perspikapps\LaravelGithubApp\Events\GithubAppInstallationUpdatedEvent;

class GithubAppInstallationUpdatedListener
{
    private RefreshAppInstallationRepositories $handler;

    /**
     * @param  RefreshAppInstallationRepositories  $handler  Action containing the installation logic.
     */
    public function __construct(RefreshAppInstallationRepositories $handler)
    {
        $this->handler = $handler;
    }

    /**
     * Handle the installation event.
     */
    public function handle(GithubAppInstallationUpdatedEvent $event): void
    {
        $this->handler->handle($event->appInstallation);
    }
}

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

use Perspikapps\LaravelGithubApp\Actions\HandleInstallation;
use Perspikapps\LaravelGithubApp\Events\GithubAppInstallationEvent;

class GithubAppInstallationListener
{
    /**
     * @param  HandleInstallation  $handler  Action containing the installation logic.
     */
    public function __construct(protected HandleInstallation $handler) {}

    /**
     * Handle the installation event.
     */
    public function handle(GithubAppInstallationEvent $event): void
    {
        $action = $event->action ?: ($event->payload['action'] ?? null);

        if (! $action) {
            return;
        }

        $this->handler->handle($event->app, $event->payload, $action);
    }
}

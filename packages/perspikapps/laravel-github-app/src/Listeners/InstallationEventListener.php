<?php

/**
 * InstallationEventListener
 *
 * @description Listener that synchronises GitHub App installations when
 *              `installation` webhook events arrive.  Delegates to the
 *              HandleInstallationAction action which contains the core logic.
 *
 *              Supported actions (via HandleInstallationAction):
 *                - created   : create or restore a GithubInstallation.
 *                - deleted   : soft-delete the GithubInstallation and its repos.
 *                - edited    : update installation metadata / permissions.
 *                - suspend   : mark status=suspended.
 *                - unsuspend : mark status=active.
 */

namespace Perspikapps\LaravelGithubApp\Listeners;

use Perspikapps\LaravelGithubApp\Actions\HandleInstallationAction;
use Perspikapps\LaravelGithubApp\Events\InstallEvent;

class InstallationEventListener
{
    /**
     * @param  HandleInstallationAction  $handler  Action containing the installation logic.
     */
    public function __construct(protected HandleInstallationAction $handler) {}

    /**
     * Handle the installation event.
     */
    public function handle(InstallEvent $event): void
    {
        $action = $event->action ?: ($event->payload['action'] ?? null);

        if (! $action) {
            return;
        }

        $this->handler->handle($event->app, $event->payload, $action);
    }
}

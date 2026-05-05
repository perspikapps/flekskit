<?php

/**
 * InstallationEventListener
 *
 * @description Listener that synchronises GitHub App installations when
 *              `installation` webhook events arrive.  Delegates to the
 *              HandleInstallationEvent action which contains the core logic.
 *
 *              Supported actions (via HandleInstallationEvent):
 *                - created   : create or restore a GithubInstallation.
 *                - deleted   : soft-delete the GithubInstallation and its repos.
 *                - edited    : update installation metadata / permissions.
 *                - suspend   : mark status=suspended.
 *                - unsuspend : mark status=active.
 */

namespace Perspikapps\LaravelGithubApp\Listeners;

use Perspikapps\LaravelGithubApp\Actions\HandleInstallationEvent;
use Perspikapps\LaravelGithubApp\Events\InstallEvent;

class InstallationEventListener
{
    /**
     * @param  HandleInstallationEvent  $handler  Action containing the installation logic.
     */
    public function __construct(protected HandleInstallationEvent $handler) {}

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

<?php

/**
 * GithubAppInstallationListener
 *
 * @description Listener that keeps GithubAppInstallation records in sync when GitHub
 *              sends an `installation` webhook, by delegating to HandleInstallation.
 *
 *              Supported actions (via HandleInstallation):
 *                - created   : create or restore the installation and upsert its repositories.
 *                - deleted   : soft-delete the installation and its repositories.
 *                - edited    : update the installation metadata.
 *                - suspend   : mark the installation suspended.
 *                - unsuspend : mark the installation active.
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
        $this->handler->handle($event->app, $event->payload, $event->action);
    }
}

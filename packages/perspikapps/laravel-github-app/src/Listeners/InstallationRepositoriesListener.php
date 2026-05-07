<?php

/**
 * InstallationRepositoriesListener
 *
 * @description Listener that keeps GithubRepository records in sync when GitHub
 *              sends an `installation_repositories` webhook.
 *
 *              - action=added   : upsert the added repositories (restoring soft-deleted
 *                                 records when needed).
 *              - action=removed : soft-delete the removed repositories.
 *
 *              See: https://docs.github.com/en/webhooks/webhook-events-and-payloads#installation_repositories
 */

namespace Perspikapps\LaravelGithubApp\Listeners;

use Perspikapps\LaravelGithubApp\Actions\HandleInstallation;
use Perspikapps\LaravelGithubApp\Events\InstallationRepositoriesEvent;
use Perspikapps\LaravelGithubApp\Models\GithubAppInstallation;
use Perspikapps\LaravelGithubApp\Models\GithubRepository;

class InstallationRepositoriesListener
{
    /**
     * @param  HandleInstallation  $handler  Shared repository-upsert logic.
     */
    public function __construct(protected HandleInstallation $handler) {}

    /**
     * Handle the installation_repositories event.
     */
    public function handle(InstallationRepositoriesEvent $event): void
    {
        $payload = $event->payload;
        $action = $event->action;

        $installationId = isset($payload['installation']['id'])
            ? (int) $payload['installation']['id']
            : null;

        if (! $installationId || ! in_array($action, ['added', 'removed'], true)) {
            return;
        }

        $installation = GithubAppInstallation::find($installationId);

        switch ($action) {
            case 'added':
                $this->handleAdded($event, $installation, $payload);
                break;

            case 'removed':
                $this->handleRemoved($payload);
                break;
        }
    }

    /**
     * Upsert repositories that were added to the installation.
     */
    protected function handleAdded(
        InstallationRepositoriesEvent $event,
        ?GithubAppInstallation $installation,
        array $payload
    ): void {
        $repositories = $payload['repositories_added'] ?? [];

        if (! $installation || empty($repositories)) {
            return;
        }

        $this->handler->upsertRepositories($event->app, $installation, $repositories);
    }

    /**
     * Soft-delete repositories that were removed from the installation.
     */
    protected function handleRemoved(array $payload): void
    {
        $repositories = $payload['repositories_removed'] ?? [];

        foreach ($repositories as $repoData) {
            $fullName = $repoData['full_name'] ?? null;

            if (! $fullName) {
                continue;
            }

            GithubRepository::where('full_name', $fullName)->get()->each->delete();
        }
    }
}

<?php

/**
 * HandleInstallationAction Action
 *
 * @description Synchronises GitHub App installation records in response to
 *              incoming `installation` webhook events.
 *
 *              Supported actions:
 *                - created   : create (or restore) a GithubInstallation and link any
 *                              repositories included in the payload.
 *                - deleted   : soft-delete the GithubInstallation and its repositories.
 *                - edited    : update the installation metadata / permissions.
 *                - suspend   : mark status=suspended.
 *                - unsuspend : mark status=active.
 *
 *              Extracted from InstallationEventListener to keep listener thin and
 *              allow the same logic to be called from other entry points (e.g. the
 *              /github-app/register route).
 */

namespace Perspikapps\LaravelGithubApp\Actions;

use Illuminate\Support\Facades\Date;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubInstallation;
use Perspikapps\LaravelGithubApp\Models\GithubRepository;

class HandleInstallationAction
{
    /**
     * Process an installation webhook event.
     *
     * @param  GithubApp  $app  The GitHub App that received the webhook.
     * @param  array  $payload  Decoded webhook payload.
     * @param  string  $action  Event action (created, deleted, edited, suspend, unsuspend).
     */
    public function handle(GithubApp $app, array $payload, string $action): void
    {
        if (! isset($payload['installation']['id'])) {
            return;
        }

        $installationId = (int) $payload['installation']['id'];

        /** @var array<string, mixed> $account */
        $account = $payload['installation']['account'] ?? [];
        $targetType = strtolower($account['type'] ?? 'user');
        $targetId = isset($account['id']) ? (int) $account['id'] : null;
        $targetLogin = $account['login'] ?? null;

        switch ($action) {
            case 'created':
                $this->handleCreated($app, $installationId, $targetType, $targetId, $targetLogin, $payload);
                break;

            case 'deleted':
                $this->handleDeleted($app, $installationId);
                break;

            case 'edited':
                $this->handleEdited($app, $installationId, $payload);
                break;

            case 'suspend':
                GithubInstallation::where('id', $installationId)
                    ->where('app_id', $app->id)
                    ->update(['status' => 'suspended']);
                break;

            case 'unsuspend':
                GithubInstallation::where('id', $installationId)
                    ->where('app_id', $app->id)
                    ->update(['status' => 'active']);
                break;
        }
    }

    /**
     * Handle `installation.created`: create or restore the installation record and
     * upsert any repositories listed in the payload.
     *
     * @param  GithubApp  $app
     * @param  int  $installationId
     * @param  string  $targetType
     * @param  int|null  $targetId
     * @param  string|null  $targetLogin
     * @param  array  $payload
     */
    protected function handleCreated(
        GithubApp $app,
        int $installationId,
        string $targetType,
        ?int $targetId,
        ?string $targetLogin,
        array $payload
    ): void {
        $installation = GithubInstallation::withTrashed()
            ->where('id', $installationId)
            ->first();

        $data = [
            'app_id' => $app->id,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'github_target_id' => $targetId,
            'target_login' => $targetLogin,
            'status' => 'active',
            'installed_at' => Date::now(),
            'uninstalled_at' => null,
        ];

        if ($installation) {
            $installation->restore();
            $installation->update($data);
        } else {
            $installation = GithubInstallation::create(array_merge(
                ['id' => $installationId],
                $data
            ));
        }

        $this->upsertRepositories($app, $installation, $payload['repositories'] ?? []);
    }

    /**
     * Handle `installation.deleted`: soft-delete the installation and its repos.
     *
     * @param  GithubApp  $app
     * @param  int  $installationId
     */
    protected function handleDeleted(GithubApp $app, int $installationId): void
    {
        $installation = GithubInstallation::where('id', $installationId)
            ->where('app_id', $app->id)
            ->first();

        if (! $installation) {
            return;
        }

        // Soft-delete all linked repositories first
        GithubRepository::where('installation_id', $installationId)->get()->each->delete();

        $installation->delete();
    }

    /**
     * Handle `installation.edited`: update metadata from the payload.
     *
     * @param  GithubApp  $app
     * @param  int  $installationId
     * @param  array  $payload
     */
    protected function handleEdited(GithubApp $app, int $installationId, array $payload): void
    {
        $installation = GithubInstallation::where('id', $installationId)
            ->where('app_id', $app->id)
            ->first();

        if (! $installation) {
            return;
        }

        $updates = [];

        // Reflect any permission / event changes in metadata
        if (isset($payload['installation']['permissions'])) {
            $meta = $installation->metadata ?? [];
            $meta['permissions'] = $payload['installation']['permissions'];
            $updates['metadata'] = $meta;
        }

        if (! empty($updates)) {
            $installation->update($updates);
        }
    }

    /**
     * Upsert repository records from a webhook payload list.
     *
     * @param  GithubApp  $app
     * @param  GithubInstallation  $installation
     * @param  array  $repositories  Array of repository data from GitHub payload.
     */
    public function upsertRepositories(GithubApp $app, GithubInstallation $installation, array $repositories): void
    {
        foreach ($repositories as $repoData) {
            if (empty($repoData['full_name'])) {
                continue;
            }

            GithubRepository::withTrashed()->updateOrCreate(
                ['full_name' => $repoData['full_name'], 'app_id' => $app->id],
                [
                    'app_id' => $app->id,
                    'installation_id' => $installation->id,
                    'github_target_id' => $installation->github_target_id,
                    'name' => $repoData['name'] ?? null,
                    'deleted_at' => null,
                ]
            );
        }
    }
}

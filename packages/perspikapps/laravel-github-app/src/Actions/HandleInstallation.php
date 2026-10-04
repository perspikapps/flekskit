<?php

/**
 * HandleInstallation
 *
 * @description Synchronises GitHub App installation records in response to
 *              incoming `installation` webhook events.
 *
 *              Supported actions:
 *                - created   : create (or restore) a GithubAppInstallation and link any
 *                              repositories included in the payload.
 *                - deleted   : soft-delete the GithubAppInstallation and its repositories.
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
use Perspikapps\LaravelGithubApp\Models\GithubAppInstallation;
use Perspikapps\LaravelGithubApp\Models\GithubRepository;
use Perspikapps\LaravelGithubApp\Models\GithubTarget;

class HandleInstallation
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
                GithubAppInstallation::where('id', $installationId)
                    ->update(['status' => 'suspended']);
                break;

            case 'unsuspend':
                GithubAppInstallation::where('id', $installationId)
                    ->update(['status' => 'active']);
                break;
        }
    }

    /**
     * Handle `installation.created`: create or restore the installation record and
     * upsert any repositories listed in the payload. The installing account is
     * recorded as a GithubTarget of the app when it has none yet (it may never
     * have gone through OAuth), so the installation can be linked to its app.
     */
    protected function handleCreated(
        GithubApp $app,
        int $installationId,
        string $targetType,
        ?int $targetId,
        ?string $targetLogin,
        array $payload
    ): void {
        if ($targetId) {
            GithubTarget::firstOrCreate(
                ['id' => $targetId],
                [
                    'app_id' => $app->id,
                    'github_target_type' => $targetType,
                    'github_target_login' => $targetLogin,
                ]
            );
        }

        $installation = GithubAppInstallation::withTrashed()
            ->where('id', $installationId)
            ->first();

        $data = [
            'target_id' => $targetId,
            'target_login' => $targetLogin,
            'status' => 'active',
            'installed_at' => Date::now(),
            'uninstalled_at' => null,
        ];

        if ($installation) {
            $installation->restore();
            $installation->update($data);
        } else {
            $installation = GithubAppInstallation::create(array_merge(
                ['id' => $installationId],
                $data
            ));
        }

        $this->upsertRepositories($app, $installation, $payload['repositories'] ?? []);
    }

    /**
     * Handle `installation.deleted`: soft-delete the installation and its repos.
     */
    protected function handleDeleted(GithubApp $app, int $installationId): void
    {
        $installation = GithubAppInstallation::where('id', $installationId)->first();

        if (! $installation) {
            return;
        }

        // Soft-delete all linked repositories first
        GithubRepository::where('installation_id', $installationId)->get()->each->delete();

        $installation->delete();
    }

    /**
     * Handle `installation.edited`: update metadata from the payload.
     */
    protected function handleEdited(GithubApp $app, int $installationId, array $payload): void
    {
        $installation = GithubAppInstallation::where('id', $installationId)->first();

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
     * @param  array  $repositories  Array of repository data from GitHub payload.
     */
    public function upsertRepositories(GithubApp $app, GithubAppInstallation $installation, array $repositories): void
    {
        foreach ($repositories as $repoData) {
            if (empty($repoData['full_name'])) {
                continue;
            }

            GithubRepository::withTrashed()->updateOrCreate(
                ['full_name' => $repoData['full_name'], 'installation_id' => $installation->id],
                [
                    'installation_id' => $installation->id,
                    'name' => $repoData['name'] ?? null,
                    'deleted_at' => null,
                ]
            );
        }
    }
}

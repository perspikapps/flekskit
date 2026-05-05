<?php

/**
 * InstallationEventListener
 *
 * @description Listener that synchronises GitHub App installations when
 *              installation webhook events arrive.
 *
 *              - action=created  : create (or restore) a GithubInstallation and
 *                                  link any repositories included in the payload.
 *              - action=deleted  : soft-delete the GithubInstallation.
 *              - action=suspend  : mark status=suspended.
 *              - action=unsuspend: mark status=active.
 */

namespace Perspikapps\LaravelGithubApp\Listeners;

use Illuminate\Support\Facades\Date;
use Perspikapps\LaravelGithubApp\Events\InstallEvent;
use Perspikapps\LaravelGithubApp\Models\GithubInstallation;
use Perspikapps\LaravelGithubApp\Models\GithubRepository;

class InstallationEventListener
{
    /**
     * Handle the installation event.
     */
    public function handle(InstallEvent $event): void
    {
        $payload = $event->payload;
        $action = $payload['action'] ?? $event->action ?? null;

        if (! $action || ! isset($payload['installation']['id'])) {
            return;
        }

        $app = $event->app;
        $installationId = (int) $payload['installation']['id'];

        // GitHub account info (the organisation/user that installed the app)
        $account = $payload['installation']['account'] ?? [];
        $targetType = strtolower($account['type'] ?? 'user');
        $targetId = $account['id'] ?? null;
        $targetLogin = $account['login'] ?? null;
        $githubTargetId = $targetId ? (int) $targetId : null;

        switch ($action) {
            case 'created':
                // Restore soft-deleted record if it exists, otherwise create new
                $installation = GithubInstallation::withTrashed()
                    ->where('id', $installationId)
                    ->first();

                if ($installation) {
                    $installation->restore();
                    $installation->update([
                        'app_id' => $app->id,
                        'target_type' => $targetType,
                        'target_id' => $targetId,
                        'github_target_id' => $githubTargetId,
                        'target_login' => $targetLogin,
                        'status' => 'active',
                        'installed_at' => Date::now(),
                        'uninstalled_at' => null,
                    ]);
                } else {
                    $installation = GithubInstallation::create([
                        'id' => $installationId,
                        'app_id' => $app->id,
                        'target_type' => $targetType,
                        'target_id' => $targetId,
                        'github_target_id' => $githubTargetId,
                        'target_login' => $targetLogin,
                        'status' => 'active',
                        'installed_at' => Date::now(),
                    ]);
                }

                // Link repositories from the installation payload
                $repositories = $payload['repositories'] ?? [];
                foreach ($repositories as $repoData) {
                    if (empty($repoData['full_name'])) {
                        continue;
                    }

                    GithubRepository::updateOrCreate(
                        ['full_name' => $repoData['full_name']],
                        [
                            'app_id' => $app->id,
                            'installation_id' => $installation->id,
                            'name' => $repoData['name'] ?? null,
                        ]
                    );
                }
                break;

            case 'deleted':
                // Soft-delete the installation; SoftDeletes trait handles deleted_at
                GithubInstallation::where('id', $installationId)
                    ->where('app_id', $app->id)
                    ->get()
                    ->each(fn (GithubInstallation $i) => $i->delete());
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
}

<?php

namespace Perspikapps\LaravelGithubApp\Actions;

use Illuminate\Console\Command;
use Perspikapps\LaravelGithubApp\GithubApp as GithubAppManager;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubAppVisibility;

/**
 * Sync GitHub App Visibility Action.
 *
 * Reads the `visibility` key from each app entry in `config('github-app.app')`
 * and creates or updates visibility records accordingly:
 *
 *   'public'  — creates an enabled visibility record for every tenant.
 *   anything else / not set — no records are created (opt-in default).
 *
 * Only records with `visibility = 'public'` are touched; existing records for
 * apps that do not specify public visibility are left unchanged so that
 * manually configured records are never silently removed.
 */
class SyncGithubAppVisibility
{
    /**
     * Run the visibility sync.
     *
     * @param  Command|null  $command  Optional console command for output
     * @return array{created: int, updated: int, skipped: int}
     */
    public function handle(?Command $command = null): array
    {
        $tenantModel = GithubAppManager::tenantModel();

        $results = ['created' => 0, 'updated' => 0, 'skipped' => 0];

        if (! $tenantModel) {
            $command?->warn('Teams are off, or no tenant model is configured in github-app.tenant_model. Skipping visibility sync.');

            return $results;
        }

        $tenantInstance = new $tenantModel;
        $tenantClass = $tenantInstance->getMorphClass();
        $tenants = $tenantModel::all();

        if ($tenants->isEmpty()) {
            $command?->warn('No tenants found. Skipping visibility sync.');

            return $results;
        }

        $appsConfig = config('github-app.app', []);

        foreach ($appsConfig as $appConfig) {
            $visibility = $appConfig['visibility'] ?? null;

            if ($visibility !== 'public') {
                $results['skipped']++;

                continue;
            }

            $clientId = $appConfig['client_id'] ?? null;

            if (blank($clientId)) {
                $results['skipped']++;

                continue;
            }

            $app = GithubApp::where('client_id', $clientId)->first();

            if (! $app) {
                $command?->warn("GitHub App with client_id '{$clientId}' not found in database. Run github-app:setup first.");
                $results['skipped']++;

                continue;
            }

            foreach ($tenants as $tenant) {
                $record = GithubAppVisibility::updateOrCreate(
                    [
                        'github_app_id' => $app->id,
                        'tenant_type' => $tenantClass,
                        'tenant_id' => $tenant->id,
                    ],
                    ['enabled' => true]
                );

                if ($record->wasRecentlyCreated) {
                    $results['created']++;
                    $command?->info("Created visibility: {$app->name} → {$tenant->name}");
                } else {
                    $results['updated']++;
                    $command?->line("Updated visibility: {$app->name} → {$tenant->name}");
                }
            }
        }

        return $results;
    }
}

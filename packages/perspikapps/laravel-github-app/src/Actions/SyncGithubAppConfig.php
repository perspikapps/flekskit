<?php

namespace Perspikapps\LaravelGithubApp\Actions;

use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Config;
use Perspikapps\LaravelGithubApp\Enums\SyncStatus;
use Perspikapps\LaravelGithubApp\Events\GithubTargetSyncRequested;
use Perspikapps\LaravelGithubApp\Models\GithubApp;

/**
 * Sync GitHub App Configurations Action
 *
 * @description Syncs GitHub App configurations from config files to the database.
 */
class SyncGithubAppConfig
{
    /**
     * Sync GitHub App configurations from config to database.
     *
     * @param  Command|null  $command  Optional command instance for output
     * @param  bool  $force  Force sync even for overwritten records
     * @return array<string, mixed> Summary of the sync operation
     */
    public function handle(?Command $command = null, bool $force = false): array
    {
        $appsConfig = Config::get('github-app.app', []);
        $results = [
            'total' => 0,
            'created' => 0,
            'updated' => 0,
            'skipped' => 0,
            'errors' => 0,
            'apps' => [],
        ];

        if (empty($appsConfig)) {
            if ($command) {
                $command->warn('No GitHub App configurations found in config file.');
            }

            return $results;
        }

        $results['total'] = count($appsConfig);

        if ($command) {
            $command->info('Syncing GitHub App configurations from config to database...');
        }

        foreach ($appsConfig as $appKey => $appConfig) {
            try {
                $result = $this->syncAppConfig($appKey, $appConfig, $command, $force);
                $results['apps'][] = $result;

                if ($result['action'] === 'created') {
                    $results['created']++;
                } elseif ($result['action'] === 'updated') {
                    $results['updated']++;
                } elseif ($result['action'] === 'skipped') {
                    $results['skipped']++;
                }
            } catch (Exception $e) {
                $results['errors']++;
                $results['apps'][] = [
                    'key' => $appKey,
                    'name' => $appConfig['name'] ?? $appKey,
                    'action' => 'error',
                    'error' => $e->getMessage(),
                ];

                if ($command) {
                    $command->error("Failed to sync app '{$appKey}': ".$e->getMessage());
                }
            }
        }

        if ($command) {
            $this->outputSummary($command, $results);
        }

        return $results;
    }

    /**
     * Sync a single app configuration to the database.
     *
     * @param  string  $appKey  The configuration key for the app
     * @param  array<string, mixed>  $appConfig  The app configuration array
     * @param  Command|null  $command  Optional command instance for output
     * @param  bool  $force  Force sync even for overwritten records
     * @return array<string, mixed> Result of the sync operation
     *
     * @throws Exception If validation fails
     */
    private function syncAppConfig(string $appKey, array $appConfig, ?Command $command = null, bool $force = false): array
    {
        $appName = $appConfig['name'] ?? $appKey;

        // Skip gracefully when client_id is not configured (env var not set)
        if (! isset($appConfig['client_id']) || $appConfig['client_id'] === null || $appConfig['client_id'] === '') {
            if ($command) {
                $command->warn("Skipping GitHub App '{$appName}': client_id is not configured (env var may not be set).");
            }

            return [
                'key' => $appKey,
                'name' => $appName,
                'action' => 'skipped',
                'reason' => 'not_configured',
            ];
        }

        // Skip gracefully when app_id (GitHub numeric App ID) is not configured
        if (! isset($appConfig['app_id']) || $appConfig['app_id'] === null || $appConfig['app_id'] === '') {
            if ($command) {
                $command->warn("Skipping GitHub App '{$appName}': app_id is not configured (GITHUB_APP_ID env var may not be set).");
            }

            return [
                'key' => $appKey,
                'name' => $appName,
                'action' => 'skipped',
                'reason' => 'not_configured',
            ];
        }

        // Validate required configuration
        if (! $this->validateAppConfig($appConfig, $appKey, $command)) {
            throw new Exception("Invalid configuration for app '{$appKey}'");
        }

        // client_id is required for all operations
        if (! isset($appConfig['client_id'])) {
            throw new Exception("Cannot sync app '{$appKey}': client_id is required");
        }

        $existingApp = GithubApp::where('client_id', $appConfig['client_id'])->first();

        // If app_id changed (different GitHub App ID), we need to re-create the record
        $githubAppId = (int) $appConfig['app_id'];

        // If the record has been manually edited by an admin, skip unless --force is used
        if ($existingApp && $existingApp->sync_status === SyncStatus::ActiveManual && ! $force) {
            if ($command) {
                $command->warn("Skipping GitHub App '{$appName}': status is 'active-manual' (edited by admin). Use --force to override.");
            }

            return [
                'key' => $appKey,
                'name' => $appName,
                'action' => 'skipped',
                'reason' => 'overwritten',
            ];
        }

        $action = $existingApp ? 'updated' : 'created';

        $appData = [
            'id' => $githubAppId,
            'name' => $appName,
            'client_id' => $appConfig['client_id'],
            'permissions' => $appConfig['permissions'] ?? [],
            'events' => $appConfig['events'] ?? [],
            'metadata' => $this->buildMetadata($appKey, $appConfig),
            'sync_status' => SyncStatus::ActiveSynced->value,
        ];

        // Only update sensitive data if explicitly provided
        if (isset($appConfig['client_secret'])) {
            $appData['client_secret'] = $appConfig['client_secret'];
        }

        if (isset($appConfig['webhook_secret'])) {
            $appData['webhook_secret'] = $appConfig['webhook_secret'];
        }

        if (isset($appConfig['private_key'])) {
            $appData['private_key'] = $appConfig['private_key'];
        }

        if ($existingApp) {
            $existingApp->update($appData);
            if ($command) {
                $command->info("Updated GitHub App: {$appName}");
            }
            GithubTargetSyncRequested::dispatch($existingApp->fresh());
        } else {
            $newApp = GithubApp::create($appData);
            if ($command) {
                $command->info("Created GitHub App: {$appName}");
            }
            GithubTargetSyncRequested::dispatch($newApp);
        }

        return [
            'key' => $appKey,
            'name' => $appName,
            'action' => $action,
        ];
    }

    /**
     * Validate app configuration.
     *
     * @param  array  $appConfig  The app configuration
     * @param  string  $appKey  The app key for error reporting
     * @param  Command|null  $command  Optional command instance for output
     * @return bool Whether the configuration is valid
     */
    private function validateAppConfig(array $appConfig, string $appKey, ?Command $command = null): bool
    {
        if (empty($appConfig['name'])) {
            if ($command) {
                $command->error("App configuration '{$appKey}' is missing 'name' field");
            }

            return false;
        }

        if (empty($appConfig['client_id'])) {
            if ($command) {
                $command->error("App configuration '{$appKey}' is missing 'client_id' field");
            }

            return false;
        }

        // Validate permissions format
        if (isset($appConfig['permissions']) && ! is_array($appConfig['permissions'])) {
            if ($command) {
                $command->error("App '{$appKey}' permissions must be an array");
            }

            return false;
        }

        // Validate events format
        if (isset($appConfig['events']) && ! is_array($appConfig['events'])) {
            if ($command) {
                $command->error("App '{$appKey}' events must be an array");
            }

            return false;
        }

        return true;
    }

    /**
     * Build metadata for the app.
     *
     * @param  string  $appKey  The configuration key
     * @param  array  $appConfig  The app configuration
     * @return array The metadata array
     */
    private function buildMetadata(string $appKey, array $appConfig): array
    {
        $metadata = $appConfig['metadata'] ?? [];

        // Add config source information
        $metadata['config_key'] = $appKey;
        $metadata['synced_at'] = now()->toISOString();
        $metadata['source'] = 'config';

        // Add any additional configuration that doesn't have dedicated columns
        $reservedKeys = ['name', 'app_id', 'client_id', 'client_secret', 'webhook_secret', 'private_key', 'permissions', 'events', 'metadata'];
        foreach ($appConfig as $key => $value) {
            if (! in_array($key, $reservedKeys)) {
                $metadata['config'][$key] = $value;
            }
        }

        return $metadata;
    }

    /**
     * Output summary of the sync operation.
     *
     * @param  Command  $command  The command instance
     * @param  array<string, mixed>  $results  The sync results
     */
    private function outputSummary(Command $command, array $results): void
    {
        $command->info('GitHub App configuration sync completed.');

        $command->line("Total apps: {$results['total']}");
        $command->line("Created: {$results['created']}");
        $command->line("Updated: {$results['updated']}");

        if ($results['skipped'] > 0) {
            $command->warn("Skipped: {$results['skipped']}");
        }

        if ($results['errors'] > 0) {
            $command->error("Errors: {$results['errors']}");
        }
    }
}

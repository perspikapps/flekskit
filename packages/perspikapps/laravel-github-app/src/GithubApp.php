<?php

/**
 * GithubApp class
 *
 * @description Main class for interacting with GitHub Apps.
 */

namespace Perspikapps\LaravelGithubApp;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Perspikapps\LaravelGithubApp\Actions\GetAuthorizationUrl;
use Perspikapps\LaravelGithubApp\Models\GithubApp as GithubAppModel;
use Perspikapps\LaravelGithubApp\Models\GithubInstall;

class GithubApp
{
    /**
     * The Laravel application instance.
     *
     * @var \Illuminate\Foundation\Application
     */
    protected $app;

    /**
     * Create a new GithubApp instance.
     *
     * @param  \Illuminate\Foundation\Application  $app
     * @return void
     */
    public function __construct($app)
    {
        $this->app = $app;
    }

    /**
     * Get all registered GitHub Apps.
     */
    public function getApps(bool $onlyActive = true): Collection
    {
        $query = GithubAppModel::query();

        if ($onlyActive) {
            $query->where('is_active', true);
        }

        return $query->get();
    }

    /**
     * Get a GitHub App by ID.
     */
    public function getApp(int $id): ?GithubAppModel
    {
        $cacheEnabled = config('github-app.cache.enabled', true);
        $cacheTtl = config('github-app.cache.ttl', 3600);

        if ($cacheEnabled) {
            return Cache::remember("github-app:{$id}", $cacheTtl, function () use ($id) {
                return GithubAppModel::find($id);
            });
        }

        return GithubAppModel::find($id);
    }

    /**
     * Get installations for a specific user.
     */
    public function getUserInstallations(int $userId, ?int $appId = null): Collection
    {
        $query = GithubInstall::where('user_id', $userId);

        if ($appId !== null) {
            $query->where('github_app_id', $appId);
        }

        return $query->get();
    }

    /**
     * Get GitHub installations by metadata filters.
     */
    public function getInstallationsByMetadata(array $filters): Collection
    {
        $query = GithubInstall::query();

        foreach ($filters as $key => $value) {
            $query->where(function (Builder $query) use ($key, $value) {
                $query->whereJsonContains("metadata->{$key}", $value);
            });
        }

        return $query->get();
    }

    /**
     * Check if an app is installed for a specific user.
     */
    public function isInstalled(int $appId, int $userId): bool
    {
        return GithubInstall::where('github_app_id', $appId)
            ->where('user_id', $userId)
            ->where('status', 'active')
            ->whereNotNull('installed_at')
            ->whereNull('uninstalled_at')
            ->exists();
    }

    /**
     * Generate the authorization URL for a given GitHub App ID.
     */
    public function getAuthorizationUrl(int $appId, ?string $state = null, ?array $scopes = null, ?string $redirectUrl = null): string
    {
        return app(GetAuthorizationUrl::class)->handle($appId, $state, $scopes, $redirectUrl);
    }

    /**
     * Set a webhook secret for a GitHub installation.
     *
     * @param  int  $installationId  The installation ID
     * @param  string|null  $webhookSecret  The webhook secret to set, or null to generate a random one
     * @return string|null The webhook secret that was set, or null if the installation was not found
     */
    public function setWebhookSecret(int $installationId, ?string $webhookSecret = null): ?string
    {
        $installation = GithubInstall::find($installationId);
        if (! $installation) {
            return null;
        }

        $action = app(\Perspikapps\LaravelGithubApp\Actions\SetWebhookSecret::class);

        return $action->handle($installation, $webhookSecret);
    }

    /**
     * Get the webhook secret for a GitHub installation.
     *
     * @param  int  $installationId  The installation ID
     * @return string|null The decrypted webhook secret, or null if not set or installation not found
     */
    public function getWebhookSecret(int $installationId): ?string
    {
        $installation = GithubInstall::find($installationId);
        if (! $installation || ! $installation->webhook_secret) {
            return null;
        }

        return $installation->getWebhookSecretDecrypted();
    }

    /**
     * Register a GitHub App for a module and ensure visibility.
     *
     * This method ensures:
     * 1. The GitHub app config entry is synced with the database
     * 2. The specified GitHub app is visible to the specified module
     *
     * @param  string  $githubAppKey  The key name in config for the GitHub app
     * @param  string|null  $moduleName  The module name. If null, uses the app key
     */
    public function register(string $githubAppKey, ?string $moduleName = null): void
    {
        $moduleName = $moduleName ?? $githubAppKey;

        // Get app config from the config file
        $appConfig = config("github-app.app.{$githubAppKey}");

        if (! $appConfig) {
            \Illuminate\Support\Facades\Log::warning("GitHub App config not found for key: {$githubAppKey}");

            return;
        }

        // Ensure the GitHub app exists in the database (sync config with DB)
        $githubApp = $this->syncAppWithDatabase($githubAppKey, $appConfig);

        if (! $githubApp) {
            \Illuminate\Support\Facades\Log::error("Failed to sync GitHub App with database for key: {$githubAppKey}");

            return;
        }

        // Ensure visibility is set for the module
        $githubApp->ensureVisibility($moduleName, $githubAppKey);

        // Register interest with VisibilityManagerService for backwards compatibility
        app(\Perspikapps\LaravelGithubApp\Services\VisibilityManagerService::class)
            ->register($moduleName, $githubAppKey, [
                'github_app_id' => $githubApp->id,
                'registered_via' => 'module_service_provider',
            ]);
    }

    /**
     * Register a new GitHub App with the given data.
     *
     * @param  array  $data  The app data including name, client_id, client_secret, etc.
     */
    public function registerApp(array $data): GithubAppModel
    {
        return GithubAppModel::updateOrCreate(
            ['client_id' => $data['client_id']],
            array_merge($data, [
                'metadata' => array_merge($data['metadata'] ?? [], [
                    'registered_at' => now()->toISOString(),
                ]),
            ])
        );
    }

    /**
     * Sync GitHub app config with database.
     */
    protected function syncAppWithDatabase(string $githubAppKey, array $appConfig): ?GithubAppModel
    {
        if (empty($appConfig['client_id'])) {
            \Illuminate\Support\Facades\Log::warning("Client ID missing in config for GitHub App: {$githubAppKey}");

            return null;
        }

        // Find existing app by client_id or create new one
        $githubApp = GithubAppModel::updateOrCreate(
            ['client_id' => $appConfig['client_id']],
            [
                'name' => $appConfig['name'] ?? $githubAppKey,
                'client_secret' => $appConfig['client_secret'] ?? null,
                'webhook_secret' => $appConfig['webhook_secret'] ?? null,
                'private_key' => $appConfig['private_key'] ?? null,
                'metadata' => array_merge($appConfig['metadata'] ?? [], [
                    'config_key' => $githubAppKey,
                    'synced_at' => now()->toISOString(),
                ]),
            ]
        );

        return $githubApp;
    }
}

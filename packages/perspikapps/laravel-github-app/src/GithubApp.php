<?php

/**
 * GithubApp class
 *
 * @description Main class for interacting with GitHub Apps.
 */

namespace Perspikapps\LaravelGithubApp;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Application;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;
use Log;
use Perspikapps\LaravelGithubApp\Actions\GetAuthorizationUrl;
use Perspikapps\LaravelGithubApp\Actions\SetWebhookSecret;
use Perspikapps\LaravelGithubApp\Models\GithubApp as GithubAppModel;
use Perspikapps\LaravelGithubApp\Models\GithubAppInstall;

class GithubApp
{
    /**
     * The Laravel application instance.
     *
     * @var Application
     */
    protected $app;

    /**
     * Create a new GithubApp instance.
     *
     * @param  Application  $app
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
        $query = GithubAppInstall::where('user_id', $userId);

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
        $query = GithubAppInstall::query();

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
        return GithubAppInstall::where('github_app_id', $appId)
            ->where('user_id', $userId)
            ->where('status', 'active')
            ->whereNotNull('installed_at')
            ->whereNull('uninstalled_at')
            ->exists();
    }

    /**
     * Register a new GitHub App.
     */
    public function registerApp(array $data): GithubAppModel
    {
        return GithubAppModel::create($data);
    }

    /**
     * Register module visibility for GitHub Apps.
     *
     * @param  string  $configKey  The configuration key
     * @param  string  $moduleName  The module name
     */
    public function register(string $configKey, string $moduleName): void
    {
        // This method registers the module's interest in GitHub Apps
        // For now, this is a placeholder - the actual visibility logic
        // was removed during conflict resolution
        Log::info("Registering GitHub App visibility for module: {$moduleName} with key: {$configKey}");
    }

    /**
     * Generate the authorization URL for a given GitHub App ID.
     */
    public function getAuthorizationUrl(int $appId, ?string $state = null, ?array $scopes = null, ?string $redirectUrl = null): string
    {
        return app(GetAuthorizationUrl::class)->handle($appId, $state, $scopes, $redirectUrl);
    }

    /**
     * Handle OAuth callback and create installation.
     */
    public function handleCallback(string $code, int $appId, ?int $userId = null, array $metadata = []): GithubAppInstall
    {
        $app = $this->getApp($appId);
        if (! $app) {
            throw new InvalidArgumentException("GitHub App with ID {$appId} not found");
        }

        // TODO: Implement OAuth token exchange with GitHub
        // For now, create a basic installation record
        return GithubAppInstall::create([
            'app_id' => $appId,
            'user_id' => $userId,
            'metadata' => $metadata,
            'status' => 'pending',
        ]);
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
        $installation = GithubAppInstall::find($installationId);
        if (! $installation) {
            return null;
        }

        $action = app(SetWebhookSecret::class);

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
        $installation = GithubAppInstall::find($installationId);
        if (! $installation || ! $installation->webhook_secret) {
            return null;
        }

        return $installation->getWebhookSecretDecrypted();
    }
}

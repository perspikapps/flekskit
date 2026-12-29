<?php

/**
 * GithubApp class
 *
 * @description Main class for interacting with GitHub Apps.
 */

namespace Perspikapps\LaravelGithubApp;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Application;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Laravel\Jetstream\Features;
use Laravel\Jetstream\Team as JetstreamTeam;
use Perspikapps\LaravelGithubApp\Actions\GetAuthorizationUrl;
use Perspikapps\LaravelGithubApp\Actions\SetWebhookSecret;
use Perspikapps\LaravelGithubApp\Models\GithubApp as GithubAppModel;
use Perspikapps\LaravelGithubApp\Models\GithubAppInstallation;

class GithubApp
{
    /**
     * The tenant (team) model in use, or null when teams are off.
     *
     * The one check for team features, here and in screens. A Jetstream team model counts
     * only while Jetstream's team feature is on. Reads the config at call time, so it is
     * safe while panels register.
     *
     * @return class-string<Model>|null
     */
    public static function tenantModel(): ?string
    {
        $model = config('github-app.tenant_model');

        if (! $model || (is_a($model, JetstreamTeam::class, true) && ! Features::hasTeamFeatures())) {
            return null;
        }

        return $model;
    }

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
     *
     * @param  bool  $onlyActive  Only apps with at least one authorised target
     *                            (same rule as GithubApp::$is_active).
     */
    public function getApps(bool $onlyActive = true): Collection
    {
        $query = GithubAppModel::query();

        if ($onlyActive) {
            $query->has('targets');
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
     * Get all installations, optionally scoped to a specific app.
     *
     * @param  int|null  $appId  Optional GitHub App ID to filter via targets.
     */
    public function getInstallations(?int $appId = null): Collection
    {
        $query = GithubAppInstallation::query();

        if ($appId !== null) {
            $query->whereHas('target', fn ($q) => $q->where('app_id', $appId));
        }

        return $query->get();
    }

    /**
     * Get GitHub installations by metadata filters.
     */
    public function getInstallationsByMetadata(array $filters): Collection
    {
        $query = GithubAppInstallation::query();

        foreach ($filters as $key => $value) {
            $query->where(function (Builder $query) use ($key, $value) {
                $query->whereJsonContains("metadata->{$key}", $value);
            });
        }

        return $query->get();
    }

    /**
     * Check if a given GitHub App has at least one active installation.
     */
    public function isInstalled(int $appId): bool
    {
        return GithubAppInstallation::whereHas('target', fn ($q) => $q->where('app_id', $appId))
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
     * Generate the authorization URL for a given GitHub App ID.
     */
    public function getAuthorizationUrl(int $appId, ?string $state = null, ?array $scopes = null, ?string $redirectUrl = null): string
    {
        return app(GetAuthorizationUrl::class)->handle($appId, $state, $scopes, $redirectUrl);
    }

    /**
     * Handle OAuth callback and create installation.
     */
    public function handleCallback(string $code, int $appId, ?int $userId = null, array $metadata = []): GithubAppInstallation
    {
        $app = $this->getApp($appId);
        if (! $app) {
            throw new InvalidArgumentException("GitHub App with ID {$appId} not found");
        }

        // TODO: Implement OAuth token exchange with GitHub
        // For now, create a basic installation record
        return GithubAppInstallation::create([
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
        $installation = GithubAppInstallation::find($installationId);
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
        $installation = GithubAppInstallation::find($installationId);
        if (! $installation || ! $installation->webhook_secret) {
            return null;
        }

        return $installation->getWebhookSecretDecrypted();
    }

    /**
     * Register a GitHub App configuration from an external module or package.
     *
     * This method allows modules or packages to inject their GitHub App credentials into the main
     * github-app config without modifying the package's default configuration file.
     *
     * The module's GitHub App config should be defined under the module's config file
     * (e.g. config/<appIndex>.php) with the key 'github-app'. This method will merge
     * those credentials into the main github-app config under a namespaced key to avoid
     * conflicts between multiple modules using laravel-github-app.
     */
    public function registerConfig(string $appIndex): void
    {
        Log::info("Registering GitHub App config for app index: {$appIndex}");

        $githubAppConfig = Config::get("{$appIndex}.github-app", []);

        Config::set(
            "github-app.app.{$appIndex}",
            array_replace(
                Config::get("github-app.app.{$appIndex}", []),
                $githubAppConfig
            )
        );
    }
}

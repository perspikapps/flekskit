<?php

/**
 * GitHubApp class
 *
 * @description Main class for interacting with GitHub Apps.
 */

namespace Perspikapps\LaravelGithubApp;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Perspikapps\LaravelGithubApp\Models\GitHubApp as GitHubAppModel;
use Perspikapps\LaravelGithubApp\Models\GitHubInstallation;

class GitHubApp
{
    /**
     * The Laravel application instance.
     *
     * @var \Illuminate\Foundation\Application
     */
    protected $app;

    /**
     * Create a new GitHubApp instance.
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
        $query = GitHubAppModel::query();

        if ($onlyActive) {
            $query->where('is_active', true);
        }

        return $query->get();
    }

    /**
     * Get a GitHub App by ID.
     */
    public function getApp(int $id): ?GitHubAppModel
    {
        $cacheEnabled = config('github-app.cache.enabled', true);
        $cacheTtl = config('github-app.cache.ttl', 3600);

        if ($cacheEnabled) {
            return Cache::remember("github-app:{$id}", $cacheTtl, function () use ($id) {
                return GitHubAppModel::find($id);
            });
        }

        return GitHubAppModel::find($id);
    }

    /**
     * Get installations for a specific user.
     */
    public function getUserInstallations(int $userId, ?int $appId = null): Collection
    {
        $query = GitHubInstallation::where('user_id', $userId);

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
        $query = GitHubInstallation::query();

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
        return GitHubInstallation::where('github_app_id', $appId)
            ->where('user_id', $userId)
            ->where('status', 'active')
            ->whereNotNull('installed_at')
            ->whereNull('uninstalled_at')
            ->exists();
    }

    /**
     * Register a new GitHub App.
     */
    public function registerApp(array $data): GitHubAppModel
    {
        return \Perspikapps\LaravelGithubApp\Actions\RegisterApp::execute($data);
    }

    /**
     * Get authorization URL for a GitHub App.
     */
    public function getAuthorizationUrl(int $appId, ?string $state = null, ?array $scopes = null, ?string $redirectUrl = null): string
    {
        return \Perspikapps\LaravelGithubApp\Actions\AuthorizeApp::getAuthorizationUrl($appId, $state, $scopes, $redirectUrl);
    }

    /**
     * Handle an OAuth callback for a GitHub App.
     */
    public function handleCallback(string $code, int $appId, ?int $userId = null, array $metadata = []): GitHubInstallation
    {
        return \Perspikapps\LaravelGithubApp\Actions\AuthorizeApp::handleCallback($code, $appId, $userId, $metadata);
    }
}

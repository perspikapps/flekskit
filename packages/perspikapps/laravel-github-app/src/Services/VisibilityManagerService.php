<?php

namespace Perspikapps\LaravelGithubApp\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Perspikapps\LaravelGithubApp\Models\GithubApp;

/**
 * Module GitHub App Interest Manager
 *
 * @description Simple service for modules to register their interest in GitHub Apps
 * during service provider boot. Just maintains a registry without complex caching.
 */
class VisibilityManagerService
{
    private const CACHE_KEY = 'github_app_module_interests';

    private const CACHE_TTL = 3600; // 1 hour

    /**
     * Register a module's interest in a GitHub App.
     * This is a simple registration call typically made in service providers.
     *
     * @param  string  $relatedKey  The module declaring interest
     * @param  string  $githubAppId  GitHub App identifier (name, client_id, etc.)
     * @param  array  $metadata  Optional metadata about the interest
     */
    public function register(string $relatedKey, string $githubAppId, array $metadata = []): void
    {
        // Simple caching to avoid duplicate processing during same request
        $cacheKey = $this->getCacheKey($relatedKey, $githubAppId);

        if (Cache::has($cacheKey)) {
            return;
        }

        // Find the GitHub App to get its ID
        $githubApp = $this->findGithubApp($githubAppId);
        if (! $githubApp) {
            Log::warning("GitHub App not found for identifier: {$githubAppId}");

            return;
        }

        // Store in global cache for retrieval
        $this->addToGlobalCache($relatedKey, $githubApp->id, $metadata);

        // Cache this specific registration
        Cache::put($cacheKey, true, self::CACHE_TTL);

        Log::info("Module {$relatedKey} registered interest in GitHub App {$githubAppId} (ID: {$githubApp->id})");
    }

    /**
     * Get all apps that a module has declared interest in.
     */
    public function getModuleInterests(string $moduleName): array
    {
        $globalCache = Cache::get(self::CACHE_KEY, []);

        return $globalCache[$moduleName] ?? [];
    }

    /**
     * Get all registered module interests.
     */
    public function getAllInterests(): array
    {
        return Cache::get(self::CACHE_KEY, []);
    }

    /**
     * Clear module interests cache.
     */
    public function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
        Log::info('Module GitHub App interests cache cleared');
    }

    /**
     * Find GitHub App by various identifiers.
     */
    private function findGithubApp(string $identifier): ?GithubApp
    {
        // Try by name first
        $app = GithubApp::where('name', $identifier)->first();
        if ($app) {
            return $app;
        }

        // Try by client_id
        $app = GithubApp::where('client_id', $identifier)->first();
        if ($app) {
            return $app;
        }

        // Try by app_id
        $app = GithubApp::where('app_id', $identifier)->first();
        if ($app) {
            return $app;
        }

        return null;
    }

    /**
     * Generate cache key for specific module-app combination.
     */
    private function getCacheKey(string $moduleName, string $appIdentifier): string
    {
        return "github_app_interest_{$moduleName}_{$appIdentifier}";
    }

    /**
     * Add to global cache.
     */
    private function addToGlobalCache(string $moduleName, int $githubAppId, array $metadata): void
    {
        $globalCache = Cache::get(self::CACHE_KEY, []);

        if (! isset($globalCache[$moduleName])) {
            $globalCache[$moduleName] = [];
        }

        $globalCache[$moduleName][$githubAppId] = [
            'github_app_id' => $githubAppId,
            'metadata' => $metadata,
            'registered_at' => now()->toISOString(),
        ];

        Cache::put(self::CACHE_KEY, $globalCache, self::CACHE_TTL);
    }
}

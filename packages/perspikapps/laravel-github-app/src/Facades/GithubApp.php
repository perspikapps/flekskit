<?php

/**
 * GithubApp Facade
 *
 * @description Facade for the GithubApp service.
 *
 * @method static \Illuminate\Support\Collection getApps(bool $onlyActive = true)
 * @method static \Perspikapps\LaravelGithubApp\Models\GithubApp|null getApp(int $id)
 * @method static \Illuminate\Support\Collection getUserInstallations(int $userId, ?int $appId = null)
 * @method static \Illuminate\Support\Collection getInstallationsByMetadata(array $filters)
 * @method static bool isInstalled(int $appId, int $userId)
 * @method static \Perspikapps\LaravelGithubApp\Models\GithubApp registerApp(array $data)
 * @method static string getAuthorizationUrl(int $appId, ?string $state = null, ?array $scopes = null, ?string $redirectUrl = null)
 * @method static \Perspikapps\LaravelGithubApp\Models\GithubAppInstall handleCallback(string $code, int $appId, ?int $userId = null, array $metadata = [])
 * @method static void register(string $githubAppKey, ?string $moduleName = null)
 */

namespace Perspikapps\LaravelGithubApp\Facades;

use Illuminate\Support\Facades\Facade;

class GithubApp extends Facade
{
    /**
     * Get the registered name of the component.
     */
    protected static function getFacadeAccessor(): string
    {
        return 'github-app';
    }
}

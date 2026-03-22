<?php

namespace Perspikapps\FilamentGithubApp\Resources\Admin;

use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppResource\Pages\CreateGithubApp;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppResource\Pages\EditGithubApp;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppResource\Pages\ListGithubApps;
use Perspikapps\FilamentGithubApp\Resources\Common\GithubAppResource as CommonGithubAppResource;

/**
 * GitHub App Resource for Admin Panel
 *
 * This resource is tenant-agnostic and only accessible by global administrators.
 * It provides full CRUD operations for managing GitHub Apps across all tenants.
 */
class GithubAppResource extends CommonGithubAppResource
{
    public static function getPages(): array
    {
        return [
            'index' => ListGithubApps::route('/'),
            'create' => CreateGithubApp::route('/create'),
            'edit' => EditGithubApp::route('/{record}/edit'),
        ];
    }

    /**
     * Only global admin can access this resource
     */
    public static function canAccess(): bool
    {
        return true;
    }
}

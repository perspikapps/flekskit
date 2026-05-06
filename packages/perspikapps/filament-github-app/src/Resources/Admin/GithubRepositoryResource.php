<?php

namespace Perspikapps\FilamentGithubApp\Resources\Admin;

use Perspikapps\FilamentGithubApp\Resources\Admin\GithubRepositoryResource\Pages\ListGithubRepositories;
use Perspikapps\FilamentGithubApp\Resources\Common\GithubRepositoryResource as CommonGithubRepositoryResource;

/**
 * GitHub Repository Resource for Admin Panel.
 *
 * Read-only access to all repositories across all tenants.
 */
class GithubRepositoryResource extends CommonGithubRepositoryResource
{
    public static function canAccess(): bool
    {
        return true;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGithubRepositories::route('/'),
        ];
    }
}

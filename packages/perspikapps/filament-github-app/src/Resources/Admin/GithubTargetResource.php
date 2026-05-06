<?php

namespace Perspikapps\FilamentGithubApp\Resources\Admin;

use Perspikapps\FilamentGithubApp\Resources\Admin\GithubTargetResource\Pages\ListGithubTargets;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubTargetResource\Pages\ViewGithubTarget;
use Perspikapps\FilamentGithubApp\Resources\Common\GithubTargetResource as CommonGithubTargetResource;

/**
 * GitHub Target Resource for Admin Panel.
 *
 * Read-only access to all OAuth-authorised targets across all tenants.
 */
class GithubTargetResource extends CommonGithubTargetResource
{
    public static function canAccess(): bool
    {
        return true;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGithubTargets::route('/'),
            'view' => ViewGithubTarget::route('/{record}'),
        ];
    }
}

<?php

declare(strict_types=1);

namespace Perspikapps\FilamentGithubApp\Resources\User;

use Illuminate\Database\Eloquent\Builder;
use Perspikapps\FilamentGithubApp\Resources\Common\GithubAppResource as CommonGithubAppResource;
use Perspikapps\FilamentGithubApp\Resources\User\GithubAppResource\Pages\ListGithubApps;

/**
 * GitHub App resource for the user panel.
 */
class GithubAppResource extends CommonGithubAppResource
{
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withCount('installs');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGithubApps::route('/'),
        ];
    }
}

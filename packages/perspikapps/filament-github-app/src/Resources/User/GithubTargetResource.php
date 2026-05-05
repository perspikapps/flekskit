<?php

namespace Perspikapps\FilamentGithubApp\Resources\User;

use Illuminate\Database\Eloquent\Builder;
use Perspikapps\FilamentGithubApp\Resources\Common\GithubTargetResource as CommonGithubTargetResource;
use Perspikapps\FilamentGithubApp\Resources\User\GithubTargetResource\Pages\ListGithubTargets;
use Perspikapps\FilamentGithubApp\Resources\User\GithubTargetResource\Pages\ViewGithubTarget;

/**
 * GitHub Target Resource for User Panel.
 *
 * Shows only targets belonging to the current tenant (team).
 */
class GithubTargetResource extends CommonGithubTargetResource
{
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('tenant_id', filament()->getTenant()?->id);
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
            'index' => ListGithubTargets::route('/'),
            'view' => ViewGithubTarget::route('/{record}'),
        ];
    }
}

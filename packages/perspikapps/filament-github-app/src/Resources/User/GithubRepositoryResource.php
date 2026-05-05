<?php

namespace Perspikapps\FilamentGithubApp\Resources\User;

use Illuminate\Database\Eloquent\Builder;
use Perspikapps\FilamentGithubApp\Resources\Common\GithubRepositoryResource as CommonGithubRepositoryResource;
use Perspikapps\FilamentGithubApp\Resources\User\GithubRepositoryResource\Pages\ListGithubRepositories;
use Perspikapps\LaravelGithubApp\Models\GithubInstallation;

/**
 * GitHub Repository Resource for User Panel.
 *
 * Shows only repositories belonging to the current tenant's installations.
 */
class GithubRepositoryResource extends CommonGithubRepositoryResource
{
    public static function getEloquentQuery(): Builder
    {
        $tenantInstallationIds = GithubInstallation::query()
            ->where('tenant_id', filament()->getTenant()?->id)
            ->pluck('id');

        return parent::getEloquentQuery()
            ->whereIn('installation_id', $tenantInstallationIds);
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
            'index' => ListGithubRepositories::route('/'),
        ];
    }
}

<?php

namespace Perspikapps\FilamentGithubApp\Resources\User;

use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Builder;
use Perspikapps\FilamentGithubApp\Resources\Common\GithubAppResource as CommonGithubAppResource;
use Perspikapps\FilamentGithubApp\Resources\User\GithubAppResource\Pages\ListGithubApps;
use Perspikapps\LaravelGithubApp\Models\GithubAppVisibility;

/**
 * GitHub App resource for the user panel.
 */
class GithubAppResource extends CommonGithubAppResource
{
    public static function getEloquentQuery(): Builder
    {
        $tenant = Filament::getTenant();

        if (! $tenant) {
            return parent::getEloquentQuery()->whereRaw('1 = 0');
        }

        $relatedKeyField = config('github-app.visibility.related_key_field', 'name');
        $tenantRelatedKey = data_get($tenant, $relatedKeyField);

        if (blank($tenantRelatedKey)) {
            return parent::getEloquentQuery()->whereRaw('1 = 0');
        }

        $visibilityTable = (new GithubAppVisibility)->getTable();

        return parent::getEloquentQuery()
            ->withCount('installs')
            ->whereIn('id', function ($query) use ($tenantRelatedKey, $visibilityTable) {
                $query->select('github_app_id')
                    ->from($visibilityTable)
                    ->where('related_key', $tenantRelatedKey)
                    ->where('is_enabled', true);
            });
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

    public static function getPages(): array
    {
        return [
            'index' => ListGithubApps::route('/'),
        ];
    }
}

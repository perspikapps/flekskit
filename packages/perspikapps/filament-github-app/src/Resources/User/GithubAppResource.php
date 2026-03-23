<?php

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
        $host = request()->getHost();
        $currentDomain = filled($host)
            ? $host
            : (parse_url(config('app.url'), PHP_URL_HOST) ?: null);

        if (blank($currentDomain)) {
            return parent::getEloquentQuery()->whereRaw('1 = 0');
        }

        return parent::getEloquentQuery()
            ->withCount('installs')
            ->where('metadata->enabled_domain', $currentDomain);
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

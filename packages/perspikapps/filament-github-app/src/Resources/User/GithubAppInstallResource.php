<?php

namespace Perspikapps\FilamentGithubApp\Resources\User;

use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Builder;
use Perspikapps\FilamentGithubApp\Resources\Common\GithubAppInstallResource as CommonGithubAppInstallResource;
use Perspikapps\FilamentGithubApp\Resources\User\GithubAppInstallResource\Pages\ListGithubAppInstalls;
use Perspikapps\FilamentGithubApp\Resources\User\GithubAppInstallResource\Pages\ViewGithubAppInstall;

/**
 * GitHub App Install Resource for User Panel
 *
 * Tenant-scoped; installations can only be viewed or deleted (manual editing
 * is not relevant since GitHub manages installation lifecycle via webhooks).
 */
class GithubAppInstallResource extends CommonGithubAppInstallResource
{
    /**
     * Filter installations to only show those belonging to current tenant
     */
    public static function getEloquentQuery(): Builder
    {
        $tenant = Filament::getTenant();

        if (! $tenant) {
            return parent::getEloquentQuery()->whereRaw('1 = 0'); // Return empty if no tenant
        }

        return parent::getEloquentQuery()
            ->where('tenant_id', $tenant->id)
            ->with(['app', 'user']); // Eager load relationships for better performance
    }

    /**
     * Installations are created by GitHub, not manually.
     */
    public static function canCreate(): bool
    {
        return false;
    }

    /**
     * Installations are managed by GitHub, manual editing is not relevant.
     */
    public static function canEdit($record): bool
    {
        return false;
    }

    /**
     * Only tenant owners can delete installations within their tenant.
     */
    public static function canDelete($record): bool
    {
        $tenant = Filament::getTenant();
        $user = auth()->user();

        return $tenant
            && $user
            && $tenant->owner()->is($user)
            && (int) $record->tenant_id === (int) $tenant->id;
    }

    public static function canView($record): bool
    {
        $tenant = Filament::getTenant();

        return $tenant && (int) $record->tenant_id === (int) $tenant->id;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGithubAppInstalls::route('/'),
            'view' => ViewGithubAppInstall::route('/{record}'),
        ];
    }
}

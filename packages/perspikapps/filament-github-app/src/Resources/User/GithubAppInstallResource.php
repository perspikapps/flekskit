<?php

declare(strict_types=1);

namespace Perspikapps\FilamentGithubApp\Resources\User;

use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Perspikapps\FilamentGithubApp\Resources\Common\GithubAppInstallResource as CommonGithubAppInstallResource;
use Perspikapps\FilamentGithubApp\Resources\User\GithubAppInstallResource\Pages\CreateGithubAppInstall;
use Perspikapps\FilamentGithubApp\Resources\User\GithubAppInstallResource\Pages\EditGithubAppInstall;
use Perspikapps\FilamentGithubApp\Resources\User\GithubAppInstallResource\Pages\ListGithubAppInstalls;

/**
 * GitHub App Install Resource for User Panel
 *
 * This resource is tenant-scoped and allows tenant owners to manage their
 * GitHub App installations within their tenant context.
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
     * Only tenant owners can create installations
     */
    public static function canCreate(): bool
    {
        $tenant = Filament::getTenant();
        $user = Auth::user();

        return $tenant && $user && $tenant->owner()->is($user);
    }

    /**
     * Only tenant owners can edit installations
     */
    public static function canEdit($record): bool
    {
        $tenant = Filament::getTenant();
        $user = Auth::user();

        return $tenant
            && $user
            && $tenant->owner()->is($user)
            && (int) $record->tenant_id === (int) $tenant->id;
    }

    /**
     * Only tenant owners can delete installations
     */
    public static function canDelete($record): bool
    {
        $tenant = Filament::getTenant();
        $user = Auth::user();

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
            'create' => CreateGithubAppInstall::route('/create'),
            'edit' => EditGithubAppInstall::route('/{record}/edit'),
        ];
    }
}

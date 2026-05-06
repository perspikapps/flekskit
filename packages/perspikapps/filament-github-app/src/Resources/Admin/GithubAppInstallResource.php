<?php

namespace Perspikapps\FilamentGithubApp\Resources\Admin;

use Filament\Actions\EditAction;
use Filament\Tables\Table;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppInstallResource\Pages\EditGithubAppInstall;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppInstallResource\Pages\ListGithubAppInstalls;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppInstallResource\Pages\ViewGithubAppInstall;
use Perspikapps\FilamentGithubApp\Resources\Common\GithubAppInstallResource as CommonGithubAppInstallResource;

/**
 * GitHub App Install Resource for Admin Panel
 *
 * This resource allows global administrators to view and manage GitHub App installations
 * across all tenants without tenant filtering.
 * Saving an installation dispatches GithubRepositorySyncRequested.
 */
class GithubAppInstallResource extends CommonGithubAppInstallResource
{
    public static function table(Table $table): Table
    {
        return parent::table($table)
            ->recordActions([
                EditAction::make(),
                static::refreshRepositoriesAction(),
            ]);
    }

    public static function canAccess(): bool
    {
        return true;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGithubAppInstalls::route('/'),
            'view' => ViewGithubAppInstall::route('/{record}'),
            'edit' => EditGithubAppInstall::route('/{record}/edit'),
        ];
    }
}


    // /**
    // * Only global admin can access this resource
    // */
    // public static function canAccess(): bool
    // {
    //    return Auth::user()?->is_admin ?? false;
    // }
    //
    // /**
    // * Disable creation for admins - installations should come from users
    // */
    // public static function canCreate(): bool
    // {
    //    return false;
    // }
    //
    // /**
    // * Disable editing for security reasons
    // */
    // public static function canEdit($record): bool
    // {
    //    return false;
    // }
}

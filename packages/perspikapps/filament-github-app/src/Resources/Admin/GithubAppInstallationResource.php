<?php

namespace Perspikapps\FilamentGithubApp\Resources\Admin;

use Filament\Tables\Table;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppInstallationResource\Pages\ListGithubAppInstallations;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppInstallationResource\Pages\ViewGithubAppInstallation;
use Perspikapps\FilamentGithubApp\Resources\Common\GithubAppInstallationResource as CommonGithubAppInstallationResource;

/**
 * GitHub Installation Resource for Admin Panel
 *
 * This resource allows global administrators to view and manage GitHub App installations
 * across all tenants without tenant filtering.
 * Saving an installation dispatches GithubRepositorySyncRequested.
 */
class GithubAppInstallationResource extends CommonGithubAppInstallationResource
{
    public static function table(Table $table): Table
    {
        return parent::table($table)
            ->recordActions([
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
            'index' => ListGithubAppInstallations::route('/'),
            'view' => ViewGithubAppInstallation::route('/{record}'),
        ];
    }
}

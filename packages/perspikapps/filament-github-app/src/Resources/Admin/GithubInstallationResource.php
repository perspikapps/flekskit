<?php

namespace Perspikapps\FilamentGithubApp\Resources\Admin;

use Filament\Actions\EditAction;
use Filament\Tables\Table;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubInstallationResource\Pages\EditGithubInstallation;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubInstallationResource\Pages\ListGithubInstallations;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubInstallationResource\Pages\ViewGithubInstallation;
use Perspikapps\FilamentGithubApp\Resources\Common\GithubInstallationResource as CommonGithubInstallationResource;

/**
 * GitHub Installation Resource for Admin Panel
 *
 * This resource allows global administrators to view and manage GitHub App installations
 * across all tenants without tenant filtering.
 * Saving an installation dispatches GithubRepositorySyncRequested.
 */
class GithubInstallationResource extends CommonGithubInstallationResource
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
            'index' => ListGithubInstallations::route('/'),
            'view' => ViewGithubInstallation::route('/{record}'),
            'edit' => EditGithubInstallation::route('/{record}/edit'),
        ];
    }
}

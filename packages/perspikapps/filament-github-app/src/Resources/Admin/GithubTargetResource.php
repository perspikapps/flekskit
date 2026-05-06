<?php

namespace Perspikapps\FilamentGithubApp\Resources\Admin;

use Filament\Actions\EditAction;
use Filament\Tables\Table;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubTargetResource\Pages\EditGithubTarget;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubTargetResource\Pages\ListGithubTargets;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubTargetResource\Pages\ViewGithubTarget;
use Perspikapps\FilamentGithubApp\Resources\Common\GithubTargetResource as CommonGithubTargetResource;

/**
 * GitHub Target Resource for Admin Panel.
 *
 * Read/write access to all OAuth-authorised targets across all tenants.
 * Saving a target dispatches GithubInstallationSyncRequested.
 */
class GithubTargetResource extends CommonGithubTargetResource
{
    public static function table(Table $table): Table
    {
        return parent::table($table)
            ->recordActions([
                EditAction::make(),
                static::refreshInstallationsAction(),
            ]);
    }

    public static function canAccess(): bool
    {
        return true;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGithubTargets::route('/'),
            'view' => ViewGithubTarget::route('/{record}'),
            'edit' => EditGithubTarget::route('/{record}/edit'),
        ];
    }
}

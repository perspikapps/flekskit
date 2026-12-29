<?php

namespace Perspikapps\FilamentGithubApp\Resources\Admin;

use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppVisibilityResource\Pages\CreateGithubAppVisibility;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppVisibilityResource\Pages\EditGithubAppVisibility;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppVisibilityResource\Pages\ListGithubAppVisibilities;
use Perspikapps\FilamentGithubApp\Resources\Common\GithubAppVisibilityResource as CommonGithubAppVisibilityResource;
use Perspikapps\LaravelGithubApp\GithubApp as GithubAppPackage;

/**
 * GitHub App Visibility Resource for Admin Panel.
 *
 * @description Allows administrators to configure per-tenant visibility for GitHub Apps.
 *              Provides full CRUD plus bulk-enable/disable bulk actions (US-7).
 */
class GithubAppVisibilityResource extends CommonGithubAppVisibilityResource
{
    public static function table(Table $table): Table
    {
        return parent::table($table)
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('enableSelected')
                        ->label('Enable selected')
                        ->icon('heroicon-o-eye')
                        ->color('success')
                        ->requiresConfirmation()
                        ->action(fn (Collection $records) => $records->each->update(['enabled' => true])),

                    BulkAction::make('disableSelected')
                        ->label('Disable selected')
                        ->icon('heroicon-o-eye-slash')
                        ->color('warning')
                        ->requiresConfirmation()
                        ->action(fn (Collection $records) => $records->each->update(['enabled' => false])),

                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    /**
     * Enabling an app per team has no meaning when teams are off.
     */
    public static function canAccess(): bool
    {
        return GithubAppPackage::tenantModel() !== null;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGithubAppVisibilities::route('/'),
            'create' => CreateGithubAppVisibility::route('/create'),
            'edit' => EditGithubAppVisibility::route('/{record}/edit'),
        ];
    }
}
